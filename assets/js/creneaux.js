// Créneaux de retrait : le menu se met à jour tout seul (créneaux devenus complets, panier modifié).
// Le serveur reste l'autorité : il revérifie le créneau au moment de la validation (models/commande.php).
(function () {
  var select = document.getElementById('creneau');
  var info = document.getElementById('creneau-info');
  if (!select || !info || !window.fetch) { return; }

  var PAS = 'Créneaux de 15 minutes. Un créneau complet ne peut pas être choisi.';
  var minuteur = null;
  var derniereSignature = '';

  function rendre(creneaux) {
    var choisi = select.value;
    var libres = 0;
    var choixToujoursLibre = false;
    var options = document.createDocumentFragment();

    var vide = document.createElement('option');
    vide.value = '';
    vide.textContent = 'Choisir un créneau';
    options.appendChild(vide);

    creneaux.forEach(function (c) {
      var o = document.createElement('option');
      o.value = c.valeur;
      o.textContent = c.libelle + (c.libre ? '' : ' — complet');
      if (!c.libre) { o.disabled = true; } else { libres++; }
      if (c.valeur === choisi && c.libre) { o.selected = true; choixToujoursLibre = true; }
      options.appendChild(o);
    });

    select.innerHTML = '';
    select.appendChild(options);

    if (choisi && !choixToujoursLibre) {
      info.textContent = 'Le créneau ' + choisi + ' n’est plus disponible : choisissez-en un autre.';
    } else if (!creneaux.length) {
      info.textContent = 'Aucun créneau de retrait n’est disponible pour le moment.';
    } else if (libres === 0) {
      info.textContent = 'Tous les créneaux sont complets pour ce panier.';
    } else {
      info.textContent = PAS;
    }
  }

  function charger() {
    if (document.hidden) { return; }
    fetch('creneaux.php', { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); })
      .then(function (d) {
        var signature = JSON.stringify(d.creneaux);
        // On ne touche pas au menu pendant que la personne le manipule, ni si rien n'a changé
        if (signature === derniereSignature || document.activeElement === select) { return; }
        derniereSignature = signature;
        rendre(d.creneaux);
      })
      .catch(function () { /* hors ligne : on garde l'affichage actuel, le serveur revérifiera à la validation */ });
  }

  function planifier(delai) { clearTimeout(minuteur); minuteur = setTimeout(charger, delai); }

  // Une modification du panier (quantités, suppression) change la capacité de préparation requise
  document.addEventListener('panier:etat', function () { planifier(300); });
  select.addEventListener('blur', function () { planifier(100); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { charger(); } });
  setInterval(charger, 20000);
})();
