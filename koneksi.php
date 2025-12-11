<?php
// Hubung ke database
$koneksi = mysqli_connect("localhost", "root", "", "sehat_kantin");

// Cek koneksi
if (!$koneksi) {
    die("Tidak bisa hubung ke database");
}
?>