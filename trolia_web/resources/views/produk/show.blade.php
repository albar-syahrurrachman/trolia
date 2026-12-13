<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $barang->nama }} - Trolia</title>
    
    <!-- Open Graph Meta Tags untuk preview di WhatsApp, Facebook, etc -->
    <meta property="og:title" content="{{ $barang->nama }}">
    <meta property="og:description" content="Harga: Rp {{ number_format($barang->harga, 0, ',', '.') }}{{ $barang->deskripsi ? ' - ' . Str::limit($barang->deskripsi, 100) : '' }}">
    <meta property="og:image" content="{{ $fotoUrl }}">
    <meta property="og:url" content="https://trolia.coglinetech.com/produk/{{ $barang->id }}">
    <meta property="og:type" content="product">
    <meta property="product:price:amount" content="{{ $barang->harga }}">
    <meta property="product:price:currency" content="IDR">
    
    <!-- Facebook Meta -->
    <meta name="facebook-domain-verification" content="">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/trolia_logo.png') }}">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        :root {
            --trolia-primary: #2DB523;
            --trolia-accent: #FFB800;
        }

        * {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f8f9fa;
            color: #333;
        }

        .navbar {
            background-color: var(--trolia-primary);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand img {
            height: 32px;
            object-fit: contain;
        }

        .product-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            padding: 24px;
            margin-top: 24px;
            margin-bottom: 24px;
        }

        .product-image {
            width: 100%;
            height: auto;
            max-height: 400px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 16px;
        }

        .product-name {
            font-size: 28px;
            font-weight: 700;
            color: #333;
            margin-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .product-price {
            font-size: 32px;
            font-weight: 700;
            color: var(--trolia-primary);
            margin-bottom: 16px;
        }

        .product-badge {
            display: inline-block;
            background-color: var(--trolia-accent);
            color: white;
            padding: 4px 12px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .product-info {
            background-color: #f8f9fa;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #666;
            font-weight: 500;
        }

        .info-value {
            color: #333;
            font-weight: 600;
            min-width: 0;
            overflow-wrap: anywhere;
            text-align: right;
        }

        .product-description {
            margin-top: 20px;
            padding: 16px;
            background-color: #fafafa;
            border-left: 4px solid var(--trolia-primary);
            border-radius: 4px;
            line-height: 1.6;
        }

        .product-description h5 {
            color: var(--trolia-primary);
            font-weight: 700;
            margin-bottom: 12px;
        }

        .product-description p {
            overflow-wrap: anywhere;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-primary {
            background-color: var(--trolia-primary);
            border-color: var(--trolia-primary);
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 6px;
        }

        .btn-primary:hover {
            background-color: #26a01e;
            border-color: #26a01e;
        }

        .btn-outline-primary {
            color: var(--trolia-primary);
            border-color: var(--trolia-primary);
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 6px;
        }

        .btn-outline-primary:hover {
            background-color: var(--trolia-primary);
            color: white;
        }

        .not-found-section {
            text-align: center;
            padding: 60px 20px;
        }

        .not-found-icon {
            font-size: 80px;
            color: #ccc;
            margin-bottom: 20px;
        }

        .not-found-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .not-found-text {
            color: #666;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .product-container {
                padding: 16px;
                margin-top: 16px;
            }

            .product-name {
                font-size: 20px;
            }

            .product-price {
                font-size: 24px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .product-image {
                max-height: min(60vh, 360px);
                object-fit: contain;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="https://trolia.coglinetech.com">
                <img src="{{ asset('images/trolia_logo.png') }}" alt="Trolia">
            </a>
            <span class="navbar-text text-white ms-2" style="font-weight: 600;">Trolia</span>
        </div>
    </nav>

    <div class="container-fluid" style="max-width: 1200px; margin: 0 auto;">
        @if($barang)
        <div class="product-container">
            <div class="row">
                <!-- Product Image -->
                <div class="col-lg-6 col-md-12">
                    <img src="{{ $fotoUrl }}" alt="{{ $barang->nama }}" class="product-image">
                </div>

                <!-- Product Details -->
                <div class="col-lg-6 col-md-12">
                    @if($barang->diskon_aktif && $barang->diskon_persen > 0)
                    <div class="product-badge">
                        DISKON {{ $barang->diskon_persen }}%
                    </div>
                    @endif

                    <h1 class="product-name">{{ $barang->nama }}</h1>

                    <div class="product-price">
                        Rp {{ number_format($barang->harga, 0, ',', '.') }}
                    </div>

                    <div class="product-info">
                        @if($barang->kategori)
                        <div class="info-item">
                            <span class="info-label">Kategori</span>
                            <span class="info-value">{{ $barang->kategori->nama }}</span>
                        </div>
                        @endif

                        @if($barang->merek)
                        <div class="info-item">
                            <span class="info-label">Merek</span>
                            <span class="info-value">{{ $barang->merek }}</span>
                        </div>
                        @endif

                        @if($barang->satuan)
                        <div class="info-item">
                            <span class="info-label">Satuan</span>
                            <span class="info-value">{{ $barang->satuan }}</span>
                        </div>
                        @endif

                        @if($barang->berat)
                        <div class="info-item">
                            <span class="info-label">Berat</span>
                            <span class="info-value">{{ $barang->berat }} gr</span>
                        </div>
                        @endif

                        <div class="info-item">
                            <span class="info-label">Stok Tersedia</span>
                            <span class="info-value">{{ $barang->stok > 0 ? $barang->stok . ' unit' : 'Habis' }}</span>
                        </div>
                    </div>

                    @if($barang->deskripsi)
                    <div class="product-description">
                        <h5>Deskripsi Produk</h5>
                        <p>{{ $barang->deskripsi }}</p>
                    </div>
                    @endif

                    <div class="action-buttons">
                        <a href="trolia://produk/{{ $barang->id }}" class="btn btn-primary" onclick="openApp('{{ $barang->id }}')">
                            <i class="bi bi-phone"></i> Buka di Aplikasi
                        </a>
                        <button class="btn btn-outline-primary" onclick="shareProduct()">
                            <i class="bi bi-share"></i> Bagikan
                        </button>
                    </div>

                    <p style="text-align: center; color: #999; font-size: 12px; margin-top: 16px;">
                        Buka halaman ini di aplikasi Trolia untuk pengalaman terbaik
                    </p>
                </div>
            </div>
        </div>
        @else
        <div class="product-container">
            <div class="not-found-section">
                <div class="not-found-icon">
                    <i class="bi bi-search"></i>
                </div>
                <div class="not-found-title">Produk Tidak Ditemukan</div>
                <div class="not-found-text">
                    Maaf, produk yang Anda cari tidak ada atau telah dihapus.
                </div>
                <a href="https://trolia.coglinetech.com" class="btn btn-primary">
                    Kembali ke Halaman Utama
                </a>
            </div>
        </div>
        @endif
    </div>

    <!-- JavaScript -->
    <script>
        function openApp(productId) {
            // Coba buka dengan custom scheme
            const appScheme = 'trolia://produk/' + productId;
            const fallbackUrl = 'https://trolia.coglinetech.com/produk/' + productId;
            
            // Set timeout untuk fallback ke browser jika app tidak terinstall
            const timeout = setTimeout(function() {
                window.location.href = fallbackUrl;
            }, 1500);

            // Coba buka app
            window.location.href = appScheme;

            // Clear timeout jika app membuka dengan sukses
            window.addEventListener('pagehide', function() {
                clearTimeout(timeout);
            });
        }

        function shareProduct() {
            const title = '{{ $barang->nama ?? "Produk Trolia" }}';
            const text = 'Rp {{ number_format($barang->harga ?? 0, 0, ",", ".") }} - Cek di Trolia!';
            const url = window.location.href;

            if (navigator.share) {
                navigator.share({
                    title: title,
                    text: text,
                    url: url
                }).catch(err => console.log('Share failed:', err));
            } else {
                // Fallback: copy to clipboard
                const textToCopy = title + '\n' + text + '\n' + url;
                navigator.clipboard.writeText(textToCopy).then(() => {
                    alert('Link produk telah disalin ke clipboard');
                });
            }
        }
    </script>
</body>
</html>
