<?php

namespace App\Services\PlanTematico;

use PhpOffice\PhpWord\IOFactory;

class DocToTextConverter
{
    /**
     * Convierte un archivo .docx (o .doc) a texto plano.
     * Usa PHPWord para leer el documento y extraer el texto de párrafos y tablas.
     */
    public function convert(string $rutaCompleta): string
    {
        if (!file_exists($rutaCompleta)) {
            throw new \RuntimeException("El archivo no existe: {$rutaCompleta}");
        }

        // Cargar el documento con PHPWord
        $phpWord = IOFactory::load($rutaCompleta);

        $texto = '';

        // Recorrer todas las secciones del documento
        foreach ($phpWord->getSections() as $section) {
            // Recorrer todos los elementos de la sección (párrafos, tablas, etc.)
            foreach ($section->getElements() as $element) {
                $texto .= $this->extraerTexto($element);
            }
        }

        return $texto;
    }

    /**
     * Extrae el texto de un elemento (párrafo, tabla, etc.) de forma recursiva.
     */
    private function extraerTexto($element): string
    {
        $texto = '';

        // Párrafo
        if ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
            foreach ($element->getElements() as $child) {
                $texto .= $this->extraerTexto($child);
            }
            return $texto . "\n";
        }

        // Texto simple
        if ($element instanceof \PhpOffice\PhpWord\Element\Text) {
            return $element->getText();
        }

        // Tabla
        if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            foreach ($element->getRows() as $row) {
                foreach ($row->getCells() as $cell) {
                    foreach ($cell->getElements() as $cellElement) {
                        $texto .= $this->extraerTexto($cellElement) . ' ';
                    }
                }
                $texto .= "\n";
            }
            return $texto;
        }

        // Saltos de línea / otros
        if ($element instanceof \PhpOffice\PhpWord\Element\TextBreak) {
            return "\n";
        }

        return $texto;
    }
}