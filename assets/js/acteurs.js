/* Un outil par acteur. Tout se calcule dans le navigateur : rien n'est envoyé ni enregistré. */
(function () {
  'use strict';
  const role = document.currentScript.dataset.role;
  const champ = (id, label, type = 'text', value = '') => `<label>${label}<input id="hb-${id}" type="${type}" value="${value}" step="any"></label>`;
  const zone = (id, label) => `<label>${label}<textarea id="hb-${id}" rows="6"></textarea></label>`;
  const dlg = document.createElement('dialog');
  dlg.className = 'hb-dlg hb-outil';
  const v = id => dlg.querySelector('#hb-' + id).value.trim();
  const sortie = () => dlg.querySelector('output');
  const fr = d => d ? d.split('-').reverse().join('/') : '…';
  const copier = async texte => {
    sortie().textContent = texte;
    try { await navigator.clipboard.writeText(texte); sortie().textContent += '\n\n(copié)'; } catch (e) {}
  };

  const annonce = {
    titre: 'Rédiger une convocation',
    corps: champ('objet', 'Objet', 'text', 'Réunion des parents') + champ('date', 'Date', 'date') + champ('heure', 'Heure', 'time') + champ('lieu', 'Lieu'),
    action: 'Créer et copier',
    run: () => copier(`${v('objet')}\n\nMadame, Monsieur,\nVous êtes invités le ${fr(v('date'))} à ${v('heure') || '…'}, ${v('lieu') || '…'}.\nMerci de votre présence.\n\nLa direction`)
  };
  const outils = {
    admin: annonce,
    super_admin: annonce,
    eleve: {
      titre: 'Quelle note me faut-il ?',
      corps: champ('moy', 'Ma moyenne actuelle', 'number') + champ('coef', 'Coefficients déjà notés', 'number') + champ('next', 'Coefficient du prochain devoir', 'number', 1) + champ('but', 'Moyenne visée', 'number', 12),
      action: 'Calculer',
      run: () => {
        const [m, c, n, b] = ['moy', 'coef', 'next', 'but'].map(i => Number(v(i) || NaN));
        if (![m, c, n, b].every(Number.isFinite) || m < 0 || m > 20 || b < 0 || b > 20 || c < 0 || n <= 0) return void (sortie().textContent = 'Vérifie les quatre champs (notes sur 20).');
        const x = (b * (c + n) - m * c) / n;
        sortie().textContent = x > 20 ? 'Un seul devoir ne suffit pas pour atteindre cette moyenne.' : x <= 0 ? 'Ta moyenne visée est déjà assurée.' : `Il te faut au moins ${(Math.ceil(x * 100 - 1e-9) / 100).toLocaleString('fr-FR')} / 20.`;
      }
    },
    enseignant: {
      titre: 'Former des groupes',
      corps: zone('noms', 'Élèves (un nom par ligne)') + champ('taille', 'Élèves par groupe', 'number', 4),
      action: 'Tirer au sort',
      run: () => {
        const l = v('noms').split('\n').map(s => s.trim()).filter(Boolean), t = Math.floor(Number(v('taille')));
        if (!l.length || !(t >= 1)) return void (sortie().textContent = 'Ajoutez des noms et une taille de groupe.');
        for (let i = l.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [l[i], l[j]] = [l[j], l[i]]; }
        const g = Array.from({ length: Math.ceil(l.length / t) }, () => []);
        l.forEach((nom, i) => g[i % g.length].push(nom));
        sortie().textContent = g.map((x, i) => `Groupe ${i + 1} : ${x.join(', ')}`).join('\n');
      }
    },
    parent: {
      titre: 'Justifier une absence',
      corps: champ('enfant', 'Nom de l’élève') + champ('date', 'Jour de l’absence', 'date') + champ('motif', 'Motif'),
      action: 'Créer et copier',
      run: () => copier(`Madame, Monsieur,\nJe vous informe que ${v('enfant') || '…'} a été absent(e) le ${fr(v('date'))}.\nMotif : ${v('motif') || '…'}.\nCordialement.`)
    },
    comptable: {
      titre: 'Préparer un échéancier',
      corps: champ('total', 'Montant total (TND)', 'number') + champ('nb', 'Nombre de mensualités', 'number', 3) + champ('debut', 'Premier mois', 'month'),
      action: 'Calculer',
      run: () => {
        const total = Math.round(Number(v('total')) * 1000), n = Math.floor(Number(v('nb')));
        if (!(total > 0) || !(n >= 1 && n <= 24) || !v('debut')) return void (sortie().textContent = 'Indiquez un montant, 1 à 24 mensualités et un mois.');
        const [a, m] = v('debut').split('-').map(Number), base = Math.floor(total / n);
        sortie().textContent = Array.from({ length: n }, (_, i) => {
          const d = new Date(a, m - 1 + i, 1), montant = (i === n - 1 ? total - base * (n - 1) : base) / 1000;
          return `${d.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' })} : ${montant.toLocaleString('fr-FR', { minimumFractionDigits: 3 })} TND`;
        }).join('\n');
      }
    }
  };
  const o = outils[role];
  if (!o) return;
  dlg.innerHTML = `<h3>${o.titre}</h3>${o.corps}<button type="button" data-go>${o.action}</button><output aria-live="polite"></output><button type="button" data-close>Fermer</button>`;
  dlg.querySelector('[data-go]').onclick = o.run;
  dlg.querySelector('[data-close]').onclick = () => dlg.close();
  const bouton = Object.assign(document.createElement('button'), { type: 'button', textContent: o.titre, onclick: () => dlg.showModal() });
  document.body.append(dlg);
  document.querySelector('.hb-dock')?.prepend(bouton);
})();
