<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Loan;
use App\Models\User;
use App\Models\Work;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanTest extends TestCase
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
        $user = User::create(['name' => "P$n", 'username' => "loan$n", 'email' => "loan$n@example.test", 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);

        return $user;
    }

    private function copy(Library $library): Copy
    {
        $work = $library->works()->create(['title' => 'Libro']);
        $edition = $work->editions()->make();
        $edition->library_id = $library->id;
        $edition->save();

        $copy = $edition->copies()->make(['condition' => 'good']);
        $copy->library_id = $library->id;
        $copy->save();

        return $copy;
    }

    private function as(User $u): static
    {
        return $this->actingAs($u)->withSession(['totp_ok' => true]);
    }

    public function test_lend_return_and_availability(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $editor = $this->user($lib, 'editor');
        $reader = $this->user($lib, 'reader');
        $copy = $this->copy($lib);

        $this->as($editor)->post("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/prestar", [
            'borrower_user_id' => $reader->id, 'lent_on' => '2026-12-01', 'due_on' => '2026-12-10',
        ])->assertSessionHasNoErrors();
        $loan = Loan::first();
        $this->assertSame('loaned', $copy->fresh()->availability);
        $this->assertTrue($loan->isOverdue());
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$copy->edition->work_id}")->assertOk()->assertSee('Prestado a');
        $this->get("/bibliotecas/{$lib->id}/prestamos")->assertOk()->assertSee('Atrasado');

        // No se puede prestar dos veces ni borrar un ejemplar prestado.
        $this->post("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/prestar", ['borrower_name' => 'Ana', 'lent_on' => '2026-12-02'])->assertSessionHasErrors('borrower_name');
        $this->delete("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}")->assertSessionHas('warning');
        $this->assertNull($copy->fresh()->deleted_at);

        $this->put("/bibliotecas/{$lib->id}/prestamos/{$loan->id}", ['due_on' => '2027-01-01'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-01', $loan->fresh()->due_on->format('Y-m-d'));

        $this->post("/bibliotecas/{$lib->id}/prestamos/{$loan->id}/devolver")->assertSessionHasNoErrors();
        $this->assertSame('available', $copy->fresh()->availability);
        $this->assertNotNull($loan->fresh()->returned_on);
        $this->post("/bibliotecas/{$lib->id}/prestamos/{$loan->id}/devolver")->assertNotFound();
    }

    public function test_reader_cannot_lend_and_only_sees_own_loans(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $editor = $this->user($lib, 'editor');
        $reader = $this->user($lib, 'reader');
        $copy = $this->copy($lib);
        $other = $this->copy($lib);
        $copy->loans()->make(['borrower_user_id' => $reader->id, 'lent_on' => today()])->forceFill(['library_id' => $lib->id])->save();
        $other->loans()->make(['borrower_name' => 'Vecina Marta', 'lent_on' => today()])->forceFill(['library_id' => $lib->id])->save();

        $this->as($reader)->post("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/prestar", ['borrower_name' => 'X', 'lent_on' => '2026-12-02'])->assertForbidden();
        $this->get("/bibliotecas/{$lib->id}/prestamos")->assertOk()->assertDontSee('Vecina Marta');
        $this->as($editor)->get("/bibliotecas/{$lib->id}/prestamos")->assertOk()->assertSee('Vecina Marta');
    }

    public function test_cannot_lend_to_non_member_or_other_library_copy(): void
    {
        $lib = Library::create(['name' => 'Casa']);
        $lib2 = Library::create(['name' => 'Otra']);
        $editor = $this->user($lib, 'editor');
        $stranger = $this->user($lib2, 'reader');
        $copy = $this->copy($lib);
        $foreign = $this->copy($lib2);

        $this->as($editor)->post("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/prestar", ['borrower_user_id' => $stranger->id, 'lent_on' => '2026-12-02'])->assertSessionHasErrors('borrower_user_id');
        $this->post("/bibliotecas/{$lib->id}/ejemplares/{$foreign->id}/prestar", ['borrower_name' => 'X', 'lent_on' => '2026-12-02'])->assertNotFound();
    }
}
