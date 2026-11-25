
<?php

require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

cek_csrf();

$id = filter_var(
    $_POST['id_pemesanan'] ?? 0,
    FILTER_VALIDATE_INT
);

$berhasil = false;
$pesan = '';
$transaksi_aktif = false;

try {

    /* Validasi ID pemesanan */

    if (!$id || $id < 1) {

        throw new RuntimeException(
            "ID pemesanan tidak valid."
        );

    }

    mysqli_begin_transaction($conn);

    $transaksi_aktif = true;

    /* Mengambil dan mengunci data pemesanan */

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM pemesanan
        WHERE id_pemesanan = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $pemesanan = mysqli_fetch_assoc($result);

    /* Memeriksa data pemesanan */

    if (!$pemesanan) {

        throw new RuntimeException(
            "Data pemesanan tidak ditemukan."
        );

    }

    /* Memeriksa status pemesanan */

    if (
        $pemesanan['status'] !== 'Menunggu' ||
        !empty($pemesanan['id_transaksi'])
    ) {

        throw new RuntimeException(
            "Pemesanan ini sudah diproses sebelumnya."
        );

    }

    /* Mengambil informasi mobil */

    $id_mobil = (int) $pemesanan['id_mobil'];

    $stmt = mysqli_prepare($conn, "
        SELECT merk, tipe
        FROM mobil
        WHERE id_mobil = ?
    ");

    mysqli_stmt_bind_param(
        $stmt, "i", $id_mobil
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $mobil = mysqli_fetch_assoc($result);

    if (!$mobil) {

        throw new RuntimeException(
            "Data mobil tidak ditemukan."
        );

    }

    /* Mengubah status menjadi Ditolak */

    $stmt = mysqli_prepare($conn, "
        UPDATE pemesanan
        SET status = 'Ditolak'
        WHERE id_pemesanan = ?
        AND status = 'Menunggu'
        AND id_transaksi IS NULL
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {

        throw new RuntimeException(
            "Status pemesanan gagal diperbarui."
        );

    }

    /* Menyimpan perubahan */

    mysqli_commit($conn);

    $transaksi_aktif = false;

    $berhasil = true;

    $pesan = "Pemesanan berhasil ditolak.
              Status pemesanan telah diperbarui
              tanpa mengubah stok kendaraan.";

} catch (Throwable $e) {

    if ($transaksi_aktif) {

        mysqli_rollback($conn);

    }

    if (get_class($e) === RuntimeException::class) {

        $pesan = $e->getMessage();

    } else {

        error_log($e->getMessage());

        $pesan = "Penolakan pemesanan gagal.
                  Silakan coba kembali.";

    }

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Penolakan Pemesanan | Rental Mobil</title>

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

/* Background */

body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: url("../bg-mobil.jpg") center / cover no-repeat;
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
    padding: 18px 6%;
    background: rgba(15,15,15,0.95);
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
    justify-content: center;
    align-items: center;
    font-size: 25px;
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

/* Konten utama */

.container {
    width: 100%;
    max-width: 750px;
    margin: auto;
    padding: 40px 20px;
    flex: 1;
}

.card {
    padding: 35px;
    background: rgba(20,20,20,0.85);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.3);
}

/* Ikon */

.icon {
    width: 85px;
    height: 85px;
    margin: 0 auto 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
}

.success {
    color: #86efac;
    background: rgba(34,197,94,0.15);
    border: 2px solid #22c55e;
}

.error {
    color: #fca5a5;
    background: rgba(239,68,68,0.15);
    border: 2px solid #ef4444;
}

h1 {
    text-align: center;
    font-size: 28px;
}

.deskripsi {
    text-align: center;
    color: #ddd;
    font-size: 15px;
    line-height: 1.8;
}

/* Informasi pemesanan */

.detail {
    padding: 22px;
    margin-top: 25px;
    background: rgba(255,255,255,0.06);
    border: 1px solid #555;
    border-radius: 12px;
}

.detail h3 {
    margin-top: 0;
}

.rincian {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 15px 0;
    border-bottom: 1px solid #444;
    font-size: 14px;
}

.rincian:last-child {
    border-bottom: none;
}

.rincian span {
    color: #ccc;
}

.rincian strong {
    overflow-wrap: anywhere;
    max-width: 100%;
}

.status {
    padding: 8px 12px;
    color: #fca5a5;
    background: rgba(239,68,68,0.15);
    border: 1px solid #ef4444;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
}

.info {
    margin-top: 20px;
    padding: 18px;
    background: rgba(255,255,255,0.06);
    border-left: 4px solid #e63946;
    border-radius: 8px;
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

/* Tombol */

.buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 14px 18px;
    border-radius: 9px;
    text-decoration: none;
    color: white;
    font-size: 14px;
    font-weight: bold;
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

/* Footer */

footer {
    text-align: center;
    padding: 25px;
    background: rgba(10,10,10,0.95);
    color: #ccc;
    font-size: 13px;
}

/* Tampilan HP */

@media (max-width: 600px) {

    .container {
        padding: 25px 15px;
    }

    .card {
        padding: 25px 18px;
    }

    h1 {
        font-size: 24px;
    }

    .buttons {
        flex-direction: column;
    }

}

</style>

</head>

<body>

<nav>

    <div class="brand">

        <div class="logo">🚘</div>

        <div>

            <h2>Rental Mobil</h2>

            <small>Dashboard Admin</small>

        </div>

    </div>

</nav>

<main class="container">

    <div class="card">

        <?php if ($berhasil): ?>

            <div class="icon success">✓</div>

            <h1>Pemesanan Berhasil Ditolak</h1>

            <p class="deskripsi">

                <?= htmlspecialchars($pesan) ?>

            </p>

            <div class="detail">

                <h3>Informasi Pemesanan</h3>

                <div class="rincian">

                    <span>Nomor Pemesanan</span>

                    <strong>

                        PSN-<?= str_pad(
                            $id,
                            5,
                            "0",
                            STR_PAD_LEFT
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Nama Pelanggan</span>

                    <strong>

                        <?= htmlspecialchars(
                            $pemesanan['nama']
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Mobil</span>

                    <strong>

                        <?= htmlspecialchars(
                            $mobil['merk'] . ' ' .
                            $mobil['tipe']
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Tanggal Sewa</span>

                    <strong>

                        <?= date(
                            'd-m-Y',
                            strtotime(
                                $pemesanan['tgl_sewa']
                            )
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Tanggal Kembali</span>

                    <strong>

                        <?= date(
                            'd-m-Y',
                            strtotime(
                                $pemesanan['tgl_kembali']
                            )
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Status Pemesanan</span>

                    <strong class="status">

                        ✕ Ditolak

                    </strong>

                </div>

                <div class="rincian">

                    <span>Stok Kendaraan</span>

                    <strong>Tidak Berubah</strong>

                </div>

            </div>

            <div class="info">

                Pemesanan yang ditolak tetap tersimpan
                sebagai riwayat pemesanan pelanggan.
                Tidak ada transaksi penyewaan baru
                yang dibuat.

            </div>

            <div class="buttons">

                <a href="index.php"
                   class="btn btn-primary">

                    Daftar Pemesanan

                </a>

                <a href="../index.php"
                   class="btn btn-secondary">

                    Dashboard Admin

                </a>

            </div>

        <?php else: ?>

            <div class="icon error">!</div>

            <h1>Penolakan Gagal</h1>

            <p class="deskripsi">

                <?= htmlspecialchars($pesan) ?>

            </p>

            <div class="buttons">

                <?php if ($id && $id > 0): ?>

                    <a href="detail.php?id=<?= (int) $id ?>"
                       class="btn btn-primary">

                        Kembali ke Detail

                    </a>

                <?php endif; ?>

                <a href="index.php"
                   class="btn btn-secondary">

                    Daftar Pemesanan

                </a>

            </div>

        <?php endif; ?>

    </div>

</main>

<footer>

    &copy; <?= date('Y') ?>

    Sistem Informasi Rental Mobil | Kelompok 1

</footer>

</body>
</html>
