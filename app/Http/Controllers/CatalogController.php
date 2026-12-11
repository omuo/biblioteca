<?php

namespace App\Http\Controllers;

use App\Models\Library;
use Illuminate\Support\Facades\Gate;

/** Base de los controladores del catálogo: todo se acota por la biblioteca de la ruta. */
abstract class CatalogController extends Controller
{
    protected function canView(Library $library): void
    {
        Gate::authorize('view-library', $library);
    }

    protected function canEdit(Library $library): void
    {
        Gate::authorize('edit-catalog', $library);
    }
}
