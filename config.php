<?php
// Session-Konfiguration VOR session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Auf 1 setzen wenn HTTPS verwendet wird
}

// Datenbank-Konfiguration für Benutzerverwaltung
define('DB_PATH', __DIR__ . '/data/users.db');
define('DATA_DIR', __DIR__ . '/data');
define('SONGS_DIR', __DIR__ . '/songs');

// Admin-Initialisierung
define('INITIAL_ADMIN_USERNAME', 'admin');
define('INITIAL_ADMIN_PASSWORD', 'admin123'); // WICHTIG: Ändern Sie dies nach der ersten Anmeldung!

// Song-Limits
define('MAX_SONGS_PER_USER', 25);

// Prüfen ob SQLite3 verfügbar ist
if (!class_exists('SQLite3')) {
    die('
    <html>
    <head>
        <title>Fehler: SQLite3 nicht verfügbar</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                background: #000; 
                color: #fff; 
                display: flex; 
                align-items: center; 
                justify-content: center; 
                height: 100vh; 
                margin: 0;
            }
            .error-box {
                background: #1c1c1e;
                border: 1px solid #ff453a;
                border-radius: 12px;
                padding: 40px;
                max-width: 600px;
                text-align: center;
            }
            h1 { color: #ff453a; margin-bottom: 20px; }
            p { line-height: 1.6; margin-bottom: 15px; }
            code { 
                background: #2c2c2e; 
                padding: 2px 8px; 
                border-radius: 4px; 
                color: #0a84ff;
                font-size: 14px;
            }
            .steps {
                text-align: left;
                background: #2c2c2e;
                padding: 20px;
                border-radius: 8px;
                margin-top: 20px;
            }
            .steps ol { margin-left: 20px; }
            .steps li { margin-bottom: 10px; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>⚠ SQLite3 Extension nicht aktiviert</h1>
            <p>Die SQLite3-Erweiterung ist in Ihrer PHP-Installation nicht aktiviert.</p>
            
            <div class="steps">
                <h3>So aktivieren Sie SQLite3 in XAMPP:</h3>
                <ol>
                    <li>Öffnen Sie die Datei <code>C:\xampp\php\php.ini</code></li>
                    <li>Suchen Sie nach <code>;extension=sqlite3</code></li>
                    <li>Entfernen Sie das Semikolon (<code>;</code>) am Anfang der Zeile</li>
                    <li>Die Zeile sollte so aussehen: <code>extension=sqlite3</code></li>
                    <li>Speichern Sie die Datei</li>
                    <li>Starten Sie Apache in XAMPP neu</li>
                    <li>Laden Sie diese Seite neu</li>
                </ol>
            </div>
        </div>
    </body>
    </html>
    ');
}

// Datenbank initialisieren
function initDatabase() {
    if(!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0755, true);
    }
    
    if(!is_dir(SONGS_DIR)) {
        mkdir(SONGS_DIR, 0755, true);
    }
    
    try {
        $db = new SQLite3(DB_PATH);
        
        // Benutzer-Tabelle erstellen
        $db->exec('
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                is_admin INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME
            )
        ');
        
        // Songs-Tabelle erstellen (jeder User hat eigene Songs)
        $db->exec('
            CREATE TABLE IF NOT EXISTS songs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                filename TEXT NOT NULL,
                original_name TEXT NOT NULL,
                filesize INTEGER NOT NULL,
                uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');
        
        // Playlists-Tabelle erstellen
        $db->exec('
            CREATE TABLE IF NOT EXISTS playlists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');
        
        // Playlist-Songs-Verknüpfungstabelle erstellen
        $db->exec('
            CREATE TABLE IF NOT EXISTS playlist_songs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                playlist_id INTEGER NOT NULL,
                song_id INTEGER NOT NULL,
                added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (playlist_id) REFERENCES playlists(id) ON DELETE CASCADE,
                FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE,
                UNIQUE(playlist_id, song_id)
            )
        ');
        
        // Index für schnellere Abfragen
        $db->exec('CREATE INDEX IF NOT EXISTS idx_user_songs ON songs(user_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_user_playlists ON playlists(user_id)');
        $db->exec('CREATE INDEX IF NOT EXISTS idx_playlist_songs ON playlist_songs(playlist_id)');
        
        // Prüfen ob Admin existiert
        $result = $db->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 1");
        $row = $result->fetchArray();
        
        if($row['count'] == 0) {
            // Initial-Admin erstellen
            $hashedPassword = password_hash(INITIAL_ADMIN_PASSWORD, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (username, password, is_admin) VALUES (:username, :password, 1)');
            $stmt->bindValue(':username', INITIAL_ADMIN_USERNAME, SQLITE3_TEXT);
            $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
            $stmt->execute();
        }
        
        $db->close();
    } catch (Exception $e) {
        die('Datenbankfehler: ' . $e->getMessage());
    }
}

// Datenbank-Verbindung herstellen
function getDB() {
    initDatabase();
    try {
        return new SQLite3(DB_PATH);
    } catch (Exception $e) {
        die('Datenbankverbindung fehlgeschlagen: ' . $e->getMessage());
    }
}

// Benutzer authentifizieren
function authenticateUser($username, $password) {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE username = :username');
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $result = $stmt->execute();
    $user = $result->fetchArray(SQLITE3_ASSOC);
    $db->close();
    
    if($user && password_verify($password, $user['password'])) {
        updateLastLogin($user['id']);
        return $user;
    }
    
    return false;
}

// Letzten Login aktualisieren
function updateLastLogin($userId) {
    $db = getDB();
    $stmt = $db->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id');
    $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
    $stmt->execute();
    $db->close();
}

// Benutzer erstellen
function createUser($username, $password, $isAdmin = 0) {
    $db = getDB();
    
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM users WHERE username = :username');
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    
    if($row['count'] > 0) {
        $db->close();
        return ['success' => false, 'message' => 'Benutzername bereits vergeben'];
    }
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare('INSERT INTO users (username, password, is_admin) VALUES (:username, :password, :is_admin)');
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
    $stmt->bindValue(':is_admin', $isAdmin, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    
    if($success) {
        // Benutzerordner erstellen
        $userId = $db->lastInsertRowID();
        $userDir = SONGS_DIR . '/user_' . $userId;
        if(!is_dir($userDir)) {
            mkdir($userDir, 0755, true);
        }
    }
    
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Benutzer erfolgreich erstellt'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Erstellen des Benutzers'];
    }
}

// Benutzer löschen
function deleteUser($userId) {
    $db = getDB();
    
    $result = $db->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 1");
    $row = $result->fetchArray();
    
    $stmt = $db->prepare('SELECT is_admin FROM users WHERE id = :id');
    $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $user = $result->fetchArray();
    
    if($user['is_admin'] == 1 && $row['count'] <= 1) {
        $db->close();
        return ['success' => false, 'message' => 'Der letzte Administrator kann nicht gelöscht werden'];
    }
    
    // Alle Songs des Benutzers löschen
    $userSongs = getUserSongs($userId);
    foreach($userSongs as $song) {
        $filePath = SONGS_DIR . '/user_' . $userId . '/' . $song['filename'];
        if(file_exists($filePath)) {
            unlink($filePath);
        }
    }
    
    // Benutzerordner löschen
    $userDir = SONGS_DIR . '/user_' . $userId;
    if(is_dir($userDir)) {
        @rmdir($userDir);
    }
    
    // Songs aus Datenbank löschen
    $stmt = $db->prepare('DELETE FROM songs WHERE user_id = :user_id');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->execute();
    
    // Benutzer löschen
    $stmt = $db->prepare('DELETE FROM users WHERE id = :id');
    $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Benutzer erfolgreich gelöscht'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Löschen des Benutzers'];
    }
}

// Alle Benutzer abrufen
function getAllUsers() {
    $db = getDB();
    $result = $db->query('SELECT id, username, is_admin, created_at, last_login FROM users ORDER BY created_at DESC');
    
    $users = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $users[] = $row;
    }
    
    $db->close();
    return $users;
}

