<?php
// views/FrontOffice/blog_details.php
include 'views/FrontOffice/layouts/header.php';
?>

<style>
/* Blog Detail Styles */
.blog-detail-container {
    background: #fff;
    padding: 40px 0 80px;
}

.blog-breadcrumb {
    background: transparent;
    padding: 20px 0;
    margin: 0;
}

.blog-breadcrumb a {
    color: var(--pistachio-dark);
    text-decoration: none;
    font-weight: 500;
}

.blog-breadcrumb a:hover {
    text-decoration: underline;
}

.blog-breadcrumb-item + .blog-breadcrumb-item::before {
    content: "›";
    padding: 0 10px;
    color: #999;
}

.blog-detail-header {
    text-align: center;
    max-width: 900px;
    margin: 0 auto 40px;
}

.blog-category-badge {
    display: inline-block;
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.blog-detail-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 20px;
    line-height: 1.3;
}

.blog-meta {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 25px;
    color: #666;
    font-size: 0.95rem;
}

.blog-meta i {
    color: var(--pistachio);
    margin-right: 8px;
}

.blog-featured-image {
    max-width: 1000px;
    margin: 0 auto 50px;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
}

.blog-featured-image img {
    width: 100%;
    height: auto;
    display: block;
}

.blog-content-wrapper {
    max-width: 800px;
    margin: 0 auto;
}

.blog-content {
    font-size: 1.1rem;
    line-height: 1.9;
    color: #333;
    margin-bottom: 50px;
}

.blog-content p {
    margin-bottom: 1.5rem;
}

.blog-share-section {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 30px;
    margin-bottom: 40px;
}

.blog-share-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.blog-share-title i {
    color: var(--pistachio);
}

.blog-share-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.blog-share-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.blog-share-btn.facebook {
    background: #1877f2;
    color: white;
}

.blog-share-btn.twitter {
    background: #1da1f2;
    color: white;
}

.blog-share-btn.linkedin {
    background: #0a66c2;
    color: white;
}

.blog-share-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.blog-back-button {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 30px;
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    color: white;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.blog-back-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 30px rgba(147, 197, 114, 0.3);
    color: white;
}

.blog-sidebar {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 30px;
}

.sidebar-section {
    margin-bottom: 30px;
}

.sidebar-section:last-child {
    margin-bottom: 0;
}

.sidebar-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: #333;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.sidebar-title i {
    color: var(--pistachio);
}

