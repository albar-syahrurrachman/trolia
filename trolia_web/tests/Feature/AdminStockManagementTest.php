<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminStockManagementTest extends TestCase
{
    public function test_admin_stock_management_routes_and_sidebar_link_are_available(): void
    {
        $indexRoute = Route::getRoutes()->getByName('admin.stok.index');
        $storeRoute = Route::getRoutes()->getByName('admin.stok.store');
        $layout = file_get_contents(
            resource_path('views/admin/layouts/app.blade.php'),
        );

        $this->assertNotNull($indexRoute);
        $this->assertContains('GET', $indexRoute->methods());
        $this->assertNotNull($storeRoute);
        $this->assertContains('POST', $storeRoute->methods());
        $this->assertIsString($layout);
        $this->assertStringContainsString('Manajemen Stok', $layout);
        $this->assertStringContainsString("routeIs('admin.stok*')", $layout);
    }

    public function test_stock_page_supports_both_movement_types_and_history(): void
    {
        $view = file_get_contents(
            resource_path('views/admin/stok/index.blade.php'),
        );

        $this->assertIsString($view);
        $this->assertStringContainsString('value="masuk"', $view);
        $this->assertStringContainsString('value="keluar"', $view);
        $this->assertStringContainsString('Riwayat perubahan', $view);
        $this->assertStringContainsString('data-photo=', $view);
        $this->assertStringContainsString('Stok produk', $view);
        $this->assertStringContainsString('stock-category-filter', $view);
        $this->assertStringContainsString('stock-availability-filter', $view);
        $this->assertStringContainsString('stok_terendah', $view);
        $this->assertStringContainsString('name="tanggal_dari"', $view);
        $this->assertStringContainsString('name="tanggal_sampai"', $view);
        $this->assertStringContainsString('placeholder="dd/mm/yyyy"', $view);
        $this->assertStringContainsString('border-radius: 6px 0 0 6px', $view);
        $this->assertStringContainsString('bi-calendar3', $view);
        $this->assertStringContainsString("'Desember'", $view);
        $this->assertStringNotContainsString('type="date"', $view);
        $this->assertStringContainsString('positionCalendar', $view);
        $this->assertStringContainsString('position: fixed', $view);
        $this->assertStringContainsString('document.body.appendChild(calendar)', $view);
        $this->assertStringContainsString('bi-image', $view);
        $this->assertStringContainsString('admin.stok.store', $view);
        $this->assertStringContainsString('@foreach($kategoriBarangs as $kategori)', $view);
        $this->assertStringContainsString('parseIndonesianDate', $view);

        $controller = file_get_contents(
            app_path('Http/Controllers/Admin/StokController.php'),
        );
        $this->assertIsString($controller);
        $this->assertStringContainsString('KategoriBarang::orderBy(\'nama\')->get()', $controller);
        $this->assertStringContainsString("whereDate('created_at', '>=', \$tanggal)", $controller);
        $this->assertStringContainsString("whereDate('created_at', '<=', \$tanggal)", $controller);
    }

    public function test_product_create_and_edit_forms_no_longer_manage_stock(): void
    {
        foreach (['create', 'edit'] as $action) {
            $view = file_get_contents(
                resource_path('views/admin/barang/' . $action . '.blade.php'),
            );

            $this->assertIsString($view);
            $this->assertStringNotContainsString('name="stok"', $view);
            $this->assertStringNotContainsString('for="stok"', $view);
        }

        $controller = file_get_contents(
            app_path('Http/Controllers/Admin/BarangController.php'),
        );
        $this->assertIsString($controller);
        $this->assertStringContainsString("'jumlah' => 0", $controller);
        $this->assertStringNotContainsString("'stok' => 'required", $controller);
    }

    public function test_restock_and_order_stock_changes_use_the_movement_service(): void
    {
        $expenseController = file_get_contents(
            app_path('Http/Controllers/Admin/ExpenseController.php'),
        );
        $orderControllers = file_get_contents(
            app_path('Http/Controllers/Admin/PesananController.php'),
        ) . file_get_contents(
            app_path('Http/Controllers/API/PesananController.php'),
        );
        $movementService = file_get_contents(
            app_path('Services/StockMovementService.php'),
        );

        $this->assertIsString($expenseController);
        $this->assertStringContainsString('applyRestockFields', $expenseController);
        $this->assertStringContainsString("'masuk'", $expenseController);
        $this->assertStringContainsString("'keluar'", $expenseController);
        $this->assertStringContainsString('StockMovementService', $expenseController);
        $this->assertStringContainsString('StockMovementService::class', $orderControllers);
        $this->assertStringContainsString('RiwayatStok::create', $movementService);
        $this->assertStringContainsString('lockForUpdate()', $movementService);
        $this->assertStringContainsString('tidak mencukupi', $movementService);
    }

    public function test_order_item_edit_does_not_restore_stock_twice_when_cancelling(): void
    {
        $controller = file_get_contents(
            app_path('Http/Controllers/Admin/PesananController.php'),
        );

        $this->assertIsString($controller);
        $this->assertStringContainsString(
            '$statusBaru === \'dibatalkan\' && $pesanan->status !== \'dibatalkan\' && !$itemsUpdated',
            $controller,
        );
    }

    public function test_new_order_notifications_are_sent_only_after_stock_changes_commit(): void
    {
        $controller = file_get_contents(
            app_path('Http/Controllers/API/PesananController.php'),
        );
        $stockMovementPosition = strpos($controller, 'app(StockMovementService::class)->record(');
        $commitPosition = strpos($controller, 'DB::commit();', $stockMovementPosition);
        $notificationPosition = strpos($controller, 'NotificationService::createPesananBaru', $commitPosition);

        $this->assertIsString($controller);
        $this->assertNotFalse($stockMovementPosition);
        $this->assertNotFalse($commitPosition);
        $this->assertNotFalse($notificationPosition);
        $this->assertLessThan($commitPosition, $stockMovementPosition);
        $this->assertLessThan($notificationPosition, $commitPosition);
        $this->assertStringContainsString('catch (ValidationException $e)', $controller);
        $this->assertStringContainsString("'errors' => \$e->errors()", $controller);
    }

    public function test_cash_pickup_orders_remain_in_the_pickup_workflow_until_verified(): void
    {
        $orderController = file_get_contents(
            app_path('Http/Controllers/API/PesananController.php'),
        );
        $paymentController = file_get_contents(
            app_path('Http/Controllers/API/PembayaranController.php'),
        );
        $pickupController = file_get_contents(
            app_path('Http/Controllers/Admin/PesananController.php'),
        );

        $cashOrderBranch = strpos($orderController, 'if ($metodePembayaran === \'cash\') {');
        $cashOrderStatus = strpos($orderController, '$statusAwalPesanan = \'diproses\';', $cashOrderBranch);
        $cashPaymentBranch = strpos($paymentController, 'if ($metode === \'cash\') {');
        $cashPaymentStatus = strpos($paymentController, '$pesanan->status = \'diproses\';', $cashPaymentBranch);

        $this->assertNotFalse($cashOrderBranch);
        $this->assertNotFalse($cashOrderStatus);
        $this->assertNotFalse($cashPaymentBranch);
        $this->assertNotFalse($cashPaymentStatus);
        $this->assertStringContainsString(
            "->where('status', 'diproses')",
            $pickupController,
        );
    }
}
