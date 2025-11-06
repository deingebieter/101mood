<?php
session_start();
require_once 'config.php';

// Prüfen ob Benutzer eingeloggt ist
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Songs des Benutzers abrufen
$userSongs = getUserSongs($_SESSION['user_id']);
$songCount = count($userSongs);
$maxSongs = $_SESSION['is_admin'] ? '∞' : MAX_SONGS_PER_USER;

// Playlists abrufen
$playlists = getUserPlaylists($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meine Bibliothek - Music Streaming</title>
<link href="https://fonts.googleapis.com/css2?family=SF+Pro+Display:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

:root {
  --primary-bg: #000000;
  --secondary-bg: #1c1c1e;
  --tertiary-bg: #2c2c2e;
  --accent-color: #0a84ff;
  --accent-hover: #0066cc;
  --danger-color: #ff453a;
  --danger-hover: #cc3830;
  --success-color: #32d74b;
  --text-primary: #ffffff;
  --text-secondary: #98989d;
  --border-color: #38383a;
  --card-bg: rgba(28, 28, 30, 0.7);
}

body {
  font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Segoe UI', Roboto, sans-serif;
  background: var(--primary-bg);
  color: var(--text-primary);
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
  min-height: 100vh;
}

body::before {
  content: '';
  position: fixed;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(circle at 20% 50%, rgba(10, 132, 255, 0.1) 0%, transparent 50%),
              radial-gradient(circle at 80% 80%, rgba(175, 82, 222, 0.1) 0%, transparent 50%);
  animation: rotate 20s linear infinite;
  z-index: -1;
}

@keyframes rotate {
  100% { transform: rotate(360deg); }
}

.top-bar {
  background: rgba(0, 0, 0, 0.8);
  backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border-color);
  padding: 12px 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0;
  z-index: 100;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 16px;
}

.user-greeting {
  font-size: 14px;
  color: var(--text-secondary);
}

.user-greeting strong {
  color: var(--text-primary);
}

.top-bar-actions {
  display: flex;
  gap: 8px;
}

.top-bar-btn {
  padding: 8px 16px;
  background: var(--secondary-bg);
  color: var(--text-primary);
  text-decoration: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  border: 1px solid var(--border-color);
  transition: all 0.2s ease;
  cursor: pointer;
  font-family: inherit;
  border: none;
}

.top-bar-btn:hover {
  background: var(--tertiary-bg);
}

.container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 40px 20px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 40px;
  flex-wrap: wrap;
  gap: 20px;
}

.page-header h1 {
  font-size: 40px;
  font-weight: 700;
}

.tabs {
  display: flex;
  gap: 12px;
  margin-bottom: 32px;
  border-bottom: 1px solid var(--border-color);
  padding-bottom: 12px;
  flex-wrap: wrap;
}

.tab {
  padding: 10px 20px;
  background: transparent;
  color: var(--text-secondary);
  border: none;
  border-radius: 8px;
  font-size: 15px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: inherit;
}

.tab:hover {
  color: var(--text-primary);
  background: var(--secondary-bg);
}

.tab.active {
  color: var(--accent-color);
  background: var(--secondary-bg);
}

.tab-content {
  display: none;
}

.tab-content.active {
  display: block;
}

.btn {
  padding: 12px 24px;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 500;
  border: none;
  cursor: pointer;
  transition: all 0.2s ease;
  text-decoration: none;
  display: inline-block;
  font-family: inherit;
}

.btn-primary {
  background: var(--accent-color);
  color: var(--text-primary);
}

.btn-primary:hover {
  background: var(--accent-hover);
  transform: translateY(-1px);
}

.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.btn-danger {
  background: var(--danger-color);
  color: var(--text-primary);
}

.btn-danger:hover {
  background: var(--danger-hover);
}

.btn-small {
  padding: 8px 16px;
  font-size: 13px;
}

.btn-secondary {
  background: var(--secondary-bg);
  color: var(--text-primary);
  border: 1px solid var(--border-color);
}

.btn-secondary:hover {
  background: var(--tertiary-bg);
}

.section {
  background: var(--card-bg);
  backdrop-filter: blur(40px);
  border-radius: 20px;
  padding: 32px;
  border: 1px solid var(--border-color);
  margin-bottom: 32px;
}

