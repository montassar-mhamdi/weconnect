<?php

require_once __DIR__ . '/../config.php';

class Sponsor
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_APPROVED = 'approuve';
    public const STATUS_REFUSED = 'refuse';

    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function create($coursId, $userId, $nomSociete, $informationsContact, $proposition, $etat = self::STATUS_PENDING)
    {
        try {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=0");

            $sql = "INSERT INTO sponsors (cours_id, user_id, nom_societe, informations_contact, proposition, statut, date_demande)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$coursId, $userId, $nomSociete, $informationsContact, $proposition, $etat]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating sponsor: " . $e->getMessage());
            return false;
        } finally {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=1");
        }
    }

    public function updateStatus($id, $etat, $adminId = null)
    {
        try {
            $sql = "UPDATE sponsors 
                    SET statut = ?, date_validation = NOW(), admin_id = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$etat, $adminId, $id]);
        } catch (PDOException $e) {
            error_log("Error updating sponsor status: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT s.*, 
                           c.titre AS cours_titre,
                           u.first_name, u.last_name, u.email
                    FROM sponsors s
                    LEFT JOIN cours c ON s.cours_id = c.id
                    LEFT JOIN users u ON s.user_id = u.id
                    WHERE s.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching sponsor: " . $e->getMessage());
            return null;
        }
    }

    public function findAll($filters = [])
    {
        try {
            $sql = "SELECT s.*, 
                           c.titre AS cours_titre,
                           u.first_name, u.last_name, u.email
                    FROM sponsors s
                    LEFT JOIN cours c ON s.cours_id = c.id
                    LEFT JOIN users u ON s.user_id = u.id
                    WHERE 1 = 1";
            $params = [];

            if (!empty($filters['statut'])) {
                $sql .= " AND s.statut = ?";
                $params[] = $filters['statut'];
            }

            if (!empty($filters['cours_id'])) {
                $sql .= " AND s.cours_id = ?";
                $params[] = $filters['cours_id'];
            }

            $sql .= " ORDER BY s.date_demande DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching sponsors: " . $e->getMessage());
            return [];
        }
    }

    public function findByCoursId($coursId)
    {
        try {
            $sql = "SELECT s.*, 
                           u.first_name, u.last_name
                    FROM sponsors s
                    LEFT JOIN users u ON s.user_id = u.id
                    WHERE s.cours_id = ? AND s.statut = ?
                    ORDER BY s.date_validation DESC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$coursId, self::STATUS_APPROVED]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching sponsor by cours: " . $e->getMessage());
            return null;
        }
    }
}
?>

