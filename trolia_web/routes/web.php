<?php
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriBarangController;
use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\StokController;
use App\Http\Controllers\Admin\KurirController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\IncomeController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LaporanKantinController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TokoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\AdminChatController;
use App\Http\Controllers\Admin\NotifikasiInfoController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\LandingAssetController;
use App\Http\Controllers\LandingPageController;
use Illuminate\Support\Facades\Route;

// Asset Links untuk Android App Links verification
Route::get('/.well-known/assetlinks.json', function () {
    return response()->json([[
        'relation' => ['delegate_permission/common.handle_all_urls'],
        'target' => [
            'namespace' => 'android_app',
            'package_name' => 'com.coglinetech.trolia',
            'sha256_cert_fingerprints' => [
                '83:71:42:F3:1F:03:3D:B4:44:63:6C:82:53:4E:F3:A1:2B:71:3F:23:53:69:6F:3C:FF:DF:00:E6:EB:B3:40:E6'
            ]
        ]
    ]]);
});

// Apple App Site Association untuk iOS Universal Links verification
Route::get('/.well-known/apple-app-site-association', function () {
    $filePath = public_path('.well-known/apple-app-site-association');
    
    if (!file_exists($filePath)) {
        abort(404, 'Apple App Site Association file not found');
    }
    
    return response(file_get_contents($filePath), 200)
        ->header('Content-Type', 'application/json');
});

// Logo Trolia untuk dipakai di template email (dsb) — file statis di
// public/images/ tidak bisa diakses langsung karena ke-intercept router
// Laravel, jadi diserve eksplisit lewat route ini.
Route::get('/logo-trolia', function () {
    return response()->file(public_path('images/trolia_logo.png'));
});

Route::get('/delete-account', function () {
    return view('delete-account');
})->name('delete-account');

Route::get('/panduan/{path?}', [LandingAssetController::class, 'show'])
    ->where('path', '.*');

// Deep link untuk mobile app - menampilkan halaman produk dengan Open Graph meta tags
Route::get('/produk/{id}', function ($id) {
    // Fetch produk dari database
    $barang = \App\Models\Barang::with('fotos', 'kategori')->find($id);
    
    if (!$barang) {
        abort(404, 'Produk tidak ditemukan');
    }
    
    // Ambil foto produk (prioritas: foto dari tabel BarangFoto, jika tidak ada gunakan foto dari tabel Barang)
    $fotoUrl = null;
    if ($barang->fotos && $barang->fotos->count() > 0) {
        $fotoUrl = asset('storage/' . $barang->fotos->first()->foto);
    } elseif ($barang->foto) {
        $fotoUrl = asset('storage/' . $barang->foto);
    } else {
        // Fallback ke placeholder jika tidak ada foto
        $fotoUrl = asset('images/placeholder-product.png');
    }
    
    return view('produk.show', [
        'barang' => $barang,
        'fotoUrl' => $fotoUrl
    ]);
})->name('produk.show');

// Sajikan landing page dengan URL domain utama tetap aktif.
Route::get('/', LandingPageController::class);

// Admin Auth Routes
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.post');

// Logout
Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout');

