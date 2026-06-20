<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WeConnect - Connecting Communities</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="assets/js/validation.js" defer></script>
    <style>
        /* MODIFICATION UNIQUEMENT POUR LA NAVBAR */
        .container {
            max-width: 1400px !important;
        }

        .navbar-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 20px;
            gap: 15px;
            flex-wrap: nowrap !important;
        }

        .navbar-left {
            flex-shrink: 0;
            min-width: 120px;
            max-width: 180px;
        }

        .nav-brand {
            font-size: 1.3rem !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            justify-content: center;
            flex-wrap: nowrap !important;
            overflow-x: auto;
            padding: 0 10px;
            max-width: 60%;
        }

        .nav-menu::-webkit-scrollbar {
            height: 4px;
        }

        .nav-menu::-webkit-scrollbar-thumb {
            background: var(--pistachio-light);
            border-radius: 10px;
        }

        .nav-menu .nav-link {
            padding: 8px 15px;
            border-radius: 12px;
            color: var(--gray-dark);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            flex-shrink: 0;
        }

        /* Cacher les icônes */
        .nav-menu .nav-link i {
            display: none;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap !important;
            flex-shrink: 0;
            min-width: 200px;
            max-width: 300px;
            justify-content: flex-end;
        }

        .nav-actions .nav-link i {
            display: none;
        }

        .nav-user {
            font-size: 0.8rem;
            margin-right: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px;
        }

        @media (max-width: 1024px) {
            .nav-menu {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: var(--white);
                flex-direction: column;
                align-items: stretch;
                padding: 20px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease, padding 0.3s ease;
                z-index: 800;
            }
            
            .nav-menu.active {
                max-height: 500px;
                padding: 20px;
            }

            .nav-menu .nav-link i {
                display: inline-block;
            }
        }
    </style>
    <script>
        // Mobile menu toggle + admin dropdown
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuToggle = document.getElementById('mobileMenuToggle');
            const navMenu = document.getElementById('navMenu');
            const navUserToggle = document.getElementById('navUserToggle');
            const navUserMenu = document.getElementById('navUserMenu');
            
            if (mobileMenuToggle && navMenu) {
                mobileMenuToggle.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                });
            }

            if (navUserToggle && navUserMenu) {
                navUserToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    navUserMenu.classList.toggle('open');
                });
            }

            // Close menus when clicking outside
            document.addEventListener('click', function(event) {
                if (navMenu && mobileMenuToggle && !navMenu.contains(event.target) && !mobileMenuToggle.contains(event.target)) {
                    navMenu.classList.remove('active');
                }
                if (navUserMenu && navUserToggle && !navUserMenu.contains(event.target) && !navUserToggle.contains(event.target)) {
                    navUserMenu.classList.remove('open');
                }
            });
        });
    </script>
</head>
<body>
<nav class="navbar">
    <div class="container navbar-content">
        <div class="navbar-left">
            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
            <a href="index.php" class="nav-brand">We<span>Connect</span></a>
        </div>

        <div class="nav-menu" id="navMenu">
            <a href="index.php?action=projects" class="nav-link nav-card">
                <i class="fas fa-project-diagram"></i>
                <span>Projets</span>
            </a>
            <a href="index.php?action=fil_actualite" class="nav-link nav-card">
                <i class="fas fa-comments"></i>
                <span>Forum</span>
            </a>
            <a href="index.php?action=propositions" class="nav-link nav-card">
                <i class="fas fa-lightbulb"></i>
                <span>Propositions</span>
            </a>
            <a href="index.php?action=blog" class="nav-link nav-card">
                <i class="fas fa-blog"></i>
                <span>Blog</span>
            </a>
            <a href="index.php?action=quiz_liste" class="nav-link nav-card">
                <i class="fas fa-question-circle"></i>
                <span>Quiz</span>
            </a>
            <a href="index.php?action=liste_cours" class="nav-link nav-card">
                <i class="fas fa-graduation-cap"></i>
                <span>Cours</span>
            </a>
        </div>

        <div class="nav-actions">
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="nav-user-dropdown">
                    <button class="nav-user-toggle" id="navUserToggle" type="button">
                        <span class="nav-user">
                            Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                        </span>
                        <i class="fas fa-caret-down"></i>
                    </button>
                    <div class="nav-user-menu" id="navUserMenu">
                        <a href="index.php?action=profile">
                            <i class="fas fa-user"></i> Profil
                        </a>
                        <?php if(isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin'): ?>
                            <a href="index.php?action=admin_dashboard">
                                <i class="fas fa-shield-alt"></i> Admin Center
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="index.php?action=logout" class="btn btn-secondary btn-sm">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            <?php else: ?>
                <a href="index.php?action=login" class="nav-link nav-card-login">
                    <span>Login</span>
                </a>
                <a href="index.php?action=register" class="btn btn-primary btn-sm">
                    <i class="fas fa-user-plus"></i>
                    <span>Create Account</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>