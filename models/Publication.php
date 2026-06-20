<?php
class Publication {
    private $conn;
    private $table_name = "posts";

    public $id;
    public $user_id;
    public $content;
    public $image;
    public $created_at;
    public $updated_at;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Créer une nouvelle publication
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET user_id=:user_id, content=:content, image=:image, status=:status";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));
        if(empty($this->image)) {
            $this->image = null;
        }

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":image", $this->image);
        $stmt->bindParam(":status", $this->status);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Lire toutes les publications avec informations utilisateur
    public function readAll($limit = null, $offset = 0) {
        $query = "SELECT p.*, u.first_name, u.last_name, u.email, u.profile_picture, u.user_type,
                  (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                  (SELECT COUNT(*) FROM retweets WHERE post_id = p.id) as retweets_count,
                  (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = 'active') as comments_count
                  FROM " . $this->table_name . " p
                  INNER JOIN users u ON p.user_id = u.id
                  WHERE p.status = 'active'
                  ORDER BY p.created_at DESC";
        
        if($limit) {
            $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Lire les publications d'un utilisateur spécifique
    public function readByUser($user_id, $limit = null, $offset = 0) {
        $query = "SELECT p.*, u.first_name, u.last_name, u.email, u.profile_picture, u.user_type,
                  (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                  (SELECT COUNT(*) FROM retweets WHERE post_id = p.id) as retweets_count,
                  (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = 'active') as comments_count
                  FROM " . $this->table_name . " p
                  INNER JOIN users u ON p.user_id = u.id
                  WHERE p.user_id = :user_id AND p.status = 'active'
                  ORDER BY p.created_at DESC";
        
        if($limit) {
            $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt;
    }

    // Lire une publication par ID
    public function readOne() {
        $query = "SELECT p.*, u.first_name, u.last_name, u.email, u.profile_picture, u.user_type,
                  (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                  (SELECT COUNT(*) FROM retweets WHERE post_id = p.id) as retweets_count,
                  (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = 'active') as comments_count
                  FROM " . $this->table_name . " p
                  INNER JOIN users u ON p.user_id = u.id
                  WHERE p.id = :id AND p.status = 'active'
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->user_id = $row['user_id'];
            $this->content = $row['content'];
            $this->image = $row['image'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            $this->status = $row['status'];
            return $row;
        }
        return false;
    }

    // Lire le fil d'actualité (publications des utilisateurs suivis + propres publications)
    public function readFeed($user_id, $limit = 20, $offset = 0) {
        $query = "SELECT DISTINCT p.*, u.first_name, u.last_name, u.email, u.profile_picture, u.user_type,
                  (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                  (SELECT COUNT(*) FROM retweets WHERE post_id = p.id) as retweets_count,
                  (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = 'active') as comments_count
                  FROM " . $this->table_name . " p
                  INNER JOIN users u ON p.user_id = u.id
                  LEFT JOIN follows f ON (f.following_id = p.user_id AND f.follower_id = :user_id)
                  WHERE p.status = 'active' AND (p.user_id = :user_id OR f.follower_id = :user_id)
                  ORDER BY p.created_at DESC
                  LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        return $stmt;
    }

    // Mettre à jour une publication
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET content=:content, image=:image, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id AND user_id=:user_id";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));
        if(empty($this->image)) {
            $this->image = null;
        }

        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":image", $this->image);
        $stmt->bindParam(":id", $this->id);
        $stmt->bindParam(":user_id", $this->user_id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer une publication (soft delete)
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

    // Mettre à jour une publication (admin - sans vérification user_id)
    public function updateAdmin() {
        $query = "UPDATE " . $this->table_name . "
                SET user_id=:user_id, content=:content, image=:image, status=:status, updated_at=CURRENT_TIMESTAMP
                WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));
        if(empty($this->image)) {
            $this->image = null;
        }

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":image", $this->image);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Supprimer une publication (admin)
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

    // Vérifier si l'utilisateur est propriétaire de la publication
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

    // Compter toutes les publications actives
    public function countAll() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    // Compter les publications d'un utilisateur
    public function countByUser($user_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE user_id = :user_id AND status = 'active'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
?>

