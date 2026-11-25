
<?php
require_once 'config/auth.php';
require_once 'config/csrf.php';
include 'config/koneksi.php';

/* Statistik mobil */

$mobil = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah FROM mobil"));

$stok = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(stok), 0) AS jumlah FROM mobil"));

/* Statistik pelanggan */

$pelanggan = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah FROM pelanggan"));

/* Statistik transaksi */

$transaksi = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah FROM transaksi"));

$disewa = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS jumlah FROM transaksi
     WHERE status = 'Disewa'"));

/* Statistik pemesanan pelanggan */

$pemesanan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN status = 'Menunggu'
            THEN 1 END) AS menunggu,
        COUNT(CASE WHEN status = 'Disetujui'
            THEN 1 END) AS disetujui,
        COUNT(CASE WHEN status = 'Ditolak'
            THEN 1 END) AS ditolak
    FROM pemesanan
"));

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Dashboard Rental Mobil</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: #222;
    color: white;
    display: flex;
    flex-direction: column;
    isolation: isolate;
}

/* Background mobil tetap sama */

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
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 20px 5%;
    background: rgba(15,15,15,0.85);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo {
    background: #e63946;
    width: 45px;
    height: 45px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
}

.brand h2 {
    margin: 0;
    font-size: 22px;
}

.brand small {
    display: block;
    color: #ddd;
    font-size: 12px;
    margin-top: 4px;
}

.menu {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.menu a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: white;
    text-decoration: none;
    padding: 13px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
    transition: 0.2s;
}

.menu a:hover,
.menu .aktif {
    background: #c1121f;
}

.menu-toggle {
    display: none;
    background: rgba(255,255,255,0.12);
    color: white;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 8px;
    width: 45px;
    height: 45px;
    font-size: 24px;
    cursor: pointer;
}

.menu form {
    margin: 0;
}

.notifikasi {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 4px 7px;
    background: #f59e0b;
    color: #222;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.logout {
    background: #c1121f;
    color: white;
    border: none;
    padding: 13px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.logout:hover {
    background: #a50f1b;
}

/* Konten utama */

.container {
    width: 100%;
    max-width: 1350px;
    margin: 0 auto;
    padding: 40px 30px;
    flex: 1;
}

/* Bagian selamat datang */

.welcome {
    padding: 40px;
    background: rgba(20,20,20,0.75);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.3);
    border-left: 5px solid #e63946;
    border-radius: 18px;
    margin-bottom: 35px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.25);
}

.welcome-label {
    color: #ffb3b9;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 15px;
}

.welcome h1 {
    font-size: clamp(25px, 4vw, 36px);
    margin: 0 0 15px;
    line-height: 1.3;
    color: white;
}

.welcome p {
    max-width: 750px;
    color: #f0f0f0;
    font-size: 16px;
    line-height: 1.8;
    margin-bottom: 25px;
}

.welcome-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

/* Pemberitahuan pemesanan */

.alert-pemesanan {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 24px;
    margin-bottom: 35px;
    background: rgba(35,28,15,0.92);
    border: 1px solid #f59e0b;
    border-left: 5px solid #f59e0b;
    border-radius: 14px;
}

.alert-pemesanan h3 {
    margin: 0 0 10px;
    color: #fde68a;
    font-size: 18px;
}

.alert-pemesanan p {
    margin: 0;
    color: #eee;
    font-size: 14px;
    line-height: 1.7;
}

/* Judul bagian */

.section-title {
    margin-bottom: 22px;
}

.section-title h2 {
    margin: 0 0 8px;
    font-size: 25px;
}

.section-title p {
    margin: 0;
    color: #eee;
    font-size: 14px;
    line-height: 1.5;
}

/* Kartu statistik */

.statistik {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 18px;
    margin-bottom: 40px;
}