.section h2 {
  font-size: 24px;
  font-weight: 600;
  margin-bottom: 24px;
}

.upload-form {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  align-items: end;
}

.file-input-wrapper {
  flex: 1;
  min-width: 250px;
}

.file-input {
  width: 100%;
  padding: 14px 16px;
  background: var(--secondary-bg);
  border: 2px dashed var(--border-color);
  border-radius: 12px;
  color: var(--text-secondary);
  font-size: 15px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.file-input:hover {
  border-color: var(--accent-color);
  background: var(--tertiary-bg);
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-size: 14px;
  font-weight: 500;
  color: var(--text-secondary);
}

.form-group input {
  width: 100%;
  padding: 12px 16px;
  background: var(--secondary-bg);
  border: 1px solid var(--border-color);
  border-radius: 10px;
  color: var(--text-primary);
  font-size: 15px;
  font-family: inherit;
  transition: all 0.2s ease;
}

.form-group input:focus {
  outline: none;
  border-color: var(--accent-color);
  background: var(--tertiary-bg);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background: var(--secondary-bg);
  border-radius: 12px;
  overflow: hidden;
}

.data-table thead {
  background: var(--tertiary-bg);
}

.data-table th {
  padding: 16px;
  text-align: left;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.data-table td {
  padding: 16px;
  border-bottom: 1px solid var(--border-color);
}

.data-table tbody tr:last-child td {
  border-bottom: none;
}

.data-table tbody tr {
  transition: background 0.2s ease;
}

.data-table tbody tr:hover {
  background: var(--tertiary-bg);
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--text-secondary);
}

.empty-state-icon {
  font-size: 64px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.success-message,
.error-message {
  padding: 16px 20px;
  border-radius: 12px;
  margin-bottom: 24px;
  font-size: 15px;
  display: none;
}

.success-message {
  background: rgba(50, 215, 75, 0.15);
  border: 1px solid var(--success-color);
  color: var(--success-color);
}

.error-message {
  background: rgba(255, 69, 58, 0.15);
  border: 1px solid var(--danger-color);
  color: var(--danger-color);
}

.success-message.show,
.error-message.show {
  display: block;
  animation: slideDown 0.3s ease;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.playlist-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
}

.playlist-card {
  background: var(--secondary-bg);
  border: 1px solid var(--border-color);
  border-radius: 16px;
  padding: 24px;
  transition: all 0.2s ease;
  cursor: pointer;
}

.playlist-card:hover {
  background: var(--tertiary-bg);
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.playlist-card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.playlist-icon {
  font-size: 48px;
  margin-bottom: 12px;
}

.playlist-name {
  font-size: 18px;
  font-weight: 600;
  margin-bottom: 8px;
  word-break: break-word;
}

.playlist-count {
  font-size: 14px;
  color: var(--text-secondary);
}

.playlist-actions {
  display: flex;
  gap: 8px;
  margin-top: 16px;
}

.create-playlist-form {
  display: flex;
  gap: 12px;
  align-items: end;
}

.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.8);
  backdrop-filter: blur(10px);
  z-index: 1000;
  align-items: center;
  justify-content: center;
}

.modal.show {
  display: flex;
}

.modal-content {
  background: var(--secondary-bg);
  border-radius: 20px;
  padding: 32px;
  max-width: 600px;
  width: 90%;
  max-height: 80vh;
  overflow-y: auto;
  border: 1px solid var(--border-color);
  animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.modal-header h3 {
  font-size: 24px;
  font-weight: 600;
}

.modal-close {
  background: transparent;
  border: none;
  color: var(--text-secondary);
  font-size: 24px;
  cursor: pointer;
  padding: 4px 8px;
  transition: all 0.2s;
}

.modal-close:hover {
  color: var(--text-primary);
}

.song-list-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px;
  border-bottom: 1px solid var(--border-color);
}

.song-list-item:last-child {
  border-bottom: none;
}

@media (max-width: 768px) {
  .page-header h1 {
    font-size: 32px;
  }
  
  .data-table {
    font-size: 14px;
  }
  
  .data-table th,
  .data-table td {
    padding: 12px 8px;
  }
  
  .playlist-grid {
    grid-template-columns: 1fr;
  }
}
</style>
</head>
<body>

<div class="top-bar">
  <div class="user-info">
    <span class="user-greeting">👋 <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
  </div>
  <div class="top-bar-actions">
    <a href="index.php" class="top-bar-btn">← Zur Musik</a>
    <a href="logout.php" class="top-bar-btn">Abmelden</a>
  </div>
</div>

<div class="container">
  <div class="page-header">
    <h1>📚 Meine Bibliothek</h1>
  </div>

  <div id="successMessage" class="success-message"></div>
  <div id="errorMessage" class="error-message"></div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab active" data-tab="songs">🎵 Meine Songs (<?php echo $songCount; ?> / <?php echo $maxSongs; ?>)</button>
    <button class="tab" data-tab="playlists">📁 Playlists (<?php echo count($playlists); ?>)</button>
    <button class="tab" data-tab="settings">🔐 Einstellungen</button>
  </div>

  <!-- Songs Tab -->
  <div class="tab-content active" id="tab-songs">
    <div class="section">
      <h2>🎵 Song hochladen</h2>
      <?php if(!$_SESSION['is_admin'] && $songCount >= MAX_SONGS_PER_USER): ?>
        <div style="padding: 20px; background: rgba(255,69,58,0.1); border: 1px solid var(--danger-color); border-radius: 12px; text-align: center;">
          <p style="color: var(--danger-color); font-weight: 500;">⚠ Limit erreicht! Du hast bereits <?php echo MAX_SONGS_PER_USER; ?> Songs hochgeladen.</p>
          <p style="color: var(--text-secondary); font-size: 14px; margin-top: 8px;">Lösche einen Song um Platz für einen neuen zu schaffen.</p>
        </div>
      <?php else: ?>
        <form id="uploadForm" class="upload-form" enctype="multipart/form-data">
          <div class="file-input-wrapper">
            <input type="file" name="song" accept="audio/*" class="file-input" required>
          </div>
          <button type="submit" class="btn btn-primary">Hochladen</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="section">
      <h2>Alle Songs (<?php echo $songCount; ?> / <?php echo $maxSongs; ?>)</h2>
      <?php if(empty($userSongs)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">🎵</div>
          <div>Keine Songs vorhanden</div>
        </div>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Song</th>
              <th>Größe</th>
              <th>Hochgeladen</th>
              <th>Aktionen</th>
            </tr>
          </thead>
          <tbody id="songsTableBody">
            <?php foreach($userSongs as $song): ?>
              <tr data-song-id="<?php echo $song['id']; ?>">
                <td><?php echo htmlspecialchars($song['original_name']); ?></td>
                <td><?php echo number_format($song['filesize'] / 1024 / 1024, 2); ?> MB</td>
                <td><?php echo date('d.m.Y H:i', strtotime($song['uploaded_at'])); ?></td>
                <td>
                  <button class="btn btn-secondary btn-small add-to-playlist-btn" data-song-id="<?php echo $song['id']; ?>" data-song-name="<?php echo htmlspecialchars($song['original_name']); ?>">
                    ➕ Zu Playlist
                  </button>
                  <button class="btn btn-danger btn-small delete-song-btn" data-song-id="<?php echo $song['id']; ?>">
                    🗑 Löschen
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Playlists Tab -->
  <div class="tab-content" id="tab-playlists">
    <div class="section">
      <h2>📁 Neue Playlist erstellen</h2>
      <form id="createPlaylistForm" class="create-playlist-form">
        <div class="file-input-wrapper">
          <input type="text" id="playlist_name" name="name" placeholder="Playlist-Name..." required minlength="1" style="padding: 14px 16px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; color: var(--text-primary); font-size: 15px; width: 100%;">
        </div>
        <button type="submit" class="btn btn-primary">Erstellen</button>
      </form>
    </div>

    <div class="section">
      <h2>Meine Playlists (<?php echo count($playlists); ?>)</h2>
      <?php if(empty($playlists)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">📁</div>
          <div>Keine Playlists vorhanden</div>
          <div style="font-size: 15px; margin-top: 8px;">
            Erstelle deine erste Playlist
          </div>
        </div>
      <?php else: ?>
        <div class="playlist-grid" id="playlistGrid">
          <?php foreach($playlists as $playlist): ?>
            <div class="playlist-card" data-playlist-id="<?php echo $playlist['id']; ?>">
              <div class="playlist-icon">📁</div>
              <div class="playlist-name"><?php echo htmlspecialchars($playlist['name']); ?></div>
              <div class="playlist-count"><?php echo $playlist['song_count']; ?> Songs</div>
              <div class="playlist-actions">
                <button class="btn btn-secondary btn-small manage-playlist-btn" data-playlist-id="<?php echo $playlist['id']; ?>" data-playlist-name="<?php echo htmlspecialchars($playlist['name']); ?>">
                  ⚙ Verwalten
                </button>
                <button class="btn btn-small" style="background: var(--tertiary-bg);" onclick="window.location.href='set_playlist.php?playlist_id=<?php echo $playlist['id']; ?>'">
                  ▶ Abspielen
                </button>
                <button class="btn btn-danger btn-small delete-playlist-btn" data-playlist-id="<?php echo $playlist['id']; ?>" data-playlist-name="<?php echo htmlspecialchars($playlist['name']); ?>">
                  🗑
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Settings Tab -->
  <div class="tab-content" id="tab-settings">
    <div class="section">
      <h2>🔐 Passwort ändern</h2>
      <form id="changePasswordForm">
        <div class="form-group">
          <label for="current_password">Aktuelles Passwort *</label>
          <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="form-group">
          <label for="new_password_change">Neues Passwort * (mindestens 6 Zeichen)</label>
          <input type="password" id="new_password_change" name="new_password" required minlength="6" autocomplete="new-password">
        </div>
        <div class="form-group">
          <label for="confirm_password">Passwort bestätigen *</label>
          <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary">Passwort ändern</button>
      </form>
    </div>

    <div class="section">
      <h2>ℹ Meine Informationen</h2>
      <table class="data-table">
        <tbody>
          <tr>
            <td><strong>Benutzername</strong></td>
            <td><?php echo htmlspecialchars($_SESSION['username']); ?></td>
          </tr>
          <tr>
            <td><strong>Gespeicherte Songs</strong></td>
            <td><?php echo $songCount; ?> / <?php echo $maxSongs; ?></td>
          </tr>
          <tr>
            <td><strong>Playlists</strong></td>
            <td><?php echo count($playlists); ?></td>
          </tr>
          <tr>
            <td><strong>Maximale Dateigröße pro Song</strong></td>
            <td>50 MB</td>
          </tr>
          <tr>
            <td><strong>Erlaubte Formate</strong></td>
            <td>MP3, WAV, OGG, M4A, FLAC, AAC</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal: Song zu Playlist hinzufügen -->
<div class="modal" id="addToPlaylistModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Song zu Playlist hinzufügen</h3>
      <button class="modal-close" onclick="closeModal('addToPlaylistModal')">✕</button>
    </div>
    <div id="addToPlaylistContent">
      <!-- Wird dynamisch gefüllt -->
    </div>
  </div>
</div>

<!-- Modal: Playlist verwalten -->
<div class="modal" id="managePlaylistModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="managePlaylistTitle">Playlist verwalten</h3>
      <button class="modal-close" onclick="closeModal('managePlaylistModal')">✕</button>
    </div>
    <div id="managePlaylistContent">
      <!-- Wird dynamisch gefüllt -->
    </div>
  </div>
</div>

<script>
// Tab Navigation
document.querySelectorAll('.tab').forEach(tab => {
  tab.addEventListener('click', function() {
    const tabName = this.getAttribute('data-tab');
    
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    
    this.classList.add('active');
    document.getElementById('tab-' + tabName).classList.add('active');
  });
});

// Helper functions
function showSuccess(message) {
  const el = document.getElementById('successMessage');
  el.textContent = message;
  el.classList.add('show');
  setTimeout(() => el.classList.remove('show'), 5000);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showError(message) {
  const el = document.getElementById('errorMessage');
  el.textContent = message;
  el.classList.add('show');
  setTimeout(() => el.classList.remove('show'), 5000);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function closeModal(modalId) {
  document.getElementById(modalId).classList.remove('show');
}

// Upload Form
<?php if($_SESSION['is_admin'] || $songCount < MAX_SONGS_PER_USER): ?>
document.getElementById('uploadForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.textContent;
  
  submitBtn.textContent = 'Wird hochgeladen...';
  submitBtn.disabled = true;
  
  try {
    const res = await fetch('api.php?action=upload_song', {
      method: 'POST',
      body: formData
    });
    
    const data = await res.json();
    
    if(data.success) {
      showSuccess(data.message);
      this.reset();
      setTimeout(() => window.location.reload(), 1000);
    } else {
      showError(data.message);
    }
    
  } catch(error) {
    showError('Fehler beim Upload: ' + error.message);
  } finally {
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
  }
});
<?php endif; ?>

// Delete Song
document.querySelectorAll('.delete-song-btn').forEach(btn => {
  btn.addEventListener('click', async function() {
    const songId = this.getAttribute('data-song-id');
    
    if(!confirm('Möchten Sie diesen Song wirklich löschen?')) {
      return;
    }
    
    const originalText = this.textContent;
    this.textContent = 'Wird gelöscht...';
    this.disabled = true;
    
    try {
      const res = await fetch('api.php?action=delete_song', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'song_id=' + songId
      });
      
      const data = await res.json();
      
      if(data.success) {
        showSuccess(data.message);
        const row = this.closest('tr');
        row.style.transition = 'opacity 0.3s ease';
        row.style.opacity = '0';
        setTimeout(() => {
          row.remove();
          const count = document.querySelectorAll('#songsTableBody tr').length;
          if(count === 0) {
            window.location.reload();
          }
        }, 300);
      } else {
        showError(data.message);
        this.textContent = originalText;
        this.disabled = false;
      }
      
    } catch(error) {
      showError('Fehler beim Löschen: ' + error.message);
      this.textContent = originalText;
      this.disabled = false;
    }
  });
});

// Create Playlist
document.getElementById('createPlaylistForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.textContent;
  
  submitBtn.textContent = 'Wird erstellt...';
  submitBtn.disabled = true;
  
  try {
    const res = await fetch('api.php?action=create_playlist', {
      method: 'POST',
      body: formData
    });
    
    const data = await res.json();
    
    if(data.success) {
      showSuccess(data.message);
      this.reset();
      setTimeout(() => window.location.reload(), 1000);
    } else {
      showError(data.message);
    }
    
  } catch(error) {
    showError('Fehler beim Erstellen: ' + error.message);
  } finally {
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
  }
});

// Delete Playlist
document.querySelectorAll('.delete-playlist-btn').forEach(btn => {
  btn.addEventListener('click', async function(e) {
    e.stopPropagation();
    const playlistId = this.getAttribute('data-playlist-id');
    const playlistName = this.getAttribute('data-playlist-name');
    
    if(!confirm(`Möchten Sie die Playlist "${playlistName}" wirklich löschen?`)) {
      return;
    }
    
    try {
      const res = await fetch('api.php?action=delete_playlist', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'playlist_id=' + playlistId
      });
      
      const data = await res.json();
      
      if(data.success) {
        showSuccess(data.message);
        setTimeout(() => window.location.reload(), 800);
      } else {
        showError(data.message);
      }
      
    } catch(error) {
      showError('Fehler beim Löschen: ' + error.message);
    }
  });
});

// Add to Playlist
document.querySelectorAll('.add-to-playlist-btn').forEach(btn => {
  btn.addEventListener('click', async function() {
    const songId = this.getAttribute('data-song-id');
    const songName = this.getAttribute('data-song-name');
    
    const modal = document.getElementById('addToPlaylistModal');
    const content = document.getElementById('addToPlaylistContent');
    
    content.innerHTML = `
      <p style="margin-bottom: 20px; color: var(--text-secondary);">Song: <strong>${songName}</strong></p>
      <div id="playlistSelectionList">
        <?php foreach($playlists as $pl): ?>
          <div class="song-list-item">
            <span>📁 <?php echo htmlspecialchars($pl['name']); ?></span>
            <button class="btn btn-primary btn-small" onclick="addSongToPlaylist(${songId}, <?php echo $pl['id']; ?>)">
              Hinzufügen
            </button>
          </div>
        <?php endforeach; ?>
        <?php if(empty($playlists)): ?>
          <div class="empty-state">
            <div class="empty-state-icon">📁</div>
            <div>Keine Playlists vorhanden</div>
            <div style="font-size: 14px; margin-top: 8px;">
              Erstelle zuerst eine Playlist
            </div>
          </div>
        <?php endif; ?>
      </div>
    `;
    
    modal.classList.add('show');
  });
});

async function addSongToPlaylist(songId, playlistId) {
  try {
    const res = await fetch('api.php?action=add_song_to_playlist', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `song_id=${songId}&playlist_id=${playlistId}`
    });
    
    const data = await res.json();
    
    if(data.success) {
      showSuccess(data.message);
      closeModal('addToPlaylistModal');
    } else {
      showError(data.message);
    }
    
  } catch(error) {
    showError('Fehler: ' + error.message);
  }
}

