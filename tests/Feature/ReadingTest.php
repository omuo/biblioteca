<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\Reading;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function user(Library $library, string $role): User
    {
        static $n = 0;
        $n++;
        $user = User::create(['name' => "L$n", 'username' => "read$n", 'email' => "read$n@example.test", 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);

        return $user;
    }

    public function test_reader_keeps_private_reading_record(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $a = $this->user($lib, 'reader');
        $b = $this->user($lib, 'editor');
        $work = $lib->works()->create(['title' => 'Cien años de soledad']);

        $this->actingAs($a)->withSession(['totp_ok' => true])
            ->put("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura", ['status' => 'read', 'rating' => 5, 'notes' => 'Secreto de A'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $r = Reading::first();
        $this->assertSame(today()->format('Y-m-d'), $r->finished_on->format('Y-m-d'));

        // Actualizar no duplica.
        $this->put("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura", ['status' => 'reading', 'rating' => 4]);
        $this->assertSame(1, Reading::count());
        $this->get("/bibliotecas/{$lib->id}/lecturas")->assertOk()->assertSee('Cien años');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertOk()->assertSee('Mi lectura');

        // B no ve la ficha de A.
        $this->actingAs($b)->withSession(['totp_ok' => true])->get("/bibliotecas/{$lib->id}/lecturas")->assertOk()->assertDontSee('Cien años');
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$work->id}")->assertDontSee('Secreto de A');

        $this->put("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura", ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->put("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura", ['status' => 'want', 'rating' => 9])->assertSessionHasErrors('rating');

        $this->actingAs($a)->withSession(['totp_ok' => true])->delete("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura");
        $this->assertSame(0, Reading::count());
    }

    public function test_non_member_and_other_library_work_are_refused(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $lib2 = Library::create(['name' => 'Otra']);
        $outsider = $this->user($lib2, 'reader');
        $work = $lib->works()->create(['title' => 'X']);
        $member = $this->user($lib, 'reader');

        $this->actingAs($outsider)->withSession(['totp_ok' => true])
            ->put("/bibliotecas/{$lib->id}/catalogo/{$work->id}/lectura", ['status' => 'want'])->assertForbidden();
        $this->actingAs($member)->withSession(['totp_ok' => true])
            ->put("/bibliotecas/{$lib2->id}/catalogo/{$work->id}/lectura", ['status' => 'want'])->assertNotFound();
        $this->assertSame(0, Reading::count());
    }
}
