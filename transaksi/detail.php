
<?php
require_once '../config/auth.php';
include '../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);

$query = mysqli_query($conn, "
    SELECT transaksi.*, pelanggan.nama
    FROM transaksi
    JOIN pelanggan
    ON transaksi.id_pelanggan = pelanggan.id_pelanggan
    WHERE transaksi.id_transaksi = $id
");

$data = mysqli_fetch_assoc($query);

if (!$data) {
    http_response_code(404);
    die("Transaksi tidak ditemukan.
         <a href='index.php'>Kembali</a>");
}

$detail = mysqli_query($conn, "
    SELECT detail_transaksi.*, mobil.merk, mobil.tipe
    FROM detail_transaksi
    JOIN mobil
    ON detail_transaksi.id_mobil = mobil.id_mobil
    WHERE detail_transaksi.id_transaksi = $id
");

$nomor_nota = "TRX-" . str_pad(
    $id, 5, "0", STR_PAD_LEFT
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Transaksi | Rental Mobil</title>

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

        .btn-kembali {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 9px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-kembali:hover {
            background: rgba(255,255,255,0.25);
        }

        /* Konten utama */
        .container {
            width: 100%;
            max-width: 1050px;
            margin: 0 auto;
            padding: 40px 25px;
            flex: 1;
        }

        /* Kotak nota */
        .card {
            width: 100%;
            padding: 35px;
            background: rgba(20,20,20,0.78);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-top: 4px solid #e63946;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }

        /* Header nota */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            padding-bottom: 25px;
            margin-bottom: 28px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .judul-nota {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header-icon {
            width: 65px;
            height: 65px;
            flex-shrink: 0;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .label-halaman {
            color: #ffb3b9;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .header p {
            margin: 0;
            color: #ddd;
            font-size: 14px;
            line-height: 1.7;
        }

        .nomor-nota {
            padding: 15px 20px;
            background: rgba(230,57,70,0.12);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 10px;
            text-align: right;
        }

        .nomor-nota small {
            display: block;
            color: #ffb3b9;
            font-size: 11px;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .nomor-nota strong {
            font-size: 21px;
        }

        /* Informasi transaksi */
        .informasi {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 28px;
        }

        .info-card {
            min-width: 0;
            padding: 22px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 12px;
        }

        .info-card h3 {
            margin: 0 0 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            font-size: 17px;
        }

        .info-item {
            margin-bottom: 18px;
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .info-label {
            display: block;
            color: #ccc;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .info-value {
            font-size: 16px;
            font-weight: bold;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* Status transaksi */
        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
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

        /* Rincian kendaraan */
        .judul-bagian {
            margin: 0 0 18px;
            font-size: 20px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            scrollbar-color: #e63946 #333;
        }

        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }

        th, td {
            padding: 17px 15px;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            font-size: 14px;
        }

        th {
            background: rgba(0,0,0,0.55);
            font-weight: bold;
            white-space: nowrap;
        }

        td {
            line-height: 1.6;
        }

        tbody tr:nth-child(even) {
            background: rgba(255,255,255,0.04);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .subtotal {
            font-weight: bold;
            white-space: nowrap;
        }

        .kosong {
            text-align: center;
            padding: 25px;
            color: #ddd;
        }

        .info-geser {
            display: none;
            color: #ddd;
            font-size: 12px;
            margin-bottom: 12px;
        }

        /* Total biaya */
        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding: 25px;
            margin-top: 25px;
            background: rgba(193,18,31,0.2);
            border: 1px solid rgba(230,57,70,0.6);
            border-radius: 12px;
        }

        .total-label {
            color: #ffb3b9;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .total-angka {
            font-size: 30px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .catatan {
            margin-top: 25px;
            padding: 15px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #eee;
            font-size: 13px;
            line-height: 1.7;
        }

        /* Tombol aksi */
        .aksi {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 28px;
            padding-top: 25px;
            border-top: 1px solid rgba(255,255,255,0.2);
        }

        .btn-cetak,
        .btn-batal {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 48px;
            padding: 13px 24px;
            border-radius: 10px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-cetak {
            border: none;
            background: #c1121f;
            color: white;
        }

        .btn-cetak:hover {
            background: #a50f1b;
        }

        .btn-batal {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
        }

        .btn-batal:hover {
            background: rgba(255,255,255,0.25);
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

        /* Tampilan tablet */
        @media screen and (max-width: 850px) {

            nav {
                padding: 15px 20px;
            }

            .container {
                padding: 25px 18px;
            }

            .card {
                padding: 28px;
            }

            .header h1 {
                font-size: 25px;
            }

            .info-geser {
                display: block;
            }
        }

        /* Tampilan HP */
        @media screen and (max-width: 600px) {

            .brand h2 {
                font-size: 20px;
            }

            .btn-kembali {
                width: 100%;
            }

            .container {
                padding: 22px 15px;
            }

            .card {
                padding: 22px 18px;
                border-radius: 16px;
            }

            .judul-nota {
                align-items: flex-start;
                gap: 12px;
            }

            .header-icon {
                width: 48px;
                height: 48px;
                font-size: 24px;
                border-radius: 12px;
            }

            .header h1 {
                font-size: 23px;
            }

            .header p {
                font-size: 13px;
            }

            .label-halaman {
                font-size: 10px;
            }

            .nomor-nota {
                width: 100%;
                text-align: left;
            }

            .informasi {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .info-card {
                padding: 18px;
            }

            .total {
                padding: 18px;
                flex-direction: column;
                align-items: flex-start;
            }

            .total-angka {
                font-size: 26px;
            }

            .aksi {
                flex-direction: column;
            }

            .btn-cetak,
            .btn-batal {
                width: 100%;
            }

            footer {
                font-size: 12px;
            }
        }

        /* Tampilan khusus saat cetak nota */
        @page {
            size: A4;
            margin: 15mm;
        }

        @media print {

            body {
                display: block;
                background: white !important;
                color: black !important;
            }

            body::before,
            body::after,
            nav,
            footer,
            .aksi,
            .info-geser,
            .header-icon {
                display: none !important;
            }

            .container {
                width: 100%;
                max-width: none;
                padding: 0;
                margin: 0;
            }

            .card {
                background: white !important;
                color: black !important;
                border: 1px solid #ccc;
                border-top: 4px solid #c1121f;
                border-radius: 0;
                box-shadow: none;
                backdrop-filter: none;
                padding: 20px;
            }

            .header {
                border-bottom: 1px solid #ccc;
            }

            .header p,
            .label-halaman,
            .nomor-nota small,
            .info-label,
            .total-label,
            .catatan {
                color: #333 !important;
            }

            .informasi {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .info-card,
            .nomor-nota,
            .catatan,
            .total {
                background: white !important;
                color: black !important;
                border: 1px solid #ccc;
            }

            .info-card h3 {
                border-bottom: 1px solid #ccc;
            }

            .status {
                background: white !important;
                color: black !important;
                border: 1px solid #777;
            }

            .table-responsive {
                overflow: visible;
                border: 1px solid #ccc;
            }

            table {
                min-width: 0;
                width: 100%;
            }

            th {
                background: #eee !important;
                color: black !important;
            }

            td, th {
                border-bottom: 1px solid #ccc;
                padding: 10px;
                font-size: 12px;
            }

            .info-card,
            .total,
            tr {
                break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }

            .total-angka {
                font-size: 25px;
                color: black;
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

    <a href="index.php" class="btn-kembali">
        ← Kembali ke Data Transaksi
    </a>

</nav>

<main class="container">

    <div class="card">

        <!-- Header nota -->
        <div class="header">

            <div class="judul-nota">

                <div class="header-icon" aria-hidden="true">
                    🧾
                </div>

                <div>

                    <div class="label-halaman">
                        TRANSAKSI RENTAL
                    </div>

                    <h1>Detail Transaksi</h1>

                    <p>
                        Nota penyewaan kendaraan
                        Rental Mobil Kelompok 1.
                    </p>

                </div>

            </div>

            <div class="nomor-nota">

                <small>NOMOR TRANSAKSI</small>

                <strong>
                    <?= htmlspecialchars($nomor_nota) ?>
                </strong>

            </div>

        </div>

        <!-- Informasi pelanggan dan jadwal -->
        <div class="informasi">

            <div class="info-card">

                <h3>Informasi Pelanggan</h3>

                <div class="info-item">

                    <span class="info-label">
                        Nama Pelanggan
                    </span>

                    <div class="info-value">
                        <?= htmlspecialchars($data['nama']) ?>
                    </div>

                </div>

                <div class="info-item">

                    <span class="info-label">
                        ID Transaksi
                    </span>

                    <div class="info-value">
                        <?= (int) $data['id_transaksi'] ?>
                    </div>

                </div>

                <div class="info-item">

                    <span class="info-label">
                        Status Penyewaan
                    </span>

                    <?php if ($data['status'] == 'Disewa'): ?>

                        <span class="status status-disewa">
                            ● Disewa
                        </span>

                    <?php elseif ($data['status'] == 'Dikembalikan'): ?>

                        <span class="status status-kembali">
                            ✓ Dikembalikan
                        </span>

                    <?php else: ?>

                        <span class="status status-lain">
                            <?= htmlspecialchars($data['status'] ?? '-') ?>
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <div class="info-card">

                <h3>Jadwal Penyewaan</h3>

                <div class="info-item">

                    <span class="info-label">
                        Tanggal Transaksi
                    </span>

                    <div class="info-value">
                        <?= htmlspecialchars($data['tanggal']) ?>
                    </div>

                </div>

                <div class="info-item">

                    <span class="info-label">
                        Tanggal Sewa
                    </span>

                    <div class="info-value">
                        <?= htmlspecialchars($data['tgl_sewa']) ?>
                    </div>

                </div>

                <div class="info-item">

                    <span class="info-label">
                        Rencana Tanggal Kembali
                    </span>

                    <div class="info-value">
                        <?= htmlspecialchars($data['tgl_kembali']) ?>
                    </div>

                </div>

            </div>

        </div>

        <!-- Rincian kendaraan -->
        <h3 class="judul-bagian">
            Rincian Kendaraan
        </h3>

        <p class="info-geser">
            ↔ Geser tabel ke samping untuk melihat semua data.
        </p>

        <div class="table-responsive"
             tabindex="0"
             role="region"
             aria-label="Rincian kendaraan">

            <table>

                <thead>

                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Merk</th>
                        <th scope="col">Tipe</th>
                        <th scope="col">Lama Sewa</th>
                        <th scope="col">Subtotal</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($detail) == 0): ?>

                        <tr>
                            <td colspan="5" class="kosong">
                                Rincian kendaraan tidak ditemukan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($detail)):
                    ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <?= htmlspecialchars($row['merk']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['tipe']) ?>
                        </td>

                        <td>
                            <?= (int) $row['lama_sewa'] ?> Hari
                        </td>

                        <td class="subtotal">

                            Rp <?= number_format(
                                $row['subtotal'], 0, ',', '.'
                            ) ?>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        </div>

        <!-- Total biaya -->
        <div class="total">

            <div class="total-label">
                TOTAL BIAYA PENYEWAAN
            </div>

            <div class="total-angka">

                Rp <?= number_format(
                    $data['total'], 0, ',', '.'
                ) ?>

            </div>

        </div>

        <div class="catatan">

            Terima kasih telah menggunakan layanan Rental Mobil.
            Nota ini merupakan rincian transaksi penyewaan kendaraan
            yang tercatat dalam sistem, bukan bukti pelunasan pembayaran.

        </div>

        <!-- Tombol aksi -->
        <div class="aksi">

            <button type="button"
                    class="btn-cetak"
                    onclick="window.print()">

                🖨️ Cetak Nota

            </button>

            <a href="index.php" class="btn-batal">
                Kembali
            </a>

        </div>

    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> Sistem Informasi Rental Mobil
    | Kelompok 1
</footer>

</body>
</html>
