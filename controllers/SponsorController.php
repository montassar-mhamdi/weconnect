<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Sponsor.php';
require_once __DIR__ . '/../models/Cours.php';
require_once __DIR__ . '/../services/MailService.php';

class SponsorController
{
    private $sponsorModel;
    private $coursModel;

    public function __construct()
    {
        $this->sponsorModel = new Sponsor();
        $this->coursModel = new Cours();
    }

    public function createSponsorRequest($coursId, $nomSociete, $informationsContact, $proposition, $userId = null): array
    {
        $proposition = trim($proposition ?? '');
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);

        if (empty($userId)) {
            return ['success' => false, 'message' => "Utilisateur introuvable."];
        }

        // Vérifier que le cours existe et est publié
        $cours = $this->coursModel->findById($coursId);
        if (!$cours) {
            return ['success' => false, 'message' => "Cours introuvable."];
        }

        if ($cours['statut'] !== Cours::STATUS_PUBLISHED) {
            return ['success' => false, 'message' => "Ce cours n'est pas encore publié."];
        }

        if (strlen($proposition) < 50) {
            return ['success' => false, 'message' => "Votre demande doit contenir au moins 50 caractères pour expliquer votre proposition."];
        }

        $insertId = $this->sponsorModel->create($coursId, $userId, $nomSociete, $informationsContact, $proposition);

        if ($insertId) {
            return ['success' => true, 'message' => "Votre demande de sponsoring a été envoyée avec succès.", 'id' => $insertId];
        }

        return ['success' => false, 'message' => "Impossible de créer la demande. Réessayez."];
    }

    public function approveSponsor($sponsorId, $adminId = null): array
    {
        $sponsor = $this->sponsorModel->findById($sponsorId);
        if (!$sponsor) {
            return ['success' => false, 'message' => "Demande de sponsoring introuvable."];
        }

        $updated = $this->sponsorModel->updateStatus(
            $sponsorId,
            Sponsor::STATUS_APPROVED,
            $adminId
        );

        if ($updated) {
            // Envoyer un email de notification
            $userName = trim(($sponsor['first_name'] ?? '') . ' ' . ($sponsor['last_name'] ?? ''));
            try {
                MailService::notifySponsorApproved($sponsor['cours_titre'], $userName);
            } catch (Exception $e) {
                error_log("Erreur envoi email approbation sponsor: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Sponsor approuvé avec succès."];
        }

        return ['success' => false, 'message' => "Impossible d'approuver ce sponsor."];
    }

    public function refuseSponsor($sponsorId, $adminId = null): array
    {
        $sponsor = $this->sponsorModel->findById($sponsorId);
        if (!$sponsor) {
            return ['success' => false, 'message' => "Demande de sponsoring introuvable."];
        }

        $updated = $this->sponsorModel->updateStatus(
            $sponsorId,
            Sponsor::STATUS_REFUSED,
            $adminId
        );

        if ($updated) {
            return ['success' => true, 'message' => "Demande de sponsoring refusée."];
        }

        return ['success' => false, 'message' => "Impossible de refuser cette demande."];
    }

    public function listForAdmin($filters = []): array
    {
        return $this->sponsorModel->findAll($filters);
    }

    public function getSponsorByCoursId($coursId)
    {
        return $this->sponsorModel->findByCoursId($coursId);
    }
}
?>

