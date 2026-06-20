// ==========================================
// DOM READY - Initialize validation when page loads
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    // Check which form exists on the page and initialize its validation
    if (document.getElementById('registerForm')) {
        initRegisterValidation();
    }
    if (document.getElementById('editProfileForm')) {
        initEditProfileValidation();
    }
    if (document.getElementById('changePasswordForm')) {
        initChangePasswordValidation();
    }
    if (document.getElementById('loginForm')) {
        initLoginValidation();
    }
});

// ==========================================
// VALIDATION FUNCTIONS
// ==========================================

// Validate Email Format
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Validate Phone (Only Numbers)
function validatePhone(phone) {
    const phoneRegex = /^\d+$/;
    return phoneRegex.test(phone);
}

// Validate Name (Letters and Spaces Only)
function validateName(name) {
    const nameRegex = /^[a-zA-ZÀ-ÿ\s]+$/;
    return nameRegex.test(name);
}

// Show Validation Message
function showValidationMessage(fieldId, message, isValid) {
    const messageElement = document.getElementById(fieldId + '_message');
    const inputElement = document.getElementById(fieldId);
    
    if (messageElement) {
        messageElement.textContent = message;
        messageElement.className = 'validation-message ' + (isValid ? 'success' : 'error');
    }
    
    if (inputElement) {
        inputElement.className = inputElement.className.replace(/\s*(error|success)/g, '');
        if (message !== '') {
            inputElement.className += ' ' + (isValid ? 'success' : 'error');
        }
    }
}

// Clear Validation Message
function clearValidationMessage(fieldId) {
    const messageElement = document.getElementById(fieldId + '_message');
    const inputElement = document.getElementById(fieldId);
    
    if (messageElement) {
        messageElement.textContent = '';
        messageElement.className = 'validation-message';
    }
    
    if (inputElement) {
        inputElement.className = inputElement.className.replace(/\s*(error|success)/g, '');
    }
}

// Validate File Size and Type
function validateFile(file) {
    if (!file) return { valid: true, message: '' };
    
    const maxSize = 2 * 1024 * 1024; // 2MB
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    
    if (file.size > maxSize) {
        return { valid: false, message: 'File size must be less than 2MB' };
    }
    
    if (!allowedTypes.includes(file.type)) {
        return { valid: false, message: 'Only JPG, PNG, and GIF files are allowed' };
    }
    
    return { valid: true, message: 'File is valid' };
}

// Preview Image
function previewImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('preview-image');
            const placeholder = document.getElementById('preview-placeholder');
            
            if (preview) {
                preview.src = e.target.result;
            } else if (placeholder) {
                placeholder.outerHTML = '<img src="' + e.target.result + '" alt="Profile Picture" id="preview-image" style="width: 200px; height: 200px; border-radius: 50%; object-fit: cover; border: 4px solid #667eea;">';
            }
        }
        reader.readAsDataURL(file);
    }
}


