// Bouton pause du carrousel (utilisable au clavier et au toucher)
(function () {
    const ring = document.querySelector('.ring3d');
    if (!ring) return;
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'btn btn-outline btn-sm ring-toggle';
    b.textContent = 'Mettre en pause';
    b.addEventListener('click', () => {
        b.textContent = ring.classList.toggle('paused') ? 'Relancer' : 'Mettre en pause';
    });
    ring.after(b);
})();
