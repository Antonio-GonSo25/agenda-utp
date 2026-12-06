// Menú desplegable en pantallas pequeñas
document.addEventListener('DOMContentLoaded', () => {
    const boton = document.querySelector('.barra__boton-menu');
    const barra = document.getElementById('barra');
    if (!boton || !barra) return;

    boton.addEventListener('click', () => {
        const abierto = barra.classList.toggle('barra--abierta');
        boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    });
});

// Confirmación antes de enviar formularios delicados (por ejemplo, cancelar)
document.addEventListener('submit', (evento) => {
    const mensaje = evento.target.dataset.confirmar;
    if (mensaje && !confirm(mensaje)) {
        evento.preventDefault();
    }
});
