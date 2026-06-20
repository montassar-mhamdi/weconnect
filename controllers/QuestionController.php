<?php
require_once 'config/database.php';
require_once 'models/Quiz.php';
require_once 'models/Question.php';
require_once 'models/Reponse.php';

class QuestionController {
    private $db;
    private $quiz;
    private $question;
    private $reponse;

    public function __construct() {
        if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
            header("Location: index.php?action=login");
            exit();
        }

        $database = new Config();
        $this->db = $database->getConnexion();
        $this->quiz = new Quiz($this->db);
        $this->question = new Question($this->db);
        $this->reponse = new Reponse($this->db);
    }

    // Gestion des questions d'un quiz (BackOffice)
    public function gestion() {
        if(isset($_GET['quiz_id'])) {
            $this->quiz->id = $_GET['quiz_id'];
            $quiz_data = $this->quiz->readOne();
            
            if(!$quiz_data) {
                $_SESSION['error'] = "Quiz introuvable!";
                header("Location: index.php?action=gestion_quiz");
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
            include 'views/BackOffice/gestion_questions.php';
        } else {
            header("Location: index.php?action=gestion_quiz");
            exit();
        }
    }

    // Créer une question avec ses réponses (BackOffice)
    public function create() {
        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quiz_id'])) {
            $quiz_id = $_POST['quiz_id'];
            $this->quiz->id = $quiz_id;
            
            if(!$this->quiz->readOne()) {
                $_SESSION['error'] = "Quiz introuvable!";
                header("Location: index.php?action=gestion_quiz");
                exit();
            }

            // Créer la question
            $this->question->quiz_id = $quiz_id;
            $this->question->question_text = $_POST['question_text'];
            $this->question->question_order = isset($_POST['question_order']) ? $_POST['question_order'] : 1;
            $this->question->points = isset($_POST['points']) ? $_POST['points'] : 1;

            if($this->question->create()) {
                $question_id = $this->question->id;

                // Créer les réponses
                if(isset($_POST['reponses']) && is_array($_POST['reponses'])) {
                    $order = 1;
                    foreach($_POST['reponses'] as $index => $reponse_text) {
                        if(!empty(trim($reponse_text))) {
                            $this->reponse->question_id = $question_id;
                            $this->reponse->reponse_text = $reponse_text;
                            $this->reponse->is_correct = isset($_POST['correct_reponse']) && $_POST['correct_reponse'] == $index ? 1 : 0;
                            $this->reponse->reponse_order = $order;
                            $this->reponse->create();
                            $order++;
                        }
                    }
                }

                $_SESSION['success'] = "Question créée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la création de la question!";
            }

            header("Location: index.php?action=gestion_questions&quiz_id=" . $quiz_id);
            exit();
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Mettre à jour une question (BackOffice)
    public function update() {
        if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['question_id'])) {
            $question_id = $_POST['question_id'];
            $this->question->id = $question_id;
            
            $question_data = $this->question->readOne();
            if(!$question_data) {
                $_SESSION['error'] = "Question introuvable!";
                header("Location: index.php?action=gestion_quiz");
                exit();
            }

            $quiz_id = $question_data['quiz_id'];

            // Mettre à jour la question
            $this->question->question_text = $_POST['question_text'];
            $this->question->question_order = isset($_POST['question_order']) ? $_POST['question_order'] : 1;
            $this->question->points = isset($_POST['points']) ? $_POST['points'] : 1;

            if($this->question->update()) {
                // Supprimer les anciennes réponses
                $this->reponse->deleteByQuestion($question_id);

                // Créer les nouvelles réponses
                if(isset($_POST['reponses']) && is_array($_POST['reponses'])) {
                    $order = 1;
                    foreach($_POST['reponses'] as $index => $reponse_text) {
                        if(!empty(trim($reponse_text))) {
                            $this->reponse->question_id = $question_id;
                            $this->reponse->reponse_text = $reponse_text;
                            $this->reponse->is_correct = isset($_POST['correct_reponse']) && $_POST['correct_reponse'] == $index ? 1 : 0;
                            $this->reponse->reponse_order = $order;
                            $this->reponse->create();
                            $order++;
                        }
                    }
                }

                $_SESSION['success'] = "Question modifiée avec succès!";
            } else {
                $_SESSION['error'] = "Erreur lors de la modification!";
            }

            header("Location: index.php?action=gestion_questions&quiz_id=" . $quiz_id);
            exit();
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Supprimer une question (BackOffice)
    public function delete() {
        if(isset($_GET['id'])) {
            $this->question->id = $_GET['id'];
            $question_data = $this->question->readOne();
            
            if($question_data) {
                $quiz_id = $question_data['quiz_id'];
                
                // Supprimer les réponses associées
                $this->reponse->deleteByQuestion($this->question->id);
                
                // Supprimer la question
                if($this->question->delete()) {
                    $_SESSION['success'] = "Question supprimée avec succès!";
                } else {
                    $_SESSION['error'] = "Erreur lors de la suppression!";
                }
                
                header("Location: index.php?action=gestion_questions&quiz_id=" . $quiz_id);
                exit();
            }
        }

        header("Location: index.php?action=gestion_quiz");
        exit();
    }

    // Obtenir une question pour édition (AJAX)
    public function get() {
        if(isset($_GET['id'])) {
            $this->question->id = $_GET['id'];
            $question_data = $this->question->readOne();
            
            if($question_data) {
                $reponses = $this->reponse->readByQuestion($this->question->id);
                $reponses_data = [];
                while($r = $reponses->fetch(PDO::FETCH_ASSOC)) {
                    $reponses_data[] = $r;
                }
                $question_data['reponses'] = $reponses_data;
                
                echo json_encode(['success' => true, 'question' => $question_data]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Question introuvable']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID manquant']);
        }
        exit();
    }
}
?>

