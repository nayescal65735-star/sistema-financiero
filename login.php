<?php
require_once __DIR__ . '/config/init.php';
require_once 'config/database.php';
require_once 'database/init.php'; // Seed automático
require_once 'config/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

   $stmt = $pdo->prepare("
    SELECT u.*, r.nombre as role 
    FROM usuarios u 
    JOIN roles r ON u.rol_id = r.id 
    WHERE u.email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {

    // 🔐 validar estado REAL de tu BD
    if ($user['estado'] !== 'activo') {
        $error = 'Tu cuenta está inactiva.';
    } else {

        // login correcto
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['nombre'];
        $_SESSION['role_id'] = $user['rol_id']; // ADMIN o USUARIO

        header("Location: dashboard.php");
        exit();
    }

} else {
    $error = 'Credenciales incorrectas.';
}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | Control Financiero</title>

  <!-- Google Font: Inter -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <!-- Theme style AdminLTE -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="login-logo animated-title">
  <a href="#"><span class="logo-main">Control</span> Financiero</a>
</div>
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Inicia sesión en tu cuenta</p>

      <?php if($error): ?>
        <div class="alert alert-danger text-sm rounded"><?php echo $error; ?></div>
      <?php endif; ?>

      <form action="login.php" method="post">
        <div class="input-group mb-3">
          <input type="email" name="email" class="form-control" placeholder="Email" required>
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-envelope"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-12">
            <button type="submit" class="btn btn-primary btn-block text-bold">Entrar</button>
          </div>
        </div>
      </form>

      <p class="mb-0 mt-3 text-center">
        <a href="register.php" class="text-center">Registrar nueva membresía</a>
      </p>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>
