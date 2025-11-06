<?php
session_start();
require_once 'config.php';

// Prüfen ob Benutzer eingeloggt und Admin ist
if(!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: login.php');
    exit;
}

// Alle Benutzer abrufen
$users = getAllUsers();

// Admin-Songs abrufen
$adminSongs = getUserSongs($_SESSION['user_id']);
$songCount = count($adminSongs);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Music Streaming</title>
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
              radial-gradient(circle at 80% 80%, rgba(255, 69, 58, 0.1) 0%, transparent 50%);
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

.admin-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 40px;
  flex-wrap: wrap;
  gap: 20px;
}

.admin-header h1 {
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

.btn-secondary {
  background: var(--secondary-bg);
  color: var(--text-primary);
  border: 1px solid var(--border-color);
}

.btn-secondary:hover {
  background: var(--tertiary-bg);
}

.btn-danger {
  background: var(--danger-color);
  color: var(--text-primary);
}

.btn-danger:hover {
  background: var(--danger-hover);
}

.btn-danger:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-small {
  padding: 8px 16px;
  font-size: 13px;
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

.form-group input,
.form-group select {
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

.form-group input:focus,
.form-group select:focus {
  outline: none;
  border-color: var(--accent-color);
  background: var(--tertiary-bg);
}

.form-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 16px;
}

.checkbox-wrapper {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 0;
}

.checkbox-wrapper input[type="checkbox"] {
  width: 20px;
  height: 20px;
  cursor: pointer;
  accent-color: var(--accent-color);
}

.checkbox-wrapper label {
  cursor: pointer;
  margin: 0;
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

.badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
}

.badge-admin {
  background: rgba(10, 132, 255, 0.2);
  color: var(--accent-color);
}

.badge-user {
  background: rgba(152, 152, 157, 0.2);
  color: var(--text-secondary);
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

@media (max-width: 768px) {
  .admin-header h1 {
    font-size: 32px;
  }
  
  .data-table {
    font-size: 14px;
  }
  
  .data-table th,
  .data-table td {
    padding: 12px 8px;
  }
}
</style>
</head>
<body>

<div class="top-bar">
  <div class="user-info">
    <span class="user-greeting">👋 <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> (Admin)</span>
  </div>
  <div class="top-bar-actions">
    <a href="index.php" class="top-bar-btn">← Zur Musik</a>
    <a href="logout.php" class="top-bar-btn">Abmelden</a>
  </div>
</div>

<div class="container">
  <div class="admin-header">
    <h1>⚙ Admin-Bereich</h1>
  </div>

  <div id="successMessage" class="success-message"></div>
  <div id="errorMessage" class="error-message"></div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab active" data-tab="songs">🎵 Meine Songs (<?php echo $songCount; ?>)</button>
    <button class="tab" data-tab="users">👥 Benutzer (<?php echo count($users); ?>)</button>
    <button class="tab" data-tab="settings">🔐 Einstellungen</button>
  </div>

  <!-- Songs Tab -->
  <div class="tab-content active" id="tab-songs">
    <div class="section">
      <h2>🎵 Song hochladen (Unbegrenzt als Admin)</h2>
      <form id="uploadForm" class="upload-form" enctype="multipart/form-data">
        <div class="file-input-wrapper">
          <input type="file" name="song" accept="audio/*" class="file-input" required>
        </div>
        <button type="submit" class="btn btn-primary">Hochladen</button>
      </form>
    </div>

    <div class="section">
      <h2>Meine Songs (<?php echo $songCount; ?>)</h2>
      <?php if(empty($adminSongs)): ?>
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
            <?php foreach($adminSongs as $song): ?>
              <tr data-song-id="<?php echo $song['id']; ?>">
                <td><?php echo htmlspecialchars($song['original_name']); ?></td>
                <td><?php echo number_format($song['filesize'] / 1024 / 1024, 2); ?> MB</td>
                <td><?php echo date('d.m.Y H:i', strtotime($song['uploaded_at'])); ?></td>
                <td>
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

  <!-- Users Tab -->
  <div class="tab-content" id="tab-users">
    <div class="section">
      <h2>👤 Neuen Benutzer erstellen</h2>
      <form id="createUserForm">
        <div class="form-row">
          <div class="form-group">
            <label for="new_username">Benutzername * (min. 3 Zeichen)</label>
            <input type="text" id="new_username" name="username" required minlength="3">
          </div>
          <div class="form-group">
            <label for="new_password">Passwort * (min. 6 Zeichen)</label>
            <input type="password" id="new_password" name="password" required minlength="6">
          </div>
        </div>
        <div class="checkbox-wrapper">
          <input type="checkbox" id="is_admin" name="is_admin" value="1">
          <label for="is_admin">Administrator-Rechte vergeben</label>
        </div>
        <button type="submit" class="btn btn-primary">Benutzer erstellen</button>
      </form>
    </div>

    <div class="section">
      <h2>Alle Benutzer (<?php echo count($users); ?>)</h2>
      <table class="data-table">
        <thead>
          <tr>
            <th>Benutzername</th>
            <th>Rolle</th>
            <th>Songs</th>
            <th>Erstellt</th>
            <th>Letzter Login</th>
            <th>Aktionen</th>
          </tr>
        </thead>
        <tbody id="usersTableBody">
          <?php foreach($users as $user): ?>
            <?php $userSongCount = getUserSongCount($user['id']); ?>
            <tr data-user-id="<?php echo $user['id']; ?>">
              <td><?php echo htmlspecialchars($user['username']); ?></td>
              <td>
                <?php if($user['is_admin']): ?>
                  <span class="badge badge-admin">Admin</span>
                <?php else: ?>
                  <span class="badge badge-user">Benutzer</span>
                <?php endif; ?>
              </td>
              <td><?php echo $userSongCount; ?> / <?php echo $user['is_admin'] ? '∞' : MAX_SONGS_PER_USER; ?></td>
              <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
              <td>
                <?php 
                  if($user['last_login']) {
                    echo date('d.m.Y H:i', strtotime($user['last_login']));
                  } else {
                    echo '<span style="color: var(--text-secondary);">Nie</span>';
                  }
                ?>
              </td>
              <td>
                <button class="btn btn-danger btn-small delete-user-btn" 
                        data-user-id="<?php echo $user['id']; ?>"
                        data-username="<?php echo htmlspecialchars($user['username']); ?>"
                        <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled title="Sie können sich nicht selbst löschen"' : ''; ?>>
                  🗑 Löschen
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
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
      <h2>ℹ System-Information</h2>
      <table class="data-table">
        <tbody>
          <tr>
            <td><strong>Maximale Songs pro Benutzer</strong></td>
            <td><?php echo MAX_SONGS_PER_USER; ?> Songs</td>
          </tr>
          <tr>
            <td><strong>Maximale Dateigröße</strong></td>
            <td>50 MB</td>
          </tr>
          <tr>
            <td><strong>Erlaubte Formate</strong></td>
            <td>MP3, WAV, OGG, M4A, FLAC, AAC</td>
          </tr>
          <tr>
            <td><strong>Datenbank</strong></td>
            <td>SQLite3</td>
          </tr>
          <tr>
            <td><strong>Songs-Ordner</strong></td>
            <td>/songs/</td>
          </tr>
        </tbody>
      </table>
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

// Upload Form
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

// Create User Form
document.getElementById('createUserForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  
  const formData = new FormData(this);
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.textContent;
  
  submitBtn.textContent = 'Wird erstellt...';
  submitBtn.disabled = true;
  
  try {
    const res = await fetch('api.php?action=create_user', {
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
    showError('Fehler beim Erstellen des Benutzers: ' + error.message);
  } finally {
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
  }
});

// Delete User
document.querySelectorAll('.delete-user-btn').forEach(btn => {
  btn.addEventListener('click', async function() {
    if(this.disabled) return;
    
    const userId = this.getAttribute('data-user-id');
    const username = this.getAttribute('data-username');
    
    if(!confirm(`Möchten Sie den Benutzer "${username}" wirklich löschen?\n\nAlle Songs dieses Benutzers werden ebenfalls gelöscht!`)) {
      return;
    }
    
    const originalText = this.textContent;
    this.textContent = 'Wird gelöscht...';
    this.disabled = true;
    
    try {
      const res = await fetch('api.php?action=delete_user', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'user_id=' + userId
      });
      
      const data = await res.json();
      
      if(data.success) {
        showSuccess(data.message);
        const row = this.closest('tr');
        row.style.transition = 'opacity 0.3s ease';
        row.style.opacity = '0';
        setTimeout(() => row.remove(), 300);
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
</script>

</body>
</html>