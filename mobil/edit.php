
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
require_once '../config/validasi.php';
include '../config/koneksi.php';

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$pesan = '';

$stmt = mysqli_prepare($conn,
    "SELECT * FROM mobil WHERE id_mobil = ?");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    http_response_code(404);
    exit("Data mobil tidak ditemukan.");
}

$merk = $data['merk'];
$tipe = $data['tipe'];
$harga = $data['harga'];
$stok = $data['stok'];
$foto_lama = $data['foto'] ?? null;

$folder = __DIR__ . '/../gambar/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $merk = $_POST['merk'] ?? '';
    $tipe = $_POST['tipe'] ?? '';
    $harga = $_POST['harga'] ?? '';
    $stok = $_POST['stok'] ?? '';

    if (!is_string($merk) ||
        !is_string($tipe) ||
        !is_string($harga) ||
        !is_string($stok)) {

        $pesan = "Data mobil tidak valid.";

        $merk = $data['merk'];
        $tipe = $data['tipe'];
        $harga = $data['harga'];
        $stok = $data['stok'];

    } else {

        $pesan = validasi_mobil(
            $merk, $tipe, $harga, $stok
        );
    }

    if ($pesan === '') {

        $merk = trim($merk);
        $tipe = trim($tipe);

        $foto_baru = null;
        $lokasi_baru = null;

        try {

            /* Upload foto baru */
            if (isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

                $file = $_FILES['foto'];

                if ($file['error'] !== UPLOAD_ERR_OK) {

                    throw new RuntimeException(
                        "Foto gagal diunggah."
                    );
                }

                if ($file['size'] > 2 * 1024 * 1024) {

                    throw new RuntimeException(
                        "Ukuran foto maksimal 2 MB."
                    );
                }

                if (!is_uploaded_file($file['tmp_name'])) {

                    throw new RuntimeException(
                        "File upload tidak valid."
                    );
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $format = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($format[$mime])) {

                    throw new RuntimeException(
                        "Format foto harus JPG, JPEG, PNG, atau WEBP."
                    );
                }

                $gambar = @getimagesize($file['tmp_name']);

                if ($gambar === false ||
                    $gambar['mime'] !== $mime) {

                    throw new RuntimeException(
                        "File bukan gambar yang valid."
                    );
                }

                if ($gambar[0] > 6000 ||
                    $gambar[1] > 6000) {

                    throw new RuntimeException(
                        "Dimensi foto terlalu besar."
                    );
                }

                if (!is_dir($folder) ||
                    !is_writable($folder)) {

                    throw new RuntimeException(
                        "Folder penyimpanan foto belum tersedia."
                    );
                }

                $foto_baru = bin2hex(random_bytes(16))
                           . '.' . $format[$mime];

                $tujuan = $folder . $foto_baru;

                if (!move_uploaded_file(
                    $file['tmp_name'], $tujuan
                )) {

                    throw new RuntimeException(
                        "Foto baru gagal disimpan."
                    );
                }

                $lokasi_baru = $tujuan;
            }

            /* Update data mobil */
            if ($foto_baru !== null) {

                $stmt = mysqli_prepare($conn,
                    "UPDATE mobil SET
                    merk=?, tipe=?, harga=?, stok=?, foto=?
                    WHERE id_mobil=?");

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssiisi",
                    $merk,
                    $tipe,
                    $harga,
                    $stok,
                    $foto_baru,
                    $id
                );

            } else {

                /* Foto lama tetap dipertahankan */
                $stmt = mysqli_prepare($conn,
                    "UPDATE mobil SET
                    merk=?, tipe=?, harga=?, stok=?
                    WHERE id_mobil=?");

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssiii",
                    $merk,
                    $tipe,
                    $harga,
                    $stok,
                    $id
                );
            }

            if (!mysqli_stmt_execute($stmt)) {

                throw new Exception(
                    "Gagal mengubah data mobil."
                );
            }

            header("Location: index.php");
            exit;

        } catch (Throwable $e) {

            /* Hapus foto baru jika update gagal */
            if ($lokasi_baru !== null &&
                is_file($lokasi_baru)) {

                @unlink($lokasi_baru);
            }

            error_log($e->getMessage());

            if (get_class($e) === RuntimeException::class) {

                $pesan = $e->getMessage();

            } else {

                $pesan = "Gagal mengubah data mobil. Silakan coba lagi.";
            }
        }
    }
}

