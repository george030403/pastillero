<?php
require_once __DIR__ . '/../config/database.php';
requirePaciente();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicamento_id = intval($_POST['medicamento_id'] ?? 0);
    $paciente_id = $_SESSION['user_id'];
    
    if ($medicamento_id > 0) {
        $db = getConnection();
        
        // Verificar si ya tiene una solicitud pendiente para este medicamento
        $stmt = $db->prepare("
            SELECT id FROM solicitudes 
            WHERE paciente_id = ? AND medicamento_id = ? AND estado = 'pendiente'
        ");
        $stmt->execute([$paciente_id, $medicamento_id]);
        
        if ($stmt->fetch()) {
            $_SESSION['toast'] = ['type' => 'warning', 'message' => 'Ya tienes una solicitud pendiente para este medicamento'];
        } else {
            // Crear nueva solicitud
            $stmt = $db->prepare("
                INSERT INTO solicitudes (paciente_id, medicamento_id, estado) 
                VALUES (?, ?, 'pendiente')
            ");
            $stmt->execute([$paciente_id, $medicamento_id]);
            
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Solicitud enviada correctamente'];
        }
    }
}

header('Location: /patient/index.php');
exit;
