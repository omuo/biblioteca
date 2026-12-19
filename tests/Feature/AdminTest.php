<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Library;
use App\Models\RecoveryCode;
use App\Models\Setting;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function login(array $attrs = []): User
    {
        static $n = 0;
        $n++;
        $user = User::create(array_merge([
            'name' => "U$n", 'username' => "user$n", 'email' => "u$n@example.test", 'password' => 'correct-horse-9',
        ], $attrs));
        $user->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        $this->actingAs($user)->withSession(['totp_ok' => true]);

        return $user;
    }

    public function test_non_super_admin_cannot_reach_admin_area(): void
    {
        $this->login();
        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/users', [])->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
    }

    public function test_super_admin_creates_user_with_temp_password_and_audit(): void
    {
        $admin = $this->login(['is_super_admin' => true]);
        $this->post('/admin/users', [
            'name' => 'Luis', 'username' => 'luis', 'email' => 'luis@example.test', 'locale' => 'en', 'password' => 'temporal-pass-1',
            'is_super_admin' => 0, 'invite' => 0,
        ])->assertRedirect('/admin/users');

        $luis = User::where('email', 'luis@example.test')->firstOrFail();
        $this->assertTrue($luis->must_change_password);
        $this->assertSame('en', $luis->locale);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'user_id' => $admin->id, 'subject_id' => $luis->id]);
    }

    public function test_invitation_sends_reset_link(): void
    {
        Notification::fake();
        $this->login(['is_super_admin' => true]);
        $this->post('/admin/users', ['name' => 'Eva', 'username' => 'eva', 'email' => 'eva@example.test', 'locale' => 'es', 'invite' => 1])->assertRedirect('/admin/users');
        Notification::assertSentTo(User::where('email', 'eva@example.test')->first(), ResetPassword::class);
    }

    public function test_invitation_failure_does_not_500_and_can_be_resent(): void
    {
        $this->login(['is_super_admin' => true]);
        Password::shouldReceive('sendResetLink')->andThrow(new \RuntimeException('smtp down'));
        $this->post('/admin/users', ['name' => 'Eva', 'username' => 'eva', 'email' => 'eva@example.test', 'locale' => 'es', 'invite' => 1])
            ->assertRedirect()->assertSessionHasErrors('invite');
        $eva = User::where('username', 'eva')->firstOrFail();
        $this->post("/admin/users/{$eva->id}/invite")->assertSessionHasErrors('invite');
    }

    public function test_duplicate_or_invalid_username_is_rejected(): void
    {
        $a = $this->login(['is_super_admin' => true]);
        $base = ['name' => 'N', 'email' => 'n@example.test', 'locale' => 'es', 'password' => 'temporal-pass-1'];
        $this->post('/admin/users', $base + ['username' => 'bad name'])->assertSessionHasErrors('username');
        $this->post('/admin/users', $base + ['username' => $a->username])->assertSessionHasErrors('username'); // existe (case-insensitive en MariaDB; aquí exacto)
    }

    public function test_creating_account_that_is_in_trash_explains_it(): void
    {
        $this->login(['is_super_admin' => true]);
        $gone = User::create(['name' => 'Gone', 'username' => 'gone', 'email' => 'gone@example.test', 'password' => 'correct-horse-9']);
        $gone->delete();
        $this->post('/admin/users', ['name' => 'G', 'username' => 'gone', 'email' => 'new@example.test', 'locale' => 'es', 'password' => 'temporal-pass-1'])
            ->assertSessionHasErrors('username');
    }

    public function test_last_super_admin_is_protected(): void
    {
        $admin = $this->login(['is_super_admin' => true]);
        $this->put("/admin/users/{$admin->id}", ['name' => 'X', 'username' => $admin->username, 'email' => $admin->email, 'locale' => 'es', 'is_super_admin' => 0, 'is_active' => 1])
            ->assertSessionHasErrors('is_super_admin');
        $this->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->is_super_admin);
    }

    public function test_soft_delete_and_restore_user(): void
    {
        $this->login(['is_super_admin' => true]);
        $other = User::create(['name' => 'Otro', 'username' => 'otro', 'email' => 'otro@example.test', 'password' => 'correct-horse-9']);
        $this->delete("/admin/users/{$other->id}")->assertRedirect('/admin/users');
        $this->assertSoftDeleted($other);
        $this->get('/admin/trash')->assertSee('otro')->assertSee(__('app.trash.restore'));
        $this->post("/admin/trash/users/{$other->id}")->assertRedirect();
        $this->assertNotSoftDeleted($other);
    }

    public function test_admin_totp_reset_requires_password_and_reason_and_is_audited(): void
    {
        $this->login(['is_super_admin' => true]);
        $target = User::create(['name' => 'T', 'username' => 'tt', 'email' => 't@example.test', 'password' => 'correct-horse-9']);
        $target->forceFill(['totp_secret' => Totp::generateSecret(), 'totp_confirmed_at' => now()])->save();
        RecoveryCode::regenerate($target);

        $this->post("/admin/users/{$target->id}/reset-totp", ['password' => 'wrong', 'reason' => 'Perdió el móvil'])->assertSessionHasErrors('password');
        $this->post("/admin/users/{$target->id}/reset-totp", ['password' => 'correct-horse-9', 'reason' => ''])->assertSessionHasErrors('reason');
        $this->assertTrue($target->fresh()->hasTotp());

        $this->post("/admin/users/{$target->id}/reset-totp", ['password' => 'correct-horse-9', 'reason' => 'Perdió el móvil'])->assertRedirect();
        $target->refresh();
        $this->assertFalse($target->hasTotp());
        $this->assertSame(0, $target->recoveryCodes()->count());
        $log = AuditLog::where('action', 'user.totp_reset')->firstOrFail();
        $this->assertSame('Perdió el móvil', $log->properties['reason']);
    }

    public function test_super_admin_does_not_see_catalog_unless_member_but_can_manage_members(): void
    {
        $admin = $this->login(['is_super_admin' => true]);
        $lib = Library::create(['name' => 'Familia']);
        $this->get("/bibliotecas/{$lib->id}")->assertRedirect("/bibliotecas/{$lib->id}/gestion");
        $this->get("/bibliotecas/{$lib->id}/gestion")->assertOk()->assertSee(__('app.library.no_catalog_access'));
        $this->assertFalse($admin->can('view-library', $lib));
        $this->assertFalse($admin->can('edit-catalog', $lib));
        $this->assertTrue($admin->can('manage-library', $lib));
    }

    public function test_roles_and_membership_rules(): void
    {
        $lib = Library::create(['name' => 'Familia']);
        $other = Library::create(['name' => 'Otra']);
        $boss = $this->login();
        $lib->members()->attach($boss->id, ['role' => 'admin']);
        $reader = User::create(['name' => 'R', 'username' => 'rr', 'email' => 'r@example.test', 'password' => 'correct-horse-9']);

        $this->post("/bibliotecas/{$lib->id}/miembros", ['username' => 'rr', 'role' => 'reader'])->assertRedirect();
        $this->assertSame('reader', $reader->roleIn($lib)->value);
        $this->assertFalse($reader->can('edit-catalog', $lib));
        $this->assertFalse($reader->can('manage-library', $lib));

        // un admin de una biblioteca no gestiona otra
        $this->post("/bibliotecas/{$other->id}/miembros", ['username' => 'rr', 'role' => 'reader'])->assertForbidden();
        $this->get("/bibliotecas/{$other->id}")->assertForbidden();

        // no se puede dejar la biblioteca sin administrador
        $this->put("/bibliotecas/{$lib->id}/miembros/{$boss->id}", ['role' => 'reader'])->assertSessionHasErrors('role');
        $this->delete("/bibliotecas/{$lib->id}/miembros/{$boss->id}")->assertSessionHasErrors('role');

        $this->put("/bibliotecas/{$lib->id}/miembros/{$reader->id}", ['role' => 'editor'])->assertRedirect();
        $this->assertTrue($reader->fresh()->can('edit-catalog', $lib));
    }

    public function test_reader_cannot_manage_members(): void
    {
        $lib = Library::create(['name' => 'Familia']);
        $reader = $this->login();
        $lib->members()->attach($reader->id, ['role' => 'reader']);
        $this->get("/bibliotecas/{$lib->id}")->assertRedirect("/bibliotecas/{$lib->id}/catalogo");
        $this->post("/bibliotecas/{$lib->id}/miembros", ['username' => 'xx', 'role' => 'admin'])->assertForbidden();
    }

    public function test_settings_store_encrypted_smtp_password(): void
    {
        $this->login(['is_super_admin' => true]);
        $this->put('/admin/settings', [
            'mail_host' => 'mail.example.test', 'mail_port' => 465, 'mail_scheme' => 'smtps', 'mail_username' => 'u',
            'mail_password' => 'smtp-secret', 'mail_from_address' => 'b@example.test', 'mail_from_name' => 'Biblioteca',
            'totp_required_readers' => 1,
        ])->assertRedirect();
        $stored = Setting::get('mail_password');
        $this->assertNotSame('smtp-secret', $stored);
        $this->assertSame('smtp-secret', Crypt::decryptString($stored));
        $this->assertStringNotContainsString('smtp-secret', json_encode(AuditLog::all()->toArray()));
    }

    public function test_admin_can_change_theme_color(): void
    {
        $this->login(['is_super_admin' => true]);
        $base = ['mail_scheme' => 'smtp'];
        $this->put('/admin/settings', $base + ['theme' => 'green'])->assertRedirect();
        $this->get('/admin/settings')->assertOk()->assertSee('data-theme="green"', false);
        $this->put('/admin/settings', $base + ['theme' => 'neon'])->assertSessionHasErrors('theme');
        $this->assertSame('green', Setting::get('theme'));
    }

    public function test_test_mail_shows_real_smtp_error_without_password(): void
    {
        $this->login(['is_super_admin' => true]);
        $this->put('/admin/settings', [
            'mail_host' => '127.0.0.1', 'mail_port' => 1, 'mail_scheme' => 'smtp', 'mail_username' => 'buzon@example.test',
            'mail_password' => 'sup3r-secreta', 'mail_from_address' => 'b@example.test', 'mail_from_name' => 'B', 'totp_required_readers' => 1,
        ])->assertRedirect();
        $resp = $this->post('/admin/settings/test-mail');
        $resp->assertSessionHasErrors('mail');
        $msg = session('errors')->first('mail');
        $this->assertStringContainsString('127.0.0.1:1', $msg);
        $this->assertStringContainsString('buzon@example.test', $msg);
        $this->assertStringNotContainsString('sup3r-secreta', $msg);
        $this->get('/admin/settings')->assertSee('13 ');
    }

    public function test_long_smtp_password_with_symbols_is_stored_intact(): void
    {
        $this->login(['is_super_admin' => true]);
        $long = '  aB3$"\'\\<>&%#{}[]|^~`;:,.?/ñé€'.str_repeat('Zx9!', 40).'z  ';
        $this->put('/admin/settings', [
            'mail_host' => 'mail.example.test', 'mail_port' => 465, 'mail_scheme' => 'smtps', 'mail_username' => 'u@example.test',
            'mail_password' => $long, 'totp_required_readers' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        \App\Support\MailSettings::apply();
        $this->assertSame($long, config('mail.mailers.smtp.password'));
        $this->assertSame(mb_strlen($long), \App\Support\MailSettings::storedPasswordLength());
    }

    public function test_library_crud_is_super_admin_only_and_soft_deletes(): void
    {
        $this->login(['is_super_admin' => true]);
        $this->post('/admin/libraries', ['name' => 'Casa', 'description' => 'Mi casa'])->assertRedirect();
        $lib = Library::firstOrFail();
        $this->delete("/admin/libraries/{$lib->id}")->assertRedirect();
        $this->assertSoftDeleted($lib);
        $this->post("/admin/trash/libraries/{$lib->id}")->assertRedirect();
        $this->assertNotSoftDeleted($lib);
    }
}
