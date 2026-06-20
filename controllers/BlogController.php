<?php
//intermédiaire entre la base de données (modèle) et les pages HTML//
require_once 'models/blogmodel.php';

class BlogController {
    private $model;

    public function __construct() {
        $this->model = new BlogModel();
    }

    public function index() {
        $articles = $this->model->getArticles(6);
        $recent_articles = $this->model->getRecentArticles(3);
        
        $data = [
            'articles' => $articles,
            'recent_articles' => $recent_articles,
            'categories' => ['Solidarité', 'Environnement', 'Éducation', 'Inclusion', 'Santé', 'Culture']
        ];

        include 'views/FrontOffice/blog.php';
    }

    
    public function show($id) {
        $article = $this->model->getArticleById($id);
        $comments = $this->model->getCommentsByArticle($id);
        
        if (!$article) {
            echo "Article non trouvé";
            return;
        }
        
        $data = [
            'article' => $article,
            'comments' => $comments
        ];
        
        require_once 'view/blog/show.php';
    }

    public function getCommentCount($article_id) {
        return $this->model->countComments($article_id);
    }

        public function getArticles($limit = 10) {
        $query = "SELECT * FROM " . $this->table_blogs . " 
                  WHERE est_public_blog = 1 
                  ORDER BY date_creation_blog DESC 
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getArticleById($id) {
        $query = "SELECT * FROM " . $this->table_blogs . " WHERE id_blog = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getCommentsByArticle($article_id) {
        $query = "SELECT * FROM " . $this->table_comments . " 
                  WHERE id_blog = :article_id 
                  AND statut_comment = 'approuve'
                  ORDER BY date_creation_comment DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':article_id', $article_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countComments($article_id) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_comments . " 
                  WHERE id_blog = :article_id 
                  AND statut_comment = 'approuve'";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':article_id', $article_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    public function getRecentArticles($limit = 3) {
        return $this->getArticles($limit);
    }

    
}
?>