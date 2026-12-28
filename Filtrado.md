# ESPECIFICACIÓN TÉCNICA DEL MÓDULO DE CONSULTA SEGURA DE EXCEL EN LARAVEL + FILAMENT

## Objetivo

Desarrollar un módulo en Laravel + Filament que permita a un usuario cargar un archivo Excel confidencial y realizar búsquedas, filtrados y selecciones de registros de forma cómoda y eficiente, sin almacenar el archivo ni ninguno de sus datos en la base de datos del sistema.

La aplicación debe funcionar como una herramienta temporal de análisis y consulta.

---

# REQUISITO PRINCIPAL DE SEGURIDAD

Bajo ninguna circunstancia debe persistirse información del Excel.

No se debe guardar:

- El archivo Excel.
- El contenido de las filas.
- Los resultados de las búsquedas.
- Los filtros aplicados.
- Los datos procesados.
- Las coincidencias encontradas.
- Índices de búsqueda.
- Caché persistente.

Toda la operación debe realizarse únicamente en memoria durante la sesión de trabajo.

---

# CONTEXTO DE NEGOCIO

Existe un único usuario autorizado que trabaja con archivos Excel de gran tamaño.

Los archivos contienen información sensible y confidencial.

El sistema no necesita crear historiales ni auditorías sobre el contenido.

El objetivo es únicamente permitir la consulta y filtrado temporal de la información de manera más cómoda que trabajar directamente sobre Excel.

---

# TECNOLOGÍAS A UTILIZAR

## Framework principal

Laravel

## Panel administrativo

Filament

## Lectura de Excel

Maatwebsite Excel

```bash
composer require maatwebsite/excel
```

## Componente de tabla

AG Grid

Preferiblemente AG Grid Community Edition.

Motivo:

- Excelente rendimiento.
- Experiencia similar a Excel.
- Filtrado por columnas.
- Búsqueda avanzada.
- Ordenación.
- Selección múltiple.
- Ocultación de columnas.
- Agrupación.
- Exportación de resultados filtrados.

---

# ARQUITECTURA GENERAL

Flujo esperado:

Usuario
↓
Carga archivo Excel
↓
Lectura temporal
↓
Transformación a colección en memoria
↓
Visualización en AG Grid
↓
Búsquedas
↓
Filtros
↓
Selección de registros
↓
Exportación opcional
↓
Finalización del proceso
↓
Eliminación total de datos temporales

---

# REGLAS DE ALMACENAMIENTO

## Prohibido

No crear tablas en la base de datos para:

- Registros importados.
- Resultados.
- Coincidencias.
- Caché documental.

No utilizar:

```php
Document::create(...)
```

Ni ningún sistema similar.

---

# CARGA DEL ARCHIVO

Debe existir una pantalla simple con:

## Campo de carga

Tipos permitidos:

```text
.xlsx
.xls
```

Validaciones:

- Tamaño máximo configurable.
- Archivo obligatorio.
- Solo formatos Excel.

Ejemplo Filament:

```php
FileUpload::make('excel')
```

---

# LECTURA DEL EXCEL

Al recibir el archivo:

1. Leer el contenido.
2. Convertir filas a estructura temporal.
3. Enviar datos al frontend.
4. No guardar información.

Ejemplo conceptual:

```php
Excel::toArray(...)
```

o

```php
Excel::toCollection(...)
```

La IA puede decidir la mejor implementación.

---

# VISUALIZACIÓN DE DATOS

La visualización debe parecerse más a Excel que a una tabla tradicional.

Características obligatorias:

## Búsqueda global

Caja de búsqueda superior.

Debe buscar coincidencias en cualquier columna.

Ejemplo:

Usuario escribe:

Contrato

Resultado:

Todas las filas que contengan "Contrato".

---

## Filtros por columna

Cada columna debe permitir:

- Contiene.
- Igual a.
- Empieza por.
- Termina por.
- Vacío.
- No vacío.

Según capacidades de AG Grid.

---

## Ordenación

Permitir:

- Ascendente.
- Descendente.

Por cualquier columna.

---

## Cambio de tamaño de columnas

El usuario debe poder:

- Ampliar.
- Reducir.
- Reorganizar.

---

# SELECCIÓN DE FILAS

La funcionalidad más importante.

Debe permitirse:

## Selección individual

Checkbox por fila.

## Selección múltiple

Varias filas simultáneamente.

## Selección filtrada

Ejemplo:

Buscar:

Habana

Seleccionar todas las filas visibles.

---

# PANEL DE RESULTADOS

Mostrar:

- Total de filas del Excel.
- Total de filas filtradas.
- Total de filas seleccionadas.

Ejemplo:

```text
Total registros: 14500
Filtrados: 328
Seleccionados: 42
```

---

# EXPORTACIÓN

Debe existir la posibilidad de exportar únicamente los registros filtrados o seleccionados.

Formatos sugeridos:

- Excel.
- CSV.

Importante:

La exportación se genera desde la selección actual del usuario.

No debe guardarse ninguna copia permanente.

---

# RENDIMIENTO

La solución debe soportar archivos grandes.

Objetivo mínimo:

- Miles de filas.
- Decenas de columnas.

La interfaz debe mantenerse fluida.

AG Grid debe trabajar con virtualización de filas.

---

# GESTIÓN DE MEMORIA

Al cerrar la operación:

- Eliminar archivos temporales.
- Liberar memoria.
- Limpiar variables de sesión utilizadas para el procesamiento.

No deben quedar restos del Excel en el sistema.

---

# SEGURIDAD

Desactivar cualquier posibilidad de registrar contenido en logs.

Evitar:

```php
logger($data);
```

```php
dump($data);
```

```php
dd($data);
```

sobre datos del Excel.

No registrar filas ni contenido documental.

---

# EXPERIENCIA DE USUARIO DESEADA

La sensación debe ser similar a:

- Excel Online.
- Airtable.
- Google Sheets.
- Power BI Table View.

El usuario debe poder:

1. Subir archivo.
2. Ver datos inmediatamente.
3. Buscar palabras.
4. Filtrar.
5. Seleccionar filas.
6. Exportar resultado.
7. Finalizar sin dejar información almacenada.

---

# OBJETIVO FINAL

Construir una herramienta de consulta temporal de Excel para información confidencial, utilizando Laravel + Filament + AG Grid, donde todo el procesamiento ocurra en memoria y ninguna información del documento quede almacenada de forma permanente en el sistema.

# Nota Final: 
Mi recomendación adicional para la IA que vaya a implementarlo es que utilice Livewire + AG Grid y procese el Excel mediante streaming/chunks, porque si tus archivos son realmente grandes (20.000, 50.000 o más filas), el consumo de memoria será mucho más estable que cargándolo todo de golpe.