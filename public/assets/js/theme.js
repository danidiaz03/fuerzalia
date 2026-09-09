/* Fuerzalia - Tema claro/oscuro.
   Se carga SIN defer en el <head>, antes de pintar nada, para aplicar la
   preferencia guardada y evitar el destello de tema equivocado. Si no hay
   preferencia guardada, manda la del sistema (prefers-color-scheme). */
(function () {
    try {
        var theme = window.localStorage.getItem('fuerzalia-theme');
        if (theme === 'dark' || theme === 'light') {
            document.documentElement.setAttribute('data-theme', theme);
        }
    } catch (error) {
        /* Sin almacenamiento (modo privado, etc.): se queda el tema del sistema. */
    }
})();
