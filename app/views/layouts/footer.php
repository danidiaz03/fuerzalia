<?php
/**
 * Pie común. Comparte el ancho y los márgenes del contenido (.container)
 * para que quede alineado con las tarjetas, no descolgado del borde.
 *
 * @var array<string, mixed>|null $user
 */
?>
</main>

<footer class="footer">
    <div class="footer__inner">
        <p class="footer__brand">
            <span class="brand__mark" aria-hidden="true"><?= icon('dumbbell') ?></span>
            <span>Fuerza<span class="brand__accent">lia</span> · Seguimiento de entrenamiento y nutrición</span>
        </p>
        <p class="footer__disclaimer">
            La información de esta aplicación es orientativa y no sustituye el consejo
            de un profesional sanitario o de un dietista-nutricionista colegiado.
        </p>
        <p class="footer__links">
            <a href="<?= e(url('/privacidad')) ?>">Privacidad</a>
            <a href="<?= e(url('/condiciones')) ?>">Condiciones de uso</a>
        </p>
    </div>
</footer>

</body>
</html>
