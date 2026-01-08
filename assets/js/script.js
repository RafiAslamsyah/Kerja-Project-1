// Music data will be loaded from database
const musicData = {
    popular: [],
    playlists: []
};


// Player state
let currentTrack = null;
let isPlaying = false;
let currentTime = 0;
let progressInterval = null;
let isShuffleOn = false;
let repeatMode = 0; // 0: off, 1: repeat all, 2: repeat one

// Initialize application
document.addEventListener('DOMContentLoaded', function () {
    initializeNavigation();
    loadMusicData();
    setupEventListeners();
    setupButtonListeners();
});

function initializeNavigation() {
    const navItems = document.querySelectorAll('.nav-item[data-section]');
    const sections = document.querySelectorAll('.section');
    const mobileToggle = document.getElementById('mobileNavToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mainContent = document.querySelector('.main-content');
    const playerControls = document.querySelector('.player-controls');

    // Load saved sidebar state
    const savedCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (savedCollapsed) {
        sidebar.classList.add('collapsed');
        if (mainContent) mainContent.classList.add('sidebar-collapsed');
        if (playerControls) playerControls.classList.add('sidebar-collapsed');
    }

    // Sidebar toggle button click
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');

            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);

            if (mainContent) mainContent.classList.toggle('sidebar-collapsed', isCollapsed);
            if (playerControls) playerControls.classList.toggle('sidebar-collapsed', isCollapsed);
        });
    }

    navItems.forEach(item => {
        item.addEventListener('click', function () {
            const sectionId = this.getAttribute('data-section');
            if (!sectionId) return; // Skip logout button

            // Update active navigation
            navItems.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');

            // Show corresponding section
            sections.forEach(section => section.classList.remove('active'));
            const targetSection = document.getElementById(sectionId);
            if (targetSection) targetSection.classList.add('active');

            // Close mobile sidebar if open
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
            }
        });
    });

    // Mobile navigation toggle
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            sidebar.classList.toggle('active');
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function (event) {
        if (window.innerWidth <= 768 &&
            !sidebar.contains(event.target) &&
            mobileToggle && !mobileToggle.contains(event.target) &&
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
}


function loadMusicData() {
    // 1. Fetch Popular Songs dari Database
    fetch('includes/api.php?action=getPopular')
        .then(response => response.json())
        .then(data => {
            // Jika data kosong, gunakan sample data
            if (!data || data.length === 0 || data.error) {
                data = musicData.popular;
            } else {
                musicData.popular = data;
            }

            const popularContainer = document.getElementById('popular-songs');
            const topSongs = document.getElementById('top-songs-grid');
            const favorites = document.getElementById('favorite-songs');

            // Bersihkan container dulu
            if (popularContainer) popularContainer.innerHTML = '';
            if (topSongs) topSongs.innerHTML = '';
            if (favorites) favorites.innerHTML = '';

            data.forEach(song => {
                // Render ke Popular
                if (popularContainer) popularContainer.appendChild(createMusicCard(song));
                // Render ke Top Songs
                if (topSongs) topSongs.appendChild(createMusicCard(song));
            });

            // Favorite (ambil 4 pertama)
            if (favorites) {
                data.slice(0, 4).forEach(song => {
                    favorites.appendChild(createMusicCard(song));
                });
            }
        })
        .catch(err => console.error("Gagal load lagu dari API:", err));

    // 2. Fetch Playlists dari Database
    fetch('includes/api.php?action=getPlaylists')
        .then(response => response.json())
        .then(data => {
            if (!data || data.length === 0 || data.error) return;
            musicData.playlists = data;

            const playlistContainer = document.getElementById('recommended-playlists');
            const userPlaylists = document.getElementById('user-playlists');

            if (playlistContainer) playlistContainer.innerHTML = '';
            if (userPlaylists) userPlaylists.innerHTML = '';

            data.forEach(playlist => {
                if (playlistContainer) playlistContainer.appendChild(createPlaylistCard(playlist));
            });

            // Tampilkan di user playlist juga
            if (userPlaylists) {
                data.slice(0, 3).forEach(playlist => {
                    userPlaylists.appendChild(createPlaylistCard(playlist));
                });
            }
        })
        .catch(err => console.error("Gagal load playlist dari API:", err));

    // 3. Fetch Albums dari Database
    fetch('includes/api.php?action=getAlbums')
        .then(response => response.json())
        .then(data => {
            if (!data || data.length === 0 || data.error) return;

            const albumsContainer = document.getElementById('albums-grid');
            if (albumsContainer) {
                albumsContainer.innerHTML = '';
                data.forEach(album => {
                    albumsContainer.appendChild(createAlbumCard(album));
                });
            }
        })
        .catch(err => console.error("Gagal load albums:", err));
}

function createMusicCard(song) {
    const card = document.createElement('div');
    card.className = 'music-card';
    card.innerHTML = `
        <div class="music-card-cover">
            <img src="${song.image}" alt="Album cover for ${song.title} by ${song.artist}">
            <button class="music-card-play" onclick="event.stopPropagation(); playTrack(window.musicData.popular.find(s => s.id == ${song.id}))">
                <i class="fas fa-play"></i>
            </button>
        </div>
        <div class="music-title">${song.title}</div>
        <div class="music-artist">${song.artist}</div>
    `;
    card.addEventListener('click', () => openSongDetail(song));
    return card;
}

function createPlaylistCard(playlist) {
    const card = document.createElement('div');
    card.className = 'music-card';
    card.innerHTML = `
        <img src="${playlist.image}" alt="Playlist cover for ${playlist.title} with vibrant colors and musical elements">
        <div class="music-title">${playlist.title}</div>
        <div class="music-artist">${playlist.artist} • ${playlist.songs} lagu</div>
    `;
    return card;
}

function setupEventListeners() {
    // Handle window resize for responsive behavior
    window.addEventListener('resize', function () {
        const sidebar = document.getElementById('sidebar');
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
        }
    });

    // Prevent clicks inside sidebar from closing it on mobile
    document.getElementById('sidebar').addEventListener('click', function (e) {
        e.stopPropagation();
    });
}

