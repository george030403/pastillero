<?php
require_once __DIR__ . '/../config/database.php';
// requireAdmin(); // Descomentar en producción

// Bloque de simulación para visualizar sin DB real (Misma lógica que archivos anteriores)
if (!function_exists('getConnection')) {
    $db = new class {
        public function prepare($sql) { return $this; }
        public function execute($params = []) { return true; }
        public function query($sql) { return $this; }
        public function fetchAll() { 
            // Datos falsos si es consulta de medicamentos
            if (func_num_args() == 0 || strpos(func_get_arg(0), 'medicamentos') !== false) {
                return [
                    ['id'=>1, 'nombre'=>'Paracetamol', 'dosis'=>'500mg', 'categoria_nombre'=>'Analgésico', 'disponible'=>1, 'descripcion'=>'Para el dolor de cabeza'],
                    ['id'=>2, 'nombre'=>'Ibuprofeno', 'dosis'=>'400mg', 'categoria_nombre'=>'Antiinflamatorio', 'disponible'=>1, 'descripcion'=>'Dolor muscular'],
                    ['id'=>3, 'nombre'=>'Loratadina', 'dosis'=>'10mg', 'categoria_nombre'=>'Antihistamínico', 'disponible'=>0, 'descripcion'=>'Alergias estacionales']
                ];
            }
            // Datos falsos si es consulta de categorías
            return [['id'=>1, 'nombre'=>'Analgésico'], ['id'=>2, 'nombre'=>'Antiinflamatorio']];
        }
    };
    $medicamentos = $db->fetchAll('medicamentos');
    $categorias = $db->fetchAll('categorias');
    $toast = null;
} else {
    // --- LÓGICA REAL ---
    $db = getConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $nombre = trim($_POST['nombre'] ?? '');
            $dosis = trim($_POST['dosis'] ?? '');
            $categoria = intval($_POST['categoria'] ?? 1);
            $descripcion = trim($_POST['descripcion'] ?? '');
            
            if ($nombre && $dosis) {
                $stmt = $db->prepare("INSERT INTO medicamentos (nombre, dosis, categoria_id, descripcion) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nombre, $dosis, $categoria, $descripcion]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Medicamento agregado'];
            }
        } elseif ($action === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("UPDATE medicamentos SET disponible = NOT disponible WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Estado actualizado'];
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $db->prepare("DELETE FROM medicamentos WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Medicamento eliminado'];
            }
        }
        
        header('Location: /admin/medicines.php');
        exit;
    }

    $medicamentos = $db->query("SELECT m.*, c.nombre as categoria_nombre FROM medicamentos m LEFT JOIN categorias c ON m.categoria_id = c.id ORDER BY m.nombre")->fetchAll();
    $categorias = $db->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();

    $toast = $_SESSION['toast'] ?? null;
    unset($_SESSION['toast']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicamentos - Panel Admin</title>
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
        
        .sidebar-footer { display: none; } /* Solo desktop */

        /* Main Content */
        .main-content { flex: 1; padding: 1rem; width: 100%; }

        /* Header & Actions */
        .page-header { 
            display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem; 
        }
        .page-header h2 { font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem; }
        
        .btn { 
            padding: 0.75rem 1.5rem; border: none; border-radius: 10px; 
            font-weight: 600; cursor: pointer; text-decoration: none; 
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            width: 100%; /* Botón full width en móvil */
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:active { transform: scale(0.98); }

        /* Grid de Medicamentos */
        .medicines-grid { 
            display: grid; 
            grid-template-columns: 1fr; /* 1 col móvil */
            gap: 1rem; 
        }

        .medicine-card { 
            background: var(--bg-card); border-radius: 16px; padding: 1.25rem; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column; 
            height: 100%;
        }
        
        .medicine-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem; }
        .medicine-info { flex: 1; padding-right: 0.5rem; }
        .medicine-name { font-size: 1.1rem; font-weight: 700; color: var(--text-primary); line-height: 1.2; }
        .medicine-dosis { font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.1rem; }
        
        .medicine-category { 
            display: inline-block; padding: 0.2rem 0.6rem; 
            background: var(--bg-main); border-radius: 6px; 
            font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.5rem; font-weight: 600;
        }

        .badge { padding: 0.25rem 0.6rem; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
        .badge-success { background: #D1FAE5; color: #065F46; }
        .badge-danger { background: #FEE2E2; color: #991B1B; }

        .medicine-desc { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem; flex: 1; }

        .medicine-actions { 
            display: flex; gap: 0.5rem; padding-top: 1rem; 
            border-top: 1px solid var(--border); margin-top: auto; 
        }
        
        .btn-sm { 
            padding: 0.6rem; border-radius: 8px; font-size: 0.9rem; flex: 1; 
            display: flex; align-items: center; justify-content: center; gap: 0.5rem; 
            border: none; cursor: pointer; transition: opacity 0.2s;
        }
        .btn-sm:active { transform: scale(0.96); }
        .btn-success { background: var(--success); color: white; }
        .btn-warning { background: var(--warning); color: white; }
        .btn-danger { background: var(--danger); color: white; }

        /* Modal */
        .modal { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5); z-index: 1000; 
            align-items: center; justify-content: center; backdrop-filter: blur(2px);
        }
        .modal.active { display: flex; }
        
        .modal-content { 
            background: white; border-radius: 16px; padding: 1.5rem; 
            width: 95%; /* Ancho completo en móvil */
            max-width: 500px; max-height: 90vh; overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 1.5rem; align-items: center; }
        .modal-header h3 { font-size: 1.25rem; display: flex; align-items: center; gap: 0.5rem; }
        .modal-close { background: none; border: none; font-size: 1.75rem; cursor: pointer; color: var(--text-secondary); line-height: 1; }

        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; padding: 0.8rem; border: 2px solid var(--border); 
            border-radius: 10px; font-size: 1rem; background: #fff;
            -webkit-appearance: none; /* Reset para iOS */
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--primary); }
        
        .btn-submit { 
            width: 100%; padding: 1rem; background: var(--primary); 
            color: white; border: none; border-radius: 10px; 
            font-weight: 600; cursor: pointer; margin-top: 0.5rem;
            display: flex; align-items: center; justify-content: center; gap: 0.5rem;
            font-size: 1rem;
        }

        .toast { 
            position: fixed; top: 1rem; right: 1rem; left: 1rem; padding: 1rem; 
            border-radius: 12px; color: white; font-weight: 600; z-index: 10000; 
            display: flex; align-items: center; gap: 0.75rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        }
        .toast.success { background: var(--success); }

        /* --- DESKTOP (Min Width 600px - Tablets) --- */
        @media (min-width: 600px) {
            .medicines-grid { grid-template-columns: repeat(2, 1fr); }
            .btn { width: auto; }
            .modal-content { padding: 2rem; width: 90%; }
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
            .medicines-grid { grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
            
            .page-header { flex-direction: row; justify-content: space-between; align-items: center; }
            .toast { left: auto; width: auto; min-width: 300px; top: 20px; right: 20px; }
        }

        /* --- WIDE SCREENS (Min Width 1400px) --- */
        @media (min-width: 1400px) {
            .medicines-grid { grid-template-columns: repeat(4, 1fr); }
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
                <a href="/logout.php" class="ti ti-logout md:hidden" style="color:white; text-decoration:none; font-size:1.4rem" title="Salir"></a>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="/admin/index.php"><i class="ti ti-dashboard"></i> <span>Dashboard</span></a></li>
                    <li><a href="/admin/requests.php"><i class="ti ti-clipboard-list"></i> <span>Solicitudes</span></a></li>
                    <li><a href="/admin/medicines.php" class="active"><i class="ti ti-pill"></i> <span>Medicamentos</span></a></li>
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
                    <h2><i class="ti ti-pill"></i> Medicamentos</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.25rem;">Gestionar catálogo de medicamentos</p>
                </div>
                <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
                    <i class="ti ti-plus"></i> Nuevo Medicamento
                </button>
            </div>
            
            <div class="medicines-grid">
                <?php foreach ($medicamentos as $med): ?>
                <div class="medicine-card">
                    <div class="medicine-header">
                        <div class="medicine-info">
                            <div class="medicine-name"><?= htmlspecialchars($med['nombre']) ?></div>
                            <div class="medicine-dosis"><?= htmlspecialchars($med['dosis']) ?></div>
                            <div class="medicine-category"><?= htmlspecialchars($med['categoria_nombre'] ?? 'Sin categoría') ?></div>
                        </div>
                        <span class="badge <?= $med['disponible'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $med['disponible'] ? 'Disponible' : 'No disponible' ?>
                        </span>
                    </div>
                    
                    <?php if ($med['descripcion']): ?>
                    <p class="medicine-desc"><?= htmlspecialchars($med['descripcion']) ?></p>
                    <?php else: ?>
                    <div style="flex:1"></div> <?php endif; ?>

                    <div class="medicine-actions">
                        <form method="POST" style="flex: 1; display: flex;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $med['id'] ?>">
                            <button type="submit" class="btn-sm <?= $med['disponible'] ? 'btn-warning' : 'btn-success' ?>">
                                <i class="ti ti-<?= $med['disponible'] ? 'eye-off' : 'eye' ?>"></i>
                                <?= $med['disponible'] ? 'Ocultar' : 'Mostrar' ?>
                            </button>
                        </form>
                        <form method="POST" onsubmit="return confirm('¿Eliminar medicamento?')" style="flex: 0 0 auto;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $med['id'] ?>">
                            <button type="submit" class="btn-sm btn-danger" style="width: auto; padding: 0.6rem 1rem;"><i class="ti ti-trash"></i></button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="ti ti-pill"></i> Nuevo Medicamento</h3>
                <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('active')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" required placeholder="Ej: Paracetamol" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Dosis</label>
                    <input type="text" name="dosis" required placeholder="Ej: 500mg" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria">
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Descripción (opcional)</label>
                    <textarea name="descripcion" rows="3" placeholder="Descripción breve..."></textarea>
                </div>
                <button type="submit" class="btn-submit"><i class="ti ti-check"></i> Agregar Medicamento</button>
            </form>
        </div>
    </div>
    
    <script>
        // Cerrar modal al hacer clic fuera
        document.getElementById('addModal').addEventListener('click', (e) => {
            if (e.target.id === 'addModal') document.getElementById('addModal').classList.remove('active');
        });
    </script>
</body>
</html>