<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit;
}

$action = $_GET['action'] ?? '';

// =========================
// LISTAR USUARIOS
// =========================
if ($action === 'list') {
    $stmt = $pdo->prepare("
        SELECT u.id, u.nombre, u.email, u.estado, r.nombre as rol, u.created_at
        FROM usuarios u 
        JOIN roles r ON u.rol_id = r.id
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();

    echo json_encode($stmt->fetchAll());
    exit;
}

// =========================
// POST ACTIONS
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payload = json_decode(file_get_contents('php://input'), true);
    $cmd = $payload['cmd'] ?? '';
    $id = $payload['id'] ?? 0;

    // =========================
    // APROBAR / RECHAZAR
    // =========================
    if ($cmd === 'approve') {
        $pdo->prepare("UPDATE usuarios SET estado='ACTIVO' WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($cmd === 'reject') {
        $pdo->prepare("UPDATE usuarios SET estado='RECHAZADO' WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        exit;
    }

    // =========================
    // TOGGLE ACTIVO/INACTIVO
    // =========================
    if ($cmd === 'toggle') {

        $stmt = $pdo->prepare("SELECT estado FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        $estado = $stmt->fetchColumn();

        $nuevo = ($estado === 'ACTIVO') ? 'INACTIVO' : 'ACTIVO';

        $pdo->prepare("UPDATE usuarios SET estado=? WHERE id=?")->execute([$nuevo, $id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    // =========================
    // ELIMINAR USUARIO
    // =========================
    if ($cmd === 'delete') {

        if (tieneRegistros($pdo, $id)) {
            echo json_encode(['ok' => false, 'msg' => 'Usuario tiene registros']);
            exit;
        }

        $pdo->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    // =========================
    // CAMBIAR PASSWORD
    // =========================
    if ($cmd === 'password') {

        $pass = password_hash($payload['password'], PASSWORD_DEFAULT);

        $pdo->prepare("UPDATE usuarios SET password=? WHERE id=?")
            ->execute([$pass, $id]);

        echo json_encode(['ok' => true]);
        exit;
    }
}

// =========================
// VALIDAR REGISTROS
// =========================
function tieneRegistros($pdo, $id) {

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ingresos WHERE usuario_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) return true;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gastos WHERE usuario_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) return true;

    return false;
}