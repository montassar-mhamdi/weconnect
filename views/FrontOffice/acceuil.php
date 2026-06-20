<?php include 'layouts/header.php'; ?>

<main class="landing">
    <section class="landing-hero" id="accueil">
        <div class="hero-overlay"></div>
        <div class="container hero-grid">
            <div class="hero-content">
                <p class="eyebrow">Solidarité & Inclusion</p>
                <h1>Ensemble, construisons un monde de paix</h1>
                <p class="hero-subtitle">
                    WeConnect rapproche citoyens, associations et bénévoles pour créer
                    des projets concrets partout en Tunisie.
                </p>
                <div class="hero-buttons">
                    <a href="#how-it-works" class="btn btn-large btn-primary">
                        Découvrir la plateforme
                    </a>
                    <a href="index.php?action=register" class="btn btn-large btn-outline">
                        Rejoindre la communauté
                    </a>
                </div>
                <div class="hero-pills">
                    <a href="#mission">Notre mission</a>
                    <a href="index.php?action=projects">Projets</a>
                    <a href="#testimonials">Témoignages</a>
                </div>
            </div>

            <div class="hero-stats">
                <div class="stat-card">
                    <span class="stat-label">Citoyens actifs</span>
                    <strong class="stat-number"><?php echo isset($userStats['total_benevoles']) ? number_format($userStats['total_benevoles']) : '0'; ?>+</strong>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Associations partenaires</span>
                    <strong class="stat-number"><?php echo isset($userStats['total_associations']) ? number_format($userStats['total_associations']) : '0'; ?>+</strong>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Projets réalisés</span>
                    <strong class="stat-number"><?php echo isset($totalProjects) ? number_format($totalProjects) : '0'; ?>+</strong>
                </div>
            </div>
        </div>
    </section>

    <section id="mission" class="landing-section mission-section">
        <div class="container mission-grid">
            <div class="mission-text">
                <div class="section-eyebrow">Notre engagement</div>
                <h2>Un pont entre ceux qui ont besoin et ceux qui peuvent aider</h2>
                <p>
                    Dans un contexte social en mutation, WeConnect facilite la rencontre
                    entre les bonnes volontés et les besoins concrets des territoires.
                    La plateforme offre un espace simple pour proposer son aide, trouver
                    des bénévoles et partager les réussites.
                </p>
                <p>
                    Chaque membre bénéficie d’outils intuitifs pour piloter ses
                    initiatives et mesurer son impact, tout en restant aligné sur nos
                    valeurs communes.
                </p>

                <div class="mission-values">
                    <div class="value-item">
                        <i class="fas fa-hand-holding-heart"></i>
                        <div>
                            <h4>Solidarité</h4>
                            <p>Créer des liens d’entraide durables.</p>
                        </div>
                    </div>
                    <div class="value-item">
                        <i class="fas fa-peace"></i>
                        <div>
                            <h4>Paix</h4>
                            <p>Encourager le dialogue et la compréhension.</p>
                        </div>
                    </div>
                    <div class="value-item">
                        <i class="fas fa-users"></i>
                        <div>
                            <h4>Inclusion</h4>
                            <p>Donner une voix à chacun, sans distinction.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mission-visual">
                <div class="visual-pill">+32 projets ouverts</div>
                <div class="visual-card">
                    <h3>Impact 2025</h3>
                    <ul>
                        <li><i class="fas fa-check"></i> Programmes éducatifs</li>
                        <li><i class="fas fa-check"></i> Actions environnementales</li>
                        <li><i class="fas fa-check"></i> Soutien aux familles</li>
                    </ul>
                </div>
                <div class="visual-highlight">
                    <span>94%</span>
                    <p>des membres recommandent WeConnect</p>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="landing-section soft-bg">
        <div class="container">
            <div class="section-header">
                <p class="section-eyebrow">Trois profils, une communauté</p>
                <h2>Comment ça marche ?</h2>
                <p>Choisissez votre rôle et laissez-vous guider.</p>
            </div>

            <div class="roles-grid">
                <article class="role-card">
                    <div class="role-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3>Citoyens</h3>
                    <p>Proposez votre temps, vos talents et participez à des missions locales.</p>
                    <ul class="role-features">
                        <li><i class="fas fa-check"></i> Trouver un projet</li>
                        <li><i class="fas fa-check"></i> Rejoindre une équipe</li>
                        <li><i class="fas fa-check"></i> Suivre votre impact</li>
                    </ul>
                    <a href="index.php?action=register&type=citoyen" class="btn btn-secondary">
                        Devenir citoyen actif
                    </a>
                </article>

                <article class="role-card featured">
                    <div class="role-icon">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <h3>Associations</h3>
                    <p>Publiez vos besoins, recrutez des bénévoles et partagez vos résultats.</p>
                    <ul class="role-features">
                        <li><i class="fas fa-check"></i> Publier des missions</li>
                        <li><i class="fas fa-check"></i> Gérer vos bénévoles</li>
                        <li><i class="fas fa-check"></i> Obtenir de la visibilité</li>
                    </ul>
                    <a href="index.php?action=register&type=association" class="btn btn-primary">
                        Inscrire mon association
                    </a>
                </article>

                <article class="role-card">
                    <div class="role-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3>Administrateurs</h3>
                    <p>Veillez au bon fonctionnement de la plateforme et mesurez la performance.</p>
                    <ul class="role-features">
                        <li><i class="fas fa-check"></i> Valider les actions</li>
                        <li><i class="fas fa-check"></i> Gérer les utilisateurs</li>
                        <li><i class="fas fa-check"></i> Consolider les statistiques</li>
                    </ul>
                    <a href="index.php?action=login" class="btn btn-secondary">
                        Accéder à l’espace admin
                    </a>
                </article>
            </div>
        </div>
    </section>

    <style>
        /* Projects section with green theme */
        #projects .projects-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
        }
        
        #projects .project-card {
            background: white;
            border: 2px solid #E8F4E0;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        #projects .project-card:hover {
            box-shadow: 0 8px 20px rgba(147, 197, 114, 0.2);
            transform: translateY(-5px);
            border-color: #93C572;
        }
        
        #projects .project-image {
            height: 180px;
            background: linear-gradient(135deg, #E8F4E0, #D4EBCC);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        #projects .project-image.education {
            background: linear-gradient(135deg, #E8F4E0, #C7E6B8);
        }
        
        #projects .project-image.environment {
            background: linear-gradient(135deg, #D4EBCC, #BDE3AC);
        }
        
        #projects .project-image.health {
            background: linear-gradient(135deg, #E8F4E0, #D9EDD0);
        }
        
        #projects .project-image.solidarity {
            background: linear-gradient(135deg, #E8F4E0, #C7E6B8);
        }
        
        #projects .project-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 6px 14px;
            background: white;
            color: #7AB356;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 2px solid #93C572;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        #projects .project-badge i {
            color: #93C572;
        }
        
        #projects .project-content {
            padding: 25px;
        }
        
        #projects .project-content h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: #2c5f2d;
        }
        
        #projects .project-content > p {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        #projects .project-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: #7AB356;
        }
        
        #projects .project-meta i {
            color: #93C572;
            margin-right: 5px;
        }
        
        #projects .btn-small {
            padding: 10px 20px;
            background: linear-gradient(135deg, #93C572, #7AB356);
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        
        #projects .btn-small:hover {
            background: linear-gradient(135deg, #7AB356, #6BA047);
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(147, 197, 114, 0.3);
        }
        
        #projects .projects-cta {
            text-align: center;
            margin-top: 40px;
        }
        
        #projects .btn-outline {
            padding: 12px 30px;
            background: transparent;
            color: #7AB356;
            border: 2px solid #93C572;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        #projects .btn-outline:hover {
            background: #93C572;
            color: white;
            transform: scale(1.05);
        }
        
        @media (max-width: 1024px) {
            #projects .projects-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
        }
        
        @media (max-width: 768px) {
            #projects .projects-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
    </style>

    <section id="projects" class="landing-section">
        <div class="container">
            <div class="section-header">
                <p class="section-eyebrow">Actions en lumière</p>
                <h2>Projets en cours</h2>
                <p>Des initiatives concrètes qui changent des vies.</p>
            </div>

            <div class="projects-grid">
                <?php if (!empty($recentProjects)): ?>
                    <?php foreach ($recentProjects as $project): 
                        // Map category to CSS class and icon
                        $categoryClass = 'default';
                        $categoryIcon = 'fa-folder';
                        
                        switch(strtolower($project['categorie'] ?? '')) {
                            case 'education':
                            case 'éducation':
                                $categoryClass = 'education';
                                $categoryIcon = 'fa-graduation-cap';
                                break;
                            case 'environement':
                            case 'environnement':
                                $categoryClass = 'environment';
                                $categoryIcon = 'fa-leaf';
                                break;
                            case 'sante':
                            case 'santé':
                                $categoryClass = 'health';
                                $categoryIcon = 'fa-heartbeat';
                                break;
                            case 'solidarite':
                            case 'solidarité':
                            case 'social':
                                $categoryClass = 'solidarity';
                                $categoryIcon = 'fa-hands-helping';
                                break;
                        }
                        
                        // Get creator name
                        $creatorName = isset($project['first_name']) ? $project['first_name'] . ' ' . ($project['last_name'] ?? '') : 'Association';
                    ?>
                    <article class="project-card">
                        <div class="project-image <?php echo $categoryClass; ?>">
                            <span class="project-badge">
                                <i class="fas <?php echo $categoryIcon; ?>"></i>
                                <?php echo htmlspecialchars(strtoupper($project['categorie'] ?? 'PROJET')); ?>
                            </span>
                        </div>
                        <div class="project-content">
                            <h3><?php echo htmlspecialchars($project['titre']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($project['description'] ?? 'Aucune description', 0, 110)) . '...'; ?></p>
                            <div class="project-meta">
                                <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($creatorName); ?></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($project['localisation'] ?? 'Non spécifié'); ?></span>
                            </div>
                            <a href="index.php?action=project_details&id=<?php echo $project['id']; ?>" class="btn btn-small btn-primary">
                                Voir le projet <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                        <p>Aucun projet disponible pour le moment.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="projects-cta">
                <a href="index.php?action=projects" class="btn btn-outline">Voir tous les projets</a>
            </div>
        </div>
    </section>

    <section class="landing-section soft-bg causes-section">
        <div class="container">
            <div class="section-header">
                <p class="section-eyebrow">Nos combats</p>
                <h2>Des valeurs au cœur de notre action</h2>
            </div>

            <div class="causes-grid">
                <div class="cause-item">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Éducation pour tous</h3>
                    <p>Offrir des opportunités d’apprentissage à chaque enfant.</p>
                </div>
                <div class="cause-item">
                    <i class="fas fa-leaf"></i>
                    <h3>Protection de l’environnement</h3>
                    <p>Préserver nos ressources et sensibiliser les citoyens.</p>
                </div>
                <div class="cause-item">
                    <i class="fas fa-balance-scale"></i>
                    <h3>Justice sociale</h3>
                    <p>Combattre les inégalités et défendre les droits fondamentaux.</p>
                </div>
                <div class="cause-item">
                    <i class="fas fa-handshake"></i>
                    <h3>Dialogue interculturel</h3>
                    <p>Encourager la rencontre et le respect mutuel.</p>
                </div>
                <div class="cause-item">
                    <i class="fas fa-home"></i>
                    <h3>Lutte contre la pauvreté</h3>
                    <p>Accompagner les familles vers plus d’autonomie.</p>
                </div>
                <div class="cause-item">
                    <i class="fas fa-medkit"></i>
                    <h3>Accès aux soins</h3>
                    <p>Soutenir les initiatives de santé de proximité.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="testimonials" class="landing-section">
        <div class="container">
            <div class="section-header">
                <p class="section-eyebrow">Ils témoignent</p>
                <h2>Les voix de notre communauté</h2>
            </div>

            <div class="testimonials-grid">
                <article class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"WeConnect m’a permis de trouver la mission qui me correspond et de rencontrer une équipe formidable."</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">AB</div>
                        <div>
                            <h4>Amina B.</h4>
                            <span>Citoyenne bénévole</span>
                        </div>
                    </div>
                </article>

                <article class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"Notre association a doublé son nombre de bénévoles en quelques semaines grâce à la plateforme."</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">MK</div>
                        <div>
                            <h4>Mohamed K.</h4>
                            <span>Association Espoir</span>
                        </div>
                    </div>
                </article>

                <article class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"Une interface claire, un accompagnement réactif et un réseau très qualifié : WeConnect coche toutes les cases."</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">SM</div>
                        <div>
                            <h4>Sarah M.</h4>
                            <span>Coordinatrice ONG</span>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <p class="section-eyebrow">Passez à l’action</p>
                <h2>Prêt à faire la différence ?</h2>
                <p>Créez votre compte en quelques minutes ou connectez-vous pour retrouver vos projets.</p>
                <div class="cta-buttons">
                    <a href="index.php?action=register" class="btn btn-large btn-primary">Créer mon compte</a>
                    <a href="index.php?action=login" class="btn btn-large btn-outline">Se connecter</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'layouts/footer.php'; ?>

