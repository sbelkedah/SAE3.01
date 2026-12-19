(function () {
  var form = document.getElementById('form-filtres');
  var zone = document.getElementById('resultats');
  var statut = document.getElementById('statut');
  if (!form || !zone || !window.fetch || !window.URLSearchParams) { return; }

  document.documentElement.classList.add('js');
  var minuteur = null;
  var controleur = null;

  function parametres() {
    var p = new URLSearchParams(new FormData(form));
    Array.from(p.keys()).forEach(function (k) { if (p.get(k) === '') { p.delete(k); } });
    return p.toString();
  }

  function actualiser() {
    var qs = parametres();
    if (controleur) { controleur.abort(); }
    controleur = new AbortController();
    zone.setAttribute('aria-busy', 'true');
    zone.classList.add('resultats--chargement');

    fetch('recherche.php?' + (qs ? qs + '&' : '') + 'fragment=1', {
      headers: { 'X-Requested-With': 'fetch' }, signal: controleur.signal
    })
      .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.text(); })
      .then(function (html) {
        zone.innerHTML = html;
        var contenu = zone.querySelector('[data-compte]');
        if (contenu && statut) { statut.textContent = contenu.getAttribute('data-compte'); }
        var tous = form.querySelector('.puce--tous');
        if (tous) { tous.classList.toggle('puce--actif', qs === ''); }
        history.replaceState(null, '', qs ? '?' + qs : location.pathname);
      })
      .catch(function (e) { if (e.name !== 'AbortError') { form.submit(); } })
      .then(function () {
        zone.removeAttribute('aria-busy');
        zone.classList.remove('resultats--chargement');
      });
  }

  function planifier(delai) { clearTimeout(minuteur); minuteur = setTimeout(actualiser, delai); }

  form.addEventListener('change', function () { planifier(150); });
  form.addEventListener('input', function (e) { if (e.target.type === 'text') { planifier(450); } });
  form.addEventListener('submit', function (e) { e.preventDefault(); planifier(0); });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.js-reinit')) { return; }
    e.preventDefault();
    form.querySelectorAll('input[type="text"]').forEach(function (i) { i.value = ''; });
    form.querySelectorAll('input[type="checkbox"]').forEach(function (i) { i.checked = false; });
    planifier(0);
  });
})();