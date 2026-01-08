<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: pages/login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music App - Aplikasi Musik</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <!-- Mobile Navigation Toggle -->
        <button class="mobile-nav-toggle" id="mobileNavToggle">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="logo">
                <i class="fas fa-music logo-icon"></i>
                <span class="logo-text">Music App</span>
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="nav-item active" data-section="home">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </div>

            <div class="nav-item" data-section="playlist">
                <i class="fas fa-list"></i>
                <span>Playlist</span>
            </div>

            <div class="nav-item" data-section="top-songs">
                <i class="fas fa-chart-line"></i>
                <span>Top Songs</span>
            </div>

            <div class="nav-item" data-section="favorit">
                <i class="fas fa-heart"></i>
                <span>Favorit</span>
            </div>

            <div class="nav-item" data-section="account">
                <i class="fas fa-user"></i>
                <span>Account</span>
            </div>

            <div class="nav-item" data-section="settings">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </div>

            <div class="nav-spacer"></div>

            <a href="includes/logout.php" class="nav-item logout-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Home Section -->
            <section id="home" class="section active">
                <div class="section-header">
                    <h1 class="section-title">Selamat Datang</h1>
                    <p class="section-subtitle">Nikmati musik terbaik hari ini</p>
                </div>

                <h2 class="text-xl font-bold mb-4">Lagu Populer</h2>
                <div class="music-grid" id="popular-songs">
                    <!-- Popular songs will be loaded here -->
                </div>

                <h2 class="text-xl font-bold mb-4">Playlist Rekomendasi</h2>
                <div class="music-grid" id="recommended-playlists">
                    <!-- Recommended playlists will be loaded here -->
                </div>

                <h2 class="text-xl font-bold mb-4" style="margin-top: 30px;">Album</h2>
                <div class="music-grid" id="albums-grid">
                    <!-- Albums will be loaded here -->
                </div>

                <!-- Album Detail Modal -->
                <div class="album-modal-overlay" id="albumModal" style="display:none;">
                    <div class="album-modal">
                        <button class="album-modal-close" onclick="closeAlbumModal()"><i class="fas fa-times"></i></button>
                        <div class="album-modal-header">
                            <img src="" alt="Cover" class="album-modal-cover" id="albumModalCover">
                            <div class="album-modal-info">
                                <h2 id="albumModalTitle">Album Title</h2>
                                <p id="albumModalArtist">Artist Name</p>
                                <p id="albumModalCount">0 songs</p>
                                <button class="album-play-all-btn" onclick="playAllAlbum()"><i class="fas fa-play"></i> Play All</button>
                            </div>
                        </div>
                        <div class="album-songs-list" id="albumSongsList">
                            <!-- Songs will be loaded here -->
                        </div>
                    </div>
                </div>
            </section>

            <!-- Playlist Section -->
            <section id="playlist" class="section">
                <div class="section-header">
                    <h1 class="section-title">Playlist Anda</h1>
                    <p class="section-subtitle">Kelola koleksi musik Anda</p>
                </div>

                <div class="music-grid" id="user-playlists">
                    <!-- User playlists will be loaded here -->
                </div>
            </section>

            <!-- Top Songs Section -->
            <section id="top-songs" class="section">
                <div class="section-header">
                    <h1 class="section-title">Lagu Terpopuler</h1>
                    <p class="section-subtitle">Trending musik global</p>
                </div>

                <div class="music-grid" id="top-songs-grid">
                    <!-- Top songs will be loaded here -->
                </div>
            </section>

            <!-- Favorit Section -->
            <section id="favorit" class="section">
                <div class="section-header">
                    <h1 class="section-title">Lagu Favorit</h1>
                    <p class="section-subtitle">Koleksi lagu yang Anda sukai</p>
                </div>

                <div class="music-grid" id="favorite-songs">
                    <!-- Favorite songs will be loaded here -->
                </div>
            </section>

            <!-- Account Section -->
            <section id="account" class="section">
                <div class="section-header">
                    <h1 class="section-title">Akun Anda</h1>
                    <p class="section-subtitle">Kelola profil dan preferensi</p>
                </div>

                <div class="bg-gray-800 rounded-lg p-6 max-w-md mx-auto">
                    <div class="text-center mb-6">
                        <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/f957786e-3e40-4b37-bfb6-9d55c9b4c079.png" alt="User profile picture showing a person with modern hairstyle against a gradient background" class="w-24 h-24 rounded-full mx-auto mb-4">
                        <h2 class="text-xl font-bold">Nama Pengguna</h2>
                        <p class="text-gray-400">pengguna@email.com</p>
                    </div>

                    <div class="space-y-4">
                        <div class="p-4 bg-gray-700 rounded-lg">
                            <h3 class="font-semibold mb-2">Informasi Akun</h3>
                            <p class="text-sm text-gray-400">Member sejak: Jan 2024</p>
                            <p class="text-sm text-gray-400">Paket: Premium</p>
                        </div>

                        <button class="w-full bg-green-500 text-white py-3 px-4 rounded-lg font-semibold hover:bg-green-600 transition-colors">
                            Kelola Akun
                        </button>
                    </div>
                </div>
            </section>

            <!-- Settings Section -->
            <section id="settings" class="section">
                <div class="section-header">
                    <h1 class="section-title">Pengaturan</h1>
                    <p class="section-subtitle">Sesuaikan pengalaman musik Anda</p>
                </div>

                <div class="bg-gray-800 rounded-lg p-6 max-w-md mx-auto">
                    <div class="space-y-4">
                        <div class="setting-item">
                            <h3 class="font-semibold mb-2">Kualitas Audio</h3>
                            <select class="w-full bg-gray-700 text-white p-3 rounded-lg">
                                <option>Normal (96 kbps)</option>
                                <option>High (160 kbps)</option>
                                <option selected>Very High (320 kbps)</option>
                            </select>
                        </div>

                        <div class="setting-item">
                            <h3 class="font-semibold mb-2">Tema</h3>
                            <select class="w-full bg-gray-700 text-white p-3 rounded-lg">
                                <option selected>Gelap</option>
                                <option>Terang</option>
                                <option>Otomatis</option>
                            </select>
                        </div>

                        <div class="setting-item">
                            <h3 class="font-semibold mb-2">Notifikasi</h3>
                            <div class="flex items-center justify-between">
                                <span>Email Notifikasi</span>
                                <label class="switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>

                        <button class="w-full bg-green-500 text-white py-3 px-4 rounded-lg font-semibold hover:bg-green-600 transition-colors">
                            Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </section>
        </main>

        <!-- Music Player -->
        <div class="player" id="player">
            <div class="player-controls">
                <div class="now-playing">
                    <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/140c381f-b6bd-41f6-aa82-62afc59dbe3f.png" alt="Album cover for currently playing song with colorful abstract design" id="current-track-img">
                    <div class="track-info">
                        <div class="track-name" id="current-track-name">Tidak ada lagu yang diputar</div>
                        <div class="track-artist" id="current-track-artist">-</div>
                    </div>
                </div>

                <div class="player-center">
                    <div class="progress-bar">
                        <span class="time-current" id="time-current">0:00</span>
                        <div class="progress-container" id="progress-container">
                            <div class="progress" id="progress"></div>
                        </div>
                        <span class="time-total" id="time-total">0:00</span>
                    </div>
                    
                    <div class="control-buttons">
                        <button class="control-btn shuffle-btn" id="shuffle-btn" title="Shuffle">
                            <i class="fas fa-random"></i>
                        </button>
                        <button class="control-btn" id="prev-btn">
                            <i class="fas fa-step-backward"></i>
                        </button>
                        <button class="control-btn play-btn" id="play-btn">
                            <i class="fas fa-play" id="play-icon"></i>
                        </button>
                        <button class="control-btn" id="next-btn">
                            <i class="fas fa-step-forward"></i>
                        </button>
                        <button class="control-btn repeat-btn" id="repeat-btn" title="Repeat">
                            <i class="fas fa-redo"></i>
                        </button>
                    </div>
                </div>

                <!-- Extra Controls like TikTok -->
                <div class="player-extra-controls">
                    <button class="extra-btn" id="lyrics-btn" title="Lyrics">
                        <i class="fas fa-microphone-alt"></i>
                    </button>
                    <button class="extra-btn" id="queue-btn" title="Queue">
                        <i class="fas fa-list-ul"></i>
                    </button>
                    <div class="volume-control">
                        <button class="extra-btn" id="volume-btn" title="Volume">
                            <i class="fas fa-volume-up" id="volume-icon"></i>
                        </button>
                        <input type="range" class="volume-slider" id="volume-slider" min="0" max="100" value="80">
                    </div>
                    <button class="extra-btn" id="pip-btn" title="Mini Player">
                        <i class="fas fa-external-link-square-alt"></i>
                    </button>
                    <button class="extra-btn" id="fullscreen-btn" title="Fullscreen">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Queue Sidebar (Spotify Style) -->
    <div class="queue-sidebar" id="queueSidebar">
        <div class="queue-header">
            <h3><i class="fas fa-list-ul"></i> Queue</h3>
            <button class="queue-close-btn" onclick="closeQueue()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="queue-content">
            <div class="queue-section">
                <h4>Sedang Diputar</h4>
                <div class="queue-now-playing" id="queueNowPlaying">
                    <div class="queue-empty">
                        <i class="fas fa-music"></i>
                        <p>Tidak ada lagu</p>
                    </div>
                </div>
            </div>
            
            <div class="queue-section">
                <h4>Selanjutnya dalam Queue</h4>
                <div class="queue-list" id="queueList">
                    <div class="queue-empty">
                        <i class="fas fa-stream"></i>
                        <p>Queue kosong</p>
                    </div>
                </div>
            </div>
            
            <div class="queue-section">
                <h4 id="queueFromTitle">Selanjutnya dari Populer</h4>
                <div class="queue-from-list" id="queueFromList"></div>
            </div>
        </div>
        
        <div class="queue-footer">
            <button class="queue-clear-btn" onclick="clearQueue()">
                <i class="fas fa-trash-alt"></i> Hapus Queue
            </button>
        </div>
    </div>
    <div class="queue-overlay" id="queueOverlay" onclick="closeQueue()"></div>

    <!-- Lyrics Modal -->
    <div class="lyrics-modal-overlay" id="lyricsModal" style="display:none;">
        <div class="lyrics-modal">
            <div class="lyrics-modal-header">
                <div class="lyrics-track-info">
                    <img src="" alt="Cover" class="lyrics-cover" id="lyricsCover">
                    <div>
                        <h3 id="lyricsTitle">Judul Lagu</h3>
                        <p id="lyricsArtist">Artis</p>
                    </div>
                </div>
                <button class="lyrics-close-btn" onclick="closeLyricsModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="lyrics-content" id="lyricsContent">
                <p class="lyrics-placeholder">Lirik belum tersedia untuk lagu ini</p>
            </div>
        </div>
    </div>

    <!-- Song Detail Modal (Spotify Style) -->
    <div class="song-detail-overlay" id="songDetailModal" style="display:none;">
        <div class="song-detail-modal">
            <button class="song-detail-close" onclick="closeSongDetail()">
                <i class="fas fa-chevron-down"></i>
            </button>
            
            <div class="song-detail-header">
                <img src="" alt="Cover" class="song-detail-cover" id="detailCover">
                <div class="song-detail-info">
                    <span class="song-detail-type">Lagu</span>
                    <h1 class="song-detail-title" id="detailTitle">Judul Lagu</h1>
                    <div class="song-detail-meta">
                        <img src="" alt="Artist" class="song-detail-artist-img" id="detailArtistImg">
                        <span class="song-detail-artist" id="detailArtist">Artis</span>
                        <span class="song-detail-dot">•</span>
                        <span class="song-detail-duration" id="detailDuration">0:00</span>
                    </div>
                </div>
            </div>
            
            <div class="song-detail-actions">
                <button class="song-detail-play-btn" onclick="playFromDetail()">
                    <i class="fas fa-play"></i>
                </button>
                <button class="song-detail-action-btn" onclick="addCurrentToQueue()">
                    <i class="fas fa-plus-circle"></i>
                </button>
                <button class="song-detail-action-btn">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
            </div>
            
            <div class="song-detail-lyrics-section">
                <h3>Lirik</h3>
                <div class="song-detail-lyrics-preview" id="detailLyricsPreview">
                    <p>Lirik tidak tersedia</p>
                </div>
                <button class="lyrics-show-more-btn" onclick="openFullscreenLyrics()">
                    <i class="fas fa-expand"></i> Tampilkan Lirik Penuh
                </button>
            </div>
            
            <div class="song-detail-artist-section">
                <h4>Artis</h4>
                <div class="song-detail-artist-card">
                    <img src="" alt="Artist" class="artist-card-img" id="detailArtistCard">
                    <div class="artist-card-info">
                        <span>Artis</span>
                        <span class="artist-card-name" id="detailArtistName">Nama Artis</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fullscreen Lyrics View (Spotify Style) -->
    <div class="fullscreen-lyrics-overlay" id="fullscreenLyrics" style="display:none;">
        <div class="fullscreen-lyrics-container">
            <div class="fullscreen-lyrics-content" id="fullscreenLyricsContent">
                <!-- Lyrics will be rendered here -->
            </div>
        </div>
    </div>

    <!-- Mini Player (Picture-in-Picture Style) -->
    <div class="mini-player" id="miniPlayer" style="display:none;">
        <div class="mini-player-cover">
            <img src="" alt="Cover" id="miniPlayerCover">
        </div>
        <div class="mini-player-info">
            <div class="mini-player-title" id="miniPlayerTitle">Judul Lagu</div>
            <div class="mini-player-artist" id="miniPlayerArtist">Artis</div>
            <div class="mini-player-progress">
                <div class="mini-player-progress-bar" id="miniPlayerProgress"></div>
            </div>
        </div>
        <div class="mini-player-controls">
            <button class="mini-control-btn" onclick="previousTrack()">
                <i class="fas fa-step-backward"></i>
            </button>
            <button class="mini-control-btn mini-play-btn" onclick="togglePlay()">
                <i class="fas fa-play" id="miniPlayIcon"></i>
            </button>
            <button class="mini-control-btn" onclick="nextTrack()">
                <i class="fas fa-step-forward"></i>
            </button>
        </div>
        <button class="mini-player-close" onclick="closeMiniPlayer()">
            <i class="fas fa-times"></i>
        </button>
        <button class="mini-player-expand" onclick="expandMiniPlayer()">
            <i class="fas fa-expand"></i>
        </button>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>

