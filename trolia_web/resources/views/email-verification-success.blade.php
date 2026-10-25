<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Terverifikasi - Trolia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(160deg, #1B5E20 0%, #2DB523 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 24px;
            color: #1A1A1A;
        }

        .page-shell {
            width: 100%;
            max-width: 480px;
            text-align: center;
        }

        .card {
            background: #FFFFFF;
            border-radius: 24px;
            box-shadow: 0 24px 68px rgba(11, 77, 34, 0.16);
            padding: 32px 28px;
            opacity: 1;
            transform: translateY(0);
            animation: cardAppear 0.8s ease-out both;
        }

        .brand-title {
            font-size: 32px;
            font-weight: 800;
            color: #2DB523;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }

        .brand-tagline {
            font-size: 14px;
            color: #6B7280;
            margin-bottom: 26px;
        }

        .success-badge {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: #2DB523;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 44px;
            box-shadow: 0 20px 40px rgba(45, 181, 35, 0.22);
            margin-bottom: 26px;
            animation: badgePop 0.7s ease-out both;
        }

        h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .description {
            color: #6B7280;
            font-size: 15px;
            line-height: 1.75;
            margin-bottom: 28px;
        }

        .info-box {
            background: #F1F8E9;
            border-left: 4px solid #2DB523;
            color: #1A1A1A;
            padding: 18px 18px 18px 16px;
            border-radius: 16px;
            text-align: left;
            margin-bottom: 28px;
            font-size: 14px;
            line-height: 1.6;
        }

        .button-group {
            margin-bottom: 16px;
        }

        .btn-primary {
            display: block;
            width: 100%;
            background: linear-gradient(135deg, #2DB523 0%, #1B5E20 100%);
            color: #FFFFFF;
            text-decoration: none;
            padding: 16px 18px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 15px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 28px rgba(15, 59, 18, 0.22);
            background: linear-gradient(135deg, #279a1f 0%, #174d13 100%);
        }

        .fallback {
            color: #6B7280;
            font-size: 13px;
            line-height: 1.6;
            min-height: 44px;
            opacity: 0.95;
            transition: opacity 0.3s ease;
        }

        .footer {
            margin-top: 18px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.85);
        }

        @keyframes cardAppear {
            from {
                opacity: 0;
                transform: translateY(24px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes badgePop {
            from {
                opacity: 0;
                transform: scale(0.7);
            }
            60% {
                transform: scale(1.05);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @media (max-width: 520px) {
            .card {
                padding: 26px 20px;
            }

            .brand-title {
                font-size: 28px;
            }

            h1 {
                font-size: 22px;
            }

            .success-badge {
                width: 84px;
                height: 84px;
                font-size: 38px;
                margin-bottom: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="card">
            <div class="brand-title">trolia</div>
            <div class="brand-tagline">Belanja Mudah, Harga Hemat!</div>

            <div class="success-badge">✓</div>

            <h1>Email Berhasil Diverifikasi!</h1>
            <p class="description">Akun kamu sekarang sudah aktif dan siap digunakan. Selamat berbelanja di Trolia!</p>

            <div class="info-box">
                <strong>Apa selanjutnya?</strong><br>
                Kembali ke aplikasi Trolia dan mulai belanja sekarang.
            </div>

            <div class="button-group">
                <a id="back-to-trolia" href="trolia://email-verified" class="btn-primary">Kembali ke Trolia</a>
            </div>

            <div id="fallback-message" class="fallback" style="display: none;">
                Jika aplikasi tidak terbuka otomatis, silakan buka aplikasi Trolia secara manual.
            </div>
        </div>

        <div class="footer">&copy; {{ date('Y') }} Trolia. All Rights Reserved.</div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var fallbackMessage = document.getElementById('fallback-message');
            var link = document.getElementById('back-to-trolia');

            link.addEventListener('click', function () {
                setTimeout(function () {
                    fallbackMessage.style.display = 'block';
                }, 2500);
            });
        });
    </script>
</body>
</html>
