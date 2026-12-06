# TROLIA

Online grocery and marketplace platform with Laravel backend and Flutter mobile app.

<p>
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel" />
  <img src="https://img.shields.io/badge/Flutter-Dart_3.9-02569B?style=flat-square&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/Firebase-FCM-FFCA28?style=flat-square&logo=firebase&logoColor=black" alt="Firebase" />
  <img src="https://img.shields.io/badge/License-TODO-lightgrey?style=flat-square" alt="License" />
</p>

## Key Features

- **Multi-Role User Management (`trolia_web`):** Role-based access control (`spatie/laravel-permission`) for customers (`pelanggan`), merchants (`mitra`), couriers (`kurir`), and admins, integrated with Hub Auth.
- **Catalog, Inventory & Orders:** Product catalog (`Barang`, `KategoriBarang`, `StokBarang`, `RiwayatStok`), cart (`Keranjang`), favorites, reviews, vouchers (`Voucher`, `VoucherUsage`), and order tracking (`Pesanan`, `PesananTracking`).
- **Courier Delivery & Proof:** Courier assignment (`KurirPengiriman`) and delivery proof upload (`BuktiPengiriman`).
- **Payments, Invoicing & Finance:** Payment verification (`Pembayaran`, `RekeningTujuan`), PDF invoices (`barryvdh/laravel-dompdf`), Excel export/import (`maatwebsite/excel`), and income/expense tracking (`Income`, `Expense`).
- **Chat & Push Notifications:** In-app messaging (`Chat`, `ChatMessage`), promo/info broadcasts (`NotifikasiPromo`), and Firebase Cloud Messaging (`kreait/laravel-firebase`).
- **Mobile App (`trolia_mobile`):** Flutter app (`com.coglinetech.trolia`) for customers, merchants, and couriers with location services and map integration.

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel `^13.8`, Laravel Sanctum, Spatie Permission, Kreait Firebase, DomPDF, Maatwebsite Excel, Pusher
- **Mobile:** Flutter, Dart `^3.9.2`, Provider, Geolocator, Flutter Map, Firebase Core & Messaging
- **Database:** MySQL / MariaDB

## Screenshots

![TROLIA Web Portal Preview](docs/screenshots/web-landing.png)

> **TODO:** Add mobile application screenshots in `docs/screenshots/*.png`.

## Getting Started

### Prerequisites

- PHP `>= 8.3`, Composer, and MySQL/MariaDB
- Node.js & npm (for frontend assets in `trolia_web`)
- Flutter SDK (`Dart ^3.9.2`) and Android Studio / Xcode (for `trolia_mobile`)

### Backend (`trolia_web`)

1. Clone the repository and navigate to the backend directory:
   ```bash
   git clone https://github.com/albar-syahrurrachman/trolia.git
   cd trolia/trolia_web
   ```
2. Install PHP and frontend dependencies:
   ```bash
   composer install
   npm install && npm run build
   ```
3. Configure environment variables:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update database, mail, Firebase credentials path, and Hub Auth settings in `.env`.
4. Run database migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
5. Start the Laravel development server:
   ```bash
   php artisan serve
   ```

### Mobile (`trolia_mobile`)

1. Navigate to the mobile directory:
   ```bash
   cd trolia/trolia_mobile
   ```
2. Place your Firebase `google-services.json` in `android/app/` and configure your API base URL in `lib/core/` if needed.
3. Install packages and run the app:
   ```bash
   flutter pub get
   flutter run
   ```

## Project Structure

```text
trolia/
├── docs/
│   └── screenshots/     # Documentation screenshots
├── trolia_web/          # Laravel API & admin dashboard
├── trolia_mobile/       # Flutter mobile app (com.coglinetech.trolia)
├── panduan/             # Static guide & policy pages
├── playstore_assets/    # Store listing graphics
└── .gitignore
```

## Author

- **Albar Syahrurrachman**
- Portfolio: https://albar-portofolio.netlify.app
- LinkedIn: https://www.linkedin.com/in/albar-syahrurrachman-3a4474454

## License

TODO: add a license
