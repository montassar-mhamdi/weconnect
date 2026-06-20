<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Cours.php';
require_once __DIR__ . '/../services/MailService.php';

class CoursController
{
    private $coursModel;

    public function __construct()
    {
        $this->coursModel = new Cours();
    }

    public function getPublishedCours(): array
    {
        return $this->coursModel->findAllPublished();
    }

    public function getCoursById($id)
    {
        if (empty($id)) {
            return null;
        }
        return $this->coursModel->findById($id);
    }

    public function createCours($titre, $description, $contenuTextuel, $fichierPdf = null, $fichierVideo = null, $lienVideo = null, $userId = null): array
    {
        $titre = trim($titre ?? '');
        $description = trim($description ?? '');
        $contenuTextuel = trim($contenuTextuel ?? '');
        $userId = $userId ?: ($_SESSION['user_id'] ?? null);

        if (empty($userId)) {
            return ['success' => false, 'message' => "Utilisateur introuvable."];
        }

        if (strlen($titre) < 5) {
            return ['success' => false, 'message' => "Le titre doit contenir au moins 5 caractères."];
        }

        if (strlen($description) < 20 || strlen($description) > 500) {
            return ['success' => false, 'message' => "La description doit contenir entre 20 et 500 caractères."];
        }

        $insertId = $this->coursModel->create($userId, $titre, $description, $contenuTextuel, $fichierPdf, $fichierVideo, $lienVideo);

        if ($insertId) {
            return ['success' => true, 'message' => "Cours créé et envoyé pour validation.", 'id' => $insertId];
        }

        return ['success' => false, 'message' => "Impossible de créer le cours. Réessayez."];
    }

    public function publishCours($coursId, $adminId = null): array
    {
        $cours = $this->getCoursById($coursId);
        if (!$cours) {
            return ['success' => false, 'message' => "Cours introuvable."];
        }

        $updated = $this->coursModel->updateStatus(
            $coursId,
            Cours::STATUS_PUBLISHED,
            $adminId
        );

        if ($updated) {
            // Stocker une notification pour afficher un popup
            if (!isset($_SESSION['new_cours_notifications'])) {
                $_SESSION['new_cours_notifications'] = [];
            }
            $_SESSION['new_cours_notifications'][] = [
                'titre' => $cours['titre'],
                'timestamp' => time()
            ];
            
            // Envoyer un email de notification à l'auteur
            $authorName = trim(($cours['first_name'] ?? '') . ' ' . ($cours['last_name'] ?? ''));
            try {
                // 1. Notify the author
                MailService::notifyCoursPublished($cours['titre'], $authorName);
                
                // 2. Notify ALL users about new cours
                MailService::notifyAllUsersNewCours(
                    $cours['titre'], 
                    $authorName, 
                    $cours['description'] ?? ''
                );
            } catch (Exception $e) {
                // Ne pas bloquer si l'email échoue
                error_log("Erreur envoi email publication cours: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Cours publié avec succès."];
        }

        return ['success' => false, 'message' => "Impossible de publier ce cours."];
    }

    public function deleteCours($coursId): array
    {
        $cours = $this->getCoursById($coursId);
        if (!$cours) {
            return ['success' => false, 'message' => "Cours introuvable."];
        }

        // Récupérer les infos avant suppression
        $coursTitre = $cours['titre'];
        $authorName = trim(($cours['first_name'] ?? '') . ' ' . ($cours['last_name'] ?? ''));

        if ($this->coursModel->delete($coursId)) {
            // Envoyer un email de notification (version démo)
            try {
                MailService::notifyCoursDeleted($coursTitre, $authorName);
            } catch (Exception $e) {
                // Ne pas bloquer si l'email échoue
                error_log("Erreur envoi email suppression cours: " . $e->getMessage());
            }
            
            return ['success' => true, 'message' => "Cours supprimé."];
        }

        return ['success' => false, 'message' => "Suppression impossible."];
    }

    public function listForAdmin($filters = []): array
    {
        return $this->coursModel->findAll($filters);
    }

    public function getStats(): array
    {
        return $this->coursModel->countByStatus();
    }

    public function uploadFile($file, $type = 'pdf')
    {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => "Erreur lors de l'upload du fichier."];
        }

        $allowedTypes = [
            'pdf' => ['application/pdf'],
            'video' => ['video/mp4', 'video/avi', 'video/quicktime', 'video/webm']
        ];

        $maxSizes = [
            'pdf' => 10 * 1024 * 1024, // 10 Mo
            'video' => 100 * 1024 * 1024 // 100 Mo
        ];

        $uploadDirs = [
            'pdf' => __DIR__ . '/../public/uploads/pdf/',
            'video' => __DIR__ . '/../public/uploads/videos/'
        ];

        // Vérifier le type MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes[$type])) {
            return ['success' => false, 'message' => "Type de fichier non autorisé."];
        }

        // Vérifier la taille
        if ($file['size'] > $maxSizes[$type]) {
            return ['success' => false, 'message' => "Le fichier est trop volumineux (max: " . ($maxSizes[$type] / 1024 / 1024) . " Mo)."];
        }

        // Générer un nom unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;

        // Créer le dossier s'il n'existe pas
        if (!is_dir($uploadDirs[$type])) {
            mkdir($uploadDirs[$type], 0755, true);
        }

        // Déplacer le fichier
        $destination = $uploadDirs[$type] . $filename;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => true, 'filename' => $filename];
        }

        return ['success' => false, 'message' => "Erreur lors du déplacement du fichier."];
    }

    public function validateVideoUrl($url)
    {
        if (empty($url)) {
            return ['success' => false, 'message' => "L'URL est requise."];
        }

        // Vérifier que c'est une URL valide
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => "Veuillez saisir une URL valide."];
        }

        // Vérifier les domaines autorisés
        $allowedDomains = ['youtube.com', 'youtu.be', 'vimeo.com', 'dailymotion.com'];
        $parsedUrl = parse_url($url);
        $domain = $parsedUrl['host'] ?? '';

        $isAllowed = false;
        foreach ($allowedDomains as $allowedDomain) {
            if (strpos($domain, $allowedDomain) !== false) {
                $isAllowed = true;
                break;
            }
        }

        if (!$isAllowed) {
            return ['success' => false, 'message' => "Seuls les liens YouTube, Vimeo et Dailymotion sont autorisés."];
        }

        return ['success' => true];
    }
}
?>

