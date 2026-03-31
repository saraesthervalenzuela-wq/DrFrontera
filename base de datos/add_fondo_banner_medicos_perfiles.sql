-- Script para agregar campos de fondo y banner personalizados a la tabla medicos_perfiles
-- Ejecutar este script en la base de datos

ALTER TABLE `medicos_perfiles` 
ADD COLUMN `fondo_personalizado` VARCHAR(255) NULL DEFAULT NULL AFTER `video_reel`,
ADD COLUMN `banner_personalizado` VARCHAR(255) NULL DEFAULT NULL AFTER `fondo_personalizado`;

-- Verificar que las columnas se agregaron correctamente
-- DESCRIBE medicos_perfiles;


