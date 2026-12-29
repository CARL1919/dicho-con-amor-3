-- Registro de conversaciones del asistente virtual (fase 3).
-- La clase RegistroConversacion crea esta tabla automáticamente si no existe;
-- este archivo sirve para crearla a mano o documentarla.

CREATE TABLE IF NOT EXISTS `chatbot_mensajes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sesion` char(16) NOT NULL COMMENT 'Hash corto y anónimo de la sesión del visitante',
  `mensaje` varchar(300) NOT NULL DEFAULT '' COMMENT 'Mensaje del cliente (datos sensibles enmascarados)',
  `mensaje_norm` varchar(300) NOT NULL DEFAULT '' COMMENT 'Mensaje normalizado para agrupar preguntas frecuentes',
  `respuesta` text DEFAULT NULL,
  `origen` varchar(20) NOT NULL DEFAULT 'reglas' COMMENT 'reglas | ia | busqueda | respaldo | error',
  `intencion` varchar(60) DEFAULT NULL COMMENT 'Manejador que respondió (Horario, Pedido, IA, ...)',
  `motor` varchar(40) DEFAULT NULL COMMENT 'Modelo de IA usado',
  `productos` varchar(120) DEFAULT NULL COMMENT 'IDs de productos mostrados',
  `es_boton` tinyint(1) NOT NULL DEFAULT 0,
  `pagina` varchar(120) DEFAULT NULL,
  `tiempo_ms` int(11) DEFAULT NULL,
  `util` tinyint(1) DEFAULT NULL COMMENT 'Valoración del cliente: 1 útil, 0 no útil',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fecha` (`created_at`),
  KEY `idx_origen` (`origen`),
  KEY `idx_sesion` (`sesion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
