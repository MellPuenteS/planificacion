<x-filament-panels::page>
    <div
        id="excel-consulta"
        class="xc"
        wire:ignore
        data-livewire-id="{{ $this->getId() }}"
        data-structure="{{ json_encode($this->getStructureForBrowser(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        data-max-mb="{{ \App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan::MAX_MB }}"
        data-idle-min="{{ \App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan::IDLE_MINUTES }}"
    >
        <div data-xc="msg" class="xc-msg" hidden></div>

        <section data-xc="upload" class="xc-card">
            <div class="xc-privacy">
                <strong>El libro completo se procesa en este navegador.</strong>
                No se sube ni se guarda en el servidor. Al importar, solo se envían las filas seleccionadas
                y, cuando haga falta, sus filas padre numeradas para conservar la jerarquía, junto con su capítulo
                y grupo. La fila original completa queda vinculada a cada actividad incorporada.
                Si seleccionas una subactividad, también se incorpora su actividad padre necesaria.
                Las filas sin capítulo o grupo se pueden seleccionar al encontrarlas con la búsqueda y se colocan
                antes del primer capítulo; después puedes ubicarlas donde correspondan.
                La tabla muestra primero Capítulo y Grupo, seguidos de No, Actividad, los meses, Hora, Lugar,
                Dirige y Participantes;
                las exportaciones incluyen la fila original completa y su hoja y fila de origen.
                Los datos del navegador se borran al pulsar «Finalizar», cerrar la pestaña o tras
                {{ \App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan::IDLE_MINUTES }} minutos de inactividad.
            </div>

            <div data-xc="drop" class="xc-drop">
                <input
                    data-xc="file"
                    class="xc-file"
                    type="file"
                    accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                >
                <div class="xc-drop-body">
                    <div class="xc-drop-title">Arrastra aquí el archivo Excel o haz clic para elegirlo</div>
                    <div class="xc-drop-sub">.xlsx o .xls · máximo {{ \App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan::MAX_MB }} MB</div>
                </div>
            </div>

            <label class="xc-check">
                <x-filament::input.checkbox data-xc="has-header" checked />
                <span>La primera fila contiene las cabeceras</span>
            </label>

            <div data-xc="loading" class="xc-loading" hidden>
                <span class="xc-spinner"></span>
                <span data-xc="loading-text">Leyendo archivo…</span>
            </div>
        </section>

        <section data-xc="work" hidden>
            <div class="xc-toolbar">
                <div class="xc-search">
                    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                        <x-filament::input data-xc="search" type="search" placeholder="Buscar en las columnas visibles…" autocomplete="off" />
                    </x-filament::input.wrapper>
                </div>

                <div data-xc="sheet-wrap" class="xc-sheet" hidden>
                    <x-filament::input.wrapper>
                        <x-filament::input.select data-xc="sheet"></x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div data-xc="activity-column-wrap" class="xc-sheet" hidden>
                    <x-filament::input.wrapper>
                        <x-filament::input.select data-xc="activity-column" aria-label="Columna de actividades"></x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-funnel" data-xc="clear-filters">
                    Limpiar filtros
                </x-filament::button>

                <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-check-circle" data-xc="select-filtered">
                    Seleccionar filtradas
                </x-filament::button>

                <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-x-circle" data-xc="deselect">
                    Quitar selección
                </x-filament::button>
                <x-filament::button type="button" size="sm" icon="heroicon-m-plus-circle" data-xc="import-selected">
                    Añadir seleccionadas al plan
                </x-filament::button>
            </div>

            <div class="xc-toolbar xc-toolbar-export">
                <div class="xc-stats">
                    <span class="xc-chip">Total: <b data-xc="stat-total">0</b></span>
                    <span class="xc-chip">Filtrados: <b data-xc="stat-filtered">0</b></span>
                    <span class="xc-chip xc-chip-sel">Seleccionados: <b data-xc="stat-selected">0</b></span>
                    <span class="xc-file-info" data-xc="file-info"></span>
                </div>

                <div class="xc-export">
                    <div class="xc-scope">
                        <x-filament::input.wrapper>
                            <x-filament::input.select data-xc="scope">
                                <option value="filtered">Exportar: filtradas</option>
                                <option value="selected">Exportar: seleccionadas</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="button" size="sm" icon="heroicon-m-table-cells" data-xc="export-xlsx">
                        Excel
                    </x-filament::button>
                    <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-document-text" data-xc="export-csv">
                        CSV
                    </x-filament::button>
                    <x-filament::button type="button" color="danger" size="sm" icon="heroicon-m-trash" data-xc="wipe">
                        Finalizar y borrar datos
                    </x-filament::button>
                </div>
            </div>

            <div data-xc="grid" class="xc-grid"></div>

            <section data-xc="import-report" class="xc-import-report" hidden aria-live="polite">
                <div class="xc-import-report-header">
                    <div>
                        <h2>Filas que requieren atención</h2>
                        <p data-xc="report-summary"></p>
                    </div>
                    <x-filament::button type="button" color="gray" size="sm" icon="heroicon-m-arrow-down-tray" data-xc="report-download">
                        Descargar detalle CSV
                    </x-filament::button>
                </div>

                <div class="xc-import-report-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Estado</th>
                                <th>Hoja</th>
                                <th>Fila</th>
                                <th>Capítulo</th>
                                <th>Grupo</th>
                                <th>Actividad</th>
                                <th>Motivo</th>
                            </tr>
                        </thead>
                        <tbody data-xc="report-rows"></tbody>
                    </table>
                </div>

                <div class="xc-import-report-pagination">
                    <span data-xc="report-page-info"></span>
                    <div>
                        <x-filament::button type="button" color="gray" size="sm" data-xc="report-previous" disabled>
                            Anterior
                        </x-filament::button>
                        <x-filament::button type="button" color="gray" size="sm" data-xc="report-next" disabled>
                            Siguiente
                        </x-filament::button>
                    </div>
                </div>
            </section>
        </section>
    </div>
</x-filament-panels::page>
