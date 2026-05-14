<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once '../config/auth.php';
require_once '../config/database.php';
if (!isset($pdo)) {

    echo json_encode([
        'success' => false,
        'error' => 'PDO no está definido'
    ]);

    exit;
}

checkAuth();

/*
|--------------------------------------------------------------------------
| CONEXION PDO
|--------------------------------------------------------------------------
| Cambia esta linea segun tu database.php
*/

$userId =
    $_SESSION['usuario_id']
    ?? $_SESSION['user_id']
    ?? null;

if (!$userId) {

    echo json_encode([
        'success' => false,
        'error' => 'Usuario no autenticado'
    ]);

    exit;
}

$action = $_GET['action'] ?? '';

/*
|--------------------------------------------------------------------------
| CUENTA POR DEFECTO
|--------------------------------------------------------------------------
*/
function getDefaultAccount($pdo, $uId)
{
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
        INSERT INTO cuentas (
            usuario_id,
            nombre,
            tipo
        )
        VALUES (
            ?,
            'Principal',
            'personal'
        )
    ");

    $ins->execute([$uId]);

    return $pdo->lastInsertId();
}

/*
|--------------------------------------------------------------------------
| LISTAR GASTOS
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| LISTAR GASTOS
|--------------------------------------------------------------------------
*/
if ($action === 'list') {

    try {

        $start = $_GET['start'] ?? date('Y-m-01');
        $end   = $_GET['end'] ?? date('Y-m-t');
        $catId = $_GET['cat'] ?? '';
        $desc  = trim($_GET['desc'] ?? '');

        $sql = "
            SELECT

                g.id,
                g.fecha,
                g.descripcion,
                g.monto,

                COALESCE(c.nombre, 'Sin categoría')
                    AS categoria_nombre,

                COALESCE(s.nombre, 'Sin subcategoría')
                    AS subcategoria_nombre

            FROM gastos g

            LEFT JOIN subcategorias s
                ON g.subcategoria_id = s.id

            LEFT JOIN categorias c
                ON s.categoria_id = c.id

            WHERE g.estado = 'activo'
        ";

        $params = [];

        /*
        ---------------------------------------------------------
        FILTRO FECHAS
        ---------------------------------------------------------
        */
        if (!empty($start) && !empty($end)) {

            $sql .= "
                AND DATE(g.fecha)
                BETWEEN ? AND ?
            ";

            $params[] = $start;
            $params[] = $end;
        }

        /*
        ---------------------------------------------------------
        FILTRO USUARIO
        ---------------------------------------------------------
        */
        $sql .= "
            AND g.usuario_id = ?
        ";

        $params[] = $userId;

        /*
        ---------------------------------------------------------
        FILTRO CATEGORIA
        ---------------------------------------------------------
        */
        if (!empty($catId)) {

            $sql .= "
                AND c.id = ?
            ";

            $params[] = $catId;
        }

        /*
        ---------------------------------------------------------
        FILTRO DESCRIPCION
        ---------------------------------------------------------
        */
        if (!empty($desc)) {

            $sql .= "
                AND g.descripcion LIKE ?
            ";

            $params[] = "%{$desc}%";
        }

        $sql .= "
            ORDER BY g.fecha DESC
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute($params);

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode($data);

    }
    catch (Exception $e) {

        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| REGISTRAR GASTO
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $payload = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!$payload) {

            echo json_encode([
                'success' => false,
                'error' => 'Datos inválidos'
            ]);

            exit;
        }

        /*
        ---------------------------------------------------------
        AGREGAR
        ---------------------------------------------------------
        */
        if (
            isset($payload['cmd']) &&
            $payload['cmd'] === 'add'
        ) {

            $cuentaId =
                !empty($payload['cuenta_id'])
                ? $payload['cuenta_id']
                : getDefaultAccount($pdo, $userId);

            $monto =
                (float)$payload['monto'];

            $desc =
                strtolower(
                    trim($payload['descripcion'])
                );

            $fecha =
                $payload['fecha'];

            $catAutoId =
                $payload['categoria_id'];

            $subId =
                $payload['subcategoria_id'];

            $ia_msg = null;

            /*
            ---------------------------------------------------------
            IA CATEGORIZACION
            ---------------------------------------------------------
            */
            if ($catAutoId === 'auto') {

                $dic = [

                    'comida' => [
                        'super',
                        'pizza',
                        'restaurante',
                        'almuerzo',
                        'kfc'
                    ],

                    'transporte' => [
                        'uber',
                        'taxi',
                        'bus',
                        'gasolina'
                    ],

                    'salud' => [
                        'farmacia',
                        'hospital',
                        'doctor'
                    ],

                    'ocio' => [
                        'cine',
                        'spotify',
                        'netflix',
                        'bar'
                    ]
                ];

                $predictedType = 'otros';

                foreach ($dic as $k => $arr) {

                    foreach ($arr as $word) {

                        if (
                            strpos($desc, $word) !== false
                        ) {

                            $predictedType = $k;

                            break 2;
                        }
                    }
                }

                $stmtSearch = $pdo->prepare("
                    SELECT

                        s.id,
                        c.id AS cid

                    FROM subcategorias s

                    INNER JOIN categorias c
                        ON s.categoria_id = c.id

                    WHERE
                        c.usuario_id = ?
                        AND c.estado = 'activo'
                        AND (
                            LOWER(c.nombre) LIKE ?
                            OR LOWER(s.nombre) LIKE ?
                        )

                    LIMIT 1
                ");

                $search = "%{$predictedType}%";

                $stmtSearch->execute([
                    $userId,
                    $search,
                    $search
                ]);

                $autoFind =
                    $stmtSearch->fetch(PDO::FETCH_ASSOC);

                if ($autoFind) {

                    $subId =
                        $autoFind['id'];

                    $catAutoId =
                        $autoFind['cid'];

                    $ia_msg =
                        "🤖 IA categorizó automáticamente.";
                }
                else {

                    echo json_encode([
                        'success' => false,
                        'error' =>
                            "No existe una categoría relacionada con '{$predictedType}'."
                    ]);

                    exit;
                }
            }

            /*
            ---------------------------------------------------------
            ALERTA PRESUPUESTO
            ---------------------------------------------------------
            */
            $mes =
                date('m', strtotime($fecha));

            $anio =
                date('Y', strtotime($fecha));

            $stmtEx = $pdo->prepare("
                SELECT
                    SUM(g.monto) AS total

                FROM gastos g

                LEFT JOIN subcategorias s
                    ON g.subcategoria_id = s.id

                WHERE
                    g.usuario_id = ?
                    AND s.categoria_id = ?
                    AND MONTH(g.fecha) = ?
                    AND YEAR(g.fecha) = ?
                    AND g.estado = 'activo'
            ");

            $stmtEx->execute([
                $userId,
                $catAutoId,
                $mes,
                $anio
            ]);

            $sumActual =
                (float)$stmtEx
                ->fetch(PDO::FETCH_ASSOC)['total'];

            $sumProyectada =
                $sumActual + $monto;

            $stmtLim = $pdo->prepare("
                SELECT monto

                FROM presupuestos

                WHERE
                    usuario_id = ?
                    AND categoria_id = ?
                    AND mes = ?
                    AND anio = ?
                    AND estado = 'activo'

                LIMIT 1
            ");

            $stmtLim->execute([
                $userId,
                $catAutoId,
                $mes,
                $anio
            ]);

            $lim =
                $stmtLim->fetch(PDO::FETCH_ASSOC);

            if ($lim) {

                $limitePpto =
                    (float)$lim['monto'];

                if ($sumProyectada > $limitePpto) {

                    $sobreGiro =
                        number_format(
                            $sumProyectada - $limitePpto,
                            2
                        );

                    $ia_msg .=
                        " 🚨 Sobrepasaste el presupuesto por $$sobreGiro.";
                }
            }

            /*
            ---------------------------------------------------------
            INSERTAR GASTO
            ---------------------------------------------------------
            */
            $stmt = $pdo->prepare("
                INSERT INTO gastos (

                    usuario_id,
                    cuenta_id,
                    subcategoria_id,
                    monto,
                    descripcion,
                    fecha,
                    estado

                )
                VALUES (

                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    'activo'

                )
            ");

            $stmt->execute([

                $userId,
                $cuentaId,
                $subId,
                $monto,
                ucfirst($desc),
                $fecha
            ]);

            $res = [
                'success' => true
            ];

            if ($ia_msg) {
                $res['ia_msg'] = $ia_msg;
            }

            echo json_encode($res);

            exit;
        }

        /*
        ---------------------------------------------------------
        ELIMINAR
        ---------------------------------------------------------
        */
        if (
            isset($payload['cmd']) &&
            $payload['cmd'] === 'delete'
        ) {

            echo json_encode([
                'success' => false,
                'error' =>
                    'No se permite eliminar gastos.'
            ]);

            exit;
        }

    } catch (Exception $e) {

        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }

    exit;
}

/*
|--------------------------------------------------------------------------
| ERROR GENERAL
|--------------------------------------------------------------------------
*/
echo json_encode([
    'success' => false,
    'error' => 'Solicitud inválida'
]);