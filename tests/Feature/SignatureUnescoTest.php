<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Library;
use App\Models\Subject;
use App\Models\User;
use App\Models\Work;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SignatureUnescoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function lib(): Library
    {
        $lib = Library::create(['name' => 'Casa']);
        $user = User::create(['name' => 'S', 'username' => 'sig1', 'email' => 'sig1@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $lib->members()->attach($user->id, ['role' => 'editor']);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $lib;
    }

    public function test_empty_signature_is_generated_and_labels_print(): void
    {
        $lib = $this->lib();
        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'title' => 'La milicia', 'udc' => '94(460)', 'contributors' => [['name' => 'Cañizares, Pedro', 'role' => 'author']],
            'publisher' => 'P', 'add_copy' => 1,
        ])->assertSessionDoesntHaveErrors();
        $this->assertSame('94(460) CAÑ mil', Copy::firstOrFail()->signature);
        $this->get("/bibliotecas/{$lib->id}/etiquetas")->assertOk()->assertSee('CAÑ')->assertSee('mil');
    }

    public function test_unesco_search_and_hierarchy_import(): void
    {
        $lib = $this->lib();
        Http::fake([
            '*/search*' => Http::response(['results' => [
                ['uri' => 'http://vocabularies.unesco.org/thesaurus/concept9854', 'prefLabel' => 'Enseñanza de la historia'],
                ['uri' => 'http://vocabularies.unesco.org/thesaurus/concept9854', 'prefLabel' => 'Enseñanza de la historia'],
            ]]),
            '*/broaderTransitive*' => Http::response(['broaderTransitive' => [
                'http://vocabularies.unesco.org/thesaurus/concept9854' => ['prefLabel' => 'Enseñanza de la historia', 'broader' => ['http://vocabularies.unesco.org/thesaurus/concept10442']],
                'http://vocabularies.unesco.org/thesaurus/concept10442' => ['prefLabel' => 'Humanidades'],
            ]]),
        ]);
        $this->getJson("/bibliotecas/{$lib->id}/materias/unesco?q=histo")->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.code', 'concept9854');
        $this->postJson("/bibliotecas/{$lib->id}/materias/unesco", ['uri' => 'http://vocabularies.unesco.org/thesaurus/concept9854'])
            ->assertOk()->assertJsonPath('name', 'Enseñanza de la historia');
        $this->postJson("/bibliotecas/{$lib->id}/materias/unesco", ['uri' => 'http://evil.example/x'])->assertStatus(422);

        $s = Subject::where('name', 'Enseñanza de la historia')->firstOrFail();
        $this->assertSame('unesco', $s->scheme);
        $this->assertSame('concept9854', $s->code);
        $this->assertSame('Humanidades › Enseñanza de la historia', $s->path());

        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'X', 'subjects' => 'Enseñanza de la historia'])->assertSessionDoesntHaveErrors();
        $this->assertSame($s->id, Work::firstOrFail()->subjects()->value('subjects.id'));
    }

    public function test_isbn_import_sets_signature_and_fill_command(): void
    {
        $lib = $this->lib();
        $this->post("/bibliotecas/{$lib->id}/catalogo/importar/guardar", ['rows' => [
            ['isbn' => '9780306406157', 'status' => 'found', 'source' => 'X', 'include' => 1, 'title' => 'El Quijote', 'authors' => 'Miguel de Cervantes', 'udc' => '821.134.2', 'signature' => '', 'subjects' => ''],
        ]])->assertSessionDoesntHaveErrors();
        $this->assertSame('821.134.2 CER qui', Copy::firstOrFail()->signature);

        Copy::query()->update(['signature' => null]);
        $this->post("/bibliotecas/{$lib->id}/etiquetas/generar")->assertRedirect();
        $this->assertSame('821.134.2 CER qui', Copy::firstOrFail()->signature);
    }

    public function test_language_is_stored_as_two_letter_code_and_shown_by_name(): void
    {
        $lib = $this->lib();
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Idioma', 'language' => 'spa', 'original_language' => 'eng'])->assertSessionDoesntHaveErrors();
        $w = Work::firstOrFail();
        $this->assertSame('es', $w->language);
        $this->assertSame('en', $w->original_language);
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}")->assertOk()->assertSee('Español')->assertSee('Inglés');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$w->id}/editar")->assertOk()->assertSee('<option value="es" selected>', false);
    }
}
