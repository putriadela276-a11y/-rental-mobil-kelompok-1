
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
require_once '../config/validasi.php';
include '../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);
$pesan = '';

$result = mysqli_query($conn,
    "SELECT * FROM pelanggan WHERE id_pelanggan = $id");

$data = mysqli_fetch_assoc($result);

if (!$data) {
    http_response_code(404);
    exit("Data pelanggan tidak ditemukan.");
}

$nama = $data['nama'] ?? '';
$ktp = $data['no_identitas'] ?? '';
$alamat = $data['alamat'] ?? '';
$no_hp = $data['no_hp'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();

    $nama = $_POST['nama'] ?? '';
    $ktp = $_POST['no_identitas'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $no_hp = $_POST['no_hp'] ?? '';

    if (!is_string($nama) || !is_string($ktp) ||
        !is_string($alamat) || !is_string($no_hp)) {

        http_response_code(400);
        exit("Data tidak valid.");
    }

    $pesan = validasi_pelanggan($nama, $ktp, $alamat, $no_hp);

    if ($pesan === '') {

        $nama = trim($nama);
        $alamat = trim($alamat);

        try {

            $stmt = mysqli_prepare($conn,
                "UPDATE pelanggan
                 SET nama=?, no_identitas=?, alamat=?, no_hp=?
                 WHERE id_pelanggan=?");

            mysqli_stmt_bind_param($stmt, "ssssi",
                $nama, $ktp, $alamat, $no_hp, $id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php");
                exit;
            }

            $pesan = "Gagal mengubah data pelanggan.";

        } catch (mysqli_sql_exception $e) {

            error_log("Gagal mengubah data pelanggan. Kode: " . $e->getCode());
            $pesan = "Gagal mengubah data pelanggan.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Pelanggan | Rental Mobil</title>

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
            max-width: 850px;
            margin: 0 auto;
            padding: 40px 25px;
            flex: 1;
        }

        /* Kotak form */
        .card {
            width: 100%;
            padding: 35px;
            background: rgba(20,20,20,0.78);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-top: 4px solid #e63946;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        }

        /* Judul halaman */
        .header {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 25px;
            margin-bottom: 25px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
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
            font-size: 30px;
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

        /* Identitas pelanggan */
        .identitas-pelanggan {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 16px;
            margin-bottom: 28px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
        }

        .profil {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .avatar {
            width: 45px;
            height: 45px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 50%;
            font-size: 22px;
        }

        .identitas-pelanggan small {
            display: block;
            color: #ddd;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .identitas-pelanggan strong {
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .id-pelanggan {
            padding: 8px 12px;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 8px;
            color: #ffb3b9;
            font-size: 13px;
            font-weight: bold;
        }

        /* Form dua kolom */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

        .form-group {
            min-width: 0;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            margin-bottom: 10px;
            color: white;
            font-size: 15px;
            font-weight: bold;
        }

        .wajib {
            color: #ffb3b9;
        }

        input[type="text"],
        input[type="tel"],
        textarea {
            width: 100%;
            min-height: 50px;
            padding: 14px 15px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            background: rgba(255,255,255,0.95);
            color: #222;
            font-size: 16px;
            font-family: Arial, sans-serif;
            outline: none;
            transition: 0.2s;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
            line-height: 1.6;
        }

        input:focus,
        textarea:focus {
            border-color: #e63946;
            box-shadow: 0 0 0 3px rgba(230,57,70,0.25);
        }

        .keterangan {
            display: block;
            margin-top: 8px;
            color: #ddd;
            font-size: 12px;
            line-height: 1.6;
        }

        /* Informasi form */
        .info {
            margin-top: 28px;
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

        .btn-simpan,
        .btn-batal {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 48px;
            padding: 13px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-simpan {
            border: none;
            background: #c1121f;
            color: white;
        }

        .btn-simpan:hover {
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
        button:focus-visible {
            outline: 3px solid white;
            outline-offset: 3px;
        }

        /* Pesan validasi */
        .pesan {
            padding: 15px;
            margin-bottom: 25px;
            background: rgba(193,18,31,0.25);
            border: 1px solid #e63946;
            border-radius: 10px;
            color: #ffd5d8;
            font-size: 14px;
            line-height: 1.7;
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

            .header {
                gap: 12px;
                align-items: flex-start;
                margin-bottom: 22px;
                padding-bottom: 22px;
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

            .form-grid {
                grid-template-columns: 1fr;
                gap: 22px;
            }

            .aksi {
                flex-direction: column;
            }

            .btn-simpan,
            .btn-batal {
                width: 100%;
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

    <a href="index.php" class="btn-kembali">
        ← Kembali ke Data Pelanggan
    </a>

</nav>

<main class="container">

    <div class="card">

        <div class="header">

            <div class="header-icon" aria-hidden="true">
                ✏️
            </div>

            <div>

                <div class="label-halaman">
                    MASTER DATA
                </div>

                <h1>Edit Data Pelanggan</h1>

                <p>
                    Perbarui informasi identitas, alamat,
                    dan nomor telepon pelanggan.
                </p>

            </div>

        </div>

        <div class="identitas-pelanggan">

            <div class="profil">

                <div class="avatar" aria-hidden="true">
                    👤
                </div>

                <div>

                    <small>Pelanggan yang sedang diedit</small>

                    <strong>
                        <?= htmlspecialchars($data['nama']) ?>
                    </strong>

                </div>

            </div>

            <span class="id-pelanggan">
                ID Pelanggan: <?= $id ?>
            </span>

        </div>

        <?php if ($pesan !== ''): ?>

            <div class="pesan" role="alert">
                <?= htmlspecialchars($pesan) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="form-grid">

                <div class="form-group">

                    <label for="nama">
                        Nama Lengkap <span class="wajib">*</span>
                    </label>

                    <input type="text"
                           id="nama"
                           name="nama"
                           value="<?= htmlspecialchars($nama) ?>"
                           required>

                    <small class="keterangan">
                        Nama lengkap pelanggan.
                    </small>

                </div>

                <div class="form-group">

                    <label for="no_identitas">
                        Nomor KTP <span class="wajib">*</span>
                    </label>

                    <input type="text"
                           id="no_identitas"
                           name="no_identitas"
                           inputmode="numeric"
                           pattern="[0-9]{16}"
                           minlength="16"
                           maxlength="16"
                           title="Nomor KTP harus 16 angka"
                           value="<?= htmlspecialchars($ktp) ?>"
                           required>

                    <small class="keterangan">
                        Nomor KTP harus terdiri dari 16 angka.
                    </small>

                </div>

                <div class="form-group full-width">

                    <label for="no_hp">
                        Nomor HP <span class="wajib">*</span>
                    </label>

                    <input type="tel"
                           id="no_hp"
                           name="no_hp"
                           inputmode="numeric"
                           pattern="[0-9]{10,15}"
                           minlength="10"
                           maxlength="15"
                           title="Nomor HP harus 10 sampai 15 angka"
                           value="<?= htmlspecialchars($no_hp) ?>"
                           required>

                    <small class="keterangan">
                        Masukkan 10 sampai 15 angka tanpa spasi.
                    </small>

                </div>

                <div class="form-group full-width">

                    <label for="alamat">
                        Alamat Lengkap <span class="wajib">*</span>
                    </label>

                    <textarea id="alamat"
                              name="alamat"
                              rows="4"
                              required><?= htmlspecialchars($alamat) ?></textarea>

                    <small class="keterangan">
                        Alamat tempat tinggal pelanggan.
                    </small>

                </div>

            </div>

            <div class="info">
                ℹ️ Pastikan perubahan informasi pelanggan sudah benar
                sebelum menyimpan data. Kolom bertanda (*) wajib diisi.
            </div>

            <div class="aksi">

                <button type="submit"
                        name="update"
                        class="btn-simpan">

                    Simpan Perubahan

                </button>

                <a href="index.php" class="btn-batal">
                    Batal
                </a>

            </div>

        </form>

    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> Sistem Informasi Rental Mobil
    | Kelompok 1
</footer>

</body>
</html>
