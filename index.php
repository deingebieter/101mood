<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Aktuelle Playlist aus Session oder Standard (alle Songs)
$currentPlaylistId = $_SESSION['current_playlist'] ?? null;

if($currentPlaylistId) {
    $songs = getPlaylistSongs($currentPlaylistId, $_SESSION['user_id']);
    $playlists = getUserPlaylists($_SESSION['user_id']);
    $currentPlaylistName = '';
    foreach($playlists as $pl) {
        if($pl['id'] == $currentPlaylistId) {
            $currentPlaylistName = $pl['name'];
            break;
        }
    }
} else {
    $songs = getUserSongs($_SESSION['user_id']);
    $currentPlaylistName = 'Alle Songs';
}

$songCount = count($songs);
$maxSongs = $_SESSION['is_admin'] ? '∞' : MAX_SONGS_PER_USER;
$allPlaylists = getUserPlaylists($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Music Streaming</title>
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
  --text-primary: #ffffff;
  --text-secondary: #98989d;
  --border-color: #38383a;
  --card-bg: rgba(28, 28, 30, 0.7);
  --success-color: #32d74b;
}

body {
  font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Display', 'Segoe UI', Roboto, sans-serif;
  background: var(--primary-bg);
  color: var(--text-primary);
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}

body::before {
  content: '';
  position: fixed;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(circle at 20% 50%, rgba(10, 132, 255, 0.15) 0%, transparent 50%),
              radial-gradient(circle at 80% 80%, rgba(175, 82, 222, 0.15) 0%, transparent 50%);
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

.song-counter {
  font-size: 13px;
  color: var(--text-secondary);
  padding: 4px 12px;
  background: var(--secondary-bg);
  border-radius: 12px;
  border: 1px solid var(--border-color);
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
}

.top-bar-btn:hover {
  background: var(--tertiary-bg);
}

.container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 40px 20px;
}

header {
  text-align: center;
  margin-bottom: 60px;
  padding-top: 40px;
}

