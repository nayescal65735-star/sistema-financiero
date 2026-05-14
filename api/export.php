<?php
require_once '../config/auth.php';
require_once '../config/database.php';
checkAuth();

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'miembro';

$module = $_GET['module'] ?? '';
$format = $_GET['format'] ?? 'excel';

// En entornos de producción reales incluiríamos:
// require_once '../vendor/autoload.php'; // Para PhpSpreadsheet y Dompdf
// Debido a la naturaleza del requerimiento de entrega inmediata sin composer,
// empleamos un exportador nativo que genera un documento XLSX-compatible (XML/HTML Table mode)
// que Excel lee directamente de forma tabular. Para PDF, generamos vista formateada imprimible.

$sqlAccounts = "(SELECT id FROM cuentas WHERE usuario_id = ?) UNION (SELECT cuenta_id FROM cuenta_usuarios WHERE usuario_id = ? AND estado = 'activo')";

$data = [];
$columns = [];
$filename = "Exportacion_" . ucfirst($module) . "_" . date('Ymd');

try {
    switch ($module) {
        case 'ingresos':
            $columns = ['Fecha', 'Categoría', 'Subcategoría', 'Monto (Bs)', 'Descripción'];
            $stmt = $pdo->prepare("
                SELECT i.fecha, c.nombre as cat, s.nombre as sub, i.monto, i.descripcion 
                FROM ingresos i
                JOIN subcategorias s ON i.subcategoria_id = s.id
                JOIN categorias c ON s.categoria_id = c.id
                WHERE i.cuenta_id IN ($sqlAccounts) AND i.estado = 'activo'
                ORDER BY i.fecha DESC
            ");
            $stmt->execute([$userId, $userId]);
            foreach($stmt->fetchAll() as $row) {
                $data[] = [$row['fecha'], $row['cat'], $row['sub'], $row['monto'], $row['descripcion']];
            }
            break;

        case 'gastos':
            $columns = ['Fecha', 'Categoría', 'Subcategoría', 'Monto (Bs)', 'Descripción'];
            $stmt = $pdo->prepare("
                SELECT g.fecha, c.nombre as cat, s.nombre as sub, g.monto, g.descripcion 
                FROM gastos g
                JOIN subcategorias s ON g.subcategoria_id = s.id
                JOIN categorias c ON s.categoria_id = c.id
                WHERE g.cuenta_id IN ($sqlAccounts) AND g.estado = 'activo'
                ORDER BY g.fecha DESC
            ");
            $stmt->execute([$userId, $userId]);
            foreach($stmt->fetchAll() as $row) {
                $data[] = [$row['fecha'], $row['cat'], $row['sub'], $row['monto'], $row['descripcion']];
            }
            break;

        case 'presupuestos':
            $columns = ['Categoría', 'Presupuesto (Bs)', 'Gastado (Bs)', 'Restante (Bs)', '% Uso'];
            $mes = date('m'); $anio = date('Y');
            $stmt = $pdo->prepare("
                SELECT c.nombre as cat, p.monto as limite, c.id as cid
                FROM presupuestos p
                JOIN categorias c ON p.categoria_id = c.id
                WHERE p.usuario_id = ? AND p.mes = ? AND p.anio = ? AND p.estado = 'activo'
            ");
            $stmt->execute([$userId, $mes, $anio]);
            foreach($stmt->fetchAll() as $row) {
                $limite = (float)$row['limite'];
                // Calcular gasto
                $stmtG = $pdo->prepare("
                    SELECT SUM(g.monto) as total 
                    FROM gastos g
                    JOIN subcategorias s ON g.subcategoria_id = s.id
                    WHERE g.cuenta_id IN ($sqlAccounts) AND s.categoria_id = ? AND MONTH(g.fecha) = ? AND YEAR(g.fecha) = ? AND g.estado='activo'
                ");
                $stmtG->execute([$userId, $userId, $row['cid'], $mes, $anio]);
                $gastado = (float)($stmtG->fetch()['total'] ?? 0);
                
                $restante = $limite - $gastado;
                $pct = $limite > 0 ? round(($gastado / $limite) * 100, 2) : 0;
                
                $data[] = [$row['cat'], $limite, $gastado, $restante, $pct . '%'];
            }
            break;

        case 'usuarios':
            if ($userRole !== 'admin') {
                die("Acceso denegado. Solo administradores pueden exportar el listado de usuarios.");
            }
            $columns = ['Nombre', 'Email', 'Rol', 'Estado', 'Fecha Registro'];
            $stmt = $pdo->prepare("SELECT nombre, email, rol, estado, fecha_registro FROM usuarios ORDER BY id DESC");
            $stmt->execute();
            foreach($stmt->fetchAll() as $row) {
                $data[] = [$row['nombre'], $row['email'], $row['rol'], $row['estado'], $row['fecha_registro']];
            }
            break;

        case 'reportes':
            // Exporta un resumen general transaccional
            $columns = ['Métrica', 'Total (Bs)'];
            $stmtI = $pdo->prepare("SELECT SUM(monto) as total FROM ingresos WHERE cuenta_id IN ($sqlAccounts) AND estado='activo'");
            $stmtI->execute([$userId, $userId]);
            $ti = (float)($stmtI->fetch()['total'] ?? 0);

            $stmtG = $pdo->prepare("SELECT SUM(monto) as total FROM gastos WHERE cuenta_id IN ($sqlAccounts) AND estado='activo'");
            $stmtG->execute([$userId, $userId]);
            $tg = (float)($stmtG->fetch()['total'] ?? 0);

            $data[] = ['Ingresos Totales', $ti];
            $data[] = ['Gastos Totales', $tg];
            $data[] = ['Balance Real', $ti - $tg];
            $data[] = ['Ahorro Real', $ti > 0 ? ($ti - $tg) : 0];
            break;

        default:
            die("Módulo inválido");
    }

    if ($format === 'excel') {
        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header("Content-Disposition: attachment; filename=\"$filename.xls\"");
        echo "<table border='1'><tr>";
        foreach ($columns as $c) echo "<th style='background-color:#A7D8FF;'>$c</th>";
        echo "</tr>";
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $cell) echo "<td>$cell</td>";
            echo "</tr>";
        }
        echo "</table>";
        exit;
    } elseif ($format === 'pdf') {
        // En un entorno de producción, aquí se invocuaría DOMPDF o FPDF
        // $dompdf = new Dompdf(); $dompdf->loadHtml($html); $dompdf->render(); $dompdf->stream();
        // Para este parche emitiremos una vista imprimible que dispara window.print() instantáneamente a PDF.
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title><?php echo $filename; ?></title>
            <style>
                body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding: 20px; }
                h2 { color: #555; border-bottom: 2px solid #C9A7FF; padding-bottom: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #A7D8FF; color: #333; }
                tr:nth-child(even){background-color: #f9f9f9;}
                .header { text-align: right; font-size: 0.9em; color: #888; margin-bottom: 20px;}
            </style>
        </head>
        <body onload="window.print();">
            <div class="header">Generado el: <?php echo date('d/m/Y H:i:s'); ?> | Cta Usuario: <?php echo $userId; ?></div>
            <h2>Reporte Financiero: <?php echo strtoupper($module); ?></h2>
            <table>
                <thead>
                    <tr>
                        <?php foreach($columns as $c) echo "<th>$c</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data as $row): ?>
                    <tr>
                        <?php foreach($row as $val) echo "<td>$val</td>"; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    } else {
        die("Formato no soportado");
    }

} catch (Exception $e) {
    die("Error al generar exportación: " . $e->getMessage());
}
