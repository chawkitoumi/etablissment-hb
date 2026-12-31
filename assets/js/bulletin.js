/* assets/js/bulletin.js — rendu d'un bulletin scolaire détaillé (écran + impression) */
(function () {
    'use strict';
    const { esc, fmtNote, fmtDate } = UI;
    const TRI = { T1: '1er trimestre', T2: '2e trimestre', T3: '3e trimestre' };

    function html(b, eleveNom) {
        const mats = b.matieres || [];
        const rang = b.rang ? `${b.rang}${b.rang == 1 ? 'er' : 'e'} / ${b.effectif_classe || '—'}` : '—';
        return `<div class="bulletin-sheet">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
                <div><h2>Bulletin scolaire</h2><div style="color:#667">École Habib Bourguiba · Année ${esc(b.annee_scolaire)}</div></div>
                <div style="text-align:right"><strong>${esc(eleveNom || b.eleve_nom || '')}</strong><br>${esc(b.classe_nom || '')}<br>${esc(TRI[b.trimestre] || b.trimestre)}</div>
            </div>
            <table><thead><tr><th>Matière</th><th>Coef.</th><th>Moyenne /20</th><th>Moy. classe</th><th>Notes</th></tr></thead><tbody>
            ${mats.length ? mats.map(m => `<tr><td><strong>${esc(m.matiere)}</strong></td><td>${m.coefficient}</td>
                <td><strong class="${UI.noteClass(m.moyenne)}">${fmtNote(m.moyenne)}</strong></td><td>${fmtNote(m.moyenne_classe)}</td>
                <td style="font-size:12px">${(m.notes || []).map(n => `${esc(n.titre)} : ${fmtNote(n.note)}/${n.bareme}`).join('<br>')}</td></tr>`).join('')
                : '<tr><td colspan="5" style="text-align:center;color:#888">Aucune note pour ce trimestre.</td></tr>'}
            </tbody></table>
            <div class="summary">
                <div>Moyenne générale<b class="${UI.noteClass(b.moyenne_generale)}">${fmtNote(b.moyenne_generale)}</b></div>
                <div>Rang<b>${rang}</b></div><div>Mention<b style="font-size:17px">${esc(b.mention || '—')}</b></div>
                <div>Absences non justifiées<b>${b.nb_absences ?? 0}</b></div>
            </div>
            <p style="margin-top:16px"><strong>Appréciation du conseil de classe :</strong><br>${esc(b.appreciation || '—')}</p>
            ${b.date_generation ? `<p style="color:#888;font-size:12px">Généré le ${fmtDate(b.date_generation)}</p>` : ''}
        </div>`;
    }

    window.Bulletin = { html, print: (b, nom) => UI.printHtml(html(b, nom)) };
})();
