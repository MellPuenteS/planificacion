<?php

use App\Models\ActividadCandidata;
use Filament\Actions\Action; // 🔑 Para los botones
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification; // 🔑 Para los mensajes de los botones
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component implements HasActions, HasSchemas, HasTable {
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;
        #[On('toggle-seleccion')]
    public function handleToggleSeleccion(int $id, bool $state): void
    {
        $this->toggleSeleccion($id, $state);
    }

    private const CATEGORIAS_SELECCIONABLES = ['chapter', 'group', 'activity', 'task'];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ActividadCandidata::query()
                    ->with(['parent', 'children', 'ocurrencias'])
                    ->orderBy('documento_planificacion_id')
                    ->orderBy('orden')
            )
            ->extraAttributes(['class' => 'fi-ta-table-custom'])
            ->columns([
                ViewColumn::make('actividad')
                    ->label('Actividad (nivel)')
                    ->view('filament.tables.columns.tree-activity')
                    ->searchable(),

                ...collect(range(1, 12))->map(function ($month) {
                    return ViewColumn::make("month_{$month}")
                        ->label(Carbon::create()->month($month)->translatedFormat('M'))
                        ->view('filament.tables.columns.month-cell', ['month' => $month])
                        ->width('40px')
                        ->alignment('center');
                })->toArray(),

                TextColumn::make('estado')
                    ->badge(),
            ])
            ->filters([
                // Aquí puedes poner los filtros que tenías (documento_planificacion_id, estado, etc.)
            ])
            ->toolbarActions([
                // 🔑 AQUÍ RECUPERAMOS LOS BOTONES
                Action::make('marcarCoincidencias')
                    ->label('Marcar coincidencias')
                    ->icon('heroicon-o-check')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(fn () => $this->descripcionMarcarCoincidencias())
                    ->action(fn () => $this->marcarCoincidencias(true)),

                Action::make('desmarcar')
                    ->label('Desmarcar')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(fn () => $this->descripcionDesmarcarCoincidencias())
                    ->action(fn () => $this->marcarCoincidencias(false)),

                Action::make('aprobarIncluidas')
                    ->label('Aprobar Incluidas')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn () => $this->descripcionAprobarIncluidas())
                    ->action(fn () => $this->aprobarIncluidas()),
            ])
            ->recordActions([
                // Aquí puedes poner las acciones de Editar, etc.
            ]);
    }

    public function toggleSeleccion(int $recordId, bool $state): void
    {
        $user = auth()->user();
        if (! $user instanceof \App\Models\User || ! $user->can('update_actividad_candidata')) {
            abort(403);
        }

        $record = ActividadCandidata::find($recordId);
        if (! $record || $record->estado === ActividadCandidata::ESTADO_GENERADA) {
            return;
        }

        DB::transaction(function () use ($record, $state) {
            $record->update([
                'seleccion' => $state ? 'manual' : 'no',
                'seleccionada' => $state,
            ]);

            $ruta = $record->ruta;
            if (is_string($ruta) && $ruta !== '') {
                ActividadCandidata::query()
                    ->where('documento_planificacion_id', $record->documento_planificacion_id)
                    ->where('ruta', 'like', $ruta.'/%')
                    ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
                    ->update([
                        'seleccionada' => $state,
                        'seleccion' => $state ? 'por_padre' : 'no',
                    ]);
            }
        });
    }

    // =====================================================================
    // LÓGICA DE LOS BOTONES (Traída desde ListActividadCandidatas.php)
    // =====================================================================

    public function marcarCoincidencias(bool $marcar = true): void
    {
        $this->autorizarRevision();
        $query = $this->consultaCoincidencias();

        if ($query === null) return;

        $total = (clone $query)->count();

        if ($total === 0) {
            Notification::make()->title('No hay actividades que coincidan')->warning()->send();
            return;
        }

        $query->update([
            'seleccionada' => $marcar,
            'seleccion' => $marcar ? 'auto' : 'no',
        ]);

        Notification::make()
            ->title($marcar ? "Se marcaron {$total} actividades" : "Se desmarcaron {$total} actividades")
            ->body('Se aplicó a todos los resultados de los filtros.')
            ->success()
            ->send();
    }

    public function aprobarIncluidas(): void
    {
        $user = $this->autorizarRevision();
        $query = $this->consultaAprobables();

        if ($query === null) return;

        $total = (clone $query)->count();

        if ($total === 0) {
            Notification::make()->title('No hay actividades pendientes de aprobar')->warning()->send();
            return;
        }

        $query->update([
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'revisado_por' => $user->id,
            'revisado_en' => now(),
            'revision_nota' => null,
        ]);

        Notification::make()->title("Se aprobaron {$total} actividades")->success()->send();
    }

    public function descripcionMarcarCoincidencias(): string
    {
        $total = $this->consultaCoincidencias()?->count() ?? 0;
        return $total === 0 ? 'No hay actividades que coincidan.' : "Se marcarán {$total} actividades.";
    }

    public function descripcionDesmarcarCoincidencias(): string
    {
        $total = $this->consultaCoincidencias()?->count() ?? 0;
        return $total === 0 ? 'No hay actividades que coincidan.' : "Se desmarcarán {$total} actividades.";
    }

    public function descripcionAprobarIncluidas(): string
    {
        $total = $this->consultaAprobables()?->count() ?? 0;
        return $total === 0 ? 'No hay actividades pendientes.' : "Se aprobarán {$total} actividades.";
    }

    private function consultaCoincidencias(): ?Builder
    {
        $query = $this->getFilteredTableQuery();
        if ($query === null) return null;

        return $query->reorder()
            ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
            ->whereIn('categoria', self::CATEGORIAS_SELECCIONABLES);
    }

    private function consultaAprobables(): ?Builder
    {
        $query = $this->getFilteredTableQuery();
        if ($query === null) return null;

        return $query->reorder()
            ->where('estado', ActividadCandidata::ESTADO_PENDIENTE)
            ->where('seleccionada', true)
            ->whereIn('categoria', ['activity', 'task']);
    }

    private function autorizarRevision(): \App\Models\User
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof \App\Models\User && $user->hasRole('administrador') && $user->can('update_actividad_candidata'),
            403
        );
        return $user;
    }
};
?>

<div>
    {{ $this->table }}
</div>