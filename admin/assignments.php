<?php
require_once __DIR__ . '/../config/database.php';
// requireAdmin(); // Descomentar en producción

// Simulación de conexión para visualización (mantén tu lógica original)
if (!function_exists('getConnection')) {
    // Datos falsos para demo visual
    $db = new class {
        public function prepare($sql) { return $this; }
        public function execute($params = []) { return true; }
        public function fetchAll() { 
            return [
                [
                    'id' => 1, 'paciente_nombre' => 'Juan Pérez', 'medicamento_nombre' => 'Paracetamol', 
                    'compartimento_numero' => 1, 'compartimento_color' => '#EF4444', 
                    'cantidad' => '1 cada 8h', 'activo' => 1, 'fecha_asignacion' => '2023-10-01'
                ],
                [
                    'id' => 2, 'paciente_nombre' => 'Maria Garcia', 'medicamento_nombre' => 'Ibuprofeno', 
                    'compartimento_numero' => 2, 'compartimento_color' => '#3B82F6', 
                    'cantidad' => '1 diaria', 'activo' => 0, 'fecha_asignacion' => '2023-10-05'
                ]
            ];
        }
        public function query($sql) { return $this; }
    };
    $pacientes = [['id' => 1, 'nombre' => 'Juan Pérez'], ['id' => 2, 'nombre' => 'Maria Garcia']];
    $asignaciones = $db->fetchAll();
    $filtro_paciente = 0;
    $toast = null;
} else {
    // TU LÓGICA REAL SE MANTIENE AQUÍ
    $db = getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("DELETE FROM asignaciones WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Asignación eliminada'];
            }
        } elseif ($action === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("UPDATE asignaciones SET activo = NOT activo WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Estado actualizado'];
            }
        }
        
        header('Location: /admin/assignments.php');
        exit;
    }

    $filtro_paciente = isset($_GET['paciente']) ? intval($_GET['paciente']) : 0;

    $sql = "
        SELECT a.*, u.nombre as paciente_nombre, m.nombre as medicamento_nombre,
               c.numero as compartimento_numero, c.color as compartimento_color
        FROM asignaciones a
        JOIN usuarios u ON a.paciente_id = u.id
        JOIN medicamentos m ON a.medicamento_id = m.id
        JOIN compartimentos c ON a.compartimento_id = c.id
    ";

    if ($filtro_paciente > 0) {
        $sql .= " WHERE a.paciente_id = ?";
    }
    $sql .= " ORDER BY u.nombre, c.numero";

    $stmt = $db->prepare($sql);
    if ($filtro_paciente > 0) {
        $stmt->execute([$filtro_paciente]);
    } else {
        $stmt->execute();
    }
    $asignaciones = $stmt->fetchAll();

    $pacientes = $db->query("SELECT id, nombre FROM usuarios WHERE rol = 'paciente' ORDER BY nombre")->fetchAll();

    $toast = $_SESSION['toast'] ?? null;
    unset($_SESSION['toast']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignaciones - Panel Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        /* --- RESET & VARIABLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #6366F1;
            --primary-hover: #4F46E5;
            --danger: #EF4444;
            --success: #10B981;
            --warning: #F59E0B;
            --bg-main: #F1F5F9;
            --bg-card: #FFFFFF;
            --bg-sidebar: #1E293B;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-light: #E2E8F0;
            --border: #E2E8F0;
            --sidebar-width: 260px;
        }

        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg-main); 
            color: var(--text-primary);
            line-height: 1.5;
            font-size: 16px;
        }

        /* --- MOBILE FIRST LAYOUT --- */
        .admin-layout { display: flex; flex-direction: column; min-height: 100vh; }
        
        /* Sidebar (Mobile Topbar) */
        .sidebar { 
            background: var(--bg-sidebar); 
            padding: 1rem; 
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 0.5rem;
        }
        .sidebar-header h1 { 
            color: white; 
            font-size: 1.1rem; 
            display: flex; 
            align-items: center; 
            gap: 0.5rem; 
        }
        .sidebar-header h1 i { color: var(--primary); font-size: 1.4rem; }

        .sidebar-nav ul { 
            display: flex; 
            list-style: none; 
            overflow-x: auto; 
            gap: 0.5rem; 
            padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch;
        }
        /* Scrollbar styling for horizontal nav */
        .sidebar-nav ul::-webkit-scrollbar { height: 3px; }
        .sidebar-nav ul::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }

        .sidebar-nav a { 
            display: flex; 
            align-items: center; 
            gap: 0.5rem; 
            color: var(--text-light); 
            text-decoration: none; 
            padding: 0.5rem 1rem; 
            border-radius: 20px; 
            background: rgba(255,255,255,0.05);
            white-space: nowrap; 
            font-size: 0.9rem;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: var(--primary); color: white; }
        
        /* Logout en footer solo desktop, en móvil usamos un icono en header si se quiere, o al final del nav */
        .sidebar-footer { display: none; }

        /* Main Content */
        .main-content { flex: 1; padding: 1rem; width: 100%; }

        /* Page Header & Filter */
        .page-header { 
            display: flex; 
            flex-direction: column; 
            gap: 1rem; 
            margin-bottom: 1.5rem; 
        }
        .page-header h2 { font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem; }
        
        .filter-bar { width: 100%; }
        .filter-bar select { 
            width: 100%;
            padding: 0.75rem; 
            border: 2px solid var(--border); 
            border-radius: 12px; 
            font-size: 1rem; 
            background: white;
            cursor: pointer; 
        }

        /* Info Card */
        .info-card { 
            background: linear-gradient(135deg, var(--primary), #8B5CF6); 
            color: white; 
            padding: 1.5rem; 
            border-radius: 16px; 
            margin-bottom: 1.5rem; 
            display: flex; 
            flex-direction: column;
            gap: 1rem; 
            text-align: center;
        }
        .info-card i { font-size: 2.5rem; margin-bottom: 0.5rem; }
        .info-card h3 { font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem; }
        .info-card p { opacity: 0.9; font-size: 0.9rem; line-height: 1.4; }

        /* Table Responsive Wrapper */
        .table-responsive {
            background: var(--bg-card);
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table { width: 100%; border-collapse: collapse; min-width: 800px; /* Forzar scroll en móvil */ }
        
        th { 
            background: #F8FAFC; 
            text-align: left; 
            padding: 1rem; 
            font-weight: 600; 
            color: var(--text-secondary); 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border);
        }
        
        td { 
            padding: 1rem; 
            border-bottom: 1px solid var(--border); 
            vertical-align: middle; 
            font-size: 0.95rem;
        }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #F8FAFC; }

        /* Badges & Elements */
        .compartment-badge { 
            display: inline-flex; 
            align-items: center; 
            gap: 0.5rem; 
            padding: 0.35rem 0.75rem; 
            border-radius: 20px; 
            font-size: 0.85rem; 
            font-weight: 600;
            white-space: nowrap;
        }
        .compartment-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }

        .badge { padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .badge-success { background: #D1FAE5; color: #065F46; }
        .badge-danger { background: #FEE2E2; color: #991B1B; }

        .quantity-info { display: flex; flex-direction: column; }
        .quantity-main { font-weight: 600; }
        
        /* Action Buttons */
        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-sm { 
            padding: 0.5rem; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-size: 1rem; /* Iconos más grandes en móvil */
            display: inline-flex; 
            align-items: center; 
            justify-content: center;
            transition: opacity 0.2s;
            width: 36px; height: 36px;
        }
        .btn-sm:active { transform: scale(0.95); }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-warning { background: var(--warning); color: white; }

        /* States */
        .empty-state { text-align: center; padding: 4rem 2rem; color: var(--text-secondary); }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: 1rem; color: var(--text-light); }

        .toast { 
            position: fixed; top: 1rem; right: 1rem; left: 1rem; 
            padding: 1rem; border-radius: 12px; 
            color: white; font-weight: 600; z-index: 10000; 
            display: flex; align-items: center; gap: 0.75rem; 
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        .toast.success { background: var(--success); }

        /* --- DESKTOP ENHANCEMENTS (>= 1024px) --- */
        @media (min-width: 1024px) {
            .admin-layout { flex-direction: row; }

            .sidebar { 
                width: var(--sidebar-width); 
                height: 100vh; 
                position: fixed; 
                left: 0; 
                top: 0; 
                display: flex; 
                flex-direction: column; 
                justify-content: space-between;
                padding: 1.5rem;
                overflow-y: visible;
            }

            .sidebar-header { margin-bottom: 2rem; display: block; }
            .sidebar-header h1 { font-size: 1.25rem; }

            .sidebar-nav ul { 
                flex-direction: column; 
                overflow-x: visible; 
                padding-bottom: 0;
            }
            .sidebar-nav a { 
                background: transparent; 
                border-radius: 10px; 
                margin-bottom: 0.25rem; 
                width: 100%;
                font-size: 1rem;
            }
            
            .sidebar-footer { 
                display: block; 
                margin-top: auto; 
            }
            .btn-logout { 
                display: flex; align-items: center; justify-content: center; 
                gap: 0.5rem; padding: 0.75rem; background: var(--danger); 
                color: white; text-decoration: none; border-radius: 8px; width: 100%;
            }
            .btn-logout:hover { opacity: 0.9; }

            /* Main Content Desktop */
            .main-content { margin-left: var(--sidebar-width); padding: 2rem 3rem; }
            
            /* Header Desktop */
            .page-header { flex-direction: row; justify-content: space-between; align-items: center; }
            .filter-bar { width: auto; }
            .filter-bar select { width: 250px; padding: 0.5rem 1rem; font-size: 0.9rem; }

            /* Info Card Desktop */
            .info-card { 
                flex-direction: row; 
                text-align: left; 
                align-items: center;
                padding: 2rem;
            }
            .info-card i { font-size: 3rem; margin-bottom: 0; margin-right: 1.5rem; }

            /* Toast Desktop */
            .toast { left: auto; width: auto; min-width: 300px; top: 20px; right: 20px; }
            
            /* Buttons */
            .btn-sm { width: 32px; height: 32px; font-size: 0.9rem; }
        }
    </style>
</head>
<body>
    <?php if ($toast): ?>
    <div class="toast <?= $toast['type'] ?>">
        <i class="ti ti-circle-check" style="font-size: 1.5rem"></i> 
        <span><?= htmlspecialchars($toast['message']) ?></span>
    </div>
    <script>setTimeout(() => document.querySelector('.toast').remove(), 3000);</script>
    <?php endif; ?>
    
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1><i class="ti ti-pill"></i> <span>Pastillero Admin</span></h1>
                <a href="/logout.php" style="color:white; text-decoration:none" class="ti ti-logout md:hidden" title="Salir"></a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="/admin/index.php"><i class="ti ti-dashboard"></i> <span>Dashboard</span></a></li>
                    <li><a href="/admin/requests.php"><i class="ti ti-clipboard-list"></i> <span>Solicitudes</span></a></li>
                    <li><a href="/admin/medicines.php"><i class="ti ti-pill"></i> <span>Medicamentos</span></a></li>
                    <li><a href="/admin/patients.php"><i class="ti ti-users"></i> <span>Pacientes</span></a></li>
                    <li><a href="/admin/assignments.php" class="active"><i class="ti ti-package"></i> <span>Asignaciones</span></a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="/logout.php" class="btn-logout"><i class="ti ti-logout"></i> Cerrar Sesión</a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="info-card">
                <i class="ti ti-package"></i>
                <div>
                    <h3>Asignaciones de Medicamentos</h3>
                    <p>Las asignaciones se crean automáticamente cuando apruebas una solicitud. Aquí puedes controlar qué medicamento va en cada compartimento.</p>
                </div>
            </div>
            
            <div class="page-header">
                <div>
                    <h2><i class="ti ti-list"></i> Todas las Asignaciones</h2>
                    <p style="color: var(--text-secondary); margin-top:0.25rem"><?= count($asignaciones) ?> asignaciones encontradas</p>
                </div>
                <div class="filter-bar">
                    <select onchange="location.href='?paciente=' + this.value">
                        <option value="0">Todos los pacientes</option>
                        <?php foreach ($pacientes as $pac): ?>
                        <option value="<?= $pac['id'] ?>" <?= $filtro_paciente == $pac['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($pac['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="table-responsive">
                <?php if (empty($asignaciones)): ?>
                <div class="empty-state">
                    <i class="ti ti-package-off"></i>
                    <div>No hay asignaciones activas</div>
                    <p style="font-size: 0.85rem; margin-top: 0.5rem;">Prueba a cambiar el filtro o aprobar nuevas solicitudes.</p>
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Medicamento</th>
                            <th>Compartimento</th>
                            <th>Dosis</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($asignaciones as $asig): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600;"><?= htmlspecialchars($asig['paciente_nombre']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($asig['medicamento_nombre']) ?></td>
                            <td>
                                <span class="compartment-badge" style="background: <?= $asig['compartimento_color'] ?>15; color: var(--text-primary)">
                                    <span class="compartment-dot" style="background: <?= $asig['compartimento_color'] ?>;"></span>
                                    Cajón #<?= $asig['compartimento_numero'] ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-weight:500"><?= htmlspecialchars($asig['cantidad']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= $asig['activo'] ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $asig['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($asig['fecha_asignacion'])) ?></td>
                            <td>
                                <div class="action-buttons" style="justify-content: center;">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= $asig['id'] ?>">
                                        <button type="submit" title="<?= $asig['activo'] ? 'Desactivar' : 'Activar' ?>" class="btn-sm <?= $asig['activo'] ? 'btn-warning' : 'btn-success' ?>">
                                            <i class="ti ti-<?= $asig['activo'] ? 'player-pause' : 'player-play' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('¿Eliminar asignación permanentemente?')" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $asig['id'] ?>">
                                        <button type="submit" title="Eliminar" class="btn-sm btn-danger"><i class="ti ti-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>