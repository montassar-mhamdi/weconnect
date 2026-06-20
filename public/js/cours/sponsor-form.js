document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-sponsor-form]');
  if (!form) {
    return;
  }

  const fields = {
    proposition: {
      input: document.getElementById('proposition'),
      counter: document.querySelector('[data-counter-for="proposition"]'),
      error: document.querySelector('[data-error-for="proposition"]'),
      min: 50,
      max: 2000,
      validator: (value) => {
        if (!value || value.trim().length === 0) {
          return 'Ce champ est requis';
        }
        if (value.trim().length < 50) {
          return 'Votre demande doit contenir au moins 50 caractères pour expliquer votre proposition';
        }
        if (value.length > 2000) {
          return 'Le texte ne peut pas dépasser 2000 caractères';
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
    const value = input.value;
    const error = field.validator(value);
    showError(fieldName, error);
    return !error;
  }

  // Initialisation
  Object.keys(fields).forEach(fieldName => {
    const field = fields[fieldName];
    if (!field || !field.input) return;
    
    const input = field.input;
    
    if (field.counter) {
      updateCounter(fieldName);
      
      input.addEventListener('input', () => {
        updateCounter(fieldName);
        if (field.error && field.error.textContent) {
          showError(fieldName, '');
        }
      });
    }
    
    input.addEventListener('blur', () => {
      if (input.value.length > 0) {
        validateField(fieldName);
      }
    });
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
  });

  console.log('✅ Formulaire de sponsor initialisé');
});