/* Periksa apakah foto lama tersedia */
$ada_foto = !empty($foto_lama) &&
    preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $foto_lama) &&
    is_file($folder . $foto_lama);
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Mobil | Rental Mobil</title>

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

        /* Navigasi */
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
            color: #ddd;
            font-size: 12px;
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

        /* Identitas mobil */
        .identitas-mobil {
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

        .identitas-mobil small {
            display: block;
            color: #ddd;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .identitas-mobil strong {
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .id-mobil {
            padding: 8px 12px;
            background: rgba(230,57,70,0.18);
            border: 1px solid rgba(230,57,70,0.5);
            border-radius: 8px;
            color: #ffb3b9;
            font-size: 13px;
            font-weight: bold;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 25px;
        }

        .form-group {
            min-width: 0;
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
        input[type="number"] {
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

        input:focus {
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

        /* Bagian foto */
        .foto-group {
            grid-column: 1 / -1;
        }

        .foto-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 20px;
        }

        .foto-card {
            min-width: 0;
            padding: 18px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            text-align: center;
        }

        .foto-card h3 {
            margin: 0 0 18px;
            font-size: 16px;
        }

        .foto-lama {
            display: block;
            width: 100%;
            height: 210px;
            object-fit: contain;
            background: #171717;
            border-radius: 10px;
            border: 1px solid #555;
        }

        .foto-kosong {
            height: 210px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
            background: #292929;
            border: 1px dashed #777;
            border-radius: 10px;
        }

        .foto-kosong span {
            font-size: 55px;
        }

        .foto-kosong small {
            color: #ccc;
            font-size: 12px;
        }

        .upload-box {
            padding: 18px 12px;
            border: 2px dashed rgba(255,255,255,0.35);
            border-radius: 12px;
            background: rgba(0,0,0,0.15);
        }

        .upload-box:hover {
            border-color: #e63946;
        }

        .upload-icon {
            font-size: 35px;
            margin-bottom: 10px;
        }

        .upload-box p {
            color: #ddd;
            font-size: 12px;
            line-height: 1.7;
        }

        input[type="file"] {
            width: 100%;
            min-height: 48px;
            padding: 8px;
            border: 1px solid #666;
            border-radius: 8px;
            background: rgba(0,0,0,0.3);
            color: white;
            font-size: 12px;
        }

        input[type="file"]::file-selector-button {
            padding: 10px;
            margin-right: 8px;
            border: none;
            border-radius: 6px;
            background: #c1121f;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .preview-box {
            margin-top: 15px;
        }

        .preview-box[hidden] {
            display: none;
        }

        .preview-box img {
            display: block;
            width: 100%;
            height: 190px;
            object-fit: contain;
            background: #171717;
            border: 1px solid #555;
            border-radius: 10px;
        }

        .nama-file {
            color: #ddd;
            font-size: 12px;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        .btn-hapus-foto {
            min-height: 44px;
            padding: 10px 15px;
            margin-top: 12px;
            border: 1px solid #e63946;
            border-radius: 8px;
            background: rgba(230,57,70,0.15);
            color: #ffd5d8;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-hapus-foto:hover {
            background: #c1121f;
            color: white;
        }

        .error-foto {
            color: #ffb3b9;
            font-size: 12px;
            margin-top: 12px;
        }

        /* Informasi */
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

        /* Tablet */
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

        /* HP */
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

            .form-grid,
            .foto-grid {
                grid-template-columns: 1fr;
                gap: 22px;
            }

            .foto-lama,
            .foto-kosong {
                height: 190px;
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
        ← Kembali ke Data Mobil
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

                <h1>Edit Data Mobil</h1>

                <p>
                    Perbarui informasi kendaraan,
                    harga sewa, stok, dan foto mobil.
                </p>

            </div>

        </div>

        <!-- Identitas mobil -->
        <div class="identitas-mobil">

            <div>

                <small>Mobil yang sedang diedit</small>

                <strong>

                    <?= htmlspecialchars($data['merk']) ?>

                    <?= htmlspecialchars($data['tipe']) ?>

                </strong>

            </div>

            <span class="id-mobil">
                ID Mobil: <?= $id ?>
            </span>

        </div>

        <?php if ($pesan !== ''): ?>

            <div class="pesan" role="alert">

                <?= htmlspecialchars($pesan) ?>

            </div>

        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="form-grid">

                <!-- Merk -->
                <div class="form-group">

                    <label for="merk">

                        Merk Mobil
                        <span class="wajib">*</span>

                    </label>

                    <input type="text"
                           id="merk"
                           name="merk"
                           value="<?= htmlspecialchars($merk) ?>"
                           required>

                    <small class="keterangan">
                        Nama merk kendaraan.
                    </small>

                </div>

                <!-- Tipe -->
                <div class="form-group">

                    <label for="tipe">

                        Tipe Mobil
                        <span class="wajib">*</span>

                    </label>

                    <input type="text"
                           id="tipe"
                           name="tipe"
                           value="<?= htmlspecialchars($tipe) ?>"
                           required>

                    <small class="keterangan">
                        Tipe atau model kendaraan.
                    </small>

                </div>

                <!-- Harga -->
                <div class="form-group">

                    <label for="harga">

                        Harga Sewa / Hari (Rp)
                        <span class="wajib">*</span>

                    </label>

                    <input type="number"
                           id="harga"
                           name="harga"
                           min="1"
                           step="1"
                           value="<?= htmlspecialchars($harga) ?>"
                           required>

                    <small class="keterangan">
                        Masukkan harga tanpa titik atau simbol Rp.
                    </small>

                </div>

                <!-- Stok -->
                <div class="form-group">

                    <label for="stok">

                        Jumlah Stok
                        <span class="wajib">*</span>

                    </label>

                    <input type="number"
                           id="stok"
                           name="stok"
                           min="0"
                           step="1"
                           value="<?= htmlspecialchars($stok) ?>"
                           required>

                    <small class="keterangan">
                        Jumlah unit mobil yang tersedia saat ini.
                    </small>

                </div>

                <!-- Foto mobil -->
                <div class="form-group foto-group">

                    <label>Foto Kendaraan</label>

                    <div class="foto-grid">

                        <!-- Foto sebelumnya -->
                        <div class="foto-card">

                            <h3>Foto Saat Ini</h3>

                            <?php if ($ada_foto): ?>

                                <img
                                    class="foto-lama"
                                    src="../gambar/<?= htmlspecialchars(rawurlencode($foto_lama)) ?>"
                                    alt="Foto kendaraan saat ini">

                                <small class="keterangan">
                                    Foto kendaraan yang tersimpan.
                                </small>

                            <?php else: ?>

                                <div class="foto-kosong">

                                    <span>🚘</span>

                                    <small>
                                        Belum ada foto kendaraan
                                    </small>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- Upload foto baru -->
                        <div class="foto-card">

                            <h3>
                                <?= $ada_foto
                                    ? 'Ganti Foto'
                                    : 'Tambahkan Foto' ?>
                            </h3>

                            <div class="upload-box">

                                <div class="upload-icon">
                                    📷
                                </div>

                                <p>
                                    JPG, JPEG, PNG, atau WEBP.
                                    Maksimal 2 MB.
                                </p>

                                <input type="file"
                                       id="foto"
                                       name="foto"
                                       aria-label="Pilih foto kendaraan baru"
                                       accept="image/jpeg,image/png,image/webp">

                                <div class="error-foto"
                                     id="errorFoto"
                                     role="alert">
                                </div>

                            </div>

                            <!-- Preview foto baru -->
                            <div class="preview-box"
                                 id="previewBox"
                                 hidden>

                                <img id="previewFoto"
                                     alt="Preview foto baru">

                                <div class="nama-file"
                                     id="namaFile">
                                </div>

                                <button type="button"
                                        class="btn-hapus-foto"
                                        id="hapusFoto">

                                    Batalkan Pilihan Foto

                                </button>

                            </div>

                            <small class="keterangan">

                                Kosongkan jika tidak ingin
                                mengganti foto sebelumnya.

                            </small>

                        </div>

                    </div>

                </div>

            </div>

            <div class="info">

                ℹ️ Pastikan perubahan data sudah benar.
                Stok harus sesuai dengan jumlah kendaraan
                yang tersedia untuk disewakan.
                Foto lama tetap digunakan apabila
                tidak memilih foto baru.

            </div>

            <div class="aksi">

                <button type="submit"
                        name="update"
                        class="btn-simpan">

                    💾 Simpan Perubahan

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

<script>

    const inputFoto = document.getElementById('foto');
    const previewBox = document.getElementById('previewBox');
    const previewFoto = document.getElementById('previewFoto');
    const namaFile = document.getElementById('namaFile');
    const errorFoto = document.getElementById('errorFoto');
    const hapusFoto = document.getElementById('hapusFoto');

    let previewURL = null;

    function bersihkanPreview() {

        if (previewURL !== null) {

            URL.revokeObjectURL(previewURL);
            previewURL = null;
        }

        previewFoto.removeAttribute('src');
        previewBox.hidden = true;
        namaFile.textContent = '';
    }

    inputFoto.addEventListener('change', function () {

        errorFoto.textContent = '';

        bersihkanPreview();

        const file = this.files[0];

        if (!file) {
            return;
        }

        const format = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!format.includes(file.type)) {

            errorFoto.textContent =
                'Format foto harus JPG, JPEG, PNG, atau WEBP.';

            this.value = '';

            return;
        }

        if (file.size > 2 * 1024 * 1024) {

            errorFoto.textContent =
                'Ukuran foto maksimal 2 MB.';

            this.value = '';

            return;
        }

        previewURL = URL.createObjectURL(file);

        previewFoto.src = previewURL;

        namaFile.textContent =
            file.name + ' (' +
            (file.size / 1024).toFixed(1) + ' KB)';

        previewBox.hidden = false;

    });

    previewFoto.addEventListener('error', function () {

        inputFoto.value = '';

        bersihkanPreview();

        errorFoto.textContent =
            'Foto tidak dapat ditampilkan. Pilih foto lainnya.';

    });

    hapusFoto.addEventListener('click', function () {

        inputFoto.value = '';

        errorFoto.textContent = '';

        bersihkanPreview();

    });

</script>

</body>
</html>
