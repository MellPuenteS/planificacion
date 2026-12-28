<?php

namespace App\Filament\Resources\Puntualizacions\Schemas;

use App\Models\Area;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\Puntualizacion;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class PuntualizacionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Período que se puntualiza')
                    ->columns(2)
                    ->schema([
                        Select::make('plan_trabajo_id')
                            ->label('Plan Anual de Actividades (PAA)')
                            ->options(fn (): array => PlanTrabajo::query()
                                ->where('tipo', PlanTrabajo::TIPO_GENERAL)
                                ->orderByDesc('anio')
                                ->get()
                                ->mapWithKeys(fn (PlanTrabajo $plan): array => [
                                    $plan->id => 'PAA '.$plan->anio,
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->placeholder('Sin PAA asociado (propuesta manual)')
                            ->disabledOn('edit')
                            ->helperText('De aquí se copian las actividades planificadas del mes.'),
                        TextInput::make('anio')
                            ->label('Año')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2100)
                            ->default(fn (): int => now()->year)
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('mes')
                            ->label('Mes')
                            ->options(PlanMes::MESES)
                            ->required()
                            ->disabledOn('edit'),
                        Select::make('area_id')
                            ->label('Área')
                            ->options(fn (): array => Area::options())
                            ->searchable()
                            ->preload()
                            ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false)
                            ->required(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                Puntualizacion::ESTADO_BORRADOR => 'Borrador',
                                Puntualizacion::ESTADO_CERRADA => 'Cerrada',
                            ])
                            ->default(Puntualizacion::ESTADO_BORRADOR)
                            ->required(),
                    ]),

                Section::make('Firmas')
                    ->columns(2)
                    ->schema([
                        TextInput::make('elaborado_por')
                            ->label('Nombre del que presenta')
                            ->maxLength(255),
                        TextInput::make('elaborado_por_cargo')
                            ->label('Cargo del que presenta')
                            ->maxLength(255),
                        TextInput::make('aprobado_por')
                            ->label('Nombre del que aprueba')
                            ->maxLength(255),
                        TextInput::make('aprobado_por_cargo')
                            ->label('Cargo del que aprueba')
                            ->maxLength(255),
                    ]),

                Section::make('Cómo se puntualiza')
                    ->description('En la columna Modificación se usa: M = modificada, P = pospuesta, E = eliminada y NT = nueva tarea. Si la tarea se mantiene igual, la modificación queda vacía y se usan los datos planificados.')
                    ->schema([
                        Text::make('Las columnas Planificada, Modificación y Puntualizada reproducen el modelo oficial de puntualización mensual.')
                            ->color('gray'),
                    ]),
            ]);
    }

    public static function valoresIniciales(User $user): array
    {
        return [
            'anio' => now()->year,
            'mes' => now()->month,
            'area_id' => $user->hasRole('administrador') ? null : $user->area_id,
            'estado' => Puntualizacion::ESTADO_BORRADOR,
            'elaborado_por' => $user->name,
            'elaborado_por_cargo' => $user->cargo?->name,
        ];
    }
}
