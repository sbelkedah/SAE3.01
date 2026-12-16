// Évite le double envoi d'un formulaire (clic répété pendant le délai anti brute-force).
document.querySelectorAll('form').forEach(function (form) {
  form.addEventListener('submit', function () {
    var bouton = form.querySelector('button[type="submit"]');
    if (bouton) {
      bouton.setAttribute('aria-disabled', 'true');
      form.addEventListener('submit', function (e) { e.preventDefault(); }, { once: true });
    }
  });
});
