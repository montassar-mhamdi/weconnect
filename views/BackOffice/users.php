<?php
$currentAdminPage = 'users';
include 'views/BackOffice/layouts/header.php';
?>

<header class="admin-topbar">
    <div>
        <p class="topbar-meta">Centre de contrôle WeConnect</p>
        <h1>Gestion des Utilisateurs</h1>
    </div>
    <div class="topbar-actions">
        <form method="get" action="index.php" class="search-field">
            <input type="hidden" name="action" value="admin_users">
            <i class="fas fa-search"></i>
            <input
                type="search"
                name="search"
                placeholder="Rechercher un utilisateur..."
                value="<?php echo isset($pagination['search']) ? htmlspecialchars($pagination['search']) : ''; ?>"
            >
        </form>
    </div>
</header>

<?php if(isset($_SESSION['success'])): ?>
    <div class="admin-panel">
        <span class="stat-trend positive">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </span>
    </div>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    <div class="admin-panel">
        <span class="stat-trend negative">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </span>
    </div>
<?php endif; ?>

<section class="admin-panel">
    <div class="panel-header">
        <div>
            <p class="topbar-meta">Liste complète</p>
            <h3>Utilisateurs enregistrés (<?php echo count($users); ?>)</h3>
        </div>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Photo</th>
                <th>Nom complet</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Type / Rôle</th>
                <th>Statut</th>
                <th>Inscription</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach($users as $user): ?>
                <?php if($user['user_type'] != 'BackOffice'): ?>
                    <tr>
                        <td><strong style="color: var(--pistachio-dark);">#<?php echo $user['id']; ?></strong></td>
                        <td>
                            <?php if($user['profile_picture']): ?>
                                <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                     alt="Profile" class="user-avatar">
                            <?php else: ?>
                                <div class="user-avatar-placeholder">
                                    <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="user-info">
                                <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?: '—'); ?></td>
                        <td>
                            <!-- MENU DÉROULANT POUR CHANGER LE RÔLE -->
                            <form method="POST" action="index.php?action=change_user_role" 
                                  class="role-form-inline" 
                                  onchange="if(confirm('Confirmer le changement de rôle pour cet utilisateur ?')) this.submit();">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="new_role" class="role-selector" 
                                        <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                    <option value="citoyen" <?php echo ($user['user_type'] == 'citoyen') ? 'selected' : ''; ?>>
                                        Citoyen
                                    </option>
                                    <option value="association" <?php echo ($user['user_type'] == 'association') ? 'selected' : ''; ?>>
                                        Association
                                    </option>
                                    <option value="admin" <?php echo ($user['user_type'] == 'admin') ? 'selected' : ''; ?>>
                                        Administrateur
                                    </option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <?php if($user['status'] == 'active'): ?>
                                <span class="status-pill status-active">Actif</span>
                            <?php else: ?>
                                <span class="status-pill status-blocked">Bloqué</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small style="color: var(--gray);"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></small>
                        </td>
                        <td>
                            <div class="action-group">
                                <!-- Voir le profil -->
                                <a href="index.php?action=view_user_profile&id=<?php echo $user['id']; ?>&from=users"
                                   class="btn-action btn-view"
                                   title="Voir le profil">
                                    Voir profil
                                </a>

                                <!-- Bloquer/Débloquer -->
                                <?php if($user['status'] == 'active'): ?>
                                    <a href="index.php?action=block_user&id=<?php echo $user['id']; ?>&from=users"
                                       class="btn-action btn-block"
                                       onclick="return confirm('Bloquer cet utilisateur ?')"
                                       title="Bloquer">
                                        Bloquer
                                    </a>
                                <?php else: ?>
                                    <a href="index.php?action=unblock_user&id=<?php echo $user['id']; ?>&from=users"
                                       class="btn-action btn-unblock"
                                       onclick="return confirm('Débloquer cet utilisateur ?')"
                                       title="Débloquer">
                                        Débloquer
                                    </a>
                                <?php endif; ?>


                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if(isset($pagination) && $pagination['total_pages'] > 1): ?>
        <div class="pagination-wrapper">
            <?php if($pagination['current_page'] > 1): ?>
                <a href="index.php?action=admin_users&page=<?php echo $pagination['current_page'] - 1; ?><?php echo isset($pagination['search']) ? '&search=' . urlencode($pagination['search']) : ''; ?>" 
                   class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Précédent
                </a>
            <?php endif; ?>
            
            <div class="pagination-info">
                <span>Page <strong><?php echo $pagination['current_page']; ?></strong> sur <strong><?php echo $pagination['total_pages']; ?></strong></span>
                <small><?php echo $pagination['total_users']; ?> utilisateur(s) au total</small>
            </div>
            
            <?php if($pagination['current_page'] < $pagination['total_pages']): ?>
                <a href="index.php?action=admin_users&page=<?php echo $pagination['current_page'] + 1; ?><?php echo isset($pagination['search']) ? '&search=' . urlencode($pagination['search']) : ''; ?>" 
                   class="pagination-btn">
                    Suivant <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<style>
