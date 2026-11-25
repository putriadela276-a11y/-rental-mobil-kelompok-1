
<?php
include 'config/koneksi.php';

$keyword = isset($_GET['cari']) && is_string($_GET['cari'])
    ? trim($_GET['cari']) : '';

$filter = isset($_GET['filter']) && is_string($_GET['filter'])
    ? $_GET['filter'] : 'semua';

if (!in_array($filter, ['semua', 'tersedia', 'habis'], true)) {
    $filter = 'semua';
}

$sql = "SELECT * FROM mobil
        WHERE (merk LIKE ? OR tipe LIKE ?)";

if ($filter === 'tersedia') {
    $sql .= " AND stok > 0";
} elseif ($filter === 'habis') {
    $sql .= " AND stok <= 0";
}

$sql .= " ORDER BY stok DESC, merk ASC";

$pencarian = "%" . $keyword . "%";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt, "ss", $pencarian, $pencarian
);

mysqli_stmt_execute($stmt);

$mobil = mysqli_stmt_get_result($stmt);

$jumlah = mysqli_num_rows($mobil);

$ringkasan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN stok > 0 THEN 1 END) AS tersedia,
        COUNT(CASE WHEN stok <= 0 THEN 1 END) AS habis
    FROM mobil
"));
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Katalog Mobil | Rental Mobil</title>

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
    isolation: isolate;
    display: flex;
    flex-direction: column;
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
    border-bottom: 1px solid rgba(255,255,255,0.2);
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
    margin-top: 4px;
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

.menu a:hover,
.menu a.active {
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

/* Konten utama */

.container {
    width: 100%;
    max-width: 1300px;
    margin: auto;
    padding: 40px 25px;
    flex: 1;
}

.header {
    padding: 35px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.78);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.2);
    border-left: 5px solid #e63946;
    border-radius: 16px;
}

.label {
    color: #ffb3b9;
    font-size: 12px;
    font-weight: bold;
    letter-spacing: 2px;
}

.header h1 {
    font-size: 36px;
    margin: 15px 0;
}

.header p {
    color: #ddd;
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 0;
}

.header-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

/* Ringkasan katalog */

.stat-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    padding: 22px;
    background: rgba(20,20,20,0.8);
    border: 1px solid rgba(255,255,255,0.2);
    border-left: 4px solid #e63946;
    border-radius: 12px;
}

.stat-card.green {
    border-left-color: #22c55e;
}

.stat-card.orange {
    border-left-color: #f59e0b;
}

.stat-card span {
    color: #ddd;
    font-size: 13px;
}

.stat-card h2 {
    font-size: 30px;
    margin: 12px 0 0;
}

/* Pencarian dan filter */

.filter-card {
    padding: 25px;
    margin-bottom: 30px;
    background: rgba(20,20,20,0.8);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 14px;
}

.filter-card h3 {
    margin: 0 0 20px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto auto;
    align-items: end;
    gap: 15px;
}

.form-group {
    min-width: 0;
}

.form-group label {
    display: block;
    margin-bottom: 9px;
    font-size: 14px;
    font-weight: bold;
}

input, select {
    width: 100%;
    min-height: 48px;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 9px;
    background: #f8f8f8;
    color: #222;
    font-size: 16px;
}

input:focus,
select:focus {
    outline: 2px solid #e63946;
}

/* Tombol */

.btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 48px;
    padding: 12px 20px;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: bold;
    font-family: Arial, sans-serif;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
}

.btn-primary {
    background: #c1121f;
    color: white;
}

.btn-primary:hover {
    background: #a50f1b;
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.3);
    color: white;
}

.btn-secondary:hover {
    background: rgba(255,255,255,0.2);
}

a:focus-visible,
button:focus-visible {
    outline: 3px solid white;
    outline-offset: 3px;
}

/* Judul hasil */

.hasil {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.hasil h2 {
    margin: 0;
    font-size: 23px;
}

.hasil span {
    color: #ddd;
    font-size: 14px;
}

/* Kartu mobil */

.mobil-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 25px;
}

