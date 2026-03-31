-- Agregar campo max_imagenes_galeria a la tabla medicos_perfiles
ALTER TABLE medicos_perfiles 
ADD COLUMN max_imagenes_galeria INT(11) DEFAULT 3 
AFTER galeria_imagenes;

-- Actualizar registros existentes para que tengan el valor por defecto
UPDATE medicos_perfiles 
SET max_imagenes_galeria = 3 
WHERE max_imagenes_galeria IS NULL;
