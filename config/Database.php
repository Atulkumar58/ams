<?php
class Database {
    private $host = 'localhost';
    private $db = 'ams_db';
    private $user = 'root';
    private $pass = '';
    private $conn;

    public function connect() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->db);

        if ($this->conn->connect_error) {
            die('Connection Error: ' . $this->conn->connect_error);
        }

        return $this->conn;
    }
}