.mobil-card {
    min-width: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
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
    height: 210px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 12px;
    background: linear-gradient(135deg,#383838,#171717);
    border-bottom: 1px solid #555;
    font-size: 80px;
}

.mobil-image small {
    color: #ccc;
    font-size: 12px;
}

.mobil-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.mobil-content {
    padding: 24px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

/* Status stok */

.status {
    align-self: flex-start;
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
}

.tersedia {
    background: rgba(34,197,94,0.15);
    border: 1px solid rgba(34,197,94,0.5);
    color: #a7f3b8;
}

.habis {
    background: rgba(230,57,70,0.15);
    border: 1px solid rgba(230,57,70,0.5);
    color: #ffb3b9;
}

.mobil-content h3 {
    font-size: 23px;
    margin: 20px 0 15px;
    overflow-wrap: anywhere;
}

.informasi-mobil {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 20px;
}

.info-item {
    min-width: 0;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 9px;
    padding: 12px;
}

.info-item small {
    display: block;
    color: #ccc;
    font-size: 12px;
    margin-bottom: 8px;
}

.info-item strong {
    font-size: 14px;
    overflow-wrap: anywhere;
}

/* Harga mobil */

.harga-box {
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.15);
    margin-bottom: 20px;
}

.harga {
    font-size: 27px;
    font-weight: bold;
    color: #ffb3b9;
    overflow-wrap: anywhere;
}

.per-hari {
    font-size: 13px;
    color: #ccc;
    margin-top: 7px;
}

.mobil-content .btn {
    width: 100%;
    margin-top: auto;
}

.btn-disabled {
    background: #444;
    border: 1px solid #666;
    color: #ddd;
    cursor: not-allowed;
}

/* Data kosong */

.kosong {
    grid-column: 1 / -1;
    text-align: center;
    padding: 45px 20px;
    background: rgba(20,20,20,0.85);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 15px;
}

.kosong .icon {
    font-size: 50px;
}

.kosong p {
    color: #ddd;
    line-height: 1.7;
    margin-bottom: 25px;
}

/* Informasi penyewaan */

.catatan {
    padding: 20px;
    margin-top: 30px;
    background: rgba(20,20,20,0.8);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 12px;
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
    padding: 30px;
    margin-top: 25px;
    background: rgba(20,20,20,0.85);
    border: 1px solid rgba(255,255,255,0.25);
    border-left: 5px solid #e63946;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
}

.cek-icon {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(230,57,70,0.15);
    border: 1px solid #e63946;
    border-radius: 14px;
    font-size: 30px;
    flex-shrink: 0;
}

.cek-content {
    flex: 1;
    min-width: 0;
}

.cek-content h2 {
    margin: 12px 0;
    font-size: 25px;
}

.cek-content p {
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 0;
}

.cek-status {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
}

.status-item {
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
}

.menunggu {
    background: rgba(245,158,11,0.15);
    border: 1px solid #f59e0b;
    color: #fde68a;
}

.disetujui {
    background: rgba(34,197,94,0.15);
    border: 1px solid #22c55e;
    color: #86efac;
}

.ditolak {
    background: rgba(239,68,68,0.15);
    border: 1px solid #ef4444;
    color: #fca5a5;
}

/* Footer */

footer {
    padding: 30px 20px;
    text-align: center;
    background: rgba(10,10,10,0.95);
    border-top: 1px solid #444;
}

footer h3 {
    margin: 0 0 12px;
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
        border-radius: 8px;
    }

}

