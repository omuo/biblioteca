<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\User;
use App\Models\Work;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MagazineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function member(Library $library, string $role): User
    {
        static $n = 0;
        $n++;
        $user = User::create(['name' => "M$n", 'username' => "mag$n", 'email' => "mag$n@example.test", 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_editor_creates_magazine_with_issue_and_copy(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');

        $this->get("/bibliotecas/{$lib->id}/catalogo/nueva?tipo=magazine")->assertOk()->assertSee('ISSN');
        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'kind' => 'magazine', 'title' => 'Muy Interesante', 'issn' => '02104-1234',
        ])->assertSessionHasErrors('issn');
        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'kind' => 'magazine', 'title' => 'Muy Interesante', 'issn' => '1234567x',
            'volume' => '12', 'issue_number' => '345', 'published' => '2024-05', 'add_copy' => 1,
        ])->assertRedirect();

        $work = Work::firstOrFail();
        $this->assertSame('magazine', $work->kind);
        $this->assertSame('1234-567X', $work->issn);
        $issue = $work->editions()->firstOrFail();
        $this->assertSame('Vol. 12 · N.º 345 · 2024-05', $issue->label());
        $this->assertSame(1, $issue->copies()->count());

        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertOk()->assertSee('Números')->assertSee('Vol. 12');
        $this->get("/bibliotecas/{$lib->id}/catalogo?tipo=book")->assertOk()->assertDontSee('Muy Interesante');
        $this->get("/bibliotecas/{$lib->id}/catalogo?tipo=magazine")->assertOk()->assertSee('Muy Interesante');
    }

    public function test_adding_issue_and_default_kind_is_book(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->member($lib, 'editor');
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['title' => 'Un libro'])->assertRedirect();
        $this->assertSame('book', Work::firstOrFail()->kind);

        $this->post("/bibliotecas/{$lib->id}/catalogo", ['kind' => 'magazine', 'title' => 'Revista X'])->assertRedirect();
        $mag = Work::where('title', 'Revista X')->firstOrFail();
        $this->assertTrue((bool) $mag->pending);
        $this->post("/bibliotecas/{$lib->id}/catalogo/{$mag->id}/ediciones", ['volume' => '1', 'issue_number' => '2'])->assertRedirect();
        $this->assertSame('2', $mag->editions()->firstOrFail()->issue_number);
        $this->assertFalse($mag->fresh()->pending);
    }
}
