<?php
/**
 * Fuerzalia - Checklist «Empieza bien» del inicio.
 *
 * Seis pasos que se marcan solos según lo que el usuario ya ha hecho:
 * perfil completo, primer peso, primer entreno, primera comida, clave de
 * IA guardada e instalar la app en el móvil. El último no se puede
 * comprobar desde el servidor (el navegador no lo cuenta), así que se
 * muestra como instrucciones y no cuenta para dar la lista por acabada.
 *
 * La tarjeta desaparece cuando todo lo comprobable está hecho o cuando
 * el usuario pulsa «Ocultar» (user_profiles.hide_checklist, para que la
 * decisión valga en todos sus dispositivos).
 */

declare(strict_types=1);

final class OnboardingChecklist
{
    /**
     * Estado de la checklist, o null si no hay que mostrarla.
     *
     * @param array<string, mixed> $profile
     * @return array{items: array<int, array<string, mixed>>, done:int, total:int, resume_onboarding:bool}|null
     */
    public static function forUser(int $userId, array $profile): ?array
    {
        if ((int) ($profile['hide_checklist'] ?? 0) === 1) {
            return null;
        }

        $items = [
            [
                'key'    => 'perfil',
                'label'  => 'Completa tu perfil',
                'hint'   => 'Con tu altura, peso y edad calculamos tus calorías y macros objetivo.',
                'done'   => UserProfile::isComplete($profile),
                'url'    => '/perfil',
                'action' => 'Ir al perfil',
            ],
            [
                'key'    => 'peso',
                'label'  => 'Anota tu primer peso',
                'hint'   => 'Pésate por la mañana, en ayunas, y apúntalo. La gráfica hace el resto.',
                'done'   => BodyWeight::latest($userId) !== null,
                'url'    => '/gym/peso',
                'action' => 'Anotar peso',
            ],
            [
                'key'    => 'entreno',
                'label'  => 'Registra tu primer entreno',
                'hint'   => 'Peso, repeticiones y RPE por serie. La próxima vez verás lo que hiciste.',
                'done'   => WorkoutSession::totalFor($userId) > 0,
                'url'    => '/gym/entrenar',
                'action' => 'Entrenar',
            ],
            [
                'key'    => 'comida',
                'label'  => 'Apunta tu primera comida',
                'hint'   => 'Busca el alimento, pon los gramos y listo. O hazle una foto al plato.',
                'done'   => MealEntry::countForUser($userId) > 0,
                'url'    => '/nutricion',
                'action' => 'Abrir el diario',
            ],
            [
                'key'    => 'ia',
                'label'  => 'Guarda tu clave de IA',
                'hint'   => 'Activa el chat, los planes de dieta y el análisis de fotos con tu propia clave.',
                'done'   => UserAiSettings::hasKey(UserAiSettings::forUser($userId)),
                'url'    => '/perfil#ia',
                'action' => 'Configurar la IA',
            ],
            [
                'key'     => 'app',
                'label'   => 'Instala la app en el móvil',
                'hint'    => 'Sin barra del navegador y con icono en tu pantalla de inicio.',
                'done'    => null, // No se puede saber desde el servidor.
                'install' => true,
            ],
        ];

        $checkable = array_filter($items, static fn (array $item): bool => $item['done'] !== null);
        $done      = count(array_filter($checkable, static fn (array $item): bool => $item['done'] === true));
        $total     = count($checkable);

        // Todo lo comprobable hecho: la tarjeta ya no aporta nada.
        if ($done >= $total) {
            return null;
        }

        return [
            'items'             => $items,
            'done'              => $done,
            'total'             => $total,
            'resume_onboarding' => UserProfile::needsOnboarding($profile),
        ];
    }
}
