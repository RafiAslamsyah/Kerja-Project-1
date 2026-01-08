<?php
session_start();
include 'includes/koneksi.php';

// Cek admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

$message = "";
$messageType = "";

// Handle delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    // Jangan hapus diri sendiri
    if ($userId != $_SESSION['user_id']) {
        $stmt = $koneksi->prepare("DELETE FROM user WHERE id = ?");
        $stmt->bind_param("i", $userId);
        if ($stmt->execute()) {
            $message = "User berhasil dihapus!";
            $messageType = "success";
        } else {
            $message = "Gagal menghapus user.";
            $messageType = "error";
        }
    } else {
        $message = "Tidak bisa menghapus akun sendiri!";
        $messageType = "error";
    }
}

// Handle update role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['role'];
    
    if ($userId != $_SESSION['user_id']) {
        $stmt = $koneksi->prepare("UPDATE user SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $newRole, $userId);
        if ($stmt->execute()) {
            $message = "Role user berhasil diupdate!";
            $messageType = "success";
        } else {
            $message = "Gagal update role.";
            $messageType = "error";
        }
    } else {
        $message = "Tidak bisa mengubah role sendiri!";
        $messageType = "error";
    }
}

// Ambil semua user
$users = [];
$result = $koneksi->query("SELECT * FROM user ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin Music App</title>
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
            top: 0; left: 0;
            width: 100%; height: 100%;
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

        .card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px;
        }

        .users-table { width: 100%; border-collapse: collapse; }
        .users-table th, .users-table td { padding: 16px; text-align: left; border-bottom: 1px solid var(--glass-border); }
        .users-table th { color: var(--text-secondary); font-weight: 500; font-size: 13px; }
        .users-table tr:hover { background: rgba(255, 255, 255, 0.03); }

        .user-avatar {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 16px;
        }

        .role-badge {
            padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 500;
        }
        .role-admin { background: rgba(249, 115, 22, 0.2); color: #f97316; }
        .role-user { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }

        .btn-sm {
            padding: 8px 14px; border: none; border-radius: 8px;
            font-size: 12px; cursor: pointer; transition: all 0.3s ease;
        }
        .btn-danger { background: rgba(255, 107, 107, 0.2); color: #ff6b6b; }
        .btn-danger:hover { background: rgba(255, 107, 107, 0.3); }

        select.role-select {
            background: var(--input-bg); border: 1px solid var(--glass-border);
            padding: 8px 12px; border-radius: 8px; color: var(--text-primary);
            font-family: inherit; cursor: pointer;
        }

        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; padding: 20px; }
            .users-table { font-size: 12px; }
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
                <a href="admin_users.php" class="nav-item active"><i class="fas fa-users"></i><span>Kelola User</span></a>
                <a href="admin_stats.php" class="nav-item"><i class="fas fa-chart-bar"></i><span>Statistik</span></a>
                <a href="admin_settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Pengaturan</span></a>
                <a href="includes/logout.php" class="nav-item logout-btn"><i class="fas fa-sign-out-alt"></i><span>Keluar</span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="page-header">
                <h1 class="page-title">Kelola User</h1>
                <p class="page-subtitle">Kelola semua pengguna aplikasi</p>
            </div>

            <?php if($message): ?>
                <div class="alert <?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Genre Favorit</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" class="role-select" onchange="this.form.submit()" <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <input type="hidden" name="update_role" value="1">
                                </form>
                            </td>
                            <td><?php echo htmlspecialchars($user['genre_favorit'] ?? '-'); ?></td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete=<?php echo $user['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Yakin hapus user ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 12px;">Anda</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
