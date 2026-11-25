
<?php
require_once 'config/csrf.php';
include 'config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

$id = filter_var(
    $_GET['id'] ?? 0,
    FILTER_VALIDATE_INT
);

$stmt = mysqli_prepare($conn,
    "SELECT * FROM mobil WHERE id_mobil = ?");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$mobil = mysqli_fetch_assoc($result);

if (!$mobil || $mobil['stok'] <= 0) {
    http_response_code(404);
    exit('Mobil tidak tersedia. <a href="katalog.php">Kembali ke katalog</a>');
}

$foto = $mobil['foto'] ?? '';

$ada_foto = !empty($foto) &&
    preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $foto) &&
    is_file(__DIR__ . '/gambar/' . $foto);

$nama_mobil = $mobil['merk'] . ' ' . $mobil['tipe'];
$harga = (int) $mobil['harga'];
$hari_ini = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Pemesanan Mobil | Rental Mobil</title>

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
            flex-wrap: wrap;
            gap: 15px;
            padding: 18px 6%;
            background: rgba(15,15,15,0.95);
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
            color: #ccc;
            margin-top: 5px;
            font-size: 12px;
        }

        .btn-kembali {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 12px 18px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 9px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-kembali:hover {
            background: rgba(255,255,255,0.2);
        }

        /* Konten utama */
        .container {
            max-width: 1200px;
            margin: auto;
            padding: 35px 25px;
        }

        .header {
            padding: 28px;
            margin-bottom: 25px;
            background: rgba(20,20,20,0.8);
            border: 1px solid rgba(255,255,255,0.2);
            border-left: 5px solid #e63946;
            border-radius: 16px;
        }

        .label-halaman {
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
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 0;
        }

        .layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
            align-items: start;
        }

        .card {
            min-width: 0;
            padding: 28px;
            background: rgba(20,20,20,0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }

        .card h2 {
            margin: 0 0 25px;
            font-size: 22px;
        }

        /* Formulir */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            min-width: 0;
        }

        .full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: bold;
        }

        .wajib {
            color: #ffb3b9;
        }

        input {
            width: 100%;
            min-height: 48px;
            padding: 13px;
            border: 1px solid #ccc;
            border-radius: 9px;
            background: #f8f8f8;
            color: #222;
            font-family: Arial, sans-serif;
            font-size: 16px;
        }

        input:focus {
            outline: 2px solid #e63946;
            outline-offset: 2px;
        }

        .bantuan {
            display: block;
            color: #ccc;
            font-size: 12px;
            margin-top: 8px;
            line-height: 1.6;
        }

        .info {
            margin-top: 25px;
            padding: 16px;
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #ddd;
            font-size: 13px;
            line-height: 1.8;
        }

        .btn-pesan {
            width: 100%;
            min-height: 50px;
            margin-top: 25px;
            padding: 15px;
            border: none;
            border-radius: 9px;
            background: #c1121f;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-pesan:hover {
            background: #a50f1b;
        }

        .btn-pesan:disabled {
            background: #555;
            cursor: not-allowed;
        }

        /* Foto kendaraan */
        .mobil-image {
            height: 230px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 10px;
            background: linear-gradient(135deg,#333,#171717);
            border-radius: 12px;
            font-size: 75px;
        }

        .mobil-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .mobil-image small {
            color: #ccc;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 12px;
            border: 1px solid #22c55e;
            border-radius: 7px;
            background: rgba(34,197,94,0.15);
            color: #a7f3b8;
            font-size: 12px;
            font-weight: bold;
        }

        .nama-mobil {
            font-size: 25px;
            margin: 15px 0 10px;
            overflow-wrap: anywhere;
        }

        .stok {
            color: #ddd;
            font-size: 14px;
        }

        /* Ringkasan biaya */
        .ringkasan {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #555;
        }

        .ringkasan h3 {
            margin-top: 0;
            font-size: 18px;
        }

        .rincian {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            font-size: 14px;
        }

        .rincian span {
            color: #ddd;
        }

        .total {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding-top: 20px;
            margin-top: 10px;
            border-top: 1px solid #555;
        }

        .total strong {
            font-size: 26px;
            color: #ffb3b9;
            overflow-wrap: anywhere;
        }

        .pesan-error {
            color: #ffb3b9;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 15px;
        }

        footer {
            text-align: center;
            padding: 30px 20px;
            background: rgba(10,10,10,0.95);
            border-top: 1px solid #444;
            font-size: 13px;
            color: #ccc;
            line-height: 1.8;
        }

        /* Tablet */
        @media (max-width: 900px) {

            .layout {
                grid-template-columns: 1fr;
            }

            .detail-mobil {
                order: -1;
            }

            .mobil-image {
                height: 280px;
            }
        }

        /* HP */
        @media (max-width: 600px) {

            nav {
                padding: 15px;
            }

            .brand h2 {
                font-size: 19px;
            }

            .btn-kembali {
                width: 100%;
            }

            .container {
                padding: 22px 15px;
            }

            .header {
                padding: 22px 18px;
            }

            .header h1 {
                font-size: 26px;
            }

            .card {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .mobil-image {
                height: 200px;
            }

            .total strong {
                font-size: 23px;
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
            <small>Rental Mobil Kelompok 1</small>
        </div>

    </div>

    <a href="katalog.php" class="btn-kembali">
        ← Kembali ke Katalog
    </a>

</nav>

<main class="container">

    <div class="header">

        <div class="label-halaman">
            PEMESANAN ONLINE
        </div>

        <h1>Form Pemesanan Mobil</h1>

        <p>
            Lengkapi informasi berikut untuk
            mengajukan penyewaan kendaraan.
        </p>

    </div>

    <div class="layout">

        <!-- Formulir pelanggan -->
        <div class="card">

            <h2>Data Pemesan</h2>

            <form action="simpan_pesanan.php"
                  method="POST"
                  id="formPesan">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden"
                       name="id_mobil"
                       value="<?= (int) $mobil['id_mobil'] ?>">

                <div class="form-grid">

                    <div class="form-group full">

                        <label for="nama">
                            Nama Lengkap
                            <span class="wajib">*</span>
                        </label>

                        <input type="text"
                               id="nama"
                               name="nama"
                               minlength="2"
                               maxlength="100"
                               autocomplete="name"
                               placeholder="Masukkan nama lengkap"
                               required>

                    </div>

                    <div class="form-group full">

                        <label for="no_hp">
                            Nomor HP / WhatsApp
                            <span class="wajib">*</span>
                        </label>

                        <input type="tel"
                               id="no_hp"
                               name="no_hp"
                               pattern="[0-9]{10,15}"
                               minlength="10"
                               maxlength="15"
                               inputmode="numeric"
                               autocomplete="tel"
                               placeholder="Contoh: 081234567890"
                               required>

                      <small class="bantuan">
    Pastikan data pemesanan sudah benar sebelum dikirim.
</small>

                    </div>

                    <div class="form-group">

                        <label for="tgl_sewa">
                            Tanggal Sewa
                            <span class="wajib">*</span>
                        </label>

                        <input type="date"
                               id="tgl_sewa"
                               name="tgl_sewa"
                               min="<?= $hari_ini ?>"
                               required>

                    </div>

                    <div class="form-group">

                        <label for="tgl_kembali">
                            Tanggal Kembali
                            <span class="wajib">*</span>
                        </label>

                        <input type="date"
                               id="tgl_kembali"
                               name="tgl_kembali"
                               min="<?= $hari_ini ?>"
                               required>

                    </div>

                </div>

                <div class="pesan-error"
                     id="pesanError"
                     role="alert">
                </div>

                <div class="info">

                    <strong>Informasi Pemesanan</strong>

                    <p>
                        Pemesanan akan diperiksa oleh admin.
                        Ketersediaan kendaraan dan biaya akhir
                        dikonfirmasi sebelum penyewaan disetujui.
                    </p>

                    <p>
                        Nama dan nomor HP digunakan untuk
                        keperluan pemesanan dan konfirmasi.
                        Tidak ada pembayaran melalui formulir ini.
                    </p>

                    <p>
                        Penyewa harus memenuhi persyaratan usia
                        dan izin mengemudi yang berlaku.
                    </p>

                </div>

               <button type="submit"
        class="btn-pesan"
        name="pesan"
        id="btnPesan">

    Ajukan Pemesanan

</button>

                <small class="bantuan">
                    Fitur penyimpanan pemesanan sedang disiapkan.
                </small>

            </form>

        </div>

        <!-- Informasi mobil -->
        <div class="card detail-mobil">

            <h2>Mobil Pilihan Anda</h2>

            <div class="mobil-image">

                <?php if ($ada_foto): ?>

                    <img
                        src="gambar/<?= htmlspecialchars(rawurlencode($foto)) ?>"
                        alt="<?= htmlspecialchars($nama_mobil) ?>">

                <?php else: ?>

                    🚘

                    <small>Belum ada foto kendaraan</small>

                <?php endif; ?>

            </div>

            <span class="status">
                ● Tersedia
            </span>

            <h3 class="nama-mobil">

                <?= htmlspecialchars($nama_mobil) ?>

            </h3>

            <div class="stok">

                Stok saat ini:
                <?= (int) $mobil['stok'] ?> Unit

            </div>

            <div class="ringkasan">

                <h3>Ringkasan Pemesanan</h3>

                <div class="rincian">

                    <span>Harga per hari</span>

                    <strong>
                        Rp <?= number_format($harga, 0, ',', '.') ?>
                    </strong>

                </div>

                <div class="rincian">

                    <span>Lama sewa</span>

                    <strong id="lamaSewa">
                        0 Hari
                    </strong>

                </div>

                <div class="total">

                    <span>Perkiraan Total Biaya</span>

                    <strong id="totalBiaya">
                        Rp 0
                    </strong>

                </div>

            </div>

        </div>

    </div>

</main>

<footer>

    <strong>🚘 Rental Mobil Kelompok 1</strong>

    <p>
        Sistem Informasi Penyewaan Kendaraan
    </p>

    &copy; <?= date('Y') ?> Rental Mobil Kelompok 1

</footer>

<script>

    const harga = <?= $harga ?>;

    const tglSewa =
        document.getElementById('tgl_sewa');

    const tglKembali =
        document.getElementById('tgl_kembali');

    const lamaSewa =
        document.getElementById('lamaSewa');

    const totalBiaya =
        document.getElementById('totalBiaya');

    const pesanError =
        document.getElementById('pesanError');

    const formPesan =
        document.getElementById('formPesan');

    function formatRupiah(angka) {

        return 'Rp ' +
            angka.toLocaleString('id-ID');

    }

    function hitungTotal() {

        pesanError.textContent = '';

        tglKembali.setCustomValidity('');

        lamaSewa.textContent = '0 Hari';

        totalBiaya.textContent = 'Rp 0';

        if (!tglSewa.value || !tglKembali.value) {
            return;
        }

        const mulai = Date.parse(
            tglSewa.value + 'T00:00:00Z'
        );

        const selesai = Date.parse(
            tglKembali.value + 'T00:00:00Z'
        );

        const selisih = Math.round(
            (selesai - mulai) / 86400000
        );

        if (selisih <= 0) {

            pesanError.textContent =
                'Tanggal kembali harus setelah tanggal sewa.';

            tglKembali.setCustomValidity(
                'Tanggal kembali harus setelah tanggal sewa.'
            );

            return;
        }

        const total = selisih * harga;

        if (total > 2147483647) {

            pesanError.textContent =
                'Total biaya melebihi batas sistem.';

            tglKembali.setCustomValidity(
                'Durasi penyewaan terlalu panjang.'
            );

            return;
        }

        lamaSewa.textContent =
            selisih + ' Hari';

        totalBiaya.textContent =
            formatRupiah(total);

    }

    tglSewa.addEventListener('change', function () {

        if (tglSewa.value) {

            const besok = new Date(
                tglSewa.value + 'T00:00:00Z'
            );

            besok.setUTCDate(
                besok.getUTCDate() + 1
            );

            tglKembali.min =
                besok.toISOString().slice(0, 10);

        }

        hitungTotal();

    });

    tglKembali.addEventListener(
        'change', hitungTotal
    );

formPesan.addEventListener('submit', function (e) {

    hitungTotal();

    if (!formPesan.checkValidity()) {

        e.preventDefault();
        formPesan.reportValidity();
        return;

    }

    const tombol = document.getElementById('btnPesan');

    tombol.disabled = true;
    tombol.textContent = 'Memproses Pemesanan...';

});

</script>

</body>
</html>

