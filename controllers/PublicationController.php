<?php
require_once 'config/database.php';
require_once 'models/Publication.php';
require_once 'models/Like.php';
require_once 'models/Retweet.php';
require_once 'models/Commentaire.php';
require_once 'models/Follow.php';

class PublicationController {
    private $db;
    private $publication;
    private $like;
    private $retweet;
    private $commentaire;
    private $follow;

    public function __construct() {
        if(!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->publication = new Publication($this->db);
        $this->like = new Like($this->db);
        $this->retweet = new Retweet($this->db);
        $this->commentaire = new Commentaire($this->db);
        $this->follow = new Follow($this->db);
    }

    // Afficher le fil d'actualité
    public function filActualite() {
        $user_id = $_SESSION['user_id'];
        
        // Récupérer les publications du feed
        $posts = $this->publication->readFeed($user_id, 20, 0);
        
        // Pour chaque post, vérifier si l'utilisateur l'a liké/retweeté
        $posts_data = [];
        while($post = $posts->fetch(PDO::FETCH_ASSOC)) {
            $this->like->post_id = $post['id'];
            $this->like->user_id = $user_id;
            $post['is_liked'] = $this->like->isLiked();
            
            $this->retweet->post_id = $post['id'];
            $this->retweet->user_id = $user_id;
            $post['is_retweeted'] = $this->retweet->isRetweeted();
            
            $posts_data[] = $post;
        }
        
        // Passer les données à la vue
        $this->posts_data = $posts_data;
        include 'views/FrontOffice/fil_actualite.php';
    }

    // Créer une nouvelle publication
    public function create() {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->publication->user_id = $_SESSION['user_id'];
            $this->publication->content = $_POST['content'];
            $this->publication->status = 'active';
            
            // Gérer l'upload d'image
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['image']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);
                
                if(in_array(strtolower($filetype), $allowed)) {
                    $newname = uniqid() . '.' . $filetype;
                    $upload_path = 'uploads/posts/' . $newname;
                    
                    // Créer le dossier s'il n'existe pas
                    if(!is_dir('uploads/posts')) {
                        mkdir('uploads/posts', 0777, true);
                    }
                    
                    if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $this->publication->image = $upload_path;
                    }
                }
            }
            
            if($this->publication->create()) {
                $_SESSION['success'] = "Publication créée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la création de la publication!";
            }
        }
        
        header("Location: index.php?action=fil_actualite");
        exit();
    }

    // Supprimer une publication
    public function delete() {
        if(isset($_GET['id'])) {
            $this->publication->id = $_GET['id'];
            $this->publication->user_id = $_SESSION['user_id'];
            
            if($this->publication->delete()) {
                $_SESSION['success'] = "Publication supprimée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression!";
            }
        }
        
        header("Location: index.php?action=fil_actualite");
        exit();
    }

    // Afficher le profil utilisateur avec ses publications
    public function profilForum() {
        $user_id = isset($_GET['id']) ? $_GET['id'] : $_SESSION['user_id'];
        $current_user_id = $_SESSION['user_id'];
        
        // Récupérer les informations de l'utilisateur
        require_once 'models/User.php';
        $user = new User($this->db);
        $user->id = $user_id;
        $user->readOne();
        
        // Récupérer les publications de l'utilisateur
        $posts = $this->publication->readByUser($user_id, 20, 0);
        
        // Pour chaque post, vérifier si l'utilisateur actuel l'a liké/retweeté
        $posts_data = [];
        while($post = $posts->fetch(PDO::FETCH_ASSOC)) {
            $this->like->post_id = $post['id'];
            $this->like->user_id = $current_user_id;
            $post['is_liked'] = $this->like->isLiked();
            
            $this->retweet->post_id = $post['id'];
            $this->retweet->user_id = $current_user_id;
            $post['is_retweeted'] = $this->retweet->isRetweeted();
            
            $posts_data[] = $post;
        }
        
        // Statistiques
        $posts_count = $this->publication->countByUser($user_id);
        $followers_count = $this->follow->countFollowers($user_id);
        $following_count = $this->follow->countFollowing($user_id);
        
        // Vérifier si l'utilisateur actuel suit cet utilisateur
        $this->follow->follower_id = $current_user_id;
        $this->follow->following_id = $user_id;
        $is_following = $this->follow->isFollowing();
        
        // Passer les données à la vue
        $this->posts_data = $posts_data;
        $this->user = $user;
        $this->user_id = $user_id;
        $this->posts_count = $posts_count;
        $this->followers_count = $followers_count;
        $this->following_count = $following_count;
        $this->is_following = $is_following;
        
        include 'views/FrontOffice/profil_forum.php';
    }
}
?>

