<?php

require_once 'config/database.php';
require_once 'models/Proposition.php';
require_once 'models/User.php';
require_once 'controllers/NotificationController.php';

class PropositionController
{
    private const DEFAULT_PROJECT_ID = 1;

    private $propositionModel;
    private $notificationController;

    public function __construct()
    {
        $this->propositionModel = new Proposition();
        $this->notificationController = new NotificationController();
    }

    public function getPublishedPropositions(): array
    {
        return $this->propositionModel->findAllPublished();
    }

    public function getPropositionById($id)
    {
        if (empty($id)) {
            return null;
        }
        return $this->propositionModel->findById($id);
    }

    public function createProposition($titre, $contenu, $userId = null, $projectId = null, $startDate = null, $endDate = null, $milestones = []): array
    {
        $titre = trim($titre ?? '');
        $contenu = trim($contenu ?? '');
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);
        $projectId = $projectId ?: self::DEFAULT_PROJECT_ID;

        if (empty($userId)) {
            return ['success' => false, 'message' => "Utilisateur introuvable."];
        }

        if (strlen($titre) < 5) {
            return ['success' => false, 'message' => "Le titre doit contenir au moins 5 caractères."];
        }

        if (strlen($contenu) < 20) {
            return ['success' => false, 'message' => "Le contenu doit contenir au moins 20 caractères."];
        }

        // Validation dates
        if ($startDate && $endDate && new DateTime($startDate) > new DateTime($endDate)) {
            return ['success' => false, 'message' => "La date de fin doit être après la date de début."];
        }

        $insertId = $this->propositionModel->create($projectId, $userId, $titre, $contenu, $startDate, $endDate);

        if ($insertId) {
            if (!empty($milestones) && is_array($milestones)) {
                foreach ($milestones as $milestone) {
                    if (!empty($milestone['title']) && !empty($milestone['date'])) {
                        $this->propositionModel->addMilestone($insertId, $milestone['title'], $milestone['date']);
                    }
                }
            }
            
            // Envoyer email de confirmation
            if (isset($_SESSION['user_email'])) {
                require_once 'services/MailService.php';
                $userName = $_SESSION['first_name'] ?? 'Utilisateur';
                MailService::sendPropositionCreated($_SESSION['user_email'], $userName, $titre);
            }

            return ['success' => true, 'message' => "Proposition créée et envoyée pour validation. Un email de confirmation vous a été envoyé.", 'id' => $insertId];
        }

