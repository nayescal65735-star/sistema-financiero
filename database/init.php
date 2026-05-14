<?php
// /database/init.php
require_once __DIR__ . '/../config/database.php';

try {
    // Verificar si admin@finanzas.com ya existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = 'admin@finanzas.com'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $pdo->beginTransaction();
        
        // 1. Usuarios
        $hashAdmin = password_hash('admin123', PASSWORD_DEFAULT);
        $hashUser = password_hash('user123', PASSWORD_DEFAULT);

        // Admin
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (rol_id, nombre, email, password, estado) VALUES (?, ?, ?, ?, 'activo')");
        $stmtInsert->execute([1, 'Super Admin', 'admin@finanzas.com', $hashAdmin]);
        $adminId = $pdo->lastInsertId();

        // User Test
        $stmtInsert->execute([2, 'Usuario Demo', 'user@finanzas.com', $hashUser]);
        $userId = $pdo->lastInsertId();

        // 2. Cuentas
        $stmtCta = $pdo->prepare("INSERT INTO cuentas (usuario_id, nombre, tipo, estado) VALUES (?, ?, 'personal', 'activo')");
        // Admin Cuenta
        $stmtCta->execute([$adminId, 'Billetera Admin']);
        
        // User Cuenta
        $stmtCta->execute([$userId, 'Efectivo Principal']);
        $cuentaUserId = $pdo->lastInsertId();

        // 3. Categorías & Subcategorías (Solo para Usuario Demo)
        $categorias = [
            'ingreso' => [
                'Sueldo' => [],
                'Trabajo extra' => [],
                'Inversiones' => []
            ],
            'gasto' => [
                'Comida' => ['Restaurante', 'Supermercado', 'Delivery'],
                'Transporte' => ['Taxi', 'Bus', 'Gasolina'],
                'Salud' => ['Farmacia', 'Hospital'],
                'Educación' => ['Cursos', 'Universidad'],
                'Entretenimiento' => ['Cine', 'Ocio']
            ]
        ];

        $catIds = [];
        $subCatIds = [];

        $stmtCat = $pdo->prepare("INSERT INTO categorias (usuario_id, nombre, tipo, color_hex) VALUES (?, ?, ?, '#8BC4F5')");
        $stmtSub = $pdo->prepare("INSERT INTO subcategorias (categoria_id, nombre) VALUES (?, ?)");

        foreach ($categorias as $tipo => $cats) {
            foreach ($cats as $catNombre => $subs) {
                // Insertar Categoría
                $stmtCat->execute([$userId, $catNombre, $tipo]);
                $catId = $pdo->lastInsertId();
                $catIds[$catNombre] = $catId;

                // Insertar Subcategorías hijas
                foreach ($subs as $subNombre) {
                    $stmtSub->execute([$catId, $subNombre]);
                    $subCatIds[$subNombre] = $pdo->lastInsertId();
                }
                
                // Si la categoría no tiene explícitas, inyectamos un 'General' para poder vincular la DB relacional
                if(empty($subs)) {
                    $stmtSub->execute([$catId, "General"]);
                    $subCatIds[$catNombre . '_general'] = $pdo->lastInsertId();
                }
            }
        }

        // 4. Ingresos de Ejemplo (MARZO)
        $stmtIng = $pdo->prepare("INSERT INTO ingresos (usuario_id, cuenta_id, subcategoria_id, monto, descripcion, tipo_frecuencia, fecha) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $subIdSueldo = $subCatIds['Sueldo_general'];
        $stmtIng->execute([$userId, $cuentaUserId, $subIdSueldo, 3000.00, 'Ingreso base mensual', 'fijo', '2026-03-01']);

        $subIdExtra = $subCatIds['Trabajo extra_general'];
        $stmtIng->execute([$userId, $cuentaUserId, $subIdExtra, 500.00, 'Horas extra', 'variable', '2026-03-10']);

        $subIdFreelance = $subCatIds['Inversiones_general']; // Usaremos como "Freelance" internamente
        $stmtIng->execute([$userId, $cuentaUserId, $subIdFreelance, 200.00, 'Diseño Freelance', 'variable', '2026-03-15']);

        $stmtIng->execute([$userId, $cuentaUserId, $subIdSueldo, 800.00, 'Bonificación', 'variable', '2026-03-25']);

        // 5. Gastos de Ejemplo (MARZO y ABRIL)
        $stmtGas = $pdo->prepare("INSERT INTO gastos (usuario_id, cuenta_id, subcategoria_id, monto, descripcion, fecha) VALUES (?, ?, ?, ?, ?, ?)");
        
        // MARZO
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Restaurante'], 200.00, 'Almuerzos Marzo', '2026-03-05']);
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Taxi'], 150.00, 'Taxis al Trabajo', '2026-03-12']);
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Farmacia'], 100.00, 'Suministros de Salud', '2026-03-20']);

        // ABRIL
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Supermercado'], 250.00, 'Compras del mes', '2026-04-02']);
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Gasolina'], 180.00, 'Recarga de Gasolina', '2026-04-08']);
        $stmtGas->execute([$userId, $cuentaUserId, $subCatIds['Ocio'], 120.00, 'Entretenimiento', '2026-04-20']);

        $pdo->commit();
    }
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Fallo la auto-inicialización BD: " . $e->getMessage());
}