function setupButtonListeners() {
    // Setup player control buttons
    document.getElementById('prev-btn').addEventListener('click', previousTrack);
    document.getElementById('play-btn').addEventListener('click', togglePlay);
    document.getElementById('next-btn').addEventListener('click', nextTrack);
    document.getElementById('progress-container').addEventListener('click', seekTrack);

    // Shuffle and Repeat buttons
    const shuffleBtn = document.getElementById('shuffle-btn');
    const repeatBtn = document.getElementById('repeat-btn');

    if (shuffleBtn) {
        shuffleBtn.addEventListener('click', toggleShuffle);
    }

    if (repeatBtn) {
        repeatBtn.addEventListener('click', toggleRepeat);
    }

    // Extra Control Buttons
    setupExtraControls();
}

// Toggle Shuffle
function toggleShuffle() {
    isShuffleOn = !isShuffleOn;
    const shuffleBtn = document.getElementById('shuffle-btn');
    shuffleBtn.classList.toggle('active', isShuffleOn);
}

// Toggle Repeat (3 modes: off -> repeat all -> repeat one -> off)
function toggleRepeat() {
    repeatMode = (repeatMode + 1) % 3;
    const repeatBtn = document.getElementById('repeat-btn');

    repeatBtn.classList.remove('active', 'repeat-one');

    if (repeatMode === 1) {
        // Repeat all
        repeatBtn.classList.add('active');
    } else if (repeatMode === 2) {
        // Repeat one
        repeatBtn.classList.add('active', 'repeat-one');
    }
}

function playTrack(track) {
    currentTrack = track;
    isPlaying = true;

    // Update player UI
    document.getElementById('current-track-img').src = track.image;
    document.getElementById('current-track-name').textContent = track.title;
    document.getElementById('current-track-artist').textContent = track.artist;
    document.getElementById('play-icon').className = 'fas fa-pause';

    // Show player if hidden
    document.getElementById('player').classList.remove('hidden');

    // Update total duration display
    document.getElementById('time-total').textContent = track.duration || '0:00';
    document.getElementById('time-current').textContent = '0:00';

    // Play actual audio
    playAudio(track);
}

// Audio element for actual playback
let audioPlayer = null;

function playAudio(track) {
    // Stop previous audio if exists
    if (audioPlayer) {
        audioPlayer.pause();
        audioPlayer.src = '';
    }

    // Create new audio element
    audioPlayer = new Audio();
    audioPlayer.src = track.file_path;
    audioPlayer.volume = currentVolume / 100;

    // Play the audio
    audioPlayer.play().catch(err => {
        console.error('Error playing audio:', err);
        showToast('Tidak dapat memutar audio', 'error');
    });

    // Update progress bar as audio plays
    audioPlayer.addEventListener('timeupdate', function () {
        if (audioPlayer.duration) {
            currentTime = audioPlayer.currentTime;
            const progressPercent = (currentTime / audioPlayer.duration) * 100;
            document.getElementById('progress').style.width = progressPercent + '%';

            // Update current time display
            const minutes = Math.floor(currentTime / 60);
            const seconds = Math.floor(currentTime % 60);
            document.getElementById('time-current').textContent =
                minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        }
    });

    // When audio ends
    audioPlayer.addEventListener('ended', function () {
        currentTime = 0;
        nextTrack();
    });

    // Update duration when metadata loads
    audioPlayer.addEventListener('loadedmetadata', function () {
        const duration = audioPlayer.duration;
        const minutes = Math.floor(duration / 60);
        const seconds = Math.floor(duration % 60);
        document.getElementById('time-total').textContent =
            minutes + ':' + (seconds < 10 ? '0' : '') + seconds;

        // Auto-parse lyrics for sync when song loads
        if (track.lyrics && track.lyrics.trim() !== '') {
            parsedLyrics = parseLRC(track.lyrics);
            startLyricsSync();
        }
    });
}

function togglePlay() {
    if (!audioPlayer) return;

    isPlaying = !isPlaying;
    const playIcon = document.getElementById('play-icon');

    if (isPlaying) {
        playIcon.className = 'fas fa-pause';
        audioPlayer.play();
    } else {
        playIcon.className = 'fas fa-play';
        audioPlayer.pause();
    }
}

function previousTrack() {
    if (!currentTrack) return;

    const currentIndex = musicData.popular.findIndex(track => track.id === currentTrack.id);
    const previousIndex = (currentIndex - 1 + musicData.popular.length) % musicData.popular.length;

    playTrack(musicData.popular[previousIndex]);
}

function nextTrack() {
    if (!currentTrack) return;

    const currentIndex = musicData.popular.findIndex(track => track.id === currentTrack.id);
    const nextIndex = (currentIndex + 1) % musicData.popular.length;

    playTrack(musicData.popular[nextIndex]);
}

function seekTrack(event) {
    if (!audioPlayer || !audioPlayer.duration) return;

    const progressBar = event.currentTarget;
    const clickPosition = event.clientX - progressBar.getBoundingClientRect().left;
    const percentage = clickPosition / progressBar.offsetWidth;

    // Seek to position in audio
    audioPlayer.currentTime = percentage * audioPlayer.duration;
}

