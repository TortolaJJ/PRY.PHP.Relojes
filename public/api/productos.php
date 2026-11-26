<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../src/config/Config.php';
require_once __DIR__ . '/../../src/service/ProductosService.php';
require_once __DIR__ . '/../../src/service/UsersService.php';

use config\Config;
use models\Producto;
use models\User;
use services\ProductosService;
use services\UsersService;


header('Content-Type: application/json; charset=utf-8');


function responder(int $codigo, $datos = null): never
{
    http_response_code($codigo);
    if ($datos !== null) {
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
    exit;
}


function requiereAdmin($user): void
{
    if (!$user || $user->rol !== 'admin') {
        header('WWW-Authenticate: Basic realm="API Relojes"');

        responder(401, [
            'error' => 'Debes iniciar sesión como administrador'
        ]);
    }
}



function productoToArray(Producto $p): array
{
    return [
        'id'           => (string) $p->id,
        'marca'        => $p->marca,
        'modelo'       => $p->modelo,
        'precio'       => (float) $p->precio,
        'stock'        => (int) $p->stock,
        'imagen'       => $p->imagen,
        'categoria_id' => $p->categoriaId,
    ];
}


function autenticar(UsersService $usersService): User
{
    $usuario = $_SERVER['PHP_AUTH_USER'] ?? null;
    $password = $_SERVER['PHP_AUTH_PW'] ?? null;

    // Obtener las cabeceras HTTP directamente
    $authHeader = '';

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $nombre => $valor) {
            if (strcasecmp($nombre, 'Authorization') === 0) {
                $authHeader = $valor;
                break;
            }
        }
    }

    if ($authHeader === '') {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';
    }

    if (($usuario === null || $password === null) && $authHeader !== '') {
        if (stripos($authHeader, 'Basic ') === 0) {
            $credenciales = base64_decode(substr($authHeader, 6), true);

            if ($credenciales !== false && strpos($credenciales, ':') !== false) {
                [$usuario, $password] = explode(':', $credenciales, 2);
            }
        }
    }

    if ($usuario === null || $password === null) {
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Debes autenticarte']);
    }

    try {
        return $usersService->authenticate($usuario, $password);
    } catch (Exception $e) {
        header('WWW-Authenticate: Basic realm="API Productos"');
        responder(401, ['error' => 'Usuario o contraseña incorrectos']);
    }
}


function exigirAdmin(User $user): void
{
    if ($user->rol !== 'admin') {
        responder(403, [
            'error' => 'No tienes permisos para esta operación'
        ]);
    }
}






try {
    $config           = Config::getInstance();
    $productosService = new ProductosService($config->db);
    $usersService     = new UsersService($config->db);
} catch (Throwable $e) {
    responder(500, ['error' => 'No se ha podido conectar con la base de datos']);
}

$metodo = $_SERVER['REQUEST_METHOD'];




$id = $_GET['id'] ?? null;

if ($id !== null && !\Ramsey\Uuid\Uuid::isValid($id)) {
    responder(400, ['error' => 'El id debe ser un UUID válido']);
}

try {
    switch ($metodo) {

        case 'GET':
            if ($id !== null) {
                 autenticar($usersService);
               // GET ?id=UUID -> obtener un producto
                $producto = $productosService->findById($id);

                if (!$producto) {
                    responder(404, ['error' => "No existe el producto con id $id"]);
                }

                responder(200, productoToArray($producto));
            }

            // GET sin id -> obtener todos los productos
            $buscar = $_GET['buscar'] ?? null;

            $productos = $productosService->findAll();

            responder(200, array_map('productoToArray', $productos));
            break;

        default:
            header('Allow: GET, POST, PUT, DELETE');
            responder(405, ['error' => "Método $metodo no permitido"]);
    }

} catch (Throwable $e) {
    responder(500, ['error' => 'Error interno del servidor']);
}




