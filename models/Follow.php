<?php
class Follow {
    private $conn;
    private $table_name = "follows";

    public $id;
    public $follower_id;
    public $following_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Suivre un utilisateur
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET follower_id=:follower_id, following_id=:following_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":follower_id", $this->follower_id);
        $stmt->bindParam(":following_id", $this->following_id);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Ne plus suivre un utilisateur
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . "
                WHERE follower_id=:follower_id AND following_id=:following_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":follower_id", $this->follower_id);
        $stmt->bindParam(":following_id", $this->following_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Vérifier si l'utilisateur suit déjà
    public function isFollowing() {
        $query = "SELECT id FROM " . $this->table_name . "
                WHERE follower_id=:follower_id AND following_id=:following_id
                LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":follower_id", $this->follower_id);
        $stmt->bindParam(":following_id", $this->following_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Compter les followers d'un utilisateur
    public function countFollowers($user_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE following_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Compter les following d'un utilisateur
    public function countFollowing($user_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE follower_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Toggle follow (suivre si absent, ne plus suivre si présent)
    public function toggle() {
        if($this->isFollowing()) {
            return $this->delete();
        } else {
            return $this->create();
        }
    }
}
?>

