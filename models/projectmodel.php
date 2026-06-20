<?php
require_once __DIR__ . '/../config/database.php';

class Project {
    private $db;
    
    public function __construct() {
        $this->db = Config::getConnexion();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    public function addProject(
        string $titre, 
        int $createur_id,
        string $localisation, 
        string $date_debut, 
        string $date_fin, 
        string $statut, 
        string $description, 
        string $categorie
    ) {
        try {
            $sql = "INSERT INTO projets (titre, createur_id, localisation, date_debut, date_fin, statut, description, categorie, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                $titre, 
                $createur_id,
                $localisation, 
                $date_debut, 
                $date_fin, 
                $statut, 
                $description, 
                $categorie
            ]);
            
        } catch (PDOException $e) {
            error_log("Add Project Error: " . $e->getMessage());
            return $e->getMessage();
        }
    }
    
    public function getAllProjects() {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name, u.email 
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    ORDER BY p.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Fetch error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getProjectsByCategory($categorie) {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name 
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    WHERE p.categorie = ? 
                    ORDER BY p.date_debut DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$categorie]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching projects by category: " . $e->getMessage());
            return [];
        }
    }
    
    public function deleteProject($id) {
        try {
            // Delete tasks first (tasks are linked via projet_id)
            $sql_tasks = "DELETE FROM taches WHERE projet_id = ?";
            $stmt_tasks = $this->db->prepare($sql_tasks);
            $stmt_tasks->execute([$id]);
            
            // Delete project
            $sql = "DELETE FROM projets WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Delete error: " . $e->getMessage());
            return false;
        }
    }

    public function updateProject($id, $titre, $createur_id, $localisation, $date_debut, $date_fin, $statut, $description, $categorie) {
        try {
            $sql = "UPDATE projets 
                    SET titre = :titre, createur_id = :createur_id, 
                        localisation = :localisation, date_debut = :date_debut, date_fin = :date_fin, 
                        statut = :statut, description = :description, 
                        categorie = :categorie, updated_at = NOW() 
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':titre', $titre, PDO::PARAM_STR);
            $stmt->bindValue(':createur_id', $createur_id, PDO::PARAM_INT);
            $stmt->bindValue(':localisation', $localisation, PDO::PARAM_STR);
            $stmt->bindValue(':date_debut', $date_debut, PDO::PARAM_STR);
            $stmt->bindValue(':date_fin', $date_fin, PDO::PARAM_STR);
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
            $stmt->bindValue(':description', $description, PDO::PARAM_STR);
            $stmt->bindValue(':categorie', $categorie, PDO::PARAM_STR);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating project: " . $e->getMessage());
            return false;
        }
    }
    
    public function getProjectById($id) {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name, u.email
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    WHERE p.id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching project: " . $e->getMessage());
            return null;
        }
    }

    public function getProjectsCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM projets";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            error_log("Error counting projects: " . $e->getMessage());
            return 0;
        }
    }

    public function getAvailableProjectsCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM projets WHERE statut = 'disponible'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            error_log("Error counting available projects: " . $e->getMessage());
            return 0;
        }
    }

    public function getAvailableProjects() {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name 
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    WHERE p.statut = 'disponible' 
                    ORDER BY p.date_debut DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching available projects: " . $e->getMessage());
            return [];
        }
    }

    public function getProjectsByCreator($createur_id) {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name 
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    WHERE p.createur_id = ? 
                    ORDER BY p.date_debut DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$createur_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching projects by creator: " . $e->getMessage());
            return [];
        }
    }

    public function searchProjects($search_term) {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name 
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    WHERE p.titre LIKE ? 
                    OR p.description LIKE ? 
                    OR p.localisation LIKE ? 
                    OR p.categorie LIKE ? 
                    OR u.first_name LIKE ? 
                    OR u.last_name LIKE ? 
                    ORDER BY p.date_debut DESC";
            $stmt = $this->db->prepare($sql);
            $search_pattern = "%" . $search_term . "%";
            $stmt->execute([
                $search_pattern, 
                $search_pattern, 
                $search_pattern, 
                $search_pattern, 
                $search_pattern, 
                $search_pattern
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error searching projects: " . $e->getMessage());
            return [];
        }
    }

    public function getProjectsWithTaskCount() {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name,
                           COUNT(t.id_tache) as task_count
                    FROM projets p 
                    LEFT JOIN users u ON p.createur_id = u.id 
                    LEFT JOIN taches t ON p.id = t.id_projet 
                    GROUP BY p.id 
                    ORDER BY p.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching projects with task count: " . $e->getMessage());
            return [];
        }
    }

    // ==== PARTICIPATION METHODS ====
    
    public function participate($projetId, $userId, $message = null) {
        try {
            // Check if user previously participated and left
            $checkSql = "SELECT id, statut FROM participations 
                        WHERE projet_id = ? AND user_id = ?";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->execute([$projetId, $userId]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // User previously participated - reactivate
                if ($existing['statut'] === 'retire') {
                    $sql = "UPDATE participations 
                            SET statut = 'actif', date_participation = NOW(), message = :message
                            WHERE projet_id = :projet_id AND user_id = :user_id";
                    $stmt = $this->db->prepare($sql);
                    return $stmt->execute([
                        ':projet_id' => $projetId,
                        ':user_id' => $userId,
                        ':message' => $message
                    ]);
                }
                // Already active - return true (no error)
                return true;
            } else {
                // New participation
                $sql = "INSERT INTO participations (projet_id, user_id, message, statut) 
                        VALUES (:projet_id, :user_id, :message, 'actif')";
                $stmt = $this->db->prepare($sql);
                return $stmt->execute([
                    ':projet_id' => $projetId,
                    ':user_id' => $userId,
                    ':message' => $message
                ]);
            }
        } catch (PDOException $e) {
            error_log("Participation error: " . $e->getMessage());
            return false;
        }
    }
    
    public function isUserParticipating($projetId, $userId) {
        try {
            $sql = "SELECT COUNT(*) FROM participations 
                    WHERE projet_id = ? AND user_id = ? AND statut = 'actif'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$projetId, $userId]);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getParticipants($projetId) {
        try {
            $sql = "SELECT p.id as participation_id, p.date_participation, 
                           u.id as user_id, u.first_name, u.last_name, u.email, u.user_type
                    FROM participations p
                    INNER JOIN users u ON p.user_id = u.id
                    WHERE p.projet_id = ? AND p.statut = 'actif'
                    ORDER BY p.date_participation DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$projetId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function getParticipantsCount($projetId) {
        try {
            $sql = "SELECT COUNT(*) FROM participations 
                    WHERE projet_id = ? AND statut = 'actif'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$projetId]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    public function leaveProject($projetId, $userId) {
        try {
            $sql = "UPDATE participations 
                    SET statut = 'retire' 
                    WHERE projet_id = ? AND user_id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$projetId, $userId]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>