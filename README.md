# 🌸 Dicho con Amor — Tienda virtual de flores y regalos (Puno, Perú)

Tienda en línea en **PHP 8 nativo + MariaDB** (sin frameworks) con panel de administración y un
**asistente virtual POO con IA**. Proyecto del curso *SIS206 – Programación Orientada a Objetos II*.

**Tienda en línea:** https://floreria123.ifree.page/

Parte de una tienda anterior llamada Afrodita. Cambios: registro del pedido, control de stock, búsqueda por categoría y asistente virtual.

## Módulos

| Módulo | Archivos | Qué hace |
|---|---|---|
| Tienda | `index.php`, `catalogo.php`, `producto.php`, `carrito.php`, `pedido.php` | Catálogo, carrito en sesión, pedidos con cupones |
| Panel admin | `admin/` | Productos, categorías, pedidos, promociones, usuarios y roles, configuración, reportes |
| Asistente virtual | `chatbot/` (código POO), `api/chatbot.php`, `includes/chatbot_widget.php`, `admin/chatbot.php` | Chat con reglas + IA Gemini, recomendador, estado de pedido, analítica |
| Base | `includes/db.php` (Singleton PDO), `includes/funciones.php`, `config/` | Conexión, utilidades, configuración |

➡️ **La documentación técnica del chatbot (capas, UML, patrones, SOLID, pruebas) está en [`chatbot/README.md`](chatbot/README.md).**

> **Dependencias:** ver `DEPENDENCIAS.md`. La base se llama `dicho_con_amor_ia` y el archivo SQL es `config/dicho_con_amor.sql`.

## Instalación local (XAMPP)

1. Copiar la carpeta en `C:\xampp\htdocs\dicho-con-amor` e iniciar **Apache** y **MySQL**.
2. phpMyAdmin → crear la base **`dicho_con_amor_ia`** (cotejamiento `utf8mb4_unicode_ci`) → *Importar* el archivo SQL.
3. `config/config.local.example.php` → copiar como `config/config.local.php` y pegar la clave de Gemini.
4. Tienda: `http://localhost/dicho-con-amor/` · Panel: `http://localhost/dicho-con-amor/admin/`.
5. Pruebas del chatbot: `C:\xampp\php\php.exe chatbot\tests\run.php`.

## Despliegue en un servidor

| Opción | Tipo | ¿Sirve para este proyecto? | Costo aprox. |
|---|---|---|---|
| **Servidor propio Windows + XAMPP** | Equipo de la universidad / PC | ✅ Igual que en local; requiere IP pública o túnel y mantenerlo encendido | Gratis |
| **Hostinger / hosting compartido con Plesk o hPanel** | Hosting PHP + MySQL | ✅ **Recomendado**: subir archivos por el administrador, crear la BD e importar el SQL | ~S/ 10–15 al mes |
| **Amazon Web Services (EC2 / Lightsail)** | Servidor virtual (Linux) | ✅ Control total: instalar Apache, PHP 8.2+ y MariaDB | Capa gratuita 12 meses, luego desde ~US$ 5 al mes |
| **Vercel** | Plataforma para front-end / serverless (JS) | ⚠️ No ejecuta PHP + MySQL de forma nativa: solo para una página estática | Gratis |

**Pasos en hosting compartido (Hostinger / Plesk):**
1. Crear la base de datos y su usuario en el panel → importar el SQL con phpMyAdmin.
2. Subir el proyecto con el **Administrador de archivos** (o FTP / Git) a `public_html/`.
3. Editar `config/config.php` con el host, usuario y contraseña de la BD del hosting, y crear `config/config.local.php` con la clave.
4. Activar **HTTPS** (certificado SSL gratuito) y comprobar PHP 8.2 o superior con extensiones `pdo_mysql`, `curl`, `mbstring`.
5. No publicar los scripts locales `probar_gemini.php` y `configurar_whatsapp_local.php`.

## Versión

La versión entregada es la etiqueta `v1.0.0`. La clave de Gemini no está en el repositorio: `.gitignore` excluye `config/config.local.php`.

## Curso

Docente: Mtro. Aldo Hernán Zanabria Galvez · UNA Puno
