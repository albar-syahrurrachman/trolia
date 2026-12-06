# TROLIA

Online grocery and marketplace platform with a Laravel web/admin backend and a Flutter mobile application for customers, merchants, and couriers.

<p>
  <img src="https://img.shields.io/badge/Flutter-Dart_3.9-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/Firebase-FCM-FFCA28?style=flat-square&logo=firebase&logoColor=black" alt="Firebase" />
  <img src="https://img.shields.io/badge/License-MIT-blue?style=flat-square" alt="License" />
</p>

## Key Features

- **Multi-Role User Management (`trolia_web`):** Role-based access control (`spatie/laravel-permission`) for customers (`pelanggan`), merchants (`mitra`), couriers (`kurir`), and admins, synced with Hub Auth.
- **Catalog, Inventory & Orders:** Product catalog (`Barang`, `KategoriBarang`, `StokBarang`, `RiwayatStok`), cart (`Keranjang`), favorites, reviews, vouchers (`Voucher`, `VoucherUsage`), and order tracking (`Pesanan`, `PesananTracking`).
- **Courier Delivery & Proof:** Courier assignment (`KurirPengiriman`) and delivery proof upload (`BuktiPengiriman`).
- **Payments, Invoicing & Finance:** Payment verification (`Pembayaran`, `RekeningTujuan`), PDF invoices (`barryvdh/laravel-dompdf`), Excel export/import (`maatwebsite/excel`), and income/expense tracking (`Income`, `Expense`).
- **Chat & Push Notifications:** In-app messaging (`Chat`, `ChatMessage`), promo/info broadcasts (`NotifikasiPromo`), and Firebase Cloud Messaging (`kreait/laravel-firebase`).
- **Mobile App (`trolia_mobile`):** Flutter app (`com.coglinetech.trolia`) with customer, merchant, and courier interfaces plus Hub Auth integration.

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.8`, Laravel Sanctum, Spatie Permission, Kreait Firebase, DomPDF, Maatwebsite Excel, Pusher
- **Mobile:** Flutter, Dart `^3.9.2`, Provider, Geolocator, Flutter Map, Firebase Core & Messaging

## Screenshots

![TROLIA Web Portal Preview](docs/screenshots/web-landing.png)

## Installation & Running

### Backend (`trolia_web`)
1. Clone the repository and enter the backend directory:
   ```bash
   git clone https://github.com/albar-syahrurrachman/trolia.git
   cd trolia/trolia_web
   ```
2. Install dependencies and configure environment variables:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. Run migrations and start the server:
   ```bash
   php artisan migrate
   php artisan serve
   ```

### Mobile (`trolia_mobile`)
1. Enter the mobile directory and place your `google-services.json` in `android/app/`:
   ```bash
   cd trolia/trolia_mobile
   flutter pub get
   flutter run
   ```

## Project Structure

```text
trolia/
├── trolia_web/          # Laravel API & admin dashboard
├── trolia_mobile/       # Flutter mobile app (com.coglinetech.trolia)
├── panduan/             # Static guide & policy pages
├── playstore_assets/    # Store listing graphics
└── .gitignore
```

## License

**TODO:** `trolia_web/composer.json` specifies `MIT`, but a `LICENSE` file has not been added to the repository root yet.
