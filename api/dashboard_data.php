<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$response = [
    'categorias' => ['labels' => [], 'data' => [], 'colors' => []],
    'mensual' => ['labels' => [], 'income' => [], 'expense' => []],
    'semanal' => ['labels' => ['Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab', 'Dom'], 'income' => [0,0,0,0,0,0,0], 'expense' => [0,0,0,0,0,0,0]],
    'anual' => ['labels' => [], 'income' => [], 'expense' => []]
];

$currentMonth = date('m');
$currentYear = date('Y');

// 1. CATEGORÍAS (Doughnut)
$stmt = $pdo->prepare("
    SELECT c.nombre as name, c.color_hex, SUM(g.monto) as total
    FROM gastos g
    JOIN subcategorias s ON g.subcategoria_id = s.id
    JOIN categorias c ON s.categoria_id = c.id
    WHERE g.usuario_id = ? AND MONTH(g.fecha) = ? AND YEAR(g.fecha) = ? AND g.estado = 'activo'
    GROUP BY c.id
");
$stmt->execute([$userId, $currentMonth, $currentYear]);
$cats = $stmt->fetchAll();

foreach ($cats as $cat) {
    $response['categorias']['labels'][] = $cat['name'];
    $response['categorias']['data'][] = (float)$cat['total'];
    $response['categorias']['colors'][] = $cat['color_hex'] ?: '#C9A7FF';
}

// 2. MENSUAL (Últimos 6 meses)
for ($i = 5; $i >= 0; $i--) {
    $m = date('m', strtotime("-$i months"));
    $y = date('Y', strtotime("-$i months"));
    $response['mensual']['labels'][] = date('M', strtotime("-$i months"));

    $stmtInc = $pdo->prepare("SELECT SUM(monto) as total FROM ingresos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado = 'activo'");
    $stmtInc->execute([$userId, $m, $y]);
    $response['mensual']['income'][] = (float)($stmtInc->fetch()['total'] ?? 0);

    $stmtExp = $pdo->prepare("SELECT SUM(monto) as total FROM gastos WHERE usuario_id = ? AND MONTH(fecha) = ? AND YEAR(fecha) = ? AND estado = 'activo'");
    $stmtExp->execute([$userId, $m, $y]);
    $response['mensual']['expense'][] = (float)($stmtExp->fetch()['total'] ?? 0);
}

// 3. SEMANAL (Días de la semana actual)
$startOfWeek = date('Y-m-d', strtotime('monday this week'));
for ($i = 0; $i < 7; $i++) {
    $currentDate = date('Y-m-d', strtotime("$startOfWeek +$i days"));
    
    $stmtInc = $pdo->prepare("SELECT SUM(monto) as total FROM ingresos WHERE usuario_id = ? AND fecha = ? AND estado = 'activo'");
    $stmtInc->execute([$userId, $currentDate]);
    $response['semanal']['income'][$i] = (float)($stmtInc->fetch()['total'] ?? 0);

    $stmtExp = $pdo->prepare("SELECT SUM(monto) as total FROM gastos WHERE usuario_id = ? AND fecha = ? AND estado = 'activo'");
    $stmtExp->execute([$userId, $currentDate]);
    $response['semanal']['expense'][$i] = (float)($stmtExp->fetch()['total'] ?? 0);
}

// 4. ANUAL (Últimos 3 años)
for ($i = 2; $i >= 0; $i--) {
    $y = date('Y', strtotime("-$i years"));
    $response['anual']['labels'][] = $y;

    $stmtInc = $pdo->prepare("SELECT SUM(monto) as total FROM ingresos WHERE usuario_id = ? AND YEAR(fecha) = ? AND estado = 'activo'");
    $stmtInc->execute([$userId, $y]);
    $response['anual']['income'][] = (float)($stmtInc->fetch()['total'] ?? 0);

    $stmtExp = $pdo->prepare("SELECT SUM(monto) as total FROM gastos WHERE usuario_id = ? AND YEAR(fecha) = ? AND estado = 'activo'");
    $stmtExp->execute([$userId, $y]);
    $response['anual']['expense'][] = (float)($stmtExp->fetch()['total'] ?? 0);
}

header('Content-Type: application/json');
echo json_encode($response);
?>
