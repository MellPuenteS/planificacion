<?php

namespace App\Filament\Resources\PlanTrabajos\Schemas;

use App\Models\Area;
use App\Models\PlanTrabajo;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PlanTrabajoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipo')
                    ->label('Tipo de plan')
                    ->default(fn (): ?string => auth()->user()?->hasRole('especialista')
                        ? PlanTrabajo::TIPO_INDIVIDUAL
                        : null)
                    ->live()
                    ->options(fn (): array => auth()->user()?->hasRole('especialista')
                        ? [PlanTrabajo::TIPO_INDIVIDUAL => 'Plan individual']
                        : (auth()->user()?->hasRole('administrador')
                            ? [
                                PlanTrabajo::TIPO_AREA => 'Plan del área',
                                PlanTrabajo::TIPO_INDIVIDUAL => 'Plan individual',
                                PlanTrabajo::TIPO_MENSUAL => 'Plan mensual',
                                PlanTrabajo::TIPO_ANUAL => 'Plan anual',
                            ]
                        : (auth()->user()?->hasRole('director')
                            ? [PlanTrabajo::TIPO_AREA => 'Plan del área']
                            : [PlanTrabajo::TIPO_INDIVIDUAL => 'Plan individual'])))
                    ->required()
                    ->live()
                    ->disabled(fn (): bool => (auth()->user()?->hasRole('especialista') ?? false)
                        || ! (auth()->user()?->hasRole('administrador') ?? false)),

                TextInput::make('anio')
                    ->label('Año')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2100)
                    ->default(fn (): int => now()->year)
                    ->required(),

                Select::make('mes')
                    ->label('Mes')
                    ->options([
                        '01' => 'Enero',
                        '02' => 'Febrero',
                        '03' => 'Marzo',
                        '04' => 'Abril',
                        '05' => 'Mayo',
                        '06' => 'Junio',
                        '07' => 'Julio',
                        '08' => 'Agosto',
                        '09' => 'Septiembre',
                        '10' => 'Octubre',
                        '11' => 'Noviembre',
                        '12' => 'Diciembre',
                    ])

                    ->placeholder('Sin mes asignado')
                    ->visible(fn (Get $get) => $get('tipo') !== PlanTrabajo::TIPO_ANUAL)
                    ->required(fn (Get $get): bool => $get('tipo') !== PlanTrabajo::TIPO_ANUAL &&
                        (auth()->user()?->hasAnyRole(['director', 'especialista']) ?? false)),

                Select::make('area_id')
                    ->label('Área')
                    ->options(fn (): array => Area::options())
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => (auth()->user()?->hasRole('administrador') ?? false)
                        && ! (auth()->user()?->hasRole('especialista') ?? false))
                    ->required(fn (Get $get): bool => (auth()->user()?->hasRole('administrador') ?? false)
                        && ! (auth()->user()?->hasRole('especialista') ?? false)
                        && $get('tipo') !== PlanTrabajo::TIPO_GENERAL),

                Select::make('usuario_id')
                    ->label('Responsable')
                    ->relationship('usuario', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => (auth()->user()?->hasRole('administrador') ?? false)
                        && ! (auth()->user()?->hasRole('especialista') ?? false))
                    ->required(fn (): bool => (auth()->user()?->hasRole('administrador') ?? false)
                        && ! (auth()->user()?->hasRole('especialista') ?? false)),

                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'activo' => 'Activo',
                        'cumplido' => 'Cumplido',
                        'pendiente' => 'Pendiente',
                        'vencido' => 'Vencido',
                    ])
                    ->default('borrador')
                    ->required(),
            ]);
    }
}
