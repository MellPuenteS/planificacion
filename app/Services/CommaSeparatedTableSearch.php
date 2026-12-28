<?php

namespace App\Services;

use Filament\Tables\Columns\Column;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Búsqueda de tablas que admite varias frases separadas por comas.
 *
 * Cada término se busca como una frase contigua, tal como aparece en el
 * documento: «refineria hermanos diaz» solo coincide con ese texto seguido.
 * Los términos separados por comas se unen con OR: «refineria hermanos diaz,
 * cupet» devuelve las filas que mencionan la refinería o CUPET.
 *
 * La comparación ignora mayúsculas y acentos para que «refineria» encuentre
 * «Refinería».
 */
class CommaSeparatedTableSearch
{
    /**
     * Equivalentes sin acento usados en SQLite (y otros motores sin
     * translate()). En PostgreSQL se usa translate() nativo.
     *
     * @var array<string, string>
     */
    private const ACCENT_FOLDS = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o',
        'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
    ];

    public static function apply(Builder $query, string $search, Table $table): void
    {
        $terms = self::terms($search);

        if ($terms === []) {
            return;
        }

        $columns = array_values(array_filter(
            $table->getColumns(),
            fn (Column $column): bool => ! $column->isHidden() && $column->isGloballySearchable(),
        ));

        if ($columns === []) {
            return;
        }

        $model = $query->getModel();

        $query->where(function (Builder $query) use ($terms, $columns, $model): void {
            foreach ($terms as $index => $term) {
                $query->{$index === 0 ? 'where' : 'orWhere'}(
                    fn (Builder $query) => self::applyTerm($query, $term, $columns, $model),
                );
            }
        });
    }

    /**
     * Cada coma (o punto y coma) separa una frase de búsqueda distinta. Los
     * espacios internos se normalizan para comparar la frase completa.
     *
     * @return list<string>
     */
    public static function terms(string $search): array
    {
        $terms = preg_split('/[,;]+/u', $search) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $term): string => trim(
                preg_replace('/\s+/u', ' ', $term) ?? '',
            ),
            $terms,
        ), static fn (string $term): bool => $term !== ''));
    }

    /**
     * Aplica un único término de búsqueda sobre una columna concreta,
     * ignorando mayúsculas y acentos. Se usa cuando el usuario elige la
     * columna donde quiere buscar en lugar de recorrer todas las visibles.
     */
    public static function searchTerm(Builder $query, string $column, string $term, string $boolean = 'and'): void
    {
        $pattern = '%'.self::fold($term).'%';

        self::whereFoldedLike(
            $query,
            $query->getModel()->qualifyColumn($column),
            $pattern,
            $boolean,
        );
    }

    /**
     * @param  array<int, Column>  $columns
     */
    private static function applyTerm(Builder $query, string $term, array $columns, Model $model): void
    {
        $pattern = '%'.self::fold($term).'%';

        foreach ($columns as $column) {
            $relationship = $column->getRelationshipName($model);

            foreach ($column->getSearchColumns($model) as $searchColumn) {
                if ($relationship === null) {
                    self::whereFoldedLike(
                        $query,
                        $model->qualifyColumn($searchColumn),
                        $pattern,
                        'or',
                    );

                    continue;
                }

                $query->orWhereHas(
                    $relationship,
                    function (Builder $related) use ($searchColumn, $pattern): void {
                        self::whereFoldedLike(
                            $related,
                            $related->getModel()->qualifyColumn($searchColumn),
                            $pattern,
                            'and',
                        );
                    },
                );
            }
        }
    }

    private static function whereFoldedLike(Builder $query, string $column, string $pattern, string $boolean): void
    {
        $query->whereRaw(
            sprintf('%s like ?', self::foldedColumn($column, $query->getConnection()->getDriverName())),
            [$pattern],
            $boolean,
        );
    }

    private static function foldedColumn(string $column, string $driver): string
    {
        // El CAST permite buscar también en columnas que no son texto, como
        // las horas (tipo time en PostgreSQL).
        $column = "cast({$column} as text)";

        if ($driver === 'pgsql') {
            return "translate(lower({$column}), 'áéíóúüñ', 'aeiouun')";
        }

        $expression = $column;

        foreach (self::ACCENT_FOLDS as $accent => $plain) {
            $expression = "replace({$expression}, '{$accent}', '{$plain}')";
        }

        return "lower({$expression})";
    }

    private static function fold(string $value): string
    {
        return mb_strtolower(Str::ascii($value));
    }
}
