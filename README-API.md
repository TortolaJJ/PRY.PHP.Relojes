# API REST de productos en PHP puro

Guía para la profesora y para el alumnado de 2º DAW (DWES).

## 1. Qué hemos añadido

Un único archivo nuevo, sin tocar nada del proyecto:

```
public/
└── api/
    └── productos.php   ← la API
```

La API **reutiliza** las clases que ya existen en el proyecto:

| Clase | Para qué la usa la API |
|---|---|
| `Config::getInstance()->db` | Conexión PDO (Singleton) |
| `ProductosService` | `findAllWithCategoryName()`, `findById()`, `save()`, `update()`, `deleteById()` |
| `UsersService` | `authenticate()` para comprobar usuario y contraseña |
| `Producto` / `User` | Modelos con `__get` / `__set` |

**Idea clave para clase:** la web y la API usan la misma lógica (servicios y modelos). Solo cambia la *presentación*: la web devuelve **HTML** y la API devuelve **JSON**.

> La API sigue la estructura del proyecto: páginas en `public/` y clases en `src/`. Como está en `public/api/`, la raíz del proyecto queda dos niveles por encima (`__DIR__ . '/../../'`).

## 2. Endpoints

Los permisos son los mismos que en la web (tabla de «1. Objetivo del Proyecto»).

| Método | URL | Acción | Permiso | Respuesta correcta |
|---|---|---|---|---|
| GET | `/api/productos.php` | Listar todos | Invitado | 200 + array JSON |
| GET | `/api/productos.php?buscar=nike` | Listar filtrando por marca/modelo | Invitado | 200 |
| GET | `/api/productos.php?id=3` | Ver uno | USER o ADMIN | 200 / 404 |
| POST | `/api/productos.php` | Crear | ADMIN | 201 + producto creado (con su `id`) |
| PUT | `/api/productos.php?id=3` | Modificar (todos los campos) | ADMIN | 200 |
| DELETE | `/api/productos.php?id=3` | Eliminar | ADMIN | 204 (sin cuerpo) |

### Formato del JSON para POST y PUT

```json
{
  "marca": "Puma",
  "modelo": "Speed",
  "descripcion": "Zapatilla de running",
  "precio": 49.90,
  "stock": 7,
  "categoria_id": "d69cf3db-b77d-4181-b3cd-5ca8107fb6a9"
}
```

`marca`, `modelo`, `precio` y `stock` son obligatorios. `descripcion` y `categoria_id` son opcionales.

## 3. Códigos de estado HTTP que usa la API

| Código | Significado | Cuándo aparece |
|---|---|---|
| 200 OK | Todo bien | GET y PUT correctos |
| 201 Created | Recurso creado | POST correcto |
| 204 No Content | Hecho, sin nada que devolver | DELETE correcto |
| 400 Bad Request | Petición mal formada | JSON inválido, id no numérico, falta el id |
| 401 Unauthorized | No autenticado | Ver detalle, crear, modificar o eliminar sin credenciales o con contraseña incorrecta |
| 403 Forbidden | Autenticado pero sin permisos | Usuario USER intentando crear, modificar o eliminar |
| 404 Not Found | No existe | Producto inexistente |
| 405 Method Not Allowed | Método no soportado | OPTIONS, etc. (y PATCH si no lo has programado) |
| 422 Unprocessable Entity | Datos no válidos | Falla la validación (es el mismo código que usará Laravel) |
| 500 Internal Server Error | Error del servidor | Fallo de BD u otro error inesperado |

## 4. Cómo funciona el código, paso a paso

1. **Rutas y `require_once`**: carga el autoload de Composer, `Config` y los servicios.
2. **Cabecera** `Content-Type: application/json`: avisa al cliente de que la respuesta es JSON.
3. **Funciones auxiliares**:
   - `responder($codigo, $datos)`: pone el código con `http_response_code()`, hace `json_encode()` y termina.
   - `productoToArray()`: convierte el objeto `Producto` en un array. Hace falta porque `json_encode()` **no ve las propiedades privadas**.
   - `leerJson()`: lee el cuerpo con `file_get_contents('php://input')`. **Importante:** cuando el cliente envía JSON, `$_POST` llega vacío.
   - `validarProducto()`: devuelve un array de errores por campo.
   - `autenticar()`: autenticación **HTTP Basic** (`$_SERVER['PHP_AUTH_USER']` y `PHP_AUTH_PW`) con `UsersService::authenticate()`. Devuelve el `User` o responde 401.
   - `exigirAdmin()`: comprueba que el `User` tenga el rol `ADMIN`; si no, responde 403.
