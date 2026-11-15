<?php

use config\Config;
use models\Producto;
use services\CategoriasService;
use services\ProductosService;
use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Comprobar si el usuario es administrador
$sessionService = SessionService::getInstance();

if (!$sessionService->hasRole('admin')) {
    $_SESSION['mensaje'] = 'Solo los administradores pueden modificar productos.';
    header('Location: index.php');
    exit;
}

// Obtener el ID del producto
$id = $_GET['id'] ?? '';

if (
    !is_string($id) ||
    !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)
) {
    $_SESSION['mensaje'] = 'Identificador de producto no válido.';
    header('Location: index.php');
    exit;
}

// Obtener la conexion con PostgreSQL
$config = Config::getInstance();
$pdo = $config->getDb();

// Crear los servicios
$productosService = new ProductosService($pdo);
$categoriasService = new CategoriasService($pdo);

// Buscar el producto
$producto = $productosService->findById($id);

if (!$producto) {
    $_SESSION['mensaje'] = 'El producto no existe.';
    header('Location: index.php');
    exit;
}

// Obtener todas las categorias
$categorias = $categoriasService->findAll();

// Guardar los datos actuales del producto
$datos = [
    'marca' => $producto->marca,
    'modelo' => $producto->modelo,
    'precio' => $producto->precio,
    'stock' => $producto->stock,
    'categoria_id' => $producto->categoriaId ?? ''
];

$errores = [];
$mensaje = '';

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $datos['marca'] = trim($_POST['marca'] ?? '');
    $datos['modelo'] = trim($_POST['modelo'] ?? '');
    $datos['precio'] = trim($_POST['precio'] ?? '');
    $datos['stock'] = trim($_POST['stock'] ?? '');
    $datos['categoria_id'] = trim($_POST['categoria_id'] ?? '');

    // Validar marca
    if ($datos['marca'] === '') {
        $errores['marca'] = 'La marca es obligatoria.';
    } elseif (strlen($datos['marca']) > 100) {
        $errores['marca'] = 'La marca no puede superar los 100 caracteres.';
    }

    // Validar modelo
    if ($datos['modelo'] === '') {
        $errores['modelo'] = 'El modelo es obligatorio.';
    } elseif (strlen($datos['modelo']) > 100) {
        $errores['modelo'] = 'El modelo no puede superar los 100 caracteres.';
    }

    // Validar precio
    if (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $datos['precio'])
    ) {
        $errores['precio'] = 'Introduce un precio válido con un máximo de dos decimales.';
    }

    // Validar stock
    $stock = filter_var($datos['stock'], FILTER_VALIDATE_INT);

    if ($stock === false || $stock < 0 || $stock > 2147483647) {
        $errores['stock'] = 'El stock debe ser un número entero igual o mayor que cero.';
    }

    // Validar categoria
    $categoriaId = null;

    if ($datos['categoria_id'] !== '') {

        $categoriaEncontrada = false;

        foreach ($categorias as $categoria) {

            if ($categoria->id === $datos['categoria_id']) {
                $categoriaEncontrada = true;
                $categoriaId = $datos['categoria_id'];
                break;
            }
        }

        if (!$categoriaEncontrada) {
            $errores['categoria_id'] = 'Selecciona una categoría válida.';
        }
    }

    // Actualizar el producto si no hay errores
    if (empty($errores)) {

        try {

            $productoActualizado = new Producto(
                $id,
                $datos['marca'],
                $datos['modelo'],
                $datos['precio'],
                $stock,
                $producto->imagen,
                $categoriaId
            );

            $resultado = $productosService->update($productoActualizado);

            if ($resultado) {

                $mensaje = 'El reloj se ha actualizado correctamente.';

                // Recuperar los datos actualizados
                $producto = $productosService->findById($id);

                $datos = [
                    'marca' => $producto->marca,
                    'modelo' => $producto->modelo,
                    'precio' => $producto->precio,
                    'stock' => $producto->stock,
                    'categoria_id' => $producto->categoriaId ?? ''
                ];

            } else {

                $errores['general'] = 'No se ha podido actualizar el reloj.';

            }

        } catch (\Throwable $e) {

            $errores['general'] = 'Ha ocurrido un error al actualizar el reloj.';

        }
    }
}

