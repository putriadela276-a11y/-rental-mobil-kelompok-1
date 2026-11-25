
<?php
include 'config/koneksi.php';

$mobil = mysqli_query($conn, "
    SELECT * FROM mobil
    WHERE stok > 0
    ORDER BY id_mobil DESC
    LIMIT 6
");

$jumlah = mysqli_num_rows($mobil);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Rental Mobil | Kelompok 1</title>

<style>

* {
    box-sizing: border-box;
    scroll-behavior: smooth;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: #222;
    color: white;
    isolation: isolate;
}

/* Background tetap sama */

body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: url("bg-mobil.jpg") center / cover no-repeat;
    filter: blur(6px);
    transform: scale(1.1);
    z-index: -2;
}

body::after {
    content: "";
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: -1;
}

/* Navigasi */

nav {
    position: sticky;
    top: 0;
    z-index: 100;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 18px 6%;
    background: rgba(15,15,15,0.95);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid #555;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo {
    width: 45px;
    height: 45px;
    background: #e63946;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    flex-shrink: 0;
}

.brand h2 {
    margin: 0;
    font-size: 22px;
}

.brand small {
    display: block;
    margin-top: 5px;
    color: #ccc;
    font-size: 12px;
}

.menu {
    display: flex;
    align-items: center;
    gap: 20px;
}

.menu a {
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
}

.menu a:hover {
    color: #ffb3b9;
}

.menu .login {
    background: #c1121f;
    padding: 13px 20px;
    border-radius: 9px;
}

.menu .login:hover {
    background: #a50f1b;
    color: white;
}

.menu-toggle {
    display: none;
    background: transparent;
    color: white;
    border: 1px solid #777;
    border-radius: 8px;
    padding: 7px 12px;
    font-size: 24px;
    cursor: pointer;
}

/* Hero */

.hero {
    min-height: 480px;
    display: flex;
    align-items: center;
    padding: 70px 8%;
    scroll-margin-top: 100px;
}

.hero-content {
    max-width: 750px;
    padding: 40px;
    background: rgba(20,20,20,0.78);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.2);
    border-left: 5px solid #e63946;
    border-radius: 18px;
}

.label,
.section-label {
    color: #ffb3b9;
    font-size: 12px;
    font-weight: bold;
    letter-spacing: 2px;
}

.hero h1 {
    font-size: 48px;
    line-height: 1.2;
    margin: 20px 0;
}

.hero h1 span {
    color: #ffb3b9;
}

.hero p {
    color: #ddd;
    line-height: 1.8;
    font-size: 16px;
}

.hero-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 30px;
}

/* Tombol */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 13px 22px;
    border-radius: 9px;
    border: none;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    color: white;
    cursor: pointer;
    text-align: center;
}

.btn-primary {
    background: #c1121f;
}

.btn-primary:hover {
    background: #a50f1b;
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid #777;
}

.btn-secondary:hover {
    background: rgba(255,255,255,0.2);
}

a:focus-visible,
button:focus-visible {
    outline: 3px solid white;
    outline-offset: 3px;
}

/* Bagian konten */

.container {
    max-width: 1300px;
    margin: auto;
    padding: 45px 25px;
    scroll-margin-top: 100px;
}

.section-header {
    text-align: center;
    margin-bottom: 30px;
}

.section-header h2 {
    font-size: 32px;
    margin: 15px 0;
}

.section-header p {
    color: #ddd;
    line-height: 1.7;
}

/* Keunggulan */

.keunggulan {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 25px;
}

.feature {
    padding: 30px;
    text-align: center;
    background: rgba(20,20,20,0.8);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 15px;
}

.feature-icon {
    font-size: 40px;
    margin-bottom: 20px;
}

.feature h3 {
    margin: 10px 0;
}

.feature p {
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

/* Daftar mobil */

.mobil-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 25px;
}

.mobil-card {
    min-width: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    background: rgba(20,20,20,0.85);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    transition: 0.2s;
}

