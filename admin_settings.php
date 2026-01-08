<?php
session_start();
include 'includes/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

$message = "";
$messageType = "";

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Verify current password
    $stmt = $koneksi->prepare("SELECT password FROM user WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (password_verify($currentPassword, $user['password'])) {
        if ($newPassword === $confirmPassword) {
            if (strlen($newPassword) >= 6) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $koneksi->prepare("UPDATE user SET password = ? WHERE id = ?");
                $updateStmt->bind_param("si", $hashedPassword, $_SESSION['user_id']);
                if ($updateStmt->execute()) {
                    $message = "Password berhasil diubah!";
                    $messageType = "success";
                } else {
                    $message = "Gagal mengubah password.";
                    $messageType = "error";
                }
            } else {
                $message = "Password minimal 6 karakter.";
                $messageType = "error";
            }
        } else {
            $message = "Konfirmasi password tidak cocok.";
            $messageType = "error";
        }
    } else {
        $message = "Password saat ini salah.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Music App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --primary-green: #3B82F6;
            --primary-green-dark: #169c46;
            --bg-dark: #0a0a0a;
            --bg-card: rgba(18, 18, 18, 0.85);
            --text-primary: #ffffff;
            --text-secondary: #b3b3b3;
            --input-bg: rgba(255, 255, 255, 0.08);
            --input-border: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.08);
            --error-color: #ff6b6b;
            --success-color: #3B82F6;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-dark);
            color: var(--text-primary);
            min-height: 100vh;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: 
                radial-gradient(ellipse at 20% 20%, rgba(59, 130, 246, 0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 80%, rgba(168, 85, 247, 0.1) 0%, transparent 50%),
                linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #0a0a0a 100%);
            z-index: -1;
        }

        .admin-container { display: flex; min-height: 100vh; }

        .admin-sidebar {
            width: 280px;
            background: rgba(12, 12, 12, 0.95);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--glass-border);
            padding: 24px;
            position: fixed;
            height: 100vh;
        }

        .logo { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; }
        .logo-icon {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: white;
        }
        .logo-text {
            font-size: 22px; font-weight: 700;
            background: linear-gradient(135deg, var(--primary-green), #4ade80);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .admin-badge {
            background: linear-gradient(135deg, #f97316, #ea580c);
            padding: 4px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 600; margin-left: auto;
        }

        .nav-item {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 16px; border-radius: 12px; margin-bottom: 8px;
            cursor: pointer; transition: all 0.3s ease;
            color: var(--text-secondary); text-decoration: none; font-weight: 500;
        }
        .nav-item:hover { background: rgba(255, 255, 255, 0.05); color: var(--text-primary); }
        .nav-item.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(59, 130, 246, 0.05));
            color: var(--primary-green); border-left: 3px solid var(--primary-green);
        }
        .nav-item i { width: 22px; text-align: center; }
        .logout-btn {
            margin-top: 30px;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }

        .admin-main { margin-left: 280px; flex: 1; padding: 40px; }
        .page-header { margin-bottom: 40px; }
        .page-title {
            font-size: 32px; font-weight: 700; margin-bottom: 8px;
            background: linear-gradient(135deg, #fff, #b3b3b3);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .page-subtitle { color: var(--text-secondary); font-size: 15px; }

        .alert {
            padding: 16px 20px; border-radius: 12px; margin-bottom: 24px;
            display: flex; align-items: center; gap: 12px;
        }
        .alert.success { background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); color: var(--success-color); }
        .alert.error { background: rgba(255, 107, 107, 0.15); border: 1px solid rgba(255, 107, 107, 0.3); color: var(--error-color); }

        .settings-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }

        .card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px;
        }

        .card-title {
            font-size: 18px; font-weight: 600; margin-bottom: 24px;
            display: flex; align-items: center; gap: 10px;
        }
        .card-title i { color: var(--primary-green); }

        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block; margin-bottom: 8px;
            font-weight: 500; font-size: 14px;
        }
        .form-control {
            width: 100%; padding: 14px 16px;
            background: var(--input-bg);
            border: 2px solid var(--input-border);
            border-radius: 12px;
            color: var(--text-primary);
            font-family: inherit; font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 10px; padding: 14px 28px;
            border: none; border-radius: 12px;
            font-family: inherit; font-size: 15px; font-weight: 600;
            cursor: pointer; transition: all 0.3s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            color: white; width: 100%;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px -5px rgba(59, 130, 246, 0.5);
        }

        .info-item {
            display: flex; justify-content: space-between;
            padding: 16px 0;
            border-bottom: 1px solid var(--glass-border);
        }
        .info-item:last-child { border-bottom: none; }
        .info-label { color: var(--text-secondary); }
        .info-value { font-weight: 500; }

        .version-badge {
            background: rgba(59, 130, 246, 0.2);
            padding: 6px 14px; border-radius: 20px;
            font-size: 12px; color: var(--primary-green);
        }

        @media (max-width: 1200px) {
            .settings-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-music"></i></div>
                <span class="logo-text">Music App</span>
                <span class="admin-badge">ADMIN</span>
            </div>

            <nav>
                <a href="index.php" class="nav-item"><i class="fas fa-home"></i><span>Beranda User</span></a>
                <a href="admin_upload.php" class="nav-item"><i class="fas fa-cloud-upload-alt"></i><span>Upload Lagu</span></a>
                <a href="admin_albums.php" class="nav-item"><i class="fas fa-compact-disc"></i><span>Kelola Album</span></a>
                <a href="admin_users.php" class="nav-item"><i class="fas fa-users"></i><span>Kelola User</span></a>
                <a href="admin_stats.php" class="nav-item"><i class="fas fa-chart-bar"></i><span>Statistik</span></a>
                <a href="admin_settings.php" class="nav-item active"><i class="fas fa-cog"></i><span>Pengaturan</span></a>
                <a href="includes/logout.php" class="nav-item logout-btn"><i class="fas fa-sign-out-alt"></i><span>Keluar</span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="page-header">
                <h1 class="page-title">Pengaturan</h1>
                <p class="page-subtitle">Kelola pengaturan akun dan aplikasi</p>
            </div>

            <?php if($message): ?>
                <div class="alert <?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="settings-grid">
                <div class="card">
                    <h3 class="card-title"><i class="fas fa-lock"></i> Ubah Password</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Password
                        </button>
                    </form>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-info-circle"></i> Informasi Akun</h3>
                    <div class="info-item">
                        <span class="info-label">Username</span>
                        <span class="info-value"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Role</span>
                        <span class="info-value"><?php echo ucfirst($_SESSION['role']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">User ID</span>
                        <span class="info-value">#<?php echo $_SESSION['user_id']; ?></span>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-server"></i> Informasi Aplikasi</h3>
                    <div class="info-item">
                        <span class="info-label">Nama Aplikasi</span>
                        <span class="info-value">Music App</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Versi</span>
                        <span class="version-badge">v1.0.0</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Developer</span>
                        <span class="info-value">Your Name</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">PHP Version</span>
                        <span class="info-value"><?php echo phpversion(); ?></span>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-database"></i> Database Info</h3>
                    <div class="info-item">
                        <span class="info-label">Database</span>
                        <span class="info-value">musicapp</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Server</span>
                        <span class="info-value">localhost</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Charset</span>
                        <span class="info-value">UTF-8</span>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
