
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

$id = filter_var(
    $_GET['id'] ?? 0,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID pemesanan tidak valid.');
}

$stmt = mysqli_prepare($conn, "
    SELECT
        pemesanan.*,
        mobil.merk,
        mobil.tipe,
        mobil.stok,
        mobil.foto
    FROM pemesanan
    JOIN mobil
        ON pemesanan.id_mobil = mobil.id_mobil
    WHERE pemesanan.id_pemesanan = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    http_response_code(404);
    exit('Pemesanan tidak ditemukan.
          <a href="index.php">Kembali</a>');
}

/* Memeriksa foto mobil */

$foto = $data['foto'] ?? '';

$ada_foto = !empty($foto) &&
    preg_match(
        '/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i',
        $foto
    ) &&
    is_file(__DIR__ . '/../gambar/' . $foto);

$nomor = "PSN-" . str_pad(
    $id, 5, "0", STR_PAD_LEFT
);

/* Mencari pelanggan berdasarkan nomor HP */

$pelanggan = [];
$jumlah_pelanggan = 0;

if ($data['status'] === 'Menunggu') {

    $no_hp = trim($data['no_hp']);

    $stmt = mysqli_prepare($conn, "
        SELECT id_pelanggan, nama, no_hp
        FROM pelanggan
        WHERE TRIM(no_hp) = ?
        ORDER BY nama ASC
    ");

    mysqli_stmt_bind_param($stmt, "s", $no_hp);
    mysqli_stmt_execute($stmt);

    $result_pelanggan = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result_pelanggan)) {
        $pelanggan[] = $row;
    }

    $jumlah_pelanggan = count($pelanggan);

}

$jadwal_valid =
    $data['tgl_sewa'] >= date('Y-m-d') &&
    $data['tgl_kembali'] > $data['tgl_sewa'];

$bisa_disetujui =
    $data['status'] === 'Menunggu' &&
    $data['stok'] > 0 &&
    $jumlah_pelanggan > 0 &&
    $jadwal_valid &&
    empty($data['id_transaksi']);

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail Pemesanan | Rental Mobil</title>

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

.container {
    width: 100%;
    max-width: 1200px;
    margin: auto;
    padding: 35px 25px;
    flex: 1;
}

.header {
    padding: 30px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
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
    margin: 15px 0;
    font-size: 32px;
}

.header p {
    color: #ddd;
    line-height: 1.7;
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.status {
    display: inline-block;
    padding: 10px 15px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
}

.menunggu {
    color: #fde68a;
    background: rgba(245,158,11,0.15);
    border: 1px solid #f59e0b;
}

.disetujui {
    color: #86efac;
    background: rgba(34,197,94,0.15);
    border: 1px solid #22c55e;
}

.ditolak {
    color: #fca5a5;
    background: rgba(239,68,68,0.15);
    border: 1px solid #ef4444;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0,1.3fr) minmax(0,1fr);
    gap: 25px;
    align-items: start;
}

.card {
    min-width: 0;
    padding: 25px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.85);
    backdrop-filter: blur(12px);
    border: 1px solid #555;
    border-radius: 15px;
}

.card h3 {
    margin: 0 0 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #555;
    font-size: 20px;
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

.mobil-image {
    height: 230px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 12px;
    background: linear-gradient(135deg,#383838,#171717);
    border: 1px solid #555;
    border-radius: 12px;
    overflow: hidden;
    font-size: 80px;
}

.mobil-image img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
}

.mobil-image small {
    color: #ccc;
    font-size: 12px;
}

.nama-mobil {
    font-size: 25px;
    overflow-wrap: anywhere;
}

.stok-tersedia {
    color: #86efac;
}

.stok-habis {
    color: #fca5a5;
}

.total-box {
    margin-top: 20px;
    padding: 22px;
    background: rgba(230,57,70,0.1);
    border: 1px solid #e63946;
    border-radius: 12px;
}

.total-box span {
    color: #ddd;
    font-size: 14px;
}

.total-box h2 {
    color: #ffb3b9;
    font-size: 32px;
    margin: 12px 0 0;
    overflow-wrap: anywhere;
}

.info {
    padding: 18px;
    margin: 15px 0;
    background: rgba(255,255,255,0.06);
    border-left: 4px solid #e63946;
    border-radius: 8px;
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

.warning {
    background: rgba(245,158,11,0.1);
    border-left-color: #f59e0b;
    color: #fde68a;
}

.form-group {
    margin: 20px 0;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-size: 14px;
    font-weight: bold;
}

select {
    width: 100%;
    min-height: 48px;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    background: #f8f8f8;
    color: #222;
    font-size: 16px;
}

.checkbox-group {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 20px 0;
    font-size: 14px;
    line-height: 1.7;
    color: #ddd;
}

.checkbox-group input {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
    accent-color: #15803d;
}

.btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 46px;
    padding: 13px 20px;
    border: none;
    border-radius: 8px;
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

.btn-secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid #777;
}

.btn-setujui {
    background: #15803d;
}

.btn-tolak {
    background: #c1121f;
}

.btn:hover {
    filter: brightness(0.85);
}

.btn:disabled {
    background: #444;
    color: #bbb;
    cursor: not-allowed;
}

.full {
    width: 100%;
}

.form-tolak {
    margin-top: 15px;
}

.buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.buttons .btn {
    flex: 1;
}

#konfirmasi {
    scroll-margin-top: 130px;
}

