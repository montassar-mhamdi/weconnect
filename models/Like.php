<?php
class Like {
    private $conn;
    private $table_name = "likes";

    public $id;
    public $post_id;
    public $user_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Ajouter un like
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET post_id=:post_id, user_id=:user_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Retirer un like
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE post_id=:post_id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Vérifier si l'utilisateur a déjà liké
    public function isLiked() {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE post_id=:post_id AND user_id=:user_id
                LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Compter les likes d'une publication
    public function countByPost($post_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE post_id = :post_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $post_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Compter les likes donnés par un utilisateur
    public function countByUser($user_id = null) {
        $uid = $user_id ?? $this->user_id;
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $uid);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Toggle like (ajouter si absent, retirer si présent)
    public function toggle() {
        if($this->isLiked()) {
            return $this->delete();
        } else {
            return $this->create();
        }
    }
}
?>

