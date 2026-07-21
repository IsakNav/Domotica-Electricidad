-- ==============================================================================
-- BASE DE DATOS: Domotica & Electricidad
-- Versión "limpia" para hosting compartido (InfinityFree, etc.)
--
-- NO incluye CREATE DATABASE / USE porque phpMyAdmin ya está conectado a la DB.
-- Solo ejecuta las CREATE TABLE + INSERT de seed data.
-- ==============================================================================


-- 1. TABLA: clientes
CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `dni` VARCHAR(8) NOT NULL,
    `nombre` VARCHAR(100) NOT NULL,
    `telefono` VARCHAR(20) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `idx_unique_dni` (`dni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABLA: tecnicos
CREATE TABLE IF NOT EXISTS `tecnicos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `activo` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABLA: productos
CREATE TABLE IF NOT EXISTS `productos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `tipo` ENUM('domotica', 'tradicional') NOT NULL,
    `descripcion` TEXT NULL,
    `costo` DECIMAL(10, 2) NOT NULL,
    `precio_sugerido` DECIMAL(10, 2) NOT NULL,
    `stock` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABLA: proyectos
CREATE TABLE IF NOT EXISTS `proyectos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cliente_id` INT NOT NULL,
    `estado` ENUM('cotizado', 'preparacion', 'instalacion', 'finalizado') NOT NULL DEFAULT 'cotizado',
    `tecnico_id` INT NULL,
    `precio_venta` DECIMAL(10, 2) NULL,
    `costo_total` DECIMAL(10, 2) NULL,
    `notas` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_proyectos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_proyectos_tecnico` FOREIGN KEY (`tecnico_id`) REFERENCES `tecnicos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABLA: proyecto_items
CREATE TABLE IF NOT EXISTS `proyecto_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `proyecto_id` INT NOT NULL,
    `producto_id` INT NOT NULL,
    `cantidad` INT NOT NULL,
    `precio_unitario` DECIMAL(10, 2) NOT NULL,
    CONSTRAINT `fk_items_proyecto` FOREIGN KEY (`proyecto_id`) REFERENCES `proyectos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- INSERCIÓN DE DATOS DE SEMILLA (SEED DATA)
-- ==============================================================================

-- Seed: Clientes (3)
INSERT INTO `clientes` (`id`, `dni`, `nombre`, `telefono`, `created_at`) VALUES
(1, '12345678', 'Juan Pérez Gómez', '987654321', NOW()),
(2, '87654321', 'María Rodríguez Solís', '912345678', NOW()),
(3, '45678912', 'Carlos Mendoza Castro', '934567890', NOW());

-- Seed: Técnicos (2)
INSERT INTO `tecnicos` (`id`, `nombre`, `activo`) VALUES
(1, 'Ing. Alejandro Silva', 1),
(2, 'Téc. Marcos Delgado', 1);

-- Seed: Productos (8)
-- 4 Domótica y 4 Tradicionales
INSERT INTO `productos` (`id`, `nombre`, `tipo`, `descripcion`, `costo`, `precio_sugerido`, `stock`) VALUES
-- Domóticos (4)
(1, 'Foco Inteligente RGB Wi-Fi con Sensor de Movimiento', 'domotica', 'Foco LED inteligente multicolor con control por aplicación móvil y sensor de presencia integrado.', 15.50, 25.00, 50),
(2, 'Sistema de Llenado de Agua Automático con Sensor de Nivel', 'domotica', 'Controlador electrónico automático de nivel de agua para tanques y cisternas con sensor ultrasónico.', 45.00, 75.00, 15),
(3, 'Cerradura Inteligente Wi-Fi con Lector de Huella', 'domotica', 'Cerradura biométrica digital con apertura remota, clave numérica, tarjeta RFID y llave física.', 120.00, 189.90, 10),
(4, 'Termostato Inteligente Programable para Aire/Calefacción', 'domotica', 'Termostato con pantalla táctil y conexión Wi-Fi, programable semanalmente y compatible con asistentes de voz.', 60.00, 99.00, 20),

-- Tradicionales (4)
(5, 'Interruptor Simple de Pared 10A', 'tradicional', 'Interruptor tradicional simple para empotrar de color blanco, compatible con placas estándar.', 1.20, 2.50, 200),
(6, 'Enchufe Doble Polarizado con Puesta a Tierra', 'tradicional', 'Tomacorriente doble universal con polo de tierra de alta seguridad.', 1.80, 3.80, 150),
(7, 'Interruptor Termomagnético de Cuchilla 2x30A', 'tradicional', 'Llave de cuchilla tradicional metálica con portafusibles para protección eléctrica.', 8.50, 15.00, 40),
(8, 'Relé Térmico de Sobrecarga Ajustable 9-13A', 'tradicional', 'Relé de protección térmica regulable para motores eléctricos industriales contra sobrecorrientes.', 22.00, 38.00, 12);