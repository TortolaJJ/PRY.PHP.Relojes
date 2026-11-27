<?php

namespace services;

use models\Producto;
use PDO;
use Ramsey\Uuid\Uuid;

require_once __DIR__ . '/../models/Producto.php';

class ProductosService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Buscar todos los productos
    public function findAll()
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM productos ORDER BY id ASC"
        );

        $stmt->execute();

        $productos = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $producto = new Producto(
                $row['id'],
                $row['marca'],
                $row['modelo'],
                $row['precio'],
                $row['stock'],
                $row['imagen'],
                $row['categoria_id']
            );

            $productos[] = $producto;
        }

        return $productos;
    }

    // Buscar un producto por su ID
    public function findById($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM productos WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $producto = new Producto(
            $row['id'],
            $row['marca'],
            $row['modelo'],
            $row['precio'],
            $row['stock'],
            $row['imagen'],
            $row['categoria_id']
        );

        return $producto;
    }
// Buscar productos por marca o modelo
public function search($termino)
{
    $stmt = $this->pdo->prepare(
        "SELECT * FROM productos
         WHERE marca ILIKE :termino OR modelo ILIKE :termino
         ORDER BY id ASC"
    );

    $stmt->execute([
        'termino' => '%' . $termino . '%'
    ]);

    $productos = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $producto = new Producto(
            $row['id'],
            $row['marca'],
            $row['modelo'],
            $row['precio'],
            $row['stock'],
            $row['imagen'],
            $row['categoria_id']
        );

        $productos[] = $producto;
    }

    return $productos;
}






    // Crear un producto nuevo
    public function create(Producto $producto)
    {
        $id = Uuid::uuid4()->toString();

        $stmt = $this->pdo->prepare(
            "INSERT INTO productos
            (id, marca, modelo, precio, stock, imagen, categoria_id)
            VALUES
            (:id, :marca, :modelo, :precio, :stock, :imagen, :categoria_id)"
        );

        $stmt->execute([
            'id' => $id,
            'marca' => $producto->marca,
            'modelo' => $producto->modelo,
            'precio' => $producto->precio,
            'stock' => $producto->stock,
            'imagen' => $producto->imagen,
            'categoria_id' => $producto->categoriaId
        ]);

        return $id;
    }

    // Modificar un producto
    public function update(Producto $producto)
    {
        $stmt = $this->pdo->prepare(
            "UPDATE productos SET
                marca = :marca,
                modelo = :modelo,
                precio = :precio,
                stock = :stock,
                imagen = :imagen,
                categoria_id = :categoria_id
            WHERE id = :id"
        );

        return $stmt->execute([
            'id' => $producto->id,
            'marca' => $producto->marca,
            'modelo' => $producto->modelo,
            'precio' => $producto->precio,
            'stock' => $producto->stock,
            'imagen' => $producto->imagen,
            'categoria_id' => $producto->categoriaId
        ]);
    }

    // Eliminar un producto por su ID
    public function delete($id)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM productos WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
