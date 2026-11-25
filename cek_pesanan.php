
<?php

require_once 'config/csrf.php';
include 'config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header("Cache-Control: no-store");
header("Referrer-Policy: no-referrer");

$data = null;
$pesan = '';
$kode = '';

/* Proses pencarian pemesanan */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $input = $_POST['kode_pemesanan'] ?? '';

    $kode = is_string($input)
        ? strtolower(trim($input)) : '';

    /* Membatasi pencarian berulang */

    $waktu = time();

    $percobaan = $_SESSION['cek_pesanan'] ?? [];

    $percobaan = array_filter(
        $percobaan,
        function ($t) use ($waktu) {
            return $t > $waktu - 60;
        }
    );

    if (count($percobaan) >= 10) {

        $pesan = "Terlalu banyak percobaan.
                  Silakan tunggu satu menit.";

    } else {

        $percobaan[] = $waktu;

        $_SESSION['cek_pesanan'] = $percobaan;

        /* Validasi kode pemesanan */

        if (!preg_match('/^[a-f0-9]{32}$/D', $kode)) {

            $pesan = "Kode pemesanan tidak valid.
                      Pastikan kode yang dimasukkan benar.";

        } else {

            try {

                /* Mencari data pemesanan */

                $stmt = mysqli_prepare($conn, "
                    SELECT
                        pemesanan.tanggal_pesan,
                        pemesanan.tgl_sewa,
                        pemesanan.tgl_kembali,
                        pemesanan.lama_sewa,
                        pemesanan.harga_sewa,
                        pemesanan.total,
                        pemesanan.status,
                        mobil.merk,
                        mobil.tipe,
                        mobil.foto
                    FROM pemesanan
                    JOIN mobil
                        ON pemesanan.id_mobil = mobil.id_mobil
                    WHERE pemesanan.kode_pemesanan = ?
                    LIMIT 1
                ");

                mysqli_stmt_bind_param(
                    $stmt, "s", $kode
                );

                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                $data = mysqli_fetch_assoc($result);

                if (!$data) {

                    $pesan = "Pemesanan tidak ditemukan.
                              Periksa kembali kode pemesanan Anda.";

                }

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $pesan = "Terjadi kesalahan pada sistem.
                          Silakan coba kembali.";

            }

        }

    }

}

/* Memeriksa foto kendaraan */

$foto = $data['foto'] ?? '';

$ada_foto = !empty($foto) &&
    preg_match(
        '/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i',
        $foto
    ) &&
    is_file(__DIR__ . '/gambar/' . $foto);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Cek Status Pemesanan | Rental Mobil</title>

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
    flex-wrap: wrap;
    gap: 20px;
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

.menu {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.menu a {
    padding: 13px 16px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
}

.menu a:hover,
.menu .aktif {
    background: #c1121f;
}

.menu-toggle {
    display: none;
    width: 45px;
    height: 45px;
    background: rgba(255,255,255,0.1);
    border: 1px solid #777;
    border-radius: 8px;
    color: white;
    font-size: 24px;
    cursor: pointer;
}

/* Konten utama */

.container {
    width: 100%;
    max-width: 950px;
    margin: auto;
    padding: 40px 20px;
    flex: 1;
}

.header {
    text-align: center;
    padding: 25px 15px;
    margin-bottom: 20px;
}

.label {
    color: #ffb3b9;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
}

.header h1 {
    font-size: clamp(28px,5vw,42px);
    margin: 18px 0;
}

.header p {
    color: #eee;
    line-height: 1.8;
    font-size: 15px;
}

/* Form pencarian */

.card {
    padding: 30px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.85);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.25);
}

.card h2 {
    margin: 0 0 20px;
    font-size: 23px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 12px;
    font-size: 14px;
    font-weight: bold;
}

input[type="text"] {
    width: 100%;
    min-height: 50px;
    padding: 15px;
    background: #f8f8f8;
    color: #222;
    border: 2px solid transparent;
    border-radius: 9px;
    font-size: 16px;
    outline: none;
}

