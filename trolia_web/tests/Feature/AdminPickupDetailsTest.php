<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminPickupDetailsTest extends TestCase
{
    public function test_pickup_queue_has_an_explicit_detail_link_with_return_context(): void
    {
        $pickupView = file_get_contents(
            resource_path('views/admin/pesanan/pickup.blade.php'),
        );
        $detailView = file_get_contents(
            resource_path('views/admin/pesanan/show.blade.php'),
        );

        $this->assertIsString($pickupView);
        $this->assertIsString($detailView);
        $this->assertStringContainsString("route('admin.pesanan.show', \$pesanan->id) }}?from=pickup", $pickupView);
        $this->assertStringContainsString("request()->query('from') === 'pickup'", $detailView);
        $this->assertStringContainsString("route('admin.pesanan.pickup')", $detailView);
    }

    public function test_pickup_detail_uses_pickup_actions_and_shows_the_stored_code(): void
    {
        $detailView = file_get_contents(
            resource_path('views/admin/pesanan/show.blade.php'),
        );

        $this->assertIsString($detailView);
        $this->assertStringContainsString("route('admin.pesanan.siap-diambil', \$pesanan->id)", $detailView);
        $this->assertStringContainsString("route('admin.pesanan.verifikasi-pengambilan', \$pesanan->id)", $detailView);
        $this->assertStringContainsString('$pesanan->kode_pengambilan', $detailView);
        $this->assertStringContainsString('Tandai Siap Diambil', $detailView);
        $this->assertStringContainsString('Verifikasi Pengambilan', $detailView);
    }

    public function test_pickup_detail_actions_return_to_the_detail_page_when_requested(): void
    {
        $controller = file_get_contents(
            app_path('Http/Controllers/Admin/PesananController.php'),
        );

        $this->assertIsString($controller);
        $this->assertStringContainsString("\$request->boolean('from_detail')", $controller);
        $this->assertStringContainsString("['pesanan' => \$pesanan->id, 'from' => 'pickup']", $controller);
    }

    public function test_pickup_tables_center_headers_and_show_western_indonesian_time(): void
    {
        $pickupView = file_get_contents(
            resource_path('views/admin/pesanan/pickup.blade.php'),
        );

        $this->assertIsString($pickupView);
        $this->assertSame(2, substr_count($pickupView, '>Aksi</th>'));
        $this->assertStringNotContainsString('>Tindakan</th>', $pickupView);
        $this->assertStringContainsString('text-align: center;', $pickupView);
        $this->assertSame(2, substr_count($pickupView, 'format(\'H:i\') }} WIB'));
    }

    public function test_pickup_cancellation_uses_a_prominent_secondary_danger_button(): void
    {
        $detailView = file_get_contents(
            resource_path('views/admin/pesanan/show.blade.php'),
        );

        $this->assertIsString($detailView);
        $this->assertStringContainsString('pickup-cancel-trigger', $detailView);
        $this->assertStringContainsString('background: #fff6f5;', $detailView);
        $this->assertStringContainsString('Batalkan Pesanan Pickup', $detailView);
    }
}