// PHP API Simulation (for development only)
function simulateApiCall(action) {
    console.log(`API Call: ${action}`);

    // Simulate API response based on action
    switch (action) {
        case 'getPopularSongs':
            return JSON.stringify(musicData.popular);
        case 'getPlaylists':
            return JSON.stringify(musicData.playlists);
        case 'getTopSongs':
            return JSON.stringify(musicData.popular.slice(0, 3));
        case 'getFavorites':
            return JSON.stringify(musicData.popular.slice(0, 4));
        default:
            return JSON.stringify({ error: 'Action not found' });
    }
}

// Export functions for global access if needed
window.playTrack = playTrack;
window.togglePlay = togglePlay;
window.previousTrack = previousTrack;
window.nextTrack = nextTrack;
window.seekTrack = seekTrack;

// Album functions
let currentAlbumSongs = [];

function createAlbumCard(album) {
    const card = document.createElement('div');
    card.className = 'music-card';
    card.onclick = () => openAlbumModal(album);

    const coverImage = album.cover_image || '';

    card.innerHTML = `
        <div class="music-card-image">
            ${coverImage ?
            `<img src="${coverImage}" alt="${album.title}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                 <div class="music-card-placeholder" style="display:none;"><i class="fas fa-compact-disc"></i></div>` :
            `<div class="music-card-placeholder"><i class="fas fa-compact-disc"></i></div>`
        }
            <button class="play-button" onclick="event.stopPropagation(); openAlbumModal(${JSON.stringify(album).replace(/"/g, '&quot;')})">
                <i class="fas fa-play"></i>
            </button>
        </div>
        <div class="music-card-content">
            <h4>${album.title}</h4>
            <p>${album.artist || 'Various Artists'}</p>
            <span class="music-card-meta"><i class="fas fa-music"></i> ${album.song_count} lagu</span>
        </div>
    `;
    return card;
}

function openAlbumModal(album) {
    const modal = document.getElementById('albumModal');
    const cover = document.getElementById('albumModalCover');
    const title = document.getElementById('albumModalTitle');
    const artist = document.getElementById('albumModalArtist');
    const count = document.getElementById('albumModalCount');
    const songsList = document.getElementById('albumSongsList');

    cover.src = album.cover_image || 'https://placehold.co/160x160?text=🎵';
    title.textContent = album.title;
    artist.textContent = album.artist || 'Various Artists';
    count.textContent = album.song_count + ' lagu';

    // Store album info
    modal.dataset.albumId = album.id;

    // Load songs
    songsList.innerHTML = '<div style="text-align:center;padding:30px;color:var(--text-secondary);"><i class="fas fa-spinner fa-spin"></i> Memuat lagu...</div>';

    fetch('includes/api.php?action=getAlbumSongs&album_id=' + album.id)
        .then(res => res.json())
        .then(songs => {
            currentAlbumSongs = songs;
            songsList.innerHTML = '';

            if (songs.length === 0) {
                songsList.innerHTML = '<div style="text-align:center;padding:30px;color:var(--text-secondary);">Belum ada lagu dalam album ini</div>';
                return;
            }

            songs.forEach((song, index) => {
                const item = document.createElement('div');
                item.className = 'album-song-item';
                item.onclick = () => playAlbumSong(song, index);
                item.innerHTML = `
                    <span class="album-song-order">${song.track_order || (index + 1)}</span>
                    <img src="${song.image || 'https://placehold.co/44x44?text=🎵'}" class="album-song-cover" onerror="this.src='https://placehold.co/44x44?text=🎵'">
                    <div class="album-song-info">
                        <div class="album-song-title">${song.title}</div>
                        <div class="album-song-artist">${song.artist}</div>
                    </div>
                    <span class="album-song-duration">${song.duration || '0:00'}</span>
                    <button class="album-song-play-btn" onclick="event.stopPropagation(); playAlbumSong(${JSON.stringify(song).replace(/"/g, '&quot;')}, ${index})">
                        <i class="fas fa-play"></i>
                    </button>
                `;
                songsList.appendChild(item);
            });
        })
        .catch(err => {
            songsList.innerHTML = '<div style="text-align:center;padding:30px;color:#ff6b6b;">Gagal memuat lagu</div>';
        });

    modal.style.display = 'flex';
}

function closeAlbumModal() {
    document.getElementById('albumModal').style.display = 'none';
}

function playAlbumSong(song, index) {
    // Update current song info
    if (typeof playTrack === 'function') {
        playTrack(song);
    }

    // Update playing state in modal
    document.querySelectorAll('.album-song-item').forEach((item, i) => {
        item.classList.toggle('playing', i === index);
    });
}

function playAllAlbum() {
    if (currentAlbumSongs.length > 0) {
        playAlbumSong(currentAlbumSongs[0], 0);
    }
}

// Close modal on overlay click
document.addEventListener('click', function (e) {
    const modal = document.getElementById('albumModal');
    if (e.target === modal) {
        closeAlbumModal();
    }
});

// Export album functions
window.openAlbumModal = openAlbumModal;
window.closeAlbumModal = closeAlbumModal;
window.playAlbumSong = playAlbumSong;
window.playAllAlbum = playAllAlbum;

// ========== EXTRA PLAYER CONTROLS ==========
let currentVolume = 80;
let isMuted = false;
let isLyricsOpen = false;
let isQueueOpen = false;

function setupExtraControls() {
    const lyricsBtn = document.getElementById('lyrics-btn');
    const queueBtn = document.getElementById('queue-btn');
    const autoplayBtn = document.getElementById('autoplay-btn');
    const volumeBtn = document.getElementById('volume-btn');
    const volumeSlider = document.getElementById('volume-slider');
    const pipBtn = document.getElementById('pip-btn');
    const fullscreenBtn = document.getElementById('fullscreen-btn');

    if (lyricsBtn) lyricsBtn.addEventListener('click', toggleLyrics);
    if (queueBtn) queueBtn.addEventListener('click', toggleQueue);
    if (volumeBtn) volumeBtn.addEventListener('click', toggleMute);
    if (volumeSlider) volumeSlider.addEventListener('input', changeVolume);
    if (pipBtn) pipBtn.addEventListener('click', togglePiP);
    if (fullscreenBtn) fullscreenBtn.addEventListener('click', toggleFullscreen);
}

// Toggle Lyrics Display
function toggleLyrics() {
    isLyricsOpen = !isLyricsOpen;
    const lyricsBtn = document.getElementById('lyrics-btn');
    const lyricsModal = document.getElementById('lyricsModal');

    lyricsBtn.classList.toggle('active', isLyricsOpen);

    if (isLyricsOpen) {
        openLyricsModal();
    } else {
        closeLyricsModal();
    }
}

// Parsed lyrics storage
let parsedLyrics = [];
let lyricsUpdateInterval = null;

// Parse LRC format lyrics - OPTIMIZED for speed
function parseLRC(lrcText) {
    const lines = lrcText.split('\n');
    const lyrics = [];

    for (let i = 0; i < lines.length; i++) {
        let line = lines[i].trim();
        if (!line) continue;

        // Skip metadata [ti:], [ar:], [al:], [by:], [length:]
        if (line.match(/^\[(ti|ar|al|by|length|offset):/i)) continue;

        // Extract timestamp and text: [00:00.00] text
        const match = line.match(/^\[(\d+):(\d+)[\.\:]?(\d*)\]\s*(.*)$/);
        if (match) {
            const mins = parseInt(match[1]) || 0;
            const secs = parseInt(match[2]) || 0;
            const ms = parseInt(match[3] || '0') || 0;
            const text = match[4].trim();

            // Skip markers like === VERSE === or ♪ symbols
            if (!text || text.match(/^[=♪♫\-\s]+$/) || text.match(/^===.*===$/) || text.match(/^VERSE|CHORUS|BRIDGE|OUTRO|INTRO/i)) continue;

            lyrics.push({
                time: mins * 60 + secs + ms / 100,
                text: text
            });
        }
    }
    return lyrics;
}

// Simple function to just get clean lyrics text (no timestamps)
function getCleanLyrics(lrcText) {
    return lrcText.split('\n')
        .map(line => {
            // Remove timestamp [00:00.00]
            return line.replace(/^\[\d+:\d+[\.\:]?\d*\]\s*/, '').trim();
        })
        .filter(line => {
            // Skip metadata and empty lines
            if (!line) return false;
            if (line.match(/^\[(ti|ar|al|by|length|offset):/i)) return false;
            if (line.match(/^[=♪♫\-\s]+$/)) return false;
            if (line.match(/^===.*===$/)) return false;
            return true;
        })
        .join('\n');
}


// Open Lyrics Modal
function openLyricsModal() {
    const lyricsModal = document.getElementById('lyricsModal');
    const lyricsCover = document.getElementById('lyricsCover');
    const lyricsTitle = document.getElementById('lyricsTitle');
    const lyricsArtist = document.getElementById('lyricsArtist');
    const lyricsContent = document.getElementById('lyricsContent');

    // Get current track info
    if (currentTrack) {
        lyricsCover.src = currentTrack.image || 'https://placehold.co/64x64?text=🎵';
        lyricsTitle.textContent = currentTrack.title;
        lyricsArtist.textContent = currentTrack.artist;

        // Get lyrics from database and parse
        if (currentTrack.lyrics && currentTrack.lyrics.trim() !== '') {
            parsedLyrics = parseLRC(currentTrack.lyrics);

            if (parsedLyrics.length > 0) {
                // Render lyrics lines
                lyricsContent.innerHTML = `
                    <div class="lyrics-synced" id="lyricsSynced">
                        ${parsedLyrics.map((line, index) =>
                    `<p class="lyrics-line" data-index="${index}" data-time="${line.time}">${line.text}</p>`
                ).join('')}
                    </div>
                `;

                // Start syncing lyrics with playback
                startLyricsSync();
            } else {
                // No valid lyrics after parsing
                lyricsContent.innerHTML = `
                    <p class="lyrics-placeholder">
                        <i class="fas fa-music"></i>
                        Lirik belum tersedia untuk lagu ini
                    </p>
                `;
            }
        } else {
            lyricsContent.innerHTML = `
                <p class="lyrics-placeholder">
                    <i class="fas fa-music"></i>
                    Lirik belum tersedia untuk lagu ini
                </p>
            `;
        }
    } else {
        lyricsCover.src = 'https://placehold.co/64x64?text=🎵';
        lyricsTitle.textContent = 'Tidak ada lagu';
        lyricsArtist.textContent = 'Pilih lagu untuk melihat lirik';
        lyricsContent.innerHTML = `
            <p class="lyrics-placeholder">
                <i class="fas fa-music"></i>
                Pilih lagu terlebih dahulu untuk melihat lirik
            </p>
        `;
    }

    lyricsModal.style.display = 'flex';
    isLyricsOpen = true;
    document.getElementById('lyrics-btn').classList.add('active');
}

// Start syncing lyrics with playback
function startLyricsSync() {
    clearInterval(lyricsUpdateInterval);

    lyricsUpdateInterval = setInterval(() => {
        if (parsedLyrics.length === 0 || !audioPlayer) return;

        // Use actual audio time for accurate sync
        const currentPlayTime = audioPlayer.currentTime;
        let activeIndex = -1;

        // Find the current lyrics line
        for (let i = 0; i < parsedLyrics.length; i++) {
            if (currentPlayTime >= parsedLyrics[i].time) {
                activeIndex = i;
            } else {
                break;
            }
        }

        // Update active class only if lyrics modal is open
        if (isLyricsOpen) {
            const allLines = document.querySelectorAll('.lyrics-line');
            allLines.forEach((line, index) => {
                if (index === activeIndex) {
                    line.classList.add('active');
                    // Scroll to active line
                    line.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    line.classList.remove('active');
                }
            });
        }

        // Also update fullscreen lyrics if open
        const fullscreenLines = document.querySelectorAll('.fullscreen-lyrics-line');
        if (fullscreenLines.length > 0) {
            fullscreenLines.forEach((line, index) => {
                if (index === activeIndex) {
                    line.classList.add('active');
                    line.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    line.classList.remove('active');
                }
            });
        }
    }, 300); // Faster update for smoother sync
}

// Close Lyrics Modal
function closeLyricsModal() {
    const lyricsModal = document.getElementById('lyricsModal');
    lyricsModal.style.display = 'none';
    isLyricsOpen = false;
    document.getElementById('lyrics-btn').classList.remove('active');
    clearInterval(lyricsUpdateInterval);
}

// Close lyrics modal on overlay click
document.addEventListener('click', function (e) {
    if (e.target.id === 'lyricsModal') {
        closeLyricsModal();
    }
});



// Toggle Queue/Playlist Display
function toggleQueue() {
    isQueueOpen = !isQueueOpen;
    const queueBtn = document.getElementById('queue-btn');
    const queueSidebar = document.getElementById('queueSidebar');
    const queueOverlay = document.getElementById('queueOverlay');

    queueBtn.classList.toggle('active', isQueueOpen);

    if (isQueueOpen) {
        openQueue();
    } else {
        closeQueue();
    }
}

// Queue array
let songQueue = [];

// Open Queue Sidebar
function openQueue() {
    const queueSidebar = document.getElementById('queueSidebar');
    const queueOverlay = document.getElementById('queueOverlay');

    queueSidebar.classList.add('active');
    queueOverlay.classList.add('active');
    isQueueOpen = true;
    document.getElementById('queue-btn').classList.add('active');

    renderQueue();
}

// Close Queue Sidebar
function closeQueue() {
    const queueSidebar = document.getElementById('queueSidebar');
    const queueOverlay = document.getElementById('queueOverlay');

    queueSidebar.classList.remove('active');
    queueOverlay.classList.remove('active');
    isQueueOpen = false;
    document.getElementById('queue-btn').classList.remove('active');
}

// Render Queue Content
function renderQueue() {
    const nowPlayingContainer = document.getElementById('queueNowPlaying');
    const queueListContainer = document.getElementById('queueList');
    const queueFromListContainer = document.getElementById('queueFromList');

    // Now Playing
    if (currentTrack) {
        nowPlayingContainer.innerHTML = createQueueSongItem(currentTrack, -1, true);
    } else {
        nowPlayingContainer.innerHTML = `
            <div class="queue-empty">
                <i class="fas fa-music"></i>
                <p>Tidak ada lagu</p>
            </div>
        `;
    }

    // Queue List (manually added songs)
    if (songQueue.length > 0) {
        queueListContainer.innerHTML = songQueue.map((song, index) =>
            createQueueSongItem(song, index, false, true)
        ).join('');
    } else {
        queueListContainer.innerHTML = `
            <div class="queue-empty">
                <i class="fas fa-stream"></i>
                <p>Queue kosong. Klik kanan lagu untuk menambahkan ke queue.</p>
            </div>
        `;
    }

    // Queue From (upcoming from current playlist/popular)
    if (musicData.popular.length > 0 && currentTrack) {
        const currentIndex = musicData.popular.findIndex(t => t.id === currentTrack.id);
        const upcomingSongs = musicData.popular.slice(currentIndex + 1, currentIndex + 6);

        if (upcomingSongs.length > 0) {
            queueFromListContainer.innerHTML = upcomingSongs.map((song, index) =>
                createQueueSongItem(song, index, false, false)
            ).join('');
        } else {
            queueFromListContainer.innerHTML = '<p style="color: var(--text-secondary); font-size: 13px; padding: 10px 0;">Tidak ada lagu selanjutnya</p>';
        }
    } else {
        queueFromListContainer.innerHTML = '';
    }
}

// Create Queue Song Item HTML
function createQueueSongItem(song, index, isPlaying = false, isQueue = false) {
    return `
        <div class="queue-song-item ${isPlaying ? 'playing' : ''}" onclick="playFromQueue(${song.id}, ${isQueue})">
            ${isPlaying ? '<span class="queue-song-order"><i class="fas fa-volume-up"></i></span>' :
            `<span class="queue-song-order">${index + 1}</span>`}
            <img src="${song.image}" alt="${song.title}" class="queue-song-cover">
            <div class="queue-song-info">
                <div class="queue-song-title">${song.title}</div>
                <div class="queue-song-artist">${song.artist}</div>
            </div>
            <span class="queue-song-duration">${song.duration || ''}</span>
            ${isQueue ? `<button class="queue-song-remove" onclick="event.stopPropagation(); removeFromQueue(${index})"><i class="fas fa-times"></i></button>` : ''}
        </div>
    `;
}

// Add Song to Queue
function addToQueue(song) {
    songQueue.push(song);
    showToast(`"${song.title}" ditambahkan ke queue`, 'info');
    if (isQueueOpen) renderQueue();
}

// Remove Song from Queue
function removeFromQueue(index) {
    const removed = songQueue.splice(index, 1);
    if (removed.length > 0) {
        showToast(`"${removed[0].title}" dihapus dari queue`, 'info');
    }
    renderQueue();
}

// Play Song from Queue
function playFromQueue(songId, isQueue = false) {
    let song;

    if (isQueue) {
        const queueIndex = songQueue.findIndex(s => s.id === songId);
        if (queueIndex !== -1) {
            song = songQueue.splice(queueIndex, 1)[0];
        }
    } else {
        song = musicData.popular.find(s => s.id === songId);
    }

    if (song) {
        currentTime = 0;
        playTrack(song);
        renderQueue();
    }
}

// Clear Queue
function clearQueue() {
    songQueue = [];
    showToast('Queue telah dikosongkan', 'info');
    renderQueue();
}

// Export queue functions
window.openQueue = openQueue;
window.closeQueue = closeQueue;
window.addToQueue = addToQueue;
window.removeFromQueue = removeFromQueue;
window.playFromQueue = playFromQueue;
window.clearQueue = clearQueue;


// Toggle Mute
function toggleMute() {
    isMuted = !isMuted;
    const volumeIcon = document.getElementById('volume-icon');

    if (isMuted) {
        volumeIcon.className = 'fas fa-volume-mute';
        if (audioPlayer) audioPlayer.volume = 0;
    } else {
        updateVolumeIcon(currentVolume);
        if (audioPlayer) audioPlayer.volume = currentVolume / 100;
    }
}

// Change Volume
function changeVolume(e) {
    currentVolume = parseInt(e.target.value);
    isMuted = false;

    if (audioPlayer) audioPlayer.volume = currentVolume / 100;

    updateVolumeIcon(currentVolume);
}

// Update Volume Icon based on level
function updateVolumeIcon(volume) {
    const volumeIcon = document.getElementById('volume-icon');
    if (!volumeIcon) return;

    if (volume === 0) {
        volumeIcon.className = 'fas fa-volume-mute';
    } else if (volume < 30) {
        volumeIcon.className = 'fas fa-volume-off';
    } else if (volume < 70) {
        volumeIcon.className = 'fas fa-volume-down';
    } else {
        volumeIcon.className = 'fas fa-volume-up';
    }
}

// ========== PICTURE-IN-PICTURE (PiP) MINI PLAYER ==========
let pipWindow = null;
let pipVideo = null;
let pipCanvas = null;

// Toggle Picture in Picture (Real Browser PiP)
async function togglePiP() {
    const pipBtn = document.getElementById('pip-btn');

    if (pipVideo && document.pictureInPictureElement) {
        // Close PiP
        await document.exitPictureInPicture();
        pipBtn.classList.remove('active');
        showToast('Mini Player ditutup', 'info');
    } else {
        // Open PiP
        await openBrowserPiP();
        pipBtn.classList.add('active');
    }
}

// Open Browser Picture-in-Picture
async function openBrowserPiP() {
    if (!currentTrack) {
        showToast('Putar lagu terlebih dahulu', 'info');
        return;
    }

    try {
        // Check if PiP is supported
        if (!document.pictureInPictureEnabled) {
            showToast('Browser tidak mendukung Picture-in-Picture', 'error');
            openMiniPlayer(); // Fallback to in-page mini player
            return;
        }

        // Create canvas for album cover
        if (!pipCanvas) {
            pipCanvas = document.createElement('canvas');
            pipCanvas.width = 300;
            pipCanvas.height = 300;
        }

        // Create video element for PiP
        if (!pipVideo) {
            pipVideo = document.createElement('video');
            pipVideo.muted = true;
            pipVideo.playsInline = true;
            pipVideo.style.display = 'none';
            document.body.appendChild(pipVideo);
        }

        // Draw album cover on canvas
        const ctx = pipCanvas.getContext('2d');
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.src = currentTrack.image;

        img.onload = async () => {
            // Draw album cover
            ctx.drawImage(img, 0, 0, 300, 300);

            // Add song info overlay
            ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
            ctx.fillRect(0, 220, 300, 80);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 18px Arial';
            ctx.fillText(currentTrack.title.substring(0, 25), 10, 250);

            ctx.fillStyle = '#aaaaaa';
            ctx.font = '14px Arial';
            ctx.fillText(currentTrack.artist.substring(0, 30), 10, 275);

            // Draw progress bar
            if (audioPlayer && audioPlayer.duration) {
                const progress = audioPlayer.currentTime / audioPlayer.duration;
                ctx.fillStyle = '#333333';
                ctx.fillRect(10, 290, 280, 4);
                ctx.fillStyle = '#3B82F6';
                ctx.fillRect(10, 290, 280 * progress, 4);
            }

            // Create video stream from canvas
            const stream = pipCanvas.captureStream(30);
            pipVideo.srcObject = stream;
            await pipVideo.play();

            // Enter Picture-in-Picture
            await pipVideo.requestPictureInPicture();
            showToast('Mini Player aktif - gunakan tombol kontrol!', 'info');

            // Setup Media Session API for controls
            setupMediaSession();

            // Start updating canvas
            startPiPCanvasUpdate();
        };

        img.onerror = () => {
            showToast('Gagal memuat cover album', 'error');
            openMiniPlayer(); // Fallback
        };

    } catch (error) {
        console.error('PiP Error:', error);
        showToast('Gagal membuka Mini Player', 'error');
        openMiniPlayer(); // Fallback to in-page mini player
    }
}

// Update PiP canvas continuously
let pipUpdateInterval = null;
function startPiPCanvasUpdate() {
    clearInterval(pipUpdateInterval);

    pipUpdateInterval = setInterval(() => {
        if (!document.pictureInPictureElement || !currentTrack) {
            clearInterval(pipUpdateInterval);
            return;
        }

        const ctx = pipCanvas.getContext('2d');

        // Redraw progress bar
        if (audioPlayer && audioPlayer.duration) {
            const progress = audioPlayer.currentTime / audioPlayer.duration;

            // Clear progress area
            ctx.fillStyle = '#333333';
            ctx.fillRect(10, 290, 280, 4);

            // Draw progress
            ctx.fillStyle = '#3B82F6';
            ctx.fillRect(10, 290, 280 * progress, 4);

            // Update time
            const currentMins = Math.floor(audioPlayer.currentTime / 60);
            const currentSecs = Math.floor(audioPlayer.currentTime % 60);
            const totalMins = Math.floor(audioPlayer.duration / 60);
            const totalSecs = Math.floor(audioPlayer.duration % 60);

            ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
            ctx.fillRect(0, 220, 300, 30);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 16px Arial';
            ctx.fillText(currentTrack.title.substring(0, 25), 10, 240);

            ctx.fillStyle = '#aaaaaa';
            ctx.font = '12px Arial';
            const timeText = `${currentMins}:${currentSecs < 10 ? '0' : ''}${currentSecs} / ${totalMins}:${totalSecs < 10 ? '0' : ''}${totalSecs}`;
            ctx.fillText(timeText, 220, 240);
        }
    }, 500);
}

// Listen for PiP close event
document.addEventListener('leavepictureinpicture', () => {
    document.getElementById('pip-btn').classList.remove('active');
    clearInterval(pipUpdateInterval);
});

// Setup Media Session API for PiP Controls
function setupMediaSession() {
    if ('mediaSession' in navigator) {
        // Set metadata
        navigator.mediaSession.metadata = new MediaMetadata({
            title: currentTrack.title,
            artist: currentTrack.artist,
            album: currentTrack.album || 'Music App',
            artwork: [
                { src: currentTrack.image, sizes: '300x300', type: 'image/jpeg' }
            ]
        });

        // Play/Pause action
        navigator.mediaSession.setActionHandler('play', () => {
            if (audioPlayer) {
                audioPlayer.play();
                isPlaying = true;
                document.getElementById('play-icon').className = 'fas fa-pause';
            }
        });

        navigator.mediaSession.setActionHandler('pause', () => {
            if (audioPlayer) {
                audioPlayer.pause();
                isPlaying = false;
                document.getElementById('play-icon').className = 'fas fa-play';
            }
        });

        // Previous track
        navigator.mediaSession.setActionHandler('previoustrack', () => {
            previousTrack();
        });

        // Next track
        navigator.mediaSession.setActionHandler('nexttrack', () => {
            nextTrack();
        });

        // Seek backward
        navigator.mediaSession.setActionHandler('seekbackward', (details) => {
            if (audioPlayer) {
                audioPlayer.currentTime = Math.max(0, audioPlayer.currentTime - (details.seekOffset || 10));
            }
        });

        // Seek forward
        navigator.mediaSession.setActionHandler('seekforward', (details) => {
            if (audioPlayer) {
                audioPlayer.currentTime = Math.min(audioPlayer.duration, audioPlayer.currentTime + (details.seekOffset || 10));
            }
        });
    }
}

// Fallback: Open In-Page Mini Player
function openMiniPlayer() {
    const miniPlayer = document.getElementById('miniPlayer');

    if (currentTrack) {
        document.getElementById('miniPlayerCover').src = currentTrack.image;
        document.getElementById('miniPlayerTitle').textContent = currentTrack.title;
        document.getElementById('miniPlayerArtist').textContent = currentTrack.artist;
    }

    miniPlayer.style.display = 'block';
    document.getElementById('pip-btn').classList.add('active');

    if (audioPlayer) {
        audioPlayer.addEventListener('timeupdate', updateMiniPlayerProgress);
    }
}

// Close Mini Player
function closeMiniPlayer() {
    document.getElementById('miniPlayer').style.display = 'none';
    document.getElementById('pip-btn').classList.remove('active');

    // Also close browser PiP if open
    if (document.pictureInPictureElement) {
        document.exitPictureInPicture();
    }
}

// Expand Mini Player
function expandMiniPlayer() {
    closeMiniPlayer();
    document.getElementById('player').scrollIntoView({ behavior: 'smooth' });
}

// Update Mini Player Progress
function updateMiniPlayerProgress() {
    if (!audioPlayer || !audioPlayer.duration) return;

    const progressPercent = (audioPlayer.currentTime / audioPlayer.duration) * 100;
    const progressBar = document.getElementById('miniPlayerProgress');
    if (progressBar) {
        progressBar.style.width = progressPercent + '%';
    }

    const miniPlayIcon = document.getElementById('miniPlayIcon');
    if (miniPlayIcon) {
        miniPlayIcon.className = isPlaying ? 'fas fa-pause' : 'fas fa-play';
    }
}

// Export Mini Player functions
window.togglePiP = togglePiP;
window.openMiniPlayer = openMiniPlayer;
window.closeMiniPlayer = closeMiniPlayer;
window.expandMiniPlayer = expandMiniPlayer;


// Toggle Fullscreen
function toggleFullscreen() {
    const fullscreenBtn = document.getElementById('fullscreen-btn');
    const fullscreenIcon = fullscreenBtn.querySelector('i');

    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().then(() => {
            fullscreenIcon.className = 'fas fa-compress';
            fullscreenBtn.classList.add('active');
        }).catch(err => {
            showToast('Tidak dapat masuk fullscreen', 'error');
        });
    } else {
        document.exitFullscreen().then(() => {
            fullscreenIcon.className = 'fas fa-expand';
            fullscreenBtn.classList.remove('active');
        });
    }
}

// Simple Toast Notification
function showToast(message, type = 'info') {
    // Remove existing toast
    const existingToast = document.querySelector('.simple-toast');
    if (existingToast) existingToast.remove();

    const toast = document.createElement('div');
    toast.className = `simple-toast ${type}`;
    toast.innerHTML = `<i class="fas ${type === 'info' ? 'fa-info-circle' : 'fa-exclamation-circle'}"></i> ${message}`;
    toast.style.cssText = `
        position: fixed;
        bottom: 120px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(30, 30, 30, 0.95);
        color: white;
        padding: 12px 24px;
        border-radius: 30px;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        animation: fadeInUp 0.3s ease;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.1);
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(10px)';
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}

