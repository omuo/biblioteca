<?php

namespace Tests\Feature;

use App\Models\Library;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private function member(Library $library, string $role): void
    {
        $user = User::create(['name' => 'U', 'username' => 'exp'.uniqid(), 'email' => uniqid().'@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);
    }

    public function test_export_zip_has_bom_relations_and_only_own_library(): void
    {
        $this->markInstalled();
        $lib = Library::create(['name' => 'Casa']);
        $other = Library::create(['name' => 'Ajena']);
        $other->works()->create(['title' => 'Secreto ajeno']);
        $this->member($lib, 'reader');
        $this->artisan('biblioteca:demo', ['library' => $lib->id, '--force' => true])->assertSuccessful();
        $lib->works()->create(['title' => '=HYPERLINK("x")']);

        $res = $this->post("/bibliotecas/{$lib->id}/exportar", ['delimiter' => ';']);
        $res->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file));
        $obras = $zip->getFromName('obras.csv');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $obras);
        $this->assertStringContainsString('El jardín de las mareas', $obras);
        $this->assertStringNotContainsString('Secreto ajeno', $obras);
        $this->assertStringContainsString("'=HYPERLINK", $obras);
        $this->assertStringContainsString('9788400000009', $zip->getFromName('ediciones.csv'));
        $this->assertStringContainsString('Casa (ejemplo) › Estantería 1 (ejemplo)', $zip->getFromName('ubicaciones.csv'));
        $this->assertNotFalse($zip->getFromName('LEEME.txt'));
        $zip->close();
    }

    public function test_non_member_forbidden(): void
    {
        $this->markInstalled();
        $lib = Library::create(['name' => 'Casa']);
        $this->member(Library::create(['name' => 'Otra']), 'admin');
        $this->post("/bibliotecas/{$lib->id}/exportar", ['delimiter' => ';'])->assertForbidden();
    }
}
