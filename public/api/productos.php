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

function leerJson(): array
{
    $cuerpo = file_get_contents('php://input');
    $datos = json_decode($cuerpo, true);

    if (!is_array($datos)) {
        responder(400, ['error' => 'El cuerpo de la petición debe ser un JSON válido']);
    }

    return $datos;
}


function validarProducto(array $d): array
{
    $errores = [];

    if (empty($d['marca']) || !is_string($d['marca'])) {
        $errores['marca'] = 'La marca es obligatoria y debe ser un texto';
    }

    if (empty($d['modelo']) || !is_string($d['modelo'])) {
        $errores['modelo'] = 'El modelo es obligatorio y debe ser un texto';
    }

    if (!isset($d['precio']) || !is_numeric($d['precio']) || $d['precio'] < 0) {
        $errores['precio'] = 'El precio debe ser un número mayor o igual a cero';
    }

    if (!isset($d['stock']) || filter_var($d['stock'], FILTER_VALIDATE_INT) === false || $d['stock'] < 0) {
        $errores['stock'] = 'El stock debe ser un entero mayor o igual a cero';
    }

    if (
        isset($d['categoria_id']) &&
        $d['categoria_id'] !== null &&
        !\Ramsey\Uuid\Uuid::isValid($d['categoria_id'])
    ) {
        $errores['categoria_id'] = 'La categoría debe tener un UUID válido';
    }

    return $errores;
}


function validarPatchProducto(array $d): array
{
    $errores = [];

    if (empty($d)) {
        return ['datos' => 'Debes indicar al menos un campo para modificar'];
    }

    $camposPermitidos = ['marca', 'modelo', 'precio', 'stock', 'categoria_id'];

    foreach ($d as $campo => $valor) {
        if (!in_array($campo, $camposPermitidos, true)) {
            $errores[$campo] = 'Este campo no se puede modificar';
        }
    }

    if (array_key_exists('marca', $d)) {
        if (!is_string($d['marca']) || trim($d['marca']) === '') {
            $errores['marca'] = 'La marca debe ser un texto no vacío';
        }
    }

    if (array_key_exists('modelo', $d)) {
        if (!is_string($d['modelo']) || trim($d['modelo']) === '') {
            $errores['modelo'] = 'El modelo debe ser un texto no vacío';
        }
    }

    if (array_key_exists('precio', $d)) {
        if (!is_numeric($d['precio']) || $d['precio'] < 0) {
            $errores['precio'] = 'El precio debe ser un número mayor o igual a cero';
        }
    }

    if (array_key_exists('stock', $d)) {
        if (
            !(is_int($d['stock']) || (is_string($d['stock']) && filter_var($d['stock'], FILTER_VALIDATE_INT) !== false))
            || $d['stock'] < 0
        ) {
            $errores['stock'] = 'El stock debe ser un entero mayor o igual a cero';
        }
    }

    if (array_key_exists('categoria_id', $d)) {
        if (
            $d['categoria_id'] !== null &&
            (!is_string($d['categoria_id']) || !\Ramsey\Uuid\Uuid::isValid($d['categoria_id']))
        ) {
            $errores['categoria_id'] = 'La categoría debe tener un UUID válido o ser null';
        }
    }

    return $errores;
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
            $buscar = trim($_GET['buscar'] ?? '');

            if ($buscar !== '') {
             $productos = $productosService->search($buscar);
            } else {
             $productos = $productosService->findAll();
            }

            responder(200, array_map('productoToArray', $productos));
            break;

            case 'POST':
            $user = autenticar($usersService);
            exigirAdmin($user);

            $datos = leerJson();
            $errores = validarProducto($datos);

            if (!empty($errores)) {
            responder(422, ['errores' => $errores]);
            }

            $producto = new Producto();
            $producto->marca = $datos['marca'];
            $producto->modelo = $datos['modelo'];
            $producto->precio = $datos['precio'];
            $producto->stock = $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? null;

            $idNuevo = $productosService->create($producto);
            $productoCreado = $productosService->findById($idNuevo);

            responder(201, productoToArray($productoCreado));
            break;

            case 'PUT':
            $user = autenticar($usersService);
            exigirAdmin($user);

            if ($id === null) {
            responder(400, ['error' => 'Debes indicar el id del producto']);
        }

            $producto = $productosService->findById($id);

            if (!$producto) {
            responder(404, ['error' => "No existe el producto con id $id"]);
        }

            $datos = leerJson();
            $errores = validarProducto($datos);

            if (!empty($errores)) {
            responder(422, ['errores' => $errores]);
        }

            $producto->marca = $datos['marca'];
            $producto->modelo = $datos['modelo'];
            $producto->precio = $datos['precio'];
            $producto->stock = $datos['stock'];
            $producto->categoriaId = $datos['categoria_id'] ?? null;

            $productosService->update($producto);

            $productoActualizado = $productosService->findById($id);

            responder(200, productoToArray($productoActualizado));
            break;


            case 'PATCH':
            $user = autenticar($usersService);
            exigirAdmin($user);

            if ($id === null) {
                responder(400, ['error' => 'Debes indicar el id del producto']);
            }

            $producto = $productosService->findById($id);

            if (!$producto) {
                responder(404, ['error' => "No existe el producto con id $id"]);
            }

            $datos = leerJson();
            $errores = validarPatchProducto($datos);

            if (!empty($errores)) {
                responder(422, ['errores' => $errores]);
            }

            if (array_key_exists('marca', $datos)) {
                $producto->marca = $datos['marca'];
            }

            if (array_key_exists('modelo', $datos)) {
                $producto->modelo = $datos['modelo'];
            }

            if (array_key_exists('precio', $datos)) {
                $producto->precio = $datos['precio'];
            }

            if (array_key_exists('stock', $datos)) {
                $producto->stock = $datos['stock'];
            }

            if (array_key_exists('categoria_id', $datos)) {
                $producto->categoriaId = $datos['categoria_id'];
            }

            $productosService->update($producto);

            $productoActualizado = $productosService->findById($id);

            responder(200, productoToArray($productoActualizado));
            break;






            case 'DELETE':
    $user = autenticar($usersService);
    exigirAdmin($user);

    if ($id === null) {
        responder(400, ['error' => 'Debes indicar el id del producto']);
    }

    $producto = $productosService->findById($id);

    if (!$producto) {
        responder(404, ['error' => "No existe el producto con id $id"]);
    }

    // Guardar la ruta de la imagen, si existe
    $rutaImagen = null;

    if (!empty($producto->imagen)) {
        $nombreImagen = basename($producto->imagen);
        $rutaImagen = __DIR__ . '/../uploads/' . $nombreImagen;
    }

    // Eliminar el producto de la base de datos
    $eliminado = $productosService->delete($id);

    if (!$eliminado) {
        responder(500, ['error' => 'No se ha podido eliminar el producto']);
    }

    // Eliminar la imagen física del servidor
    if ($rutaImagen !== null && is_file($rutaImagen)) {
        if (!unlink($rutaImagen)) {
            responder(500, ['error' => 'El producto se ha eliminado, pero no se pudo borrar su imagen']);
        }
    }

    responder(204);
    break;

        default:
            header('Allow: GET, POST, PUT, PATCH, DELETE');
            responder(405, ['error' => "Método $metodo no permitido"]);
    }

} catch (Throwable $e) {
    responder(500, ['error' => 'Error interno del servidor']);
}