.recent-article {
    display: flex;
    gap: 15px;
    padding: 15px;
    background: white;
    border-radius: 10px;
    margin-bottom: 15px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.recent-article:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.recent-article-image {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    object-fit: cover;
    flex-shrink: 0;
}

.recent-article-content h6 {
    font-size: 0.95rem;
    font-weight: 600;
    color: #333;
    margin: 0 0 8px;
}

.recent-article-date {
    font-size: 0.85rem;
    color: #666;
    display: flex;
    align-items: center;
    gap: 5px;
}

.category-link {
    display: block;
    padding: 12px 15px;
    background: white;
    border-radius: 8px;
    margin-bottom: 8px;
    text-decoration: none;
    color: #333;
    font-weight: 500;
    transition: all 0.3s ease;
}

.category-link:hover {
    background: var(--pistachio);
    color: white;
    transform: translateX(5px);
}

.category-link i {
    margin-right: 8px;
    color: var(--pistachio);
    font-size: 0.85rem;
}

.category-link:hover i {
    color: white;
}

@media (max-width: 768px) {
    .blog-detail-title {
        font-size: 1.8rem;
    }
    
    .blog-meta {
        flex-direction: column;
        gap: 10px;
    }
    
    .blog-share-buttons {
        flex-direction: column;
    }
    
    .blog-share-btn {
        justify-content: center;
    }
}
</style>

<div class="blog-detail-container">
    <div class="container">
        <!-- Breadcrumb -->
        <nav class="blog-breadcrumb">
            <ol style="list-style: none; padding: 0; margin: 0; display: flex;">
                <li class="blog-breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="blog-breadcrumb-item"><a href="index.php?action=blog">Blog</a></li>
                <li class="blog-breadcrumb-item" style="color: #666;"><?= htmlspecialchars(substr($article['titre_blog'], 0, 30)) ?>...</li>
            </ol>
        </nav>

        <!-- Article Header -->
        <div class="blog-detail-header">
            <span class="blog-category-badge">
                <?= htmlspecialchars($article['nom_categorie'] ?? 'Actualité') ?>
            </span>
            
            <h1 class="blog-detail-title"><?= htmlspecialchars($article['titre_blog']) ?></h1>
            
            <div class="blog-meta">
                <span><i class="far fa-calendar-alt"></i><?= date('d F Y', strtotime($article['date_creation_blog'])) ?></span>
                <span><i class="far fa-clock"></i>5 min de lecture</span>
            </div>
        </div>

        <!-- Featured Image -->
        <?php if (!empty($article['image_blog'])): ?>
        <div class="blog-featured-image">
            <?php 
            if (strpos($article['image_blog'], 'uploads/') === 0) {
                $imgSrc = htmlspecialchars($article['image_blog']);
            } else {
                $imgSrc = 'assets/img/blog/' . htmlspecialchars(basename($article['image_blog']));
            }
            ?>
            <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($article['titre_blog']) ?>">
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <!-- Article Content -->
                <div class="blog-content-wrapper">
                    <div class="blog-content">
                        <?= nl2br(htmlspecialchars($article['contenu_blog'])) ?>
                    </div>

                    <!-- Share Section -->
                    <div class="blog-share-section">
                        <h5 class="blog-share-title">
                            <i class="fas fa-share-alt"></i>
                            Partager cet article
                        </h5>
                        <div class="blog-share-buttons">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" 
                               target="_blank" 
                               class="blog-share-btn facebook">
                                <i class="fab fa-facebook-f"></i> Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?= urlencode($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>&text=<?= urlencode($article['titre_blog']) ?>" 
                               target="_blank" 
                               class="blog-share-btn twitter">
                                <i class="fab fa-twitter"></i> Twitter
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" 
                               target="_blank" 
                               class="blog-share-btn linkedin">
                                <i class="fab fa-linkedin-in"></i> LinkedIn
                            </a>
                        </div>
                    </div>

                    <!-- Back Button -->
                    <div style="text-align: center;">
                        <a href="index.php?action=blog" class="blog-back-button">
                            <i class="fas fa-arrow-left"></i>
                            Retour au blog
                        </a>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="blog-sidebar">
                    <!-- Recent Articles -->
                    <div class="sidebar-section">
                        <h5 class="sidebar-title">
                            <i class="fas fa-newspaper"></i>
                            Articles récents
                        </h5>
                        <?php foreach($recent_articles as $recent): ?>
                        <a href="index.php?action=blog_detail&id=<?= $recent['id_blog'] ?>" class="recent-article">
                            <?php 
                            if (!empty($recent['image_blog'])) {
                                if (strpos($recent['image_blog'], 'uploads/') === 0) {
                                    $recentImg = htmlspecialchars($recent['image_blog']);
                                } else {
                                    $recentImg = 'assets/img/blog/' . htmlspecialchars(basename($recent['image_blog']));
                                }
                            } else {
                                $recentImg = 'https://placehold.co/80x80?text=IMG';
                            }
                            ?>
                            <img src="<?= $recentImg ?>" alt="<?= htmlspecialchars($recent['titre_blog']) ?>" class="recent-article-image">
                            <div class="recent-article-content">
                                <h6><?= htmlspecialchars(substr($recent['titre_blog'], 0, 50)) ?><?= strlen($recent['titre_blog']) > 50 ? '...' : '' ?></h6>
                                <div class="recent-article-date">
                                    <i class="far fa-calendar-alt"></i>
                                    <?= date('d/m/Y', strtotime($recent['date_creation_blog'])) ?>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Categories -->
                    <div class="sidebar-section">
                        <h5 class="sidebar-title">
                            <i class="fas fa-folder"></i>
                            Catégories
                        </h5>
                        <?php foreach($categories as $cat): ?>
                        <a href="index.php?action=blog&categorie=<?= $cat['id_categorie'] ?>" class="category-link">
                            <i class="fas fa-chevron-right"></i>
                            <?= htmlspecialchars($cat['nom_categorie']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/FrontOffice/layouts/footer.php'; ?>
</body>
</html>
