-- Agregar el rol de Dentista
INSERT INTO roles (id, nombre, descripcion) 
VALUES (5, 'dentista', 'Profesional de la salud dental con acceso a gestión de consultorio dental y perfil público.')
ON DUPLICATE KEY UPDATE nombre='dentista', descripcion='Profesional de la salud dental con acceso a gestión de consultorio dental y perfil público.';
