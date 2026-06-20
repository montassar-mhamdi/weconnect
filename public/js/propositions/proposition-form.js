document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-proposition-form]');
  if (!form) {
    return;
  }

  const fields = ['titre', 'contenu'];

  function showError(fieldName, message) {
    const field = form.querySelector(`[name="${fieldName}"]`);
    const errorTarget = form.querySelector(`[data-error-for="${fieldName}"]`);
    if (!field || !errorTarget) {
      return;
    }
    if (message) {
      field.classList.add('error-field');
      errorTarget.textContent = message;
    } else {
      field.classList.remove('error-field');
      errorTarget.textContent = '';
    }
  }

  function validateField(fieldName) {
    const field = form.querySelector(`[name="${fieldName}"]`);
    if (!field) {
      return true;
    }

    const min = Number(field.getAttribute('data-length-min')) || 0;
    const max = Number(field.getAttribute('data-length-max')) || field.maxLength || Infinity;
    const value = field.value.trim();
    let message = '';

    if (min && value.length < min) {
      message = `Minimum ${min} caractères requis.`;
    } else if (max && value.length > max) {
      message = `Maximum ${max} caractères autorisés.`;
    }

    showError(fieldName, message);
    return !message;
  }

  function updateCounter(field) {
    const counter = form.querySelector(`[data-counter-for="${field.name}"]`);
    if (!counter) {
      return;
    }
    const max = Number(field.getAttribute('data-length-max')) || field.maxLength || field.value.length;
    counter.textContent = `${field.value.length} / ${max}`;
  }

  fields.forEach((fieldName) => {
    const field = form.querySelector(`[name="${fieldName}"]`);
    if (field) {
      updateCounter(field);
      field.addEventListener('blur', () => validateField(fieldName));
      field.addEventListener('input', () => {
        showError(fieldName, '');
        updateCounter(field);
      });
    }
  });

  form.addEventListener('submit', (event) => {
    let isValid = true;
    fields.forEach((fieldName) => {
      if (!validateField(fieldName)) {
        isValid = false;
      }
    });
    if (!isValid) {
      event.preventDefault();
      const firstError = form.querySelector('.error-field');
      if (firstError) {
        firstError.focus();
      }
    }
  });
});