input[type="text"]:focus {
    border-color: #e63946;
}

.bantuan {
    display: block;
    margin-top: 10px;
    color: #ccc;
    font-size: 12px;
    line-height: 1.7;
}

/* Tombol */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 48px;
    padding: 14px 20px;
    border: none;
    border-radius: 9px;
    color: white;
    text-decoration: none;
    font-family: Arial, sans-serif;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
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

.full {
    width: 100%;
}

/* Pesan kesalahan */

.error {
    margin-bottom: 20px;
    padding: 18px;
    background: rgba(239,68,68,0.12);
    border: 1px solid #ef4444;
    border-radius: 10px;
    color: #fca5a5;
    font-size: 14px;
    line-height: 1.8;
}

/* Status pemesanan */

.status-box {
    text-align: center;
    padding: 25px 20px;
    margin-bottom: 25px;
    border: 1px solid;
    border-radius: 14px;
}

.status-box .icon {
    font-size: 45px;
    margin-bottom: 15px;
}

.status-box h2 {
    margin-bottom: 12px;
}

.status-box p {
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 0;
}

.menunggu {
    background: rgba(245,158,11,0.12);
    border-color: #f59e0b;
    color: #fde68a;
}

.disetujui {
    background: rgba(34,197,94,0.12);
    border-color: #22c55e;
    color: #86efac;
}

.ditolak {
    background: rgba(239,68,68,0.12);
    border-color: #ef4444;
    color: #fca5a5;
}

/* Informasi kendaraan */

.mobil-info {
    display: grid;
    grid-template-columns: minmax(0,1fr) minmax(0,1.3fr);
    gap: 25px;
    align-items: center;
    padding-bottom: 25px;
    margin-bottom: 15px;
    border-bottom: 1px solid #555;
}

