(() => {
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('#primary-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      toggle.setAttribute('aria-label', open ? 'Otwórz menu' : 'Zamknij menu');
      nav.classList.toggle('is-open', !open);
    });
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
      nav.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.setAttribute('aria-label', 'Otwórz menu');
    }));
  }
  const params = new URLSearchParams(window.location.search);
  const status = params.get('status');
  const contact = document.querySelector('.contact-form');
  const messages = {
    sent: 'Dziękuję. Wiadomość została wysłana.',
    invalid: 'Sprawdź poprawność wypełnionych pól i zaznaczenie potwierdzenia zapoznania się z informacją o prywatności.',
    limit: 'Wysłano już kilka wiadomości. Spróbuj ponownie za kilka minut.',
    error: 'Nie udało się wysłać wiadomości. Spróbuj ponownie później.'
  };
  if (status && messages[status] && contact) {
    const notice = document.createElement('p');
    notice.className = 'contact-status ' + (status === 'sent' ? 'success' : 'error');
    notice.setAttribute('role', 'status');
    notice.textContent = messages[status];
    contact.parentNode.insertBefore(notice, contact);
    if (status === 'sent') contact.reset();
    window.history.replaceState({}, document.title, window.location.pathname + '#contact');
  }
  const backTop = document.querySelector('.floating-back-top');
  if (backTop) {
    const updateBackTop = () => backTop.classList.toggle('is-visible', window.scrollY > 420);
    updateBackTop();
    window.addEventListener('scroll', updateBackTop, { passive: true });
  }
  const year = document.querySelector('#year');
  if (year) year.textContent = new Date().getFullYear();
})();