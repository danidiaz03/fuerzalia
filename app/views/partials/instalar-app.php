<?php
/**
 * Aviso «Instala Fuerzalia» del inicio: una barra oscura que flota sobre
 * la navegación del móvil. Sale oculta: instalar.js decide si se enseña
 * (móvil, segunda visita o más, no instalada todavía y sin un «Ahora no»
 * reciente) y qué variante:
 *   - Android / Chrome: botón que abre el diálogo de instalación del
 *     sistema (evento beforeinstallprompt).
 *   - iPhone / iPad (Safari no tiene ese diálogo): los dos pasos a mano.
 */
?>
<aside class="install-bar" aria-labelledby="install-bar-title" data-install-card hidden>
    <div class="install-bar__text">
        <h2 class="install-bar__title" id="install-bar-title">Instala Fuerzalia</h2>
        <p class="install-bar__sub" data-install-text>Ábrela como una app, sin navegador.</p>
        <p class="install-bar__sub" data-install-ios hidden>
            En Safari, pulsa <strong>Compartir</strong> <span class="install-bar__share" aria-hidden="true"><?= icon('share') ?></span>
            y luego <strong>«Añadir a pantalla de inicio»</strong>.
        </p>
    </div>
    <button type="button" class="install-bar__go" data-install-go hidden>Instalar</button>
    <button type="button" class="install-bar__close" data-install-later aria-label="Ahora no" title="Ahora no"><?= icon('x') ?></button>
</aside>