.mobil-image {
    height: 210px;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-direction: column;
    gap: 12px;
    background: linear-gradient(135deg,#383838,#171717);
    border: 1px solid #555;
    border-radius: 12px;
    overflow: hidden;
    font-size: 75px;
}

.mobil-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mobil-image small {
    color: #ccc;
    font-size: 12px;
}

.mobil-nama h2 {
    font-size: 28px;
    margin: 12px 0;
    overflow-wrap: anywhere;
}

.mobil-nama p {
    color: #ccc;
    font-size: 14px;
    line-height: 1.7;
}

/* Rincian pemesanan */

.rincian {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    padding: 17px 0;
    border-bottom: 1px solid #444;
    font-size: 14px;
}

.rincian span {
    color: #ccc;
}

.rincian strong {
    overflow-wrap: anywhere;
    max-width: 100%;
}

.total-box {
    margin-top: 25px;
    padding: 25px;
    background: rgba(230,57,70,0.1);
    border: 1px solid #e63946;
    border-radius: 12px;
}

.total-box span {
    color: #eee;
    font-size: 14px;
}

.total-box h2 {
    color: #ffb3b9;
    font-size: 32px;
    margin: 12px 0 0;
    overflow-wrap: anywhere;
}

/* Informasi tambahan */

.info {
    padding: 20px;
    margin-top: 20px;
    background: rgba(255,255,255,0.06);
    border-left: 4px solid #e63946;
    border-radius: 8px;
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

.buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.buttons .btn {
    flex: 1;
}

footer {
    padding: 25px;
    text-align: center;
    background: rgba(10,10,10,0.95);
    color: #ccc;
    font-size: 13px;
    line-height: 1.8;
}

/* Tampilan tablet dan HP */

@media (max-width: 850px) {

    nav {
        padding: 15px 20px;
    }

    .menu-toggle {
        display: block;
    }

    .menu {
        display: none;
        width: 100%;
        flex-direction: column;
        align-items: stretch;
        padding-top: 10px;
        border-top: 1px solid #555;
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

}

@media (max-width: 600px) {

    .container {
        padding: 25px 15px;
    }

    .brand h2 {
        font-size: 19px;
    }

    .header {
        padding: 15px 5px;
    }

    .card {
        padding: 22px 18px;
    }

    .mobil-info {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .mobil-image {
        height: 200px;
    }

    .mobil-nama h2 {
        font-size: 24px;
    }

    .total-box h2 {
        font-size: 27px;
    }

    .buttons {
        flex-direction: column;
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

        <a href="beranda.php">
            Beranda
        </a>

        <a href="katalog.php">
            Katalog Mobil
        </a>

        <a href="cek_pesanan.php"
           class="aktif"
           aria-current="page">

            Cek Pemesanan

        </a>

        <a href="beranda.php#cara-sewa">
            Cara Sewa
        </a>

        <a href="login.php">
            Login Admin
        </a>

    </div>

</nav>

<main class="container">

    <!-- Judul halaman -->

    <div class="header">

        <div class="label">

            LAYANAN PELANGGAN

        </div>

        <h1>Cek Status Pemesanan</h1>

        <p>

            Pantau status pemesanan kendaraan Anda
            dengan memasukkan kode pemesanan yang
            diperoleh setelah mengirim formulir.

        </p>

    </div>

    <!-- Form pencarian -->

    <div class="card">

        <h2>🔍 Cari Pemesanan Anda</h2>

        <?php if ($pesan !== ''): ?>

            <div class="error" role="alert">

                <?= htmlspecialchars($pesan) ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              action="cek_pesanan.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="form-group">

                <label for="kode_pemesanan">

                    Kode Pemesanan

                </label>

                <input type="text"
                       name="kode_pemesanan"
                       id="kode_pemesanan"
                       placeholder="Masukkan kode pemesanan Anda"
                       minlength="32"
                       maxlength="32"
                       pattern="[a-fA-F0-9]{32}"
                       autocomplete="off"
                       autocapitalize="none"
                       spellcheck="false"
                       required>

                <small class="bantuan">

                    Masukkan kode pemesanan yang terdiri
                    dari 32 karakter huruf dan angka.

                    Simpan kode tersebut dan jangan
                    membagikannya kepada orang lain.

                </small>

            </div>

            <button type="submit"
                    class="btn btn-primary full">

                🔍 Cek Status Pemesanan

            </button>

        </form>

    </div>

    <!-- Hasil pencarian -->

    <?php if ($data): ?>

        <div class="card">

            <h2>📋 Hasil Pemesanan</h2>

            <!-- Status menunggu -->

            <?php if ($data['status'] === 'Menunggu'): ?>

                <div class="status-box menunggu">

                    <div class="icon">⏳</div>

                    <h2>Menunggu Konfirmasi</h2>

                    <p>

                        Pemesanan Anda telah diterima
                        dan sedang menunggu pemeriksaan
                        dari admin.

                        Silakan cek kembali secara berkala.

                    </p>

                </div>

            <!-- Status disetujui -->

            <?php elseif ($data['status'] === 'Disetujui'): ?>

                <div class="status-box disetujui">

                    <div class="icon">✓</div>

                    <h2>Pemesanan Disetujui</h2>

                    <p>

                        Pemesanan Anda telah disetujui
                        oleh admin.

                        Silakan berkoordinasi dengan admin
                        mengenai proses pengambilan kendaraan
                        dan pembayaran.

                    </p>

                </div>

            <!-- Status ditolak -->

            <?php else: ?>

                <div class="status-box ditolak">

                    <div class="icon">✕</div>

                    <h2>Pemesanan Ditolak</h2>

                    <p>

                        Mohon maaf, pemesanan Anda
                        tidak dapat disetujui.

                        Anda dapat melihat pilihan kendaraan
                        lainnya melalui katalog mobil.

                    </p>

                </div>

            <?php endif; ?>

            <!-- Informasi mobil -->

            <div class="mobil-info">

                <div class="mobil-image">

                    <?php if ($ada_foto): ?>

                        <img src="gambar/<?= htmlspecialchars(rawurlencode($foto)) ?>"
                             alt="<?= htmlspecialchars($data['merk'] . ' ' . $data['tipe']) ?>">

                    <?php else: ?>

                        🚘

                        <small>

                            Belum ada foto kendaraan

                        </small>

                    <?php endif; ?>

                </div>

                <div class="mobil-nama">

                    <div class="label">

                        KENDARAAN PILIHAN

                    </div>

                    <h2>

                        <?= htmlspecialchars($data['merk']) ?>

                        <?= htmlspecialchars($data['tipe']) ?>

                    </h2>

                    <p>

                        Informasi kendaraan yang Anda
                        ajukan dalam pemesanan.

                    </p>

                </div>

            </div>

            <!-- Rincian pemesanan -->

            <div class="rincian">

                <span>Tanggal Pemesanan</span>

                <strong>

                    <?= date(
                        'd-m-Y',
                        strtotime($data['tanggal_pesan'])
                    ) ?>

                </strong>

            </div>

            <div class="rincian">

                <span>Tanggal Sewa</span>

                <strong>

                    <?= date(
                        'd-m-Y',
                        strtotime($data['tgl_sewa'])
                    ) ?>

                </strong>

            </div>

            <div class="rincian">

                <span>Tanggal Kembali</span>

                <strong>

                    <?= date(
                        'd-m-Y',
                        strtotime($data['tgl_kembali'])
                    ) ?>

                </strong>

            </div>

            <div class="rincian">

                <span>Lama Penyewaan</span>

                <strong>

                    <?= (int) $data['lama_sewa'] ?> Hari

                </strong>

            </div>

            <div class="rincian">

                <span>Harga Sewa per Hari</span>

                <strong>

                    Rp <?= number_format(
                        $data['harga_sewa'], 0, ',', '.'
                    ) ?>

                </strong>

            </div>

            <div class="rincian">

                <span>Status Pemesanan</span>

                <strong>

                    <?= htmlspecialchars($data['status']) ?>

                </strong>

            </div>

            <div class="total-box">

                <span>Total Biaya Pemesanan</span>

                <h2>

                    Rp <?= number_format(
                        $data['total'], 0, ',', '.'
                    ) ?>

                </h2>

            </div>

            <div class="info">

                <strong>ℹ️ Informasi Penting</strong>

                <p>

                    Halaman ini menampilkan status pengajuan
                    pemesanan kendaraan dan bukan merupakan
                    bukti pembayaran.

                    Data pribadi pelanggan tidak ditampilkan
                    untuk menjaga privasi dan keamanan.

                </p>

            </div>

            <div class="buttons">

                <a href="cek_pesanan.php"
                   class="btn btn-secondary">

                    Cek Pemesanan Lain

                </a>

                <a href="katalog.php"
                   class="btn btn-primary">

                    Lihat Katalog Mobil

                </a>

            </div>

        </div>

    <?php endif; ?>

    <div class="card">

        <h2>💡 Cara Mengecek Pemesanan</h2>

        <div class="info">

            1. Salin kode pemesanan yang diperoleh
            setelah mengirim formulir.

            <br><br>

            2. Masukkan kode pada kolom pencarian.

            <br><br>

            3. Klik tombol Cek Status Pemesanan.

            <br><br>

            4. Lihat informasi dan status konfirmasi
            pemesanan Anda.

        </div>

        <div class="buttons">

            <a href="beranda.php"
               class="btn btn-secondary">

                ← Kembali ke Beranda

            </a>

            <a href="katalog.php"
               class="btn btn-primary">

                Pesan Kendaraan

            </a>

        </div>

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

    menuToggle.setAttribute(
        "aria-expanded", terbuka
    );

    menuToggle.setAttribute(
        "aria-label",
        terbuka ? "Tutup menu navigasi" : "Buka menu navigasi"
    );

});

</script>

</body>
</html>
