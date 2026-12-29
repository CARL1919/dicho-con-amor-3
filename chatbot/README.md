# Asistente virtual «Dicho con Amor» — Chatbot POO en PHP nativo

Chatbot de la tienda de flores y regalos **Dicho con Amor** (Puno, Perú).
Está hecho en **PHP 8.3+ nativo** (sin Laravel ni Symfony) con **arquitectura en 4 capas** y
**patrones de diseño GoF**, según la guía del curso *SIS206 – Programación Orientada a Objetos II*.

| | |
|---|---|
| Clases e interfaces | **88** (19 dominio · 14 contratos · 23 manejadores · 25 infraestructura · 7 aplicación) |
| Pruebas automáticas | **48**, sin internet ni base de datos: `php chatbot/tests/run.php` |
| IA | Google Gemini (opcional), detrás de la interfaz `ProveedorIA` |
| Seguridad | CSRF, límites de uso, SQL preparado, clave fuera del código, datos sensibles enmascarados |

---

> 📘 Diagramas UML en `docs/diagramas/`.

## 1. Instalación (XAMPP en Windows)

1. Copiar el proyecto en `C:\xampp\htdocs\dicho-con-amor`.
2. Crear la base de datos `dicho_con_amor_ia` (utf8mb4) en phpMyAdmin e importar `config/dicho_con_amor.sql`.
3. Copiar `config/config.local.example.php` → `config/config.local.php` y pegar la clave de Gemini.
   *Sin clave el chatbot igual funciona: responde con reglas y búsqueda.*
4. Abrir `http://localhost/dicho-con-amor/` y pulsar el botón del chat 💬.
5. Panel de analítica del bot: `http://localhost/dicho-con-amor/admin/chatbot.php`.
6. Pruebas: `C:\xampp\php\php.exe chatbot\tests\run.php`.

> 🔒 `config/config.local.php` está en `.gitignore`: **la clave nunca va al repositorio, al ZIP ni al chat.**

---

## 2. Arquitectura en capas

```mermaid
flowchart TB
    subgraph P["🖥️ Presentación"]
        W["includes/chatbot_widget.php<br/>(widget JS, textContent)"]
        API["api/chatbot.php<br/>RAÍZ DE COMPOSICIÓN"]
        ADM["admin/chatbot.php<br/>(analítica)"]
    end
    subgraph A["⚙️ Aplicación — chatbot/src/Aplicacion"]
        F["ChatbotFachada"]
        FC["FabricaCadena + ConstructorCadena"]
        PR["PresentadorRespuesta"]
    end
    subgraph D["💎 Dominio — Dominio · Contratos · Manejadores"]
        M["Mensaje · Respuesta · Conversacion · Producto …"]
        CH["Cadena de 19 manejadores"]
        I["14 interfaces"]
    end
    subgraph INF["🔌 Infraestructura — chatbot/src/Infraestructura"]
        G["GeminiAdapter → ClienteHttpCurl"]
        R["Repositorios PDO (MariaDB)"]
        S["Sesión · Limitadores · Reloj"]
    end
    W -- "fetch POST JSON + CSRF" --> API
    API --> F --> CH
    F --> PR
    CH --> I
    G -. implementa .-> I
    R -. implementa .-> I
    S -. implementa .-> I
```

**Regla de dependencia:** las flechas apuntan hacia el dominio. El dominio **no conoce** PDO, cURL, `$_SESSION`
ni Gemini: solo interfaces. El único archivo que hace `new` de clases concretas es **`api/chatbot.php`**.

| Carpeta | Contenido |
|---|---|
| `src/Dominio` | Value Objects y entidades inmutables: `Mensaje`, `Respuesta`, `Producto`, `Pedido`, `Conversacion`, enum `Intencion` … |
| `src/Contratos` | 14 interfaces pequeñas (máx. 2 métodos): `Manejador`, `ProveedorIA`, `RepositorioProductos`, `Limitador`, `ClienteHttp` … |
| `src/Manejadores` | Los eslabones de la cadena: `ManejadorSaludo`, `ManejadorPedido`, `ManejadorIA`, `ManejadorRespaldo` … |
| `src/Infraestructura` | Implementaciones reales (PDO, cURL, sesión, archivos) y dobles de prueba (memoria) |
| `src/Aplicacion` | `ChatbotFachada`, `FabricaCadena`, `ConstructorCadena`, `PresentadorRespuesta`, `Autocargador` |
| `tests/` | `run.php` (48 pruebas), `Ejecutor.php`, `Escenario.php` (`HttpFalso`) |

---

## 3. Diagrama de clases (núcleo)

