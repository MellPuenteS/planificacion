<?php

namespace App\Filament\Resources\PlanMensuals\Tables;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlanMensualsTable
{
    public static function configure(Table $table, string $resourceClass = PlanMensualResource::class): Table
    {
        $recordActions = [
            Action::make('ver')
                ->label('Ver plan')
                ->icon(Heroicon::OutlinedEye)
                ->url(fn (PlanMes $record): string => $resourceClass::getUrl('view', ['record' => $record])),
        ];

        if ($resourceClass !== PlanIndividualResource::class || auth()->user()?->hasRole('especialista')) {
            $recordActions[] = ActionGroup::make([
                EditAction::make()
                    ->label('Editar')
                    ->visible(fn (PlanMes $record): bool => $resourceClass::canEdit($record)),
                Action::make('calendario')
                    ->label('Calendario')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('gray')
                    ->url(fn (PlanMes $record): string => $resourceClass::getUrl('calendario', ['record' => $record])),
                Action::make('reporte')
                    ->label('Reporte')
                    ->icon(Heroicon::OutlinedDocumentChartBar)
                    ->color('gray')
                    ->url(fn (PlanMes $record): string => $resourceClass::getUrl('reporte', ['record' => $record])),
                Action::make('exportPdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->url(fn (PlanMes $record): string => route('plan-mensual.pdf', $record))
                    ->openUrlInNewTab(),
            ])
                ->label('Acciones')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray');
        }

        return $table
            ->columns([
                TextColumn::make('planTrabajo.usuario.name')
                    ->label('Responsable')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('planTrabajo.area.name')
                    ->label('Área')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('tipo')
                    ->label('Modelo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL
                        ? 'Individual (No. 3)'
                        : 'Mensual (No. 2)')
                    ->color(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL ? 'success' : 'info'),
                TextColumn::make('entidad')
                    ->label('Entidad')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('planTrabajo.anio')
                    ->label('Año')
                    ->sortable(),
                TextColumn::make('mes')
                    ->label('Mes')
                    ->formatStateUsing(fn (int|string $state): string => PlanMes::nombreMes($state))
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PlanMes::ESTADO_BORRADOR => 'gray',
                        PlanMes::ESTADO_ENVIADO => 'warning',
                        PlanMes::ESTADO_APROBADO => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('items_count')
                    ->label('Actividades')
                    ->sortable(),
                TextColumn::make('tareas_count')
                    ->label('Tareas principales')
                    ->state(fn (PlanMes $record): int => count($record->tareasPrincipales()))
                    ->numeric(),
                TextColumn::make('elaborado_por')
                    ->label('Presenta')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('aprobado_por')
                    ->label('Aprueba')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Modelo')
                    ->visible($resourceClass === PlanMensualResource::class)
                    ->options([
                        PlanMes::TIPO_MENSUAL => 'Plan mensual (director)',
                        PlanMes::TIPO_INDIVIDUAL => 'Plan individual (especialista)',
                    ]),
                SelectFilter::make('anio')
                    ->label('Año')
                    ->options(fn (): array => PlanMes::query()
                        ->join('planes_trabajo', 'planes_trabajo.id', '=', 'plan_meses.plan_trabajo_id')
                        ->select('planes_trabajo.anio')
                        ->distinct()
                        ->orderByDesc('planes_trabajo.anio')
                        ->pluck('planes_trabajo.anio', 'planes_trabajo.anio')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'planTrabajo',
                            fn (Builder $planQuery): Builder => $planQuery->where('anio', $data['value']),
                        ),
                    )),
                SelectFilter::make('mes')
                    ->label('Mes')
                    ->options(PlanMes::MESES),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        PlanMes::ESTADO_BORRADOR => 'Borrador',
                        PlanMes::ESTADO_ENVIADO => 'Enviado',
                        PlanMes::ESTADO_APROBADO => 'Aprobado',
                    ]),
                SelectFilter::make('usuario_id')
                    ->label('Responsable')
                    ->options(function (): array {
                        $user = auth()->user();

                        if (! $user instanceof User) {
                            return [];
                        }

                        return PlanTrabajo::query()
                            ->visibleTo($user)
                            ->whereNotNull('usuario_id')
                            ->with('usuario:id,name')
                            ->get()
                            ->pluck('usuario.name', 'usuario_id')
                            ->filter(fn (mixed $nombre): bool => filled($nombre))
                            ->unique()
                            ->sort()
                            ->all();
                    })
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'planTrabajo',
                            fn (Builder $planQuery): Builder => $planQuery->where('usuario_id', $data['value']),
                        ),
                    )),
            ])
            ->recordActions($recordActions);
    }
}