// Passwort ändern
function changePassword($userId, $newPassword) {
    $db = getDB();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
    $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
    $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Passwort erfolgreich geändert'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Ändern des Passworts'];
    }
}

// Prüfen ob Benutzer Admin ist
function isAdmin($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT is_admin FROM users WHERE id = :id');
    $stmt->bindValue(':id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $user = $result->fetchArray();
    $db->close();
    
    return $user && $user['is_admin'] == 1;
}

// Songs eines Benutzers abrufen
function getUserSongs($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM songs WHERE user_id = :user_id ORDER BY uploaded_at DESC');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    
    $songs = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $songs[] = $row;
    }
    
    $db->close();
    return $songs;
}

// Anzahl Songs eines Benutzers
function getUserSongCount($userId) {
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM songs WHERE user_id = :user_id');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    $db->close();
    
    return $row['count'];
}

// Song hinzufügen
function addSong($userId, $filename, $originalName, $filesize) {
    $db = getDB();
    
    $stmt = $db->prepare('INSERT INTO songs (user_id, filename, original_name, filesize) VALUES (:user_id, :filename, :original_name, :filesize)');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':filename', $filename, SQLITE3_TEXT);
    $stmt->bindValue(':original_name', $originalName, SQLITE3_TEXT);
    $stmt->bindValue(':filesize', $filesize, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    $db->close();
    
    return $success;
}

