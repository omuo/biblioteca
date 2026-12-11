<?php

namespace Tests\Feature;

use Tests\TestCase;

class InstallTest extends TestCase
{
    public function test_uninstalled_app_redirects_to_wizard(): void
    {
        $this->get('/')->assertRedirect('/instalar');
        $this->get('/entrar')->assertRedirect('/instalar');
        $this->get('/instalar')->assertOk()->assertSee('pdo_mysql');
    }

    public function test_wizard_is_locked_after_install(): void
    {
        $this->markInstalled();
        $this->get('/instalar')->assertNotFound();
        $this->post('/instalar', [])->assertNotFound();
    }

    public function test_wizard_validates_input(): void
    {
        $this->post('/instalar', ['password' => 'short'])->assertSessionHasErrors(['app_url', 'db_host', 'name', 'username', 'email', 'password']);
    }

    public function test_wizard_reports_unreachable_database_without_creating_lock(): void
    {
        $this->post('/instalar', [
            'app_url' => 'https://biblioteca.test', 'locale' => 'es', 'db_host' => '127.0.0.1', 'db_port' => 1,
            'db_database' => 'x', 'db_username' => 'x', 'db_password' => 'x',
            'name' => 'Admin', 'username' => 'admin', 'email' => 'a@example.test', 'password' => 'correct-horse-9', 'password_confirmation' => 'correct-horse-9',
        ])->assertSessionHasErrors('db_host');
        $this->assertFileDoesNotExist($this->lockFile);
    }
}
