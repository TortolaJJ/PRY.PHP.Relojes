<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Crear el servicio de sesiones
$sessionService = \services\SessionService::getInstance();

// Comprobar si hay un usuario conectado
$isLoggedIn = $sessionService->isLoggedIn();

// Obtener los datos del usuario
$user = $sessionService->getUser();

// Mostrar el nombre del usuario o Invitado
$userName = $isLoggedIn ? $user['nombre'] : 'Invitado';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tienda de Relojes</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>

<body>

    <!-- Barra de navegación -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">

        <div class="container">

            <!-- Logo y nombre del proyecto -->
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">

    <img
        src="favicon.svg"
        alt="Logo de la tienda"
        width="35"
        height="35">

    Tienda de Relojes

</a>

            <!-- Botón para dispositivos móviles -->
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu"
                aria-controls="navbarMenu"
                aria-expanded="false"
                aria-label="Abrir menú">

                <span class="navbar-toggler-icon"></span>

            </button>

            <!-- Opciones del menú -->
            <div class="collapse navbar-collapse" id="navbarMenu">

                <ul class="navbar-nav me-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            Productos
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="create.php">
                            Crear producto
                        </a>
                    </li>

                </ul>

                <!-- Usuario y acceso -->
                <div class="d-flex align-items-center gap-3">

                    <span class="text-white">
                        <?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>
                    </span>

                    <?php if ($isLoggedIn): ?>

                        <a href="logout.php" class="btn btn-outline-light btn-sm">
                            Logout
                        </a>

                    <?php else: ?>

                        <a href="login.php" class="btn btn-outline-light btn-sm">
                            Login
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </nav>

    <!-- Contenido principal de las páginas -->
    <main class="container py-4">
