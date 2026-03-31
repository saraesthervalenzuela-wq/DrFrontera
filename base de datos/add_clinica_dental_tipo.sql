-- Script para agregar el tipo "Clínica Dental" al ENUM de la tabla instituciones
-- Ejecutar este script en la base de datos

ALTER TABLE `instituciones` 
MODIFY COLUMN `tipo` ENUM('Centro Médico','Cirugia Plastica','Clínica','Clínica Dental','Consultorio','Consultorio dental','Cosmiatra','Farmacia','Fisioterapeuta','Ginecología','Hospital','Hotel','Insumos Médicos','Laboratorio','Laboratorio Clinico','Medical Spa','Oftalmologo','Veterinaria') NOT NULL DEFAULT 'Clínica';

-- Verificar que el tipo se agregó correctamente
-- DESCRIBE instituciones;




