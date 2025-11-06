<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$playlistId = $_GET['playlist_id'] ?? '';

if(empty($playlistId)) {
    // Alle Songs anzeigen
    unset($_SESSION['current_playlist']);
} else {
    $_SESSION['current_playlist'] = intval($playlistId);
}

header('Location: index.php');
exit;
?>