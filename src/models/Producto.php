<?php

namespace models;

use Ramsey\Uuid\Uuid;

class Producto
{
    private $id;
    private $marca;
    private $modelo;
    private $precio;
    private $stock;
    private $imagen;
    private $categoriaId;

    public function __construct(
        $id = null,
        $marca = null,
        $modelo = null,
        $precio = null,
        $stock = null,
        $imagen = null,
        $categoriaId = null
    ) {
        $this->id = $id;
        $this->marca = $marca;
        $this->modelo = $modelo;
        $this->precio = $precio;
        $this->stock = $stock;
        $this->imagen = $imagen;
        $this->categoriaId = $categoriaId;
    }

    public function getId()
    {
        return $this->id;
    }

    // Magic method for get and set
    public function __get($name)
    {
        return $this->$name;
    }

    public function __isset($name)
{
    return isset($this->$name);
}

    public function __set($name, $value)
    {
        $this->$name = $value;
    }

    private function generateUUID()
    {
        return Uuid::uuid4()->toString();
    }
}
