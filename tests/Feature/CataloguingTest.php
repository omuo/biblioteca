<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Subject;
use App\Models\User;
use App\Models\Work;
use App\Support\Marc;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CataloguingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function member(Library $library, string $role = 'editor'): User
    {
        static $n = 0;
        $n++;
        $user = User::create(['name' => "C$n", 'username' => "cg$n", 'email' => "cg$n@example.test", 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_full_cataloguing_fields_and_subjects_are_saved(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $parent = $lib->subjects()->create(['name' => 'Novela', 'scheme' => 'own']);

        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'title' => 'La sombra del viento', 'language' => 'es', 'genre' => 'Novela', 'first_published' => '2001',
            'dewey' => '863.64', 'udc' => '821.134.2-31', 'original_language' => 'cat',
            'subjects' => 'Novela; Guerra Civil; novela',
            'publisher' => 'Planeta', 'published' => '2004', 'pages' => 487, 'dimensions' => '23 × 15 cm',
            'illustrations' => 'mapas', 'weight_g' => 640, 'printing' => '3.ª', 'legal_deposit' => 'B-1234-2004',
            'add_copy' => 1, 'signature' => 'N ZAF som', 'inventory_number' => 'I-42', 'price' => '19,95', 'acquired_on' => '2020-05-01',
        ])->assertSessionDoesntHaveErrors();

        $work = Work::firstOrFail();
        $this->assertSame('863.64', $work->dewey);
        $this->assertSame(2, $work->subjects()->count());
        $this->assertSame($parent->id, $work->subjects()->where('name', 'Novela')->value('subjects.id'));
        $this->assertSame(640, Edition::firstOrFail()->weight_g);
        $copy = Copy::firstOrFail();
        $this->assertSame('N ZAF som', $copy->signature);
    }

    public function test_pages_render_with_new_data(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Z', 'genre' => 'Ensayo', 'subjects' => 'Historia', 'publisher' => 'P', 'illustrations' => 'láminas', 'add_copy' => 1, 'signature' => 'H 1', 'price' => '5,5'])->assertSessionDoesntHaveErrors();
        $w = Work::firstOrFail();
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}")->assertOk()->assertSee('Ensayo')->assertSee('H 1')->assertSee('5,50')->assertSee('láminas');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}/editar")->assertOk()->assertSee('Historia');
        $this->get("/bibliotecas/{$lib->id}/catalogo/nueva")->assertOk();
        $this->get("/bibliotecas/{$lib->id}/organizar")->assertOk()->assertSee('Tesauro de materias')->assertSee('Historia');
        $this->get("/bibliotecas/{$lib->id}/exportar")->assertOk()->assertSee('MARC 21');
    }

    public function test_extra_fields_are_saved_and_exported_to_marc(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'title' => 'Premiado', 'country' => 'España', 'audience' => 'Adulto', 'awards' => 'Premio Nadal 1999', 'contents' => 'I. Inicio',
            'publisher' => 'P', 'binding' => 'Tapa dura', 'oclc' => '12345', 'lccn' => '2001001', 'url' => 'https://example.test/x',
            'add_copy' => 1, 'acquisition_method' => 'gift', 'current_value' => '30,5',
        ])->assertSessionDoesntHaveErrors();
        $w = Work::firstOrFail();
        $this->assertSame('Premio Nadal 1999', $w->awards);
        $this->assertSame('gift', Copy::firstOrFail()->acquisition_method);
        $tags = collect(Marc::recordsFor($lib, $w)[0]['fields'])->pluck('tag')->all();
        foreach (['010', '035', '505', '521', '586', '856'] as $t) {
            $this->assertContains($t, $tags);
        }
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Mal', 'publisher' => 'P', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    }

    public function test_price_accepts_decimal_and_defaults_to_euro(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'X', 'publisher' => 'Y', 'add_copy' => 1, 'price' => '12.50'])->assertSessionDoesntHaveErrors();
        $this->assertSame('EUR', Copy::firstOrFail()->currency);
        $this->assertEquals('12.50', Copy::firstOrFail()->price);
    }

    public function test_thesaurus_hierarchy_filter_and_import(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $csv = UploadedFile::fake()->createWithContent('t.csv', "término;genérico;vocabulario;código;nota\nLiteratura;;own;;\nNovela;Literatura;own;N1;Ficción en prosa\nNovela histórica;Novela;own;;\n");
        $this->post("/bibliotecas/{$lib->id}/materias/importar", ['file' => $csv])->assertSessionHasNoErrors();

        $lit = $lib->subjects()->where('name', 'Literatura')->firstOrFail();
        $hist = $lib->subjects()->where('name', 'Novela histórica')->firstOrFail();
        $this->assertSame('Novela › Novela histórica', collect([$hist->parent->name, $hist->name])->implode(' › '));
        $this->assertCount(3, $lit->descendantIds());

        $work = new Work(['title' => 'Los pilares de la Tierra']);
        $work->library_id = $lib->id;
        $work->save();
        $work->subjects()->attach($hist->id);
        $other = new Work(['title' => 'Un manual']);
        $other->library_id = $lib->id;
        $other->save();

        $this->get("/bibliotecas/{$lib->id}/catalogo?subject={$lit->id}")->assertSee('Los pilares de la Tierra')->assertDontSee('Un manual');
    }

    public function test_subject_cannot_be_its_own_descendant(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $a = $lib->subjects()->create(['name' => 'A', 'scheme' => 'own']);
        $b = $lib->subjects()->create(['name' => 'B', 'scheme' => 'own', 'parent_id' => $a->id]);
        $this->put("/bibliotecas/{$lib->id}/materias/{$a->id}", ['name' => 'A', 'scheme' => 'own', 'parent_id' => $b->id])->assertSessionHasErrors('parent_id');
    }

    public function test_marc_record_has_expected_fields_and_valid_iso2709(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $work = new Work(['title' => 'Año de ñandú', 'subtitle' => 'Prueba', 'language' => 'es', 'genre' => 'Novela', 'dewey' => '863', 'udc' => '821.134.2']);
        $work->library_id = $lib->id;
        $work->save();
        $author = $lib->people()->create(['name' => 'Cervantes, Miguel']);
        $work->contributions()->create(['person_id' => $author->id, 'role' => 'author', 'position' => 0]);
        $s = $lib->subjects()->create(['name' => 'Literatura española', 'scheme' => 'unesco', 'code' => 'x1']);
        $work->subjects()->attach($s->id);
        $ed = new Edition(['isbn' => '9780306406157', 'publisher' => 'Alfaguara', 'place' => 'Madrid', 'published' => '2004', 'pages' => 100]);
        $ed->library_id = $lib->id;
        $ed->work_id = $work->id;
        $ed->save();
        $copy = new Copy(['condition' => 'good', 'signature' => 'N CER', 'price' => 10, 'currency' => 'EUR']);
        $copy->library_id = $lib->id;
        $copy->edition_id = $ed->id;
        $copy->save();

        $records = Marc::recordsFor($lib, $work);
        $tags = collect($records[0]['fields'])->pluck('tag')->all();
        foreach (['001', '008', '020', '041', '080', '082', '100', '245', '264', '300', '650', '655', '541', '852'] as $t) {
            $this->assertContains($t, $tags, "falta $t");
        }
        $f008 = collect($records[0]['fields'])->firstWhere('tag', '008')['value'];
        $this->assertSame(40, strlen($f008));
        $this->assertSame('spa', substr($f008, 35, 3));

        // ISO 2709: la longitud de la cabecera debe coincidir con los bytes reales (hay caracteres multibyte).
        $mrc = Marc::mrc($records);
        $this->assertSame((int) substr($mrc, 0, 5), strlen($mrc));
        $this->assertStringEndsWith("\x1E\x1D", $mrc);
        $base = (int) substr($mrc, 12, 5);
        $this->assertSame("\x1E", $mrc[$base - 1]);
        $this->assertSame(0, ($base - 25) % 12);

        $xml = Marc::xml($records);
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('Año de ñandú', $xml);
    }

    public function test_marc_pages_and_downloads_respect_membership(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $work = new Work(['title' => 'Libro']);
        $work->library_id = $lib->id;
        $work->save();

        $this->member($lib, 'reader');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}/marc")->assertOk()->assertSee('245');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}/marc.xml")->assertOk()->assertHeader('Content-Type', 'application/marcxml+xml; charset=UTF-8');
        $this->get("/bibliotecas/{$lib->id}/exportar/marc.xml")->assertOk();
        $this->get("/bibliotecas/{$lib->id}/exportar/marc.mrc")->assertOk();

        $stranger = Library::create(['name' => 'Otra']);
        $this->get("/bibliotecas/{$stranger->id}/exportar/marc.xml")->assertForbidden();
    }

    public function test_csv_export_includes_new_columns(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $path = \App\Support\CatalogExport::build($lib);
        $zip = new \ZipArchive;
        $zip->open($path);
        $this->assertNotFalse($zip->locateName('materias.csv'));
        $this->assertStringContainsString('dewey', $zip->getFromName('obras.csv'));
        $this->assertStringContainsString('signatura', $zip->getFromName('ejemplares.csv'));
        $zip->close();
        unlink($path);
    }

    public function test_marcxml_round_trip_through_import_preview(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib);
        $work = new Work(['title' => 'Año de ñandú', 'language' => 'es', 'genre' => 'Novela', 'dewey' => '863.64', 'udc' => '821.134.2', 'series' => 'Serie X']);
        $work->library_id = $lib->id;
        $work->save();
        $a = $lib->people()->create(['name' => 'Cervantes, Miguel']);
        $work->contributions()->create(['person_id' => $a->id, 'role' => 'author', 'position' => 0]);
        $s = $lib->subjects()->create(['name' => 'Literatura española', 'scheme' => 'unesco']);
        $work->subjects()->attach($s->id);
        $w2 = new Work(['title' => 'Sin ISBN']);
        $w2->library_id = $lib->id;
        $w2->save();
        foreach ([[$work, '9780306406157'], [$w2, null]] as [$w, $isbn]) {
            $e = new Edition(['isbn' => $isbn, 'publisher' => 'Alfaguara', 'place' => 'Madrid', 'published' => '2004', 'pages' => 100, 'dimensions' => '23 cm']);
            $e->library_id = $lib->id;
            $e->work_id = $w->id;
            $e->save();
        }
        $xml = Marc::xml([...Marc::recordsFor($lib, $work), ...Marc::recordsFor($lib, $w2)]);

        // Otra biblioteca importa el fichero.
        $dest = Library::create(['name' => 'Destino']);
        $this->member($dest);
        $file = UploadedFile::fake()->createWithContent('m.xml', $xml);
        $resp = $this->post("/bibliotecas/{$dest->id}/catalogo/importar/marc", ['marc' => $file])->assertOk();
        $resp->assertSee('Año de ñandú')->assertSee('Literatura española')->assertSee('863.64');

        $this->post("/bibliotecas/{$dest->id}/catalogo/importar/guardar", ['rows' => [
            ['include' => 1, 'status' => 'found', 'source' => 'MARCXML', 'isbn' => '9780306406157', 'title' => 'Año de ñandú', 'authors' => 'Miguel Cervantes', 'publisher' => 'Alfaguara',
                'place' => 'Madrid', 'dewey' => '863.64', 'udc' => '821.134.2', 'genre' => 'Novela', 'subjects' => 'Literatura española; Novela', 'dimensions' => '23 cm'],
            ['include' => 1, 'status' => 'found', 'source' => 'MARCXML', 'isbn' => '', 'title' => 'Sin ISBN', 'subjects' => ''],
        ]])->assertSessionDoesntHaveErrors();

        $imp = Work::where('library_id', $dest->id)->where('title', 'Año de ñandú')->firstOrFail();
        $this->assertSame('863.64', $imp->dewey);
        $this->assertSame(['Literatura española', 'Novela'], $imp->subjects()->orderBy('name')->pluck('name')->all());
        $this->assertSame('other', $dest->subjects()->where('name', 'Novela')->value('scheme'));
        $this->assertSame('Madrid', $imp->editions()->first()->place);
        $this->assertNull(Work::where('library_id', $dest->id)->where('title', 'Sin ISBN')->firstOrFail()->editions()->first()->isbn);
        // Reimportar el mismo fichero marca el de ISBN como duplicado.
        $this->post("/bibliotecas/{$dest->id}/catalogo/importar/marc", ['marc' => UploadedFile::fake()->createWithContent('m.xml', $xml)])->assertSee(__('catalog.duplicate'));
    }

    public function test_bne_record_brings_subjects_and_classification(): void
    {
        $xml = '<?xml version="1.0"?><record xmlns="http://www.loc.gov/MARC21/slim"><leader>x</leader>'
            .'<datafield tag="245" ind1="1" ind2="0"><subfield code="a">T /</subfield></datafield>'
            .'<datafield tag="082" ind1="0" ind2="4"><subfield code="a">863/.64</subfield></datafield>'
            .'<datafield tag="080" ind1=" " ind2=" "><subfield code="a">821.134.2</subfield></datafield>'
            .'<datafield tag="650" ind1=" " ind2="7"><subfield code="a">Novela histórica.</subfield></datafield>'
            .'<datafield tag="651" ind1=" " ind2="7"><subfield code="a">España</subfield></datafield></record>';
        $r = \App\Support\BneSru::parse($xml)[0];
        $this->assertSame('863.64', $r['dewey']);
        $this->assertSame('821.134.2', $r['udc']);
        $this->assertSame(['Novela histórica', 'España'], $r['subjects']);
    }
}
