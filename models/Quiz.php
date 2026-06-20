<?php
class Quiz {
    private $conn;
    private $table_name = "quizzes";

    public $id;
    public $title;
    public $description;
    public $duration; // en minutes
    public $status; // active, inactive
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un quiz
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET title=:title, description=:description, duration=:duration, status=:status";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->duration = intval($this->duration);

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":duration", $this->duration);
        $stmt->bindParam(":status", $this->status);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire tous les quiz
    public function readAll() {
        $query = "SELECT q.*, 
                  (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as questions_count,
                  (SELECT COUNT(*) FROM quiz_results WHERE quiz_id = q.id) as attempts_count
                  FROM " . $this->table_name . " q 
                  ORDER BY q.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Lire les quiz actifs seulement
    public function readActive() {
        $query = "SELECT q.*, 
                  (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as questions_count,
                  (SELECT COUNT(*) FROM quiz_results WHERE quiz_id = q.id) as attempts_count
                  FROM " . $this->table_name . " q 
                  WHERE q.status = 'active'
                  ORDER BY q.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Lire un quiz par ID
    public function readOne() {
        $query = "SELECT q.*, 
                  (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) as questions_count
                  FROM " . $this->table_name . " q 
                  WHERE q.id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->duration = $row['duration'];
            $this->status = $row['status'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return false;
    }

    // Mettre à jour un quiz
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET title=:title, description=:description, duration=:duration, 
                    status=:status, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->duration = intval($this->duration);

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":duration", $this->duration);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer un quiz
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
    public function countQuestions() {
        $query = "SELECT COUNT(*) as total FROM questions WHERE quiz_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
?>

