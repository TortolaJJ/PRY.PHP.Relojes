# Tienda online de relojes - CRUD de productos (PHP)

Proyecto académico de **2.º DAW Semipresencial** del **IES Juan de Garay**. Es una aplicación web para consultar y administrar un catálogo de relojes mediante operaciones CRUD (crear, consultar, modificar y eliminar productos).



## Descripción

La aplicación permite consultar un catálogo de relojes, buscar productos por marca o modelo y ver la ficha de cada producto. Los usuarios con rol de administrador pueden crear, modificar y eliminar productos, así como subir o cambiar sus fotografías. El acceso se gestiona mediante sesiones y roles.

Los datos se almacenan en PostgreSQL. La interfaz utiliza Bootstrap y las clases PHP se organizan en modelos y servicios.

## Funcionalidades principales

- Listado de relojes con marca, modelo, precio, stock, imagen y acciones.
- Búsqueda por marca o modelo.
- Vista de detalle de cada producto y su categoría.
- Alta, edición y eliminación de productos (solo administradores).
- Subida y sustitución de imágenes de producto.
- Inicio y cierre de sesión.
- Control de acceso por rol y caducidad de sesión por inactividad.
- Contador de visitas del catálogo durante la sesión.

## Tecnologías utilizadas

- **PHP**: lógica de servidor y páginas de la aplicación.
- **PostgreSQL**: base de datos relacional.
- **PDO**: conexión y consultas preparadas a la base de datos.
- **Composer**: gestión de dependencias y autoload de clases.
- **Ramsey UUID**: generación de identificadores UUID.
- **Bootstrap 5**: diseño adaptable y componentes de interfaz.
- **jQuery**: librería JavaScript utilizada en la página principal.
- **Docker y Docker Compose**: ejecución de los servicios en contenedores.
- **Adminer**: herramienta web para administrar la base de datos durante el desarrollo.

## Estructura del proyecto

```text
productos-php/
|-- public/                         # Raiz publica de la aplicacion
|   |-- index.php                   # Catalogo y busqueda de productos
|   |-- header.php                  # Cabecera y navegacion comun
|   |-- footer.php                  # Pie comun
|   |-- create.php                  # Alta de productos
|   |-- update.php                  # Modificacion de productos
|   |-- delete.php                  # Eliminacion de productos
|   |-- details.php                 # Detalle de un producto
|   |-- login.php                   # Inicio de sesion
|   |-- logout.php                  # Cierre de sesion
|   |-- update-image.php            # Formulario para cambiar la imagen
|   |-- update_image_file.php       # Procesamiento de la imagen subida
|   |-- favicon.svg                 # Icono del sitio
|   `-- uploads/                    # Fotografias de los productos
|-- src/
|   |-- config/
|   |   `-- Config.php              # Configuracion y conexion a PostgreSQL
|   |-- models/                     # Modelos Categoria, Producto y User
|   `-- service/                    # Servicios de categorias, productos,
|                                   # usuarios y sesiones
|-- vendor/                         # Dependencias instaladas por Composer
|-- composer.json                   # Dependencias y configuracion de autoload
|-- composer.lock                   # Versiones fijadas de las dependencias
|-- docker-compose.yml              # Servicios Docker
`-- README.md
```

`vendor/` se genera mediante Composer; no se debe editar manualmente. La carpeta `public/uploads/` debe existir y permitir que el proceso PHP escriba las imágenes. El repositorio debe incluir los archivos de configuración y el volcado SQL necesarios para reproducir el entorno, pero nunca credenciales privadas.

## Requisitos previos

Para ejecutar el proyecto con el entorno Docker:

- Git.
- Docker Desktop (Windows/macOS) o Docker Engine (Linux).
- Docker Compose v2.
- Navegador web actualizado.

No es imprescindible instalar PHP, PostgreSQL ni Composer directamente en el ordenador si se utilizan los contenedores definidos por el proyecto. La versión de PHP y PostgreSQL será la indicada en `docker-compose.yml` o en el Dockerfile.

## Instalación y puesta en marcha

Los pasos siguientes presuponen que el repositorio incluye `docker-compose.yml`, los archivos de configuración necesarios y un volcado SQL de la base de datos.

### 1. Clonar el repositorio

```bash
git clone https://github.com/TortolaJJ/PRY.PHP.Relojes.git
cd PRY.PHP.Relojes
```

Sustituye la URL y el nombre de carpeta por los valores reales del repositorio.

### 2. Revisar la configuración

Revisa `docker-compose.yml`, el Dockerfile (si existe) y el archivo `.env` (si el proyecto lo utiliza). Comprueba los puertos, el nombre del servicio PHP, el servicio PostgreSQL y las variables de conexión.

