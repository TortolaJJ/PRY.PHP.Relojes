<?php

use config\Config;
use services\UsersService;
use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Iniciar la sesion
$sessionService = SessionService::getInstance();

// Comprobar si el usuario ya ha iniciado sesion
if ($sessionService->isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Obtener la conexion con PostgreSQL
$config = Config::getInstance();
$pdo = $config->getDb();

// Crear el servicio de usuarios
$usersService = new UsersService($pdo);

// Variables del formulario
$error = '';
$username = '';

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validar los campos
    if ($username === '' || $password === '') {

        $error = 'Debes introducir tu nombre y contraseña.';

    } else {

        try {

            // Comprobar los datos del usuario
            $user = $usersService->authenticate(
                $username,
                $password
            );

            // Guardar el usuario en la sesion
            $sessionService->setUser($user);

            // Redirigir al catalogo
            header('Location: index.php');
            exit;

        } catch (\Exception $e) {

            $error = 'Nombre o contraseña incorrectos.';

        }
    }
}

// Incluir la cabecera
require_once __DIR__ . '/header.php';

?>

<div class="row justify-content-center">

    <div class="col-md-6 col-lg-5">

        <div class="card shadow-sm">

            <div class="card-body p-4">

                <h2 class="text-center mb-4">
                    Iniciar sesión
                </h2>

                <!-- Mensaje de error -->
                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">
                        <?php
                        echo htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </div>

                <?php endif; ?>

                <!-- Formulario de acceso -->
                <form action="login.php" method="POST">

                    <!-- Nombre -->
                    <div class="mb-3">

                        <label for="username" class="form-label">
                            Nombre de usuario
                        </label>

                        <input
                            type="text"
                            name="username"
                            id="username"
                            class="form-control"
                            value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                            maxlength="100"
                            required>

                    </div>

                    <!-- Contraseña -->
                    <div class="mb-3">

                        <label for="password" class="form-label">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            required>

                    </div>

                    <!-- Botones -->
                    <div class="d-grid gap-2">

                        <button type="submit" class="btn btn-primary">
                            Entrar
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Volver al catálogo
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<?php

// Incluir el pie de pagina
require_once __DIR__ . '/footer.php';

?>
