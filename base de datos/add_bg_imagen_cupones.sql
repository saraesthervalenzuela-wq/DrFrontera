-- Agregar campo de imagen de fondo para cupones
-- Este campo permitirá mostrar una imagen de fondo relacionada con el cupón

ALTER TABLE `cupones`
ADD COLUMN `bg_imagen` varchar(500) DEFAULT NULL AFTER `imagen`;
