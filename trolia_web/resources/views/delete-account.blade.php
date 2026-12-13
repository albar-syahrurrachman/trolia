<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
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
  html{scroll-behavior:smooth;scroll-padding-top:calc(var(--site-header-height,76px) + 10px);}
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
  .site-header{
    position:fixed;top:0;left:0;right:0;z-index:1000;
    border-bottom:1px solid var(--line);
    background:rgba(255,255,255,0.78);
    -webkit-backdrop-filter:blur(14px);
    backdrop-filter:blur(14px);
  }
  .site-header-inner{
    max-width:var(--wrap-max);margin:0 auto;padding:4px 40px;
    display:flex;align-items:center;justify-content:space-between;gap:20px;
    flex-wrap:wrap;
  }
  .site-logo{height:66px;width:auto;display:block;}
  .site-header-spacer{height:var(--site-header-height,76px);}
  .site-nav{display:flex;align-items:center;gap:28px;flex-wrap:wrap;}
  .site-nav a{
    font-size:14px;font-weight:600;color:var(--ink-soft);
    text-decoration:none;transition:.15s;
  }
  .site-nav a:hover{color:var(--green-dark);}
  .site-menu-toggle{
    display:none;align-items:center;justify-content:center;width:42px;height:42px;
    border:1px solid var(--line);border-radius:12px;background:#fff;color:var(--green-deep);
    cursor:pointer;
  }
  .site-menu-toggle svg{width:20px;height:20px;}
  .site-menu-toggle:focus-visible{outline:2px solid var(--green);outline-offset:3px;}

  @media(max-width:860px){
    .site-header-inner{position:relative;flex-wrap:nowrap;padding:7px 18px;gap:12px;}
    .site-logo{height:52px;}
    .site-menu-toggle{display:inline-flex;margin-left:auto;flex:none;}
    .site-nav{
      position:absolute;top:100%;left:0;right:0;display:none;flex-direction:column;align-items:stretch;
      gap:2px;padding:8px 18px 14px;border-bottom:1px solid var(--line);
      background:rgba(255,255,255,.96);box-shadow:0 12px 20px rgba(18,64,26,.08);
    }
    .site-header.is-menu-open .site-nav{display:flex;}
    .site-nav a{padding:12px 10px;border-radius:10px;font-size:14px;}
  }
  @media(max-width:640px){
    .wrap{padding:0 18px;}
  }
  @media(max-width:360px){
    .site-header-inner{padding-right:12px;padding-left:12px;}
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
  section{padding:48px 0;border-top:1px solid var(--line);scroll-margin-top:calc(var(--site-header-height,76px) + 12px);}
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
  footer{background:#0F1A14;color:#B9C4BD;padding:52px 0 0;margin-top:0;border-top:none;}
  .foot-grid{display:grid;grid-template-columns:1.25fr 1fr 1.35fr .72fr .72fr;gap:22px;padding-bottom:36px;}
  @media(max-width:1100px){.foot-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:32px;}}
  @media(max-width:640px){.foot-grid{grid-template-columns:1fr;gap:28px;}}
  .foot-brand{display:flex;align-items:center;gap:9px;margin-bottom:12px;}
  .foot-brand img{height:34px;width:auto;}
  footer .foot-desc{font-size:13px;color:#9AA79F;line-height:1.7;max-width:280px;margin:0;}
  .foot-highlights{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px;}
  .foot-highlight{display:inline-flex;align-items:center;gap:6px;padding:7px 9px;border:1px solid rgba(255,255,255,.1);border-radius:999px;background:rgba(255,255,255,.04);color:#D8E3DB;font-size:10.5px;font-weight:600;white-space:nowrap;}
  .foot-highlight svg{width:13px;height:13px;flex:none;color:#80D879;}
  .foot-socials{display:flex;align-items:center;gap:9px;margin-top:18px;}
  .foot-social-icon{width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,.1);border-radius:11px;background:rgba(255,255,255,.04);color:#9AA79F;}
  .foot-social-icon svg{width:17px;height:17px;display:block;}
  a.foot-social-icon{color:#9AA79F;text-decoration:none;transition:color .16s ease,border-color .16s ease,background .16s ease;}
  a.foot-social-icon:hover{color:#8BE28A;border-color:rgba(139,226,138,.35);background:rgba(45,181,35,.1);}
  a.foot-social-icon[aria-label="WhatsApp Trolia"]{color:#25D366;}
  a.foot-social-icon:focus-visible{outline:2px solid #8BE28A;outline-offset:3px;}
  .foot-col-title{font-size:12px;font-weight:700;letter-spacing:.06em;color:#fff;margin:0 0 16px;text-transform:uppercase;}
  .foot-menu{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px;}
  .foot-menu a{font-size:13.5px;color:#B9C4BD;text-decoration:none;transition:.15s;}
  .foot-menu a:hover{color:#fff;}
  .foot-contact{display:flex;align-items:center;gap:10px;width:max-content;max-width:100%;margin-bottom:18px;color:#B9C4BD;font-size:13px;line-height:1.5;text-decoration:none;transition:color .15s ease;}
  .foot-contact:hover{color:#fff;}
  .foot-detail{display:flex;align-items:flex-start;gap:10px;margin-bottom:16px;color:#B9C4BD;font-size:12px;line-height:1.6;}
  .foot-contact-icon,.foot-detail-icon{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid rgba(255,255,255,.12);border-radius:10px;color:#A6C8AE;background:rgba(255,255,255,.045);}
  .foot-contact-icon{color:#25D366;background:rgba(37,211,102,.1);}
  .foot-contact-icon svg,.foot-detail-icon svg{width:17px;height:17px;}
  .foot-detail-copy{padding-top:1px;}
  .foot-detail-copy strong{color:#fff;font-weight:700;}
  .foot-store-link{display:flex;width:128px;height:40px;max-width:100%;align-items:center;justify-content:center;overflow:hidden;border-radius:10px;background:#000;transition:transform .18s ease,opacity .18s ease;}
  .foot-store-link:hover{transform:translateY(-2px);opacity:.9;}
  .foot-store-link img{display:block;width:100%;height:100%;object-fit:cover;object-position:center;}
  .foot-partners{display:flex;flex-wrap:wrap;gap:10px;}
  .foot-partner-chip{width:128px;height:40px;box-sizing:border-box;background:#fff;border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:8px 12px;display:flex;align-items:center;justify-content:center;}
  .foot-partner-chip img{max-width:100%;height:20px;width:auto;display:block;object-fit:contain;}
  .foot-bottom{border-top:1px solid rgba(255,255,255,.08);padding:18px 0;}
  .foot-copy{display:flex;align-items:center;gap:7px;font-size:12px;color:#7C8A81;margin:0;}
  .admin-entry{display:inline-flex;align-items:center;justify-content:center;color:inherit;opacity:.42;transition:opacity .18s ease;}
  .admin-entry:hover,.admin-entry:focus-visible{opacity:.9;}
  .admin-entry:focus-visible{outline:2px solid #7C8A81;outline-offset:3px;border-radius:3px;}
  .admin-entry svg{width:13px;height:13px;display:block;}
  @media(min-width:1440px){
    :root{--wrap-max:1280px;}
    .wrap{padding:0 60px;}
  }
</style>
</head>
<body>

<div class="site-header">
  <div class="site-header-inner">
    <a href="https://panduan.trolia.coglinetech.com" style="display:flex;">
      <img src="{{ url('/logo-trolia') }}" alt="Trolia" class="site-logo">
    </a>
    <button class="site-menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="site-navigation">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
    </button>
    <nav class="site-nav" id="site-navigation" aria-label="Navigasi utama">
      <a href="https://trolia.coglinetech.com/#tentang-aplikasi">Tentang Aplikasi</a>
      <a href="https://trolia.coglinetech.com/#fitur-unggulan">Fitur Unggulan</a>
      <a href="https://trolia.coglinetech.com/panduan/tutorial-aplikasi.html">Tutorial Aplikasi</a>
      <a href="https://trolia.coglinetech.com/panduan/privacy-policy.html">Privasi &amp; Keamanan</a>
      <a href="https://wa.me/6281122856500?text=Halo%20Trolia%2C%20saya%20mau%20bertanya%20seputar%20aplikasi%20Trolia.%20Boleh%20dibantu%3F" target="_blank" rel="noopener">Hubungi Kami</a>
    </nav>
  </div>
</div>

<div class="site-header-spacer" aria-hidden="true"></div>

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
        <div class="foot-brand"><img src="{{ url('/panduan/trolia_logo.png') }}" alt="Trolia"></div>
        <p class="foot-desc">Aplikasi belanja kebutuhan sehari-hari dari Trolia — belanja mudah, harga hemat, bisa diantar atau diambil sendiri di toko.</p>
        <div class="foot-highlights" aria-label="Keunggulan Trolia">
          <span class="foot-highlight"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path><circle cx="12" cy="12" r="10"></circle></svg>Belanja harian</span>
          <span class="foot-highlight"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v10H3z"></path><path d="M14 10h4l3 3v4h-7z"></path><circle cx="7.5" cy="19" r="1.5"></circle><circle cx="18" cy="19" r="1.5"></circle></svg>Antar / ambil di toko</span>
        </div>
        <div class="foot-socials" aria-label="Media sosial Trolia">
          <span class="foot-social-icon" role="img" aria-label="Facebook" title="Facebook"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.4 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.4V10H7.2v3H10v8h3.4Z"></path></svg></span>
          <span class="foot-social-icon" role="img" aria-label="Instagram" title="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.5" cy="6.8" r=".8" fill="currentColor" stroke="none"></circle></svg></span>
          <a class="foot-social-icon" href="https://wa.me/6281122856500?text=Halo%20Trolia%2C%20saya%20mau%20bertanya%20seputar%20aplikasi%20Trolia.%20Boleh%20dibantu%3F" target="_blank" rel="noopener" aria-label="WhatsApp Trolia" title="WhatsApp Trolia"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.198-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.372-.025-.521-.075-.149-.669-1.611-.916-2.206-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.064 2.875 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.999-3.648-.235-.374a9.86 9.86 0 0 1-1.511-5.26c.002-5.45 4.438-9.886 9.893-9.886 2.64.001 5.122 1.03 6.986 2.896a9.825 9.825 0 0 1 2.89 6.99c-.002 5.45-4.438 9.886-9.885 9.886m8.413-18.297A11.815 11.815 0 0 0 12.045 0C5.495 0 .16 5.335.157 11.887c0 2.096.547 4.142 1.588 5.946L.057 24l6.304-1.654a11.882 11.882 0 0 0 5.684 1.448h.005c6.55 0 11.886-5.335 11.889-11.886a11.82 11.82 0 0 0-3.475-8.42Z"></path></svg></a>
        </div>
      </div>
      <div>
        <p class="foot-col-title">Navigasi</p>
        <ul class="foot-menu">
          <li><a href="https://trolia.coglinetech.com/#tentang-aplikasi">Tentang Aplikasi</a></li>
          <li><a href="https://trolia.coglinetech.com/#fitur-unggulan">Fitur Unggulan</a></li>
          <li><a href="https://trolia.coglinetech.com/panduan/tutorial-aplikasi.html">Tutorial Aplikasi</a></li>
          <li><a href="https://trolia.coglinetech.com/panduan/privacy-policy.html">Privasi &amp; Keamanan</a></li>
          <li><a href="https://trolia.coglinetech.com/panduan/delete-account.html">Hapus Akun</a></li>
          <li><a href="https://wa.me/6281122856500?text=Halo%20Trolia%2C%20saya%20mau%20bertanya%20seputar%20aplikasi%20Trolia.%20Boleh%20dibantu%3F" target="_blank" rel="noopener">Hubungi Kami</a></li>
        </ul>
      </div>
      <div>
        <p class="foot-col-title">Kontak &amp; Operasional</p>
        <div class="foot-detail"><span class="foot-detail-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg></span><span class="foot-detail-copy">DUSUN SIMPAR, RT.064/RW.028,<br>Panjalu, Kec. Panjalu,<br>Kabupaten Ciamis, Jawa Barat 46264</span></div>
        <div class="foot-detail"><span class="foot-detail-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span><span class="foot-detail-copy">Buka Setiap Hari<br><strong>08.00 – 16.00 WIB</strong></span></div>
        <a class="foot-contact" href="https://wa.me/6281122856500?text=Halo%20Trolia%2C%20saya%20mau%20bertanya%20seputar%20aplikasi%20Trolia.%20Boleh%20dibantu%3F" target="_blank" rel="noopener"><span class="foot-contact-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.198-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.372-.025-.521-.075-.149-.669-1.611-.916-2.206-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.064 2.875 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.999-3.648-.235-.374a9.86 9.86 0 0 1-1.511-5.26c.002-5.45 4.438-9.886 9.893-9.886 2.64.001 5.122 1.03 6.986 2.896a9.825 9.825 0 0 1 2.89 6.99c-.002 5.45-4.438 9.886-9.885 9.886m8.413-18.297A11.815 11.815 0 0 0 12.045 0C5.495 0 .16 5.335.157 11.887c0 2.096.547 4.142 1.588 5.946L.057 24l6.304-1.654a11.882 11.882 0 0 0 5.684 1.448h.005c6.55 0 11.886-5.335 11.889-11.886a11.82 11.82 0 0 0-3.475-8.42Z"></path></svg></span><span>WhatsApp Trolia<br><strong>+62 811-2285-6500</strong></span></a>
      </div>
      <div>
        <p class="foot-col-title">Didukung Oleh</p>
        <div class="foot-partners"><div class="foot-partner-chip"><img src="{{ url('/panduan/logo-cogline.png') }}" alt="Cogline"></div></div>
      </div>
      <div>
        <p class="foot-col-title">Unduh Aplikasi</p>
        <a class="foot-store-link" href="https://play.google.com/store/apps/details?id=com.coglinetech.trolia" aria-label="Download Trolia di Google Play"><img src="{{ url('/panduan/PlayStore_Logo.png') }}" alt="Get it on Google Play"></a>
      </div>
    </div>
    <div class="foot-bottom">
      <p class="foot-copy">&copy; 2026 Trolia. All Rights Reserved.<a class="admin-entry" href="https://trolia.coglinetech.com/admin/login" aria-label="Login Admin" title="Login Admin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg></a></p>
    </div>
  </div>
</footer>

<script>
(function(){
  var header = document.querySelector('.site-header');
  if(!header) return;
  var toggle = header.querySelector('.site-menu-toggle');
  var nav = header.querySelector('.site-nav');
  var setMenuOpen = function(isOpen){
    header.classList.toggle('is-menu-open', isOpen);
    toggle.setAttribute('aria-expanded', String(isOpen));
    toggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
  };
  toggle.addEventListener('click', function(){
    setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
  });
  nav.addEventListener('click', function(event){
    if(event.target.closest('a')) setMenuOpen(false);
  });
  document.addEventListener('keydown', function(event){
    if(event.key === 'Escape') setMenuOpen(false);
  });
  var updateHeaderHeight = function(){
    document.documentElement.style.setProperty(
      '--site-header-height',
      Math.ceil(header.getBoundingClientRect().height) + 'px'
    );
  };
  updateHeaderHeight();
  if('ResizeObserver' in window){
    new ResizeObserver(updateHeaderHeight).observe(header);
  }else{
    window.addEventListener('resize', function(){
      if(window.innerWidth > 860) setMenuOpen(false);
      updateHeaderHeight();
    });
  }
  window.addEventListener('resize', function(){
    if(window.innerWidth > 860) setMenuOpen(false);
  });
})();
</script>

</body>
</html>