// Incluir la cabecera
require_once __DIR__ . '/header.php';

?>

<h2 class="mb-4">Modificar reloj</h2>

<!-- Mensaje de exito -->
<?php if ($mensaje !== ''): ?>

    <div class="alert alert-success">
        <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php endif; ?>

<!-- Errores generales -->
<?php if (isset($errores['general'])): ?>

    <div class="alert alert-danger">
        <?php echo htmlspecialchars($errores['general'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php endif; ?>

<!-- Formulario de modificacion -->
<form
    action="update.php?id=<?php echo urlencode($id); ?>"
    method="POST">

    <!-- Marca -->
    <div class="mb-3">

        <label for="marca" class="form-label">Marca</label>

        <input
            type="text"
            name="marca"
            id="marca"
            class="form-control"
            maxlength="100"
            value="<?php echo htmlspecialchars($datos['marca'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['marca'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['marca'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Modelo -->
    <div class="mb-3">

        <label for="modelo" class="form-label">Modelo</label>

        <input
            type="text"
            name="modelo"
            id="modelo"
            class="form-control"
            maxlength="100"
            value="<?php echo htmlspecialchars($datos['modelo'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['modelo'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['modelo'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Precio -->
    <div class="mb-3">

        <label for="precio" class="form-label">Precio (€)</label>

        <input
            type="number"
            name="precio"
            id="precio"
            class="form-control"
            min="0"
            max="99999999.99"
            step="0.01"
            value="<?php echo htmlspecialchars((string) $datos['precio'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['precio'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['precio'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Stock -->
    <div class="mb-3">

        <label for="stock" class="form-label">Stock</label>

        <input
            type="number"
            name="stock"
            id="stock"
            class="form-control"
            min="0"
            step="1"
            value="<?php echo htmlspecialchars((string) $datos['stock'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['stock'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['stock'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Categoria -->
    <div class="mb-3">

        <label for="categoria_id" class="form-label">Categoría</label>

        <select
            name="categoria_id"
            id="categoria_id"
            class="form-select">

            <option value="">Sin categoría</option>

            <?php foreach ($categorias as $categoria): ?>

                <option
                    value="<?php echo htmlspecialchars($categoria->id, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo (string) $datos['categoria_id'] === (string) $categoria->id ? 'selected' : ''; ?>>

                    <?php echo htmlspecialchars($categoria->nombre, ENT_QUOTES, 'UTF-8'); ?>

                </option>

            <?php endforeach; ?>

        </select>

        <?php if (isset($errores['categoria_id'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['categoria_id'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Imagen actual, solo lectura -->
    <div class="mb-3">

        <label for="imagen" class="form-label">Imagen actual</label>

        <input
            type="text"
            id="imagen"
            class="form-control"
            value="<?php echo htmlspecialchars($producto->imagen ?? 'Sin imagen', ENT_QUOTES, 'UTF-8'); ?>"
            readonly>

        <?php if (!empty($producto->imagen)): ?>

            <img
                src="<?php echo htmlspecialchars(
                    rtrim($config->uploadUrl, '/') . '/' . rawurlencode(basename($producto->imagen)),
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="Imagen actual del reloj"
                class="img-thumbnail mt-2"
                style="width: 120px;">

        <?php endif; ?>

        <small class="text-muted">
            Para cambiar la imagen utiliza la opción de actualización de imágenes.
        </small>

    </div>

    <!-- Botones -->
    <div class="mt-4">

        <button type="submit" class="btn btn-warning">
            Guardar cambios
        </button>

        <a href="index.php" class="btn btn-secondary">
            Volver al catálogo
        </a>

    </div>

</form>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>
