<?php
require_once __DIR__ . '/../config/database.php';

class BlogModel {
    private $db;
    private $table_blogs = 'blogs';
    private $table_comments = 'commentaires';
    private $table_categories = 'categories';

    public function __construct() {
        $this->db = Config::getConnexion();
    }

    // ==================== FRONT OFFICE METHODS ====================

    public function getArticlesWithFilters($category_id = null, $search = '', $limit = 6, $offset = 0) {
        $query = "SELECT b.*, c.nom_categorie 
                  FROM " . $this->table_blogs . " b
                  LEFT JOIN " . $this->table_categories . " c ON b.categorie_blog = c.id_categorie
                  WHERE b.est_publie_blog = 1";
        
        $params = [];

        if ($category_id) {
            $query .= " AND b.categorie_blog = :cat";
            $params[':cat'] = $category_id;
        }

        if ($search !== '') {
            $query .= " AND (b.titre_blog LIKE :search OR b.contenu_blog LIKE :search)";
            $params[':search'] = "%" . $search . "%";
        }

        $query .= " ORDER BY b.date_creation_blog DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countArticlesWithFilters($category_id = null, $search = '') {
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_blogs . " b
                  WHERE b.est_publie_blog = 1";
        
        $params = [];

        if ($category_id) {
            $query .= " AND b.categorie_blog = :cat";
            $params[':cat'] = $category_id;
        }

        if ($search !== '') {
            $query .= " AND (b.titre_blog LIKE :search OR b.contenu_blog LIKE :search)";
            $params[':search'] = "%" . $search . "%";
        }

        $stmt = $this->db->prepare($query);
        
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }

        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    public function getAllCategories() {
        $query = "SELECT * FROM " . $this->table_categories . " ORDER BY nom_categorie";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryName($id) {
        $query = "SELECT nom_categorie FROM " . $this->table_categories . " WHERE id_categorie = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn();
    }

    public function getRecentArticles($limit = 3) {
        return $this->getArticlesWithFilters(null, '', $limit, 0);
    }

    public function getArticleById($id) {
        $query = "SELECT b.*, c.nom_categorie 
                  FROM " . $this->table_blogs . " b
                  LEFT JOIN " . $this->table_categories . " c ON b.categorie_blog = c.id_categorie
                  WHERE b.id_blog = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Stats methods (optimized to fetch for a list of IDs if needed, or individually)
    public function getArticleStats($article_ids) {
        if (empty($article_ids)) return [];
        
        $placeholders = implode(',', array_fill(0, count($article_ids), '?'));
        $stats = [];

        // Comments
        $sql = "SELECT id_blog, COUNT(*) as count FROM " . $this->table_comments . " 
                WHERE est_approuve = 1 AND id_blog IN ($placeholders) GROUP BY id_blog";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($article_ids);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['id_blog']]['comments'] = $row['count'];
        }

        // Likes
        $sql = "SELECT id_blog, COUNT(*) as count FROM blog_likes 
                WHERE id_blog IN ($placeholders) GROUP BY id_blog";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($article_ids);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['id_blog']]['likes'] = $row['count'];
        }

        // User Likes (if logged in)
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
            $sql = "SELECT id_blog FROM blog_likes WHERE ip_user = ? AND id_blog IN ($placeholders)";
            $params = array_merge([$ip], $article_ids);
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $stats[$row['id_blog']]['liked_by_user'] = true;
            }
        }

        // Dons
        $sql = "SELECT id_blog, COUNT(*) as count, SUM(montant_don) as total 
                FROM dons WHERE (etat_don = 'valide' OR etat_don IS NULL) AND id_blog IN ($placeholders) GROUP BY id_blog";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($article_ids);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stats[$row['id_blog']]['clean_don_count'] = $row['count'];
            $stats[$row['id_blog']]['clean_don_total'] = $row['total'];
        }

        return $stats;
    }

    // ==================== BACK OFFICE METHODS ====================

    public function getAllArticlesAdmin() {
        $query = "SELECT b.*, c.nom_categorie 
                  FROM " . $this->table_blogs . " b
                  LEFT JOIN " . $this->table_categories . " c ON b.categorie_blog = c.id_categorie
                  ORDER BY b.date_creation_blog DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createArticle($titre, $contenu, $categorie_id, $image, $est_publie = 1) {
        // ID par défaut (Admin) si session vide. A adapter selon votre gestion de session.
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1; 
        
        // Note: 'modifie_par_blog' est requis par votre base de données (Foreign Key)
        $query = "INSERT INTO " . $this->table_blogs . " 
                  (titre_blog, contenu_blog, categorie_blog, image_blog, est_publie_blog, date_creation_blog, modifie_par_blog) 
                  VALUES (:titre, :contenu, :cat, :img, :publie, NOW(), :user)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':titre', $titre);
        $stmt->bindParam(':contenu', $contenu);
        $stmt->bindParam(':cat', $categorie_id);
        $stmt->bindParam(':img', $image);
        $stmt->bindParam(':publie', $est_publie);
        $stmt->bindParam(':user', $user_id);
        
        return $stmt->execute();
    }

    public function updateArticle($id, $titre, $contenu, $categorie_id, $image, $est_publie) {
        $query = "UPDATE " . $this->table_blogs . " 
                  SET titre_blog = :titre, 
                      contenu_blog = :contenu, 
                      categorie_blog = :cat, 
                      est_publie_blog = :publie";
        
        if ($image) {
            $query .= ", image_blog = :img";
        }
        
        $query .= " WHERE id_blog = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':titre', $titre);
        $stmt->bindParam(':contenu', $contenu);
        $stmt->bindParam(':cat', $categorie_id);
        $stmt->bindParam(':publie', $est_publie);
        $stmt->bindParam(':id', $id);
        
        if ($image) {
            $stmt->bindParam(':img', $image);
        }
        
        return $stmt->execute();
    }

    public function deleteArticle($id) {
        // Supprimer d'abord les dépendances si nécessaire (ou laisser les FK cascade)
        // Ici on suppose cascade ou suppression simple
        $query = "DELETE FROM " . $this->table_blogs . " WHERE id_blog = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    public function countAll() {
        $query = "SELECT COUNT(*) FROM " . $this->table_blogs;
        return $this->db->query($query)->fetchColumn();
    }

    public function getArticles($limit = 10) {
        $query = "SELECT * FROM " . $this->table_blogs . " 
                  WHERE est_publie_blog = 1 
                  ORDER BY date_creation_blog DESC 
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // public function getArticleById($id) {
    //     $query = "SELECT * FROM " . $this->table_blogs . " WHERE id_blog = :id";
    //     $stmt = $this->db->prepare($query);
    //     $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    //     $stmt->execute();
        
    //     return $stmt->fetch(PDO::FETCH_ASSOC);
    // }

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
}
?>