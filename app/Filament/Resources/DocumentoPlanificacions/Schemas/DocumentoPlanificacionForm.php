<?php

namespace App\Filament\Resources\DocumentoPlanificacions\Schemas;

use App\Models\Chumano\Area;
use App\Services\SearchCandidatesInColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DocumentoPlanificacionForm
{
    /**
     * Minutos que dura una importación efímera antes de considerarse
     * abandonada y limpiarse sola.
     */
    public const MINUTOS_VIGENCIA_EFIMERA = 120;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre del documento')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('archivo_path')
                    ->label('Documento fuente')
                    ->disk('local')
                    ->directory('documentos-planificacion')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'text/plain',
                    ])
                    ->rules(['mimes:pdf,docx,xlsx,csv,txt', 'extensions:pdf,docx,xlsx,csv'])
                    ->maxSize(15360)
                    ->helperText('El archivo se guarda en el disco privado del servidor y nunca se envía por correo. El análisis usa extracción de texto; los PDF escaneados requieren OCR y no se procesan.')
                    ->preventFilePathTampering()
                    ->required(),
                TextInput::make('anio')
                    ->label('Año del Plan Anual')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2100)
                    ->default(fn (): int => now()->year)
                    ->required(),
                TextInput::make('palabra_filtro')
                    ->label('Palabras para filtrar (opcional)')
                    ->placeholder('Ej.: hermanos diaz, Empresas, ... ')
                    ->maxLength(100)
                    ->datalist(fn (): array => array_slice(Area::filterSuggestions(), 0, 25))
                    ->helperText('Puedes escribir una o varias palabras separadas por comas. Se incluye una actividad si menciona cualquiera de ellas en su texto, lugar, dirige, participantes o en el capítulo/grupo al que pertenece, sin distinguir mayúsculas ni acentos. Para el Plan Anual confidencial escribe «hermanos diaz»: así solo se guardarán las actividades de la Refinería y sus capítulos contenedores. Si lo dejas vacío, se guardará el documento completo para selección manual (menos recomendado).'),
                Select::make('columna_filtro')
                    ->label('Buscar la palabra en')
                    ->options(SearchCandidatesInColumn::COLUMNAS)
                    ->default(SearchCandidatesInColumn::TODAS)
                    ->searchable()
                    ->helperText('Elige una columna para que la palabra solo se busque ahí (por ejemplo, «Lugar» para «hermanos diaz»). Con «Todas las columnas» se revisa el texto completo de la fila y sus capítulos contenedores.'),
                Select::make('area_filter_ids')
                    ->label('Limitar a áreas')
                    ->options(fn (): array => Area::options())
                    ->multiple()
                    ->searchable()
                    ->helperText('Déjalo vacío para analizar actividades de todas las áreas.'),
                Toggle::make('excluir_duplicadas')
                    ->label('Excluir actividades repetidas')
                    ->default(true),

                Section::make('Confidencialidad del documento')
                    ->description('El Plan Anual de Actividades es un documento confidencial. Estas opciones reducen al mínimo lo que queda almacenado.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('efimero')
                            ->label('Trabajar sin dejar rastro')
                            ->default(true)
                            ->live()
                            ->helperText('Recomendado. Al subir el documento se abre una ventana de trabajo a pantalla completa. El documento no aparece en el listado y, al pulsar «Guardar plan y borrar documento», se eliminan el archivo, las candidatas y el registro. Si cierras la pestaña, el navegador te pedirá confirmación.'),
                        Toggle::make('guardar_solo_coincidencias')
                            ->label('Guardar solo las actividades que coinciden')
                            ->default(true)
                            ->helperText('Recomendado. No se guardan en la base de datos las actividades ajenas al filtro; solo las coincidentes y sus capítulos/grupos para conservar el contexto. Requiere haber indicado una palabra de filtro.'),
                        Toggle::make('eliminar_archivo_origen')
                            ->label('Eliminar el archivo original al terminar')
                            ->default(true)
                            ->visible(fn (Get $get): bool => ! $get('efimero'))
                            ->helperText('El archivo se procesa en el disco privado y se borra al terminar la importación. No se podrá reprocesar sin volver a subirlo. Con «Trabajar sin dejar rastro» el archivo se conserva solo hasta que pulses guardar.'),
                    ]),
            ]);
    }
}
