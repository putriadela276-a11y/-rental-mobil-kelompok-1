
<?php
require_once 'config/csrf.php';
include 'config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header("Cache-Control: no-store");
header("Referrer-Policy: no-referrer");

cek_csrf();

$id_mobil = filter_var(
    $_POST['id_mobil'] ?? 0,
    FILTER_VALIDATE_INT
);

$nama = $_POST['nama'] ?? '';
$no_hp = $_POST['no_hp'] ?? '';
$tgl_sewa = $_POST['tgl_sewa'] ?? '';
$tgl_kembali = $_POST['tgl_kembali'] ?? '';

$pesan = '';
$berhasil = false;
$kode = '';
$total = 0;
$lama_sewa = 0;
$nama_mobil = '';
$transaksi_aktif = false;

try {

    /* Validasi data pemesan */

    if (
        !is_string($nama) ||
        !is_string($no_hp) ||
        !is_string($tgl_sewa) ||
        !is_string($tgl_kembali)
    ) {
        throw new RuntimeException(
            "Data pemesanan tidak valid."
        );
    }

    $nama = trim($nama);
    $no_hp = trim($no_hp);

    if (!$id_mobil || $id_mobil < 1) {
        throw new RuntimeException(
            "Mobil tidak valid."
        );
    }

    if (strlen($nama) < 2 || strlen($nama) > 100) {
        throw new RuntimeException(
            "Nama harus terdiri dari 2 sampai 100 karakter."
        );
    }

    if (!preg_match('/^[0-9]{10,15}$/D', $no_hp)) {
        throw new RuntimeException(
            "Nomor HP harus terdiri dari 10 sampai 15 angka."
        );
    }

    /* Validasi tanggal */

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
        $selesai->format('Y-m-d') !== $tgl_kembali
    ) {
        throw new RuntimeException(
            "Tanggal tidak valid."
        );
    }

    if ($tgl_sewa < date('Y-m-d')) {
        throw new RuntimeException(
            "Tanggal sewa tidak boleh sebelum hari ini."
        );
    }

    $lama_sewa = (int) $mulai
        ->diff($selesai)
        ->format('%r%a');

    if ($lama_sewa <= 0) {
        throw new RuntimeException(
            "Tanggal kembali harus setelah tanggal sewa."
        );
    }

    /* Pembatasan pengiriman dalam satu sesi */

    if (
        isset($_SESSION['waktu_pemesanan']) &&
        time() - $_SESSION['waktu_pemesanan'] < 30
    ) {
        throw new RuntimeException(
            "Tunggu 30 detik sebelum mengirim pemesanan berikutnya."
        );
    }

    mysqli_begin_transaction($conn);
    $transaksi_aktif = true;

    /* Ambil data mobil */

    $stmt = mysqli_prepare($conn, "
        SELECT merk, tipe, harga, stok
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
            "Stok mobil sedang tidak tersedia."
        );
    }

    $nama_mobil = $mobil['merk'] . ' ' . $mobil['tipe'];

    /* Hitung biaya penyewaan */

    $harga_sewa = (int) $mobil['harga'];

    if ($harga_sewa <= 0) {
        throw new RuntimeException(
            "Harga sewa kendaraan tidak valid."
        );
    }

    $total = $harga_sewa * $lama_sewa;

    if ($total > 2147483647) {
        throw new RuntimeException(
            "Total biaya melebihi batas sistem."
        );
    }

    /* Membuat kode pemesanan acak */

    $kode = bin2hex(random_bytes(16));

    /* Simpan pemesanan ke database */

    $stmt = mysqli_prepare($conn, "
        INSERT INTO pemesanan (
            kode_pemesanan,
            id_mobil,
            nama,
            no_hp,
            tgl_sewa,
            tgl_kembali,
            lama_sewa,
            harga_sewa,
            total,
            status
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu'
        )
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "sissssiii",
        $kode,
        $id_mobil,
        $nama,
        $no_hp,
        $tgl_sewa,
        $tgl_kembali,
        $lama_sewa,
        $harga_sewa,
        $total
    );

    mysqli_stmt_execute($stmt);

    mysqli_commit($conn);

    $transaksi_aktif = false;

    $_SESSION['waktu_pemesanan'] = time();

    $berhasil = true;

} catch (Throwable $e) {

    if ($transaksi_aktif) {
        mysqli_rollback($conn);
    }

    if (get_class($e) === RuntimeException::class) {

        $pesan = $e->getMessage();

    } else {

        error_log($e->getMessage());

        $pesan = "Pemesanan gagal disimpan. Silakan coba lagi.";

    }

}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Hasil Pemesanan | Rental Mobil</title>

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
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px 6%;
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
    color: #ccc;
    margin-top: 5px;
    font-size: 12px;
}

