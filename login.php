<?php
session_start();
require_once 'config.php';

// Wenn bereits eingeloggt, weiterleiten
if(isset($_SESSION['user_id'])) {
    if($_SESSION['is_admin']) {
        header('Location: admin.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if(empty($username) || empty($password)) {
        $error = 'Bitte füllen Sie alle Felder aus';
    } else {
        $user = authenticateUser($username, $password);
        
        if($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'] == 1;
            
            // Weiterleitung basierend auf Rolle
            if($user['is_admin'] == 1) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $error = 'Ungültiger Benutzername oder Passwort';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Music Streaming</title>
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
  display: flex;
  align-items: center;
  justify-content: center;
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

.login-container {
  width: 100%;
  max-width: 440px;
  padding: 20px;
}

.login-box {
  background: var(--card-bg);
  backdrop-filter: blur(40px);
  border-radius: 24px;
  padding: 48px;
  border: 1px solid var(--border-color);
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
}

.logo {
  text-align: center;
  margin-bottom: 32px;
}

.logo-icon {
  font-size: 64px;
  margin-bottom: 16px;
}

.logo h1 {
  font-size: 32px;
  font-weight: 600;
  margin-bottom: 8px;
}

.logo p {
  color: var(--text-secondary);
  font-size: 15px;
}

.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-size: 15px;
  font-weight: 500;
  color: var(--text-secondary);
}

.form-group input {
  width: 100%;
  padding: 14px 16px;
  background: var(--secondary-bg);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  color: var(--text-primary);
  font-size: 16px;
  font-family: inherit;
  transition: all 0.2s ease;
}

.form-group input:focus {
  outline: none;
  border-color: var(--accent-color);
  background: var(--tertiary-bg);
}

.error-message {
  background: rgba(255, 69, 58, 0.15);
  border: 1px solid var(--danger-color);
  color: var(--danger-color);
  padding: 12px 16px;
  border-radius: 12px;
  margin-bottom: 20px;
  font-size: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.btn {
  width: 100%;
  padding: 14px;
  background: var(--accent-color);
  color: var(--text-primary);
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  font-family: inherit;
}

.btn:hover {
  background: var(--accent-hover);
  transform: translateY(-1px);
}

.btn:active {
  transform: translateY(0);
}

.info-box {
  margin-top: 24px;
  padding: 16px;
  background: rgba(10, 132, 255, 0.1);
  border: 1px solid rgba(10, 132, 255, 0.3);
  border-radius: 12px;
  font-size: 13px;
  color: var(--text-secondary);
  text-align: center;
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

.login-box {
  animation: slideIn 0.5s ease-out;
}
</style>
</head>
<body>

<div class="login-container">
  <div class="login-box">
    <div class="logo">
      <div class="logo-icon">🎵</div>
      <h1>Music Streaming</h1>
      <p>Melden Sie sich an, um fortzufahren</p>
    </div>

    <?php if($error): ?>
      <div class="error-message">
        <span>⚠</span>
        <span><?php echo htmlspecialchars($error); ?></span>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label for="username">Benutzername</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          required 
          autofocus
          autocomplete="username"
          value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
        >
      </div>

      <div class="form-group">
        <label for="password">Passwort</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          required
          autocomplete="current-password"
        >
      </div>

      <button type="submit" name="login" class="btn">
        Anmelden
      </button>
    </form>

    <div class="info-box">
      ℹ Standard-Admin: <strong>admin</strong> / <strong>admin123</strong>
    </div>
  </div>
</div>

</body>
</html>