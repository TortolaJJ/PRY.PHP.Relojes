<?php

use config\Config;
use services\ProductosService;
use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Comprobar si el usuario es administrador
$sessionService = SessionService::getInstance();

if (!$sessionService->hasRole('admin')) {
    $_SESSION['mensaje'] = 'Solo los administradores pueden cambiar las imagenes.';
    header('Location: index.php');
    exit;
}

// Comprobar que el formulario se ha enviado mediante POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje'] = 'Solicitud no valida.';
    header('Location: index.php');
    exit;
}

// Obtener y validar el ID del producto
$id = $_POST['id'] ?? '';

if (
    !is_string($id) ||
    !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)
) {
    $_SESSION['mensaje'] = 'El identificador del producto no es valido.';
    header('Location: index.php');
    exit;
}

// Comprobar que se ha enviado una imagen
if (
    !isset($_FILES['imagen']) ||
    $_FILES['imagen']['error'] !== UPLOAD_ERR_OK
) {
    $_SESSION['mensaje'] = 'No se ha recibido correctamente la imagen.';
    header('Location: index.php');
    exit;
}

// Comprobar el tamaño de la imagen (maximo 5 MB)
if ($_FILES['imagen']['size'] > 5 * 1024 * 1024) {
    $_SESSION['mensaje'] = 'La imagen no puede superar los 5 MB.';
    header('Location: index.php');
    exit;
}

// Comprobar la extension del archivo
$extension = strtolower(
    pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION)
);

// Extensiones y tipos MIME permitidos
$tiposPermitidos = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png'
];

if (!isset($tiposPermitidos[$extension])) {
    $_SESSION['mensaje'] = 'Solo se permiten imagenes JPEG y PNG.';
    header('Location: index.php');
    exit;
}

// Comprobar el tipo MIME real de la imagen
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$tipoImagen = finfo_file($finfo, $_FILES['imagen']['tmp_name']);
finfo_close($finfo);

if ($tipoImagen !== $tiposPermitidos[$extension]) {
    $_SESSION['mensaje'] = 'El formato real de la imagen no coincide con su extension.';
    header('Location: index.php');
    exit;
}

// Obtener la conexion con PostgreSQL
$config = Config::getInstance();
$pdo = $config->getDb();

// Crear el servicio de productos
$productosService = new ProductosService($pdo);

// Buscar el producto
$producto = $productosService->findById($id);

if (!$producto) {
    $_SESSION['mensaje'] = 'El producto no existe.';
    header('Location: index.php');
    exit;
}

// Obtener la ruta de la carpeta uploads
$directorio = $config->uploadPath;

// Crear la carpeta si no existe
if (!is_dir($directorio)) {
    mkdir($directorio, 0775, true);
}

// Comprobar que la carpeta permite guardar archivos
if (!is_dir($directorio) || !is_writable($directorio)) {
    $_SESSION['mensaje'] = 'La carpeta de imagenes no esta disponible.';
    header('Location: index.php');
    exit;
}

// Generar el nombre de la nueva imagen usando el UUID del producto
$nombreImagen = $id . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

$rutaNuevaImagen = $directorio . $nombreImagen;

// Guardar la imagen en la carpeta uploads
if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaNuevaImagen)) {
    $_SESSION['mensaje'] = 'No se ha podido guardar la imagen.';
    header('Location: index.php');
    exit;
}

// Guardar el nombre de la imagen anterior
$imagenAnterior = $producto->imagen;

// Actualizar el nombre de la imagen en el producto
try {

    $producto->imagen = $nombreImagen;

    $resultado = $productosService->update($producto);

    if (!$resultado) {

        // Eliminar la nueva imagen si falla la actualizacion
        if (file_exists($rutaNuevaImagen)) {
            unlink($rutaNuevaImagen);
        }

        $_SESSION['mensaje'] = 'No se ha podido actualizar la imagen.';
        header('Location: index.php');
        exit;
    }

    // Eliminar la imagen anterior si existia
    if (!empty($imagenAnterior)) {

        $rutaImagenAnterior = $directorio . basename($imagenAnterior);

        if (is_file($rutaImagenAnterior)) {
            unlink($rutaImagenAnterior);
        }
    }

    $_SESSION['mensaje'] = 'La imagen del reloj se ha actualizado correctamente.';

    // Volver a la pagina de actualizacion de imagen
    header('Location: update-image.php?id=' . urlencode($id));
    exit;

} catch (\Throwable $e) {

    // Eliminar la nueva imagen si se produce un error
    if (file_exists($rutaNuevaImagen)) {
        unlink($rutaNuevaImagen);
    }

    $_SESSION['mensaje'] = 'Ha ocurrido un error al actualizar la imagen.';
    header('Location: index.php');
    exit;
}
