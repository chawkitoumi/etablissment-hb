(() => {
  const role = document.currentScript.dataset.role, admin = role === 'admin';
  const { esc, fmtDate, api, post, put, del, showToast, table, fail, downloadCSV } = UI;
  const URL = '../api/scolarite.php?res=';
  const TYPES = { SCOLARITE: 'Certificat de scolarité', PRESENCE: 'Certificat de présence', PAIEMENT: 'Attestation de paiement', TRAVAIL: 'Attestation de travail' };
  const VIEWS = {
    abs_s: { roles: ['admin'], label: 'Absences élèves', icon: 'user-x', cible: 'ELEVE', types: { ABSENT: 'Absence', RETARD: 'Retard' } },
    abs_t: { roles: ['admin', 'enseignant'], label: admin ? 'Absences enseignants' : 'Mes congés et absences', icon: 'calendar-off', cible: 'ENSEIGNANT', types: { ABSENCE: 'Absence', RETARD: 'Retard', MALADIE: 'Maladie', CONGE: 'Congé' } },
    cert: { roles: ['admin', 'enseignant', 'eleve', 'parent', 'comptable'], label: role === 'comptable' ? 'Attestations de paiement' : 'Certificats', icon: 'award', types: TYPES }
  };
  const nav = document.querySelector('.sidebar-nav'), wrap = document.querySelector('.content-wrapper') || document.querySelector('.view-section').parentNode;
  const mine = [];
  document.addEventListener('click', e => {
    const a = e.target.closest('.nav-item');
    if (a && !a.dataset.sco) mine.forEach(el => el.classList.remove('active'));
  });

  Object.entries(VIEWS).filter(([, v]) => v.roles.includes(role)).forEach(([key, v]) => {
    const a = document.createElement('a'), s = document.createElement('div');
    a.href = '#'; a.className = 'nav-item'; a.dataset.sco = key;
    a.innerHTML = `<i data-lucide="${v.icon}"></i> ${v.label}`;
    s.className = 'view-section';
    nav.appendChild(a); wrap.appendChild(s); mine.push(a, s);
    a.addEventListener('click', e => {
      e.preventDefault(); e.stopImmediatePropagation();
      document.querySelectorAll('.nav-item,.view-section').forEach(el => el.classList.remove('active'));
      a.classList.add('active'); s.classList.add('active');
      const t = document.getElementById('page-title'); if (t) t.textContent = v.label;
      load(key, v, s).catch(fail);
    });
  });
  UI.icons();

  async function load(key, v, s) {
    const d = await api(URL + key);
    const people = Object.entries(d.people).filter(([c]) => !v.cible || c === v.cible)
      .flatMap(([c, l]) => l.map(p => ({ v: v.cible ? p.id : c + ':' + p.id, l: p.nom + (c === 'ENSEIGNANT' ? ' (enseignant)' : '') })));
    const opts = o => o.map(([k, l]) => `<option value="${esc(k)}">${esc(l)}</option>`).join('');
    const types = Object.entries(v.types).filter(([k]) => role === 'comptable' ? k === 'PAIEMENT' : role === 'enseignant' && key === 'cert' ? k === 'TRAVAIL' : ['eleve', 'parent'].includes(role) ? k !== 'TRAVAIL' : true);
    const dates = key === 'cert' ? '' : `<label>Du <input type="date" name="date_debut" required></label>` + (key === 'abs_t' ? `<label>Au <input type="date" name="date_fin"></label>` : '');
    const send = key === 'cert' ? (admin || role === 'comptable' ? 'Délivrer' : 'Envoyer la demande') : 'Enregistrer';
    s.innerHTML = `<div class="page-header"><div><h1>${v.label}</h1><p data-sum></p></div><button class="btn btn-outline" data-csv>Exporter CSV</button></div>
      <form class="toolbar"><select name="person" required aria-label="Personne">${opts(people.map(p => [p.v, p.l]))}</select>
      <select name="type" aria-label="Type">${opts(types)}</select>${dates}<input name="motif" maxlength="255" placeholder="Motif"><button class="btn btn-primary">${send}</button></form>
      <div class="toolbar"><input type="search" placeholder="Rechercher un nom, une date, un statut"></div><div class="card table-card" style="overflow-x:auto"></div>`;
    const state = r => key === 'abs_s' ? (+r.justifie ? 'Justifiée' : 'Non justifiée') : ({ DEMANDE: 'En attente', DELIVRE: 'Délivré', REFUSE: 'Refusé', EN_ATTENTE: 'En attente', APPROUVEE: 'Approuvée', REFUSEE: 'Refusée' })[r.statut];
    const when = r => key === 'cert' ? fmtDate(r.created_at) : key === 'abs_s' ? fmtDate(r.date_abs) : fmtDate(r.date_debut) + (r.date_fin !== r.date_debut ? ' au ' + fmtDate(r.date_fin) : '');
    const btn = (act, id, label) => `<button class="btn btn-outline btn-sm" data-act="${act}" data-id="${id}">${label}</button>`;
    const cols = [{ h: 'Nom', r: r => esc(r.nom) }, { h: 'Type', r: r => esc(v.types[r.type]) }, { h: 'Date', r: when }, { h: 'Motif', r: r => esc(r.motif || '—') }, { h: 'Statut', r: state },
      { h: 'Actions', r: r => [
        r.statut === 'DELIVRE' ? btn('print', r.id, 'Imprimer') : '',
        admin && (key === 'abs_s' ? !+r.justifie : ['DEMANDE', 'EN_ATTENTE'].includes(r.statut)) ? btn('yes', r.id, key === 'abs_s' ? 'Justifier' : 'Accepter') + (key === 'abs_s' ? '' : btn('no', r.id, 'Refuser')) : '',
        admin ? btn('del', r.id, 'Supprimer') : ''].join(' ') }];
    const search = s.querySelector('[type=search]'), box = s.querySelector('.card');
    const shown = () => d.rows.filter(r => `${r.nom} ${when(r)} ${state(r)} ${v.types[r.type]}`.toLowerCase().includes(search.value.toLowerCase()));
    const draw = () => box.innerHTML = table(cols, shown(), 'Aucun enregistrement. Utilisez le formulaire ci-dessus pour en ajouter un.');
    search.oninput = draw; draw();
    const pending = d.rows.filter(r => key === 'abs_s' ? !+r.justifie : ['DEMANDE', 'EN_ATTENTE'].includes(r.statut)).length;
    s.querySelector('[data-sum]').textContent = `${d.rows.length} au total, ${pending} ${key === 'abs_s' ? 'non justifiée(s)' : 'en attente'}`;
    s.querySelector('[data-csv]').onclick = () => downloadCSV(key + '.csv', ['Nom', 'Type', 'Date', 'Motif', 'Statut'], shown().map(r => [r.nom, v.types[r.type], when(r), r.motif, state(r)]));
    const reload = () => load(key, v, s);
    s.querySelector('form').onsubmit = async e => {
      e.preventDefault();
      try { await post(URL + key, Object.fromEntries(new FormData(e.target))); showToast('Enregistré.'); await reload(); } catch (err) { fail(err); }
    };
    box.onclick = async e => {
      const b = e.target.closest('[data-act]'); if (!b) return;
      const r = d.rows.find(x => String(x.id) === b.dataset.id);
      if (b.dataset.act === 'print') return print(r, d.annee);
      if (b.dataset.act === 'del' && !confirm('Supprimer cet enregistrement ?')) return;
      try {
        b.dataset.act === 'del' ? await del(URL + key + '&id=' + r.id) : await put(URL + key, { id: r.id, ok: b.dataset.act === 'yes' });
        await reload();
      } catch (err) { fail(err); }
    };
  }

  function print(r, annee) {
    const n = `<strong>${esc(r.nom)}</strong>`;
    const body = { SCOLARITE: `${n} est inscrit(e) dans notre établissement`, PRESENCE: `${n} fréquente notre établissement`, TRAVAIL: `${n} exerce en qualité d'enseignant(e) dans notre établissement`, PAIEMENT: `la somme de <strong>${Number(r.total || 0).toFixed(3)} TND</strong> a été réglée pour ${n}` }[r.type];
    const w = window.open('', '_blank'); if (!w) return showToast('Autorisez les fenêtres pop-up pour imprimer.');
    w.document.write(`<!doctype html><meta charset="utf-8"><title>${TYPES[r.type]}</title><body style="font:17px/1.8 Georgia,serif;max-width:640px;margin:60px auto">
      <p><strong>${esc(r.ecole?.name)}</strong><br>${esc(r.ecole?.address || '')}</p><h1 style="text-align:center;margin:60px 0">${TYPES[r.type]}</h1>
      <p>La direction atteste que ${body}, au titre de l'année scolaire ${esc(annee)}.</p><p>Ce document est délivré pour servir et valoir ce que de droit.</p>
      <p style="margin-top:60px">Référence : CERT-${String(r.id).padStart(5, '0')}<br>Fait le ${fmtDate(r.issued_at)}</p><p style="text-align:right">Signature et cachet</p>`);
    w.document.close(); w.print();
  }
})();
