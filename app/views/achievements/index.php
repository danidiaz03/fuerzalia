<?php
/**
 * Logros: conseguidos y pendientes.
 *
 * @var array<int, array{code: string, title: string, description: string, icon: string, earned: bool, earned_at: ?string}> $achievements
 */
?>
<div class="page-head">
    <div class="page-head__main">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Tus logros</h1>
        <p class="page-lead">Se consiguen solos, a medida que entrenas, comes y anotas tu peso.</p>
    </div>
</div>

<section class="card">
    <div class="achievement-grid">
        <?php foreach ($achievements as $achievement) : ?>
            <div class="achievement-badge <?= $achievement['earned'] ? '' : 'achievement-badge--pending' ?>">
                <span class="achievement-badge__icon"><?= icon($achievement['icon']) ?></span>
                <div class="achievement-badge__body">
                    <strong><?= e($achievement['title']) ?></strong>
                    <span><?= e($achievement['description']) ?></span>
                    <?php if ($achievement['earned']) : ?>
                        <span class="achievement-badge__date">Conseguido el <?= e(format_date(substr((string) $achievement['earned_at'], 0, 10))) ?></span>
                    <?php else : ?>
                        <span class="achievement-badge__date">Todavía no</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
