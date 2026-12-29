# Dependencias

El proyecto **no usa Composer, npm ni entornos virtuales**: no hay paquetes que instalar.

| Dependencia | Versión | Para qué |
|---|---|---|
| PHP | 8.2 o superior (probado con 8.5.9) | Lenguaje del proyecto |
| Extensiones de PHP | `pdo_mysql`, `mbstring`, `curl` | Base de datos, textos en español y conexión con Gemini |
| Extensión `pdo_sqlite` | Solo para las pruebas | Base de datos temporal en memoria |
| MariaDB / MySQL | MariaDB 10.4+ (probado con 13.1.2) | Base de datos |
| Navegador | Actual | Tienda, panel y chat |

**Desde internet (CDN):** Bootstrap, iconos y tipografías. Sin internet la tienda abre, pero cambia su aspecto.

**Opcional:** clave de Google Gemini. Sin clave, el chat responde con reglas y búsqueda.
Para activarla, copie `config/config.local.example.php` como `config/config.local.php` y escriba la clave.
Ese archivo no se incluye en la entrega.
