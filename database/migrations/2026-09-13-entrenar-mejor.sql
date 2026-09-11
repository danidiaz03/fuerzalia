-- =====================================================================
-- Fuerzalia - Migración: entrenar mejor.
--
-- Añade lo que necesitan cuatro mejoras del entreno:
--
--   1. Plan de progresión por ejercicio  -> routine_exercises.progression
--                                           routine_exercises.progression_state
--   2. Récords por rango de repeticiones -> personal_records.kind ampliado
--                                           personal_records.source
--   3. Test de fuerza inicial            -> usa personal_records.source = 'test'
--   4. Movilidad y estiramientos         -> workout_sessions.kind
--                                           mobility_routines + mobility_poses
--
-- Solo para instalaciones que YA tenían la base de datos creada. Si vas a
-- instalar desde cero no la necesitas: schema.sql ya incluye estos cambios.
--
-- Se puede ejecutar más de una vez sin romper nada: las tablas van con
-- IF NOT EXISTS, las columnas nuevas se preparan solo si no existen
-- todavía (MySQL no admite ADD COLUMN IF NOT EXISTS) y el catálogo de
-- movilidad se siembra con INSERT IGNORE e identificadores fijos.
--
-- Cómo aplicarla en Hostinger: phpMyAdmin > tu base de datos > Importar >
-- elegir este archivo > Continuar.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. routine_exercises.progression y progression_state
--
-- progression dice con qué regla se calcula la carga de hoy:
--   none      sin plan: la sugerencia de siempre (StrengthCalculator)
--   linear    progresión lineal (+2,5 kg arriba / +5 kg abajo)
--   double    doble progresión (primero reps, luego peso)
--   wave531   ciclo 5/3/1 de cuatro semanas sobre un training max
--
-- progression_state guarda en JSON lo que el esquema necesita recordar
-- entre sesiones: la semana del ciclo y el training max del 5/3/1.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routine_exercises' AND COLUMN_NAME = 'progression'),
    'DO 0',
    'ALTER TABLE `routine_exercises` ADD COLUMN `progression` ENUM(''none'',''linear'',''double'',''wave531'') NOT NULL DEFAULT ''none'' COMMENT ''Plan de progresión del ejercicio'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'routine_exercises' AND COLUMN_NAME = 'progression_state'),
    'DO 0',
    'ALTER TABLE `routine_exercises` ADD COLUMN `progression_state` JSON NULL DEFAULT NULL COMMENT ''Semana del ciclo, training max…'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- 2. personal_records: récords por rango de repeticiones y origen.
--
-- kind gana cuatro valores nuevos: rm1, rm3, rm5 y rm10 son el mejor
-- peso REAL levantado a esas repeticiones o más (no una estimación).
-- source distingue lo que sale de un entreno de lo que el usuario
-- declaró en el test de fuerza inicial.
-- ---------------------------------------------------------------------
ALTER TABLE `personal_records`
    MODIFY COLUMN `kind` ENUM('weight','e1rm','volume','rm1','rm3','rm5','rm10') NOT NULL;

SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_records' AND COLUMN_NAME = 'source'),
    'DO 0',
    'ALTER TABLE `personal_records` ADD COLUMN `source` ENUM(''workout'',''test'') NOT NULL DEFAULT ''workout'' COMMENT ''De dónde sale el récord'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- 3. workout_sessions.kind
--
-- strength = entreno de fuerza de siempre; mobility = una sesión de
-- movilidad o estiramientos. Las cifras de fuerza (entrenos de la
-- semana, total de sesiones, comparación con el entreno anterior)
-- cuentan solo las de tipo strength.
-- ---------------------------------------------------------------------
SET @sql := IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'workout_sessions' AND COLUMN_NAME = 'kind'),
    'DO 0',
    'ALTER TABLE `workout_sessions` ADD COLUMN `kind` ENUM(''strength'',''mobility'') NOT NULL DEFAULT ''strength'' COMMENT ''Tipo de sesión'''
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- 4. mobility_routines y mobility_poses: el catálogo de movilidad.
--
-- Es un catálogo global (sin user_id): las mismas cuatro rutinas para
-- todo el mundo. exercise_hint es el nombre con el que se busca una
-- imagen o GIF en el catálogo de ejercicios; si no hay, se pinta un icono.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mobility_routines` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`        VARCHAR(60)  NOT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `description` VARCHAR(400) NOT NULL,
    `purpose`     ENUM('warmup','mobility','stretch') NOT NULL DEFAULT 'mobility',
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_mobility_routines_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mobility_poses` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `routine_id`    INT UNSIGNED NOT NULL,
    `position`      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `name`          VARCHAR(120) NOT NULL,
    `description`   VARCHAR(500) NOT NULL,
    `duration_sec`  SMALLINT UNSIGNED NOT NULL DEFAULT 40 COMMENT 'Por lado si per_side = 1',
    `per_side`      TINYINT(1) NOT NULL DEFAULT 0,
    `exercise_hint` VARCHAR(120) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mobility_poses_routine` (`routine_id`, `position`),
    CONSTRAINT `fk_mobility_poses_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `mobility_routines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Cuatro rutinas con identificador fijo, para poder sembrarlas sin
