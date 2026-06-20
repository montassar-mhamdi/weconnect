<?php
class Reponse {
    private $conn;
    private $table_name = "reponses";

    public $id;
    public $question_id;
    public $reponse_text;
    public $is_correct; // 1 pour correcte, 0 pour incorrecte
    public $reponse_order;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une réponse
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET question_id=:question_id, reponse_text=:reponse_text, 
                    is_correct=:is_correct, reponse_order=:reponse_order";

        $stmt = $this->conn->prepare($query);

        $this->reponse_text = htmlspecialchars(strip_tags($this->reponse_text));
        $this->is_correct = intval($this->is_correct);
        $this->reponse_order = intval($this->reponse_order);

        $stmt->bindParam(":question_id", $this->question_id);
        $stmt->bindParam(":reponse_text", $this->reponse_text);
        $stmt->bindParam(":is_correct", $this->is_correct);
        $stmt->bindParam(":reponse_order", $this->reponse_order);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire toutes les réponses d'une question
    public function readByQuestion($question_id) {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE question_id = :question_id 
                  ORDER BY reponse_order ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":question_id", $question_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire une réponse par ID
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->question_id = $row['question_id'];
            $this->reponse_text = $row['reponse_text'];
            $this->is_correct = $row['is_correct'];
            $this->reponse_order = $row['reponse_order'];
            return $row;
        }
        return false;
    }

    // Mettre à jour une réponse
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET reponse_text=:reponse_text, is_correct=:is_correct, 
                    reponse_order=:reponse_order, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->reponse_text = htmlspecialchars(strip_tags($this->reponse_text));
        $this->is_correct = intval($this->is_correct);
        $this->reponse_order = intval($this->reponse_order);

        $stmt->bindParam(":reponse_text", $this->reponse_text);
        $stmt->bindParam(":is_correct", $this->is_correct);
        $stmt->bindParam(":reponse_order", $this->reponse_order);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer une réponse
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer toutes les réponses d'une question
    public function deleteByQuestion($question_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE question_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $question_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Vérifier si une réponse est correcte
    public function isCorrect($reponse_id) {
        $query = "SELECT is_correct FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $reponse_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['is_correct'] == 1;
    }
}
?>

