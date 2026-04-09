<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$slug = $_SESSION['barbero_slug'] ?? '';
session_destroy();
header('Location: login.php' . ($slug ? '?b=' . urlencode($slug) : ''));
exit;
