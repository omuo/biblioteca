<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Setting;
use App\Models\User;
use App\Models\Work;
use App\Support\IsbnLookup;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
        Storage::fake('local');
        Http::preventStrayRequests(); // ninguna prueba debe salir a internet (BNE incluido)
    }

    private function member(Library $library, string $role): User
    {
        $user = User::create(['name' => 'U', 'username' => 'imp'.uniqid(), 'email' => uniqid().'@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    private function fakeGoogle(): void
    {
        Http::fake([
            'www.googleapis.com/*' => Http::response(['items' => [['volumeInfo' => [
                'title' => 'Libro de prueba', 'authors' => ['Ana Pérez', 'Luis Gómez'], 'publisher' => 'Editorial X', 'publishedDate' => '2001-05-02',
                'pageCount' => 321, 'language' => 'es', 'imageLinks' => ['thumbnail' => 'http://books.google.com/cover.jpg'],
            ]]]]),
            'openlibrary.org/*' => Http::response([]),
            'books.google.com/*' => Http::response(str_repeat('x', 10), 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    public function test_preview_classifies_rows(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $this->fakeGoogle();
        $w = $lib->works()->create(['title' => 'Ya tengo']);
        $e = new Edition(['isbn' => '9780306406157']);
        $e->library_id = $lib->id;
        $e->work_id = $w->id;
        $e->save();

        $res = $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => "9780306406157\n9788437604947\n123"]);
        $res->assertOk()->assertSee('Ya tengo')->assertSee('Libro de prueba')->assertSee('Ana Pérez, Luis Gómez')->assertSee('Google Books');
        $this->assertSame(1, Edition::count()); // la vista previa no guarda nada
    }

    public function test_fallback_to_open_library(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        Http::fake([
            'www.googleapis.com/*' => Http::response('boom', 500),
            'openlibrary.org/*' => Http::response(['ISBN:9788437604947' => ['title' => 'Desde OL', 'authors' => [['name' => 'Autor OL']]]]),
        ]);
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788437604947'])->assertSee('Desde OL')->assertSee('Open Library');

    }

    public function test_not_found_row(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        Http::fake(['*' => Http::response([], 404)]);
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788437604947'])->assertSee(__('catalog.not_found'));
    }

    public function test_store_creates_found_and_pending_records(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $loc = $lib->locations()->create(['name' => 'Salón']);
        Http::fake(['books.google.com/*' => Http::response(str_repeat('x', 10), 200, ['Content-Type' => 'image/jpeg'])]);

        $this->post("/bibliotecas/{$lib->id}/catalogo/importar/guardar", [
            'location_id' => $loc->id,
            'rows' => [
                ['include' => 1, 'status' => 'found', 'isbn' => '9788437604947', 'title' => 'Libro de prueba', 'authors' => 'Ana Pérez, Luis Gómez', 'publisher' => 'Editorial X', 'published' => '2001', 'pages' => '321', 'language' => 'es', 'cover_url' => 'https://books.google.com/c.jpg'],
                ['include' => 1, 'status' => 'notfound', 'isbn' => '9780306406157'],
                ['status' => 'found', 'isbn' => '9780140449136', 'title' => 'No marcado'],
            ],
        ])->assertRedirect("/bibliotecas/{$lib->id}/catalogo");

        $this->assertSame(2, Work::count());
        $found = Work::where('title', 'Libro de prueba')->firstOrFail();
        $this->assertFalse($found->pending);
        $this->assertSame('Ana Pérez, Luis Gómez', $found->creditLine());
        $this->assertSame(1, Copy::where('location_id', $loc->id)->count());
        $pending = Work::where('pending', true)->firstOrFail();
        $this->assertSame(0, Copy::where('edition_id', $pending->editions()->first()->id)->count());
        // Portada demasiado pequeña (<1500 bytes) se descarta, pero el libro se crea igual.
        $this->assertNull(Edition::where('isbn', '9788437604947')->first()->cover_path);
    }

    public function test_store_skips_duplicates_and_reader_forbidden(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $row = ['include' => 1, 'status' => 'found', 'isbn' => '9788437604947', 'title' => 'Uno'];
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar/guardar", ['rows' => [$row]]);
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar/guardar", ['rows' => [$row]]);
        $this->assertSame(1, Work::count());

        $this->member($lib, 'reader');
        $this->get("/bibliotecas/{$lib->id}/catalogo/importar")->assertForbidden();
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788437604947'])->assertForbidden();
    }

    public function test_cover_host_allowlist(): void
    {
        $this->assertTrue(IsbnLookup::coverHostAllowed('https://books.google.com/x.jpg'));
        $this->assertTrue(IsbnLookup::coverHostAllowed('https://ia800000.us.archive.org/x.jpg'));
        $this->assertFalse(IsbnLookup::coverHostAllowed('http://books.google.com/x.jpg'));
        $this->assertFalse(IsbnLookup::coverHostAllowed('https://evil.example/x.jpg'));
        $this->assertFalse(IsbnLookup::coverHostAllowed('https://127.0.0.1/x.jpg'));
        $this->assertFalse(IsbnLookup::coverHostAllowed('https://books.google.com.evil.test/x.jpg'));
    }

    public function test_quota_error_is_explained_and_key_is_sent(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        Setting::put('google_books_key', Crypt::encryptString('ABC_key-1'));
        Http::fake([
            'www.googleapis.com/*' => Http::response(['error' => ['code' => 429]], 429),
            'openlibrary.org/*' => Http::response([], 404),
        ]);
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788441443310'])
            ->assertSee('Google Books: clave rechazada o límite agotado', false);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'googleapis.com') && str_contains($r->url(), 'key=ABC_key-1'));
    }

    public function test_open_library_edition_fallback(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        Http::fake([
            'www.googleapis.com/*' => Http::response(['items' => []]),
            'openlibrary.org/api/books*' => Http::response([]),
            'openlibrary.org/isbn/*' => Http::response(['title' => 'Presidio', 'publishers' => ['Edaf'], 'authors' => [['key' => '/authors/OL1A']]]),
            'openlibrary.org/authors/*' => Http::response(['name' => 'Jorge Luis García Ruiz']),
        ]);
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar", ['isbns' => '9788441443310'])->assertSee('Presidio')->assertSee('Jorge Luis García Ruiz');
    }
}
