<?php
/**
 * experiencia: cuadro del buscador global.
 *
 * Se pinta una sola vez por página, escondido, y lo abre buscador.js con
 * la lupa de la cabecera o con Ctrl+K (⌘K en Mac). Es un <dialog> nativo:
 * el navegador ya se encarga de atrapar el foco y de cerrarlo con Escape.
 * En el móvil ocupa la pantalla entera; en escritorio es una caja arriba.
 *
 * Sin JavaScript el diálogo no se abre nunca y la lupa lleva al buscador
 * de alimentos, que es la búsqueda más usada.
 */
?>
<dialog class="search-dialog" id="buscador-global" aria-label="Buscar en Fuerzalia">
    <form method="dialog" class="search-dialog__head" role="search">
        <label class="search-dialog__field">
            <span class="sr-only">Buscar alimentos, ejercicios, rutinas o apartados</span>
            <span class="search-dialog__icon" aria-hidden="true"><?= icon('search') ?></span>
            <input type="search" id="buscador-campo" class="search-dialog__input"
                   placeholder="Alimentos, ejercicios, rutinas…"
                   autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="search"
                   role="combobox" aria-expanded="false" aria-controls="buscador-resultados"
                   aria-autocomplete="list">
            <button type="button" class="search-dialog__clear" data-search-clear hidden aria-label="Borrar la búsqueda">
                <?= icon('x') ?>
            </button>
        </label>
        <button type="submit" class="search-dialog__close">Cerrar</button>
    </form>

    <div class="search-dialog__body" id="buscador-resultados" role="listbox"
         aria-label="Resultados de la búsqueda">
        <p class="search-dialog__hint">
            Escribe al menos dos letras. Muévete con las flechas ↑ ↓ y abre con Intro.
        </p>
    </div>

    <p class="search-dialog__foot">
        <kbd>Esc</kbd> cierra · <kbd>Ctrl</kbd>+<kbd>K</kbd> abre desde cualquier pantalla
    </p>
</dialog>
