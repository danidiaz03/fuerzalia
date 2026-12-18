<?php
/**
 * Aviso sanitario. Se muestra en todas las pantallas del agente de IA.
 * Va plegado: la frase clave siempre visible y el detalle a un toque,
 * para que no ocupe media pantalla en cada página.
 */
?>
<details class="disclaimer" role="note">
    <summary><?= icon('info') ?> <span>Esto no es consejo médico</span> <?= icon('chevron-down', 'disclaimer__chev') ?></summary>
    <p>
        Las respuestas y los planes los genera un modelo de lenguaje y pueden contener errores
        en las cantidades o en los valores nutricionales. No sustituyen a un
        dietista-nutricionista colegiado ni a tu médico. Si tienes alguna patología, tomas
        medicación, estás embarazada o tienes o has tenido un trastorno de la conducta
        alimentaria, consulta con un profesional sanitario antes de cambiar tu alimentación.
    </p>
</details>
