-- Script para agregar campo de máximo de imágenes en galería a la tabla instituciones
-- Ejecutar este script en la base de datos

ALTER TABLE `instituciones` 
ADD COLUMN `max_imagenes_galeria` INT(11) DEFAULT 3 AFTER `galeria_fotos`;

-- Verificar que la columna se agregó correctamente
-- DESCRIBE instituciones;

