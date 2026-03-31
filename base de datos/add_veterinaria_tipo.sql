-- Script para agregar el tipo "Veterinaria" al ENUM de la tabla instituciones
-- Ejecutar este script para agregar la categoría de Veterinarias

ALTER TABLE instituciones 
MODIFY COLUMN tipo ENUM('Hospital','Clínica','Centro Médico','Consultorio','Cirugia Plastica','Clinica','Consultorio dental','Cosmiatra','Farmacia','Fisioterapeuta','Ginecología','Laboratorio','Laboratorio Clinico','Medical Spa','Insumos Médicos','Oftalmologo','Hotel','Veterinaria') NOT NULL DEFAULT 'Clínica';

