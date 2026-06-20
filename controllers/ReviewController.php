<?php

require_once 'models/Review.php';
require_once 'models/Proposition.php';

class ReviewController
{
    private $reviewModel;
    private $propositionModel;

    public function __construct()
    {
        $this->reviewModel = new Review();
        $this->propositionModel = new Proposition();
    }

    /**
     * Ajouter un avis
     */
    public function addReview($reviewerId, $propositionId, $rating, $comment)
    {
        // 1. Validation basique
        if (empty($reviewerId) || empty($propositionId) || empty($rating)) {
            return ['success' => false, 'message' => "Données incomplètes."];
        }

        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => "La note doit être comprise entre 1 et 5."];
        }

        // 2. Vérifier si la proposition existe
        $proposition = $this->propositionModel->findById($propositionId);
        if (!$proposition) {
            return ['success' => false, 'message' => "Proposition introuvable."];
        }

        // 3. Vérifier si l'utilisateur est l'auteur (ne peut pas se noter lui-même)
        if ($proposition['user_id'] == $reviewerId) {
            return ['success' => false, 'message' => "Vous ne pouvez pas noter votre propre proposition."];
        }

        // 4. Vérifier si l'utilisateur a participé (Optionnel : selon les règles métier, ici on suppose que oui)
        // Pour l'instant on laisse ouvert, ou on peut restreindre aux participants
        $isParticipating = $this->propositionModel->isParticipating($propositionId, $reviewerId);
        if (!$isParticipating) {
             return ['success' => false, 'message' => "Vous devez participer à la proposition pour donner un avis."];
        }

        // 5. Vérifier s'il a déjà noté
        if ($this->reviewModel->hasReviewed($reviewerId, $propositionId)) {
            return ['success' => false, 'message' => "Vous avez déjà donné votre avis sur cette proposition."];
        }

        // 6. Enregistrer
        try {
            $success = $this->reviewModel->addReview($reviewerId, $proposition['user_id'], $propositionId, $rating, $comment);

            if ($success) {
                return ['success' => true, 'message' => "Votre avis a été publié avec succès."];
            } else {
                return ['success' => false, 'message' => "Erreur inattendue lors de l'enregistrement."];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => "Erreur système : " . $e->getMessage()];
        }
    }

    /**
     * Obtenir les statistiques complètes d'un utilisateur (proposeur)
     */
    public function getUserStats($userId)
    {
        $history = $this->propositionModel->findByUserId($userId);
        // Limit history to 5 most recent
        $history = array_slice($history, 0, 5);

        return [
            'average_rating' => $this->reviewModel->getAverageRating($userId),
            'total_reviews' => $this->reviewModel->countReviews($userId),
            'avg_participation' => $this->reviewModel->getAverageParticipationRate($userId),
            'success_rate' => $this->reviewModel->getSuccessRate($userId), // New metric
            'reviews' => $this->reviewModel->getReviewsForUser($userId),
            'history' => $history // New metric
        ];
    }

    /**
     * Obtenir les avis pour un utilisateur
     */
    public function getReviews($userId)
    {
        return $this->reviewModel->getReviewsForUser($userId);
    }

    public function getAllReviews()
    {
        return $this->reviewModel->getAllReviews();
    }

    public function getGlobalStats()
    {
        return $this->reviewModel->getGlobalStats();
    }
}
