<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'list') {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT GROUP_CONCAT(nombre SEPARATOR ', ') FROM subcategorias s WHERE s.categoria_id = c.id) as subs
        FROM categorias c 
        WHERE c.usuario_id = ? AND c.estado = 'activo'
        ORDER BY c.tipo, c.nombre
    ");
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($action === 'list_subs') {
    $catId = $_GET['categoria_id'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM subcategorias WHERE categoria_id = ? AND estado = 'activo' ORDER BY nombre");
    $stmt->execute([$catId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!$payload) {
        echo json_encode(['error' => 'Payload inválido']);
        exit;
    }

    if (isset($payload['cmd']) && $payload['cmd'] === 'add') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO categorias (usuario_id, nombre, tipo, color_hex) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $payload['nombre'], $payload['tipo'], $payload['color_hex'] ?? '#A7D8FF']);
            $catId = $pdo->lastInsertId();

            if (!empty($payload['subcategorias'])) {
                $stmtSub = $pdo->prepare("INSERT INTO subcategorias (categoria_id, nombre) VALUES (?, ?)");
                foreach ($payload['subcategorias'] as $sub) {
                    $subName = trim($sub);
                    if ($subName) $stmtSub->execute([$catId, $subName]);
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    if (isset($payload['cmd']) && $payload['cmd'] === 'delete') {
        $stmt = $pdo->prepare("UPDATE categorias SET estado = 'inactivo' WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$payload['id'], $userId]);
        echo json_encode(['success' => true]);
        exit;
    }
}
