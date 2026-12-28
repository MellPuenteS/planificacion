<?php

namespace App\Filament\Resources\ConsejoDireccions\Schemas;

use App\Models\Area;
use App\Models\PlanTema;
use App\Models\PlantillaConsejoAcuerdo;
use App\Models\PlantillaConsejoPunto;
use Carbon\Carbon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

 // 🔑 IMPORTANTE: Para la validación unique

class ConsejoDireccionForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();

        return $schema
            ->components([
                Wizard::make([
                    // PASO 1: DATOS GENERALES
                    Wizard\Step::make('Datos Generales')
                        ->icon('heroicon-o-information-circle')
                        ->schema([
                            DateTimePicker::make('fecha_hora')
                                ->label('Fecha y hora')
                                ->required()
                                // 🔑 VALIDACIÓN: Evitar consejos duplicados en la misma fecha/hora
                                ->rules([
                                    Rule::unique('consejos_direccion', 'fecha_hora')
                                        ->ignore($record?->id),
                                ])
                                ->validationMessages([
                                    'unique' => 'Ya existe un consejo de dirección programado para esta fecha y hora.',
                                ]),
                            TextInput::make('lugar')->label('Lugar')->maxLength(255)->required(),
                            Select::make('tipo')->label('Tipo de consejo')->options([
                                'ordinario' => 'Ordinario',
                                'extraordinario' => 'Extraordinario',
                            ])->default('ordinario')->required(),
                            Select::make('estado')->label('Estado')->options([
                                'programado' => 'Programado',
                                'realizado' => 'Realizado',
                                'cancelado' => 'Cancelado',
                            ])->default('programado')->required(),
                        ])->columns(2),

                    // PASO 2: PLAN DE TEMAS (Solo el componente Livewire)
                    Wizard\Step::make('Plan de Temas')
                        ->icon('heroicon-o-list-bullet')
                        ->schema([
                            Livewire::make('temas-consejo')
                                ->key('temas-consejo')
                                ->data(['consejoId' => $record?->id])
                                ->columnSpanFull(),
                        ]),

                    // PASO 3: CONFIRMACIÓN (Lectura directa de sesión/BD)
                    Wizard\Step::make('Confirmación')
                        ->icon('heroicon-o-check-circle')
                        ->schema([
                            Placeholder::make('resumen_completo')
                                ->hiddenLabel()
                                ->content(function (Get $get) use ($record) {
                                    $fechaRaw = $get('fecha_hora');
                                    $fecha = $fechaRaw ? Carbon::parse($fechaRaw)->translatedFormat('l d \d\e F \d\e Y · H:i') : 'Sin fecha';
                                    $lugar = $get('lugar') ?? 'Sin lugar';
                                    $tipo = $get('tipo') ?? 'Sin tipo';
                                    $estado = $get('estado') ?? 'Sin estado';

                                    // 🔑 LECTURA DIRECTA: Si hay record, de la BD; si no, de la sesión
                                    $temasManuales = [];

                                    if ($record) {
                                        // Modo Edición: leer de la BD
                                        $temasManuales = PlanTema::where('consejo_direccion_id', $record->id)
                                            ->orderBy('orden')
                                            ->get()
                                            ->map(fn ($t) => [
                                                'titulo' => $t->titulo,
                                                'categoria' => $t->categoria,
                                                'area' => $t->area?->name ?? 'N/A',
                                            ])
                                            ->toArray();
                                    } else {
                                        // Modo Creación: leer de la sesión
                                        $temasTemporales = session()->get('temas_temporales_'.auth()->id(), []);
                                        $temasManuales = collect($temasTemporales)->map(function ($t) {
                                            return [
                                                'titulo' => $t['titulo'],
                                                'categoria' => $t['categoria'] ?? 'general',
                                                'area' => isset($t['area_id']) ? Area::find($t['area_id'])?->name : 'N/A',
                                            ];
                                        })->toArray();
                                    }

                                    // Temas fijos y acuerdos
                                    $puntosComunes = PlantillaConsejoPunto::activos()->paraArea($record?->area_id)->get();
                                    $acuerdosPermanentes = PlantillaConsejoAcuerdo::activos()->paraArea($record?->area_id)->get();
                                    $totalTemas = count($temasManuales) + $puntosComunes->count();

                                    return new HtmlString(view('filament.partials.consejo-resumen', [
                                        'fecha' => $fecha,
                                        'lugar' => $lugar,
                                        'tipo' => $tipo,
                                        'estado' => $estado,
                                        'puntosComunes' => $puntosComunes,
                                        'temasManuales' => $temasManuales,
                                        'acuerdosPermanentes' => $acuerdosPermanentes,
                                        'totalTemas' => $totalTemas,
                                    ])->render());
                                }),
                        ]),
                ])->columnSpanFull(),
            ]);
    }
}
