<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$alertas = [];

// 1. Exceso de Presupuesto (Global del Mes)
$currentMonth = date('m');
$currentYear = date('Y');

$stmtPpto = $pdo->prepare("SELECT SUM(monto) as t FROM presupuestos WHERE usuario_id = ? AND mes = ? AND anio = ? AND estado='activo'");
$stmtPpto->execute([$userId, $currentMonth, $currentYear]);
$presupuesto = (float)($stmtPpto->fetch()['t'] ?? 0);

$stmtGast = $pdo->prepare("SELECT SUM(monto) as t FROM gastos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado='activo'");
$stmtGast->execute([$userId, $currentMonth, $currentYear]);
$gasto = (float)($stmtGast->fetch()['t'] ?? 0);

if ($presupuesto > 0) {
    if ($gasto > $presupuesto) {
        $alertas[] = [
            'tipo' => 'danger',
            'icono' => 'fas fa-exclamation-circle text-danger',
            'mensaje' => 'Exceso de Presupuesto (' . number_format($gasto - $presupuesto, 2) . ')'
        ];
    } elseif ($gasto >= ($presupuesto * 0.8)) {
        $alertas[] = [
            'tipo' => 'warning',
            'icono' => 'fas fa-exclamation-triangle text-warning',
            'mensaje' => 'Presupuesto casi agotado'
        ];
    }
}

// 2. Gastos altos en una categoría (Detectar categoría top que exceda el 40% del total de gastos)
if ($gasto > 0) {
    $stmtTopCat = $pdo->prepare("
        SELECT c.nombre, SUM(g.monto) as total
        FROM gastos g
        JOIN subcategorias s ON g.subcategoria_id = s.id
        JOIN categorias c ON s.categoria_id = c.id
        WHERE g.usuario_id = ? AND MONTH(g.fecha) = ? AND YEAR(g.fecha) = ? AND g.estado='activo'
        GROUP BY c.id ORDER BY total DESC LIMIT 1
    ");
    $stmtTopCat->execute([$userId, $currentMonth, $currentYear]);
    $topCat = $stmtTopCat->fetch();
    if ($topCat && $topCat['total'] > ($gasto * 0.4)) {
        $alertas[] = [
            'tipo' => 'warning',
            'icono' => 'fas fa-chart-pie text-warning',
            'mensaje' => "Gasto alto en {$topCat['nombre']} (>40%)"
        ];
    }
}

// 3. Bajo ahorro (Calculado por ingresos vs gastos)
$stmtInc = $pdo->prepare("SELECT SUM(monto) as t FROM ingresos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado='activo'");
$stmtInc->execute([$userId, $currentMonth, $currentYear]);
$ingreso = (float)($stmtInc->fetch()['t'] ?? 0);

if ($ingreso > 0) {
    $ahorro = $ingreso - $gasto;
    if ($ahorro < 0) {
        $alertas[] = [
            'tipo' => 'danger',
            'icono' => 'fas fa-arrow-down text-danger',
            'mensaje' => 'Déficit crítico. Gasto superior a Ingreso.'
        ];
    } elseif ($ahorro < ($ingreso * 0.1)) {
        // Menos del 10% de ahorro
        $alertas[] = [
            'tipo' => 'warning',
            'icono' => 'fas fa-piggy-bank text-warning',
            'mensaje' => 'Ahorro bajísimo (<10%)'
        ];
    } else {
        $alertas[] = [
            'tipo' => 'success',
            'icono' => 'fas fa-piggy-bank text-success',
            'mensaje' => '¡Buen nivel de ahorro!'
        ];
    }
}

// 4. Recomendaciones Generales
if (empty($alertas)) {
    // Si no hay datos, sugerir llenar
    $alertas[] = [
        'tipo' => 'info',
        'icono' => 'fas fa-info-circle text-info',
        'mensaje' => 'Registra tus finanzas para ver alertas.'
    ];
} else {
    // Si tiene éxito
    $hasDanger = false;
    foreach ($alertas as $a) { if($a['tipo'] == 'danger') $hasDanger = true; }
    if (!$hasDanger) {
        $alertas[] = [
            'tipo' => 'success',
            'icono' => 'fas fa-lightbulb text-success',
            'mensaje' => 'Recomendación: Sigue tu plan actual.'
        ];
    }
}

header('Content-Type: application/json');
echo json_encode(['alertas' => $alertas, 'count' => count($alertas)]);
?>