// Export extra control functions
window.toggleLyrics = toggleLyrics;
window.openLyricsModal = openLyricsModal;
window.closeLyricsModal = closeLyricsModal;
window.toggleQueue = toggleQueue;
window.toggleMute = toggleMute;
window.togglePiP = togglePiP;
window.toggleFullscreen = toggleFullscreen;

// ========== SONG DETAIL MODAL (Spotify Style) ==========
let selectedSong = null;
let fullscreenLyricsInterval = null;

// Open Song Detail Modal
function openSongDetail(song) {
    selectedSong = song;
    const modal = document.getElementById('songDetailModal');

    // Update modal content
    document.getElementById('detailCover').src = song.image;
    document.getElementById('detailTitle').textContent = song.title;
    document.getElementById('detailArtist').textContent = song.artist;
    document.getElementById('detailArtistImg').src = song.image;
    document.getElementById('detailDuration').textContent = song.duration || '0:00';
    document.getElementById('detailArtistCard').src = song.image;
    document.getElementById('detailArtistName').textContent = song.artist;

    // Update lyrics preview - use fast clean function
    const lyricsPreview = document.getElementById('detailLyricsPreview');
    if (song.lyrics && song.lyrics.trim() !== '') {
        const cleanLyrics = getCleanLyrics(song.lyrics);
        const previewLines = cleanLyrics.split('\n').slice(0, 7).join('<br>');
        lyricsPreview.innerHTML = previewLines || '<p style="color: var(--text-secondary);">Lirik tidak tersedia</p>';
    } else {
        lyricsPreview.innerHTML = '<p style="color: var(--text-secondary);">Lirik tidak tersedia</p>';
    }

    modal.style.display = 'block';
}

