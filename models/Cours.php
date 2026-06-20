<?php

require_once __DIR__ . '/../config.php';

class Cours
{
    public const STATUS_PENDING = 'en_attente';
    public const STATUS_PUBLISHED = 'publie';
    public const STATUS_REFUSED = 'refuse';

    private $db;

    public function __construct()
    {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function create($userId, $titre, $description, $contenuTextuel, $fichierPdf = null, $fichierVideo = null, $lienVideo = null, $etat = self::STATUS_PENDING)
    {
        try {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=0");

            $sql = "INSERT INTO cours (user_id, titre, description, contenu_textuel, fichier_pdf, fichier_video, lien_video, statut, date_creation, date_modification)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $titre, $description, $contenuTextuel, $fichierPdf, $fichierVideo, $lienVideo, $etat]);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating cours: " . $e->getMessage());
            return false;
        } finally {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=1");
        }
    }

    public function update($id, $titre, $description, $contenuTextuel, $fichierPdf = null, $fichierVideo = null, $lienVideo = null)
    {
        try {
            $sql = "UPDATE cours 
                    SET titre = ?, description = ?, contenu_textuel = ?, 
                        fichier_pdf = COALESCE(?, fichier_pdf),
                        fichier_video = COALESCE(?, fichier_video),
                        lien_video = COALESCE(?, lien_video),
                        date_modification = NOW()
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$titre, $description, $contenuTextuel, $fichierPdf, $fichierVideo, $lienVideo, $id]);
        } catch (PDOException $e) {
            error_log("Error updating cours: " . $e->getMessage());
            return false;
        }
    }

    public function updateStatus($id, $etat, $adminId = null)
    {
        try {
            $sql = "UPDATE cours 
                    SET statut = ?, date_modification = NOW(), admin_id = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$etat, $adminId, $id]);
        } catch (PDOException $e) {
            error_log("Error updating cours status: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id)
    {
        try {
            // Récupérer les fichiers avant suppression
            $cours = $this->findById($id);
            
            $sql = "DELETE FROM cours WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$id]);
            
            // Supprimer les fichiers physiques
            if ($result && $cours) {
                if ($cours['fichier_pdf']) {
                    $pdfPath = __DIR__ . '/../public/uploads/pdf/' . $cours['fichier_pdf'];
                    if (file_exists($pdfPath)) {
                        unlink($pdfPath);
                    }
                }
                if ($cours['fichier_video']) {
                    $videoPath = __DIR__ . '/../public/uploads/videos/' . $cours['fichier_video'];
                    if (file_exists($videoPath)) {
                        unlink($videoPath);
                    }
                }
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Error deleting cours: " . $e->getMessage());
            return false;
        }
    }

    public function findById($id)
    {
        try {
            $sql = "SELECT c.*, 
                           u.first_name, u.last_name, u.email
                    FROM cours c
                    LEFT JOIN users u ON c.user_id = u.id
                    WHERE c.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching cours: " . $e->getMessage());
            return null;
        }
    }

    public function findAllPublished()
    {
        try {
            $sql = "SELECT c.*, u.first_name, u.last_name,
                           (SELECT COUNT(*) FROM sponsors s WHERE s.cours_id = c.id AND s.statut = 'approuve') as has_sponsor
                    FROM cours c
                    LEFT JOIN users u ON c.user_id = u.id
                    WHERE c.statut = ?
                    ORDER BY c.date_creation DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([self::STATUS_PUBLISHED]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching published cours: " . $e->getMessage());
            return [];
        }
    }

    public function findAll($filters = [])
    {
        try {
            $sql = "SELECT c.*, 
                           u.first_name, u.last_name,
                           (SELECT COUNT(*) FROM sponsors s WHERE s.cours_id = c.id AND s.statut = 'approuve') as has_sponsor
                    FROM cours c
                    LEFT JOIN users u ON c.user_id = u.id
                    WHERE 1 = 1";
            $params = [];

            if (!empty($filters['statut'])) {
                $sql .= " AND c.statut = ?";
                $params[] = $filters['statut'];
            }

            if (!empty($filters['search'])) {
                // Recherche par titre (nom) de cours
                $sql .= " AND c.titre LIKE ?";
                $pattern = "%" . $filters['search'] . "%";
                $params[] = $pattern;
            }

            $sql .= " ORDER BY c.date_creation DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching cours: " . $e->getMessage());
            return [];
        }
    }

    public function countByStatus()
    {
        try {
            $sql = "SELECT 
                        COUNT(*) AS total,
                        COUNT(CASE WHEN statut = :published THEN 1 END) AS published,
                        COUNT(CASE WHEN statut = :pending THEN 1 END) AS pending,
                        COUNT(CASE WHEN statut = :refused THEN 1 END) AS refused
                    FROM cours";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':published' => self::STATUS_PUBLISHED,
                ':pending' => self::STATUS_PENDING,
                ':refused' => self::STATUS_REFUSED
            ]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: [
                'total' => 0,
                'published' => 0,
                'pending' => 0,
                'refused' => 0
            ];
        } catch (PDOException $e) {
            error_log("Error counting cours: " . $e->getMessage());
            return [
                'total' => 0,
                'published' => 0,
                'pending' => 0,
                'refused' => 0
            ];
        }
    }
}
?>

