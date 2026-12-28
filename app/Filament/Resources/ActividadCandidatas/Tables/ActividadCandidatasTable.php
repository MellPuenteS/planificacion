<?php

namespace App\Filament\Resources\ActividadCandidatas\Tables;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\CommaSeparatedTableSearch;
use App\Services\GenerateAnnualGeneralPlan;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn; // 🔑 Nuevo
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ActividadCandidatasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Buscar… (separa varios términos con comas)')
            ->searchUsing(fn (Builder $query, string $search) => CommaSeparatedTableSearch::apply($query, $search, $table))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['parent', 'children', 'ocurrencias'])
                ->orderBy('documento_planificacion_id')
                ->orderBy('orden')
            )
            ->extraAttributes(['class' => 'fi-ta-table-custom'])
            ->recordUrl(null)
            ->columns([
                TextColumn::make('documentoPlanificacion.nombre')
                    ->label('Documento fuente')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true), // La ocultamos por defecto para que quepa la tabla

                // 🔑 Columna Principal (Árbol). Sin ancho fijo: ocupa todo el
                // espacio que dejan los meses y la columna de estado.
                ViewColumn::make('actividad')
                    ->label('Actividad (nivel)')
                    ->view('filament.tables.columns.tree-activity')
                    ->searchable(),

                // 🔑 12 Columnas de Meses
                ...collect(range(1, 12))->map(function ($month) {
                    return ViewColumn::make("month_{$month}")
                        ->label(Carbon::create()->month($month)->translatedFormat('M'))
                        ->view('filament.tables.columns.month-cell', ['month' => $month])
                        ->width('40px')
                        ->alignment('center');
                })->toArray(),

                TextColumn::make('categoria')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'chapter' => 'Capítulo',
                        'group' => 'Grupo',
                        'task' => 'Subactividad',
                        'note' => 'Nota',
                        default => 'Actividad',
                    })
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('lugar_fuente')
                    ->label('Lugar')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('hora_inicio')
                    ->label('Hora')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('dirige_texto')
                    ->label('Dirige')
                    ->limit(45)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('participantes_texto')
                    ->label('Participantes')
                    ->limit(45)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->width('110px')
                    ->toggleable(),

                TextColumn::make('alertas_importacion')
                    ->label('Advertencias')
                    ->state(fn (ActividadCandidata $record): string => implode(' ', $record->alertas_importacion ?? []))
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('documento_planificacion_id')
                    ->label('Documento para revisar')
                    ->options(fn (): array => DocumentoPlanificacion::query()
                        ->latest('id')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('documento_planificacion_id', $data['value'])
                        : $query),
                SelectFilter::make('estado')
                    ->options([
                        ActividadCandidata::ESTADO_PENDIENTE => 'Pendiente',
                        ActividadCandidata::ESTADO_APROBADA => 'Aprobada',
                        ActividadCandidata::ESTADO_RECHAZADA => 'Rechazada',
                        ActividadCandidata::ESTADO_EXCLUIDA => 'Excluida por reglas',
                        ActividadCandidata::ESTADO_REVISION => 'En revisión (repetida)',
                        ActividadCandidata::ESTADO_GENERADA => 'Incluida en el plan',
                    ]),
                SelectFilter::make('entidad_detectada')
                    ->label('Coincidencia con la palabra')
                    ->options([
                        '1' => 'Detectada',
                        '0' => 'No detectada',
                    ]),
            ])
            ->groups([
                Group::make('documentoPlanificacion.nombre')
                    ->label('Documento')
                    ->collapsible(),
            ])
            ->defaultGroup(null)
            ->collapsedGroupsByDefault()
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('aprobar')
                        ->label('Aprobar')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (ActividadCandidata $record): bool => $record->estado === ActividadCandidata::ESTADO_PENDIENTE
                            && in_array($record->categoria, ['activity', 'task'], true)
                            && $record->seleccionada
                            && (auth()->user()?->hasRole('administrador') ?? false)
                            && (auth()->user()?->can('update_actividad_candidata') ?? false))
                        ->action(function (ActividadCandidata $record): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasRole('administrador') && $user->can('update_actividad_candidata'), 403);

                            $record->update([
                                'estado' => ActividadCandidata::ESTADO_APROBADA,
                                'revisado_por' => $user->id,
                                'revisado_en' => now(),
                                'revision_nota' => null,
                            ]);
                        }),
                    Action::make('rechazar')
                        ->label('Rechazar')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->schema([
                            Textarea::make('revision_nota')
                                ->label('Motivo del rechazo')
                                ->required()
                                ->maxLength(2000),
                        ])
                        ->visible(fn (ActividadCandidata $record): bool => in_array(
                            $record->estado,
                            [ActividadCandidata::ESTADO_PENDIENTE, ActividadCandidata::ESTADO_APROBADA],
                            true,
                        ) && in_array($record->categoria, ['activity', 'task'], true)
                            && (auth()->user()?->hasRole('administrador') ?? false)
                            && (auth()->user()?->can('update_actividad_candidata') ?? false))
                        ->action(function (ActividadCandidata $record, array $data): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasRole('administrador') && $user->can('update_actividad_candidata'), 403);

                            $record->update([
                                'estado' => ActividadCandidata::ESTADO_RECHAZADA,
                                'revision_nota' => $data['revision_nota'],
                                'revisado_por' => $user->id,
                                'revisado_en' => now(),
                            ]);
                        }),
                    Action::make('agregarAlPlan')
                        ->label('Agregar al plan')
                        ->icon(Heroicon::OutlinedPlusCircle)
                        ->color('success')
                        ->modalHeading('Agregar esta actividad al plan')
                        ->modalDescription('Elige el Plan Anual RHD de destino. Si la actividad ya existe en el mismo grupo o subgrupo, no se copia y queda en estado «revisión».')
                        ->schema([
                            Select::make('plan_destino_id')
                                ->label('Plan Anual RHD de destino')
                                ->required()
                                ->options(fn (): array => self::planesGenerales())
                                ->searchable()
                                ->default(fn (): ?int => PlanTrabajo::query()
                                    ->where('tipo', PlanTrabajo::TIPO_GENERAL)
                                    ->orderByDesc('anio')
                                    ->value('id')),
                        ])
                        ->visible(fn (ActividadCandidata $record): bool => self::puedeRevisar()
                            && $record->estado !== ActividadCandidata::ESTADO_GENERADA
                            && in_array($record->categoria, ['activity', 'task', 'chapter', 'group'], true))
                        ->action(function (ActividadCandidata $record, array $data, GenerateAnnualGeneralPlan $generator): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasRole('administrador'), 403);

                            $plan = PlanTrabajo::query()->find($data['plan_destino_id']);

                            if (! $plan instanceof PlanTrabajo) {
                                return;
                            }

                            if ($record->estado !== ActividadCandidata::ESTADO_APROBADA) {
                                $record->update([
                                    'estado' => ActividadCandidata::ESTADO_APROBADA,
                                    'seleccionada' => true,
                                    'revisado_por' => $user->id,
                                    'revisado_en' => now(),
                                ]);
                            }

                            $resultado = $generator->agregarManual($record, $plan, $user);

                            Notification::make()
                                ->title($resultado['revisada'] ? 'Actividad repetida en el plan' : 'Actividad agregada al plan')
                                ->body($resultado['mensaje']." Plan {$plan->anio}.")
                                ->status($resultado['revisada'] ? 'warning' : 'success')
                                ->actions([
                                    Action::make('ver_plan')
                                        ->label('Ver plan')
                                        ->button()
                                        ->url(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan])),
                                ])
                                ->send();
                        }),
                    Action::make('incluir')
                        ->label('Revisar esta actividad')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (ActividadCandidata $record): bool => in_array(
                            $record->estado,
                            [ActividadCandidata::ESTADO_EXCLUIDA, ActividadCandidata::ESTADO_RECHAZADA, ActividadCandidata::ESTADO_REVISION],
                            true,
                        ) && in_array($record->categoria, ['activity', 'task'], true)
                            && (auth()->user()?->hasRole('administrador') ?? false)
                            && (auth()->user()?->can('update_actividad_candidata') ?? false))
                        ->action(function (ActividadCandidata $record): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasRole('administrador') && $user->can('update_actividad_candidata'), 403);

                            $record->update([
                                'estado' => ActividadCandidata::ESTADO_PENDIENTE,
                                'seleccionada' => true,
                                'motivo_exclusion' => null,
                                'revision_nota' => null,
                                'revisado_por' => $user->id,
                                'revisado_en' => now(),
                            ]);
                        }),
                ])
                    ->label('Acciones')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->color('gray'),
            ])
            ->toolbarActions([
                Action::make('marcarCoincidencias')
                    ->label('Marcar coincidencias')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Marcar los resultados de la búsqueda')
                    ->modalDescription(fn ($livewire): string => $livewire->descripcionMarcarCoincidencias())
                    ->modalSubmitActionLabel('Marcar')
                    ->visible(fn (): bool => self::puedeRevisar())
                    ->action(fn ($livewire) => $livewire->marcarCoincidencias(true)),
                Action::make('desmarcarCoincidencias')
                    ->label('Desmarcar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Desmarcar los resultados de la búsqueda')
                    ->modalDescription(fn ($livewire): string => $livewire->descripcionDesmarcarCoincidencias())
                    ->modalSubmitActionLabel('Desmarcar')
                    ->visible(fn (): bool => self::puedeRevisar())
                    ->action(fn ($livewire) => $livewire->marcarCoincidencias(false)),
                Action::make('aprobarIncluidas')
                    ->label('Aprobar incluidas')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aprobar las actividades incluidas')
                    ->modalDescription(fn ($livewire): string => $livewire->descripcionAprobarIncluidas())
                    ->modalSubmitActionLabel('Aprobar')
                    ->visible(fn (): bool => self::puedeRevisar())
                    ->action(fn ($livewire) => $livewire->aprobarIncluidas()),
                Action::make('guardarPlanGeneral')
                    ->label('Guardar Plan Anual RHD')
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->color('success')
                    ->modalHeading('Guardar Plan Anual RHD')
                    ->modalDescription('Se copiarán al Plan Anual RHD que elijas las actividades marcadas y aprobadas del documento, junto con sus capítulos y grupos (como contenedores) y sus días. Si una actividad ya existe en el mismo grupo o subgrupo del plan, no se copia y queda en estado «revisión».')
                    ->schema([
                        Select::make('documento_planificacion_id')
                            ->label('Documento fuente')
                            ->required()
                            ->live()
                            ->options(fn (): array => self::documentosElegibles()
                                ->get()
                                ->mapWithKeys(fn (DocumentoPlanificacion $document): array => [
                                    $document->id => "{$document->nombre} · {$document->anio}",
                                ])
                                ->all())
                            ->default(function ($livewire): ?int {
                                $documentId = $livewire->tableFilters['documento_planificacion_id']['value'] ?? null;
                                if ($documentId !== null && self::documentosElegibles()->whereKey($documentId)->exists()) {
                                    return (int) $documentId;
                                }

                                return self::documentosElegibles()->first()?->id;
                            })
                            ->selectablePlaceholder(false),
                        Select::make('plan_destino_id')
                            ->label('Plan Anual RHD de destino')
                            ->helperText('Déjalo vacío para usar el plan del año del documento (se crea si no existe).')
                            ->options(fn (): array => self::planesGenerales())
                            ->searchable()
                            ->default(fn (): ?int => PlanTrabajo::query()
                                ->where('tipo', PlanTrabajo::TIPO_GENERAL)
                                ->orderByDesc('anio')
                                ->value('id')),
                    ])
                    ->visible(fn (): bool => (auth()->user()?->hasRole('administrador') ?? false)
                        && self::documentosElegibles()->exists())
                    ->action(function (array $data, GenerateAnnualGeneralPlan $generator): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User && $actor->hasRole('administrador'), 403);

                        /** @var DocumentoPlanificacion $document */
                        $document = self::documentosElegibles()->findOrFail($data['documento_planificacion_id']);

                        $destination = filled($data['plan_destino_id'] ?? null)
                            ? PlanTrabajo::query()->find($data['plan_destino_id'])
                            : null;

                        $plan = $generator->generate($document, $actor, $destination);

                        $resumen = $generator->ultimoResumen;
                        $revisadas = (int) ($resumen['revisadas'] ?? 0);
                        $copiadas = (int) ($resumen['copiadas'] ?? 0);

                        Notification::make()
                            ->title("Plan Anual RHD {$plan->anio} guardado")
                            ->body(sprintf(
                                '%d actividades incorporadas. %s',
                                $copiadas,
                                $revisadas > 0
                                    ? "{$revisadas} actividades ya existían en el mismo grupo o subgrupo y quedaron en revisión."
                                    : 'No se encontraron actividades repetidas en el mismo grupo o subgrupo.',
                            ))
                            ->status($revisadas > 0 ? 'warning' : 'success')
                            ->actions([
                                Action::make('ver_plan')
                                    ->label('Ver plan')
                                    ->button()
                                    ->url(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan])),
                                Action::make('ver_revision')
                                    ->label('Ver actividades en revisión')
                                    ->button()
                                    ->color('gray')
                                    ->url(ActividadCandidataResource::getUrl('index', [
                                        'filters' => [
                                            'estado' => ['value' => ActividadCandidata::ESTADO_REVISION],
                                        ],
                                    ]))
                                    ->visible($revisadas > 0),
                            ])
                            ->send();
                    }),
                Action::make('agregarSeleccionadas')
                    ->label('Agregar seleccionadas al plan')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->modalHeading('Agregar las actividades seleccionadas al plan')
                    ->modalDescription('Se agregan al plan elegido todas las actividades marcadas del documento filtrado, aunque no coincidan con la búsqueda; si no estaban aprobadas se aprueban automáticamente. Las repetidas en el mismo grupo o subgrupo quedan en revisión.')
                    ->schema([
                        Select::make('plan_destino_id')
                            ->label('Plan Anual RHD de destino')
                            ->required()
                            ->options(fn (): array => self::planesGenerales())
                            ->searchable()
                            ->default(fn (): ?int => PlanTrabajo::query()
                                ->where('tipo', PlanTrabajo::TIPO_GENERAL)
                                ->orderByDesc('anio')
                                ->value('id')),
                    ])
                    ->visible(fn (): bool => self::puedeRevisar())
                    ->action(fn (array $data, $livewire) => $livewire->agregarSeleccionadasAlPlan($data['plan_destino_id'] ?? null)),
            ]);
    }

    private static function puedeRevisar(): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('update_actividad_candidata') ?? false);
    }

    /**
     * Planes Anuales RHD disponibles como destino de la migración.
     *
     * @return array<int, string>
     */
    private static function planesGenerales(): array
    {
        return PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->orderByDesc('anio')
            ->get()
            ->mapWithKeys(fn (PlanTrabajo $plan): array => [
                $plan->id => "Plan Anual RHD {$plan->anio} · {$plan->estado} · {$plan->actividades()->count()} actividades",
            ])
            ->all();
    }

    private static function documentosElegibles(): Builder
    {
        return DocumentoPlanificacion::query()
            ->whereHas('actividadesCandidatas', fn (Builder $query): Builder => $query
                ->where('estado', ActividadCandidata::ESTADO_APROBADA)
                ->where('seleccionada', true)
                ->whereIn('categoria', ['activity', 'task', 'chapter', 'group']))
            ->orderByDesc('anio')
            ->orderByDesc('id');
    }
}
