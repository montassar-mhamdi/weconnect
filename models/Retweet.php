<?php
class Retweet {
    private $conn;
    private $table_name = "retweets";

    public $id;
    public $post_id;
    public $user_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Ajouter un retweet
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

    // Retirer un retweet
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

    // Vérifier si l'utilisateur a déjà retweeté
    public function isRetweeted() {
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

    // Compter les retweets d'une publication
    public function countByPost($post_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE post_id = :post_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $post_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Toggle retweet (ajouter si absent, retirer si présent)
    public function toggle() {
        if($this->isRetweeted()) {
            return $this->delete();
        } else {
            return $this->create();
        }
    }
}
?>