@media (max-width: 900px) {

    .mobil-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }

    .filter-form {
        grid-template-columns: repeat(2, minmax(0,1fr));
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

    .container {
        padding: 25px 15px;
    }

    .header {
        padding: 25px 20px;
    }

    .header h1 {
        font-size: 28px;
    }

    .header-buttons .btn {
        width: 100%;
    }

    .stat-grid {
        gap: 8px;
    }

    .stat-card {
        padding: 13px 10px;
    }

    .stat-card span {
        font-size: 11px;
    }

    .stat-card h2 {
        font-size: 23px;
    }

    .filter-card {
        padding: 20px;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .filter-form .btn {
        width: 100%;
    }

    .mobil-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .mobil-image {
        height: 200px;
    }

    .mobil-content {
        padding: 20px;
    }

    .hasil h2 {
        font-size: 20px;
    }

    .cek-box {
        padding: 25px 20px;
        flex-direction: column;
        align-items: flex-start;
    }

    .cek-content h2 {
        font-size: 23px;
    }

    .cek-box .btn {
        width: 100%;
    }

    .footer-menu {
        gap: 15px;
    }

}

@media (prefers-reduced-motion: reduce) {

    .mobil-card {
        transition: none;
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

        <a href="beranda.php">

            Beranda

        </a>

        <a href="katalog.php"
           class="active"
           aria-current="page">

            Daftar Mobil

        </a>

        <a href="cek_pesanan.php">

            Cek Pemesanan

        </a>

        <a href="beranda.php#cara-sewa">

            Cara Sewa

        </a>

        <a href="beranda.php#tentang">

            Tentang Kami

        </a>

        <a href="login.php" class="login">

            Login Admin

        </a>

    </div>

</nav>

<main class="container">

    <!-- Judul halaman -->

    <div class="header">

        <div class="label">

            KATALOG KENDARAAN

        </div>

        <h1>Daftar Mobil Rental</h1>

        <p>

            Temukan kendaraan yang sesuai dengan kebutuhan
            perjalanan Anda. Lihat harga dan ketersediaan
            mobil sebelum melakukan pemesanan.

        </p>

        <div class="header-buttons">

            <a href="#daftar-mobil"
               class="btn btn-primary">

                🚗 Pilih Kendaraan

            </a>

            <a href="cek_pesanan.php"
               class="btn btn-secondary">

                🔍 Cek Pemesanan

            </a>

        </div>

    </div>

    <!-- Ringkasan -->

    <div class="stat-grid">

        <div class="stat-card">

            <span>Total Jenis Mobil</span>

            <h2>

                <?= (int) $ringkasan['total'] ?>

            </h2>

        </div>

        <div class="stat-card green">

            <span>Jenis Tersedia</span>

            <h2>

                <?= (int) $ringkasan['tersedia'] ?>

            </h2>

        </div>

        <div class="stat-card orange">

            <span>Stok Habis</span>

            <h2>

                <?= (int) $ringkasan['habis'] ?>

            </h2>

        </div>

    </div>

    <!-- Pencarian dan filter -->

    <div class="filter-card"
         id="daftar-mobil"
         style="scroll-margin-top: 110px;">

        <h3>🔍 Cari Kendaraan</h3>

        <form method="GET"
              action="katalog.php"
              class="filter-form">

            <div class="form-group">

                <label for="cari">

                    Cari Merk atau Tipe

                </label>

                <input type="text"
                       id="cari"
                       name="cari"
                       maxlength="100"
                       placeholder="Contoh: Toyota atau Avanza"
                       value="<?= htmlspecialchars($keyword) ?>">

            </div>

            <div class="form-group">

                <label for="filter">

                    Ketersediaan

                </label>

                <select name="filter" id="filter">

                    <option value="semua"
                        <?= $filter === 'semua' ? 'selected' : '' ?>>

                        Semua Mobil

                    </option>

                    <option value="tersedia"
                        <?= $filter === 'tersedia' ? 'selected' : '' ?>>

                        Mobil Tersedia

                    </option>

                    <option value="habis"
                        <?= $filter === 'habis' ? 'selected' : '' ?>>

                        Stok Habis

                    </option>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-primary">

                Cari Mobil

            </button>

            <a href="katalog.php"
               class="btn btn-secondary">

                Reset

            </a>

        </form>

    </div>

    <!-- Hasil pencarian -->

    <div class="hasil">

        <h2>Pilihan Kendaraan</h2>

        <span>

            Menampilkan <?= $jumlah ?> jenis mobil

        </span>

    </div>

    <div class="mobil-grid">

        <?php if ($jumlah === 0): ?>

            <div class="kosong">

                <div class="icon">🚗</div>

                <h2>Mobil Tidak Ditemukan</h2>

                <p>

                    Tidak ada kendaraan yang sesuai
                    dengan pencarian Anda.
                    Silakan gunakan kata kunci lainnya.

                </p>

                <a href="katalog.php"
                   class="btn btn-primary">

                    Lihat Semua Mobil

                </a>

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

                <!-- Foto kendaraan -->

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

                    <?php if ($row['stok'] > 0): ?>

                        <span class="status tersedia">

                            ● Tersedia

                        </span>

                    <?php else: ?>

                        <span class="status habis">

                            ● Stok Habis

                        </span>

                    <?php endif; ?>

                    <h3>

                        <?= htmlspecialchars($row['merk']) ?>

                        <?= htmlspecialchars($row['tipe']) ?>

                    </h3>

                    <div class="informasi-mobil">

                        <div class="info-item">

                            <small>Merk</small>

                            <strong>

                                <?= htmlspecialchars($row['merk']) ?>

                            </strong>

                        </div>

                        <div class="info-item">

                            <small>Stok Tersedia</small>

                            <strong>

                                <?= (int) $row['stok'] ?> Unit

                            </strong>

                        </div>

                    </div>

                    <div class="harga-box">

                        <div class="harga">

                            Rp <?= number_format(
                                $row['harga'], 0, ',', '.'
                            ) ?>

                        </div>

                        <div class="per-hari">

                            Harga sewa per hari

                        </div>

                    </div>

                    <!-- Tombol pemesanan -->

                    <?php if ($row['stok'] > 0): ?>

                        <a href="pesan.php?id=<?= (int) $row['id_mobil'] ?>"
                           class="btn btn-primary">

                            Pesan Sekarang

                        </a>

                    <?php else: ?>

                        <button type="button"
                                class="btn btn-disabled"
                                disabled>

                            Mobil Tidak Tersedia

                        </button>

                    <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    </div>

    <!-- Informasi penyewaan -->

    <div class="catatan">

        <strong>ℹ️ Informasi Penyewaan</strong>

        <p>

            Harga yang ditampilkan merupakan harga sewa
            kendaraan per hari. Ketersediaan kendaraan
            dapat berubah sesuai transaksi rental.

            Setiap pemesanan memerlukan konfirmasi admin.
            Stok yang ditampilkan merupakan stok saat ini,
            bukan jaminan ketersediaan pada tanggal tertentu.

        </p>

        <p>

            Setelah mengajukan pemesanan, simpan kode
            pemesanan yang diberikan oleh sistem untuk
            mengetahui hasil konfirmasi admin.

        </p>

    </div>

    <!-- Cek status pemesanan -->

    <section class="cek-box">

        <div class="cek-icon">🔍</div>

        <div class="cek-content">

            <div class="label">

                LAYANAN PELANGGAN

            </div>

            <h2>Sudah Memesan Kendaraan?</h2>

            <p>

                Gunakan kode pemesanan Anda untuk
                mengetahui status konfirmasi penyewaan
                kendaraan tanpa perlu login.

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

    </section>

</main>

<!-- Footer -->

<footer>

    <h3>🚘 Rental Mobil Kelompok 1</h3>

    <p>Sistem Informasi Penyewaan Kendaraan</p>

    <div class="footer-menu">

        <a href="beranda.php">Beranda</a>

        <a href="katalog.php">Daftar Mobil</a>

        <a href="cek_pesanan.php">Cek Pemesanan</a>

        <a href="beranda.php#cara-sewa">Cara Sewa</a>

        <a href="beranda.php#tentang">Tentang Kami</a>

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

    menuToggle.setAttribute(
        'aria-expanded', terbuka
    );

    menuToggle.textContent = terbuka ? '✕' : '☰';

    menuToggle.setAttribute(
        'aria-label',
        terbuka ? 'Tutup menu' : 'Buka menu'
    );

});

menu.querySelectorAll('a').forEach(function (link) {

    link.addEventListener('click', function () {

        menu.classList.remove('open');

        menuToggle.setAttribute(
            'aria-expanded', 'false'
        );

        menuToggle.setAttribute(
            'aria-label', 'Buka menu'
        );

        menuToggle.textContent = '☰';

    });

});

</script>

</body>
</html>
