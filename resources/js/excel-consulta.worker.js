import * as XLSX from 'xlsx';

let workbook = null;
let structure = [];

const MONTHS = [
    ['Enero', ['ene', 'enero']],
    ['Febrero', ['feb', 'febrero']],
    ['Marzo', ['mar', 'marzo']],
    ['Abril', ['abr', 'abril']],
    ['Mayo', ['may', 'mayo']],
    ['Junio', ['jun', 'junio']],
    ['Julio', ['jul', 'julio']],
    ['Agosto', ['ago', 'agosto']],
    ['Septiembre', ['sep', 'sept', 'set', 'septiembre', 'setiembre']],
    ['Octubre', ['oct', 'octubre']],
    ['Noviembre', ['nov', 'noviembre']],
    ['Diciembre', ['dic', 'diciembre']],
];

const DISPLAY_CONTEXT_COLUMNS = [
    { headerName: 'Capítulo', field: '__chapter', width: 190 },
    { headerName: 'Grupo', field: '__group', width: 190 },
];

const normalize = (value) => String(value ?? '')
    .normalize('NFD')
    .replace(/\p{M}/gu, '')
    .toLowerCase()
    .replace(/[^\p{L}\p{N}]+/gu, ' ')
    .replace(/\s+/gu, ' ')
    .trim();

const headingKey = (value) => normalize(value)
    .replace(/^(?:(?:i|ii|iii|iv|v|vi|vii|viii|ix|x)|\d+(?:\s+\d+)*)\s+/u, '')
    .trim();

function getPath(nodeId, nodesById) {
    const path = [];
    let node = nodesById.get(nodeId);

    while (node) {
        path.unshift(node);
        node = node.parentId === null ? null : nodesById.get(node.parentId);
    }

    return path;
}

function findHeadingNodes(value, nodesById, currentChapterId = null, level = null) {
    const fullKey = normalize(value);
    const shortKey = headingKey(value);
    let candidates = structure.filter((node) => {
        if (level && node.level !== level) {
            return false;
        }

        const nodeFullKey = normalize(node.name);

        return nodeFullKey === fullKey || headingKey(node.name) === shortKey;
    });

    if (currentChapterId !== null) {
        candidates = candidates.filter((node) => {
            const chapter = getPath(node.id, nodesById).find((ancestor) => ancestor.level === 'capitulo');

            return chapter?.id === currentChapterId;
        });
    } else if (level !== 'capitulo') {
        return [];
    }

    return candidates;
}

function findActivityColumn(headers, width, hasHeader) {
    if (hasHeader) {
        const index = headers.findIndex((header) => {
            const value = normalize(header);

            return ['actividad', 'actividades', 'tarea', 'tareas', 'activity', 'description', 'descripcion']
                .some((alias) => value === alias || value.startsWith(`${alias} `));
        });

        if (index >= 0) {
            return index;
        }
    }

    return width > 1 ? 1 : 0;
}

function findNumberColumn(headers, activityColumn, hasHeader) {
    if (hasHeader) {
        const normalizedHeaders = headers.map(normalize);
        const index = ['no', 'n', 'numero', 'numero de orden', 'item']
            .map((alias) => normalizedHeaders.indexOf(alias))
            .find((columnIndex) => columnIndex >= 0 && columnIndex !== activityColumn);

        if (index !== undefined) {
            return index;
        }

        const identifierColumn = normalizedHeaders.findIndex((value) =>
            ['id', 'identificador'].includes(value),
        );

        if (identifierColumn >= 0 && identifierColumn !== activityColumn) {
            return identifierColumn;
        }
    }

    return activityColumn === 0 ? null : 0;
}

function findIdentifierColumn(headers) {
    return headers.findIndex((header) => ['id', 'identificador'].includes(normalize(header)));
}

function findHeaderColumn(headers, aliases) {
    return headers.findIndex((header) => aliases.includes(normalize(header)));
}

