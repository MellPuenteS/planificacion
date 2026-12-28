<?php

namespace App\Filament\Resources\Acuerdos\Schemas;

use App\Models\Area;
use App\Models\ConsejoDireccion;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class AcuerdoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información de Trazabilidad')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('numero')
                                ->label('Número')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Automático'),

                            TextInput::make('anio')
                                ->label('Año')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Automático'),

                            Select::make('tipo')
                                ->label('Tipo')
                                ->options([
                                    'general' => 'General',
                                    'permanente' => 'Permanente',
                                    'especifico' => 'Específico',
                                ])
                                ->default('general')
                                ->required(),

                            Select::make('origen')
                                ->label('Origen')
                                ->options([
                                    'consejo' => 'Consejo de Dirección',
                                    'fijo' => 'Acuerdo Fijo (Permanente)',
                                    'traslado' => 'Traslado de año anterior',
                                ])
                                ->default('consejo')
                                ->required(),
                        ]),

                        Grid::make(4)->schema([
                            Toggle::make('es_fijo')
                                ->label('¿Es acuerdo fijo/permanente?')
                                ->default(false)
                                ->live(),

                            TextInput::make('veces_extendido')
                                ->label('Veces extendido')
                                ->disabled()
                                ->dehydrated(false)
                                ->default(0),

                            TextInput::make('veces_no_cumplido')
                                ->label('Veces no cumplido')
                                ->disabled()
                                ->dehydrated(false)
                                ->default(0),

                            DatePicker::make('fecha_cumplimiento_original')
                                ->label('Fecha original de cumplimiento')
                                ->disabled()
                                ->dehydrated(false)
                                ->helperText('No cambia al extender.'),
                        ]),
                    ]),

                Section::make('Datos del Acuerdo')
                    ->schema([
                        Select::make('consejo_direccion_id')
                            ->label('Consejo donde se creó')
                            ->options(function (): array {
                                return ConsejoDireccion::query()
                                    ->where('estado', '!=', 'cancelado')
                                    ->orderByDesc('fecha_hora')
                                    ->limit(5)
                                    ->get()
                                    ->mapWithKeys(fn (ConsejoDireccion $consejo): array => [
                                        $consejo->id => $consejo->fecha_hora->format('d/m/Y H:i').' - '.$consejo->lugar,
                                    ])
                                    ->toArray();
                            })
                            ->searchable()
                            ->required(fn (Get $get) => ! $get('es_fijo'))
                            ->visible(fn (Get $get) => ! $get('es_fijo')),

                        Select::make('area_id')
                            ->label('Área')
                            ->options(fn (): array => Area::options())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('responsable_id', null)),

                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),

                        Select::make('responsable_id')
                            ->label('Responsable')
                            ->options(function (Get $get): array {
                                $areaId = $get('area_id');
                                if (! $areaId) {
                                    return [];
                                }

                                return User::query()
                                    ->where('area_id', $areaId)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->disabled(fn (Get $get): bool => blank($get('area_id')))
                            ->helperText(fn (Get $get): ?string => blank($get('area_id'))
                                ? 'Seleccione primero un área para habilitar este campo.'
                                : null)
                            ->dehydrated(true),
                    ]),

                Section::make('Fechas y Chequeo')
                    ->schema([
                        Grid::make(2)->schema([
                            DatePicker::make('fecha_creacion')
                                ->label('Fecha de creación')
                                ->default(now())
                                ->required(),

                            DatePicker::make('fecha_cumplimiento')
                                ->label('Fecha de cumplimiento')
                                ->required(fn (Get $get) => ! $get('es_fijo'))
                                ->visible(fn (Get $get) => ! $get('es_fijo'))
                                ->live()
                                ->helperText('Al seleccionar la fecha, se sugiere el primer miércoles del mes correspondiente.'),
                        ]),

                        Select::make('consejo_chequeo_id')
                            ->label('Consejo de chequeo (opcional)')
                            ->options(fn (): array => self::opcionesConsejos())
                            ->searchable()
                            ->nullable()
                            ->placeholder('Sin consejo de chequeo')
                            ->live()
                            ->helperText('Si lo deja vacío, al guardar se le pedirá confirmar la creación del consejo sugerido.')
                            ->visible(fn (Get $get) => ! $get('es_fijo'))
                            ->hintAction(
                                Action::make('usar_sugerencia')
                                    ->label('Usar sugerencia')
                                    ->icon('heroicon-m-sparkles')
                                    ->visible(function (Get $get): bool {
                                        if ($get('es_fijo') || blank($get('fecha_cumplimiento'))) {
                                            return false;
                                        }
                                        $sugerido = self::consejoSugerido($get('fecha_cumplimiento'));
                                        return $sugerido !== null && (int) $get('consejo_chequeo_id') !== (int) $sugerido->id;
                                    })
                                    ->action(function (Set $set, Get $get): void {
                                        $sugerido = self::consejoSugerido($get('fecha_cumplimiento'));
                                        if ($sugerido) {
                                            $set('consejo_chequeo_id', $sugerido->id);
                                        }
                                    })
                            )
                            ->hintAction(
                                Action::make('quitar_sugerencia')
                                    ->label('Quitar sugerencia')
                                    ->icon('heroicon-m-x-mark')
                                    ->color('danger')
                                    ->visible(function (Get $get): bool {
                                        if ($get('es_fijo') || blank($get('fecha_cumplimiento'))) {
                                            return false;
                                        }
                                        $sugerido = self::consejoSugerido($get('fecha_cumplimiento'));
                                        return $sugerido !== null && (int) $get('consejo_chequeo_id') === (int) $sugerido->id;
                                    })
                                    ->action(fn (Set $set) => $set('consejo_chequeo_id', null))
                            ),

                        Placeholder::make('sugerencia_consejo')
                            ->label('Sugerencia de consejo de chequeo')
                            ->content(function (Get $get) {
                                if ($get('es_fijo')) {
                                    return new HtmlString('<span style="color: #6b7280; font-size: 12px;">Los acuerdos fijos no tienen fecha de cumplimiento ni consejo de chequeo específico.</span>');
                                }

                                $fecha = $get('fecha_cumplimiento');
                                if (! $fecha) {
                                    return new HtmlString('<span style="color: #6b7280; font-size: 12px;">Seleccione una fecha de cumplimiento para ver la sugerencia.</span>');
                                }

                                $consejo = self::consejoSugerido($fecha);
                                $fechaPrimerMiercoles = self::primerMiercolesParaChequeo($fecha);

                                if (! $consejo) {
                                    $textoFecha = $fechaPrimerMiercoles->format('d/m/Y') . ' 09:00';
                                    return new HtmlString('<span style="color: #f59e0b; font-size: 12px;">No existe consejo ordinario para esta fecha. Al guardar se le pedirá confirmar la creación de un consejo ordinario el ' . $textoFecha . ' en Sala de Consejo de Dirección.</span>');
                                }

                                $texto = $consejo->fecha_hora->format('d/m/Y H:i') . ' - ' . $consejo->lugar;
                                $actual = $get('consejo_chequeo_id');
                                $esActual = (int) $actual === (int) $consejo->id;

                                if ($esActual) {
                                    return new HtmlString('<span style="color: #006233; font-size: 12px; font-weight: 600;">✔ Seleccionado: ' . e($texto) . '</span>');
                                }

                                return new HtmlString('<span style="color: #006233; font-size: 12px; font-weight: 600;">Sugerencia (primer miércoles): ' . e($texto) . '</span>');
                            })
                            ->columnSpanFull()
                            ->visible(fn (Get $get) => ! $get('es_fijo')),
                    ]),

                Section::make('Estado y Observaciones')
                    ->schema([
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'pendiente' => 'Pendiente',
                                'en_proceso' => 'En proceso',
                                'no_cumplido' => 'No cumplido',
                                'cumplido' => 'Cumplido',
                                'permanente' => 'Permanente',
                                'trasladado' => 'Trasladado',
                            ])
                            ->default('pendiente')
                            ->required(),

                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function opcionesConsejos(): array
    {
        return ConsejoDireccion::query()
            ->where('tipo', 'ordinario')
            ->where('estado', '!=', 'cancelado')
            ->orderBy('fecha_hora')
            ->get()
            ->mapWithKeys(fn (ConsejoDireccion $consejo): array => [
                $consejo->id => $consejo->fecha_hora->format('d/m/Y H:i').' - '.$consejo->lugar,
            ])
            ->toArray();
    }

    /**
     * Calcula el primer miércoles del mes correspondiente a la fecha de cumplimiento.
     * Si el primer miércoles ya pasó, usa el primer miércoles del mes siguiente.
     */
    public static function primerMiercolesParaChequeo(string $fecha): Carbon
    {
        $fechaCumplimiento = Carbon::parse($fecha);
        $anio = $fechaCumplimiento->year;
        $mes = $fechaCumplimiento->month;

        $primerMiercoles = self::primerMiercolesDelMes($anio, $mes);

        if ($primerMiercoles->lt($fechaCumplimiento)) {
            $siguienteMes = $fechaCumplimiento->copy()->addMonthNoOverflow();
            $primerMiercoles = self::primerMiercolesDelMes($siguienteMes->year, $siguienteMes->month);
        }

        return $primerMiercoles->setTime(9, 0);
    }

    private static function primerMiercolesDelMes(int $anio, int $mes): Carbon
    {
        $fecha = Carbon::create($anio, $mes, 1, 9, 0, 0);

        while ($fecha->dayOfWeek !== Carbon::WEDNESDAY) {
            $fecha->addDay();
        }

        return $fecha;
    }

    /**
     * Busca un consejo ordinario existente en la ventana de chequeo.
     * Si no existe, devuelve null.
     */
    public static function consejoSugerido(?string $fecha): ?ConsejoDireccion
    {
        if (blank($fecha)) {
            return null;
        }

        $fechaLimite = Carbon::parse($fecha)->subDays((int) config('planificacion.ventana_chequeo_dias', 7));

        return ConsejoDireccion::query()
            ->where('fecha_hora', '>=', $fechaLimite)
            ->where('tipo', 'ordinario')
            ->where('estado', '!=', 'cancelado')
            ->orderBy('fecha_hora')
            ->first();
    }
}