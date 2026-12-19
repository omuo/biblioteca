<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Location;
use App\Models\User;
use App\Models\Work;
use App\Support\Isbn;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
        Storage::fake('local');
    }

    private function member(Library $library, string $role): User
    {
        static $n = 0;
        $n++;
        $user = User::create(['name' => "U$n", 'username' => "cat$n", 'email' => "cat$n@example.test", 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_isbn_helpers(): void
    {
        $this->assertTrue(Isbn::isValid('9780306406157'));
        $this->assertTrue(Isbn::isValid('0306406152'));
        $this->assertFalse(Isbn::isValid('9780306406158'));
        $this->assertSame('9780306406157', Isbn::to13('0306406152'));
    }

    public function test_editor_creates_book_with_edition_copy_and_cover(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $loc = $lib->locations()->create(['name' => 'Salón']);
        $cat = $lib->categories()->create(['name' => 'Novela']);

        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'title' => 'Don Quijote', 'language' => 'es',
            'contributors' => [['name' => 'Cervantes', 'role' => 'author'], ['name' => '', 'role' => 'author']],
            'categories' => [$cat->id], 'tags' => 'clásico, Clásico, español',
            'isbn' => '0-306-40615-2', 'publisher' => 'Alfaguara', 'published' => '2004',
            'cover' => UploadedFile::fake()->image('c.jpg'),
            'add_copy' => 1, 'location_id' => $loc->id, 'condition' => 'good',
        ])->assertRedirect();

        $work = Work::firstOrFail();
        $this->assertSame($lib->id, $work->library_id);
        $this->assertSame('Cervantes', $work->creditLine());
        $this->assertCount(2, $work->tags);
        $ed = Edition::firstOrFail();
        $this->assertSame('9780306406157', $ed->isbn);
        $this->assertNotNull($ed->cover_path);
        Storage::disk('local')->assertExists($ed->cover_path);
        $this->assertSame(1, Copy::where('edition_id', $ed->id)->where('location_id', $loc->id)->count());

        $this->get("/bibliotecas/{$lib->id}/catalogo?q=cervantes")->assertOk()->assertSee('Don Quijote');
        $this->get("/bibliotecas/{$lib->id}/catalogo?location={$loc->id}")->assertOk()->assertSee('Don Quijote');
        $this->get("/bibliotecas/{$lib->id}/portadas/{$ed->id}")->assertOk();
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertOk()->assertSee('Alfaguara');
    }

    public function test_duplicate_and_invalid_isbn_rejected(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $payload = ['title' => 'A', 'isbn' => '9780306406157'];
        $this->post("/bibliotecas/{$lib->id}/catalogo", $payload)->assertRedirect();
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'B', 'isbn' => '0306406152'])->assertSessionHasErrors('isbn');
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'C', 'isbn' => '1234567890123'])->assertSessionHasErrors('isbn');
    }

    public function test_book_without_edition_is_pending(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Sin datos'])->assertRedirect();
        $this->assertTrue(Work::firstOrFail()->pending);
        $this->assertSame(0, Copy::count());
    }

    public function test_reader_can_view_but_not_edit(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'reader');
        $work = $lib->works()->create(['title' => 'X']);
        $this->get("/bibliotecas/{$lib->id}/catalogo")->assertOk();
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertOk();
        $this->get("/bibliotecas/{$lib->id}/catalogo/nueva")->assertForbidden();
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Y'])->assertForbidden();
        $this->delete("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertForbidden();
    }

    public function test_tenant_isolation(): void
    {
        $mine = Library::create(['name' => 'Mía']);
        $other = Library::create(['name' => 'Ajena']);
        $this->member($mine, 'admin');
        $work = new Work(['title' => 'Secreto']);
        $work->library_id = $other->id;
        $work->save();

        $this->get("/bibliotecas/{$other->id}/catalogo")->assertForbidden();
        $this->get("/bibliotecas/{$mine->id}/catalogo/{$work->id}")->assertNotFound();
        $this->delete("/bibliotecas/{$mine->id}/catalogo/{$work->id}")->assertNotFound();
        $this->assertNotNull(Work::find($work->id));
        // Ubicación de otra biblioteca no admitida.
        $loc = $other->locations()->create(['name' => 'Otra']);
        $this->post("/bibliotecas/{$mine->id}/catalogo", ['title' => 'Z', 'isbn' => '9780306406157', 'add_copy' => 1, 'location_id' => $loc->id])->assertSessionHasErrors('location_id');
    }

    public function test_trash_and_restore(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Borrame', 'isbn' => '9780306406157', 'add_copy' => 1]);
        $work = Work::firstOrFail();
        $this->delete("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertRedirect();
        $this->assertSame(0, Work::count());
        $this->assertSame(0, Copy::count());
        $this->get("/bibliotecas/{$lib->id}/papelera")->assertOk()->assertSee('Borrame');
        $this->post("/bibliotecas/{$lib->id}/papelera/obras/{$work->id}")->assertRedirect();
        $this->assertSame(1, Work::count());
        $this->assertSame(1, Copy::count());
    }

    public function test_locations_hierarchy_and_guards(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $this->post("/bibliotecas/{$lib->id}/ubicaciones", ['name' => 'Casa'])->assertRedirect();
        $casa = Location::firstOrFail();
        $this->post("/bibliotecas/{$lib->id}/ubicaciones", ['name' => 'Salón', 'parent_id' => $casa->id])->assertRedirect();
        $salon = Location::where('name', 'Salón')->firstOrFail();
        $this->assertContains('Casa › Salón', Location::paths($lib->id));
        $this->put("/bibliotecas/{$lib->id}/ubicaciones/{$casa->id}", ['name' => 'Casa', 'parent_id' => $salon->id])->assertSessionHasErrors('parent_id');
        $this->delete("/bibliotecas/{$lib->id}/ubicaciones/{$casa->id}")->assertSessionHas('warning');
        $this->assertSame(2, Location::count());
        $this->get("/bibliotecas/{$lib->id}/organizar")->assertOk();
    }

    public function test_catalog_views_sorting_and_columns(): void
    {
        $library = Library::create(['name' => 'Casa']);
        $this->member($library, 'editor');
        $w = $library->works()->create(['title' => 'Zeta', 'language' => 'es']);
        $e = new Edition(['publisher' => 'Alfa', 'published' => '1999', 'isbn' => '9780306406157']);
        $e->library_id = $library->id;
        $e->work_id = $w->id;
        $e->save();
        $library->works()->create(['title' => 'Alfa libro']);

        foreach (['portadas', 'lista', 'tabla'] as $v) {
            $this->get(route('works.index', [$library, 'vista' => $v, 'orden' => 'autor']))->assertOk()->assertSee('Zeta');
        }
        $this->get(route('works.index', [$library, 'vista' => 'tabla', 'cols' => ['publisher', 'isbn', 'bogus']]))
            ->assertOk()->assertSee('Alfa')->assertSee('9780306406157')->assertDontSee('<th>bogus', false);
        $this->get(route('works.index', [$library, 'orden' => 'anio']))->assertOk();
        $this->get(route('works.index', [$library, 'orden' => 'recientes']))->assertOk();
        // La preferencia queda recordada en la cookie
        $this->get(route('works.index', [$library]))->assertOk();
        $this->get(route('works.show', [$library, $w]))->assertOk()->assertSee('quick');
    }
}
