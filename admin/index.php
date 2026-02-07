<?php
require_once __DIR__ . '/../config/database.php';
// requireAdmin(); // Descomentar en producción

// Simulación de conexión para que el ejemplo funcione visualmente si no hay DB real
// En tu código real, mantén tus funciones originales
if (!function_exists('getConnection')) {
    $stats = ['pacientes' => 120, 'medicamentos' => 45, 'pendientes' => 3, 'asignaciones' => 89];
    $user = ['nombre' => 'Admin Usuario'];
    $ultimas_solicitudes = []; // Array vacío para el ejemplo
} else {
    $db = getConnection();
    $user = getCurrentUser();

    // Estadísticas
    $stats = [];
    $stmt = $db->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'paciente'");
    $stats['pacientes'] = $stmt->fetch()['total'];

    $stmt = $db->query("SELECT COUNT(*) as total FROM medicamentos WHERE disponible = 1");
    $stats['medicamentos'] = $stmt->fetch()['total'];

    $stmt = $db->query("SELECT COUNT(*) as total FROM solicitudes WHERE estado = 'pendiente'");
    $stats['pendientes'] = $stmt->fetch()['total'];

    $stmt = $db->query("SELECT COUNT(*) as total FROM asignaciones WHERE activo = 1");
    $stats['asignaciones'] = $stmt->fetch()['total'];

    $stmt = $db->query("
        SELECT s.*, u.nombre as paciente_nombre, m.nombre as medicamento_nombre, m.dosis
        FROM solicitudes s
        JOIN usuarios u ON s.paciente_id = u.id
        JOIN medicamentos m ON s.medicamento_id = m.id
        ORDER BY s.fecha_solicitud DESC
        LIMIT 5
    ");
    $ultimas_solicitudes = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Pastillero Virtual</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        /* --- RESET & VARIABLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #6366F1;
            --primary-hover: #4F46E5;
            --danger: #EF4444;
            --warning: #F59E0B;
            --success: #10B981;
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
            line-height: 1.6; 
            font-size: 16px; /* Base legible para móvil */
        }

        /* --- ESTILOS BASE (MÓVIL / DEFAULT) --- */
        
        /* Layout principal: Columna por defecto */
        .admin-layout { 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
        }
        
        /* Sidebar en Móvil: Barra superior u horizontal */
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
            margin-bottom: 1rem;
            color: white; 
        }
        
        .sidebar-header h1 { font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; }
        .sidebar-header p { display: none; } /* Ocultar subtítulo en móvil para ahorrar espacio */
        
        /* Navegación Móvil: Scroll Horizontal */
        .sidebar-nav ul { 
            display: flex; 
            list-style: none; 
            overflow-x: auto; 
            gap: 0.5rem; 
            padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch; /* Scroll suave en iOS */
        }

        /* Ocultar barra de scroll fea pero permitir scroll */
        .sidebar-nav ul::-webkit-scrollbar { height: 4px; }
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
            transition: background 0.2s;
        }
        
        .sidebar-nav a.active, .sidebar-nav a:hover { 
            background: var(--primary); 
            color: white; 
        }

        /* El footer del sidebar (logout) en móvil se simplifica o mueve */
        .sidebar-footer { display: none; } /* Opcional: Ocultar perfil en cabecera móvil para limpiar */

        /* Contenido Principal */
        .main-content { 
            flex: 1; 
            padding: 1rem; 
            width: 100%;
        }

        .page-header { margin-bottom: 1.5rem; }
        .page-header h2 { font-size: 1.5rem; color: var(--text-primary); }
        .page-header p { font-size: 0.9rem; color: var(--text-secondary); }

        /* Grids Responsivos */
        .stats-grid { 
            display: grid; 
            grid-template-columns: 1fr; /* 1 columna en móvil */
            gap: 1rem; 
            margin-bottom: 2rem; 
        }
        
        /* En tabletas pequeñas, 2 columnas */
        @media (min-width: 600px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        .stat-card { 
            background: var(--bg-card); 
            border-radius: 12px; 
            padding: 1.25rem; 
            box-shadow: 0 1px 2px rgba(0,0,0,0.05); 
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-card .content { flex: 1; }
        .stat-card .icon { font-size: 2rem; }
        .stat-card .value { font-size: 1.5rem; font-weight: 700; color: var(--text-primary); line-height: 1.2; }
        .stat-card .label { font-size: 0.85rem; color: var(--text-secondary); }

        /* Colores de estado */
        .stat-card.primary .icon { color: var(--primary); }
        .stat-card.success .icon { color: var(--success); }
        .stat-card.warning .icon { color: var(--warning); }
        .stat-card.danger .icon { color: var(--danger); }
        
        /* Cards Generales */
        .card { 
            background: var(--bg-card); 
            border-radius: 12px; 
            padding: 1rem; 
            box-shadow: 0 1px 2px rgba(0,0,0,0.05); 
            margin-bottom: 1.5rem; 
            overflow: hidden; /* Evita desbordamientos */
        }

        .card-header { 
            display: flex; 
            flex-direction: column; 
            gap: 1rem; 
            margin-bottom: 1.25rem; 
            align-items: flex-start;
        }
        
        .card-header h3 { font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; }

        /* Botones */
        .btn { 
            padding: 0.6rem 1rem; 
            border: none; 
            border-radius: 8px; 
            font-weight: 600; 
            cursor: pointer; 
            text-decoration: none; 
            font-size: 0.9rem; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center;
            gap: 0.5rem; 
            width: 100%; /* Botones ancho completo en móvil */
        }
        @media (min-width: 480px) { .btn { width: auto; } }

        .btn-primary { background: var(--primary); color: white; }

        /* Acciones Rápidas */
        .quick-actions { 
            display: grid; 
            grid-template-columns: 1fr; 
            gap: 1rem; 
        }
        @media (min-width: 600px) { .quick-actions { grid-template-columns: repeat(2, 1fr); } }
        
        .action-card { 
            background: var(--bg-main); 
            border-radius: 10px; 
            padding: 1.25rem; 
            text-align: center; 
            text-decoration: none; 
            color: var(--text-primary); 
            border: 2px solid transparent; 
        }
        .action-card:active { background: #e2e8f0; }

        /* Tablas Responsivas */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table { width: 100%; border-collapse: collapse; min-width: 600px; /* Asegura ancho mínimo para que no se aplaste */ }
        .table th, .table td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        .table th { color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; }

        .status-badge { 
            display: inline-block; 
            padding: 0.25rem 0.75rem; 
            border-radius: 20px; 
            font-size: 0.75rem; 
            font-weight: 700; 
        }
        .status-badge.pendiente { background: #FEF3C7; color: #92400E; }
        .status-badge.aprobada { background: #D1FAE5; color: #065F46; }
        .status-badge.rechazada { background: #FEE2E2; color: #991B1B; }

        /* --- DESKTOP ENHANCEMENTS (PANTALLAS GRANDES) --- */
        @media (min-width: 1024px) {
            /* Cambio de dirección del layout a fila */
            .admin-layout { flex-direction: row; }
            
            /* Sidebar fijo a la izquierda */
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
                overflow-y: auto;
            }

            .sidebar-header { margin-bottom: 2rem; display: block; }
            .sidebar-header h1 { font-size: 1.25rem; }
            .sidebar-header p { display: block; font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.25rem; }
            
            /* Navegación vertical */
            .sidebar-nav ul { 
                flex-direction: column; 
                overflow-x: visible; 
                padding-bottom: 0;
            }
            .sidebar-nav a { 
                background: transparent; 
                border-radius: 8px; 
                margin-bottom: 0.25rem; 
                width: 100%;
            }
            
            .sidebar-footer { 
                display: block; 
                margin-top: auto; 
            }
            
            .user-card { 
                background: rgba(255,255,255,0.05); 
                border-radius: 10px; 
                padding: 1rem; 
                color: white; 
                margin-bottom: 1rem;
            }
            .user-card .name { font-weight: 600; font-size: 0.9rem; }
            .user-card .role { font-size: 0.75rem; color: var(--text-secondary); }
            
            .btn-logout { 
                display: flex; 
                align-items: center; 
                justify-content: center; 
                gap: 0.5rem; 
                padding: 0.75rem; 
                background: var(--danger); 
                color: white; 
                text-decoration: none; 
                border-radius: 8px; 
                font-size: 0.9rem; 
                transition: opacity 0.2s;
            }
            .btn-logout:hover { opacity: 0.9; }

            /* Contenido principal con margen izquierdo */
            .main-content { 
                margin-left: var(--sidebar-width); 
                padding: 2rem 3rem; 
            }

            /* Grids Desktop */
            .stats-grid { grid-template-columns: repeat(4, 1fr); }
            .quick-actions { grid-template-columns: repeat(4, 1fr); }
            
            /* Alineación header cards */
            .card-header { flex-direction: row; justify-content: space-between; align-items: center; }
            .btn { width: auto; }
            
            .stat-card { display: block; }
            .stat-card .icon { margin-bottom: 0.5rem; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1><i class="ti ti-pill"></i> <span>Pastillero</span></h1>
                <p>Panel de Control</p>
                <a href="/logout.php" style="color:white; text-decoration:none" class="ti ti-logout md:hidden"></a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="/admin/index.php" class="active"><i class="ti ti-dashboard"></i> <span>Dashboard</span></a></li>
                    <li><a href="/admin/requests.php"><i class="ti ti-clipboard-list"></i> <span>Solicitudes</span></a></li>
                    <li><a href="/admin/medicines.php"><i class="ti ti-pill"></i> <span>Medicamentos</span></a></li>
                    <li><a href="/admin/patients.php"><i class="ti ti-users"></i> <span>Pacientes</span></a></li>
                    <li><a href="/admin/assignments.php"><i class="ti ti-package"></i> <span>Asignaciones</span></a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="name"><?= htmlspecialchars($user['nombre'] ?? 'Usuario') ?></div>
                    <div class="role">Administrador</div>
                </div>
                <a href="/logout.php" class="btn-logout"><i class="ti ti-logout"></i> Cerrar Sesión</a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <h2>Dashboard</h2>
                <p>Bienvenido al panel de administración.</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="icon"><i class="ti ti-users"></i></div>
                    <div class="content">
                        <div class="value"><?= $stats['pacientes'] ?></div>
                        <div class="label">Pacientes</div>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="icon"><i class="ti ti-pill"></i></div>
                    <div class="content">
                        <div class="value"><?= $stats['medicamentos'] ?></div>
                        <div class="label">Medicamentos</div>
                    </div>
                </div>
                <div class="stat-card warning">
                    <div class="icon"><i class="ti ti-clock"></i></div>
                    <div class="content">
                        <div class="value"><?= $stats['pendientes'] ?></div>
                        <div class="label">Pendientes</div>
                    </div>
                </div>
                <div class="stat-card danger">
                    <div class="icon"><i class="ti ti-package"></i></div>
                    <div class="content">
                        <div class="value"><?= $stats['asignaciones'] ?></div>
                        <div class="label">Asignaciones</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="ti ti-bolt"></i> Acciones Rápidas</h3>
                </div>
                <div class="quick-actions">
                    <a href="/admin/requests.php" class="action-card">
                        <div class="icon"><i class="ti ti-clipboard-list"></i></div>
                        <div class="title">Ver Solicitudes</div>
                    </a>
                    <a href="/admin/medicines.php" class="action-card">
                        <div class="icon"><i class="ti ti-plus"></i></div>
                        <div class="title">Add Medicamento</div>
                    </a>
                    <a href="/admin/patients.php" class="action-card">
                        <div class="icon"><i class="ti ti-user-plus"></i></div>
                        <div class="title">Nuevo Paciente</div>
                    </a>
                    <a href="/admin/assignments.php" class="action-card">
                        <div class="icon"><i class="ti ti-package"></i></div>
                        <div class="title">Asignaciones</div>
                    </a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="ti ti-clipboard-list"></i> Últimas Solicitudes</h3>
                    <a href="/admin/requests.php" class="btn btn-primary"><i class="ti ti-eye"></i> Ver todas</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Medicamento</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimas_solicitudes)): ?>
                            <tr><td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 2rem;">No hay solicitudes recientes</td></tr>
                            <?php else: ?>
                            <?php foreach ($ultimas_solicitudes as $sol): ?>
                            <tr>
                                <td><?= htmlspecialchars($sol['paciente_nombre']) ?></td>
                                <td>
                                    <div style="font-weight:600"><?= htmlspecialchars($sol['medicamento_nombre']) ?></div>
                                    <small style="color:var(--text-secondary)"><?= htmlspecialchars($sol['dosis']) ?></small>
                                </td>
                                <td><?= date('d/m H:i', strtotime($sol['fecha_solicitud'])) ?></td>
                                <td><span class="status-badge <?= $sol['estado'] ?>"><?= ucfirst($sol['estado']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>