-- =============================================
-- BASE DE DATOS PASTILLERO VIRTUAL
-- =============================================

-- Desactivar verificación de claves foráneas para permitir borrar tablas en cualquier orden
SET FOREIGN_KEY_CHECKS = 0;

-- Borrar tablas si existen (para evitar error #1050 y asegurar estructura nueva)
DROP TABLE IF EXISTS registro_tomas;
DROP TABLE IF EXISTS solicitudes;
DROP TABLE IF EXISTS asignaciones;
DROP TABLE IF EXISTS compartimentos;
DROP TABLE IF EXISTS medicamentos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

-- Reactivar verificación de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

CREATE DATABASE IF NOT EXISTS pastillero_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pastillero_db;

-- Tabla de usuarios (pacientes y administradores)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'paciente') DEFAULT 'paciente',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de categorías de medicamentos
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT
);

-- Tabla de medicamentos (base de datos de pastillas disponibles)
CREATE TABLE medicamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    dosis VARCHAR(50) NOT NULL,
    descripcion TEXT,
    categoria_id INT,
    efectos_secundarios TEXT,
    disponible BOOLEAN DEFAULT TRUE,
    imagen VARCHAR(255),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
);

-- Tabla de compartimentos del pastillero (9 compartimentos)
CREATE TABLE compartimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE CHECK (numero BETWEEN 1 AND 9),
    color VARCHAR(7) DEFAULT '#AEC6CF',
    ocupado BOOLEAN DEFAULT FALSE
);

-- Tabla de asignaciones (medicamentos asignados a pacientes)
-- MODIFICADA: Se añadieron columnas 'color' y 'dosis'
CREATE TABLE asignaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    medicamento_id INT NOT NULL,
    compartimento_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 0,
    dias_semana VARCHAR(50) DEFAULT '1,2,3,4,5',
    horarios VARCHAR(100) DEFAULT '08:00,14:00,20:00',
    color VARCHAR(20) DEFAULT '#6366F1', -- Nueva columna para el color asignado
    dosis VARCHAR(100),                  -- Nueva columna para la dosis específica
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE,
    FOREIGN KEY (compartimento_id) REFERENCES compartimentos(id) ON DELETE CASCADE
);

-- Tabla de solicitudes de medicamentos
CREATE TABLE solicitudes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    medicamento_id INT NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada') DEFAULT 'pendiente',
    cantidad_solicitada INT,
    cantidad_aprobada INT,
    compartimento_asignado INT,
    mensaje TEXT,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta TIMESTAMP NULL,
    FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (medicamento_id) REFERENCES medicamentos(id) ON DELETE CASCADE,
    FOREIGN KEY (compartimento_asignado) REFERENCES compartimentos(id) ON DELETE SET NULL
);

-- Tabla de registro de tomas
CREATE TABLE registro_tomas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asignacion_id INT NOT NULL,
    fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('tomada', 'pospuesta', 'omitida') DEFAULT 'tomada',
    FOREIGN KEY (asignacion_id) REFERENCES asignaciones(id) ON DELETE CASCADE
);

-- =============================================
-- DATOS INICIALES
-- =============================================

-- Insertar compartimentos (1-9)
INSERT INTO compartimentos (numero, color) VALUES
(1, '#FFC1CC'),
(2, '#AEC6CF'),
(3, '#B4E7CE'),
(4, '#FDFD96'),
(5, '#E0BBE4'),
(6, '#FFD1A4'),
(7, '#B5EAD7'),
(8, '#FF9999'),
(9, '#A7C7E7');

-- Insertar categorías
INSERT INTO categorias (nombre, descripcion) VALUES
('Analgésico', 'Medicamentos para aliviar el dolor'),
('AINE', 'Antiinflamatorios no esteroideos'),
('Antiácido', 'Medicamentos para reducir la acidez estomacal'),
('Antidiabético', 'Medicamentos para control de glucosa'),
('Hipolipemiante', 'Medicamentos para reducir colesterol'),
('Antihipertensivo', 'Medicamentos para control de presión arterial'),
('Hormonal', 'Medicamentos hormonales'),
('Antibiótico', 'Medicamentos para infecciones bacterianas'),
('Ansiolítico', 'Medicamentos para la ansiedad'),
('Anticonvulsivo', 'Medicamentos anticonvulsivos'),
('Corticosteroide', 'Medicamentos antiinflamatorios esteroideos'),
('Diurético', 'Medicamentos para eliminar líquidos');

