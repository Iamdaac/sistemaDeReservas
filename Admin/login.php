<?php
// Admin/login.php — Login Super Admin Trimly
require_once __DIR__ . '/../db/conexion.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['superadmin_logged'])) {
    header('Location: index.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if ($email && $pass) {
        $stmt = $conn->prepare("SELECT * FROM admins_super WHERE email = :e");
        $stmt->execute([':e' => $email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($pass, $admin['password_hash'])) {
            $_SESSION['superadmin_logged'] = true;
            $_SESSION['superadmin_id']     = $admin['id'];
            $_SESSION['superadmin_nombre'] = $admin['nombre'];
            $_SESSION['superadmin_email']  = $admin['email'];
            $_SESSION['superadmin_rol']    = 'superadmin';
            header('Location: index.php'); exit;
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
<title>Trimly · Super Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="css/login.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand"><span class="brand-t">Trimly</span> <span class="brand-tag">Super Admin</span></div>
    <?php if ($error): ?>
    <div class="alert-error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Email</label>
        <div class="input-wrap"><i class="fas fa-envelope"></i>
          <input type="email" name="email" placeholder="admin@trimly.com" required>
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
    <div class="login-footer-note">Trimly &nbsp;·&nbsp; Acceso restringido</div>
  </div>
</div>
</body>
</html>