// Manage Playlist
document.querySelectorAll('.manage-playlist-btn').forEach(btn => {
  btn.addEventListener('click', async function(e) {
    e.stopPropagation();
    const playlistId = this.getAttribute('data-playlist-id');
    const playlistName = this.getAttribute('data-playlist-name');
    
    document.getElementById('managePlaylistTitle').textContent = `Playlist: ${playlistName}`;
    
    try {
      const res = await fetch(`api.php?action=get_playlist_songs&playlist_id=${playlistId}`);
      const data = await res.json();
      
      if(data.success) {
        const songs = data.songs;
        let html = '';
        
        if(songs.length === 0) {
          html = `
            <div class="empty-state">
              <div class="empty-state-icon">🎵</div>
              <div>Keine Songs in dieser Playlist</div>
            </div>
          `;
        } else {
          songs.forEach((song, index) => {
            html += `
              <div class="song-list-item">
                <span>${index + 1}. ${song.original_name}</span>
                <button class="btn btn-danger btn-small" onclick="removeSongFromPlaylist(${playlistId}, ${song.id})">
                  Entfernen
                </button>
              </div>
            `;
          });
        }
        
        document.getElementById('managePlaylistContent').innerHTML = html;
        document.getElementById('managePlaylistModal').classList.add('show');
      } else {
        showError(data.message);
      }
      
    } catch(error) {
      showError('Fehler: ' + error.message);
    }
  });
});

