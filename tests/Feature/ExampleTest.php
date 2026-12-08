<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_awal_mengarah_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('guru.login'));
        $this->get(route('guru.login'))->assertOk();
    }
}
