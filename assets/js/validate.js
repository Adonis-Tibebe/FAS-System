document.querySelectorAll('form[data-validate]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    let firstInvalid = null;
    form.querySelectorAll('[required], [data-minlength]').forEach((field) => {
      const min = Number(field.dataset.minlength || 0);
      const tooShort = min && field.value.trim().length < min;
      const missing = field.required && field.value.trim() === '';
      field.parentElement.querySelectorAll('.client-error').forEach((el) => el.remove());
      if (missing || tooShort) {
        event.preventDefault();
        const error = document.createElement('small');
        error.className = 'error client-error';
        error.textContent = missing ? 'This field is required.' : `Use at least ${min} characters.`;
        field.parentElement.appendChild(error);
        firstInvalid ||= field;
      }
    });
    if (firstInvalid) firstInvalid.focus();
  });
});