// Song löschen
function deleteSong($songId, $userId) {
    $db = getDB();
    
    // Song-Info abrufen
    $stmt = $db->prepare('SELECT * FROM songs WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $songId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $song = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$song) {
        $db->close();
        return ['success' => false, 'message' => 'Song nicht gefunden'];
    }
    
    // Datei löschen
    $filePath = SONGS_DIR . '/user_' . $userId . '/' . $song['filename'];
    if(file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Aus Datenbank löschen
    $stmt = $db->prepare('DELETE FROM songs WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $songId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Song erfolgreich gelöscht'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Löschen'];
    }
}

// ============ PLAYLIST-VERWALTUNG ============

// Alle Playlists eines Benutzers abrufen
function getUserPlaylists($userId) {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT p.*, COUNT(ps.song_id) as song_count 
        FROM playlists p 
        LEFT JOIN playlist_songs ps ON p.id = ps.playlist_id 
        WHERE p.user_id = :user_id 
        GROUP BY p.id 
        ORDER BY p.created_at DESC
    ');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    
    $playlists = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $playlists[] = $row;
    }
    
    $db->close();
    return $playlists;
}

// Playlist erstellen
function createPlaylist($userId, $name) {
    $db = getDB();
    
    $name = trim($name);
    if(empty($name)) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist-Name darf nicht leer sein'];
    }
    
    // Prüfen ob Playlist mit diesem Namen bereits existiert
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM playlists WHERE user_id = :user_id AND name = :name');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    
    if($row['count'] > 0) {
        $db->close();
        return ['success' => false, 'message' => 'Eine Playlist mit diesem Namen existiert bereits'];
    }
    
    $stmt = $db->prepare('INSERT INTO playlists (user_id, name) VALUES (:user_id, :name)');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
    
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Playlist erfolgreich erstellt'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Erstellen der Playlist'];
    }
}

// Playlist löschen
function deletePlaylist($playlistId, $userId) {
    $db = getDB();
    
    // Prüfen ob Playlist dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $playlist = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$playlist) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist nicht gefunden'];
    }
    
    // Playlist löschen (playlist_songs werden automatisch durch CASCADE gelöscht)
    $stmt = $db->prepare('DELETE FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Playlist erfolgreich gelöscht'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Löschen der Playlist'];
    }
}

