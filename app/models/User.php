<?php

class Agent
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // READ - všetci makléri + počet ich inzerátov (estates_count)
    public function all(): array
    {
        try {
            $sql = "
                SELECT a.*, COUNT(e.ID_estate) as estates_count
                FROM agents a
                LEFT JOIN estates e ON e.ID_agent = a.ID_user
                GROUP BY a.ID_user
                ORDER BY a.ID_user DESC
            ";

            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            Helper::log('Agent::all - ' . $e->getMessage(), 'ERROR');
            return [];
        }
    }

    // READ - jeden konkrétny maklér podle ID
    public function find(int $id): array|false
    {
        try {
            $sql = "SELECT * FROM agents WHERE ID_user = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id]);

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            Helper::log('Agent::find - ' . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // CREATE - pridanie nového makléra
    public function create(
        string $name,
        string $email,
        string $password,
        ?string $note = null
    ): bool {
        try {
            $sql = "
                INSERT INTO agents (name, email, password, note)
                VALUES (:name, :email, :password, :note)
            ";

            $stmt = $this->db->prepare($sql);

            return $stmt->execute([
                'name'     => $name,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'note'     => $note
            ]);
        } catch (Exception $e) {
            Helper::log('Agent::create - ' . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // UPDATE - úprava dát makléra
    public function update(
        int $id,
        string $name,
        string $email,
        string $password,
        ?string $note = null
    ): bool {
        try {
            if (!empty($password)) {
                // Ak zadal nové heslo, zmeníme ho aj s hashovaním
                $sql = "
                    UPDATE agents
                    SET name = :name,
                        email = :email,
                        password = :password,
                        note = :note
                    WHERE ID_user = :id
                ";

                $params = [
                    'id'       => $id,
                    'name'     => $name,
                    'email'    => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'note'     => $note
                ];
            } else {
                // Ak pole pre heslo nechal prázdne, heslo v DB nemením
                $sql = "
                    UPDATE agents
                    SET name = :name,
                        email = :email,
                        note = :note
                    WHERE ID_user = :id
                ";

                $params = [
                    'id'    => $id,
                    'name'  => $name,
                    'email' => $email,
                    'note'  => $note
                ];
            }

            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);

        } catch (Exception $e) {
            Helper::log('Agent::update - ' . $e->getMessage(), 'ERROR');
            return false;
        }
    }

    // DELETE - zmazanie makléra (len ak nemá priradené inzeráty kvôli RESTRICT)
    public function delete(int $id): bool
    {
        try {
            $sql = "DELETE FROM agents WHERE ID_user = :id";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute(['id' => $id]);

        } catch (Exception $e) {
            Helper::log('Agent::delete - ' . $e->getMessage(), 'ERROR');
            return false;
        }
    }
}