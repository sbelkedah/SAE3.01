// Panier dynamique : ajout depuis le catalogue, quantités, suppression de ligne, total.
// Le serveur (PHP + session) calcule TOUT : le navigateur n'affiche que l'état renvoyé par panier.php.
// Sans JavaScript, les formulaires fonctionnent par envoi classique (redirection vers panier.php).
(function () {
  if (!window.fetch || !window.FormData || !Element.prototype.closest) { return; }

  var versionAppliquee = 0; // un état plus ancien que celui déjà affiché est ignoré (requêtes simultanées)

  /* ---------- utilitaires ---------- */

  function zoneAnnonce() {
    var z = document.getElementById('panier-statut') || document.getElementById('panier-annonce');
    if (!z) {
      z = document.createElement('p');
      z.id = 'panier-annonce';
      z.className = 'sr-seul';
      z.setAttribute('role', 'status');
      z.setAttribute('aria-live', 'polite');
      document.body.appendChild(z);
    }
    return z;
  }

  function annoncer(texte) {
    var z = zoneAnnonce();
    z.textContent = '';
    setTimeout(function () { z.textContent = texte; }, 60);
  }

  function afficherErreur(texte) {
    var zone = document.getElementById('panier-erreur');
    if (zone) { zone.textContent = texte; zone.hidden = false; }
    annoncer(texte);
  }

  function masquerErreur() {
    var zone = document.getElementById('panier-erreur');
    if (zone) { zone.hidden = true; zone.textContent = ''; }
  }

  function envoyer(form, champs) {
    var data = new FormData(form); // contient déjà action, id_plat et le jeton CSRF
    Object.keys(champs).forEach(function (cle) { data.set(cle, champs[cle]); });
    return fetch('panier.php', {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
    }).then(function (reponse) {
      return reponse.json().then(function (donnees) { return { statut: reponse.status, donnees: donnees }; });
    });
  }

  function majCompteur(nb) {
    document.querySelectorAll('[data-panier-nb]').forEach(function (el) {
      el.textContent = String(nb);
      el.hidden = nb <= 0;
    });
    document.querySelectorAll('[data-panier-nb-texte]').forEach(function (el) {
      el.textContent = nb > 0 ? '(' + nb + ' article' + (nb > 1 ? 's' : '') + ')' : '';
    });
  }

  /* ---------- affichage de l'état renvoyé par le serveur ---------- */

  function appliquerEtat(etat) {
    if (typeof etat.version === 'number') {
      if (etat.version < versionAppliquee) { return; }
      versionAppliquee = etat.version;
    }
    majCompteur(etat.nb_articles);
    // Prévient les autres scripts (ex. créneaux : la capacité requise dépend du nombre d'articles)
    document.dispatchEvent(new CustomEvent('panier:etat', { detail: etat }));

    // Le formulaire de commande envoie la version du panier affiché : le serveur refuse une version périmée
    var champVersion = document.getElementById('panier-version');
    if (champVersion && typeof etat.version === 'number') { champVersion.value = String(etat.version); }

    var liste = document.getElementById('panier-liste');
    if (!liste) { return; } // pas sur la page du panier

    var presentes = {};
    etat.lignes.forEach(function (l) {
      presentes[String(l.id_plat)] = true;
      var li = liste.querySelector('[data-id-plat="' + l.id_plat + '"]');
      if (!li) { return; }
      li.setAttribute('data-quantite', String(l.quantite));
      li.querySelector('[data-quantite-valeur]').textContent = String(l.quantite);
      li.querySelector('[data-sous-total]').textContent = l.sous_total;
      li.querySelector('.quantite__btn--moins').disabled = l.quantite <= 1;
      li.querySelector('.quantite__btn--plus').disabled = l.quantite >= l.quantite_max;
    });

    // Total et message « panier vide » d'abord : un élément masqué ne peut pas recevoir le focus
    document.getElementById('panier-total').textContent = etat.total;
    document.getElementById('panier-contenu').hidden = etat.vide;
    document.getElementById('panier-vide').hidden = !etat.vide;

    // Lignes supprimées : on garde le focus clavier dans la liste
    var lignes = Array.prototype.slice.call(liste.children);
    lignes.forEach(function (li, index) {
      if (presentes[li.getAttribute('data-id-plat')]) { return; }
      var avaitLeFocus = li.contains(document.activeElement) || document.activeElement === document.body;
      li.remove();
      if (avaitLeFocus) {
        var restantes = liste.querySelectorAll('.panier-ligne__btn-retirer');
        var cible = restantes[Math.min(index, restantes.length - 1)];
        if (cible) { cible.focus(); }
        else if (etat.vide) { document.getElementById('panier-vide').focus(); }
      }
    });
  }

  /* ---------- traitement d'une réponse ---------- */

  function traiter(resultat) {
    var d = resultat.donnees;
    if (d && d.panier) { appliquerEtat(d.panier); } // aussi en cas d'erreur : resynchronisation
    if (d && d.erreur) { afficherErreur(d.erreur); } else { masquerErreur(); }
    return d;
  }

  function erreurReseau() {
    afficherErreur('Connexion impossible. Vérifiez votre réseau puis réessayez.');
  }

  function occupe(el, etat) {
    if (etat) { el.setAttribute('aria-busy', 'true'); el.setAttribute('data-occupe', '1'); }
    else { el.removeAttribute('aria-busy'); el.removeAttribute('data-occupe'); }
  }

  /* ---------- actions ---------- */

  function nomDeLaLigne(li) { return li.querySelector('.panier-ligne__nom').textContent; }

  function changerQuantite(li, form, delta) {
    if (li.hasAttribute('data-occupe')) { return; }
    var cible = parseInt(li.getAttribute('data-quantite'), 10) + delta;
    occupe(li, true);
    envoyer(form, { action: 'quantite', quantite: String(cible) })
      .then(function (r) {
        var d = traiter(r);
        if (d && d.ok) {
          annoncer(nomDeLaLigne(li) + ' : quantité ' + cible + '. Total : ' + d.panier.total);
        }
      })
      .catch(erreurReseau)
      .then(function () { occupe(li, false); });
  }

  function retirerLigne(li, form) {
    if (li.hasAttribute('data-occupe')) { return; }
    var nom = nomDeLaLigne(li);
    occupe(li, true);
    envoyer(form, { action: 'retirer' })
      .then(function (r) {
        var d = traiter(r);
        if (d && d.ok) {
          annoncer(nom + ' retiré du panier. ' + (d.panier.vide ? 'Votre panier est vide.' : 'Total : ' + d.panier.total));
        }
      })
      .catch(erreurReseau)
      .then(function () { occupe(li, false); });
  }

  function ajouterAuPanier(form, bouton) {
    if (bouton.hasAttribute('data-occupe')) { return; }
    var id = parseInt(form.querySelector('[name="id_plat"]').value, 10);
    var libelle = bouton.querySelector('[data-libelle]');
    var ancien = libelle.textContent;
    var ancienMessage = form.parentNode.querySelector('.carte-plat__message');
    if (ancienMessage) { ancienMessage.remove(); }
    occupe(bouton, true);

    envoyer(form, {})
      .then(function (r) {
        var d = traiter(r);
        if (d && d.ok) {
          var ligne = d.panier.lignes.filter(function (l) { return l.id_plat === id; })[0];
          libelle.textContent = 'Ajouté (' + (ligne ? ligne.quantite : 1) + ')';
          annoncer((ligne ? ligne.nom : 'Plat') + ' ajouté au panier. Quantité : ' + (ligne ? ligne.quantite : 1));
        } else if (d && d.erreur) {
          var p = document.createElement('p');
          p.className = 'alerte carte-plat__message';
          p.setAttribute('role', 'alert');
          p.textContent = d.erreur;
          form.insertAdjacentElement('afterend', p);
          setTimeout(function () { p.remove(); }, 5000);
        }
      })
      .catch(function () {
        libelle.textContent = 'Erreur : réessayez';
        annoncer('Connexion impossible. Réessayez.');
      })
      .then(function () {
        occupe(bouton, false);
        setTimeout(function () { libelle.textContent = ancien; }, 1800);
      });
  }

  /* ---------- écouteurs (délégation : fonctionne aussi pour les cartes rechargées par les filtres) ---------- */

  document.addEventListener('click', function (e) {
    var bouton = e.target.closest('button');
    if (!bouton || !bouton.form) { return; }
    var form = bouton.form;

    if (form.hasAttribute('data-ajout-panier')) {
      e.preventDefault();
      ajouterAuPanier(form, bouton);
      return;
    }

    var li = bouton.closest('.panier-ligne');
    if (!li) { return; }
    if (bouton.hasAttribute('data-delta')) {
      e.preventDefault();
      changerQuantite(li, form, parseInt(bouton.getAttribute('data-delta'), 10));
    } else if (bouton.classList.contains('panier-ligne__btn-retirer')) {
      e.preventDefault();
      retirerLigne(li, form);
    }
  });
})();
