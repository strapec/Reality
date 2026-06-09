<?php

class Location {
    private $db;

    public function __construct() {
        // Predpokladám, že takto získavaš pripojenie, podobne ako v ostatných modeloch
        $this->db = (new Database())->getConnection();
    }

    // Načítanie všetkých lokácií (využiješ v admin.php pre tabuľku)
    public function all() {
        try {
            $stmt = $this->db->query("SELECT * FROM locations ORDER BY name ASC");
            return $stmt->fetchAll(PDO::FETCH_OBJ); // alebo FETCH_ASSOC podľa toho, čo používaš
        } catch (PDOException $e) {
            return [];
        }
    }

    // Nájdenie jednej konkrétnej lokácie (využiješ pri Location Edit)
    public function find($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM locations WHERE ID_location = :id");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch(PDO::FETCH_OBJ);
        } catch (PDOException $e) {
            return null;
        }
    }

    // Vytvorenie novej lokácie (využiješ v location-create.php)
    public function create($name) {
        try {
            $stmt = $this->db->prepare("INSERT INTO locations (name) VALUES (:name)");
            return $stmt->execute(['name' => $name]);
        } catch (PDOException $e) {
            return false;
        }
    }

    // Úprava lokácie
    public function update($id, $name) {
        try {
            $stmt = $this->db->prepare("UPDATE locations SET name = :name WHERE ID_location = :id");
            return $stmt->execute([
                'id' => $id,
                'name' => $name
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    // Zmazanie lokácie
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM locations WHERE ID_location = :id");
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            return false;
        }
    }
}