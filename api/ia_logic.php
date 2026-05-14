<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

/* =========================
   NORMALIZADOR
========================= */
function normalize($text) {
    $text = strtolower(trim($text));
    $text = str_replace(
        ['á','é','í','ó','ú','ñ'],
        ['a','e','i','o','u','n'],
        $text
    );
    return $text;
}

/* =========================
   CLASIFICADOR IA
========================= */
if ($action === 'classify') {

    $word = normalize($_GET['word'] ?? '');

    if ($word === '') {
        echo json_encode(['response' => "⚠️ Escribe algo para clasificar"]);
        exit;
    }

    $ingresos = [
        'salario','sueldo','venta','bono','freelance','comision','ingreso',
        'pago','cobro','trabajo','ganancia'
    ];

    $gastos_mascotas = [
        'perro','gato','mascota','veterinario','croquetas','alimento','vacuna','animal','dog','cat'
    ];

    $gastos_comida = [
        'pizza','hamburguesa','restaurante','comida','almuerzo','desayuno','cena','mcdonalds','kfc'
    ];

    $gastos_transporte = [
        'uber','taxi','bus','metro','gasolina','combustible','pasaje','viaje'
    ];

    $gastos_hogar = [
        'luz','agua','internet','alquiler','renta','cable','gas'
    ];

    $gastos_salud = [
        'doctor','medicina','hospital','farmacia','dentista'
    ];

    $gastos_entretenimiento = [
        'netflix','spotify','cine','juego','bar','fiesta','concierto'
    ];

    $detect = function($word, $list) {
        foreach ($list as $w) {
            if (strpos($word, $w) !== false) return true;
        }
        return false;
    };

    // 🔥 PRIORIDAD 1: MASCOTAS (SIEMPRE GASTO)
    if ($detect($word, $gastos_mascotas)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (MASCOTAS 🐶🐱)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 💰 INGRESOS
    if ($detect($word, $ingresos)) {
        echo json_encode([
            'response' => "💰 Clasificación: <b>INGRESO</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 🍔 COMIDA
    if ($detect($word, $gastos_comida)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (COMIDA)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 🚕 TRANSPORTE
    if ($detect($word, $gastos_transporte)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (TRANSPORTE)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 🏠 HOGAR
    if ($detect($word, $gastos_hogar)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (HOGAR)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 🏥 SALUD
    if ($detect($word, $gastos_salud)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (SALUD)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    // 🎮 ENTRETENIMIENTO
    if ($detect($word, $gastos_entretenimiento)) {
        echo json_encode([
            'response' => "💸 Clasificación: <b>GASTO (ENTRETENIMIENTO)</b><br>🔎 Entrada: $word"
        ]);
        exit;
    }

    echo json_encode([
        'response' => "❓ Clasificación: <b>NO IDENTIFICADO</b><br>🔎 Entrada: $word"
    ]);
    exit;
}

/* =========================
   RECOMENDACIONES
========================= */
if ($action === 'recommendations') {

    $stmt = $pdo->prepare("
        SELECT c.nombre, SUM(g.monto) total
        FROM gastos g
        JOIN subcategorias s ON g.subcategoria_id = s.id
        JOIN categorias c ON s.categoria_id = c.id
        WHERE g.usuario_id = ?
        AND g.estado='activo'
        AND g.fecha >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
        GROUP BY c.id
        ORDER BY total DESC
        LIMIT 3
    ");

    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $recs = [];

    foreach ($rows as $r) {
        if ($r['nombre']) {
            $recs[] = "😡 Estás gastando mucho en <b>{$r['nombre']}</b> ($" . number_format($r['total'],2) . ")";
        }
    }

    if (!$recs) {
        $recs[] = "😊 No hay gastos críticos este mes.";
    }

    echo json_encode($recs);
    exit;
}

/* =========================
   CHAT IA
========================= */
if ($action === 'chat') {
    

    $data = json_decode(file_get_contents("php://input"), true);
    $msg = normalize($data['message'] ?? '');

    if ($msg === '') {
        echo json_encode(['response' => 'Escribe un mensaje.']);
        exit;
    }

    $respuesta = "🤖 No entendí tu mensaje.";

    // 💸 GASTOS
    if (strpos($msg, 'gasto') !== false) {

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(monto),0) total
            FROM gastos
            WHERE usuario_id=?
            AND MONTH(fecha)=MONTH(CURRENT_DATE())
            AND estado='activo'
        ");
        $stmt->execute([$userId]);
        $t = $stmt->fetch()['total'];

        $respuesta = "💸 Has gastado <b>$" . number_format($t,2) . "</b> este mes.";
    }

    // 💰 INGRESOS MENSUAL
    elseif (strpos($msg, 'ingreso') !== false && strpos($msg, 'anual') === false) {

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(monto),0) total
            FROM ingresos
            WHERE usuario_id=?
            AND MONTH(fecha)=MONTH(CURRENT_DATE())
            AND estado='activo'
        ");
        $stmt->execute([$userId]);
        $t = $stmt->fetch()['total'];

        $respuesta = "💰 Tus ingresos este mes son <b>$" . number_format($t,2) . "</b>.";
    }

    // 📅 INGRESO ANUAL (CORREGIDO)
    elseif (strpos($msg, 'ingreso') !== false && strpos($msg, 'anual') !== false) {

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(monto),0) total
            FROM ingresos
            WHERE usuario_id=?
            AND YEAR(fecha)=YEAR(CURRENT_DATE())
            AND estado='activo'
        ");
        $stmt->execute([$userId]);
        $t = $stmt->fetch()['total'];

        $respuesta = "📅 Tus ingresos este año son <b>$" . number_format($t,2) . "</b>.";
    }

    // 🏦 PRESUPUESTO
    elseif (strpos($msg, 'presupuesto') !== false) {

        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(monto),0) total
            FROM presupuestos
            WHERE usuario_id=?
            AND mes=MONTH(CURRENT_DATE())
            AND anio=YEAR(CURRENT_DATE())
        ");
        $stmt->execute([$userId]);
        $t = $stmt->fetch()['total'];

        $respuesta = $t > 0
            ? "🏦 Presupuesto: <b>$" . number_format($t,2) . "</b>"
            : "⚠️ No tienes presupuesto este mes.";
    }

    // 📈 AHORRO
    elseif (strpos($msg, 'ahorro') !== false) {

        $stmt = $pdo->prepare("
            SELECT
            COALESCE((SELECT SUM(monto) FROM ingresos WHERE usuario_id=? AND MONTH(fecha)=MONTH(CURRENT_DATE())),0) inc,
            COALESCE((SELECT SUM(monto) FROM gastos WHERE usuario_id=? AND MONTH(fecha)=MONTH(CURRENT_DATE())),0) exp
        ");
        $stmt->execute([$userId, $userId]);
        $b = $stmt->fetch();

        $ahorro = $b['inc'] - $b['exp'];

        $respuesta = $ahorro >= 0
            ? "📈 Ahorro: <b>$" . number_format($ahorro,2) . "</b>"
            : "📉 Déficit: <b>$" . number_format(abs($ahorro),2) . "</b>";
    }

    // 👋 SALUDO
    elseif (strpos($msg, 'hola') !== false) {
        $respuesta = "👋 Hola, soy tu asistente financiero.";
    }

    echo json_encode(['response' => $respuesta]);
    exit;
}

echo json_encode(['error' => 'Invalid action']);