<?php
require_once __DIR__ . '/../config/database.php';
// requireAdmin(); // Descomentar en producción

// --- Lógica de Simulación (Para visualizar sin DB) ---
if (!function_exists('getConnection')) {
    $db = new class {
        public function prepare($sql) { return $this; }
        public function execute($params = []) { return true; }
        public function fetch() { return false; } // Mock: Email no existe
        public function fetchAll() { 
            return [
                [
                    'id'=>1, 'nombre'=>'Juan Pérez', 'email'=>'juan@example.com', 'activo'=>1, 
                    'fecha_registro'=>'2023-01-15', 'total_asignaciones'=>3, 'solicitudes_pendientes'=>1
                ],
                [
                    'id'=>2, 'nombre'=>'Maria González', 'email'=>'maria@example.com', 'activo'=>1, 
                    'fecha_registro'=>'2023-03-20', 'total_asignaciones'=>5, 'solicitudes_pendientes'=>0
                ],
                [
                    'id'=>3, 'nombre'=>'Carlos Ruiz', 'email'=>'carlos@example.com', 'activo'=>0, 
                    'fecha_registro'=>'2023-05-10', 'total_asignaciones'=>0, 'solicitudes_pendientes'=>0
                ]
            ];
        }
    };
    $pacientes = $db->fetchAll();
    $toast = null;
} else {
    // --- LÓGICA REAL ---
    $db = getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if ($nombre && $email && $password) {
                $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $_SESSION['toast'] = ['type' => 'error', 'message' => 'El email ya existe'];
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'paciente')");
                    $stmt->execute([$nombre, $email, $hash]);
                    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Paciente registrado'];
                }
            }
        } elseif ($action === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("UPDATE usuarios SET activo = NOT activo WHERE id = ? AND rol = 'paciente'");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Estado actualizado'];
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ? AND rol = 'paciente'");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Paciente eliminado'];
            }
        }
        
        header('Location: /admin/patients.php');
        exit;
    }

    $stmt = $db->query("
        SELECT u.*, 
               (SELECT COUNT(*) FROM asignaciones WHERE paciente_id = u.id AND activo = 1) as total_asignaciones,
               (SELECT COUNT(*) FROM solicitudes WHERE paciente_id = u.id AND estado = 'pendiente') as solicitudes_pendientes
        FROM usuarios u
        WHERE u.rol = 'paciente'
        ORDER BY u.nombre
    ");
    $pacientes = $stmt->fetchAll();

    $toast = $_SESSION['toast'] ?? null;
    unset($_SESSION['toast']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pacientes - Panel Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        /* --- RESET & VARIABLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #6366F1; --primary-hover: #4F46E5;
            --danger: #EF4444; --success: #10B981;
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
        
        /* Sidebar (Sticky Topbar en móvil) */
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
            -webkit-overflow-scrolling: touch;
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

        /* Header */
        .page-header { 
            display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem; 
        }
        .page-header h2 { font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem; }
        
        .btn { 
            padding: 0.8rem 1.5rem; border: none; border-radius: 10px; 
            font-weight: 600; cursor: pointer; text-decoration: none; 
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            width: 100%; /* Full width mobile */
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:active { transform: scale(0.98); }

        /* Grid Pacientes */
        .patients-grid { 
            display: grid; 
            grid-template-columns: 1fr; /* 1 col móvil */
            gap: 1rem; 
        }

        .patient-card { 
            background: var(--bg-card); border-radius: 16px; padding: 1.25rem; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column;
        }
        
        .patient-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; }
        .patient-info { display: flex; gap: 0.75rem; align-items: center; }
        
        .patient-avatar { 
            width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary), #8B5CF6); 
            border-radius: 50%; display: flex; align-items: center; justify-content: center; 
            color: white; font-size: 1.25rem; flex-shrink: 0;
        }
        .patient-name { font-size: 1.05rem; font-weight: 700; line-height: 1.2; color: var(--text-primary); }
        .patient-email { font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.1rem; word-break: break-all; }

        .badge { padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
        .badge-success { background: #D1FAE5; color: #065F46; }
        .badge-danger { background: #FEE2E2; color: #991B1B; }

        .patient-stats { 
            display: flex; gap: 1rem; margin: 0.5rem 0 1rem 0; padding: 1rem 0; 
            border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); 
        }
        .stat { text-align: center; flex: 1; }
        .stat-value { font-size: 1.25rem; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; }

        .patient-meta { font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 0.4rem; margin-bottom: 1rem; }

        .patient-actions { display: flex; gap: 0.5rem; margin-top: auto; }
        .btn-sm { 
            padding: 0.6rem; border-radius: 8px; font-size: 0.9rem; flex: 1; 
            display: flex; align-items: center; justify-content: center; gap: 0.4rem; 
            border: none; cursor: pointer; transition: opacity 0.2s;
        }
        .btn-sm:active { transform: scale(0.96); }
        .btn-danger { background: var(--danger); color: white; }
        .btn-success { background: var(--success); color: white; }
        /* Botón gris suave para acciones secundarias si fuera necesario */
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text-secondary); }

        /* Modal */
        .modal { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 1000; 
            align-items: center; justify-content: center; backdrop-filter: blur(2px);
        }
        .modal.active { display: flex; }
        
        .modal-content { 
            background: white; border-radius: 16px; padding: 1.5rem; 
            width: 95%; max-width: 450px; max-height: 90vh; overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 1.5rem; align-items: center; }
        .modal-header h3 { font-size: 1.25rem; display: flex; align-items: center; gap: 0.5rem; }
        .modal-close { background: none; border: none; font-size: 1.75rem; cursor: pointer; color: var(--text-secondary); line-height: 1; }

        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .form-group input { 
            width: 100%; padding: 0.8rem; border: 2px solid var(--border); 
            border-radius: 10px; font-size: 1rem; background: #fff;
            -webkit-appearance: none;
        }
        .form-group input:focus { outline: none; border-color: var(--primary); }

        .btn-submit { 
            width: 100%; padding: 1rem; background: var(--primary); 
            color: white; border: none; border-radius: 10px; font-weight: 600; 
            cursor: pointer; display: flex; align-items: center; justify-content: center; 
            gap: 0.5rem; font-size: 1rem; margin-top: 0.5rem;
        }

        .toast { 
            position: fixed; top: 1rem; right: 1rem; left: 1rem; padding: 1rem; 
            border-radius: 12px; color: white; font-weight: 600; z-index: 10000; 
            display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        }
        .toast.success { background: var(--success); }
        .toast.error { background: var(--danger); }
        
        .empty-state { text-align: center; padding: 4rem 1rem; color: var(--text-secondary); grid-column: 1 / -1; }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: 1rem; opacity: 0.5; }

        /* --- TABLET (Min Width 600px) --- */
        @media (min-width: 600px) {
            .patients-grid { grid-template-columns: repeat(2, 1fr); }
            .btn { width: auto; }
            .modal-content { padding: 2rem; width: 90%; }
        }

        /* --- DESKTOP (Min Width 1024px) --- */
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
            .patients-grid { grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
            
            .page-header { flex-direction: row; justify-content: space-between; align-items: center; }
            .toast { left: auto; width: auto; min-width: 300px; top: 20px; right: 20px; }
        }

        /* --- WIDE SCREEN --- */
        @media (min-width: 1400px) {
            .patients-grid { grid-template-columns: repeat(4, 1fr); }
        }
    </style>