.card {
    min-width: 0;
    padding: 25px 18px;
    text-align: center;
    background: rgba(20,20,20,0.78);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
    transition: 0.25s;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.card:hover {
    transform: translateY(-5px);
    border-color: #e63946;
}

.card-icon {
    width: 60px;
    height: 60px;
    background: rgba(230,57,70,0.18);
    border: 1px solid rgba(230,57,70,0.4);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin: 0 auto 20px;
}

.card h3 {
    font-size: 15px;
    line-height: 1.5;
    margin: 0;
    color: #f5f5f5;
}

.card .angka {
    font-size: clamp(28px,4vw,42px);
    font-weight: bold;
    margin: 15px 0 22px;
    color: white;
    overflow-wrap: anywhere;
    max-width: 100%;
}

.card-pemesanan {
    border-color: #f59e0b;
}

.card-pemesanan .card-icon {
    background: rgba(245,158,11,0.15);
    border-color: #f59e0b;
}

.card-pemesanan .angka {
    color: #fde68a;
}

/* Ringkasan pemesanan */

.pemesanan-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0,1fr));
    gap: 18px;
    margin-bottom: 40px;
}

.pemesanan-card {
    min-width: 0;
    padding: 24px;
    background: rgba(20,20,20,0.82);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
    border-left: 5px solid #e63946;
    border-radius: 14px;
}

.pemesanan-card h3 {
    font-size: 14px;
    margin: 0;
    line-height: 1.6;
    color: #eee;
}

.pemesanan-card .jumlah {
    font-size: 35px;
    font-weight: bold;
    margin: 15px 0 20px;
    overflow-wrap: anywhere;
}

.pemesanan-card.menunggu {
    border-left-color: #f59e0b;
}

.pemesanan-card.menunggu .jumlah {
    color: #fde68a;
}

.pemesanan-card.disetujui {
    border-left-color: #22c55e;
}

.pemesanan-card.disetujui .jumlah {
    color: #86efac;
}

.pemesanan-card.ditolak {
    border-left-color: #ef4444;
}

.pemesanan-card.ditolak .jumlah {
    color: #fca5a5;
}

.pemesanan-card .btn {
    width: 100%;
}

/* Menu pengelolaan */

.menu-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 18px;
    margin-bottom: 20px;
}

.menu-card {
    display: flex;
    align-items: center;
    gap: 18px;
    min-width: 0;
    padding: 24px;
    background: rgba(20,20,20,0.82);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 15px;
    color: white;
    text-decoration: none;
    transition: 0.2s;
}

.menu-card:hover {
    border-color: #e63946;
    background: rgba(35,20,20,0.92);
    transform: translateY(-3px);
}

.menu-icon {
    flex-shrink: 0;
    width: 55px;
    height: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(230,57,70,0.15);
    border: 1px solid rgba(230,57,70,0.4);
    border-radius: 12px;
    font-size: 25px;
}

.menu-info {
    flex: 1;
    min-width: 0;
}

.menu-info h3 {
    margin: 0 0 8px;
    font-size: 17px;
}

.menu-info p {
    margin: 0;
    font-size: 13px;
    color: #ddd;
    line-height: 1.6;
}

.panah {
    color: #ffb3b9;
    font-size: 22px;
}

/* Tombol */

.btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 44px;
    padding: 12px 18px;
    border-radius: 9px;
    background: #c1121f;
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    text-align: center;
    transition: 0.2s;
}

.btn:hover {
    background: #a50f1b;
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid #888;
}

.btn-secondary:hover {
    background: rgba(255,255,255,0.2);
}

.btn-warning {
    background: #f59e0b;
    color: #222;
}

.btn-warning:hover {
    background: #d97706;
}

.btn-success {
    background: #15803d;
}

.btn-success:hover {
    background: #166534;
}

.card .btn {
    width: 100%;
    margin-top: auto;
}

a:focus-visible,
button:focus-visible {
    outline: 3px solid white;
    outline-offset: 3px;
}

/* Footer */

footer {
    text-align: center;
    padding: 25px 15px;
    color: #eee;
    font-size: 13px;
    line-height: 1.6;
    background: rgba(0,0,0,0.5);
}

/* Laptop kecil dan tablet */

@media screen and (max-width: 1100px) {

    nav {
        padding: 18px 25px;
    }

    .menu a {
        padding: 12px;
    }

    .pemesanan-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }

}

