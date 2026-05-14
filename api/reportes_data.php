<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/auth.php';
require_once '../config/database.php';

checkAuth();

// =========================
// PARAMETROS
// =========================

$rango_fecha = $_GET['periodo'] ?? 'mes_actual';

$categoria_id = $_GET['categoria_id'] ?? '';

$filtro_usuario_id = $_GET['user_id'] ?? '';

$fecha_inicio = $_GET['fecha_inicio'] ?? '';

$fecha_fin = $_GET['fecha_fin'] ?? '';

// =========================
// USUARIO
// =========================

$userIdToFilter = $_SESSION['user_id'];

if (
    $_SESSION['role'] === 'admin'
    && !empty($filtro_usuario_id)
) {
    $userIdToFilter = $filtro_usuario_id;
}

// =========================
// WHERE BASE
// =========================

$whereInc = "usuario_id = :uid AND estado='activo'";

$whereExp = "usuario_id = :uid AND estado='activo'";

$paramsInc = [
    ':uid' => $userIdToFilter
];

$paramsExp = [
    ':uid' => $userIdToFilter
];

// =========================
// FILTROS FECHA
// =========================

if ($rango_fecha === 'diario') {

    $whereInc .= " AND DATE(fecha)=CURDATE()";

    $whereExp .= " AND DATE(fecha)=CURDATE()";
}

elseif ($rango_fecha === 'semana_actual') {

    $whereInc .= "
        AND YEARWEEK(fecha,1)=YEARWEEK(CURDATE(),1)
    ";

    $whereExp .= "
        AND YEARWEEK(fecha,1)=YEARWEEK(CURDATE(),1)
    ";
}

elseif ($rango_fecha === 'mes_actual') {

    $whereInc .= "
        AND MONTH(fecha)=MONTH(CURDATE())
        AND YEAR(fecha)=YEAR(CURDATE())
    ";

    $whereExp .= "
        AND MONTH(fecha)=MONTH(CURDATE())
        AND YEAR(fecha)=YEAR(CURDATE())
    ";
}

elseif ($rango_fecha === 'ano_actual') {

    $whereInc .= "
        AND YEAR(fecha)=YEAR(CURDATE())
    ";

    $whereExp .= "
        AND YEAR(fecha)=YEAR(CURDATE())
    ";
}

elseif ($rango_fecha === 'personalizado') {

    if (
        !empty($fecha_inicio)
        && !empty($fecha_fin)
    ) {

        $whereInc .= "
            AND DATE(fecha)
            BETWEEN :fi AND :ff
        ";

        $whereExp .= "
            AND DATE(fecha)
            BETWEEN :fi AND :ff
        ";

        $paramsInc[':fi'] = $fecha_inicio;
        $paramsInc[':ff'] = $fecha_fin;

        $paramsExp[':fi'] = $fecha_inicio;
        $paramsExp[':ff'] = $fecha_fin;
    }
}

// =========================
// FILTRO CATEGORIA
// =========================

if (!empty($categoria_id)) {

    $whereExp .= "
        AND subcategoria_id IN (
            SELECT id
            FROM subcategorias
            WHERE categoria_id = :cat_id
        )
    ";

    $paramsExp[':cat_id'] = $categoria_id;
}

// =========================
// TOTAL INGRESOS
// =========================

