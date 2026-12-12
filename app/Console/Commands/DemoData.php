<?php

namespace App\Console\Commands;

use App\Models\Library;
use Illuminate\Console\Command;

/** Datos FICTICIOS para probar la aplicación. Nunca se ejecuta solo. */
class DemoData extends Command
{
    protected $signature = 'biblioteca:demo {library : ID de la biblioteca} {--force : No pedir confirmación}';

    protected $description = 'Añade unos pocos libros ficticios a una biblioteca para probar';

    public function handle(): int
    {
        $library = Library::find($this->argument('library'));
        if (! $library) {
            $this->error('No existe esa biblioteca.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Añadir datos de ejemplo a «{$library->name}»?")) {
            return self::SUCCESS;
        }
        $home = $library->locations()->firstOrCreate(['name' => 'Casa (ejemplo)']);
        $shelf = $library->locations()->firstOrCreate(['name' => 'Estantería 1 (ejemplo)', 'parent_id' => $home->id]);
        $novel = $library->categories()->firstOrCreate(['name' => 'Novela (ejemplo)']);
        $books = [
            ['El jardín de las mareas', 'Marta Ficticia', '9788400000009', 'Editorial Ejemplo', '2010'],
            ['Cartografía de la niebla', 'Julián Inventado', '9788400000016', 'Ediciones Demo', '1998'],
            ['Breve historia del faro', 'Marta Ficticia', '9788400000023', 'Editorial Ejemplo', '2015'],
        ];
        foreach ($books as [$title, $author, $isbn, $publisher, $year]) {
            if ($library->editions()->where('isbn', $isbn)->exists()) {
                continue;
            }
            $work = $library->works()->create(['title' => $title, 'language' => 'es']);
            $person = $library->people()->firstOrCreate(['name' => $author]);
            $work->contributions()->create(['person_id' => $person->id, 'role' => 'author', 'position' => 0]);
            $work->categories()->syncWithoutDetaching([$novel->id]);
            $edition = $library->editions()->make(['isbn' => $isbn, 'publisher' => $publisher, 'published' => $year]);
            $edition->work_id = $work->id;
            $edition->save();
            $copy = $library->copies()->make(['location_id' => $shelf->id, 'condition' => 'good']);
            $copy->edition_id = $edition->id;
            $copy->save();
        }
        $this->info('Datos de ejemplo añadidos. Se pueden borrar desde el catálogo.');

        return self::SUCCESS;
    }
}