header h1 {
  font-size: 56px;
  font-weight: 700;
  margin-bottom: 16px;
  background: linear-gradient(135deg, #ffffff 0%, #98989d 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  letter-spacing: -0.5px;
}

header p {
  font-size: 21px;
  color: var(--text-secondary);
  font-weight: 400;
}

.player-section {
  max-width: 680px;
  margin: 0 auto 80px;
  background: var(--card-bg);
  backdrop-filter: blur(40px);
  border-radius: 24px;
  padding: 40px;
  border: 1px solid var(--border-color);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

.now-playing {
  text-align: center;
  margin-bottom: 30px;
}

.now-playing-label {
  font-size: 13px;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 1.2px;
  margin-bottom: 12px;
  font-weight: 500;
}

.song-title {
  font-size: 28px;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 8px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.album-art {
  width: 100%;
  aspect-ratio: 1;
  background: linear-gradient(135deg, var(--accent-color) 0%, #af52de 100%);
  border-radius: 16px;
  margin-bottom: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 80px;
  box-shadow: 0 10px 40px rgba(10, 132, 255, 0.3);
}

.progress-container {
  margin-bottom: 24px;
}

.progress-bar {
  width: 100%;
  height: 6px;
  background: var(--tertiary-bg);
  border-radius: 3px;
  cursor: pointer;
  position: relative;
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  background: var(--accent-color);
  width: 0%;
  border-radius: 3px;
  transition: width 0.1s linear;
}

.time-display {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  color: var(--text-secondary);
  margin-top: 8px;
  font-variant-numeric: tabular-nums;
}

.controls {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 20px;
}

.control-btn {
  background: transparent;
  border: none;
  color: var(--text-primary);
  font-size: 24px;
  cursor: pointer;
  padding: 12px;
  border-radius: 50%;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
}

.control-btn:hover {
  background: var(--tertiary-bg);
  transform: scale(1.1);
}

.control-btn.play-pause {
  width: 64px;
  height: 64px;
  background: var(--accent-color);
  font-size: 28px;
}

.control-btn.play-pause:hover {
  background: var(--accent-hover);
  transform: scale(1.05);
}

.playlist-section {
  max-width: 900px;
  margin: 0 auto;
}

.playlist-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 16px;
}

.playlist-header h2 {
  font-size: 32px;
  font-weight: 600;
}

.playlist-selector {
  display: flex;
  align-items: center;
  gap: 12px;
}

.playlist-select {
  padding: 10px 16px;
  background: var(--secondary-bg);
  border: 1px solid var(--border-color);
  border-radius: 10px;
  color: var(--text-primary);
  font-size: 14px;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.2s ease;
}

.playlist-select:hover {
  background: var(--tertiary-bg);
  border-color: var(--accent-color);
}

.playlist-select:focus {
  outline: none;
  border-color: var(--accent-color);
}

.playlist {
  background: var(--card-bg);
  backdrop-filter: blur(40px);
  border-radius: 20px;
  border: 1px solid var(--border-color);
  overflow: hidden;
}

.playlist-item {
  display: flex;
  align-items: center;
  padding: 16px 24px;
  cursor: pointer;
  transition: all 0.2s ease;
  border-bottom: 1px solid var(--border-color);
  gap: 16px;
}

.playlist-item:last-child {
  border-bottom: none;
}

.playlist-item:hover {
  background: var(--tertiary-bg);
}

.playlist-item.active {
  background: var(--tertiary-bg);
}

.playlist-number {
  font-size: 15px;
  color: var(--text-secondary);
  width: 30px;
  font-weight: 500;
}

.playlist-item.active .playlist-number {
  color: var(--accent-color);
}

.playlist-icon {
  font-size: 20px;
  width: 24px;
  text-align: center;
}

.playlist-info {
  flex: 1;
  min-width: 0;
}

.playlist-song-title {
  font-size: 16px;
  font-weight: 500;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.playlist-item.active .playlist-song-title {
  color: var(--accent-color);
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

.empty-state-text {
  font-size: 19px;
  margin-bottom: 8px;
}

audio {
  display: none;
}

@media (max-width: 768px) {
  header h1 {
    font-size: 40px;
  }
  
  header p {
    font-size: 17px;
  }
  
  .player-section {
    padding: 30px 24px;
  }
  
  .song-title {
    font-size: 24px;
  }
  
  .playlist-header h2 {
    font-size: 26px;
  }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.player-section, .playlist-section {
  animation: slideIn 0.6s ease-out;
}
</style>
</head>
<body>

<div class="top-bar">
  <div class="user-info">
    <span class="user-greeting">👋 Hallo, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
    <span class="song-counter">🎵 <?php echo getUserSongCount($_SESSION['user_id']); ?> / <?php echo $maxSongs; ?> Songs</span>
  </div>
  <div class="top-bar-actions">
    <?php if($_SESSION['is_admin']): ?>
      <a href="admin.php" class="top-bar-btn">⚙ Admin</a>
    <?php else: ?>
      <a href="my-music.php" class="top-bar-btn">📚 Meine Bibliothek</a>
    <?php endif; ?>
    <a href="logout.php" class="top-bar-btn">Abmelden</a>
  </div>
</div>

<div class="container">
  <header>
    <h1>Music</h1>
    <p>Deine persönliche Musiksammlung</p>
  </header>

  <div class="player-section">
    <div class="now-playing">
      <div class="now-playing-label">Aktuell läuft</div>
      <div class="song-title" id="currentSongTitle">Kein Song ausgewählt</div>
    </div>

    <div class="album-art">
      🎵
    </div>

    <div class="progress-container">
      <div class="progress-bar" id="progressBar">
        <div class="progress-fill" id="progressFill"></div>
      </div>
      <div class="time-display">
        <span id="currentTime">0:00</span>
        <span id="duration">0:00</span>
      </div>
    </div>

    <div class="controls">
      <button class="control-btn" id="prevBtn" title="Vorheriger Song">⏮</button>
      <button class="control-btn play-pause" id="playPauseBtn" title="Abspielen/Pause">▶</button>
      <button class="control-btn" id="nextBtn" title="Nächster Song">⏭</button>
    </div>
  </div>

  <div class="playlist-section">
    <div class="playlist-header">
      <h2>Wiedergabeliste</h2>
      <div class="playlist-selector">
        <select class="playlist-select" id="playlistSelector">
          <option value="">🎵 Alle Songs (<?php echo getUserSongCount($_SESSION['user_id']); ?>)</option>
          <?php foreach($allPlaylists as $pl): ?>
            <option value="<?php echo $pl['id']; ?>" <?php echo ($currentPlaylistId == $pl['id']) ? 'selected' : ''; ?>>
              📁 <?php echo htmlspecialchars($pl['name']); ?> (<?php echo $pl['song_count']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="playlist" id="playlist">
      <?php if(empty($songs)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">🎵</div>
          <div class="empty-state-text">Keine Songs in dieser Playlist</div>
          <div style="font-size: 15px; margin-top: 8px;">
            <?php if($currentPlaylistId): ?>
              Füge Songs zur Playlist hinzu in "<?php echo $_SESSION['is_admin'] ? 'Admin' : 'Meine Bibliothek'; ?>"
            <?php else: ?>
              Gehe zu "<?php echo $_SESSION['is_admin'] ? 'Admin' : 'Meine Bibliothek'; ?>" um Songs hochzuladen
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<audio id="audio"></audio>

<script>
let songs = <?php echo json_encode($songs); ?>;
let currentIndex = 0;
const audio = document.getElementById('audio');
const playPauseBtn = document.getElementById('playPauseBtn');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const playlist = document.getElementById('playlist');
const currentSongTitle = document.getElementById('currentSongTitle');
const progressBar = document.getElementById('progressBar');
const progressFill = document.getElementById('progressFill');
const currentTimeEl = document.getElementById('currentTime');
const durationEl = document.getElementById('duration');
const playlistSelector = document.getElementById('playlistSelector');

// Playlist wechseln
playlistSelector.addEventListener('change', function() {
  const playlistId = this.value;
  window.location.href = 'set_playlist.php?playlist_id=' + (playlistId || '');
});

function formatTime(seconds) {
  const mins = Math.floor(seconds / 60);
  const secs = Math.floor(seconds % 60);
  return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function renderPlaylist() {
  if(songs.length === 0) return;
  
  playlist.innerHTML = '';
  songs.forEach((song, i) => {
    const div = document.createElement('div');
    div.className = 'playlist-item' + (i === currentIndex ? ' active' : '');
    div.innerHTML = `
      <span class="playlist-number">${i + 1}</span>
      <span class="playlist-icon">${i === currentIndex ? '▶' : '🎵'}</span>
      <div class="playlist-info">
        <div class="playlist-song-title">${song.original_name}</div>
      </div>
    `;
    div.addEventListener('click', (e) => {
      currentIndex = i;
      loadSong(currentIndex);
    });
    playlist.appendChild(div);
  });
}

function updateActiveSong() {
  document.querySelectorAll('.playlist-item').forEach((el, i) => {
    const isActive = i === currentIndex;
    el.classList.toggle('active', isActive);
    const icon = el.querySelector('.playlist-icon');
    if(icon) icon.textContent = isActive ? '▶' : '🎵';
  });
}

function loadSong(index) {
  if(songs.length === 0) return;
  
  currentIndex = index;
  const song = songs[index];
  audio.src = 'api.php?action=stream_song&id=' + song.id;
  audio.play();
  playPauseBtn.textContent = '⏸';
  currentSongTitle.textContent = song.original_name;
  updateActiveSong();
}

playPauseBtn.addEventListener('click', () => {
  if(songs.length === 0) return;
  
  if(audio.paused) {
    if(!audio.src || audio.src === window.location.href) {
      loadSong(0);
    } else {
      audio.play();
      playPauseBtn.textContent = '⏸';
    }
  } else {
    audio.pause();
    playPauseBtn.textContent = '▶';
  }
});

prevBtn.addEventListener('click', () => {
  if(songs.length === 0) return;
  currentIndex = (currentIndex - 1 + songs.length) % songs.length;
  loadSong(currentIndex);
});

nextBtn.addEventListener('click', () => {
  if(songs.length === 0) return;
  currentIndex = (currentIndex + 1) % songs.length;
  loadSong(currentIndex);
});

audio.addEventListener('ended', () => {
  currentIndex = (currentIndex + 1) % songs.length;
  loadSong(currentIndex);
});

audio.addEventListener('timeupdate', () => {
  if(audio.duration) {
    const progress = (audio.currentTime / audio.duration) * 100;
    progressFill.style.width = progress + '%';
    currentTimeEl.textContent = formatTime(audio.currentTime);
  }
});

audio.addEventListener('loadedmetadata', () => {
  durationEl.textContent = formatTime(audio.duration);
});

progressBar.addEventListener('click', (e) => {
  if(!audio.duration) return;
  const rect = progressBar.getBoundingClientRect();
  const pos = (e.clientX - rect.left) / rect.width;
  audio.currentTime = pos * audio.duration;
});

renderPlaylist();
if(songs.length > 0) {
  currentSongTitle.textContent = songs[0].original_name;
}
</script>

</body>
</html>