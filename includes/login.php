<?php
session_start();
include 'koneksi.php'; // File koneksi dalam folder includes

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Ambil user dari database musicapp tabel user
    $stmt = $koneksi->prepare("SELECT * FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            // Set Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect berdasarkan role
            if ($user['role'] === 'admin') {
                header("Location: ../admin_upload.php"); 
            } else {
                header("Location: ../index.php"); 
            }
            exit;
        }
    }
    
    // Jika gagal
    echo "<script>alert('Username atau Password salah!'); window.location='../pages/login.html';</script>";
}
?>