// ==========================================
// REGISTER FORM VALIDATION
// ==========================================
function initRegisterValidation() {
    const form = document.getElementById('registerForm');
    if (!form) return;
    
    const userTypeField = document.getElementById('user_type');
    const firstNameField = document.getElementById('first_name');
    const lastNameField = document.getElementById('last_name');
    const emailField = document.getElementById('email');
    const phoneField = document.getElementById('phone');
    const profilePictureField = document.getElementById('profile_picture');
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    // User Type validation
    userTypeField.addEventListener('change', function() {
        if (this.value === '') {
            showValidationMessage('user_type', '⚠️ Veuillez sélectionner un type d\'utilisateur.', false);
        } else {
            showValidationMessage('user_type', '✓ Type d\'utilisateur sélectionné', true);
        }
    });
    
    // First Name validation
    firstNameField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            showValidationMessage('first_name', '⚠️ Le prénom est requis. Veuillez entrer votre prénom.', false);
        } else if (!validateName(value)) {
            showValidationMessage('first_name', '❌ Format invalide. Le prénom ne peut contenir que des lettres et des espaces. Corrigez les caractères spéciaux ou les chiffres.', false);
        } else if (value.length < 2) {
            showValidationMessage('first_name', '❌ Trop court. Le prénom doit contenir au moins 2 caractères. Ajoutez plus de caractères.', false);
        } else {
            showValidationMessage('first_name', '✓ Prénom valide', true);
        }
    });
    
    // Last Name validation
    lastNameField.addEventListener('input', function() {
        const selectedType = document.querySelector('input[name="account_type"]:checked').value;
        
        // Skip validation if association type
        if (selectedType === 'association') {
            clearValidationMessage('last_name');
            return;
        }
        
        const value = this.value.trim();

        if (value === '') {
            showValidationMessage('last_name', '⚠️ Le nom est requis. Veuillez entrer votre nom de famille.', false);
        } else if (!validateName(value)) {
            showValidationMessage('last_name', '❌ Format invalide. Le nom ne peut contenir que des lettres et des espaces. Supprimez les caractères spéciaux ou les chiffres.', false);
        } else if (value.length < 2) {
            showValidationMessage('last_name', '❌ Trop court. Le nom doit contenir au moins 2 caractères. Ajoutez plus de caractères.', false);
        } else {
            showValidationMessage('last_name', '✓ Nom valide', true);
        }
    });

    // Email validation
    emailField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            showValidationMessage('email', '⚠️ L\'email est requis. Veuillez entrer votre adresse email.', false);
        } else if (!validateEmail(value)) {
            showValidationMessage('email', '❌ Format email invalide. Utilisez le format: exemple@domaine.com. Vérifiez que vous avez inclus @ et un domaine valide.', false);
        } else {
            showValidationMessage('email', '✓ Email valide', true);
        }
    });
    
    // Phone validation
    phoneField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            clearValidationMessage('phone');
        } else if (!validatePhone(value)) {
            showValidationMessage('phone', '❌ Format invalide. Le numéro de téléphone ne peut contenir que des chiffres. Supprimez les lettres, espaces ou caractères spéciaux.', false);
        } else if (value.length < 8) {
            showValidationMessage('phone', '❌ Trop court. Le numéro doit contenir au moins 8 chiffres. Ajoutez ' + (8 - value.length) + ' chiffre(s) supplémentaire(s).', false);
        } else {
            showValidationMessage('phone', '✓ Numéro de téléphone valide', true);
        }
    });
    
    // Profile Picture validation
    profilePictureField.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) {
            clearValidationMessage('profile_picture');
            return;
        }
        
        const validation = validateFile(file);
        if (!validation.valid) {
            if (validation.message.includes('size')) {
                showValidationMessage('profile_picture', '❌ Fichier trop volumineux. La taille maximale est de 2MB. Compressez ou choisissez une image plus petite.', false);
            } else {
                showValidationMessage('profile_picture', '❌ Format de fichier non autorisé. Utilisez uniquement les formats JPG, PNG ou GIF.', false);
            }
            this.value = '';
        } else {
            showValidationMessage('profile_picture', '✓ Image valide', true);
            previewImage({ target: this });
        }
    });
    
    // Password validation
    passwordField.addEventListener('input', function() {
        const value = this.value;
        
        if (value === '') {
            showValidationMessage('password', '⚠️ Le mot de passe est requis. Veuillez entrer un mot de passe.', false);
        } else if (value.length < 6) {
            showValidationMessage('password', '❌ Trop court. Le mot de passe doit contenir au moins 6 caractères. Ajoutez ' + (6 - value.length) + ' caractère(s) supplémentaire(s).', false);
        } else {
            showValidationMessage('password', '✓ Mot de passe valide (minimum 6 caractères)', true);
        }
        
        // Re-validate confirm password when password changes
        if (confirmPasswordField.value !== '') {
            const confirmValue = confirmPasswordField.value;
            if (confirmValue !== value) {
                showValidationMessage('confirm_password', '❌ Les mots de passe ne correspondent pas. Vérifiez que vous avez saisi le même mot de passe dans les deux champs.', false);
            } else {
                showValidationMessage('confirm_password', '✓ Les mots de passe correspondent', true);
            }
        }
    });
    
    // Confirm Password validation
    confirmPasswordField.addEventListener('input', function() {
        const value = this.value;
        const passwordValue = passwordField.value;
        
        if (value === '') {
            showValidationMessage('confirm_password', '⚠️ Veuillez confirmer votre mot de passe en le saisissant à nouveau.', false);
        } else if (value !== passwordValue) {
            showValidationMessage('confirm_password', '❌ Les mots de passe ne correspondent pas. Assurez-vous que les deux champs contiennent exactement le même mot de passe.', false);
        } else {
            showValidationMessage('confirm_password', '✓ Les mots de passe correspondent', true);
        }
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        let isValid = true;
        const selectedType = document.querySelector('input[name="account_type"]:checked').value;

        
        // Validate User Type
        if (userTypeField.value === '') {
            showValidationMessage('user_type', '⚠️ Veuillez sélectionner un type d\'utilisateur.', false);
            isValid = false;
        }
        
        // Validate First Name
        const firstName = firstNameField.value.trim();
        if (firstName === '') {
            showValidationMessage('first_name', '⚠️ Le prénom est requis. Veuillez entrer votre prénom.', false);
            isValid = false;
        } else if (!validateName(firstName)) {
            showValidationMessage('first_name', '❌ Format invalide. Le prénom ne peut contenir que des lettres et des espaces. Corrigez les caractères spéciaux ou les chiffres.', false);
            isValid = false;
        }

        // Validate Last Name only for citizens
        if (selectedType === 'citoyen') {
            const lastName = lastNameField.value.trim();
            if (lastName === '') {
                showValidationMessage('last_name', '⚠️ Le nom est requis. Veuillez entrer votre nom de famille.', false);
                isValid = false;
            } else if (!validateName(lastName)) {
                showValidationMessage('last_name', '❌ Format invalide. Le nom ne peut contenir que des lettres et des espaces. Supprimez les caractères spéciaux ou les chiffres.', false);
                isValid = false;
            }
        }
        
        // Validate Email
        const email = emailField.value.trim();
        if (email === '') {
            showValidationMessage('email', '⚠️ L\'email est requis. Veuillez entrer votre adresse email.', false);
            isValid = false;
        } else if (!validateEmail(email)) {
            showValidationMessage('email', '❌ Format email invalide. Utilisez le format: exemple@domaine.com. Vérifiez que vous avez inclus @ et un domaine valide.', false);
            isValid = false;
        }
        
        // Validate Phone (if provided)
        const phone = phoneField.value.trim();
        if (phone !== '' && !validatePhone(phone)) {
            showValidationMessage('phone', '❌ Format invalide. Le numéro de téléphone ne peut contenir que des chiffres. Supprimez les lettres, espaces ou caractères spéciaux.', false);
            isValid = false;
        } else if (phone !== '' && phone.length < 8) {
            showValidationMessage('phone', '❌ Trop court. Le numéro doit contenir au moins 8 chiffres. Ajoutez ' + (8 - phone.length) + ' chiffre(s) supplémentaire(s).', false);
            isValid = false;
        }
        
        // Validate Password
        const password = passwordField.value;
        if (password === '') {
            showValidationMessage('password', '⚠️ Le mot de passe est requis. Veuillez entrer un mot de passe.', false);
            isValid = false;
        } else if (password.length < 6) {
            showValidationMessage('password', '❌ Trop court. Le mot de passe doit contenir au moins 6 caractères. Ajoutez ' + (6 - password.length) + ' caractère(s) supplémentaire(s).', false);
            isValid = false;
        }
        
        // Validate Confirm Password
        const confirmPassword = confirmPasswordField.value;
        if (confirmPassword === '') {
            showValidationMessage('confirm_password', '⚠️ Veuillez confirmer votre mot de passe en le saisissant à nouveau.', false);
            isValid = false;
        } else if (confirmPassword !== password) {
            showValidationMessage('confirm_password', '❌ Les mots de passe ne correspondent pas. Assurez-vous que les deux champs contiennent exactement le même mot de passe.', false);
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
}

// ==========================================
// EDIT PROFILE FORM VALIDATION
// ==========================================
function initEditProfileValidation() {
    const form = document.getElementById('editProfileForm');
    if (!form) return;
    
    const firstNameField = document.getElementById('edit_first_name');
    const lastNameField = document.getElementById('edit_last_name');
    const emailField = document.getElementById('edit_email');
    const phoneField = document.getElementById('edit_phone');
    const profilePictureField = document.getElementById('profile_picture');
    
    // First Name validation
    firstNameField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            showValidationMessage('edit_first_name', '⚠️ Le prénom est requis. Veuillez entrer votre prénom.', false);
        } else if (!validateName(value)) {
            showValidationMessage('edit_first_name', '❌ Format invalide. Le prénom ne peut contenir que des lettres et des espaces. Corrigez les caractères spéciaux ou les chiffres.', false);
        } else if (value.length < 2) {
            showValidationMessage('edit_first_name', '❌ Trop court. Le prénom doit contenir au moins 2 caractères. Ajoutez plus de caractères.', false);
        } else {
            showValidationMessage('edit_first_name', '✓ Prénom valide', true);
        }
    });
    
    // Last Name validation
    lastNameField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            showValidationMessage('edit_last_name', '⚠️ Le nom est requis. Veuillez entrer votre nom de famille.', false);
        } else if (!validateName(value)) {
            showValidationMessage('edit_last_name', '❌ Format invalide. Le nom ne peut contenir que des lettres et des espaces. Supprimez les caractères spéciaux ou les chiffres.', false);
        } else if (value.length < 2) {
            showValidationMessage('edit_last_name', '❌ Trop court. Le nom doit contenir au moins 2 caractères. Ajoutez plus de caractères.', false);
        } else {
            showValidationMessage('edit_last_name', '✓ Nom valide', true);
        }
    });
    
    // Email validation
    emailField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            showValidationMessage('edit_email', '⚠️ L\'email est requis. Veuillez entrer votre adresse email.', false);
        } else if (!validateEmail(value)) {
            showValidationMessage('edit_email', '❌ Format email invalide. Utilisez le format: exemple@domaine.com. Vérifiez que vous avez inclus @ et un domaine valide.', false);
        } else {
            showValidationMessage('edit_email', '✓ Email valide', true);
        }
    });
    
    // Phone validation
    phoneField.addEventListener('input', function() {
        const value = this.value.trim();
        
        if (value === '') {
            clearValidationMessage('edit_phone');
        } else if (!validatePhone(value)) {
            showValidationMessage('edit_phone', '❌ Format invalide. Le numéro de téléphone ne peut contenir que des chiffres. Supprimez les lettres, espaces ou caractères spéciaux.', false);
        } else if (value.length < 8) {
            showValidationMessage('edit_phone', '❌ Trop court. Le numéro doit contenir au moins 8 chiffres. Ajoutez ' + (8 - value.length) + ' chiffre(s) supplémentaire(s).', false);
        } else {
            showValidationMessage('edit_phone', '✓ Numéro de téléphone valide', true);
        }
    });
    
    // Profile Picture validation
    profilePictureField.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) {
            clearValidationMessage('profile_picture');
            return;
        }
        
        const validation = validateFile(file);
        if (!validation.valid) {
            if (validation.message.includes('size')) {
                showValidationMessage('profile_picture', '❌ Fichier trop volumineux. La taille maximale est de 2MB. Compressez ou choisissez une image plus petite.', false);
            } else {
                showValidationMessage('profile_picture', '❌ Format de fichier non autorisé. Utilisez uniquement les formats JPG, PNG ou GIF.', false);
            }
            this.value = '';
        } else {
            showValidationMessage('profile_picture', '✓ Image valide', true);
            previewImage({ target: this });
        }
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validate First Name
        const firstName = firstNameField.value.trim();
        if (firstName === '') {
            showValidationMessage('edit_first_name', '⚠️ Le prénom est requis. Veuillez entrer votre prénom.', false);
            isValid = false;
        } else if (!validateName(firstName)) {
            showValidationMessage('edit_first_name', '❌ Format invalide. Le prénom ne peut contenir que des lettres et des espaces. Corrigez les caractères spéciaux ou les chiffres.', false);
            isValid = false;
        }
        
        // Validate Last Name
        const lastName = lastNameField.value.trim();
        if (lastName === '') {
            showValidationMessage('edit_last_name', '⚠️ Le nom est requis. Veuillez entrer votre nom de famille.', false);
            isValid = false;
        } else if (!validateName(lastName)) {
            showValidationMessage('edit_last_name', '❌ Format invalide. Le nom ne peut contenir que des lettres et des espaces. Supprimez les caractères spéciaux ou les chiffres.', false);
            isValid = false;
        }
        
        // Validate Email
        const email = emailField.value.trim();
        if (email === '') {
            showValidationMessage('edit_email', '⚠️ L\'email est requis. Veuillez entrer votre adresse email.', false);
            isValid = false;
        } else if (!validateEmail(email)) {
            showValidationMessage('edit_email', '❌ Format email invalide. Utilisez le format: exemple@domaine.com. Vérifiez que vous avez inclus @ et un domaine valide.', false);
            isValid = false;
        }
        
        // Validate Phone (if provided)
        const phone = phoneField.value.trim();
        if (phone !== '' && !validatePhone(phone)) {
            showValidationMessage('edit_phone', '❌ Format invalide. Le numéro de téléphone ne peut contenir que des chiffres. Supprimez les lettres, espaces ou caractères spéciaux.', false);
            isValid = false;
        } else if (phone !== '' && phone.length < 8) {
            showValidationMessage('edit_phone', '❌ Trop court. Le numéro doit contenir au moins 8 chiffres. Ajoutez ' + (8 - phone.length) + ' chiffre(s) supplémentaire(s).', false);
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
}

