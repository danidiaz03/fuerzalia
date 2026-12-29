-- =====================================================================
-- Fuerzalia - Datos iniciales
--
-- Impórtalo DESPUÉS de schema.sql, en la misma base de datos.
-- Contiene el catálogo global de ejercicios (user_id = NULL) y una base
-- de alimentos básicos (source = 'seed'), todos con valores por 100 g.
--
-- Es idempotente: puedes volver a importarlo sin duplicar filas.
-- =====================================================================

SET NAMES utf8mb4;


-- ---------------------------------------------------------------------
-- EJERCICIOS (catálogo global, disponible para todos los usuarios)
-- ---------------------------------------------------------------------
INSERT INTO `exercises` (`user_id`, `name`, `muscle_group`, `equipment`, `is_custom`, `is_unilateral`) VALUES
-- Pecho
(NULL, 'Press de banca con barra',            'chest',      'barbell',    0, 0),
(NULL, 'Press inclinado con barra',           'chest',      'barbell',    0, 0),
(NULL, 'Press declinado con barra',           'chest',      'barbell',    0, 0),
(NULL, 'Press de banca con mancuernas',       'chest',      'dumbbell',   0, 0),
(NULL, 'Press inclinado con mancuernas',      'chest',      'dumbbell',   0, 0),
(NULL, 'Aperturas con mancuernas',            'chest',      'dumbbell',   0, 0),
(NULL, 'Cruces en polea',                     'chest',      'cable',      0, 0),
(NULL, 'Press de pecho en máquina',           'chest',      'machine',    0, 0),
(NULL, 'Fondos en paralelas',                 'chest',      'bodyweight', 0, 0),
(NULL, 'Flexiones',                           'chest',      'bodyweight', 0, 0),

-- Espalda
(NULL, 'Dominadas',                           'back',       'bodyweight', 0, 0),
(NULL, 'Dominadas supinas',                   'back',       'bodyweight', 0, 0),
(NULL, 'Jalón al pecho',                      'back',       'cable',      0, 0),
(NULL, 'Jalón agarre neutro',                 'back',       'cable',      0, 0),
(NULL, 'Remo con barra',                      'back',       'barbell',    0, 0),
(NULL, 'Remo con mancuerna a una mano',       'back',       'dumbbell',   0, 1),
(NULL, 'Remo en polea baja',                  'back',       'cable',      0, 0),
(NULL, 'Remo en máquina',                     'back',       'machine',    0, 0),
(NULL, 'Remo Pendlay',                        'back',       'barbell',    0, 0),
(NULL, 'Pullover con mancuerna',              'back',       'dumbbell',   0, 0),
(NULL, 'Peso muerto convencional',            'back',       'barbell',    0, 0),
(NULL, 'Peso muerto sumo',                    'back',       'barbell',    0, 0),
(NULL, 'Hiperextensiones lumbares',           'back',       'bodyweight', 0, 0),
(NULL, 'Encogimientos con barra',             'back',       'barbell',    0, 0),
(NULL, 'Encogimientos con mancuernas',        'back',       'dumbbell',   0, 0),

-- Hombro
(NULL, 'Press militar con barra',             'shoulders',  'barbell',    0, 0),
(NULL, 'Press militar con mancuernas',        'shoulders',  'dumbbell',   0, 0),
(NULL, 'Press Arnold',                        'shoulders',  'dumbbell',   0, 0),
(NULL, 'Elevaciones laterales',               'shoulders',  'dumbbell',   0, 0),
(NULL, 'Elevaciones laterales en polea',      'shoulders',  'cable',      0, 1),
(NULL, 'Elevaciones frontales',               'shoulders',  'dumbbell',   0, 0),
(NULL, 'Pájaros (deltoides posterior)',       'shoulders',  'dumbbell',   0, 0),
(NULL, 'Face pull',                           'shoulders',  'cable',      0, 0),
(NULL, 'Press de hombro en máquina',          'shoulders',  'machine',    0, 0),

