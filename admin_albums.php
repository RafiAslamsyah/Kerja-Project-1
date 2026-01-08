<?php
session_start();
include 'includes/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

$message = "";
$messageType = "";
$editAlbum = null;

// Handle Delete Album
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $albumId = (int)$_GET['delete'];
    
    // Get album cover to delete file
    $stmt = $koneksi->prepare("SELECT cover_image FROM albums WHERE id = ?");
    $stmt->bind_param("i", $albumId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $album = $result->fetch_assoc();
        if (!empty($album['cover_image']) && file_exists($album['cover_image'])) {
            unlink($album['cover_image']);
        }
        
        $deleteStmt = $koneksi->prepare("DELETE FROM albums WHERE id = ?");
        $deleteStmt->bind_param("i", $albumId);
        
        if ($deleteStmt->execute()) {
            $message = "Album berhasil dihapus!";
            $messageType = "success";
        } else {
            $message = "Gagal menghapus album.";
            $messageType = "error";
        }
    }
}

// Handle Remove Song from Album
if (isset($_GET['remove_song']) && isset($_GET['album_id'])) {
    $songId = (int)$_GET['remove_song'];
    $albumId = (int)$_GET['album_id'];
    
    $stmt = $koneksi->prepare("DELETE FROM album_songs WHERE album_id = ? AND song_id = ?");
    $stmt->bind_param("ii", $albumId, $songId);
    
    if ($stmt->execute()) {
        $message = "Lagu dihapus dari album!";
        $messageType = "success";
    }
    header("Location: admin_albums.php?edit=" . $albumId);
    exit;
}

// Handle Create/Update Album
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['album_title'])) {
    $title = $_POST['album_title'];
    $artist = $_POST['album_artist'];
    $description = $_POST['album_description'] ?? '';
    $albumId = isset($_POST['album_id']) ? (int)$_POST['album_id'] : 0;
    
    $coverPath = '';
    
    // Handle cover upload
    if (!empty($_FILES['album_cover']['name'])) {
        $targetDir = "uploads/albums/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);
        
        $coverName = time() . '_' . basename($_FILES['album_cover']['name']);
        $targetFile = $targetDir . $coverName;
        $imageType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        
        if (in_array($imageType, ['jpg', 'jpeg', 'png', 'webp'])) {
            if (move_uploaded_file($_FILES['album_cover']['tmp_name'], $targetFile)) {
                $coverPath = $targetFile;
            }
        }
    }
    
    if ($albumId > 0) {
        // Update existing album
        if ($coverPath) {
            $stmt = $koneksi->prepare("UPDATE albums SET title = ?, artist = ?, description = ?, cover_image = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $title, $artist, $description, $coverPath, $albumId);
        } else {
            $stmt = $koneksi->prepare("UPDATE albums SET title = ?, artist = ?, description = ? WHERE id = ?");
            $stmt->bind_param("sssi", $title, $artist, $description, $albumId);
        }
        
        if ($stmt->execute()) {
            $message = "Album berhasil diupdate!";
            $messageType = "success";
        }
    } else {
        // Create new album
        $stmt = $koneksi->prepare("INSERT INTO albums (title, artist, description, cover_image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $artist, $description, $coverPath);
        
        if ($stmt->execute()) {
            $message = "Album berhasil dibuat!";
            $messageType = "success";
            $albumId = $koneksi->insert_id;
        }
    }
    
    // Handle adding songs to album
    if (!empty($_POST['add_songs']) && $albumId > 0) {
        $maxOrder = 0;
        $orderResult = $koneksi->query("SELECT MAX(track_order) as max_order FROM album_songs WHERE album_id = $albumId");
        if ($orderRow = $orderResult->fetch_assoc()) {
            $maxOrder = (int)$orderRow['max_order'];
        }
        
        foreach ($_POST['add_songs'] as $songId) {
            $maxOrder++;
            $checkStmt = $koneksi->prepare("SELECT id FROM album_songs WHERE album_id = ? AND song_id = ?");
            $checkStmt->bind_param("ii", $albumId, $songId);
            $checkStmt->execute();
            
            if ($checkStmt->get_result()->num_rows === 0) {
                $insertStmt = $koneksi->prepare("INSERT INTO album_songs (album_id, song_id, track_order) VALUES (?, ?, ?)");
                $insertStmt->bind_param("iii", $albumId, $songId, $maxOrder);
                $insertStmt->execute();
            }
        }
        $message = "Lagu berhasil ditambahkan ke album!";
        $messageType = "success";
    }
}

// Handle new song upload to album
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_song_title']) && isset($_POST['target_album_id'])) {
    $albumId = (int)$_POST['target_album_id'];
    $title = $_POST['new_song_title'];
    $artist = $_POST['new_song_artist'];
    $duration = $_POST['new_song_duration'];
    
    $targetDirImg = "uploads/images/";
    $targetDirMusic = "uploads/music/";
    if (!file_exists($targetDirImg)) mkdir($targetDirImg, 0777, true);
    if (!file_exists($targetDirMusic)) mkdir($targetDirMusic, 0777, true);
    
    $imgName = time() . '_' . basename($_FILES['new_song_image']['name']);
    $musicName = time() . '_' . basename($_FILES['new_song_file']['name']);
    
    if (move_uploaded_file($_FILES['new_song_image']['tmp_name'], $targetDirImg . $imgName) &&
        move_uploaded_file($_FILES['new_song_file']['tmp_name'], $targetDirMusic . $musicName)) {
        
        $stmt = $koneksi->prepare("INSERT INTO songs (title, artist, duration, image, file_path) VALUES (?, ?, ?, ?, ?)");
        $imgPath = $targetDirImg . $imgName;
        $musicPath = $targetDirMusic . $musicName;
        $stmt->bind_param("sssss", $title, $artist, $duration, $imgPath, $musicPath);
        
        if ($stmt->execute()) {
            $songId = $koneksi->insert_id;
            
            $maxOrder = 0;
            $orderResult = $koneksi->query("SELECT MAX(track_order) as max_order FROM album_songs WHERE album_id = $albumId");
            if ($orderRow = $orderResult->fetch_assoc()) {
                $maxOrder = (int)$orderRow['max_order'];
            }
            $maxOrder++;
            
            $insertStmt = $koneksi->prepare("INSERT INTO album_songs (album_id, song_id, track_order) VALUES (?, ?, ?)");
            $insertStmt->bind_param("iii", $albumId, $songId, $maxOrder);
            $insertStmt->execute();
            
            $message = "Lagu baru berhasil diupload ke album!";
            $messageType = "success";
        }
    }
    header("Location: admin_albums.php?edit=" . $albumId);
    exit;
}

// Get album for editing
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $koneksi->prepare("SELECT * FROM albums WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editAlbum = $stmt->get_result()->fetch_assoc();
}

// Get all albums
$albums = [];
$result = $koneksi->query("SELECT a.*, COUNT(aso.id) as song_count FROM albums a LEFT JOIN album_songs aso ON a.id = aso.album_id GROUP BY a.id ORDER BY a.id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $albums[] = $row;
    }
}

