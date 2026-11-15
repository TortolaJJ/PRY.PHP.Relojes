<?php

namespace config;

use Dotenv\Dotenv;
use PDO;

class Config
{
    private static $instance = null;

    private $postgresDb;
    private $postgresUser;
    private $postgresPassword;
    private $postgresHost;
    private $postgresPort;

    private $db;

    private $rootPath;
    private $uploadPath;
    private $uploadUrl = 'http://localhost:8080/uploads/';

    private function __construct()
    {
        // Ruta principal del proyecto
        $this->rootPath = dirname(__DIR__, 2) . '/';

        // Ruta donde se guardaran las imagenes
        $this->uploadPath = $this->rootPath . 'public/uploads/';

        // Cargar variables del archivo .env
        $dotenv = Dotenv::createImmutable($this->rootPath);
        $dotenv->load();

        // Obtener los datos de conexion
        $this->postgresDb = $_ENV['POSTGRES_DB'];
        $this->postgresUser = $_ENV['POSTGRES_USER'];
        $this->postgresPassword = $_ENV['POSTGRES_PASSWORD'];
        $this->postgresHost = $_ENV['POSTGRES_HOST'];
        $this->postgresPort = $_ENV['POSTGRES_PORT'];

        // Crear conexion con PostgreSQL
        $this->db = new PDO(
            "pgsql:host={$this->postgresHost};port={$this->postgresPort};dbname={$this->postgresDb}",
            $this->postgresUser,
            $this->postgresPassword
        );

        // Activar el control de errores
        $this->db->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    // Obtener la unica instancia
    public static function getInstance(): Config
    {
        if (self::$instance === null) {
            self::$instance = new Config();
        }

        return self::$instance;
    }

    // Obtener la conexion
    public function getDb(): PDO
    {
        return $this->db;
    }

    // Obtener propiedades de configuracion
    public function __get($name)
    {
        return $this->$name;
    }

    // Modificar propiedades de configuracion
    public function __set($name, $value)
    {
        $this->$name = $value;
    }
}
