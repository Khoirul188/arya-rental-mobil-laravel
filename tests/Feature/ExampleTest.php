<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_bisa_dibuka_saat_database_kosong(): void
    {
        $this->get('/')->assertOk();
    }
}
