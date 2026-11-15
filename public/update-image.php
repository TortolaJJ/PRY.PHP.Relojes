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

// Obtener el ID del producto
$id = $_GET['id'] ?? '';

// Validar el formato del UUID
if (
    !is_string($id) ||
    !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)
) {
    $_SESSION['mensaje'] = 'El identificador del producto no es valido.';
    header('Location: index.php');
    exit;
}

// Obtener la configuracion y conexion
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

// Incluir la cabecera
require_once __DIR__ . '/header.php';

?>

<h2 class="mb-4">Actualizar imagen del reloj</h2>

<?php if (!empty($_SESSION['mensaje'])): ?>

    <div class="alert alert-info">
        <?php echo htmlspecialchars($_SESSION['mensaje'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <?php unset($_SESSION['mensaje']); ?>

<?php endif; ?>

<div class="card shadow-sm">

    <div class="card-body">

        <!-- Informacion del producto -->
        <dl class="row">

            <dt class="col-sm-3">Identificador</dt>

            <dd class="col-sm-9">
                <?php echo htmlspecialchars($producto->id, ENT_QUOTES, 'UTF-8'); ?>
            </dd>

            <dt class="col-sm-3">Marca</dt>

            <dd class="col-sm-9">
                <?php echo htmlspecialchars($producto->marca, ENT_QUOTES, 'UTF-8'); ?>
            </dd>

            <dt class="col-sm-3">Modelo</dt>

            <dd class="col-sm-9">
                <?php echo htmlspecialchars($producto->modelo, ENT_QUOTES, 'UTF-8'); ?>
            </dd>

        </dl>

        <hr>

        <!-- Mostrar imagen actual -->
        <h5 class="mb-3">Imagen actual</h5>

        <?php if (!empty($producto->imagen)): ?>

            <div class="mb-4">

                <img
                    src="<?php echo htmlspecialchars(
                        rtrim($config->uploadUrl, '/') . '/' .
                        rawurlencode(basename($producto->imagen)),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    alt="Imagen actual del reloj"
                    class="img-thumbnail"
                    style="max-width: 250px; max-height: 250px; object-fit: contain;">

            </div>

        <?php else: ?>

            <p class="text-muted mb-4">
                Este reloj todavía no tiene imagen.
            </p>

        <?php endif; ?>

        <!-- Formulario para cambiar la imagen -->
        <h5 class="mb-3">Seleccionar nueva imagen</h5>

        <form
            action="update_image_file.php"
            method="POST"
            enctype="multipart/form-data">

            <input
                type="hidden"
                name="id"
                value="<?php echo htmlspecialchars($producto->id, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="mb-3">

                <label for="imagen" class="form-label">
                    Nueva imagen del reloj
                </label>

                <input
                    type="file"
                    name="imagen"
                    id="imagen"
                    class="form-control"
                    accept="image/jpeg,image/png"
                    required>

                <small class="text-muted">
                    Formatos permitidos: JPG, JPNG y PNG. Maximo 5 MB.
                </small>

            </div>

            <button type="submit" class="btn btn-primary">
                Actualizar imagen
            </button>

            <a href="index.php" class="btn btn-secondary">
                Volver al catalogo
            </a>

        </form>

    </div>

</div>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>
