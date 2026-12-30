// Reçu : le bouton ouvre la fenêtre d'impression du navigateur (impression ou « Enregistrer au format PDF »).
document.addEventListener('click', function (e) {
  if (e.target.closest('.js-imprimer')) { window.print(); }
});
