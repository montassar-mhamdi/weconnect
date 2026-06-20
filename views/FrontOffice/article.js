document.addEventListener('DOMContentLoaded', function() {
    // Récupération des données PHP
    const articleData = document.getElementById('articleData');
    const articleId = parseInt(articleData.dataset.id);
    const currentUrl = articleData.dataset.url;
    const articleDescription = articleData.dataset.description;

    // ===========================================
    // Animation d'apparition du contenu
    // ===========================================
    const content = document.querySelector('.article-content');
    if (content) {
        content.style.opacity = '0';
        content.style.transform = 'translateY(20px)';
        content.style.transition = 'all 0.6s ease';
        setTimeout(() => {
            content.style.opacity = '1';
            content.style.transform = 'translateY(0)';
        }, 300);
    }

    // ===========================================
    // Statistiques (lecture / partage)
    // ===========================================
    let readTracked = false;

    function updateLocalCounter(elementId) {
        const el = document.getElementById(elementId);
        if (!el) return;
        const current = parseInt(el.textContent.trim() || '0', 10);
        el.textContent = current + 1;
    }

    function incrementStat(type) {
        fetch('update_stats.php?id=' + articleId + '&type=' + encodeURIComponent(type))
            .then(() => {
                if (type === 'share') updateLocalCounter('shareCount');
                else if (type === 'read') updateLocalCounter('readCount');
            })
            .catch(err => console.error('Erreur stats : ', err));
    }

    // Incrémenter lecture en scroll
    window.addEventListener('scroll', function() {
        if (readTracked) return;
        const scrollPosition = window.innerHeight + window.scrollY;
        const pageHeight = document.body.offsetHeight;
        if (scrollPosition >= pageHeight - 200) {
            readTracked = true;
            incrementStat('read');
        }
    });

    // ===========================================
    // Partage et copier lien
    // ===========================================
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        } else {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.left = "-999999px";
            textArea.style.top = "-999999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            return new Promise((res, rej) => {
                document.execCommand('copy') ? res() : rej();
                textArea.remove();
            });
        }
    }

    function showShareSuccess() {
        const successMessage = document.getElementById('shareSuccessMessage');
        if (!successMessage) return;
        successMessage.style.display = 'block';
        setTimeout(() => { successMessage.style.display = 'none'; }, 3000);
    }

    // Boutons copier lien
    const copyLinkBtn = document.getElementById('copyLinkBtn');
    if (copyLinkBtn) {
        copyLinkBtn.addEventListener('click', () => {
            copyToClipboard(currentUrl)
                .then(() => { showShareSuccess(); incrementStat('share'); })
                .catch(err => console.error(err));
        });
    }

    const modalCopyLinkBtn = document.getElementById('modalCopyLinkBtn');
    if (modalCopyLinkBtn) {
        modalCopyLinkBtn.addEventListener('click', () => {
            copyToClipboard(currentUrl)
                .then(() => { 
                    showShareSuccess(); 
                    incrementStat('share'); 
                    const shareModal = bootstrap.Modal.getInstance(document.getElementById('shareModal'));
                    if (shareModal) shareModal.hide();
                })
                .catch(err => console.error(err));
        });
    }

    // Boutons réseaux sociaux
    document.querySelectorAll('.share-btn.twitter, .share-btn.facebook, .share-btn.linkedin, .share-btn.whatsapp, .share-btn.email')
        .forEach(btn => btn.addEventListener('click', () => incrementStat('share')));

    // Modal partage
    const shareMoreBtn = document.getElementById('shareMoreBtn');
    if (shareMoreBtn) {
        shareMoreBtn.addEventListener('click', () => {
            const shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
            shareModal.show();
        });
    }

    // Checkbox inclure description
    const includeDescriptionCheckbox = document.getElementById('includeDescription');
    if (includeDescriptionCheckbox) {
        includeDescriptionCheckbox.addEventListener('change', function() {
            const shareUrlInput = document.getElementById('shareUrl');
            if (!shareUrlInput) return;
            shareUrlInput.value = this.checked ? `${currentUrl}\n\n${articleDescription}` : currentUrl;
        });
    }

    // ===========================================
    // Validation et compteurs de caractères
    // ===========================================
    // ... (tout ton code de validation, compteur, reply form, etc.)
});
// ===========================================
// VALIDATION DES FORMULAIRES
// ===========================================

