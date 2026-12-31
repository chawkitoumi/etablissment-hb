/* Relief 3D : les éléments s'inclinent vers le pointeur (souris uniquement). */
(function () {
  if (!matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) return;
  const cibles = '.mur3d, .cycle, .club-item, .role-card, .kpi-card';
  let actif = null;
  const lacher = () => { if (actif) { actif.style.transform = ''; actif = null; } };
  document.addEventListener('pointermove', e => {
    const el = e.target.closest?.(cibles);
    if (el !== actif) lacher();
    if (!el) return;
    actif = el;
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
    el.style.transition = 'transform .15s ease-out';
    el.style.transform = `perspective(900px) rotateX(${-y * 8}deg) rotateY(${x * 8}deg)`;
  });
  document.documentElement.addEventListener('pointerleave', lacher);
})();
