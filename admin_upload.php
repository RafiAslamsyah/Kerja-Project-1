<?php
session_start();
include 'includes/koneksi.php';

// Cek apakah user sudah login dan role-nya ADMIN
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Halaman ini khusus Admin.'); window.location='index.php';</script>";
    exit;
}

$message = "";
$messageType = "";

// Handle Delete Song
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $songId = (int)$_GET['delete'];
    
    // Ambil info file sebelum dihapus
    $stmt = $koneksi->prepare("SELECT image, file_path FROM songs WHERE id = ?");
    $stmt->bind_param("i", $songId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $song = $result->fetch_assoc();
        
        // Hapus file gambar
        if (!empty($song['image']) && file_exists($song['image'])) {
            unlink($song['image']);
        }
        
        // Hapus file musik
        if (!empty($song['file_path']) && file_exists($song['file_path'])) {
            unlink($song['file_path']);
        }
        
        // Hapus dari database
        $deleteStmt = $koneksi->prepare("DELETE FROM songs WHERE id = ?");
        $deleteStmt->bind_param("i", $songId);
        
        if ($deleteStmt->execute()) {
            $message = "Lagu berhasil dihapus beserta file-nya!";
            $messageType = "success";
        } else {
            $message = "Gagal menghapus lagu dari database.";
            $messageType = "error";
        }
    } else {
        $message = "Lagu tidak ditemukan.";
        $messageType = "error";
    }
}

// Proses Upload saat tombol diklik
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['title'])) {
    $title = $_POST['title'];
    $artist = $_POST['artist'];
    $duration = $_POST['duration'];
    $lyrics = isset($_POST['lyrics']) ? trim($_POST['lyrics']) : '';
    
    // File Upload Handling
    $targetDirImg = "uploads/images/";
    $targetDirMusic = "uploads/music/";
    
    // Buat folder jika belum ada
    if (!file_exists($targetDirImg)) mkdir($targetDirImg, 0777, true);
    if (!file_exists($targetDirMusic)) mkdir($targetDirMusic, 0777, true);
    
    // Siapkan nama file unik
    $imgName = time() . '_' . basename($_FILES["image"]["name"]);
    $musicName = time() . '_' . basename($_FILES["musicFile"]["name"]);
    
    $targetFileImg = $targetDirImg . $imgName;
    $targetFileMusic = $targetDirMusic . $musicName;
    
    $uploadOk = 1;

    // Cek ekstensi file
    $imageFileType = strtolower(pathinfo($targetFileImg, PATHINFO_EXTENSION));
    $musicFileType = strtolower(pathinfo($targetFileMusic, PATHINFO_EXTENSION));

    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "webp") {
        $message = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
        $messageType = "error";
        $uploadOk = 0;
    }
    
    if($musicFileType != "mp3" && $musicFileType != "wav" && $musicFileType != "ogg") {
        $message = "Format lagu harus MP3, WAV, atau OGG.";
        $messageType = "error";
        $uploadOk = 0;
    }

    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFileImg) && 
            move_uploaded_file($_FILES["musicFile"]["tmp_name"], $targetFileMusic)) {
            
            $dbImgPath = "uploads/images/" . $imgName;
            $dbMusicPath = "uploads/music/" . $musicName;

            $stmt = $koneksi->prepare("INSERT INTO songs (title, artist, duration, image, file_path, lyrics) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $title, $artist, $duration, $dbImgPath, $dbMusicPath, $lyrics);
            
            if ($stmt->execute()) {
                $message = "Lagu berhasil ditambahkan!";
                $messageType = "success";
            } else {
                $message = "Database Error: " . $stmt->error;
                $messageType = "error";
            }
        } else {
            $message = "Terjadi error saat mengupload file.";
            $messageType = "error";
        }
    }
}

