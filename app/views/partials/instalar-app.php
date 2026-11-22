<?php
/**
 * Tarjeta «Instala Fuerzalia» del inicio. Sale oculta: instalar.js decide
 * si se enseña (móvil, segunda visita o más, no instalada todavía y sin
 * un «Ahora no» reciente) y qué variante:
 *   - Android / Chrome: botón que abre el diálogo de instalación del
 *     sistema (evento beforeinstallprompt).
 *   - iPhone / iPad (Safari no tiene ese diálogo): los dos pasos a mano.
 */
?>
<section class="card install-card" data-install-card hidden>
    <div class="install-card__body">
        <span class="install-card__icon" aria-hidden="true"><?= icon('smartphone') ?></span>
        <div>
            <h2 class="card__title">Tenla a un toque</h2>
            <p class="card__note" data-install-text>
                Instala Fuerzalia en tu pantalla de inicio: se abre a pantalla completa,
                más rápido y sin la barra del navegador.
            </p>
            <p class="card__note" data-install-ios hidden>
                En Safari, pulsa <strong>Compartir</strong> <span class="install-card__share" aria-hidden="true"><?= icon('share') ?></span>
                y después <strong>«Añadir a pantalla de inicio»</strong>.
            </p>
        </div>
    </div>
    <div class="actions-row">
        <button type="button" class="btn btn--primary btn--sm" data-install-go hidden><?= icon('download') ?> Instalar</button>
        <button type="button" class="btn btn--ghost btn--sm" data-install-later><?= icon('x') ?> Ahora no</button>
    </div>
</section>
