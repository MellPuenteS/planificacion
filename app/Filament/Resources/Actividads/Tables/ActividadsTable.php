<?php

namespace App\Filament\Resources\Actividads\Tables;

use App\Models\Actividad;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\CommaSeparatedTableSearch;
use App\Services\Hierarchy\ActivityAssignmentService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ActividadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Buscar… (separa varios términos con comas)')
            ->searchUsing(fn (Builder $query, string $search) => CommaSeparatedTableSearch::apply($query, $search, $table))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['parent', 'children', 'ocurrencias', 'planTrabajo'])
                ->orderBy('plan_trabajo_id')
                ->orderBy('orden'))
            ->extraAttributes(['class' => 'fi-ta-table-custom fi-ta-table-plan-anual'])
            ->columns([
                ViewColumn::make('descripcion')
                    ->label('Actividad (nivel)')
                    ->view('filament.tables.columns.tree-activity')
                    ->width('20rem')
                    ->searchable(),
                ...collect(range(1, 12))->map(function (int $month): ViewColumn {
                    return ViewColumn::make("month_{$month}")
                        ->label(Carbon::create()->month($month)->translatedFormat('M'))
                        ->view('filament.tables.columns.month-cell', ['month' => $month])
                        ->width('40px')
                        ->alignment('center');
                })->all(),
                TextColumn::make('hora_inicio')
                    ->label('Hora')
                    ->state(fn (Actividad $record): ?string => $record->horaFormateada())
                    ->placeholder('—')
                    ->width('100px'),
                TextColumn::make('lugar')
                    ->label('Lugar')
                    ->placeholder('—')
                    ->limit(30)
                    ->width('110px'),
                TextColumn::make('dirige')
                    ->label('Dirige')
                    ->placeholder('—')
                    ->limit(30)
                    ->width('130px'),
                TextColumn::make('participantes')
                    ->label('Participantes')
                    ->placeholder('—')
                    ->limit(30)
                    ->width('140px'),
            ])
            ->filters([
                SelectFilter::make('anio')
                    ->label('Año del Plan Anual RHD')
                    ->options(fn (): array => self::aniosDisponibles())
                    ->default(fn (): ?int => self::anioPorDefecto())
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas(
                            'planTrabajo',
                            fn (Builder $planQuery): Builder => $planQuery->where('anio', $data['value']),
                        )
                        : $query),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make()
                    ->tooltip('Editar actividad')
                    ->iconButton(),
                Action::make('asignar')
                    ->label('Asignar')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->tooltip('Asignar actividad a un trabajador')
                    ->iconButton()
                    ->color('info')
                    ->modalHeading('Asignar actividad a un trabajador')
                    ->modalDescription('La actividad se copiará al plan individual del trabajador seleccionado. Si ya existe una asignación previa, se avisará.')
                    ->schema([
                        Select::make('destinatario_id')
                            ->label('Trabajador destino')
                            ->options(fn (): array => User::query()
                                ->where('id', '!=', auth()->id())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Toggle::make('forzar_duplicado')
                            ->label('Forzar asignación si ya existe')
                            ->helperText('Si el trabajador ya tiene esta actividad asignada, se creará una copia de todos modos.')
                            ->default(false),
                    ])
                    ->action(function (Actividad $record, array $data): void {
                        $service = app(ActivityAssignmentService::class);

                        try {
                            $resultado = $service->asignar(
                                auth()->user(),
                                $record,
                                User::find($data['destinatario_id']),
                                (bool) ($data['forzar_duplicado'] ?? false),
                            );

                            if ($resultado['status'] === 'asignada_directamente') {
                                Notification::make()
                                    ->title('Asignación exitosa')
                                    ->body($resultado['mensaje'])
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Solicitud enviada')
                                    ->body($resultado['mensaje'])
                                    ->warning()
                                    ->send();
                            }
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Error al asignar')
                                ->body((string) collect($exception->errors())->flatten()->first())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn (Actividad $record): bool => $record->planTrabajo?->tipo === PlanTrabajo::TIPO_GENERAL),
            ])
            ->recordActionsColumnLabel('Acciones')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
                ]),
            ]);
    }

    /**
     * Años de los planes anuales RHD que puede ver el usuario actual.
     *
     * @return array<int, string>
     */
    public static function aniosDisponibles(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        return PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->visibleTo($user)
            ->orderByDesc('anio')
            ->pluck('anio')
            ->mapWithKeys(fn (mixed $anio): array => [(int) $anio => (string) $anio])
            ->all();
    }

    /**
     * Año del plan más reciente, que se muestra por defecto.
     */
    public static function anioPorDefecto(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        $anio = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->visibleTo($user)
            ->max('anio');

        return $anio !== null ? (int) $anio : null;
    }
}
