<?php
/**
 * Lo que ve quien abre un entreno compartido (/r/{token}).
 *
 * @var array<string, mixed>      $link
 * @var bool                      $isOwner
 * @var bool                      $isMember    ha iniciado sesión
 * @var array<string, mixed>|null $openSession su entreno en marcha, si lo hay
 * @var bool                      $isDoingIt   ese entreno es este mismo
 */

$action = url('/r/' . $link['token']);
$who    = $link['shown_name'];

$restLabel = static function (int $seconds): string {
    return $seconds >= 60 && $seconds % 60 === 0 ? ($seconds / 60) . ' min' : $seconds . ' s';
};
?>
<div class="wl-page">
    <header class="wl-head">
        <p class="wl-text"><?= $isOwner ? 'Así lo ve tu compañero' : e($who !== '' ? $who . ' te pasa su entreno' : 'Te pasan este entreno') ?></p>
        <h1 class="wl-title"><?= e($link['name']) ?></h1>
        <p class="wl-text"><?= e(plural(count($link['exercises']), 'ejercicio', 'ejercicios')) ?></p>
    </header>

    <?php if ($isOwner) : ?>
        <div class="wl-actions">
            <a class="btn btn--primary btn--block" href="<?= e($action . '/qr') ?>"><?= icon('share') ?> Ver el QR</a>
        </div>
    <?php elseif ($isDoingIt) : ?>
        <section class="wl-open" aria-labelledby="wl-open-title">
            <h2 id="wl-open-title">Ya estás haciendo este entreno</h2>
            <a class="btn btn--primary btn--block" href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Seguir donde lo dejé</a>
        </section>
    <?php elseif ($openSession !== null) : ?>
        <section class="wl-open" aria-labelledby="wl-open-title">
            <h2 id="wl-open-title">Tienes un entreno en marcha</h2>
            <p>Termina antes «<?= e(trim((string) $openSession['title']) ?: 'Entreno') ?>». Este te lo puedes guardar para luego.</p>
            <a class="btn btn--primary btn--block" href="<?= e(url('/gym/entrenos/' . $openSession['id'])) ?>">Seguir con el mío</a>
            <form method="post" action="<?= e($action . '/guardar') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--block">Guardar este para luego</button>
            </form>
        </section>
    <?php else : ?>
        <div class="wl-actions">
            <form method="post" action="<?= e($action . '/empezar') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--block"><?= icon('play') ?> Hacer este entreno ahora</button>
            </form>
            <form method="post" action="<?= e($action . '/guardar') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary btn--block"><?= icon('plus') ?> Guardar en mis rutinas</button>
            </form>
            <p class="wl-note">
                <?php if ($isMember) : ?>
                    Los kilos salen de tus entrenos, no de los suyos.
                <?php else : ?>
                    No hace falta cuenta. Si ya tienes una, <a href="<?= e(url('/login')) ?>">entra</a> y verás tus kilos.
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <ol class="wl-list" aria-label="Ejercicios">
        <?php foreach ($link['exercises'] as $item) : ?>
            <?php
            $min  = (int) $item['target_reps_min'];
            $max  = (int) $item['target_reps_max'];
            $rest = (int) $item['target_rest_sec'];
            ?>
            <li>
                <span class="wl-list__name"><?= e($item['name']) ?></span>
                <span class="wl-list__dose">
                    <?= e(plural((int) $item['target_sets'], 'serie', 'series')) ?> de <?= e($max > $min ? $min . ' a ' . $max : (string) $min) ?>
                    <?= $rest > 0 ? '· descanso ' . e($restLabel($rest)) : '' ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
