
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

$filter = isset($_GET['status']) && is_string($_GET['status'])
    ? $_GET['status'] : 'semua';

if (!in_array($filter, [
    'semua', 'Menunggu', 'Disetujui', 'Ditolak'
], true)) {
    $filter = 'semua';
}

$ringkasan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN status = 'Menunggu' THEN 1 END) AS menunggu,
        COUNT(CASE WHEN status = 'Disetujui' THEN 1 END) AS disetujui,
        COUNT(CASE WHEN status = 'Ditolak' THEN 1 END) AS ditolak
    FROM pemesanan
"));

$sql = "
    SELECT pemesanan.*, mobil.merk, mobil.tipe
    FROM pemesanan
    JOIN mobil ON pemesanan.id_mobil = mobil.id_mobil
";

if ($filter !== 'semua') {
    $sql .= " WHERE pemesanan.status = ?";
}

$sql .= "
    ORDER BY
        CASE WHEN pemesanan.status = 'Menunggu'
        THEN 0 ELSE 1 END,
        pemesanan.id_pemesanan DESC
";

$stmt = mysqli_prepare($conn, $sql);

if ($filter !== 'semua') {
    mysqli_stmt_bind_param($stmt, "s", $filter);
}

mysqli_stmt_execute($stmt);

$data = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($data);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Pemesanan | Rental Mobil</title>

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
    max-width: 1500px;
    margin: auto;
    padding: 35px 25px;
    flex: 1;
}

.header {
    padding: 30px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.85);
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
    font-size: 32px;
    margin: 15px 0;
}

.header p {
    color: #ddd;
    line-height: 1.7;
}

.stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0,1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    padding: 24px;
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
    border-left: 5px solid #e63946;
    border-radius: 13px;
}

.stat-card span {
    font-size: 14px;
    color: #ddd;
}

.stat-card h2 {
    font-size: 32px;
    margin: 15px 0 0;
}

.stat-card.menunggu {
    border-left-color: #f59e0b;
}

.stat-card.disetujui {
    border-left-color: #22c55e;
}

.stat-card.ditolak {
    border-left-color: #ef4444;
}

.filter-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 22px;
    margin-bottom: 25px;
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
    border-radius: 13px;
}

.filter-card h3 {
    margin: 0 0 8px;
}

.filter-card small {
    color: #ccc;
}

.filter-form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

select {
    min-height: 44px;
    padding: 10px 15px;
    border: 1px solid #ccc;
    border-radius: 8px;
    background: #f8f8f8;
    color: #222;
    font-size: 14px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    color: white;
    font-size: 13px;
    font-weight: bold;
    font-family: Arial, sans-serif;
    text-decoration: none;
    cursor: pointer;
}

.btn-primary {
    background: #c1121f;
}

.btn-secondary {
    background: rgba(255,255,255,0.1);
    border: 1px solid #777;
}

