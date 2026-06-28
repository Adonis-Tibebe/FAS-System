document.querySelectorAll('.flash').forEach((flash) => {
  setTimeout(() => flash.classList.add('fade-out'), 6000);
  setTimeout(() => flash.remove(), 6600);
});

const toggle = document.querySelector('.nav-toggle');
const nav = document.querySelector('.site-nav');
if (toggle && nav) {
  toggle.addEventListener('click', () => {
    toggle.classList.toggle('open');
    nav.classList.toggle('open');
  });
}

document.querySelectorAll('[data-disclosure]').forEach((button) => {
  button.addEventListener('click', () => {
    const target = document.querySelector(button.dataset.disclosure);
    if (!target) return;
    const open = target.hidden;
    target.hidden = !open;
    button.classList.toggle('open', open);
  });
});

document.querySelectorAll('[data-count]').forEach((field) => {
  const output = document.querySelector(field.dataset.count);
  const update = () => {
    if (!output) return;
    const count = field.value.trim().length;
    output.textContent = count < 10 ? `${10 - count} more characters needed` : `${count}/500 characters`;
    output.style.color = count < 10 ? 'var(--color-danger)' : 'var(--color-success)';
  };
  field.addEventListener('input', update);
  update();
});

document.querySelectorAll('form[data-loading]').forEach((form) => {
  form.addEventListener('submit', () => {
    const button = form.querySelector('[type="submit"]');
    if (!button) return;
    button.disabled = true;
    button.textContent = button.dataset.loadingText || 'Saving...';
  });
});

const togglePw = document.querySelector('[data-toggle-password]');
if (togglePw) {
  togglePw.addEventListener('click', () => {
    const input = document.querySelector(togglePw.dataset.togglePassword);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    togglePw.textContent = input.type === 'password' ? 'Show' : 'Hide';
  });
}

document.querySelectorAll('[data-table-filter]').forEach((input) => {
  const rows = document.querySelectorAll(input.dataset.tableFilter + ' tbody tr');
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    rows.forEach((row) => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
});

// Homepage AJAX example: show a live station count while the user changes filters.
document.querySelectorAll('[data-live-search]').forEach((form) => {
  const output = form.querySelector('[data-live-search-output]');
  const endpoint = form.dataset.liveSearch;
  if (!output || !endpoint) return;

  let timer = null;
  const updateCount = () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      try {
        const params = new URLSearchParams(new FormData(form));
        const response = await fetch(`${endpoint}?${params.toString()}`);
        const data = await response.json();
        output.textContent = `${data.count} matching station${data.count === 1 ? '' : 's'}`;
      } catch (error) {
        output.textContent = 'Live count unavailable';
      }
    }, 250);
  };

  form.querySelectorAll('input, select').forEach((field) => {
    field.addEventListener('input', updateCount);
    field.addEventListener('change', updateCount);
  });
});
