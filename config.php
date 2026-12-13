<?php
class Database
{
    private $db = "";
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "mellune";
    private $port="3306";

    public function __construct()
    {

    try {
    $this->db = new PDO("mysql:host=$this->servername;port=$this->port;dbname=$this->dbname", $this->username, $this->password);
    $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return "Connected successfully";
    } catch (Exception $e) {
    return "Connection failed: " . $e->getMessage();
    }
    }

    public function getConnection()
    {
        return $this->db;
    }
}
?>