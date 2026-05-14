<?php

require_once '../config/auth.php';
require_once '../config/database.php';

checkAuth();

header('Content-Type: application/json');

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

// ======================================================
// OBTENER CUENTA POR DEFECTO
// ======================================================
function getDefaultAccount($pdo, $uId) {

    $s = $pdo->prepare("
        SELECT id
        FROM cuentas
        WHERE usuario_id = ?
        LIMIT 1
    ");

    $s->execute([$uId]);
    $res = $s->fetch(PDO::FETCH_ASSOC);

    if ($res) {
        return $res['id'];
    }

    $ins = $pdo->prepare("
        INSERT INTO cuentas
        (usuario_id, nombre, tipo, balance, estado)
        VALUES
        (?, 'Principal', 'personal', 0, 'activo')
    ");

    $ins->execute([$uId]);

    return $pdo->lastInsertId();
}

// ======================================================
// LISTAR INGRESOS
// ======================================================
if ($action === 'list') {

    try {

        $start = $_GET['start'] ?? null;
        $end   = $_GET['end'] ?? null;
        $desc  = $_GET['desc'] ?? null;

        $where = " WHERE i.estado = 'activo' ";
        $params = [];

        if ($_SESSION['role'] !== 'admin') {
            $where .= " AND i.usuario_id = ? ";
            $params[] = $userId;
        }

        if ($start && $end) {
            $where .= " AND DATE(i.fecha) BETWEEN ? AND ? ";
            $params[] = $start;
            $params[] = $end;
        }

        if ($desc) {
            $where .= " AND i.descripcion LIKE ? ";
            $params[] = "%$desc%";
        }

        $sql = "

            SELECT
                i.*,
                c.nombre AS cuenta_nombre,
                u.nombre AS usuario_nombre
            FROM ingresos i
            LEFT JOIN cuentas c ON i.cuenta_id = c.id
            LEFT JOIN usuarios u ON i.usuario_id = u.id
            $where
            ORDER BY i.fecha DESC

        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

    } catch (Exception $e) {

        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }

    exit;
}

// ======================================================
// AGREGAR INGRESO
// ======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payload = json_decode(file_get_contents('php://input'), true);

    if (isset($payload['cmd']) && $payload['cmd'] === 'add') {

        try {

            $cuentaId = $payload['cuenta_id'] ?? getDefaultAccount($pdo, $userId);

            $monto = $payload['monto'];
            $desc  = trim($payload['descripcion']);
            $fecha = $payload['fecha'];
            $subId = $payload['subcategoria_id'] ?? null;
            $tipoFrecuencia = $payload['tipo_frecuencia'] ?? 'variable';

            $stmt = $pdo->prepare("

                INSERT INTO ingresos
                (
                    usuario_id,
                    cuenta_id,
                    subcategoria_id,
                    monto,
                    descripcion,
                    fecha,
                    estado,
                    tipo_frecuencia
                )
                VALUES
                (?, ?, ?, ?, ?, ?, 'activo', ?)

            ");

            $stmt->execute([
                $userId,
                $cuentaId,
                $subId,
                $monto,
                $desc,
                $fecha,
                $tipoFrecuencia
            ]);

            echo json_encode([
                'success' => true
            ]);

        } catch (Exception $e) {

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit;
    }

    // ======================================================
    // ELIMINAR INGRESO
    // ======================================================
    if (isset($payload['cmd']) && $payload['cmd'] === 'delete') {

        try {

            if ($_SESSION['role'] !== 'admin') {

                $stmt = $pdo->prepare("
                    UPDATE ingresos
                    SET estado = 'anulado'
                    WHERE id = ?
                    AND usuario_id = ?
                ");

                $stmt->execute([
                    $payload['id'],
                    $userId
                ]);

            } else {

                $stmt = $pdo->prepare("
                    UPDATE ingresos
                    SET estado = 'anulado'
                    WHERE id = ?
                ");

                $stmt->execute([
                    $payload['id']
                ]);
            }

            echo json_encode([
                'success' => true
            ]);

        } catch (Exception $e) {

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        exit;
    }
}