-- Bíceps
(NULL, 'Curl con barra',                      'biceps',     'barbell',    0, 0),
(NULL, 'Curl con barra Z',                    'biceps',     'barbell',    0, 0),
(NULL, 'Curl con mancuernas',                 'biceps',     'dumbbell',   0, 0),
(NULL, 'Curl martillo',                       'biceps',     'dumbbell',   0, 0),
(NULL, 'Curl predicador',                     'biceps',     'machine',    0, 0),
(NULL, 'Curl en polea',                       'biceps',     'cable',      0, 0),
(NULL, 'Curl concentrado',                    'biceps',     'dumbbell',   0, 1),

-- Tríceps
(NULL, 'Extensión de tríceps en polea',       'triceps',    'cable',      0, 0),
(NULL, 'Extensión de tríceps con cuerda',     'triceps',    'cable',      0, 0),
(NULL, 'Press francés',                       'triceps',    'barbell',    0, 0),
(NULL, 'Press cerrado',                       'triceps',    'barbell',    0, 0),
(NULL, 'Extensión sobre la cabeza con mancuerna', 'triceps', 'dumbbell',  0, 0),
(NULL, 'Patada de tríceps',                   'triceps',    'dumbbell',   0, 1),
(NULL, 'Fondos en banco',                     'triceps',    'bodyweight', 0, 0),

-- Pierna (cuádriceps)
(NULL, 'Sentadilla trasera',                  'legs',       'barbell',    0, 0),
(NULL, 'Sentadilla frontal',                  'legs',       'barbell',    0, 0),
(NULL, 'Sentadilla goblet',                   'legs',       'dumbbell',   0, 0),
(NULL, 'Hack squat',                          'legs',       'machine',    0, 0),
(NULL, 'Prensa de piernas',                   'legs',       'machine',    0, 0),
(NULL, 'Extensión de cuádriceps',             'legs',       'machine',    0, 0),
(NULL, 'Zancadas con mancuernas',             'legs',       'dumbbell',   0, 1),
(NULL, 'Sentadilla búlgara',                  'legs',       'dumbbell',   0, 1),
(NULL, 'Step-up al cajón',                    'legs',       'dumbbell',   0, 1),

-- Isquiotibiales
(NULL, 'Peso muerto rumano',                  'hamstrings', 'barbell',    0, 0),
(NULL, 'Peso muerto rumano con mancuernas',   'hamstrings', 'dumbbell',   0, 0),
(NULL, 'Curl femoral tumbado',                'hamstrings', 'machine',    0, 0),
(NULL, 'Curl femoral sentado',                'hamstrings', 'machine',    0, 0),
(NULL, 'Buenos días',                         'hamstrings', 'barbell',    0, 0),

-- Glúteo
(NULL, 'Hip thrust',                          'glutes',     'barbell',    0, 0),
(NULL, 'Puente de glúteo',                    'glutes',     'bodyweight', 0, 0),
(NULL, 'Patada de glúteo en polea',           'glutes',     'cable',      0, 1),
(NULL, 'Abductores en máquina',               'glutes',     'machine',    0, 0),

-- Gemelo
(NULL, 'Elevación de talones de pie',         'calves',     'machine',    0, 0),
(NULL, 'Elevación de talones sentado',        'calves',     'machine',    0, 0),
(NULL, 'Elevación de talones en prensa',      'calves',     'machine',    0, 0),

-- Core
(NULL, 'Plancha abdominal',                   'core',       'bodyweight', 0, 0),
(NULL, 'Plancha lateral',                     'core',       'bodyweight', 0, 1),
(NULL, 'Crunch abdominal',                    'core',       'bodyweight', 0, 0),
(NULL, 'Crunch en polea',                     'core',       'cable',      0, 0),
(NULL, 'Elevación de piernas colgado',        'core',       'bodyweight', 0, 0),
(NULL, 'Rueda abdominal',                     'core',       'other',      0, 0),
(NULL, 'Russian twist',                       'core',       'other',      0, 0),

-- Antebrazo
(NULL, 'Curl de muñeca con barra',            'forearms',   'barbell',    0, 0),
(NULL, 'Paseo del granjero',                  'forearms',   'dumbbell',   0, 0),

-- Cuerpo completo
(NULL, 'Kettlebell swing',                    'full_body',  'kettlebell', 0, 0),
(NULL, 'Clean and press',                     'full_body',  'barbell',    0, 0),
(NULL, 'Burpees',                             'full_body',  'bodyweight', 0, 0),
(NULL, 'Thruster',                            'full_body',  'barbell',    0, 0),

