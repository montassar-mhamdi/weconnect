-- Ensure default project exists for Proposition feature
-- Per portable spec, DEFAULT_PROJECT_ID = 1 must exist

INSERT INTO `projets` (`id`, `titre`, `description`, `date_debut`, `statut`, `categorie`, `createur_id`, `created_at`) 
VALUES (1, 'Projet Par Défaut', 'Projet par défaut pour les propositions', CURDATE(), 'en_cours', 'autre', 1, NOW())
ON DUPLICATE KEY UPDATE titre = titre; -- Don't update if already exists
