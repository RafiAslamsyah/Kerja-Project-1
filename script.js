// Sample music data
const musicData = {
    popular: [
        { id: 1, title: "Blinding Lights", artist: "The Weeknd", image: "https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/b49a9e57-77b6-4478-b090-8ba0eef316c3.png", duration: "3:20" },
        { id: 2, title: "Save Your Tears", artist: "The Weeknd", image: "https://placehold.co/200x200", duration: "3:35" },
        { id: 3, title: "Stay", artist: "The Kid LAROI, Justin Bieber", image: "https://placehold.co/200x200", duration: "2:21" },
        { id: 4, title: "Good 4 U", artist: "Olivia Rodrigo", image: "https://placehold.co/200x200", duration: "2:58" },
        { id: 5, title: "Levitating", artist: "Dua Lipa", image: "https://placehold.co/200x200", duration: "3:23" },
        { id: 6, title: "Butter", artist: "BTS", image: "https://placehold.co/200x200", duration: "2:42" }
    ],
    playlists: [
        { id: 1, title: "Your Top Mix", artist: "Spotify", image: "https://placehold.co/200x200", songs: 30 },
        { id: 2, title: "Discover Weekly", artist: "Spotify", image: "https://placehold.co/200x200", songs: 30 },
        { id: 3, title: "Release Radar", artist: "Spotify", image: "https://placehold.co/200x200", songs: 30 },
        { id: 4, title: "Chill Vibes", artist: "You", image: "https://placehold.co/200x200", songs: 15 },
        { id: 5, title: "Workout Mix", artist: "You", image: "https://placehold.co/200x200", songs: 25 },
        { id: 6, title: "Road Trip", artist: "You", image: "https://placehold.co/200x200", songs: 20 }
    ]
};

// Player state
let currentTrack = null;
let isPlaying = false;
let currentTime = 0;
let progressInterval = null;

// Initialize application
document.addEventListener('DOMContentLoaded', function() {
    initializeNavigation();
    loadMusicData();
    setupEventListeners();
    setupButtonListeners();
});

function initializeNavigation() {
    const navItems = document.querySelectorAll('.nav-item');
    const sections = document.querySelectorAll('.section');
    const mobileToggle = document.getElementById('mobileNavToggle');
    const sidebar = document.getElementById('sidebar');

    navItems.forEach(item => {
        item.addEventListener('click', function() {
            const sectionId = this.getAttribute('data-section');
            
            // Update active navigation
            navItems.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');
            
            // Show corresponding section
            sections.forEach(section => section.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');
            
            // Close mobile sidebar if open
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
            }
        });
    });

    // Mobile navigation toggle
    mobileToggle.addEventListener('click', function() {
        sidebar.classList.toggle('active');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 768 && 
            !sidebar.contains(event.target) && 
            !mobileToggle.contains(event.target) &&
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
}

function loadMusicData() {
    // Load popular songs
    const popularContainer = document.getElementById('popular-songs');
    musicData.popular.forEach(song => {
        popularContainer.appendChild(createMusicCard(song));
    });

    // Load recommended playlists
    const playlistContainer = document.getElementById('recommended-playlists');
    musicData.playlists.forEach(playlist => {
        playlistContainer.appendChild(createPlaylistCard(playlist));
    });

    // Load user playlists
    const userPlaylists = document.getElementById('user-playlists');
    musicData.playlists.slice(3).forEach(playlist => {
        userPlaylists.appendChild(createPlaylistCard(playlist));
    });

    // Load top songs
    const topSongs = document.getElementById('top-songs-grid');
    musicData.popular.forEach(song => {
        topSongs.appendChild(createMusicCard(song));
    });

    // Load favorite songs
    const favorites = document.getElementById('favorite-songs');
    musicData.popular.slice(0, 4).forEach(song => {
        favorites.appendChild(createMusicCard(song));
    });
}

function createMusicCard(song) {
    const card = document.createElement('div');
    card.className = 'music-card';
    card.innerHTML = `
        <img src="${song.image}" alt="Album cover for ${song.title} by ${song.artist} featuring modern graphic design">
        <div class="music-title">${song.title}</div>
        <div class="music-artist">${song.artist}</div>
    `;
    card.addEventListener('click', () => playTrack(song));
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
    window.addEventListener('resize', function() {
        const sidebar = document.getElementById('sidebar');
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
        }
    });

    // Prevent clicks inside sidebar from closing it on mobile
    document.getElementById('sidebar').addEventListener('click', function(e) {
        e.stopPropagation();
    });
}

function setupButtonListeners() {
    // Setup player control buttons
    document.getElementById('prev-btn').addEventListener('click', previousTrack);
    document.getElementById('play-btn').addEventListener('click', togglePlay);
    document.getElementById('next-btn').addEventListener('click', nextTrack);
    document.getElementById('progress-container').addEventListener('click', seekTrack);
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
    
    // Start progress simulation
    startProgress();
}

function togglePlay() {
    isPlaying = !isPlaying;
    const playIcon = document.getElementById('play-icon');
    
    if (isPlaying) {
        playIcon.className = 'fas fa-pause';
        startProgress();
    } else {
        playIcon.className = 'fas fa-play';
        clearInterval(progressInterval);
    }
}

function startProgress() {
    clearInterval(progressInterval);
    currentTime = 0;
    
    progressInterval = setInterval(() => {
        if (currentTime < 100) {
            currentTime += 0.5;
            document.getElementById('progress').style.width = currentTime + '%';
        } else {
            clearInterval(progressInterval);
            nextTrack();
        }
    }, 500);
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
    if (!currentTrack) return;
    
    const progressBar = event.currentTarget;
    const clickPosition = event.clientX - progressBar.getBoundingClientRect().left;
    const percentage = (clickPosition / progressBar.offsetWidth) * 100;
    
    currentTime = Math.min(100, Math.max(0, percentage));
    document.getElementById('progress').style.width = currentTime + '%';
}

// PHP API Simulation (for development only)
function simulateApiCall(action) {
    console.log(`API Call: ${action}`);
    
    // Simulate API response based on action
    switch(action) {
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
