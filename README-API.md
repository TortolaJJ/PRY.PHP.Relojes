# API REST de productos en PHP puro – Tienda de Relojes

Documentación de la API REST desarrollada para el proyecto de tienda de relojes de 2º DAW (DWES).

## 1. Qué hemos añadido

La API permite consultar, crear, modificar y eliminar productos de la tienda mediante peticiones HTTP y respuestas JSON.

Archivos principales:

```text
public/
└── api/
    ├── productos.php
    ├── categorias.php
    └── .htaccess

api-productos.http
README-API.md
```

La API reutiliza las clases y servicios existentes en el proyecto:

| Clase | Función |
|---|---|
| `Config` | Obtener la conexión PDO mediante `getDb()` |
| `ProductosService` | Consultar, buscar, crear, modificar y eliminar productos |
| `CategoriasService` | Consultar todas las categorías y buscar por nombre |
| `UsersService` | Comprobar las credenciales de los usuarios |
| `Producto` | Representar los productos de la tienda |
| `Categoria` | Representar las categorías |

La web y la API utilizan los mismos servicios y modelos. La diferencia es que la web presenta HTML y la API devuelve JSON.

## 2. Endpoints de productos

La API utiliza identificadores UUID para los productos.

| Método | URL | Acción | Permisos | Respuesta |
|---|---|---|---|---|
| GET | `/api/productos.php` | Listar productos | Invitado | 200 |
| GET | `/api/productos.php?buscar=casio` | Buscar por marca o modelo | Invitado | 200 |
| GET | `/api/productos.php?id=UUID` | Consultar un producto | USER o ADMIN | 200 / 404 |
| POST | `/api/productos.php` | Crear un producto | ADMIN | 201 |
| PUT | `/api/productos.php?id=UUID` | Modificar todos los campos | ADMIN | 200 |
| PATCH | `/api/productos.php?id=UUID` | Modificar parcialmente | ADMIN | 200 |
| DELETE | `/api/productos.php?id=UUID` | Eliminar un producto y su imagen | ADMIN | 204 |

### Formato JSON para POST y PUT

```json
{
  "marca": "Seiko",
  "modelo": "Presage Cocktail Time",
  "precio": 450.00,
  "stock": 5,
  "categoria_id": "6f604890-3468-4d10-a0de-21e455882394"
}
```

Los campos `marca`, `modelo`, `precio` y `stock` son obligatorios. `categoria_id` es opcional.

El modelo de producto no utiliza un campo `descripcion`.

### Formato JSON para PATCH

PATCH permite modificar únicamente los campos indicados, sin tener que enviar el producto completo.

Por ejemplo, para modificar solo el precio:

```json
{
  "precio": 125.00
}
```

Los campos modificables son `marca`, `modelo`, `precio`, `stock` y `categoria_id`.

## 3. Endpoint de categorías

Archivo: `public/api/categorias.php`.

| Método | URL | Acción | Permisos | Respuesta |
|---|---|---|---|---|
| GET | `/api/categorias.php` | Listar todas las categorías | Invitado | 200 |
| GET | `/api/categorias.php?nombre=Deportivo` | Buscar por nombre | Invitado | 200 / 404 |

El endpoint reutiliza los métodos `findAll()` y `findByName()` de `CategoriasService`.

Las categorías de la tienda son:

- Automático
- Clásico
- Deportivo
- Elegante

## 4. Autenticación y permisos

La API utiliza autenticación HTTP Basic.

Cada petición protegida debe incluir las credenciales del usuario.

Usuarios de prueba:

| Usuario | Contraseña | Rol |
|---|---|---|
| admin | Relojes2026 | ADMIN |
| user | User1 | USER |

Permisos:

- Los invitados pueden listar y buscar productos y categorías.
- Los usuarios USER y ADMIN pueden consultar el detalle de un producto.
- Solo los usuarios ADMIN pueden crear, modificar o eliminar productos.

La API responde:

- `401 Unauthorized`: faltan las credenciales o son incorrectas.
- `403 Forbidden`: el usuario está autenticado, pero no tiene permisos suficientes.

La autenticación Basic envía las credenciales codificadas en Base64, pero Base64 no es cifrado. En producción debe utilizarse HTTPS.

## 5. Códigos de estado HTTP

| Código | Significado | Cuándo aparece |
|---|---|---|
| 200 | OK | Consultas y modificaciones correctas |
| 201 | Created | Creación correcta de un producto |
| 204 | No Content | Eliminación correcta |
| 400 | Bad Request | JSON inválido, identificador incorrecto o falta el ID |
| 401 | Unauthorized | Credenciales ausentes o incorrectas |
| 403 | Forbidden | Usuario sin permisos de administrador |
| 404 | Not Found | Producto o categoría inexistente |
| 405 | Method Not Allowed | Método HTTP no permitido |
| 422 | Unprocessable Entity | Datos que no superan la validación |
| 500 | Internal Server Error | Error inesperado del servidor |

Todas las respuestas de la API se devuelven en formato JSON, con su correspondiente código HTTP.

## 6. Ampliaciones obligatorias

### 6.1. PATCH: modificación parcial