/* Tampilan HP */

@media screen and (max-width: 850px) {

    nav {
        padding: 15px 20px;
        gap: 15px;
    }

    .brand h2 {
        font-size: 20px;
    }

    .menu-toggle {
        display: block;
    }

    .menu {
        display: none;
        flex-direction: column;
        align-items: stretch;
        width: 100%;
        gap: 8px;
        padding-top: 10px;
        border-top: 1px solid rgba(255,255,255,0.2);
    }

    .menu.show {
        display: flex;
    }

    .menu a {
        padding: 15px;
        background: rgba(255,255,255,0.08);
    }

    .menu .aktif {
        background: #c1121f;
    }

    .logout {
        width: 100%;
        padding: 15px;
    }

    .container {
        padding: 25px 18px;
    }

    .welcome {
        padding: 25px 20px;
        margin-bottom: 28px;
    }

    .welcome h1 {
        font-size: 27px;
    }

    .welcome p {
        font-size: 14px;
        line-height: 1.7;
    }

    .welcome-buttons {
        flex-direction: column;
    }

    .welcome-buttons .btn {
        width: 100%;
    }

    .section-title h2 {
        font-size: 22px;
    }

    .statistik {
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 12px;
    }

    .card {
        padding: 20px 12px;
        border-radius: 14px;
    }

    .card-icon {
        width: 48px;
        height: 48px;
        font-size: 23px;
        margin-bottom: 15px;
    }

    .card h3 {
        font-size: 13px;
    }

    .card .angka {
        font-size: 32px;
        margin: 12px 0 18px;
    }

    .card .btn {
        padding: 10px 8px;
        font-size: 12px;
    }

    .pemesanan-grid {
        gap: 12px;
    }

    .pemesanan-card {
        padding: 18px 12px;
    }

    .pemesanan-card h3 {
        font-size: 13px;
    }

    .pemesanan-card .jumlah {
        font-size: 28px;
    }

    .pemesanan-card .btn {
        padding: 10px 8px;
        font-size: 12px;
    }

    .menu-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .menu-card {
        padding: 18px;
        gap: 12px;
    }

    .menu-info h3 {
        font-size: 15px;
    }

    .menu-icon {
        width: 45px;
        height: 45px;
        font-size: 22px;
    }

    .alert-pemesanan .btn {
        width: 100%;
    }

}

/* HP layar sangat kecil */

@media screen and (max-width: 340px) {

    .statistik,
    .pemesanan-grid {
        grid-template-columns: 1fr;
    }

    .brand h2 {
        font-size: 17px;
    }

    .welcome h1 {
        font-size: 23px;
    }

}

@media (prefers-reduced-motion: reduce) {

    * {
        transition: none !important;
    }

    .card:hover,
    .menu-card:hover {
        transform: none;
    }

}

</style>
</head>

<body>

<!-- Navigasi utama -->

<nav>

    <div class="brand">

        <div class="logo" aria-hidden="true">🚘</div>

        <div>
            <h2>Rental Mobil</h2>
            <small>Sistem Informasi Rental</small>
        </div>

    </div>

    <button type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Buka menu navigasi"
            aria-controls="menu"
            aria-expanded="false">

        ☰

    </button>

    <div class="menu" id="menu">

        <a href="index.php"
           class="aktif"
           aria-current="page">

            Dashboard

        </a>

        <a href="mobil/index.php">
            Data Mobil
        </a>

        <a href="pelanggan/index.php">
            Pelanggan
        </a>

        <a href="transaksi/index.php">
            Transaksi
        </a>

        <a href="pemesanan/index.php">

            Pemesanan

            <?php if ($pemesanan['menunggu'] > 0): ?>

                <span class="notifikasi">

                    <?= (int) $pemesanan['menunggu'] ?>

                </span>

            <?php endif; ?>

        </a>

        <a href="beranda.php"
           target="_blank"
           rel="noopener noreferrer">

            Website Pelanggan

        </a>

        <form action="logout.php"
              method="POST"
              onsubmit="return confirm('Yakin ingin logout?')">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <button type="submit" class="logout">

                Logout

            </button>

        </form>

    </div>

