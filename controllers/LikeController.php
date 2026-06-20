<?php
require_once 'config/database.php';
require_once 'models/Like.php';

class LikeController {
    private $db;
    private $like;

    public function __construct() {
        if(!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->like = new Like($this->db);
    }

    // Toggle like (ajouter ou retirer)
    public function toggle() {
        if(isset($_POST['post_id'])) {
            $this->like->post_id = $_POST['post_id'];
            $this->like->user_id = $_SESSION['user_id'];
            
            $was_liked = $this->like->isLiked();
            
            if($this->like->toggle()) {
                $likes_count = $this->like->countByPost($_POST['post_id']);
                echo json_encode([
                    'success' => true,
                    'liked' => !$was_liked,
                    'likes_count' => $likes_count
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors du like']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de publication manquant']);
        }
        exit();
    }

    // Vérifier le statut du like
    public function status() {
        if(isset($_GET['post_id'])) {
            $this->like->post_id = $_GET['post_id'];
            $this->like->user_id = $_SESSION['user_id'];
            
            $is_liked = $this->like->isLiked();
            $likes_count = $this->like->countByPost($_GET['post_id']);
            
            echo json_encode([
                'success' => true,
                'liked' => $is_liked,
                'likes_count' => $likes_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de publication manquant']);
        }
        exit();
    }
}
?>

