<?php

use services\SessionService;

require_once __DIR__ . '/../vendor/autoload.php';

// Crear el servicio de sesiones
$sessionService = SessionService::getInstance();

// Cerrar la sesion del usuario
$sessionService->logout();

// Volver a la pagina principal
header('Location: index.php');
exit;

?>
