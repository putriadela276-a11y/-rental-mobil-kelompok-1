<?php

function validasi_mobil($merk, $tipe, $harga, $stok) {

    if (!is_string($merk) || !is_string($tipe)) {
        return "Data mobil tidak valid.";
    }

    if (trim($merk) === '' || trim($tipe) === '') {
        return "Merk dan tipe mobil wajib diisi.";
    }

    if (filter_var($harga, FILTER_VALIDATE_INT) === false
        || $harga <= 0) {
        return "Harga sewa harus lebih dari 0.";
    }

    if (filter_var($stok, FILTER_VALIDATE_INT) === false
        || $stok < 0) {
        return "Stok tidak boleh negatif.";
    }

    return "";
}

function validasi_pelanggan($nama, $ktp, $alamat, $no_hp) {

    foreach ([$nama, $ktp, $alamat, $no_hp] as $data) {
        if (!is_string($data) || trim($data) === '') {
            return "Semua data pelanggan wajib diisi.";
        }
    }

    if (!preg_match('/^[0-9]{16}$/', $ktp)) {
        return "Nomor KTP harus terdiri dari 16 angka.";
    }

    if (!preg_match('/^[0-9]{10,15}$/', $no_hp)) {
        return "Nomor HP harus terdiri dari 10-15 angka.";
    }

    return "";
}
?>