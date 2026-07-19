-- ==============================================================================
-- MIGRACIÓN DE BASE DE DATOS: AJUSTE DE FORMATO DNI A 8 DÍGITOS NUMÉRICOS
-- Domótica & Electricidad
-- ==============================================================================

USE `domotica_electricidad`;

-- 1. Actualizar los registros de semilla existentes a su nuevo formato numérico de 8 dígitos
UPDATE `clientes` SET `dni` = '12345678' WHERE `dni` = '12345678A';
UPDATE `clientes` SET `dni` = '87654321' WHERE `dni` = '87654321B';
UPDATE `clientes` SET `dni` = '45678912' WHERE `dni` = '11223344C';

-- 2. Modificar la definición de la columna dni en la tabla clientes
ALTER TABLE `clientes` MODIFY COLUMN `dni` VARCHAR(8) NOT NULL;
