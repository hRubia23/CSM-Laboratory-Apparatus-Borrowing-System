<?php

class Database {

    private $host;
    private $username;
    private $password;
    private $dbname;
    protected $conn;

    public function __construct() {
        // Load from environment variables if available, otherwise use defaults
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASSWORD') ?: '';
        $this->dbname = getenv('DB_NAME') ?: 'csm_lab_db';
    }

    public function connect() {
        $this->conn = new PDO("mysql:host=$this->host;dbname=$this->dbname", $this->username, $this->password);
        return $this->conn;
    }

}

?>
