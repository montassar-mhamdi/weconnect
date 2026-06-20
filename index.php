<?php
session_start();
require_once 'controllers/ProjectController.php';


$action = isset($_GET['action']) ? $_GET['action'] : 'acceuil';

switch($action) {
    case 'acceuil':
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->acceuil();
        break;

    case 'register':
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->register();
        break;

    case 'login':
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->login();
        break;
        
    case 'verify_2fa':
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->verify2FA();
        break;

    case 'logout':
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;

    case 'admin_dashboard':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->dashboard();
        break;
   case 'admin_delete_project':
    include 'views/BackOffice/deleteprojet.php';
    break;

case 'admin_update_project':
    $projectController = new ProjectController(); 
    
    $id_projet = isset($_GET['id']) ? $_GET['id'] : null;
    
    if (!$id_projet) {
        $_SESSION['error'] = "ID du projet non spécifié";
        header("Location: index.php?action=admin_projects");
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_projet'])) {
        $titre = $_POST['titre'] ?? '';
        $association = $_POST['association'] ?? '';
        $localisation = $_POST['localisation'] ?? $_POST['lieu'] ?? '';
        $date_debut = $_POST['date_debut'] ?? '';
        $date_fin = $_POST['date_fin'] ?? '';
        $statut = $_POST['statut'] ?? $_POST['disponibilite'] ?? '';
        $description = $_POST['description'] ?? '';
        $categorie = $_POST['categorie'] ?? '';
        $created_by = $_POST['created_by'] ?? '';
        
        $result = $projectController->updateProject(
            $id_projet, $titre, $association, $localisation, $date_debut, $date_fin,
            $statut, $description, $categorie, $created_by
        );
        
        if ($result === true) {
            $_SESSION['success'] = "Projet modifié avec succès!";
            header("Location: index.php?action=admin_projects");
            exit;
        } else {
            $_SESSION['error'] = $result;
        }
    }
    
    $projet = $projectController->getProjectById($id_projet);
    $associations = $projectController->getAssociations();
    $users = $projectController->getUsers();
    
    if (!$projet) {
        $_SESSION['error'] = "Projet non trouvé!";
        header("Location: index.php?action=admin_projects");
        exit;
    }
    
    include 'views/BackOffice/updateprojet.php';
    break;
        

    case 'admin_projects':
        // Gestion de l'ajout de projet via le modal
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter_projet'])) {
            $projectController = new ProjectController();
            
            $titre = trim($_POST['titre'] ?? '');
            // association field in form maps to createur_id in DB
            $createur_id = $_POST['association'] ?? null; 
            $localisation = trim($_POST['localisation'] ?? '');
            $date_debut = $_POST['date_debut'] ?? '';
            $date_fin = $_POST['date_fin'] ?? '';
            $statut = $_POST['statut'] ?? '';
            $description = trim($_POST['description'] ?? '');
            $categorie = $_POST['categorie'] ?? '';
            $created_by = $_POST['created_by'] ?? '';
            
            // Validation simple
            if ($titre && $createur_id && $localisation && $date_debut && $statut && $description && $categorie) {
                // Nouvelle signature: $titre, $createur_id, $localisation, $date_debut, $date_fin, $statut, $description, $categorie
                $result = $projectController->addProject(
                    $titre, $createur_id, $localisation, $date_debut, $date_fin, 
                    $statut, $description, $categorie
                );
                
                if ($result === true) {
                    // Gestion des tâches si présentes
                    $lastProjectId = $projectController->getLastInsertId();
                    if ($lastProjectId && isset($_POST['taches']) && is_array($_POST['taches'])) {
                        foreach ($_POST['taches'] as $tache) {
                            if (!empty($tache['nom'])) {
                                $projectController->addTache(
                                    $tache['nom'],
                                    $tache['description'] ?? '',
                                    'en_attente',
                                    $lastProjectId,
                                    $tache['assignee'] ?? null,
                                    $created_by
                                );
                            }
                        }
                    }
                    
                    // Send email notifications to all users
                    require_once 'services/MailService.php';
                    $lastProjectId = $projectController->getLastInsertId();
                    $project = $projectController->getProjectById($lastProjectId);
                    $allUsers = $projectController->getAllUsersForNotification();
                    
                    foreach ($allUsers as $user) {
                        // Send email, but don't block if it fails
                        try {
                            MailService::sendNewProjectNotification(
                                $user['email'],
                                $user['first_name'],
                                $titre,
                                substr($description, 0, 200),
                                ($project['first_name'] ?? '') . ' ' . ($project['last_name'] ?? '')
                            );
                        } catch (Exception $e) {
                            error_log("Failed to send email to " . $user['email'] . ": " . $e->getMessage());
                        }
                    }
                    
                    $_SESSION['success'] = "Projet ajouté avec succès et notifications envoyées!";
                    header("Location: index.php?action=admin_projects");
                    exit;
                } else {
                    $message = "Erreur: " . $result;
                    $message_type = "error";
                }
            } else {
                $message = "Tous les champs obligatoires doivent être remplis.";
                $message_type = "error";
            }
        }

        // Suppression via paramètre GET
        if (isset($_GET['supprimer'])) {
            $projectController = new ProjectController();
            $id = $_GET['supprimer'];
            if($projectController->deleteProject($id)) {
                $_SESSION['success'] = "Projet supprimé avec succès!";
                header("Location: index.php?action=admin_projects");
                exit;
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression.";
                header("Location: index.php?action=admin_projects");
                exit;
            }
        }

        // Fetch required data from controller
        $projectController = new ProjectController();
        $projects = $projectController->getAllProjects();
        $associationsList = $projectController->getAssociations();
        $usersList = $projectController->getUsers();
        
        $dashboardData = [
            'total_projects' => count($projects),
            'available_projects' => $projectController->getAvailableProjectsCount(),
            'total_participants' => 0
        ];
       
        // $message et $message_type déjà définis plus haut ou initialisés ici
        if (!isset($message)) $message = "";
        if (!isset($message_type)) $message_type = "";
        
        $projetsCrees = count($projects);
        $projetsDisponibles = $projectController->getAvailableProjectsCount();
        $participationTotale = 0;
        $projetsSupprimes = 0;
        
        include 'views/BackOffice/listerprojet.php';
        break;

    case 'projects':
        include 'views/FrontOffice/projects.php';
        break;
    case 'blog':
        require_once 'controllers/BlogController.php';
        $controller = new BlogController();
        $controller->index();
        break;
    
    case 'blog_detail':
        require_once 'controllers/BlogController.php';
        $controller = new BlogController();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $controller->show($id);
        break;
    
    // Admin Blog Management
    case 'admin_gestion_blogs':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->index();
        break;
    
    case 'admin_create_blog':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->create();
        break;
    
    case 'admin_store_blog':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->store();
        break;
    
    case 'admin_edit_blog':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->edit();
        break;
    
    case 'admin_update_blog':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->update();
        break;
    
    case 'admin_delete_blog':
        require_once 'controllers/AdminBlogController.php';
        $controller = new AdminBlogController();
        $controller->delete();
        break;
    
    case 'categorie':
        include 'views/FrontOffice/categorie.php';
        break;
    
    case 'project_details':
        include 'views/FrontOffice/project_details.php';
        break;
    
    case 'participate_project':
        // User participates in a project
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['error'] = "Vous devez être connecté pour participer à un projet.";
            header("Location: index.php?action=login");
            exit;
        }
        
        $projectId = $_POST['project_id'] ?? null;
        if (!$projectId) {
            $_SESSION['error'] = "Projet invalide.";
            header("Location: index.php?action=projects");
            exit;
        }
        
        require_once 'models/projectmodel.php';
        $projectModel = new Project();
        
        // Check if already participating
        if ($projectModel->isUserParticipating($projectId, $_SESSION['user_id'])) {
            $_SESSION['error'] = "Vous participez déjà à ce projet.";
        } else {
            $message = $_POST['message'] ?? null;
            if ($projectModel->participate($projectId, $_SESSION['user_id'], $message)) {
                // Send welcome email
                require_once 'services/MailService.php';
                $project = $projectModel->getProjectById($projectId);
                $creatorName = ($project['first_name'] ?? '') . ' ' . ($project['last_name'] ?? '');
                
                MailService::sendParticipationWelcomeEmail(
                    $_SESSION['user_email'],
                    $_SESSION['user_name'],
                    $project['titre'],
                    substr($project['description'] ?? '', 0, 200),
                    $creatorName
                );
                
                $_SESSION['success'] = "Vous participez maintenant à ce projet!";
            } else {
                $_SESSION['error'] = "Erreur lors de la participation.";
            }
        }
        
        header("Location: index.php?action=project_details&id=" . $projectId);
        exit;
    
    case 'leave_project':
        // User leaves a project
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['error'] = "Vous devez être connecté.";
            header("Location: index.php?action=login");
            exit;
        }
        
        $projectId = $_POST['project_id'] ?? null;
        if (!$projectId) {
            $_SESSION['error'] = "Projet invalide.";
            header("Location: index.php?action=projects");
            exit;
        }
        
        require_once 'models/projectmodel.php';
        $projectModel = new Project();
        
        if ($projectModel->leaveProject($projectId, $_SESSION['user_id'])) {
            $_SESSION['success'] = "Vous ne participez plus à ce projet.";
        } else {
            $_SESSION['error'] = "Erreur lors du retrait.";
        }
        
        header("Location: index.php?action=project_details&id=" . $projectId);
        exit;
  
        
    case 'admin_users':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->users();
        break;

    case 'block_user':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->blockUser();
        break;

    case 'unblock_user':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->unblockUser();
        break;

    case 'delete_user':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->deleteUser();
        break;

    case 'manage_user_profile':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->manageUserProfile();
        break;

    case 'profile':
        require_once 'controllers/UserController.php';
        $controller = new UserController();
        $controller->profile();
        break;

    case 'view_user_profile':
        require_once 'controllers/UserController.php';
        $controller = new UserController();
        $controller->viewUserProfile();
        break;

    case 'edit_profile':
        require_once 'controllers/UserController.php';
        $controller = new UserController();
        $controller->editProfile();
        break;

    case 'change_password':
        require_once 'controllers/UserController.php';
        $controller = new UserController();
        $controller->changePassword();
        break;

    case 'change_user_role':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->changeUserRole();
        break;

    /* =======================================================
     * Forum (FrontOffice)
     * ======================================================= */
    case 'fil_actualite':
        require_once 'controllers/PublicationController.php';
        $controller = new PublicationController();
        $controller->filActualite();
        break;

    case 'create_post':
        require_once 'controllers/PublicationController.php';
        $controller = new PublicationController();
        $controller->create();
        break;

    case 'delete_post':
        require_once 'controllers/PublicationController.php';
        $controller = new PublicationController();
        $controller->delete();
        break;

    case 'profil_forum':
        require_once 'controllers/PublicationController.php';
        $controller = new PublicationController();
        $controller->profilForum();
        break;

    case 'create_comment':
        require_once 'controllers/CommentaireController.php';
        $controller = new CommentaireController();
        $controller->create();
        break;

    case 'get_comments':
        require_once 'controllers/CommentaireController.php';
        $controller = new CommentaireController();
        $controller->getComments();
        break;

    case 'delete_comment':
        require_once 'controllers/CommentaireController.php';
        $controller = new CommentaireController();
        $controller->delete();
        break;

    case 'update_comment':
        require_once 'controllers/CommentaireController.php';
        $controller = new CommentaireController();
        $controller->update();
        break;

    case 'toggle_like':
        require_once 'controllers/LikeController.php';
        $controller = new LikeController();
        $controller->toggle();
        break;

    case 'toggle_retweet':
        require_once 'controllers/RetweetController.php';
        $controller = new RetweetController();
        $controller->toggle();
        break;

    case 'toggle_follow':
        require_once 'controllers/FollowController.php';
        $controller = new FollowController();
        $controller->toggle();
        break;

    /* =======================================================
     * Forum (BackOffice)
     * ======================================================= */
    case 'gestion_publications':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->gestionPublications();
        break;

    case 'gestion_utilisateurs_activite':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->gestionUtilisateursActivite();
        break;

    /* =======================================================
     * Blog (BackOffice)
     * ======================================================= */
    case 'admin_gestion_blogs':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->gestionBlogs();
        break;

    case 'admin_create_blog':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->createBlogAdmin();
        break;

    case 'admin_edit_blog':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->editBlogAdmin();
        break;

    case 'admin_update_blog':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->updateBlogAdmin();
        break;

    case 'admin_delete_blog':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->deleteBlogAdmin();
        break;

    case 'delete_post_admin':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->deletePostAdmin();
        break;

    case 'create_post_admin':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->createPostAdmin();
        break;

    case 'edit_post_admin':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->editPostAdmin();
        break;

    case 'update_post_admin':
        require_once 'controllers/AdminController.php';
        $controller = new AdminController();
        $controller->updatePostAdmin();
        break;

    /* =======================================================
     * Propositions (FrontOffice)
     * ======================================================= */
    case 'propositions':
    case 'liste_propositions':
        require_once 'controllers/PropositionController.php';
        require_once 'controllers/RecommendationController.php';
        require_once 'controllers/NotificationController.php';
        include 'views/FrontOffice/liste_propositions.php';
        break;

    case 'details_proposition':
        require_once 'controllers/PropositionController.php';
        require_once 'controllers/ReviewController.php';
        require_once 'controllers/RecommendationController.php';
        include 'views/FrontOffice/details_proposition.php';
        break;

    case 'add_proposition':
        require_once 'controllers/PropositionController.php';
        include 'views/FrontOffice/add_proposition.php';
        break;

    case 'join_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        $controller->handleJoinProposition($_POST);
        break;

    case 'historique_participations':
        require_once 'controllers/PropositionController.php';
        include 'views/FrontOffice/historique-participations.php';
        break;

    case 'mes_propositions_notifications':
        require_once 'controllers/NotificationController.php';
        include 'views/FrontOffice/notifications.php';
        break;


    case 'my_impact':
        require_once 'controllers/PropositionController.php';
        require_once 'controllers/ReviewController.php';
        include 'views/FrontOffice/my_impact.php';
        break;

    case 'toggle_favorite':
        header('Content-Type: application/json');
        require_once 'controllers/RecommendationController.php';
        
        try {
            $controller = new RecommendationController();
            $userId = $_SESSION['user_id'] ?? null;
            $propositionId = $_POST['proposition_id'] ?? null;
            
            if (!$userId) {
                echo json_encode(['success' => false, 'message' => 'Vous devez être connecté']);
                exit;
            }
            
            if (!$propositionId) {
                echo json_encode(['success' => false, 'message' => 'Proposition invalide']);
                exit;
            }
            
            $result = $controller->toggleFavorite($userId, $propositionId);
            echo json_encode($result);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
        }
        exit;

    /* =======================================================
     * Propositions (FrontOffice) - Per Portable Spec
     * ======================================================= */
    case 'add_proposition':
        require_once 'controllers/PropositionController.php';
        include 'views/FrontOffice/add_proposition.php';
        break;

    case 'create_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $titre = $_POST['titre'] ?? '';
            $contenu = $_POST['contenu'] ?? '';
            $userId = $_SESSION['user_id'] ?? null;
            $projectId = $_POST['project_id'] ?? null;
            $startDate = $_POST['start_date'] ?? null;
            $endDate = $_POST['end_date'] ?? null;
            $milestones = $_POST['milestones'] ?? [];
            
            $result = $controller->createProposition($titre, $contenu, $userId, $projectId, $startDate, $endDate, $milestones);
            
            if ($result['success']) {
                $_SESSION['proposition_flash'] = [
                    'type' => 'success',
                    'message' => $result['message']
                ];
            } else {
                $_SESSION['proposition_flash'] = [
                    'type' => 'error',
                    'message' => $result['message']
                ];
            }
            
            header('Location: index.php?action=propositions');
            exit;
        }
        break;

    case 'propositions':
    case 'liste_propositions':
        require_once 'controllers/PropositionController.php';
        require_once 'controllers/RecommendationController.php';
        include 'views/FrontOffice/liste_propositions.php';
        break;

    case 'details_proposition':
        require_once 'controllers/PropositionController.php';
        require_once 'controllers/ReviewController.php';
        $propositionId = $_GET['id'] ?? null;
        if (!$propositionId) {
            header('Location: index.php?action=propositions');
            exit;
        }
        include 'views/FrontOffice/details_proposition.php';
        break;

    case 'join_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $controller->handleJoinProposition($_POST);
        } else {
            header('Location: index.php?action=propositions');
            exit;
        }
        break;

    /* =======================================================
     * Propositions (BackOffice)
     * ======================================================= */
    case 'admin_propositions':
    case 'admin_liste_propositions':
        require_once 'controllers/PropositionController.php';
        include 'views/BackOffice/liste_propositions_admin.php';
        break;

    case 'admin_publish_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        $propositionId = $_POST['proposition_id'] ?? null;
        $adminId = $_SESSION['user_id'] ?? null;
        if ($propositionId && $adminId) {
            $result = $controller->publishProposition($propositionId, $adminId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_propositions');
        exit;

    case 'admin_reject_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        $propositionId = $_POST['proposition_id'] ?? null;
        $adminId = $_SESSION['user_id'] ?? null;
        if ($propositionId && $adminId) {
            $result = $controller->rejectProposition($propositionId, $adminId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_propositions');
        exit;

    case 'admin_delete_proposition':
        require_once 'controllers/PropositionController.php';
        $controller = new PropositionController();
        $propositionId = $_POST['proposition_id'] ?? $_GET['id'] ?? null;
        if ($propositionId) {
            $result = $controller->deleteProposition($propositionId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_propositions');
        exit;

    case 'admin_participants_proposition':
        require_once 'controllers/PropositionController.php';
        include 'views/BackOffice/participants_proposition.php';
        break;

    /* =======================================================
     * Quiz (FrontOffice)
     * ======================================================= */
    case 'quiz_liste':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->liste();
        break;

    case 'quiz_demarrer':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->demarrer();
        break;

    case 'quiz_passer':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->passer();
        break;

    case 'quiz_soumettre':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->soumettre();
        break;

    case 'quiz_resultat':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->resultat();
        break;

    /* =======================================================
     * Quiz (BackOffice)
     * ======================================================= */
    case 'gestion_quiz':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->gestion();
        break;

    case 'quiz_create':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->create();
        break;

    case 'quiz_create_complete_page':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->showCreateComplete();
        break;

    case 'quiz_create_complete':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->createComplete();
        break;

    case 'quiz_update':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->update();
        break;

    case 'quiz_delete':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->delete();
        break;

    case 'quiz_statistiques':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->statistiques();
        break;

    case 'quiz_publish':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->publish();
        break;

    case 'quiz_unpublish':
        require_once 'controllers/QuizController.php';
        $controller = new QuizController();
        $controller->unpublish();
        break;

    /* =======================================================
     * Questions (BackOffice)
     * ======================================================= */
    case 'gestion_questions':
        require_once 'controllers/QuestionController.php';
        $controller = new QuestionController();
        $controller->gestion();
        break;

    case 'question_create':
        require_once 'controllers/QuestionController.php';
        $controller = new QuestionController();
        $controller->create();
        break;

    case 'question_update':
        require_once 'controllers/QuestionController.php';
        $controller = new QuestionController();
        $controller->update();
        break;

    case 'question_delete':
        require_once 'controllers/QuestionController.php';
        $controller = new QuestionController();
        $controller->delete();
        break;

    case 'question_get':
        require_once 'controllers/QuestionController.php';
        $controller = new QuestionController();
        $controller->get();
        break;

    /* =======================================================
     * COURS MODULE (FrontOffice)
     * ======================================================= */
    case 'liste_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        $cours = $coursController->getPublishedCours();
        include 'views/FrontOffice/liste_cours.php';
        break;

    case 'add_cours':
        require_once 'controllers/CoursController.php';
        include 'views/FrontOffice/add_cours.php';
        break;

    case 'details_cours':
        require_once 'controllers/CoursController.php';
        require_once 'controllers/SponsorController.php';
        $coursController = new CoursController();
        $coursId = $_GET['id'] ?? null;
        if (!$coursId) {
            header('Location: index.php?action=liste_cours');
            exit;
        }
        $cours = $coursController->getCoursById($coursId);
        if (!$cours) {
            $_SESSION['error'] = "Cours introuvable.";
            header('Location: index.php?action=liste_cours');
            exit;
        }
        // Check if cours has sponsor
        $sponsorController = new SponsorController();
        $sponsor = $sponsorController->getSponsorByCoursId($coursId);
        include 'views/FrontOffice/details_cours.php';
        break;

    case 'create_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $titre = $_POST['titre'] ?? '';
            $description = $_POST['description'] ?? '';
            $contenuTextuel = $_POST['contenu_textuel'] ?? '';
            $userId = $_SESSION['user_id'] ?? null;

            // Handle file uploads
            $fichierPdf = null;
            $fichierVideo = null;
            
            if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] == 0) {
                $uploadResult = $coursController->uploadFile($_FILES['fichier_pdf'], 'pdf');
                if ($uploadResult['success']) {
                    $fichierPdf = $uploadResult['filename'];
                }
            }

            if (isset($_FILES['fichier_video']) && $_FILES['fichier_video']['error'] == 0) {
                $uploadResult = $coursController->uploadFile($_FILES['fichier_video'], 'video');
                if ($uploadResult['success']) {
                    $fichierVideo = $uploadResult['filename'];
                }
            }

            $lienVideo = $_POST['lien_video'] ?? null;
            
            $result = $coursController->createCours($titre, $description, $contenuTextuel, $fichierPdf, $fichierVideo, $lienVideo, $userId);
            
            $_SESSION['cours_flash'] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
            
            header('Location: index.php?action=liste_cours');
            exit;
        }
        break;

    case 'create_sponsor_request':
        require_once 'controllers/SponsorController.php';
        $sponsorController = new SponsorController();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $coursId = $_POST['cours_id'] ?? null;
            $nomSociete = $_POST['nom_societe'] ?? '';
            $informationsContact = $_POST['informations_contact'] ?? '';
            $proposition = $_POST['proposition'] ?? '';
            $userId = $_SESSION['user_id'] ?? null;

            $result = $sponsorController->createSponsorRequest($coursId, $nomSociete, $informationsContact, $proposition, $userId);
            
            $_SESSION['sponsor_flash'] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
            
            header('Location: index.php?action=details_cours&id=' . $coursId);
            exit;
        }
        break;

    /* =======================================================
     * COURS MODULE (BackOffice - Admin)
     * ======================================================= */
    case 'admin_cours':
    case 'admin_liste_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        $filterStatus = $_GET['statut'] ?? '';
        $searchTerm = $_GET['search'] ?? '';
        
        $filters = [];
        if ($filterStatus) {
            $filters['statut'] = $filterStatus;
        }
        if ($searchTerm) {
            $filters['search'] = $searchTerm;
        }
        
        $allCours = $coursController->listForAdmin($filters);
        $stats = $coursController->getStats();
        include 'views/BackOffice/liste_cours_admin.php';
        break;

    case 'admin_dashboard_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        $stats = $coursController->getStats();
        $recentCours = $coursController->listForAdmin();
        include 'views/BackOffice/dashboard_cours.php';
        break;

    case 'admin_publish_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        $coursId = $_POST['cours_id'] ?? null;
        $adminId = $_SESSION['user_id'] ?? null;
        
        if ($coursId && $adminId) {
            $result = $coursController->publishCours($coursId, $adminId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_cours');
        exit;

    case 'admin_delete_cours':
        require_once 'controllers/CoursController.php';
        $coursController = new CoursController();
        $coursId = $_POST['cours_id'] ?? $_GET['id'] ?? null;
        
        if ($coursId) {
            $result = $coursController->deleteCours($coursId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_cours');
        exit;

    case 'admin_sponsors':
    case 'admin_gestion_sponsors':
        require_once 'controllers/SponsorController.php';
        $sponsorController = new SponsorController();
        $filterStatus = $_GET['statut'] ?? '';
        
        $filters = [];
        if ($filterStatus) {
            $filters['statut'] = $filterStatus;
        }
        
        $sponsors = $sponsorController->listForAdmin($filters);
        include 'views/BackOffice/gestion_sponsors.php';
        break;

    case 'admin_approve_sponsor':
        require_once 'controllers/SponsorController.php';
        $sponsorController = new SponsorController();
        $sponsorId = $_POST['sponsor_id'] ?? null;
        $adminId = $_SESSION['user_id'] ?? null;
        
        if ($sponsorId && $adminId) {
            $result = $sponsorController->approveSponsor($sponsorId, $adminId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_sponsors');
        exit;

    case 'admin_refuse_sponsor':
        require_once 'controllers/SponsorController.php';
        $sponsorController = new SponsorController();
        $sponsorId = $_POST['sponsor_id'] ?? null;
        $adminId = $_SESSION['user_id'] ?? null;
        
        if ($sponsorId && $adminId) {
            $result = $sponsorController->refuseSponsor($sponsorId, $adminId);
            $_SESSION['toast_notifications'][] = [
                'type' => $result['success'] ? 'success' : 'error',
                'message' => $result['message']
            ];
        }
        header('Location: index.php?action=admin_sponsors');
        exit;

    default:
        require_once 'controllers/AuthController.php';
        $controller = new AuthController();
        $controller->acceuil();
        break;
}


?>