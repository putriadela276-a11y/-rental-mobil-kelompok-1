
<?php
require_once '../config/auth.php';
require_once '../config/csrf.php';
include '../config/koneksi.php';

$pelanggan = mysqli_query($conn,
    "SELECT * FROM pelanggan ORDER BY nama ASC");

$mobil = mysqli_query($conn,
    "SELECT * FROM mobil WHERE stok > 0 ORDER BY merk ASC");

$jumlah_pelanggan = mysqli_num_rows($pelanggan);
$jumlah_mobil = mysqli_num_rows($mobil);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Transaksi | Rental Mobil</title>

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
            max-width: 950px;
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

        /* Bagian form */
        .bagian {
            margin-bottom: 28px;
        }

        .judul-bagian {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 22px;
            font-size: 18px;
        }

        .nomor-bagian {
            width: 30px;
            height: 30px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #c1121f;
            border-radius: 8px;
            font-size: 14px;
            color: white;
        }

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

        input,
        select {
            width: 100%;
            min-height: 50px;
            padding: 13px 15px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            background: rgba(255,255,255,0.95);
            color: #222;
            font-size: 16px;
            font-family: Arial, sans-serif;
            outline: none;
            transition: 0.2s;
        }

        input:focus,
        select:focus {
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

        /* Ringkasan biaya */
        .ringkasan {
            padding: 25px;
            margin-top: 25px;
            background: rgba(0,0,0,0.35);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
        }

        .ringkasan-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .biaya-item {
            padding: 18px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
        }

        .biaya-label {
            color: #ddd;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .biaya-angka {
            font-size: 22px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .total-biaya {
            margin-top: 20px;
            padding: 22px;
            background: rgba(193,18,31,0.2);
            border: 1px solid rgba(230,57,70,0.6);
            border-radius: 12px;
        }

        .total-biaya label {
            color: #ffb3b9;
            font-size: 13px;
            letter-spacing: 1px;
        }

        .total-biaya input {
            width: 100%;
            min-height: 40px;
            padding: 0;
            background: transparent;
            border: none;
            color: white;
            font-size: 32px;
            font-weight: bold;
            box-shadow: none;
        }

        /* Informasi dan peringatan */
        .info {
            margin-top: 25px;
            padding: 15px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: #eee;
            font-size: 13px;
            line-height: 1.7;
        }

        .peringatan {
            padding: 15px;
            margin-bottom: 20px;
            background: rgba(245,158,11,0.15);
            border: 1px solid rgba(245,158,11,0.5);
            border-radius: 10px;
            color: #ffda85;
            font-size: 14px;
            line-height: 1.7;
        }

        .peringatan a {
            color: white;
            font-weight: bold;
        }

        .pesan-error {
            display: none;
            margin-top: 15px;
            padding: 12px;
            background: rgba(193,18,31,0.25);
            border: 1px solid #e63946;
            border-radius: 8px;
            color: #ffd5d8;
            font-size: 13px;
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
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 13px 24px;
            border-radius: 10px;
            font-family: Arial, sans-serif;
            font-size: 14px;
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

        .btn-simpan:disabled {
            background: #555;
            color: #ddd;
            cursor: not-allowed;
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

            .judul-bagian {
                font-size: 16px;
            }

            .ringkasan {
                padding: 15px;
            }

            .ringkasan-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .biaya-angka {
                font-size: 20px;
            }

            .total-biaya {
                padding: 18px;
            }

            .total-biaya input {
                font-size: 25px;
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
        ← Kembali ke Data Transaksi
    </a>

</nav>

<main class="container">

    <div class="card">

        <div class="header">

            <div class="header-icon" aria-hidden="true">
                📋
            </div>

            <div>

                <div class="label-halaman">
                    TRANSAKSI RENTAL
                </div>

                <h1>Tambah Transaksi Rental</h1>

                <p>
                    Buat transaksi penyewaan kendaraan baru
                    dengan melengkapi informasi berikut.
                </p>

            </div>

        </div>

        <?php if ($jumlah_pelanggan == 0): ?>

            <div class="peringatan">
                Belum ada data pelanggan.
                Silakan <a href="../pelanggan/tambah.php">
                    tambah pelanggan
                </a> terlebih dahulu.
            </div>

        <?php endif; ?>

        <?php if ($jumlah_mobil == 0): ?>

            <div class="peringatan">
                Tidak ada mobil yang tersedia untuk disewa.
                Silakan periksa
                <a href="../mobil/index.php">Data Mobil</a>.
            </div>

        <?php endif; ?>

        <form action="simpan.php"
              method="POST"
              id="formTransaksi">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <!-- Bagian 1 -->
            <div class="bagian">

                <h2 class="judul-bagian">

                    <span class="nomor-bagian">1</span>

                    Informasi Pelanggan dan Mobil

                </h2>

                <div class="form-grid">

                    <div class="form-group">

                        <label for="pelanggan">
                            Nama Pelanggan
                            <span class="wajib">*</span>
                        </label>

                        <select name="id_pelanggan"
                                id="pelanggan"
                                required>

                            <option value="">
                                -- Pilih Pelanggan --
                            </option>

                            <?php while ($p = mysqli_fetch_assoc($pelanggan)): ?>

                                <option value="<?= (int) $p['id_pelanggan'] ?>">

                                    <?= htmlspecialchars($p['nama']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                        <small class="keterangan">
                            Pilih pelanggan yang akan menyewa mobil.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="mobil">
                            Pilih Mobil
                            <span class="wajib">*</span>
                        </label>

                        <select name="id_mobil"
                                id="mobil"
                                onchange="hitungTotal()"
                                required>

                            <option value="">
                                -- Pilih Mobil --
                            </option>

                            <?php while ($m = mysqli_fetch_assoc($mobil)): ?>

                                <option
                                    value="<?= (int) $m['id_mobil'] ?>"
                                    data-harga="<?= (int) $m['harga'] ?>"
                                    data-stok="<?= (int) $m['stok'] ?>">

                                    <?= htmlspecialchars($m['merk']) ?>
                                    <?= htmlspecialchars($m['tipe']) ?>
                                    - Rp <?= number_format($m['harga'], 0, ',', '.') ?>
                                    (Stok: <?= (int) $m['stok'] ?>)

                                </option>

                            <?php endwhile; ?>

                        </select>

                        <small class="keterangan" id="info_stok">
                            Hanya mobil dengan stok tersedia yang ditampilkan.
                        </small>

                    </div>

                </div>

            </div>

            <!-- Bagian 2 -->
            <div class="bagian">

                <h2 class="judul-bagian">

                    <span class="nomor-bagian">2</span>

                    Jadwal Penyewaan

                </h2>

                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="tanggal">
                            Tanggal Transaksi
                            <span class="wajib">*</span>
                        </label>

                        <input type="date"
                               name="tanggal"
                               id="tanggal"
                               value="<?= date('Y-m-d') ?>"
                               required>

                        <small class="keterangan">
                            Tanggal pencatatan transaksi rental.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="tgl_sewa">
                            Tanggal Sewa
                            <span class="wajib">*</span>
                        </label>

                        <input type="date"
                               name="tgl_sewa"
                               id="tgl_sewa"
                               onchange="hitungTotal()"
                               required>

                        <small class="keterangan">
                            Tanggal mulai penyewaan kendaraan.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="tgl_kembali">
                            Rencana Tanggal Kembali
                            <span class="wajib">*</span>
                        </label>

                        <input type="date"
                               name="tgl_kembali"
                               id="tgl_kembali"
                               onchange="hitungTotal()"
                               required>

                        <small class="keterangan">
                            Tanggal rencana pengembalian kendaraan.
                        </small>

                    </div>

                </div>

                <div class="pesan-error"
                     id="pesan_tanggal"
                     role="alert">
                </div>

            </div>

            <!-- Bagian 3 -->
            <div class="ringkasan">

                <h2 class="judul-bagian">

                    <span class="nomor-bagian">3</span>

                    Ringkasan Biaya Sewa

                </h2>

                <div class="ringkasan-grid"
                     aria-live="polite">

                    <div class="biaya-item">

                        <div class="biaya-label">
                            Harga Sewa / Hari
                        </div>

                        <div class="biaya-angka"
                             id="harga_harian">

                            Rp 0

                        </div>

                    </div>

                    <div class="biaya-item">

                        <div class="biaya-label">
                            Lama Sewa
                        </div>

                        <div class="biaya-angka"
                             id="tampil_lama">

                            0 Hari

                        </div>

                        <input type="hidden"
                               id="lama_sewa"
                               value="">

                    </div>

                </div>

                <div class="total-biaya">

                    <label for="total">
                        TOTAL BIAYA PENYEWAAN
                    </label>

                    <input type="text"
                           id="total"
                           value="Rp 0"
                           readonly>

                </div>

                <small class="keterangan">
                    Total biaya dihitung otomatis berdasarkan
                    harga sewa per hari dikalikan lama sewa.
                </small>

            </div>

            <div class="info">
                ℹ️ Pastikan pelanggan, kendaraan, dan jadwal
                penyewaan sudah benar. Stok mobil akan berkurang
                setelah transaksi berhasil disimpan.
            </div>

            <div class="aksi">

                <button type="submit"
                        name="simpan"
                        id="btn_simpan"
                        class="btn-simpan"
                        <?= ($jumlah_pelanggan == 0 || $jumlah_mobil == 0)
                            ? 'disabled' : '' ?>>

                    Simpan Transaksi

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

function formatRupiah(angka) {

    return "Rp " + angka.toLocaleString("id-ID");

}

function hitungTotal() {

    let mobil = document.getElementById("mobil");

    let pilihan = mobil.options[mobil.selectedIndex];

    let harga = Number(pilihan.dataset.harga || 0);

    let stok = Number(pilihan.dataset.stok || 0);

    let sewa = document.getElementById("tgl_sewa").value;

    let kembaliInput = document.getElementById("tgl_kembali");

    let kembali = kembaliInput.value;

    let pesan = document.getElementById("pesan_tanggal");

    let infoStok = document.getElementById("info_stok");

    document.getElementById("harga_harian").textContent =
        formatRupiah(harga);

    document.getElementById("lama_sewa").value = "";

    document.getElementById("tampil_lama").textContent =
        "0 Hari";

    document.getElementById("total").value = "Rp 0";

    pesan.style.display = "none";

    pesan.textContent = "";

    kembaliInput.setCustomValidity("");

    if (mobil.value !== "") {

        infoStok.textContent =
            "Stok tersedia: " + stok + " unit mobil.";

    } else {

        infoStok.textContent =
            "Hanya mobil dengan stok tersedia yang ditampilkan.";

    }

    if (sewa && kembali) {

        let awal = new Date(sewa);

        let akhir = new Date(kembali);

        let lama = (akhir - awal) / (1000 * 60 * 60 * 24);

        if (!Number.isFinite(lama) || lama <= 0) {

            let error =
                "Tanggal kembali harus setelah tanggal sewa.";

            pesan.textContent = error;

            pesan.style.display = "block";

            kembaliInput.setCustomValidity(error);

            return false;

        }

        document.getElementById("lama_sewa").value = lama;

        document.getElementById("tampil_lama").textContent =
            lama + " Hari";

        if (mobil.value !== "") {

            let total = harga * lama;

            document.getElementById("total").value =
                formatRupiah(total);

        }

    }

    return true;

}

document.getElementById("formTransaksi")
    .addEventListener("submit", function(event) {

        if (!hitungTotal()) {

            event.preventDefault();

            document.getElementById("tgl_kembali")
                .reportValidity();

        }

    });

hitungTotal();

</script>

</body>
</html>