document.addEventListener('DOMContentLoaded', function() {
    // Validation du formulaire principal
    const commentForm = document.getElementById('commentForm');
    if (commentForm) {
        commentForm.addEventListener('submit', function(e) {
            if (!validateMainForm()) {
                e.preventDefault();
                return false;
            }
        });
    }

    // Validation des formulaires de réponse
    setupReplyForms();
    
    // Gestionnaires pour les compteurs de caractères
    setupCharacterCounters();
});

// ===========================================
// FONCTIONS DE VALIDATION
// ===========================================

function validateMainForm() {
    const nameInput = document.getElementById('name');
    const commentInput = document.getElementById('comment');
    const emailInput = document.getElementById('email');
    
    // Réinitialiser les styles d'erreur
    resetErrorStyles([nameInput, commentInput, emailInput]);
    
    let isValid = true;
    
    // Validation du nom
    if (!nameInput.value.trim()) {
        showError(nameInput, "Le nom est obligatoire");
        isValid = false;
    } else if (nameInput.value.trim().length < 2) {
        showError(nameInput, "Le nom doit contenir au moins 2 caractères");
        isValid = false;
    } else if (nameInput.value.trim().length > 50) {
        showError(nameInput, "Le nom ne peut pas dépasser 50 caractères");
        isValid = false;
    }
    
    // Validation du commentaire
    if (!commentInput.value.trim()) {
        showError(commentInput, "Le commentaire est obligatoire");
        isValid = false;
    } else if (commentInput.value.trim().length < 5) {
        showError(commentInput, "Le commentaire doit contenir au moins 5 caractères");
        isValid = false;
    } else if (commentInput.value.trim().length > 500) {
        showError(commentInput, "Le commentaire ne peut pas dépasser 500 caractères");
        isValid = false;
    }
    
    // Validation de l'email (optionnel)
    if (emailInput.value.trim() && !isValidEmail(emailInput.value)) {
        showError(emailInput, "Format d'email invalide");
        isValid = false;
    }
    
    // Afficher un message d'erreur général si besoin
    if (!isValid) {
        showNotification("Veuillez corriger les erreurs dans le formulaire", "error");
    }
    
    return isValid;
}

function validateReplyForm(form) {
    const nameInput = form.querySelector('input[name="reply_name"]');
    const commentInput = form.querySelector('textarea[name="reply_comment"]');
    
    // Réinitialiser les styles d'erreur
    resetErrorStyles([nameInput, commentInput]);
    
    let isValid = true;
    
    // Validation du nom
    if (!nameInput.value.trim()) {
        showError(nameInput, "Le nom est obligatoire");
        isValid = false;
    } else if (nameInput.value.trim().length < 2) {
        showError(nameInput, "Le nom doit contenir au moins 2 caractères");
        isValid = false;
    }
    
    // Validation du commentaire
    if (!commentInput.value.trim()) {
        showError(commentInput, "La réponse est obligatoire");
        isValid = false;
    } else if (commentInput.value.trim().length < 5) {
        showError(commentInput, "La réponse doit contenir au moins 5 caractères");
        isValid = false;
    } else if (commentInput.value.trim().length > 500) {
        showError(commentInput, "La réponse ne peut pas dépasser 500 caractères");
        isValid = false;
    }
    
    return isValid;
}

// ===========================================
// FONCTIONS UTILITAIRES
// ===========================================

