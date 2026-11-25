
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
require_once '../config/validasi.php';
include '../config/koneksi.php';

$pesan = '';
$merk = '';
$tipe = '';
$harga = '';
$stok = '';
$foto = null;
$lokasi_foto = null;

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

        $merk = '';
        $tipe = '';
        $harga = '';
        $stok = '';

    } else {

        $pesan = validasi_mobil(
            $merk, $tipe, $harga, $stok
        );

    }

    if ($pesan === '') {

        $merk = trim($merk);
        $tipe = trim($tipe);

        try {

            /* Proses upload foto */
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

                $folder = __DIR__ . '/../gambar/';

                if (!is_dir($folder) ||
                    !is_writable($folder)) {

                    throw new RuntimeException(
                        "Folder penyimpanan foto belum tersedia."
                    );
                }

                $foto = bin2hex(random_bytes(16))
                      . '.' . $format[$mime];

                $tujuan = $folder . $foto;

                if (!move_uploaded_file(
                    $file['tmp_name'], $tujuan
                )) {

                    throw new RuntimeException(
                        "Foto gagal disimpan."
                    );
                }

                $lokasi_foto = $tujuan;
            }

            /* Simpan data mobil ke database */
            $stmt = mysqli_prepare($conn,
                "INSERT INTO mobil
                (merk, tipe, harga, stok, foto)
                VALUES (?, ?, ?, ?, ?)");

            mysqli_stmt_bind_param(
                $stmt,
                "ssiis",
                $merk,
                $tipe,
                $harga,
                $stok,
                $foto
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(
                    "Gagal menyimpan data mobil."
                );
            }

            header("Location: index.php");
            exit;

        } catch (Throwable $e) {

            /* Hapus foto jika penyimpanan data gagal */
            if ($lokasi_foto !== null &&
                is_file($lokasi_foto)) {

                @unlink($lokasi_foto);
            }

            error_log($e->getMessage());

            if (get_class($e) === RuntimeException::class) {
                $pesan = $e->getMessage();
            } else {
                $pesan = "Gagal menyimpan data mobil. Silakan coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Tambah Mobil | Rental Mobil</title>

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
            margin-bottom: 28px;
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

        /* Form dua kolom */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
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

        input::placeholder {
            color: #666;
            font-size: 14px;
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

        /* Bagian upload foto */
        .foto-group {
            grid-column: 1 / -1;
        }

        .opsional {
            font-size: 12px;
            font-weight: normal;
            color: #ccc;
        }

        .upload-box {
            padding: 25px;
            text-align: center;
            background: rgba(255,255,255,0.05);
            border: 2px dashed rgba(255,255,255,0.35);
            border-radius: 14px;
            transition: 0.2s;
        }

        .upload-box:hover {
            border-color: #e63946;
        }

        .upload-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .upload-box h3 {
            margin: 10px 0;
            font-size: 18px;
        }

        .upload-box p {
            color: #ddd;
            font-size: 13px;
            line-height: 1.7;
        }

        input[type="file"] {
            width: 100%;
            max-width: 450px;
            min-height: 48px;
            padding: 10px;
            border: 1px solid #666;
            border-radius: 9px;
            background: rgba(0,0,0,0.3);
            color: white;
            font-size: 13px;
        }

        input[type="file"]::file-selector-button {
            padding: 10px 15px;
            margin-right: 10px;
            border: none;
            border-radius: 7px;
            background: #c1121f;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        input[type="file"]::file-selector-button:hover {
            background: #a50f1b;
        }

        /* Preview foto */
        .preview-box {
            margin-top: 20px;
        }

        .preview-box[hidden] {
            display: none;
        }

        .preview-box img {
            display: block;
            width: 100%;
            max-width: 420px;
            height: 230px;
            margin: 0 auto 15px;
            object-fit: contain;
            background: #171717;
            border: 1px solid #666;
            border-radius: 12px;
        }

        .nama-file {
            color: #ddd;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .btn-hapus-foto {
            padding: 10px 18px;
            min-height: 44px;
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
            font-size: 13px;
            margin-top: 12px;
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

            .upload-box {
                padding: 20px 12px;
            }

            .preview-box img {
                height: 180px;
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
                🚗
            </div>

            <div>

                <div class="label-halaman">
                    MASTER DATA
                </div>

                <h1>Tambah Data Mobil</h1>

                <p>
                    Lengkapi informasi kendaraan baru
                    yang akan tersedia untuk disewakan.
                </p>

            </div>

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

                <!-- Merk mobil -->
                <div class="form-group">

                    <label for="merk">

                        Merk Mobil
                        <span class="wajib">*</span>

                    </label>

                    <input type="text"
                           id="merk"
                           name="merk"
                           placeholder="Contoh: Toyota"
                           value="<?= htmlspecialchars($merk) ?>"
                           required>

                    <small class="keterangan">
                        Masukkan nama merk kendaraan.
                    </small>

                </div>

                <!-- Tipe mobil -->
                <div class="form-group">

                    <label for="tipe">

                        Tipe Mobil
                        <span class="wajib">*</span>

                    </label>

                    <input type="text"
                           id="tipe"
                           name="tipe"
                           placeholder="Contoh: Avanza"
                           value="<?= htmlspecialchars($tipe) ?>"
                           required>

                    <small class="keterangan">
                        Masukkan tipe atau model kendaraan.
                    </small>

                </div>

                <!-- Harga sewa -->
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
                           placeholder="Contoh: 350000"
                           value="<?= htmlspecialchars($harga) ?>"
                           required>

                    <small class="keterangan">
                        Masukkan harga tanpa titik atau simbol Rp.
                    </small>

                </div>

                <!-- Jumlah stok -->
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
                           placeholder="Contoh: 5"
                           value="<?= htmlspecialchars($stok) ?>"
                           required>

                    <small class="keterangan">
                        Jumlah unit mobil yang tersedia.
                    </small>

                </div>

                <!-- Upload foto mobil -->
                <div class="form-group foto-group">

                    <label for="foto">

                        Foto Mobil

                        <span class="opsional">
                            (Opsional)
                        </span>

                    </label>

                    <div class="upload-box">

                        <div class="upload-icon">
                            📷
                        </div>

                        <h3>Pilih Foto Kendaraan</h3>

                        <p>
                            Format JPG, JPEG, PNG, atau WEBP.
                            <br>
                            Ukuran maksimal 2 MB.
                        </p>

                        <input type="file"
                               id="foto"
                               name="foto"
                               accept="image/jpeg,image/png,image/webp">

                        <div class="error-foto"
                             id="errorFoto"
                             role="alert">
                        </div>

                        <!-- Preview foto -->
                        <div class="preview-box"
                             id="previewBox"
                             hidden>

                            <img id="previewFoto"
                                 alt="Preview foto kendaraan">

                            <div class="nama-file"
                                 id="namaFile">
                            </div>

                            <button type="button"
                                    class="btn-hapus-foto"
                                    id="hapusFoto">

                                Hapus Pilihan Foto

                            </button>

                        </div>

                    </div>

                    <small class="keterangan">

                        Gunakan foto kendaraan yang jelas.
                        Foto nantinya akan ditampilkan
                        pada katalog pelanggan.

                    </small>

                </div>

            </div>

            <div class="info">

                ℹ️ Pastikan seluruh informasi kendaraan
                sudah benar sebelum menyimpan data.
                Kolom bertanda (*) wajib diisi.
                Foto kendaraan bersifat opsional.

            </div>

            <div class="aksi">

                <button type="submit"
                        name="simpan"
                        class="btn-simpan">

                    💾 Simpan Data Mobil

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
