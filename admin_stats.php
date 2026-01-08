<?php
session_start();
include 'includes/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

// Ambil statistik
$totalSongs = $koneksi->query("SELECT COUNT(*) as total FROM songs")->fetch_assoc()['total'] ?? 0;
$totalUsers = $koneksi->query("SELECT COUNT(*) as total FROM user")->fetch_assoc()['total'] ?? 0;
$totalPlaylists = $koneksi->query("SELECT COUNT(*) as total FROM playlists")->fetch_assoc()['total'] ?? 0;
$totalAdmins = $koneksi->query("SELECT COUNT(*) as total FROM user WHERE role = 'admin'")->fetch_assoc()['total'] ?? 0;

// Genre favorit terpopuler
$genreStats = [];
$genreResult = $koneksi->query("SELECT genre_favorit, COUNT(*) as count FROM user WHERE genre_favorit IS NOT NULL GROUP BY genre_favorit ORDER BY count DESC LIMIT 5");
if ($genreResult) {
    while ($row = $genreResult->fetch_assoc()) {
        if (!empty($row['genre_favorit'])) {
            $genreStats[] = $row;
        }
    }
}

// Lagu terbaru
$recentSongs = [];
$songResult = $koneksi->query("SELECT * FROM songs ORDER BY id DESC LIMIT 5");
if ($songResult) {
    while ($row = $songResult->fetch_assoc()) {
        $recentSongs[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistik - Admin Music App</title>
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
            --glass-border: rgba(255, 255, 255, 0.08);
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            padding: 24px;
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }

        .stat-icon {
            width: 50px; height: 50px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; margin-bottom: 16px;
        }
        .stat-icon.green { background: rgba(59, 130, 246, 0.2); color: var(--primary-green); }
        .stat-icon.purple { background: rgba(168, 85, 247, 0.2); color: #a855f7; }
        .stat-icon.orange { background: rgba(249, 115, 22, 0.2); color: #f97316; }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }

        .stat-value { font-size: 32px; font-weight: 700; margin-bottom: 4px; }
        .stat-label { color: var(--text-secondary); font-size: 13px; }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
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

        .genre-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 0; border-bottom: 1px solid var(--glass-border);
        }
        .genre-item:last-child { border-bottom: none; }
        .genre-name { display: flex; align-items: center; gap: 12px; }
        .genre-icon {
            width: 36px; height: 36px;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--primary-green);
        }
        .genre-count {
            background: var(--primary-green);
            padding: 4px 12px; border-radius: 20px;
            font-size: 12px; font-weight: 600;
        }

        .song-item {
            display: flex; align-items: center; gap: 14px;
            padding: 12px; background: rgba(255, 255, 255, 0.03);
            border-radius: 10px; margin-bottom: 10px;
        }
        .song-cover {
            width: 45px; height: 45px;
            border-radius: 8px; object-fit: cover;
        }
        .song-info { flex: 1; }
        .song-title { font-weight: 500; font-size: 14px; }
        .song-artist { color: var(--text-secondary); font-size: 12px; }

        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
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
                <a href="admin_stats.php" class="nav-item active"><i class="fas fa-chart-bar"></i><span>Statistik</span></a>
                <a href="admin_settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Pengaturan</span></a>
                <a href="includes/logout.php" class="nav-item logout-btn"><i class="fas fa-sign-out-alt"></i><span>Keluar</span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="page-header">
                <h1 class="page-title">Statistik</h1>
                <p class="page-subtitle">Ringkasan data aplikasi Music App</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-music"></i></div>
                    <div class="stat-value"><?php echo $totalSongs; ?></div>
                    <div class="stat-label">Total Lagu</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?php echo $totalUsers; ?></div>
                    <div class="stat-label">Total User</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-list"></i></div>
                    <div class="stat-value"><?php echo $totalPlaylists; ?></div>
                    <div class="stat-label">Total Playlist</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-user-shield"></i></div>
                    <div class="stat-value"><?php echo $totalAdmins; ?></div>
                    <div class="stat-label">Total Admin</div>
                </div>
            </div>

            <div class="content-grid">
                <div class="card">
                    <h3 class="card-title"><i class="fas fa-heart"></i> Genre Favorit Terpopuler</h3>
                    <?php if (empty($genreStats)): ?>
                        <p style="color: var(--text-secondary);">Belum ada data genre</p>
                    <?php else: ?>
                        <?php foreach ($genreStats as $genre): ?>
                        <div class="genre-item">
                            <div class="genre-name">
                                <div class="genre-icon"><i class="fas fa-headphones"></i></div>
                                <span><?php echo htmlspecialchars($genre['genre_favorit']); ?></span>
                            </div>
                            <span class="genre-count"><?php echo $genre['count']; ?> user</span>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-clock"></i> Lagu Terbaru</h3>
                    <?php if (empty($recentSongs)): ?>
                        <p style="color: var(--text-secondary);">Belum ada lagu</p>
                    <?php else: ?>
                        <?php foreach ($recentSongs as $song): ?>
                        <div class="song-item">
                            <img src="<?php echo htmlspecialchars($song['image']); ?>" class="song-cover" alt="Cover" onerror="this.src='https://placehold.co/45x45?text=🎵'">
                            <div class="song-info">
                                <div class="song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                <div class="song-artist"><?php echo htmlspecialchars($song['artist']); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
