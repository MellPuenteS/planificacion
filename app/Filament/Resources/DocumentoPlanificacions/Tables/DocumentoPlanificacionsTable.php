<?php

namespace App\Filament\Resources\DocumentoPlanificacions\Tables;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Jobs\ProcessPlanificacionDocument as ProcessPlanificacionDocumentJob;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\BuildImportReport;
use App\Services\GenerateAnnualGeneralPlan;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DocumentoPlanificacionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (DocumentoPlanificacion $record): string => DocumentoPlanificacionResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('nombre')
                    ->label('Documento')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable(),
                TextColumn::make('usuario.name')
                    ->label('Cargado por'),
                TextColumn::make('actividades_candidatas_count')
                    ->counts('actividadesCandidatas')
                    ->label('Candidatas'),
                TextColumn::make('filas_leidas')
                    ->label('Filas leídas')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('filas_guardadas')
                    ->label('Filas guardadas')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('archivo_eliminado_en')
                    ->label('Archivo fuente')
                    ->badge()
                    ->formatStateUsing(fn (DocumentoPlanificacion $record): string => $record->archivoDisponible()
                        ? 'Conservado'
                        : 'Eliminado')
                    ->color(fn (DocumentoPlanificacion $record): string => $record->archivoDisponible()
                        ? 'success'
                        : 'gray'),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('error_message')
                    ->label('Detalle')
                    ->placeholder('—')
                    ->limit(60),
                TextColumn::make('created_at')
                    ->label('Fecha de carga')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('informeImportacion')
                        ->label('Informe de importación')
                        ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                        ->modalHeading(fn (DocumentoPlanificacion $record): string => "Informe de importación · {$record->nombre}")
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Cerrar')
                        ->modalContent(fn (DocumentoPlanificacion $record) => view('filament.import-report', [
                            'report' => app(BuildImportReport::class)->build($record),
                            'document' => $record,
                        ])),
                    Action::make('verDocumento')
                        ->label('Previsualizar documento')
                        ->icon(Heroicon::OutlinedEye)
                        ->url(fn (DocumentoPlanificacion $record): string => DocumentoPlanificacionResource::getUrl('view', ['record' => $record])),
                    Action::make('verActividades')
                        ->label('Previsualizar actividades')
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->url(fn (DocumentoPlanificacion $record): string => ActividadCandidataResource::getUrl('index', [
                            'filters' => [
                                'documento_planificacion_id' => ['value' => $record->id],
                            ],
                        ])),
                    Action::make('reprocesar')
                        ->label(fn (DocumentoPlanificacion $record): string => $record->isStuck()
                            ? 'Reintentar importación atascada'
                            : 'Reprocesar con este filtro')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription(fn (DocumentoPlanificacion $record): string => "Se volverán a crear las candidatas de “{$record->nombre}” con ".($record->palabra_filtro ? "la palabra «{$record->palabra_filtro}»" : 'selección manual (sin palabra clave)').'. Se perderán las selecciones y revisiones anteriores.')
                        ->visible(fn (DocumentoPlanificacion $record): bool => $record->archivoDisponible()
                            && ($record->estado !== DocumentoPlanificacion::ESTADO_PROCESANDO || $record->isStuck())
                            && ! $record->actividadesCandidatas()->whereNotNull('actividad_generada_id')->exists()
                            && (auth()->user()?->hasRole('administrador') ?? false)
                            && (auth()->user()?->can('create_documento_planificacion') ?? false))
                        ->action(function (DocumentoPlanificacion $record): void {
                            DB::transaction(function () use ($record): void {
                                $lockedDocument = DocumentoPlanificacion::query()
                                    ->lockForUpdate()
                                    ->findOrFail($record->id);

                                if ($lockedDocument->estado === DocumentoPlanificacion::ESTADO_PROCESANDO && ! $lockedDocument->isStuck()) {
                                    throw new RuntimeException('El documento ya se está procesando.');
                                }

                                if ($lockedDocument->actividadesCandidatas()->whereNotNull('actividad_generada_id')->exists()) {
                                    throw new RuntimeException('No se puede reprocesar un documento que ya generó actividades del plan.');
                                }

                                $lockedDocument->actividadesCandidatas()->delete();
                                $lockedDocument->update([
                                    'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
                                    'error_message' => null,
                                    'procesado_en' => null,
                                    'filas_leidas' => null,
                                    'filas_guardadas' => null,
                                ]);
                            });

                            self::dispatchProcessing($record->id);

                            Notification::make()
                                ->title(app()->isLocal() ? 'Documento reprocesado' : 'Análisis encolado nuevamente')
                                ->body(app()->isLocal()
                                    ? 'Las candidatas se actualizaron con el filtro indicado.'
                                    : 'Las candidatas se actualizarán cuando termine el proceso de análisis.')
                                ->success()
                                ->send();
                        }),
                    Action::make('generarPlanAnual')
                        ->label('Guardar selección como Plan Anual RHD')
                        ->icon(Heroicon::OutlinedDocumentCheck)
                        ->color('success')
                        ->modalDescription(fn (DocumentoPlanificacion $record): string => "Se incorporarán al Plan Anual RHD elegido las actividades seleccionadas y aprobadas del año {$record->anio}. Si el plan ya existe, se añadirán sin borrar las actividades ni los objetivos anteriores. Las actividades repetidas en el mismo grupo o subgrupo quedan en estado «revisión».")
                        ->schema([
                            Select::make('plan_destino_id')
                                ->label('Plan Anual RHD de destino')
                                ->helperText('Déjalo vacío para usar el plan del año del documento (se crea si no existe).')
                                ->options(fn (): array => PlanTrabajo::query()
                                    ->where('tipo', PlanTrabajo::TIPO_GENERAL)
                                    ->orderByDesc('anio')
                                    ->get()
                                    ->mapWithKeys(fn (PlanTrabajo $plan): array => [
                                        $plan->id => "Plan Anual RHD {$plan->anio} · {$plan->estado}",
                                    ])
                                    ->all())
                                ->searchable(),
                        ])
                        ->visible(fn (DocumentoPlanificacion $record): bool => (auth()->user()?->hasRole('administrador') ?? false)
                            && $record->tiene_actividades_aprobadas)
                        ->action(function (DocumentoPlanificacion $record, array $data, GenerateAnnualGeneralPlan $generator): void {
                            $actor = auth()->user();

                            abort_unless($actor instanceof User, 403);

                            $destination = filled($data['plan_destino_id'] ?? null)
                                ? PlanTrabajo::query()->find($data['plan_destino_id'])
                                : null;

                            $plan = $generator->generate($record, $actor, $destination);

                            $resumen = $generator->ultimoResumen;
                            $revisadas = (int) ($resumen['revisadas'] ?? 0);

                            Notification::make()
                                ->title("Plan Anual RHD {$plan->anio} generado")
                                ->body(sprintf(
                                    '%d actividades incorporadas.%s',
                                    (int) ($resumen['copiadas'] ?? 0),
                                    $revisadas > 0
                                        ? " {$revisadas} ya existían en el mismo grupo o subgrupo y quedaron en revisión."
                                        : '',
                                ))
                                ->status($revisadas > 0 ? 'warning' : 'success')
                                ->actions([
                                    Action::make('ver_plan')
                                        ->label('Ver plan')
                                        ->button()
                                        ->url(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan])),
                                ])
                                ->send();
                        }),
                    Action::make('eliminar')
                        ->label('Eliminar archivo y registro')
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Eliminar documento fuente')
                        ->modalDescription('Se eliminarán el archivo cargado, su registro y las candidatas de revisión. Si ya generaste un Plan Anual RHD, ese plan se conservará.')
                        ->visible(fn (): bool => self::canDeleteDocuments())
                        ->action(function (DocumentoPlanificacion $record): void {
                            abort_unless(self::canDeleteDocuments(), 403);

                            $disk = Storage::disk($record->disco);

                            if ($disk->exists($record->archivo_path) && ! $disk->delete($record->archivo_path)) {
                                throw new RuntimeException('No se pudo eliminar el archivo almacenado; el registro se conservó.');
                            }

                            $record->delete();

                            Notification::make()
                                ->title('Documento eliminado')
                                ->body('Se eliminaron el archivo, el registro y sus candidatas de revisión.')
                                ->success()
                                ->send();
                        }),
                ])
                    ->label('Acciones')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->color('gray'),
            ]);
    }

    private static function dispatchProcessing(int $documentId): void
    {
        if (app()->isLocal()) {
            ProcessPlanificacionDocumentJob::dispatchSync($documentId);

            return;
        }

        ProcessPlanificacionDocumentJob::dispatch($documentId)->afterCommit();
    }

    private static function canDeleteDocuments(): bool
    {
        $user = auth()->user();

        return ($user?->hasRole('administrador') ?? false)
            && (
                ($user?->can('delete_documento_planificacion') ?? false)
                || ($user?->can('create_documento_planificacion') ?? false)
            );
    }
}
