<?php
// ... (Mismo código PHP del inicio) ...
require_once __DIR__ . '/../config/database.php';
requirePaciente();

$db = getConnection();
$user = getCurrentUser();
$userId = $_SESSION['user_id'];

$busqueda = trim($_GET['q'] ?? '');
$medicamentos = [];
if ($busqueda) {
    $stmt = $db->prepare("SELECT m.*, c.nombre as categoria FROM medicamentos m LEFT JOIN categorias c ON m.categoria_id = c.id WHERE m.disponible = 1 AND (m.nombre LIKE ? OR m.descripcion LIKE ?) ORDER BY m.nombre");
    $stmt->execute(["%$busqueda%", "%$busqueda%"]);
    $medicamentos = $stmt->fetchAll();
}

$stmt = $db->prepare("SELECT a.*, m.nombre as medicamento_nombre, m.dosis, c.numero, a.color as assigned_color, a.horarios FROM asignaciones a JOIN medicamentos m ON a.medicamento_id = m.id JOIN compartimentos c ON a.compartimento_id = c.id WHERE a.paciente_id = ? AND a.activo = 1 ORDER BY c.numero");
$stmt->execute([$userId]);
$misAsignaciones = $stmt->fetchAll();

$alarmas = [];
foreach ($misAsignaciones as $asig) {
    $colorFinal = $asig['assigned_color'] ?? $asig['color'] ?? '#6366F1';
    foreach (explode(',', $asig['horarios'] ?? '08:00') as $hora) {
        $alarmas[] = [
            'hora' => trim($hora), 
            'medicamento' => $asig['medicamento_nombre'], 
            'dosis' => $asig['dosis'], 
            'compartimento' => $asig['numero'], 
            'color' => $colorFinal, 
            'cantidad' => $asig['cantidad']
        ];
    }
}
usort($alarmas, fn($a, $b) => strcmp($a['hora'], $b['hora']));

$compartimentosData = [];
foreach ($misAsignaciones as $asig) {
    $compartimentosData[$asig['numero']] = [
        'medicamento' => $asig['medicamento_nombre'], 
        'cantidad' => $asig['cantidad'], 
        'color' => $asig['assigned_color'] ?? '#6366F1', 
        'dosis' => $asig['dosis']
    ];
}