</head>
<body>
    <?php if ($toast): ?>
    <div class="toast <?= $toast['type'] ?>">
        <i class="ti ti-<?= $toast['type'] === 'success' ? 'circle-check' : 'alert-circle' ?>" style="font-size: 1.4rem"></i> 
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
                    <li><a href="/admin/requests.php"><i class="ti ti-clipboard-list"></i> <span>Solicitudes</span></a></li>
                    <li><a href="/admin/medicines.php"><i class="ti ti-pill"></i> <span>Medicamentos</span></a></li>
                    <li><a href="/admin/patients.php" class="active"><i class="ti ti-users"></i> <span>Pacientes</span></a></li>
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
                    <h2><i class="ti ti-users"></i> Pacientes</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.25rem;">Gestionar pacientes registrados</p>
                </div>
                <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
                    <i class="ti ti-user-plus"></i> Nuevo Paciente
                </button>
            </div>
            
            <div class="patients-grid">
                <?php if (empty($pacientes)): ?>
                <div class="empty-state">
                    <i class="ti ti-users"></i>
                    <div>No hay pacientes registrados</div>
                    <p style="font-size: 0.9rem; margin-top: 0.5rem">Comienza agregando uno nuevo.</p>
                </div>
                <?php else: ?>
                <?php foreach ($pacientes as $pac): ?>
                <div class="patient-card">
                    <div class="patient-header">
                        <div class="patient-info">
                            <div class="patient-avatar">
                                <span><?= strtoupper(substr($pac['nombre'], 0, 1)) ?></span>
                            </div>
                            <div>
                                <div class="patient-name"><?= htmlspecialchars($pac['nombre']) ?></div>
                                <div class="patient-email"><?= htmlspecialchars($pac['email']) ?></div>
                            </div>
                        </div>
                        <span class="badge <?= $pac['activo'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $pac['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </div>
                    
                    <div class="patient-stats">
                        <div class="stat">
                            <div class="stat-value"><?= $pac['total_asignaciones'] ?></div>
                            <div class="stat-label">Medicamentos</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value"><?= $pac['solicitudes_pendientes'] ?></div>
                            <div class="stat-label">Pendientes</div>
                        </div>
                    </div>
                    
                    <div class="patient-meta">
                        <i class="ti ti-calendar"></i> 
                        <span>Registro: <?= date('d/m/Y', strtotime($pac['fecha_registro'])) ?></span>
                    </div>
                    
                    <div class="patient-actions">
                        <form method="POST" style="flex: 1; display:flex;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $pac['id'] ?>">
                            <button type="submit" class="btn-sm <?= $pac['activo'] ? 'btn-danger' : 'btn-success' ?>" style="opacity: <?= $pac['activo'] ? '0.9' : '1' ?>">
                                <i class="ti ti-<?= $pac['activo'] ? 'user-off' : 'user-check' ?>"></i>
                                <?= $pac['activo'] ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('¿Eliminar paciente permanentemente? Esta acción borrará todas sus solicitudes y asignaciones.')" style="flex: 0 0 auto;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $pac['id'] ?>">
                            <button type="submit" class="btn-sm btn-outline" style="border-color: var(--danger); color: var(--danger); width: auto; padding: 0.6rem 1rem;">
                                <i class="ti ti-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="ti ti-user-plus"></i> Nuevo Paciente</h3>
                <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('active')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre" required placeholder="Ej: Juan Pérez" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="juan@ejemplo.com" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres">
                </div>
                <button type="submit" class="btn-submit"><i class="ti ti-check"></i> Registrar Paciente</button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('addModal').addEventListener('click', (e) => {
            if (e.target.id === 'addModal') document.getElementById('addModal').classList.remove('active');
        });
    </script>
</body>
</html>