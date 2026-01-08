<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data sesuai name="" di register.html
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $genre    = $_POST['favoriteGenre']; 

    // Validasi input
    if (empty($username) || empty($email) || empty($password) || empty($genre)) {
        echo "<script>alert('Semua data harus diisi!'); window.location='../pages/register.html';</script>";
        exit;
    }

    // Cek username kembar
    $stmt = $koneksi->prepare("SELECT id FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo "<script>alert('Username sudah digunakan!'); window.location='../pages/register.html';</script>";
        exit;
    }

    // Hash password & Simpan
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // Kita isi kolom 'nama' dengan username dulu karena di form tidak ada input nama panjang
    $query = $koneksi->prepare("INSERT INTO user (username, email, password, nama, genre_favorit) VALUES (?, ?, ?, ?, ?)");
    $query->bind_param("sssss", $username, $email, $hash, $username, $genre);

    if ($query->execute()) {
        echo "<script>alert('Registrasi Berhasil! Silakan Login.'); window.location='../pages/login.html';</script>";
    } else {
        echo "<script>alert('Gagal mendaftar: " . $koneksi->error . "');</script>";
    }
}
?>