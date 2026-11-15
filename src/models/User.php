<?php

namespace models;

use Ramsey\Uuid\Uuid;

class User
{
    private $id;
    private $nombre;
    private $email;
    private $password;
    private $rol;

    public function __construct(
        $id = null,
        $nombre = null,
        $email = null,
        $password = null,
        $rol = null
    ) {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->password = $password;
        $this->rol = $rol;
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

    public function __set($name, $value)
    {
        $this->$name = $value;
    }

    private function generateUUID()
    {
        return Uuid::uuid4()->toString();
    }
}