async function removeSongFromPlaylist(playlistId, songId) {
  if(!confirm('Song aus Playlist entfernen?')) {
    return;
  }
  
  try {
    const res = await fetch('api.php?action=remove_song_from_playlist', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `playlist_id=${playlistId}&song_id=${songId}`
    });
    
    const data = await res.json();
    
    if(data.success) {
      showSuccess(data.message);
      closeModal('managePlaylistModal');
      setTimeout(() => window.location.reload(), 800);
    } else {
      showError(data.message);
    }
    
  } catch(error) {
    showError('Fehler: ' + error.message);
  }
}

// Change Password Form
document.getElementById('changePasswordForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  
  const currentPassword = document.getElementById('current_password').value;
  const newPassword = document.getElementById('new_password_change').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  
  if(newPassword !== confirmPassword) {
    showError('Die Passwörter stimmen nicht überein');
    return;
  }
  
  if(newPassword.length < 6) {
    showError('Das Passwort muss mindestens 6 Zeichen lang sein');
    return;
  }
  
  const formData = new FormData();
  formData.append('current_password', currentPassword);
  formData.append('new_password', newPassword);
  
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.textContent;
  
  submitBtn.textContent = 'Wird geändert...';
  submitBtn.disabled = true;
  
  try {
    const res = await fetch('api.php?action=change_password', {
      method: 'POST',
      body: formData
    });
    
    const data = await res.json();
    
    if(data.success) {
      showSuccess(data.message);
      this.reset();
    } else {
      showError(data.message);
    }
    
  } catch(error) {
    showError('Fehler beim Ändern des Passworts: ' + error.message);
  } finally {
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
  }
});

// Close modal on outside click
document.querySelectorAll('.modal').forEach(modal => {
  modal.addEventListener('click', function(e) {
    if(e.target === this) {
      this.classList.remove('show');
    }
  });
});
</script>

</body>
</html>