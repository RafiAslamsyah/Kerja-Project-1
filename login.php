<?php
session_start();

// Koneksi database
$host = "localhost";
$dbname = "spotify_clone";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data dari form
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$genres = $_POST['genres'] ?? []; // array genre yang dipilih

// Validasi sederhana
if (empty($username) || empty($password)) {
    die("Username dan password harus diisi.");
}

// Cari user berdasarkan username
$sql = "SELECT * FROM users WHERE username = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Verifikasi password
    if (password_verify($password, $user['password'])) {
        // Login berhasil
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['genres'] = $genres; // simpan genre favorit ke session

        echo "Login berhasil! Selamat datang, " . htmlspecialchars($user['username']) . "<br>";
        echo "Genre favorit Anda: " . implode(", ", $genres);

        // Redirect ke halaman utama atau dashboard
        // header("Location: dashboard.php");
        // exit;
    } else {
        echo "Password salah!";
    }
} else {
    echo "User  tidak ditemukan!";
}

$stmt->close();
$conn->close();
?>
