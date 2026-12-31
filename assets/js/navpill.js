// Pastille liquide : suit l'élément actif du menu du haut
(function () {
    const nav = document.querySelector('.sidebar-nav');
    if (!nav) return;
    const pill = document.createElement('span');
    pill.className = 'nav-pill';
    pill.setAttribute('aria-hidden', 'true');
    nav.prepend(pill);
    let last = null;
    function move() {
        const a = nav.querySelector('.nav-item.active');
        pill.style.width = a ? a.offsetWidth + 'px' : '0px';
        if (!a) return;
        pill.style.transform = `translateX(${a.offsetLeft}px)`;
        if (a !== last) {
            last = a;
            nav.scrollTo({ left: a.offsetLeft - (nav.clientWidth - a.offsetWidth) / 2, behavior: 'smooth' });
        }
    }
    new MutationObserver(move).observe(nav, { subtree: true, attributes: true, attributeFilter: ['class', 'style'], childList: true, characterData: true });
    const ro = new ResizeObserver(move);
    ro.observe(nav);
    nav.querySelectorAll('.nav-item').forEach(i => ro.observe(i));
    // la molette fait défiler le menu horizontalement
    nav.addEventListener('wheel', e => {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && nav.scrollWidth > nav.clientWidth) {
            e.preventDefault();
            nav.scrollLeft += e.deltaY;
        }
    }, { passive: false });
    move();
})();
