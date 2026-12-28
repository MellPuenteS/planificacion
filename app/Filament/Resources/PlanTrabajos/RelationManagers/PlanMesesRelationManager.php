<?php

namespace App\Filament\Resources\PlanTrabajos\RelationManagers;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlanMesesRelationManager extends RelationManager
{
    protected static string $relationship = 'planMeses';

    protected static ?string $title = 'Planes mensuales e individuales';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('mes')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('objetivos')
                ->withCount(['items', 'objetivos']))
            ->columns([
                TextColumn::make('tipo')
                    ->label('Modelo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL
                        ? 'Individual (No. 3)'
                        : 'Mensual (No. 2)')
                    ->color(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL ? 'success' : 'info'),
                TextColumn::make('mes')
                    ->label('Mes')
                    ->formatStateUsing(fn (int|string $state): string => PlanMes::nombreMes($state)),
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
                TextColumn::make('tareas_count')
                    ->label('Tareas principales')
                    ->state(fn (PlanMes $record): int => count($record->tareasPrincipales()))
                    ->numeric(),
                TextColumn::make('items_count')
                    ->label('Actividades'),
                TextColumn::make('elaborado_por')
                    ->label('Presenta')
                    ->placeholder('—'),
                TextColumn::make('aprobado_por')
                    ->label('Aprueba')
                    ->placeholder('—'),
            ])
            ->headerActions([
                Action::make('crear')
                    ->label('Crear plan del mes')
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(function (): bool {
                        $plan = $this->getOwnerRecord();

                        if (! $plan instanceof PlanTrabajo
                            || ! in_array($plan->tipo, [PlanTrabajo::TIPO_AREA, PlanTrabajo::TIPO_INDIVIDUAL], true)) {
                            return false;
                        }

                        $resource = $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL
                            ? PlanIndividualResource::class
                            : PlanMensualResource::class;

                        return $resource::canCreate();
                    })
                    ->url(function (): string {
                        $plan = $this->getOwnerRecord();

                        $resource = $plan instanceof PlanTrabajo && $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL
                            ? PlanIndividualResource::class
                            : PlanMensualResource::class;

                        return $resource::getUrl('create', array_filter([
                            'plan_trabajo_id' => $plan instanceof PlanTrabajo ? $plan->id : null,
                        ]));
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('ver')
                        ->label('Ver plan')
                        ->icon(Heroicon::OutlinedEye)
                        ->url(fn (PlanMes $record): string => self::resourcePara($record)::getUrl('view', ['record' => $record])),
                    Action::make('calendario')
                        ->label('Calendario')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->color('gray')
                        ->url(fn (PlanMes $record): string => self::resourcePara($record)::getUrl('calendario', ['record' => $record])),
                    Action::make('reporte')
                        ->label('Reporte')
                        ->icon(Heroicon::OutlinedDocumentChartBar)
                        ->color('gray')
                        ->url(fn (PlanMes $record): string => self::resourcePara($record)::getUrl('reporte', ['record' => $record])),
                    Action::make('exportPdf')
                        ->label('PDF')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->url(fn (PlanMes $record): string => route('plan-mensual.pdf', $record))
                        ->openUrlInNewTab(),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('gray'),
            ]);
    }

    /**
     * @return class-string<PlanMensualResource>
     */
    private static function resourcePara(PlanMes $record): string
    {
        return $record->esIndividual()
            ? PlanIndividualResource::class
            : PlanMensualResource::class;
    }
}
