
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

$query = mysqli_query($conn, "
    SELECT transaksi.*, pelanggan.nama
    FROM transaksi
    LEFT JOIN pelanggan
    ON transaksi.id_pelanggan = pelanggan.id_pelanggan
    ORDER BY transaksi.id_transaksi DESC
");

$jumlah = mysqli_num_rows($query);

$ringkasan = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(CASE WHEN status = 'Disewa' THEN 1 END) AS disewa,
        COUNT(CASE WHEN status = 'Dikembalikan' THEN 1 END) AS kembali
    FROM transaksi
"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Transaksi | Rental Mobil</title>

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

        /* Background mobil tetap sama */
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
            background: rgba(0,0,0,0.35);
            z-index: -1;
        }

        /* Navigasi atas */
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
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
            margin-top: 4px;
            font-size: 12px;
            color: #ddd;
        }

        .btn-dashboard {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.25);
            color: white;
            text-decoration: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-dashboard:hover {
            background: rgba(255,255,255,0.25);
        }

        /* Konten utama */
        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 35px 25px;
            flex: 1;
        }

        /* Judul halaman */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            padding: 28px;
            margin-bottom: 25px;
            background: rgba(20,20,20,0.70);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-left: 5px solid #e63946;
            border-radius: 16px;
        }

        .label-halaman {
            color: #ffb3b9;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .header h1 {
            margin: 0 0 10px;
            font-size: 30px;
        }

        .header p {
            margin: 0;
            color: #eee;
            font-size: 14px;
            line-height: 1.7;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 44px;
            padding: 13px 20px;
            border-radius: 9px;
            background: #c1121f;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: 0.2s;
        }

        .btn:hover {
            background: #a50f1b;
        }

        /* Ringkasan transaksi */
        .ringkasan {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 22px;
            background: rgba(20,20,20,0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 15px;
            border-left: 4px solid #e63946;
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }

        .stat-card.disewa {
            border-left-color: #f59e0b;
        }

        .stat-card.kembali {
            border-left-color: #22c55e;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(230,57,70,0.18);
            border-radius: 12px;
            font-size: 25px;
        }

        .disewa .stat-icon {
            background: rgba(245,158,11,0.18);
        }

        .kembali .stat-icon {
            background: rgba(34,197,94,0.18);
        }

        .stat-label {
            color: #ddd;
            font-size: 13px;
            line-height: 1.5;
        }

        .stat-angka {
            margin-top: 5px;
            font-size: 30px;
            font-weight: bold;
        }

        /* Kotak tabel */
        .card {
            min-width: 0;
            padding: 25px;
            background: rgba(20,20,20,0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 21px;
        }

        .jumlah {
            padding: 9px 14px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
        }

        /* Tabel responsif */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            scrollbar-color: #e63946 #333;
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        th, td {
            padding: 17px 14px;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            font-size: 14px;
        }

        th {
            background: rgba(0,0,0,0.55);
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        td {
            color: #f5f5f5;
            line-height: 1.6;
        }

        tbody tr:nth-child(even) {
            background: rgba(255,255,255,0.04);
        }

        tbody tr:hover {
            background: rgba(255,255,255,0.08);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .nama {
            min-width: 130px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .tanggal {
            white-space: nowrap;
        }

        .total {
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        /* Status transaksi */
        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-disewa {
            background: rgba(245,158,11,0.18);
            border: 1px solid rgba(245,158,11,0.5);
            color: #ffda85;
        }

        .status-kembali {
            background: rgba(34,197,94,0.18);
            border: 1px solid rgba(34,197,94,0.5);
            color: #a7f3b8;
        }

        .status-lain {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            color: #eee;
        }

        /* Tombol aksi */
        .aksi {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .aksi form {
            margin: 0;
        }

        .btn-detail,
        .btn-kembali {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 14px;
            border-radius: 8px;
            color: white;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            border: none;
        }

        .btn-detail {
            background: #1d4ed8;
        }

        .btn-detail:hover {
            background: #1e40af;
        }

        .btn-kembali {
            background: #15803d;
        }

        .btn-kembali:hover {
            background: #166534;
        }

        /* Jika belum ada transaksi */
        .kosong {
            text-align: center;
            padding: 40px 20px;
            color: #ddd;
            line-height: 1.8;
        }

        .info-geser {
            display: none;
            font-size: 12px;
            color: #ddd;
            margin: 0 0 12px;
        }

        a:focus-visible,
        button:focus-visible,
        .table-responsive:focus-visible {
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
            background: rgba(0,0,0,0.3);
        }

        @media screen and (max-width: 1200px) {

            .info-geser {
                display: block;
            }

            th, td {
                padding: 14px 12px;
            }
        }

        /* Tampilan tablet */
        @media screen and (max-width: 850px) {

            nav {
                padding: 15px 20px;
            }

            .brand h2 {
                font-size: 20px;
            }

            .container {
                padding: 22px 16px;
            }

            .header {
                padding: 22px;
                margin-bottom: 20px;
            }

            .header h1 {
                font-size: 26px;
            }

            .ringkasan {
                gap: 12px;
            }

            .stat-card {
                padding: 15px;
                gap: 10px;
            }

            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }

            .stat-angka {
                font-size: 25px;
            }

            .card {
                padding: 18px;
            }
        }

        /* Tampilan HP */
        @media screen and (max-width: 600px) {

            .btn-dashboard {
                width: 100%;
            }

            .header {
                flex-direction: column;
                align-items: stretch;
                padding: 22px 18px;
            }

            .header h1 {
                font-size: 25px;
            }

            .header p {
                font-size: 13px;
            }

            .header .btn {
                width: 100%;
            }

            .ringkasan {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .stat-card:first-child {
                grid-column: 1 / -1;
            }

            .stat-card {
                padding: 15px;
                flex-wrap: wrap;
            }

            .stat-label {
                font-size: 12px;
            }

            .card {
                padding: 15px;
                border-radius: 14px;
            }

            .card-header h2 {
                font-size: 18px;
            }

            .jumlah {
                font-size: 12px;
            }

            footer {
                font-size: 12px;
            }
        }

        @media screen and (max-width: 340px) {

            .ringkasan {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

<nav>

    <div class="brand">

        <div class="logo" aria-hidden="true">
            🚘
        </div>

        <div>
            <h2>Rental Mobil</h2>
            <small>Sistem Informasi Rental</small>
        </div>

    </div>

    <a href="../index.php" class="btn-dashboard">
        ← Kembali ke Dashboard
    </a>

</nav>

<main class="container">

    <div class="header">

        <div>

            <div class="label-halaman">
                TRANSAKSI RENTAL
            </div>

            <h1>Data Transaksi</h1>

            <p>
                Kelola transaksi penyewaan dan pengembalian
                kendaraan dalam sistem rental mobil.
            </p>

        </div>

        <a class="btn" href="tambah.php">
            + Tambah Transaksi
        </a>

    </div>

    <!-- Ringkasan transaksi -->
    <div class="ringkasan">

        <div class="stat-card">

            <div class="stat-icon" aria-hidden="true">
                📋
            </div>

            <div>

                <div class="stat-label">
                    Total Transaksi
                </div>

                <div class="stat-angka">
                    <?= $jumlah ?>
                </div>

            </div>

        </div>

        <div class="stat-card disewa">

            <div class="stat-icon" aria-hidden="true">
                🔑
            </div>

            <div>

                <div class="stat-label">
                    Sedang Disewa
                </div>

                <div class="stat-angka">
                    <?= (int) $ringkasan['disewa'] ?>
                </div>

            </div>

        </div>

        <div class="stat-card kembali">

            <div class="stat-icon" aria-hidden="true">
                ✅
            </div>

            <div>

                <div class="stat-label">
                    Dikembalikan
                </div>

                <div class="stat-angka">
                    <?= (int) $ringkasan['kembali'] ?>
                </div>

            </div>

        </div>

    </div>

    <!-- Tabel transaksi -->
    <div class="card">

        <div class="card-header">

            <h2>Daftar Transaksi</h2>

            <div class="jumlah">
                Total: <?= $jumlah ?> Transaksi
            </div>

        </div>

        <p class="info-geser">
            ↔ Geser tabel ke samping untuk melihat semua data.
        </p>

        <div class="table-responsive"
             tabindex="0"
             role="region"
             aria-label="Tabel data transaksi">

            <table>

                <thead>

                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Tanggal Transaksi</th>
                        <th scope="col">Tanggal Sewa</th>
                        <th scope="col">Rencana Kembali</th>
                        <th scope="col">Total Biaya</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($jumlah == 0): ?>

                        <tr>

                            <td colspan="8" class="kosong">
                                Belum ada data transaksi.<br>
                                Silakan tambahkan transaksi baru.
                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($query)):
                    ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td class="nama">
                            <?= htmlspecialchars($row['nama'] ?? '-') ?>
                        </td>

                        <td class="tanggal">
                            <?= htmlspecialchars($row['tanggal']) ?>
                        </td>

                        <td class="tanggal">
                            <?= htmlspecialchars($row['tgl_sewa']) ?>
                        </td>

                        <td class="tanggal">
                            <?= htmlspecialchars($row['tgl_kembali']) ?>
                        </td>

                        <td class="total">
                            Rp <?= number_format($row['total'], 0, ',', '.') ?>
                        </td>

                        <td>

                            <?php if ($row['status'] == 'Disewa'): ?>

                                <span class="status status-disewa">
                                    ● Disewa
                                </span>

                            <?php elseif ($row['status'] == 'Dikembalikan'): ?>

                                <span class="status status-kembali">
                                    ✓ Dikembalikan
                                </span>

                            <?php else: ?>

                                <span class="status status-lain">
                                    <?= htmlspecialchars($row['status'] ?? '-') ?>
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <div class="aksi">

                                <a class="btn-detail"
                                   href="detail.php?id=<?= (int) $row['id_transaksi'] ?>">

                                    Detail

                                </a>

                                <?php if ($row['status'] == 'Disewa'): ?>

                                    <form action="kembali.php"
                                          method="POST"
                                          onsubmit="return confirm('Yakin mobil sudah dikembalikan? Stok mobil akan bertambah.')">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int) $row['id_transaksi'] ?>">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <button type="submit"
                                                class="btn-kembali">

                                            Kembalikan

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

</main>

<footer>
    &copy; <?= date('Y') ?> Sistem Informasi Rental Mobil
    | Kelompok 1
</footer>

</body>
</html>
