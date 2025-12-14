<?php

require_once "../database.php";

class Apparatus extends Database {

    public $id = "";
    public $name = "";
    public $description = "";
    public $quantity = "";
    public $status = "";

    public function addApparatus() {
        $sql = "INSERT INTO apparatus (name, description, quantity, status) VALUES (:name, :description, :quantity, :status)";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":name", $this->name);
        $query->bindParam(":description", $this->description);
        $query->bindParam(":quantity", $this->quantity);
        $query->bindParam(":status", $this->status);
        return $query->execute();
    }

    public function viewApparatus($search = "") {
        $sql = "SELECT * FROM apparatus WHERE name LIKE CONCAT('%', :search, '%') ORDER BY name ASC";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":search", $search);
        
        if ($query->execute()) {
            return $query->fetchAll();
        } else {
            return null;
        }
    }

    public function fetchApparatus($aid) {
        $sql = "SELECT * FROM apparatus WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $aid);
        
        if ($query->execute()) {
            return $query->fetch();
        } else {
            return null;
        }
    }

    public function editApparatus($aid) {
        $sql = "UPDATE apparatus SET name=:name, description=:description, quantity=:quantity, status=:status WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":name", $this->name);
        $query->bindParam(":description", $this->description);
        $query->bindParam(":quantity", $this->quantity);
        $query->bindParam(":status", $this->status);
        $query->bindParam(":id", $aid);
        return $query->execute();
    }

    public function deleteApparatus($aid) {
        $sql = "DELETE FROM apparatus WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $aid);
        return $query->execute();
    }

}

?>