<?php
class Resultat {
    private $conn;
    private $table_name = "quiz_results";

    public $id;
    public $quiz_id;
    public $user_id;
    public $score;
    public $total_points;
    public $percentage;
    public $started_at;
    public $completed_at;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un résultat
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET quiz_id=:quiz_id, user_id=:user_id, score=:score, 
                    total_points=:total_points, percentage=:percentage,
                    started_at=:started_at, completed_at=:completed_at";

        $stmt = $this->conn->prepare($query);

        $this->score = floatval($this->score);
        $this->total_points = floatval($this->total_points);
        $this->percentage = floatval($this->percentage);

        $stmt->bindParam(":quiz_id", $this->quiz_id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":score", $this->score);
        $stmt->bindParam(":total_points", $this->total_points);
        $stmt->bindParam(":percentage", $this->percentage);
        $stmt->bindParam(":started_at", $this->started_at);
        $stmt->bindParam(":completed_at", $this->completed_at);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire tous les résultats d'un quiz
    public function readByQuiz($quiz_id) {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email
                  FROM " . $this->table_name . " r
                  INNER JOIN users u ON r.user_id = u.id
                  WHERE r.quiz_id = :quiz_id
                  ORDER BY r.completed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quiz_id", $quiz_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire tous les résultats d'un utilisateur
    public function readByUser($user_id) {
        $query = "SELECT r.*, q.title as quiz_title
                  FROM " . $this->table_name . " r
                  INNER JOIN quizzes q ON r.quiz_id = q.id
                  WHERE r.user_id = :user_id
                  ORDER BY r.completed_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire un résultat par ID
    public function readOne() {
        $query = "SELECT r.*, u.first_name, u.last_name, u.email, q.title as quiz_title
                  FROM " . $this->table_name . " r
                  INNER JOIN users u ON r.user_id = u.id
                  INNER JOIN quizzes q ON r.quiz_id = q.id
                  WHERE r.id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row;
    }

    // Obtenir le meilleur score d'un utilisateur pour un quiz
    public function getBestScore($quiz_id, $user_id) {
        $query = "SELECT MAX(percentage) as best_percentage, MAX(score) as best_score
                  FROM " . $this->table_name . "
                  WHERE quiz_id = :quiz_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quiz_id", $quiz_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtenir les statistiques d'un quiz
    public function getQuizStats($quiz_id) {
        $query = "SELECT 
                  COUNT(*) as total_attempts,
                  AVG(percentage) as avg_percentage,
                  MAX(percentage) as max_percentage,
                  MIN(percentage) as min_percentage
                  FROM " . $this->table_name . "
                  WHERE quiz_id = :quiz_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quiz_id", $quiz_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Vérifier si l'utilisateur a déjà passé ce quiz
    public function hasAttempted($quiz_id, $user_id) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table_name . "
                  WHERE quiz_id = :quiz_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quiz_id", $quiz_id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['count'] > 0;
    }
}
?>

