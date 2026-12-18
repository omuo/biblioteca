<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\User;
use App\Models\Work;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function editor(Library $library): User
    {
        $user = User::create(['name' => 'Ed', 'username' => 'mapeditor', 'email' => 'mapeditor@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => 'editor']);
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_creates_map_with_sheet_scale_and_copy(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->editor($lib);

        $this->get("/bibliotecas/{$lib->id}/catalogo/nueva?tipo=map")->assertOk()->assertSee('Escala');
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['kind' => 'map', 'title' => 'MTN', 'scale' => 'grande', 'sheet_number' => '1'])->assertSessionHasErrors('scale');
        $this->post("/bibliotecas/{$lib->id}/catalogo", [
            'kind' => 'map', 'title' => 'Mapa Topográfico Nacional', 'scale' => '1:25.000',
            'sheet_number' => '0535-II', 'area' => 'Sierra de Guadarrama', 'published' => '2019', 'add_copy' => 1,
        ])->assertRedirect();

        $work = Work::firstOrFail();
        $this->assertSame('map', $work->kind);
        $sheet = $work->editions()->firstOrFail();
        $this->assertSame('25000', $sheet->scale);
        $this->assertSame('1:25.000', $sheet->scaleLabel());
        $this->assertSame('Hoja 0535-II · 1:25.000 · 2019', $sheet->label());
        $this->assertSame(1, $sheet->copies()->count());

        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertOk()->assertSee('Sierra de Guadarrama')->assertSee('Hojas y ediciones');
        $this->get("/bibliotecas/{$lib->id}/catalogo?tipo=map")->assertOk()->assertSee('Mapa Topográfico Nacional');
        $this->get("/bibliotecas/{$lib->id}/catalogo?tipo=magazine")->assertOk()->assertDontSee('Mapa Topográfico Nacional');
    }

    public function test_scale_with_prefix_and_plain_digits_normalise(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $this->editor($lib);
        $this->post("/bibliotecas/{$lib->id}/catalogo", ['kind' => 'map', 'title' => 'A', 'scale' => '10000'])->assertRedirect();
        $this->assertSame('10000', Work::firstOrFail()->editions()->firstOrFail()->scale);
    }
}
