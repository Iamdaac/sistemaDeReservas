<?php
// Oauth/callback.php — Google OAuth con slug preservado
require_once '../db/conexion.php';
session_start();

define('GOOGLE_CLIENT_ID',     '');
define('GOOGLE_CLIENT_SECRET', '');
define('GOOGLE_REDIRECT_URI',  'http://localhost:3000/Oauth/callback.php');

// ── Paso 1: Redirigir a Google ────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'login') {
    // Guardar slug si viene en la URL
    if (isset($_GET['b'])) {
        $_SESSION['pending_slug'] = $_GET['b'];
    }

    $params = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'access_type'   => 'online',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    exit;
}

// ── Paso 2: Recibir código de Google ─────────────────────────
if (!isset($_GET['code'])) {
    header('Location: ../login.php?error=oauth_fail'); exit;
}

// Intercambiar código por token
$token_response = file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query([
            'code'          => $_GET['code'],
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'grant_type'    => 'authorization_code',
        ]),
    ]
]));

if (!$token_response) {
    header('Location: ../login.php?error=oauth_fail'); exit;
}

$token_data   = json_decode($token_response, true);
$access_token = $token_data['access_token'] ?? '';

if (!$access_token) {
    header('Location: ../login.php?error=oauth_fail'); exit;
}

// Obtener info del usuario
$user_info = json_decode(file_get_contents(
    'https://www.googleapis.com/oauth2/v3/userinfo',
    false,
    stream_context_create(['http' => ['header' => 'Authorization: Bearer ' . $access_token]])
), true);

$google_id = $user_info['sub']    ?? '';
$email     = $user_info['email']  ?? '';
$nombre    = $user_info['name']   ?? '';

if (!$google_id || !$email) {
    header('Location: ../login.php?error=oauth_fail'); exit;
}

// Upsert usuario en BD
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE google_id = :gid");
$stmt->execute([':gid' => $google_id]);
$user = $stmt->fetch();

if (!$user) {
    $conn->prepare(
        "INSERT INTO usuarios (email, nombre, google_id) VALUES (:e, :n, :g)"
    )->execute([':e' => $email, ':n' => $nombre, ':g' => $google_id]);
    $user_id = $conn->lastInsertId();
} else {
    $user_id = $user['id'];
}

// Guardar sesión
$_SESSION['user']          = true;
$_SESSION['user_id']       = $user_id;
$_SESSION['user_nombre']   = $nombre;
$_SESSION['user_email']    = $email;
$_SESSION['user_google_id']= $google_id;

// Redirigir a la barbería si había slug pendiente
$slug = $_SESSION['pending_slug'] ?? '';
unset($_SESSION['pending_slug']);

if ($slug) {
    header('Location: ../User/reservas.php?b=' . urlencode($slug));
} else {
    header('Location: ../User/reservas.php');
}
exit;
