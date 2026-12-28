<?php

namespace App\Filament\Resources\PlanAnualesGenerales\RelationManagers;

use App\Filament\Resources\Actividads\Schemas\ActividadForm;
use App\Models\Actividad;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Services\CommaSeparatedTableSearch;
use App\Services\EnsurePlanEstructura;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ActividadesRelationManager extends RelationManager
{
    protected static string $relationship = 'actividades';

    protected static ?string $title = 'Actividades';

    public function form(Schema $schema): Schema
    {
        return $schema->components(ActividadForm::components());
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->defaultSort('orden')
            ->searchPlaceholder('Buscar… (separa varios términos con comas)')
            ->searchUsing(fn (Builder $query, string $search) => CommaSeparatedTableSearch::apply($query, $search, $table))
            // 🔑 1. Cargar relaciones para el árbol y ocurrencias
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['planTrabajo', 'ocurrencias', 'parent', 'children'])
            )
            // 🔑 2. Aplicar la clase CSS para los bordes y el scroll
            ->extraAttributes(['class' => 'fi-ta-table-custom fi-ta-table-plan-anual'])
            ->columns([
                TextColumn::make('numero_fuente')
                    ->label('N.º')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                // 🔑 3. Columna del Árbol (usa el mismo Blade)
                ViewColumn::make('descripcion')
                    ->label('Actividad (nivel)')
                    ->view('filament.tables.columns.tree-activity')
                    ->searchable(),

                // 🔑 4. Las 12 columnas de meses dinámicas
                ...collect(range(1, 12))->map(function ($month) {
                    return ViewColumn::make("month_{$month}")
                        ->label(Carbon::create()->month($month)->translatedFormat('M'))
                        ->view('filament.tables.columns.month-cell', ['month' => $month])
                        ->width('40px')
                        ->alignment('center');
                })->toArray(),

                TextColumn::make('hora_inicio')
                    ->label('Hora')
                    ->state(fn (Actividad $record): ?string => $record->horaFormateada())
                    ->placeholder('—'),

                TextColumn::make('lugar')
                    ->label('Lugar')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('dirige')
                    ->label('Dirige')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('participantes')
                    ->label('Participantes')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->filters([
                SelectFilter::make('capitulo')
                    ->label('Capítulo')
                    ->options(fn (): array => $this->capituloOptions())
                    ->searchable(),
                SelectFilter::make('grupo')
                    ->label('Grupo')
                    ->options(fn (): array => $this->grupoOptions())
                    ->searchable(),
                SelectFilter::make('nivel')
                    ->label('Nivel')
                    ->options([
                        'capitulo' => 'Capítulo (estructura)',
                        'grupo' => 'Grupo (estructura)',
                        'subgrupo' => 'Subgrupo (estructura)',
                        'actividad' => 'Actividad',
                        'subactividad' => 'Subactividad',
                    ]),
            ])
            ->headerActions([
                Action::make('agregarActividad')
                    ->label('Agregar actividad')
                    ->icon('heroicon-o-plus')
                    ->tooltip('Agregar actividad al plan')
                    ->iconButton()
                    ->color('success')
                    ->modalHeading('Agregar actividad al plan')
                    ->modalDescription('Elige el capítulo y el grupo donde quedará la actividad.')
                    ->schema($this->actividadSchema())
                    ->action($this->agregarActividad(...))
                    ->visible(fn (): bool => (auth()->user()?->can('update_plan_trabajo') ?? false)),
            ])
            ->recordActions([
                Action::make('crearGrupo')
                    ->label('Crear grupo')
                    ->icon('heroicon-o-folder-plus')
                    ->tooltip('Crear grupo en este capítulo')
                    ->iconButton()
                    ->color('success')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del grupo')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(fn (array $data, Actividad $record) => $this->crearGrupo($record, $data))
                    ->visible(fn (?Actividad $record): bool => $record?->nivel === EstructuraPlanAnualNodo::NIVEL_CAPITULO
                        && $record->solo_lectura
                        && (auth()->user()?->can('update_plan_trabajo') ?? false)),
                Action::make('agregarActividadAqui')
                    ->label('Agregar actividad aquí')
                    ->icon('heroicon-o-plus')
                    ->tooltip('Agregar actividad en este capítulo o grupo')
                    ->iconButton()
                    ->color('success')
                    ->fillForm(fn (?Actividad $record): array => [
                        'capitulo_id' => $record?->nivel === EstructuraPlanAnualNodo::NIVEL_CAPITULO
                            ? $record->estructura_nodo_id
                            : EstructuraPlanAnualNodo::query()
                                ->availableForPlan($this->getOwnerRecord())
                                ->whereKey($record?->estructura_nodo_id)
                                ->value('parent_id'),
                        'grupo_id' => $record?->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                            ? $record->estructura_nodo_id
                            : null,
                    ])
                    ->schema($this->actividadSchema())
                    ->action($this->agregarActividad(...))
                    ->visible(fn (?Actividad $record): bool => (bool) ($record?->solo_lectura)
                        && in_array($record?->nivel, [
                            EstructuraPlanAnualNodo::NIVEL_CAPITULO,
                            EstructuraPlanAnualNodo::NIVEL_GRUPO,
                        ], true)
                        && (auth()->user()?->can('update_plan_trabajo') ?? false)),
                Action::make('editarDistintivo')
                    ->label('Editar distintivo')
                    ->icon('heroicon-o-tag')
                    ->tooltip('Editar el distintivo del grupo')
                    ->iconButton()
                    ->fillForm(fn (Actividad $record): array => [
                        'distintivo' => $record->distintivo,
                    ])
                    ->schema([
                        TextInput::make('distintivo')
                            ->label('Distintivo')
                            ->maxLength(100)
                            ->helperText('Se muestra junto al nombre del grupo; el nombre original no cambia.'),
                    ])
                    ->action(function (array $data, Actividad $record): void {
                        $plan = $this->getOwnerRecord();

                        abort_unless(auth()->user()?->can('update_plan_trabajo') ?? false, 403);
                        abort_unless($plan instanceof PlanTrabajo
                            && $plan->tipo === PlanTrabajo::TIPO_GENERAL
                            && $record->plan_trabajo_id === $plan->id
                            && $record->solo_lectura
                            && $record->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO, 404);

                        $record->update([
                            'distintivo' => filled($data['distintivo'] ?? null)
                                ? trim((string) $data['distintivo'])
                                : null,
                        ]);
                    })
                    ->visible(fn (?Actividad $record): bool => $record?->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                        && $record->solo_lectura
                        && (auth()->user()?->can('update_plan_trabajo') ?? false)),
                EditAction::make()
                    ->tooltip('Editar actividad')
                    ->iconButton()
                    ->visible(fn (?Actividad $record): bool => $record !== null && ! $record->solo_lectura),
                Action::make('ubicarEnCapituloGrupo')
                    ->label('Ubicar en capítulo/grupo')
                    ->icon('heroicon-o-folder-plus')
                    ->tooltip('Ubicar actividad en capítulo o grupo')
                    ->iconButton()
                    ->color('gray')
                    ->modalHeading('Ubicar actividad en el plan')
                    ->modalDescription('Elige el capítulo y, si corresponde, el grupo donde quedará la actividad.')
                    ->schema($this->ubicacionSchema())
                    ->action(function (array $data, Actividad $record): void {
                        $this->ubicarActividad($record, $data);
                    })
                    ->visible(fn (?Actividad $record): bool => $this->esActividadSinUbicar($record)
                        && (auth()->user()?->can('update_plan_trabajo') ?? false)),
                DeleteAction::make()
                    ->tooltip('Eliminar actividad')
                    ->iconButton()
                    ->visible(fn (?Actividad $record): bool => $record !== null && ! $record->solo_lectura),
            ])
            ->recordActionsColumnLabel('Acciones');
    }

    /**
     * Formulario compartido por la acción del encabezado y por la de cada
     * fila: capítulo y grupo de la estructura fija, más los datos de la
     * actividad.
     *
     * @return list<Component>
     */
    private function actividadSchema(): array
    {
        return [
            Select::make('capitulo_id')
                ->label('Capítulo')
                ->options(fn (): array => $this->capituloNodos()->pluck('nombre', 'id')->all())
                ->live()
                ->required()
                ->searchable()
                ->placeholder('Selecciona un capítulo'),
            Select::make('grupo_id')
                ->label('Grupo')
                ->options(fn (callable $get): array => $this->grupoNodos($get('capitulo_id'))->pluck('nombre', 'id')->all())
                ->live()
                ->required()
                ->searchable()
                ->placeholder('Selecciona un grupo'),
            Textarea::make('descripcion')
                ->label('Actividad')
                ->required()
                ->rows(3)
                ->maxLength(2000),
            Select::make('estado')
                ->label('Estado')
                ->options([
                    'pendiente' => 'Pendiente',
                    'cumplida' => 'Cumplida',
                    'incumplida' => 'Incumplida',
                    'suspendida' => 'Suspendida',
                    'pospuesta' => 'Pospuesta',
                ])
                ->default('pendiente')
                ->required(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function crearGrupo(Actividad $chapterActivity, array $data): void
    {
        abort_unless(auth()->user()?->can('update_plan_trabajo') ?? false, 403);

        $plan = $this->getOwnerRecord();
        $name = trim((string) ($data['nombre'] ?? ''));

        if (! $plan instanceof PlanTrabajo
            || $plan->tipo !== PlanTrabajo::TIPO_GENERAL
            || $chapterActivity->plan_trabajo_id !== $plan->id
            || ! $chapterActivity->solo_lectura
            || $chapterActivity->nivel !== EstructuraPlanAnualNodo::NIVEL_CAPITULO
            || $name === '') {
            abort(404);
        }

        $chapter = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->whereNull('plan_trabajo_id')
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->find($chapterActivity->estructura_nodo_id);

        if (! $chapter instanceof EstructuraPlanAnualNodo) {
            throw ValidationException::withMessages([
                'nombre' => 'No se encontró el capítulo seleccionado.',
            ]);
        }

        DB::transaction(function () use ($plan, $chapter, $name): void {
            EstructuraPlanAnualNodo::query()
                ->whereKey($chapter->id)
                ->lockForUpdate()
                ->firstOrFail();

            $key = sha1(Str::of($name)
                ->ascii()
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', ' ')
                ->squish()
                ->toString());
            $siblings = EstructuraPlanAnualNodo::query()
                ->availableForPlan($plan)
                ->where('parent_id', $chapter->id);
            $occurrence = (int) (clone $siblings)
                ->where('clave', $key)
                ->max('ocurrencia') + 1;
            $order = (int) (clone $siblings)->max('orden') + 1;
            $segment = mb_substr(Str::slug($name), 0, 60) ?: 'grupo';
            $route = trim((string) $chapter->ruta, '/')."/{$segment}-plan-{$plan->id}-{$occurrence}";

            EstructuraPlanAnualNodo::query()->create([
                'plan_trabajo_id' => $plan->id,
                'parent_id' => $chapter->id,
                'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
                'nombre' => $name,
                'clave' => $key,
                'ocurrencia' => $occurrence,
                'orden' => $order,
                'ruta' => $route,
                'activo' => true,
            ]);

            app(EnsurePlanEstructura::class)->ensure($plan);
        });

        Notification::make()
            ->title('Grupo creado')
            ->body("Se agregó «{$name}» al capítulo «{$chapter->nombre}».")
            ->success()
            ->send();
    }

    /**
     * @return list<Component>
     */
    private function ubicacionSchema(): array
    {
        return [
            Select::make('capitulo_id')
                ->label('Capítulo')
                ->options(fn (): array => $this->capituloNodos()->pluck('nombre', 'id')->all())
                ->live()
                ->required()
                ->searchable()
                ->placeholder('Selecciona un capítulo'),
            Select::make('grupo_id')
                ->label('Grupo (opcional)')
                ->options(fn (callable $get): array => $this->gruposDeCapitulo($get('capitulo_id'))
                    ->pluck('nombre', 'id')
                    ->all())
                ->live()
                ->searchable()
                ->placeholder('Directamente bajo el capítulo'),
        ];
    }

    /**
     * Ubica una actividad importada sin contexto dentro de la estructura fija
     * y actualiza las rutas de sus descendientes para que el árbol siga plegándose.
     *
     * @param  array<string, mixed>  $data
     */
    private function ubicarActividad(Actividad $record, array $data): void
    {
        abort_unless(auth()->user()?->can('update_plan_trabajo') ?? false, 403);

        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo
            || $plan->tipo !== PlanTrabajo::TIPO_GENERAL
            || $record->plan_trabajo_id !== $plan->id) {
            abort(404);
        }

        if (! $this->esActividadSinUbicar($record)) {
            throw ValidationException::withMessages([
                'record' => 'Solo se pueden ubicar actividades que todavía no tienen capítulo ni grupo.',
            ]);
        }

        $chapter = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->find($data['capitulo_id'] ?? null);

        if (! $chapter instanceof EstructuraPlanAnualNodo) {
            throw ValidationException::withMessages([
                'capitulo_id' => 'Selecciona un capítulo válido.',
            ]);
        }

        $group = null;

        if (filled($data['grupo_id'] ?? null)) {
            $group = EstructuraPlanAnualNodo::query()
                ->activos()
                ->availableForPlan($plan)
                ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
                ->where('parent_id', $chapter->id)
                ->find($data['grupo_id']);

            if (! $group instanceof EstructuraPlanAnualNodo) {
                throw ValidationException::withMessages([
                    'grupo_id' => 'Selecciona un grupo que pertenezca al capítulo.',
                ]);
            }
        }

        $destination = $group ?? $chapter;
        $parent = $plan->actividades()
            ->where('estructura_nodo_id', $destination->id)
            ->where('solo_lectura', true)
            ->first();

        if (! $parent instanceof Actividad) {
            throw ValidationException::withMessages([
                'capitulo_id' => 'No se encontró la estructura del plan para ese destino.',
            ]);
        }

        DB::transaction(function () use ($record, $plan, $chapter, $group, $destination, $parent): void {
            $activity = Actividad::query()
                ->where('plan_trabajo_id', $plan->id)
                ->lockForUpdate()
                ->findOrFail($record->id);

            if (! $this->esActividadSinUbicar($activity)) {
                throw ValidationException::withMessages([
                    'record' => 'La actividad ya fue ubicada. Actualiza la página e inténtalo de nuevo.',
                ]);
            }

            $parentRoute = trim((string) $parent->ruta, '/');
            $rootRoute = trim(
                ($parentRoute !== '' ? $parentRoute.'/' : '').'actividad-'.$activity->id,
                '/',
            );

            if (mb_strlen($rootRoute) > 512) {
                throw ValidationException::withMessages([
                    'record' => 'No se pudo ubicar la actividad porque la ruta del árbol es demasiado larga.',
                ]);
            }

            $location = [
                'capitulo' => $chapter->nombre,
                'grupo' => $group?->nombre,
                'subgrupo' => null,
                'estructura_nodo_id' => $destination->id,
            ];

            $activity->update([
                ...$location,
                'parent_id' => $parent->id,
                'ruta' => $rootRoute,
            ]);

            $pendingParents = [[$activity->id, $rootRoute]];

            while ($pendingParents !== []) {
                [$parentId, $parentPath] = array_shift($pendingParents);
                $children = Actividad::query()
                    ->where('plan_trabajo_id', $plan->id)
                    ->where('parent_id', $parentId)
                    ->orderBy('orden')
                    ->orderBy('id')
                    ->get();

                foreach ($children as $child) {
                    $segment = $child->nivel === 'subactividad' ? 'subactividad' : 'actividad';
                    $childRoute = "{$parentPath}/{$segment}-{$child->id}";

                    if (mb_strlen($childRoute) > 512) {
                        throw ValidationException::withMessages([
                            'record' => 'No se pudo ubicar la actividad porque una ruta descendiente es demasiado larga.',
                        ]);
                    }

                    $child->update([
                        ...$location,
                        'ruta' => $childRoute,
                    ]);
                    $pendingParents[] = [$child->id, $childRoute];
                }
            }
        });

        Notification::make()
            ->title('Actividad ubicada')
            ->body($group instanceof EstructuraPlanAnualNodo
                ? "Quedó en «{$chapter->nombre} → {$group->nombre}»."
                : "Quedó directamente en «{$chapter->nombre}».")
            ->success()
            ->send();
    }

    private function esActividadSinUbicar(?Actividad $record): bool
    {
        return $record !== null
            && ! $record->solo_lectura
            && $record->parent_id === null
            && $record->estructura_nodo_id === null
            && blank($record->capitulo)
            && blank($record->grupo);
    }

    /**
     * Crea la actividad colgándola del nodo de estructura elegido.
     *
     * @param  array<string, mixed>  $data
     */
    private function agregarActividad(array $data): void
    {
        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return;
        }

        if ($plan->tipo !== PlanTrabajo::TIPO_GENERAL) {
            abort(404);
        }

        $capitulo = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->find($data['capitulo_id'] ?? null);
        $grupo = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->find($data['grupo_id'] ?? null);

        if (! $capitulo instanceof EstructuraPlanAnualNodo) {
            throw ValidationException::withMessages(['capitulo_id' => 'Selecciona un capítulo.']);
        }

        if (! $grupo instanceof EstructuraPlanAnualNodo) {
            throw ValidationException::withMessages(['grupo_id' => 'Selecciona un grupo.']);
        }

        if ($grupo->parent_id !== $capitulo->id) {
            throw ValidationException::withMessages([
                'grupo_id' => 'El grupo elegido no pertenece al capítulo seleccionado.',
            ]);
        }

        $parent = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', $grupo->id)
            ->where('solo_lectura', true)
            ->first();

        $descripcion = trim((string) ($data['descripcion'] ?? ''));

        if ($descripcion === '') {
            throw ValidationException::withMessages(['descripcion' => 'Escribe la actividad.']);
        }

        $duplicada = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('parent_id', $parent?->id)
            ->pluck('descripcion')
            ->contains(fn (?string $otra): bool => $this->clave($otra) === $this->clave($descripcion));

        if ($duplicada) {
            Notification::make()
                ->title('La actividad ya existe en este grupo')
                ->body('No se agregó una copia. Edita la actividad existente si necesitas cambiarla.')
                ->warning()
                ->send();

            return;
        }

        Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'capitulo' => $capitulo->nombre,
            'grupo' => $grupo->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                ? $grupo->nombre
                : ($grupo->parent?->nombre ?? $capitulo->nombre),
            'subgrupo' => $grupo->nivel === EstructuraPlanAnualNodo::NIVEL_SUBGRUPO
                ? $grupo->nombre
                : null,
            'descripcion' => $descripcion,
            'objetivo_id' => $data['objetivo_id'] ?? null,
            'nivel' => 'actividad',
            'estructura_nodo_id' => $grupo->id,
            'parent_id' => $parent?->id,
            'orden' => (int) (Actividad::query()
                ->where('plan_trabajo_id', $plan->id)
                ->max('orden') ?? 0) + 1,
            'estado' => $data['estado'] ?? 'pendiente',
            'solo_lectura' => false,
        ]);

        Notification::make()
            ->title('Actividad agregada')
            ->body("Quedó en «{$capitulo->nombre} → {$grupo->nombre}».")
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, EstructuraPlanAnualNodo>
     */
    private function capituloNodos(): Collection
    {
        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return collect();
        }

        return EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();
    }

    /**
     * Grupos disponibles dentro del capítulo indicado.
     *
     * @return Collection<int, EstructuraPlanAnualNodo>
     */
    private function grupoNodos(mixed $capituloId): Collection
    {
        if (blank($capituloId)) {
            return collect();
        }

        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return collect();
        }

        return EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->where('parent_id', $capituloId)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, EstructuraPlanAnualNodo>
     */
    private function gruposDeCapitulo(mixed $capituloId): Collection
    {
        if (blank($capituloId)) {
            return collect();
        }

        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return collect();
        }

        return EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->where('parent_id', $capituloId)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    private function capituloOptions(): array
    {
        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return [];
        }

        return Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->whereNotNull('capitulo')
            ->distinct()
            ->orderBy('capitulo')
            ->pluck('capitulo', 'capitulo')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function grupoOptions(): array
    {
        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanTrabajo) {
            return [];
        }

        return Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->whereNotNull('grupo')
            ->distinct()
            ->orderBy('grupo')
            ->pluck('grupo', 'grupo')
            ->all();
    }

    private function clave(?string $texto): string
    {
        $normalizado = mb_strtolower(trim((string) $texto));

        $normalizado = strtr($normalizado, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/u', ' ', $normalizado));
    }
}
