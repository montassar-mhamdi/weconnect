<?php
require_once 'config/database.php';
require_once 'models/Follow.php';

class FollowController {
    private $db;
    private $follow;

    public function __construct() {
        if(!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->follow = new Follow($this->db);
    }

    // Toggle follow (suivre ou ne plus suivre)
    public function toggle() {
        if(isset($_POST['user_id'])) {
            $this->follow->follower_id = $_SESSION['user_id'];
            $this->follow->following_id = $_POST['user_id'];
            
            // Ne pas permettre de se suivre soi-même
            if($this->follow->follower_id == $this->follow->following_id) {
                echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas vous suivre vous-même']);
                exit();
            }
            
            $was_following = $this->follow->isFollowing();
            
            if($this->follow->toggle()) {
                $followers_count = $this->follow->countFollowers($_POST['user_id']);
                echo json_encode([
                    'success' => true,
                    'following' => !$was_following,
                    'followers_count' => $followers_count
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors du follow']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID utilisateur manquant']);
        }
        exit();
    }

    // Vérifier le statut du follow
    public function status() {
        if(isset($_GET['user_id'])) {
            $this->follow->follower_id = $_SESSION['user_id'];
            $this->follow->following_id = $_GET['user_id'];
            
            $is_following = $this->follow->isFollowing();
            $followers_count = $this->follow->countFollowers($_GET['user_id']);
            
            echo json_encode([
                'success' => true,
                'following' => $is_following,
                'followers_count' => $followers_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID utilisateur manquant']);
        }
        exit();
    }
}
?>