footer {
    padding: 25px;
    background: rgba(10,10,10,0.95);
    text-align: center;
    color: #ccc;
    font-size: 13px;
}

@media (max-width: 850px) {

    .layout {
        grid-template-columns: 1fr;
    }

}

@media (max-width: 600px) {

    nav {
        padding: 15px;
        flex-wrap: wrap;
    }

    nav .btn {
        width: 100%;
    }

    .brand h2 {
        font-size: 19px;
    }

    .container {
        padding: 25px 15px;
    }

    .header {
        padding: 22px 18px;
    }

    .header h1 {
        font-size: 25px;
    }

    .card {
        padding: 20px;
    }

    .mobil-image {
        height: 200px;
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

<nav>

    <div class="brand">

        <div class="logo">🚘</div>

        <div>
            <h2>Rental Mobil</h2>
            <small>Dashboard Admin</small>
        </div>

    </div>

    <a href="index.php" class="btn btn-secondary">
        ← Kembali ke Pemesanan
    </a>

</nav>

<main class="container">

    <div class="header">

        <div class="label">
            DETAIL PEMESANAN PELANGGAN
        </div>

        <div class="header-top">

            <h1><?= htmlspecialchars($nomor) ?></h1>

            <span class="status <?= strtolower(
                htmlspecialchars($data['status'])
            ) ?>">

                <?= htmlspecialchars($data['status']) ?>

            </span>

        </div>

        <p>
            Informasi lengkap pengajuan pemesanan kendaraan.
        </p>

    </div>

    <div class="layout">

        <!-- Kolom kiri -->

        <div>

            <div class="card">

                <h3>👤 Informasi Pelanggan</h3>

                <div class="rincian">
                    <span>Nama Pemesan</span>
                    <strong><?= htmlspecialchars($data['nama']) ?></strong>
                </div>

                <div class="rincian">
                    <span>Nomor HP</span>
                    <strong><?= htmlspecialchars($data['no_hp']) ?></strong>
                </div>

                <div class="rincian">

                    <span>Tanggal Pemesanan</span>

                    <strong>

                        <?= date('d-m-Y H:i',
                            strtotime($data['tanggal_pesan'])) ?>

                    </strong>

                </div>

                <div class="rincian">
                    <span>Nomor Pemesanan</span>
                    <strong><?= htmlspecialchars($nomor) ?></strong>
                </div>

            </div>

            <div class="card">

                <h3>📅 Jadwal Penyewaan</h3>

                <div class="rincian">

                    <span>Tanggal Sewa</span>

                    <strong>

                        <?= date('d-m-Y',
                            strtotime($data['tgl_sewa'])) ?>

                    </strong>

                </div>

                <div class="rincian">

                    <span>Tanggal Kembali</span>

                    <strong>

                        <?= date('d-m-Y',
                            strtotime($data['tgl_kembali'])) ?>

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

                <div class="total-box">

                    <span>Total Biaya Penyewaan</span>

                    <h2>

                        Rp <?= number_format(
                            $data['total'], 0, ',', '.'
                        ) ?>

                    </h2>

                </div>

            </div>

        </div>

        <!-- Kolom kanan -->

        <div>

            <div class="card">

                <h3>🚘 Informasi Kendaraan</h3>

                <div class="mobil-image">

                    <?php if ($ada_foto): ?>

                        <img src="../gambar/<?= htmlspecialchars(rawurlencode($foto)) ?>"
                             alt="<?= htmlspecialchars($data['merk'] . ' ' . $data['tipe']) ?>">

                    <?php else: ?>

                        🚘

                        <small>Belum ada foto kendaraan</small>

                    <?php endif; ?>

                </div>

                <h2 class="nama-mobil">

                    <?= htmlspecialchars($data['merk']) ?>
                    <?= htmlspecialchars($data['tipe']) ?>

                </h2>

                <div class="rincian">

                    <span>Stok Saat Ini</span>

                    <strong class="<?= $data['stok'] > 0
                        ? 'stok-tersedia' : 'stok-habis' ?>">

                        <?= (int) $data['stok'] ?> Unit

                    </strong>

                </div>

            </div>

            <div class="card" id="konfirmasi">

                <h3>📋 Konfirmasi Pemesanan</h3>

                <?php if ($data['status'] === 'Menunggu'): ?>

                    <div class="info">

                        Periksa identitas pelanggan, persyaratan
                        penyewaan, dan stok kendaraan sebelum
                        memberikan persetujuan.

                    </div>

                    <?php if ($data['stok'] <= 0): ?>

                        <div class="info warning">

                            ⚠️ Stok kendaraan habis.
                            Pemesanan belum dapat disetujui.

                        </div>

                    <?php endif; ?>

                    <?php if (!$jadwal_valid): ?>

                        <div class="info warning">

                            ⚠️ Jadwal penyewaan sudah lewat
                            atau tidak valid.

                        </div>

                    <?php endif; ?>

                    <?php if ($jumlah_pelanggan === 0): ?>

                        <div class="info warning">

                            Data pelanggan dengan nomor HP tersebut
                            belum ditemukan pada tabel pelanggan.

                            <br><br>

                            Tambahkan data pelanggan setelah
                            melakukan verifikasi.

                        </div>

                        <a href="../pelanggan/tambah.php"
                           class="btn btn-primary full"
                           target="_blank"
                           rel="noopener noreferrer">

                            + Tambah Data Pelanggan

                        </a>

                        <a href="detail.php?id=<?= $id ?>#konfirmasi"
                           class="btn btn-secondary full"
                           style="margin-top:10px;">

                            Muat Ulang Data Pelanggan

                        </a>

                    <?php else: ?>

                        <form method="POST"
                              action="setujui.php"
                              onsubmit="return confirm('Setujui pemesanan ini? Transaksi akan dibuat dan stok mobil berkurang satu unit.');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden"
                                   name="id_pemesanan"
                                   value="<?= $id ?>">

                            <div class="form-group">

                                <label for="id_pelanggan">

                                    Pilih Data Pelanggan

                                </label>

                                <select name="id_pelanggan"
                                        id="id_pelanggan"
                                        required>

                                    <option value="">
                                        -- Pilih Pelanggan --
                                    </option>

                                    <?php foreach ($pelanggan as $p): ?>

                                        <option value="<?= (int) $p['id_pelanggan'] ?>">

                                            <?= htmlspecialchars($p['nama']) ?>
                                            -
                                            <?= htmlspecialchars($p['no_hp']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <label class="checkbox-group">

                                <input type="checkbox"
                                       name="verifikasi"
                                       value="1"
                                       required>

                                <span>

                                    Saya telah memeriksa identitas
                                    pelanggan dan persyaratan penyewaan.

                                </span>

                            </label>

                            <button type="submit"
                                    class="btn btn-setujui full"
                                    <?= !$bisa_disetujui ? 'disabled' : '' ?>>

                                ✓ Setujui Pemesanan

                            </button>

                        </form>

                    <?php endif; ?>

                    <form method="POST"
                          action="tolak.php"
                          class="form-tolak"
                          onsubmit="return confirm('Yakin ingin menolak pemesanan ini?');">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <input type="hidden"
                               name="id_pemesanan"
                               value="<?= $id ?>">

                        <button type="submit"
                                class="btn btn-tolak full">

                            ✕ Tolak Pemesanan

                        </button>

                    </form>

                <?php elseif ($data['status'] === 'Disetujui'): ?>

                    <div class="info">

                        ✓ Pemesanan telah disetujui oleh admin.

                    </div>

                    <?php if (!empty($data['id_transaksi'])): ?>

                        <a href="../transaksi/detail.php?id=<?= (int) $data['id_transaksi'] ?>"
                           class="btn btn-setujui full">

                            Lihat Detail Transaksi

                        </a>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="info">

                        Pemesanan telah ditolak oleh admin.
                        Tidak ada transaksi penyewaan yang dibuat.

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <div class="buttons">

        <a href="index.php" class="btn btn-secondary">
            ← Kembali ke Daftar Pemesanan
        </a>

        <a href="../index.php" class="btn btn-primary">
            Dashboard Admin
        </a>

    </div>

</main>

<footer>

    &copy; <?= date('Y') ?>
    Sistem Informasi Rental Mobil | Kelompok 1

</footer>

</body>
</html>
