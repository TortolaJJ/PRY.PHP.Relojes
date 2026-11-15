<?php

use config\Config;
use services\SessionService;
use services\ProductosService;

require_once __DIR__ . '/../vendor/autoload.php';

// Crear la configuracion y obtener la conexion
$config = Config::getInstance();
$pdo = $config->getDb();

// Iniciar y gestionar la sesion
$sessionService = SessionService::getInstance();

// Comprobar si hay un usuario conectado
$isLoggedIn = $sessionService->isLoggedIn();
$user = $sessionService->getUser();

// Obtener todos los productos
$productosService = new ProductosService($pdo);
$productos = $productosService->findAll();

// Busqueda por marca o modelo
$buscar = trim($_GET['buscar'] ?? '');

if ($buscar !== '') {
    $productos = array_filter($productos, function ($producto) use ($buscar) {
        return stripos($producto->marca, $buscar) !== false
            || stripos($producto->modelo, $buscar) !== false;
    });
}


// Obtener las visitas y la fecha del ultimo login
$numeroVisitas = 0;
$ultimoLogin = 'No disponible';

if ($isLoggedIn) {
    $numeroVisitas = $sessionService->registerVisit();

    $ultimoLogin = $sessionService->getLastLogin()
        ?? 'No disponible';
}

// Incluir la cabecera
require_once __DIR__ . '/header.php';



?>

<!-- Bienvenida -->
<div class="mb-4">

    <h2>Bienvenido a nuestra tienda de relojes</h2>

    <p>Descubre nuestro catálogo de relojes.</p>

</div>

<!-- Buscador de productos -->
<form method="GET" action="index.php" class="mb-4">

    <div class="input-group">

        <input
            type="text"
            name="buscar"
            class="form-control"
            placeholder="Buscar por marca o modelo"
            value="<?php echo htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8'); ?>">

        <button type="submit" class="btn btn-primary">
            Buscar
        </button>

        <a href="index.php" class="btn btn-secondary">
            Limpiar
        </a>

    </div>

</form>

<!-- Boton para crear productos -->
<div class="mb-3">

    <a href="create.php" class="btn btn-success">
        Crear nuevo reloj
    </a>

</div>

<!-- Tabla de productos -->
<div class="table-responsive">

    <table class="table table-striped table-bordered align-middle">

        <thead class="table-dark">

            <tr>
                <th>Marca</th>
                <th>Modelo</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Imagen</th>
                <th>Acciones</th>
            </tr>

        </thead>

        <tbody>

            <?php if (count($productos) > 0): ?>

                <?php foreach ($productos as $producto): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($producto->marca, ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($producto->modelo, ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>
                            <?php echo number_format((float) $producto->precio, 2, ',', '.'); ?> €
                        </td>

                        <td>
                            <?php echo htmlspecialchars((string) $producto->stock, ENT_QUOTES, 'UTF-8'); ?>
                        </td>

                        <td>

                            <?php if (!empty($producto->imagen)): ?>

                            <img
                                    src="/uploads/<?php echo rawurlencode(basename($producto->imagen)); ?>"
                                        
                                    alt="Imagen del reloj"
                                    style="width: 90px; height: 70px; object-fit: cover;">

                            <?php else: ?>

                                Sin imagen

                            <?php endif; ?>

                        </td>

                        <td>

                            <a
                                href="details.php?id=<?php echo urlencode($producto->id); ?>"
                                class="btn btn-info btn-sm">
                                Detalles
                            </a>

                            <a
                                href="update.php?id=<?php echo urlencode($producto->id); ?>"
                                class="btn btn-warning btn-sm">
                                Editar
                            </a>

                            <a
                                href="update-image.php?id=<?php echo urlencode($producto->id); ?>"
                                class="btn btn-secondary btn-sm">
                                Imagen
                            </a>

                            <form
                                action="delete.php"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirm('¿Seguro que quieres eliminar este reloj?');">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?php echo htmlspecialchars($producto->id, ENT_QUOTES, 'UTF-8'); ?>">

                                <button type="submit" class="btn btn-danger btn-sm">
                                    Eliminar
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="text-center">
                        No se han encontrado relojes.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

<!-- Informacion de visitas del usuario -->
<?php if ($isLoggedIn): ?>

    <div class="alert alert-info mt-4">

        <p>
            <strong>Numero de visitas:</strong>
            <?php echo $numeroVisitas; ?>
        </p>

        <p>
            <strong>Fecha del ultimo login:</strong>
            <?php echo htmlspecialchars($ultimoLogin, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    </div>

<?php endif; ?>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>

