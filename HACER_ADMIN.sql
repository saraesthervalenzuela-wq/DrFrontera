-- Script para hacer un usuario administrador
-- Doctor Frontera - Chat con IA

-- ============================================
-- OPCIÓN 1: Si conoces el ID del usuario
-- ============================================

-- Cambiar el número 1 por tu ID de usuario
UPDATE usuarios 
SET rol_id = 1, 
    tipo_usuario = 'admin' 
WHERE id = 1;

-- ============================================
-- OPCIÓN 2: Si conoces el email del usuario
-- ============================================

-- Cambiar 'tu-email@ejemplo.com' por tu email
UPDATE usuarios 
SET rol_id = 1, 
    tipo_usuario = 'admin' 
WHERE email = 'tu-email@ejemplo.com';

-- ============================================
-- OPCIÓN 3: Ver todos los usuarios
-- ============================================

-- Ver lista de usuarios con sus roles actuales
SELECT id, nombre, apellido, email, rol_id, tipo_usuario 
FROM usuarios 
ORDER BY id DESC 
LIMIT 10;

-- ============================================
-- OPCIÓN 4: Hacer admin al primer usuario
-- ============================================

-- Hacer admin al usuario con ID más bajo (primer registrado)
UPDATE usuarios 
SET rol_id = 1, 
    tipo_usuario = 'admin' 
WHERE id = (SELECT MIN(id) FROM (SELECT id FROM usuarios) AS temp);

-- ============================================
-- VERIFICAR CAMBIOS
-- ============================================

-- Ver usuarios administradores
SELECT id, nombre, apellido, email, rol_id, tipo_usuario 
FROM usuarios 
WHERE rol_id = 1 OR tipo_usuario = 'admin';

-- ============================================
-- NOTA IMPORTANTE
-- ============================================
-- Después de ejecutar estas consultas:
-- 1. Cierra sesión en el sitio
-- 2. Vuelve a iniciar sesión
-- 3. Refresca la página (Ctrl+Shift+R)
-- 4. Abre el widget de soporte
-- 5. ✅ Deberías ver el botón "Chat con IA" 🤖