-- Cardio
(NULL, 'Cinta de correr',                     'cardio',     'machine',    0, 0),
(NULL, 'Bicicleta estática',                  'cardio',     'machine',    0, 0),
(NULL, 'Elíptica',                            'cardio',     'machine',    0, 0),
(NULL, 'Remo ergómetro',                      'cardio',     'machine',    0, 0),
(NULL, 'Comba',                               'cardio',     'other',      0, 0)
ON DUPLICATE KEY UPDATE
    `muscle_group` = VALUES(`muscle_group`),
    `equipment`    = VALUES(`equipment`);

-- Máquinas y poleas de gimnasio (migración 2026-12-29-mas-ejercicios.sql)
INSERT INTO `exercises` (`user_id`, `name`, `muscle_group`, `equipment`, `is_custom`, `is_unilateral`) VALUES
-- Pecho
(NULL, 'Pec deck', 'chest', 'machine', 0, 0),
(NULL, 'Press inclinado en máquina', 'chest', 'machine', 0, 0),
(NULL, 'Press declinado en máquina', 'chest', 'machine', 0, 0),
(NULL, 'Press de banca en multipower', 'chest', 'machine', 0, 0),
(NULL, 'Press inclinado en multipower', 'chest', 'machine', 0, 0),
(NULL, 'Cruces en polea baja', 'chest', 'cable', 0, 0),
(NULL, 'Aperturas inclinadas con mancuernas', 'chest', 'dumbbell', 0, 0),

-- Espalda
(NULL, 'Jalón en máquina', 'back', 'machine', 0, 0),
(NULL, 'Jalón con agarre supino', 'back', 'cable', 0, 0),
(NULL, 'Pullover en polea', 'back', 'cable', 0, 0),
(NULL, 'Remo en barra T', 'back', 'machine', 0, 0),
(NULL, 'Remo alto en máquina', 'back', 'machine', 0, 0),
(NULL, 'Extensión lumbar en máquina', 'back', 'machine', 0, 0),

-- Hombro
(NULL, 'Elevaciones laterales en máquina', 'shoulders', 'machine', 0, 0),
(NULL, 'Pájaros en máquina', 'shoulders', 'machine', 0, 0),
(NULL, 'Pájaros en polea', 'shoulders', 'cable', 0, 0),
(NULL, 'Press de hombro en multipower', 'shoulders', 'machine', 0, 0),
(NULL, 'Remo al mentón', 'shoulders', 'barbell', 0, 0),

-- Bíceps
(NULL, 'Curl predicador con barra Z', 'biceps', 'barbell', 0, 0),
(NULL, 'Curl inclinado con mancuernas', 'biceps', 'dumbbell', 0, 0),
(NULL, 'Curl martillo en polea', 'biceps', 'cable', 0, 0),
(NULL, 'Curl bayesian en polea', 'biceps', 'cable', 0, 1),

-- Tríceps
(NULL, 'Extensión de tríceps con agarre en V', 'triceps', 'cable', 0, 0),
(NULL, 'Extensión de tríceps sobre la cabeza en polea', 'triceps', 'cable', 0, 0),
(NULL, 'Extensión de tríceps a una mano en polea', 'triceps', 'cable', 0, 1),
(NULL, 'Fondos de tríceps en máquina', 'triceps', 'machine', 0, 0),
(NULL, 'Press francés con mancuernas', 'triceps', 'dumbbell', 0, 0),

-- Pierna
(NULL, 'Sentadilla sin peso', 'legs', 'bodyweight', 0, 0),
(NULL, 'Sentadilla en multipower', 'legs', 'machine', 0, 0),
(NULL, 'Sentadilla péndulo', 'legs', 'machine', 0, 0),
(NULL, 'Sentadilla con cinturón', 'legs', 'machine', 0, 0),
(NULL, 'Sentadilla búlgara en multipower', 'legs', 'machine', 0, 1),
(NULL, 'Prensa horizontal', 'legs', 'machine', 0, 0),
(NULL, 'Prensa a una pierna', 'legs', 'machine', 0, 1),
(NULL, 'Extensión de cuádriceps a una pierna', 'legs', 'machine', 0, 1),
(NULL, 'Aductores en máquina', 'legs', 'machine', 0, 0),
(NULL, 'Peso muerto con barra hexagonal', 'legs', 'barbell', 0, 0),

