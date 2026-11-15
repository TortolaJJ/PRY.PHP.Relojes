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
    $_SESSION['mensaje'] = 'Solo los administradores pueden crear productos.';
    header('Location: index.php');
    exit;
}

// Obtener la conexion con la base de datos
$config = Config::getInstance();
$pdo = $config->getDb();

// Crear los servicios
$categoriasService = new CategoriasService($pdo);
$productosService = new ProductosService($pdo);

// Obtener las categorias de la base de datos
$categorias = $categoriasService->findAll();

// Variables del formulario
$errores = [];
$mensaje = '';

$datos = [
    'marca' => '',
    'modelo' => '',
    'precio' => '',
    'stock' => '',
    'categoria_id' => ''
];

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
        $datos['precio'] === '' ||
        !is_numeric($datos['precio']) ||
        (float) $datos['precio'] < 0 ||
        (float) $datos['precio'] > 99999999.99
    ) {
        $errores['precio'] = 'Introduce un precio valido.';
    } elseif (
        strlen(substr(strrchr($datos['precio'], '.') ?: '', 1)) > 2
    ) {
        $errores['precio'] = 'El precio no puede tener mas de dos decimales.';
    }

    // Validar stock
    $stock = filter_var($datos['stock'], FILTER_VALIDATE_INT);

    if ($stock === false || $stock < 0) {
        $errores['stock'] = 'El stock debe ser un numero entero igual o mayor que cero.';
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
            $errores['categoria_id'] = 'Selecciona una categoria valida.';
        }
    }

    // Preparar la imagen
    $imagen = null;
    $rutaImagenSubida = null;
    $tipoImagen = null;

    // Tipos de imagen permitidos
    $tiposPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
        ];

    if (
        isset($_FILES['imagen']) &&
        $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            $errores['imagen'] = 'No se ha podido subir la imagen.';
        } elseif ($_FILES['imagen']['size'] > 5 * 1024 * 1024) {
            $errores['imagen'] = 'La imagen no puede superar los 5 MB.';
        } else {

            // Comprobar el tipo real del archivo
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $tipoImagen = finfo_file($finfo, $_FILES['imagen']['tmp_name']);
            finfo_close($finfo);

            

            if (!isset($tiposPermitidos[$tipoImagen])) {
                $errores['imagen'] = 'Solo se permiten imagenes JPG, PNG o WEBP.';
            }
        }
    }

    // Guardar el producto si no hay errores
    if (empty($errores)) {

        // Guardar la imagen en la carpeta uploads
        if (
            isset($_FILES['imagen']) &&
            $_FILES['imagen']['error'] === UPLOAD_ERR_OK
        ) {

            $directorio = $config->uploadPath;

            if (!is_dir($directorio)) {
                mkdir($directorio, 0775, true);
            }

            if (!is_dir($directorio) || !is_writable($directorio)) {
                $errores['imagen'] = 'La carpeta de imagenes no esta disponible.';
            } else {

                $nombreImagen = bin2hex(random_bytes(16))
                    . '.' . $tiposPermitidos[$tipoImagen];

                $rutaImagenSubida = $directorio . $nombreImagen;

                if (move_uploaded_file(
                    $_FILES['imagen']['tmp_name'],
                    $rutaImagenSubida
                )) {
                    $imagen = $nombreImagen;
                } else {
                    $errores['imagen'] = 'No se ha podido guardar la imagen.';
                }
            }
        }

        // Insertar el producto en PostgreSQL
        if (empty($errores)) {

            try {

                $producto = new Producto(
                    null,
                    $datos['marca'],
                    $datos['modelo'],
                    $datos['precio'],
                    $stock,
                    $imagen,
                    $categoriaId
                );

                $productosService->create($producto);

                $mensaje = 'El reloj se ha creado correctamente.';

                // Limpiar los datos del formulario
                $datos = [
                    'marca' => '',
                    'modelo' => '',
                    'precio' => '',
                    'stock' => '',
                    'categoria_id' => ''
                ];

            } catch (\Throwable $e) {

                if (
                    $rutaImagenSubida !== null &&
                    file_exists($rutaImagenSubida)
                ) {
                    unlink($rutaImagenSubida);
                }

                $errores['general'] = 'No se ha podido guardar el reloj.';
            }
        }
    }
}

// Incluir la cabecera
require_once __DIR__ . '/header.php';

?>

<h2 class="mb-4">Crear nuevo reloj</h2>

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

<!-- Formulario de creacion -->
<form action="create.php" method="POST" enctype="multipart/form-data">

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
            value="<?php echo htmlspecialchars($datos['precio'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['precio'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['precio'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Categoria -->
    <div class="mb-3">

        <label for="categoria_id" class="form-label">Categoria</label>

        <select
            name="categoria_id"
            id="categoria_id"
            class="form-select">

            <option value="">Sin categoria</option>

            <?php foreach ($categorias as $categoria): ?>

                <option
                    value="<?php echo htmlspecialchars($categoria->id, ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $datos['categoria_id'] === $categoria->id ? 'selected' : ''; ?>>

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
            value="<?php echo htmlspecialchars($datos['stock'], ENT_QUOTES, 'UTF-8'); ?>"
            required>

        <?php if (isset($errores['stock'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['stock'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

    </div>

    <!-- Imagen -->
    <div class="mb-3">

        <label for="imagen" class="form-label">Imagen del reloj</label>

        <input
            type="file"
            name="imagen"
            id="imagen"
            class="form-control"
            accept=".jpg,.jpeg,.png,.webp">

        <?php if (isset($errores['imagen'])): ?>
            <div class="text-danger">
                <?php echo htmlspecialchars($errores['imagen'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <small class="text-muted">
            Formatos permitidos: JPG, PNG y WEBP. Maximo 5 MB.
        </small>

    </div>

    <!-- Botones -->
    <div class="mt-4">

        <button type="submit" class="btn btn-success">
            Guardar reloj
        </button>

        <a href="index.php" class="btn btn-secondary">
            Volver al catalogo
        </a>

    </div>

</form>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>