// Close Song Detail Modal
function closeSongDetail() {
    document.getElementById('songDetailModal').style.display = 'none';
    selectedSong = null;
}

// Play from Detail
function playFromDetail() {
    if (selectedSong) {
        currentTime = 0;
        playTrack(selectedSong);
        closeSongDetail();
    }
}

// Add current song to queue
function addCurrentToQueue() {
    if (selectedSong) {
        addToQueue(selectedSong);
    }
}

// ========== FULLSCREEN LYRICS VIEW ==========

// Open Fullscreen Lyrics
function openFullscreenLyrics() {
    const overlay = document.getElementById('fullscreenLyrics');
    const content = document.getElementById('fullscreenLyricsContent');

    // Get lyrics from selected song or current track
    const song = selectedSong || currentTrack;

    if (song && song.lyrics && song.lyrics.trim() !== '') {
        const parsed = parseLRC(song.lyrics);

        if (parsed.length > 0) {
            content.innerHTML = parsed.map((line, index) =>
                `<p class="fullscreen-lyrics-line" data-index="${index}" data-time="${line.time}">${line.text}</p>`
            ).join('');

            // Start syncing if playing
            startFullscreenLyricsSync();
        } else {
            content.innerHTML = '<p style="color: var(--text-secondary); font-size: 24px;">Lirik tidak tersedia</p>';
        }
    } else {
        content.innerHTML = '<p style="color: var(--text-secondary); font-size: 24px;">Lirik tidak tersedia</p>';
    }

    overlay.style.display = 'block';
    closeSongDetail();
}

