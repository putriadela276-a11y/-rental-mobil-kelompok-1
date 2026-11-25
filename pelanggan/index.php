
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

$result = mysqli_query($conn,
    "SELECT * FROM pelanggan ORDER BY id_pelanggan DESC");

$jumlah = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pelanggan | Rental Mobil</title>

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
            max-width: 1250px;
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

        /* Tombol tambah pelanggan */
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
            min-width: 850px;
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

        /* Nama pelanggan */
        .profil {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 140px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 50%;
            font-size: 18px;
        }

        .nama {
            font-weight: bold;
            color: white;
            overflow-wrap: anywhere;
        }

        .identitas,
        .telepon {
            white-space: nowrap;
        }

        .alamat {
            min-width: 180px;
            max-width: 280px;
            overflow-wrap: anywhere;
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

        .btn-edit,
        .btn-hapus {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 10px 15px;
            border-radius: 8px;
            color: white;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }

        .btn-edit {
            background: #1d4ed8;
        }

        .btn-edit:hover {
            background: #1e40af;
        }

        .btn-hapus {
            background: #c1121f;
        }

        .btn-hapus:hover {
            background: #a50f1b;
        }

        /* Jika belum ada data */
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

        /* Tampilan tablet */
        @media screen and (max-width: 1000px) {

            .info-geser {
                display: block;
            }

            th, td {
                padding: 14px 12px;
            }
        }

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

            .logo {
                width: 42px;
                height: 42px;
            }

            footer {
                font-size: 12px;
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
                MASTER DATA
            </div>

            <h1>Data Pelanggan</h1>

            <p>
                Kelola informasi pelanggan yang terdaftar
                dalam sistem penyewaan mobil.
            </p>

        </div>

        <a class="btn" href="tambah.php">
            + Tambah Pelanggan
        </a>

    </div>

    <div class="card">

        <div class="card-header">

            <h2>Daftar Pelanggan</h2>

            <div class="jumlah">
                Total: <?= $jumlah ?> Pelanggan
            </div>

        </div>

        <p class="info-geser">
            ↔ Geser tabel ke samping untuk melihat semua data.
        </p>

        <div class="table-responsive"
             tabindex="0"
             role="region"
             aria-label="Tabel data pelanggan">

            <table>

                <thead>

                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama Pelanggan</th>
                        <th scope="col">No. KTP</th>
                        <th scope="col">Alamat</th>
                        <th scope="col">No. HP</th>
                        <th scope="col">Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($jumlah == 0): ?>

                    <tr>

                        <td colspan="6" class="kosong">
                            Belum ada data pelanggan.<br>
                            Silakan tambahkan pelanggan baru.
                        </td>

                    </tr>

                    <?php endif; ?>

                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($result)):
                    ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>

                            <div class="profil">

                                <div class="avatar" aria-hidden="true">
                                    👤
                                </div>

                                <span class="nama">
                                    <?= htmlspecialchars($row['nama']) ?>
                                </span>

                            </div>

                        </td>

                        <td class="identitas">
                            <?= htmlspecialchars($row['no_identitas'] ?? '') ?>
                        </td>

                        <td class="alamat">
                            <?= htmlspecialchars($row['alamat'] ?? '') ?>
                        </td>

                        <td class="telepon">
                            <?= htmlspecialchars($row['no_hp'] ?? '') ?>
                        </td>

                        <td>

                            <div class="aksi">

                                <a class="btn-edit"
                                   href="edit.php?id=<?= (int) $row['id_pelanggan'] ?>">

                                    Edit

                                </a>

                                <form action="hapus.php"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int) $row['id_pelanggan'] ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                    <button type="submit"
                                            class="btn-hapus">

                                        Hapus

                                    </button>

                                </form>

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
