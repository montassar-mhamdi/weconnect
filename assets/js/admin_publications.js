// =========================================================
// WECONNECT ADMIN - Gestion des Publications
// Validation JavaScript pour le CRUD
// =========================================================

document.addEventListener('DOMContentLoaded', function() {
    // Prévisualisation d'image
    const imageInput = document.getElementById('image');
    const imagePreview = document.getElementById('image-preview-admin');
    const previewImg = document.getElementById('preview-img');
    
    if(imageInput && imagePreview && previewImg) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                // Validation du type de fichier
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if(!allowedTypes.includes(file.type)) {
                    showValidationMessage('image', 'Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF', false);
                    imageInput.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }
                
                // Validation de la taille (5MB max)
                if(file.size > 5242880) {
                    showValidationMessage('image', 'L\'image ne peut pas dépasser 5MB', false);
                    imageInput.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.style.display = 'block';
                    showValidationMessage('image', '', true);
                };
                reader.readAsDataURL(file);
            } else {
                imagePreview.style.display = 'none';
            }
        });
    }
    
    // Validation en temps réel
    const contentInput = document.getElementById('content');
    if(contentInput) {
        contentInput.addEventListener('input', function() {
            validateContent();
        });
    }
    
    const userIdSelect = document.getElementById('user_id');
    if(userIdSelect) {
        userIdSelect.addEventListener('change', function() {
            validateUserId();
        });
    }
});

// Fonction pour afficher/masquer le formulaire avec animation
function showCreateForm() {
    const formPanel = document.getElementById('post-form-panel');
    if(formPanel) {
        formPanel.style.display = 'block';
        formPanel.style.opacity = '0';
        formPanel.style.transform = 'translateY(-30px)';
        
        // Animation d'apparition
        setTimeout(() => {
            formPanel.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
            formPanel.style.opacity = '1';
            formPanel.style.transform = 'translateY(0)';
        }, 10);
        
        formPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        document.getElementById('form-title').textContent = 'Créer une publication';
        document.getElementById('post-form').reset();
        document.getElementById('post_id').value = '';
        document.getElementById('image-preview-admin').style.display = 'none';
        clearAllValidationMessages();
    }
}

function hideCreateForm() {
    const formPanel = document.getElementById('post-form-panel');
    if(formPanel) {
        formPanel.style.transition = 'all 0.3s ease-in';
        formPanel.style.opacity = '0';
        formPanel.style.transform = 'translateY(-20px)';
        
        setTimeout(() => {
            formPanel.style.display = 'none';
            document.getElementById('post-form').reset();
            clearAllValidationMessages();
        }, 300);
    }
}

// Validation complète du formulaire
function validatePostForm(event) {
    let isValid = true;
    
    // Valider l'utilisateur
    if(!validateUserId()) {
        isValid = false;
    }
    
    // Valider le contenu
    if(!validateContent()) {
        isValid = false;
    }
    
    // Valider l'image si fournie
    const imageInput = document.getElementById('image');
    if(imageInput && imageInput.files.length > 0) {
        if(!validateImage()) {
            isValid = false;
        }
    }
    
    if(!isValid) {
        event.preventDefault();
        return false;
    }
    
    return true;
}

// Validation de l'utilisateur
function validateUserId() {
    const userIdSelect = document.getElementById('user_id');
    if(!userIdSelect) return true;
    
    const userId = userIdSelect.value;
    
    if(!userId || userId === '') {
        showValidationMessage('user_id', 'Veuillez sélectionner un utilisateur', false);
        userIdSelect.classList.add('error');
        userIdSelect.classList.remove('success');
        return false;
    }
    
    showValidationMessage('user_id', '', true);
    userIdSelect.classList.remove('error');
    userIdSelect.classList.add('success');
    return true;
}

// Validation du contenu
function validateContent() {
    const contentInput = document.getElementById('content');
    if(!contentInput) return true;
    
    const content = contentInput.value.trim();
    
    if(!content || content === '') {
        showValidationMessage('content', 'Le contenu est requis', false);
        contentInput.classList.add('error');
        contentInput.classList.remove('success');
        return false;
    }
    
    if(content.length < 3) {
        showValidationMessage('content', 'Le contenu doit contenir au moins 3 caractères', false);
        contentInput.classList.add('error');
        contentInput.classList.remove('success');
        return false;
    }
    
    if(content.length > 5000) {
        showValidationMessage('content', 'Le contenu ne peut pas dépasser 5000 caractères', false);
        contentInput.classList.add('error');
        contentInput.classList.remove('success');
        return false;
    }
    
    showValidationMessage('content', '', true);
    contentInput.classList.remove('error');
    contentInput.classList.add('success');
    return true;
}

// Validation de l'image
function validateImage() {
    const imageInput = document.getElementById('image');
    if(!imageInput || !imageInput.files || imageInput.files.length === 0) {
        return true; // L'image est optionnelle
    }
    
    const file = imageInput.files[0];
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    
    if(!allowedTypes.includes(file.type)) {
        showValidationMessage('image', 'Type de fichier non autorisé. Formats acceptés: JPG, PNG, GIF', false);
        imageInput.classList.add('error');
        imageInput.classList.remove('success');
        return false;
    }
    
    if(file.size > 5242880) {
        showValidationMessage('image', 'L\'image ne peut pas dépasser 5MB', false);
        imageInput.classList.add('error');
        imageInput.classList.remove('success');
        return false;
    }
    
    showValidationMessage('image', '', true);
    imageInput.classList.remove('error');
    imageInput.classList.add('success');
    return true;
}

// Afficher un message de validation
function showValidationMessage(fieldId, message, isValid) {
    const messageElement = document.getElementById(fieldId + '_message');
    if(messageElement) {
        messageElement.textContent = message;
        messageElement.className = 'validation-message ' + (isValid ? 'success' : 'error');
        if(!message) {
            messageElement.style.display = 'none';
        } else {
            messageElement.style.display = 'block';
        }
    }
}

// Effacer tous les messages de validation
function clearAllValidationMessages() {
    const messages = document.querySelectorAll('.validation-message');
    messages.forEach(function(msg) {
        msg.textContent = '';
        msg.style.display = 'none';
    });
    
    const inputs = document.querySelectorAll('.admin-input');
    inputs.forEach(function(input) {
        input.classList.remove('error', 'success');
    });
}

// Recherche dans le tableau
const searchInput = document.getElementById('search-posts');
if(searchInput) {
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const tableRows = document.querySelectorAll('.admin-table tbody tr');
        
        tableRows.forEach(function(row) {
            const text = row.textContent.toLowerCase();
            if(text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Si on est sur la page d'édition, valider au chargement
if(document.getElementById('post-form') && document.getElementById('post_id') && document.getElementById('post_id').value) {
    // On est en mode édition, valider les champs existants
    document.addEventListener('DOMContentLoaded', function() {
        validateUserId();
        validateContent();
    });
}

