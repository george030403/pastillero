<?php
require_once __DIR__ . '/../config/database.php';
// requireAdmin(); // Descomentar en producción

// --- Lógica de Simulación (Para visualizar sin DB) ---
if (!function_exists('getConnection')) {
    $db = new class {
        public function prepare($sql) { return $this; }
        public function execute($params = []) { return true; }
        public function fetch() { return ['paciente_id'=>1, 'medicamento_id'=>1]; } // Mock para aprobación
        public function fetchAll() { 
            // Datos falsos para visualización
            if (func_num_args() == 0 || strpos(func_get_arg(0), 'compartimentos') !== false) {
                 return [['id'=>1, 'numero'=>1], ['id'=>2, 'numero'=>2], ['id'=>3, 'numero'=>3]];
            }
            return [
                [
                    'id'=>1, 'paciente_nombre'=>'Juan Pérez', 'medicamento_nombre'=>'Paracetamol', 
                    'dosis'=>'500mg', 'fecha_solicitud'=>'2023-10-25 10:00:00', 'estado'=>'pendiente', 'fecha_respuesta'=>null
                ],
                [
                    'id'=>2, 'paciente_nombre'=>'Ana López', 'medicamento_nombre'=>'Ibuprofeno', 
                    'dosis'=>'400mg', 'fecha_solicitud'=>'2023-10-24 09:30:00', 'estado'=>'aprobada', 'fecha_respuesta'=>'2023-10-24 10:00:00'
                ]
            ];
        }
    };
    $solicitudes = $db->fetchAll();
    $compartimentos = $db->fetchAll('compartimentos');
    $estado_filtro = $_GET['estado'] ?? 'todos';
    $toast = null;
} else {
    // --- LÓGICA REAL ---
    $db = getConnection();

    // Procesar acciones
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = intval($_POST['id'] ?? 0);
        
        if ($action === 'aprobar' && $id > 0) {
            $cantidad = intval($_POST['cantidad'] ?? 1);
            $compartimento = intval($_POST['compartimento'] ?? 1);
            $horarios = $_POST['horarios'] ?? '08:00';
            $color = $_POST['color'] ?? '#6366F1';
            $dosis = $_POST['dosis'] ?? '';
            
            // Validar y limpiar horarios
            $horariosArray = array_filter(array_map('trim', explode(',', $horarios)));
            $horariosLimpios = implode(',', $horariosArray);
            
            $stmt = $db->prepare("SELECT * FROM solicitudes WHERE id = ?");
            $stmt->execute([$id]);
            $solicitud = $stmt->fetch();
            
            if ($solicitud) {
                // Insertar asignación
                $stmt = $db->prepare("INSERT INTO asignaciones (paciente_id, medicamento_id, compartimento_id, cantidad, horarios, color, dosis) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $solicitud['paciente_id'], $solicitud['medicamento_id'], $compartimento, 
                    $cantidad, $horariosLimpios, $color, $dosis
                ]);
                
                // Actualizar solicitud
                $stmt = $db->prepare("UPDATE solicitudes SET estado = 'aprobada', fecha_respuesta = NOW() WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Solicitud aprobada con configuración completa'];
            }
        } elseif ($action === 'rechazar' && $id > 0) {
            $stmt = $db->prepare("UPDATE solicitudes SET estado = 'rechazada', fecha_respuesta = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Solicitud rechazada'];
        }
        
        header('Location: /admin/requests.php');
        exit;
    }

    // Filtrar por estado
    $estado_filtro = $_GET['estado'] ?? 'todos';
    $sql = "SELECT s.*, u.nombre as paciente_nombre, m.nombre as medicamento_nombre, m.dosis FROM solicitudes s JOIN usuarios u ON s.paciente_id = u.id JOIN medicamentos m ON s.medicamento_id = m.id";
    if ($estado_filtro !== 'todos') {
        $sql .= " WHERE s.estado = ?";
    }
    $sql .= " ORDER BY s.fecha_solicitud DESC";

    $stmt = $db->prepare($sql);
    if ($estado_filtro !== 'todos') {
        $stmt->execute([$estado_filtro]);
    } else {
        $stmt->execute();
    }
    $solicitudes = $stmt->fetchAll();

    $compartimentos = $db->query("SELECT * FROM compartimentos ORDER BY numero")->fetchAll();

    $toast = $_SESSION['toast'] ?? null;
    unset($_SESSION['toast']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes - Panel Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        /* --- RESET & VARIABLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #6366F1; --primary-hover: #4F46E5;
            --danger: #EF4444; --success: #10B981; --warning: #F59E0B;
            --bg-main: #F1F5F9; --bg-card: #FFFFFF; --bg-sidebar: #1E293B;
            --text-primary: #1E293B; --text-secondary: #64748B; --text-light: #E2E8F0;
            --border: #E2E8F0; --sidebar-width: 260px;
        }
        
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg-main); 
            color: var(--text-primary);
            font-size: 16px;
            line-height: 1.5;
        }
        
        /* --- LAYOUT MOBILE FIRST --- */
        .admin-layout { display: flex; flex-direction: column; min-height: 100vh; }
        
        /* Sidebar (Sticky Header en Móvil) */
        .sidebar { 
            background: var(--bg-sidebar); 
            padding: 1rem; 
            width: 100%;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .sidebar-header h1 { color: white; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; }
        .sidebar-header h1 i { color: var(--primary); font-size: 1.4rem; }

        .sidebar-nav ul { 
            display: flex; list-style: none; overflow-x: auto; gap: 0.5rem; padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch; /* Smooth scroll iOS */
        }
        .sidebar-nav ul::-webkit-scrollbar { height: 3px; }
        .sidebar-nav ul::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }

        .sidebar-nav a { 
            display: flex; align-items: center; gap: 0.5rem; color: var(--text-light); 
            text-decoration: none; padding: 0.5rem 1rem; border-radius: 20px; 
            background: rgba(255,255,255,0.05); white-space: nowrap; font-size: 0.9rem;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: var(--primary); color: white; }
        
        .sidebar-footer { display: none; }

        /* Main Content */
        .main-content { flex: 1; padding: 1rem; width: 100%; }
        
        /* Header & Filters */
        .page-header { margin-bottom: 1.5rem; }
        .page-header h2 { font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem; }
        
        /* Tabs deslizables en móvil */
        .filter-tabs { 
            display: flex; gap: 0.5rem; margin-top: 1rem; 
            overflow-x: auto; padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch;
        }
        .filter-tabs::-webkit-scrollbar { height: 0; width: 0; display: none; } /* Ocultar scrollbar */
        
        .filter-tabs a { 
            padding: 0.5rem 1rem; background: var(--bg-card); border-radius: 20px; 
            text-decoration: none; color: var(--text-secondary); font-weight: 500; font-size: 0.9rem;
            white-space: nowrap; border: 1px solid transparent;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .filter-tabs a.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.4); }

        /* Grid de Solicitudes */
        .requests-grid { 
            display: grid; 
            grid-template-columns: 1fr; /* 1 Columna en móvil */
            gap: 1.5rem; 
        }

        /* Tarjeta de Solicitud */
        .request-card { 
            background: var(--bg-card); border-radius: 16px; padding: 1.25rem; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 4px solid transparent;
        }
        .request-card.pendiente { border-left-color: var(--warning); }
        .request-card.aprobada { border-left-color: var(--success); }
        .request-card.rechazada { border-left-color: var(--danger); }
        
        .request-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; }
        .request-patient { font-weight: 700; font-size: 1.1rem; color: var(--text-primary); }
        .request-date { font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 0.25rem; margin-top: 0.25rem; }
        
        .status-badge { 
            display: inline-block; padding: 0.25rem 0.6rem; border-radius: 6px; 
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase; 
        }
        .status-badge.pendiente { background: #FEF3C7; color: #92400E; }
        .status-badge.aprobada { background: #D1FAE5; color: #065F46; }
        .status-badge.rechazada { background: #FEE2E2; color: #991B1B; }
        
        .request-medicine { 
            background: var(--bg-main); padding: 1rem; border-radius: 12px; margin: 1rem 0; 
        }
        .request-medicine h4 { margin-bottom: 0.25rem; font-size: 1rem; display: flex; align-items: center; gap: 0.5rem; }
        .request-medicine p { font-size: 0.9rem; color: var(--text-secondary); }

        /* Formulario de Aprobación */
        .approval-form { 
            background: #F0FDF4; padding: 1.25rem; border-radius: 12px; 
            margin-top: 1rem; border: 1px solid #BBF7D0;
        }
        .approval-form h5 { 
            margin-bottom: 1rem; color: #166534; font-size: 1rem; 
            display: flex; align-items: center; gap: 0.5rem; 
        }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
        .form-group { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem; }
        .form-group label { font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); }
        
        /* Inputs táctiles */
        .form-group input, .form-group select { 
            padding: 0.75rem; border: 1px solid #CBD5E1; border-radius: 8px; 
            font-size: 1rem; width: 100%; background: white;
            -webkit-appearance: none; /* Reset iOS style */
        }
        .form-group input:focus, .form-group select:focus { outline: 2px solid var(--primary); border-color: transparent; }

        /* Color Picker */
        .color-options { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .color-option { position: relative; }
        .color-option input[type="radio"] { opacity: 0; position: absolute; width: 0; height: 0; }
        .color-circle { 
            width: 36px; height: 36px; border-radius: 50%; display: block; cursor: pointer; 
            border: 2px solid white; box-shadow: 0 0 0 1px #CBD5E1; transition: transform 0.2s;
        }
        .color-option input:checked + .color-circle { 
            transform: scale(1.1); 
            box-shadow: 0 0 0 2px white, 0 0 0 4px var(--primary); 
            z-index: 1;
        }
        
        .form-actions { display: flex; gap: 0.75rem; flex-direction: column; } /* Botones apilados en móvil */
        
        .btn { 
            padding: 0.8rem; border: none; border-radius: 10px; font-weight: 600; 
            cursor: pointer; display: inline-flex; align-items: center; justify-content: center; 
            gap: 0.5rem; font-size: 1rem;
        }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }

        .toast { 
            position: fixed; top: 1rem; right: 1rem; left: 1rem; padding: 1rem; 
            border-radius: 12px; color: white; font-weight: 600; z-index: 10000; 
            display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        }
        .toast.success { background: var(--success); }
        
        .empty-state { text-align: center; padding: 4rem 1rem; color: var(--text-secondary); }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: 1rem; opacity: 0.5; }

        /* --- DESKTOP ENHANCEMENTS (Min Width 600px - Tablets) --- */
        @media (min-width: 600px) {
            .form-actions { flex-direction: row; }
            .btn { flex: 1; }
        }

        /* --- DESKTOP LARGE (Min Width 1024px) --- */
        @media (min-width: 1024px) {
            .admin-layout { flex-direction: row; }
            
            .sidebar { 
                width: var(--sidebar-width); height: 100vh; position: fixed; 
                left: 0; top: 0; display: flex; flex-direction: column; 
                justify-content: space-between; padding: 1.5rem; overflow-y: visible;
            }
            .sidebar-header { margin-bottom: 2rem; display: block; }
            .sidebar-header h1 { font-size: 1.25rem; }
            
            .sidebar-nav ul { flex-direction: column; overflow-x: visible; padding-bottom: 0; }
            .sidebar-nav a { background: transparent; margin-bottom: 0.25rem; width: 100%; font-size: 1rem; }
            
            .sidebar-footer { display: block; margin-top: auto; }
            .btn-logout { 
                display: flex; align-items: center; justify-content: center; gap: 0.5rem; 
                padding: 0.75rem; background: var(--danger); color: white; 
                text-decoration: none; border-radius: 8px; width: 100%;
            }

            .main-content { margin-left: var(--sidebar-width); padding: 2rem 3rem; }
            
            .requests-grid { grid-template-columns: repeat(auto-fill, minmax(450px, 1fr)); }
            
            .page-header { display: flex; justify-content: space-between; align-items: center; flex-direction: row; }
            .filter-tabs { margin-top: 0; overflow-x: visible; }
            .filter-tabs a { padding: 0.5rem 1.25rem; }
            
            .toast { left: auto; width: auto; min-width: 300px; top: 20px; right: 20px; }
        }
    </style>
</head>
<body>
    <?php if ($toast): ?>
    <div class="toast <?= $toast['type'] ?>">
        <i class="ti ti-circle-check" style="font-size: 1.4rem"></i> 
        <span><?= htmlspecialchars($toast['message']) ?></span>
    </div>
    <script>setTimeout(() => document.querySelector('.toast').remove(), 3000);</script>
    <?php endif; ?>
    
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1><i class="ti ti-pill"></i> <span>Pastillero Admin</span></h1>
                <a href="/logout.php" class="ti ti-logout md:hidden" style="color:white; text-decoration:none; font-size: 1.4rem"></a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="/admin/index.php"><i class="ti ti-dashboard"></i> <span>Dashboard</span></a></li>
                    <li><a href="/admin/requests.php" class="active"><i class="ti ti-clipboard-list"></i> <span>Solicitudes</span></a></li>
                    <li><a href="/admin/medicines.php"><i class="ti ti-pill"></i> <span>Medicamentos</span></a></li>
                    <li><a href="/admin/patients.php"><i class="ti ti-users"></i> <span>Pacientes</span></a></li>
                    <li><a href="/admin/assignments.php"><i class="ti ti-package"></i> <span>Asignaciones</span></a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="/logout.php" class="btn-logout"><i class="ti ti-logout"></i> Cerrar Sesión</a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h2><i class="ti ti-clipboard-list"></i> Solicitudes</h2>
                    <p style="color: var(--text-secondary);">Gestionar y aprobar medicación</p>
                </div>
                <div class="filter-tabs">
                    <a href="?estado=todos" class="<?= $estado_filtro === 'todos' ? 'active' : '' ?>">Todas</a>
                    <a href="?estado=pendiente" class="<?= $estado_filtro === 'pendiente' ? 'active' : '' ?>">Pendientes</a>
                    <a href="?estado=aprobada" class="<?= $estado_filtro === 'aprobada' ? 'active' : '' ?>">Aprobadas</a>
                    <a href="?estado=rechazada" class="<?= $estado_filtro === 'rechazada' ? 'active' : '' ?>">Rechazadas</a>
                </div>
            </div>
            
            <div class="requests-grid">
                <?php if (empty($solicitudes)): ?>
                <div class="empty-state">
                    <i class="ti ti-inbox"></i>
                    <div>No hay solicitudes <?= $estado_filtro !== 'todos' ? $estado_filtro . 's' : '' ?></div>
                </div>
                <?php else: ?>
                <?php foreach ($solicitudes as $sol): ?>
                <div class="request-card <?= $sol['estado'] ?>">
                    <div class="request-header">
                        <div>
                            <div class="request-patient"><?= htmlspecialchars($sol['paciente_nombre']) ?></div>
                            <div class="request-date">
                                <i class="ti ti-calendar-event"></i> <?= date('d/m/Y H:i', strtotime($sol['fecha_solicitud'])) ?>
                            </div>
                        </div>
                        <span class="status-badge <?= $sol['estado'] ?>"><?= ucfirst($sol['estado']) ?></span>
                    </div>
                    
                    <div class="request-medicine">
                        <h4><i class="ti ti-pill"></i> <?= htmlspecialchars($sol['medicamento_nombre']) ?></h4>
                        <p>Dosis Solicitada: <strong><?= htmlspecialchars($sol['dosis']) ?></strong></p>
                    </div>
                    
                    <?php if ($sol['estado'] === 'pendiente'): ?>
                    <form method="POST" class="approval-form">
                        <h5><i class="ti ti-settings"></i> Configurar Asignación</h5>
                        <input type="hidden" name="id" value="<?= $sol['id'] ?>">
                        
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom:0">
                                <label>Cantidad</label>
                                <input type="number" name="cantidad" value="10" min="1" max="100">
                            </div>
                            <div class="form-group" style="margin-bottom:0">
                                <label>Dosis (Real)</label>
                                <input type="text" name="dosis" value="<?= htmlspecialchars($sol['dosis']) ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Compartimento del Pastillero</label>
                            <select name="compartimento">
                                <?php foreach ($compartimentos as $comp): ?>
                                <option value="<?= $comp['id'] ?>">Cajón #<?= $comp['numero'] ?> (Disponible)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Identificador Visual (Color)</label>
                            <div class="color-options">
                                <?php 
                                $colors = ['#EF4444', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899'];
                                foreach ($colors as $idx => $c): ?>
                                <label class="color-option">
                                    <input type="radio" name="color" value="<?= $c ?>" <?= $idx===0 ? 'checked' : '' ?>>
                                    <span class="color-circle" style="background: <?= $c ?>;"></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Horarios (Ej: 08:00, 20:00)</label>
                            <input type="text" name="horarios" value="08:00, 14:00, 20:00">
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="action" value="aprobar" class="btn btn-success">
                                <i class="ti ti-check"></i> Aprobar
                            </button>
                            <button type="submit" name="action" value="rechazar" class="btn btn-danger" onclick="return confirm('¿Rechazar solicitud?')">
                                <i class="ti ti-x"></i> Rechazar
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                    <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 1rem; border-top: 1px solid var(--border); padding-top: 0.5rem;">
                        <i class="ti ti-check-double"></i> Procesada el: <?= $sol['fecha_respuesta'] ? date('d/m/Y H:i', strtotime($sol['fecha_respuesta'])) : '-' ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>