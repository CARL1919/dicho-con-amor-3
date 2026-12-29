-- Dicho con Amor 3 · Esquema completo y datos de prueba anonimizados (MariaDB 10.4+ / MySQL 8)
-- Importar en una base vacía. ATENCIÓN: borra y vuelve a crear las 16 tablas.
-- Dicho con Amor 3: base de datos completa (sin pedidos, chats ni datos de clientes)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
SET TIME_ZONE='+00:00';
DROP TABLE IF EXISTS `auditoria`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `auditoria` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` text NOT NULL,
  `tabla_afectada` varchar(50) DEFAULT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `datos_antes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_antes`)),
  `datos_despues` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_despues`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `categorias`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `padre_id` int(11) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `nombre_en` varchar(100) DEFAULT NULL,
  `icono` varchar(50) DEFAULT 'bi-grid',
  `orden` tinyint(4) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `padre_id` (`padre_id`),
  CONSTRAINT `fk_categorias_padre` FOREIGN KEY (`padre_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `categorias` VALUES
(1,NULL,'Artesanía','Handicrafts','bi-gem',0,0),
(2,NULL,'Textiles','Textiles','bi-scissors',0,0),
(3,NULL,'Alimentos','Food','bi-basket',0,0),
(4,NULL,'Bebidas','Beverages','bi-cup-hot',0,0),
(5,NULL,'Joyería','Jewelry','bi-award',0,0),
(6,NULL,'Cerámica','Ceramics','bi-circle',0,0),
(7,NULL,'Instrumentos','Instruments','bi-music-note',0,0),
(8,NULL,'Souvenirs','Souvenirs','bi-gift',0,0),
(9,NULL,'Flores','Flowers','bi-flower1',1,1),
(10,NULL,'Chocofresas','Chocolate strawberries','bi-heart',2,1),
(11,NULL,'Peluches y regalos','Plush & gifts','bi-gift',3,1);
DROP TABLE IF EXISTS `chatbot_mensajes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `chatbot_mensajes` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `configuracion`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(80) NOT NULL,
  `valor` text DEFAULT NULL,
  `tipo` varchar(20) DEFAULT 'text',
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `configuracion` VALUES
(1,'nombre_tienda','Tienda MYPE Puno','text','Nombre de la tienda'),
(2,'descripcion_es','Artesanías y productos del Altiplano peruano','text','Descripción en español'),
(3,'descripcion_en','Handicrafts and products from the Peruvian Altiplano','text','Descripción en inglés'),
(4,'moneda','PEN','text','Moneda (ISO 4217)'),
(5,'simbolo_moneda','S/','text','Símbolo de moneda'),
(6,'whatsapp','','text','WhatsApp sin + ni espacios'),
(7,'email','contacto@example.com','text','Correo de contacto'),
(8,'direccion','Jr. Lima 123, Puno, Perú','text','Dirección física'),
(9,'facebook','','text','URL de Facebook'),
(10,'instagram','','text','URL de Instagram'),
(11,'tiktok','','text','URL de TikTok'),
(12,'youtube','','text','URL de YouTube'),
(13,'meta_title','Tienda MYPE Puno — Artesanías','text','Título SEO'),
(14,'meta_description','Compra artesanías y productos auténticos del Altiplano peruano','text','Meta descripción SEO'),
(15,'productos_por_pagina','12','number','Productos por página en catálogo'),
(16,'envio_gratis_desde','150','number','Monto mínimo para envío gratis (0=no aplica)');
DROP TABLE IF EXISTS `media_videos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `media_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) DEFAULT NULL,
  `tipo` enum('youtube','tiktok','otro') NOT NULL DEFAULT 'youtube',
  `url_original` text NOT NULL,
  `embed_id` varchar(100) DEFAULT NULL,
  `titulo` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `seccion` varchar(50) DEFAULT 'general' COMMENT 'general, producto, banner, promocion',
  `orden` tinyint(4) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `fk_media_videos_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

DROP TABLE IF EXISTS `pedido_items`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `pedido_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pedido_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `nombre_producto` varchar(200) DEFAULT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `pedido_id` (`pedido_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `fk_pedido_items_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pedido_items_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `pedidos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `promocion_id` int(11) DEFAULT NULL,
  `nombre_cliente` varchar(150) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `direccion_entrega` text DEFAULT NULL,
  `estado` enum('pendiente','confirmado','preparando','enviado','entregado','cancelado') DEFAULT 'pendiente',
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `descuento` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `metodo_pago` varchar(30) DEFAULT 'whatsapp',
  `notas` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `promocion_id` (`promocion_id`),
  CONSTRAINT `fk_pedidos_promocion` FOREIGN KEY (`promocion_id`) REFERENCES `promociones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `permisos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `permisos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `modulo` varchar(50) NOT NULL,
  `accion` varchar(50) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_perm` (`modulo`,`accion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `permisos` VALUES
(1,'productos','ver','Ver listado de productos'),
(2,'productos','crear','Crear nuevos productos'),
(3,'productos','editar','Editar productos existentes'),
(4,'productos','eliminar','Eliminar productos'),
(5,'productos','precio','Modificar precios y stock'),
(6,'categorias','ver','Ver categorías'),
(7,'categorias','crear','Crear categorías'),
(8,'categorias','editar','Editar categorías'),
(9,'categorias','eliminar','Eliminar categorías'),
(10,'fotos','subir','Subir fotografías'),
(11,'videos','ver','Ver sección de videos'),
(12,'videos','subir','Subir/enlazar videos'),
(13,'videos','editar','Editar datos de videos'),
(14,'pedidos','ver','Ver listado de pedidos'),
(15,'pedidos','estado','Cambiar estado de pedidos'),
(16,'promociones','ver','Ver promociones y cupones'),
(17,'promociones','crear','Crear promociones'),
(18,'promociones','editar','Editar promociones'),
(19,'usuarios','ver','Ver gestión de usuarios'),
(20,'usuarios','crear','Crear nuevos usuarios'),
(21,'usuarios','editar','Editar y asignar roles'),
(22,'diseno','ver','Ver configuración de diseño'),
(23,'diseno','cambiar','Cambiar tema activo'),
(24,'config','ver','Ver configuración general'),
(25,'config','editar','Editar configuración general'),
(26,'auditoria','ver','Ver registro de auditoría');
DROP TABLE IF EXISTS `producto_imagenes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `producto_imagenes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `url` varchar(255) NOT NULL,
  `orden` tinyint(4) DEFAULT 0,
  `es_principal` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `fk_producto_imagenes_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

DROP TABLE IF EXISTS `productos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) DEFAULT NULL,
  `nombre` varchar(200) NOT NULL,
  `nombre_en` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `descripcion_en` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_oferta` decimal(10,2) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `imagen_principal` varchar(255) DEFAULT NULL,
  `peso` varchar(50) DEFAULT NULL,
  `slug` varchar(220) DEFAULT NULL,
  `es_destacado` tinyint(1) DEFAULT 0,
  `es_nuevo` tinyint(1) DEFAULT 1,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `fk_productos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `productos` VALUES