-- Glúteo
(NULL, 'Hip thrust en máquina', 'glutes', 'machine', 0, 0),
(NULL, 'Patada de glúteo en máquina', 'glutes', 'machine', 0, 1),
(NULL, 'Abducción de cadera en polea', 'glutes', 'cable', 0, 1),
(NULL, 'Pull-through en polea', 'glutes', 'cable', 0, 0),

-- Isquiotibiales
(NULL, 'Curl femoral de pie', 'hamstrings', 'machine', 0, 1),
(NULL, 'Curl nórdico', 'hamstrings', 'bodyweight', 0, 0),

-- Gemelo
(NULL, 'Elevación de talones en multipower', 'calves', 'machine', 0, 0),

-- Core
(NULL, 'Crunch en máquina', 'core', 'machine', 0, 0),
(NULL, 'Rotación de tronco en máquina', 'core', 'machine', 0, 1),
(NULL, 'Press Pallof', 'core', 'cable', 0, 1),
(NULL, 'Leñador en polea', 'core', 'cable', 0, 1),
(NULL, 'Elevación de rodillas en silla romana', 'core', 'bodyweight', 0, 0),

-- Cardio
(NULL, 'Escaladora', 'cardio', 'machine', 0, 0),
(NULL, 'Bicicleta de spinning', 'cardio', 'machine', 0, 0),
(NULL, 'Bicicleta de aire', 'cardio', 'machine', 0, 0),
(NULL, 'Esquí ergómetro', 'cardio', 'machine', 0, 0)
ON DUPLICATE KEY UPDATE
    `muscle_group` = VALUES(`muscle_group`),
    `equipment`    = VALUES(`equipment`);


-- ---------------------------------------------------------------------
-- ALIMENTOS BÁSICOS (valores por 100 g de producto)
-- Fuente aproximada: BEDCA / USDA. Son orientativos.
-- ---------------------------------------------------------------------
INSERT INTO `foods`
    (`user_id`, `source`, `off_barcode`, `name`, `brand`, `kcal_100g`, `protein_100g`, `carbs_100g`, `fat_100g`,
     `fiber_100g`, `sugar_100g`, `serving_g`, `serving_label`, `is_verified`) VALUES

-- Carnes y pescados
(NULL, 'seed', 'seed-pechuga-de-pollo-cruda', 'Pechuga de pollo (cruda)',        NULL, 165.00, 31.00,  0.00,  3.60, NULL, NULL, 150, '1 pechuga', 1),
(NULL, 'seed', 'seed-pechuga-de-pavo-cruda', 'Pechuga de pavo (cruda)',         NULL, 135.00, 29.00,  0.00,  1.70, NULL, NULL, 130, '1 filete',  1),
(NULL, 'seed', 'seed-solomillo-de-ternera', 'Solomillo de ternera',            NULL, 158.00, 26.00,  0.00,  6.00, NULL, NULL, 150, '1 filete',  1),
(NULL, 'seed', 'seed-lomo-de-cerdo', 'Lomo de cerdo',                   NULL, 143.00, 26.00,  0.00,  4.00, NULL, NULL, 120, '1 filete',  1),
(NULL, 'seed', 'seed-salmon-fresco', 'Salmón fresco',                   NULL, 208.00, 20.00,  0.00, 13.00, NULL, NULL, 140, '1 lomo',    1),
(NULL, 'seed', 'seed-merluza', 'Merluza',                         NULL,  86.00, 17.00,  0.00,  2.00, NULL, NULL, 150, '1 filete',  1),
(NULL, 'seed', 'seed-atun-al-natural-lata-escurrida', 'Atún al natural (lata escurrida)', NULL, 116.00, 26.00,  0.00,  1.00, NULL, NULL,  56, '1 lata',   1),
(NULL, 'seed', 'seed-gambas-cocidas', 'Gambas cocidas',                  NULL,  99.00, 24.00,  0.20,  0.30, NULL, NULL, 100, '1 ración',  1),

