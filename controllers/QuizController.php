<?php
require_once 'config/database.php';
require_once 'models/Quiz.php';
require_once 'models/Question.php';
require_once 'models/Reponse.php';
require_once 'models/Resultat.php';

class QuizController {
    private $db;
    private $quiz;
    private $question;
    private $reponse;
    private $resultat;

    public function __construct() {
        $database = new Config();
        $this->db = $database->getConnexion();
        $this->quiz = new Quiz($this->db);
        $this->question = new Question($this->db);
        $this->reponse = new Reponse($this->db);
        $this->resultat = new Resultat($this->db);
    }

    // Liste des quiz disponibles (FrontOffice)
    public function liste() {
        $quizzes = $this->quiz->readActive();
        $quizzes_data = [];
        while($q = $quizzes->fetch(PDO::FETCH_ASSOC)) {
            $quizzes_data[] = $q;
        }
        $this->quizzes = $quizzes_data;
        include 'views/FrontOffice/quiz_liste.php';
    }

    // Démarrer un quiz (FrontOffice)
    public function demarrer() {
        if(!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit();
        }

        if(isset($_GET['id'])) {
            $this->quiz->id = $_GET['id'];
            $quiz_data = $this->quiz->readOne();
            
            if(!$quiz_data) {
                $_SESSION['error'] = "Quiz introuvable!";
                header("Location: index.php?action=quiz_liste");
                exit();
            }

            if($quiz_data['status'] != 'active') {
                $_SESSION['error'] = "Ce quiz n'est pas disponible!";
                header("Location: index.php?action=quiz_liste");
                exit();
            }

            $this->quiz_data = $quiz_data;
            include 'views/FrontOffice/quiz_demarrer.php';
        } else {
            header("Location: index.php?action=quiz_liste");
            exit();
        }
    }

    // Passer le quiz (FrontOffice)
    public function passer() {
        if(!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
            exit();
        }

        if(isset($_GET['id'])) {
            $this->quiz->id = $_GET['id'];
            $quiz_data = $this->quiz->readOne();
            
            if(!$quiz_data || $quiz_data['status'] != 'active') {
                echo json_encode(['success' => false, 'message' => 'Quiz introuvable ou indisponible']);
                exit();
            }

            // Récupérer les questions avec leurs réponses
            $questions = $this->question->readByQuiz($this->quiz->id);
            $questions_data = [];
            
            while($q = $questions->fetch(PDO::FETCH_ASSOC)) {
                $reponses = $this->reponse->readByQuestion($q['id']);
                $reponses_data = [];
                while($r = $reponses->fetch(PDO::FETCH_ASSOC)) {
                    $reponses_data[] = $r;
                }
                $q['reponses'] = $reponses_data;
                $questions_data[] = $q;
            }

            $this->quiz_data = $quiz_data;
            $this->questions = $questions_data;
            include 'views/FrontOffice/quiz_questions.php';
        } else {
            header("Location: index.php?action=quiz_liste");
            exit();
        }
    }

