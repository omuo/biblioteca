<?php

namespace App\Support;

/** Vistas, ordenaciones y columnas disponibles en el listado del catálogo. */
class CatalogColumns
{
    public const VIEWS = ['portadas', 'lista', 'tabla'];

    public const SORTS = ['titulo', 'autor', 'anio', 'recientes'];

    /** Clave => clave de traducción en catalog.cols.* */
    public const ALL = [
        'kind' => 1, 'author' => 1, 'publisher' => 1, 'published' => 1, 'isbn' => 1, 'language' => 1, 'pages' => 1,
        'series' => 1, 'dewey' => 1, 'udc' => 1, 'genre' => 1, 'categories' => 1, 'subjects' => 1, 'tags' => 1,
        'signature' => 1, 'location' => 1, 'copies' => 1, 'first_published' => 1, 'country' => 1,
    ];

    public const DEFAULT = ['author', 'publisher', 'published', 'isbn', 'copies'];
}