function buildDisplayColumns(headers, width, activityColumn, numberColumn) {
    const monthColumns = new Map();

    headers.forEach((header, index) => {
        const monthIndex = MONTHS.findIndex(([, aliases]) => aliases.includes(normalize(header)));

        if (monthIndex >= 0) {
            monthColumns.set(monthIndex + 1, index);
        }
    });

    if (monthColumns.size === 0 && width >= activityColumn + 13) {
        for (let month = 1; month <= 12; month++) {
            const column = activityColumn + month;

            if (column < width) {
                monthColumns.set(month, column);
            }
        }
    }

    const sourceColumn = (field, headerName, sourceIndex, width = 115) => ({
        headerName,
        field,
        sourceIndex: sourceIndex >= 0 ? sourceIndex : null,
        width,
    });
    const columns = [
        ...DISPLAY_CONTEXT_COLUMNS,
        sourceColumn('__number', 'No', numberColumn ?? -1, 85),
        sourceColumn('__activity', 'Actividad', activityColumn, 300),
        ...MONTHS.map(([headerName], index) =>
            sourceColumn(`__month${index + 1}`, headerName, monthColumns.get(index + 1) ?? -1, 105),
        ),
        sourceColumn('__time', 'Hora', findHeaderColumn(headers, ['hora', 'horario', 'hora de inicio']), 115),
        sourceColumn('__place', 'Lugar', findHeaderColumn(headers, ['lugar', 'lugar de realizacion']), 180),
        sourceColumn('__leader', 'Dirige', findHeaderColumn(headers, ['dirige', 'dirigen']), 180),
        sourceColumn('__participants', 'Participantes', findHeaderColumn(headers, ['participante', 'participantes']), 200),
    ];

    return columns;
}

function isRepeatedHeader(cells) {
    const normalized = cells.map(normalize);
    const hasActivityHeader = normalized.some((value) =>
        ['actividad', 'actividades', 'tarea', 'tareas', 'activity', 'description', 'descripcion'].includes(value),
    );
    const hasNumberHeader = normalized.some((value) =>
        ['no', 'n', 'numero', 'id', 'item'].includes(value),
    );

    return hasActivityHeader && (hasNumberHeader || normalized.length > 1);
}

function rowCells(row, width) {
    return Array.from({ length: width }, (_, index) => {
        const value = row?.[index];

        return value === undefined || value === null ? '' : String(value);
    });
}

function buildRows(message, worksheet, nodesById, headers, activityColumn, numberColumn, displayColumns) {
    const sourceRows = XLSX.utils.sheet_to_json(worksheet, {
        header: 1,
        raw: false,
        defval: '',
        blankrows: true,
        dateNF: 'dd/mm/yyyy',
    });
    const width = sourceRows.reduce((maximum, row) => Math.max(maximum, row.length), headers.length);
    const rangeStart = worksheet['!ref']
        ? XLSX.utils.decode_range(worksheet['!ref']).s.r
        : 0;
    const headerIndex = message.hasHeader
        ? sourceRows.findIndex((row) => row.some((value) => String(value ?? '').trim() !== ''))
        : -1;
    const firstDataIndex = headerIndex >= 0 ? headerIndex + 1 : 0;
    const rows = [];
    let currentChapterId = null;
    let activeNodeId = null;
    let unmappedRows = 0;
    const numberedActivities = new Map();
    const groupOccurrences = new Map();
    const identifierColumn = findIdentifierColumn(headers);

    for (let index = firstDataIndex; index < sourceRows.length; index++) {
        const cells = rowCells(sourceRows[index], width);
        const nonEmptyCells = cells.filter((cell) => cell.trim() !== '');

        if (nonEmptyCells.length === 0 || isRepeatedHeader(cells)) {
            continue;
        }

        const sourceRow = rangeStart + index + 1;
        const allowedHeadingColumns = new Set(
            [numberColumn, activityColumn, identifierColumn].filter((column) => column >= 0),
        );
        const hasDataOutsideHeadingColumns = cells.some((cell, column) =>
            cell.trim() !== '' && ! allowedHeadingColumns.has(column),
        );
        const isMergedHeadingRow = (worksheet['!merges'] ?? []).some(({ s, e }) =>
            s.r === rangeStart + index
            && e.r === rangeStart + index
            && s.c <= activityColumn
            && e.c >= activityColumn,
        );

        if (! hasDataOutsideHeadingColumns || nonEmptyCells.length === 1 || isMergedHeadingRow) {
            const headingValues = [
                cells[activityColumn]?.trim() ?? '',
                cells[numberColumn]?.trim() ?? '',
            ].filter((value, valueIndex, values) => value !== '' && values.indexOf(value) === valueIndex);

            if (nonEmptyCells.length === 1 && ! headingValues.includes(nonEmptyCells[0])) {
                headingValues.push(nonEmptyCells[0]);
            }

            let isRecognizedHeading = false;

            for (const headingValue of headingValues) {
                const chapters = findHeadingNodes(headingValue, nodesById, null, 'capitulo');

                if (chapters.length > 0) {
                    currentChapterId = chapters[0].id;
                    activeNodeId = null;
                    isRecognizedHeading = true;
                    break;
                }

                const groups = findHeadingNodes(headingValue, nodesById, currentChapterId, 'grupo');

                if (groups.length > 0) {
                    const occurrenceKey = `${currentChapterId}|${headingKey(headingValue)}`;
                    const occurrence = groupOccurrences.get(occurrenceKey) ?? 0;
                    const group = groups[occurrence] ?? (groups.length === 1 ? groups[0] : null);

                    activeNodeId = group?.id ?? null;
                    groupOccurrences.set(occurrenceKey, occurrence + 1);
                    isRecognizedHeading = true;
                    break;
                }
            }

            if (isRecognizedHeading) {
                numberedActivities.clear();
                continue;
            }
        }

        const activity = cells[activityColumn]?.trim() ?? '';

        if (activity === '') {
            continue;
        }

        const contextNode = activeNodeId === null ? null : nodesById.get(activeNodeId);
        const contextNodeId = contextNode?.id ?? null;
        const path = contextNode ? getPath(contextNode.id, nodesById) : [];
        const chapter = path.find((node) => node.level === 'capitulo');
        const group = contextNode?.level === 'grupo'
            ? contextNode
            : path.find((node) => node.level === 'grupo');
        const row = {};
        const sourceNumber = numberColumn === null ? '' : (cells[numberColumn]?.trim() ?? '');
        const isNumberedActivity = /^\d+(?:\.\d+)*$/u.test(sourceNumber);
        const parentChain = [];

        if (isNumberedActivity) {
            const numberParts = sourceNumber.split('.');

            for (let depth = 1; depth < numberParts.length; depth++) {
                const parent = numberedActivities.get(numberParts.slice(0, depth).join('.'));

                if (parent?.nodeId === contextNodeId) {
                    parentChain.push(parent);
                }
            }

            for (const knownNumber of numberedActivities.keys()) {
                if (knownNumber.startsWith(`${sourceNumber}.`)) {
                    numberedActivities.delete(knownNumber);
                }
            }

            numberedActivities.set(sourceNumber, {
                sourceRow,
                nodeId: contextNodeId,
                cells,
            });
        }

        for (const column of displayColumns) {
            row[column.field] = Number.isInteger(column.sourceIndex)
                ? (cells[column.sourceIndex] ?? '')
                : '';
        }

        row.__chapter = chapter?.name ?? '';
        row.__group = group?.name ?? '';
        row.__groupBadge = group?.badge ?? '';
        row.__sheet = message.name;
        row.__sourceRow = sourceRow;
        row.__nodeId = contextNodeId;
        row.__sourceCells = cells;
        row.__parentChain = parentChain;

        if (contextNode === null) {
            unmappedRows++;
        }

        rows.push(row);
    }

    return { rows, unmappedRows };
}

