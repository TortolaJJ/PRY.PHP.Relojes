<?php

use config\Config;
use services\CategoriasService;
use services\ProductosService;
use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar la sesion
$sessionService = SessionService::getInstance();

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

// Buscar el nombre de la categoria
$nombreCategoria = 'Sin categoria';

if (!empty($producto->categoriaId)) {

    $categorias = $categoriasService->findAll();

    foreach ($categorias as $categoria) {

        if ($categoria->id === $producto->categoriaId) {
            $nombreCategoria = $categoria->nombre;
            break;
        }
    }
}

// Incluir la cabecera
require_once __DIR__ . '/header.php';

?>

<h2 class="mb-4">Detalles del reloj</h2>

<div class="card shadow-sm">

    <div class="card-body">

        <h4 class="card-title mb-4">
            <?php
            echo htmlspecialchars(
                $producto->marca . ' ' . $producto->modelo,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </h4>

        <!-- Imagen del reloj -->
        <?php if (!empty($producto->imagen)): ?>

            <div class="text-center mb-4">

                <img
                    src="<?php echo htmlspecialchars(
                        rtrim($config->uploadUrl, '/') . '/' .
                        rawurlencode(basename($producto->imagen)),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    alt="Imagen del reloj"
                    class="img-fluid rounded"
                    style="max-width: 300px; max-height: 300px; object-fit: contain;">

            </div>

        <?php else: ?>

            <p class="text-muted">Este reloj no tiene imagen.</p>

        <?php endif; ?>

        <!-- Informacion del producto -->
        <dl class="row">

            <dt class="col-sm-4">Identificador</dt>

            <dd class="col-sm-8">
                <?php
                echo htmlspecialchars($producto->id, ENT_QUOTES, 'UTF-8');
                ?>
            </dd>

            <dt class="col-sm-4">Marca</dt>

            <dd class="col-sm-8">
                <?php
                echo htmlspecialchars($producto->marca, ENT_QUOTES, 'UTF-8');
                ?>
            </dd>

            <dt class="col-sm-4">Modelo</dt>

            <dd class="col-sm-8">
                <?php
                echo htmlspecialchars($producto->modelo, ENT_QUOTES, 'UTF-8');
                ?>
            </dd>

            <dt class="col-sm-4">Precio</dt>

            <dd class="col-sm-8">
                <?php
                echo number_format((float) $producto->precio, 2, ',', '.') . ' €';
                ?>
            </dd>

            <dt class="col-sm-4">Stock</dt>

            <dd class="col-sm-8">
                <?php
                echo htmlspecialchars((string) $producto->stock, ENT_QUOTES, 'UTF-8');
                ?> unidades
            </dd>

            <dt class="col-sm-4">Categoria</dt>

            <dd class="col-sm-8">
                <?php
                echo htmlspecialchars($nombreCategoria, ENT_QUOTES, 'UTF-8');
                ?>
            </dd>

        </dl>

        <!-- Volver al catalogo -->
        <a href="index.php" class="btn btn-secondary">
            Volver al catalogo
        </a>

    </div>

</div>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>