-- Insertar medicamentos
INSERT INTO medicamentos (nombre, dosis, descripcion, categoria_id, efectos_secundarios, disponible) VALUES
('Aspirina', '100mg', 'Analgésico y antiinflamatorio. Reduce el dolor, la fiebre y la inflamación.', 1, 'Puede causar malestar estomacal', TRUE),
('Paracetamol', '500mg', 'Analgésico y antipirético para alivio del dolor y reducción de fiebre.', 1, 'Generalmente bien tolerado', TRUE),
('Ibuprofeno', '400mg', 'Antiinflamatorio no esteroideo (AINE) para dolor e inflamación.', 2, 'Puede causar molestias gastrointestinales', TRUE),
('Omeprazol', '20mg', 'Inhibidor de la bomba de protones para reducir acidez estomacal.', 3, 'Dolor de cabeza, náuseas', TRUE),
('Metformina', '850mg', 'Antidiabético oral para control de glucosa en sangre tipo 2.', 4, 'Diarrea, náuseas al inicio', TRUE),
('Atorvastatina', '20mg', 'Estatina para reducir colesterol y prevenir enfermedades cardiovasculares.', 5, 'Dolor muscular, dolor de cabeza', TRUE),
('Losartán', '50mg', 'Antihipertensivo para control de presión arterial alta.', 6, 'Mareos, fatiga', TRUE),
('Enalapril', '10mg', 'Inhibidor de la ECA para hipertensión y insuficiencia cardíaca.', 6, 'Tos seca, mareos', TRUE),
('Lisinopril', '10mg', 'Tratamiento para presión arterial alta y protección renal.', 6, 'Tos, mareos, dolor de cabeza', TRUE),
('Amlodipino', '5mg', 'Bloqueador de canales de calcio para hipertensión y angina.', 6, 'Hinchazón de tobillos, dolor de cabeza', TRUE),
('Simvastatina', '40mg', 'Estatina para reducir colesterol LDL y triglicéridos.', 5, 'Dolor muscular, problemas digestivos', TRUE),
('Levotiroxina', '100mcg', 'Hormona tiroidea sintética para hipotiroidismo.', 7, 'Palpitaciones si dosis incorrecta', TRUE),
('Amoxicilina', '500mg', 'Antibiótico de amplio espectro para infecciones bacterianas.', 8, 'Diarrea, erupción cutánea', FALSE),
('Azitromicina', '500mg', 'Antibiótico macrólido para infecciones respiratorias.', 8, 'Náuseas, diarrea', FALSE),
('Ciprofloxacino', '500mg', 'Antibiótico fluoroquinolona para infecciones bacterianas.', 8, 'Náuseas, diarrea, mareos', FALSE),
('Diazepam', '5mg', 'Benzodiacepina para ansiedad y relajación muscular.', 9, 'Somnolencia, mareos', TRUE),
('Clonazepam', '2mg', 'Anticonvulsivo y ansiolítico para epilepsia y trastornos de pánico.', 10, 'Somnolencia, fatiga, mareos', TRUE),
('Ranitidina', '150mg', 'Antagonista H2 para reducir producción de ácido estomacal.', 3, 'Dolor de cabeza, estreñimiento', TRUE),
('Prednisona', '20mg', 'Corticosteroide antiinflamatorio para condiciones inflamatorias.', 11, 'Aumento de peso, insomnio', TRUE),
('Furosemida', '40mg', 'Diurético para eliminar exceso de líquido en insuficiencia cardíaca.', 12, 'Micción frecuente, mareos', TRUE);

-- Insertar usuario administrador (password: admin123)
INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Administrador', 'admin@pastillero.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insertar paciente de prueba (password: paciente123)
INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Emi López', 'emilopez@paciente.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'paciente');