.btn-detail {
    background: #2563eb;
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

.table-card {
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
    border-radius: 15px;
    overflow: hidden;
}

.table-header {
    padding: 22px;
    border-bottom: 1px solid #555;
}

.table-header h3 {
    margin: 0;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1150px;
    border-collapse: collapse;
}

th {
    padding: 17px 15px;
    background: #c1121f;
    color: white;
    text-align: left;
    font-size: 13px;
    white-space: nowrap;
}

td {
    padding: 18px 15px;
    border-bottom: 1px solid #444;
    font-size: 14px;
    vertical-align: middle;
}

tbody tr:hover {
    background: rgba(255,255,255,0.05);
}

.nama {
    font-weight: bold;
    margin-bottom: 7px;
    overflow-wrap: anywhere;
}

.no-hp {
    color: #ccc;
    font-size: 12px;
}

.tanggal {
    white-space: nowrap;
    line-height: 1.8;
}

.tanggal small {
    color: #ccc;
}

.total {
    color: #ffb3b9;
    font-weight: bold;
    white-space: nowrap;
}

.status {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.status-menunggu {
    color: #fde68a;
    background: rgba(245,158,11,0.15);
    border: 1px solid #f59e0b;
}

.status-disetujui {
    color: #86efac;
    background: rgba(34,197,94,0.15);
    border: 1px solid #22c55e;
}

.status-ditolak {
    color: #fca5a5;
    background: rgba(239,68,68,0.15);
    border: 1px solid #ef4444;
}

.aksi {
    display: flex;
    align-items: center;
    gap: 8px;
}

.aksi form {
    margin: 0;
}

.kosong {
    padding: 45px 20px;
    text-align: center;
}

.kosong p {
    color: #ccc;
}

.info {
    padding: 20px;
    margin-top: 25px;
    background: rgba(20,20,20,0.85);
    border: 1px solid #555;
    border-left: 4px solid #e63946;
    border-radius: 12px;
    color: #ddd;
    font-size: 14px;
    line-height: 1.8;
}

footer {
    text-align: center;
    padding: 25px;
    background: rgba(10,10,10,0.95);
    color: #ccc;
    font-size: 13px;
}

@media (max-width: 900px) {

    .stat-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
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

    .stat-grid {
        gap: 12px;
    }

    .stat-card {
        padding: 18px 15px;
    }

    .stat-card span {
        font-size: 12px;
    }

    .stat-card h2 {
        font-size: 26px;
    }

    .filter-form {
        width: 100%;
    }

    .filter-form select {
        width: 100%;
    }

    .filter-form .btn {
        flex: 1;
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

    <a href="../index.php" class="btn btn-secondary">
        ← Kembali ke Dashboard
    </a>

</nav>

<main class="container">

    <div class="header">

        <div class="label">
            MANAJEMEN PEMESANAN
        </div>

        <h1>Data Pemesanan Pelanggan</h1>

        <p>
            Kelola pengajuan pemesanan kendaraan
            yang dikirimkan pelanggan melalui website.
        </p>

    </div>

    <div class="stat-grid">

        <div class="stat-card">
            <span>📋 Total Pemesanan</span>
            <h2><?= (int) $ringkasan['total'] ?></h2>
        </div>

        <div class="stat-card menunggu">
            <span>⏳ Menunggu</span>
            <h2><?= (int) $ringkasan['menunggu'] ?></h2>
        </div>

        <div class="stat-card disetujui">
            <span>✓ Disetujui</span>
            <h2><?= (int) $ringkasan['disetujui'] ?></h2>
        </div>

        <div class="stat-card ditolak">
            <span>✕ Ditolak</span>
            <h2><?= (int) $ringkasan['ditolak'] ?></h2>
        </div>

    </div>

    <div class="filter-card">

        <div>
            <h3>Filter Pemesanan</h3>
            <small>Menampilkan <?= $jumlah ?> data pemesanan</small>
        </div>

        <form method="GET" action="index.php" class="filter-form">

            <select name="status" aria-label="Filter status">

                <option value="semua"
                    <?= $filter === 'semua' ? 'selected' : '' ?>>
                    Semua Status
                </option>

                <option value="Menunggu"
                    <?= $filter === 'Menunggu' ? 'selected' : '' ?>>
                    Menunggu
                </option>

                <option value="Disetujui"
                    <?= $filter === 'Disetujui' ? 'selected' : '' ?>>
                    Disetujui
                </option>

                <option value="Ditolak"
                    <?= $filter === 'Ditolak' ? 'selected' : '' ?>>
                    Ditolak
                </option>

            </select>

            <button type="submit" class="btn btn-primary">
                Tampilkan
            </button>

            <a href="index.php" class="btn btn-secondary">
                Reset
            </a>

        </form>

    </div>

    <div class="table-card">

        <div class="table-header">
            <h3>📋 Daftar Pemesanan</h3>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Pelanggan</th>
                        <th>Mobil</th>
                        <th>Tanggal Pesan</th>
                        <th>Jadwal Sewa</th>
                        <th>Lama Sewa</th>
                        <th>Total Biaya</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($jumlah === 0): ?>

                    <tr>
                        <td colspan="9" class="kosong">

                            <h3>Belum Ada Pemesanan</h3>

                            <p>
                                Tidak ada data pemesanan
                                yang sesuai dengan filter.
                            </p>

                        </td>
                    </tr>

                <?php endif; ?>

                <?php $no = 1; ?>

                <?php while ($row = mysqli_fetch_assoc($data)): ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>

                            <div class="nama">
                                <?= htmlspecialchars($row['nama']) ?>
                            </div>

                            <div class="no-hp">
                                <?= htmlspecialchars($row['no_hp']) ?>
                            </div>

                        </td>

                        <td>

                            <?= htmlspecialchars($row['merk']) ?>
                            <?= htmlspecialchars($row['tipe']) ?>

                        </td>

                        <td class="tanggal">

                            <?= date('d-m-Y',
                                strtotime($row['tanggal_pesan'])) ?>

                        </td>

                        <td class="tanggal">

                            <small>Mulai:</small>

                            <?= date('d-m-Y',
                                strtotime($row['tgl_sewa'])) ?>

                            <br>

                            <small>Kembali:</small>

                            <?= date('d-m-Y',
                                strtotime($row['tgl_kembali'])) ?>

                        </td>

                        <td>

                            <?= (int) $row['lama_sewa'] ?> Hari

                        </td>

                        <td class="total">

                            Rp <?= number_format(
                                $row['total'], 0, ',', '.'
                            ) ?>

                        </td>

                        <td>

                            <span class="status status-<?= strtolower(
                                htmlspecialchars($row['status'])
                            ) ?>">

                                <?= htmlspecialchars($row['status']) ?>

                            </span>

                        </td>

                        <td>

                            <div class="aksi">

                                <a href="detail.php?id=<?= (int) $row['id_pemesanan'] ?>"
                                   class="btn btn-detail">

                                    Detail

                                </a>

                                <?php if ($row['status'] === 'Menunggu'): ?>

                                    <a href="detail.php?id=<?= (int) $row['id_pemesanan'] ?>#konfirmasi"
                                       class="btn btn-setujui">

                                        Setujui

                                    </a>

                                    <form method="POST"
                                          action="tolak.php"
                                          onsubmit="return confirm('Yakin ingin menolak pemesanan ini?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                               name="id_pemesanan"
                                               value="<?= (int) $row['id_pemesanan'] ?>">

                                        <button type="submit"
                                                class="btn btn-tolak">

                                            Tolak

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="info">

        <strong>ℹ️ Informasi Pemesanan</strong>

        <p>
            Pemesanan dengan status Menunggu belum
            tercatat sebagai transaksi penyewaan.
            Periksa data pelanggan sebelum menyetujui pemesanan.
            Stok mobil akan berkurang setelah persetujuan berhasil.
        </p>

    </div>

</main>

<footer>

    &copy; <?= date('Y') ?>
    Sistem Informasi Rental Mobil | Kelompok 1

</footer>

</body>
</html>
