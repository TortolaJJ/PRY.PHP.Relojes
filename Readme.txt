# API REST – TIENDA DE RELOJES

## 1. Descripción

Se ha desarrollado una API REST en PHP para gestionar el catálogo de productos de la tienda de relojes.

La API permite consultar productos, buscar por marca o modelo, consultar categorías y realizar operaciones de creación, modificación y eliminación de productos.

La API utiliza PostgreSQL como base de datos y reutiliza las clases de servicio del proyecto.

## 2. Endpoints de productos

La ruta principal es:

`http://localhost:8080/api/productos.php`

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/productos.php` | Lista todos los productos. |
| GET | `/api/productos.php?buscar=Casio` | Busca productos por marca o modelo. |
| GET | `/api/productos.php?id=UUID` | Consulta un producto por su identificador. |
| POST | `/api/productos.php` | Crea un producto. |
| PUT | `/api/productos.php?id=UUID` | Sustituye los datos de un producto. |
| PATCH | `/api/productos.php?id=UUID` | Modifica parcialmente un producto. |
| DELETE | `/api/productos.php?id=UUID` | Elimina un producto y su imagen asociada. |

Los identificadores de los productos son UUID.

## 3. Endpoint de categorías

Ruta:

`http://localhost:8080/api/categorias.php`

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/categorias.php` | Lista todas las categorías. |
| GET | `/api/categorias.php?nombre=Deportivo` | Busca una categoría por su nombre. |

Este endpoint utiliza `CategoriasService::findAll()` y `CategoriasService::findByName()`.

## 4. Autenticación y permisos

La API utiliza autenticación HTTP Basic.

| Operación | Invitado | Usuario | Administrador |
|---|---|---|---|
| Listar productos | Permitido | Permitido | Permitido |
| Buscar productos | Permitido | Permitido | Permitido |
| Consultar detalle | No permitido | Permitido | Permitido |
| Crear productos | No permitido | No permitido | Permitido |
| Modificar productos | No permitido | No permitido | Permitido |
| Eliminar productos | No permitido | No permitido | Permitido |
| Consultar categorías | Permitido | Permitido | Permitido |

Credenciales utilizadas en las pruebas locales:

- Administrador: `admin` / `Relojes2026`
- Usuario normal: `user` / `User1`

## 5. Formato de los datos

Las peticiones de creación y modificación utilizan JSON.

Ejemplo de creación de un reloj:

```json
{
  "marca": "Seiko",
  "modelo": "Presage",
  "precio": 495,
  "stock": 3,
  "categoria_id": "2492d3c7-f6e9-4cf6-82c7-666e654bafcb"
}
```

Los campos disponibles son `marca`, `modelo`, `precio`, `stock` y `categoria_id`.

## 6. Códigos de respuesta HTTP

- `200 OK`: consulta o modificación realizada correctamente.
- `201 Created`: producto creado correctamente.
- `204 No Content`: producto eliminado correctamente.
- `400 Bad Request`: petición incorrecta o JSON no válido.
- `401 Unauthorized`: falta autenticación o las credenciales son incorrectas.
- `403 Forbidden`: el usuario no tiene permisos suficientes.
- `404 Not Found`: producto o categoría no encontrados.
- `405 Method Not Allowed`: método HTTP no permitido.
- `422 Unprocessable Entity`: datos recibidos que no superan la validación.
- `500 Internal Server Error`: error interno del servidor.

## 7. Ampliaciones obligatorias realizadas

1. **PATCH:** permite modificar parcialmente los datos de un producto sin tener que enviar todos sus campos.
2. **DELETE de imágenes:** al eliminar un producto también se elimina su imagen física de `public/uploads/`, si existe.
3. **API de categorías:** permite listar todas las categorías y buscar una categoría por nombre.
4. **URLs amigables:** se ha configurado `public/api/.htaccess` para consultar un producto mediante `/api/productos/UUID`, sin necesidad de escribir `productos.php?id=UUID`.

## 8. Cómo probar la API

Se ha utilizado el archivo `api-productos.http`, situado en la carpeta principal del proyecto, junto con la extensión **REST Client** de Visual Studio Code.

Para ejecutar las pruebas:

1. Arrancar los contenedores con `docker compose up -d`.
2. Abrir `api-productos.http` en Visual Studio Code.
3. Ejecutar cada petición mediante la opción **Send Request**.
4. Comprobar el código HTTP y el contenido de la respuesta.

## 9. Resultado de las pruebas

Se han realizado y comprobado 32 pruebas:

| Pruebas | Operación | Resultado |
|---|---|---|
| 01–02 | Listado y búsqueda de productos | Correcto |
| 03–07 | Autenticación y consulta de detalles | Correcto |
| 08–12 | Creación y validación de productos | Correcto |
| 13–16 | Modificación mediante PUT | Correcto |
| 17–20 | Permisos y eliminación de productos | Correcto |
| 21–26 | Modificación parcial mediante PATCH | Correcto |
| 27 | Eliminación del producto y su imagen | Correcto |
| 28–31 | Consulta y búsqueda de categorías y método no permitido | Correcto |
| 32 | Consulta mediante URL amigable | Correcto |

Todas las pruebas obtuvieron los códigos HTTP esperados.

## 10. Catálogo de la tienda

El catálogo contiene 10 relojes distribuidos en cuatro categorías:

- Deportivo
- Clásico
- Elegante
- Automático

Cada producto dispone de su imagen correspondiente en `public/uploads/`.

## 11. Repositorio GitHub

Repositorio del proyecto:

https://github.com/TortolaJJ/PRY.PHP.Relojes