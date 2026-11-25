
<?php

require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Keamanan CSRF */

cek_csrf();

/* Memeriksa verifikasi pelanggan */

if (($_POST['verifikasi'] ?? '') !== '1') {

    http_response_code(400);

    exit(
        'Verifikasi pelanggan wajib dilakukan.
        <a href="index.php">Kembali ke Pemesanan</a>'
    );

}

/* Mengambil data dari formulir */

$id = filter_var(
    $_POST['id_pemesanan'] ?? 0,
    FILTER_VALIDATE_INT
);

$id_pelanggan = filter_var(
    $_POST['id_pelanggan'] ?? 0,
    FILTER_VALIDATE_INT
);

$berhasil = false;
$pesan = '';
$id_transaksi = 0;
$transaksi_aktif = false;

try {

    /* Validasi ID */

    if (!$id || $id < 1) {

        throw new RuntimeException(
            "ID pemesanan tidak valid."
        );

    }

    if (!$id_pelanggan || $id_pelanggan < 1) {

        throw new RuntimeException(
            "Pilih data pelanggan yang sudah diverifikasi."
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

    if (!$pemesanan) {

        throw new RuntimeException(
            "Data pemesanan tidak ditemukan."
        );

    }

    /* Mencegah persetujuan ganda */

    if (
        $pemesanan['status'] !== 'Menunggu' ||
        !empty($pemesanan['id_transaksi'])
    ) {

        throw new RuntimeException(
            "Pemesanan ini sudah diproses sebelumnya."
        );

    }

    /* Mengambil data pemesanan */

    $id_mobil = (int) $pemesanan['id_mobil'];

    $tgl_sewa = $pemesanan['tgl_sewa'];

    $tgl_kembali = $pemesanan['tgl_kembali'];

    $lama_sewa = (int) $pemesanan['lama_sewa'];

    $harga_sewa = (int) $pemesanan['harga_sewa'];

    $total = (int) $pemesanan['total'];

    $tanggal = date('Y-m-d');

    /* Memeriksa jadwal penyewaan */

    $mulai = DateTime::createFromFormat(
        '!Y-m-d', $tgl_sewa
    );

    $selesai = DateTime::createFromFormat(
        '!Y-m-d', $tgl_kembali
    );

    if (
        !$mulai ||
        !$selesai ||
        $mulai->format('Y-m-d') !== $tgl_sewa ||
        $selesai->format('Y-m-d') !== $tgl_kembali ||
        $tgl_sewa < $tanggal ||
        $tgl_kembali <= $tgl_sewa
    ) {

        throw new RuntimeException(
            "Jadwal penyewaan sudah lewat atau tidak valid."
        );

    }

    $jumlah_hari = (int) $mulai
        ->diff($selesai)
        ->format('%r%a');

    /* Memeriksa total biaya */

    if (
        $lama_sewa <= 0 ||
        $lama_sewa !== $jumlah_hari ||
        $harga_sewa <= 0 ||
        $total <= 0 ||
        $total !== $harga_sewa * $lama_sewa
    ) {

        throw new RuntimeException(
            "Perhitungan biaya pemesanan tidak valid."
        );

    }

    /* Memeriksa data pelanggan */

    $stmt = mysqli_prepare($conn, "
        SELECT id_pelanggan, nama, no_hp
        FROM pelanggan
        WHERE id_pelanggan = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param(
        $stmt, "i", $id_pelanggan
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $pelanggan = mysqli_fetch_assoc($result);

    if (!$pelanggan) {

        throw new RuntimeException(
            "Data pelanggan tidak ditemukan."
        );

    }

    /* Memeriksa kesesuaian nomor HP */

    if (
        trim($pelanggan['no_hp']) !==
        trim($pemesanan['no_hp'])
    ) {

        throw new RuntimeException(
            "Nomor HP pelanggan tidak sesuai dengan pemesanan."
        );

    }

    /* Memeriksa dan mengunci stok mobil */

    $stmt = mysqli_prepare($conn, "
        SELECT id_mobil, merk, tipe, stok
        FROM mobil
        WHERE id_mobil = ?
        FOR UPDATE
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

    if ($mobil['stok'] <= 0) {

        throw new RuntimeException(
            "Stok mobil habis. Pemesanan tidak dapat disetujui."
        );

    }

    /* Menambahkan transaksi */

    $status_transaksi = "Disewa";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO transaksi (
            id_pelanggan,
            tanggal,
            tgl_sewa,
            tgl_kembali,
            total,
            status
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isssis",
        $id_pelanggan,
        $tanggal,
        $tgl_sewa,
        $tgl_kembali,
        $total,
        $status_transaksi
    );

    mysqli_stmt_execute($stmt);

    $id_transaksi = mysqli_insert_id($conn);

    /* Menambahkan detail transaksi */

    $stmt = mysqli_prepare($conn, "
        INSERT INTO detail_transaksi (
            id_transaksi,
            id_mobil,
            lama_sewa,
            subtotal
        ) VALUES (?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iiii",
        $id_transaksi,
        $id_mobil,
        $lama_sewa,
        $total
    );

    mysqli_stmt_execute($stmt);

    /* Mengurangi stok mobil */

    $stmt = mysqli_prepare($conn, "
        UPDATE mobil
        SET stok = stok - 1
        WHERE id_mobil = ?
        AND stok > 0
    ");

    mysqli_stmt_bind_param(
        $stmt, "i", $id_mobil
    );

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {

        throw new RuntimeException(
            "Stok mobil gagal diperbarui."
        );

    }

    /* Mengubah status pemesanan */

    $stmt = mysqli_prepare($conn, "
        UPDATE pemesanan
        SET
            status = 'Disetujui',
            id_transaksi = ?
        WHERE id_pemesanan = ?
        AND status = 'Menunggu'
        AND id_transaksi IS NULL
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id_transaksi,
        $id
    );

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {

        throw new RuntimeException(
            "Status pemesanan gagal diperbarui."
        );

    }

    /* Menyimpan seluruh perubahan */

    mysqli_commit($conn);

    $transaksi_aktif = false;

    $berhasil = true;

    $pesan = "Pemesanan berhasil disetujui.
              Transaksi telah dibuat dan stok mobil
              berhasil diperbarui.";

} catch (Throwable $e) {

    if ($transaksi_aktif) {

        mysqli_rollback($conn);

    }

    if (get_class($e) === RuntimeException::class) {

        $pesan = $e->getMessage();

    } else {

        error_log($e->getMessage());

        $pesan = "Persetujuan pemesanan gagal.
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

<title>Persetujuan Pemesanan | Rental Mobil</title>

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

/* Ikon status */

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

/* Informasi transaksi */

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
    color: #86efac;
    background: rgba(34,197,94,0.15);
    border: 1px solid #22c55e;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
}

.total {
    color: #ffb3b9;
    font-size: 20px;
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

            <h1>Pemesanan Disetujui!</h1>

            <p class="deskripsi">

                <?= htmlspecialchars($pesan) ?>

            </p>

            <div class="detail">

                <h3>Informasi Transaksi</h3>

                <div class="rincian">

                    <span>Nomor Transaksi</span>

                    <strong>

                        TRX-<?= str_pad(
                            $id_transaksi,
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
                            $pelanggan['nama']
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
                            strtotime($tgl_sewa)
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Tanggal Kembali</span>

                    <strong>

                        <?= date(
                            'd-m-Y',
                            strtotime($tgl_kembali)
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Lama Sewa</span>

                    <strong>

                        <?= $lama_sewa ?> Hari

                    </strong>

                </div>

                <div class="rincian">

                    <span>Sisa Stok</span>

                    <strong>

                        <?= (int) $mobil['stok'] - 1 ?> Unit

                    </strong>

                </div>

                <div class="rincian">

                    <span>Status Pemesanan</span>

                    <strong class="status">

                        Disetujui

                    </strong>

                </div>

                <div class="rincian">

                    <span>Total Biaya</span>

                    <strong class="total">

                        Rp <?= number_format(
                            $total, 0, ',', '.'
                        ) ?>

                    </strong>

                </div>

            </div>

            <div class="buttons">

                <a href="../transaksi/detail.php?id=<?= (int) $id_transaksi ?>"
                   class="btn btn-primary">

                    Lihat Transaksi

                </a>

                <a href="index.php"
                   class="btn btn-secondary">

                    Daftar Pemesanan

                </a>

            </div>

        <?php else: ?>

            <div class="icon error">!</div>

            <h1>Persetujuan Gagal</h1>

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
