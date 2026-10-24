<?php
use App\Http\Controllers\API\KeranjangController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BarangController;
use App\Http\Controllers\API\KategoriBarangController;
use App\Http\Controllers\API\PesananController;
use App\Http\Controllers\API\KurirPengirimanController;
use App\Http\Controllers\API\BuktiPengirimanController;
use App\Http\Controllers\API\PembayaranController;
use App\Http\Controllers\API\InvoiceController;
use App\Http\Controllers\API\RiwayatStokController;
use App\Http\Controllers\API\StokBarangController;
use App\Http\Controllers\API\ForgotPasswordController;
use App\Http\Controllers\API\ProfileController;
use App\Http\Controllers\API\AlamatController;
use App\Http\Controllers\API\EmailVerificationController;
use App\Http\Controllers\API\TokoController;
use App\Http\Controllers\API\CustomerServiceController;
use App\Http\Controllers\API\FavoritController;
use App\Http\Controllers\API\OngkirController;
use App\Http\Controllers\API\ChatController;
use App\Http\Controllers\API\VoucherController;
use App\Http\Controllers\API\UlasanBarangController;
use App\Http\Controllers\API\FcmTokenController;
use Illuminate\Support\Facades\Route;

// Public routes (tidak perlu login)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/internal/purge-user', [AuthController::class, 'purgeUserInternal']);
Route::post('/sso/exchange', [AuthController::class, 'loginViaSso']);
Route::get('/produk/{id}', [BarangController::class, 'show']);
Route::get('/toko', [TokoController::class, 'index']);
Route::post('/forgot-password/send-otp', [ForgotPasswordController::class, 'sendOtp']);
Route::post('/forgot-password/verify-otp', [ForgotPasswordController::class, 'verifyOtp']);
Route::post('/forgot-password/reset-password', [ForgotPasswordController::class, 'resetPassword']);
Route::get('/app-update-check', [\App\Http\Controllers\API\NotificationController::class, 'publicLatestUpdate']);

Route::prefix('v1')->group(function () {
    Route::post('verify-otp/email', [AuthController::class, 'verifyOtpEmail']);
    Route::post('request-phone-change', [AuthController::class, 'requestPhoneChange']);
    Route::post('confirm-phone-change', [AuthController::class, 'confirmPhoneChange']);
});

// Email verification — akses dari link di email (tanpa auth)
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

