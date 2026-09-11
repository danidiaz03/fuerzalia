/* Fuerzalia - Tema claro/oscuro y apariencia.
   Se carga SIN defer en el <head>, antes de pintar nada, para aplicar las
   preferencias guardadas y evitar el destello de tema equivocado. Si no hay
   preferencia guardada, manda la del sistema (prefers-color-scheme). */
(function () {
    var root = document.documentElement;

    try {
        var theme = window.localStorage.getItem('fuerzalia-theme');
        if (theme === 'dark' || theme === 'light') {
            root.setAttribute('data-theme', theme);
        }
    } catch (error) {
        /* Sin almacenamiento (modo privado, etc.): se queda el tema del sistema. */
    }

    /* experiencia: acento, tamaño de letra y alto contraste.

       Con sesión iniciada manda el servidor, que ya ha escrito los atributos
       en <html> a partir del perfil (y marca la página con
       data-appearance="perfil"): aquí solo se copian a localStorage. Sin
       sesión —login, registro, recuperar contraseña— no hay perfil que
       consultar, así que se aplica la última copia guardada y la pantalla de
       entrada se ve con los colores de siempre. */
    var CLAVE = 'fuerzalia-apariencia';
    var ATRIBUTOS = ['data-accent', 'data-font-size', 'data-contrast'];

    try {
        if (root.getAttribute('data-appearance') === 'perfil') {
            var actual = {};
            ATRIBUTOS.forEach(function (nombre) {
                var valor = root.getAttribute(nombre);
                if (valor) {
                    actual[nombre] = valor;
                }
            });
            window.localStorage.setItem(CLAVE, JSON.stringify(actual));
            return;
        }

        var guardado = JSON.parse(window.localStorage.getItem(CLAVE) || '{}');

        ATRIBUTOS.forEach(function (nombre) {
            var valor = guardado[nombre];
            /* Lista cerrada: nada de meter en el HTML lo que haya en el
               almacenamiento sin mirar. */
            if (typeof valor === 'string' && /^[a-z-]{1,20}$/.test(valor)) {
                root.setAttribute(nombre, valor);
            }
        });
    } catch (error) {
        /* Sin almacenamiento o con un valor corrupto: apariencia de serie. */
    }
})();
