<?php

use config\Config;
use services\CategoriasService;

require_once __DIR__ . '/../../vendor/autoload.php';

// Responder con JSON y código HTTP
function responder(int $codigo, $datos = null): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');

    if ($datos !== null) {
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }

    exit;
}

try {

    // Solo se permite el método GET
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        responder(405, ['error' => 'Método no permitido']);
    }

    // Obtener conexión y crear servicio
    $config = Config::getInstance();
    $pdo = $config->getDb();

    $categoriasService = new CategoriasService($pdo);

    // Buscar una categoría por nombre
    if (isset($_GET['nombre'])) {

        $nombre = trim($_GET['nombre']);

        if ($nombre === '') {
            responder(400, ['error' => 'Debes indicar un nombre de categoría']);
        }

        $categoria = $categoriasService->findByName($nombre);

        if (!$categoria) {
            responder(404, ['error' => 'Categoría no encontrada']);
        }

        responder(200, [
            'id' => $categoria->getId(),
            'nombre' => $categoria->nombre
        ]);
    }

    // Listar todas las categorías
    $categorias = $categoriasService->findAll();

    $resultado = [];

    foreach ($categorias as $categoria) {
        $resultado[] = [
            'id' => $categoria->getId(),
            'nombre' => $categoria->nombre
        ];
    }

    responder(200, $resultado);

} catch (\Throwable $e) {

    responder(500, ['error' => 'Error interno del servidor']);

}
