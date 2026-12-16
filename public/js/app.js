// Het BUREAU Webshop - JavaScript Interactiviteit

document.addEventListener('DOMContentLoaded', () => {
  // Oranje menu-blok: op mobiel klapt het de navigatie uit, op desktop gaat het naar de collectie
  const mobileToggle = document.getElementById('mobileToggle');
  const mainNav = document.getElementById('mainNav');

  if (mobileToggle && mainNav) {
    mobileToggle.addEventListener('click', () => {
      if (window.innerWidth > 992 && mobileToggle.dataset.href) {
        window.location.href = mobileToggle.dataset.href;
        return;
      }
      mainNav.classList.toggle('active');
    });
  }

  // Code input formatter: automatisch omzetten naar hoofdletters
  const codeInput = document.getElementById('codeInput');
  if (codeInput) {
    codeInput.addEventListener('input', (e) => {
      e.target.value = e.target.value.toUpperCase();
    });
  }

  // Product Detail Optie Selecties (Kleur & Maat)
  const colorOptions = document.querySelectorAll('.option-chip-color');
  const selectedColorInput = document.getElementById('selectedColor');

  if (colorOptions.length > 0 && selectedColorInput) {
    colorOptions.forEach(chip => {
      chip.addEventListener('click', () => {
        colorOptions.forEach(c => c.classList.remove('selected'));
        chip.classList.add('selected');
        selectedColorInput.value = chip.dataset.value;
      });
    });
  }

  const sizeOptions = document.querySelectorAll('.option-chip-size');
  const selectedSizeInput = document.getElementById('selectedSize');

  if (sizeOptions.length > 0 && selectedSizeInput) {
    sizeOptions.forEach(chip => {
      chip.addEventListener('click', () => {
        sizeOptions.forEach(c => c.classList.remove('selected'));
        chip.classList.add('selected');
        selectedSizeInput.value = chip.dataset.value;
      });
    });
  }
});

// Oogje bij elk wachtwoordveld: klik om het wachtwoord te tonen of te verbergen
document.addEventListener('DOMContentLoaded', () => {
  const eyeOpen = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  const eyeClosed = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  document.querySelectorAll('input[type="password"]').forEach(input => {
    const wrapper = document.createElement('div');
    wrapper.className = 'password-field';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.innerHTML = eyeOpen;
    toggle.setAttribute('aria-label', 'Wachtwoord tonen');
    wrapper.appendChild(toggle);

    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.innerHTML = show ? eyeClosed : eyeOpen;
      toggle.setAttribute('aria-label', show ? 'Wachtwoord verbergen' : 'Wachtwoord tonen');
      input.focus();
    });
  });
});

// Formulier met data-confirm="vraag": eerst bevestigen. Knop met data-show="id": dat blok tonen.
// (onsubmit/onclick in de HTML wordt geblokkeerd door de Content-Security-Policy)
document.addEventListener('submit', (e) => {
  const question = e.target.dataset.confirm;
  if (question && !window.confirm(question)) {
    e.preventDefault();
  }
});
document.addEventListener('click', (e) => {
  const button = e.target.closest('[data-show]');
  if (button) {
    document.getElementById(button.dataset.show).style.display = 'block';
  }
});