function showError(input, message) {
    // Ajouter une classe d'erreur
    input.classList.add('is-invalid');
    
    // Créer ou mettre à jour le message d'erreur
    let errorDiv = input.parentElement.querySelector('.invalid-feedback');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        input.parentElement.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    
    // Scroll vers le premier champ en erreur
    if (!window.scrolledToError) {
        input.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.scrolledToError = true;
    }
}

function resetErrorStyles(inputs) {
    window.scrolledToError = false;
    inputs.forEach(input => {
        if (input) {
            input.classList.remove('is-invalid');
            const errorDiv = input.parentElement.querySelector('.invalid-feedback');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
    });
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function showNotification(message, type = 'error') {
    // Créer une notification temporaire
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'error' ? 'danger' : 'success'} 
                            position-fixed top-0 start-50 translate-middle-x mt-3 
                            z-index-1050 alert-dismissible fade show`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// ===========================================
// SETUP DES FORMULAIRES DE RÉPONSE
// ===========================================

function setupReplyForms() {
    // Gestionnaire pour le bouton "Répondre"
    document.querySelectorAll('.reply-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const commentId = this.dataset.commentId;
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            
            // Afficher/masquer le formulaire de réponse
            if (replyForm.style.display === 'none' || !replyForm.style.display) {
                replyForm.style.display = 'block';
                replyForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                replyForm.style.display = 'none';
            }
        });
    });
    
    // Gestionnaire pour le bouton "Annuler" dans les réponses
    document.querySelectorAll('.cancel-reply').forEach(btn => {
        btn.addEventListener('click', function() {
            const replyForm = this.closest('.reply-form');
            replyForm.style.display = 'none';
        });
    });
    
    // Validation des formulaires de réponse
    document.querySelectorAll('.reply-form form').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateReplyForm(this)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

// ===========================================
// COMPTEUR DE CARACTÈRES
// ===========================================

function setupCharacterCounters() {
    // Pour le commentaire principal
    const mainComment = document.getElementById('comment');
    const mainCounter = document.querySelector('#commentForm .character-counter');
    
    if (mainComment && mainCounter) {
        mainComment.addEventListener('input', function() {
            updateCharacterCounter(this, mainCounter);
        });
        // Initialiser le compteur
        updateCharacterCounter(mainComment, mainCounter);
    }
    
    // Pour les réponses
    document.querySelectorAll('textarea[name="reply_comment"]').forEach(textarea => {
        const counter = textarea.closest('.col-12').querySelector('.character-counter');
        if (counter) {
            textarea.addEventListener('input', function() {
                updateCharacterCounter(this, counter);
            });
            // Initialiser le compteur
            updateCharacterCounter(textarea, counter);
        }
    });
}

function updateCharacterCounter(textarea, counterElement) {
    const currentLength = textarea.value.length;
    const maxLength = textarea.getAttribute('maxlength') || 500;
    counterElement.textContent = `${currentLength}/${maxLength} caractères`;
    
    // Changer la couleur si proche de la limite
    if (currentLength > maxLength * 0.9) {
        counterElement.style.color = '#dc3545';
    } else if (currentLength > maxLength * 0.75) {
        counterElement.style.color = '#fd7e14';
    } else {
        counterElement.style.color = '#6c757d';
    }
}

// ===========================================
// FONCTIONS DE PARTAGE (si vous en avez besoin)
// ===========================================

// Copier le lien dans le presse-papier
document.getElementById('copyLinkBtn')?.addEventListener('click', function() {
    const currentUrl = window.location.href;
    navigator.clipboard.writeText(currentUrl).then(() => {
        const successMsg = document.getElementById('shareSuccessMessage');
        if (successMsg) {
            successMsg.style.display = 'block';
            setTimeout(() => {
                successMsg.style.display = 'none';
            }, 3000);
        }
    });
});

// Ouvrir le modal de partage
document.getElementById('shareMoreBtn')?.addEventListener('click', function() {
    const shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
    shareModal.show();
});