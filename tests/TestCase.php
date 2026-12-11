<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $lockFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockFile = sys_get_temp_dir().'/biblioteca-test-'.getmypid().'-'.uniqid().'.lock';
        config(['biblioteca.lock_path' => $this->lockFile]);
    }

    protected function tearDown(): void
    {
        @unlink($this->lockFile);
        parent::tearDown();
    }

    /** Simula una instalación terminada. */
    protected function markInstalled(): void
    {
        file_put_contents($this->lockFile, 'ok');
    }
}
