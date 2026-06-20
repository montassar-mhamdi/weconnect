<?php
require_once 'config/database.php';
require_once 'models/Retweet.php';

class RetweetController {
    private $db;
    private $retweet;

    public function __construct() {
        if(!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->retweet = new Retweet($this->db);
    }

    // Toggle retweet (ajouter ou retirer)
    public function toggle() {
        if(isset($_POST['post_id'])) {
            $this->retweet->post_id = $_POST['post_id'];
            $this->retweet->user_id = $_SESSION['user_id'];
            
            $was_retweeted = $this->retweet->isRetweeted();
            
            if($this->retweet->toggle()) {
                $retweets_count = $this->retweet->countByPost($_POST['post_id']);
                echo json_encode([
                    'success' => true,
                    'retweeted' => !$was_retweeted,
                    'retweets_count' => $retweets_count
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors du retweet']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de publication manquant']);
        }
        exit();
    }

    // Vérifier le statut du retweet
    public function status() {
        if(isset($_GET['post_id'])) {
            $this->retweet->post_id = $_GET['post_id'];
            $this->retweet->user_id = $_SESSION['user_id'];
            
            $is_retweeted = $this->retweet->isRetweeted();
            $retweets_count = $this->retweet->countByPost($_GET['post_id']);
            
            echo json_encode([
                'success' => true,
                'retweeted' => $is_retweeted,
                'retweets_count' => $retweets_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de publication manquant']);
        }
        exit();
    }
}
?>

