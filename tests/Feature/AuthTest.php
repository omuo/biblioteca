<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Library;
use App\Models\RecoveryCode;
use App\Models\Setting;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markInstalled();
    }

    private function user(array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => 'Ana', 'username' => 'ana', 'email' => 'ana@example.test', 'password' => 'correct-horse-9',
        ], $attrs));
    }

    private function withTotp(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->forceFill(['totp_secret' => $secret, 'totp_confirmed_at' => now()])->save();

        return $secret;
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/entrar');
    }

    public function test_login_without_totp_forces_setup_and_blocks_app(): void
    {
        $user = $this->user();
        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9'])->assertRedirect();
        $this->get('/')->assertRedirect('/2fa/activar');
        $this->get('/perfil')->assertRedirect('/2fa/activar');
    }

    public function test_wrong_password_is_rejected_and_audited(): void
    {
        $this->user();
        $this->post('/entrar', ['login' => 'ana', 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.login_failed')->exists());
    }

    public function test_login_is_throttled(): void
    {
        $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', ['login' => 'ana', 'password' => 'bad']);
        }
        $this->post('/entrar', ['login' => 'ana', 'password' => 'correct-horse-9'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_works_with_email_too(): void
    {
        $this->user();
        $this->post('/entrar', ['login' => 'ana@example.test', 'password' => 'correct-horse-9'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->user(['is_active' => false]);
        $this->post('/entrar', ['login' => 'ana', 'password' => 'correct-horse-9'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_totp_enrolment_creates_recovery_codes(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->get('/2fa/activar')->assertOk()->assertSee('<svg', false);
        $secret = session('totp_pending_secret');

        $this->post('/2fa/activar', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/2fa/activar', ['code' => Totp::code($secret, Totp::step())])->assertOk();

        $user->refresh();
        $this->assertTrue($user->hasTotp());
        $this->assertSame($secret, $user->totp_secret);
        $this->assertNotSame($secret, $user->getRawOriginal('totp_secret')); // cifrado en base de datos
        $this->assertSame(10, $user->recoveryCodes()->count());
        $this->get('/')->assertOk();
    }

    public function test_totp_challenge_gates_session(): void
    {
        $user = $this->user();
        $secret = $this->withTotp($user);
        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9']);
        $this->get('/')->assertRedirect('/2fa');

        $this->post('/2fa', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->get('/')->assertRedirect('/2fa');

        $this->post('/2fa', ['code' => Totp::code($secret, Totp::step())])->assertRedirect();
        $this->get('/')->assertOk();
    }

    public function test_totp_code_cannot_be_replayed(): void
    {
        $user = $this->user();
        $secret = $this->withTotp($user);
        $code = Totp::code($secret, Totp::step());
        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9']);
        $this->post('/2fa', ['code' => $code])->assertRedirect();
        $this->post('/salir');

        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9']);
        $this->post('/2fa', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_recovery_code_works_once(): void
    {
        $user = $this->user();
        $this->withTotp($user);
        $codes = RecoveryCode::regenerate($user);

        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9']);
        $this->post('/2fa', ['code' => $codes[0]])->assertRedirect();
        $this->get('/')->assertOk();
        $this->post('/salir');

        $this->post('/entrar', ['login' => $user->username, 'password' => 'correct-horse-9']);
        $this->post('/2fa', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->post('/2fa', ['code' => $codes[1]])->assertRedirect();
    }

    public function test_must_change_password_blocks_until_changed(): void
    {
        $user = $this->user(['must_change_password' => true, 'is_super_admin' => false]);
        $this->withTotp($user);
        $this->actingAs($user)->withSession(['totp_ok' => true]);
        $this->get('/')->assertRedirect('/perfil/clave');
        $this->put('/perfil/clave', ['current_password' => 'correct-horse-9', 'password' => 'another-secret-12', 'password_confirmation' => 'another-secret-12'])
            ->assertRedirect('/');
        $this->get('/')->assertOk();
    }

    public function test_readers_can_be_exempted_from_totp_by_setting(): void
    {
        $reader = $this->user();
        $lib = Library::create(['name' => 'Casa']);
        $lib->members()->attach($reader->id, ['role' => 'reader']);

        $this->assertTrue($reader->requiresTotp()); // por defecto: obligatorio
        Setting::put('totp_required_readers', '0');
        $this->assertFalse($reader->fresh()->requiresTotp());
        $lib->members()->updateExistingPivot($reader->id, ['role' => 'editor']);
        $this->assertTrue($reader->fresh()->requiresTotp());
    }

    public function test_locale_follows_user_preference(): void
    {
        $user = $this->user(['locale' => 'en']);
        $this->withTotp($user);
        $this->actingAs($user)->withSession(['totp_ok' => true]);
        $this->get('/')->assertSee('Your libraries');
        $user->update(['locale' => 'es']);
        $this->get('/')->assertSee('Tus bibliotecas');
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/entrar')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