$stmtTotalInc = $pdo->prepare("
    SELECT SUM(monto) as total
    FROM ingresos
    WHERE $whereInc
");

$stmtTotalInc->execute($paramsInc);

$totalIngresos = (float)(
    $stmtTotalInc->fetch()['total'] ?? 0
);

// =========================
// TOTAL GASTOS
// =========================

$stmtTotalExp = $pdo->prepare("
    SELECT SUM(monto) as total
    FROM gastos
    WHERE $whereExp
");

$stmtTotalExp->execute($paramsExp);

$totalGastos = (float)(
    $stmtTotalExp->fetch()['total'] ?? 0
);

// =========================
// KPI
// =========================

$balance = $totalIngresos - $totalGastos;

$balanceStr = number_format(
    $balance,
    2,
    '.',
    ''
);

$ahorroEstimado = (
    $balance > 0
)
? number_format($balance, 2, '.', '')
: '0.00';

$gastosExcesivos = (
    $balance < 0
)
? number_format(abs($balance), 2, '.', '')
: '0.00';

// =========================
// PRESUPUESTOS
// =========================

$stmtPpto = $pdo->prepare("
    SELECT SUM(monto) as total_ppto
    FROM presupuestos
    WHERE usuario_id = :uid
    AND estado='activo'
");

$stmtPpto->execute([
    ':uid' => $userIdToFilter
]);

$totalPresupuesto = (float)(
    $stmtPpto->fetch()['total_ppto'] ?? 0
);

// =========================
// EMOCION
// =========================

$emocion = '😐';

if ($totalPresupuesto > 0) {

    if ($totalGastos > $totalPresupuesto) {

        $emocion = '😡';
    }

    elseif (
        $totalGastos >= ($totalPresupuesto * 0.8)
    ) {

        $emocion = '😐';
    }

    else {

        $emocion = '😊';
    }
}

else {

    if ($totalIngresos > $totalGastos) {

        $emocion = '😊';
    }

    else {

        $emocion = '😡';
    }
}

// =========================
// RESPONSE
// =========================

$response = [

    'kpi' => [

        'ahorro' => $ahorroEstimado,

        'gastos_excesivos' => $gastosExcesivos,

        'balance' => $balanceStr,

        'emocion' => $emocion
    ],

    'resumen' => [

        'ingresos' => number_format(
            $totalIngresos,
            2,
            '.',
            ''
        ),

        'gastos' => number_format(
            $totalGastos,
            2,
            '.',
            ''
        )
    ],

    'graficos' => [

        'top_cats' => [],

        'timeline' => []
    ],

    'insights' => []
];

// =========================
// AGRUPACION GRAFICOS
// =========================

$groupFormat = "%Y-%m-%d";

$limitLabels = 30;

if (
    $rango_fecha === 'ano_actual'
    || $rango_fecha === 'personalizado'
) {

    $groupFormat = "%Y-%m";

    $limitLabels = 12;
}

// =========================
// GASTOS AGRUPADOS
// =========================

$stmtGroupedExp = $pdo->prepare("
    SELECT
        DATE_FORMAT(fecha, '$groupFormat') as tag,
        SUM(monto) as t

    FROM gastos

    WHERE $whereExp

    GROUP BY tag

    ORDER BY tag ASC

    LIMIT $limitLabels
");

$stmtGroupedExp->execute($paramsExp);

$groupedExp = $stmtGroupedExp
    ->fetchAll(PDO::FETCH_KEY_PAIR);

// =========================
// INGRESOS AGRUPADOS
// =========================

$stmtGroupedInc = $pdo->prepare("
    SELECT
        DATE_FORMAT(fecha, '$groupFormat') as tag,
        SUM(monto) as t

    FROM ingresos

    WHERE $whereInc

    GROUP BY tag

    ORDER BY tag ASC

    LIMIT $limitLabels
");

$stmtGroupedInc->execute($paramsInc);

$groupedInc = $stmtGroupedInc
    ->fetchAll(PDO::FETCH_KEY_PAIR);

// =========================
// TIMELINE
// =========================

$allTags = array_unique(
    array_merge(
        array_keys($groupedExp),
        array_keys($groupedInc)
    )
);

sort($allTags);

foreach ($allTags as $tag) {

    $incVal = (float)(
        $groupedInc[$tag] ?? 0
    );

    $expVal = (float)(
        $groupedExp[$tag] ?? 0
    );

    $response['graficos']['timeline'][] = [

        'd' => $tag,

        'ind' => $incVal,

        'outd' => $expVal
    ];
}

// =========================
// TOP CATEGORIAS
// =========================

$wherePie = "g.usuario_id = :uid AND g.estado='activo'";

$paramsPie = [
    ':uid' => $userIdToFilter
];

// FECHAS

if ($rango_fecha === 'diario') {

    $wherePie .= " AND DATE(g.fecha)=CURDATE()";
}

elseif ($rango_fecha === 'semana_actual') {

    $wherePie .= "
        AND YEARWEEK(g.fecha,1)=YEARWEEK(CURDATE(),1)
    ";
}

elseif ($rango_fecha === 'mes_actual') {

    $wherePie .= "
        AND MONTH(g.fecha)=MONTH(CURDATE())
        AND YEAR(g.fecha)=YEAR(CURDATE())
    ";
}

elseif ($rango_fecha === 'ano_actual') {

    $wherePie .= "
        AND YEAR(g.fecha)=YEAR(CURDATE())
    ";
}

elseif ($rango_fecha === 'personalizado') {

    if (
        !empty($fecha_inicio)
        && !empty($fecha_fin)
    ) {

        $wherePie .= "
            AND DATE(g.fecha)
            BETWEEN :fi AND :ff
        ";

        $paramsPie[':fi'] = $fecha_inicio;
        $paramsPie[':ff'] = $fecha_fin;
    }
}

// CATEGORIA

if (!empty($categoria_id)) {

    $wherePie .= "
        AND s.categoria_id = :cat_id
    ";

    $paramsPie[':cat_id'] = $categoria_id;
}

$stmtPie = $pdo->prepare("

    SELECT
        c.nombre,
        c.color_hex,
        SUM(g.monto) as t

    FROM gastos g

    JOIN subcategorias s
        ON g.subcategoria_id = s.id

    JOIN categorias c
        ON s.categoria_id = c.id

    WHERE $wherePie

    GROUP BY c.id

    ORDER BY t DESC
");

$stmtPie->execute($paramsPie);

foreach ($stmtPie->fetchAll() as $row) {

    $response['graficos']['top_cats'][] = [

        'nombre' => $row['nombre'],

        'total' => (float)$row['t'],

        'color_hex' => !empty($row['color_hex'])
            ? $row['color_hex']
            : '#C9A7FF'
    ];
}

// =========================
// INSIGHTS
// =========================

if ($totalIngresos > $totalGastos) {

    $response['insights'][] = [

        'msg' => 'Excelente ahorro en este período.',

        'icon' => 'fas fa-check-circle',

        'color' => 'text-success'
    ];
}

if ($totalGastos > $totalIngresos) {

    $response['insights'][] = [

        'msg' => 'Tus gastos superan tus ingresos.',

        'icon' => 'fas fa-exclamation-triangle',

        'color' => 'text-danger'
    ];
}

if (
    $totalIngresos == 0
    && $totalGastos == 0
) {

    $response['insights'][] = [

        'msg' => 'No existen movimientos en el período.',

        'icon' => 'fas fa-info-circle',

        'color' => 'text-primary'
    ];
}

// =========================
// OUTPUT
// =========================

header('Content-Type: application/json');

echo json_encode($response);

?>