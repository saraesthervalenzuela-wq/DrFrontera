-- Script para crear la tabla de horarios de instituciones
-- Esta tabla almacena los horarios disponibles de cada institución

CREATE TABLE IF NOT EXISTS `instituciones_horarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `institucion_id` int(11) NOT NULL,
  `dia_semana` tinyint(1) NOT NULL COMMENT '0=Domingo, 1=Lunes, ..., 6=Sábado',
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_institucion_dia` (`institucion_id`, `dia_semana`),
  KEY `idx_activo` (`activo`),
  CONSTRAINT `fk_instituciones_horarios_institucion` FOREIGN KEY (`institucion_id`) REFERENCES `instituciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