    // Soumettre les réponses (FrontOffice)
    public function soumettre() {
        if(!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quiz_id'])) {
            $quiz_id = $_POST['quiz_id'];
            $this->quiz->id = $quiz_id;
            $quiz_data = $this->quiz->readOne();
            
            if(!$quiz_data) {
                echo json_encode(['success' => false, 'message' => 'Quiz introuvable']);
                exit();
            }

            // Récupérer toutes les questions du quiz
            $questions = $this->question->readByQuiz($quiz_id);
            $total_points = 0;
            $score = 0;
            $reponses_utilisateur = isset($_POST['reponses']) ? $_POST['reponses'] : [];
            $details = [];

            while($q = $questions->fetch(PDO::FETCH_ASSOC)) {
                $total_points += $q['points'];
                $question_id = $q['id'];
                $reponse_utilisateur = isset($reponses_utilisateur[$question_id]) ? $reponses_utilisateur[$question_id] : null;
                
                // Vérifier si la réponse est correcte
                $is_correct = false;
                if($reponse_utilisateur) {
                    $this->reponse->id = $reponse_utilisateur;
                    $reponse_data = $this->reponse->readOne();
                    if($reponse_data && $reponse_data['is_correct'] == 1) {
                        $is_correct = true;
                        $score += $q['points'];
                    }
                }

                // Récupérer toutes les réponses pour afficher les bonnes réponses
                $reponses = $this->reponse->readByQuestion($question_id);
                $reponses_data = [];
                while($r = $reponses->fetch(PDO::FETCH_ASSOC)) {
                    $reponses_data[] = $r;
                }

                $details[] = [
                    'question' => $q,
                    'reponse_utilisateur' => $reponse_utilisateur,
                    'is_correct' => $is_correct,
                    'reponses' => $reponses_data
                ];
            }

            $percentage = $total_points > 0 ? ($score / $total_points) * 100 : 0;

            // Enregistrer le résultat
            $this->resultat->quiz_id = $quiz_id;
            $this->resultat->user_id = $_SESSION['user_id'];
            $this->resultat->score = $score;
            $this->resultat->total_points = $total_points;
            $this->resultat->percentage = $percentage;
            $this->resultat->started_at = isset($_POST['started_at']) ? $_POST['started_at'] : date('Y-m-d H:i:s');
            $this->resultat->completed_at = date('Y-m-d H:i:s');

            if($this->resultat->create()) {
                $_SESSION['quiz_result_id'] = $this->resultat->id;
                $_SESSION['quiz_result_data'] = [
                    'quiz_id' => $quiz_id,
                    'quiz_title' => $quiz_data['title'],
                    'score' => $score,
                    'total_points' => $total_points,
                    'percentage' => $percentage,
                    'details' => $details
                ];
                header("Location: index.php?action=quiz_resultat");
                exit();
            } else {
                $_SESSION['error'] = "Erreur lors de l'enregistrement du résultat!";
                header("Location: index.php?action=quiz_liste");
                exit();
            }
        } else {
            $_SESSION['error'] = "Données manquantes!";
            header("Location: index.php?action=quiz_liste");
            exit();
        }
    }

    // Afficher le résultat (FrontOffice)
    public function resultat() {
        if(!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit();
        }

        if(isset($_SESSION['quiz_result_data'])) {
            $this->result_data = $_SESSION['quiz_result_data'];
            unset($_SESSION['quiz_result_data']);
            include 'views/FrontOffice/quiz_resultat.php';
        } else if(isset($_GET['id'])) {
            $this->resultat->id = $_GET['id'];
            $result_data = $this->resultat->readOne();
            
            if($result_data && $result_data['user_id'] == $_SESSION['user_id']) {
                // Récupérer les détails des questions et réponses
                $this->quiz->id = $result_data['quiz_id'];
                $quiz_data = $this->quiz->readOne();
                
                $questions = $this->question->readByQuiz($result_data['quiz_id']);
                $details = [];
                
                while($q = $questions->fetch(PDO::FETCH_ASSOC)) {
                    $reponses = $this->reponse->readByQuestion($q['id']);
                    $reponses_data = [];
                    while($r = $reponses->fetch(PDO::FETCH_ASSOC)) {
                        $reponses_data[] = $r;
                    }
                    $q['reponses'] = $reponses_data;
                    $details[] = $q;
                }

                $this->result_data = [
                    'quiz_id' => $result_data['quiz_id'],
                    'quiz_title' => $result_data['quiz_title'],
                    'score' => $result_data['score'],
                    'total_points' => $result_data['total_points'],
                    'percentage' => $result_data['percentage'],
                    'details' => $details
                ];
                include 'views/FrontOffice/quiz_resultat.php';
            } else {
                $_SESSION['error'] = "Résultat introuvable!";
                header("Location: index.php?action=quiz_liste");
                exit();
            }
        } else {
            header("Location: index.php?action=quiz_liste");
            exit();
        }
    }

