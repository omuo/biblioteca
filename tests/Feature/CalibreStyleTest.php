<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\Library;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CalibreStyleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    private function editor(Library $library): User
    {
        $user = User::create(['name' => 'U', 'username' => 'cal'.uniqid(), 'email' => uniqid().'@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => 'editor']);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_preview_merges_sources_and_offers_alternatives_and_covers(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->editor($lib);
        Http::fake([
            'catalogo.bne.es/*' => Http::response('<?xml version="1.0"?><searchRetrieveResponse><records><record><recordData><record xmlns="http://www.loc.gov/MARC21/slim"><leader>00000nam a2200000 a 4500</leader><controlfield tag="008">200101s2019    sp            000 0 spa d</controlfield><datafield tag="245" ind1="1" ind2="0"><subfield code="a">Una pica en Flandes /</subfield><subfield code="c">Fernando Martínez Laínez</subfield></datafield><datafield tag="264" ind1=" " ind2="1"><subfield code="b">Edaf,</subfield></datafield></record></recordData></record></records></searchRetrieveResponse>'),
            'www.googleapis.com/*' => Http::response(['items' => [['volumeInfo' => ['title' => 'Una pica en Flandes', 'authors' => ['F. Martínez Laínez'], 'pageCount' => 400, 'description' => 'Sinopsis larga de prueba', 'categories' => ['History / Spain'], 'imageLinks' => ['thumbnail' => 'http://books.google.com/c.jpg?zoom=1']]]]]),
            'openlibrary.org/*' => Http::response([]),
        ]);

        $res = $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788441439573'])->assertOk();
        $res->assertSee('BNE + Google Books');
        $res->assertSee('data-candidates', false);
        $res->assertSee('value="Fernando Martínez Laínez"', false); // autor de la mención de responsabilidad de la BNE
        $res->assertSee('value="2019"', false); // año de 008
        $res->assertSee('value="400"', false); // páginas desde Google
        $res->assertSee('https://books.google.com/c.jpg?zoom=1', false);
        $res->assertSee('History');
        $res->assertSee('name="rows[0][signature]"', false)->assertSee('data-unesco-input', false);
    }

    public function test_edit_form_includes_main_edition_and_saves_it(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->editor($lib);
        $w = $lib->works()->create(['title' => 'Libro']);
        $e = new Edition(['isbn' => '9780306406157', 'publisher' => 'Edaf', 'pages' => 200]);
        $e->library_id = $lib->id;
        $e->work_id = $w->id;
        $e->save();

        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}/editar")->assertOk()->assertSee('value="Edaf"', false)->assertSee('9780306406157');
        $this->put("/bibliotecas/{$lib->id}/catalogo/{$w->id}", ['title' => 'Libro', 'publisher' => 'Alianza', 'pages' => 210, 'isbn' => '9780306406157'])->assertRedirect();
        $this->assertSame('Alianza', $e->fresh()->publisher);
        $this->assertSame(210, $e->fresh()->pages);
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}")->assertOk()->assertSee('Ficha completa')->assertSee('Alianza');
    }

    public function test_marc_partial_for_modal_and_library_goes_to_catalog(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->editor($lib);
        $w = $lib->works()->create(['title' => 'Libro']);
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}/marc?parcial=1")->assertOk()->assertDontSee('<html', false)->assertSee('MARC 21');
        $this->get("/bibliotecas/{$lib->id}")->assertRedirect("/bibliotecas/{$lib->id}/catalogo");
        $this->get("/bibliotecas/{$lib->id}/catalogo")->assertOk()->assertSee('class="tabs"', false);
    }
}