        return ['success' => false, 'message' => "Impossible de créer la proposition. Réessayez."];
    }

    /**
     * PUBLIER UNE PROPOSITION - Avec notification
     */
    public function publishProposition($propositionId, $adminId = null): array
    {
        $proposition = $this->getPropositionById($propositionId);
        if (!$proposition) {
            return ['success' => false, 'message' => "Proposition introuvable."];
        }

        $updated = $this->propositionModel->updateStatus(
            $propositionId,
            Proposition::STATUS_PUBLISHED,
            $adminId
        );

        if ($updated) {
            // Stocker une notification pour afficher un popup (ancien système)
            if (!isset($_SESSION['new_proposition_notifications'])) {
                $_SESSION['new_proposition_notifications'] = [];
            }
            $_SESSION['new_proposition_notifications'][] = [
                'titre' => $proposition['titre'],
                'timestamp' => time()
            ];
            
            // ✅ NOUVELLE NOTIFICATION SYSTÈME
            try {
                $this->notificationController->notifyPropositionPublished(
                    $propositionId,
                    $proposition['titre'],
                    $proposition['user_id']
                );
            } catch (Exception $e) {
                error_log("Erreur création notification publication: " . $e->getMessage());
            }

            // ✅ EMAIL DE MASSE AUX UTILISATEURS
            try {
                $db = Config::getConnexion();
                $userModel = new User($db);
                $subscribers = $userModel->getAllSubscribedEmails();
                require_once 'services/MailService.php';
                
                // Envoi en boucle (Note: Sur un gros site, utiliser une file d'attente/Queue)
                foreach ($subscribers as $sub) {
                    if (!empty($sub['email'])) {
                         MailService::sendNewPropositionPublished(
                             $sub['email'], 
                             $sub['first_name'] ?? 'Utilisateur',
                             $proposition['titre'],
                             $propositionId
                         );
                    }
                }
            } catch (Exception $e) {
                error_log("Erreur envoi mass mail publication: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Proposition publiée avec succès."];
        }

        return ['success' => false, 'message' => "Impossible de publier cette proposition."];
    }

    /**
     * REJETER UNE PROPOSITION - Avec notification
     */
    public function rejectProposition($propositionId, $adminId): array
    {
        $proposition = $this->getPropositionById($propositionId);
        if (!$proposition) {
            return ['success' => false, 'message' => "Proposition introuvable."];
        }

        if ($proposition['etat'] === Proposition::STATUS_PUBLISHED) {
            return ['success' => false, 'message' => "Impossible de rejeter une proposition déjà publiée."];
        }

        $updated = $this->propositionModel->updateStatus(
            $propositionId,
            Proposition::STATUS_REFUSED,
            $adminId
        );

        if ($updated) {
            // Notification toast
            if (!isset($_SESSION['toast_notifications'])) {
                $_SESSION['toast_notifications'] = [];
            }
            $_SESSION['toast_notifications'][] = [
                'type' => 'error',
                'message' => 'La proposition a été rejetée avec succès.'
            ];
            
            // ✅ NOUVELLE NOTIFICATION SYSTÈME - Pour l'auteur
            try {
                $this->notificationController->notifyPropositionRejected(
                    $propositionId,
                    $proposition['titre'],
                    $proposition['user_id'],
                    $proposition['email'] ?? null
                );
            } catch (Exception $e) {
                error_log("Erreur création notification rejet: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Proposition rejetée avec succès."];
        }

        return ['success' => false, 'message' => "Impossible de rejeter cette proposition."];
    }

    /**
     * SUPPRIMER UNE PROPOSITION - Avec notification
     */
    public function deleteProposition($propositionId): array
    {
        $proposition = $this->getPropositionById($propositionId);
        if (!$proposition) {
            return ['success' => false, 'message' => "Proposition introuvable."];
        }

        // Récupérer les participants avant suppression
        $participants = $this->getParticipants($propositionId);

        $propositionTitre = $proposition['titre'];
        $authorName = trim(($proposition['first_name'] ?? '') . ' ' . ($proposition['last_name'] ?? ''));

        if ($this->propositionModel->delete($propositionId)) {
            // Notification toast
            if (!isset($_SESSION['toast_notifications'])) {
                $_SESSION['toast_notifications'] = [];
            }
            $_SESSION['toast_notifications'][] = [
                'type' => 'warning',
                'message' => 'La proposition a été supprimée avec succès.'
            ];
            
            // ✅ NOUVELLE NOTIFICATION SYSTÈME - Pour l'auteur ET les participants
            try {
                $this->notificationController->notifyPropositionDeleted(
                    $propositionId,
                    $propositionTitre,
                    $proposition['user_id'],
                    $proposition['email'] ?? null,
                    $participants
                );
            } catch (Exception $e) {
                error_log("Erreur création notification suppression: " . $e->getMessage());
            }
            
            // ✅ ENVOI D'EMAILS - Pour l'auteur ET les participants
            try {
                require_once 'services/MailService.php';
                
                // Email pour l'auteur
                if (!empty($proposition['email'])) {
                    MailService::sendPropositionDeleted(
                        $proposition['email'],
                        $authorName,
                        $propositionTitre
                    );
                }
                
                // Emails pour tous les participants
                foreach ($participants as $participant) {
                    if (!empty($participant['email'])) {
                        $participantName = trim(($participant['prenom'] ?? '') . ' ' . ($participant['nom'] ?? ''));
                        MailService::sendPropositionDeleted(
                            $participant['email'],
                            $participantName,
                            $propositionTitre
                        );
                    }
                }
            } catch (Exception $e) {
                error_log("Erreur envoi emails suppression: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Proposition supprimée."];
        }

        return ['success' => false, 'message' => "Suppression impossible."];
    }

    public function listForAdmin($filters = []): array
    {
        return $this->propositionModel->findAll($filters);
    }

    public function getStats(): array
    {
        return $this->propositionModel->countByStatus();
    }

    public function getMilestones($propositionId): array
    {
        if (empty($propositionId)) return [];
        return $this->propositionModel->getMilestones($propositionId);
    }

    // ============================================
    // MÉTHODES DE PARTICIPATION - Avec notifications
    // ============================================

    /**
     * REJOINDRE UNE PROPOSITION - Avec notification
     */
    public function joinProposition($propositionId, $participantData, $userId = null): array
    {
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);
        
        if (empty($propositionId)) {
            return ['success' => false, 'message' => 'Proposition introuvable.'];
        }

        $result = $this->propositionModel->joinProposition($propositionId, $participantData, $userId);
        
        // ✅ NOTIFICATION SI SUCCÈS
        if ($result['success']) {
            $proposition = $this->getPropositionById($propositionId);
            if ($proposition) {
                try {
                    $participantName = trim(($participantData['prenom'] ?? '') . ' ' . ($participantData['nom'] ?? ''));
                    
                    $this->notificationController->notifyParticipation(
                        $propositionId,
                        $proposition['titre'],
                        $userId,
                        $participantData['email'] ?? null,
                        $proposition['user_id'], // Auteur de la proposition
                        $participantName,
                        $participantData['telephone'] ?? null
                    );
                } catch (Exception $e) {
                    error_log("Erreur création notification participation: " . $e->getMessage());
                }
            }
        }
        
        return $result;
    }

    /**
     * SE RETIRER D'UNE PROPOSITION - Avec notification
     */
    public function leaveProposition($propositionId, $userId = null): array
    {
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);
        
        if (empty($userId)) {
            return ['success' => false, 'message' => 'Vous devez être connecté.'];
        }

        if (empty($propositionId)) {
            return ['success' => false, 'message' => 'Proposition introuvable.'];
        }

        // Récupérer les infos avant suppression
        $proposition = $this->getPropositionById($propositionId);
        $userEmail = $_SESSION['user_email'] ?? null;
        
        // Récupérer le participant pour avoir son nom
        $participants = $this->getParticipants($propositionId);
        $participantName = '';
        foreach ($participants as $p) {
            if (($p['user_id'] == $userId) || ($p['email'] == $userEmail)) {
                $participantName = trim(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''));
                break;
            }
        }

        $result = $this->propositionModel->leaveProposition($propositionId, $userId);
        
        // ✅ NOTIFICATION SI SUCCÈS
        if ($result['success'] && $proposition) {
            try {
                $this->notificationController->notifyParticipationCancelled(
                    $propositionId,
                    $proposition['titre'],
                    $userId,
                    $userEmail,
                    $proposition['user_id'], // Auteur de la proposition
                    $participantName
                );
            } catch (Exception $e) {
                error_log("Erreur création notification annulation: " . $e->getMessage());
            }
        }
        
        return $result;
    }

    /**
     * Vérifier si l'utilisateur actuel participe à une proposition
     */
    public function isUserParticipating($propositionId, $userId = null, $email = null): bool
    {
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);
        $email = $email ?: ($_SESSION['user_email'] ?? null);
        
        if (empty($propositionId)) {
            return false;
        }

        if (!empty($userId)) {
            return $this->propositionModel->isParticipating($propositionId, $userId);
        }
        
        if (!empty($email)) {
            return $this->propositionModel->isEmailParticipating($propositionId, $email);
        }

        return false;
    }

    /**
     * Obtenir la liste des participants d'une proposition
     */
    public function getParticipants($propositionId): array
    {
        if (empty($propositionId)) {
            return [];
        }

        return $this->propositionModel->getParticipants($propositionId);
    }

    /**
     * Compter le nombre de participants d'une proposition
     */
    public function countParticipants($propositionId): int
    {
        if (empty($propositionId)) {
            return 0;
        }

        return $this->propositionModel->countParticipants($propositionId);
    }

    /**
     * Obtenir les propositions publiées avec le nombre de participants
     */
    public function getPublishedPropositionsWithParticipants(): array
    {
        return $this->propositionModel->findAllPublishedWithParticipants();
    }

    /**
     * Obtenir l'historique complet des participations de l'utilisateur connecté
     */
    public function getUserParticipationsHistory($userId = null, $email = null): array
    {
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);
        $email = $email ?: ($_SESSION['user_email'] ?? null);
        
        if (empty($userId) && empty($email)) {
            return [];
        }

        return $this->propositionModel->findUserParticipations($userId, $email);
    }

    /**
     * Gérer la soumission du formulaire de participation
     */
    public function handleJoinProposition($postData)
    {
        $propositionId = isset($postData['proposition_id']) ? (int)$postData['proposition_id'] : 0;
        $userId = $_SESSION['user_id'] ?? null;
        $redirectTo = isset($postData['redirect_to']) ? $postData['redirect_to'] : 'index.php?action=details_proposition&id=' . $propositionId;

        if (!$propositionId) {
            $_SESSION['error'] = "Proposition invalide.";
            header('Location: index.php?action=propositions');
            exit;
        }

        // Vérification proposition
        $proposition = $this->getPropositionById($propositionId);
        if (!$proposition || $proposition['etat'] !== Proposition::STATUS_PUBLISHED) {
            $_SESSION['proposition_flash'] = [
                'type' => 'error',
                'message' => 'Cette proposition n\'est pas disponible pour participation.'
            ];
            header('Location: ' . $redirectTo);
            exit();
        }

        // Validation données
        $participantData = [
            'nom' => trim($postData['nom'] ?? ''),
            'prenom' => trim($postData['prenom'] ?? ''),
            'email' => trim($postData['email'] ?? ''),
            'telephone' => trim($postData['telephone'] ?? ''),
            'lieu' => trim($postData['lieu'] ?? ''),
            'age' => isset($postData['age']) && $postData['age'] !== '' ? (int)$postData['age'] : null
        ];

        if (empty($participantData['nom']) || empty($participantData['prenom']) || empty($participantData['email'])) {
            $_SESSION['proposition_flash'] = [
                'type' => 'error',
                'message' => 'Veuillez remplir les champs obligatoires (Nom, Prénom, Email).'
            ];
            header('Location: ' . $redirectTo);
            exit();
        }

        if (!filter_var($participantData['email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['proposition_flash'] = [
                'type' => 'error',
                'message' => 'L\'adresse email n\'est pas valide.'
            ];
            header('Location: ' . $redirectTo);
            exit();
        }

        // Tentative d'enregistrement via la méthode existante joinProposition qui gère déjà la DB et les notifs
        $result = $this->joinProposition($propositionId, $participantData, $userId);

        if ($result['success']) {
            // ✅ Send Welcome Email
            try {
                require_once 'services/MailService.php';
                $participantName = trim($participantData['prenom'] . ' ' . $participantData['nom']);
                $creatorName = trim(($proposition['first_name'] ?? 'Un') . ' ' . ($proposition['last_name'] ?? 'Membre'));
                
                MailService::sendParticipationWelcomeEmail(
                    $participantData['email'],
                    $participantName,
                    $proposition['titre'],
                    $proposition['contenu'],
                    $creatorName
                );
            } catch (Exception $e) {
                error_log("Error sending participation email: " . $e->getMessage());
            }

            $_SESSION['toast_notifications'][] = [
                'type' => 'success',
                'message' => 'Vous participez maintenant à : ' . htmlspecialchars($proposition['titre']),
                'title' => 'Participation confirmée'
            ];
            
            $_SESSION['proposition_flash'] = [
                'type' => 'success',
                'message' => "Participation enregistrée avec succès ! Un email de confirmation a été envoyé."
            ];
        } else {
            $_SESSION['proposition_flash'] = [
                'type' => 'error',
                'message' => $result['message']
            ];
        }

        header('Location: ' . $redirectTo);
        exit();
    }
}
?>