<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Trolia - Panduan & Kebijakan Penghapusan Akun</title>
<meta name="description" content="Panduan resmi dan kebijakan penghapusan akun aplikasi Trolia. Informasi transparan mengenai hak privasi dan perlindungan data pengguna.">
<link rel="icon" type="image/png" href="{{ url('/logo-trolia') }}">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
<style>
  :root{
    --green:#2DB523;
    --green-dark:#1B5E20;
    --green-deep:#12401a;
    --green-tint:#EAF8F1;
    --green-tint-2:#E8F5E9;
    --amber:#FFA000;
    --amber-tint:#FFF8E1;
    --blue:#0D47A1;
    --blue-tint:#E3F2FD;
    --ink:#1a1a2e;
    --ink-soft:#5b6270;
    --paper:#FBFDFB;
    --card:#ffffff;
    --line:#E7EEE8;
    --radius-lg:22px;
    --radius-md:16px;
    --radius-sm:10px;
    --shadow:0 10px 30px rgba(18,64,26,0.08);
    --wrap-max:1160px;
  }
  *{box-sizing:border-box;}
  html{scroll-behavior:smooth;}
  body{
    margin:0;
    background:var(--paper);
    color:var(--ink);
    font-family:'Plus Jakarta Sans',system-ui,sans-serif;
    -webkit-font-smoothing:antialiased;
    overflow-x:hidden;
  }
  h1,h2,h3,.display{
    font-family:'Sora',system-ui,sans-serif;
    letter-spacing:-0.01em;
    color:var(--green-deep);
  }
  .mono{font-family:'JetBrains Mono',monospace;}
  a{color:inherit;}
  img{max-width:100%;display:block;}
  .wrap{max-width:var(--wrap-max);margin:0 auto;padding:0 40px;}

  /* Header */
  .site-header{border-bottom:1px solid var(--line);background:var(--paper);}
  .site-header-inner{
    max-width:var(--wrap-max);margin:0 auto;padding:20px 40px;
    display:flex;align-items:center;justify-content:space-between;gap:20px;
    flex-wrap:wrap;
  }
  .site-logo{height:50px;width:auto;display:block;}
  .site-nav{display:flex;align-items:center;gap:28px;flex-wrap:wrap;}
  .site-nav a{
    font-size:14px;font-weight:600;color:var(--ink-soft);
    text-decoration:none;transition:.15s;
  }
  .site-nav a:hover{color:var(--green-dark);}

  @media(max-width:640px){
    .site-header-inner{padding:16px 18px;gap:14px;}
    .site-logo{height:42px;}
    .site-nav{gap:16px;}
    .site-nav a{font-size:12.5px;}
    .wrap{padding:0 18px;}
  }

  /* Hero */
  .hero{padding:48px 0 36px;position:relative;}
  .eyebrow{
    display:inline-flex;align-items:center;gap:6px;
    font-size:12px;font-weight:700;color:var(--green-dark);
    background:var(--green-tint-2);padding:6px 14px;border-radius:999px;
    margin-bottom:16px;
  }
  .eyebrow .dot{width:6px;height:6px;border-radius:50%;background:var(--green);}
  .hero h1{font-size:clamp(28px,5vw,44px);line-height:1.15;margin:0 0 14px;font-weight:800;}
  .hero h1 span{color:var(--green);}
  .hero p.lede{font-size:15.5px;line-height:1.65;color:var(--ink-soft);max-width:600px;margin:0 0 28px;}
  .hero-ctas{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;}
  .btn{
    display:inline-flex;align-items:center;gap:7px;
    padding:13px 24px;border-radius:14px;font-weight:700;font-size:14px;
    text-decoration:none;border:none;cursor:pointer;transition:.2s;
  }
  .btn-primary{background:var(--green);color:#fff;box-shadow:0 8px 18px rgba(45,181,35,0.32);}
  .btn-primary:hover{opacity:.94;}
  .btn-ghost{background:#fff;color:var(--green-deep);border:1.5px solid var(--line);}
  .btn-ghost:hover{background:var(--green-tint-2);}

  /* Sections */
  section{padding:48px 0;border-top:1px solid var(--line);}
  .sec-head{margin-bottom:24px;}
  .sec-num{
    font-family:'JetBrains Mono';font-size:12px;font-weight:700;color:var(--green);
    letter-spacing:.08em;display:block;margin-bottom:6px;
  }
  .sec-head h2{font-size:clamp(22px,4vw,28px);margin:0 0 8px;font-weight:700;}
  .sec-head p{color:var(--ink-soft);font-size:14.5px;line-height:1.6;margin:0;max-width:640px;}

  /* Steps list */
  .steps{list-style:none;margin:0;padding:0;position:relative;max-width:100%;}
  .steps li{
    display:flex;gap:16px;padding:20px;position:relative;background:var(--green-tint-2);
    border-radius:var(--radius-md);margin-bottom:14px;
  }
  .steps li:last-child{margin-bottom:0;}
  .step-dot{
    width:36px;height:36px;border-radius:50%;
    background:var(--green);color:#fff;
    display:flex;align-items:center;justify-content:center;
    font-weight:700;font-size:14px;flex-shrink:0;
    box-shadow:0 4px 12px rgba(45,181,35,0.24);
  }
  .step-body h4{margin:0 0 6px;font-size:15px;font-weight:700;color:var(--green-deep);letter-spacing:-0.3px;}
  .step-body p{margin:0;font-size:13.5px;color:var(--ink-soft);line-height:1.6;}

  /* Cards Grid */
  .cards{display:grid;grid-template-columns:1fr;gap:16px;}
  @media(min-width:600px){.cards.two{grid-template-columns:repeat(auto-fit,minmax(280px,1fr));}}
  .card{
    background:var(--card);border:1px solid var(--line);border-radius:var(--radius-md);
    padding:24px;
  }
  .card-icon{
    width:40px;height:40px;border-radius:12px;
    display:flex;align-items:center;justify-content:center;margin-bottom:14px;
  }
  .card h4{margin:0 0 6px;font-size:15.5px;font-weight:700;color:var(--green-deep);}
  .card p{margin:0;font-size:13.5px;color:var(--ink-soft);line-height:1.6;}
  .card ul{margin:10px 0 0;padding-left:18px;font-size:13.3px;color:var(--ink-soft);line-height:1.7;}

  .tone-green .card-icon{background:var(--green-tint-2);color:var(--green-dark);}
  .tone-amber .card-icon{background:var(--amber-tint);color:var(--amber);}
  .tone-blue .card-icon{background:var(--blue-tint);color:var(--blue);}

  /* Callout */
  .callout{
    display:flex;gap:14px;background:var(--green-tint);border-radius:var(--radius-md);
    padding:18px 20px;margin-top:20px;max-width:100%;
  }
  .callout .ic{flex-shrink:0;width:32px;height:32px;border-radius:10px;background:#fff;display:flex;align-items:center;justify-content:center;}
  .callout p{margin:0;font-size:13.5px;color:var(--green-deep);line-height:1.6;}
  .callout strong{color:var(--green-dark);}

  /* Footer */
  footer{
    background:#0F1A14;color:#B9C4BD;
    padding:52px 0 0;margin-top:0;border-top:none;
  }
  .foot-grid{
    display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:36px;
    padding-bottom:36px;
  }
  @media(max-width:760px){
    .foot-grid{grid-template-columns:1fr;gap:30px;}
  }
  .foot-brand{display:flex;align-items:center;gap:9px;margin-bottom:12px;}
  .foot-brand img{height:34px;width:auto;}
  footer .foot-desc{font-size:13px;color:#9AA79F;line-height:1.7;max-width:280px;margin:0;}
  .foot-col-title{
    font-size:12px;font-weight:700;letter-spacing:.06em;color:#fff;
    margin:0 0 16px;text-transform:uppercase;
  }
  .foot-menu{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px;}
  .foot-menu a{font-size:13.5px;color:#B9C4BD;text-decoration:none;transition:.15s;}
  .foot-menu a:hover{color:#fff;}
  .foot-menu a.active{color:var(--green);font-weight:700;}
  .foot-partners{display:flex;flex-wrap:wrap;gap:10px;}
  .foot-partner-chip{
    background:#fff;border-radius:10px;padding:10px 14px;
    display:flex;align-items:center;justify-content:center;
  }
  .foot-partner-chip span{font-family:'Sora';font-weight:800;color:#0F1A14;font-size:14px;}
  .foot-bottom{
    border-top:1px solid rgba(255,255,255,0.08);
    padding:18px 0;
  }
  .foot-copy{font-size:12px;color:#7C8A81;margin:0;}
</style>
</head>
<body>

<div class="site-header">
  <div class="site-header-inner">
    <a href="https://panduan.trolia.coglinetech.com" style="display:flex;">
      <img src="{{ url('/logo-trolia') }}" alt="Trolia" class="site-logo">
    </a>
    <nav class="site-nav">
      <a href="https://panduan.trolia.coglinetech.com">Beranda</a>
      <a href="https://panduan.trolia.coglinetech.com/#mulai">Panduan Customer</a>
      <a href="https://panduan.trolia.coglinetech.com/privacy-policy.html">Privasi &amp; Keamanan</a>
      <a href="#metode-aplikasi" style="color:var(--green);font-weight:700;">Hapus Akun</a>
      <a href="https://panduan.trolia.coglinetech.com/#bantuan">Bantuan</a>
    </nav>
  </div>
</div>

<header class="hero">
  <div class="wrap">
    <span class="eyebrow"><span class="dot"></span> Panduan Resmi Trolia &bull; Hak Privasi Data</span>
    <h1>Hapus akun gampang,<br><span>langkah demi langkah.</span></h1>
    <p class="lede">Semua yang perlu kamu tahu tentang hak privasi dan cara menghapus akun Trolia kamu secara mandiri, transparan, dan aman sesuai standar Google Play Data Safety.</p>
    <div class="hero-ctas">
      <a href="#metode-aplikasi" class="btn btn-primary">Hapus via Aplikasi &rarr;</a>
      <a href="#metode-email" class="btn btn-ghost">Permohonan via Email</a>
    </div>
  </div>
</header>

<main>
  <!-- METODE 1: APLIKASI -->
  <section id="metode-aplikasi">
    <div class="wrap">
      <div class="sec-head">
        <span class="sec-num">01 — METODE APLIKASI MOBILE</span>
        <h2>Hapus mandiri dari aplikasi Trolia (Instan)</h2>
        <p>Bila kamu masih memiliki aplikasi Trolia di ponsel, kamu dapat menghapus seluruh akun secara langsung hanya dalam hitungan detik.</p>
      </div>

      <ol class="steps">
        <li>
          <span class="step-dot">1</span>
          <div class="step-body">
            <h4>Buka aplikasi Trolia</h4>
            <p>Buka aplikasi Trolia di perangkat Android/iOS kamu dan pastikan kamu dalam keadaan masuk (login).</p>
          </div>
        </li>
        <li>
          <span class="step-dot">2</span>
          <div class="step-body">
            <h4>Buka tab menu Akun / Profil</h4>
            <p>Ketuk tab menu <strong>Akun</strong> di bilah navigasi bawah layar.</p>
          </div>
        </li>
        <li>
          <span class="step-dot">3</span>
          <div class="step-body">
            <h4>Pilih tombol "Hapus Akun"</h4>
            <p>Gulir ke baris paling bawah, lalu tekan tombol <strong>Hapus Akun</strong>.</p>
          </div>
        </li>
        <li>
          <span class="step-dot">4</span>
          <div class="step-body">
            <h4>Masukkan kata sandi untuk verifikasi</h4>
            <p>Ketik kata sandi akun Trolia kamu untuk memastikan keaslian permintaan dan keamanan data akunmu.</p>
          </div>
        </li>
        <li>
          <span class="step-dot">5</span>
          <div class="step-body">
            <h4>Konfirmasi penghapusan permanen</h4>
            <p>Tekan tombol <strong>Hapus Akun Saya</strong>. Akun dan seluruh data personal kamu akan langsung dihapus seketika dan kamu akan keluar dari aplikasi.</p>
          </div>
        </li>
      </ol>
    </div>
  </section>

  <!-- METODE 2: DUKUNGAN PELANGGAN -->
  <section id="metode-email" style="background:#fff;">
    <div class="wrap">
      <div class="sec-head">
        <span class="sec-num">02 — PERMOHONAN TANPA APLIKASI</span>
        <h2>Pengajuan hapus akun via Dukungan Pelanggan</h2>
        <p>Gunakan opsi ini jika aplikasi sudah dicopot (uninstall), perangkat hilang, atau kamu tidak dapat masuk ke akun.</p>
      </div>

      <div class="cards two tone-green">
        <div class="card">
          <div class="card-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          </div>
          <h4>Kirim Email Resmi</h4>
          <p>Kirim permohonan ke alamat email dukungan kami: <strong style="color:var(--green-deep);">coglinetech@gmail.com</strong> dengan subjek email <code>[Permohonan Hapus Akun Trolia]</code>.</p>
        </div>
        <div class="card">
          <div class="card-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
          </div>
          <h4>Sertakan Bukti Kepemilikan</h4>
          <p>Lampirkan nama lengkap, alamat email, dan nomor WhatsApp yang terdaftar pada akun Trolia. Tim operasional kami akan memproses penghapusan dalam waktu maksimal 3x24 jam kerja.</p>
        </div>
      </div>

      <div class="callout">
        <div class="ic">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2.4"><path d="M12 2 4 6v6c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-4Z"/></svg>
        </div>
        <p>Permintaan penghapusan melalui email akan melalui verifikasi kepemilikan untuk mencegah tindakan penghapusan tanpa izin oleh pihak lain.</p>
      </div>
    </div>
  </section>

  <!-- RINCIAN DATA -->
  <section id="rincian-data">
    <div class="wrap">
      <div class="sec-head">
        <span class="sec-num">03 — RINCIAN DATA &amp; RETENSI</span>
        <h2>Data yang dihapus &amp; pengecualian hukum</h2>
        <p>Transparansi penuh mengenai data apa saja yang kami bersihkan dan apa yang wajib kami simpan menurut undang-undang.</p>
      </div>

      <div class="cards two">
        <div class="card tone-green">
          <div class="card-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
          </div>
          <h4>Data yang Dihapus Permanen</h4>
          <ul>
            <li><strong>Profil &amp; Identitas:</strong> Nama lengkap, alamat email, nomor WhatsApp/telepon, dan foto profil.</li>
            <li><strong>Data Lokasi &amp; Alamat:</strong> Seluruh daftar alamat pengiriman tersimpan.</li>
            <li><strong>Kredensial Sesi:</strong> Kata sandi terenkripsi, seluruh token login (otomatis keluar di semua perangkat), dan riwayat kode OTP.</li>
          </ul>
        </div>

        <div class="card tone-amber">
          <div class="card-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          </div>
          <h4>Pengecualian Retensi (Hukum &amp; Pajak)</h4>
          <p>Sesuai dengan ketentuan peraturan perundang-undangan, pembukuan dagang, dan perpajakan di Republik Indonesia, <strong>riwayat invoice transaksi keuangan</strong> disimpan maksimal 5 (lima) tahun untuk keperluan audit hukum dan keuangan.</p>
          <p style="margin-top:10px;">Catatan transaksi tersebut disimpan dalam kondisi <strong>ter-anonimkan</strong> (dilepaskan dari identitas personal Anda).</p>
        </div>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <div class="foot-brand">
          <img src="{{ url('/logo-trolia') }}" alt="Trolia">
        </div>
        <p class="foot-desc">Aplikasi belanja kebutuhan sehari-hari dari Trolia — belanja mudah, harga hemat, bisa diantar atau diambil sendiri di toko.</p>
      </div>
      <div>
        <p class="foot-col-title">Menu</p>
        <ul class="foot-menu">
          <li><a href="https://panduan.trolia.coglinetech.com/#top">Beranda</a></li>
          <li><a href="https://panduan.trolia.coglinetech.com/#mulai">Panduan Customer</a></li>
          <li><a href="https://panduan.trolia.coglinetech.com/privacy-policy.html">Privasi &amp; Keamanan</a></li>
          <li><a href="{{ url('/delete-account') }}" class="active">Hapus Akun</a></li>
          <li><a href="https://panduan.trolia.coglinetech.com/#bantuan">Bantuan</a></li>
          <li><a href="https://wa.me/6281990608817?text=Halo%20Trolia%2C%20saya%20mau%20bertanya%20seputar%20aplikasi%20Trolia.%20Boleh%20dibantu%3F" target="_blank" rel="noopener">Hubungi Kami</a></li>
        </ul>
      </div>
      <div>
        <p class="foot-col-title">Didukung Oleh</p>
        <div class="foot-partners">
          <div class="foot-partner-chip"><span>COGLINE</span></div>
        </div>
      </div>
    </div>
    <div class="foot-bottom">
      <p class="foot-copy">&copy; {{ date('Y') }} Trolia. All Rights Reserved.</p>
    </div>
  </div>
</footer>

</body>
</html>
