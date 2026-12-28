<?php

namespace App\Filament\Resources\ConsejoDireccions\Pages;

use App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource;
use App\Filament\Resources\ConsejoDireccions\Schemas\ConsejoDireccionForm;
use App\Models\Acuerdo;
use App\Models\Area;
use App\Models\ChumanoCargo;
use App\Models\ConsejoDireccion;
use App\Models\Notificacion;
use App\Models\User;
use App\Services\AcuerdoService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ViewConsejoDireccion extends ViewRecord
{
    protected static string $resource = ConsejoDireccionResource::class;

    protected string $view = 'filament.resources.consejo-direccions.pages.view-consejo-direccion-custom';

    public function acuerdosParaChequear()
    {
        return app(AcuerdoService::class)->acuerdosParaChequear($this->record);
    }

    public function getTitle(): string
    {
        return 'Consejo de Dirección';
    }

    public function getBreadcrumb(): string
    {
        return 'Consejo de Dirección';
    }

    private function usuariosParticipantesIds(): array
    {
        $consejo = $this->record;

        $miembros = User::where('es_miembro_consejo', true)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        $invitados = $consejo->invitados()
            ->pluck('users.id')->map(fn ($id) => (int) $id)->all();

        $responsables = $consejo->acuerdos()
            ->whereNotNull('responsable_id')
            ->pluck('responsable_id')->map(fn ($id) => (int) $id)->all();

        $nombresTexto = $consejo->planTemas
            ->pluck('ponente_texto')->filter()
            ->map(fn ($t) => mb_strtolower(trim($t), 'UTF-8'))
            ->unique()->values()->all();

        $ponentesPorNombre = empty($nombresTexto)
            ? []
            : User::all()
                ->filter(fn ($u) => in_array(mb_strtolower(trim($u->name), 'UTF-8'), $nombresTexto, true))
                ->pluck('id')->map(fn ($id) => (int) $id)->all();

        $cargosDeTemas = $consejo->planTemas->pluck('cargo_id')->filter()->unique()->values()->all();
        $cargosMultiples = $consejo->planTemas
            ->pluck('cargos_ids')->filter()
            ->flatMap(fn ($ids) => is_array($ids) ? $ids : [])
            ->unique()->values()->all();

        $cargosPonentes = array_values(array_unique(array_merge($cargosDeTemas, $cargosMultiples)));

        $ponentesPorCargo = [];
        foreach ($cargosPonentes as $cargoId) {
            $usuariosCargo = User::where('cargo_id', $cargoId)->get();
            if ($usuariosCargo->count() === 1) {
                $ponentesPorCargo[] = (int) $usuariosCargo->first()->id;
            }
        }

        return array_values(array_unique(array_merge(
            $miembros, $invitados, $responsables, $ponentesPorNombre, $ponentesPorCargo
        )));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_convocatoria')
                ->label('Nueva Convocatoria')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->modalHeading('Nueva Convocatoria de Consejo')
                ->modalWidth('5xl')
                ->modalSubmitActionLabel('Guardar Convocatoria')
                ->form(fn (Schema $schema) => ConsejoDireccionForm::configure($schema))
                ->action(function (array $data) {
                    $consejo = ConsejoDireccion::create($data);
                    Notification::make()->title('Convocatoria creada correctamente')->success()->send();
                    return redirect(ConsejoDireccionResource::getUrl('index'));
                }),

            Action::make('agregar_invitados')
                ->label('Agregar Invitados')
                ->icon('heroicon-o-user-plus')
                ->color('success')
                ->form([
                    Select::make('area_id')
                        ->label('Área')
                        ->options(Area::pluck('name', 'id')->toArray())
                        ->searchable()->required()->live()
                        ->afterStateUpdated(function (callable $set) {
                            $set('cargo_id', null);
                            $set('invitados', []);
                        }),

                    Select::make('cargo_id')
                        ->label('Cargo')
                        ->options(function (callable $get) {
                            $areaId = $get('area_id');
                            if (! $areaId) {
                                return [];
                            }

                            return ChumanoCargo::whereHas('areas', function ($query) use ($areaId) {
                                $query->where('chumano_areas.id', $areaId);
                            })->pluck('name', 'id')->toArray();
                        })
                        ->searchable()->required()->live()
                        ->afterStateUpdated(function (callable $set) {
                            $set('invitados', []);
                        }),

                    Select::make('invitados')
                        ->label('Trabajadores')
                        ->multiple()->searchable()->required()
                        ->options(function (callable $get) {
                            $areaId = $get('area_id');
                            $cargoId = $get('cargo_id');
                            if (! $areaId || ! $cargoId) {
                                return [];
                            }

                            $excluidos = $this->usuariosParticipantesIds();

                            return User::where('area_id', $areaId)
                                ->where('cargo_id', $cargoId)
                                ->whereNotIn('id', $excluidos)
                                ->pluck('name', 'id')->toArray();
                        }),
                ])
                ->action(function (array $data) {
                    if (empty($data['invitados'])) {
                        Notification::make()->title('No has seleccionado ningún trabajador')->warning()->send();
                        return;
                    }

                    $seleccionados = collect($data['invitados'])->map(fn ($id) => (int) $id);
                    $yaInvitados = $this->record->invitados()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
                    $nuevos = $seleccionados->diff($yaInvitados)->values()->all();

                    if (empty($nuevos)) {
                        Notification::make()->title('Los trabajadores seleccionados ya estaban invitados')->info()->send();
                        return;
                    }

                    $this->record->invitados()->syncWithoutDetaching($nuevos);

                    $fecha = $this->record->fecha_hora->format('d/m/Y H:i');
                    $lugar = $this->record->lugar;

                    foreach (User::whereIn('id', $nuevos)->get() as $user) {
                        Notification::make()
                            ->title('Invitado a Consejo de Dirección')
                            ->body("Ha sido invitado al Consejo de Dirección del {$fecha} en {$lugar}.")
                            ->icon('heroicon-o-envelope')
                            ->info()
                            ->sendToDatabase($user);

                        Notificacion::create([
                            'consejo_direccion_id' => $this->record->id,
                            'acuerdo_id' => null,
                            'usuario_id' => $user->id,
                            'tipo_alerta' => 'invitacion_consejo',
                            'fecha_envio' => now(),
                            'canal' => 'panel',
                            'estado' => Notificacion::ESTADO_PENDIENTE ?? 'pendiente',
                            'mensaje' => "Invitado al Consejo de Dirección del {$fecha} en {$lugar}.",
                        ]);
                    }

                    Notification::make()
                        ->title('Invitados agregados al consejo correctamente')
                        ->body('Se notificó a ' . count($nuevos) . ' invitado(s).')
                        ->success()->send();
                }),

            Action::make('eliminar_invitado')
                ->label('Eliminar invitado')
                ->icon('heroicon-o-user-minus')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Eliminar invitado del consejo')
                ->modalDescription('¿Seguro que desea eliminar a este invitado del consejo?')
                ->action(function (array $arguments) {
                    $userId = (int) ($arguments['user_id'] ?? 0);
                    if (! $userId) {
                        return;
                    }

                    abort_unless(auth()->user()?->hasRole('administrador') ?? false, 403);

                    $this->record->invitados()->detach($userId);

                    Notification::make()->title('Invitado eliminado')->success()->send();
                }),

            Action::make('chequear_acuerdo')
                ->label('Chequear Acuerdo')
                ->modalHeading('Chequear Acuerdo')
                ->modalWidth('2xl')
                ->form(fn (array $arguments) => [
                    Textarea::make('descripcion')
                        ->label('Acuerdo')
                        ->default(fn () => Acuerdo::find($arguments['acuerdo_id'] ?? null)?->descripcion)
                        ->disabled(),

                    Select::make('resultado')
                        ->label('Resultado del chequeo')
                        ->options([
                            'cumplido' => 'Cumplido',
                            'en_proceso' => 'En proceso (reprogramar fecha)',
                            'no_cumplido' => 'No cumplido',
                            'extendido' => 'Extendido (nueva fecha)',
                        ])
                        ->required()->live(),

                    DatePicker::make('nueva_fecha_cumplimiento')
                        ->label('Nueva fecha de cumplimiento')
                        ->visible(fn (Get $get) => in_array($get('resultado'), ['en_proceso', 'extendido'])
                            || ($get('resultado') === 'no_cumplido' && $get('accion_no_cumplido') === 'reprogramar'))
                        ->required(fn (Get $get) => in_array($get('resultado'), ['en_proceso', 'extendido'])
                            || ($get('resultado') === 'no_cumplido' && $get('accion_no_cumplido') === 'reprogramar'))
                        ->minDate(now()->addDay()),

                    Select::make('accion_no_cumplido')
                        ->label('¿Qué hacer con el acuerdo no cumplido?')
                        ->options([
                            'reprogramar' => 'Reprogramar en nuevo consejo con nueva fecha',
                            'trasladar_siguiente_anio' => 'Trasladar al año siguiente',
                        ])
                        ->visible(fn (Get $get) => $get('resultado') === 'no_cumplido')
                        ->required(fn (Get $get) => $get('resultado') === 'no_cumplido')
                        ->live(),

                    Textarea::make('observaciones')->label('Observaciones')->rows(3),
                ])
                ->action(function (array $data, array $arguments): void {
                    abort_unless(auth()->user()?->hasRole('administrador') ?? false, 403);

                    $acuerdo = Acuerdo::findOrFail($arguments['acuerdo_id'] ?? null);

                    try {
                        app(AcuerdoService::class)->chequear($acuerdo, $data, $this->record);

                        Notification::make()
                            ->title('Chequeo registrado')
                            ->body("El acuerdo #{$acuerdo->numero} se marcó como {$data['resultado']}.")
                            ->success()->send();
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()
                            ->title('Error en el chequeo')
                            ->body($e->getMessage())
                            ->danger()->send();
                    }

                    $this->redirect(request()->header('Referer') ?? url()->current());
                }),

            Action::make('exportarPdf')
                ->label('Exportar Orden del Día')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->url(fn () => route('consejos.pdf.orden', $this->record))
                ->openUrlInNewTab()
                ->visible(fn () => auth()->user()->puedeExportarOrdenDelDia()),

            EditAction::make(),
        ];
    }
}