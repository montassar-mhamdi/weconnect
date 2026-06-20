<?php
class Question {
    private $conn;
    private $table_name = "questions";

    public $id;
    public $quiz_id;
    public $question_text;
    public $question_order;
    public $points;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une question
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET quiz_id=:quiz_id, question_text=:question_text, question_order=:question_order, points=:points";

        $stmt = $this->conn->prepare($query);

        $this->question_text = htmlspecialchars(strip_tags($this->question_text));
        $this->question_order = intval($this->question_order);
        $this->points = intval($this->points);

        $stmt->bindParam(":quiz_id", $this->quiz_id);
        $stmt->bindParam(":question_text", $this->question_text);
        $stmt->bindParam(":question_order", $this->question_order);
        $stmt->bindParam(":points", $this->points);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire toutes les questions d'un quiz
    public function readByQuiz($quiz_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE quiz_id = :quiz_id 
                  ORDER BY question_order ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":quiz_id", $quiz_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire une question par ID
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->quiz_id = $row['quiz_id'];
            $this->question_text = $row['question_text'];
            $this->question_order = $row['question_order'];
            $this->points = $row['points'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return false;
    }

    // Mettre à jour une question
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET question_text=:question_text, question_order=:question_order, 
                    points=:points, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->question_text = htmlspecialchars(strip_tags($this->question_text));
        $this->question_order = intval($this->question_order);
        $this->points = intval($this->points);

        $stmt->bindParam(":question_text", $this->question_text);
        $stmt->bindParam(":question_order", $this->question_order);
        $stmt->bindParam(":points", $this->points);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer une question
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Compter les questions d'un quiz
    public function countByQuiz($quiz_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE quiz_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $quiz_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
?>

