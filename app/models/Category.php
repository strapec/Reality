<?php

class Category
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function all(): array
    {
        try {
            $sql = "SELECT c.*, COUNT(e.ID_estate) AS estates_count 
                    FROM categories c 
                    LEFT JOIN estates e ON c.ID_category = e.ID_category 
                    GROUP BY c.ID_category";

            $stmt = $this->db->query($sql);

            return $stmt->fetchAll();

        } catch (PDOException $e) {
            Helper::log("Category::all ERROR: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }

        public function allhome(): array
{
    try {
        // SQL dopyt obalený v bezpečnom try-catch bloku
        // Uisti sa, že tvoja tabuľka sa v DB volá presne takto (veľké/malé písmená)
        $sql = "SELECT * FROM categories ORDER BY name ASC"; 
        
        $stmt = $this->db->query($sql);
        if ($stmt) {
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return [];
    } catch (\PDOException $e) {
        // Ak dopyt zlyhá, web nespadne, ale vráti prázdne pole
        return [];
    } catch (\Throwable $e) {
        return [];
    }
}

    public function find(int $id): object|false
    {
        try {
            $sql = "SELECT * FROM categories WHERE ID_category = :id";
            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                'id' => $id
            ]);

            return $stmt->fetch();

        } catch (PDOException $e) {
            Helper::log("Category::find ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    public function create(string $name): bool
    {
        try {
            $sql = "INSERT INTO categories (name)
                    VALUES (:name)";

            $stmt = $this->db->prepare($sql);

            return $stmt->execute([
                'name' => $name
            ]);

        } catch (PDOException $e) {
            Helper::log("Category::create ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    public function update($id, $name) {
    try {
        // 1. Skontroluj, či sa stĺpec v DB naozaj volá ID_category (ak id, prepíš to na id = :id)
        $sql = "UPDATE categories SET name = :name WHERE ID_category = :id";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            'id' => $id,
            'name' => $name
        ]);

    } catch (PDOException $e) {
        // Ak SQL dopyt obsahuje chybu (napr. zlý názov stĺpca alebo tabuľky), crashne to sem a vypíše presný dôvod
        echo "<h3><b style='color:red;'>SQL CHYBA:</b></h3>";
        die($e->getMessage());
    }
}

    public function delete(int $id): bool
    {
        try {
            $sql = "DELETE FROM categories WHERE ID_category = :id";
            $stmt = $this->db->prepare($sql);

            return $stmt->execute([
                'id' => $id
            ]);

        } catch (PDOException $e) {
            Helper::log("Category::delete ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
}