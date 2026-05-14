<?php
require_once __DIR__ . '/../../config/auth.php';
checkAuth();

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Control Financiero Inteligente</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <!-- Chart.js -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.min.css">
  <link rel="stylesheet" href="/sis-financiero/assets/css/custom.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <!-- Notifications Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="far fa-bell"></i>
          <span class="badge badge-warning navbar-badge" id="alerts-badge">0</span>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right" id="alerts-dropdown-area">
          <span class="dropdown-item dropdown-header">Cargando alertas...</span>
        </div>
      </li>

      <li class="nav-item">
        <a class="nav-link text-danger" href="/sis-financiero/logout.php" role="button" title="Cerrar sesión">
          <i class="fas fa-sign-out-alt"></i> Salir
        </a>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="/sis-financiero/dashboard.php" class="brand-link bg-primary text-center">
      <span class="brand-text font-weight-bold text-dark">Control<span class="text-white">Financiero</span></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="image">
          <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['name']); ?>&background=random" class="img-circle elevation-2" alt="User Image">
        </div>
        <div class="info">
          <a href="#" class="d-block"><?php echo htmlspecialchars($_SESSION['name']); ?></a>
          <span class="badge badge-success text-xs">En línea</span>
        </div>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column text-sm" data-widget="treeview" role="menu" data-accordion="false">
          
          <li class="nav-item">
            <a href="/sis-financiero/dashboard.php" class="nav-link <?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>Dashboard</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="/sis-financiero/modules/ingresos/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/ingresos/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-arrow-up text-success"></i>
              <p>Mis Ingresos</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="/sis-financiero/modules/gastos/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/gastos/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-arrow-down text-danger"></i>
              <p>Mis Gastos</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="/sis-financiero/modules/categorias/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/categorias/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-tags"></i>
              <p>Categorías</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="/sis-financiero/modules/presupuesto/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/presupuesto/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-wallet"></i>
              <p>Presupuesto Mensual</p>
            </a>
          </li>

          <li class="nav-item">
            <a href="/sis-financiero/modules/reportes/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/reportes/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-chart-pie"></i>
              <p>Reportes Avanzados</p>
            </a>
          </li>

          <li class="nav-header">INTELIGENCIA ARTIFICIAL</li>
          <li class="nav-item">
            <a href="/sis-financiero/modules/ia/chat.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/ia/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-robot"></i>
              <p>Asistente Financiero</p>
            </a>
          </li>

          <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <li class="nav-header">ADMINISTRACIÓN</li>
          <li class="nav-item">
            <a href="/sis-financiero/modules/usuarios/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], '/usuarios/') !== false ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-users"></i>
              <p>Aprobación Usuarios</p>
            </a>
          </li>
          <?php endif; ?>

        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