-- Huevos y lácteos
(NULL, 'seed', 'seed-huevo-entero', 'Huevo entero',                    NULL, 155.00, 13.00,  1.10, 11.00, NULL, NULL,  55, '1 huevo M', 1),
(NULL, 'seed', 'seed-clara-de-huevo', 'Clara de huevo',                  NULL,  52.00, 11.00,  0.70,  0.20, NULL, NULL,  33, '1 clara',   1),
(NULL, 'seed', 'seed-leche-semidesnatada', 'Leche semidesnatada',             NULL,  46.00,  3.30,  4.80,  1.60, NULL, 4.80, 250, '1 vaso',    1),
(NULL, 'seed', 'seed-yogur-natural', 'Yogur natural',                   NULL,  61.00,  3.50,  4.70,  3.30, NULL, 4.70, 125, '1 unidad',  1),
(NULL, 'seed', 'seed-yogur-griego-0', 'Yogur griego 0%',                 NULL,  59.00, 10.00,  3.60,  0.40, NULL, 3.60, 150, '1 tarrina', 1),
(NULL, 'seed', 'seed-queso-fresco-batido-0', 'Queso fresco batido 0%',          NULL,  47.00,  8.00,  4.00,  0.20, NULL, 4.00, 250, '1 vaso',    1),
(NULL, 'seed', 'seed-requeson', 'Requesón',                        NULL,  98.00, 11.00,  3.40,  4.30, NULL, NULL, 100, '1 ración',  1),
(NULL, 'seed', 'seed-queso-curado', 'Queso curado',                    NULL, 393.00, 25.00,  1.30, 32.00, NULL, NULL,  30, '1 porción', 1),

-- Cereales y tubérculos
(NULL, 'seed', 'seed-arroz-blanco-crudo', 'Arroz blanco (crudo)',            NULL, 360.00,  7.00, 79.00,  0.60, 1.40, NULL,  80, '1 ración',  1),
(NULL, 'seed', 'seed-arroz-integral-crudo', 'Arroz integral (crudo)',          NULL, 353.00,  7.50, 73.00,  2.70, 3.50, NULL,  80, '1 ración',  1),
(NULL, 'seed', 'seed-pasta-seca', 'Pasta seca',                      NULL, 371.00, 13.00, 75.00,  1.50, 3.00, NULL,  80, '1 ración',  1),
(NULL, 'seed', 'seed-pan-integral', 'Pan integral',                    NULL, 247.00, 13.00, 41.00,  3.40, 7.00, NULL,  40, '1 rebanada',1),
(NULL, 'seed', 'seed-pan-blanco', 'Pan blanco',                      NULL, 265.00,  9.00, 49.00,  3.20, 2.70, NULL,  40, '1 rebanada',1),
(NULL, 'seed', 'seed-copos-de-avena', 'Copos de avena',                  NULL, 389.00, 17.00, 66.00,  7.00, 10.60, NULL, 40, '1 ración',  1),
(NULL, 'seed', 'seed-patata-cruda', 'Patata (cruda)',                  NULL,  77.00,  2.00, 17.00,  0.10, 2.20, NULL, 200, '1 unidad',  1),
(NULL, 'seed', 'seed-boniato', 'Boniato',                         NULL,  86.00,  1.60, 20.00,  0.10, 3.00, NULL, 180, '1 unidad',  1),

-- Legumbres y vegetales
(NULL, 'seed', 'seed-lentejas-cocidas', 'Lentejas cocidas',                NULL, 116.00,  9.00, 20.00,  0.40, 7.90, NULL, 200, '1 plato',   1),
(NULL, 'seed', 'seed-garbanzos-cocidos', 'Garbanzos cocidos',               NULL, 164.00,  8.90, 27.00,  2.60, 7.60, NULL, 200, '1 plato',   1),
(NULL, 'seed', 'seed-alubias-cocidas', 'Alubias cocidas',                 NULL, 127.00,  8.70, 23.00,  0.50, 6.40, NULL, 200, '1 plato',   1),
(NULL, 'seed', 'seed-brocoli', 'Brócoli',                         NULL,  34.00,  2.80,  7.00,  0.40, 2.60, NULL, 150, '1 ración',  1),
(NULL, 'seed', 'seed-espinacas', 'Espinacas',                       NULL,  23.00,  2.90,  3.60,  0.40, 2.20, NULL, 100, '1 ración',  1),
(NULL, 'seed', 'seed-tomate', 'Tomate',                          NULL,  18.00,  0.90,  3.90,  0.20, 1.20, 2.60, 120, '1 unidad',  1),
(NULL, 'seed', 'seed-lechuga', 'Lechuga',                         NULL,  15.00,  1.40,  2.90,  0.20, 1.30, NULL,  80, '1 ración',  1),
(NULL, 'seed', 'seed-pimiento-rojo', 'Pimiento rojo',                   NULL,  31.00,  1.00,  6.00,  0.30, 2.10, NULL, 120, '1 unidad',  1),

