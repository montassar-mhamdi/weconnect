<?php
require_once 'config/database.php';
require_once 'models/Commentaire.php';

class CommentaireController {
    private $db;
    private $commentaire;

    public function __construct() {
        // Vérifier si c'est une requête AJAX
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        
        if(!isset($_SESSION['user_id'])) {
            if($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Vous devez être connecté']);
                exit();
            } else {
                header("Location: index.php?action=login");
                exit();
            }
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->commentaire = new Commentaire($this->db);
    }

    // Créer un commentaire
    public function create() {
        header('Content-Type: application/json');
        
        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_id']) && isset($_POST['content'])) {
            $this->commentaire->post_id = $_POST['post_id'];
            $this->commentaire->user_id = $_SESSION['user_id'];
            $this->commentaire->content = $_POST['content'];
            $this->commentaire->status = 'active';
            
            if($this->commentaire->create()) {
                echo json_encode(['success' => true, 'message' => 'Commentaire ajouté avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout du commentaire']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
        }
        exit();
    }

    // Récupérer les commentaires d'une publication (AJAX)
    public function getComments() {
        header('Content-Type: application/json');
        
        if(isset($_GET['post_id'])) {
            $post_id = $_GET['post_id'];
            $comments = $this->commentaire->readByPost($post_id);
            
            $comments_data = [];
            while($comment = $comments->fetch(PDO::FETCH_ASSOC)) {
                $comments_data[] = $comment;
            }
            
            echo json_encode(['success' => true, 'comments' => $comments_data], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de publication manquant']);
        }
        exit();
    }

    // Mettre à jour un commentaire
    public function update() {
        header('Content-Type: application/json');
        
        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id']) && isset($_POST['content'])) {
            $this->commentaire->id = $_POST['id'];
            $this->commentaire->user_id = $_SESSION['user_id'];
            $this->commentaire->content = $_POST['content'];
            
            // Vérifier que l'utilisateur est propriétaire
            if(!$this->commentaire->isOwner($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'Vous n\'êtes pas autorisé à modifier ce commentaire']);
                exit();
            }
            
            if($this->commentaire->update()) {
                // Récupérer le commentaire mis à jour
                $updated_comment = $this->commentaire->readOne();
                echo json_encode(['success' => true, 'message' => 'Commentaire modifié avec succès', 'comment' => $updated_comment], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
        }
        exit();
    }

    // Supprimer un commentaire
    public function delete() {
        header('Content-Type: application/json');
        
        if(isset($_GET['id'])) {
            $this->commentaire->id = $_GET['id'];
            $this->commentaire->user_id = $_SESSION['user_id'];
            
            if($this->commentaire->delete()) {
                echo json_encode(['success' => true, 'message' => 'Commentaire supprimé avec succès']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID manquant']);
        }
        exit();
    }
}
?>

