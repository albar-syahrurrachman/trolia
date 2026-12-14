<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminBarangBulkDeleteTest extends TestCase
{
    public function test_bulk_delete_endpoint_is_registered(): void
    {
        $route = Route::getRoutes()->getByName('admin.barang.bulk-destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('admin/barang/bulk-delete', $route->uri());
        $this->assertStringContainsString('bulkDestroy', $route->getActionName());
    }

    public function test_product_list_has_bulk_selection_and_short_price_heading(): void
    {
        $view = file_get_contents(
            resource_path('views/admin/barang/index.blade.php'),
        );

        $this->assertIsString($view);
        $this->assertStringContainsString('id="bulk-delete-form"', $view);
        $this->assertStringContainsString('id="select-all-products"', $view);
        $this->assertStringContainsString('name="ids[]"', $view);
        $this->assertStringContainsString('Harga Bronze', $view);
        $this->assertStringNotContainsString(
            'Harga Member Bronze (Pelanggan Biasa)',
            $view,
        );
        $this->assertStringContainsString('barang-name-cell', $view);
        $this->assertStringContainsString('barang-category-cell', $view);
        $this->assertStringContainsString('barang-status-active', $view);
        $this->assertStringContainsString('barang-status-inactive', $view);
        $this->assertStringNotContainsString('> Aktif</span>', $view);
        $this->assertStringNotContainsString('> Nonaktif</span>', $view);
    }
}
