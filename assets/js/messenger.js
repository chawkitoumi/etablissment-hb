/* assets/js/messenger.js — messagerie interne + annonces (partagés par tous les espaces) */
(function () {
    'use strict';
    const { esc, api, post, put, fail, showToast, fmtDate } = UI;
    const ROLES = { ADMIN: 'Administration', ENSEIGNANT: 'Enseignant', PARENT: 'Parent', ELEVE: 'Élève', COMPTABLE: 'Comptable' };
    let tab = 'inbox', root = null, contacts = null, inbox = [];

    async function refreshBadge() {
        try {
            const r = await api('../api/messages.php?action=unread');
            document.querySelectorAll('[data-unread-badge]').forEach(b => { b.textContent = r.count; b.style.display = r.count ? '' : 'none'; });
        } catch (e) { /* silencieux */ }
    }

    async function render() {
        if (!root) return;
        const [list] = await Promise.all([api('../api/messages.php?action=' + tab)]);
        if (tab === 'inbox') inbox = list;
        root.querySelector('[data-msg-list]').innerHTML = list.length ? list.map(m => `
            <div class="dash-item" style="cursor:pointer;${tab === 'inbox' && !+m.is_read ? 'border-left:3px solid #4f46e5;background:#f6f7ff' : ''}" onclick="Messenger.open(${m.id})">
                <div class="dash-info"><h4>${esc(m.contact)} <small style="font-weight:400;color:var(--text-muted)">· ${esc(ROLES[m.contact_role] || m.contact_role)}</small></h4>
                <p><strong>${esc(m.subject || '(sans objet)')}</strong> — ${esc(String(m.body).slice(0, 80))}${m.body.length > 80 ? '…' : ''}</p></div>
                <small style="color:var(--text-muted)">${fmtDate(m.created_at)}</small></div>`).join('')
            : '<div style="padding:24px;text-align:center;color:var(--text-muted)">Aucun message.</div>';
        root.querySelectorAll('[data-tab]').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
        refreshBadge();
    }

    async function openCompose(replyTo) {
        if (!contacts) contacts = await api('../api/messages.php?action=contacts');
        const sel = root.querySelector('[data-to]');
        sel.innerHTML = '<option value="">Destinataire…</option>' + contacts.map(c => `<option value="${c.id}">${esc(c.prenom + ' ' + c.nom)} (${esc(ROLES[c.role] || c.role)})</option>`).join('');
        root.querySelector('[data-subject]').value = replyTo ? 'Re: ' + String(replyTo.subject || '').replace(/^Re: /, '') : '';
        sel.value = replyTo ? replyTo.sender_id : '';
        root.querySelector('[data-body]').value = '';
        root.querySelector('[data-compose]').style.display = '';
        root.querySelector('[data-body]').focus();
    }

    window.Messenger = {
        async init(id) {
            root = document.getElementById(id);
            root.innerHTML = `
                <div class="tabs"><button data-tab="inbox" class="active">Boîte de réception</button><button data-tab="sent">Envoyés</button>
                    <button class="btn btn-primary btn-sm" style="margin-left:auto" data-new>Nouveau message</button></div>
                <div data-compose style="display:none" class="card" >
                    <div class="form-row"><div class="form-group"><label>À</label><select data-to></select></div>
                    <div class="form-group"><label>Objet</label><input data-subject type="text"></div></div>
                    <div class="form-group"><label>Message</label><textarea data-body rows="4"></textarea></div>
                    <div class="form-actions"><button class="btn btn-outline" data-cancel>Annuler</button><button class="btn btn-primary" data-send>Envoyer</button></div>
                </div>
                <div class="dash-list" data-msg-list></div>
                <div class="card" data-detail style="display:none;margin-top:14px"></div>`;
            root.querySelectorAll('[data-tab]').forEach(b => b.addEventListener('click', () => { tab = b.dataset.tab; render().catch(fail); }));
            root.querySelector('[data-new]').addEventListener('click', () => openCompose(null).catch(fail));
            root.querySelector('[data-cancel]').addEventListener('click', () => root.querySelector('[data-compose]').style.display = 'none');
            root.querySelector('[data-send]').addEventListener('click', async () => {
                try {
                    await post('../api/messages.php', { receiver_id: +root.querySelector('[data-to]').value, subject: root.querySelector('[data-subject]').value, body: root.querySelector('[data-body]').value });
                    showToast('Message envoyé.'); root.querySelector('[data-compose]').style.display = 'none';
                    tab = 'sent'; render();
                } catch (e) { fail(e); }
            });
            await render();
        },
        async open(id) {
            const list = await api('../api/messages.php?action=' + tab);
            const m = list.find(x => x.id == id); if (!m) return;
            const d = root.querySelector('[data-detail]');
            d.style.display = '';
            d.innerHTML = `<h3>${esc(m.subject || '(sans objet)')}</h3><p style="color:var(--text-muted)">${tab === 'inbox' ? 'De' : 'À'} : ${esc(m.contact)} · ${fmtDate(m.created_at)}</p>
                <p style="white-space:pre-wrap">${esc(m.body)}</p>${tab === 'inbox' ? '<button class="btn btn-outline btn-sm" data-reply>Répondre</button>' : ''}`;
            d.querySelector('[data-reply]')?.addEventListener('click', () => openCompose(m).catch(fail));
            if (tab === 'inbox' && !+m.is_read) { await put('../api/messages.php', { id: m.id }); render(); }
        },
        refreshBadge,
    };

    /** Annonces destinées au rôle courant. */
    window.loadAnnouncements = async function (containerId) {
        const el = document.getElementById(containerId); if (!el) return;
        const rows = await api('../api/my_announcements.php');
        const color = { URGENT: '#ef4444', EVENEMENT: '#f59e0b', INFORMATION: '#4f46e5' };
        el.innerHTML = rows.length ? rows.map(a => `<div class="dash-item" style="border-left:3px solid ${color[a.type] || '#4f46e5'}">
            <div class="dash-info"><h4>${esc(a.title)}</h4><p>${esc(a.content)}</p></div><small style="color:var(--text-muted)">${fmtDate(a.created_at)}</small></div>`).join('')
            : '<div style="padding:24px;text-align:center;color:var(--text-muted)">Aucune annonce.</div>';
    };
})();
