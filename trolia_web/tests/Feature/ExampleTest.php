<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_displays_the_landing_page_without_redirecting(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Belanja gampang,', false)
            ->assertSee('href="https://trolia.coglinetech.com/"', false)
            ->assertSee('/panduan/trolia_logo.png', false)
            ->assertSee('href="https://trolia.coglinetech.com/admin/login"', false)
            ->assertSee('aria-label="Login Admin"', false);
    }

    public function test_guide_assets_are_served_from_the_laravel_public_directory(): void
    {
        $this->get('/panduan/trolia_logo.png')
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_guide_directory_serves_the_landing_page(): void
    {
        $this->get('/panduan/')
            ->assertOk();
    }
}
