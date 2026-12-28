<?php

namespace App\Filament\Pages;

use App\Models\ConsejoDireccion;
use App\Models\PlanTema;
use App\Services\PlanTematico\DocToTextConverter;
use App\Services\PlanTematico\PlanTematicoParser;
use App\Services\PlanTematico\PlanTematicoTabularParser;
use App\Services\PlanTematico\PonenteNormalizer;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportarPlanTematico extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;
    protected static ?string $navigationLabel = 'Importar Plan Temático';
    protected static ?string $title = 'Importar Plan Temático';
    protected static ?string $slug = 'importar-plan-tematico';
    protected static string|\UnitEnum|null $navigationGroup = 'Consejo de dirección';

    protected string $view = 'filament.pages.importar-plan-tematico';

    public ?array $data = [];
    public array $importacion = [];
    public bool $mostrarPreview = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                FileUpload::make('archivo')
                    ->label('Documento (Word .docx, Excel .xlsx/.xls o CSV)')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/msword',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'text/plain',
                    ])
                    ->disk('local')
                    ->directory('importaciones')
                    ->required()
                    ->helperText('Puede subir .docx, .xlsx, .xls o .csv.'),
            ])
            ->statePath('data');
    }

    public function previsualizar(): void
    {
        $data = $this->form->getState();
        $ruta = $data['archivo'] ?? null;

        if (!$ruta) {
            Notification::make()->title('Debe subir un archivo primero')->warning()->send();
            return;
        }

        $rutaCompleta = Storage::disk('local')->path($ruta);

        if (!file_exists($rutaCompleta)) {
            Notification::make()->title('El archivo no existe en el disco')->danger()->send();
            return;
        }

        $extension = strtolower(pathinfo($rutaCompleta, PATHINFO_EXTENSION));

        if ($extension === 'docx') {
            $converter = new DocToTextConverter();
            $texto = $converter->convert($rutaCompleta);
            $parser = new PlanTematicoParser();
            $filas = $parser->parse($texto);
        } else {
            $parser = new PlanTematicoTabularParser();
            $filas = $parser->parse($rutaCompleta, $extension);
        }

        $normalizer = new PonenteNormalizer();
        foreach ($filas as &$fila) {
            if (!empty($fila['ponente_doc'])) {
                [$cargoId, $nombreNormalizado] = $normalizer->resolver($fila['ponente_doc']);
                $fila['ponente_normalizado'] = $nombreNormalizado;
                $fila['cargo_id'] = $cargoId;
                $fila['estado'] = $nombreNormalizado ? 'ok' : 'error';
                $fila['error_mensaje'] = $nombreNormalizado ? null : 'Ponente no mapeado';
            } else {
                $fila['estado'] = 'ok';
            }
        }
        unset($fila);

        $this->importacion = $filas;
        $this->mostrarPreview = true;

        Notification::make()
            ->title('Previsualización lista')
            ->body(count($filas) . ' filas detectadas.')
            ->success()
            ->send();
    }

    public function confirmar(): void
    {
        if (empty($this->importacion)) {
            Notification::make()->title('No hay datos para importar')->warning()->send();
            return;
        }

        $consejosCreados = 0;
        $consejosActualizados = 0;
        $temasCreados = 0;
        $temasActualizados = 0;

        DB::transaction(function () use (&$consejosCreados, &$consejosActualizados, &$temasCreados, &$temasActualizados) {
            $porFecha = collect($this->importacion)->groupBy('fecha');

            foreach ($porFecha as $fecha => $filas) {
                if (!$fecha) {
                    continue;
                }

                $consejo = ConsejoDireccion::whereDate('fecha_hora', $fecha)->first();

                if ($consejo) {
                    $consejosActualizados++;
                } else {
                    $consejo = ConsejoDireccion::create([
                        'fecha_hora' => $fecha . ' 09:00:00',
                        'tipo' => 'ordinario',
                        'estado' => 'programado',
                        'lugar' => 'Sala de Consejo de Dirección',
                    ]);
                    $consejosCreados++;
                }

                foreach ($filas as $fila) {
                    $temaExistente = PlanTema::where('consejo_direccion_id', $consejo->id)
                        ->where('titulo', $fila['tema'])
                        ->where('orden', $fila['no_punto'] ?? 1)
                        ->first();

                    if ($temaExistente) {
                        $temaExistente->update([
                            'categoria' => $fila['tipo_punto'] === 'Común' ? 'comun' : 'general',
                            'cargo_id' => $fila['cargo_id'] ?? null,
                            'ponente_texto' => $fila['ponente_doc'] ?? null,
                            'es_recurrente' => $fila['es_recurrente'] ?? false,
                        ]);
                        $temasActualizados++;
                    } else {
                        PlanTema::create([
                            'consejo_direccion_id' => $consejo->id,
                            'titulo' => $fila['tema'],
                            'orden' => $fila['no_punto'] ?? 1,
                            'categoria' => $fila['tipo_punto'] === 'Común' ? 'comun' : 'general',
                            'area_id' => null,
                            'cargo_id' => $fila['cargo_id'] ?? null,
                            'ponente_texto' => $fila['ponente_doc'] ?? null,
                            'es_recurrente' => $fila['es_recurrente'] ?? false,
                        ]);
                        $temasCreados++;
                    }
                }
            }
        });

        $this->importacion = [];
        $this->mostrarPreview = false;
        $this->form->fill();

        Notification::make()
            ->title('Importación completada')
            ->body("Consejos: {$consejosCreados} nuevos, {$consejosActualizados} actualizados. Temas: {$temasCreados} nuevos, {$temasActualizados} actualizados.")
            ->success()
            ->send();
    }

    public function cancelar(): void
    {
        $this->importacion = [];
        $this->mostrarPreview = false;
    }
}