.nav-link {
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: bold;
    padding: 12px 18px;
    border: 1px solid #777;
    border-radius: 8px;
}

.nav-link:hover {
    background: #333;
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

.icon {
    width: 85px;
    height: 85px;
    margin: 0 auto 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    font-size: 40px;
}

.success {
    color: #86efac;
    background: rgba(34,197,94,0.15);
    border: 2px solid #22c55e;
}

.error {
    color: #fecaca;
    background: rgba(220,38,38,0.15);
    border: 2px solid #ef4444;
}

h1 {
    text-align: center;
    font-size: 28px;
}

.deskripsi {
    text-align: center;
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

/* Kode pemesanan */

.kode-box {
    margin: 25px 0;
    padding: 22px;
    background: rgba(255,255,255,0.06);
    border: 1px dashed #e63946;
    border-radius: 12px;
    text-align: center;
}

.kode-box small {
    color: #ddd;
    letter-spacing: 1px;
}

.kode {
    display: block;
    margin: 15px 0;
    font-size: 20px;
    font-weight: bold;
    color: #ffb3b9;
    overflow-wrap: anywhere;
    user-select: all;
}

.btn-copy {
    min-height: 44px;
    padding: 10px 20px;
    border: 1px solid #777;
    border-radius: 8px;
    background: #333;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.btn-copy:hover {
    background: #444;
}

/* Detail pemesanan */

.detail {
    padding: 20px;
    background: rgba(255,255,255,0.05);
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
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #444;
    font-size: 14px;
}

.rincian span {
    color: #ddd;
}

.rincian strong {
    overflow-wrap: anywhere;
}

.rincian .status {
    padding: 7px 12px;
    background: rgba(245,158,11,0.15);
    border: 1px solid #f59e0b;
    border-radius: 7px;
    color: #fde68a;
    font-size: 12px;
    font-weight: bold;
}

.total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 20px;
}

.total strong {
    font-size: 25px;
    color: #ffb3b9;
}

/* Informasi penting */

.info {
    margin-top: 20px;
    padding: 16px;
    background: rgba(255,255,255,0.06);
    border: 1px solid #555;
    border-radius: 10px;
    color: #ddd;
    font-size: 13px;
    line-height: 1.8;
}

.info p {
    margin-bottom: 0;
}

/* Bagian cek status */

.cek-box {
    margin-top: 25px;
    padding: 25px;
    background: rgba(230,57,70,0.08);
    border: 1px solid rgba(230,57,70,0.5);
    border-left: 4px solid #e63946;
    border-radius: 12px;
}

.cek-box h3 {
    margin: 0 0 12px;
    font-size: 20px;
}

.cek-box p {
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

.panduan {
    padding-left: 20px;
    color: #ddd;
    font-size: 14px;
    line-height: 2;
}

.cek-status {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 20px 0;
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

/* Tombol */

.buttons {
    display: flex;
    gap: 12px;
    margin-top: 25px;
}

.btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 14px;
    border-radius: 9px;
    text-decoration: none;
    text-align: center;
    font-size: 14px;
    font-weight: bold;
    color: white;
}

.primary {
    background: #c1121f;
}

.primary:hover {
    background: #a50f1b;
}

.secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid #777;
}

.secondary:hover {
    background: rgba(255,255,255,0.2);
}

.full {
    width: 100%;
}

a:focus-visible,
button:focus-visible {
    outline: 3px solid white;
    outline-offset: 3px;
}

/* Footer */

footer {
    text-align: center;
    padding: 25px;
    background: rgba(10,10,10,0.95);
    color: #ccc;
    font-size: 13px;
    border-top: 1px solid #444;
}

/* Tampilan HP */

@media (max-width: 600px) {

    nav {
        padding: 15px;
        flex-wrap: wrap;
    }

    .brand h2 {
        font-size: 19px;
    }

    .brand small {
        font-size: 11px;
    }

    .nav-link {
        width: 100%;
        text-align: center;
    }

    .container {
        padding: 25px 15px;
    }

    .card {
        padding: 23px 18px;
    }

    h1 {
        font-size: 24px;
    }

    .kode {
        font-size: 17px;
    }

    .buttons {
        flex-direction: column;
    }

    .total strong {
        font-size: 22px;
    }

    .cek-box {
        padding: 20px 15px;
    }

    .cek-box h3 {
        font-size: 18px;
    }

    .detail {
        padding: 15px;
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

    <a href="beranda.php" class="nav-link">

        ← Kembali ke Beranda

    </a>

</nav>

<main class="container">

    <div class="card">

        <?php if ($berhasil): ?>

            <!-- Pemesanan berhasil -->

            <div class="icon success">✓</div>

            <h1>Pemesanan Berhasil!</h1>

            <p class="deskripsi">

                Pengajuan penyewaan Anda berhasil disimpan.
                Silakan tunggu konfirmasi dari admin.

            </p>

            <!-- Kode pemesanan -->

            <div class="kode-box">

                <small>KODE PEMESANAN ANDA</small>

                <span class="kode" id="kodePesanan">

                    <?= htmlspecialchars($kode) ?>

                </span>

                <button type="button"
                        class="btn-copy"
                        id="btnCopy"
                        aria-live="polite">

                    📋 Salin Kode

                </button>

                <p class="deskripsi">

                    Simpan kode ini untuk mengecek status
                    pemesanan. Jangan bagikan kepada orang lain.

                </p>

            </div>

            <!-- Detail pemesanan -->

            <div class="detail">

                <h3>Detail Pemesanan</h3>

                <div class="rincian">

                    <span>Nama Pemesan</span>

                    <strong>

                        <?= htmlspecialchars($nama) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Mobil</span>

                    <strong>

                        <?= htmlspecialchars($nama_mobil) ?>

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

                        <?= (int) $lama_sewa ?> Hari

                    </strong>

                </div>

                <div class="rincian">

                    <span>Harga Sewa per Hari</span>

                    <strong>

                        Rp <?= number_format(
                            $harga_sewa, 0, ',', '.'
                        ) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Status</span>

                    <span class="status">

                        ⏳ Menunggu Konfirmasi

                    </span>

                </div>

                <div class="total">

                    <span>Total Pengajuan</span>

                    <strong>

                        Rp <?= number_format(
                            $total, 0, ',', '.'
                        ) ?>

                    </strong>

                </div>

            </div>

            <!-- Informasi penting -->

            <div class="info">

                <strong>ℹ️ Informasi Penting</strong>

                <p>

                    Pemesanan belum merupakan persetujuan
                    penyewaan maupun bukti pembayaran.

                    Admin akan memeriksa ketersediaan kendaraan
                    sebelum memberikan konfirmasi.

                </p>

                <p>

                    Simpan kode pemesanan sebelum meninggalkan
                    halaman ini. Jangan memuat ulang halaman
                    karena dapat mengirim ulang pemesanan.

                </p>

            </div>

            <!-- Cek status pemesanan -->

            <div class="cek-box">

                <h3>🔍 Cek Status Pemesanan</h3>

                <p>

                    Anda dapat mengetahui hasil konfirmasi
                    pemesanan secara online tanpa perlu login.

                </p>

                <ol class="panduan">

                    <li>Salin kode pemesanan di atas.</li>

                    <li>Klik tombol Cek Status Pemesanan.</li>

                    <li>Masukkan kode pemesanan Anda.</li>

                    <li>Lihat hasil konfirmasi dari admin.</li>

                </ol>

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

                <a href="cek_pesanan.php"
                   class="btn primary full">

                    Cek Status Pemesanan →

                </a>

            </div>

            <!-- Tombol navigasi -->

            <div class="buttons">

                <a href="beranda.php"
                   class="btn secondary">

                    Kembali ke Beranda

                </a>

                <a href="katalog.php"
                   class="btn secondary">

                    Lihat Mobil Lain

                </a>

            </div>

        <?php else: ?>

            <!-- Pemesanan gagal -->

            <div class="icon error">!</div>

            <h1>Pemesanan Gagal</h1>

            <p class="deskripsi">

                <?= htmlspecialchars($pesan) ?>

            </p>

            <div class="buttons">

                <?php if ($id_mobil && $id_mobil > 0): ?>

                    <a href="pesan.php?id=<?= (int) $id_mobil ?>"
                       class="btn primary">

                        Coba Lagi

                    </a>

                <?php endif; ?>

                <a href="katalog.php"
                   class="btn secondary">

                    Kembali ke Katalog

                </a>

            </div>

        <?php endif; ?>

    </div>

</main>

<footer>

    &copy; <?= date('Y') ?>

    Sistem Informasi Rental Mobil | Kelompok 1

</footer>

<script>

const btnCopy = document.getElementById('btnCopy');

if (btnCopy) {

    btnCopy.addEventListener('click', async function () {

        const kode = document
            .getElementById('kodePesanan')
            .textContent.trim();

        try {

            await navigator.clipboard.writeText(kode);

            btnCopy.textContent = '✓ Kode Berhasil Disalin';

            btnCopy.style.background = '#166534';

            btnCopy.style.borderColor = '#22c55e';

        } catch (error) {

            alert('Silakan salin kode pemesanan secara manual.');

        }

    });

}

</script>

</body>
</html>