(1,1,'Chullu andino tejido a mano','Handwoven Andean Chullu','Gorro tradicional de lana de alpaca, multicolor',NULL,45.00,NULL,20,NULL,NULL,NULL,1,1,0,'2026-12-10 19:54:51'),
(2,2,'Manta de alpaca 150×180','Alpaca blanket 150×180','Manta fina 100% alpaca, varios diseños',NULL,120.00,NULL,15,NULL,NULL,NULL,1,1,0,'2026-12-10 19:54:51'),
(3,3,'Quinua orgánica 1kg','Organic quinoa 1kg','Quinua blanca certificada del Altiplano',NULL,18.00,NULL,50,NULL,NULL,NULL,0,1,0,'2026-12-10 19:54:51'),
(4,5,'Collar de plata con turquesa','Silver and turquoise necklace','Plata 925 con piedra turquesa natural',NULL,85.00,NULL,10,NULL,NULL,NULL,1,1,0,'2026-12-10 19:54:51'),
(5,8,'Réplica Puerta del Sol','Gate of the Sun replica','Réplica artesanal de cerámica pintada a mano',NULL,35.00,NULL,30,NULL,NULL,NULL,1,1,0,'2026-12-10 19:54:51'),
(6,9,'Ramo de rosas rojas con girasol','Red roses and sunflower bouquet','Doce rosas rojas alrededor de un girasol, con gypsophila (nube) y papel rosado. Ideal para aniversarios, enamorados o para decir te quiero.','Twelve red roses around a sunflower, with baby\'s breath and pink wrapping.',95.00,NULL,12,'public/img/prod-rosas-girasol.jpg',NULL,'flor-ramo-rosas-girasol',1,0,1,'2026-12-11 04:41:54'),
(7,9,'Ramo de girasoles con nube','Sunflower bouquet with baby\'s breath','Tres girasoles frescos con abundante gypsophila (nube) en papel kraft y cinta blanca. Alegre y perfecto para cumpleaños, graduaciones o para mamá.','Three fresh sunflowers with baby\'s breath in kraft paper.',70.00,NULL,7,'public/img/prod-girasoles.jpg',NULL,'flor-ramo-girasoles',1,0,1,'2026-12-11 04:41:54'),
(8,9,'Arreglo de cumpleaños con rosas y globo','Birthday arrangement with roses and balloon','Caja personalizada con el nombre de quien cumple, rosas color melón, mini rosas, tarjeta y globo \"Feliz cumpleaños\". El regalo de cumpleaños más completo.','Personalized box with roses, mini roses, card and a \"Happy birthday\" balloon.',110.00,NULL,7,'public/img/prod-arreglo-cumple.jpg',NULL,'flor-arreglo-cumpleanos',1,1,1,'2026-12-11 04:41:54'),
(9,10,'Bouquet de rosas y chocofresas','Roses and chocolate strawberries bouquet','Rosas naturales acompañadas de fresas bañadas en chocolate y decoradas a mano, en caja o en bouquet. Romántico y delicioso.','Fresh roses with hand-decorated chocolate-covered strawberries.',85.00,NULL,10,'public/img/prod-bouquet-choco.jpg',NULL,'flor-bouquet-rosas-chocofresas',1,0,1,'2026-12-11 04:41:54'),
(10,10,'Ramo de chocofresas','Chocolate strawberry bouquet','Fresas frescas bañadas en chocolate de leche con decoración de chocolate blanco, armadas como ramo con tarjeta de dedicatoria.','Milk-chocolate covered strawberries arranged as a bouquet, with a card.',55.00,49.00,20,'public/img/prod-chocofresas.jpg',NULL,'flor-ramo-chocofresas',0,0,1,'2026-12-11 04:41:54'),
(11,10,'Caja de chocofresas con bebida','Chocolate strawberries box with drink','Caja con nueve chocofresas bañadas en chocolate blanco y rosado, más una bebida y tarjeta. Ideal para compartir.','Box with nine pink and white chocolate strawberries, a drink and a card.',60.00,NULL,7,'public/img/prod-caja-share.jpg',NULL,'flor-caja-chocofresas-bebida',0,1,1,'2026-12-11 04:41:54'),
(12,11,'Peluche con rosas y chocolates','Teddy bear with roses and chocolates','Oso de peluche con rosas rojas, gerbera rosada, eucalipto y chocolates. Un abrazo que llega a domicilio.','Teddy bear with red roses, a pink gerbera, eucalyptus and chocolates.',130.00,115.00,5,'public/img/prod-peluche-rosas.jpg',NULL,'flor-peluche-rosas-chocolates',1,0,1,'2026-12-11 04:41:54'),
(13,11,'Combo peluche, globo y rosas','Plush, balloon and roses combo','Peluche, globo de corazón personalizado, rosas y dulces. Perfecto para aniversarios (\"Feliz 2 meses\") y fechas especiales.','Plush toy, personalized heart balloon, roses and sweets.',150.00,NULL,5,'public/img/prod-peluches.jpg',NULL,'flor-combo-peluche-globo-rosas',0,1,1,'2026-12-11 04:41:54'),
(23,11,'Peluche osito con birrete','Graduation teddy bear','Peluche individual de osito con birrete y detalles rosados. Se vende por unidad; puedes combinarlo con flores o chocolates por separado.','Individual teddy bear with graduation cap and pink details. Sold individually; flowers or chocolates can be added separately.',20.00,NULL,0,'public/img/peluche-osito-corazon.webp',NULL,'peluche-osito-birrete-individual',0,1,1,'2026-12-14 00:05:53'),
(24,11,'Peluche osito con corazón','Teddy bear with heart','Peluche individual de osito con corazón rojo y lazo. Se vende por unidad; ideal para regalar o combinar con un arreglo floral.','Individual teddy bear with a red heart and ribbon. Sold individually; ideal as a gift or with a flower arrangement.',20.00,NULL,1,'public/img/peluche-osito-birrete.webp',NULL,'peluche-osito-corazon-individual',0,1,1,'2026-12-14 00:05:53');
DROP TABLE IF EXISTS `promociones`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `promociones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(30) DEFAULT NULL,
  `tipo` enum('pct','monto','envio_gratis') NOT NULL DEFAULT 'pct',
  `valor` decimal(10,2) DEFAULT 0.00,
  `monto_minimo` decimal(10,2) DEFAULT 0.00 COMMENT 'Monto mínimo de compra para aplicar',
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `limite_usos` int(11) DEFAULT NULL COMMENT 'NULL = ilimitado',
  `usos_actuales` int(11) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `promociones` VALUES
(1,'Bienvenida 10%','BIENVENIDO10','pct',10.00,50.00,'2026-12-10 14:54:51','2027-12-10 14:54:51',100,0,1,'2026-12-10 19:54:51'),
(2,'Descuento S/20','DESC20','monto',20.00,100.00,'2026-12-10 14:54:51','2027-06-10 14:54:51',NULL,0,1,'2026-12-10 19:54:51'),
(3,'Candelaria 2025','CANDELARIA25','pct',20.00,0.00,'2025-01-24 00:00:00','2025-02-10 00:00:00',200,0,1,'2026-12-10 19:54:51');
DROP TABLE IF EXISTS `rol_permisos`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `rol_permisos` (
  `rol_id` int(11) NOT NULL,
  `permiso_id` int(11) NOT NULL,
  PRIMARY KEY (`rol_id`,`permiso_id`),
  KEY `permiso_id` (`permiso_id`),
  CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `rol_permisos` VALUES
(1,1),
(2,1),
(3,1),
(4,1),
(5,1),
(1,2),
(2,2),
(3,2),
(1,3),
(2,3),
(3,3),
(1,4),
(2,4),
(1,5),
(2,5),
(4,5),
(1,6),
(2,6),
(3,6),
(4,6),
(5,6),
(1,7),
(2,7),
(1,8),
(2,8),
(1,9),
(2,9),
(1,10),
(2,10),
(3,10),
(1,11),
(2,11),
(3,11),
(5,11),
(1,12),
(2,12),
(3,12),
(1,13),
(2,13),
(3,13),
(1,14),
(2,14),
(4,14),
(5,14),
(1,15),
(2,15),
(4,15),
(1,16),
(2,16),
(5,16),
(1,17),
(2,17),
(1,18),
(2,18),
(1,19),
(5,19),
(1,20),
(1,21),
(1,22),
(5,22),
(1,23),
(1,24),
(5,24),
(1,25),
(1,26),
(2,26),
(5,26);
DROP TABLE IF EXISTS `roles`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `nivel` tinyint(4) NOT NULL DEFAULT 5 COMMENT '1=SuperAdmin 5=Visor',
  `color_badge` varchar(7) NOT NULL DEFAULT '#64748B',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `roles` VALUES
(1,'superadmin','Control total del sistema',1,'#C8A951'),
(2,'admin','Administrador general',2,'#1F5FAD'),
(3,'editor','Editor de contenido',3,'#2E7D5A'),
(4,'vendedor','Atención a pedidos',4,'#7C3AED'),
(5,'visor','Solo lectura',5,'#64748B');
DROP TABLE IF EXISTS `sesiones_carrito`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `sesiones_carrito` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(128) NOT NULL,
  `datos_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_json`)),
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `temas_diseno`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `temas_diseno` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `color_primario` char(7) NOT NULL DEFAULT '#1B2A4A',
  `color_secundario` char(7) NOT NULL DEFAULT '#C8A951',
  `color_acento` char(7) NOT NULL DEFAULT '#2E7D5A',
  `color_texto` char(7) NOT NULL DEFAULT '#1F2937',
  `fuente_principal` varchar(50) DEFAULT 'Segoe UI',
  `fuente_titulos` varchar(50) DEFAULT 'Segoe UI',
  `logo_url` varchar(255) DEFAULT NULL,
  `banner_url` varchar(255) DEFAULT NULL,
  `preview_url` varchar(255) DEFAULT NULL,
  `es_activo` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `temas_diseno` VALUES
(1,'Marino Puno','Elegante azul marino y dorado — tema oficial','#1B2A4A','#C8A951','#2E7D5A','#1F2937','Segoe UI','Segoe UI',NULL,NULL,NULL,1),
(2,'Familiar Verde','Colores cálidos y naturales para tienda familiar','#2D5016','#F4A261','#E76F51','#1F2937','Segoe UI','Segoe UI',NULL,NULL,NULL,0),
(3,'Festivo Candelaria','Rojo y dorado festivo para fechas especiales','#7F1D1D','#FCD34D','#DC2626','#1F2937','Segoe UI','Segoe UI',NULL,NULL,NULL,0),
(4,'Moderno Oscuro','Tema oscuro minimalista premium','#111827','#6366F1','#8B5CF6','#F9FAFB','Segoe UI','Segoe UI',NULL,NULL,NULL,0);
DROP TABLE IF EXISTS `usuarios`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL DEFAULT 2,
  `avatar` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `rol_id` (`rol_id`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

INSERT INTO `usuarios` VALUES
(2,'Administrador','admin@dichoconamor.local','admin','$2y$12$ly8UBO5sth6/aTvs//z82eSpEGuNa/rb4035MGdcJ.NEFJ080thvS',1,NULL,1,'2026-12-24 11:54:21','2026-12-21 16:14:22');



-- ---------------------------------------------------------------
-- Datos de prueba ANONIMIZADOS: clientes, teléfonos y direcciones ficticios.
-- ---------------------------------------------------------------
INSERT INTO `pedidos` (`id`,`promocion_id`,`nombre_cliente`,`telefono`,`email`,`direccion_entrega`,`estado`,`subtotal`,`descuento`,`total`,`metodo_pago`,`notas`,`created_at`) VALUES
(1,NULL,'Cliente de prueba 1','900000001','cliente1@example.com','Dirección ficticia 1','entregado',140.00,0.00,140.00,'whatsapp','Pedido de ejemplo','2026-12-15 15:00:00'),
(2,NULL,'Cliente de prueba 2','900000002','cliente2@example.com','Dirección ficticia 2','preparando',60.00,0.00,60.00,'whatsapp','Pedido de ejemplo','2026-12-18 16:30:00'),
(3,2,'Cliente de prueba 3','900000003','cliente3@example.com','Dirección ficticia 3','pendiente',150.00,20.00,130.00,'whatsapp','Pedido con cupón DESC20','2026-12-20 17:45:00');
INSERT INTO `pedido_items` (`pedido_id`,`producto_id`,`nombre_producto`,`cantidad`,`precio_unitario`,`subtotal`) VALUES
(1,7,'Ramo de girasoles con nube',2,70.00,140.00),
(2,11,'Caja de chocofresas con bebida',1,60.00,60.00),
(3,13,'Combo peluche, globo y rosas',1,150.00,150.00);

SET FOREIGN_KEY_CHECKS=1;