</nav>

<main class="container">

    <!-- Selamat datang -->

    <div class="welcome">

        <div class="welcome-label">

            DASHBOARD ADMIN

        </div>

        <h1>Selamat Datang di Rental Mobil</h1>

        <p>

            Kelola data mobil, pelanggan, pemesanan,
            transaksi penyewaan, dan pengembalian mobil
            dalam satu sistem yang mudah, praktis,
            dan terorganisir.

        </p>

        <div class="welcome-buttons">

            <a href="transaksi/tambah.php" class="btn">

                + Buat Transaksi Baru

            </a>

            <a href="pemesanan/index.php"
               class="btn btn-secondary">

                📋 Kelola Pemesanan

            </a>

            <a href="beranda.php"
               class="btn btn-secondary"
               target="_blank"
               rel="noopener noreferrer">

                🌐 Website Pelanggan

            </a>

        </div>

    </div>

    <!-- Notifikasi pemesanan baru -->

    <?php if ($pemesanan['menunggu'] > 0): ?>

        <div class="alert-pemesanan">

            <div>

                <h3>🔔 Pemesanan Menunggu Konfirmasi</h3>

                <p>

                    Terdapat
                    <strong>
                        <?= (int) $pemesanan['menunggu'] ?>
                        pemesanan
                    </strong>
                    yang perlu diperiksa oleh admin.

                </p>

            </div>

            <a href="pemesanan/index.php?status=Menunggu"
               class="btn btn-warning">

                Periksa Pemesanan →

            </a>

        </div>

    <?php endif; ?>

    <!-- Ringkasan data utama -->

    <div class="section-title">

        <h2>Ringkasan Data</h2>

        <p>

            Informasi dan statistik rental mobil terkini.

        </p>

    </div>

    <div class="statistik">

        <div class="card">

            <div class="card-icon" aria-hidden="true">🚗</div>

            <h3>Jenis Mobil</h3>

            <div class="angka">

                <?= (int) $mobil['jumlah'] ?>

            </div>

            <a href="mobil/index.php" class="btn">

                Lihat Data

            </a>

        </div>

        <div class="card">

            <div class="card-icon" aria-hidden="true">🔑</div>

            <h3>Stok Tersedia</h3>

            <div class="angka">

                <?= (int) $stok['jumlah'] ?>

            </div>

            <a href="mobil/index.php" class="btn">

                Lihat Stok

            </a>

        </div>

        <div class="card">

            <div class="card-icon" aria-hidden="true">👥</div>

            <h3>Jumlah Pelanggan</h3>

            <div class="angka">

                <?= (int) $pelanggan['jumlah'] ?>

            </div>

            <a href="pelanggan/index.php" class="btn">

                Lihat Data

            </a>

        </div>

        <div class="card">

            <div class="card-icon" aria-hidden="true">📋</div>

            <h3>Total Transaksi</h3>

            <div class="angka">

                <?= (int) $transaksi['jumlah'] ?>

            </div>

            <a href="transaksi/index.php" class="btn">

                Lihat Data

            </a>

        </div>

        <div class="card">

            <div class="card-icon" aria-hidden="true">🕒</div>

            <h3>Sedang Disewa</h3>

            <div class="angka">

                <?= (int) $disewa['jumlah'] ?>

            </div>

            <a href="transaksi/index.php" class="btn">

                Lihat Data

            </a>

        </div>

        <div class="card card-pemesanan">

            <div class="card-icon" aria-hidden="true">📩</div>

            <h3>Pemesanan Menunggu</h3>

            <div class="angka">

                <?= (int) $pemesanan['menunggu'] ?>

            </div>

            <a href="pemesanan/index.php?status=Menunggu"
               class="btn btn-warning">

                Periksa Pemesanan

            </a>

        </div>

    </div>

    <!-- Ringkasan pemesanan -->

    <div class="section-title">

        <h2>Ringkasan Pemesanan Pelanggan</h2>

        <p>

            Pantau seluruh pengajuan pemesanan
            yang masuk melalui website pelanggan.

        </p>

    </div>

    <div class="pemesanan-grid">

        <div class="pemesanan-card">

            <h3>📋 Total Pemesanan</h3>

            <div class="jumlah">

                <?= (int) $pemesanan['total'] ?>

            </div>

            <a href="pemesanan/index.php" class="btn">

                Lihat Semua

            </a>

        </div>

        <div class="pemesanan-card menunggu">

            <h3>⏳ Menunggu</h3>

            <div class="jumlah">

                <?= (int) $pemesanan['menunggu'] ?>

            </div>

            <a href="pemesanan/index.php?status=Menunggu"
               class="btn btn-warning">

                Lihat Data

            </a>

        </div>

        <div class="pemesanan-card disetujui">

            <h3>✓ Disetujui</h3>

            <div class="jumlah">

                <?= (int) $pemesanan['disetujui'] ?>

            </div>

            <a href="pemesanan/index.php?status=Disetujui"
               class="btn btn-success">

                Lihat Data

            </a>

        </div>

        <div class="pemesanan-card ditolak">

            <h3>✕ Ditolak</h3>

            <div class="jumlah">

                <?= (int) $pemesanan['ditolak'] ?>

            </div>

            <a href="pemesanan/index.php?status=Ditolak"
               class="btn">

                Lihat Data

            </a>

        </div>

    </div>

    <!-- Menu pengelolaan -->

    <div class="section-title">

        <h2>Menu Pengelolaan</h2>

        <p>

            Akses seluruh fitur sistem rental mobil
            melalui menu berikut.

        </p>

    </div>

    <div class="menu-grid">

        <a href="mobil/index.php" class="menu-card">

            <div class="menu-icon">🚗</div>

            <div class="menu-info">

                <h3>Data Mobil</h3>

                <p>

                    Kelola kendaraan, harga sewa,
                    stok, dan foto mobil.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

        <a href="pelanggan/index.php" class="menu-card">

            <div class="menu-icon">👥</div>

            <div class="menu-info">

                <h3>Data Pelanggan</h3>

                <p>

                    Tambah, edit, dan kelola
                    informasi pelanggan rental.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

        <a href="transaksi/index.php" class="menu-card">

            <div class="menu-icon">📋</div>

            <div class="menu-info">

                <h3>Data Transaksi</h3>

                <p>

                    Kelola transaksi penyewaan
                    dan pengembalian kendaraan.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

        <a href="pemesanan/index.php" class="menu-card">

            <div class="menu-icon">📩</div>

            <div class="menu-info">

                <h3>Data Pemesanan Pelanggan</h3>

                <p>

                    Periksa, setujui, atau tolak
                    pengajuan pemesanan pelanggan.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

        <a href="beranda.php"
           class="menu-card"
           target="_blank"
           rel="noopener noreferrer">

            <div class="menu-icon">🌐</div>

            <div class="menu-info">

                <h3>Website Pelanggan</h3>

                <p>

                    Lihat halaman utama website
                    yang dapat diakses pelanggan.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

        <a href="katalog.php"
           class="menu-card"
           target="_blank"
           rel="noopener noreferrer">

            <div class="menu-icon">🚘</div>

            <div class="menu-info">

                <h3>Katalog Kendaraan</h3>

                <p>

                    Lihat daftar mobil dan harga
                    yang ditampilkan kepada pelanggan.

                </p>

            </div>

            <div class="panah">›</div>

        </a>

    </div>

</main>

<footer>

    &copy; <?= date('Y') ?>

    Sistem Informasi Rental Mobil | Kelompok 1

</footer>

<script>

const menuToggle = document.getElementById("menuToggle");
const menu = document.getElementById("menu");

menuToggle.addEventListener("click", function () {

    const terbuka = menu.classList.toggle("show");

    menuToggle.textContent = terbuka ? "✕" : "☰";

    menuToggle.setAttribute("aria-expanded", terbuka);

    menuToggle.setAttribute(
        "aria-label",
        terbuka
            ? "Tutup menu navigasi"
            : "Buka menu navigasi"
    );

});

</script>

</body>
</html>
