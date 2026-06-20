<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/projectmodel.php';
require_once __DIR__ . '/../models/User.php';

class ProjectController
{
    private $projectModel;
    private $userModel;
    public $conn; // Pour les méthodes qui ont besoin de la connexion
    
    public function __construct()
    {
        $this->projectModel = new Project();
        $db = Config::getConnexion();
        $this->userModel = new User($db);
        $this->conn = $db; // Stocker la connexion pour les nouvelles méthodes
    }

    // ==================== MÉTHODES DE BASE ====================
    
    public function getProjectsByCategory($categorie)
    {
        if (empty($categorie)) {
            return [];
        }
        return $this->projectModel->getProjectsByCategory($categorie);
    }

    public function getAllProjects()
    {
        return $this->projectModel->getAllProjects();
    }

    public function getProjectById($id)
    {
        return $this->projectModel->getProjectById($id);
    }
    
    public function addProject($titre, $createur_id, $localisation, $date_debut, $date_fin, $statut, $description, $categorie)
    {
        // Validation basic
        if (empty($titre) || empty($createur_id) || empty($localisation) || empty($date_debut) || empty($statut) || empty($description) || empty($categorie)) {
            return "Tous les champs obligatoires doivent être remplis.";
        }

        return $this->projectModel->addProject(
            $titre, 
            $createur_id, 
            $localisation, 
            $date_debut, 
            $date_fin, 
            $statut, 
            $description, 
            $categorie
        );
    }

    public function updateProject($id, $titre, $createur_id, $localisation, $date_debut, $date_fin, $statut, $description, $categorie)
    {
        return $this->projectModel->updateProject(
            $id, 
            $titre, 
            $createur_id, 
            $localisation, 
            $date_debut, 
            $date_fin, 
            $statut, 
            $description, 
            $categorie
        );
    }

    public function deleteProject($id)
    {
        return $this->projectModel->deleteProject($id);
    }

    public function getAvailableProjects()
    {
        return $this->projectModel->getAvailableProjects();
    }

    public function getProjectsByCreator($createur_id)
    {
        if (empty($createur_id)) {
            return [];
        }
        return $this->projectModel->getProjectsByCreator($createur_id);
    }

    public function getProjectsByStatus($status)
    {
        if (empty($status)) {
            return [];
        }
        $projects = $this->getAllProjects();
        return array_filter($projects, function($p) use ($status) {
            return $p['statut'] === $status;
        });
    }

    public function getProjectsWithFilters($filters = [])
    {
        $category = $filters['category'] ?? '';
        $status = $filters['status'] ?? '';
        $location = $filters['location'] ?? '';
        $search = $filters['search'] ?? '';

        $projects = [];

        if (!empty($search)) {
            $projects = $this->searchProjects($search);
        } elseif (!empty($category)) {
            $projects = $this->getProjectsByCategory($category);
        } else {
            $projects = $this->getAllProjects();
        }

        if (!empty($status) && $projects) {
            $projects = array_filter($projects, function ($project) use ($status) {
                return $project['statut'] === $status;
            });
        }

        if (!empty($location) && $projects) {
            $projects = array_filter($projects, function ($project) use ($location) {
                return stripos($project['localisation'] ?? '', $location) !== false;
            });
        }

        return array_values($projects);
    }

    public function getProjectsCount()
    {
        return $this->projectModel->getProjectsCount();
    }

    public function getAvailableProjectsCount()
    {
        return $this->projectModel->getAvailableProjectsCount();
    }

    public function searchProjects($search_term)
    {
        return $this->projectModel->searchProjects($search_term);
    }

    public function getCategories()
    {
        try {
            $db = Config::getConnexion();
            $sql = "SELECT DISTINCT categorie FROM projets WHERE categorie IS NOT NULL AND categorie != '' ORDER BY categorie";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Error fetching categories: " . $e->getMessage());
            return [];
        }
    }

    public function getAvailabilityStatuses()
    {
        // Return standard statuses
        return ['disponible', 'complet', 'termine'];
    }

    // ==================== MÉTHODES TÂCHES ====================
    
    public function addTache($nom_tache, $description, $status, $id_projet, $assignee, $created_by)
    {
        try {
            $db = Config::getConnexion();
            $sql = "INSERT INTO taches (titre, description, statut, projet_id, assignee_id, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
            $stmt = $db->prepare($sql);
            return $stmt->execute([$nom_tache, $description, $status, $id_projet, $assignee]);
        } catch (PDOException $e) {
            error_log("Error adding task: " . $e->getMessage());
            return false;
        }
    }