-- duplicados aunque la migración se ejecute varias veces.
INSERT IGNORE INTO `mobility_routines` (`id`, `slug`, `name`, `description`, `purpose`, `position`) VALUES
(1, 'calentamiento-general', 'Calentamiento general (8 min)',
 'Para hacer antes de entrenar: sube la temperatura, despierta las articulaciones y te deja listo para la primera serie. No estires fuerte aquí, solo mueve.',
 'warmup', 1),
(2, 'movilidad-cadera', 'Movilidad de cadera',
 'Si te cuesta bajar en la sentadilla o notas la cadera dura al levantar peso muerto, esta es la tuya. Diez minutos de trabajo tranquilo.',
 'mobility', 2),
(3, 'hombros-columna', 'Hombros y columna',
 'Para quien pasa el día sentado: abre el pecho, suelta la parte alta de la espalda y deja los hombros listos para empujar por encima de la cabeza.',
 'mobility', 3),
(4, 'estiramientos-post-entreno', 'Estiramientos post-entreno',
 'Al terminar de entrenar, con el músculo caliente. Estira sin rebotes y para si algo pincha: tiene que tirar, no doler.',
 'stretch', 4);

INSERT IGNORE INTO `mobility_poses` (`id`, `routine_id`, `position`, `name`, `description`, `duration_sec`, `per_side`, `exercise_hint`) VALUES
-- 1. Calentamiento general
(101, 1, 1, 'Movilidad de cuello', 'De pie y relajado. Lleva la barbilla al pecho y vuelve; después mira a un lado y al otro. Despacio, sin forzar el final del recorrido.', 40, 0, NULL),
(102, 1, 2, 'Círculos de hombros', 'Brazos sueltos a los lados. Dibuja círculos grandes con los hombros hacia atrás, como si quisieras juntar los omóplatos al pasar por arriba.', 40, 0, NULL),
(103, 1, 3, 'Círculos de brazos', 'Brazos estirados. Círculos amplios hacia delante la mitad del tiempo y hacia atrás la otra mitad. Llega arriba del todo en cada vuelta.', 40, 0, NULL),
(104, 1, 4, 'Rotaciones de tronco', 'Pies a la anchura de las caderas y rodillas algo flexionadas. Gira el tronco a un lado y a otro dejando que los brazos te sigan sueltos.', 40, 0, NULL),
(105, 1, 5, 'Balanceo de pierna adelante y atrás', 'Apóyate en una pared. Balancea una pierna hacia delante y hacia atrás, cada vez un poco más alto. Cambia de lado cuando te lo indique.', 30, 1, NULL),
(106, 1, 6, 'Balanceo de pierna lateral', 'Mirando a la pared, balancea una pierna de dentro hacia fuera cruzando por delante del cuerpo. Tronco firme, movimiento solo en la cadera.', 30, 1, NULL),
(107, 1, 7, 'Sentadilla profunda sin peso', 'Baja hasta abajo del todo, con los talones en el suelo y los codos empujando suavemente las rodillas hacia fuera. Respira ahí abajo.', 60, 0, 'Sentadilla'),
(108, 1, 8, 'Zancada con giro', 'Da un paso largo, baja la rodilla de atrás y gira el tronco hacia la pierna adelantada abriendo el brazo. Vuelve y repite.', 35, 1, NULL),
(109, 1, 9, 'Saltos suaves en el sitio', 'Saltos pequeños sobre la punta del pie, sin ruido. Aquí ya tienes que notar el pulso algo más alto: es la última parada antes de la barra.', 60, 0, NULL),
-- 2. Movilidad de cadera
(121, 2, 1, 'Postura del niño con apertura', 'De rodillas, separa las rodillas y siéntate sobre los talones llevando el pecho al suelo y los brazos estirados. Nota cómo se abre la ingle.', 60, 0, NULL),
(122, 2, 2, 'Figura 4 tumbado', 'Boca arriba, cruza un tobillo sobre la rodilla contraria y tira de esa pierna hacia el pecho. Tira en el glúteo, no en la rodilla.', 45, 1, NULL),
(123, 2, 3, 'Zancada baja del corredor', 'Zancada larga con la rodilla de atrás en el suelo. Deja caer la cadera hacia delante y apoya las manos dentro del pie adelantado.', 45, 1, NULL),
(124, 2, 4, 'Postura 90/90 sentado', 'Sentado, una pierna delante en ángulo recto y la otra al lado también en ángulo recto. Lleva el pecho hacia la pierna de delante.', 45, 1, NULL),
(125, 2, 5, 'Postura de la rana', 'A cuatro apoyos, abre las rodillas todo lo que puedas con los tobillos en línea. Mece la cadera adelante y atrás muy despacio.', 60, 0, NULL),
(126, 2, 6, 'Mariposa sentado', 'Sentado, junta las plantas de los pies y deja caer las rodillas. Espalda recta: crece hacia arriba en vez de encorvarte.', 60, 0, NULL),
(127, 2, 7, 'Puente de glúteos', 'Boca arriba con los pies apoyados. Sube la cadera apretando el glúteo arriba dos segundos y baja sin apoyar del todo.', 45, 0, 'Puente de glúteo'),
(128, 2, 8, 'Círculos de cadera a cuatro apoyos', 'A cuatro apoyos, lleva una rodilla en círculo hacia fuera y hacia atrás, como dibujando con ella. Sin mover la espalda.', 35, 1, NULL),
-- 3. Hombros y columna
(141, 3, 1, 'Gato-camello', 'A cuatro apoyos. Redondea la espalda metiendo el ombligo y luego arquéala abriendo el pecho. Acompaña con la respiración.', 60, 0, NULL),
(142, 3, 2, 'Enhebrar la aguja', 'A cuatro apoyos, pasa un brazo por debajo del otro hasta apoyar el hombro en el suelo. Gira solo la parte alta de la espalda.', 45, 1, NULL),
(143, 3, 3, 'Apertura de pecho tumbado de lado', 'Tumbado de lado con las rodillas dobladas y los brazos juntos delante. Abre el brazo de arriba hasta el otro lado siguiéndolo con la mirada.', 45, 1, NULL),
(144, 3, 4, 'Dislocaciones con palo o goma', 'Agarra un palo de escoba o una goma muy ancho y pásalo por encima de la cabeza hasta atrás y vuelve. Si no llegas, agarra más ancho.', 45, 0, NULL),
(145, 3, 5, 'Colgarse de la barra', 'Cuélgate con los brazos estirados y deja que el peso del cuerpo te descomprima la espalda. Si no aguantas, apoya un poco los pies.', 30, 0, 'Dominadas'),
(146, 3, 6, 'Pectoral en el marco de la puerta', 'Antebrazo apoyado en el marco con el codo a la altura del hombro. Da un paso adelante hasta notar que tira en el pecho.', 45, 1, NULL),
(147, 3, 7, 'Deslizamientos en pared', 'Espalda, cabeza, codos y muñecas pegados a la pared. Sube y baja los brazos sin despegar nada. Es más difícil de lo que parece.', 45, 0, NULL),
(148, 3, 8, 'Postura de la esfinge', 'Boca abajo apoyado en los antebrazos, codos bajo los hombros. Deja caer los hombros lejos de las orejas y abre el pecho.', 45, 0, NULL),
(149, 3, 9, 'Rotación sentado sobre talones', 'Sentado sobre los talones con las manos en la nuca, gira el tronco a un lado llevando el codo hacia arriba. Cadera quieta.', 45, 1, NULL),
-- 4. Estiramientos post-entreno
(161, 4, 1, 'Cuádriceps de pie', 'De pie, lleva el talón al glúteo sujetando el empeine. Rodillas juntas y cadera metida: así tira el muslo y no la rodilla.', 40, 1, NULL),
(162, 4, 2, 'Isquiotibiales sentado', 'Sentado con una pierna estirada y la otra recogida. Lleva el pecho hacia el pie estirado con la espalda recta, no encorvada.', 40, 1, NULL),
(163, 4, 3, 'Gemelo contra la pared', 'Manos en la pared, una pierna atrás estirada y el talón clavado en el suelo. Empuja la cadera hacia la pared.', 40, 1, NULL),
(164, 4, 4, 'Glúteo en figura 4', 'Boca arriba, tobillo sobre la rodilla contraria, tira de la pierna de apoyo hacia el pecho. Hombros relajados en el suelo.', 40, 1, NULL),
(165, 4, 5, 'Psoas en zancada', 'Zancada con la rodilla de atrás apoyada. Mete la cadera hacia delante apretando el glúteo de esa pierna y sube el brazo del mismo lado.', 40, 1, NULL),
(166, 4, 6, 'Pectoral en la pared', 'Brazo estirado apoyado en la pared a la altura del hombro. Gira el cuerpo hacia el lado contrario hasta notar el pecho.', 40, 1, NULL),
(167, 4, 7, 'Dorsal agarrado a un soporte', 'Agárrate a algo fijo con una mano, echa la cadera hacia atrás y hacia el lado contrario. Tira en el costado, desde la axila hasta la cintura.', 40, 1, NULL),
(168, 4, 8, 'Tríceps por encima de la cabeza', 'Sube un brazo, dobla el codo y llévalo hacia atrás con la otra mano. Sin sacar las costillas hacia delante.', 30, 1, NULL),
(169, 4, 9, 'Postura del niño', 'De rodillas, siéntate sobre los talones y deja el pecho y la frente en el suelo con los brazos estirados. Respira despacio y cierra aquí la sesión.', 60, 0, NULL);
