-- Script para agregar campos de fondo y banner personalizados a la tabla instituciones
-- Ejecutar este script en la base de datos

ALTER TABLE `instituciones` 
ADD COLUMN `fondo_personalizado` VARCHAR(255) NULL DEFAULT NULL AFTER `logo`,
ADD COLUMN `banner_personalizado` VARCHAR(255) NULL DEFAULT NULL AFTER `fondo_personalizado`;

-- Verificar que las columnas se agregaron correctamente
-- DESCRIBE instituciones;