// ==========================================
// CHANGE PASSWORD FORM VALIDATION
// ==========================================
function initChangePasswordValidation() {
    const form = document.getElementById('changePasswordForm');
    if (!form) return;
    
    const currentPasswordField = document.getElementById('current_password');
    const newPasswordField = document.getElementById('new_password');
    const confirmPasswordField = document.getElementById('change_confirm_password');
    
    // Current Password validation
    currentPasswordField.addEventListener('input', function() {
        const value = this.value;
        
        if (value === '') {
            showValidationMessage('current_password', '⚠️ Le mot de passe actuel est requis. Entrez votre mot de passe actuel pour confirmer votre identité.', false);
        } else {
            showValidationMessage('current_password', '✓ Mot de passe actuel saisi', true);
        }
    });
    
    // New Password validation
    newPasswordField.addEventListener('input', function() {
        const value = this.value;
        const currentValue = currentPasswordField.value;
        
        if (value === '') {
            showValidationMessage('new_password', '⚠️ Le nouveau mot de passe est requis. Veuillez entrer un nouveau mot de passe.', false);
        } else if (value.length < 6) {
            showValidationMessage('new_password', '❌ Trop court. Le nouveau mot de passe doit contenir au moins 6 caractères. Ajoutez ' + (6 - value.length) + ' caractère(s) supplémentaire(s).', false);
        } else if (value === currentValue && currentValue !== '') {
            showValidationMessage('new_password', '❌ Le nouveau mot de passe doit être différent de l\'actuel. Choisissez un mot de passe différent.', false);
        } else {
            showValidationMessage('new_password', '✓ Nouveau mot de passe valide (minimum 6 caractères)', true);
        }
        
        // Re-validate confirm password when new password changes
        if (confirmPasswordField.value !== '') {
            const confirmValue = confirmPasswordField.value;
            if (confirmValue !== value) {
                showValidationMessage('change_confirm_password', '❌ Les mots de passe ne correspondent pas. Assurez-vous que les deux champs contiennent exactement le même mot de passe.', false);
            } else {
                showValidationMessage('change_confirm_password', '✓ Les mots de passe correspondent', true);
            }
        }
    });
    
    // Confirm Password validation
    confirmPasswordField.addEventListener('input', function() {
        const value = this.value;
        const newPasswordValue = newPasswordField.value;
        
        if (value === '') {
            showValidationMessage('change_confirm_password', '⚠️ Veuillez confirmer votre nouveau mot de passe en le saisissant à nouveau.', false);
        } else if (value !== newPasswordValue) {
            showValidationMessage('change_confirm_password', '❌ Les mots de passe ne correspondent pas. Assurez-vous que les deux champs contiennent exactement le même mot de passe.', false);
        } else {
            showValidationMessage('change_confirm_password', '✓ Les mots de passe correspondent', true);
        }
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validate Current Password
        const currentPassword = currentPasswordField.value;
        if (currentPassword === '') {
            showValidationMessage('current_password', '⚠️ Le mot de passe actuel est requis. Entrez votre mot de passe actuel pour confirmer votre identité.', false);
            isValid = false;
        }
        
        // Validate New Password
        const newPassword = newPasswordField.value;
        if (newPassword === '') {
            showValidationMessage('new_password', '⚠️ Le nouveau mot de passe est requis. Veuillez entrer un nouveau mot de passe.', false);
            isValid = false;
        } else if (newPassword.length < 6) {
            showValidationMessage('new_password', '❌ Trop court. Le nouveau mot de passe doit contenir au moins 6 caractères. Ajoutez ' + (6 - newPassword.length) + ' caractère(s) supplémentaire(s).', false);
            isValid = false;
        } else if (newPassword === currentPassword) {
            showValidationMessage('new_password', '❌ Le nouveau mot de passe doit être différent de l\'actuel. Choisissez un mot de passe différent.', false);
            isValid = false;
        }
        
        // Validate Confirm Password
        const confirmPassword = confirmPasswordField.value;
        if (confirmPassword === '') {
            showValidationMessage('change_confirm_password', '⚠️ Veuillez confirmer votre nouveau mot de passe en le saisissant à nouveau.', false);
            isValid = false;
        } else if (confirmPassword !== newPassword) {
            showValidationMessage('change_confirm_password', '❌ Les mots de passe ne correspondent pas. Assurez-vous que les deux champs contiennent exactement le même mot de passe.', false);
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
}

