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
            ->assertSee('aria-label="Login Admin"', false)
            ->assertSee('href="#tentang-aplikasi">Tentang Aplikasi</a>', false)
            ->assertSee('href="#fitur-unggulan">Fitur Unggulan</a>', false)
            ->assertSee('href="/panduan/tutorial-aplikasi.html">Tutorial Aplikasi</a>', false)
            ->assertSee('Navigasi', false)
            ->assertSee('Hubungi Kami', false)
            ->assertSee('https://wa.me/6281122856500?', false)
            ->assertDontSee('6281990608817', false)
            ->assertSee('<header class="hero" id="tentang-aplikasi">', false)
            ->assertSee('Tentang Aplikasi Trolia', false)
            ->assertDontSee('<section id="tentang-aplikasi">', false)
            ->assertSee('id="fitur-unggulan"', false)
            ->assertSee('position:fixed;top:0;left:0;right:0;z-index:1000', false)
            ->assertSee('class="site-header-spacer"', false)
            ->assertSee('background:rgba(255,255,255,0.78)', false)
            ->assertSee('backdrop-filter:blur(14px)', false)
            ->assertSee('.site-logo{height:66px;', false)
            ->assertSee('<div style="display:flex;">', false)
            ->assertDontSee('<a href="#top" style="display:flex;"', false)
            ->assertSee('src="/panduan/mockup_landing_page.png"', false)
            ->assertSee('class="hero-preview"', false)
            ->assertSee('href="https://play.google.com/store/apps/details?id=com.coglinetech.trolia" class="btn btn-primary"', false)
            ->assertSee('Download Aplikasi Trolia', false)
            ->assertSee('href="/panduan/tutorial-aplikasi.html" class="btn btn-ghost"', false)
            ->assertSee('Lihat Tutorial Aplikasi', false)
            ->assertDontSee('class="hero-preview" href=', false)
            ->assertDontSee('Tampilan Aplikasi Trolia', false)
            ->assertDontSee('Mulai Belanja', false)
            ->assertDontSee('Cara Ambil di Toko', false)
            ->assertDontSee('Lihat Video Tutorial', false)
            ->assertDontSee('class="video-accordion"', false)
            ->assertDontSee('<video ', false)
            ->assertDontSee('Lihat cara belanja', false)
            ->assertDontSee('Jelajahi penawaran', false)
            ->assertDontSee('Lihat opsi pengiriman', false)
            ->assertDontSee('Lihat cara melacak', false)
            ->assertDontSee('href="#belanja"', false)
            ->assertDontSee('href="#pickup"', false)
            ->assertDontSee('href="#bantuan"', false)
            ->assertDontSee('01 — DOWNLOAD APLIKASI', false)
            ->assertDontSee('09 — BANTUAN', false)
            ->assertDontSee('<section id="download">', false)
            ->assertDontSee('<section id="bantuan">', false);

        $this->assertSame(4, substr_count($response->getContent(), 'class="card feature-card"'));
        $response
            ->assertSee('.feature-card:hover', false)
            ->assertSee('app-cta-title', false)
            ->assertSee('aria-label="Download Trolia di Google Play"', false)
            ->assertSee('src="/panduan/PlayStore_Logo.png"', false)
            ->assertSee('overflow:hidden;border-radius:10px;background:#000', false)
            ->assertSee('object-fit:cover;object-position:center', false)
            ->assertDontSee('mix-blend-mode:screen', false)
            ->assertSee('Kontak &amp; Operasional', false)
            ->assertSee('DUSUN SIMPAR, RT.064/RW.028,', false)
            ->assertSee('Kabupaten Ciamis, Jawa Barat 46264', false)
            ->assertSee('Buka Setiap Hari', false)
            ->assertSee('08.00 – 16.00 WIB', false)
            ->assertSee('<p class="foot-col-title">Didukung Oleh</p>', false)
            ->assertSee('<p class="foot-col-title">Unduh Aplikasi</p>', false)
            ->assertDontSee('Aplikasi &amp; Mitra', false)
            ->assertSee('grid-template-columns:1.25fr 1fr 1.35fr .72fr .72fr', false)
            ->assertSee('+62 811-2285-6500', false)
            ->assertSee('role="img" aria-label="Facebook"', false)
            ->assertSee('role="img" aria-label="Instagram"', false)
            ->assertSee('aria-label="WhatsApp Trolia"', false)
            ->assertSee('Belanja harian', false)
            ->assertSee('Antar / ambil di toko', false);
    }

    public function test_guide_assets_are_served_from_the_laravel_public_directory(): void
    {
        $this->get('/panduan/trolia_logo.png')
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_landing_mockup_is_served_from_the_guide_assets(): void
    {
        $this->get('/panduan/mockup_landing_page.png')
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_play_store_badge_is_served_from_the_guide_assets(): void
    {
        $this->get('/panduan/PlayStore_Logo.png')
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_guide_directory_serves_the_landing_page(): void
    {
        $this->get('/panduan/')
            ->assertOk();
    }

    public function test_tutorial_page_lists_all_application_videos(): void
    {
        $response = $this->get('/panduan/tutorial-aplikasi.html');
        $tutorialHtml = file_get_contents(
            public_path('panduan/tutorial-aplikasi.html'),
        );

        $response
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8');

        $this->assertIsString($tutorialHtml);
        $this->assertStringContainsString('Tutorial Aplikasi', $tutorialHtml);
        $this->assertStringContainsString('Instal aplikasi Trolia', $tutorialHtml);
        $this->assertStringContainsString('Hubungi bantuan pengguna', $tutorialHtml);
        $this->assertStringContainsString('aria-current="page"', $tutorialHtml);
        $this->assertStringContainsString(
            '/panduan/videos/DAFTAR%20%26%20LOG%20IN.mp4',
            $tutorialHtml,
        );
        $this->assertSame(12, substr_count($tutorialHtml, '<video '));
    }
}
