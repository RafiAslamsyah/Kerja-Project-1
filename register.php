<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role']; // <-- sesuai permintaan kamu, bisa pilih role

    // Validasi input kosong
    if ($nama === '' || $username === '' || $password === '' || $role === '') {
        $err = "Semua field harus diisi.";
    } else {
        // Cek username sudah ada atau belum
        $stmt = $koneksi->prepare("SELECT id FROM user WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $cek = $stmt->get_result();

        if ($cek->num_rows > 0) {
            $err = "Username sudah digunakan.";
        } else {
            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Simpan ke database
            $ins = $koneksi->prepare("INSERT INTO user (username, password, nama, role) VALUES (?,?,?,?)");
            $ins->bind_param("ssss", $username, $hash, $nama, $role);
            $ins->execute();

            echo "<script>
                    alert('Registrasi berhasil! Silakan login.');
                    window.location = 'login.php';
                  </script>";
            exit;
        }
    }
}
?>

<title>Music App - Register</title>
<link rel="stylesheet" href="register.css" />

<div class="form-container">
    <h1>Music App</h1>
    <h2>Selamat Datang</h2>
    <p>Silakan daftar dan pilih genre musik favorit Anda</p>

    <form id="registerForm" action="#" method="POST" onsubmit="return validateForm(event)">
        <label for="username">Nama Pengguna</label>
        <input type="text" id="username" name="username" placeholder="Masukkan nama pengguna" required />

        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Masukkan email" required />

        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required />

        <label>Pilih Genre Musik Favorit</label>
        <div class="genre-container" id="genreContainer">
            <div class="genre-btn" data-genre="Pop">Pop</div>
            <div class="genre-btn" data-genre="Rock">Rock</div>
            <div class="genre-btn" data-genre="Jazz">Jazz</div>
            <div class="genre-btn" data-genre="Hip Hop">Hip Hop</div>
            <div class="genre-btn" data-genre="Classical">Classical</div>
            <div class="genre-btn" data-genre="Electronic">Electronic</div>
        </div>

        <!-- Input tersembunyi menyimpan genre yg dipilih -->
        <input type="hidden" name="favoriteGenre" id="favoriteGenre" required />

        <button type="submit" class="register-btn">Register</button>
    </form>
</div>

<script src="register.js"></script>