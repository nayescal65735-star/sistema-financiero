<?php
require_once 'modules/admin/layout_header.php';
require_once 'config/database.php';

$userId = $_SESSION['user_id'];
$currentMonth = date('m');
$currentYear = date('Y');

// Obtener totales
$stmt = $pdo->prepare("SELECT SUM(monto) as total_income FROM ingresos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado = 'activo'");
$stmt->execute([$userId, $currentMonth, $currentYear]);
$incomeRow = $stmt->fetch();
$totalIncome = $incomeRow['total_income'] ?? 0;

$stmt = $pdo->prepare("SELECT SUM(monto) as total_expense FROM gastos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado = 'activo'");
$stmt->execute([$userId, $currentMonth, $currentYear]);
$expenseRow = $stmt->fetch();
$totalExpense = $expenseRow['total_expense'] ?? 0;

$balance = $totalIncome - $totalExpense;

// Obtener Presupuesto del mes
$stmt = $pdo->prepare("SELECT SUM(monto) as budget_amount FROM presupuestos WHERE usuario_id = ? AND mes = ? AND anio = ? AND estado = 'activo'");
$stmt->execute([$userId, $currentMonth, $currentYear]);
$budgetRow = $stmt->fetch();
$totalBudget = $budgetRow['budget_amount'] ?? 0;

$budgetPercentage = 0;
$emotion = '😊'; // Feliz por defecto
$emotionClass = 'text-success';

if ($totalBudget > 0) {
    $budgetPercentage = ($totalExpense / $totalBudget) * 100;
    if ($budgetPercentage > 100) {
        $emotion = '😡'; // Malo (se pasó del presupuesto)
        $emotionClass = 'text-danger';
    } elseif ($budgetPercentage > 80) {
        $emotion = '😐'; // Neutral (cerca del límite)
        $emotionClass = 'text-warning';
    }
} else if ($totalExpense > 0 && $totalIncome > 0 && $totalExpense > $totalIncome) {
    // Si no hay presupuesto, calculamos según ingreso vs gasto
    $emotion = '😡';
    $emotionClass = 'text-danger';
}
?>

<!-- Content Header (Page header) -->
<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">Dashboard principal <span class="emotion-widget <?php echo $emotionClass; ?>" title="Estado financiero de este mes"><?php echo $emotion; ?></span></h1>
      </div>
    </div>
  </div>
</div>
<!-- /.content-header -->

<!-- Main content -->
<section class="content">
  <div class="container-fluid">
    <?php if ($emotion === '😡'): ?>
    <div class="alert alert-danger alert-dismissible">
      <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
      <h5><i class="icon fas fa-ban"></i> ¡Alerta Financiera!</h5>
      Tus gastos (<?php echo number_format($totalExpense, 2); ?>) han excedido tu límite de presupuesto mensual. Reduce tus consumos inmediatamente.
    </div>
    <?php endif; ?>
    <?php if ($emotion === '😊'): ?>
    <div class="alert alert-success alert-dismissible">
      <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
      <h5><i class="icon fas fa-check"></i> ¡Excelente manejo!</h5>
      Tus finanzas están bajo control y tienes un excelente margen de ahorro este mes.
    </div>
    <?php endif; ?>
    <!-- Info boxes -->
    <div class="row">
      <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box border-top border-success">
          <span class="info-box-icon bg-success elevation-1"><i class="fas fa-arrow-up"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Ingresos del Mes</span>
            <span class="info-box-number">$<?php echo number_format($totalIncome, 2); ?></span>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box border-top border-danger">
          <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-arrow-down"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Gastos del Mes</span>
            <span class="info-box-number">$<?php echo number_format($totalExpense, 2); ?></span>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box border-top border-primary">
          <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-balance-scale"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Balance</span>
            <span class="info-box-number">$<?php echo number_format($balance, 2); ?></span>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box border-top border-purple">
          <span class="info-box-icon bg-purple-custom elevation-1"><i class="fas fa-bullseye text-white"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Presupuesto Consumido</span>
            <span class="info-box-number">
              <?php echo number_format($budgetPercentage, 1); ?>%
              <small>de $<?php echo number_format($totalBudget, 2); ?></small>
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
      <!-- Semanal -->
      <div class="col-md-6">
        <div class="card card-outline card-primary">
          <div class="card-header border-0">
            <h3 class="card-title">Tendencia Semanal</h3>
          </div>
          <div class="card-body">
            <canvas id="chartSemanal" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
          </div>
        </div>
      </div>
      <!-- Mensual -->
      <div class="col-md-6">
        <div class="card card-outline card-primary">
          <div class="card-header border-0">
            <h3 class="card-title">Resumen Mensual (X Meses)</h3>
          </div>
          <div class="card-body">
            <canvas id="chartMensual" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
          </div>
        </div>
      </div>
      <!-- Anual -->
      <div class="col-md-6">
        <div class="card card-outline card-primary">
          <div class="card-header border-0">
            <h3 class="card-title">Resumen Anual (X Años)</h3>
          </div>
          <div class="card-body">
            <canvas id="chartAnual" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
          </div>
        </div>
      </div>
      <!-- Categorías -->
      <div class="col-md-6">
        <div class="card card-outline card-primary">
          <div class="card-header border-0">
            <h3 class="card-title">Distribución por Categorías</h3>
          </div>
          <div class="card-body">
            <canvas id="chartCategorias" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
  fetch('/sis-financiero/api/dashboard_data.php')
    .then(response => response.json())
    .then(data => {
      
      const chartOptions = { responsive: true, maintainAspectRatio: false };
      
      // Categorías (Doughnut)
      new Chart(document.getElementById('chartCategorias').getContext('2d'), {
        type: 'doughnut',
        data: {
          labels: data.categorias.labels,
          datasets: [{ data: data.categorias.data, backgroundColor: data.categorias.colors }]
        },
        options: chartOptions
      });

      // Función para generar gráficos de barras
      const renderBarChart = (ctxId, chartData) => {
        new Chart(document.getElementById(ctxId).getContext('2d'), {
          type: 'bar',
          data: {
            labels: chartData.labels,
            datasets: [
              { label: 'Ingresos', backgroundColor: '#A7D8FF', data: chartData.income },
              { label: 'Gastos', backgroundColor: '#C9A7FF', data: chartData.expense }
            ]
          },
          options: Object.assign({}, chartOptions, { scales: { yAxes: [{ ticks: { beginAtZero: true } }] } })
        });
      };

      // Render Semanal, Mensual, Anual
      renderBarChart('chartSemanal', data.semanal);
      renderBarChart('chartMensual', data.mensual);
      renderBarChart('chartAnual', data.anual);
    });
});
</script>

<?php require_once 'modules/admin/layout_footer.php'; ?>
