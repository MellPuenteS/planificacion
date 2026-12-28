<?php

namespace App\Filament\Resources\PlanTrabajos\Tables;

use App\Filament\Pages\CalendarioSemanal;
use App\Models\PlanTrabajo;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PlanTrabajosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tipo')
                    ->label('Tipo de Plan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PlanTrabajo::TIPO_GENERAL => 'danger',
                        PlanTrabajo::TIPO_AREA => 'warning',
                        PlanTrabajo::TIPO_INDIVIDUAL => 'success',
                        PlanTrabajo::TIPO_MENSUAL => 'info',
                        PlanTrabajo::TIPO_ANUAL => 'primary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PlanTrabajo::TIPO_GENERAL => 'Plan Anual RHD',
                        PlanTrabajo::TIPO_AREA => 'Por Área',
                        PlanTrabajo::TIPO_INDIVIDUAL => 'Individual',
                        PlanTrabajo::TIPO_MENSUAL => 'Mensual',
                        PlanTrabajo::TIPO_ANUAL => 'Anual',
                        default => $state,
                    })
                    ->searchable(),

                TextColumn::make('anio')
                    ->label('Año'),

                TextColumn::make('mes')
                    ->label('Mes')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo',
                        '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
                        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre',
                        '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
                        default => $state ?? 'N/A',
                    })
                    ->searchable(),
                //   ->sortable(),

                TextColumn::make('area.name') // Ojo: name, por la estructura de Chumano
                    ->label('Área')
                    ->searchable(),
                //  ->sortable(),

                TextColumn::make('usuario.name')
                    ->label('Responsable')
                    ->searchable(),
                // ->sortable(),

                TextColumn::make('plan_meses_count')
                    ->counts('planMeses')
                    ->label('Meses')
                    ->alignCenter(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'borrador' => 'gray',
                        'activo' => 'success',
                        'cumplido' => 'info',
                        'pendiente' => 'warning',
                        'vencido' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                // 1. Filtro para el Tipo de Plan
                SelectFilter::make('tipo')
                    ->label('Tipo de Plan')
                    ->options([
                        PlanTrabajo::TIPO_GENERAL => 'Plan Anual RHD',
                        PlanTrabajo::TIPO_AREA => 'Plan del Área',
                        PlanTrabajo::TIPO_INDIVIDUAL => 'Individual',
                        PlanTrabajo::TIPO_MENSUAL => 'Mensual',
                        PlanTrabajo::TIPO_ANUAL => 'Anual',
                    ]),

                // 2. Filtro para el Año (Dinámico)
                SelectFilter::make('anio')
                    ->label('Año')
                    ->options(function () {
                        // Solo muestra los años que existen en la base de datos
                        return PlanTrabajo::query()
                            ->select('anio')
                            ->distinct()
                            ->orderBy('anio', 'desc')
                            ->pluck('anio', 'anio')
                            ->toArray();
                    }),

                // 3. Filtro para el Mes
                SelectFilter::make('mes')
                    ->label('Mes')
                    ->options([
                        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo',
                        '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
                        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre',
                        '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
                    ]),

                // 4. Filtro para el Área (Usa la relación)
                SelectFilter::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => ! (auth()->user()?->hasRole('especialista') ?? false)),

                // 5. Filtro para el Responsable (Usa la relación)
                SelectFilter::make('usuario_id')
                    ->label('Responsable')
                    ->relationship('usuario', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => ! (auth()->user()?->hasRole('especialista') ?? false)),

                // 6. Filtro para el Estado
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'activo' => 'Activo',
                        'cumplido' => 'Cumplido',
                        'pendiente' => 'Pendiente',
                        'vencido' => 'Vencido',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('calendario')
                        ->label('Calendario')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('gray')
                        ->url(function (PlanTrabajo $record): string {
                            $mes = (int) ($record->mes ?: now()->month);
                            $fecha = CarbonImmutable::create($record->anio, $mes, 1)
                                ->startOfWeek(CarbonImmutable::MONDAY);

                            return CalendarioSemanal::getUrl([
                                'semana' => $fecha->toDateString(),
                                'responsable' => $record->usuario_id,
                            ]);
                        }),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
                ]),
            ]);
    }
}