La configuración local utilizada durante el desarrollo expone la aplicación en `http://localhost:8080`, Adminer en `http://localhost:8082` y utiliza una base de datos llamada `testdb`. Los nombres de servicio y las credenciales deben obtenerse de los archivos de configuración del repositorio; no se deben suponer ni publicar contraseñas privadas.

Si el proyecto utiliza un `.env`, crea el archivo a partir de `.env.example` y completa los valores locales. No subas el `.env` con contraseñas al repositorio.

### 3. Arrancar Docker

Desde la raíz del proyecto:

```bash
docker compose up -d --build
```

Comprueba que los contenedores están activos:

```bash
docker compose ps
```

### 4. Instalar dependencias de Composer

El servicio PHP utilizado durante el desarrollo se llama `php-app`. Ejecuta:

```bash
docker compose exec php-app composer install
```

Este comando instala las dependencias definidas en `composer.lock` y genera `vendor/autoload.php`.

> Si el servicio PHP tiene otro nombre en el `docker-compose.yml` del repositorio, utiliza ese nombre en el comando.

### 5. Crear e importar la base de datos

La base de datos de desarrollo se llama `testdb`. Comprueba en `docker-compose.yml` las variables de PostgreSQL (`POSTGRES_DB`, `POSTGRES_USER` y `POSTGRES_PASSWORD`) y el nombre del servicio de base de datos.

1. Abre Adminer en `http://localhost:8082`.
2. Selecciona **PostgreSQL** como sistema.
3. Introduce como servidor el nombre del servicio PostgreSQL definido en `docker-compose.yml`.
4. Introduce el usuario y la contraseña configurados para PostgreSQL y selecciona `testdb`.
5. Entra en la base de datos y utiliza la opción **Importar** para cargar el volcado SQL incluido en el repositorio.

**Archivo SQL:** `PENDIENTE_INDICAR_RUTA_Y_NOMBRE_DEL_VOLCADO.sql`. Debe incluir la estructura y, si procede, los datos iniciales de las tablas `usuarios`, `categorias` y `productos`. Si el repositorio todavía no contiene un volcado SQL, créalo desde la base de datos de desarrollo y añádelo al repositorio antes de entregar el proyecto.

### 6. Abrir la aplicación

- Tienda: [http://localhost:8080](http://localhost:8080)
- Adminer: [http://localhost:8082](http://localhost:8082)

Si la aplicación no carga, revisa `docker compose ps` y los registros con `docker compose logs php-app` (y los del servicio PostgreSQL).

## Uso básico

1. Abre la tienda en `http://localhost:8080`.
2. El catálogo muestra los relojes y permite buscar por marca o modelo.
3. Pulsa **Detalles** para consultar la ficha de un producto.
4. Inicia sesión para acceder a las operaciones de administración.
5. El administrador puede crear, editar y eliminar productos, y cambiar sus imágenes.
6. Pulsa **Logout** para cerrar la sesión. Sin sesión, la aplicación permite consultar el catálogo, pero bloquea las operaciones reservadas al administrador.

### Cuenta de prueba del entorno de desarrollo

Durante las pruebas locales se creó esta cuenta:

- **Usuario:** `admin`
- **Contraseña:** `Relojes2026`
- **Rol:** `admin`

Esta cuenta solo debe utilizarse para la práctica local. Si se incluye un volcado SQL con esta cuenta, cambia la contraseña antes de cualquier despliegue o uso compartido fuera del entorno académico. No reutilices esta contraseña en otros servicios.

## Base de datos

La aplicación utiliza PostgreSQL y trabaja, como mínimo, con las tablas:

- `productos`: datos de los relojes, incluido el nombre del archivo de imagen.
- `categorias`: categorías disponibles para los productos.
- `usuarios`: cuentas y roles de acceso.

Las fotografías se guardan como archivos en `public/uploads/`; en la base de datos se almacena el nombre del archivo, no la imagen binaria. El nombre registrado en `productos.imagen` debe coincidir con un archivo existente en `public/uploads/`.

## Autores y créditos

- **Autora:** Jose Javier García Tórtola.
- **Ciclo:** 2.º DAW Semipresencial.
- **Centro:** IES Juan de Garay.
- **GitHub:**  `https://github.com/TortolaJJ`
- **Repositorio:** `https://github.com/TortolaJJ/PRY.PHP.Relojes.git`.

Tecnologías y herramientas utilizadas: PHP, PostgreSQL, Composer, Docker, Bootstrap, jQuery y Adminer.

## Licencia

**Uso educativo.** Proyecto desarrollado con fines académicos para el módulo de 2.º DAW. No se concede ninguna garantía para su uso en producción.

---


