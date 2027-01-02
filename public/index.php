<?php
/**
 * Fuerzalia - Front controller.
 *
 * Único punto de entrada de la aplicación. Toda petición pasa por aquí
 * (gracias al .htaccess) y se despacha a su controlador.
 *
 * Las rutas van agrupadas por módulo: cuenta, gimnasio, nutrición y
 * asistente de IA. Los endpoints JSON de cada módulo cuelgan de /api.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$router = new Router();

// ---------------------------------------------------------------------
// Autenticación (solo para invitados)
// ---------------------------------------------------------------------
$router->get('/login',          'AuthController@showLogin');
// Entrar con Google: ida a Google y vuelta (GoogleAuthService).
$router->get('/auth/google',          'AuthController@googleRedirect');
$router->get('/auth/google/callback', 'AuthController@googleCallback');
$router->post('/login',         'AuthController@login');

$router->get('/registro',       'AuthController@showRegister');
$router->post('/registro',      'AuthController@register');

$router->get('/recuperar',      'AuthController@showForgot');
$router->post('/recuperar',     'AuthController@sendResetLink');

$router->get('/restablecer',    'AuthController@showReset');
$router->post('/restablecer',   'AuthController@resetPassword');

// «Deshacer» del último borrado (UndoService).
$router->post('/deshacer',      'UndoController@restore');
$router->post('/logout',        'AuthController@logout');
$router->get('/api/sesion',     'AuthController@status');

// Probar sin cuenta: cuenta de invitado de 24 horas con datos de ejemplo.
$router->post('/probar',         'GuestController@start');
$router->get('/probar/guardar',  'GuestController@showClaim');
$router->post('/probar/guardar', 'GuestController@claim');

// Página de respaldo del service worker cuando no hay red. Va sin sesión
// a propósito: se guarda en la caché del navegador, así que no puede
// enseñar datos de nadie.
$router->get('/offline',        'OfflineController@show');
// Páginas legales públicas (las pide Google para entrar con Google).
$router->get('/privacidad',     'LegalController@privacy');
$router->get('/condiciones',    'LegalController@terms');

// ---------------------------------------------------------------------
// Zona privada
// ---------------------------------------------------------------------
$router->get('/',                 'DashboardController@index');
$router->post('/checklist/ocultar', 'DashboardController@hideChecklist');

$router->get('/perfil',           'ProfileController@show');
$router->post('/perfil',          'ProfileController@update');
$router->post('/perfil/macros',   'ProfileController@updateMacros');
$router->post('/perfil/password', 'ProfileController@updatePassword');
$router->post('/perfil/ia',       'ProfileController@updateAi');
$router->post('/perfil/ia/probar', 'ProfileController@testAi');
$router->post('/perfil/ia/quitar', 'ProfileController@removeAiKey');
$router->get('/perfil/exportar',  'ProfileController@export');
$router->get('/perfil/exportar/descargar', 'ProfileController@downloadExport');
$router->post('/perfil/borrar',   'ProfileController@destroyAccount');
// Foto de perfil (perfil-f): subir/cambiar, quitar y la única puerta para
// verla, que comprueba quién la pide (tú, amigos, entrenador, perfil público).
$router->post('/perfil/foto',        'ProfileController@uploadAvatar');
$router->post('/perfil/foto/quitar', 'ProfileController@removeAvatar');
$router->get('/perfil/foto/{id}',    'ProfileController@showAvatar');

// ---------------------------------------------------------------------
// Bienvenida: primeros pasos tras registrarse
// ---------------------------------------------------------------------
$router->get('/bienvenida',           'OnboardingController@start');
$router->get('/bienvenida/uso',       'OnboardingController@usage');
$router->post('/bienvenida/uso',      'OnboardingController@saveUsage');
$router->get('/bienvenida/datos',     'OnboardingController@step1');
$router->post('/bienvenida/datos',    'OnboardingController@saveStep1');
$router->get('/bienvenida/objetivo',  'OnboardingController@step2');
$router->post('/bienvenida/objetivo', 'OnboardingController@saveStep2');
$router->get('/bienvenida/rutina',    'OnboardingController@step3');
$router->post('/bienvenida/rutina',   'OnboardingController@saveStep3');
$router->post('/bienvenida/saltar',   'OnboardingController@skip');
$router->post('/perfil/avisos',   'ProfileController@updateNotifications');

// Enlace de baja del resumen semanal (llega desde el propio correo, sin sesión).
$router->get('/email/baja', 'EmailController@unsubscribe');
$router->post('/perfil/avisos-push', 'ProfileController@updatePushPrefs');

// Ayuno intermitente: protocolo elegido en el perfil (voz-agua-ayuno).
$router->post('/perfil/ayuno', 'ProfileController@updateFasting');

// Avisos en el móvil (Web Push). La suscripción la crea el navegador y
// nos la manda por JSON; aquí solo se guarda, se borra o se prueba.
$router->post('/api/push/suscribir', 'PushController@subscribe');
$router->post('/api/push/baja',      'PushController@unsubscribe');
$router->post('/api/push/prueba',    'PushController@test');

// ---------------------------------------------------------------------
// Amigos y rutinas compartidas
// ---------------------------------------------------------------------
$router->get('/amigos',                            'FriendController@index');
$router->post('/amigos/solicitar',                 'FriendController@sendRequest');
// Las solicitudes cuelgan de /amigos/solicitudes para que «solicitudes»
// no pueda confundirse con el id de una amistad.
$router->post('/amigos/solicitudes/{id}/aceptar',  'FriendController@accept');
$router->post('/amigos/solicitudes/{id}/rechazar', 'FriendController@decline');
$router->post('/amigos/solicitudes/{id}/cancelar', 'FriendController@cancel');
$router->post('/amigos/{id}/eliminar',             'FriendController@remove');

$router->get('/rutinas-compartidas',               'RoutineShareController@index');
$router->get('/rutinas-compartidas/{id}',          'RoutineShareController@show');
$router->post('/rutinas-compartidas/{id}/copiar',  'RoutineShareController@copy');
$router->post('/rutinas-compartidas/{id}/quitar',  'RoutineShareController@revoke');

// ---------------------------------------------------------------------
// Retos con amigos (retos-y-perfil-publico)
// ---------------------------------------------------------------------
$router->get('/retos',                     'ChallengeController@index');
$router->post('/retos',                    'ChallengeController@store');
$router->post('/retos/{id}/aceptar',       'ChallengeController@accept');
$router->post('/retos/{id}/rechazar',      'ChallengeController@decline');
$router->post('/retos/{id}/abandonar',     'ChallengeController@leave');

// ---------------------------------------------------------------------
// Perfil público opcional (retos-y-perfil-publico). Sin autenticación:
// es una página de lectura para quien no tiene cuenta en Fuerzalia.
// ---------------------------------------------------------------------
$router->post('/perfil/privacidad',        'ProfileController@updatePrivacy');

// compartir-entreno: QR y enlace corto. Ver /r/{token}, empezar y guardar
// no piden cuenta (se entra como invitado); el resto es de quien comparte.
$router->post('/gym/dias/{id}/compartir',     'WorkoutLinkController@shareDay');
$router->post('/gym/entrenos/{id}/compartir', 'WorkoutLinkController@shareSession');
$router->get('/r/{token}',                    'WorkoutLinkController@show');
$router->get('/r/{token}/qr',                 'WorkoutLinkController@qr');
$router->post('/r/{token}/empezar',           'WorkoutLinkController@start');
$router->post('/r/{token}/guardar',           'WorkoutLinkController@save');
$router->post('/r/{token}/nombre',            'WorkoutLinkController@showName');
$router->post('/r/{token}/dejar',             'WorkoutLinkController@stop');

$router->get('/u/{slug}',                  'PublicProfileController@show');
$router->get('/u/{slug}/tarjeta.png',      'PublicProfileController@card');

// ---------------------------------------------------------------------
// Gimnasio
// ---------------------------------------------------------------------
$router->get('/gym', 'GymController@index');

// Catálogo de ejercicios
$router->get('/gym/ejercicios',                    'ExerciseController@index');
$router->post('/gym/ejercicios',                   'ExerciseController@store');
$router->get('/gym/ejercicios/{id}',               'ExerciseController@show');
$router->post('/gym/ejercicios/{id}/borrar',       'ExerciseController@destroy');
$router->post('/gym/ejercicios/{id}/imagen',       'ExerciseController@updateMedia');
$router->post('/gym/ejercicios/{id}/imagen/quitar', 'ExerciseController@removeMedia');
$router->post('/gym/ejercicios/{id}/video',         'ExerciseController@updateVideo');

// Rutinas
$router->get('/gym/rutinas',                    'RoutineController@index');
$router->post('/gym/rutinas',                   'RoutineController@store');
// Rutina generada por IA. Va ANTES de /gym/rutinas/{id}: gana la primera
// ruta que casa, y «ia» encajaría también en el marcador {id}.
$router->get('/gym/rutinas/ia',                 'RoutineController@aiForm');
$router->post('/gym/rutinas/ia',                'RoutineController@aiGenerate');
$router->get('/gym/rutinas/{id}',               'RoutineController@show');
$router->get('/gym/rutinas/{id}/imprimir',      'RoutineController@printable');
$router->post('/gym/rutinas/{id}',              'RoutineController@update');
$router->post('/gym/rutinas/{id}/duplicar',     'RoutineController@duplicate');
$router->post('/gym/rutinas/{id}/compartir',    'RoutineShareController@share');
$router->post('/gym/rutinas/{id}/publicar',     'RoutineLibraryController@publish');
$router->post('/gym/rutinas/{id}/despublicar',  'RoutineLibraryController@unpublish');
$router->post('/gym/rutinas/{id}/borrar',       'RoutineController@destroy');
$router->post('/gym/rutinas/{id}/dias',         'RoutineController@addDay');

// Biblioteca pública de rutinas: las de Fuerzalia y las que publica la gente.
$router->get('/gym/biblioteca',                       'RoutineLibraryController@index');
$router->get('/gym/biblioteca/plantillas/{key}',      'RoutineLibraryController@showTemplate');
$router->post('/gym/biblioteca/plantillas/{key}',     'RoutineLibraryController@copyTemplate');
$router->get('/gym/biblioteca/{id}',                  'RoutineLibraryController@show');
$router->post('/gym/biblioteca/{id}/copiar',          'RoutineLibraryController@copy');
$router->post('/gym/biblioteca/{id}/retirar',         'RoutineLibraryController@withdraw');

// Días de rutina
$router->post('/gym/dias/{id}/renombrar',       'RoutineController@renameDay');
$router->post('/gym/dias/{id}/mover',           'RoutineController@moveDay');
$router->post('/gym/dias/{id}/borrar',          'RoutineController@deleteDay');
$router->post('/gym/dias/{id}/ejercicios',      'RoutineController@addExercise');
$router->post('/gym/dias/{id}/orden',           'RoutineController@reorderExercises');

// Ejercicios dentro de un día
$router->post('/gym/rutina-ejercicios/{id}',            'RoutineController@updateExercise');
$router->post('/gym/rutina-ejercicios/{id}/mover',      'RoutineController@moveExercise');
$router->post('/gym/rutina-ejercicios/{id}/borrar',     'RoutineController@removeExercise');

// Entrenamientos
$router->get('/gym/entrenar',                   'WorkoutController@start');
$router->post('/gym/entrenar',                  'WorkoutController@create');
$router->get('/gym/historial',                  'WorkoutController@history');
$router->get('/gym/entrenos/{id}',              'WorkoutController@log');
$router->post('/gym/entrenos/{id}/series',      'WorkoutController@addSet');
$router->post('/gym/entrenos/{id}/cambiar',     'WorkoutController@swapExercise');
$router->post('/gym/entrenos/{id}/cambiar/deshacer', 'WorkoutController@undoSwap');
$router->post('/gym/entrenos/{id}/quitar',      'WorkoutController@removeExercise');
$router->post('/gym/entrenos/{id}/sensacion',   'WorkoutController@saveFeeling');
$router->post('/gym/entrenos/{id}/analizar',    'TrainingAnalysisController@session');
$router->post('/gym/rutinas/{id}/analizar',     'TrainingAnalysisController@routine');
$router->post('/gym/entrenos/{id}/finalizar',   'WorkoutController@finish');
$router->post('/gym/entrenos/{id}/reabrir',     'WorkoutController@reopen');
$router->post('/gym/entrenos/{id}/borrar',      'WorkoutController@destroy');
$router->post('/gym/series/{id}/borrar',        'WorkoutController@deleteSet');

// gym-avanzado: superseries, calentamiento, notas por ejercicio y
// resumen del entreno con récords.
$router->get('/gym/entrenos/{id}/resumen',      'WorkoutController@summary');
$router->post('/gym/ejercicios/{id}/nota',      'ExerciseController@saveNote');

// Progreso y peso corporal
$router->get('/gym/progreso',                   'StatsController@index');
$router->get('/gym/peso',                       'BodyWeightController@index');
$router->post('/gym/peso',                      'BodyWeightController@store');
$router->post('/gym/peso/{id}/borrar',          'BodyWeightController@destroy');

// ---------------------------------------------------------------------
// Cuerpo y progreso: medidas, fotos privadas e importación
// ---------------------------------------------------------------------
$router->get('/cuerpo',                     'BodyController@index');
$router->post('/cuerpo/medidas',            'BodyController@store');
$router->post('/cuerpo/medidas/{id}/borrar', 'BodyController@destroy');

// Las rutas literales van ANTES que las de {id}: si no, «comparar»
// encajaría en el marcador y se tomaría por el id de una foto.
$router->get('/cuerpo/comparar',            'BodyController@compare');
$router->get('/cuerpo/fotos',               'BodyController@photos');
$router->post('/cuerpo/fotos',              'BodyController@uploadPhoto');
// Única puerta a las fotos: comprueba sesión y propiedad (la carpeta del
// disco está cerrada con su propio .htaccess).
$router->get('/cuerpo/fotos/{id}/ver',      'BodyController@showPhoto');
$router->post('/cuerpo/fotos/{id}/borrar',  'BodyController@deletePhoto');

$router->get('/api/cuerpo/medidas',         'BodyController@series');

// Recalibrar el objetivo con el gasto real medido
$router->post('/perfil/gasto-real',         'ProfileController@applyRealTdee');
$router->post('/perfil/gasto-real/quitar',  'ProfileController@revertRealTdee');

// Importar peso y entrenos de otras aplicaciones
$router->get('/perfil/importar',            'ImportController@form');
$router->post('/perfil/importar',           'ImportController@preview');
$router->post('/perfil/importar/confirmar', 'ImportController@confirm');
$router->post('/perfil/importar/cancelar',  'ImportController@cancel');

// ---------------------------------------------------------------------
// Logros
// ---------------------------------------------------------------------
$router->get('/logros', 'AchievementController@index');

// ---------------------------------------------------------------------
// Compartir la semana (tarjeta de progreso en PNG)
// ---------------------------------------------------------------------
$router->get('/compartir',             'ShareController@index');
$router->get('/compartir/semana.png',  'ShareController@image');

// ---------------------------------------------------------------------
// Endpoints JSON (fetch). Todos exigen sesión y token CSRF en POST.
// ---------------------------------------------------------------------
$router->get('/api/gym/ultima-vez',             'WorkoutController@lastPerformance');
$router->get('/api/gym/stats/ejercicio',        'StatsController@exerciseProgress');
$router->get('/api/gym/stats/volumen',          'StatsController@weeklyVolume');
$router->get('/api/gym/stats/grupos',           'StatsController@muscleVolume');
$router->get('/api/gym/stats/peso',             'StatsController@bodyWeight');

// ---------------------------------------------------------------------
// Nutrición
// ---------------------------------------------------------------------
$router->get('/nutricion',                          'NutritionController@index');
$router->get('/nutricion/semana',                   'NutritionController@week');
$router->get('/nutricion/foto',                     'NutritionController@photoForm');
$router->post('/nutricion/foto',                    'NutritionController@analyzePhoto');
// Comida descrita en texto: se revisa en la misma página que la foto.
$router->post('/nutricion/texto',                   'NutritionController@analyzeText');
$router->post('/nutricion/comidas',                 'NutritionController@addEntry');
// Antes de /nutricion/comidas/{id}: si no, «estimada» se tomaría por un id.
$router->post('/nutricion/comidas/estimada',        'NutritionController@addEstimated');
$router->post('/nutricion/comidas/{id}',            'NutritionController@updateEntry');
$router->post('/nutricion/comidas/{id}/borrar',     'NutritionController@deleteEntry');
$router->post('/nutricion/copiar',                  'NutritionController@copyDay');

// Agua: tarjeta compacta en inicio y en el diario (voz-agua-ayuno).
$router->post('/nutricion/agua',           'NutritionController@addWater');
$router->post('/nutricion/agua/deshacer',  'NutritionController@undoWater');

// Ayuno intermitente (voz-agua-ayuno).
$router->get('/nutricion/ayuno',            'FastingController@index');
$router->post('/nutricion/ayuno/empezar',   'FastingController@start');
$router->post('/nutricion/ayuno/terminar',  'FastingController@finish');
$router->post('/nutricion/ayuno/protocolo', 'FastingController@protocol');

// Plantillas de comidas. Las rutas literales van antes que las de {id}.
$router->get('/nutricion/plantillas',                   'MealTemplateController@index');
$router->post('/nutricion/plantillas',                  'MealTemplateController@store');
$router->post('/nutricion/plantillas/{id}',             'MealTemplateController@update');
$router->post('/nutricion/plantillas/{id}/aplicar',     'MealTemplateController@apply');
$router->post('/nutricion/plantillas/{id}/borrar',      'MealTemplateController@destroy');
$router->post('/nutricion/plantilla-items/{id}/borrar', 'MealTemplateController@removeItem');

// Alimentos
$router->get('/nutricion/alimentos',                'FoodController@index');
$router->post('/nutricion/alimentos',               'FoodController@store');
// Foto de la etiqueta nutricional: la IA rellena el formulario de crear.
$router->post('/nutricion/alimentos/etiqueta',      'FoodController@analyzeLabel');
$router->post('/nutricion/alimentos/{id}/borrar',   'FoodController@destroy');
$router->post('/nutricion/alimentos/{id}/favorito', 'FoodController@favorite');

// Recetas
$router->get('/nutricion/recetas',                  'RecipeController@index');
$router->post('/nutricion/recetas',                 'RecipeController@store');

// --- nutricion-avanzada: recetas con lo que tienes en la nevera ---
// Van ANTES de /nutricion/recetas/{id}: gana la primera ruta que casa, y
// «ideas» o «guardar-idea» encajarían también en el marcador {id}.
$router->post('/nutricion/recetas/ideas',           'RecipeController@aiIdeas');
$router->post('/nutricion/recetas/guardar-idea',    'RecipeController@saveIdea');
$router->get('/nutricion/recetas/{id}',             'RecipeController@show');
$router->post('/nutricion/recetas/{id}',            'RecipeController@update');
$router->post('/nutricion/recetas/{id}/borrar',     'RecipeController@destroy');
$router->post('/nutricion/recetas/{id}/ingredientes', 'RecipeController@addItem');
$router->post('/nutricion/recetas/{id}/al-diario',  'RecipeController@addToDiary');
$router->post('/nutricion/receta-items/{id}',        'RecipeController@updateItem');
$router->post('/nutricion/receta-items/{id}/borrar', 'RecipeController@removeItem');

// Endpoints JSON de nutrición
$router->get('/api/nutricion/alimentos',            'FoodController@search');
$router->get('/api/nutricion/codigo',               'FoodController@barcode');
$router->get('/api/nutricion/resumen',              'NutritionController@daySummary');
$router->get('/api/nutricion/stats/semana',         'NutritionController@weekStats');

// --- nutricion-avanzada: lo que sueles tomar a esta hora ---
$router->get('/api/nutricion/sugerencias',          'NutritionController@suggestions');

// ---------------------------------------------------------------------
// Agente nutricional con IA
// ---------------------------------------------------------------------
$router->get('/ia',                          'AiController@index');

// Chat
$router->get('/ia/chat',                     'AiController@chat');
$router->post('/ia/chat',                    'AiController@sendMessage');
$router->post('/ia/chat/borrar',             'AiController@deleteThread');

// Alternativas a una comida
$router->get('/ia/alternativas',             'AiController@alternativesForm');
$router->post('/ia/alternativas',            'AiController@alternatives');

// Coach semanal
$router->get('/ia/coach',                    'CoachController@index');
$router->post('/ia/coach',                   'CoachController@analyze');

// Planes de dieta
$router->get('/ia/dietas',                   'DietPlanController@index');
$router->post('/ia/dietas',                  'DietPlanController@generate');
$router->get('/ia/dietas/{id}',              'DietPlanController@show');
$router->get('/ia/dietas/{id}/compra',       'DietPlanController@shoppingList');
$router->post('/ia/dietas/{id}/aplicar',     'DietPlanController@applyDay');
$router->post('/ia/dietas/{id}/activar',     'DietPlanController@activate');
$router->post('/ia/dietas/{id}/borrar',      'DietPlanController@destroy');

// ---------------------------------------------------------------------
// entrenador-y-admin: modo entrenador (apartado «Clientes»)
//
// Las rutas literales van ANTES de las que llevan {id}, y las acciones
// del cliente cuelgan de /entrenador/invitaciones para que «invitaciones»
// no pueda confundirse con el id de un cliente.
// ---------------------------------------------------------------------
$router->get('/entrenador',                                'TrainerController@index');
$router->post('/entrenador/invitar',                       'TrainerController@invite');
$router->post('/entrenador/invitaciones/{id}/aceptar',     'TrainerController@acceptInvite');
$router->post('/entrenador/invitaciones/{id}/rechazar',    'TrainerController@declineInvite');
$router->get('/entrenador/clientes/{id}',                  'TrainerController@show');
$router->post('/entrenador/clientes/{id}/rutina',          'TrainerController@assignRoutine');
$router->post('/entrenador/clientes/{id}/dieta',           'TrainerController@assignDietPlan');
$router->post('/entrenador/clientes/{id}/nota',            'TrainerController@sendMessage');
$router->post('/entrenador/clientes/{id}/apuntes',         'TrainerController@saveNotes');
$router->post('/entrenador/clientes/{id}/terminar',        'TrainerController@endRelation');

// alta-entrenador: hacerse entrenador (pasos 1 a 3), aceptar desde el
// enlace propio /e/{slug} o con el código (paso 4) y mandar el programa
// al cliente nuevo (paso 5). /e/{slug} se ve también sin sesión.
$router->get('/entrenador/empezar',                        'TrainerController@start');
$router->post('/entrenador/empezar',                       'TrainerController@activate');
$router->get('/entrenador/perfil',                         'TrainerController@profile');
$router->post('/entrenador/perfil',                        'TrainerController@saveProfile');
$router->get('/entrenador/invitar',                        'TrainerController@invitePage');
$router->post('/entrenador/invitar/{id}/reenviar',         'TrainerController@resendInvite');
$router->post('/entrenador/invitar/{id}/retirar',          'TrainerController@cancelInvite');
$router->get('/entrenador/clientes/{id}/programa',         'TrainerController@programForm');
$router->post('/entrenador/clientes/{id}/programa',        'TrainerController@sendProgram');
$router->get('/e',                                         'TrainerController@byCode');
$router->get('/e/{slug}',                                  'TrainerController@landing');
$router->get('/e/{slug}/foto',                             'TrainerController@photo');
$router->post('/e/{slug}/aceptar',                         'TrainerController@acceptLink');
$router->post('/mi-entrenador/{relacion}/compartir',       'ChatController@updateShares');
$router->post('/mi-entrenador/{relacion}/objetivos',       'ChatController@adoptTargets');

// El interruptor «Soy entrenador» y la revocación viven en el perfil.
$router->post('/perfil/entrenador',                        'ProfileController@updateCoachMode');
$router->post('/perfil/uso',                               'ProfileController@updateUsageMode');
$router->post('/perfil/entrenadores/{id}/revocar',         'TrainerController@revoke');

// ---------------------------------------------------------------------
// entrenador-y-admin: panel de administración (solo rol 'admin')
// ---------------------------------------------------------------------
$router->get('/admin',                                     'AdminController@index');
$router->get('/admin/usuarios',                            'AdminController@users');
$router->post('/admin/usuarios/{id}/rol',                  'AdminController@changeRole');
$router->post('/admin/usuarios/{id}/estado',               'AdminController@toggleActive');

// ---------------------------------------------------------------------
// infraestructura: auditoría, cola de trabajos y copias de seguridad (en /admin)
// ---------------------------------------------------------------------
$router->get('/admin/auditoria',                           'AdminController@auditLog');
$router->get('/admin/copias/{archivo}',                    'AdminController@downloadBackup');

// ---------------------------------------------------------------------
// comer-mejor: planificador semanal, batch cooking, porciones reales,
// presupuesto semanal, comida estimada, cafeína y alcohol.
//
// Las rutas literales van ANTES de las que llevan {id}: gana la primera
// que casa, y «compra» o «copiar» no deben tomarse por el id de una casilla.
// ---------------------------------------------------------------------
$router->get('/nutricion/plan-semanal',                    'MealPlanController@index');
$router->get('/nutricion/plan-semanal/compra',             'MealPlanController@shoppingList');
$router->post('/nutricion/plan-semanal/casillas',          'MealPlanController@store');
$router->post('/nutricion/plan-semanal/casillas/{id}/mover',  'MealPlanController@move');
$router->post('/nutricion/plan-semanal/casillas/{id}/borrar', 'MealPlanController@destroy');
$router->post('/nutricion/plan-semanal/copiar',            'MealPlanController@copyPrevious');
$router->post('/nutricion/plan-semanal/vaciar',            'MealPlanController@clear');
$router->post('/nutricion/plan-semanal/al-diario',         'MealPlanController@sendToDiary');

// Diario: confirmar lo planificado y apuntar una comida estimada.
// No cuelgan de /nutricion/comidas/... porque ahí ya manda la ruta
// /nutricion/comidas/{id}, que está declarada más arriba y casaría antes.
$router->post('/nutricion/estimacion',                     'NutritionController@addEstimate');
$router->post('/nutricion/planificadas/borrar',            'NutritionController@discardPlanned');
$router->post('/nutricion/comidas/{id}/comido',            'NutritionController@confirmEntry');

// Batch cooking
$router->post('/nutricion/recetas/{id}/cocinada',          'RecipeController@cookBatch');
$router->post('/nutricion/lotes/{id}/borrar',              'RecipeController@discardBatch');

// Porciones reales
$router->get('/api/nutricion/porciones',                   'FoodController@portions');
$router->post('/nutricion/alimentos/{id}/porciones',       'FoodController@addPortion');
$router->post('/nutricion/porciones/{id}/borrar',          'FoodController@destroyPortion');

// Cafeína y alcohol
$router->post('/nutricion/estimulantes',                   'StimulantController@store');
$router->post('/nutricion/estimulantes/{id}/borrar',       'StimulantController@destroy');

// Objetivo semanal (día flexible) y plan de dieta al planificador
$router->post('/perfil/objetivo-semanal',                  'ProfileController@updateWeeklyBudget');
$router->post('/ia/dietas/{id}/al-planificador',           'DietPlanController@sendToPlanner');

// ---------------------------------------------------------------------
// entrenar-mejor: planes de progresión, test de fuerza y movilidad
// ---------------------------------------------------------------------

// Test de fuerza: paso opcional de la bienvenida y «Calcular mis máximos».
$router->get('/bienvenida/fuerza',            'StrengthTestController@onboardingForm');
$router->post('/bienvenida/fuerza',           'StrengthTestController@save');
$router->get('/gym/maximos',                  'StrengthTestController@form');
$router->post('/gym/maximos',                 'StrengthTestController@save');

// Plan de progresión de un ejercicio de la rutina.
$router->post('/gym/rutina-ejercicios/{id}/progresion', 'RoutineController@updateProgression');

// Movilidad y estiramientos. La lista va ANTES que el detalle con {id}.
$router->get('/gym/movilidad',                'MobilityController@index');
$router->get('/gym/movilidad/{id}',           'MobilityController@show');
$router->post('/gym/movilidad/{id}/terminar', 'MobilityController@finish');

// Semana de descarga (DeloadService).
$router->post('/gym/descarga',          'DeloadController@start');
$router->post('/gym/descarga/posponer', 'DeloadController@snooze');
$router->post('/gym/descarga/terminar', 'DeloadController@finish');

// ---------------------------------------------------------------------
// cardio-y-salud: cardio, sueño, recuperación, ciclo y API de salud
// ---------------------------------------------------------------------

// Cardio y actividades (dentro del módulo de gimnasio)
$router->get('/gym/cardio',                 'CardioController@index');
$router->post('/gym/cardio',                'CardioController@store');
$router->post('/gym/cardio/{id}/borrar',    'CardioController@destroy');
$router->get('/api/gym/cardio/semanas',     'CardioController@weeklySeries');

// Sueño y recuperación
$router->get('/salud/sueno',                'HealthController@sleep');
$router->post('/salud/sueno',               'HealthController@storeSleep');
$router->post('/salud/sueno/{id}/borrar',   'HealthController@destroySleep');
$router->get('/api/salud/sueno',            'HealthController@sleepSeries');

// Ciclo menstrual (opcional: hay que activarlo en Perfil > Salud)
$router->get('/salud/ciclo',                'HealthController@cycle');
$router->post('/salud/ciclo/empezar',       'HealthController@startPeriod');
$router->post('/salud/ciclo/terminar',      'HealthController@finishPeriod');
$router->post('/salud/ciclo/{id}/borrar',   'HealthController@destroyPeriod');
$router->post('/perfil/salud',              'ProfileController@updateHealth');

// Conexiones: tokens personales para Atajos de iOS y Health Auto Export.
// Las rutas literales van ANTES de las de {id}.
$router->get('/perfil/conexiones',          'ConnectionController@index');
$router->get('/perfil/conexiones/atajos',   'ConnectionController@shortcuts');
$router->post('/perfil/conexiones/tokens',  'ConnectionController@store');
$router->post('/perfil/conexiones/tokens/{id}/revocar', 'ConnectionController@revoke');
$router->post('/perfil/conexiones/probar',  'ConnectionController@test');

// API de salud con token personal (Authorization: Bearer ...). Sin sesión
// ni CSRF: al otro lado hay un Atajo, no un navegador.
$router->any('/api/v1/salud/ping',          'HealthApiController@ping');
$router->post('/api/v1/salud/actividades',  'HealthApiController@activities');
$router->post('/api/v1/salud/entrenos',     'HealthApiController@workouts');
$router->post('/api/v1/salud/sueno',        'HealthApiController@sleep');
$router->post('/api/v1/salud/peso',         'HealthApiController@weight');

// ---------------------------------------------------------------------
// entrenador-y-grupos: chat entrenador–cliente, programas y grupos
//
// Las rutas literales van ANTES de las que llevan {slug}, y las acciones
// sobre una publicación cuelgan de /grupos/publicaciones para que no
// puedan confundirse con el nombre de un grupo.
// ---------------------------------------------------------------------

// Chat: la misma conversación vista desde los dos lados.
$router->get('/entrenador/clientes/{id}/chat',  'ChatController@coach');
$router->get('/mi-entrenador',                  'ChatController@client');
$router->get('/mi-entrenador/{relacion}',       'ChatController@clientChat');
$router->post('/chat/{relacion}/enviar',        'ChatController@send');
$router->get('/chat/{relacion}/foto/{id}',      'ChatController@photo');
$router->get('/api/chat/{relacion}/desde/{id}', 'ChatController@since');

// Programas de varias semanas.
$router->get('/entrenador/programas',                 'ProgramController@index');
$router->post('/entrenador/programas',                'ProgramController@store');
$router->get('/entrenador/programas/{id}',            'ProgramController@show');
$router->post('/entrenador/programas/{id}',           'ProgramController@update');
$router->post('/entrenador/programas/{id}/semana',    'ProgramController@saveWeek');
$router->post('/entrenador/programas/{id}/asignar',   'ProgramController@assign');
$router->post('/entrenador/programas/{id}/borrar',    'ProgramController@destroy');
$router->post('/entrenador/asignaciones/{id}/parar',  'ProgramController@stopAssignment');
$router->get('/entrenador/checkins/{id}/foto/{fotoId}', 'ProgramController@checkinPhoto');

// Check-in semanal del cliente.
$router->get('/mi-programa/checkin',  'ProgramController@checkinForm');
$router->post('/mi-programa/checkin', 'ProgramController@saveCheckin');

// Grupos.
$router->get('/grupos',                             'GroupController@index');
$router->post('/grupos',                            'GroupController@store');
$router->get('/grupos/unirse',                      'GroupController@joinPasted');
$router->get('/grupos/unirse/{code}',               'GroupController@joinByLink');
$router->post('/grupos/publicaciones/{id}/gusta',   'GroupController@toggleLike');
$router->post('/grupos/publicaciones/{id}/borrar',  'GroupController@deletePost');
$router->get('/grupos/{slug}',                      'GroupController@show');
$router->post('/grupos/{slug}/publicar',            'GroupController@publish');
$router->post('/grupos/{slug}/ajustes',             'GroupController@update');
$router->post('/grupos/{slug}/codigo',              'GroupController@regenerateCode');
$router->post('/grupos/{slug}/expulsar',            'GroupController@kick');
$router->post('/grupos/{slug}/ranking',             'GroupController@toggleRanking');
$router->post('/grupos/{slug}/reto',                'GroupController@createChallenge');
$router->post('/grupos/{slug}/salir',               'GroupController@leave');
$router->post('/grupos/{slug}/borrar',              'GroupController@destroy');

// ---------------------------------------------------------------------
// metas-e-informes: metas explícitas e informe mensual descargable
// ---------------------------------------------------------------------
$router->get('/metas',                        'GoalController@index');
$router->post('/metas',                       'GoalController@store');
$router->get('/metas/nueva',                  'GoalController@create');
$router->get('/metas/{id}',                   'GoalController@show');
$router->post('/metas/{id}/progreso',         'GoalController@checkin');
$router->post('/metas/{id}/abandonar',        'GoalController@abandon');

$router->get('/informes',                     'ReportController@index');
$router->get('/informes/{mes}',               'ReportController@show');
$router->get('/informes/{mes}/pdf',           'ReportController@pdf');
$router->post('/informes/{mes}/entrenador',   'ReportController@shareWithCoach');
$router->get('/entrenador/clientes/{id}/informes/{mes}', 'ReportController@showForClient');

// ---------------------------------------------------------------------
// experiencia: datos de ejemplo, buscador global, tarjetas del inicio
// y apariencia
// ---------------------------------------------------------------------
$router->post('/demo/cargar',        'DemoController@store');
$router->post('/demo/borrar',        'DemoController@destroy');

$router->get('/api/buscar',          'SearchController@search');

$router->post('/inicio/tarjetas',    'DashboardController@saveLayout');
$router->post('/perfil/apariencia',  'ProfileController@updateAppearance');

$router->dispatch();