$toast = $_SESSION['toast'] ?? null;
unset($_SESSION['toast']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mi Pastillero - Panel Paciente</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
    
    <style>
        /* --- ESTILOS CSS --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { 
            --primary: #6366F1; --danger: #EF4444; --success: #10B981; --warning: #F59E0B; 
            --bg-main: #F8FAFC; --bg-card: #FFFFFF; 
            --text-primary: #1E293B; --text-secondary: #64748B; --border: #E2E8F0; 
        }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg-main); color: var(--text-primary); 
            min-height: 100vh; font-size: 16px; line-height: 1.5;
        }
        
        .header { 
            background: rgba(255,255,255,0.9); backdrop-filter: blur(10px); 
            padding: 0.75rem 1rem; position: sticky; top: 0; z-index: 50; 
            border-bottom: 1px solid var(--border); display: flex; 
            justify-content: space-between; align-items: center; 
        }
        .header-left h1 { font-size: 1.2rem; display: flex; align-items: center; gap: 0.5rem; color: var(--primary); font-weight: 700; }
        .user-info { display: flex; align-items: center; gap: 1rem; font-weight: 500; font-size: 0.9rem; }
        .btn-logout { 
            padding: 0.5rem; background: #FEE2E2; color: var(--danger); 
            text-decoration: none; border-radius: 8px; transition: all 0.2s; 
            display: flex; align-items: center; justify-content: center;
        }

        .main-container { 
            padding: 1rem; display: flex; flex-direction: column; gap: 1.5rem; 
        }
        .left-column, .right-column { width: 100%; }

        .card { 
            background: var(--bg-card); border-radius: 16px; padding: 1rem; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.05); border: 1px solid var(--border); 
            margin-bottom: 1.5rem; 
        }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .card-header h2 { font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem; color: var(--text-primary); }

        .model-container { 
            height: 45vh; min-height: 350px;
            border-radius: 16px; overflow: hidden; background: #e0e0e0; 
            position: relative; border: 1px solid var(--border); 
            touch-action: none; 
        }
        
        .clock-display { 
            position: absolute; top: 1rem; right: 1rem; 
            background: rgba(255,255,255,0.85); padding: 0.5rem 1rem; 
            border-radius: 12px; font-family: 'Courier New', monospace; 
            font-size: 1.2rem; font-weight: bold; color: var(--text-primary); 
            backdrop-filter: blur(4px); box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
            pointer-events: none;
        }
        
        .model-controls { 
            position: absolute; bottom: 1rem; left: 50%; transform: translateX(-50%); 
            display: flex; gap: 0.75rem; z-index: 10; 
            background: rgba(255,255,255,0.9); padding: 0.5rem; border-radius: 12px; 
            backdrop-filter: blur(4px); box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
            flex-wrap: wrap; justify-content: center; width: 90%;
        }
        .model-controls button { 
            padding: 0.6rem 1rem; background: white; border: 1px solid var(--border); 
            border-radius: 8px; cursor: pointer; font-weight: 600; 
            color: var(--text-primary); transition: all 0.2s; display: flex; 
            align-items: center; gap: 0.5rem; font-size: 0.9rem;
        }
        .btn-test { background: #FEF2F2 !important; color: #DC2626 !important; border-color: #FECACA !important; }

        .search-box { position: relative; margin-bottom: 1rem; }
        .search-box i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-secondary); }
        .search-box input { 
            width: 100%; padding: 0.8rem 1rem 0.8rem 2.8rem; border: 2px solid var(--border); 
            border-radius: 12px; font-size: 1rem; outline: none; -webkit-appearance: none;
        }
        .search-box input:focus { border-color: var(--primary); }
        
        .medicine-list { max-height: 250px; overflow-y: auto; }
        .medicine-item { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem; border: 1px solid var(--border); border-radius: 10px; margin-bottom: 0.5rem; background: #FAFAFA; }
        .btn-primary { background: var(--primary); color: white; padding: 0.5rem 1rem; border: none; border-radius: 8px; cursor: pointer; }

        .compartments-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; }
        .compartment { aspect-ratio: 1; padding: 0.5rem; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; position: relative; transition: all 0.3s; border: 2px solid transparent; }
        .compartment.empty { background: #F1F5F9; border: 2px dashed #CBD5E1; color: var(--text-secondary); }
        .compartment.active { animation: glow 1.5s infinite; border-color: var(--warning); z-index: 2; }
        @keyframes glow { 0%, 100% { box-shadow: 0 0 10px rgba(245, 158, 11, 0.5); } 50% { box-shadow: 0 0 25px rgba(245, 158, 11, 0.8); } }
        .compartment-number { position: absolute; top: 0.3rem; left: 0.3rem; font-size: 0.7rem; font-weight: 700; opacity: 0.5; }
        .compartment-pill-icon { font-size: 1.5rem; margin-bottom: 0.2rem; opacity: 0.8; }
        
        .schedule-list { margin-top: 0.5rem; }
        .schedule-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.8rem; background: white; border: 1px solid var(--border); border-radius: 10px; margin-bottom: 0.5rem; }
        .schedule-time { font-weight: 800; color: var(--primary); font-size: 1.1rem; min-width: 55px; }

        #screenCanvas { 
            position: absolute; 
            top: 0; 
            left: 0; 
            opacity: 0; 
            pointer-events: none;
            z-index: -1;
        }
        
        .alarm-toast { position: fixed; top: 20px; left: 50%; transform: translateX(-50%); background: var(--danger); color: white; padding: 1rem; border-radius: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); z-index: 2000; font-weight: bold; display: none; align-items: center; gap: 0.5rem; animation: slideDown 0.5s; border: 2px solid white; width: 90%; justify-content: center; font-size: 0.9rem; pointer-events: none; }
        .alarm-toast.active { display: flex; }
        @keyframes slideDown { from { top: -100px; } to { top: 20px; } }

        @media (min-width: 1024px) {
            .header { padding: 1rem 2rem; }
            .header-left h1 { font-size: 1.5rem; }
            .btn-logout { padding: 0.5rem 1rem; }
            .main-container { 
                display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2rem; 
                max-width: 1400px; margin: 2rem auto; padding: 0 2rem;
            }
            .card { padding: 1.5rem; }
            .card-header h2 { font-size: 1.25rem; }
            .model-container { height: 500px; }
            .clock-display { font-size: 1.5rem; top: 1.5rem; right: 1.5rem; }
            .model-controls { bottom: 1.5rem; padding: 0.75rem; }
            .model-controls button { padding: 0.6rem 1.2rem; font-size: 1rem; }
            .compartments-grid { gap: 0.75rem; }
            .compartment { padding: 0.75rem; }
            .compartment-number { top: 0.5rem; left: 0.5rem; font-size: 0.75rem; }
            .compartment-pill-icon { font-size: 2rem; }
            .schedule-item { padding: 1rem; gap: 1rem; }
            .alarm-toast { width: auto; padding: 1rem 2rem; font-size: 1rem; }
        }
    </style>
</head>
<body>
    <?php if ($toast): ?>
    <div style="position:fixed;top:20px;right:20px;left:20px;padding:1rem;border-radius:12px;background:<?= $toast['type']==='success'?'var(--success)':'var(--danger)' ?>;color:white;z-index:10000;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);font-weight:600;display:flex;align-items:center;gap:0.5rem;justify-content:center;">
        <i class="ti ti-<?= $toast['type']==='success'?'check':'alert-circle' ?>"></i>
        <?= htmlspecialchars($toast['message']) ?>
    </div>
    <script>setTimeout(() => document.querySelector('[style*="position:fixed"]').remove(), 4000);</script>
    <?php endif; ?>
    
    <div class="alarm-toast" id="alarmToast">
        <i class="ti ti-bell-ringing"></i> 
        <span>¡HORA DE MEDICAMENTO! PULSA EN PANTALLA</span>
    </div>

    <canvas id="screenCanvas" width="2048" height="2048"></canvas>
    
    <header class="header">
        <div class="header-left"><h1><i class="ti ti-pill-filled"></i> SmartPill</h1></div>
        <div class="user-info">
            <span><?= htmlspecialchars($user['nombre']) ?></span>
            <a href="/logout.php" class="btn-logout"><i class="ti ti-logout"></i></a>
        </div>
    </header>
    
    <div class="main-container">
        <div class="left-column">
            <div class="card">
                <div class="card-header">
                    <h2><i class="ti ti-box-model-2"></i> Pastillero 3D</h2>
                    <span style="font-size:0.8rem;color:var(--success);background:#DCFCE7;padding:0.25rem 0.75rem;border-radius:20px;font-weight:600;">Interactivo</span>
                </div>
                <div class="model-container" id="modelContainer">
                    <div class="clock-display" id="clockDisplay">00:00:00</div>
                    <div class="model-controls">
                        <button onclick="toggleLid()"><i class="ti ti-door"></i> <span id="lidText">Abrir</span></button>
                        <button onclick="resetView()"><i class="ti ti-camera"></i> Resetear</button>
                        <button onclick="simulateAlarm()" class="btn-test"><i class="ti ti-bell-ringing"></i> Simular Alarma</button>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header"><h2><i class="ti ti-search"></i> Catálogo</h2></div>
                <form method="GET" class="search-box">
                    <i class="ti ti-search"></i>
                    <input type="text" name="q" placeholder="Buscar medicamento..." value="<?= htmlspecialchars($busqueda) ?>">
                </form>
                <?php if ($busqueda): ?>
                <div class="medicine-list">
                    <?php if (empty($medicamentos)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-secondary);">
                        <i class="ti ti-search-off" style="font-size:1.5rem;margin-bottom:0.5rem;display:block;"></i>
                        <p>No encontrado</p>
                    </div>
                    <?php else: foreach ($medicamentos as $med): ?>
                    <div class="medicine-item">
                        <div>
                            <div style="font-weight:600;color:var(--text-primary);"><?= htmlspecialchars($med['nombre']) ?></div>
                            <small style="color:var(--text-secondary);"><?= htmlspecialchars($med['dosis']) ?></small>
                        </div>
                        <form action="/patient/request.php" method="POST">
                            <input type="hidden" name="medicamento_id" value="<?= $med['id'] ?>">
                            <button type="submit" class="btn-primary"><i class="ti ti-plus"></i> Solicitar</button>
                        </form>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="right-column">
            <div class="card">
                <div class="card-header"><h2><i class="ti ti-layout-grid"></i> Compartimentos</h2></div>
                <div class="compartments-grid">
                    <?php 
                    $comps = [];
                    foreach ($misAsignaciones as $a) $comps[$a['numero']] = $a;
                    for ($i = 1; $i <= 9; $i++): $a = $comps[$i] ?? null; ?>
                    <div class="compartment <?= $a ? '' : 'empty' ?>" id="comp-<?= $i ?>" style="<?= $a ? 'background: linear-gradient(135deg, '.$a['color'].'15, '.$a['color'].'30); border-color: '.$a['color'] : '' ?>">
                        <div class="compartment-number"><?= $i ?></div>
                        <?php if ($a): ?>
                            <i class="ti ti-pill-filled compartment-pill-icon" style="color:<?= $a['color'] ?>"></i>
                            <div style="font-weight:600;font-size:0.85rem;line-height:1.2;margin-bottom:0.25rem;word-break:break-word;"><?= htmlspecialchars($a['medicamento_nombre']) ?></div>
                            <div style="font-size:0.75rem;color:var(--text-secondary);background:white;padding:2px 8px;border-radius:10px;display:inline-block;"><?= $a['cantidad'] ?> uds</div>
                        <?php else: ?>
                            <div style="font-size:0.8rem;">Vacío</div>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2><i class="ti ti-clock"></i> Próximas Tomas</h2>
                </div>
                <?php if (empty($alarmas)): ?>
                <div style="text-align:center;padding:2rem;color:var(--text-secondary);background:#F8FAFC;border-radius:12px;">
                    <i class="ti ti-clock-off" style="font-size:1.5rem;display:block;margin-bottom:0.5rem;opacity:0.5;"></i>
                    <p>Sin alarmas hoy</p>
                </div>
                <?php else: ?>
                <div class="schedule-list">
                    <?php foreach ($alarmas as $al): ?>
                    <div class="schedule-item">
                        <div class="schedule-time"><?= $al['hora'] ?></div>
                        <div style="flex:1;">
                            <div style="font-weight:600;"><?= htmlspecialchars($al['medicamento']) ?></div>
                            <small style="color:var(--text-secondary);">Cajón #<?= $al['compartimento'] ?> • <?= $al['dosis'] ?></small>
                        </div>
                        <div style="width:12px;height:12px;border-radius:50%;background:<?= $al['color'] ?>;box-shadow: 0 0 0 2px white, 0 0 0 3px <?= $al['color'] ?>;"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        const alarmas = <?= json_encode($alarmas) ?>;
        const compartimentosData = <?= json_encode($compartimentosData) ?>;
        const userName = "<?= htmlspecialchars($user['nombre']) ?>";
        let currentAlarm = null, alarmInterval = null, isAlarmActive = false, audioCtx = null;
        let scene, camera, renderer, pillbox, lid, lidOpen = false;
        let controls, screenTexture, screenCanvas, screenCtx;
        let compartmentLids = []; 
        let screenMesh; 
        const raycaster = new THREE.Raycaster();
        const mouse = new THREE.Vector2();

        function hexToColor(hex) {
            const r = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return r ? parseInt(r[1]+r[2]+r[3], 16) : 0xcccccc;
        }

        function createRoundedRectShape(width, height, radius) {
            const shape = new THREE.Shape();
            const x = -width / 2;
            const y = -height / 2;
            shape.moveTo(x, y + radius);
            shape.lineTo(x, y + height - radius);
            shape.quadraticCurveTo(x, y + height, x + radius, y + height);
            shape.lineTo(x + width - radius, y + height);
            shape.quadraticCurveTo(x + width, y + height, x + width, y + height - radius);
            shape.lineTo(x + width, y + radius);
            shape.quadraticCurveTo(x + width, y, x + width - radius, y);
            shape.lineTo(x + radius, y);
            shape.quadraticCurveTo(x, y, x, y + radius);
            return shape;
        }

        function drawRoundedRect(ctx, x, y, w, h, r) {
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.lineTo(x + w - r, y);
            ctx.quadraticCurveTo(x + w, y, x + w, y + r);
            ctx.lineTo(x + w, y + h - r);
            ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
            ctx.lineTo(x + r, y + h); ctx.quadraticCurveTo(x, y + h, x, y + h - r);
            ctx.lineTo(x, y + r); ctx.quadraticCurveTo(x, y, x + r, y);
            ctx.closePath();
            ctx.fill();
        }
        
        function init3D() {
            const container = document.getElementById('modelContainer');
            if (!container) return;
            
            const width = container.clientWidth;
            const height = container.clientHeight;

            screenCanvas = document.getElementById('screenCanvas');
            screenCtx = screenCanvas.getContext('2d');
            
            updateScreen();

            scene = new THREE.Scene();
            scene.background = new THREE.Color(0xe0e0e0);
            scene.fog = new THREE.Fog(0xe0e0e0, 20, 60);
            
            camera = new THREE.PerspectiveCamera(35, width / height, 0.1, 1000);
            camera.position.set(0, 18, 14); 
            camera.lookAt(0, 0, 0);
            
            renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
            renderer.setSize(width, height);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2)); 
            renderer.outputEncoding = THREE.sRGBEncoding; 
            renderer.shadowMap.enabled = true;
            renderer.shadowMap.type = THREE.PCFSoftShadowMap;
            
            while(container.firstChild) container.removeChild(container.firstChild);
            
            const uiDiv = document.createElement('div');
            uiDiv.innerHTML = `
                <div class="clock-display" id="clockDisplay">00:00:00</div>
                <div class="model-controls">
                    <button onclick="toggleLid()"><i class="ti ti-door"></i> <span id="lidText">Abrir</span></button>
                    <button onclick="resetView()"><i class="ti ti-camera"></i> Resetear</button>
                </div>
            `;
            
            while (uiDiv.firstChild) container.appendChild(uiDiv.firstChild);
            container.insertBefore(renderer.domElement, container.firstChild);

            if(typeof THREE.OrbitControls !== 'undefined') {
                controls = new THREE.OrbitControls(camera, renderer.domElement);
                controls.enableDamping = true;
                controls.dampingFactor = 0.05;
                controls.minDistance = 6;
                controls.maxDistance = 25;
                controls.maxPolarAngle = Math.PI / 2 - 0.1; 
            }

            const ambient = new THREE.AmbientLight(0xffffff, 0.6);
            scene.add(ambient);
            const hemiLight = new THREE.HemisphereLight(0xffffff, 0x444444, 0.6);
            hemiLight.position.set(0, 20, 0);
            scene.add(hemiLight);
            const mainLight = new THREE.DirectionalLight(0xffffff, 1.0);
            mainLight.position.set(5, 15, 10);
            mainLight.castShadow = true;
            mainLight.shadow.mapSize.width = 1024; 
            mainLight.shadow.mapSize.height = 1024;
            scene.add(mainLight);

            const floor = new THREE.Mesh(new THREE.PlaneGeometry(100, 100), new THREE.ShadowMaterial({ opacity: 0.15 }));
            floor.rotation.x = -Math.PI / 2;
            floor.position.y = -0.5;
            floor.receiveShadow = true;
            scene.add(floor);
            
            pillbox = new THREE.Group();
            compartmentLids = [];
            
            const glossyGray = new THREE.MeshStandardMaterial({ color: 0x4A4A4A, roughness: 0.2, metalness: 0.3 });
            const baseGroup = new THREE.Group();

            const w = 9.5, h = 9.5, r = 1.2;
            const mainShape = createRoundedRectShape(w, h, r);
            const holeSize = 2.4; const spacing = 2.8; const hr = 0.4;
            
            for(let rIdx=0; rIdx<3; rIdx++) {
                for(let cIdx=0; cIdx<3; cIdx++) {
                    const cx = (cIdx - 1) * spacing;
                    const cy = (rIdx - 1) * spacing;
                    const hPath = new THREE.Path();
                    const x = cx - holeSize/2; const y = cy - holeSize/2;
                    hPath.moveTo(x, y + hr); hPath.lineTo(x, y + holeSize - hr);
                    hPath.quadraticCurveTo(x, y + holeSize, x + hr, y + holeSize);
                    hPath.lineTo(x + holeSize - hr, y + holeSize);
                    hPath.quadraticCurveTo(x + holeSize, y + holeSize, x + holeSize, y + holeSize - hr);
                    hPath.lineTo(x + holeSize, y + hr);
                    hPath.quadraticCurveTo(x + holeSize, y, x + holeSize - hr, y);
                    hPath.lineTo(x + hr, y);
                    hPath.quadraticCurveTo(x, y, x, y + hr);
                    mainShape.holes.push(hPath);
                }
            }

            const gridGeo = new THREE.ExtrudeGeometry(mainShape, { depth: 1.0, bevelEnabled: true, bevelSegments: 2, bevelSize: 0.05, bevelThickness: 0.05 });
            gridGeo.center();
            const gridMesh = new THREE.Mesh(gridGeo, glossyGray);
            gridMesh.rotation.x = Math.PI / 2;
            gridMesh.position.y = 0.5;
            gridMesh.castShadow = true;
            gridMesh.receiveShadow = true;
            baseGroup.add(gridMesh);

            const floorShape = createRoundedRectShape(w, h, r);
            const floorGeo = new THREE.ExtrudeGeometry(floorShape, { depth: 0.2, bevelEnabled: false });
            floorGeo.center();
            const floorMesh = new THREE.Mesh(floorGeo, glossyGray);
            floorMesh.rotation.x = Math.PI / 2;
            floorMesh.position.y = 0.1;
            floorMesh.receiveShadow = true;
            baseGroup.add(floorMesh);

            for(let rIdx=0; rIdx<3; rIdx++) {
                for(let cIdx=0; cIdx<3; cIdx++) {
                    const cx = (cIdx - 1) * spacing;
                    const cz = (rIdx - 1) * spacing;
                    const n = (rIdx * 3) + cIdx + 1;
                    const d = compartimentosData[n];

                    if (d && d.cantidad > 0) {
                        const pColor = hexToColor(d.color);
                        const pillCnt = Math.min(d.cantidad, 8);
                        for(let k=0; k<pillCnt; k++) {
                            const pGeo = new THREE.CylinderGeometry(0.2, 0.2, 0.15, 12);
                            const pMat = new THREE.MeshStandardMaterial({ color: pColor });
                            const pill = new THREE.Mesh(pGeo, pMat);
                            pill.position.set(cx + (Math.random()-0.5)*1.4, 0.3 + (Math.random()*0.2), cz + (Math.random()-0.5)*1.4);
                            pill.rotation.set(Math.random()*3, Math.random()*3, Math.random()*3);
                            pill.castShadow = true;
                            baseGroup.add(pill);
                        }
                    }

                    const lidGroup = new THREE.Group();
                    lidGroup.position.set(cx, 1.05, cz - holeSize/2);
                    const indLidShape = createRoundedRectShape(holeSize+0.1, holeSize+0.1, 0.2);
                    const indLidGeo = new THREE.ExtrudeGeometry(indLidShape, { depth: 0.05, bevelEnabled: false });
                    indLidGeo.center();
                    
                    let lidColorVal = (d && d.color) ? hexToColor(d.color) : 0xcccccc;
                    let isTransparent = !(d && d.color);

                    const indLidMaterial = new THREE.MeshStandardMaterial({ 
                        color: lidColorVal, roughness: 0.2, metalness: 0.1,
                        transparent: isTransparent, opacity: isTransparent ? 0.3 : 1.0
                    });
                    
                    const indLidMesh = new THREE.Mesh(indLidGeo, indLidMaterial);
                    indLidMesh.rotation.x = Math.PI / 2;
                    indLidMesh.position.set(0, 0, holeSize/2);
                    lidGroup.add(indLidMesh);
                    baseGroup.add(lidGroup);
                    compartmentLids[n-1] = lidGroup;
                }
            }
            pillbox.add(baseGroup);

            lid = new THREE.Group();
            lid.position.set(0, 1.2, -4.75);
            
            const lidShape = createRoundedRectShape(w, h, r);
            const lidGeo = new THREE.ExtrudeGeometry(lidShape, { depth: 0.2, bevelEnabled: true, bevelSegments: 2, bevelSize: 0.05, bevelThickness: 0.05 });
            lidGeo.center();
            const lidMesh = new THREE.Mesh(lidGeo, glossyGray);
            lidMesh.rotation.x = Math.PI / 2;
            lidMesh.position.set(0, 0, 4.75); 
            lidMesh.castShadow = true;
            lid.add(lidMesh);

            const bezelWidth = 9.0;
            const bezelHeight = 7.0;
            const bezelRadius = 0.5;
            const bezelShape = createRoundedRectShape(bezelWidth, bezelHeight, bezelRadius);
            const bezelGeo = new THREE.ExtrudeGeometry(bezelShape, { depth: 0.04, bevelEnabled: true, bevelSize: 0.02, bevelThickness: 0.02 });
            bezelGeo.center();
            const bezelMat = new THREE.MeshStandardMaterial({ color: 0x111111, roughness: 0.1, metalness: 0.8 });
            const bezel = new THREE.Mesh(bezelGeo, bezelMat);
            bezel.rotation.x = -Math.PI / 2; 
            bezel.position.set(0, -0.12, 4.75); 
            lid.add(bezel);

            screenTexture = new THREE.CanvasTexture(screenCanvas);
            screenTexture.encoding = THREE.sRGBEncoding; 
            screenTexture.minFilter = THREE.LinearFilter; 
            screenTexture.magFilter = THREE.LinearFilter;
            screenTexture.generateMipmaps = false; 
            screenTexture.anisotropy = renderer.capabilities.getMaxAnisotropy(); 
            
            const screenWidth = 8.6;
            const screenHeight = 6.6;
            const screenGeo = new THREE.PlaneGeometry(screenWidth, screenHeight);
            
            const screenMat = new THREE.MeshBasicMaterial({ 
                map: screenTexture,
                color: 0xffffff,
                side: THREE.DoubleSide,
                toneMapped: false 
            });
            screenMesh = new THREE.Mesh(screenGeo, screenMat);
            screenMesh.receiveShadow = false;
            
            screenMesh.rotation.x = Math.PI / 2; 
            screenMesh.rotation.z = 0; 
            screenMesh.position.set(0, -0.18, 4.77); 
            lid.add(screenMesh);

            pillbox.add(lid);
            scene.add(pillbox);

            // --- LÓGICA DE CLIC INTELIGENTE ---
            
            function getIntersects(e) {
                // Usamos el rect del renderer para precisión
                const rect = renderer.domElement.getBoundingClientRect();
                mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
                mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
                raycaster.setFromCamera(mouse, camera);
                return raycaster.intersectObject(screenMesh, false);
            }

            // Comprueba si el clic está dentro del área del botón (Coordenadas UV)
            function isButtonHover(uv) {
                if (!uv) return false;
                // El canvas es 2048x2048. El botón está aprox en Y:1424-1784, X:360-1688
                // UV U (X): 0.17 - 0.83
                // UV V (Y): 0.12 - 0.31 (Invertido porque V va de abajo a arriba)
                return (uv.x > 0.17 && uv.x < 0.83 && uv.y > 0.12 && uv.y < 0.31);
            }

            // Usamos 'pointerdown' para mejor compatibilidad y evitar conflictos con drag
            container.addEventListener('pointerdown', (e) => {
                if (!isAlarmActive || !lid) return;
                const intersects = getIntersects(e);
                if (intersects.length > 0) {
                    if (isButtonHover(intersects[0].uv)) {
                        confirmAlarm();
                        container.style.cursor = 'default'; // Reset cursor
                    }
                }
            });

            // Cambiar cursor a "mano" solo sobre el botón rojo
            container.addEventListener('mousemove', (e) => {
                if (!isAlarmActive || !lid) {
                    container.style.cursor = 'default';
                    return;
                }
                const intersects = getIntersects(e);
                if (intersects.length > 0 && isButtonHover(intersects[0].uv)) {
                    container.style.cursor = 'pointer';
                } else {
                    container.style.cursor = 'default';
                }
            });
            
            let forceUpdates = 0;
            const forceInterval = setInterval(() => {
                if (screenTexture) screenTexture.needsUpdate = true;
                updateScreen();
                forceUpdates++;
                if (forceUpdates > 3) clearInterval(forceInterval);
            }, 300);
            
            animate();
        }
        
        function updateScreen() {
            if(!screenCtx) return;
            const ctx = screenCtx, w = 2048, h = 2048; 

            ctx.fillStyle = '#0F172A';
            ctx.fillRect(0, 0, w, h);
            
            ctx.fillStyle = '#1E293B';
            ctx.fillRect(0, 0, w, 300); 
            
            const time = new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute:'2-digit'});
            
            ctx.shadowColor = "rgba(255,255,255,0.3)";
            ctx.shadowBlur = 4;
            
            ctx.fillStyle = '#fff';
            ctx.font = 'bold 180px -apple-system, sans-serif';
            ctx.textAlign = 'right';
            ctx.fillText(time, w - 100, 220);
            
            ctx.textAlign = 'left';
            ctx.font = '120px -apple-system, sans-serif';
            ctx.fillStyle = '#94A3B8';
            ctx.fillText("SmartPill", 100, 200);
            
            ctx.shadowBlur = 0;

            const centerY = h / 2 + 100;

            if (isAlarmActive) {
                const pulse = Math.sin(Date.now() / 150);
                
                ctx.fillStyle = pulse > 0 ? '#B91C1C' : '#7F1D1D';
                drawRoundedRect(ctx, 80, 400, w-160, h-480, 80);
                
                ctx.shadowColor = "rgba(0,0,0,0.5)";
                ctx.shadowBlur = 10;
                
                ctx.fillStyle = '#fff';
                ctx.textAlign = 'center';
                ctx.font = 'bold 220px -apple-system, sans-serif';
                ctx.fillText("¡TOMAR AHORA!", w/2, centerY - 300);
                
                if(currentAlarm) {
                    ctx.font = '140px -apple-system, sans-serif';
                    ctx.fillText(currentAlarm.medicamento, w/2, centerY - 40);
                    ctx.fillStyle = '#FECACA';
                    ctx.font = '110px -apple-system, sans-serif';
                    ctx.fillText("Cajón #" + currentAlarm.compartimento + " - " + currentAlarm.dosis, w/2, centerY + 120);
                } else {
                    ctx.font = '140px -apple-system, sans-serif';
                    ctx.fillText("Simulación de Prueba", w/2, centerY - 40);
                }
                
                ctx.shadowColor = "rgba(0,0,0,0.5)";
                ctx.shadowBlur = 40;
                ctx.shadowOffsetY = 20;
                ctx.fillStyle = '#EF4444'; 
                drawRoundedRect(ctx, 360, centerY + 300, w-720, 360, 80);
                ctx.shadowBlur = 0;
                ctx.shadowOffsetY = 0;
                
                ctx.fillStyle = '#fff';
                ctx.font = 'bold 140px -apple-system, sans-serif';
                ctx.fillText("DESACTIVAR", w/2, centerY + 480);
                ctx.font = '70px -apple-system, sans-serif';
                ctx.fillText("ALARMA", w/2, centerY + 580);
                
            } else {
                ctx.fillStyle = '#1E293B';
                drawRoundedRect(ctx, 80, 400, w-160, h-480, 80);

                if (alarmas.length > 0) {
                    let next = alarmas.find(a => a.hora > time);
                    if (!next) next = alarmas[0];
                    
                    ctx.textAlign = 'center';
                    ctx.shadowColor = "rgba(255,255,255,0.1)";
                    ctx.shadowBlur = 5;
                    
                    ctx.fillStyle = '#94A3B8';
                    ctx.font = 'bold 100px -apple-system, sans-serif';
                    ctx.fillText("PRÓXIMA PASTILLA", w/2, centerY - 300);
                    
                    ctx.fillStyle = '#38BDF8';
                    ctx.font = 'bold 440px -apple-system, sans-serif';
                    ctx.fillText(next.hora, w/2, centerY + 100);
                    
                    ctx.fillStyle = '#fff';
                    ctx.font = '140px -apple-system, sans-serif';
                    ctx.fillText(next.medicamento, w/2, centerY + 360);
                    
                    ctx.fillStyle = '#94A3B8';
                    ctx.font = '100px -apple-system, sans-serif';
                    ctx.fillText(next.dosis, w/2, centerY + 500);
                    ctx.shadowBlur = 0;
                } else {
                    ctx.textAlign = 'center';
                    ctx.fillStyle = '#10B981';
                    ctx.font = '280px -apple-system, sans-serif';
                    ctx.fillText("✓", w/2, centerY);
                    ctx.fillStyle = '#94A3B8';
                    ctx.font = '120px -apple-system, sans-serif';
                    ctx.fillText("Todo listo por hoy", w/2, centerY + 240);
                }
            }
            if (screenTexture) {
                screenTexture.needsUpdate = true;
            }
        }
        
        function animate() {
            requestAnimationFrame(animate);
            if (isAlarmActive) {
                updateScreen();
            }
            if(controls) controls.update();
            if(renderer && scene && camera) renderer.render(scene, camera);
        }

        function toggleLid() {
            lidOpen = !lidOpen;
            const target = lidOpen ? -Math.PI * 0.6 : 0;
            const btn = document.getElementById('lidText');
            if(btn) btn.innerText = lidOpen ? "Cerrar" : "Abrir";
            const animateLid = () => {
                if(!lid) return;
                const diff = target - lid.rotation.x;
                if (Math.abs(diff) > 0.01) { lid.rotation.x += diff * 0.1; requestAnimationFrame(animateLid); } 
                else { lid.rotation.x = target; }
            };
            animateLid();
        }
        function toggleCompartmentLid(compartmentIndex, open) {
            const lid = compartmentLids[compartmentIndex - 1]; 
            if (!lid) return;
            const target = open ? -Math.PI * 0.5 : 0;
            const animateCompLid = () => {
                if(!lid) return;
                const diff = target - lid.rotation.x;
                if (Math.abs(diff) > 0.01) { lid.rotation.x += diff * 0.15; requestAnimationFrame(animateCompLid); }
                else { lid.rotation.x = target; }
            };
            animateCompLid();
        }
        function resetView() { 
            if(controls) controls.reset();
            if(camera) { camera.position.set(0, 18, 14); camera.lookAt(0,0,0); }
        }
        function updateClock() { 
            const el = document.getElementById('clockDisplay');
            if(el) el.textContent = new Date().toLocaleTimeString('es-ES'); 
            updateScreen();
        }
        function checkAlarms() {
            const t = new Date().toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
            alarmas.forEach(a => { if (a.hora === t && !isAlarmActive && currentAlarm !== a) triggerAlarm(a); });
        }
        function triggerAlarm(a) {
            currentAlarm = a;
            isAlarmActive = true;
            if (!lidOpen) toggleLid(); 
            toggleCompartmentLid(a.compartimento, true);
            document.getElementById('alarmToast').classList.add('active');
            const c = document.getElementById('comp-' + a.compartimento);
            if (c) c.classList.add('active');
            updateScreen();
            
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const beep = () => { 
                    if (!isAlarmActive) return; 
                    const o = audioCtx.createOscillator(), g = audioCtx.createGain(); 
                    o.connect(g); g.connect(audioCtx.destination); o.frequency.value = 600; o.type = 'sine'; g.gain.value = 0.1; 
                    o.start(); g.gain.exponentialRampToValueAtTime(0.00001, audioCtx.currentTime + 0.5); o.stop(audioCtx.currentTime + 0.5); 
                };
                beep();
                alarmInterval = setInterval(() => { if (isAlarmActive) beep(); else clearInterval(alarmInterval); }, 1000);
            } catch(e) {}
        }
        function confirmAlarm() {
            isAlarmActive = false;
            document.getElementById('alarmToast').classList.remove('active');
            if (alarmInterval) clearInterval(alarmInterval);
            const n = currentAlarm ? currentAlarm.compartimento : 1;
            const c = document.getElementById('comp-' + n);
            if (c) c.classList.remove('active');
            if (currentAlarm) toggleCompartmentLid(currentAlarm.compartimento, false);
            const done = currentAlarm;
            setTimeout(() => { if (currentAlarm === done) currentAlarm = null; }, 60000);
            toggleLid();
            updateScreen();
        }
        
        window.onload = () => { 
            setTimeout(() => {
                init3D(); 
                updateClock(); 
                setInterval(updateClock, 1000); 
                setInterval(checkAlarms, 1000);
            }, 100);
        };
        
        window.onresize = () => { 
            const c = document.getElementById('modelContainer'); 
            if(camera && renderer && c) {
                camera.aspect = c.clientWidth / c.clientHeight; 
                camera.updateProjectionMatrix(); 
                renderer.setSize(c.clientWidth, c.clientHeight);
                renderer.setPixelRatio(window.devicePixelRatio);
            }
        };
    </script>
</body>
</html>