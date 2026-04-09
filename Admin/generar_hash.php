<?php
// Admin/generar_hash.php
// USO: Accede a este archivo UNA VEZ para crear el superadmin inicial.
// LUEGO ELIMÍNALO por seguridad.

require_once __DIR__ . '/../db/conexion.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']   ?? '');
    $email  = trim($_POST['email']    ?? '');
    $pass   = trim($_POST['password'] ?? '');
    $secret = trim($_POST['secret']   ?? '');

    // Clave de instalación (cámbiala antes de usar)
    if ($secret !== 'TRIMLY_INSTALL_2026') {
        die('❌ Clave de instalación incorrecta.');
    }

    if ($nombre && $email && $pass) {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        try {
            $stmt = $conn->prepare("INSERT INTO admins_super (nombre, email, password_hash) VALUES (:n, :e, :h)");
            $stmt->execute([':n' => $nombre, ':e' => $email, ':h' => $hash]);
            $msg = "✅ Super Admin creado correctamente. <strong>ELIMINA ESTE ARCHIVO AHORA.</strong>";
        } catch (PDOException $e) {
            $msg = "❌ Error: " . $e->getMessage();
        }
    } else {
        $msg = '❌ Completa todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Crear Super Admin</title>
<style>
  body{font-family:sans-serif;max-width:480px;margin:60px auto;background:#0f0f1a;color:#f0f0f5;padding:24px;}
  h2{color:#c8a96e;margin-bottom:24px;}
  input{display:block;width:100%;padding:10px;margin-bottom:12px;background:#1a1a2e;border:1px solid #2a2a45;color:#fff;border-radius:8px;}
  button{background:#c8a96e;color:#0f0f1a;border:none;padding:12px 24px;border-radius:8px;font-weight:700;cursor:pointer;}
  .msg{padding:12px;border-radius:8px;margin-bottom:16px;background:#1e1e35;}
  .warning{color:#e09a3c;font-size:13px;margin-top:12px;}
</style>
</head>
<body>
<h2>✂️ Trimly · Crear Super Admin</h2>
<?php if ($msg): ?><div class="msg"><?php echo $msg; ?></div><?php endif; ?>
<form method="POST">
  <input type="text"     name="nombre"   placeholder="Nombre" required>
  <input type="email"    name="email"    placeholder="Email" required>
  <input type="password" name="password" placeholder="Contraseña" required>
  <input type="text"     name="secret"   placeholder="Clave de instalación" required>
  <button type="submit">Crear Super Admin</button>
</form>
<p class="warning">⚠️ Elimina este archivo después de crear el super admin.</p>
</body>
</html>
