// Suivi de commande : la timeline se met à jour toute seule (interrogation régulière de suivi.php?format=json).
// Aucun rechargement de page. L'interrogation se met en pause quand l'onglet est caché et s'arrête à l'étape finale.
(function () {
  var section = document.querySelector('[data-url]');
  var timeline = document.getElementById('timeline');
  if (!section || !timeline || !window.fetch) { return; }

  var url = section.getAttribute('data-url').replace(/&amp;/g, '&');
  var maj = document.getElementById('suivi-maj');
  var annonce = document.getElementById('suivi-annonce');
  var libre = document.getElementById('statut-libre');
  var libreValeur = document.getElementById('statut-libre-valeur');
  var DELAI = 5000;
  var DELAI_MAX = 30000;
  var delaiCourant = DELAI;
  var minuteur = null;
  var dernierStatut = null;
  var COCHE = '<svg class="icone" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6L9 17l-5-5"/></svg>';
  var TEXTES = { 'fait': 'étape terminée', 'actif': 'étape en cours', 'a-venir': 'étape à venir' };

  var actif = timeline.querySelector('.timeline__etape--actif');
  if (actif) { dernierStatut = actif.getAttribute('data-statut'); }

  function heure() { return new Date().toLocaleTimeString('fr-FR'); }

  function appliquer(d) {
    var etapes = timeline.querySelectorAll('.timeline__etape');
    Array.prototype.forEach.call(etapes, function (li, i) {
      var etat = d.etape === null ? 'a-venir' : (i < d.etape ? 'fait' : (i === d.etape ? 'actif' : 'a-venir'));
      li.className = 'timeline__etape timeline__etape--' + etat;
      if (etat === 'actif') { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
      li.querySelector('.timeline__pastille').innerHTML = etat === 'fait' ? COCHE : String(i + 1);
      li.querySelector('[data-etat-texte]').textContent = '(' + TEXTES[etat] + ')';
    });
    if (libre) {
      libre.hidden = d.etape !== null;
      if (libreValeur) { libreValeur.textContent = d.statut; }
    }
  }

  function planifier(ms) { clearTimeout(minuteur); minuteur = setTimeout(verifier, ms); }

  function verifier() {
    if (document.hidden) { planifier(DELAI); return; }
    fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) { throw new Error('http ' + r.status); }
        return r.json();
      })
      .then(function (d) {
        delaiCourant = DELAI;
        if (d.statut !== dernierStatut) {
          appliquer(d);
          dernierStatut = d.statut;
          if (annonce) { annonce.textContent = 'Statut de votre commande : ' + d.statut; }
        }
        if (d.final) {
          maj.textContent = 'Dernière vérification à ' + heure() + '. Le suivi est terminé.';
          return; // plus besoin d'interroger le serveur
        }
        maj.textContent = 'Mise à jour automatique · dernière vérification à ' + heure();
        planifier(delaiCourant);
      })
      .catch(function () {
        delaiCourant = Math.min(delaiCourant * 2, DELAI_MAX);
        maj.textContent = 'Connexion perdue : nouvelle tentative dans quelques secondes…';
        planifier(delaiCourant);
      });
  }

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { planifier(0); } });
  planifier(DELAI);
})();
