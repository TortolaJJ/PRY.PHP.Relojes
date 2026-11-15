<?php

use config\Config;
use services\ProductosService;
use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Comprobar si el usuario es administrador
$sessionService = SessionService::getInstance();

if (!$sessionService->hasRole('admin')) {
    $_SESSION['mensaje'] = 'Solo los administradores pueden eliminar productos.';
    header('Location: index.php');
    exit;
}

// Comprobar que la solicitud utiliza POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje'] = 'Solicitud no valida.';
    header('Location: index.php');
    exit;
}

// Obtener el ID del producto
$id = $_POST['id'] ?? '';

// Validar el formato del UUID
if (
    !is_string($id) ||
    !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)
) {
    $_SESSION['mensaje'] = 'El identificador del producto no es valido.';
    header('Location: index.php');
    exit;
}

// Obtener la conexion con PostgreSQL
$config = Config::getInstance();
$pdo = $config->getDb();

// Crear el servicio de productos
$productosService = new ProductosService($pdo);

// Buscar el producto antes de eliminarlo
$producto = $productosService->findById($id);

if (!$producto) {
    $_SESSION['mensaje'] = 'El producto no existe.';
    header('Location: index.php');
    exit;
}

// Guardar la ruta de la imagen, si existe
$rutaImagen = null;

if (!empty($producto->imagen)) {
    $nombreImagen = basename($producto->imagen);
    $rutaImagen = $config->uploadPath . $nombreImagen;
}

// Eliminar el producto de PostgreSQL
try {

    $eliminado = $productosService->delete($id);

    if ($eliminado) {

        // Eliminar la imagen fisica del servidor
        if ($rutaImagen !== null && is_file($rutaImagen)) {

            if (!unlink($rutaImagen)) {
                $_SESSION['mensaje'] =
                    'El reloj se ha eliminado, pero no se pudo borrar su imagen.';
                header('Location: index.php');
                exit;
            }
        }

        $_SESSION['mensaje'] = 'El reloj se ha eliminado correctamente.';

    } else {

        $_SESSION['mensaje'] = 'No se ha podido eliminar el reloj.';

    }

} catch (\Throwable $e) {

    $_SESSION['mensaje'] = 'Ha ocurrido un error al eliminar el reloj.';

}

// Volver al catalogo
header('Location: index.php');
exit;