// Playlist umbenennen
function renamePlaylist($playlistId, $userId, $newName) {
    $db = getDB();
    
    $newName = trim($newName);
    if(empty($newName)) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist-Name darf nicht leer sein'];
    }
    
    // Prüfen ob Playlist dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $playlist = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$playlist) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist nicht gefunden'];
    }
    
    // Prüfen ob Name bereits existiert
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM playlists WHERE user_id = :user_id AND name = :name AND id != :id');
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':name', $newName, SQLITE3_TEXT);
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    
    if($row['count'] > 0) {
        $db->close();
        return ['success' => false, 'message' => 'Eine Playlist mit diesem Namen existiert bereits'];
    }
    
    $stmt = $db->prepare('UPDATE playlists SET name = :name WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':name', $newName, SQLITE3_TEXT);
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Playlist erfolgreich umbenannt'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Umbenennen der Playlist'];
    }
}

// Song zu Playlist hinzufügen
function addSongToPlaylist($playlistId, $songId, $userId) {
    $db = getDB();
    
    // Prüfen ob Playlist dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $playlist = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$playlist) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist nicht gefunden'];
    }
    
    // Prüfen ob Song dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM songs WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $songId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $song = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$song) {
        $db->close();
        return ['success' => false, 'message' => 'Song nicht gefunden'];
    }
    
    // Prüfen ob Song bereits in Playlist ist
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM playlist_songs WHERE playlist_id = :playlist_id AND song_id = :song_id');
    $stmt->bindValue(':playlist_id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':song_id', $songId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    
    if($row['count'] > 0) {
        $db->close();
        return ['success' => false, 'message' => 'Song ist bereits in der Playlist'];
    }
    
    // Song zur Playlist hinzufügen
    $stmt = $db->prepare('INSERT INTO playlist_songs (playlist_id, song_id) VALUES (:playlist_id, :song_id)');
    $stmt->bindValue(':playlist_id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':song_id', $songId, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Song erfolgreich zur Playlist hinzugefügt'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Hinzufügen des Songs'];
    }
}

// Song aus Playlist entfernen
function removeSongFromPlaylist($playlistId, $songId, $userId) {
    $db = getDB();
    
    // Prüfen ob Playlist dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $playlist = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$playlist) {
        $db->close();
        return ['success' => false, 'message' => 'Playlist nicht gefunden'];
    }
    
    // Song aus Playlist entfernen
    $stmt = $db->prepare('DELETE FROM playlist_songs WHERE playlist_id = :playlist_id AND song_id = :song_id');
    $stmt->bindValue(':playlist_id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':song_id', $songId, SQLITE3_INTEGER);
    
    $success = $stmt->execute();
    $db->close();
    
    if($success) {
        return ['success' => true, 'message' => 'Song erfolgreich aus Playlist entfernt'];
    } else {
        return ['success' => false, 'message' => 'Fehler beim Entfernen des Songs'];
    }
}

// Alle Songs einer Playlist abrufen
function getPlaylistSongs($playlistId, $userId) {
    $db = getDB();
    
    // Prüfen ob Playlist dem Benutzer gehört
    $stmt = $db->prepare('SELECT * FROM playlists WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $playlistId, SQLITE3_INTEGER);
    $stmt->bindValue(':user_id', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $playlist = $result->fetchArray(SQLITE3_ASSOC);
    
    if(!$playlist) {
        $db->close();
        return [];
    }
    
    // Songs der Playlist abrufen
    $stmt = $db->prepare('
        SELECT s.* 
        FROM songs s 
        INNER JOIN playlist_songs ps ON s.id = ps.song_id 
        WHERE ps.playlist_id = :playlist_id 
        ORDER BY ps.added_at ASC
    ');
    $stmt->bindValue(':playlist_id', $playlistId, SQLITE3_INTEGER);
    $result = $stmt->execute();
    
    $songs = [];
    while($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $songs[] = $row;
    }
    
    $db->close();
    return $songs;
}

// Datenbank bei Einbindung initialisieren
initDatabase();
?>