    // Gestion des quiz (BackOffice)
    public function gestion() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        $quizzes = $this->quiz->readAll();
        $quizzes_data = [];
        while($q = $quizzes->fetch(PDO::FETCH_ASSOC)) {
            $quizzes_data[] = $q;
        }
        $this->quizzes = $quizzes_data;
        include 'views/BackOffice/gestion_quiz.php';
    }

    // Créer un quiz (BackOffice)
    public function create() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->quiz->title = $_POST['title'];
            $this->quiz->description = $_POST['description'];
            $this->quiz->duration = $_POST['duration'];
            $this->quiz->status = isset($_POST['status']) ? $_POST['status'] : 'active';

            if($this->quiz->create()) {
                $_SESSION['success'] = "Quiz créé avec succès!";
                header("Location: index.php?action=gestion_questions&quiz_id=" . $this->quiz->id);
                exit();
            } else {
                $_SESSION['error'] = "Erreur lors de la création du quiz!";
            }
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Créer un quiz complet avec toutes les questions (BackOffice)
    public function createComplete() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quiz_title'])) {
            // Créer le quiz
            $this->quiz->title = $_POST['quiz_title'];
            $this->quiz->description = isset($_POST['quiz_description']) ? $_POST['quiz_description'] : '';
            $this->quiz->duration = isset($_POST['quiz_duration']) ? intval($_POST['quiz_duration']) : 30;
            $this->quiz->status = isset($_POST['quiz_status']) ? $_POST['quiz_status'] : 'active';

            if($this->quiz->create()) {
                $quiz_id = $this->quiz->id;
                $questions_created = 0;
                $errors = [];

                // Créer les questions
                if(isset($_POST['questions']) && is_array($_POST['questions'])) {
                    foreach($_POST['questions'] as $q_data) {
                        if(empty(trim($q_data['text']))) {
                            continue; // Ignorer les questions vides
                        }

                        // Créer la question
                        $this->question->quiz_id = $quiz_id;
                        $this->question->question_text = trim($q_data['text']);
                        $this->question->question_order = isset($q_data['order']) ? intval($q_data['order']) : 1;
                        $this->question->points = isset($q_data['points']) ? intval($q_data['points']) : 1;

                        if($this->question->create()) {
                            $question_id = $this->question->id;
                            $reponses_created = 0;

                            // Créer les réponses
                            if(isset($q_data['reponses']) && is_array($q_data['reponses'])) {
                                $correct_index = isset($q_data['correct']) ? intval($q_data['correct']) : -1;
                                $order = 1;

                                foreach($q_data['reponses'] as $index => $reponse_data) {
                                    if(empty(trim($reponse_data['text']))) {
                                        continue; // Ignorer les réponses vides
                                    }

                                    $this->reponse->question_id = $question_id;
                                    $this->reponse->reponse_text = trim($reponse_data['text']);
                                    $this->reponse->is_correct = ($index == $correct_index) ? 1 : 0;
                                    $this->reponse->reponse_order = $order;

                                    if($this->reponse->create()) {
                                        $reponses_created++;
                                    }
                                    $order++;
                                }

                                if($reponses_created > 0) {
                                    $questions_created++;
                                } else {
                                    // Supprimer la question si elle n'a pas de réponses
                                    $this->question->id = $question_id;
                                    $this->question->delete();
                                }
                            }
                        }
                    }
                }

                if($questions_created > 0) {
                $_SESSION['success'] = "Quiz créé avec succès avec $questions_created question(s)!";
                
                // ✅ Si le quiz est publié directement, envoyer des emails
                if(isset($_POST['quiz_status']) && $_POST['quiz_status'] === 'active') {
                    try {
                        require_once 'services/MailService.php';
                        require_once 'models/User.php';
                        
                        $db = Config::getConnexion();
                        $userModel = new User($db);
                        $subscribers = $userModel->getAllSubscribedEmails();
                        
                        // Envoi limité aux 50 premiers
                        $count = 0;
                        foreach ($subscribers as $sub) {
                            if (!empty($sub['email']) && $count < 50) {
                                MailService::sendQuizCreated(
                                    $sub['email'],
                                    $sub['first_name'] ?? 'Utilisateur',
                                    $_POST['quiz_title'],
                                    $quiz_id
                                );
                                $count++;
                            }
                        }
                    } catch (Exception $e) {
                        error_log("Erreur envoi emails quiz: " . $e->getMessage());
                    }
                }
            } else {
                // Supprimer le quiz s'il n'a pas de questions
                $this->quiz->id = $quiz_id;
                $this->quiz->delete();
                $_SESSION['error'] = "Le quiz doit contenir au moins une question avec des réponses!";
            }
        } else {
            $_SESSION['error'] = "Erreur lors de la création du quiz!";
        }
    }

    header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Afficher la page de création complète
    public function showCreateComplete() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        include 'views/BackOffice/create_quiz_complete.php';
    }

    // Mettre à jour un quiz (BackOffice)
    public function update() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quiz_id'])) {
            $this->quiz->id = $_POST['quiz_id'];
            $this->quiz->title = $_POST['title'];
            $this->quiz->description = $_POST['description'];
            $this->quiz->duration = $_POST['duration'];
            $this->quiz->status = $_POST['status'];

            if($this->quiz->update()) {
                $_SESSION['success'] = "Quiz modifié avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la modification!";
            }
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Supprimer un quiz (BackOffice)
    public function delete() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if(isset($_GET['id'])) {
            $this->quiz->id = $_GET['id'];
            if($this->quiz->delete()) {
                $_SESSION['success'] = "Quiz supprimé avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la suppression!";
            }
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Statistiques des quiz (BackOffice)
    public function statistiques() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        $quizzes = $this->quiz->readAll();
        $quizzes_data = [];
        while($q = $quizzes->fetch(PDO::FETCH_ASSOC)) {
            $stats = $this->resultat->getQuizStats($q['id']);
            $q['stats'] = $stats;
            $quizzes_data[] = $q;
        }
        $this->quizzes = $quizzes_data;
        include 'views/BackOffice/statistiques_quiz.php';
    }

    // Publier un quiz (BackOffice)
