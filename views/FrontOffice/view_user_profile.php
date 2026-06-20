<?php include 'layouts/header.php'; ?>

    <div class="container">
        <div class="profile-header">
            <h2>Profil Utilisateur</h2>
            <div style="display: flex; gap: 10px;">
                <?php if(isset($_GET['from']) || isset($_SESSION['manage_user_id'])): ?>
                    <?php $redirect = (isset($_GET['from']) && $_GET['from'] === 'users') ? 'admin_users' : 'admin_dashboard'; ?>
                    <a href="index.php?action=<?php echo $redirect; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="auth-form">
            <div class="form-group text-center">
                <div class="profile-picture-upload">
                    <?php if($this->user->profile_picture && file_exists($this->user->profile_picture)): ?>
                        <img src="<?php echo $this->user->profile_picture; ?>" alt="Profile Picture" style="width: 200px; height: 200px; border-radius: 50%; object-fit: cover; border: 4px solid var(--pistachio);">
                    <?php else: ?>
                        <div class="avatar-placeholder-large" style="width: 200px; height: 200px; border-radius: 50%; background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark)); color: white; display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 700; margin: 0 auto; border: 4px solid var(--pistachio);">
                            <?php echo strtoupper(substr($this->user->first_name, 0, 1) . substr($this->user->last_name, 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Prénom:</label>
                <input type="text" value="<?php echo htmlspecialchars($this->user->first_name); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Nom:</label>
                <input type="text" value="<?php echo htmlspecialchars($this->user->last_name); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input type="text" value="<?php echo htmlspecialchars($this->user->email); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Téléphone:</label>
                <input type="text" value="<?php echo htmlspecialchars($this->user->phone ?: 'Non renseigné'); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Type d'utilisateur:</label>
                <input type="text" value="<?php echo htmlspecialchars(ucfirst($this->user->user_type)); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Statut:</label>
                <input type="text" value="<?php echo htmlspecialchars(ucfirst($this->user->status)); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Date de création:</label>
                <input type="text" value="<?php echo date('d/m/Y H:i', strtotime($this->user->created_at)); ?>" readonly style="background: var(--gray-light); cursor: not-allowed;">
            </div>

            <div style="background: var(--pistachio-soft); padding: 15px; border-radius: 10px; margin-top: 20px;">
                <p style="color: var(--pistachio-dark); font-weight: 600; margin: 0;">
                    <i class="fas fa-info-circle"></i> Mode lecture seule - Vous pouvez consulter les informations mais pas les modifier.
                </p>
            </div>
        </div>
    </div>

<?php include 'layouts/footer.php'; ?>