/* =========================================================
   STYLES POUR LA PAGE DE GESTION DES UTILISATEURS
   Design moderne, fluide et professionnel
   ========================================================= */

/* Avatar utilisateur */
.user-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--pistachio-soft);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.user-avatar:hover {
    transform: scale(1.1);
    border-color: var(--pistachio);
    box-shadow: 0 4px 16px rgba(147, 197, 114, 0.3);
}

.user-avatar-placeholder {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--pistachio), var(--pistachio-dark));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.user-avatar-placeholder:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 16px rgba(147, 197, 114, 0.3);
}

/* Info utilisateur */
.user-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.user-info strong {
    color: var(--dark);
    font-size: 0.95rem;
}

/* Formulaire de rôle inline */
.role-form-inline {
    display: inline-block;
}

.role-selector {
    padding: 10px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 0.9rem;
    cursor: pointer;
    background: white;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-family: inherit;
    color: var(--dark);
    min-width: 160px;
    font-weight: 500;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.role-selector:hover:not(:disabled) {
    border-color: var(--pistachio);
    background: var(--pistachio-soft);
    box-shadow: 0 4px 12px rgba(147, 197, 114, 0.15);
}

.role-selector:focus {
    outline: none;
    border-color: var(--pistachio);
    box-shadow: 0 0 0 4px rgba(147, 197, 114, 0.1);
}

.role-selector:disabled {
    background: #f5f5f5;
    cursor: not-allowed;
    opacity: 0.5;
    border-color: #e0e0e0;
}

/* Status pills modernes */
.status-pill {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pill.status-active {
    background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
    color: #2e7d32;
}

.status-pill.status-blocked {
    background: linear-gradient(135deg, #ffebee, #ffcdd2);
    color: #c62828;
}

/* Groupe d'actions */
.action-group {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}

/* Boutons d'action modernes */
.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: none;
    cursor: pointer;
    font-family: inherit;
    white-space: nowrap;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
}

.btn-action:active {
    transform: translateY(0);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
}

/* Variantes de boutons - Couleurs simples */
.btn-view {
    background: var(--pistachio);
    color: white;
}

.btn-view:hover {
    background: var(--pistachio-dark);
}

.btn-block {
    background: #ffa502;
    color: white;
}

.btn-block:hover {
    background: #e8930a;
}

.btn-unblock {
    background: #2ed573;
    color: white;
}

.btn-unblock:hover {
    background: #26b861;
}

/* Pagination moderne */
.pagination-wrapper {
    margin-top: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 25px;
    background: linear-gradient(135deg, var(--gray-light), white);
    border-radius: 12px;
    border-top: 2px solid var(--pistachio-soft);
}

.pagination-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 10px;
    background: white;
    color: var(--pistachio-dark);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    border: 2px solid var(--pistachio-soft);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.pagination-btn:hover {
    background: var(--pistachio);
    color: white;
    border-color: var(--pistachio);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(147, 197, 114, 0.3);
}

.pagination-info {
    text-align: center;
    flex: 1;
}

.pagination-info span {
    display: block;
    color: var(--dark);
    font-size: 0.95rem;
    font-weight: 500;
    margin-bottom: 4px;
}

.pagination-info strong {
    color: var(--pistachio-dark);
}

.pagination-info small {
    display: block;
    color: var(--gray);
    font-size: 0.85rem;
}

/* Amélioration du tableau */
.admin-table tbody tr {
    transition: all 0.2s ease;
}

.admin-table tbody tr:hover {
    background: linear-gradient(to right, var(--pistachio-soft), transparent);
    transform: translateX(4px);
}

/* Responsive amélioré */
@media (max-width: 1200px) {
    .action-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .role-selector {
        min-width: 140px;
        font-size: 0.85rem;
        padding: 8px 12px;
    }
    
    .user-avatar,
    .user-avatar-placeholder {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
    
    .btn-action {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
    
    .pagination-wrapper {
        flex-direction: column;
        gap: 15px;
    }
    
    .pagination-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .admin-table {
        font-size: 0.8rem;
    }
    
    .admin-table th,
    .admin-table td {
        padding: 10px;
    }
}
</style>

<?php include 'views/BackOffice/layouts/footer.php'; ?>