.mobil-card:hover {
    transform: translateY(-4px);
    border-color: #e63946;
}

.mobil-image {
    height: 190px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 10px;
    background: linear-gradient(135deg,#383838,#171717);
    border-bottom: 1px solid #555;
    font-size: 75px;
}

.mobil-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.mobil-image small {
    color: #ccc;
    font-size: 12px;
}

.mobil-content {
    padding: 25px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.status {
    align-self: flex-start;
    padding: 8px 12px;
    background: rgba(34,197,94,0.15);
    border: 1px solid #22c55e;
    border-radius: 7px;
    color: #a7f3b8;
    font-size: 12px;
    font-weight: bold;
}

.mobil-content h3 {
    font-size: 23px;
    margin: 20px 0 15px;
    overflow-wrap: anywhere;
}

.stok {
    color: #ddd;
    font-size: 14px;
    margin-bottom: 20px;
}

.harga {
    color: #ffb3b9;
    font-size: 27px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.per-hari {
    color: #ccc;
    font-size: 13px;
    margin: 8px 0 25px;
}

.mobil-content .btn {
    width: 100%;
    margin-top: auto;
}

.lihat-semua {
    text-align: center;
    margin-top: 30px;
}

.kosong {
    grid-column: 1 / -1;
    padding: 40px;
    text-align: center;
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
    border-radius: 15px;
}

/* Cara sewa */

.cara-sewa {
    display: grid;
    grid-template-columns: repeat(5, minmax(0,1fr));
    gap: 20px;
}

.step {
    padding: 25px;
    background: rgba(20,20,20,0.8);
    border: 1px solid #555;
    border-radius: 14px;
    text-align: center;
}

.step-number {
    width: 45px;
    height: 45px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #c1121f;
    border-radius: 50%;
    font-size: 20px;
    font-weight: bold;
}

.step p {
    color: #ddd;
    font-size: 14px;
    line-height: 1.7;
}

/* Bagian cek pemesanan */

.cek-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 25px;
    padding: 35px;
    background: rgba(20,20,20,0.85);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
    border-left: 5px solid #e63946;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
}

.cek-content {
    flex: 1;
    min-width: 0;
}

.cek-icon {
    width: 75px;
    height: 75px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(230,57,70,0.15);
    border: 1px solid #e63946;
    border-radius: 16px;
    font-size: 35px;
    flex-shrink: 0;
}

.cek-content h2 {
    font-size: 28px;
    margin: 12px 0;
}

.cek-content p {
    color: #ddd;
    font-size: 15px;
    line-height: 1.8;
    margin-bottom: 0;
}

.cek-status {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.status-item {
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
}

.menunggu {
    background: rgba(245,158,11,0.15);
    color: #fde68a;
    border: 1px solid #f59e0b;
}

.disetujui {
    background: rgba(34,197,94,0.15);
    color: #86efac;
    border: 1px solid #22c55e;
}

.ditolak {
    background: rgba(239,68,68,0.15);
    color: #fca5a5;
    border: 1px solid #ef4444;
}

/* Tentang */

.tentang {
    padding: 35px;
    background: rgba(20,20,20,0.8);
    border: 1px solid #555;
    border-left: 5px solid #e63946;
    border-radius: 16px;
}

.tentang p {
    color: #ddd;
    line-height: 1.8;
}

/* Footer */

footer {
    margin-top: 30px;
    padding: 30px 20px;
    text-align: center;
    background: rgba(10,10,10,0.95);
    border-top: 1px solid #444;
}

footer h3 {
    margin-top: 0;
}

footer p {
    color: #ccc;
    font-size: 13px;
    line-height: 1.7;
}

.footer-menu {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 20px;
    margin: 25px 0;
}

.footer-menu a {
    color: #ddd;
    font-size: 14px;
    text-decoration: none;
}

.footer-menu a:hover {
    color: #ffb3b9;
}

/* Laptop kecil dan tablet */

@media (max-width: 1100px) {

    .menu-toggle {
        display: block;
    }

    .menu {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        padding: 20px;
        background: #171717;
        flex-direction: column;
        align-items: stretch;
        gap: 8px;
    }

    .menu.open {
        display: flex;
    }

    .menu a {
        padding: 13px;
    }

    .cara-sewa {
        grid-template-columns: repeat(3, minmax(0,1fr));
    }

}

@media (max-width: 900px) {

    .mobil-grid,
    .keunggulan,
    .cara-sewa {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }

    .hero h1 {
        font-size: 38px;
    }

    .cek-box .btn {
        width: 100%;
    }

}

/* Tampilan HP */

@media (max-width: 600px) {

    nav {
        padding: 15px;
    }

    .brand h2 {
        font-size: 19px;
    }

    .brand small {
        font-size: 11px;
    }

    .hero {
        padding: 30px 15px;
        min-height: auto;
    }

    .hero-content {
        padding: 25px 20px;
    }

    .hero h1 {
        font-size: 30px;
    }

    .hero-buttons .btn {
        width: 100%;
    }

    .container {
        padding: 30px 15px;
    }

    .section-header h2 {
        font-size: 26px;
    }

    .mobil-grid,
    .keunggulan,
    .cara-sewa {
        grid-template-columns: 1fr;
    }

    .mobil-image {
        height: 200px;
    }

    .tentang {
        padding: 25px 20px;
    }

    .cek-box {
        padding: 25px 20px;
        flex-direction: column;
        align-items: flex-start;
    }

    .cek-content h2 {
        font-size: 24px;
    }

    .cek-icon {
        width: 60px;
        height: 60px;
        font-size: 28px;
    }

    .cek-box .btn {
        width: 100%;
    }

    .footer-menu {
        gap: 15px;
    }

}

@media (prefers-reduced-motion: reduce) {

    * {
        scroll-behavior: auto !important;
        transition: none !important;
    }

    .mobil-card:hover {
        transform: none;
    }

}

</style>
</head>

<body>

<!-- Navigasi -->

<nav>

    <div class="brand">

        <div class="logo">🚘</div>

        <div>

            <h2>Rental Mobil</h2>

            <small>Rental Mobil Kelompok 1</small>

        </div>

    </div>

    <button type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Buka menu"
            aria-expanded="false"
            aria-controls="menu">

        ☰

    </button>

    <div class="menu" id="menu">

        <a href="#beranda">Beranda</a>

        <a href="katalog.php">Daftar Mobil</a>

        <a href="cek_pesanan.php">Cek Pemesanan</a>

        <a href="#cara-sewa">Cara Sewa</a>

        <a href="#tentang">Tentang Kami</a>

        <a href="login.php" class="login">

            Login Admin

        </a>

    </div>

</nav>

<!-- Beranda -->

<section class="hero" id="beranda">

    <div class="hero-content">

        <span class="label">

            SELAMAT DATANG DI RENTAL MOBIL

        </span>

        <h1>

            Solusi Rental Mobil

            <span>Mudah dan Praktis</span>

        </h1>

        <p>

            Temukan kendaraan yang sesuai dengan kebutuhan
            perjalanan Anda. Pilih mobil, lihat harga,
            dan ajukan pemesanan secara online.

        </p>

        <div class="hero-buttons">

            <a href="#daftar-mobil"
               class="btn btn-primary">

                Lihat Daftar Mobil

            </a>

            <a href="#cara-sewa"
               class="btn btn-secondary">

                Cara Sewa

            </a>

            <a href="cek_pesanan.php"
               class="btn btn-secondary">

                🔍 Cek Pemesanan

            </a>

        </div>

    </div>

</section>

<!-- Keunggulan -->

<section class="container">

    <div class="section-header">

        <div class="section-label">

            KEUNGGULAN KAMI

        </div>

        <h2>Mengapa Memilih Kami?</h2>

        <p>

            Kemudahan dalam mencari dan memesan kendaraan.

        </p>

    </div>

    <div class="keunggulan">

        <div class="feature">

            <div class="feature-icon">🚗</div>

            <h3>Pilihan Kendaraan</h3>

            <p>

                Pilih kendaraan sesuai kebutuhan
                dan ketersediaan stok.

            </p>

        </div>

        <div class="feature">

            <div class="feature-icon">💳</div>

            <h3>Harga Transparan</h3>

            <p>

                Informasi harga sewa per hari
                dapat dilihat langsung.

            </p>

        </div>

        <div class="feature">

            <div class="feature-icon">📋</div>

            <h3>Pemesanan Mudah</h3>

            <p>

                Ajukan pemesanan dan pantau statusnya
                secara online tanpa perlu membuat akun.

            </p>

        </div>

    </div>

</section>

<!-- Daftar mobil -->

<section class="container" id="daftar-mobil">

    <div class="section-header">

        <div class="section-label">

            PILIHAN KENDARAAN

        </div>

        <h2>Mobil Tersedia</h2>

        <p>

            Pilih mobil yang sesuai dengan kebutuhan Anda.

        </p>

    </div>

    <div class="mobil-grid">

        <?php if ($jumlah === 0): ?>

            <div class="kosong">

                <h2>🚘 Belum Ada Mobil Tersedia</h2>

                <p>

                    Silakan kembali lagi nanti.

                </p>

            </div>

        <?php endif; ?>

        <?php while ($row = mysqli_fetch_assoc($mobil)): ?>

            <?php

            $foto = $row['foto'] ?? '';

            $ada_foto = !empty($foto) &&
                preg_match(
                    '/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i',
                    $foto
                ) &&
                is_file(__DIR__ . '/gambar/' . $foto);

            ?>

            <div class="mobil-card">

                <div class="mobil-image">

                    <?php if ($ada_foto): ?>

                        <img
                            src="gambar/<?= htmlspecialchars(rawurlencode($foto)) ?>"
                            alt="<?= htmlspecialchars($row['merk'] . ' ' . $row['tipe']) ?>"
                            loading="lazy">

                    <?php else: ?>

                        🚘

                        <small>

                            Belum ada foto kendaraan

                        </small>

                    <?php endif; ?>

                </div>

                <div class="mobil-content">

                    <span class="status">

                        ● Tersedia

                    </span>

                    <h3>

                        <?= htmlspecialchars($row['merk']) ?>

                        <?= htmlspecialchars($row['tipe']) ?>

                    </h3>

                    <div class="stok">

                        Stok tersedia:

                        <?= (int) $row['stok'] ?> Unit

                    </div>

                    <div class="harga">

                        Rp <?= number_format(
                            $row['harga'], 0, ',', '.'
                        ) ?>

                    </div>

                    <div class="per-hari">

                        Harga sewa per hari

                    </div>

                    <a href="pesan.php?id=<?= (int) $row['id_mobil'] ?>"
                       class="btn btn-primary">

                        Pesan Sekarang

                    </a>

                </div>

            </div>

        <?php endwhile; ?>

    </div>

    <div class="lihat-semua">

        <a href="katalog.php" class="btn btn-primary">

            Lihat Semua Mobil →

        </a>

    </div>

</section>

<!-- Cara sewa -->

<section class="container" id="cara-sewa">

    <div class="section-header">

        <div class="section-label">

            PANDUAN PENYEWAAN

        </div>

        <h2>Cara Sewa Mobil</h2>

        <p>

            Ajukan pemesanan dengan lima langkah mudah.

        </p>

    </div>

    <div class="cara-sewa">

        <div class="step">

            <div class="step-number">1</div>

            <h3>Pilih Mobil</h3>

            <p>

                Pilih kendaraan yang tersedia
                pada katalog mobil.

            </p>

        </div>

        <div class="step">

            <div class="step-number">2</div>

            <h3>Isi Formulir</h3>

            <p>

                Lengkapi data pemesan dan
                tanggal penyewaan.

            </p>

        </div>

        <div class="step">

            <div class="step-number">3</div>

            <h3>Simpan Kode</h3>

            <p>

                Simpan kode pemesanan yang diperoleh
                setelah formulir berhasil dikirim.
                Jangan bagikan kode kepada orang lain.

            </p>

        </div>

        <div class="step">

            <div class="step-number">4</div>

            <h3>Cek Konfirmasi</h3>

            <p>

                Gunakan kode pemesanan untuk
                mengetahui hasil konfirmasi admin.

            </p>

        </div>

        <div class="step">

            <div class="step-number">5</div>

            <h3>Pengambilan Mobil</h3>

            <p>

                Pengambilan kendaraan dilakukan
                setelah persetujuan dan verifikasi
                persyaratan penyewaan.

            </p>

        </div>

    </div>

</section>

<!-- Cek status pemesanan -->

<section class="container" id="cek-pemesanan">

    <div class="cek-box">

        <div class="cek-icon">🔍</div>

        <div class="cek-content">

            <div class="section-label">

                LAYANAN PELANGGAN

            </div>

            <h2>Sudah Melakukan Pemesanan?</h2>

            <p>

                Pantau status pemesanan kendaraan Anda
                dengan menggunakan kode pemesanan yang
                telah diperoleh. Tidak perlu login
                atau membuat akun.

            </p>

            <div class="cek-status">

                <span class="status-item menunggu">

                    ⏳ Menunggu

                </span>

                <span class="status-item disetujui">

                    ✓ Disetujui

                </span>

                <span class="status-item ditolak">

                    ✕ Ditolak

                </span>

            </div>

        </div>

        <a href="cek_pesanan.php"
           class="btn btn-primary">

            Cek Status Pemesanan →

        </a>

    </div>

</section>

<!-- Tentang kami -->

<section class="container" id="tentang">

    <div class="tentang">

        <div class="section-label">

            TENTANG KAMI

        </div>

        <h2>Rental Mobil Kelompok 1</h2>

        <p>

            Rental Mobil Kelompok 1 merupakan sistem
            informasi penyewaan kendaraan berbasis website
            yang dikembangkan untuk mempermudah pengelolaan
            data mobil, pelanggan, transaksi, dan pemesanan.

        </p>

        <p>

            Melalui website ini, pelanggan dapat melihat
            informasi kendaraan, harga sewa, stok,
            mengajukan pemesanan secara online,
            serta memantau status pemesanan menggunakan
            kode pemesanan yang diberikan oleh sistem.

        </p>

    </div>

</section>

<!-- Footer -->

<footer>

    <h3>🚘 Rental Mobil Kelompok 1</h3>

    <p>Sistem Informasi Penyewaan Kendaraan</p>

    <div class="footer-menu">

        <a href="#beranda">Beranda</a>

        <a href="katalog.php">Daftar Mobil</a>

        <a href="cek_pesanan.php">Cek Pemesanan</a>

        <a href="#cara-sewa">Cara Sewa</a>

        <a href="#tentang">Tentang Kami</a>

        <a href="login.php">Login Admin</a>

    </div>

    <p>

        &copy; <?= date('Y') ?> Rental Mobil Kelompok 1.

    </p>

</footer>

<script>

const menuToggle = document.getElementById('menuToggle');
const menu = document.getElementById('menu');

menuToggle.addEventListener('click', function () {

    const terbuka = menu.classList.toggle('open');

    menuToggle.setAttribute('aria-expanded', terbuka);

    menuToggle.textContent = terbuka ? '✕' : '☰';

    menuToggle.setAttribute(
        'aria-label',
        terbuka ? 'Tutup menu' : 'Buka menu'
    );

});

menu.querySelectorAll('a').forEach(function (link) {

    link.addEventListener('click', function () {

        menu.classList.remove('open');

        menuToggle.setAttribute('aria-expanded', 'false');

        menuToggle.setAttribute('aria-label', 'Buka menu');

        menuToggle.textContent = '☰';

    });

});

</script>

</body>
</html>
