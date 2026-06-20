<?php
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'services/MailService.php';

class AdminController {
    private $db;
    private $user;

    public function __construct() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->user = new User($this->db);
    }

    public function dashboard() {
        $stmt = $this->user->readAll();
        $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer le nombre de blogs (avec sécurité si table inexistante)
        $totalBlogs = 0;
        try {
            require_once 'models/blogmodel.php';
            $blogModel = new BlogModel();
            $totalBlogs = $blogModel->countAll();
        } catch (Exception $e) {
            // Table non trouvée ou erreur DB -> on ignore pour afficher le dashboard quand même
            $totalBlogs = 0;
        }

        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        if ($search !== '') {
            $searchLower = mb_strtolower($search, 'UTF-8');
            $allUsers = array_filter($allUsers, function($user) use ($searchLower) {
                $fullName = mb_strtolower($user['first_name'] . ' ' . $user['last_name'], 'UTF-8');
                $firstName = mb_strtolower($user['first_name'], 'UTF-8');
                $lastName = mb_strtolower($user['last_name'], 'UTF-8');
                return (strpos($firstName, $searchLower) !== false)
                    || (strpos($lastName, $searchLower) !== false)
                    || (strpos($fullName, $searchLower) !== false);
            });
            $allUsers = array_values($allUsers);
        }

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = 10;
        $totalUsers = count($allUsers);
        $totalPages = ceil($totalUsers / $perPage);
        $offset = ($page - 1) * $perPage;

        $users = array_slice($allUsers, $offset, $perPage);

        $pagination = [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'per_page' => $perPage,
            'total_users' => $totalUsers,
            'search' => $search
        ];

        include 'views/BackOffice/dashboard.php';
    }

    public function users() {
        $stmt = $this->user->readAll();
        $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        if ($search !== '') {
            $searchLower = mb_strtolower($search, 'UTF-8');
            $allUsers = array_filter($allUsers, function($user) use ($searchLower) {
                $fullName = mb_strtolower($user['first_name'] . ' ' . $user['last_name'], 'UTF-8');
                $firstName = mb_strtolower($user['first_name'], 'UTF-8');
                $lastName = mb_strtolower($user['last_name'], 'UTF-8');
                return (strpos($firstName, $searchLower) !== false)
                    || (strpos($lastName, $searchLower) !== false)
                    || (strpos($fullName, $searchLower) !== false);
            });
            $allUsers = array_values($allUsers);
        }

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = 10;
        $totalUsers = count($allUsers);
        $totalPages = ceil($totalUsers / $perPage);
        $offset = ($page - 1) * $perPage;

        $users = array_slice($allUsers, $offset, $perPage);

        $pagination = [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'per_page' => $perPage,
            'total_users' => $totalUsers,
            'search' => $search
        ];

        include 'views/BackOffice/users.php';
    }

    public function blockUser() {
        if(isset($_GET['id'])) {
            $this->user->id = $_GET['id'];

            $this->user->readOne();
            $userEmail = $this->user->email;
            $userName = $this->user->first_name;

            $this->user->status = 'banned';

            if($this->user->updateStatus()) {
                MailService::sendAccountBlocked($userEmail, $userName);
                $_SESSION['success'] = "User blocked successfully! Notification email sent.";
            } else {
                $_SESSION['error'] = "Failed to block user!";
            }
        }
        $redirect = (isset($_GET['from']) && $_GET['from'] === 'users') ? 'admin_users' : 'admin_dashboard';
        header("Location: index.php?action=" . $redirect);
        exit();
    }

    public function unblockUser() {
        if(isset($_GET['id'])) {
            $this->user->id = $_GET['id'];

            $this->user->readOne();
            $userEmail = $this->user->email;
            $userName = $this->user->first_name;

            $this->user->status = 'active';

            if($this->user->updateStatus()) {
                MailService::sendAccountUnblocked($userEmail, $userName);
                $_SESSION['success'] = "User unblocked successfully! Notification email sent.";
            } else {
                $_SESSION['error'] = "Failed to unblock user!";
            }
        }
        $redirect = (isset($_GET['from']) && $_GET['from'] === 'users') ? 'admin_users' : 'admin_dashboard';
        header("Location: index.php?action=" . $redirect);
        exit();
    }

    public function deleteUser() {
        if(isset($_GET['id'])) {
            $this->user->id = $_GET['id'];

            if($this->user->delete()) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                $_SESSION['error'] = "Failed to delete user!";
            }
        }
        $redirect = (isset($_GET['from']) && $_GET['from'] === 'users') ? 'admin_users' : 'admin_dashboard';
        header("Location: index.php?action=" . $redirect);
        exit();
    }

    public function manageUserProfile() {
        if(isset($_GET['id'])) {
            $_SESSION['manage_user_id'] = $_GET['id'];
            header("Location: index.php?action=view_user_profile&id=" . $_GET['id']);
            exit();
        }
        $redirect = (isset($_GET['from']) && $_GET['from'] === 'users') ? 'admin_users' : 'admin_dashboard';
        header("Location: index.php?action=" . $redirect);
        exit();
    }

    public function changeUserRole() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $user_id = $_POST['user_id'];
            $new_role = $_POST['new_role'];

            $allowed_roles = ['admin', 'citoyen', 'association'];
            if(!in_array($new_role, $allowed_roles)) {
                $_SESSION['error'] = "Invalid role!";
                header("Location: index.php?action=admin_users");
                exit();
            }

            if($user_id == $_SESSION['user_id'] && $new_role != 'admin') {
                $_SESSION['error'] = "You cannot remove your own admin rights!";
                header("Location: index.php?action=admin_users");
                exit();
            }

            $this->user->id = $user_id;
            if($this->user->updateRole($new_role)) {
                $_SESSION['success'] = "User role updated successfully!";
            } else {
                $_SESSION['error'] = "Failed to update user role!";
            }
        }

        header("Location: index.php?action=admin_users");
        exit();
    }

    /**
     * Statistiques forum : activité utilisateurs
     */
    public function gestionUtilisateursActivite() {
        require_once 'models/Publication.php';
        require_once 'models/Commentaire.php';
        require_once 'models/Like.php';
        require_once 'models/Retweet.php';
        
        $publication = new Publication($this->db);
        $commentaire = new Commentaire($this->db);
        $like = new Like($this->db);
        $retweet = new Retweet($this->db);
        
        $stmt = $this->user->readAll();
        $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $users_with_stats = [];
        foreach($all_users as $user) {
            if($user['user_type'] == 'admin') continue;
            
            $user_id = $user['id'];
            
            $posts_stmt = $publication->readByUser($user_id);
            $user_posts = [];
            $total_likes_received = 0;
            $total_comments_received = 0;
            
            while($post = $posts_stmt->fetch(PDO::FETCH_ASSOC)) {
                $user_posts[] = $post;
                $total_likes_received += isset($post['likes_count']) ? intval($post['likes_count']) : 0;
                $total_comments_received += isset($post['comments_count']) ? intval($post['comments_count']) : 0;
            }
            
            $user_comments = [];
            $query_comments = "SELECT c.*, p.content as post_content, p.id as post_id,
                              (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as post_likes,
                              u_post.first_name as post_author_first, u_post.last_name as post_author_last
                              FROM comments c
                              INNER JOIN posts p ON c.post_id = p.id
                              INNER JOIN users u_post ON p.user_id = u_post.id
                              WHERE c.user_id = :user_id AND c.status = 'active'
                              ORDER BY c.created_at DESC
                              LIMIT 10";
            $stmt_comments = $this->db->prepare($query_comments);
            $stmt_comments->bindParam(":user_id", $user_id);
            $stmt_comments->execute();
            while($comment = $stmt_comments->fetch(PDO::FETCH_ASSOC)) {
                $user_comments[] = $comment;
            }
            
            $like->user_id = $user_id;
            $likes_given = $like->countByUser($user_id);
            
            $users_with_stats[] = [
                'user' => $user,
                'posts_count' => count($user_posts),
                'comments_count' => count($user_comments),
                'likes_given' => $likes_given,
                'likes_received' => $total_likes_received,
                'comments_received' => $total_comments_received,
                'recent_comments' => array_slice($user_comments, 0, 5),
                'recent_posts' => array_slice($user_posts, 0, 3)
            ];
        }
        
        usort($users_with_stats, function($a, $b) {
            $activity_a = $a['posts_count'] + $a['comments_count'];
            $activity_b = $b['posts_count'] + $b['comments_count'];
            return $activity_b - $activity_a;
        });
        
        $users = $users_with_stats;
        
        $total_users = count($users);
        $total_posts_all = 0;
        $total_comments_all = 0;
        $total_likes_all = 0;
        
        foreach($users as $u) {
            $total_posts_all += $u['posts_count'];
            $total_comments_all += $u['comments_count'];
            $total_likes_all += $u['likes_received'];
        }
        
        if(!isset($total_users)) $total_users = 0;
        if(!isset($total_posts_all)) $total_posts_all = 0;
        if(!isset($total_comments_all)) $total_comments_all = 0;
        if(!isset($total_likes_all)) $total_likes_all = 0;
        if(!isset($users)) $users = [];
        
        include 'views/BackOffice/gestion_utilisateurs_activite.php';
    }

    /**
     * Tableau de bord des publications (forum) pour l'admin
     */
    public function gestionPublications() {
        require_once 'models/Publication.php';
        require_once 'models/Commentaire.php';
        require_once 'models/Like.php';
        require_once 'models/Retweet.php';
        
        $publication = new Publication($this->db);
        $commentaire = new Commentaire($this->db);
        $like = new Like($this->db);
        $retweet = new Retweet($this->db);
        
        $stmt = $this->user->readAll();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $query_all = "SELECT p.*, u.first_name, u.last_name, u.email, u.profile_picture, u.user_type,
                      (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as likes_count,
                      (SELECT COUNT(*) FROM retweets WHERE post_id = p.id) as retweets_count,
                      (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND status = 'active') as comments_count
                      FROM posts p
                      INNER JOIN users u ON p.user_id = u.id
                      ORDER BY p.created_at DESC";
        $stmt_all = $this->db->prepare($query_all);
        $stmt_all->execute();
        $all_posts = [];
        while($post = $stmt_all->fetch(PDO::FETCH_ASSOC)) {
            $all_posts[] = $post;
        }
        
        $total_posts = count($all_posts);
        $total_comments = 0;
        $total_likes = 0;
        $posts_today = 0;
        $today = date('Y-m-d');
        
        foreach($all_posts as &$post) {
            $post['comments_count'] = $commentaire->countByPost($post['id']);
            $post['likes_count'] = $like->countByPost($post['id']);
            $post['retweets_count'] = $retweet->countByPost($post['id']);
            
            $total_comments += $post['comments_count'];
            $total_likes += $post['likes_count'];
            
            if(date('Y-m-d', strtotime($post['created_at'])) == $today) {
                $posts_today++;
            }
        }
        
        $posts = $all_posts;
        
        include 'views/BackOffice/gestion_publications.php';
    }

    /**
     * Création d'un post côté admin
     */
    public function createPostAdmin() {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            require_once 'models/Publication.php';
            $publication = new Publication($this->db);
            
            $errors = [];
            
            if(empty($_POST['user_id'])) {
                $errors[] = "L'utilisateur est requis";
            }
            
            if(empty($_POST['content']) || trim($_POST['content']) == '') {
                $errors[] = "Le contenu est requis";
            } elseif(strlen(trim($_POST['content'])) < 3) {
                $errors[] = "Le contenu doit contenir au moins 3 caractères";
            } elseif(strlen(trim($_POST['content'])) > 5000) {
                $errors[] = "Le contenu ne peut pas dépasser 5000 caractères";
            }
            
            if(!empty($_POST['user_id'])) {
                $this->user->id = $_POST['user_id'];
                if(!$this->user->readOne()) {
                    $errors[] = "Utilisateur invalide";
                }
            }
            
            if(!empty($errors)) {
                $_SESSION['error'] = implode('<br>', $errors);
                header("Location: index.php?action=gestion_publications");
                exit();
            }
            
            $publication->user_id = $_POST['user_id'];
            $publication->content = trim($_POST['content']);
            $publication->status = isset($_POST['status']) ? $_POST['status'] : 'active';
            
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['image']['name'];
                $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if(!in_array($filetype, $allowed)) {
                    $_SESSION['error'] = "Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF";
                    header("Location: index.php?action=gestion_publications");
                    exit();
                }
                
                if($_FILES['image']['size'] > 5242880) {
                    $_SESSION['error'] = "L'image ne peut pas dépasser 5MB";
                    header("Location: index.php?action=gestion_publications");
                    exit();
                }
                
                $newname = uniqid() . '.' . $filetype;
                $upload_path = 'uploads/posts/' . $newname;
                
                if(!is_dir('uploads/posts')) {
                    mkdir('uploads/posts', 0777, true);
                }
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $publication->image = $upload_path;
                } else {
                    $_SESSION['error'] = "Erreur lors de l'upload de l'image";
                    header("Location: index.php?action=gestion_publications");
                    exit();
                }
            }
            
            if($publication->create()) {
                $_SESSION['success'] = "Publication créée avec succès!";
                
                // ✅ ENVOI D'EMAILS AUX FOLLOWERS
                try {
                    require_once 'services/MailService.php';
                    
                    // Get post author info
                    $this->user->id = $_POST['user_id'];
                    if($this->user->readOne()) {
                        $authorName = $this->user->first_name . ' ' . $this->user->last_name;
                        $postPreview = substr(trim($_POST['content']), 0, 150);
                        
                        // Get all active users (limit to 20 to avoid spam)
                        $stmt = $this->user->readAll();
                        $count = 0;
                        while($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            if ($user['id'] != $_POST['user_id'] && !empty($user['email']) && $count < 20) {
                                MailService::sendForumTopicCreated(
                                    $user['email'],
                                    $user['first_name'],
                                    $postPreview,
                                    $publication->id ?? 0,
                                    $authorName
                                );
                                $count++;
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log("Erreur envoi emails forum: " . $e->getMessage());
                }
            } else {
                $_SESSION['error'] = "Erreur lors de la création de la publication!";
            }
        }
        
        header("Location: index.php?action=gestion_publications");
        exit();
    }

    /**
     * Formulaire d'édition d'un post
     */
    public function editPostAdmin() {
        if(isset($_GET['id'])) {
            require_once 'models/Publication.php';
            $publication = new Publication($this->db);
            $publication->id = $_GET['id'];
            
            $post_data = $publication->readOne();
            
            if(!$post_data) {
                $_SESSION['error'] = "Publication introuvable!";
                header("Location: index.php?action=gestion_publications");
                exit();
            }
            
            $stmt = $this->user->readAll();
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            require_once 'models/Commentaire.php';
            require_once 'models/Like.php';
            require_once 'models/Retweet.php';
            
            $commentaire = new Commentaire($this->db);
            $like = new Like($this->db);
            $retweet = new Retweet($this->db);
            
            $posts_stmt = $publication->readAll();
            $all_posts = [];
            while($post = $posts_stmt->fetch(PDO::FETCH_ASSOC)) {
                $all_posts[] = $post;
            }
            
            $total_posts = count($all_posts);
            $total_comments = 0;
            $total_likes = 0;
            $posts_today = 0;
            $today = date('Y-m-d');
            
            foreach($all_posts as &$post) {
                $post['comments_count'] = $commentaire->countByPost($post['id']);
                $post['likes_count'] = $like->countByPost($post['id']);
                $post['retweets_count'] = $retweet->countByPost($post['id']);
                
                $total_comments += $post['comments_count'];
                $total_likes += $post['likes_count'];
                
                if(date('Y-m-d', strtotime($post['created_at'])) == $today) {
                    $posts_today++;
                }
            }
            
            $posts = $all_posts;
            $post = $post_data;
            
            include 'views/BackOffice/edit_publication.php';
        } else {
            header("Location: index.php?action=gestion_publications");
            exit();
        }
    }

    /**
     * Mise à jour d'un post
     */
    public function updatePostAdmin() {
        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_id'])) {
            require_once 'models/Publication.php';
            $publication = new Publication($this->db);
            $publication->id = $_POST['post_id'];
            
            $errors = [];
            
            if(empty($_POST['user_id'])) {
                $errors[] = "L'utilisateur est requis";
            }
            
            if(empty($_POST['content']) || trim($_POST['content']) == '') {
                $errors[] = "Le contenu est requis";
            } elseif(strlen(trim($_POST['content'])) < 3) {
                $errors[] = "Le contenu doit contenir au moins 3 caractères";
            } elseif(strlen(trim($_POST['content'])) > 5000) {
                $errors[] = "Le contenu ne peut pas dépasser 5000 caractères";
            }
            
            if(!empty($errors)) {
                $_SESSION['error'] = implode('<br>', $errors);
                header("Location: index.php?action=edit_post_admin&id=" . $_POST['post_id']);
                exit();
            }
            
            $current_post = $publication->readOne();
            $old_image = $current_post['image'] ?? null;
            
            $publication->user_id = $_POST['user_id'];
            $publication->content = trim($_POST['content']);
            $publication->status = isset($_POST['status']) ? $_POST['status'] : 'active';
            $publication->image = $old_image;
            
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['image']['name'];
                $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if(!in_array($filetype, $allowed)) {
                    $_SESSION['error'] = "Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF";
                    header("Location: index.php?action=edit_post_admin&id=" . $_POST['post_id']);
                    exit();
                }
                
                if($_FILES['image']['size'] > 5242880) {
                    $_SESSION['error'] = "L'image ne peut pas dépasser 5MB";
                    header("Location: index.php?action=edit_post_admin&id=" . $_POST['post_id']);
                    exit();
                }
                
                $newname = uniqid() . '.' . $filetype;
                $upload_path = 'uploads/posts/' . $newname;
                
                if(!is_dir('uploads/posts')) {
                    mkdir('uploads/posts', 0777, true);
                }
                
                if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    if($old_image && file_exists($old_image)) {
                        unlink($old_image);
                    }
                    $publication->image = $upload_path;
                }
            }
            
            if($publication->updateAdmin()) {
                $_SESSION['success'] = "Publication modifiée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la modification de la publication!";
            }
        }
        
        header("Location: index.php?action=gestion_publications");
        exit();
    }

    /**
     * Suppression d'un post (soft delete)
     */
    public function deletePostAdmin() {
        if(isset($_GET['id'])) {
            require_once 'models/Publication.php';
            $publication = new Publication($this->db);
            $publication->id = $_GET['id'];
            
            if($publication->deleteAdmin()) {
                $_SESSION['success'] = "Publication supprimée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression!";
            }
        }
        header("Location: index.php?action=gestion_publications");
        exit();
    }
    /**
     * Gestion des Blogs (BackOffice)
     */
    public function gestionBlogs() {
        require_once 'models/blogmodel.php';
        $blogModel = new BlogModel();
        
        $blogs = $blogModel->getAllArticlesAdmin();
        
        // Calculer quelques stats si besoin
        $total_blogs = count($blogs);
        
        include 'views/BackOffice/gestion_blogs.php';
    }

    public function createBlogAdmin() {
        require_once 'models/blogmodel.php';
        $blogModel = new BlogModel();
        
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Validation et upload image
            $titre = $_POST['titre'];
            $contenu = $_POST['contenu'];
            $categorie = $_POST['categorie'];
            $est_publie = isset($_POST['est_publie']) ? 1 : 0;
            
            $image_path = ''; // Gérer l'upload ici
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                 // Logique d'upload simplifiée (à sécuriser comme pour les posts)
                 $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                 $filename = $_FILES['image']['name'];
                 $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                 if(in_array($filetype, $allowed)) {
                     $newname = uniqid() . '.' . $filetype;
                     $upload_path = 'uploads/blogs/' . $newname;
                     if(!is_dir('uploads/blogs')) mkdir('uploads/blogs', 0777, true);
                     if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                         $image_path = $upload_path;
                     }
                 }
            }
            
            if ($blogModel->createArticle($titre, $contenu, $categorie, $image_path, $est_publie)) {
                $_SESSION['success'] = "Article créé avec succès";
            } else {
                $_SESSION['error'] = "Erreur lors de la création";
            }
            header("Location: index.php?action=admin_gestion_blogs");
            exit;
        }
        
        // Afficher formulaire création (vide)
        $categories = $blogModel->getAllCategories();
        $blog = null; // Pour le formulaire
        include 'views/BackOffice/edit_blog.php';
    }

    public function editBlogAdmin() {
        require_once 'models/blogmodel.php';
        $blogModel = new BlogModel();
        
        if (!isset($_GET['id'])) {
            header("Location: index.php?action=admin_gestion_blogs");
            exit;
        }
        
        $id = $_GET['id'];
        $blog = $blogModel->getArticleById($id);
        
        if (!$blog) {
            $_SESSION['error'] = "Article introuvable";
            header("Location: index.php?action=admin_gestion_blogs");
            exit;
        }
        
        $categories = $blogModel->getAllCategories();
        include 'views/BackOffice/edit_blog.php';
    }

    public function updateBlogAdmin() {
        require_once 'models/blogmodel.php';
        $blogModel = new BlogModel();
        
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id = $_POST['id'];
            $titre = $_POST['titre'];
            $contenu = $_POST['contenu'];
            $categorie = $_POST['categorie'];
            $est_publie = isset($_POST['est_publie']) ? 1 : 0;
            
            $image_path = null;
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                 // Logique d'upload
                 $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                 $filename = $_FILES['image']['name'];
                 $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                 if(in_array($filetype, $allowed)) {
                     $newname = uniqid() . '.' . $filetype;
                     $upload_path = 'uploads/blogs/' . $newname;
                     if(!is_dir('uploads/blogs')) mkdir('uploads/blogs', 0777, true);
                     if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                         $image_path = $upload_path;
                     }
                 }
            }
            
            if ($blogModel->updateArticle($id, $titre, $contenu, $categorie, $image_path, $est_publie)) {
                $_SESSION['success'] = "Article mis à jour";
            } else {
                $_SESSION['error'] = "Erreur update";
            }
            header("Location: index.php?action=admin_gestion_blogs");
            exit;
        }
    }

    public function deleteBlogAdmin() {
        if(isset($_GET['id'])) {
            require_once 'models/blogmodel.php';
            $blogModel = new BlogModel();
            if($blogModel->deleteArticle($_GET['id'])) {
                $_SESSION['success'] = "Article supprimé";
            } else {
                $_SESSION['error'] = "Erreur suppression";
            }
        }
        header("Location: index.php?action=admin_gestion_blogs");
        exit;
    }
}
?>