-- Frutas
(NULL, 'seed', 'seed-platano', 'Plátano',                         NULL,  89.00,  1.10, 23.00,  0.30, 2.60, 12.20, 120, '1 unidad', 1),
(NULL, 'seed', 'seed-manzana', 'Manzana',                         NULL,  52.00,  0.30, 14.00,  0.20, 2.40, 10.40, 180, '1 unidad', 1),
(NULL, 'seed', 'seed-naranja', 'Naranja',                         NULL,  47.00,  0.90, 12.00,  0.10, 2.40,  9.00, 200, '1 unidad', 1),
(NULL, 'seed', 'seed-fresas', 'Fresas',                          NULL,  32.00,  0.70,  7.70,  0.30, 2.00,  4.90, 150, '1 ración', 1),
(NULL, 'seed', 'seed-aguacate', 'Aguacate',                        NULL, 160.00,  2.00,  8.50, 15.00, 6.70, NULL, 150, '1 unidad',  1),

-- Grasas y frutos secos
(NULL, 'seed', 'seed-aceite-de-oliva-virgen-extra', 'Aceite de oliva virgen extra',    NULL, 884.00,  0.00,  0.00,100.00, NULL, NULL,  10, '1 cucharada',1),
(NULL, 'seed', 'seed-almendras-crudas', 'Almendras crudas',                NULL, 579.00, 21.00, 22.00, 50.00, 12.50, NULL, 30, '1 puñado',  1),
(NULL, 'seed', 'seed-nueces', 'Nueces',                          NULL, 654.00, 15.00, 14.00, 65.00, 6.70, NULL,  30, '1 puñado',  1),
(NULL, 'seed', 'seed-crema-de-cacahuete-100', 'Crema de cacahuete 100%',         NULL, 588.00, 25.00, 20.00, 50.00, 6.00, NULL,  20, '1 cucharada',1),

-- Otros
(NULL, 'seed', 'seed-tofu-firme', 'Tofu firme',                      NULL,  76.00,  8.00,  1.90,  4.80, 0.30, NULL, 150, '1 ración',  1),
(NULL, 'seed', 'seed-proteina-de-suero-whey', 'Proteína de suero (whey)',        NULL, 380.00, 78.00,  8.00,  5.00, NULL, NULL,  30, '1 cazo',    1)

ON DUPLICATE KEY UPDATE
    `kcal_100g`    = VALUES(`kcal_100g`),
    `protein_100g` = VALUES(`protein_100g`),
    `carbs_100g`   = VALUES(`carbs_100g`),
    `fat_100g`     = VALUES(`fat_100g`);

-- Nota sobre la idempotencia:
--   - Los ejercicios se desduplican por (owner_key, name), donde owner_key
--     convierte el user_id NULL del catálogo global en 0.
--   - Los alimentos usan una clave 'seed-...' en off_barcode, que tiene
--     índice UNIQUE. Reimportar este archivo actualiza las filas, no las duplica.

-- Máquinas asistidas: el peso que se pone ayuda, así que menos es mejor.
INSERT INTO `exercises` (`user_id`, `name`, `muscle_group`, `equipment`, `is_custom`, `is_unilateral`, `is_assisted`) VALUES
(NULL, 'Dominadas asistidas en máquina', 'back', 'machine', 0, 0, 1),
(NULL, 'Fondos asistidos en máquina', 'chest', 'machine', 0, 0, 1)
ON DUPLICATE KEY UPDATE
    `muscle_group` = VALUES(`muscle_group`),
    `equipment`    = VALUES(`equipment`),
    `is_assisted`  = VALUES(`is_assisted`);

-- Fin de los datos iniciales.
