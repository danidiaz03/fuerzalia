<?php
/**
 * Logros: el último conseguido destacado y el resto por temas, como
 * medallas (los que faltan, con candado y cuánto llevas).
 *
 * @var array<int, array{code: string, title: string, description: string, icon: string, earned: bool, earned_at: ?string}> $achievements
 * @var array<string, array{0: int, 1: int}> $progress
 */

$months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$whenEarned = static function (string $datetime) use ($months): string {
    $date = substr($datetime, 0, 10);
    $days = (int) round((strtotime(today()) - strtotime($date)) / 86400);
    if ($days === 0) {
        return 'hoy';
    }
    if ($days === 1) {
        return 'ayer';
    }
    $ts = strtotime($date);

    return date('j', $ts) . ' de ' . $months[(int) date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' de ' . date('Y', $ts) : '');
};

$groups = [
    'Constancia'      => ['racha_7', 'racha_30', 'semana_completa', 'peso_10'],
    'Fuerza'          => ['primer_entreno', 'entrenos_10', 'entrenos_50', 'primer_record', 'primer_reto_ganado'],
    'Comida y metas'  => ['comidas_7_dias', 'meta_cumplida'],
];
$byCode = [];
foreach ($achievements as $a) {
    $byCode[$a['code']] = $a;
}
// Lo que no esté en ningún grupo va al final, para no perder ninguno.
$grouped = array_merge(...array_values($groups));
$rest = array_values(array_diff(array_keys($byCode), $grouped));
if ($rest !== []) {
    $groups['Otros'] = $rest;
}

$earned = array_values(array_filter($achievements, static fn (array $a): bool => $a['earned']));
$latest = $earned[0] ?? null; // allWithStatus() los trae del más reciente al más antiguo
$lockIcon = '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3"/></svg>';
?>
<div class="page-head">
    <div class="page-head__main cu-head">
        <?= back_link('/', 'Inicio') ?>
        <h1 class="page-title">Logros</h1>
        <span class="cu-head__count"><?= e((string) count($earned)) ?> de <?= e((string) count($achievements)) ?></span>
    </div>
</div>

<div class="cu-narrow cu-medals-page">
<?php if ($latest !== null) : ?>
    <section class="cu-hero cu-hero--row" aria-label="Último logro">
        <span class="cu-medal cu-medal--big" aria-hidden="true"><?= icon($latest['icon']) ?></span>
        <span class="cu-hero__body">
            <span class="cu-hero__kicker">Último · <?= e($whenEarned((string) $latest['earned_at'])) ?></span>
            <span class="cu-hero__name"><?= e($latest['title']) ?></span>
            <span class="cu-hero__desc"><?= e($latest['description']) ?></span>
        </span>
    </section>
<?php else : ?>
    <section class="cu-hero">
        <span class="cu-hero__name">Tu primer logro está cerca</span>
        <span class="cu-hero__text">Se consiguen solos: entrenando, apuntando lo que comes y tu peso.</span>
    </section>
<?php endif; ?>

<?php foreach ($groups as $groupTitle => $codes) :
    $items = array_values(array_filter(array_map(static fn (string $c) => $byCode[$c] ?? null, $codes)));
    if ($items === []) {
        continue;
    }
?>
    <section class="cu-section" aria-labelledby="logros-<?= e(md5($groupTitle)) ?>">
        <h2 class="cu-section__title" id="logros-<?= e(md5($groupTitle)) ?>"><?= e($groupTitle) ?></h2>
        <ul class="cu-medals">
            <?php foreach ($items as $a) :
                $p = $progress[$a['code']] ?? null;
                $status = $a['earned']
                    ? $whenEarned((string) $a['earned_at'])
                    : ($p !== null ? $p[0] . ' de ' . $p[1] : 'todavía no');
            ?>
                <li class="cu-medals__item<?= $a['earned'] ? ' is-earned' : '' ?>">
                    <span class="cu-medal" aria-hidden="true"><?= $a['earned'] ? icon($a['icon']) : $lockIcon ?></span>
                    <span class="cu-medals__title"><?= e($a['title']) ?></span>
                    <span class="cu-medals__status">
                        <span class="sr-only"><?= $a['earned'] ? 'Conseguido:' : 'Pendiente:' ?></span>
                        <?= e($status) ?>
                    </span>
                    <span class="sr-only"><?= e($a['description']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>
</div>