public function publish() {
    if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
        header("Location: index.php?action=login");
        exit();
    }

    if(isset($_GET['id'])) {
        $this->quiz->id = $_GET['id'];
        $quizData = $this->quiz->read();
        $this->quiz->status = 'active';
        
        if($this->quiz->update()) {
            $_SESSION['success'] = "Quiz publié avec succès! Il est maintenant visible pour les utilisateurs.";
            
            // ✅ ENVOI D'EMAILS AUX UTILISATEURS
            try {
                require_once 'services/MailService.php';
                require_once 'models/User.php';
                
                $db = Config::getConnexion();
                $userModel = new User($db);
                $subscribers = $userModel->getAllSubscribedEmails();
                
                // Envoi en boucle (limité aux 50 premiers pour éviter la surcharge)
                $count = 0;
                foreach ($subscribers as $sub) {
                    if (!empty($sub['email']) && $count < 50) {
                        MailService::sendQuizCreated(
                            $sub['email'],
                            $sub['first_name'] ?? 'Utilisateur',
                            $quizData['title'] ?? 'Nouveau Quiz',
                            $_GET['id']
                        );
                        $count++;
                    }
                }
            } catch (Exception $e) {
                error_log("Erreur envoi emails quiz: " . $e->getMessage());
            }
        } else {
            $_SESSION['error'] = "Erreur lors de la publication du quiz!";
        }
    }

    header("Location: index.php?action=gestion_quiz");
    exit();
}

// Dépublier un quiz (BackOffice)
    public function unpublish() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        if(isset($_GET['id'])) {
            $this->quiz->id = $_GET['id'];
            $this->quiz->status = 'inactive';
            
            if($this->quiz->update()) {
                $_SESSION['success'] = "Quiz dépublié avec succès! Il n'est plus visible pour les utilisateurs.";
            } else {
                $_SESSION['error'] = "Erreur lors de la dépublication du quiz!";
            }
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }
}
?>