// Admin Protected Routes
Route::middleware(['auth', \App\Http\Middleware\AdminMiddleware::class])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('admin.dashboard.data');
        Route::get('/dashboard/sales-chart', [DashboardController::class, 'getSalesChartData'])->name('admin.dashboard.sales-chart');
        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::get('/users/data', [UserController::class, 'data'])->name('admin.users.data');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::patch('/users/{user}/free-ongkir', [UserController::class, 'toggleFreeOngkir'])->name('admin.users.free-ongkir');
        Route::get('/pesanan', [PesananController::class, 'index'])->name('admin.pesanan');
        Route::get('/pesanan/search-user', [PesananController::class, 'searchUser'])->name('admin.pesanan.search-user');
        Route::post('/pesanan/manual', [PesananController::class, 'store'])->name('admin.pesanan.store-manual');
        Route::get('/pesanan/pickup', [PesananController::class, 'pickupIndex'])->name('admin.pesanan.pickup');
        Route::post('/pesanan/{pesanan}/siap-diambil', [PesananController::class, 'markSiapDiambil'])->name('admin.pesanan.siap-diambil');
        Route::post('/pesanan/{pesanan}/verifikasi-pengambilan', [PesananController::class, 'verifikasiPengambilan'])->name('admin.pesanan.verifikasi-pengambilan');
        Route::get('/pesanan/data', [PesananController::class, 'data'])->name('admin.pesanan.data');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('admin.pesanan.show');
        Route::get('/pesanan/{pesanan}/invoice', [PesananController::class, 'invoice'])->name('admin.pesanan.invoice');
        Route::get('/pesanan/{pesanan}/data', [PesananController::class, 'detailData'])->name('admin.pesanan.detail-data');
        Route::get('/pesanan/{pesanan}/edit', [PesananController::class, 'edit'])->name('admin.pesanan.edit');
        Route::put('/pesanan/{pesanan}', [PesananController::class, 'update'])->name('admin.pesanan.update');
        Route::delete('/pesanan/{pesanan}', [PesananController::class, 'destroy'])->name('admin.pesanan.destroy');
        Route::post('/pesanan/{pesanan}/tandai-refund', [PesananController::class, 'tandaiRefund'])->name('admin.pesanan.tandai-refund');
        Route::resource('expense-categories', ExpenseCategoryController::class)->names('admin.expense-categories');
        Route::resource('expenses', ExpenseController::class)->names('admin.expenses');
        Route::resource('incomes', IncomeController::class)->names('admin.incomes');
        Route::get('/kurir', [KurirController::class, 'index'])->name('admin.kurir');
        Route::get('/kurir/data', [KurirController::class, 'data'])->name('admin.kurir.data');
        Route::get('/kurir/{kurir}/data', [KurirController::class, 'showData'])->name('admin.kurir.show-data');
        Route::get('/kurir/{kurir}', [KurirController::class, 'show'])->name('admin.kurir.show');
        Route::post('/kurir', [KurirController::class, 'store'])->name('admin.kurir.store');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('admin.laporan');
        Route::get('/laporan/data', [LaporanController::class, 'data'])->name('admin.laporan.data');
        Route::get('/laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('admin.laporan.export.excel');
        Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('admin.laporan.export.pdf');
        Route::get('/laporan-kantin', [LaporanKantinController::class, 'index'])->name('admin.laporan-kantin');
        Route::get('/laporan-kantin/data', [LaporanKantinController::class, 'data'])->name('admin.laporan-kantin.data');
        Route::get('/laporan-kantin/export/excel', [LaporanKantinController::class, 'exportExcel'])->name('admin.laporan-kantin.export.excel');
        Route::get('/laporan-kantin/export/pdf', [LaporanKantinController::class, 'exportPdf'])->name('admin.laporan-kantin.export.pdf');
        Route::get('/setting', [SettingController::class, 'index'])->name('admin.setting');
        Route::put('/setting/password', [SettingController::class, 'updatePassword'])->name('admin.setting.password');
        Route::get('/kategori/data', [KategoriBarangController::class, 'data'])->name('admin.kategori.data');
        Route::resource('kategori', KategoriBarangController::class)->names('admin.kategori');
        Route::put('/toko/{toko}', [TokoController::class, 'update'])->name('admin.toko.update');
        Route::get('/barang/data', [BarangController::class, 'data'])->name('admin.barang.data');
        Route::get('/stok', [StokController::class, 'index'])->name('admin.stok.index');
        Route::post('/stok', [StokController::class, 'store'])->name('admin.stok.store');
        Route::get('/barang/import', [BarangController::class, 'showImport'])->name('admin.barang.import');
        Route::post('/barang/import', [BarangController::class, 'import'])->name('admin.barang.import.store');
        Route::get('/barang/import/template', [BarangController::class, 'downloadTemplate'])->name('admin.barang.import.template');
        Route::delete('/barang/bulk-delete', [BarangController::class, 'bulkDestroy'])->name('admin.barang.bulk-destroy');
        Route::resource('barang', BarangController::class)->names('admin.barang');
        Route::get('/barang/{barang}/foto/{foto}/hapus', [BarangController::class, 'hapusFoto'])->name('admin.barang.hapus-foto');

        // Review Management
        Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews.index');
        Route::get('/reviews/{id}', [ReviewController::class, 'show'])->name('admin.reviews.show');
        Route::delete('/reviews/{id}', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');
        Route::patch('/reviews/{id}/restore', [ReviewController::class, 'restore'])->name('admin.reviews.restore');

        Route::get('/notifikasi-promo/data', [\App\Http\Controllers\Admin\NotifikasiPromoController::class, 'data'])->name('admin.notifikasi-promo.data');
        Route::resource('notifikasi-promo', \App\Http\Controllers\Admin\NotifikasiPromoController::class)->names('admin.notifikasi-promo');
        Route::get('/notifikasi-info/data', [NotifikasiInfoController::class, 'data'])->name('admin.notifikasi-info.data');
        Route::resource('notifikasi-info', NotifikasiInfoController::class)->names('admin.notifikasi-info')->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::get('/banner/data', [\App\Http\Controllers\Admin\BannerController::class, 'data'])->name('admin.banner.data');
        Route::resource('banner', \App\Http\Controllers\Admin\BannerController::class)->names('admin.banner');
        Route::resource('voucher', VoucherController::class)->names('admin.voucher');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
        Route::get('/notifications/data', [NotificationController::class, 'data'])->name('admin.notifications.data');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('admin.notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('admin.notifications.readAll');
        Route::get('/notifications/unread', [NotificationController::class, 'getUnread'])->name('admin.notifications.unread');
        Route::get('/chat', [AdminChatController::class, 'index'])->name('admin.chat.index');
        Route::get('/chat/{chatId}', [AdminChatController::class, 'show'])->name('admin.chat.show');
        Route::post('/chat/{chatId}/send', [AdminChatController::class, 'send'])->name('admin.chat.send');
        Route::get('/chat/{chatId}/poll', [AdminChatController::class, 'poll'])->name('admin.chat.poll');
        Route::get('/chat-unread', [AdminChatController::class, 'unreadCount'])->name('admin.chat.unread');
        Route::get('/chat/{chatId}/poll', [AdminChatController::class, 'adminPoll'])->name('admin.chat.poll');
        Route::post('/chat/{chatId}/typing', [AdminChatController::class, 'adminTyping'])->name('admin.chat.typing');
        Route::delete('/chat/messages/{id}', [AdminChatController::class, 'adminDeleteMessage'])->name('admin.chat.delete');
        Route::post('/chat/{chatId}/typing', [AdminChatController::class, 'typing'])->name('admin.chat.typing');
        Route::delete('/chat/messages/{id}', [AdminChatController::class, 'deleteMessage'])->name('admin.chat.delete');
        Route::post('/admin/chat/offline', [AdminChatController::class, 'setOffline'])->name('admin.chat.offline');
    });