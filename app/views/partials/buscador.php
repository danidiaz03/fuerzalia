<?php
/**
 * experiencia: cuadro del buscador global.
 *
 * Se pinta una sola vez por página, escondido, y lo abre buscador.js con
 * la lupa de la cabecera o con Ctrl+K (⌘K en Mac). Es un <dialog> nativo:
 * el navegador ya se encarga de atrapar el foco y de cerrarlo con Escape,
 * así que no hay que reinventar nada de accesibilidad.
 *
 * Sin JavaScript el diálogo no se abre nunca y la lupa lleva al buscador
 * de alimentos, que es la búsqueda más usada.
 */
?>
<dialog class="search-dialog" id="buscador-global" aria-label="Buscar en Fuerzalia">
    <form method="dialog" class="search-dialog__head">
        <label class="sr-only" for="buscador-campo">Buscar en Fuerzalia</label>
        <span class="search-dialog__icon" aria-hidden="true"><?= icon('search') ?></span>
        <input type="search" id="buscador-campo" class="search-dialog__input"
               placeholder="Busca pantallas, ejercicios, alimentos…"
               autocomplete="off" autocorrect="off" spellcheck="false"
               role="combobox" aria-expanded="false" aria-controls="buscador-resultados"
               aria-autocomplete="list">
        <button type="submit" class="btn btn--ghost btn--sm" title="Cerrar el buscador">
            <?= icon('x') ?><span class="sr-only">Cerrar</span>
        </button>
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
