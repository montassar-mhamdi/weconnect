<?php
// controllers/AdminBlogController.php
require_once __DIR__ . '/../models/blogmodel.php';

class AdminBlogController {
    private $model;

    public function __construct() {
        $this->model = new BlogModel();
        
        // Démarrer la session si elle n'est pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Liste des articles pour l'admin
    public function index() {
        $articles = $this->model->getAllArticlesAdmin();
        include 'views/BackOffice/gestion_blogs.php';
    }

    // Afficher le formulaire de création
    public function create() {
        $isEdit = false;
        $pageTitle = "Créer un nouvel article";
        $btnLabel = "Publier l'article";
        $categories = $this->model->getAllCategories();
        include 'views/BackOffice/edit_blog.php';
    }

    // Traiter la création d'un article
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_gestion_blogs');
            exit;
        }

        $titre = $_POST['titre'] ?? '';
        $contenu = $_POST['contenu'] ?? '';
        $categorie = $_POST['categorie'] ?? '';
        $est_publie = $_POST['est_publie'] ?? 1;

        // Gérer l'upload d'image
        $imagePath = $this->handleImageUpload();

        if ($this->model->createArticle($titre, $contenu, $categorie, $imagePath, $est_publie)) {
            $_SESSION['success'] = "Article créé avec succès!";
        } else {
            $_SESSION['error'] = "Erreur lors de la création de l'article.";
        }

        header('Location: index.php?action=admin_gestion_blogs');
        exit;
    }

    // Afficher le formulaire d'édition
    public function edit() {
        $id = $_GET['id'] ?? 0;
        $article = $this->model->getArticleById($id);
        
        if (!$article) {
            header('Location: index.php?action=admin_gestion_blogs');
            exit;
        }

        $isEdit = true;
        $pageTitle = "Modifier l'article";
        $btnLabel = "Mettre à jour";
        $categories = $this->model->getAllCategories();
        include 'views/BackOffice/edit_blog.php';
    }

    // Traiter la mise à jour d'un article
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_gestion_blogs');
            exit;
        }

        $id = $_POST['id'] ?? 0;
        $titre = $_POST['titre'] ?? '';
        $contenu = $_POST['contenu'] ?? '';
        $categorie = $_POST['categorie'] ?? '';
        $est_publie = $_POST['est_publie'] ?? 1;

        // Gérer l'upload d'image (peut être null si pas de nouvelle image)
        $imagePath = $this->handleImageUpload();

        if ($this->model->updateArticle($id, $titre, $contenu, $categorie, $imagePath, $est_publie)) {
            $_SESSION['success'] = "Article mis à jour avec succès!";
        } else {
            $_SESSION['error'] = "Erreur lors de la mise à jour de l'article.";
        }

        header('Location: index.php?action=admin_gestion_blogs');
        exit;
    }

    // Supprimer un article
    public function delete() {
        $id = $_GET['id'] ?? 0;

        if ($this->model->deleteArticle($id)) {
            $_SESSION['success'] = "Article supprimé avec succès!";
        } else {
            $_SESSION['error'] = "Erreur lors de la suppression de l'article.";
        }

        header('Location: index.php?action=admin_gestion_blogs');
        exit;
    }

    // Gérer l'upload d'image
    private function handleImageUpload() {
        // Vérifier si un fichier a été uploadé
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES['image'];

        // Vérifier les erreurs d'upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Vérifier le type de fichier
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }

        // Vérifier la taille du fichier (max 5MB)
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            return null;
        }

        // Créer le dossier uploads/blog s'il n'existe pas
        $uploadDir = __DIR__ . '/../uploads/blog/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Générer un nom de fichier unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('blog_', true) . '.' . $extension;
        $destination = $uploadDir . $filename;

        // Déplacer le fichier uploadé
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            // Retourner le chemin relatif pour la base de données
            return 'uploads/blog/' . $filename;
        }

        return null;
    }
}
?>
