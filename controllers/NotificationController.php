<?php

require_once 'config/database.php';
require_once 'models/Notification.php';

class NotificationController
{
    private $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new Notification();
    }

    /**
     * ========================================
     * NOTIFICATIONS POUR LES PROPOSITIONS
     * ========================================
     */

    /**
     * Notifier la publication d'une proposition
     * Notification GLOBALE visible par tous les utilisateurs
     */
    public function notifyPropositionPublished($propositionId, $propositionTitle, $authorId = null): bool
    {
        $title = "✅ Nouvelle proposition publiée";
        $message = "Une nouvelle proposition vient d'être publiée : \"" . $propositionTitle . "\". Consultez-la et participez !";
        
        // Notification globale pour tous les utilisateurs
        $globalNotifId = $this->notificationModel->createGlobal(
            Notification::TYPE_SUCCESS,
            $title,
            $message,
            $propositionId
        );

        // Notification personnelle pour l'auteur
        if ($authorId) {
            $authorTitle = "✅ Votre proposition a été publiée";
            $authorMessage = "Félicitations ! Votre proposition \"" . $propositionTitle . "\" a été publiée avec succès.";
            
            $this->notificationModel->create(
                $authorId,
                null,
                Notification::TYPE_SUCCESS,
                $authorTitle,
                $authorMessage,
                $propositionId
            );
        }

        return $globalNotifId > 0;
    }

    /**
     * Notifier le rejet d'une proposition
     * Notification PERSONNELLE uniquement pour l'auteur
     */
    public function notifyPropositionRejected($propositionId, $propositionTitle, $authorId, $authorEmail = null): bool
    {
        $title = "❌ Proposition rejetée";
        $message = "Votre proposition \"" . $propositionTitle . "\" a été rejetée par l'administrateur. Vous pouvez la modifier et la soumettre à nouveau.";
        
        $notificationId = $this->notificationModel->create(
            $authorId,
            $authorEmail,
            Notification::TYPE_ERROR,
            $title,
            $message,
            $propositionId
        );

        return $notificationId > 0;
    }

    /**
     * Notifier la suppression d'une proposition
     * Notification PERSONNELLE pour l'auteur ET GLOBALE pour les participants
     */
    public function notifyPropositionDeleted($propositionId, $propositionTitle, $authorId, $authorEmail = null, $participants = []): bool
    {
        // Notification pour l'auteur
        $authorTitle = "🗑️ Votre proposition a été supprimée";
        $authorMessage = "Votre proposition \"" . $propositionTitle . "\" a été supprimée par l'administrateur.";
        
        $this->notificationModel->create(
            $authorId,
            $authorEmail,
            Notification::TYPE_WARNING,
            $authorTitle,
            $authorMessage,
            $propositionId
        );

        // Notification pour chaque participant
        if (!empty($participants)) {
            $participantTitle = "⚠️ Proposition supprimée";
            $participantMessage = "La proposition \"" . $propositionTitle . "\" à laquelle vous participiez a été supprimée.";
            
            foreach ($participants as $participant) {
                $participantUserId = $participant['user_id'] ?? null;
                $participantEmail = $participant['email'] ?? null;
                $participantPhone = $participant['telephone'] ?? null; // Assuming phone might be available
                
                if ($participantUserId || $participantEmail) {
                    $this->notificationModel->create(
                        $participantUserId,
                        $participantEmail,
                        Notification::TYPE_WARNING,
                        $participantTitle,
                        $participantMessage,
                        $propositionId
                    );
                }
            }
        }

        return true;
    }

    /**
     * ========================================
     * NOTIFICATIONS POUR LES PARTICIPATIONS
     * ========================================
     */

    /**
     * Notifier une nouvelle participation
     * Notification pour le PARTICIPANT + l'AUTEUR de la proposition
     */
    public function notifyParticipation($propositionId, $propositionTitle, $participantUserId = null, $participantEmail = null, $authorId = null, $participantName = '', $participantPhone = null): bool
    {
        // Notification pour le participant (confirmation)
        $participantTitle = "✅ Participation confirmée";
        $participantMessage = "Vous participez maintenant à la proposition : \"" . $propositionTitle . "\". Merci pour votre engagement !";
        
        $participantNotifId = $this->notificationModel->create(
            $participantUserId,
            $participantEmail,
            Notification::TYPE_SUCCESS,
            $participantTitle,
            $participantMessage,
            $propositionId
        );



        // Notification pour l'auteur de la proposition
        if ($authorId) {
            $authorTitle = "🎉 Nouveau participant";
            $authorMessage = ($participantName ? $participantName : "Un utilisateur") . " vient de rejoindre votre proposition : \"" . $propositionTitle . "\".";
            
            $this->notificationModel->create(
                $authorId,
                null,
                Notification::TYPE_INFO,
                $authorTitle,
                $authorMessage,
                $propositionId
            );
        }

        return $participantNotifId > 0;
    }

    /**
     * Notifier l'annulation d'une participation
     * Notification pour le PARTICIPANT + l'AUTEUR de la proposition
     */
    public function notifyParticipationCancelled($propositionId, $propositionTitle, $participantUserId = null, $participantEmail = null, $authorId = null, $participantName = ''): bool
    {
        // Notification pour le participant
        $participantTitle = "↩️ Participation annulée";
        $participantMessage = "Vous ne participez plus à la proposition : \"" . $propositionTitle . "\".";
        
        $this->notificationModel->create(
            $participantUserId,
            $participantEmail,
            Notification::TYPE_INFO,
            $participantTitle,
            $participantMessage,
            $propositionId
        );

        // Notification pour l'auteur de la proposition
        if ($authorId) {
            $authorTitle = "👋 Participant retiré";
            $authorMessage = ($participantName ? $participantName : "Un participant") . " s'est retiré de votre proposition : \"" . $propositionTitle . "\".";
            
            $this->notificationModel->create(
                $authorId,
                null,
                Notification::TYPE_WARNING,
                $authorTitle,
                $authorMessage,
                $propositionId
            );
        }

        return true;
    }

    /**
     * ========================================
     * ANCIENNES MÉTHODES (pour compatibilité)
     * ========================================
     */

    /**
     * @deprecated Utilisez notifyPropositionPublished() à la place
     */
    public function notifyNewProposition($propositionId, $propositionTitle): bool
    {
        return $this->notifyPropositionPublished($propositionId, $propositionTitle);
    }

    /**
     * ========================================
     * MÉTHODES DE LECTURE
     * ========================================
     */

    /**
     * Obtenir les notifications de l'utilisateur
     */
    public function getUserNotifications($userId = null, $userEmail = null, $limit = 50, $unreadOnly = false): array
    {
        return $this->notificationModel->getUserNotifications($userId, $userEmail, $limit, $unreadOnly);
    }

    /**
     * Compter les notifications non lues
     */
    public function countUnread($userId = null, $userEmail = null): int
    {
        return $this->notificationModel->countUnread($userId, $userEmail);
    }

    /**
     * Marquer une notification comme lue
     */
    public function markAsRead($notificationId, $userId = null, $userEmail = null): bool
    {
        return $this->notificationModel->markAsRead($notificationId, $userId, $userEmail);
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function markAllAsRead($userId = null, $userEmail = null): bool
    {
        return $this->notificationModel->markAllAsRead($userId, $userEmail);
    }
}
?>