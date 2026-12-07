-- PARCIAL 2 - MÓDULO DE NOTIFICACIONES Y ALERTAS
-- Crea las tablas notificacion y configuracion. Correr una sola vez en la base "original".

CREATE TABLE `notificacion` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `mensaje` varchar(255) NOT NULL,
  `destino_perfil` int(11) NOT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_lectura` datetime DEFAULT NULL,
  `referencia` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `destino_perfil` (`destino_perfil`),
  KEY `referencia` (`referencia`),
  CONSTRAINT `notificacion_ibfk_1` FOREIGN KEY (`destino_perfil`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- referencia: qué cosa disparó el aviso (ej. 'venta_15', 'stock_3', 'caja_24').
-- Sirve para no repetir el mismo aviso mientras siga sin leer.

CREATE TABLE `configuracion` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave` varchar(50) NOT NULL,
  `valor` varchar(150) NOT NULL,
  `descripcion` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
('stock_minimo', '10', 'Stock mínimo de materia prima (avisa si queda menos)'),
('venta_desvios', '3', 'Venta inusual: cantidad de desvíos sobre el promedio'),
('venta_minimo_historial', '5', 'Venta inusual: ventas necesarias para calcular el promedio'),
('caja_horas', '12', 'Horas que una caja puede estar abierta'),
('telegram_token', '', 'Token del bot de Telegram (vacío = no manda)'),
('telegram_chat_id', '', 'Chat de Telegram que recibe los avisos');
