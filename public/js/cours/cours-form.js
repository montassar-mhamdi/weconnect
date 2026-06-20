document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-cours-form]');
  if (!form) {
    return;
  }

  // Configuration des champs
  const fields = {
    titre: {
      input: document.getElementById('titre'),
      counter: document.querySelector('[data-counter-for="titre"]'),
      error: document.querySelector('[data-error-for="titre"]'),
      min: 5,
      max: 150,
      validator: (value) => {
        if (!value || value.trim().length === 0) {
          return 'Le titre est requis';
        }
        if (value.trim().length < 5) {
          return 'Le titre doit contenir au moins 5 caractères';
        }
        if (value.length > 150) {
          return 'Le titre ne peut pas dépasser 150 caractères';
        }
        return '';
      }
    },
    description: {
      input: document.getElementById('description'),
      counter: document.querySelector('[data-counter-for="description"]'),
      error: document.querySelector('[data-error-for="description"]'),
      min: 20,
      max: 500,
      validator: (value) => {
        if (!value || value.trim().length === 0) {
          return 'La description est requise';
        }
        if (value.trim().length < 20) {
          return 'La description doit contenir au moins 20 caractères';
        }
        if (value.length > 500) {
          return 'La description doit contenir entre 20 et 500 caractères';
        }
        return '';
      }
    },
    contenu_textuel: {
      input: document.getElementById('contenu_textuel'),
      counter: document.querySelector('[data-counter-for="contenu_textuel"]'),
      error: document.querySelector('[data-error-for="contenu_textuel"]'),
      min: 0,
      max: 5000,
      validator: (value) => {
        if (value.length > 5000) {
          return 'Le contenu ne peut pas dépasser 5000 caractères';
        }
        return '';
      }
    },
    fichier_pdf: {
      input: document.getElementById('fichier_pdf'),
      error: document.querySelector('[data-error-for="fichier_pdf"]'),
      validator: (file) => {
        if (!file) return '';
        const maxSize = 10 * 1024 * 1024; // 10 Mo
        if (file.size > maxSize) {
          return 'Veuillez sélectionner un fichier PDF valide (taille maximale : 10 Mo)';
        }
        if (file.type !== 'application/pdf') {
          return 'Veuillez sélectionner un fichier PDF valide (taille maximale : 10 Mo)';
        }
        return '';
      }
    },
    fichier_video: {
      input: document.getElementById('fichier_video'),
      error: document.querySelector('[data-error-for="fichier_video"]'),
      validator: (file) => {
        if (!file) return '';
        const maxSize = 100 * 1024 * 1024; // 100 Mo
        const allowedTypes = ['video/mp4', 'video/avi', 'video/quicktime', 'video/webm'];
        if (file.size > maxSize) {
          return 'Le fichier vidéo est trop volumineux (max: 100 Mo)';
        }
        if (!allowedTypes.includes(file.type)) {
          return 'Format vidéo non autorisé (MP4, AVI, MOV, WebM)';
        }
        return '';
      }
    },
    lien_video: {
      input: document.getElementById('lien_video'),
      error: document.querySelector('[data-error-for="lien_video"]'),
      validator: (value) => {
        if (!value || value.trim().length === 0) return '';
        if (!value.match(/^https?:\/\//)) {
          return 'Veuillez saisir une URL valide (ex: https://youtube.com/watch?v=...)';
        }
        const allowedDomains = ['youtube.com', 'youtu.be', 'vimeo.com', 'dailymotion.com'];
        const url = new URL(value);
        const domain = url.hostname;
        const isAllowed = allowedDomains.some(d => domain.includes(d));
        if (!isAllowed) {
          return 'Seuls les liens YouTube, Vimeo et Dailymotion sont autorisés';
        }
        return '';
      }
    }
  };

  function showError(fieldName, message) {
    const field = fields[fieldName];
    if (!field) return;
    
    const input = field.input;
    const errorTarget = field.error;
    
    if (message) {
      input.classList.add('error');
      if (errorTarget) {
        errorTarget.textContent = message;
      }
    } else {
      input.classList.remove('error');
      if (errorTarget) {
        errorTarget.textContent = '';
      }
    }
  }

  function updateCounter(fieldName) {
    const field = fields[fieldName];
    if (!field || !field.counter) return;
    
    const input = field.input;
    const length = input.value.length;
    const max = field.max;
    
    field.counter.textContent = `${length} / ${max}`;
    
    // Mise à jour des classes CSS
    field.counter.classList.remove('warning', 'danger', 'success');
    if (length === 0) {
      // Pas de classe
    } else if (length < field.min) {
      field.counter.classList.add('warning');
    } else if (max - length < 50) {
      field.counter.classList.add('warning');
    } else if (max - length < 10) {
      field.counter.classList.add('danger');
    } else {
      field.counter.classList.add('success');
    }
  }

  function validateField(fieldName) {
    const field = fields[fieldName];
    if (!field) return true;
    
    const input = field.input;
    let value = input.value;
    
    // Pour les fichiers
    if (input.type === 'file') {
      const file = input.files[0];
      const error = field.validator(file);
      showError(fieldName, error);
      return !error;
    }
    
    // Pour les champs texte
    const error = field.validator(value);
    showError(fieldName, error);
    return !error;
  }

  // Initialisation des compteurs
  Object.keys(fields).forEach(fieldName => {
    const field = fields[fieldName];
    if (!field || !field.input) return;
    
    const input = field.input;
    
    // Compteurs pour les champs texte
    if (field.counter) {
      updateCounter(fieldName);
      
      input.addEventListener('input', () => {
        updateCounter(fieldName);
        if (field.error && field.error.textContent) {
          showError(fieldName, '');
        }
      });
    }
    
    // Validation au blur
    input.addEventListener('blur', () => {
      if (input.value.length > 0 || input.type === 'file') {
        validateField(fieldName);
      }
    });
    
    // Validation en temps réel pour les fichiers
    if (input.type === 'file') {
      input.addEventListener('change', () => {
        validateField(fieldName);
      });
    }
    
    // Validation en temps réel pour les champs texte
    if (input.type === 'text' || input.tagName === 'TEXTAREA') {
      input.addEventListener('input', () => {
        if (field.error && field.error.textContent) {
          showError(fieldName, '');
        }
      });
    }
  });

  // Validation du formulaire lors de la soumission
  form.addEventListener('submit', (event) => {
    let isFormValid = true;
    
    Object.keys(fields).forEach(fieldName => {
      const isValid = validateField(fieldName);
      if (!isValid) {
        isFormValid = false;
      }
    });
    
    if (!isFormValid) {
      event.preventDefault();
      
      const firstError = form.querySelector('.error');
      if (firstError) {
        firstError.scrollIntoView({ 
          behavior: 'smooth', 
          block: 'center' 
        });
        firstError.focus();
      }
      
      return false;
    }
    
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      submitBtn.classList.add('loading');
      submitBtn.disabled = true;
    }
  });

  console.log('✅ Formulaire de cours initialisé');
});

