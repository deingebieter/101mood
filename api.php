<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ============ BENUTZER-VERWALTUNG (nur Admin) ============
if($action === 'create_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
    
    if(empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Bitte füllen Sie alle Felder aus']);
        exit;
    }
    
    if(strlen($username) < 3) {
        echo json_encode(['success' => false, 'message' => 'Benutzername muss mindestens 3 Zeichen lang sein']);
        exit;
    }
    
    if(strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Passwort muss mindestens 6 Zeichen lang sein']);
        exit;
    }
    
    $result = createUser($username, $password, $isAdmin);
    echo json_encode($result);
    exit;
}

if($action === 'delete_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $userId = intval($_POST['user_id'] ?? 0);
    
    if($userId === 0) {
        echo json_encode(['success' => false, 'message' => 'Ungültige Benutzer-ID']);
        exit;
    }
    
    if($userId === $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Sie können sich nicht selbst löschen']);
        exit;
    }
    
    $result = deleteUser($userId);
    echo json_encode($result);
    exit;
}

if($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Nicht eingeloggt']);
        exit;
    }
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    
    if(empty($currentPassword) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Bitte füllen Sie alle Felder aus']);
        exit;
    }
    
    if(strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Passwort muss mindestens 6 Zeichen lang sein']);
        exit;
    }
    
    $user = authenticateUser($_SESSION['username'], $currentPassword);
    
    if(!$user) {
        echo json_encode(['success' => false, 'message' => 'Aktuelles Passwort ist falsch']);
        exit;
    }
    
    $result = changePassword($_SESSION['user_id'], $newPassword);
    echo json_encode($result);
    exit;
}

// ============ SONG-VERWALTUNG ============
if($action === 'upload_song' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => '❌ Zugriff verweigert']);
        exit;
    }
    
    $userId = $_SESSION['user_id'];
    $isAdmin = $_SESSION['is_admin'];
    
    $userDir = SONGS_DIR . '/user_' . $userId;
    if(!is_dir($userDir)) {
        mkdir($userDir, 0755, true);
    }
    
    if(!isset($_FILES['song'])) {
        echo json_encode(['success' => false, 'message' => '❌ Keine Datei ausgewählt']);
        exit;
    }
    
    $file = $_FILES['song'];
    
    if(!$isAdmin) {
        $currentCount = getUserSongCount($userId);
        if($currentCount >= MAX_SONGS_PER_USER) {
            echo json_encode(['success' => false, 'message' => '❌ Limit erreicht! Sie können maximal ' . MAX_SONGS_PER_USER . ' Songs hochladen.']);
            exit;
        }
    }
    
    $originalName = basename($file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    
    $allowed = ['mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac'];
    
    if(!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => '❌ Nur Audio-Dateien erlaubt (mp3, wav, ogg, m4a, flac, aac)']);
        exit;
    }
    
    if($file['size'] > 50 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => '❌ Datei zu groß (maximal 50MB)']);
        exit;
    }
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $target = $userDir . '/' . $filename;
    
    if(move_uploaded_file($file['tmp_name'], $target)) {
        chmod($target, 0644);
        
        if(addSong($userId, $filename, $originalName, $file['size'])) {
            $currentCount = getUserSongCount($userId);
            $maxSongs = $isAdmin ? '∞' : MAX_SONGS_PER_USER;
            echo json_encode([
                'success' => true, 
                'message' => '✅ Erfolgreich hochgeladen: ' . htmlspecialchars($originalName) . ' (' . $currentCount . '/' . $maxSongs . ')'
            ]);
        } else {
            unlink($target);
            echo json_encode(['success' => false, 'message' => '❌ Datenbankfehler']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '❌ Fehler beim Upload']);
    }
    exit;
}

if($action === 'delete_song' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => '❌ Zugriff verweigert']);
        exit;
    }
    
    $songId = intval($_POST['song_id'] ?? 0);
    $userId = $_SESSION['user_id'];
    
    $result = deleteSong($songId, $userId);
    echo json_encode($result);
    exit;
}

// ============ PLAYLIST-VERWALTUNG ============

if($action === 'create_playlist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $name = trim($_POST['name'] ?? '');
    $result = createPlaylist($_SESSION['user_id'], $name);
    echo json_encode($result);
    exit;
}

if($action === 'delete_playlist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $playlistId = intval($_POST['playlist_id'] ?? 0);
    $result = deletePlaylist($playlistId, $_SESSION['user_id']);
    echo json_encode($result);
    exit;
}

if($action === 'rename_playlist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $playlistId = intval($_POST['playlist_id'] ?? 0);
    $newName = trim($_POST['new_name'] ?? '');
    $result = renamePlaylist($playlistId, $_SESSION['user_id'], $newName);
    echo json_encode($result);
    exit;
}

if($action === 'add_song_to_playlist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $playlistId = intval($_POST['playlist_id'] ?? 0);
    $songId = intval($_POST['song_id'] ?? 0);
    $result = addSongToPlaylist($playlistId, $songId, $_SESSION['user_id']);
    echo json_encode($result);
    exit;
}

if($action === 'remove_song_from_playlist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $playlistId = intval($_POST['playlist_id'] ?? 0);
    $songId = intval($_POST['song_id'] ?? 0);
    $result = removeSongFromPlaylist($playlistId, $songId, $_SESSION['user_id']);
    echo json_encode($result);
    exit;
}

if($action === 'get_playlist_songs' && isset($_GET['playlist_id'])) {
    if(!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    
    $playlistId = intval($_GET['playlist_id']);
    $songs = getPlaylistSongs($playlistId, $_SESSION['user_id']);
    echo json_encode(['success' => true, 'songs' => $songs]);
    exit;
}

// ============ SONG STREAMING ============
if($action === 'stream_song' && isset($_GET['id'])) {
    if(!isset($_SESSION['user_id'])) {
        http_response_code(403);
        exit('Zugriff verweigert');
    }
    
    $songId = intval($_GET['id']);
    $userId = $_SESSION['user_id'];
    
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM songs WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $songId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $song = $result->fetchArray(SQLITE3_ASSOC);
    $db->close();
    
    if(!$song) {
        http_response_code(404);
        exit('Song nicht gefunden');
    }
    
    $filePath = SONGS_DIR . '/user_' . $userId . '/' . $song['filename'];
    
    if(!file_exists($filePath)) {
        http_response_code(404);
        exit('Datei nicht gefunden');
    }
    
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'm4a' => 'audio/mp4',
        'flac' => 'audio/flac',
        'aac' => 'audio/aac'
    ];
    
    $mimeType = $mimeTypes[$ext] ?? 'audio/mpeg';
    
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    header('Content-Disposition: inline; filename="' . basename($song['original_name']) . '"');
    header('Accept-Ranges: bytes');
    header('Cache-Control: public, max-age=3600');
    
    readfile($filePath);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Ungültige Aktion']);
?>