<?php
// BarberoPanel/login.php
// Acceso: /BarberoPanel/login.php?b=SLUG_BARBERIA
require_once __DIR__ . '/../db/conexion.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['barbero_logged'])) {
    header('Location: index.php?b=' . urlencode($_SESSION['barbero_slug'])); exit;
}

// Detectar barbería por slug
$slug = trim($_GET['b'] ?? $_POST['slug'] ?? '');
$barberia = null;
$error = '';

if ($slug) {
    $stmt = $conn->prepare("SELECT * FROM barberias WHERE slug = :s AND estado = 'activo'");
    $stmt->execute([':s' => $slug]);
    $barberia = $stmt->fetch();
}

if (!$barberia && $slug) {
    $error = 'Barbería no encontrada o inactiva.';
}

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $barberia) {
    $email = trim($_POST['email']    ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if ($email && $pass) {
        $stmt = $conn->prepare(
            "SELECT * FROM usuarios_admin
             WHERE email = :e AND barberia_id = :bid AND estado = 'activo'"
        );
        $stmt->execute([':e' => $email, ':bid' => $barberia['id']]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password_hash'])) {
            $_SESSION['barbero_logged']  = true;
            $_SESSION['barbero_id']      = $user['id'];
            $_SESSION['barbero_nombre']  = $user['nombre'];
            $_SESSION['barbero_email']   = $user['email'];
            $_SESSION['barbero_rol']     = $user['rol'];
            $_SESSION['barberia_id']     = $barberia['id'];
            $_SESSION['barberia_nombre'] = $barberia['nombre'];
            $_SESSION['barbero_slug']    = $barberia['slug'];
            header('Location: index.php?b=' . urlencode($barberia['slug'])); exit;
        } else {
            $error = 'Credenciales incorrectas.';
        }
    } else {
        $error = 'Completa todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $barberia ? htmlspecialchars($barberia['nombre']) . ' · Panel' : 'Trimly · Panel Barbería'; ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/panel.css">
</head>
<body class="login-body">
<div class="login-wrap">
  <div class="login-card">
    <?php if ($barberia): ?>
      <div class="brand">
        <?php if ($barberia['logo_url']): ?>
          <img src="<?php echo htmlspecialchars($barberia['logo_url']); ?>" alt="Logo" class="brand-logo">
        <?php endif; ?>
        <span class="brand-name"><?php echo htmlspecialchars($barberia['nombre']); ?></span>
        <span class="brand-tag">Panel de Gestión</span>
      </div>
    <?php else: ?>
      <div class="brand">
        <span class="brand-name">Trimly</span>
        <span class="brand-tag">Panel Barbería</span>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!$barberia && !$slug): ?>
      <!-- Si no hay slug, mostrar campo para buscar -->
      <p class="login-hint">Ingresa el identificador de tu barbería para acceder.</p>
      <form method="GET" action="">
        <div class="form-group">
          <label>Identificador de barbería (slug)</label>
          <div class="input-wrap"><i class="fas fa-store"></i>
            <input type="text" name="b" placeholder="mi-barberia" required>
          </div>
        </div>
        <button type="submit" class="btn-login">Continuar <i class="fas fa-arrow-right"></i></button>
      </form>
    <?php elseif ($barberia): ?>
      <form method="POST" action="">
        <input type="hidden" name="slug" value="<?php echo htmlspecialchars($barberia['slug']); ?>">
        <div class="form-group">
          <label>Email</label>
          <div class="input-wrap"><i class="fas fa-envelope"></i>
            <input type="email" name="email" placeholder="tu@correo.com" required>
          </div>
        </div>
        <div class="form-group">
          <label>Contraseña</label>
          <div class="input-wrap"><i class="fas fa-lock"></i>
            <input type="password" name="password" placeholder="••••••••" required>
          </div>
        </div>
        <button type="submit" class="btn-login">Ingresar <i class="fas fa-arrow-right"></i></button>
      </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