```mermaid
classDiagram
    direction LR
    class Manejador {
        <<interface>>
        +establecerSiguiente(Manejador) Manejador
        +manejar(Mensaje, Conversacion) Respuesta?
    }
    class ManejadorBase {
        <<abstract>>
        +manejar() final
        #puedeManejar()* bool
        #responder()* Respuesta?
        #intencion()* Intencion
    }
    class ManejadorFlujo {
        <<abstract>>
        #iniciar()*
        #continuar()*
    }
    class ManejadorInformativo { <<abstract>> }
    class ManejadorIA
    class ManejadorRespaldo
    class ManejadorPedido
    class ManejadorRecomendador
    class ManejadorHorario
    class ProveedorIA {
        <<interface>>
        +responder(SolicitudIA) RespuestaIA?
        +nombre() string
    }
    class GeminiAdapter
    class IASimulada
    class ClienteHttp { <<interface>> +postJson() }
    class ClienteHttpCurl
    class RepositorioProductos { <<interface>> +buscar() +porIds() }
    class RepositorioProductosPDO
    class RepositorioMemoria
    class ChatbotFachada { +conversar() ResultadoConversacion }
    class FabricaProveedores { +crear(config)$ ProveedorIA }

    Manejador <|.. ManejadorBase
    ManejadorBase <|-- ManejadorFlujo
    ManejadorBase <|-- ManejadorInformativo
    ManejadorBase <|-- ManejadorIA
    ManejadorBase <|-- ManejadorRespaldo
    ManejadorFlujo <|-- ManejadorPedido
    ManejadorFlujo <|-- ManejadorRecomendador
    ManejadorInformativo <|-- ManejadorHorario
    ManejadorBase o--> Manejador : siguiente
    ManejadorIA --> ProveedorIA
    ProveedorIA <|.. GeminiAdapter
    ProveedorIA <|.. IASimulada
    GeminiAdapter --> ClienteHttp
    ClienteHttp <|.. ClienteHttpCurl
    RepositorioProductos <|.. RepositorioProductosPDO
    RepositorioProductos <|.. RepositorioMemoria
    ChatbotFachada --> Manejador
    FabricaProveedores ..> GeminiAdapter : crea
```

---

## 4. Diagrama de secuencia — «¿qué diferencia hay entre el ramo de rosas y el de girasoles?»

```mermaid
sequenceDiagram
    actor C as Cliente
    participant W as Widget JS
    participant API as api/chatbot.php
    participant F as ChatbotFachada
    participant H as Cadena (Cancelar…Categoria)
    participant IA as ManejadorIA
    participant CTX as ConstructorContextoIA
    participant G as GeminiAdapter
    participant DB as RepositorioProductosPDO

    C->>W: escribe la pregunta
    W->>API: POST {mensaje} + X-CSRF-Token
    API->>API: csrfCheck() · máx. 20 000 bytes · arma dependencias
    API->>F: conversar(texto, pagina, productoId)
    F->>F: Limitador.permitir() · Mensaje::deCliente() (≤500)
    F->>F: ClasificadorConsulta → «compleja»
    F->>H: manejar(mensaje, conversación)
    H-->>H: ningún eslabón de reglas la atiende
    H->>IA: siguiente.manejar()
    IA->>CTX: construir() — productos, precios, horario, carrito
    CTX->>DB: buscar("rosas girasoles") (SQL preparado)
    IA->>G: responder(SolicitudIA)
    G->>G: POST Gemini (clave en cabecera x-goog-api-key)
    G-->>IA: RespuestaIA {texto, productos_ids}
    IA->>IA: descarta IDs que no estaban en el contexto
    IA-->>F: Respuesta (origen = ia)
    F->>F: guardar conversación · registrar (enmascarado)
    F-->>API: ResultadoConversacion
    API-->>W: JSON {texto, productos, botones, id}
    W-->>C: burbuja + tarjetas de producto (textContent)
```

---

## 5. Patrones de diseño — qué clase usa cada uno

| Patrón | Dónde | Para qué |
|---|---|---|
| **Chain of Responsibility** | `Contratos/Manejador`, `Manejadores/*`, orden en `Aplicacion/FabricaCadena` | Cada eslabón decide si atiende el mensaje o lo pasa al siguiente. Agregar una intención = agregar una clase. |
| **Template Method** | `ManejadorBase::manejar()` (`final`), `ManejadorFlujo::responder()` | El algoritmo fijo (¿puedo? → responder → marcar intención → si no, siguiente) y los pasos variables en las subclases. |
| **Adapter** | `Infraestructura/GeminiAdapter` | Traduce `ProveedorIA` al JSON de la API de Gemini (reintentos, modelo de respaldo, esquema JSON). |
| **Strategy** | `ProveedorIA` (Gemini / Simulada), `Limitador` (Sesión / Archivo / Memoria) | Se cambia el comportamiento sin tocar a quien lo usa. |
| **Factory** | `FabricaProveedores::crear()`, `FabricaCadena::crear()` | Centraliza qué clase concreta se crea según la configuración. |
| **Repository** | `RepositorioProductosPDO`, `RepositorioPedidosPDO`, `RepositorioPromocionesPDO` (+ versiones en memoria) | El dominio pide productos sin saber que hay SQL. |
| **Facade** | `Aplicacion/ChatbotFachada` | Un solo método `conversar()` esconde límite, validación, cadena, sesión y registro. |
| **Builder** | `Aplicacion/ConstructorCadena`, `Dominio/ConstructorContextoIA` | Arma objetos complejos paso a paso (la cadena, el contexto de la IA). |
| **Null Object** | `ManejadorRespaldo`, `IASimulada(null)` | Siempre hay una respuesta; sin clave de IA el bot sigue funcionando. |
| **Composite** | `LimitadorCompuesto` | Varios limitadores (sesión + IP) se usan como uno. |
| **Value Object** | `Mensaje`, `Respuesta`, `Producto`, `FiltroProductos`, `EstadoFlujo` … | Inmutables y autovalidados (`readonly`, «con…» devuelve una copia). |
| **Inyección de dependencias** | Constructores de todas las clases; raíz en `api/chatbot.php` | Nada se crea por dentro: todo llega por constructor → se prueba con dobles. |

