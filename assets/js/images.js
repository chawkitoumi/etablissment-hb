/* Une photo qui ne se charge pas est masquée avec son cadre : pas d'icône cassée. */
document.addEventListener('error', e => {
  const img = e.target;
  if (img.tagName === 'IMG' && img.getAttribute('src')) (img.closest('figure, .gallery-item') || img).style.display = 'none';
}, true);