// Close Fullscreen Lyrics
function closeFullscreenLyrics() {
    document.getElementById('fullscreenLyrics').style.display = 'none';
    clearInterval(fullscreenLyricsInterval);
}

// Start Fullscreen Lyrics Sync
function startFullscreenLyricsSync() {
    clearInterval(fullscreenLyricsInterval);

    const song = selectedSong || currentTrack;
    if (!song || !song.lyrics) return;

    const parsed = parseLRC(song.lyrics);

    fullscreenLyricsInterval = setInterval(() => {
        const lines = document.querySelectorAll('.fullscreen-lyrics-line');
        let activeIndex = -1;

        for (let i = 0; i < parsed.length; i++) {
            if (currentTime >= parsed[i].time) {
                activeIndex = i;
            } else {
                break;
            }
        }

        lines.forEach((line, index) => {
            if (index === activeIndex) {
                line.classList.add('active');
                line.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                line.classList.remove('active');
            }
        });
    }, 500);
}

// Toggle fullscreen lyrics from player lyrics button
function toggleFullscreenLyricsFromPlayer() {
    const overlay = document.getElementById('fullscreenLyrics');
    if (overlay.style.display === 'block') {
        closeFullscreenLyrics();
    } else if (currentTrack) {
        selectedSong = currentTrack;
        openFullscreenLyrics();
    }
}

// Export song detail functions
window.openSongDetail = openSongDetail;
window.closeSongDetail = closeSongDetail;
window.playFromDetail = playFromDetail;
window.addCurrentToQueue = addCurrentToQueue;
window.openFullscreenLyrics = openFullscreenLyrics;
window.closeFullscreenLyrics = closeFullscreenLyrics;

// Close fullscreen lyrics when clicking player area
document.addEventListener('click', function (e) {
    if (e.target.id === 'fullscreenLyrics') {
        closeFullscreenLyrics();
    }
});
