-- Agregar rol de Veterinario a la base de datos
-- Ejecutar este script en la base de datos

INSERT INTO roles (id, nombre, descripcion, created_at) 
VALUES (4, 'veterinario', 'Veterinario verificado', NOW())
ON DUPLICATE KEY UPDATE 
    nombre = 'veterinario',
    descripcion = 'Veterinario verificado',
    created_at = NOW();




