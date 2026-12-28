<?php

namespace App\Filament\Resources\PlanMensuals\Schemas;

use App\Models\PlanItem;
use App\Models\PlanMes;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanMensualInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del plan')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('tipo')
                            ->label('Modelo')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL
                                ? 'Plan individual (No. 3)'
                                : 'Plan mensual (No. 2)')
                            ->color(fn (string $state): string => $state === PlanMes::TIPO_INDIVIDUAL ? 'success' : 'info'),
                        TextEntry::make('planTrabajo.usuario.name')
                            ->label('Responsable')
                            ->placeholder('—'),
                        TextEntry::make('planTrabajo.area.name')
                            ->label('Área')
                            ->placeholder('Sin área'),
                        TextEntry::make('entidad')
                            ->label('Entidad')
                            ->placeholder('—'),
                        TextEntry::make('planTrabajo.anio')
                            ->label('Año'),
                        TextEntry::make('mes')
                            ->label('Mes')
                            ->formatStateUsing(fn (int|string $state): string => PlanMes::nombreMes($state)),
                        TextEntry::make('estado')
                            ->label('Estado')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                PlanMes::ESTADO_BORRADOR => 'gray',
                                PlanMes::ESTADO_ENVIADO => 'warning',
                                PlanMes::ESTADO_APROBADO => 'success',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                        TextEntry::make('elaborado_por')
                            ->label('Presenta')
                            ->placeholder('—'),
                        TextEntry::make('elaborado_por_cargo')
                            ->label('Cargo del que presenta')
                            ->placeholder('—'),
                        TextEntry::make('aprobado_por')
                            ->label('Aprueba')
                            ->placeholder('—'),
                        TextEntry::make('aprobado_por_cargo')
                            ->label('Cargo del que aprueba')
                            ->placeholder('—'),
                    ]),

                Section::make('Tareas principales')
                    ->visible(fn (PlanMes $record): bool => $record->esIndividual())
                    ->schema([
                        TextEntry::make('tareas_principales_resumen')
                            ->label('')
                            ->state(fn (PlanMes $record): array => collect($record->tareasPrincipales())
                                ->map(fn (array $tarea, int $index): string => ($index + 1).'. '.$tarea['descripcion']
                                    .($tarea['lineamiento'] !== null ? " (Lineamiento: {$tarea['lineamiento']})" : ''))
                                ->all())
                            ->listWithLineBreaks()
                            ->placeholder('Este plan no tiene tareas principales registradas.'),
                    ]),

                Section::make('Objetivos del plan')
                    ->visible(fn (PlanMes $record): bool => $record->objetivosDelPlan()->exists())
                    ->schema([
                        RepeatableEntry::make('objetivosDelPlan')
                            ->label('')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('descripcion')
                                    ->label('Objetivo'),
                                TextEntry::make('lineamiento')
                                    ->label('Lineamiento')
                                    ->placeholder('—'),
                                TextEntry::make('indicador')
                                    ->label('Indicador')
                                    ->placeholder('—'),
                                TextEntry::make('meta')
                                    ->label('Meta')
                                    ->placeholder('—'),
                            ]),
                    ]),

                Section::make('Actividades del mes')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->placeholder('Este plan no tiene actividades registradas.')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('numero')
                                    ->label('No.')
                                    ->placeholder('—'),
                                TextEntry::make('fecha')
                                    ->label('Fecha')
                                    ->date('d/m/Y'),
                                TextEntry::make('hora_inicio')
                                    ->label('Hora')
                                    ->placeholder('—')
                                    ->formatStateUsing(fn (?string $state): string => filled($state) ? substr($state, 0, 5) : '—'),
                                TextEntry::make('descripcion')
                                    ->label('Actividad')
                                    ->columnSpan(2),
                                TextEntry::make('lugar')
                                    ->label('Lugar')
                                    ->placeholder('—'),
                                TextEntry::make('dirige')
                                    ->label('Dirige')
                                    ->placeholder('—'),
                                TextEntry::make('participantes')
                                    ->label('Participantes')
                                    ->placeholder('—')
                                    ->columnSpan(2),
                                TextEntry::make('es_nueva')
                                    ->label('Extraplan')
                                    ->badge()
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Sí' : 'No')
                                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),
                                TextEntry::make('estado')
                                    ->label('Estado')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => PlanItem::ESTADOS[$state] ?? ucfirst($state))
                                    ->color(fn (string $state): string => match ($state) {
                                        PlanItem::ESTADO_CUMPLIDA => 'success',
                                        PlanItem::ESTADO_INCUMPLIDA => 'danger',
                                        PlanItem::ESTADO_SUSPENDIDA, PlanItem::ESTADO_POSPUESTA => 'warning',
                                        PlanItem::ESTADO_CANCELADA => 'gray',
                                        default => 'info',
                                    }),
                            ]),
                    ]),

                Section::make('Reporte de cumplimiento')
                    ->description('Informe resumen del cumplimiento del plan del mes.')
                    ->schema([
                        TextEntry::make('valoracion_cualitativa')
                            ->label('a) Valoración cualitativa')
                            ->placeholder('Pendiente de redactar.')
                            ->columnSpanFull(),
                        KeyValueEntry::make('reporte_cuantitativo')
                            ->label('b) Valoración cuantitativa')
                            ->keyLabel('Concepto')
                            ->valueLabel('Total')
                            ->state(fn (PlanMes $record): array => self::totales($record))
                            ->columnSpanFull(),
                        TextEntry::make('reportado_en')
                            ->label('Reportado')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Sin reportar'),
                    ]),
            ]);
    }

    /**
     * @return array<string, int|string>
     */
    private static function totales(PlanMes $record): array
    {
        if (! $record->esIndividual()) {
            $totales = $record->totalesInformeMensual();

            return [
                'Capítulos' => count($record->informeMensual()),
                'Actividades' => $totales['actividades'],
                'Cumplidas' => $totales['cumplidas'],
                'Incumplidas' => $totales['incumplidas'],
                'Suspendidas' => $totales['suspendidas'],
                'Pospuestas' => $totales['pospuestas'],
                'Pendientes por ejecutar' => $totales['pendientes_ejecutar'],
                'Pendientes por reportar' => $totales['pendientes_reportar'],
                'Tareas extraplanes' => $totales['tareas_extraplanes'],
            ];
        }

        $totales = $record->totalesCumplimiento();

        return [
            'Total de tareas planificadas' => $totales['planificadas'],
            'Cumplidas' => $totales['cumplidas'],
            'Incumplidas' => $totales['incumplidas'],
            'Suspendidas' => $totales['suspendidas'],
            'Pospuestas' => $totales['pospuestas'],
            'Pendientes' => $totales['pendientes'],
            'Nuevas tareas (extraplanes)' => $totales['nuevas'],
            'Porcentaje de cumplimiento' => $totales['porcentaje'].' %',
        ];
    }
}