Se ha implementado el método PATCH para modificar solamente los campos enviados en el cuerpo JSON.

Se comprueban los campos permitidos y se validan sus valores antes de actualizar el producto.

### 6.2. Eliminación de imágenes

Al eliminar un producto mediante DELETE, la API también elimina el archivo de imagen asociado, si existe.

Se utiliza `basename()` para obtener el nombre del archivo y `unlink()` para eliminarlo de `public/uploads/`.

Se ha comprobado mediante una prueba con un producto temporal que se eliminan tanto el registro de la base de datos como su imagen física.

### 6.3. API de categorías

Se ha creado `public/api/categorias.php`.

Permite:
- Obtener todas las categorías.
- Buscar una categoría mediante el parámetro `nombre`.
- Devolver 404 cuando no existe la categoría.
- Devolver 405 cuando se utiliza un método distinto de GET.

Se reutiliza `CategoriasService`, sin duplicar consultas SQL en el endpoint.

### 6.4. URLs amigables (Pretty URLs)

Se ha creado `public/api/.htaccess` con reglas de `mod_rewrite`.

Permite consultar un producto mediante:

```text
http://localhost:8080/api/productos/UUID
```

Esta dirección equivale a:

```text
http://localhost:8080/api/productos.php?id=UUID
```

Las rutas anteriores siguen funcionando.

## 7. Cómo probar la API

### Con Docker

El proyecto se ejecuta mediante Docker Compose.

- API: `http://localhost:8080`
- Adminer: `http://localhost:8082`

### Con REST Client en Visual Studio Code

Se utiliza la extensión REST Client de Huachao Mao.

1. Abrir el archivo `api-productos.http`.
2. Pulsar `Send Request` encima de cada petición.
3. Consultar el código HTTP, las cabeceras y la respuesta JSON.

El archivo contiene las pruebas de los endpoints de productos, categorías, PATCH, eliminación de imágenes y URLs amigables.

### Ejemplos con curl

Listar productos:

```bash
curl http://localhost:8080/api/productos.php
```

Buscar relojes Casio:

```bash
curl "http://localhost:8080/api/productos.php?buscar=casio"
```

Consultar un producto como usuario:

```bash
curl -u user:User1 "http://localhost:8080/api/productos.php?id=14ac3699-4c40-4dd5-9910-058048cd7a9d"
```

Consultar categorías:

```bash
curl http://localhost:8080/api/categorias.php
```

Buscar una categoría:

```bash
curl "http://localhost:8080/api/categorias.php?nombre=Deportivo"
```

## 8. Pruebas realizadas

Las peticiones están documentadas en `api-productos.http`.

| Nº | Prueba | Resultado esperado | Resultado obtenido |
|---|---|---|---|
| 01 | Listar productos como invitado | 200 | Correcto |
| 02 | Buscar Casio | 200 | Correcto |
| 03 | Consultar detalle sin autenticación | 401 | Correcto |
| 04 | Consultar detalle como USER | 200 | Correcto |
| 05 | Consultar producto inexistente | 404 | Correcto |
| 06 | Identificador incorrecto | 400 | Correcto |
| 07 | Contraseña incorrecta | 401 | Correcto |
| 08 | Crear producto como ADMIN | 201 | Correcto |
| 09 | Crear producto como USER | 403 | Correcto |
| 10 | Crear producto sin autenticación | 401 | Correcto |
| 11 | Crear producto con datos no válidos | 422 | Correcto |
| 12 | Crear producto con JSON inválido | 400 | Correcto |
| 13 | Modificar producto con PUT | 200 | Correcto |
| 14 | PUT sin ID | 400 | Correcto |
| 15 | PUT de producto inexistente | 404 | Correcto |
| 16 | PUT como USER | 403 | Correcto |
| 17 | DELETE como USER | 403 | Correcto |
| 18 | DELETE como ADMIN | 204 | Correcto |
| 19 | Eliminar de nuevo el mismo producto | 404 | Correcto |
| 20 | Método OPTIONS no permitido | 405 | Correcto |
| 21 | PATCH como ADMIN | 200 | Correcto |
| 22 | Comprobar los datos tras PATCH | 200 | Correcto |
| 23 | PATCH como USER | 403 | Correcto |
| 24 | PATCH sin ID | 400 | Correcto |
| 25 | PATCH de producto inexistente | 404 | Correcto |
| 26 | PATCH con precio negativo | 422 | Correcto |
| 27 | DELETE de producto temporal con imagen | 204 | Correcto |
| 28 | Listar categorías | 200 | Correcto |
| 29 | Buscar categoría existente | 200 | Correcto |
| 30 | Buscar categoría inexistente | 404 | Correcto |
| 31 | POST en categorías | 405 | Correcto |
| 32 | Consultar producto mediante URL amigable | 200 | Correcto |

## 9. Catálogo de la tienda

La tienda utiliza una temática de relojes y dispone de:

- Cuatro categorías.
- Diez productos.
- Imágenes asociadas a los productos.

Las imágenes se almacenan en `public/uploads/`.

## 10. Repositorio GitHub

Repositorio del proyecto:

https://github.com/TortolaJJ/PRY.PHP.Relojes