### Pilares de la POO

* **Encapsulamiento** — `Mensaje` tiene constructor privado; solo se crea con `Mensaje::deCliente()` que valida (vacío, máx. 500).
* **Abstracción** — 14 interfaces; `ManejadorIA` no sabe si habla con Gemini o con un simulador.
* **Herencia** — `ManejadorBase` → `ManejadorFlujo` → `ManejadorPedido` / `ManejadorRecomendador`.
* **Polimorfismo** — la fachada llama `manejar()` sin saber qué manejador responde; `permitir()` en cualquier limitador.

### SOLID

* **S** — cada manejador atiende **una** intención; `PresentadorRespuesta` solo convierte a JSON.
* **O** — nueva intención = nueva clase + una línea en `FabricaCadena`; no se modifica ninguna otra.
* **L** — `RepositorioMemoria` sustituye a `RepositorioProductosPDO` en las pruebas sin romper nada.
* **I** — ninguna interfaz tiene más de 2 métodos (`RepositorioProductos` y `CatalogoProductos` separados).
* **D** — `ManejadorIA` depende de `ProveedorIA` (abstracción), no de `GeminiAdapter`.

---

## 6. Seguridad

| Riesgo | Medida | Archivo |
|---|---|---|
| Clave filtrada | En `config.local.php` (ignorado por Git); viaja en la cabecera `x-goog-api-key` | `GeminiAdapter.php`, `.gitignore` |
| Inyección SQL | Solo consultas preparadas con `?` (probado con `rosas'; DROP TABLE productos;--`) | `RepositorioProductosPDO.php` |
| XSS | El widget pinta todo con `textContent`, nunca `innerHTML` con datos | `includes/chatbot_widget.php` |
| CSRF | Token de sesión en la cabecera `X-CSRF-Token` | `api/chatbot.php` |
| Abuso / costos | 30 msj/min por sesión + 60/min por IP + 300 consultas IA/día por IP | `LimitadorCompuesto`, `LimitadorArchivo` |
| Fuerza bruta de pedidos | 5 verificaciones/10 min; comparación `hash_equals` de 4 dígitos | `ManejadorPedido`, `RepositorioPedidosPDO` |
| Datos personales | Teléfonos enmascarados `••••••`, mensajes sensibles no se guardan, sesión como hash | `RegistroMensajesPDO.php` |
| Alucinaciones | Contexto con datos reales; se descartan IDs inventados; «NO CONFIGURADO» si falta un dato; derivación a WhatsApp | `ConstructorContextoIA`, `ManejadorIA` |
| Entradas enormes | Lectura máx. 20 000 bytes; `Mensaje` máx. 500 caracteres | `api/chatbot.php`, `Mensaje.php` |

---

## 7. Pruebas automáticas

```text
C:\xampp\php\php.exe chatbot\tests\run.php

1. Dominio ......................... 8 pruebas
2. Cadena de responsabilidad ...... 21 pruebas
3. GeminiAdapter con HttpFalso ...... 7 pruebas
4. PDO (SQLite :memory:) y seguridad 12 pruebas
Resultado: 48 de 48 correctas, 0 con falla
```

Las pruebas usan **la misma cadena que producción** (`FabricaCadena::crear`) pero con dobles en memoria
(`RepositorioMemoria`, `IASimulada`, `RelojFijo`, `HttpFalso`), gracias a la inyección de dependencias.

---

## 8. Cómo agregar una nueva intención (ejemplo para la exposición)

1. Crear `src/Manejadores/ManejadorNovedades.php` que extienda `ManejadorInformativo`.
2. Definir `PALABRAS`, `intencion()` y `responder()`.
3. Agregar `->agregar(new ManejadorNovedades(...))` en `FabricaCadena` (antes de `ManejadorIA`).
4. Escribir su prueba en `tests/run.php`.

Ninguna otra clase cambia → **principio Abierto/Cerrado**.