self.onmessage = (event) => {
    const message = event.data;

    try {
        if (message.type === 'load') {
            structure = Array.isArray(message.structure) ? message.structure : [];
            workbook = XLSX.read(message.buffer, {
                type: 'array',
                cellDates: true,
                dense: true,
            });
            self.postMessage({ type: 'loaded', sheetNames: workbook.SheetNames });
            return;
        }

        if (message.type === 'sheet') {
            const worksheet = workbook?.Sheets?.[message.name];

            if (! worksheet) {
                throw new Error('Hoja no encontrada.');
            }

            const sourceRows = XLSX.utils.sheet_to_json(worksheet, {
                header: 1,
                raw: false,
                defval: '',
                blankrows: true,
                dateNF: 'dd/mm/yyyy',
            });
            const width = sourceRows.reduce((maximum, row) => Math.max(maximum, row.length), 0);
            const headerIndex = message.hasHeader
                ? sourceRows.findIndex((row) => row.some((value) => String(value ?? '').trim() !== ''))
                : -1;
            const headerRow = headerIndex >= 0 ? sourceRows[headerIndex] : null;
            const headers = Array.from({ length: width }, (_, index) => {
                const header = headerRow ? String(headerRow[index] ?? '').trim() : '';

                return header || `Columna ${index + 1}`;
            });
            const activityColumn = Number.isInteger(message.activityColumn)
                && message.activityColumn >= 0
                && message.activityColumn < width
                ? message.activityColumn
                : findActivityColumn(headers, width, message.hasHeader);
            const numberColumn = findNumberColumn(headers, activityColumn, message.hasHeader);
            const nodesById = new Map(structure.map((node) => [node.id, node]));
            const displayColumns = buildDisplayColumns(headers, width, activityColumn, numberColumn);
            const { rows, unmappedRows } = buildRows(
                message,
                worksheet,
                nodesById,
                headers,
                activityColumn,
                numberColumn,
                displayColumns,
            );

            self.postMessage({
                type: 'sheet',
                name: message.name,
                headers,
                displayColumns,
                rows,
                activityColumn,
                numberColumn,
                unmappedRows,
            });
        }
    } catch {
        self.postMessage({
            type: 'error',
            message: 'No se pudo leer el archivo. Comprueba que es un Excel válido y que no está protegido con contraseña.',
        });
    }
};