// Ambil daftar lagu yang sudah diupload
$songs = [];
$result = $koneksi->query("SELECT * FROM songs ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $songs[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Music App</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --primary-green: #3B82F6;
            --primary-green-light: #1ed760;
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-dark);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Animated Background */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(ellipse at 20% 20%, rgba(59, 130, 246, 0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 80%, rgba(168, 85, 247, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 40% 80%, rgba(236, 72, 153, 0.08) 0%, transparent 40%),
                linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #0a0a0a 100%);
            z-index: -1;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .admin-sidebar {
            width: 280px;
            background: rgba(12, 12, 12, 0.95);
            backdrop-filter: blur(20px);
            border-right: 1px solid var(--glass-border);
            padding: 24px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: white;
            box-shadow: 0 8px 20px -5px rgba(59, 130, 246, 0.4);
        }

        .logo-text {
            font-size: 22px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary-green), #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .admin-badge {
            background: linear-gradient(135deg, #f97316, #ea580c);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-left: auto;
        }

        .user-info {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 30px;
        }

        .user-info h3 {
            font-size: 14px;
            margin-bottom: 4px;
        }

        .user-info p {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
        }

        .nav-item.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(59, 130, 246, 0.05));
            color: var(--primary-green);
            border-left: 3px solid var(--primary-green);
        }

        .nav-item i {
            width: 22px;
            text-align: center;
        }

        .logout-btn {
            margin-top: 30px;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }

        .logout-btn:hover {
            background: rgba(255, 107, 107, 0.2);
        }

        /* Main Content */
        .admin-main {
            margin-left: 280px;
            flex: 1;
            padding: 40px;
        }

        .page-header {
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #fff, #b3b3b3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 15px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(59, 130, 246, 0.1));
            color: var(--primary-green);
        }

        .stat-icon.purple {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.2), rgba(168, 85, 247, 0.1));
            color: #a855f7;
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.2), rgba(249, 115, 22, 0.1));
            color: #f97316;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 13px;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Cards */
        .card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 28px;
        }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: var(--primary-green);
        }

        /* Toast Notification */
        .toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .toast {
            min-width: 320px;
            max-width: 420px;
            padding: 16px 20px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            gap: 14px;
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
            animation: toastSlideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
        }

        .toast.hiding {
            animation: toastSlideOut 0.3s ease forwards;
        }

        @keyframes toastSlideIn {
            from { 
                opacity: 0; 
                transform: translateX(100%);
            }
            to { 
                opacity: 1; 
                transform: translateX(0);
            }
        }

        @keyframes toastSlideOut {
            from { 
                opacity: 1; 
                transform: translateX(0);
            }
            to { 
                opacity: 0; 
                transform: translateX(100%);
            }
        }

        .toast.success {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.95), rgba(22, 156, 70, 0.95));
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }

        .toast.error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.95), rgba(185, 28, 28, 0.95));
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }

        .toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .toast-message {
            font-size: 13px;
            opacity: 0.9;
        }

        .toast-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .toast-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: rgba(255, 255, 255, 0.4);
            animation: toastProgress 5s linear forwards;
        }

        @keyframes toastProgress {
            from { width: 100%; }
            to { width: 0%; }
        }

        /* Delete Confirmation Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 9998;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-box {
            background: var(--bg-card);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 32px;
            max-width: 420px;
            width: 90%;
            text-align: center;
            transform: scale(0.9) translateY(20px);
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .modal-overlay.active .modal-box {
            transform: scale(1) translateY(0);
        }

        .modal-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: rgba(255, 107, 107, 0.15);
            border: 2px solid rgba(255, 107, 107, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 28px;
            color: #ff6b6b;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .modal-message {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .modal-song-name {
            background: var(--input-bg);
            padding: 10px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 500;
        }

        .modal-buttons {
            display: flex;
            gap: 12px;
        }

        .modal-btn {
            flex: 1;
            padding: 14px 20px;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .modal-btn-cancel {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            color: var(--text-primary);
        }

        .modal-btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .modal-btn-delete {
            background: linear-gradient(135deg, #ef4444, #b91c1c);
            border: none;
            color: white;
        }

        .modal-btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -5px rgba(239, 68, 68, 0.5);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            background: var(--input-bg);
            border: 2px solid var(--input-border);
            border-radius: 12px;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        .form-control::placeholder {
            color: var(--text-secondary);
        }

        .file-input-wrapper {
            position: relative;
        }

        .file-input-wrapper input[type="file"] {
            padding: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px -5px rgba(59, 130, 246, 0.5);
        }
        
        .btn-secondary {
            background: var(--input-bg);
            border: 1px solid var(--glass-border);
            color: var(--text-primary);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Lyrics Tabs */
        .lyrics-tab {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--glass-border);
            background: var(--input-bg);
            color: var(--text-secondary);
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .lyrics-tab:hover {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-primary);
        }
        
        .lyrics-tab.active {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-green-dark));
            border-color: var(--primary-green);
            color: white;
        }
        
        /* Lyrics Dropzone */
        .lyrics-dropzone {
            border: 2px dashed var(--glass-border);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }
        
        .lyrics-dropzone:hover {
            border-color: var(--primary-green);
            background: rgba(59, 130, 246, 0.05);
        }

        /* Songs Table */
        .songs-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .song-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px;
            background: var(--input-bg);
            border-radius: 12px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .song-item:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        .song-cover {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }

        .song-info {
            flex: 1;
            min-width: 0;
        }

        .song-title {
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .song-artist {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .song-duration {
            color: var(--text-secondary);
            font-size: 13px;
            margin-right: 10px;
        }

        .btn-delete {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .btn-delete:hover {
            background: rgba(255, 107, 107, 0.25);
            transform: scale(1.1);
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }

            .admin-main {
                margin-left: 0;
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
</style>
</head>
<body>
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <h3 class="modal-title">Hapus Lagu?</h3>
            <p class="modal-message">Lagu ini akan dihapus permanen beserta file-nya:</p>
            <div class="modal-song-name" id="modalSongName">
                <i class="fas fa-music"></i>
                <span></span>
            </div>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-cancel" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Batal
                </button>
                <a href="#" class="modal-btn modal-btn-delete" id="confirmDeleteBtn">
                    <i class="fas fa-trash"></i> Ya, Hapus
                </a>
            </div>
        </div>
    </div>

    <script>
    // Toast Notification System
    function showToast(type, title, message) {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
        
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="fas fa-${icon}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="closeToast(this)">
                <i class="fas fa-times"></i>
            </button>
            <div class="toast-progress"></div>
        `;
        
        container.appendChild(toast);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.classList.add('hiding');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    function closeToast(btn) {
        const toast = btn.closest('.toast');
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 300);
    }
    
    // Delete Modal System
    function openDeleteModal(songId, songTitle) {
        const modal = document.getElementById('deleteModal');
        const songName = document.getElementById('modalSongName').querySelector('span');
        const confirmBtn = document.getElementById('confirmDeleteBtn');
        
        songName.textContent = songTitle;
        confirmBtn.href = '?delete=' + songId;
        modal.classList.add('active');
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.remove('active');
    }
    
    // Close modal on overlay click
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) closeDeleteModal();
    });
    
    // Show toast from PHP message
    <?php if($message): ?>
    document.addEventListener('DOMContentLoaded', function() {
        showToast(
            '<?php echo $messageType; ?>',
            '<?php echo $messageType === "success" ? "Berhasil!" : "Error!"; ?>',
            '<?php echo addslashes($message); ?>'
        );
    });
    <?php endif; ?>
    </script>

    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-music"></i>
                </div>
                <span class="logo-text">Music App</span>
                <span class="admin-badge">ADMIN</span>
            </div>

            <div class="user-info">
                <h3>Selamat datang,</h3>
                <p><?php echo htmlspecialchars($_SESSION['username']); ?></p>
            </div>

            <nav class="nav-menu">
                <a href="index.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Beranda User</span>
                </a>
                <a href="admin_upload.php" class="nav-item active">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>Upload Lagu</span>
                </a>
                <a href="admin_albums.php" class="nav-item">
                    <i class="fas fa-compact-disc"></i>
                    <span>Kelola Album</span>
                </a>
                <a href="admin_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Kelola User</span>
                </a>
                <a href="admin_stats.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistik</span>
                </a>
                <a href="admin_settings.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
                <a href="includes/logout.php" class="nav-item logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Keluar</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="page-header">
                <h1 class="page-title">Admin Dashboard</h1>
                <p class="page-subtitle">Kelola konten musik aplikasi Anda</p>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-music"></i>
                    </div>
                    <div class="stat-value"><?php echo count($songs); ?></div>
                    <div class="stat-label">Total Lagu</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value">--</div>
                    <div class="stat-label">Total User</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-value">--</div>
                    <div class="stat-label">Total Playlist</div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Upload Form -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-upload"></i>
                            Upload Lagu Baru
                        </h2>
                    </div>




                    <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                        <div class="form-group">
                            <label class="form-label">Judul Lagu</label>
                            <input type="text" name="title" class="form-control" placeholder="Contoh: Blinding Lights" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nama Artis</label>
                            <input type="text" name="artist" class="form-control" placeholder="Contoh: The Weeknd" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Cover Album (JPG/PNG/WEBP)</label>
                            <input type="file" name="image" class="form-control" accept="image/*" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">File Lagu (MP3/WAV/OGG)</label>
                            <input type="file" name="musicFile" id="musicFileInput" class="form-control" accept="audio/*" required>
                            <input type="hidden" name="duration" id="durationInput" value="">
                            <div id="durationInfo" style="margin-top: 8px; font-size: 13px; color: var(--text-secondary);"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-microphone-alt" style="color: var(--primary-green);"></i>
                                Lirik Lagu (Opsional)
                            </label>
                            
                            <!-- Lyrics Input Tabs -->
                            <div class="lyrics-tabs" style="display: flex; gap: 10px; margin-bottom: 12px;">
                                <button type="button" class="lyrics-tab active" onclick="switchLyricsTab('manual')" id="tabManual">
                                    <i class="fas fa-keyboard"></i> Ketik Manual
                                </button>
                                <button type="button" class="lyrics-tab" onclick="switchLyricsTab('file')" id="tabFile">
                                    <i class="fas fa-file-upload"></i> Upload File
                                </button>
                                <a href="templates/lyrics_template.lrc" download class="lyrics-tab" style="text-decoration: none;">
                                    <i class="fas fa-download"></i> Download Template
                                </a>
                            </div>
                            
                            <!-- Manual Input -->
                            <div id="lyricsManual">
                                <textarea name="lyrics" id="lyricsTextarea" class="form-control" rows="6" placeholder="[00:00.00] Judul Lagu - Nama Artis
[00:05.00] 
[00:10.00] Verse 1:
[00:15.00] Baris pertama lirik lagu
[00:20.00] Baris kedua lirik lagu
[00:25.00] 
[00:30.00] Chorus:
[00:35.00] Lirik bagian chorus
[00:40.00] ..." style="resize: vertical; min-height: 150px; font-family: monospace;"></textarea>
                            </div>
                            
                            <!-- File Upload -->
                            <div id="lyricsFile" style="display: none;">
                                <div class="lyrics-dropzone" id="lyricsDropzone">
                                    <i class="fas fa-file-alt" style="font-size: 32px; color: var(--primary-green); margin-bottom: 12px;"></i>
                                    <p style="margin-bottom: 8px;">Drag & drop file lirik atau</p>
                                    <label class="btn btn-secondary" style="cursor: pointer; padding: 8px 16px; font-size: 13px;">
                                        <i class="fas fa-folder-open"></i> Pilih File
                                        <input type="file" id="lyricsFileInput" accept=".lrc,.txt" style="display: none;">
                                    </label>
                                    <p style="font-size: 11px; color: var(--text-secondary); margin-top: 8px;">Format: .lrc atau .txt</p>
                                </div>
                                <div id="lyricsFileInfo" style="display: none; margin-top: 10px; padding: 12px; background: rgba(59, 130, 246, 0.1); border-radius: 8px;">
                                    <i class="fas fa-check-circle" style="color: var(--primary-green);"></i>
                                    <span id="lyricsFileName">filename.lrc</span>
                                    <button type="button" onclick="removeLyricsFile()" style="float: right; background: none; border: none; color: var(--error-color); cursor: pointer;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div style="margin-top: 10px; font-size: 12px; color: var(--text-secondary);">
                                <i class="fas fa-info-circle"></i> 
                                Format LRC: <code style="background: rgba(255,255,255,0.1); padding: 2px 6px; border-radius: 4px;">[mm:ss.xx] teks lirik</code> 
                                untuk sinkronisasi dengan musik (seperti Spotify)
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-cloud-upload-alt"></i>
                            Upload Sekarang
                        </button>
                    </form>
                    
                    <script>
                    document.getElementById('musicFileInput').addEventListener('change', function(e) {
                        const file = e.target.files[0];
                        const durationInfo = document.getElementById('durationInfo');
                        const durationInput = document.getElementById('durationInput');
                        
                        if (file) {
                            durationInfo.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendeteksi durasi...';
                            
                            const audio = new Audio();
                            audio.src = URL.createObjectURL(file);
                            
                            audio.addEventListener('loadedmetadata', function() {
                                const duration = audio.duration;
                                const minutes = Math.floor(duration / 60);
                                const seconds = Math.floor(duration % 60);
                                const formattedDuration = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
                                
                                durationInput.value = formattedDuration;
                                durationInfo.innerHTML = '<i class="fas fa-check-circle" style="color: var(--primary-green);"></i> Durasi: <strong>' + formattedDuration + '</strong>';
                                
                                URL.revokeObjectURL(audio.src);
                            });
                            
                            audio.addEventListener('error', function() {
                                durationInfo.innerHTML = '<i class="fas fa-exclamation-circle" style="color: var(--error-color);"></i> Tidak dapat membaca durasi';
                                durationInput.value = '0:00';
                            });
                        }
                    });
                    
                    document.getElementById('uploadForm').addEventListener('submit', function(e) {
                        const duration = document.getElementById('durationInput').value;
                        if (!duration) {
                            e.preventDefault();
                            alert('Silakan pilih file lagu terlebih dahulu untuk mendeteksi durasi.');
                        }
                    });
                    
                    // Lyrics Tab Switching
                    function switchLyricsTab(tab) {
                        const tabManual = document.getElementById('tabManual');
                        const tabFile = document.getElementById('tabFile');
                        const lyricsManual = document.getElementById('lyricsManual');
                        const lyricsFile = document.getElementById('lyricsFile');
                        
                        if (tab === 'manual') {
                            tabManual.classList.add('active');
                            tabFile.classList.remove('active');
                            lyricsManual.style.display = 'block';
                            lyricsFile.style.display = 'none';
                        } else {
                            tabManual.classList.remove('active');
                            tabFile.classList.add('active');
                            lyricsManual.style.display = 'none';
                            lyricsFile.style.display = 'block';
                        }
                    }
                    window.switchLyricsTab = switchLyricsTab;
                    
                    // Lyrics File Upload
                    const lyricsFileInput = document.getElementById('lyricsFileInput');
                    const lyricsDropzone = document.getElementById('lyricsDropzone');
                    
                    lyricsFileInput.addEventListener('change', function(e) {
                        handleLyricsFile(e.target.files[0]);
                    });
                    
                    // Drag & Drop
                    lyricsDropzone.addEventListener('dragover', function(e) {
                        e.preventDefault();
                        this.style.borderColor = 'var(--primary-green)';
                        this.style.background = 'rgba(59, 130, 246, 0.1)';
                    });
                    
                    lyricsDropzone.addEventListener('dragleave', function(e) {
                        e.preventDefault();
                        this.style.borderColor = 'var(--glass-border)';
                        this.style.background = 'transparent';
                    });
                    
                    lyricsDropzone.addEventListener('drop', function(e) {
                        e.preventDefault();
                        this.style.borderColor = 'var(--glass-border)';
                        this.style.background = 'transparent';
                        
                        const file = e.dataTransfer.files[0];
                        if (file && (file.name.endsWith('.lrc') || file.name.endsWith('.txt'))) {
                            handleLyricsFile(file);
                        } else {
                            alert('Format file harus .lrc atau .txt');
                        }
                    });
                    
                    function handleLyricsFile(file) {
                        if (!file) return;
                        
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('lyricsTextarea').value = e.target.result;
                            document.getElementById('lyricsFileName').textContent = file.name;
                            document.getElementById('lyricsFileInfo').style.display = 'block';
                            document.getElementById('lyricsDropzone').style.display = 'none';
                        };
                        reader.readAsText(file);
                    }
                    
                    function removeLyricsFile() {
                        document.getElementById('lyricsTextarea').value = '';
                        document.getElementById('lyricsFileInfo').style.display = 'none';
                        document.getElementById('lyricsDropzone').style.display = 'block';
                        document.getElementById('lyricsFileInput').value = '';
                    }
                    window.removeLyricsFile = removeLyricsFile;
                    </script>
                </div>

                <!-- Recent Songs -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-clock"></i>
                            Lagu Terbaru
                        </h2>
                    </div>

                    <div class="songs-list">
                        <?php if (empty($songs)): ?>
                            <div class="empty-state">
                                <i class="fas fa-music"></i>
                                <p>Belum ada lagu yang diupload</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($songs as $song): ?>
                                <div class="song-item">
                                    <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="Cover" class="song-cover" onerror="this.src='https://placehold.co/50x50?text=🎵'">
                                    <div class="song-info">
                                        <div class="song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                        <div class="song-artist"><?php echo htmlspecialchars($song['artist']); ?></div>
                                    </div>
                                    <div class="song-duration"><?php echo htmlspecialchars($song['duration']); ?></div>
                                    <button type="button" class="btn-delete" onclick="openDeleteModal(<?php echo $song['id']; ?>, '<?php echo addslashes($song['title']); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>