Route::middleware('auth:sanctum')->group(function () {

    // Semua role bisa logout
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::post('/profile/logout-all', [AuthController::class, 'logoutAll']);
    Route::post('/sso/create-ticket', [AuthController::class, 'createSsoTicket']);

    // =============================================
    // PROFILE — semua user yang login bisa akses
    // =============================================
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/delete-account', [ProfileController::class, 'deleteAccount']);
    Route::post('/profile/email/request', [ProfileController::class, 'requestEmailChange']);
    Route::post('/profile/email/confirm', [ProfileController::class, 'confirmEmailChange']);
    Route::post('/profile/phone/request', [ProfileController::class, 'requestPhoneChange']);
    Route::post('/profile/phone/confirm', [ProfileController::class, 'confirmPhoneChange']);
    Route::post('/profile/foto', [ProfileController::class, 'uploadFoto']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/customer-service/send-email', [CustomerServiceController::class, 'sendEmail']);
    Route::post('/fcm/token', [FcmTokenController::class, 'store']);

    // =============================================
    // EMAIL VERIFICATION — kirim notifikasi verifikasi email
    // =============================================
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'sendVerificationNotification']);

    // =============================================
    // NOTIFIKASI — pelanggan lihat notifikasi mereka sendiri
    // =============================================
    Route::get('/notifications', [\App\Http\Controllers\API\NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\API\NotificationController::class, 'markAllRead']);
    Route::get('/notifications/latest-update', [\App\Http\Controllers\API\NotificationController::class, 'latestUpdate']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\API\NotificationController::class, 'markRead']);
    Route::get('/notifikasi-promo', [\App\Http\Controllers\API\NotifikasiPromoController::class, 'index']);
    Route::post('/notifikasi-promo/read-all', [\App\Http\Controllers\API\NotifikasiPromoController::class, 'markAllAsRead']);
    Route::get('/banner', [\App\Http\Controllers\API\BannerController::class, 'index']);
    Route::post('/notifikasi-promo/{id}/read', [\App\Http\Controllers\API\NotifikasiPromoController::class, 'markAsRead']);

    // Favorit
    Route::get('/favorit', [FavoritController::class, 'index']);
    Route::get('/favorit/check/{barangId}', [FavoritController::class, 'check']);
    Route::post('/favorit/toggle/{barangId}', [FavoritController::class, 'toggle']);

    // Ongkir
    Route::post('/hitung-ongkir', [OngkirController::class, 'hitung']);
    Route::post('/cek-voucher', [VoucherController::class, 'cekVoucher']);

    // Ulasan
    Route::get('/pesanan/{id}/items-for-review', [UlasanBarangController::class, 'itemsForReview']);
    Route::post('/ulasan', [UlasanBarangController::class, 'store']);
    Route::post('/reviews/submit', [UlasanBarangController::class, 'submitReview']);
    Route::get('/products/{barang_id}/reviews/preview', [UlasanBarangController::class, 'getReviewsForProductDetail']);
    Route::get('/products/{barang_id}/reviews/all', [UlasanBarangController::class, 'getAllReviewsForProduct']);

    // ==============================================
    // ALAMAT — semua user yang login bisa kelola alamat mereka
    // =============================================
    Route::get('/alamat', [AlamatController::class, 'index']);
    Route::post('/alamat', [AlamatController::class, 'store']);
    Route::put('/alamat/{alamat}', [AlamatController::class, 'update']);
    Route::delete('/alamat/{alamat}', [AlamatController::class, 'destroy']);
    Route::patch('/alamat/{alamat}/set-utama', [AlamatController::class, 'setUtama']);

    // =============================================
    // PELANGGAN & MITRA — bisa lihat barang & kategori (read only)
    // =============================================
    Route::middleware('api.role:pelanggan,mitra')->group(function () {
        Route::get('barang', [BarangController::class, 'index']);
        Route::get('barang-promo', [BarangController::class, 'promo']);
        Route::get('barang/{barang}', [BarangController::class, 'show']);
        Route::get('kategori-barang', [KategoriBarangController::class, 'index']);
        Route::get('kategori-barang/{kategoriBarang}', [KategoriBarangController::class, 'show']);
        Route::get('/chat/messages', [ChatController::class, 'getMessages']);
        Route::post('/chat/send', [ChatController::class, 'sendMessage']);
        Route::get('/chat/unread-count', [ChatController::class, 'unreadCount']);
        Route::post('/chat/typing', [ChatController::class, 'typing']);
        Route::get('/chat/status', [ChatController::class, 'status']);
        Route::delete('/chat/messages/{id}', [ChatController::class, 'deleteMessage']);
        Route::post('/chat/offline', [ChatController::class, 'setOffline']);
        Route::get('/keranjang', [KeranjangController::class, 'index']);
        Route::post('/keranjang', [KeranjangController::class, 'store']);
        Route::put('/keranjang/{id}', [KeranjangController::class, 'update']);
        Route::delete('/keranjang/clear', [KeranjangController::class, 'destroyAll']);
        Route::delete('/keranjang/{id}', [KeranjangController::class, 'destroy']);
    });

    // =============================================
    // PELANGGAN & MITRA — pesanan, pembayaran, invoice
    // =============================================
    Route::middleware('api.role:pelanggan,mitra')->group(function () {
        Route::apiResource('pesanan', PesananController::class);
        Route::get('/pesanan/{id}/tracking', [PesananController::class, 'tracking']);
        Route::put('/pesanan/{id}/batalkan', [PesananController::class, 'batalkan']);
        Route::apiResource('pembayaran', PembayaranController::class);
        Route::get('/rekening-tujuan', [PembayaranController::class, 'rekeningTujuan']);
        Route::apiResource('invoice', InvoiceController::class);
    });

    Route::middleware('api.role:mitra')->group(function () {
        Route::post('/mitra/pesanan/{id}/siap-diambil', [PesananController::class, 'markSiapDiambil']);
        Route::post('/mitra/pesanan/{id}/verifikasi-pengambilan', [PesananController::class, 'verifikasiPengambilan']);
    });

    // =============================================
    // KURIR — pengiriman & bukti pengiriman
    // =============================================
    Route::middleware('api.role:kurir')->group(function () {
        Route::get('/kurir-pengiriman/pesanan/{pesananId}', [KurirPengirimanController::class, 'getByPesananId']);
        Route::apiResource('kurir-pengiriman', KurirPengirimanController::class);
        Route::post('/kurir-pengiriman/{id}/respond', [KurirPengirimanController::class, 'respond']);
        Route::apiResource('bukti-pengiriman', BuktiPengirimanController::class);
    });

    // =============================================
    // ADMIN — kelola barang, kategori, stok (via API jika dibutuhkan)
    // =============================================
    Route::middleware('api.role:admin')->group(function () {
        Route::apiResource('kategori-barang', KategoriBarangController::class)->except(['index', 'show']);
        Route::apiResource('barang', BarangController::class)->except(['index', 'show']);
        Route::apiResource('stok-barang', StokBarangController::class);
        Route::apiResource('riwayat-stok', RiwayatStokController::class);
        Route::get('/admin/chats', [ChatController::class, 'adminGetAllChats']);
        Route::get('/admin/chats/{chat_id}/messages', [ChatController::class, 'adminGetMessages']);
        Route::post('/admin/chats/{chat_id}/send', [ChatController::class, 'adminSendMessage']);

        Route::get('/users/kurir', function () {
            $kurirs = \App\Models\User::whereHas('roles', function ($q) {
                $q->where('name', 'kurir');
            })->get(['id', 'name', 'email']);
            return response()->json($kurirs);
        });
    });
});