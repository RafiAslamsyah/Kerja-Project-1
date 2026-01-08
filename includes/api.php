<?php
header('Content-Type: application/json');
include 'koneksi.php';

$action = $_GET['action'] ?? '';

if ($action == 'getPopular') {
    // Ambil semua lagu dari database
    $result = $koneksi->query("SELECT * FROM songs LIMIT 10");
    $songs = [];
    while($row = $result->fetch_assoc()) {
        $songs[] = $row;
    }
    echo json_encode($songs);

} elseif ($action == 'getPlaylists') {
    // Ambil playlist
    $result = $koneksi->query("SELECT playlists.*, user.username as artist FROM playlists JOIN user ON playlists.owner_id = user.id LIMIT 6");
    $playlists = [];
    while($row = $result->fetch_assoc()) {
        $row['songs'] = 10; // Dummy count
        $playlists[] = $row;
    }
    echo json_encode($playlists);

} elseif ($action == 'getAlbums') {
    // Ambil semua album dengan jumlah lagu
    $result = $koneksi->query("SELECT a.*, COUNT(aso.id) as song_count FROM albums a LEFT JOIN album_songs aso ON a.id = aso.album_id GROUP BY a.id ORDER BY a.id DESC");
    $albums = [];
    while($row = $result->fetch_assoc()) {
        $albums[] = $row;
    }
    echo json_encode($albums);

} elseif ($action == 'getAlbumSongs') {
    // Ambil lagu dalam album tertentu
    $albumId = (int)($_GET['album_id'] ?? 0);
    $stmt = $koneksi->prepare("SELECT s.*, aso.track_order FROM songs s JOIN album_songs aso ON s.id = aso.song_id WHERE aso.album_id = ? ORDER BY aso.track_order ASC");
    $stmt->bind_param("i", $albumId);
    $stmt->execute();
    $result = $stmt->get_result();
    $songs = [];
    while($row = $result->fetch_assoc()) {
        $songs[] = $row;
    }
    echo json_encode($songs);
    
} else {
    echo json_encode(['error' => 'Invalid action']);
}
?>