    public function getTasksByProject($projectId)
    {
        try {
            $db = Config::getConnexion();
            $sql = "SELECT t.*, u.first_name, u.last_name, t.titre as nom_tache 
                    FROM taches t 
                    LEFT JOIN users u ON t.assignee_id = u.id 
                    WHERE t.projet_id = ? 
                    ORDER BY t.created_at ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute([$projectId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des tâches: " . $e->getMessage());
            return [];
        }
    }
    
    public function getLastInsertId()
    {
        try {
            $db = Config::getConnexion();
            return $db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error getting last insert ID: " . $e->getMessage());
            return false;
        }
    }

    public function getUsers()
    {
        // Helper to get users for dropdowns
        try {
            $db = Config::getConnexion();
            $query = "SELECT id, first_name, last_name, email, user_type 
                     FROM users 
                     WHERE status = 'active' 
                     ORDER BY first_name";
            $stmt = $db->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur getUsers: " . $e->getMessage());
            return [];
        }
    }

    public function getAssociations()
    {
         try {
            $db = Config::getConnexion();
            $query = "SELECT id, first_name, last_name, email 
                     FROM users 
                     WHERE user_type = 'association' AND status = 'active' 
                     ORDER BY first_name";
            $stmt = $db->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur getAssociations: " . $e->getMessage());
            return [];
        }
    }

    public function getAllUsersForNotification() {
        try {
            $db = Config::getConnexion();
            $query = "SELECT email, first_name, last_name 
                     FROM users 
                     WHERE status = 'active'";
            $stmt = $db->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users for notification: " . $e->getMessage());
            return [];
        }
    }

    // ==================== MÉTHODES CHAT ====================
    
    /**
     * Ajoute un message au chat du projet
     */
    public function addChatMessage($projectId, $userId, $message)
    {
        try {
            $sql = "INSERT INTO chat_messages (projet_id, user_id, message, created_at) 
                    VALUES (:project_id, :user_id, :message, NOW())";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':message', $message, PDO::PARAM_STR);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de l'ajout du message: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les messages du chat d'un projet
     */
    public function getChatMessages($projectId, $limit = 50)
    {
        try {
            $sql = "SELECT cm.*, u.first_name, u.last_name, u.profile_picture, u.user_type 
                    FROM chat_messages cm 
                    JOIN users u ON cm.user_id = u.id 
                    WHERE cm.projet_id = :project_id 
                    ORDER BY cm.created_at ASC 
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des messages: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les nouveaux messages après un ID donné
     */
    public function getNewChatMessages($projectId, $lastMessageId)
    {
        try {
            $sql = "SELECT cm.*, u.first_name, u.last_name 
                    FROM chat_messages cm 
                    JOIN users u ON cm.user_id = u.id 
                    WHERE cm.projet_id = :project_id 
                    AND cm.id > :last_id 
                    ORDER BY cm.created_at ASC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':last_id', $lastMessageId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des nouveaux messages: " . $e->getMessage());
            return [];
        }
    }

    // ==================== MÉTHODES PARTICIPATION ====================
    
    /**
     * Vérifie si l'utilisateur participe au projet
     */
    public function checkUserParticipation($projectId, $userId)
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM participations 
                    WHERE projet_id = :project_id 
                    AND user_id = :user_id 
                    AND statut = 'actif'";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification de participation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Ajoute une participation
     */
    public function addParticipation($projectId, $userId, $message = '')
    {
        try {
            // Vérifier d'abord si l'utilisateur participe déjà
            if ($this->checkUserParticipation($projectId, $userId)) {
                return false;
            }
            
            $sql = "INSERT INTO participations (projet_id, user_id, date_participation, statut, message) 
                    VALUES (:project_id, :user_id, NOW(), 'actif', :message)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':message', $message, PDO::PARAM_STR);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de l'ajout de participation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Retire une participation
     */
    public function removeParticipation($projectId, $userId)
    {
        try {
            $sql = "UPDATE participations SET statut = 'retire' 
                    WHERE projet_id = :project_id 
                    AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors du retrait de participation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les participants d'un projet
     */
    public function getParticipants($projectId)
    {
        try {
            $sql = "SELECT p.*, u.first_name, u.last_name, u.email, u.user_type, u.profile_picture 
                    FROM participations p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE p.projet_id = :project_id 
                    AND p.statut = 'actif' 
                    ORDER BY p.date_participation DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des participants: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte les participants d'un projet
     */
    public function getParticipantsCount($projectId)
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM participations 
                    WHERE projet_id = :project_id 
                    AND statut = 'actif'";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log("Erreur lors du comptage des participants: " . $e->getMessage());
            return 0;
        }
    }

    // ==================== MÉTHODES GESTION TÂCHES ====================
    
    /**
     * Assigne une tâche à un utilisateur
     */
    public function assignTaskToUser($taskId, $userId)
    {
        try {
            $sql = "UPDATE taches SET assignee_id = :user_id, statut = 'en_cours' 
                    WHERE id = :task_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de l'assignation de tâche: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Libère une tâche (retire l'assignation)
     */
    public function unassignTask($taskId)
    {
        try {
            $sql = "UPDATE taches SET assignee_id = NULL, statut = 'à_faire' 
                    WHERE id = :task_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de la libération de tâche: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour une tâche
     */
    public function updateTache($taskId, $nom_tache, $description, $statut, $assignee_id = null)
    {
        try {
            $sql = "UPDATE taches 
                    SET titre = :titre, 
                        description = :description, 
                        statut = :statut, 
                        assignee_id = :assignee_id,
                        updated_at = NOW()
                    WHERE id = :task_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':titre', $nom_tache, PDO::PARAM_STR);
            $stmt->bindParam(':description', $description, PDO::PARAM_STR);
            $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
            $stmt->bindParam(':assignee_id', $assignee_id, PDO::PARAM_INT);
            $stmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de tâche: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère une tâche par son ID
     */
    public function getTacheById($taskId)
    {
        try {
            $sql = "SELECT t.*, u.first_name, u.last_name 
                    FROM taches t 
                    LEFT JOIN users u ON t.assignee_id = u.id 
                    WHERE t.id = :task_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de tâche: " . $e->getMessage());
            return null;
        }
    }

    // ==================== MÉTHODES UTILITAIRES ====================
    
    /**
     * Vérifie si l'utilisateur est le créateur du projet
     */
    public function isProjectCreator($projectId, $userId)
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM projets 
                    WHERE id = :project_id 
                    AND createur_id = :user_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification du créateur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les projets auxquels participe un utilisateur
     */
    public function getUserParticipations($userId)
    {
        try {
            $sql = "SELECT p.*, pr.titre, pr.description, pr.categorie, pr.localisation,
                           pr.date_debut, pr.date_fin, pr.statut as project_status
                    FROM participations p 
                    JOIN projets pr ON p.projet_id = pr.id 
                    WHERE p.user_id = :user_id 
                    AND p.statut = 'actif' 
                    ORDER BY p.date_participation DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des participations: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Récupère les projets créés par un utilisateur
     */
    public function getUserProjects($userId)
    {
        try {
            $sql = "SELECT p.*, 
                           (SELECT COUNT(*) FROM participations WHERE projet_id = p.id AND statut = 'actif') as participants_count
                    FROM projets p 
                    WHERE p.createur_id = :user_id 
                    ORDER BY p.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des projets utilisateur: " . $e->getMessage());
            return [];
        }
    }

    // ==================== MÉTHODES STATISTIQUES ====================
    
    /**
     * Compte le nombre total de messages dans un projet
     */
    public function getChatMessagesCount($projectId)
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM chat_messages 
                    WHERE projet_id = :project_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'];
        } catch (PDOException $e) {
            error_log("Erreur lors du comptage des messages: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Récupère les statistiques d'un projet
     */
    public function getProjectStats($projectId)
    {
        try {
            $stats = [];
            
            // Nombre de participants
            $stats['participants'] = $this->getParticipantsCount($projectId);
            
            // Nombre de tâches
            $sql = "SELECT COUNT(*) as count FROM taches WHERE projet_id = :project_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['tasks'] = $result['count'];
            
            // Tâches complétées
            $sql = "SELECT COUNT(*) as count FROM taches WHERE projet_id = :project_id AND statut = 'terminé'";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['completed_tasks'] = $result['count'];
            
            // Nombre de messages
            $stats['messages'] = $this->getChatMessagesCount($projectId);
            
            // Dernier message
            $sql = "SELECT cm.message, cm.created_at, u.first_name, u.last_name 
                    FROM chat_messages cm 
                    JOIN users u ON cm.user_id = u.id 
                    WHERE cm.projet_id = :project_id 
                    ORDER BY cm.created_at DESC 
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            $stats['last_message'] = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $stats;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return [];
        }
    }

    // ==================== MÉTHODES DE NOTIFICATION ====================
    
    /**
     * Notifie les participants d'un nouveau message
     */
    public function notifyParticipants($projectId, $senderId, $message)
    {
        try {
            // Récupérer les participants sauf l'expéditeur
            $sql = "SELECT DISTINCT u.email, u.first_name 
                    FROM participations p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE p.projet_id = :project_id 
                    AND p.user_id != :sender_id 
                    AND p.statut = 'actif' 
                    AND u.status = 'active'";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':sender_id', $senderId, PDO::PARAM_INT);
            $stmt->execute();
            
            $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les infos du projet
            $project = $this->getProjectById($projectId);
            
            // Envoyer des emails de notification
            foreach ($participants as $participant) {
                $this->sendChatNotificationEmail(
                    $participant['email'],
                    $participant['first_name'],
                    $project['titre'],
                    $message
                );
            }
            
            return count($participants);
        } catch (PDOException $e) {
            error_log("Erreur lors de la notification des participants: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Envoie un email de notification
     */
    private function sendChatNotificationEmail($toEmail, $toName, $projectTitle, $message)
    {
        try {
            $subject = "Nouveau message dans le projet: " . $projectTitle;
            $body = "Bonjour " . $toName . ",\n\n";
            $body .= "Un nouveau message a été posté dans le projet '" . $projectTitle . "' sur WeConnect.\n\n";
            $body .= "Message: " . substr($message, 0, 100) . "...\n\n";
            $body .= "Connectez-vous pour voir le message complet: " . BASE_URL . "/index.php?action=project_detail&id=" . urlencode($projectTitle) . "\n\n";
            $body .= "Cordialement,\nL'équipe WeConnect";
            
            // Utilisez votre système d'email ici
            // Exemple avec mail() de PHP
            $headers = "From: " . SITE_EMAIL . "\r\n";
            $headers .= "Reply-To: " . SITE_EMAIL . "\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            return mail($toEmail, $subject, $body, $headers);
            
        } catch (Exception $e) {
            error_log("Erreur lors de l'envoi de l'email: " . $e->getMessage());
            return false;
        }
    }

    // ==================== MÉTHODES SUPPLÉMENTAIRES ====================
    
    /**
     * Vérifie si un projet est disponible pour participation
     */
    public function isProjectAvailable($projectId)
    {
        try {
            $sql = "SELECT statut FROM projets WHERE id = :project_id";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ($result && $result['statut'] === 'en_cours');
        } catch (PDOException $e) {
            error_log("Erreur lors de la vérification de disponibilité: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les tâches assignées à un utilisateur dans un projet
     */
    public function getUserTasksInProject($projectId, $userId)
    {
        try {
            $sql = "SELECT t.* FROM taches t 
                    WHERE t.projet_id = :project_id 
                    AND t.assignee_id = :user_id 
                    ORDER BY t.created_at ASC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des tâches utilisateur: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Marque un projet comme terminé
     */
    public function completeProject($projectId)
    {
        try {
            $sql = "UPDATE projets SET statut = 'terminé', updated_at = NOW() 
                    WHERE id = :project_id";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Erreur lors de la finalisation du projet: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les derniers projets ajoutés
     */
    public function getRecentProjects($limit = 5)
    {
        try {
            $sql = "SELECT p.*, 
                           (SELECT COUNT(*) FROM participations WHERE projet_id = p.id AND statut = 'actif') as participants_count
                    FROM projets p 
                    ORDER BY p.created_at DESC 
                    LIMIT :limit";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des projets récents: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère le nombre de projets par catégorie
     */
    public function getProjectsByCategoryStats()
    {
        try {
            $db = Config::getConnexion();
            $sql = "SELECT categorie, COUNT(*) as count FROM projets WHERE categorie IS NOT NULL AND categorie != '' GROUP BY categorie";
            $stmt = $db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            error_log("Error fetching category stats: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère le nombre total de participations actives
     */
    public function getTotalParticipants()
    {
        try {
            $db = Config::getConnexion();
            $sql = "SELECT COUNT(*) as count FROM participations WHERE statut = 'actif'";
            $stmt = $db->query($sql);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error fetching total participants: " . $e->getMessage());
            return 0;
        }
    }
}



?>