4. **Servicios**: los mismos objetos que usa `index.php`.
5. **Método e id**: `$_SERVER['REQUEST_METHOD']` y `$_GET['id']` validado con `filter_var()`.
6. **Enrutador** (`switch`): cada método HTTP es una operación del CRUD.
7. **`try/catch` general**: si algo falla, se responde 500 **sin mostrar el error interno** (seguridad).

### ¿Por qué HTTP Basic y no la sesión?

Una API REST es **sin estado** (*stateless*): cada petición lleva sus credenciales y no depende de una sesión ni de cookies. Así se puede probar fácilmente con REST Client o `curl`. En Laravel, este papel lo hará **Sanctum** con tokens.

> Basic Auth envía usuario y contraseña en cada petición (en Base64, que **no es cifrado**). En producción solo debe usarse con **HTTPS**.

## 5. Probar la API

URL base con el entorno Docker del proyecto: `http://localhost:8080/api/productos.php`

### Con curl (Windows: usar `curl.exe` en PowerShell)

```bash
# Listar
curl http://localhost:8080/api/productos.php

# Buscar
curl "http://localhost:8080/api/productos.php?buscar=nike"

# Ver uno (requiere login)
curl -u user:User1 "http://localhost:8080/api/productos.php?id=1"

# Crear (admin)
curl -u admin:Admin1 -X POST http://localhost:8080/api/productos.php \
  -H "Content-Type: application/json" \
  -d '{"marca":"Puma","modelo":"Speed","precio":49.9,"stock":7}'

# Modificar (admin)
curl -u admin:Admin1 -X PUT "http://localhost:8080/api/productos.php?id=6" \
  -H "Content-Type: application/json" \
  -d '{"marca":"Puma","modelo":"Speed 2","precio":59.9,"stock":3}'

# Eliminar (admin)
curl -u admin:Admin1 -X DELETE "http://localhost:8080/api/productos.php?id=6"
```

Usuarios de prueba del `init.sql`: `admin` / `Admin1` (rol ADMIN) y `user` / `User1` (solo USER, para comprobar el 403).

### Con REST Client (VS Code)

Instalad la extensión **REST Client** (Huachao Mao), abrid `api-productos.http` y pulsad **Send Request** encima de cada petición. Lanzad primero la 08 (crear): las de modificar y eliminar usan su id con `{{nuevo.response.body.$.id}}`.

## 6. Notas para adaptar al proyecto de cada alumno

- Los nombres de las propiedades del modelo (`marca`, `modelo`, `categoriaId`, `categoriaNombre`, `createdAt`...) son los del enunciado. Si un alumno ha usado otros, debe cambiarlos en `productoToArray()` y en los bloques POST/PUT.
- En POST se usa `new Producto()` sin parámetros: el constructor del modelo debe tener todos sus parámetros con valor por defecto (como en el ejemplo de `Categoria`).
- En la versión base, `DELETE` borra el registro pero **no** la imagen subida (`delete.php` sí lo hace). Borrarla es la ampliación 2.
- Si `PHP_AUTH_USER` llega vacío en algún servidor (por ejemplo, PHP-FPM), se puede añadir a `public/.htaccess`:
  `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`
  En la imagen `php:8.2-apache` del Docker del proyecto funciona sin cambios.

## 7. Ampliaciones

Obligatorias (forman parte de la nota):

1. Añadir `PATCH` para modificar solo algunos campos (por ejemplo, el stock).
2. Borrar la imagen física al hacer DELETE.
3. Crear `api/categorias.php` con GET (listado y `?nombre=`).
4. URLs "bonitas" (`/api/productos/3`) con `.htaccess` y `mod_rewrite`.

Voluntarias (JavaScript, módulo Desarrollo Web en Entorno Cliente; no forman parte de la nota de DWES):

5. Un cliente JavaScript con `fetch()` que consuma la API (`cliente-api.html`).
6. Una app para el móvil que use la API (`app-movil.html`).

Las soluciones (código completo y ampliaciones) se publican en Aules, en un recurso aparte, después de la fecha de entrega.
