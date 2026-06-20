<!-- Footer -->
<style>
/* -----------------------------------
   FOOTER
----------------------------------- */
.footer {
    background: #1a1a1a;
    color: #e0e0e0;
    padding: 60px 0 30px;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.footer-content {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 40px;
    margin-bottom: 40px;
}

.footer-section {
    display: flex;
    flex-direction: column;
}

.footer-logo .logo {
    font-size: 28px;
    font-weight: 700;
    color: #a8d08d;
    margin-bottom: 15px;
    display: block;
}

.footer-logo .logo span {
    color: #c8e6a8;
}

.footer-section p {
    color: #b0b0b0;
    margin-bottom: 20px;
    line-height: 1.6;
}

.footer-section h4 {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 20px;
    color: #ffffff;
}

.footer-section ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-section ul li {
    margin-bottom: 12px;
}

.footer-section ul li a {
    color: #b0b0b0;
    text-decoration: none;
    transition: color 0.3s ease;
}

.footer-section ul li a:hover {
    color: #c8e6a8;
}

.footer-contact-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    color: #b0b0b0;
    margin-bottom: 12px;
}

.footer-contact-item i {
    margin-top: 3px;
    color: #a8d08d;
}

.social-links {
    display: flex;
    gap: 15px;
    margin-top: 10px;
}

.social-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    color: #ffffff;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 1.2em;
}

.social-link:hover {
    background: #a8d08d;
    color: #1a1a1a;
    transform: translateY(-3px);
}

.footer-bottom {
    border-top: 1px solid #333333;
    padding-top: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #b0b0b0;
}

.footer-links {
    display: flex;
    gap: 20px;
}

.footer-links a {
    color: #b0b0b0;
    text-decoration: none;
    transition: color 0.3s ease;
}

.footer-links a:hover {
    color: #c8e6a8;
}

/* -----------------------------------
   RESPONSIVE
----------------------------------- */
@media (max-width: 1024px) {
    .footer-content {
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }
}

@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
    }
    
    .footer-bottom {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .footer-links {
        flex-direction: column;
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .footer {
        padding: 40px 0 20px;
    }
    
    .footer-content {
        gap: 30px;
    }
}
</style>

<footer class="footer" id="contact">
    <div class="footer-container">
        <div class="footer-content">
            <!-- Section Logo et Description -->
            <div class="footer-section">
                <div class="footer-logo">
                    <span class="logo">We<span>Connect</span></span>
                </div>
                <p>Plateforme de volontariat qui connecte les passionnés avec des projets qui changent le monde.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com" target="_blank" class="social-link" aria-label="Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://www.instagram.com" target="_blank" class="social-link" aria-label="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="https://www.tiktok.com" target="_blank" class="social-link" aria-label="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                </div>
            </div>

            <!-- Section Navigation -->
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="#hero-section">Accueil</a></li>
                    <li><a href="#categories-section">À propos</a></li>
                    <li><a href="#projects">Projets</a></li>
                    <li><a href="#categories">Catégories</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>

            <!-- Section Catégories -->
            <div class="footer-section">
                <h4>Catégories</h4>
                <ul>
                    <?php if (isset($categories) && is_array($categories) && !empty($categories)): ?>
                        <?php foreach ($categories as $categoryName => $categoryData): ?>
                            <li><a href="<?php echo htmlspecialchars($categoryData['url'] ?? '#'); ?>"><?php echo htmlspecialchars($categoryName); ?></a></li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li><a href="#">Environnement</a></li>
                        <li><a href="#">Éducation</a></li>
                        <li><a href="#">Santé</a></li>
                        <li><a href="#">Social</a></li>
                        <li><a href="#">Culture</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Section Contact -->
            <div class="footer-section">
                <h4>Contact</h4>
                <div class="footer-contact-item">
                    <i class="fas fa-envelope"></i>
                    <span>contact@weconnect.tn</span>
                </div>
                <div class="footer-contact-item">
                    <i class="fas fa-phone"></i>
                    <span>+216 12 345 678</span>
                </div>
                <div class="footer-contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Tunis, Tunisia</span>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <p>© 2025 WeConnect. Tous droits réservés.</p>
            <div class="footer-links">
                <a href="#">Politique de confidentialité</a>
                <a href="#">Conditions d'utilisation</a>
            </div>
        </div>
    </div>
</footer>

<!-- AI Chatbot (Global WeConnect Assistant) -->
<script src="assets/js/chatbot.js"></script>