// Get all songs for dropdown
$allSongs = [];
$songResult = $koneksi->query("SELECT * FROM songs ORDER BY title ASC");
if ($songResult) {
    while ($row = $songResult->fetch_assoc()) {
        $allSongs[] = $row;
    }
}

// Get songs in current album
$albumSongs = [];
if ($editAlbum) {
    $stmt = $koneksi->prepare("SELECT s.*, aso.track_order FROM songs s 
        JOIN album_songs aso ON s.id = aso.song_id 
        WHERE aso.album_id = ? 
        ORDER BY aso.track_order ASC");
    $stmt->bind_param("i", $editAlbum['id']);
    $stmt->execute();
    $albumSongResult = $stmt->get_result();
    while ($row = $albumSongResult->fetch_assoc()) {
        $albumSongs[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Album - Admin Music App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-green: #3B82F6;
            --primary-green-dark: #169c46;
            --bg-dark: #0a0a0a;
            --bg-card: rgba(18, 18, 18, 0.85);
            --text-primary: #ffffff;
            --text-secondary: #b3b3b3;
            --input-bg: rgba(255, 255, 255, 0.08);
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
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .page-title {
            font-size: 32px; font-weight: 700;
            background: linear-gradient(135deg, #fff, #b3b3b3);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        .toast-container { position: fixed; top: 24px; right: 24px; z-index: 9999; }
        .toast {
            min-width: 320px; padding: 16px 20px; border-radius: 14px;
            display: flex; align-items: center; gap: 14px;
            backdrop-filter: blur(20px); margin-bottom: 12px;
            animation: toastSlideIn 0.4s ease;
        }
        .toast.success { background: linear-gradient(135deg, rgba(59, 130, 246, 0.95), rgba(22, 156, 70, 0.95)); color: white; }
        .toast.error { background: linear-gradient(135deg, rgba(239, 68, 68, 0.95), rgba(185, 28, 28, 0.95)); color: white; }
        @keyframes toastSlideIn { from { opacity: 0; transform: translateX(100%); } to { opacity: 1; transform: translateX(0); } }

        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 1200px) { .content-grid { grid-template-columns: 1fr; } }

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
        .form-label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .form-control {
            width: 100%; padding: 14px 16px;
            background: var(--input-bg); border: 2px solid var(--glass-border);
            border-radius: 12px; color: var(--text-primary);
            font-family: inherit; font-size: 14px; transition: all 0.3s ease;
        }
        .form-control:focus { outline: none; border-color: var(--primary-green); }
        textarea.form-control { min-height: 80px; resize: vertical; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 10px; padding: 14px 28px; border: none; border-radius: 12px;
            font-family: inherit; font-size: 15px; font-weight: 600;
            cursor: pointer; transition: all 0.3s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            color: white; width: 100%;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 30px -5px rgba(59, 130, 246, 0.5); }
        .btn-secondary {
            background: var(--input-bg); border: 1px solid var(--glass-border);
            color: var(--text-primary);
        }

        .albums-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }

        .album-card {
            background: var(--input-bg); border-radius: 12px;
            padding: 16px; transition: all 0.3s ease; cursor: pointer;
            position: relative;
        }
        .album-card:hover { background: rgba(255, 255, 255, 0.1); transform: translateY(-4px); }
        .album-cover {
            width: 100%; aspect-ratio: 1; border-radius: 8px;
            object-fit: cover; margin-bottom: 12px;
            background: linear-gradient(135deg, #333, #222);
        }
        .album-title { font-weight: 600; font-size: 14px; margin-bottom: 4px; }
        .album-artist { color: var(--text-secondary); font-size: 12px; margin-bottom: 4px; }
        .album-count { color: var(--text-secondary); font-size: 11px; }
        .album-actions {
            position: absolute; top: 12px; right: 12px;
            display: flex; gap: 8px; opacity: 0; transition: all 0.3s ease;
        }
        .album-card:hover .album-actions { opacity: 1; }
        .album-btn {
            width: 32px; height: 32px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; cursor: pointer; border: none; transition: all 0.2s ease;
        }
        .album-btn-edit { background: rgba(59, 130, 246, 0.8); color: white; }
        .album-btn-delete { background: rgba(239, 68, 68, 0.8); color: white; }

        .song-select { max-height: 200px; overflow-y: auto; background: var(--input-bg); border-radius: 12px; padding: 12px; }
        .song-checkbox {
            display: flex; align-items: center; gap: 12px;
            padding: 10px; border-radius: 8px; margin-bottom: 6px;
            transition: all 0.2s ease; cursor: pointer;
        }
        .song-checkbox:hover { background: rgba(255, 255, 255, 0.05); }
        .song-checkbox input { width: 18px; height: 18px; accent-color: var(--primary-green); }
        .song-checkbox-cover { width: 40px; height: 40px; border-radius: 6px; object-fit: cover; }
        .song-checkbox-info { flex: 1; }
        .song-checkbox-title { font-size: 13px; font-weight: 500; }
        .song-checkbox-artist { font-size: 11px; color: var(--text-secondary); }

        .album-song-item {
            display: flex; align-items: center; gap: 14px;
            padding: 12px; background: var(--input-bg); border-radius: 10px;
            margin-bottom: 8px;
        }
        .album-song-order {
            width: 28px; height: 28px; background: rgba(59, 130, 246, 0.2);
            border-radius: 6px; display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 600; color: var(--primary-green);
        }
        .album-song-cover { width: 45px; height: 45px; border-radius: 6px; object-fit: cover; }
        .album-song-info { flex: 1; }
        .album-song-title { font-size: 14px; font-weight: 500; }
        .album-song-artist { font-size: 12px; color: var(--text-secondary); }
        .album-song-remove {
            width: 32px; height: 32px; background: rgba(255, 107, 107, 0.1);
            border: none; border-radius: 8px; color: #ff6b6b;
            cursor: pointer; transition: all 0.2s ease;
        }
        .album-song-remove:hover { background: rgba(255, 107, 107, 0.2); }

        .back-btn { margin-bottom: 20px; }

        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="toast-container" id="toastContainer"></div>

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
                <a href="admin_albums.php" class="nav-item active"><i class="fas fa-compact-disc"></i><span>Kelola Album</span></a>
                <a href="admin_users.php" class="nav-item"><i class="fas fa-users"></i><span>Kelola User</span></a>
                <a href="admin_stats.php" class="nav-item"><i class="fas fa-chart-bar"></i><span>Statistik</span></a>
                <a href="admin_settings.php" class="nav-item"><i class="fas fa-cog"></i><span>Pengaturan</span></a>
                <a href="includes/logout.php" class="nav-item logout-btn"><i class="fas fa-sign-out-alt"></i><span>Keluar</span></a>
            </nav>
        </aside>

        <main class="admin-main">
            <?php if ($editAlbum): ?>
            <!-- Edit Album View -->
            <a href="admin_albums.php" class="btn btn-secondary back-btn"><i class="fas fa-arrow-left"></i> Kembali</a>
            
            <div class="page-header">
                <h1 class="page-title">Edit Album: <?php echo htmlspecialchars($editAlbum['title']); ?></h1>
            </div>

            <div class="content-grid">
                <div class="card">
                    <h3 class="card-title"><i class="fas fa-edit"></i> Detail Album</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="album_id" value="<?php echo $editAlbum['id']; ?>">
                        <div class="form-group">
                            <label class="form-label">Judul Album</label>
                            <input type="text" name="album_title" class="form-control" value="<?php echo htmlspecialchars($editAlbum['title']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Artis</label>
                            <input type="text" name="album_artist" class="form-control" value="<?php echo htmlspecialchars($editAlbum['artist']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="album_description" class="form-control"><?php echo htmlspecialchars($editAlbum['description']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cover Album (Kosongkan jika tidak ingin mengubah)</label>
                            <input type="file" name="album_cover" class="form-control" accept="image/*">
                            <?php if ($editAlbum['cover_image']): ?>
                            <img src="<?php echo $editAlbum['cover_image']; ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;margin-top:10px;">
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    </form>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-music"></i> Lagu dalam Album (<?php echo count($albumSongs); ?>)</h3>
                    <?php if (empty($albumSongs)): ?>
                        <p style="color: var(--text-secondary);">Belum ada lagu dalam album ini.</p>
                    <?php else: ?>
                        <?php foreach ($albumSongs as $song): ?>
                        <div class="album-song-item">
                            <div class="album-song-order"><?php echo $song['track_order']; ?></div>
                            <img src="<?php echo htmlspecialchars($song['image']); ?>" class="album-song-cover" onerror="this.src='https://placehold.co/45x45?text=🎵'">
                            <div class="album-song-info">
                                <div class="album-song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                <div class="album-song-artist"><?php echo htmlspecialchars($song['artist']); ?></div>
                            </div>
                            <a href="?remove_song=<?php echo $song['id']; ?>&album_id=<?php echo $editAlbum['id']; ?>" class="album-song-remove" onclick="return confirm('Hapus lagu ini dari album?')">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <h4 style="margin-top:24px;margin-bottom:12px;font-size:14px;"><i class="fas fa-plus" style="color:var(--primary-green);margin-right:8px;"></i>Tambah Lagu Existing</h4>
                    <form method="POST">
                        <input type="hidden" name="album_id" value="<?php echo $editAlbum['id']; ?>">
                        <input type="hidden" name="album_title" value="<?php echo htmlspecialchars($editAlbum['title']); ?>">
                        <input type="hidden" name="album_artist" value="<?php echo htmlspecialchars($editAlbum['artist']); ?>">
                        <div class="song-select">
                            <?php 
                            $existingSongIds = array_column($albumSongs, 'id');
                            foreach ($allSongs as $song): 
                                if (in_array($song['id'], $existingSongIds)) continue;
                            ?>
                            <label class="song-checkbox">
                                <input type="checkbox" name="add_songs[]" value="<?php echo $song['id']; ?>">
                                <img src="<?php echo htmlspecialchars($song['image']); ?>" class="song-checkbox-cover" onerror="this.src='https://placehold.co/40x40?text=🎵'">
                                <div class="song-checkbox-info">
                                    <div class="song-checkbox-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                    <div class="song-checkbox-artist"><?php echo htmlspecialchars($song['artist']); ?></div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top:12px;"><i class="fas fa-plus"></i> Tambahkan Lagu Terpilih</button>
                    </form>
                </div>

                <div class="card" style="grid-column: span 2;">
                    <h3 class="card-title"><i class="fas fa-upload"></i> Upload Lagu Baru ke Album</h3>
                    <form method="POST" enctype="multipart/form-data" id="newSongForm">
                        <input type="hidden" name="target_album_id" value="<?php echo $editAlbum['id']; ?>">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                            <div class="form-group">
                                <label class="form-label">Judul Lagu</label>
                                <input type="text" name="new_song_title" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nama Artis</label>
                                <input type="text" name="new_song_artist" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Cover Lagu</label>
                                <input type="file" name="new_song_image" class="form-control" accept="image/*" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">File Lagu</label>
                                <input type="file" name="new_song_file" id="newSongFile" class="form-control" accept="audio/*" required>
                                <input type="hidden" name="new_song_duration" id="newSongDuration">
                                <div id="newSongDurationInfo" style="margin-top:6px;font-size:12px;color:var(--text-secondary);"></div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top:10px;"><i class="fas fa-upload"></i> Upload & Tambahkan ke Album</button>
                    </form>
                </div>
            </div>

            <script>
            document.getElementById('newSongFile').addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const audio = new Audio();
                    audio.src = URL.createObjectURL(file);
                    audio.addEventListener('loadedmetadata', function() {
                        const minutes = Math.floor(audio.duration / 60);
                        const seconds = Math.floor(audio.duration % 60);
                        const formatted = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
                        document.getElementById('newSongDuration').value = formatted;
                        document.getElementById('newSongDurationInfo').innerHTML = '<i class="fas fa-check-circle" style="color:var(--primary-green);"></i> Durasi: ' + formatted;
                    });
                }
            });
            </script>

            <?php else: ?>
            <!-- Album List View -->
            <div class="page-header">
                <h1 class="page-title">Kelola Album</h1>
            </div>

            <div class="content-grid">
                <div class="card">
                    <h3 class="card-title"><i class="fas fa-plus-circle"></i> Buat Album Baru</h3>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Judul Album</label>
                            <input type="text" name="album_title" class="form-control" placeholder="Contoh: Greatest Hits" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nama Artis</label>
                            <input type="text" name="album_artist" class="form-control" placeholder="Contoh: The Weeknd">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="album_description" class="form-control" placeholder="Deskripsi singkat album..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Cover Album</label>
                            <input type="file" name="album_cover" class="form-control" accept="image/*">
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Buat Album</button>
                    </form>
                </div>

                <div class="card">
                    <h3 class="card-title"><i class="fas fa-compact-disc"></i> Daftar Album (<?php echo count($albums); ?>)</h3>
                    <?php if (empty($albums)): ?>
                        <p style="color: var(--text-secondary);">Belum ada album. Buat album pertama Anda!</p>
                    <?php else: ?>
                        <div class="albums-grid">
                            <?php foreach ($albums as $album): ?>
                            <div class="album-card" onclick="window.location='?edit=<?php echo $album['id']; ?>'">
                                <div class="album-actions">
                                    <a href="?edit=<?php echo $album['id']; ?>" class="album-btn album-btn-edit" onclick="event.stopPropagation()"><i class="fas fa-edit"></i></a>
                                    <a href="?delete=<?php echo $album['id']; ?>" class="album-btn album-btn-delete" onclick="event.stopPropagation(); return confirm('Hapus album ini?')"><i class="fas fa-trash"></i></a>
                                </div>
                                <?php if ($album['cover_image']): ?>
                                    <img src="<?php echo htmlspecialchars($album['cover_image']); ?>" class="album-cover" onerror="this.style.background='linear-gradient(135deg,#333,#222)'">
                                <?php else: ?>
                                    <div class="album-cover" style="display:flex;align-items:center;justify-content:center;"><i class="fas fa-compact-disc" style="font-size:48px;color:#555;"></i></div>
                                <?php endif; ?>
                                <div class="album-title"><?php echo htmlspecialchars($album['title']); ?></div>
                                <div class="album-artist"><?php echo htmlspecialchars($album['artist'] ?: 'Various Artists'); ?></div>
                                <div class="album-count"><i class="fas fa-music"></i> <?php echo $album['song_count']; ?> lagu</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function showToast(type, title, message) {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><div><strong>${title}</strong><br>${message}</div>`;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 5000);
    }
    
    <?php if($message): ?>
    showToast('<?php echo $messageType; ?>', '<?php echo $messageType === "success" ? "Berhasil!" : "Error!"; ?>', '<?php echo addslashes($message); ?>');
    <?php endif; ?>
    </script>
</body>
</html>
