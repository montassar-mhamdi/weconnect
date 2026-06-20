<?php
require_once 'models/RecommendationEngine.php';

class RecommendationController {
    private $engine;

    public function __construct() {
        $this->engine = new RecommendationEngine();
    }

    public function toggleFavorite($userId, $propositionId) {
        if (!$userId) return ['success' => false, 'message' => 'Vous devez être connecté pour ajouter des favoris.'];
        
        if ($this->engine->isFavorite($userId, $propositionId)) {
            if ($this->engine->removeFavorite($userId, $propositionId)) {
                return ['success' => true, 'action' => 'removed', 'message' => 'Retiré des favoris'];
            }
        } else {
            if ($this->engine->addFavorite($userId, $propositionId)) {
                return ['success' => true, 'action' => 'added', 'message' => 'Ajouté aux favoris'];
            }
        }
        return ['success' => false, 'message' => 'Une erreur est survenue'];
    }

    public function trackView($userId, $propositionId) {
        // userId can be null
        $this->engine->trackInteraction($userId, $propositionId, 'view');
        return ['success' => true];
    }
    
    public function getDashboardData($userId) {
        if (!$userId) return null;
        
        return [
            'favorites' => $this->engine->getUserFavorites($userId),
            'recommended' => $this->engine->getRecommendations($userId),
            'similar' => $this->engine->getCollaborativeRecommendations($userId),
            'stats' => $this->engine->getInterestStats($userId),
            'interests' => $this->getInterestsWithPercentages($userId)
        ];
    }
    
    public function getInterestsWithPercentages($userId) {
        if (!$userId) return [];
        
        $stats = $this->engine->getInterestStats($userId);
        if (empty($stats)) return [];
        
        // Calculer le total d'interactions
        $total = 0;
        foreach ($stats as $stat) {
            $total += (int)($stat['score'] ?? 0);
        }
        
        if ($total == 0) return [];
        
        // Créer un tableau avec les pourcentages
        $interests = [];
        foreach ($stats as $stat) {
            $count = (int)($stat['score'] ?? 0);
            $percentage = round(($count / $total) * 100);
            $interests[] = [
                'name' => $stat['category'] ?? 'Non catégorisé',
                'count' => $count,
                'percentage' => $percentage
            ];
        }
        
        // Trier par pourcentage décroissant
        usort($interests, function($a, $b) {
            return $b['percentage'] - $a['percentage'];
        });
        
        return $interests;
    }
    
    public function getFavorites($userId) {
        if (!$userId) return [];
        return $this->engine->getUserFavorites($userId);
    }

    public function getAllFavorites() {
        return $this->engine->getAllFavorites();
    }
    
    public function isFavorite($userId, $propositionId) {
        if (!$userId) return false;
        return $this->engine->isFavorite($userId, $propositionId);
    }
}
?>
