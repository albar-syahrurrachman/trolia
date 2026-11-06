<p align="center">
  <img src="trolia_web/public/images/trolia_logo.png" width="130" alt="Trolia Logo">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Ecosystem-Smart%20Canteen%20%26%20Commerce-2A8A26?style=flat-square" alt="Ecosystem">
  <img src="https://img.shields.io/badge/Mobile-Flutter%20Cross--Platform-0284C7?style=flat-square" alt="Mobile">
  <img src="https://img.shields.io/badge/Backend-Laravel%20Web%20Admin-DC2626?style=flat-square" alt="Backend">
  <img src="https://img.shields.io/badge/Notifications-Firebase%20Cloud%20Messaging-F59E0B?style=flat-square" alt="Notifications">
</p>

# Trolia

> **Belanja Mudah, Harga Hemat — Solusi Belanja Cerdas & Hemat**

**Trolia** adalah platform enterprise *smart canteen* dan ekosistem perdagangan digital multi-tenant yang dirancang untuk mendigitalisasi operasional kantin modern, tenant merchant makanan/minuman, serta pengiriman internal dalam lingkungan terintegrasi (seperti institusi pendidikan, perkantoran, dan kawasan terpadu).

---

## Ekosistem & Peran Pengguna

Sistem Trolia mengintegrasikan empat peran stakeholder dalam satu siklus operasional yang harmonis:

1. **Pengelola Kantin (Super Admin & Finance)**:
   - Mengelola data seluruh merchant/toko, verifikasi bukti pembayaran pesanan, dan aktivasi tenant baru.
   - Mengawasi arus perputaran kas, pembukuan omzet harian/bulanan, dan analisis tren penjualan.
   - Mengelola banner promosi, kupon voucher potongan harga, dan notifikasi broadcast ke seluruh pengguna.
2. **Merchant / Stand Kantin (Tenant Partner)**:
   - Mengelola katalog menu/produk makanan dan minuman secara dinamis.
   - Mengontrol status persediaan stok barang secara berkala (*stock opname* dan riwayat stok).
   - Menerima dan memproses pesanan masuk (*pre-order* maupun pesanan reguler) langsung dari panel tenant.
3. **Armada Kurir Pengantaran (Courier Dispatch)**:
   - Menerima instruksi pengantaran pesanan dari stand kantin ke titik lokasi pemesan.
   - Memperbarui status pengiriman (*picked up* → *on delivery* → *delivered*) disertai bukti serah terima.
4. **Pelanggan (Konsumen Mobile)**:
   - Memesan makanan atau produk belanjaan dari berbagai stand kantin tanpa perlu antre fisik.
   - Memanfaatkan keranjang belanja terpadu, voucher diskon, dan kalkulasi ongkos kirim transparan.
   - Berinteraksi langsung melalui fitur chat dengan penjual atau staf customer service.

---

## Fitur Utama & Keunggulan Platform

- **Sistem Pre-Order & Pengurangan Antrean Fisik**:
  Mengoptimalkan jam istirahat sibuk dengan memungkinkan pengguna menjadwalkan pesanan makanan sebelum tiba di lokasi kantin.
- **Multi-Role Web Dashboard**:
  Panel web responsif untuk admin dan merchant dengan pemantauan analitik penjualan, rekapitulasi transaksi, dan cetak invoice.
- **Tingkatan Membership (Member Tier)**:
  Sistem kategori pengguna bertingkat untuk pemberian penawaran promosi, loyalty reward, dan prioritas layanan tertentu.
- **Notifikasi Push Real-Time (Firebase FCM)**:
  Integrasi push notification instan untuk memberi tahu pelanggan saat pesanan sedang disiapkan, diantar oleh kurir, atau telah selesai.
- **Komunikasi Terintegrasi (Customer & Merchant Chat)**:
  Fasilitas percakapan langsung di dalam aplikasi untuk konfirmasi kustomisasi pesanan, alergi makanan, atau konfirmasi pengiriman.
- **Dukungan Single Sign-On (SSO)**:
  Terkoneksi langsung dengan Hub Auth API untuk keandalan identitas akun dan kemudahan login lintas platform.

---

## Arsitektur Proyek

```text
trolia/
├── trolia_mobile/         # Aplikasi mobile Flutter (Antarmuka Pelanggan, Tenant Mitra, & Staf Kurir)
├── trolia_web/            # Backend RESTful API, Sistem Rekapitulasi Keuangan, & Web Panel Admin (Laravel, Blade)
├── vendor/                # Pustaka Composer tingkat root untuk integrasi backend
└── README.md
```

- **Mobile Client:** Flutter dengan manajemen state modular, service arsitektur berlapis, integrasi caching lokal, dan konektivitas Firebase.
- **Web & API Backend:** Framework Laravel yang mengelola routing RESTful API, query Eloquent berkinerja tinggi, ekspor laporan spreadsheet/PDF, dan rendering antarmuka Blade.
- **Infrastruktur Database:** MySQL dengan perancangan relasional untuk integritas data transaksi, invoice, dan riwayat pesanan.

---

## Panduan Instalasi & Pengembangan

### Prasyarat

- PHP >= 8.2 dan Composer.
- Node.js >= 18.x dan npm.
- Flutter SDK >= 3.x dan Android SDK.
- MySQL Database Engine.

### 1. Konfigurasi Backend & Web Admin

```bash
cd trolia_web
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Layanan backend lokal akan aktif di port default `http://127.0.0.1:8000`.

### 2. Konfigurasi Aplikasi Mobile

```bash
cd trolia_mobile
flutter pub get
flutter run
```

---

## Kompilasi Paket Rilis (Android)

Untuk kebutuhan rilis staging atau deployment produksi armada kantin:

```bash
cd trolia_mobile
flutter build apk --split-per-abi --release
```

Paket instalasi APK yang dihasilkan tersedia pada direktori:
`trolia_mobile/build/app/outputs/flutter-apk/app-arm64-v8a-release.apk`

---

## Protokol Keamanan & Kerahasiaan Perusahaan

- **Perlindungan Kredensial**: File `.env`, certificate key Firebase (`upload_certificate.pem`), password database, dan access token wajib diabaikan dari git (`.gitignore`).
- **Verifikasi Transaksi**: Seluruh bukti transaksi dan pembayaran diverifikasi melalui sistem authorization guard untuk mencegah manipulasi data order.
- **Enkripsi Komunikasi**: Interaksi data antara aplikasi mobile dan server backend wajib melalui protokol terenkripsi HTTPS/TLS.

---

## Kontak Operasional & Dukungan Teknis

Untuk kendala operasional stand kantin, integrasi payment gateway, atau dukungan teknis sistem:

- **Helpdesk Operasional**: [admin@trolia.coglinetech.com](mailto:admin@trolia.coglinetech.com)
- **Technical Lead / Engineering Team**: [albars2020@gmail.com](mailto:albars2020@gmail.com) | [+62 819-9060-8817](https://wa.me/6281990608817)

---

## Hak Cipta & Ketentuan Penggunaan

© 2026 Trolia. All Rights Reserved.  
Seluruh konten, kode program, dan aset grafis dalam repositori ini adalah milik sah dari manajemen Trolia dan dilindungi oleh peraturan perundang-undangan terkait kekayaan intelektual.
