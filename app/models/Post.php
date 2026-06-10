<?php

class Estate
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Načíta všetky inzeráty aj s názvami lokalít, kategórií a maklérov
    public function all(): array
{
    try {
        $sql = "SELECT e.*, 
                       l.name AS location_name, 
                       c.name AS category_name, 
                       a.name AS agent_name,
                       p.path AS main_image
                FROM estates e
                JOIN locations l ON e.ID_location = l.ID_location
                JOIN categories c ON e.ID_category = c.ID_category
                JOIN agents a ON e.ID_agent = a.ID_user
                LEFT JOIN photos p ON e.ID_estate = p.ID_estate AND p.is_main = 1
                ORDER BY e.ID_estate DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        Helper::log("Estate::all ERROR: " . $e->getMessage(), 'ERROR');
        return [];
    }
}

public function allhome(): array
{
    try {
        $sql = "SELECT e.*, 
                       l.name AS location_name, 
                       c.name AS category_name, 
                       a.name AS agent_name,
                       p.path AS main_image
                FROM estates e
                JOIN locations l ON e.ID_location = l.ID_location
                JOIN categories c ON e.ID_category = c.ID_category
                JOIN agents a ON e.ID_agent = a.ID_user
                LEFT JOIN photos p ON e.ID_estate = p.ID_estate AND p.is_main = 1
                WHERE e.status = 'published' -- TÁTO PODMIENKA ZABEZPEČÍ FILTROVANIE
                ORDER BY e.ID_estate DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        Helper::log("Estate::all ERROR: " . $e->getMessage(), 'ERROR');
        return [];
    }
}

public function search($categoryId = null, $offerType = null, $locationId = null): array
{
    try {
        // Základný dopyt pre publikované inzeráty
        $sql = "SELECT e.*, 
                       l.name AS location_name, 
                       c.name AS category_name, 
                       a.name AS agent_name,
                       p.path AS main_image
                FROM estates e
                JOIN locations l ON e.ID_location = l.ID_location
                JOIN categories c ON e.ID_category = c.ID_category
                JOIN agents a ON e.ID_agent = a.ID_user
                LEFT JOIN photos p ON e.ID_estate = p.ID_estate AND p.is_main = 1
                WHERE e.status = 'published'";
        
        $params = [];

        // Dynamické pridávanie podmienok podľa vyplneného filtra
        if (!empty($categoryId)) {
            $sql .= " AND e.ID_category = :category_id";
            $params['category_id'] = $categoryId;
        }

        if (!empty($offerType)) {
            $sql .= " AND e.offer_type = :offer_type";
            $params['offer_type'] = $offerType;
        }

        if (!empty($locationId)) {
            $sql .= " AND e.ID_location = :location_id";
            $params['location_id'] = $locationId;
        }

        $sql .= " ORDER BY e.ID_estate DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        Helper::log("Estate::search ERROR: " . $e->getMessage(), 'ERROR');
        return [];
    }
}

    // Nájde jeden konkrétny inzerát podľa ID
    public function find(int $id): array|false
    {
        try {
            $sql = "SELECT e.*, 
                           l.name AS location_name, 
                           c.name AS category_name, 
                           a.name AS agent_name
                    FROM estates e
                    JOIN locations l ON e.ID_location = l.ID_location
                    JOIN categories c ON e.ID_category = c.ID_category
                    JOIN agents a ON e.ID_agent = a.ID_user
                    WHERE e.ID_estate = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            Helper::log("Estate::find ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    public function findPublished(int $id): array|false
{
    try {
        $sql = "SELECT e.*, 
                       l.name AS location_name, 
                       c.name AS category_name, 
                       a.name AS agent_name,
                       a.email AS agent_email
                FROM estates e
                LEFT JOIN locations l ON e.ID_location = l.ID_location
                LEFT JOIN categories c ON e.ID_category = c.ID_category
                LEFT JOIN agents a ON e.ID_agent = a.ID_user
                WHERE e.ID_estate = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        Helper::log("Estate::find ERROR: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

public function getEstatePhotos($id_estate): array
{
    try {
        // Vytiahne všetky fotky pre daný inzerát zo zložky photos
        $stmt = $this->db->prepare("SELECT path FROM photos WHERE ID_estate = :id_estate ORDER BY is_main DESC");
        $stmt->execute(['id_estate' => $id_estate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

    // Vytvorí nový inzerát nehnuteľnosti
    public function create(
        string $title, string $text, string $status, float $price, 
        int $land_area, int $bedrooms, int $bathrooms, 
        int $id_location, int $id_category, int $id_agent
    ): bool {
        try {
            $sql = "INSERT INTO estates (title, text, status, price, land_area, bedrooms, bathrooms, ID_location, ID_category, ID_agent) 
                    VALUES (:title, :text, :status, :price, :land_area, :bedrooms, :bathrooms, :id_location, :id_category, :id_agent)";
            
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'title'       => $title,
                'text'        => $text,
                'status'      => $status, // 'for sale' alebo 'for rent'
                'price'       => $price,
                'land_area'   => $land_area,
                'bedrooms'    => $bedrooms,
                'bathrooms'   => $bathrooms,
                'id_location' => $id_location,
                'id_category' => $id_category,
                'id_agent'    => $id_agent
            ]);

        } catch (PDOException $e) {
            Helper::log("Estate::create ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // Upraví existujúci inzerát nehnuteľnosti
    public function update(
        int $id, string $title, string $text, string $status, float $price, 
        int $land_area, int $bedrooms, int $bathrooms, 
        int $id_location, int $id_category, int $id_agent
    ): bool {
        try {
            $sql = "UPDATE estates 
                    SET title = :title, text = :text, status = :status, price = :price, 
                        land_area = :land_area, bedrooms = :bedrooms, bathrooms = :bathrooms, 
                        ID_location = :id_location, ID_category = :id_category, ID_agent = :id_agent 
                    WHERE ID_estate = :id";
            
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'id'          => $id,
                'title'       => $title,
                'text'        => $text,
                'status'      => $status,
                'price'       => $price,
                'land_area'   => $land_area,
                'bedrooms'    => $bedrooms,
                'bathrooms'   => $bathrooms,
                'id_location' => $id_location,
                'id_category' => $id_category,
                'id_agent'    => $id_agent
            ]);

        } catch (PDOException $e) {
            Helper::log("Estate::update ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // Vymaže inzerát (automaticky zmaže aj priradené fotky vďaka ON DELETE CASCADE)
    public function delete(int $id): bool
    {
        try {
            $sql = "DELETE FROM estates WHERE ID_estate = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute(['id' => $id]);
            
        } catch (PDOException $e) {
            Helper::log("Estate::delete ERROR: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
}