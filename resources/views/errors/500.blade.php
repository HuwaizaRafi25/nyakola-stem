<!DOCTYPE html>
{{-- Halaman galat server. Sengaja berdiri sendiri: tidak memakai layout utama, basis data, atau sesi,
     supaya tetap tampil walau bagian lain aplikasi sedang bermasalah. --}}
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#123F30">
    <title>Ada yang rusak di pihak kami — NYAKOLA</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#FDF4E3;color:#123F30;
             font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;padding:2rem 1.25rem}
        main{max-width:34rem;text-align:center;display:flex;flex-direction:column;align-items:center;gap:1.1rem}
        .logo{height:2rem;width:auto}
        .ring{width:10rem;height:10rem;border-radius:999px;background:#E9F2DF;padding:1rem}
        .ring img{width:100%;height:100%;object-fit:contain}
        .code{font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#398B60;margin:0}
        h1{font-family:"Bricolage Grotesque",system-ui,sans-serif;font-weight:800;font-size:clamp(1.75rem,5vw,2.3rem);line-height:1.15;margin:0}
        p.t{margin:0;line-height:1.65;color:rgba(18,63,48,.78)}
        .row{display:flex;flex-wrap:wrap;gap:.75rem;justify-content:center;padding-top:.5rem}
        a{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:.75rem 1.5rem;border-radius:999px;font-weight:600;font-size:.9rem;text-decoration:none}
        a.main{background:#123F30;color:#FDF4E3}
        a.main:hover{background:#398B60}
        a.alt{color:#398B60}
        a.alt:hover{background:#E9F2DF}
        a:focus-visible{outline:3px solid #398B60;outline-offset:2px}
    </style>
</head>
<body>
<main>
    <img class="logo" src="/images/nyakola/logo_nyakola_full.webp" alt="NYAKOLA" draggable="false">
    <div class="ring"><img src="/images/nyakola/bara_surprised.webp" alt="" draggable="false"></div>
    <p class="code">Galat 500</p>
    <h1>Maaf, ada yang rusak di pihak kami</h1>
    <p class="t">Kemajuan belajarmu yang sudah tersimpan tetap aman. Coba lagi sebentar lagi. Kalau masih muncul, kabari mentor atau admin sekolahmu.</p>
    <div class="row">
        <a class="main" href="">Coba lagi</a>
        <a class="alt" href="/">Kembali ke beranda</a>
    </div>
</main>
</body>
</html>
