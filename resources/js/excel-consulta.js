import '../css/excel-consulta.css';

const ROOT_ID = 'excel-consulta';
const CSV_SEPARATOR = ';';
const IMPORT_BATCH_SELECTED_ROWS = 100;
const MAX_IMPORT_BATCH_ROWS = 500;
const MAX_IMPORT_BYTES = 2_000_000;
const IMPORT_REPORT_PAGE_SIZE = 50;
const EXPORT_CONTEXT_HEADERS = ['Capítulo', 'Grupo', 'Hoja origen', 'Fila origen'];

const normalize = (value) =>
    String(value ?? '')
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .toLowerCase();

function findHighlightRanges(text, searchText) {
    const terms = normalize(searchText)
        .trim()
        .split(/\s+/u)
        .filter(Boolean)
        .map((term) => Array.from(term));

    if (terms.length === 0) {
        return [];
    }

    const normalizedCharacters = [];
    const sourceRanges = [];
    let sourceOffset = 0;

    for (const character of text) {
        const start = sourceOffset;
        sourceOffset += character.length;
        const foldedCharacter = normalize(character);

        for (const normalizedCharacter of foldedCharacter) {
            normalizedCharacters.push(normalizedCharacter);
            sourceRanges.push({ start, end: sourceOffset });
        }

        if (foldedCharacter === '' && /\p{M}/u.test(character) && sourceRanges.length > 0) {
            sourceRanges[sourceRanges.length - 1].end = sourceOffset;
        }
    }

    const ranges = [];

    for (const term of terms) {
        for (let index = 0; index <= normalizedCharacters.length - term.length; index++) {
            const matches = term.every((character, characterIndex) =>
                normalizedCharacters[index + characterIndex] === character,
            );

            if (matches) {
                const firstCharacter = sourceRanges[index];
                const lastCharacter = sourceRanges[index + term.length - 1];

                if (firstCharacter && lastCharacter) {
                    ranges.push([firstCharacter.start, lastCharacter.end]);
                }

                index += term.length - 1;
            }
        }
    }

    ranges.sort((first, second) => first[0] - second[0]);

    return ranges.reduce((merged, range) => {
        const previous = merged.at(-1);

        if (previous && range[0] <= previous[1]) {
            previous[1] = Math.max(previous[1], range[1]);
        } else {
            merged.push([...range]);
        }

        return merged;
    }, []);
}

function renderHighlightedText(value, searchText) {
    const text = String(value ?? '');
    const container = document.createElement('span');
    let cursor = 0;

    for (const [start, end] of findHighlightRanges(text, searchText)) {
        if (start > cursor) {
            container.append(document.createTextNode(text.slice(cursor, start)));
        }

        const mark = document.createElement('mark');
        mark.className = 'xc-search-match';
        mark.textContent = text.slice(start, end);
        container.append(mark);
        cursor = end;
    }

    if (cursor < text.length) {
        container.append(document.createTextNode(text.slice(cursor)));
    }

    return container;
}

const collator = new Intl.Collator('es', { numeric: true, sensitivity: 'base' });

const LOCALE_ES = {
    filterOoo: 'Filtrar…',
    searchOoo: 'Buscar…',
    equals: 'Es igual a',
    notEqual: 'No es igual a',
    contains: 'Contiene',
    notContains: 'No contiene',
    startsWith: 'Empieza por',
    endsWith: 'Termina por',
    blank: 'Vacío',
    notBlank: 'No vacío',
    andCondition: 'Y',
    orCondition: 'O',
    applyFilter: 'Aplicar',
    resetFilter: 'Restablecer',
    clearFilter: 'Limpiar',
    noRowsToShow: 'No hay filas que mostrar',
    loadingOoo: 'Cargando…',
    selectAll: '(Seleccionar todo)',
    pinColumn: 'Fijar columna',
    pinLeft: 'Fijar a la izquierda',
    pinRight: 'Fijar a la derecha',
    noPin: 'Sin fijar',
    autosizeThisColumn: 'Autoajustar esta columna',
    autosizeAllColumns: 'Autoajustar todas las columnas',
    resetColumns: 'Restablecer columnas',
    copy: 'Copiar',
    ctrlC: 'Ctrl+C',
};

const timestamp = () => {
    const date = new Date();
    const pad = (value) => String(value).padStart(2, '0');

    return `${date.getFullYear()}${pad(date.getMonth() + 1)}${pad(date.getDate())}_${pad(date.getHours())}${pad(date.getMinutes())}`;
};

