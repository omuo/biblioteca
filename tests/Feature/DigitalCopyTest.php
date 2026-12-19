<?php

namespace Tests\Feature;

use App\Models\Copy;
use App\Models\Library;
use App\Models\Setting;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitalCopyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
        Storage::fake('local');
    }

    private function setup_(string $role = 'editor'): array
    {
        $library = Library::create(['name' => 'Casa']);
        $user = User::create(['name' => 'Ed', 'username' => 'ed'.$role, 'email' => $role.'@example.test', 'password' => 'correct-horse-9']);
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $library->members()->attach($user->id, ['role' => $role]);
        $this->actingAs($user)->withSession(['totp_ok' => true]);
        $work = $library->works()->create(['title' => 'Manual']);
        $edition = $work->editions()->make();
        $edition->library_id = $library->id;
        $edition->save();

        return [$library, $edition];
    }

    public function test_digital_copy_with_path_url_and_paperless(): void
    {
        [$lib, $ed] = $this->setup_();
        Setting::put('paperless_url', 'https://paperless.example.test/');
        $url = "/bibliotecas/{$lib->id}/ediciones/{$ed->id}/ejemplares";

        $this->post($url, ['medium' => 'digital', 'digital_source' => 'path', 'digital_location' => '\\\\NAS\\libros\\manual.pdf', 'file_format' => 'pdf', 'condition' => 'good'])->assertSessionHasNoErrors();
        $this->post($url, ['medium' => 'digital', 'digital_source' => 'url', 'digital_location' => 'javascript:alert(1)', 'condition' => 'good'])->assertSessionHasErrors('digital_location');
        $this->post($url, ['medium' => 'digital', 'digital_source' => 'paperless', 'digital_location' => 'abc', 'condition' => 'good'])->assertSessionHasErrors('digital_location');
        $this->post($url, ['medium' => 'digital', 'digital_source' => 'paperless', 'digital_location' => '42', 'condition' => 'good'])->assertSessionHasNoErrors();

        $this->assertSame(2, Copy::where('medium', 'digital')->count());
        $paperless = Copy::where('digital_source', 'paperless')->first();
        $this->assertSame('https://paperless.example.test/documents/42/details', $paperless->digitalLink());
        $this->get("/bibliotecas/{$lib->id}/catalogo/{$ed->work_id}")->assertOk()->assertSee('manual.pdf')->assertSee('documents/42/details', false);
    }

    public function test_upload_is_private_downloadable_by_members_and_validated(): void
    {
        [$lib, $ed] = $this->setup_();
        $url = "/bibliotecas/{$lib->id}/ediciones/{$ed->id}/ejemplares";

        $this->post($url, ['medium' => 'digital', 'digital_source' => 'upload', 'condition' => 'good'])->assertSessionHasErrors('file');
        $this->post($url, ['medium' => 'digital', 'digital_source' => 'upload', 'condition' => 'good', 'file' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('file');
        $this->post($url, ['medium' => 'digital', 'digital_source' => 'upload', 'condition' => 'good', 'file' => UploadedFile::fake()->create('plano.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();

        $copy = Copy::where('digital_source', 'upload')->firstOrFail();
        $this->assertNotNull($copy->file_sha256);
        Storage::disk('local')->assertExists($copy->file_path);
        $this->get("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/archivo")->assertOk()->assertDownload('plano.pdf');

        $this->put("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}", ['medium' => 'physical', 'condition' => 'good'])->assertSessionHasNoErrors();
        $this->assertNull($copy->fresh()->file_path);
    }

    public function test_non_members_cannot_download(): void
    {
        [$lib, $ed] = $this->setup_();
        $copy = $ed->copies()->make(['condition' => 'good', 'medium' => 'digital', 'digital_source' => 'upload']);
        $copy->library_id = $lib->id;
        $copy->save();
        $copy->forceFill(['file_path' => 'documents/x.pdf'])->save();
        Storage::disk('local')->put('documents/x.pdf', 'x');
        $other = User::create(['name' => 'Otro', 'username' => 'otro', 'email' => 'otro@example.test', 'password' => 'correct-horse-9']);
        $other->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $this->actingAs($other)->withSession(['totp_ok' => true]);
        $this->get("/bibliotecas/{$lib->id}/ejemplares/{$copy->id}/archivo")->assertForbidden();
    }
}
