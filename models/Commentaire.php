<?php
class Commentaire {
    private $conn;
    private $table_name = "comments";

    public $id;
    public $post_id;
    public $user_id;
    public $content;
    public $created_at;
    public $updated_at;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer un nouveau commentaire
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET post_id=:post_id, user_id=:user_id, content=:content, status=:status";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":post_id", $this->post_id);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":status", $this->status);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire tous les commentaires d'une publication
    public function readByPost($post_id) {
        $query = "SELECT c.*, u.first_name, u.last_name, u.profile_picture, u.user_type
                  FROM " . $this->table_name . " c
                  INNER JOIN users u ON c.user_id = u.id
                  WHERE c.post_id = :post_id AND c.status = 'active'
                  ORDER BY c.created_at ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $post_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire un commentaire par ID
    public function readOne() {
        $query = "SELECT c.*, u.first_name, u.last_name, u.profile_picture, u.user_type
                  FROM " . $this->table_name . " c
                  INNER JOIN users u ON c.user_id = u.id
                  WHERE c.id = :id AND c.status = 'active'
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->post_id = $row['post_id'];
            $this->user_id = $row['user_id'];
            $this->content = $row['content'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            $this->status = $row['status'];
            return $row;
        }
        return false;
    }

    // Mettre à jour un commentaire
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET content=:content, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer un commentaire (soft delete)
    public function delete() {
        $query = "UPDATE " . $this->table_name . "
                SET status='deleted', updated_at=CURRENT_TIMESTAMP
                WHERE id=:id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer un commentaire (admin)
    public function deleteAdmin() {
        $query = "UPDATE " . $this->table_name . "
                SET status='deleted', updated_at=CURRENT_TIMESTAMP
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Vérifier si l'utilisateur est propriétaire du commentaire
    public function isOwner($user_id) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE id = :id AND user_id = :user_id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Compter les commentaires d'une publication
    public function countByPost($post_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE post_id = :post_id AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":post_id", $post_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
?>