const csvCell = (value) => {
    let text = String(value ?? '');

    if (/^[\t\r\n ]*[=+\-@]/.test(text)) {
        text = `'${text}`;
    }

    return text.includes(CSV_SEPARATOR) || /["\r\n]/.test(text)
        ? `"${text.replace(/"/g, '""')}"`
        : text;
};

const download = (blob, filename) => {
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = filename;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    setTimeout(() => URL.revokeObjectURL(url), 2000);
};

class ExcelConsulta {
    constructor(root) {
        this.root = root;
        this.maxBytes = Number(root.dataset.maxMb || 100) * 1024 * 1024;
        this.idleMs = Number(root.dataset.idleMin || 0) * 60 * 1000;
        this.worker = null;
        this.api = null;
        this.ag = null;
        this.xlsx = null;
        this.fileName = '';
        this.sheetNames = [];
        this.sourceHeaders = [];
        this.displayColumns = [];
        this.structure = JSON.parse(root.dataset.structure || '[]');
        this.numberColumn = null;
        this.totalRows = 0;
        this.idleTimer = null;
        this.lastActivity = 0;
        this.cleanups = [];
        this.searchTimer = null;
        this.isImporting = false;
        this.importReportRows = [];
        this.importReportPage = 0;

        this.bind();
        this.syncTheme();
    }

    $(name) {
        return this.root.querySelector(`[data-xc="${name}"]`);
    }

    on(target, eventName, callback, options) {
        target.addEventListener(eventName, callback, options);
        this.cleanups.push(() => target.removeEventListener(eventName, callback, options));
    }

    bind() {
        const query = (name) => this.$(name);
        this.el = {
            msg: query('msg'),
            upload: query('upload'),
            work: query('work'),
            drop: query('drop'),
            file: query('file'),
            hasHeader: query('has-header'),
            loading: query('loading'),
            loadingText: query('loading-text'),
            search: query('search'),
            sheetWrap: query('sheet-wrap'),
            sheet: query('sheet'),
            activityColumnWrap: query('activity-column-wrap'),
            activityColumn: query('activity-column'),
            clearFilters: query('clear-filters'),
            selectFiltered: query('select-filtered'),
            deselect: query('deselect'),
            scope: query('scope'),
            exportXlsx: query('export-xlsx'),
            exportCsv: query('export-csv'),
            importSelected: query('import-selected'),
            wipe: query('wipe'),
            grid: query('grid'),
            statTotal: query('stat-total'),
            statFiltered: query('stat-filtered'),
            statSelected: query('stat-selected'),
            fileInfo: query('file-info'),
            importReport: query('import-report'),
            reportSummary: query('report-summary'),
            reportRows: query('report-rows'),
            reportPageInfo: query('report-page-info'),
            reportPrevious: query('report-previous'),
            reportNext: query('report-next'),
            reportDownload: query('report-download'),
        };
        const elements = this.el;

        this.on(elements.file, 'change', () => this.openFile(elements.file.files?.[0]));
        this.on(elements.drop, 'dragenter', (event) => {
            event.preventDefault();
            elements.drop.classList.add('is-over');
        });
        this.on(elements.drop, 'dragover', (event) => {
            event.preventDefault();
            elements.drop.classList.add('is-over');
        });
        this.on(elements.drop, 'dragleave', () => elements.drop.classList.remove('is-over'));
        this.on(elements.drop, 'drop', (event) => {
            event.preventDefault();
            elements.drop.classList.remove('is-over');
            this.openFile(event.dataTransfer?.files?.[0]);
        });

        this.on(elements.sheet, 'change', () => {
            elements.activityColumn.value = '';
            this.requestSheet(elements.sheet.value);
        });
        this.on(elements.activityColumn, 'change', () => this.requestSheet(elements.sheet.value));
        this.on(elements.hasHeader, 'change', () => {
            if (this.worker && this.sheetNames.length) {
                elements.activityColumn.value = '';
                this.requestSheet(elements.sheet.value || this.sheetNames[0]);
            }
        });

        this.on(elements.search, 'input', () => {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => {
                this.applySearch();
            }, 150);
        });

        this.on(elements.clearFilters, 'click', () => {
            elements.search.value = '';
            this.applySearch();
            this.api?.setFilterModel(null);
        });
        this.on(elements.selectFiltered, 'click', () => {
            if (! this.api) {
                return;
            }

            const nodes = [];
            this.api.forEachNodeAfterFilterAndSort((node) => nodes.push(node));
            this.api.setNodesSelected({ nodes, newValue: true });
        });
        this.on(elements.deselect, 'click', () => this.api?.deselectAll());
        this.on(elements.exportXlsx, 'click', () => this.exportXlsx());
        this.on(elements.exportCsv, 'click', () => this.exportCsv());
        this.on(elements.importSelected, 'click', () => this.importSelected());
        this.on(elements.reportPrevious, 'click', () => {
            this.importReportPage = Math.max(0, this.importReportPage - 1);
            this.renderImportReport();
        });
        this.on(elements.reportNext, 'click', () => {
            this.importReportPage++;
            this.renderImportReport();
        });
        this.on(elements.reportDownload, 'click', () => this.downloadImportReport());
        this.on(elements.wipe, 'click', () => this.wipe('Datos borrados de la memoria.'));

        ['pointerdown', 'keydown', 'wheel', 'pointermove'].forEach((eventName) => {
            this.on(document, eventName, () => this.touch(), { passive: true });
        });

        const observer = new MutationObserver(() => this.syncTheme());
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        this.cleanups.push(() => observer.disconnect());
        this.on(window, 'pagehide', () => this.wipe());
    }

    syncTheme() {
        document.body.dataset.agThemeMode = document.documentElement.classList.contains('dark')
            ? 'cupet-dark'
            : 'cupet-light';
    }

    matchesTextFilterModel(value, model) {
        const conditions = Array.isArray(model?.conditions) && model.conditions.length > 0
            ? model.conditions
            : [model];
        const matches = conditions.map((condition) => {
            const normalizedValue = normalize(value).trim();
            const filter = normalize(condition?.filter ?? '').trim();

            switch (condition?.type) {
                case 'contains':
                    return normalizedValue.includes(filter);
                case 'notContains':
                    return ! normalizedValue.includes(filter);
                case 'equals':
                    return normalizedValue === filter;
                case 'notEqual':
                    return normalizedValue !== filter;
                case 'startsWith':
                    return normalizedValue.startsWith(filter);
                case 'endsWith':
                    return normalizedValue.endsWith(filter);
                case 'blank':
                    return String(value ?? '').trim() === '';
                case 'notBlank':
                    return String(value ?? '').trim() !== '';
                default:
                    return false;
            }
        });

        return model?.operator === 'OR'
            ? matches.some(Boolean)
            : matches.every(Boolean);
    }

    matchesCurrentFilters(row) {
        const terms = normalize(this.el.search.value).trim().split(/\s+/u).filter(Boolean);
        const model = this.api?.getFilterModel() ?? {};
        const searchableValues = this.api
            ? this.api.getAllDisplayedColumns().map((column) => normalize(row?.[column.getColId()]))
            : [];
        const matchesGlobalSearch = terms.every((term) =>
            searchableValues.some((value) => value.includes(term)),
        );
        const matchesColumnFilters = Object.entries(model).every(([column, filter]) =>
            this.matchesTextFilterModel(row?.[column], filter),
        );

        return matchesGlobalSearch && matchesColumnFilters;
    }

    matchesUnmappedRowFilters(row) {
        const hasSearch = normalize(this.el.search.value).trim() !== '';
        const hasColumnFilters = Object.keys(this.api?.getFilterModel() ?? {}).length > 0;

        return (hasSearch || hasColumnFilters) && this.matchesCurrentFilters(row);
    }

    deselectRowsOutsideFilters() {
        if (! this.api) {
            return;
        }

        this.api.forEachNode((node) => {
            if (node.isSelected()
                && (! this.isRowSelectable(node.data) || ! this.matchesCurrentFilters(node.data))) {
                node.setSelected(false);
            }
        });
    }

    isRowSelectable(row) {
        return Number.isInteger(row?.__nodeId) || this.matchesUnmappedRowFilters(row);
    }

    applySearch() {
        if (! this.api) {
            return;
        }

        this.api.setGridOption('quickFilterText', normalize(this.el.search.value).trim());
        this.deselectRowsOutsideFilters();
        this.api.redrawRows();
        this.api.refreshCells({ force: true });
    }

    setMsg(text, isError = false) {
        this.el.msg.textContent = text || '';
        this.el.msg.hidden = ! text;
        this.el.msg.classList.toggle('is-error', Boolean(text) && isError);
    }

    setLoading(isLoading, text = '') {
        this.el.loading.hidden = ! isLoading;
        this.el.loadingText.textContent = text;
        this.el.file.disabled = isLoading;
    }

    fail(message) {
        this.stopWorker();
        this.setLoading(false);
        this.setMsg(message, true);
        this.el.file.value = '';

        if (! this.api) {
            this.el.upload.hidden = false;
            this.el.work.hidden = true;
        }
    }

    async openFile(file) {
        this.setMsg('');

        if (! file) {
            return;
        }

        if (! /\.(xlsx|xls)$/i.test(file.name)) {
            this.el.file.value = '';
            this.setMsg('Formato no permitido. Usa un archivo .xlsx o .xls.', true);
            return;
        }

        if (file.size > this.maxBytes) {
            this.el.file.value = '';
            this.setMsg(`El archivo supera el máximo de ${Math.round(this.maxBytes / 1048576)} MB.`, true);
            return;
        }

        this.importReportRows = [];
        this.importReportPage = 0;
        this.renderImportReport();
        this.fileName = file.name;
        this.el.activityColumn.replaceChildren();
        this.el.activityColumn.value = '';
        this.el.activityColumnWrap.hidden = true;
        this.setLoading(true, 'Leyendo archivo…');

        try {
            const buffer = await file.arrayBuffer();
            this.startWorker();
            this.worker.postMessage({ type: 'load', buffer, structure: this.structure }, [buffer]);
        } catch {
            this.fail('No se pudo abrir el archivo.');
        }
    }

    startWorker() {
        this.stopWorker();
        this.worker = new Worker(new URL('./excel-consulta.worker.js', import.meta.url), { type: 'module' });
        this.worker.onmessage = (event) => this.onWorker(event.data);
        this.worker.onerror = () => this.fail('No se pudo procesar el archivo.');
    }

    stopWorker() {
        if (this.worker) {
            this.worker.terminate();
            this.worker = null;
        }
    }

    requestSheet(name) {
        if (! this.worker) {
            return;
        }

        this.setLoading(true, 'Procesando hoja…');
        const activityColumn = this.el.activityColumn.value;

        this.worker.postMessage({
            type: 'sheet',
            name,
            hasHeader: this.el.hasHeader.checked,
            activityColumn: activityColumn === '' ? null : Number(activityColumn),
        });
    }

    async onWorker(message) {
        if (message.type === 'error') {
            this.fail(message.message);
            return;
        }

        try {
            if (message.type === 'loaded') {
                this.sheetNames = message.sheetNames;
                this.el.sheet.replaceChildren();

                message.sheetNames.forEach((name) => {
                    const option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    this.el.sheet.append(option);
                });

                this.el.sheetWrap.hidden = message.sheetNames.length < 2;
                this.requestSheet(message.sheetNames[0]);
                return;
            }

            if (message.type === 'sheet') {
                await this.showGrid(message);
            }
        } catch {
            this.fail('No se pudo mostrar la hoja. Intenta con un archivo más pequeño o válido.');
        }
    }

    async loadAg() {
        if (! this.ag) {
            const ag = await import('ag-grid-community');
            ag.ModuleRegistry.registerModules([ag.AllCommunityModule]);
            this.ag = ag;
            this.gridTheme = ag.themeQuartz
                .withParams({
                    backgroundColor: '#ffffff',
                    foregroundColor: '#111827',
                    accentColor: '#006233',
                    borderColor: '#e5e7eb',
                    headerBackgroundColor: '#f3f4f6',
                    headerTextColor: '#005028',
                    oddRowBackgroundColor: '#f8fafc',
                    browserColorScheme: 'light',
                }, 'cupet-light')
                .withParams({
                    backgroundColor: '#1e293b',
                    foregroundColor: '#f8fafc',
                    accentColor: '#2fae75',
                    borderColor: '#334155',
                    headerBackgroundColor: '#0f172a',
                    headerTextColor: '#f8fafc',
                    oddRowBackgroundColor: '#243548',
                    browserColorScheme: 'dark',
                }, 'cupet-dark');
        }

        return this.ag;
    }

    async showGrid({ name, headers, displayColumns, rows, activityColumn, numberColumn, unmappedRows }) {
        const ag = await this.loadAg();

        if (! this.worker) {
            return;
        }

        this.api?.destroy();
        this.el.grid.replaceChildren();
        this.el.search.value = '';
        this.totalRows = rows.length;
        this.sourceHeaders = headers;
        this.numberColumn = numberColumn;
        this.el.activityColumn.replaceChildren();
        headers.forEach((header, index) => {
            const option = document.createElement('option');
            option.value = String(index);
            option.textContent = `${index + 1}. ${header}`;
            this.el.activityColumn.append(option);
        });
        this.el.activityColumn.value = String(activityColumn);
        this.el.activityColumnWrap.hidden = headers.length === 0;
        this.displayColumns = displayColumns;

        const columnDefs = displayColumns.map((column) => ({
            headerName: column.headerName,
            field: column.field,
            colId: column.field,
            sourceIndex: column.sourceIndex,
            width: column.width ?? 170,
            headerTooltip: column.headerName,
            getQuickFilterText: (params) => normalize(params.value),
            cellRenderer: (params) => {
                const text = renderHighlightedText(params.value, this.el.search.value);

                if (column.field !== '__group' || ! params.data.__groupBadge) {
                    return text;
                }

                const group = document.createElement('span');
                group.className = 'xc-group-with-badge';
                group.append(text);

                const badge = document.createElement('span');
                badge.className = 'xc-group-badge';
                badge.textContent = params.data.__groupBadge;
                group.append(badge);

                return group;
            },
        }));

        this.api = ag.createGrid(this.el.grid, {
            theme: this.gridTheme,
            localeText: LOCALE_ES,
            columnDefs,
            rowData: rows,
            defaultColDef: {
                sortable: true,
                resizable: true,
                width: 170,
                minWidth: 80,
                comparator: (first, second) => collator.compare(first ?? '', second ?? ''),
                filter: 'agTextColumnFilter',
                floatingFilter: true,
                filterParams: {
                    buttons: ['reset'],
                    maxNumConditions: 2,
                    textFormatter: normalize,
                    filterOptions: ['contains', 'notContains', 'equals', 'notEqual', 'startsWith', 'endsWith', 'blank', 'notBlank'],
                },
            },
            rowSelection: {
                mode: 'multiRow',
                checkboxes: true,
                headerCheckbox: true,
                selectAll: 'filtered',
                enableClickSelection: false,
            },
            isRowSelectable: (params) => this.isRowSelectable(params.data),
            cacheQuickFilter: true,
            onFilterChanged: () => {
                this.deselectRowsOutsideFilters();
                this.updateStats();
            },
            animateRows: false,
            enableCellTextSelection: true,
            ensureDomOrder: true,
            suppressDragLeaveHidesColumns: true,
            rowHeight: 32,
            headerHeight: 36,
            floatingFiltersHeight: 34,
            onSelectionChanged: () => this.updateStats(),
            onModelUpdated: () => this.updateStats(),
        });

        this.el.fileInfo.textContent = this.sheetNames.length > 1 ? `${this.fileName} · ${name}` : this.fileName;
        this.el.upload.hidden = true;
        this.el.work.hidden = false;
        this.setLoading(false);
        this.updateStats();
        this.touch(true);
        const warning = ! headers.length
            ? 'La hoja seleccionada está vacía.'
            : unmappedRows
                ? `${unmappedRows.toLocaleString('es')} filas no tienen capítulo o grupo reconocible. Puedes seleccionarlas cuando coincidan con la búsqueda y se añadirán antes del primer capítulo.`
                : '';
        this.setMsg(warning);
    }

    updateStats() {
        if (! this.api) {
            return;
        }

        const format = (value) => value.toLocaleString('es');
        this.el.statTotal.textContent = format(this.totalRows);
        this.el.statFiltered.textContent = format(this.api.getDisplayedRowCount());
        const selectedCount = this.api.getSelectedNodes().length;
        this.el.statSelected.textContent = format(selectedCount);
        this.el.importSelected.disabled = this.isImporting;
    }

    setImporting(isImporting) {
        this.isImporting = isImporting;
        this.root.setAttribute('aria-busy', String(isImporting));
        this.el.grid.classList.toggle('is-importing', isImporting);

        [
            this.el.importSelected,
            this.el.selectFiltered,
            this.el.deselect,
            this.el.clearFilters,
            this.el.search,
            this.el.sheet,
            this.el.activityColumn,
            this.el.hasHeader,
            this.el.file,
            this.el.wipe,
        ].forEach((element) => {
            element.disabled = isImporting;
        });
    }

    buildImportPayload(selectedNodes) {
        const selectedSourceRows = new Set(selectedNodes.map((node) => Number(node.data.__sourceRow)));
        const rowsBySourceRow = new Map();

        selectedNodes.forEach((node) => {
            rowsBySourceRow.set(Number(node.data.__sourceRow), {
                source_row: Number(node.data.__sourceRow),
                node_id: Number.isInteger(node.data.__nodeId) ? Number(node.data.__nodeId) : null,
                cells: node.data.__sourceCells,
                selected: true,
            });
        });

        selectedNodes.forEach((node) => {
            (node.data.__parentChain ?? []).forEach((parent) => {
                if (! selectedSourceRows.has(parent.sourceRow) && ! rowsBySourceRow.has(parent.sourceRow)) {
                    rowsBySourceRow.set(parent.sourceRow, {
                        source_row: parent.sourceRow,
                        node_id: Number.isInteger(parent.nodeId) ? parent.nodeId : null,
                        cells: parent.cells,
                        selected: false,
                    });
                }
            });
        });

        const rows = [...rowsBySourceRow.values()]
            .sort((first, second) => first.source_row - second.source_row);
        const payload = {
            sheet: this.el.sheet.value,
            headers: this.sourceHeaders,
            has_header: this.el.hasHeader.checked,
            activity_column: Number(this.el.activityColumn.value),
            number_column: this.numberColumn,
            search_text: this.el.search.value.trim(),
            filter_model: this.api.getFilterModel(),
            filter_columns: Object.fromEntries(
                this.displayColumns.map((column) => [column.field, column.sourceIndex]),
            ),
            rows,
        };

        return {
            payload,
            payloadSize: new TextEncoder().encode(JSON.stringify(payload)).length,
        };
    }

    buildImportBatches(selectedNodes) {
        const batches = [];
        let oversizedSourceRow = null;
        const splitUntilValid = (nodes) => {
            const { payload, payloadSize } = this.buildImportPayload(nodes);

            if (payload.rows.length <= MAX_IMPORT_BATCH_ROWS && payloadSize <= MAX_IMPORT_BYTES) {
                batches.push(nodes);

                return true;
            }

            if (nodes.length === 1) {
                oversizedSourceRow = Number(nodes[0].data.__sourceRow);

                return false;
            }

            const middle = Math.ceil(nodes.length / 2);

            return splitUntilValid(nodes.slice(0, middle))
                && splitUntilValid(nodes.slice(middle));
        };

        for (let start = 0; start < selectedNodes.length; start += IMPORT_BATCH_SELECTED_ROWS) {
            const selectedBatch = selectedNodes.slice(start, start + IMPORT_BATCH_SELECTED_ROWS);

            if (! splitUntilValid(selectedBatch)) {
                return {
                    batches: [],
                    oversizedSourceRow,
                };
            }
        }

        return {
            batches,
            oversizedSourceRow: null,
        };
    }

    collect() {
        if (! this.api) {
            return null;
        }

        const nodes = [];

        if (this.el.scope.value === 'selected') {
            const seen = new Set();
            this.api.forEachNodeAfterFilterAndSort((node) => {
                if (node.isSelected()) {
                    nodes.push(node);
                    seen.add(node.id);
                }
            });
            this.api.forEachNode((node) => {
                if (node.isSelected() && ! seen.has(node.id)) {
                    nodes.push(node);
                }
            });
        } else {
            this.api.forEachNodeAfterFilterAndSort((node) => nodes.push(node));
        }

        if (! nodes.length) {
            this.setMsg('No hay filas que exportar con el criterio elegido.', true);
            return null;
        }

        this.setMsg('');

        return {
            headers: [...this.sourceHeaders, ...EXPORT_CONTEXT_HEADERS],
            rows: nodes.map((node) => [
                ...node.data.__sourceCells,
                node.data.__chapter,
                node.data.__group,
                node.data.__sheet,
                node.data.__sourceRow,
            ]),
        };
    }

    async importSelected() {
        if (! this.api || this.isImporting) {
            return;
        }

        const selectedNodes = [];

        this.api.forEachNodeAfterFilterAndSort((node) => {
            if (node.isSelected()) {
                selectedNodes.push(node);
            }
        });
        selectedNodes.sort((first, second) => Number(first.data.__sourceRow) - Number(second.data.__sourceRow));

        if (! selectedNodes.length) {
            this.setMsg('Primero marca las filas que quieres añadir o pulsa «Seleccionar filtradas». Filtrar no selecciona las filas.', true);
            return;
        }

        const { batches, oversizedSourceRow } = this.buildImportBatches(selectedNodes);

        if (oversizedSourceRow !== null) {
            this.setMsg(
                `La fila ${oversizedSourceRow} y sus filas padre exceden el tamaño permitido para una solicitud. No se envió ninguna fila; quita esa fila para continuar.`,
                true,
            );
            return;
        }

        const component = window.Livewire?.find(this.root.dataset.livewireId);

        if (! component) {
            this.setMsg('No se pudo conectar con el plan. Recarga la página e inténtalo de nuevo.', true);
            return;
        }

        const totals = {
            copiadas: 0,
            revisadas: 0,
            omitidas: 0,
            procesadas: 0,
        };

        this.setImporting(true);

        try {
            for (const [index, batchNodes] of batches.entries()) {
                const { payload } = this.buildImportPayload(batchNodes);
                this.setMsg(
                    `Añadiendo lote ${index + 1} de ${batches.length}: ${totals.procesadas + batchNodes.length} de ${selectedNodes.length} filas seleccionadas…`,
                );

                let result;

                try {
                    result = await component.call('importSelectedRows', payload);
                } catch (error) {
                    const status = Number(error?.status ?? error?.response?.status);
                    const message = status === 401 || status === 419
                        ? 'La sesión expiró. Recarga la página e inténtalo de nuevo.'
                        : status === 403
                            ? 'No tienes permiso para modificar este plan.'
                            : status === 413
                                ? 'El servidor rechazó el tamaño del lote.'
                                : 'Falló la comunicación con el servidor.';

                    this.stopImportAfterBatch(index, batches.length, selectedNodes.length, totals.procesadas, message);

                    return;
                }

                if (result?.error) {
                    this.stopImportAfterBatch(index, batches.length, selectedNodes.length, totals.procesadas, result.error);

                    return;
                }

                if (['copiadas', 'revisadas', 'omitidas'].some((key) => ! Number.isInteger(result?.[key]))
                    || ! Array.isArray(result?.filas_revision)
                    || ! Array.isArray(result?.filas_omitidas)) {
                    this.stopImportAfterBatch(
                        index,
                        batches.length,
                        selectedNodes.length,
                        totals.procesadas,
                        'El servidor no devolvió el detalle completo del lote.',
                    );

                    return;
                }

                totals.copiadas += result.copiadas;
                totals.revisadas += result.revisadas;
                totals.omitidas += result.omitidas;
                totals.procesadas += batchNodes.length;

                this.importReportRows.push(
                    ...result.filas_revision.map((row) => ({ ...row, estado: 'En revisión' })),
                    ...result.filas_omitidas.map((row) => ({ ...row, estado: 'Omitida' })),
                );
                this.renderImportReport();
                batchNodes.forEach((node) => node.setSelected(false));
                this.touch();
                this.updateStats();
            }

            this.setMsg(
                `Filas marcadas procesadas: ${totals.procesadas}. Añadidas al plan: ${totals.copiadas}, incluidas las filas padre necesarias. En revisión: ${totals.revisadas}. Omitidas: ${totals.omitidas}.`,
            );
        } finally {
            this.setImporting(false);
            this.updateStats();
        }
    }

    stopImportAfterBatch(batchIndex, batchCount, selectedCount, processedCount, message) {
        const remainingCount = selectedCount - processedCount;

        this.setMsg(
            `La importación se detuvo en el lote ${batchIndex + 1} de ${batchCount}. Se procesaron ${processedCount} de ${selectedCount} filas; las filas del lote detenido y las siguientes siguen marcadas (${remainingCount}) para que puedas reintentarlas. ${message}`,
            true,
        );
    }

    renderImportReport() {
        const total = this.importReportRows.length;

        if (total === 0) {
            this.el.importReport.hidden = true;
            this.el.reportRows.replaceChildren();

            return;
        }

        const pageCount = Math.ceil(total / IMPORT_REPORT_PAGE_SIZE);
        this.importReportPage = Math.min(this.importReportPage, pageCount - 1);
        const start = this.importReportPage * IMPORT_REPORT_PAGE_SIZE;
        const pageRows = this.importReportRows.slice(start, start + IMPORT_REPORT_PAGE_SIZE);
        const columns = ['estado', 'hoja', 'fila', 'capitulo', 'grupo', 'actividad', 'motivo'];

        this.el.importReport.hidden = false;
        this.el.reportSummary.textContent = `${total.toLocaleString('es')} filas requieren atención.`;
        this.el.reportPageInfo.textContent = `Mostrando ${start + 1}-${start + pageRows.length} de ${total.toLocaleString('es')}.`;
        this.el.reportPrevious.disabled = this.importReportPage === 0;
        this.el.reportNext.disabled = this.importReportPage >= pageCount - 1;
        this.el.reportRows.replaceChildren();

        pageRows.forEach((row) => {
            const tableRow = document.createElement('tr');

            columns.forEach((column) => {
                const cell = document.createElement('td');
                cell.textContent = row[column] === null || row[column] === undefined || row[column] === ''
                    ? '—'
                    : String(row[column]);
                tableRow.append(cell);
            });

            this.el.reportRows.append(tableRow);
        });
    }

    downloadImportReport() {
        if (this.importReportRows.length === 0) {
            return;
        }

        const headers = ['Estado', 'Hoja', 'Fila', 'Capítulo', 'Grupo', 'Actividad', 'Motivo'];
        const columns = ['estado', 'hoja', 'fila', 'capitulo', 'grupo', 'actividad', 'motivo'];
        const rows = this.importReportRows.map((row) => columns.map((column) => row[column] ?? ''));
        const lines = [headers, ...rows].map((row) => row.map(csvCell).join(CSV_SEPARATOR));
        const blob = new Blob(['\uFEFF', lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });

        download(blob, `consulta_incidencias_${timestamp()}.csv`);
    }

    exportCsv() {
        const data = this.collect();

        if (! data) {
            return;
        }

        const lines = [data.headers, ...data.rows].map((row) => row.map(csvCell).join(CSV_SEPARATOR));
        const blob = new Blob(['\uFEFF', lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        download(blob, `consulta_${timestamp()}.csv`);
    }

    async exportXlsx() {
        const data = this.collect();

        if (! data) {
            return;
        }

        try {
            this.xlsx ??= await import('xlsx');
            const workbook = this.xlsx.utils.book_new();
            this.xlsx.utils.book_append_sheet(workbook, this.xlsx.utils.aoa_to_sheet([data.headers, ...data.rows]), 'Consulta');
            const output = this.xlsx.write(workbook, { bookType: 'xlsx', type: 'array', compression: true });
            const blob = new Blob([output], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            download(blob, `consulta_${timestamp()}.xlsx`);
        } catch {
            this.setMsg('No se pudo generar el archivo Excel.', true);
        }
    }

    touch(force = false) {
        if (! this.idleMs || ! this.api) {
            return;
        }

        const now = Date.now();

        if (! force && now - this.lastActivity < 1000) {
            return;
        }

        this.lastActivity = now;
        clearTimeout(this.idleTimer);
        this.idleTimer = setTimeout(
            () => this.wipe('Los datos se han borrado de la memoria por inactividad.'),
            this.idleMs,
        );
    }

    wipe(message = '') {
        this.setImporting(false);
        clearTimeout(this.idleTimer);
        clearTimeout(this.searchTimer);
        this.stopWorker();

        if (this.api) {
            this.api.destroy();
            this.api = null;
        }

        this.el.grid.replaceChildren();
        this.importReportRows = [];
        this.importReportPage = 0;
        this.renderImportReport();
        this.el.sheet.replaceChildren();
        this.el.sheetWrap.hidden = true;
        this.el.activityColumn.replaceChildren();
        this.el.activityColumnWrap.hidden = true;
        this.el.importSelected.disabled = true;
        this.el.search.value = '';
        this.el.file.value = '';
        this.el.fileInfo.textContent = '';
        this.sheetNames = [];
        this.sourceHeaders = [];
        this.numberColumn = null;
        this.displayColumns = [];
        this.totalRows = 0;
        this.fileName = '';
        this.el.work.hidden = true;
        this.el.upload.hidden = false;
        this.setLoading(false);
        this.setMsg(message);
    }

    destroy() {
        this.wipe('');
        this.cleanups.forEach((cleanup) => cleanup());
        this.cleanups = [];
        this.root.dataset.xcMounted = '0';
        delete document.body.dataset.agThemeMode;
    }
}

let instance = null;

function mount() {
    const root = document.getElementById(ROOT_ID);

    if (! root || root.dataset.xcMounted === '1') {
        return;
    }

    instance?.destroy();
    root.dataset.xcMounted = '1';
    instance = new ExcelConsulta(root);
}

function unmount() {
    instance?.destroy();
    instance = null;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}

document.addEventListener('livewire:navigated', mount);
document.addEventListener('livewire:navigating', unmount);
