<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'list') {
$currentMonth = $_GET['mes'] ?? date('m');
$currentYear = $_GET['anio'] ?? date('Y');
    
    // Obtener los presupuestos de este mes y cruzarlos con gastos
    $stmt = $pdo->prepare("
        SELECT p.id as presupuesto_id, 
               p.monto as limite,
               c.nombre as categoria_nombre,
               c.id as categoria_id,
               c.color_hex,
               (
                 SELECT SUM(g.monto) 
                 FROM gastos g 
                 JOIN subcategorias s ON g.subcategoria_id = s.id 
                 WHERE g.usuario_id = p.usuario_id AND s.categoria_id = c.id
                 AND MONTH(g.fecha) = p.mes AND YEAR(g.fecha) = p.anio AND g.estado = 'activo'
               ) as gasto_actual
        FROM presupuestos p
        JOIN categorias c ON p.categoria_id = c.id
        WHERE p.usuario_id = ? AND p.mes = ? AND p.anio = ? AND p.estado = 'activo'
    ");
    $stmt->execute([$userId, $currentMonth, $currentYear]);
    
    $presupuestos = [];
    foreach($stmt->fetchAll() as $row) {
        $gastado = (float)($row['gasto_actual'] ?? 0);
        $limite = (float)$row['limite'];
        $porcentaje = $limite > 0 ? ($gastado / $limite) * 100 : 0;
        
        $presupuestos[] = [
            'id' => $row['presupuesto_id'],
            'categoria' => $row['categoria_nombre'],
            'color' => $row['color_hex'] ?: '#C9A7FF',
            'gastado' => $gastado,
            'limite' => $limite,
            'porcentaje' => $porcentaje // Caps visuales a 100
        ];
    }
    
// Totales globales
$totalGastado = 0;
$totalLimite = 0;

foreach($presupuestos as $p) {
    $totalGastado += $p['gastado'];
    $totalLimite += $p['limite'];
}

$globalPorcentaje = $totalLimite > 0
    ? ($totalGastado / $totalLimite) * 100
    : 0;

// Respuesta final
echo json_encode([
    'global' => [
        'gastado' => $totalGastado,
        'limite' => $totalLimite,
        'porcentaje' => min($globalPorcentaje, 100)
    ],
    'items' => $presupuestos
]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);

    if (isset($payload['cmd']) && $payload['cmd'] === 'add') {
        $monto = $payload['monto'];
        $catId = $payload['categoria_id'];
        $mes = date('m');
        $anio = date('Y');

        try {
            $stmt = $pdo->prepare("INSERT INTO presupuestos (usuario_id, categoria_id, monto, mes, anio) VALUES (?, ?, ?, ?, ?)
                                   ON DUPLICATE KEY UPDATE monto = ?, estado = 'activo'");
            $stmt->execute([$userId, $catId, $monto, $mes, $anio, $monto]);
            echo json_encode(['success' => true]);
        } catch(Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    if (isset($payload['cmd']) && $payload['cmd'] === 'delete') {
        $stmt = $pdo->prepare("UPDATE presupuestos SET estado = 'inactivo' WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$payload['id'], $userId]);
        echo json_encode(['success' => true]);
        exit;
    }
}
