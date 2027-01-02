-- =====================================================================
-- Fuerzalia - Esquema de base de datos
-- MySQL 8.0+ / InnoDB / utf8mb4
--
-- Importación en Hostinger:
--   hPanel > Bases de datos MySQL > phpMyAdmin > pestaña "Importar"
--   Selecciona este archivo. NO crea la base de datos: impórtalo dentro
--   de la base de datos que ya hayas creado en hPanel.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';


-- =====================================================================
-- 1. AUTENTICACIÓN Y PERFIL
-- =====================================================================

-- ---------------------------------------------------------------------
-- users: cuentas de la aplicación.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `email`          VARCHAR(190)    NOT NULL,
    `password_hash`  VARCHAR(255)    NOT NULL COMMENT 'Generado con password_hash()',
    `name`           VARCHAR(100)    NOT NULL,
    `is_active`      TINYINT(1)      NOT NULL DEFAULT 1,
    -- 'user' = cuenta normal; 'coach' ve además el apartado Clientes;
    -- 'admin' ve además /admin. Se cambia a mano en phpMyAdmin (ver README).
    `role`           ENUM('user','coach','admin') NOT NULL DEFAULT 'user',
    `last_login_at`  DATETIME        NULL DEFAULT NULL,
    -- Cambia al cambiar la contraseña. Las sesiones abiertas guardan este
    -- valor: si deja de coincidir, se cierran solas. Así, cambiar la
    -- contraseña expulsa de verdad a quien tuviera una cookie robada.
    `password_changed_at` DATETIME   NULL DEFAULT NULL,
    -- Agua: objetivo diario en mililitros (tarjeta de agua en inicio y diario).
    `water_goal_ml`  INT UNSIGNED    NOT NULL DEFAULT 2000,
    -- Ayuno intermitente: protocolo elegido. 'custom' usa fasting_custom_hours.
    `fasting_protocol` ENUM('none','14_10','16_8','18_6','20_4','custom') NOT NULL DEFAULT 'none',
    `fasting_custom_hours` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Horas objetivo cuando fasting_protocol = custom',
    -- Perfil público opcional (retos-y-perfil-publico): página de solo
    -- lectura en /u/{slug}, sin sesión. Todo apagado por defecto.
    `public_slug`         VARCHAR(30) NULL DEFAULT NULL COMMENT 'Minúsculas, números y guiones; único',
    `public_enabled`      TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = la página /u/{slug} es visible',
    `public_show_prs`     TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Enseñar los récords personales',
    `public_show_routine` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Enseñar la rutina activa en solo lectura',
    `public_show_streak`  TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Enseñar la racha de días seguidos',
    `public_indexable`    TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = pide a los buscadores que no la indexen (noindex)',
    `created_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- cardio-y-salud: seguimiento del ciclo menstrual, opcional y apagado.
    `cycle_enabled`  TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1 = seguimiento del ciclo menstrual activado',
    -- Probar sin cuenta: las cuentas de invitado se crean de un botón en
    -- /login y se borran solas al pasar esta fecha (cron de trabajos).
    -- NULL = cuenta normal. Al guardarla con email y contraseña vuelve a NULL.
    `guest_expires_at` DATETIME      NULL DEFAULT NULL COMMENT 'Cuenta de invitado: se borra al pasar esta fecha',
    -- Entrar con Google: la cuenta de Google enlazada (claim «sub») y si
    -- la cuenta tiene una contraseña que su dueño conozca. Las creadas con
    -- Google llevan una aleatoria (has_password = 0) hasta que crean una.
    `google_sub`     VARCHAR(64)     NULL DEFAULT NULL COMMENT 'Cuenta de Google enlazada (claim sub)',
    `has_password`   TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '0 = creada con Google, sin contraseña conocida',
    -- Foto de perfil (2026-12-19): ruta relativa dentro de la carpeta
    -- privada de fotos del usuario; se sirve por /perfil/foto/{id}.
    `avatar_path`    VARCHAR(120)    NULL DEFAULT NULL COMMENT 'Foto de perfil: ruta relativa; NULL = sin foto',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_google_sub` (`google_sub`),
    UNIQUE KEY `uq_users_public_slug` (`public_slug`),
    KEY `idx_users_guest_expires` (`guest_expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- password_resets: tokens de recuperación de contraseña.
-- Guardamos el HASH del token, nunca el token en claro.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `token_hash`  CHAR(64)     NOT NULL COMMENT 'hash_hmac sha256 del token enviado por email',
    `expires_at`  DATETIME     NOT NULL,
    `used_at`     DATETIME     NULL DEFAULT NULL,
    `request_ip`  VARCHAR(45)  NULL DEFAULT NULL COMMENT 'IP solicitante (IPv4 o IPv6)',
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_token` (`token_hash`),
    KEY `idx_password_resets_user` (`user_id`, `expires_at`),
    -- Para el freno por IP: evita el bombardeo de buzones.
    KEY `idx_password_resets_ip` (`request_ip`, `created_at`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- login_attempts: control de fuerza bruta en el login.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `email`       VARCHAR(190)  NOT NULL,
    `ip`          VARCHAR(45)   NULL DEFAULT NULL,
    `successful`  TINYINT(1)    NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_attempts_email_date` (`email`, `created_at`),
    -- El freno también mira por IP, para frenar el password spraying.
    KEY `idx_login_attempts_ip_date` (`ip`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- user_profiles: datos antropométricos y objetivos. Relación 1:1 con users.
-- El peso actual NO está aquí: sale de la última fila de body_weights.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `user_profiles`;
CREATE TABLE `user_profiles` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED NOT NULL,

    -- Datos personales
    `sex`               ENUM('m','f')   NOT NULL DEFAULT 'm',
    `birth_date`        DATE            NULL DEFAULT NULL,
    `height_cm`         SMALLINT UNSIGNED NULL DEFAULT NULL,

    -- Objetivos
    `activity_level`    ENUM('sedentary','light','moderate','active','very_active')
                        NOT NULL DEFAULT 'moderate',
    `goal`              ENUM('lose_fat','maintain','gain_muscle')
                        NOT NULL DEFAULT 'maintain',

    -- Cálculos (Mifflin-St Jeor). Se recalculan al guardar el perfil o el peso.
    `tmb_kcal`          SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Metabolismo basal',
    `tdee_kcal`         SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'TMB x factor actividad',
    `target_kcal`       SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Calorías objetivo diarias',
    `target_protein_g`  SMALLINT UNSIGNED NULL DEFAULT NULL,
    `target_carbs_g`    SMALLINT UNSIGNED NULL DEFAULT NULL,
    `target_fat_g`      SMALLINT UNSIGNED NULL DEFAULT NULL,
    `macros_manual`     TINYINT(1)      NOT NULL DEFAULT 0
                        COMMENT '1 = el usuario fijó los macros a mano; no recalcular',
    `weekly_email`      TINYINT(1)      NOT NULL DEFAULT 1
                        COMMENT '1 = recibe el resumen semanal por correo',

    -- Gasto real observado (EnergyBalanceService): las calorías medias
    -- comidas menos el cambio de peso convertido a calorías. Si
    -- use_real_tdee = 1, los objetivos parten de esta cifra y no de la
    -- teórica de Mifflin-St Jeor.
    `real_tdee_kcal`    SMALLINT UNSIGNED NULL DEFAULT NULL
                        COMMENT 'Gasto real estimado a partir de comidas y peso',
    `use_real_tdee`     TINYINT(1)      NOT NULL DEFAULT 0
                        COMMENT '1 = los objetivos parten del gasto real, no del teórico',

    -- Preferencias alimentarias (texto libre, se inyectan en el prompt de la IA)
    `likes`             TEXT NULL,
    `dislikes`          TEXT NULL,
    `allergies`         TEXT NULL,
    `intolerances`      TEXT NULL,
    `notes`             TEXT NULL,

    -- Primeros pasos: la bienvenida de tres pasos tras registrarse y la
    -- tarjeta «Empieza bien» del inicio. Van en el perfil (y no en la
    -- sesión o en localStorage) para que sea coherente entre dispositivos.
    `onboarded_at`      DATETIME NULL DEFAULT NULL
                        COMMENT 'Cuándo terminó o saltó la bienvenida; NULL = pendiente',
    `usage_mode`        ENUM('self','coach','both') NULL DEFAULT NULL
                        COMMENT 'Para qué usa la app: self, coach o both; NULL = sin elegir',
    `hide_checklist`    TINYINT(1) NOT NULL DEFAULT 0
                        COMMENT '1 = el usuario ocultó la tarjeta «Empieza bien» del inicio',

    `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- experiencia: preferencias de la interfaz. Van en JSON porque son
    -- listas y ajustes sueltos que crecerán, no cifras que se consulten.
    `dashboard_layout`  JSON NULL DEFAULT NULL
                        COMMENT 'Orden y tarjetas ocultas del inicio',
    `appearance`        JSON NULL DEFAULT NULL
                        COMMENT 'Acento, tamaño de letra y alto contraste',


    -- comer-mejor: 1 = el objetivo diario fijo se sustituye por un
    -- presupuesto semanal (objetivo x 7) que se reparte solo.
    `weekly_budget`     TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_profiles_user` (`user_id`),
    CONSTRAINT `fk_user_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- user_ai_settings: proveedor, modelo y clave de API del asistente, por
-- usuario. Cada persona paga su propio consumo. La clave se guarda
-- cifrada con AES-256-GCM (app/core/Crypto.php), nunca en claro.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `user_ai_settings`;
CREATE TABLE `user_ai_settings` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `provider`     ENUM('anthropic','openai') NOT NULL DEFAULT 'anthropic',
    `model`        VARCHAR(80)  NOT NULL DEFAULT '' COMMENT 'Identificador del modelo en el proveedor',
    `api_key_enc`  TEXT         NULL DEFAULT NULL COMMENT 'Clave cifrada; nunca en claro',
    `api_key_hint` VARCHAR(8)   NULL DEFAULT NULL COMMENT 'Últimos caracteres, para saber cuál hay guardada',
    `verified_at`  DATETIME     NULL DEFAULT NULL COMMENT 'Última vez que la clave respondió bien',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_ai_settings_user` (`user_id`),
    CONSTRAINT `fk_user_ai_settings_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 2. GIMNASIO
-- =====================================================================

-- ---------------------------------------------------------------------
-- exercises: catálogo. user_id NULL = ejercicio global (seeds).
--            user_id con valor = ejercicio personalizado de ese usuario.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `exercises`;
CREATE TABLE `exercises` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NULL DEFAULT NULL,
    `name`          VARCHAR(120) NOT NULL,
    `muscle_group`  ENUM('chest','back','shoulders','biceps','triceps','legs',
                         'glutes','hamstrings','calves','core','forearms',
                         'full_body','cardio') NOT NULL DEFAULT 'full_body',
    `equipment`     ENUM('barbell','dumbbell','machine','cable','bodyweight',
                         'kettlebell','band','other') NOT NULL DEFAULT 'other',
    `is_custom`     TINYINT(1)   NOT NULL DEFAULT 0,
    `is_unilateral` TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = se registra por lado',
    `is_assisted`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = el peso de la máquina ayuda: menos es mejor',
    `notes`         TEXT NULL,

    -- Imagen o GIF que enseña el movimiento. Guardan una ruta relativa
    -- dentro de /public (uploads/ejercicios/...) o una URL https. Con las
    -- dos rellenas se alternan para animar el gesto; con un GIF basta la
    -- primera. media_credit es la atribución cuando la licencia la exige.
    `media_url`     VARCHAR(255) NULL DEFAULT NULL,
    `media_url_alt` VARCHAR(255) NULL DEFAULT NULL,
    `media_credit`  VARCHAR(180) NULL DEFAULT NULL,
    `video_url`       VARCHAR(255) NULL DEFAULT NULL COMMENT 'Enlace de YouTube o Vimeo con la técnica',

    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- En un índice UNIQUE, MySQL considera distintos todos los NULL, así que
    -- UNIQUE(user_id, name) NO impediría duplicar el catálogo global.
    -- Esta columna calculada convierte el NULL en 0 y arregla el problema.
    -- VIRTUAL y no STORED: InnoDB rechaza una clave foránea con ON DELETE
    -- CASCADE sobre la columna base de una generada almacenada (error 1215).
    -- Virtual se indexa igual y no ocupa espacio en la fila.
    `owner_key`     INT UNSIGNED GENERATED ALWAYS AS (IFNULL(`user_id`, 0)) VIRTUAL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_exercises_owner_name` (`owner_key`, `name`),
    KEY `idx_exercises_group` (`muscle_group`),
    CONSTRAINT `fk_exercises_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- routines: plantillas de entrenamiento del usuario.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `routines`;
CREATE TABLE `routines` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `name`         VARCHAR(120) NOT NULL,
    `description`  TEXT NULL,
    `is_active`    TINYINT(1)   NOT NULL DEFAULT 1,
    `assigned_by`  INT UNSIGNED NULL DEFAULT NULL COMMENT 'Entrenador que asignó esta copia; NULL = propia',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_demo`      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',
    -- Biblioteca pública: quien la publica la deja a la vista de todos en
    -- /gym/biblioteca (solo lectura, copiable). NULL = no publicada.
    `published_at`   DATETIME NULL DEFAULT NULL COMMENT 'En la biblioteca pública desde esta fecha',
    `library_level`  ENUM('beginner','intermediate','advanced') NULL DEFAULT NULL COMMENT 'Nivel declarado al publicar',
    `library_copies` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Personas distintas que la han copiado de la biblioteca',
    PRIMARY KEY (`id`),
    KEY `idx_routines_user` (`user_id`, `is_active`),
    KEY `idx_routines_published` (`published_at`),
    CONSTRAINT `fk_routines_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routines_assigned_by`
        FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- routine_days: días dentro de una rutina ("Día A - Empuje").
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `routine_days`;
CREATE TABLE `routine_days` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `routine_id`  INT UNSIGNED NOT NULL,
    `day_order`   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `name`        VARCHAR(120) NOT NULL,
    `notes`       TEXT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_routine_days_order` (`routine_id`, `day_order`),
    CONSTRAINT `fk_routine_days_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- routine_exercises: ejercicios de cada día con sus objetivos.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `routine_exercises`;
CREATE TABLE `routine_exercises` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `routine_day_id`   INT UNSIGNED NOT NULL,
    `exercise_id`      INT UNSIGNED NOT NULL,
    `position`         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `superset_group`   CHAR(1)      NULL DEFAULT NULL COMMENT 'Letra de superserie (A, B, C…); NULL = ejercicio suelto',
    `target_sets`      TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `target_reps_min`  TINYINT UNSIGNED NOT NULL DEFAULT 8,
    `target_reps_max`  TINYINT UNSIGNED NOT NULL DEFAULT 12,
    `target_rest_sec`  SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    `notes`            VARCHAR(255) NULL,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- entrenar-mejor: plan de progresión del ejercicio.
    -- none = la sugerencia de siempre; linear = +2,5/+5 kg al completar
    -- el rango; double = primero reps y luego peso; wave531 = ciclo 5/3/1
    -- de cuatro semanas. progression_state recuerda entre sesiones lo que
    -- el esquema necesita (semana del ciclo y training max).
    `progression`       ENUM('none','linear','double','wave531') NOT NULL DEFAULT 'none',
    `progression_state` JSON NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    KEY `idx_routine_exercises_day` (`routine_day_id`, `position`),
    KEY `idx_routine_exercises_exercise` (`exercise_id`),
    CONSTRAINT `fk_routine_exercises_day`
        FOREIGN KEY (`routine_day_id`) REFERENCES `routine_days` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routine_exercises_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- workout_sessions: una sesión de entrenamiento realizada.
-- routine_day_id NULL permite registrar entrenos libres.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `workout_sessions`;
CREATE TABLE `workout_sessions` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NOT NULL,
    `routine_day_id`  INT UNSIGNED NULL DEFAULT NULL,
    `session_date`    DATE         NOT NULL,
    `started_at`      DATETIME     NULL DEFAULT NULL,
    `finished_at`     DATETIME     NULL DEFAULT NULL,
    `title`           VARCHAR(120) NULL,
    `notes`           TEXT NULL,
    `feeling`         TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Cómo se ha sentido: 1 muy fácil … 5 al límite; NULL = sin decir',
    `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_demo`         TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',

    -- entrenar-mejor: strength es el entreno de fuerza de siempre;
    -- mobility, una sesión de movilidad o estiramientos. Las cifras de
    -- fuerza cuentan solo las de tipo strength.
    `kind`            ENUM('strength','mobility') NOT NULL DEFAULT 'strength',

    PRIMARY KEY (`id`),
    KEY `idx_workout_sessions_user_date` (`user_id`, `session_date`),
    KEY `idx_workout_sessions_day` (`routine_day_id`),
    CONSTRAINT `fk_workout_sessions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_sessions_day`
        FOREIGN KEY (`routine_day_id`) REFERENCES `routine_days` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- workout_sets: cada serie registrada.
-- estimated_1rm se calcula al guardar (fórmula de Epley) para que las
-- gráficas y los PRs no tengan que recalcularlo en cada consulta.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `workout_sets`;
CREATE TABLE `workout_sets` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_id`     INT UNSIGNED NOT NULL,
    `exercise_id`    INT UNSIGNED NOT NULL,
    `user_id`        INT UNSIGNED NOT NULL COMMENT 'Desnormalizado: acelera las gráficas por usuario',
    `set_number`     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `weight_kg`      DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `assist_kg`      DECIMAL(6,2) NULL DEFAULT NULL COMMENT 'Ayuda de la máquina asistida; NULL = ejercicio sin ayuda',
    `reps`           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `rpe`            DECIMAL(3,1) NULL DEFAULT NULL COMMENT 'Escala 1-10, medio punto',
    `is_warmup`      TINYINT(1)   NOT NULL DEFAULT 0,
    `estimated_1rm`  DECIMAL(6,2) NULL DEFAULT NULL COMMENT 'Epley: peso * (1 + reps/30)',
    `notes`          VARCHAR(255) NULL,
    `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_workout_sets_session` (`session_id`, `set_number`),
    KEY `idx_workout_sets_user_exercise` (`user_id`, `exercise_id`, `created_at`),
    KEY `idx_workout_sets_pr` (`user_id`, `exercise_id`, `estimated_1rm`),
    CONSTRAINT `fk_workout_sets_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_sets_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_sets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- workout_swaps: ejercicio cambiado por otro solo en un entreno («la
-- máquina está ocupada»). La rutina no se toca; el plan de progresión del
-- original tampoco avanza ese día, porque el original no se ha entrenado.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `workout_swaps`;
CREATE TABLE `workout_swaps` (
    `session_id`          INT UNSIGNED NOT NULL,
    `routine_exercise_id` INT UNSIGNED NOT NULL COMMENT 'El hueco de la rutina que se sustituye',
    `exercise_id`         INT UNSIGNED NOT NULL COMMENT 'El ejercicio que se hace en su lugar',
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`session_id`, `routine_exercise_id`),
    CONSTRAINT `fk_workout_swaps_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_swaps_routine_exercise`
        FOREIGN KEY (`routine_exercise_id`) REFERENCES `routine_exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_swaps_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- workout_skips: ejercicio de la rutina quitado SOLO de un entreno
-- («Quitar de este entreno»). La rutina no cambia; sus series de ese
-- entreno se borran al quitarlo.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `workout_skips`;
CREATE TABLE `workout_skips` (
    `session_id`          INT UNSIGNED NOT NULL,
    `routine_exercise_id` INT UNSIGNED NOT NULL COMMENT 'El hueco de la rutina que hoy no se hace',
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`session_id`, `routine_exercise_id`),
    KEY `idx_workout_skips_routine_exercise` (`routine_exercise_id`),
    CONSTRAINT `fk_workout_skips_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_skips_routine_exercise`
        FOREIGN KEY (`routine_exercise_id`) REFERENCES `routine_exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- body_weights: registro de peso corporal (un valor por día como máximo).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `body_weights`;
CREATE TABLE `body_weights` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `measured_on`    DATE         NOT NULL,
    `weight_kg`      DECIMAL(5,2) NOT NULL,
    `body_fat_pct`   DECIMAL(4,1) NULL DEFAULT NULL,
    `notes`          VARCHAR(255) NULL,
    `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_demo`        TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_body_weights_user_date` (`user_id`, `measured_on`),
    CONSTRAINT `fk_body_weights_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- body_measurements: la cinta métrica (un registro por día como máximo).
--
-- Todas las medidas son opcionales salvo la fecha: lo normal es anotar
-- dos o tres y no las siete. Con cuello + cintura (+ cadera en mujeres)
-- y la altura del perfil se estima el porcentaje de grasa por la fórmula
-- de la Marina de EE. UU. (ver BodyCompositionService).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `body_measurements`;
CREATE TABLE `body_measurements` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `measured_on` DATE         NOT NULL,
    `neck_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cuello',
    `chest_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Pecho',
    `waist_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cintura, a la altura del ombligo',
    `hips_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Cadera',
    `arm_cm`      DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Brazo en contracción',
    `thigh_cm`    DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Muslo',
    `calf_cm`     DECIMAL(5,1) NULL DEFAULT NULL COMMENT 'Gemelo',
    `notes`       VARCHAR(255) NULL DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_body_measurements_user_date` (`user_id`, `measured_on`),
    CONSTRAINT `fk_body_measurements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- progress_photos: fotos de progreso, privadas.
--
-- El archivo vive en public/uploads/progreso/{user_id}/ con un nombre
-- aleatorio y un .htaccess que niega el acceso directo: la única forma
-- de verlas es /cuerpo/fotos/{id}/ver, que comprueba la sesión y que la
-- foto sea de quien la pide. Aquí solo queda la ruta relativa.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `progress_photos`;
CREATE TABLE `progress_photos` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `taken_on`   DATE         NOT NULL,
    `pose`       ENUM('front','side','back') NOT NULL DEFAULT 'front'
                 COMMENT 'De frente, de perfil o de espaldas',
    `path`       VARCHAR(255) NOT NULL COMMENT 'Ruta relativa a /public',
    `notes`      VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_progress_photos_user_date` (`user_id`, `taken_on`),
    CONSTRAINT `fk_progress_photos_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 3. NUTRICIÓN
-- =====================================================================

-- ---------------------------------------------------------------------
-- foods: alimentos. Valores SIEMPRE normalizados por 100 g.
--   user_id NULL  -> alimento global (seeds o caché de Open Food Facts)
--   user_id valor -> alimento propio del usuario
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `foods`;
CREATE TABLE `foods` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NULL DEFAULT NULL,
    `source`          ENUM('seed','off','custom') NOT NULL DEFAULT 'custom',
    `off_barcode`     VARCHAR(64)  NULL DEFAULT NULL
                      COMMENT 'Código de barras de Open Food Facts, o clave "seed-..." en los alimentos iniciales',
    `name`            VARCHAR(180) NOT NULL,
    `brand`           VARCHAR(120) NULL DEFAULT NULL,

    -- Macros por 100 g
    `kcal_100g`       DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `protein_100g`    DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `carbs_100g`      DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `fat_100g`        DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `fiber_100g`      DECIMAL(6,2) NULL DEFAULT NULL,
    `sugar_100g`      DECIMAL(6,2) NULL DEFAULT NULL,
    `saturated_100g`  DECIMAL(6,2) NULL DEFAULT NULL,
    `salt_100g`       DECIMAL(6,2) NULL DEFAULT NULL,

    `serving_g`       SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Ración habitual en gramos',
    `serving_label`   VARCHAR(60)  NULL DEFAULT NULL COMMENT 'Ej: "1 rebanada", "1 vaso"',
    `image_url`       VARCHAR(255) NULL DEFAULT NULL,
    `is_verified`     TINYINT(1)   NOT NULL DEFAULT 0,
    `last_synced_at`  DATETIME     NULL DEFAULT NULL COMMENT 'Última sincronización con OFF',
    `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_foods_barcode` (`off_barcode`),
    KEY `idx_foods_user` (`user_id`),
    KEY `idx_foods_name` (`name`),
    FULLTEXT KEY `ft_foods_search` (`name`, `brand`),
    CONSTRAINT `fk_foods_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- recipes: recetas propias. Los macros totales se cachean al editar.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `recipes`;
CREATE TABLE `recipes` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NOT NULL,
    `name`            VARCHAR(180) NOT NULL,
    `servings`        DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `instructions`    TEXT NULL,

    -- Totales de la receta COMPLETA (no por ración). Recalculados al guardar.
    `total_weight_g`  DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `total_kcal`      DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `total_protein_g` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `total_carbs_g`   DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `total_fat_g`     DECIMAL(7,2) NOT NULL DEFAULT 0.00,

    `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipes_user` (`user_id`, `name`),
    CONSTRAINT `fk_recipes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- recipe_items: ingredientes de cada receta.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `recipe_items`;
CREATE TABLE `recipe_items` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipe_id`  INT UNSIGNED NOT NULL,
    `food_id`    INT UNSIGNED NOT NULL,
    `grams`      DECIMAL(7,2) NOT NULL,
    `position`   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_items_recipe` (`recipe_id`, `position`),
    KEY `idx_recipe_items_food` (`food_id`),
    CONSTRAINT `fk_recipe_items_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipe_items_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- meal_entries: diario de comidas.
-- Los macros se guardan CONGELADOS en el momento de registrar la comida:
-- si mañana corriges los datos del alimento, el historial no cambia.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `meal_entries`;
CREATE TABLE `meal_entries` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `entry_date`   DATE         NOT NULL,
    `meal_type`    ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'breakfast',

    -- Origen de la entrada. Los tres casos posibles:
    --   food_id   -> un alimento de la tabla foods
    --   recipe_id -> una receta propia
    --   ambos NULL -> una comida que no corresponde a ningún alimento concreto:
    --                 de un plan de la IA (source = 'diet_plan'), estimada a
    --                 partir de una foto (source = 'ai_photo') o de una
    --                 descripción en texto (source = 'ai_text'), o tecleada
    --                 a mano con sus calorías (source = 'quick')
    -- La regla se valida en la aplicación, NO con un CHECK: MySQL 8.0.16+
    -- prohíbe las acciones ON DELETE sobre columnas usadas en un CHECK,
    -- y estas dos necesitan ON DELETE SET NULL para no perder historial.
    `food_id`      INT UNSIGNED NULL DEFAULT NULL,
    `recipe_id`    INT UNSIGNED NULL DEFAULT NULL,

    `label`        VARCHAR(180) NOT NULL COMMENT 'Nombre mostrado, copiado al registrar',
    `quantity_g`   DECIMAL(7,2) NULL DEFAULT NULL COMMENT 'Gramos si es alimento',
    `servings`     DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Raciones si es receta',

    -- Snapshot de macros de ESTA entrada
    `kcal`         DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `protein_g`    DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `carbs_g`      DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `fat_g`        DECIMAL(6,2) NOT NULL DEFAULT 0.00,

    -- Micronutrientes de ESTA entrada, calculados igual que los macros.
    -- NULL (no 0) cuando el alimento no trae el dato: así el resumen del
    -- día puede decir «faltan datos» en vez de dar por buena una suma corta.
    `fiber_g`         DECIMAL(6,2) NULL DEFAULT NULL,
    `sugar_g`         DECIMAL(6,2) NULL DEFAULT NULL,
    `salt_g`          DECIMAL(6,2) NULL DEFAULT NULL,
    `saturated_fat_g` DECIMAL(6,2) NULL DEFAULT NULL,

    `source`       ENUM('manual','recipe','diet_plan','ai_photo','ai_text','quick','estimate') NOT NULL DEFAULT 'manual',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_demo`      TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',

    -- comer-mejor: una entrada 'planned' viene del planificador semanal y
    -- NO cuenta en los totales hasta que el usuario pulsa «Lo he comido».
    -- La porción (si se usó una) se guarda para poder repetirla tal cual.
    `status`        ENUM('logged','planned') NOT NULL DEFAULT 'logged',
    `portion_label` VARCHAR(60)  NULL DEFAULT NULL COMMENT 'Porción usada, p. ej. "1 huevo M"',
    `portion_units` DECIMAL(6,2) NULL DEFAULT NULL COMMENT 'Cuántas porciones de esas',
    PRIMARY KEY (`id`),
    KEY `idx_meal_entries_user_date` (`user_id`, `entry_date`, `meal_type`),
    KEY `idx_meal_entries_food` (`food_id`),
    KEY `idx_meal_entries_recipe` (`recipe_id`),
    CONSTRAINT `fk_meal_entries_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_entries_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_meal_entries_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- meal_templates: una comida guardada para repetirla con un toque
-- («mi desayuno de siempre»). NO guarda macros: al aplicarla se
-- recalculan con los datos actuales del alimento o la receta.
-- meal_type es la comida por defecto; se puede aplicar a cualquier otra.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `meal_templates`;
CREATE TABLE `meal_templates` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `name`       VARCHAR(120) NOT NULL,
    `meal_type`  ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'breakfast'
                 COMMENT 'Comida por defecto al aplicarla',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_templates_user` (`user_id`, `name`),
    CONSTRAINT `fk_meal_templates_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- meal_template_items: las filas de cada plantilla. Cada una apunta a un
-- alimento (con gramos) o a una receta (con raciones). Si el alimento o
-- la receta se borran, la fila queda con ambos a NULL (ON DELETE SET
-- NULL): al aplicar la plantilla se salta y se avisa; label conserva el
-- nombre para poder mostrarla.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `meal_template_items`;
CREATE TABLE `meal_template_items` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `template_id` INT UNSIGNED NOT NULL,
    `food_id`     INT UNSIGNED NULL DEFAULT NULL,
    `recipe_id`   INT UNSIGNED NULL DEFAULT NULL,
    `label`       VARCHAR(180) NOT NULL COMMENT 'Nombre en el momento de guardar',
    `quantity_g`  DECIMAL(7,2) NULL DEFAULT NULL COMMENT 'Gramos si es alimento',
    `servings`    DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Raciones si es receta',
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- comer-mejor: la porción con la que se guardó, para repetirla igual.
    `portion_label` VARCHAR(60)  NULL DEFAULT NULL,
    `portion_units` DECIMAL(6,2) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_meal_template_items_template` (`template_id`, `position`),
    KEY `idx_meal_template_items_food` (`food_id`),
    KEY `idx_meal_template_items_recipe` (`recipe_id`),
    CONSTRAINT `fk_meal_template_items_template`
        FOREIGN KEY (`template_id`) REFERENCES `meal_templates` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_template_items_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_meal_template_items_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 4. INTELIGENCIA ARTIFICIAL
-- =====================================================================

-- ---------------------------------------------------------------------
-- ai_conversations: historial de mensajes con la IA.
-- thread_id agrupa los mensajes de una misma conversación de chat.
-- El límite diario se calcula con un COUNT sobre (user_id, created_at).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `ai_conversations`;
CREATE TABLE `ai_conversations` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `thread_id`      CHAR(36)     NOT NULL COMMENT 'UUID que agrupa una conversación',
    `type`           ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes','analysis') NOT NULL DEFAULT 'chat',
    `role`           ENUM('user','assistant') NOT NULL,
    `content`        MEDIUMTEXT   NOT NULL,
    `response_json`  JSON         NULL DEFAULT NULL COMMENT 'Payload estructurado si lo hay',
    `model`          VARCHAR(60)  NULL DEFAULT NULL,
    `tokens_in`      INT UNSIGNED NULL DEFAULT NULL,
    `tokens_out`     INT UNSIGNED NULL DEFAULT NULL,
    `status`         ENUM('ok','error') NOT NULL DEFAULT 'ok',
    `error_message`  VARCHAR(500) NULL DEFAULT NULL,
    `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_conversations_user_date` (`user_id`, `created_at`),
    KEY `idx_ai_conversations_thread` (`thread_id`, `id`),
    KEY `idx_ai_conversations_limit` (`user_id`, `type`, `role`, `created_at`),
    CONSTRAINT `fk_ai_conversations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- ai_usage_daily: contador de peticiones a la IA por usuario, día y tipo.
--
-- Va en su propia tabla y NO se deduce contando ai_conversations: si el
-- contador saliera del historial, bastaría con borrar una conversación
-- para poner la cuota a cero y seguir gastando la clave de la API.
-- Esta tabla no se borra desde ninguna parte de la aplicación.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `ai_usage_daily`;
CREATE TABLE `ai_usage_daily` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `usage_date` DATE         NOT NULL,
    `type`       ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes','analysis') NOT NULL,
    `requests`   INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ai_usage_day` (`user_id`, `usage_date`, `type`),
    CONSTRAINT `fk_ai_usage_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- ai_training_analyses: análisis con IA de un entreno (kind session) o de
-- una rutina (kind routine). Se guarda uno por petición; se enseña el último.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `ai_training_analyses`;
CREATE TABLE `ai_training_analyses` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `kind`       ENUM('session','routine') NOT NULL COMMENT 'session = un entreno; routine = una rutina',
    `target_id`  INT UNSIGNED NOT NULL COMMENT 'workout_sessions.id o routines.id',
    `analysis`   JSON         NOT NULL,
    `model`      VARCHAR(60)  NULL DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_training_analyses_target` (`user_id`, `kind`, `target_id`, `id`),
    CONSTRAINT `fk_ai_training_analyses_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- diet_plans: planes de dieta generados por la IA.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `diet_plans`;
CREATE TABLE `diet_plans` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`              INT UNSIGNED NOT NULL,
    `ai_conversation_id`   INT UNSIGNED NULL DEFAULT NULL,
    `name`                 VARCHAR(180) NOT NULL,
    `start_date`           DATE NULL DEFAULT NULL,
    `end_date`             DATE NULL DEFAULT NULL,
    `target_kcal`          SMALLINT UNSIGNED NULL DEFAULT NULL,
    `target_protein_g`     SMALLINT UNSIGNED NULL DEFAULT NULL,
    `target_carbs_g`       SMALLINT UNSIGNED NULL DEFAULT NULL,
    `target_fat_g`         SMALLINT UNSIGNED NULL DEFAULT NULL,
    `status`               ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
    `assigned_by`          INT UNSIGNED NULL DEFAULT NULL COMMENT 'Entrenador que asignó esta copia; NULL = propio',
    `raw_json`             LONGTEXT NULL COMMENT 'Respuesta original de la IA, por si acaso',
    `created_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_diet_plans_user` (`user_id`, `status`, `created_at`),
    CONSTRAINT `fk_diet_plans_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_diet_plans_conversation`
        FOREIGN KEY (`ai_conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_diet_plans_assigned_by`
        FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- diet_plan_meals: cada comida del plan. items_json permite el botón
-- "aplicar este día a mi diario" (inserta filas en meal_entries).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `diet_plan_meals`;
CREATE TABLE `diet_plan_meals` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `diet_plan_id`  INT UNSIGNED NOT NULL,
    `day_number`    TINYINT UNSIGNED NOT NULL COMMENT '1 = lunes ... 7 = domingo',
    `meal_type`     ENUM('breakfast','lunch','dinner','snack') NOT NULL,
    `position`      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `title`         VARCHAR(180) NOT NULL,
    `description`   TEXT NULL,
    `items_json`    JSON NULL COMMENT '[{"name":"...","grams":100,"food_id":null}, ...]',
    `kcal`          DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `protein_g`     DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `carbs_g`       DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `fat_g`         DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_diet_plan_meals_plan` (`diet_plan_id`, `day_number`, `position`),
    CONSTRAINT `fk_diet_plan_meals_plan`
        FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 5. SOCIAL
-- =====================================================================

-- ---------------------------------------------------------------------
-- friendships: solicitudes de amistad y amistades ya aceptadas.
--
-- Una sola fila por pareja, con la dirección de quien mandó la solicitud.
-- El par inverso (B -> A cuando ya existe A -> B) se comprueba en el
-- modelo: un índice UNIQUE no puede mirar las dos columnas en los dos
-- órdenes a la vez.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `friendships`;
CREATE TABLE `friendships` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `requester_id` INT UNSIGNED NOT NULL COMMENT 'Quien envía la solicitud',
    `addressee_id` INT UNSIGNED NOT NULL COMMENT 'Quien la recibe',
    `status`       ENUM('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
    `responded_at` DATETIME  NULL DEFAULT NULL COMMENT 'Cuándo se aceptó o rechazó',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_friendships_pair` (`requester_id`, `addressee_id`),
    KEY `idx_friendships_addressee` (`addressee_id`, `status`),
    KEY `idx_friendships_requester` (`requester_id`, `status`),
    CONSTRAINT `chk_friendships_distintos` CHECK (`requester_id` <> `addressee_id`),
    CONSTRAINT `fk_friendships_requester`
        FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_friendships_addressee`
        FOREIGN KEY (`addressee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- routine_library_copies: quién ha copiado qué rutina de la biblioteca.
--
-- Sirve para dos cosas: contar personas distintas (copiar dos veces no
-- infla el contador) y decirle a cada cual «ya la copiaste».
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `routine_library_copies`;
CREATE TABLE `routine_library_copies` (
    `routine_id` INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `copy_id`    INT UNSIGNED NULL DEFAULT NULL COMMENT 'La copia creada (NULL si ya la borró)',
    `copied_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`routine_id`, `user_id`),
    KEY `idx_library_copies_user` (`user_id`),
    CONSTRAINT `fk_library_copies_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_copies_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_copies_copy`
        FOREIGN KEY (`copy_id`) REFERENCES `routines` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- routine_shares: rutinas que un usuario comparte con un amigo concreto.
--
-- Compartir da acceso de lectura, no copia nada. El amigo la ve tal y como
-- está y, si le interesa, la duplica en su cuenta: a partir de ahí la copia
-- es suya y tocarla no afecta al original.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `routine_shares`;
CREATE TABLE `routine_shares` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `routine_id`     INT UNSIGNED NOT NULL,
    `owner_id`       INT UNSIGNED NOT NULL COMMENT 'Dueño de la rutina, desnormalizado para filtrar rápido',
    `shared_with_id` INT UNSIGNED NOT NULL,
    `message`        VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nota opcional al compartir',
    `copied_at`      DATETIME  NULL DEFAULT NULL COMMENT 'Cuándo la duplicó el amigo, si lo hizo',
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_routine_shares_destino` (`routine_id`, `shared_with_id`),
    KEY `idx_routine_shares_destino` (`shared_with_id`, `created_at`),
    KEY `idx_routine_shares_owner` (`owner_id`),
    CONSTRAINT `chk_routine_shares_distintos` CHECK (`owner_id` <> `shared_with_id`),
    CONSTRAINT `fk_routine_shares_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routine_shares_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_routine_shares_destino`
        FOREIGN KEY (`shared_with_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- workout_links: entrenos compartidos con un QR o un enlace corto
-- (/r/{token}). Guarda una foto del entreno, sin kilos ni notas, y
-- caduca a los 30 días. Dejar de compartir borra la fila.
-- workout_link_copies: la rutina que cada persona se ha copiado desde un
-- enlace, para no duplicarla si lo abre otra vez.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `workout_link_copies`;
DROP TABLE IF EXISTS `workout_links`;
CREATE TABLE `workout_links` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `token`          CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'Aleatorio; distingue mayúsculas',
    `user_id`        INT UNSIGNED NOT NULL COMMENT 'Quién comparte',
    `routine_day_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Compartido desde la rutina',
    `session_id`     INT UNSIGNED NULL DEFAULT NULL COMMENT 'Compartido desde un entreno en marcha',
    `payload`        JSON NOT NULL COMMENT 'Nombre del día y ejercicios con series, reps y descanso. Sin kilos ni notas',
    `show_name`      TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = quien lo abre ve el nombre de pila',
    `expires_at`     DATETIME NOT NULL,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_workout_links_token` (`token`),
    UNIQUE KEY `uq_workout_links_day` (`routine_day_id`),
    UNIQUE KEY `uq_workout_links_session` (`session_id`),
    KEY `idx_workout_links_user` (`user_id`),
    KEY `idx_workout_links_expires` (`expires_at`),
    CONSTRAINT `fk_workout_links_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_links_day`
        FOREIGN KEY (`routine_day_id`) REFERENCES `routine_days` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_links_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workout_link_copies` (
    `link_id`      INT UNSIGNED NOT NULL,
    `user_id`      INT UNSIGNED NOT NULL COMMENT 'Quién lo ha abierto y copiado',
    `routine_id`   INT UNSIGNED NOT NULL COMMENT 'Su copia',
    `payload_hash` CHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT 'Si el original cambia, se copia de nuevo',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`link_id`, `user_id`),
    KEY `idx_workout_link_copies_user` (`user_id`),
    KEY `idx_workout_link_copies_routine` (`routine_id`),
    CONSTRAINT `fk_workout_link_copies_link`
        FOREIGN KEY (`link_id`) REFERENCES `workout_links` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_link_copies_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_workout_link_copies_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- challenges: retos con amigos (retos-y-perfil-publico).
--
-- El propio dueño (owner_id) es siempre el primer participante, ya
-- aceptado. El ranking real no se guarda aquí: ChallengeService::progress()
-- lo calcula al vuelo a partir de las tablas de entrenos, comidas y peso
-- de cada participante en el rango [starts_on, ends_on].
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `challenges`;
CREATE TABLE `challenges` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id`   INT UNSIGNED NOT NULL,
    `title`      VARCHAR(150) NOT NULL,
    `kind`       ENUM('workouts','sets','volume_kg','meals_logged','weight_logs','streak_days') NOT NULL,
    `goal`       INT UNSIGNED NOT NULL COMMENT 'Meta a alcanzar en la unidad de "kind"',
    `starts_on`  DATE NOT NULL,
    `ends_on`    DATE NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- entrenador-y-grupos: reto de grupo (participan todos sus miembros).
    `group_id`   INT UNSIGNED NULL DEFAULT NULL COMMENT 'Reto de grupo: participan todos sus miembros',
    PRIMARY KEY (`id`),
    KEY `idx_challenges_owner` (`owner_id`),
    KEY `idx_challenges_group` (`group_id`),
    KEY `idx_challenges_ends` (`ends_on`),
    CONSTRAINT `chk_challenges_fechas` CHECK (`ends_on` >= `starts_on`),
    CONSTRAINT `fk_challenges_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- challenge_participants: quién participa en cada reto y su estado.
--
-- last_rank y last_rank_checked_on son la memoria del cron diario
-- (database/cron/avisos.php): la posición del ranking la última vez que
-- se revisó, para avisar por push solo cuando alguien te adelanta, y la
-- fecha en que se comprobó, para no repetir el aviso varias veces el
-- mismo día aunque el cron se ejecute cada hora.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `challenge_participants`;
CREATE TABLE `challenge_participants` (
    `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `challenge_id`          INT UNSIGNED NOT NULL,
    `user_id`               INT UNSIGNED NOT NULL,
    `status`                ENUM('invited','accepted','declined') NOT NULL DEFAULT 'invited',
    `joined_at`             DATETIME NULL DEFAULT NULL COMMENT 'Cuándo aceptó la invitación',
    `last_rank`             TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Posición en el ranking la última vez que se revisó',
    `last_rank_checked_on`  DATE NULL DEFAULT NULL,
    `created_at`            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_challenge_participants` (`challenge_id`, `user_id`),
    KEY `idx_challenge_participants_user` (`user_id`, `status`),
    CONSTRAINT `fk_challenge_participants_challenge`
        FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_challenge_participants_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 6. RETENCIÓN: RESUMEN SEMANAL Y LOGROS
-- =====================================================================

-- ---------------------------------------------------------------------
-- weekly_reports: qué semana se le ha enviado ya a cada usuario.
-- El índice UNIQUE es lo que hace idempotente al script del cron
-- (database/cron/resumen-semanal.php): si se ejecuta dos veces la misma
-- semana, la segunda no envía nada.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `weekly_reports`;
CREATE TABLE `weekly_reports` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `week_start`  DATE         NOT NULL COMMENT 'Lunes de la semana resumida',
    `sent_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_weekly_reports_user_week` (`user_id`, `week_start`),
    CONSTRAINT `fk_weekly_reports_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 7. AVISOS EN EL MÓVIL (WEB PUSH)
-- =====================================================================

-- ---------------------------------------------------------------------
-- push_subscriptions: una fila por navegador o dispositivo suscrito.
--
-- El endpoint es una URL larguísima (los de Apple pasan de 300
-- caracteres) y MySQL no deja indexar un VARCHAR(500) utf8mb4 entero,
-- así que la unicidad se apoya en endpoint_hash: el SHA-256 del
-- endpoint, 64 caracteres fijos.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `push_subscriptions`;
CREATE TABLE `push_subscriptions` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `endpoint`      VARCHAR(500) NOT NULL COMMENT 'URL que da el navegador; única por dispositivo',
    `endpoint_hash` CHAR(64)     NOT NULL COMMENT 'SHA-256 del endpoint: las URL son demasiado largas para un índice único',
    `p256dh`        VARCHAR(255) NOT NULL COMMENT 'Clave pública del navegador (base64url)',
    `auth`          VARCHAR(255) NOT NULL COMMENT 'Secreto de autenticación del navegador (base64url)',
    `user_agent`    VARCHAR(255) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_sent_at`  DATETIME     NULL DEFAULT NULL,
    `failures`      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Envíos fallidos seguidos; se borra al superar el límite',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_push_subscriptions_endpoint` (`endpoint_hash`),
    KEY `idx_push_subscriptions_user` (`user_id`),
    CONSTRAINT `fk_push_subscriptions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- achievements: logros conseguidos. El catálogo (título, descripción,
-- icono y condición) vive en app/services/AchievementService.php; aquí
-- solo se guarda el código y cuándo se logró. meta guarda el dato que lo
-- disparó (el ejercicio del récord, los días de racha...).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `achievements`;
CREATE TABLE `achievements` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `code`        VARCHAR(40)  NOT NULL COMMENT 'Clave del catálogo: primer_entreno, racha_7...',
    `earned_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `meta`        JSON         NULL DEFAULT NULL COMMENT 'Detalle que lo disparó',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_achievements_user_code` (`user_id`, `code`),
    CONSTRAINT `fk_achievements_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- push_prefs: qué avisos quiere cada persona y a qué hora.
--
-- En su propia tabla y no en user_profiles a propósito: user_profiles es
-- el perfil físico y se recalcula entero al guardar el formulario del
-- perfil, así que mezclar ahí las preferencias obligaría a acordarse de
-- conservarlas en cada cálculo.
--
-- last_workout_on y last_meals_on son la memoria del cron: el día en que
-- se mandó cada tipo de aviso, para no repetirlo. Con esto basta y no
-- hace falta una tabla de historial que crezca sin parar.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `push_prefs`;
CREATE TABLE `push_prefs` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`          INT UNSIGNED NOT NULL,
    `push_workout`     TINYINT(1)  NOT NULL DEFAULT 1 COMMENT 'Recordar el entreno del día',
    `push_meals`       TINYINT(1)  NOT NULL DEFAULT 1 COMMENT 'Recordar apuntar las comidas si el día está vacío',
    `push_hour`        TINYINT UNSIGNED NOT NULL DEFAULT 9 COMMENT 'Hora (0-23) del recordatorio de entreno',
    `last_workout_on`  DATE        NULL DEFAULT NULL COMMENT 'Último día en que se envió el aviso de entreno',
    `last_meals_on`    DATE        NULL DEFAULT NULL COMMENT 'Último día en que se envió el aviso de comidas',
    -- Agua: aviso «¿Has bebido agua?» si a esa hora llevas menos del 50 % del objetivo.
    `water_reminder`      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Recordar beber agua',
    `water_reminder_hour` TINYINT UNSIGNED NOT NULL DEFAULT 17 COMMENT 'Hora (0-23) del recordatorio de agua',
    `last_water_on`       DATE       NULL DEFAULT NULL COMMENT 'Último día en que se envió el aviso de agua',
    -- Ayuno: aviso al cumplir el objetivo de horas de un ayuno abierto.
    `fasting_reminder`    TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Avisar al cumplir el objetivo de horas de ayuno',
    `created_at`       TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_push_prefs_user` (`user_id`),
    CONSTRAINT `fk_push_prefs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- ---------------------------------------------------------------------
-- exercise_notes: la chuleta de cada ejercicio, por usuario.
-- «Agarre estrecho, banco en 2». Se escribe una vez y acompaña al
-- ejercicio en todos los entrenos: una nota por usuario y ejercicio.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `exercise_notes`;
CREATE TABLE `exercise_notes` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `exercise_id` INT UNSIGNED NOT NULL,
    `note`        VARCHAR(500) NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_exercise_notes_user_exercise` (`user_id`, `exercise_id`),
    KEY `idx_exercise_notes_exercise` (`exercise_id`),
    CONSTRAINT `fk_exercise_notes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exercise_notes_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- water_logs: registros de agua bebida (tarjeta «Agua» en inicio y diario).
-- Una fila por cada «+250 ml» / «+500 ml»: el botón «deshacer último»
-- borra la más reciente del día en vez de restar, así el historial es
-- siempre la suma exacta de lo pulsado.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `water_logs`;
CREATE TABLE `water_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `log_date`   DATE         NOT NULL,
    `ml`         SMALLINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `is_demo`    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',
    PRIMARY KEY (`id`),
    KEY `idx_water_logs_user_date` (`user_id`, `log_date`),
    CONSTRAINT `fk_water_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- personal_records: los récords detectados al cerrar un entreno.
-- kind: weight (peso máximo de una serie), e1rm (mejor 1RM estimado) o
-- volume (mayor volumen del ejercicio en una sesión). Se guardan para no
-- recalcular el historial cada vez que hay que mostrarlos.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `personal_records`;
CREATE TABLE `personal_records` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `exercise_id` INT UNSIGNED NOT NULL,
    -- entrenar-mejor amplía kind con los récords por rango de
    -- repeticiones (rm1, rm3, rm5, rm10): el mejor peso REAL levantado a
    -- esas repeticiones o más, no una estimación. source distingue lo que
    -- sale de un entreno de lo que se declaró en el test de fuerza.
    `kind`        ENUM('weight','e1rm','volume','rm1','rm3','rm5','rm10','assist') NOT NULL,
    `value`       DECIMAL(10,2) NOT NULL,
    `session_id`  INT UNSIGNED NULL DEFAULT NULL,
    `achieved_at` DATETIME NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `source`      ENUM('workout','test') NOT NULL DEFAULT 'workout',
    PRIMARY KEY (`id`),
    KEY `idx_personal_records_user_exercise` (`user_id`, `exercise_id`, `kind`, `achieved_at`),
    KEY `idx_personal_records_session` (`session_id`),
    CONSTRAINT `fk_personal_records_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_personal_records_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_personal_records_session`
        FOREIGN KEY (`session_id`) REFERENCES `workout_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- fasting_windows: ventanas de ayuno intermitente.
--
-- Como mucho una fila con ended_at NULL por usuario (el ayuno «abierto»
-- ahora mismo). target_hours es el objetivo con el que se empezó (según
-- el protocolo de ese momento), así que cambiar el protocolo después no
-- reescribe el historial. notified_at marca si el cron ya avisó de que
-- se cumplió el objetivo, para no repetir el aviso cada hora.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `fasting_windows`;
CREATE TABLE `fasting_windows` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `started_at`   DATETIME     NOT NULL,
    `ended_at`     DATETIME     NULL DEFAULT NULL,
    `target_hours` DECIMAL(4,1) NOT NULL,
    `notified_at`  DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo se avisó de que se cumplió el objetivo',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `is_demo`      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = datos de ejemplo (experiencia)',
    PRIMARY KEY (`id`),
    KEY `idx_fasting_windows_user` (`user_id`, `started_at`),
    CONSTRAINT `fk_fasting_windows_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 8. ENTRENADOR
-- =====================================================================

-- ---------------------------------------------------------------------
-- coach_clients: la relación entrenador -> cliente.
--
-- Nace en 'pending' cuando el entrenador invita por email; el cliente la
-- acepta desde su pantalla de inicio ('active') o la corta cuando quiera
-- desde Perfil > Privacidad ('ended'). Al cortar NO se borra la fila: el
-- cliente sigue viendo que hubo una relación, y el UNIQUE de la pareja
-- impide que el entrenador reinvite una y otra vez sin que se note.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_clients`;
CREATE TABLE `coach_clients` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`    INT UNSIGNED NOT NULL,
    `client_id`   INT UNSIGNED NOT NULL,
    `status`      ENUM('pending','active','ended') NOT NULL DEFAULT 'pending',
    `invited_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at` DATETIME     NULL DEFAULT NULL,
    `notes`       TEXT         NULL DEFAULT NULL COMMENT 'Notas privadas del entrenador; el cliente no las ve',
    -- alta-entrenador: qué deja ver el cliente (lo elige al aceptar y lo
    -- cambia en Mi entrenador).
    `share_workouts` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Ve sus entrenos',
    `share_meals`    TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Ve sus comidas',
    `share_body`     TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Ve su peso y medidas',
    `share_photos`   TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Ve las fotos del check-in',
    -- entrenador-y-grupos: freno de los avisos push del chat.
    `last_push_at` DATETIME    NULL DEFAULT NULL COMMENT 'Último aviso push del chat; como mucho uno cada 10 minutos',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_clients_pair` (`coach_id`, `client_id`),
    KEY `idx_coach_clients_client` (`client_id`, `status`),
    CONSTRAINT `fk_coach_clients_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_clients_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- coach_profiles: el perfil profesional del entrenador (alta-entrenador).
-- Lo ven sus clientes y quien abre su enlace /e/{slug}.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_profiles`;
CREATE TABLE `coach_profiles` (
    `user_id`      INT UNSIGNED NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `slug`         VARCHAR(40)  NOT NULL COMMENT 'Enlace propio: /e/{slug}',
    `code`         VARCHAR(12)  NOT NULL COMMENT 'Código corto, p. ej. RAUL-48',
    `specialties`  VARCHAR(255) NULL DEFAULT NULL COMMENT 'Claves separadas por comas',
    `bio`          VARCHAR(200) NULL DEFAULT NULL,
    `photo_path`   VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ruta relativa de la foto (uploads/progreso/{id}/...)',
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_coach_profiles_slug` (`slug`),
    UNIQUE KEY `uq_coach_profiles_code` (`code`),
    CONSTRAINT `fk_coach_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- coach_invites: invitaciones por email (también a quien aún no tiene
-- cuenta). El correo lleva el enlace /e/{slug}; al aceptar se marca.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_invites`;
CREATE TABLE `coach_invites` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`     INT UNSIGNED NOT NULL,
    `email`        VARCHAR(190) NOT NULL,
    `status`       ENUM('pending','accepted','cancelled') NOT NULL DEFAULT 'pending',
    `send_count`   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `accepted_at`  DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_invites_pair` (`coach_id`, `email`),
    KEY `idx_coach_invites_email` (`email`, `status`),
    CONSTRAINT `fk_coach_invites_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- coach_messages: la nota que el entrenador deja al cliente y que este
-- ve en su pantalla de inicio. Separada de coach_clients.notes porque
-- aquella es privada del entrenador y esta la lee el cliente.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_messages`;
CREATE TABLE `coach_messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`   INT UNSIGNED NOT NULL,
    `client_id`  INT UNSIGNED NOT NULL,
    `body`       VARCHAR(1000) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at`    DATETIME     NULL DEFAULT NULL,
    -- entrenador-y-grupos: la nota pasa a ser una conversación de dos.
    `sender_id`     INT UNSIGNED NULL DEFAULT NULL COMMENT 'Quién escribió; NULL = notas antiguas del entrenador',
    `attached_kind` ENUM('none','photo','workout') NOT NULL DEFAULT 'none' COMMENT 'Tarjeta adjunta al mensaje',
    `attached_id`   INT UNSIGNED NULL DEFAULT NULL COMMENT 'Id de la foto de progreso o del entreno adjunto',
    PRIMARY KEY (`id`),
    KEY `idx_coach_messages_client` (`client_id`, `created_at`),
    KEY `idx_coach_messages_coach` (`coach_id`, `client_id`, `created_at`),
    CONSTRAINT `fk_coach_messages_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_messages_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 9. INFRAESTRUCTURA (caché de búsqueda, cola de trabajos, auditoría,
--    límite de peticiones)
-- =====================================================================

-- ---------------------------------------------------------------------
-- food_search_cache: repetir una búsqueda idéntica en Open Food Facts no
-- vuelve a salir a internet durante 24 horas. query_hash es un sha1() del
-- texto normalizado (minúsculas, sin espacios de sobra).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `food_search_cache`;
CREATE TABLE `food_search_cache` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `query_hash`    CHAR(40)     NOT NULL,
    `query_text`    VARCHAR(160) NOT NULL COMMENT 'Tal cual se buscó, solo para depurar desde /admin',
    `results_json`  MEDIUMTEXT   NOT NULL COMMENT 'IDs locales resultantes, ya guardados en foods',
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_food_search_cache_hash` (`query_hash`),
    KEY `idx_food_search_cache_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- food_search_stats: una fila por día con cuántas búsquedas de alimentos
-- se resolvieron sin salir a la red (local o caché de 24h) y cuántas
-- tuvieron que llamar a Open Food Facts. /admin calcula el % con esto.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `food_search_stats`;
CREATE TABLE `food_search_stats` (
    `stat_date`      DATE NOT NULL,
    `local_count`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Resueltas con la base local o la caché de 24h',
    `network_count`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tuvieron que llamar a Open Food Facts',
    PRIMARY KEY (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- jobs: cola de trabajos en segundo plano. Ver app/core/JobQueue.php y
-- database/cron/trabajos.php. Bloqueo optimista sobre reserved_at,
-- reintentos con espera exponencial (hasta 3 intentos, failed_at marca
-- el fallo definitivo).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue`         VARCHAR(60)  NOT NULL DEFAULT 'default',
    `payload`       MEDIUMTEXT   NOT NULL COMMENT 'JSON con los datos del trabajo',
    `attempts`      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `available_at`  DATETIME     NOT NULL COMMENT 'A partir de cuándo se puede reservar (reintentos con espera)',
    `reserved_at`   DATETIME     NULL DEFAULT NULL COMMENT 'Bloqueo optimista: NULL = libre',
    `completed_at`  DATETIME     NULL DEFAULT NULL,
    `failed_at`     DATETIME     NULL DEFAULT NULL COMMENT 'NULL hasta agotar los 3 intentos',
    `error`         TEXT         NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_jobs_queue_pending` (`queue`, `reserved_at`, `completed_at`, `failed_at`, `available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- audit_log: quién hizo qué. Ver app/core/Audit.php. user_id/actor_id van
-- a NULL si se borra la cuenta (ON DELETE SET NULL): el hecho de que
-- ocurrió se queda en el registro aunque la cuenta ya no exista.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NULL DEFAULT NULL COMMENT 'A quién afecta',
    `actor_id`     INT UNSIGNED NULL DEFAULT NULL COMMENT 'Quién lo hizo; NULL = el propio sistema/cron',
    `action`       VARCHAR(60)  NOT NULL,
    `subject_type` VARCHAR(60)  NULL DEFAULT NULL,
    `subject_id`   INT UNSIGNED NULL DEFAULT NULL,
    `ip`           VARCHAR(45)  NULL DEFAULT NULL,
    `user_agent`   VARCHAR(255) NULL DEFAULT NULL,
    `meta`         TEXT         NULL DEFAULT NULL COMMENT 'JSON con detalles adicionales, sin secretos',
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_log_user` (`user_id`, `created_at`),
    KEY `idx_audit_log_actor` (`actor_id`, `created_at`),
    KEY `idx_audit_log_action` (`action`, `created_at`),
    CONSTRAINT `fk_audit_log_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_audit_log_actor`
        FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- rate_limits: límite de peticiones por IP y por ruta (RateLimiter). Una
-- fila por intento; se cuenta cuántas hay en la ventana de tiempo.
-- Complementa a login_attempts (que ya frena la fuerza bruta por
-- email+IP contra el login).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `rate_limits`;
CREATE TABLE `rate_limits` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bucket`     VARCHAR(190) NOT NULL COMMENT 'Ej: "login:ip:1.2.3.4", "api:ip:1.2.3.4"',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rate_limits_bucket_date` (`bucket`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 9. METAS E INFORMES
-- =====================================================================

-- ---------------------------------------------------------------------
-- goals: metas explícitas del usuario (peso, 1RM, entrenos/semana,
-- racha, cintura o un número personalizado). El progreso y la
-- proyección se calculan al vuelo (GoalService); aquí solo se guarda el
-- objetivo y su estado.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `goals`;
CREATE TABLE `goals` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `kind`           ENUM('weight','exercise_weight','e1rm','workouts_per_week','streak','waist_cm','custom_number') NOT NULL,
    `exercise_id`    INT UNSIGNED NULL DEFAULT NULL,
    `label`          VARCHAR(150) NULL DEFAULT NULL,
    `unit`           VARCHAR(20) NOT NULL DEFAULT '',
    `target_value`   DECIMAL(10,2) NOT NULL,
    `start_value`    DECIMAL(10,2) NULL DEFAULT NULL,
    `start_date`     DATE NOT NULL,
    `target_date`    DATE NULL DEFAULT NULL,
    `status`         ENUM('active','achieved','missed','abandoned') NOT NULL DEFAULT 'active',
    `achieved_at`    DATETIME NULL DEFAULT NULL,
    `last_alert_at`  DATE NULL DEFAULT NULL,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_goals_user_status` (`user_id`, `status`),
    KEY `idx_goals_exercise` (`exercise_id`),
    CONSTRAINT `fk_goals_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_goals_exercise`
        FOREIGN KEY (`exercise_id`) REFERENCES `exercises` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- goal_checkins: valores manuales de progreso para metas 'custom_number'
-- (las demás se calculan solas a partir de datos ya existentes).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `goal_checkins`;
CREATE TABLE `goal_checkins` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `goal_id`    INT UNSIGNED NOT NULL,
    `checked_on` DATE NOT NULL,
    `value`      DECIMAL(10,2) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_goal_checkins` (`goal_id`, `checked_on`),
    KEY `idx_goal_checkins_goal` (`goal_id`, `checked_on`),
    CONSTRAINT `fk_goal_checkins_goal`
        FOREIGN KEY (`goal_id`) REFERENCES `goals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- shared_reports: qué informes mensuales ha compartido un usuario con su
-- entrenador. El entrenador los ve en la ficha del cliente.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `shared_reports`;
CREATE TABLE `shared_reports` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `coach_id`      INT UNSIGNED NOT NULL,
    `report_month`  CHAR(7) NOT NULL COMMENT 'aaaa-mm',
    `shared_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_shared_reports` (`user_id`, `coach_id`, `report_month`),
    KEY `idx_shared_reports_coach` (`coach_id`, `shared_at`),
    CONSTRAINT `fk_shared_reports_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_shared_reports_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- 9. ENTRENADOR AVANZADO Y GRUPOS (entrenador-y-grupos)
-- =====================================================================

-- ---------------------------------------------------------------------
-- coach_programs: un bloque de 4 a 12 semanas del entrenador. No es de
-- nadie más: se «asigna» copiando a la cuenta del cliente la rutina que
-- toque cada semana, igual que hace CoachService::assignRoutine.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_programs`;
CREATE TABLE `coach_programs` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coach_id`    INT UNSIGNED NOT NULL,
    `name`        VARCHAR(120) NOT NULL,
    `weeks`       TINYINT UNSIGNED NOT NULL DEFAULT 4 COMMENT 'Entre 4 y 12',
    `open_ended`  TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = sin fin: no se termina nunca',
    `description` TEXT NULL DEFAULT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_coach_programs_coach` (`coach_id`),
    CONSTRAINT `fk_coach_programs_coach`
        FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- coach_program_weeks: qué toca cada semana. La misma rutina puede
-- repetirse varias semanas con distinta nota de progresión.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `coach_program_weeks`;
CREATE TABLE `coach_program_weeks` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `program_id`       INT UNSIGNED NOT NULL,
    `week_number`      TINYINT UNSIGNED NOT NULL,
    `routine_id`       INT UNSIGNED NULL DEFAULT NULL COMMENT 'Plantilla del entrenador que se copiará esa semana',
    `diet_plan_id`     INT UNSIGNED NULL DEFAULT NULL,
    `progression_note` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ej.: +2,5 kg en básicos',
    `checkin_required` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_coach_program_weeks` (`program_id`, `week_number`),
    CONSTRAINT `fk_coach_program_weeks_program`
        FOREIGN KEY (`program_id`) REFERENCES `coach_programs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_coach_program_weeks_routine`
        FOREIGN KEY (`routine_id`) REFERENCES `routines` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_coach_program_weeks_plan`
        FOREIGN KEY (`diet_plan_id`) REFERENCES `diet_plans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- program_assignments: el programa en marcha de un cliente. Cada lunes
-- el cron (database/cron/avisos.php) sube current_week y copia la rutina
-- de esa semana. last_advanced_on hace la operación idempotente.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `program_assignments`;
CREATE TABLE `program_assignments` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `program_id`       INT UNSIGNED NOT NULL,
    `client_id`        INT UNSIGNED NOT NULL,
    `started_on`       DATE NOT NULL,
    `current_week`     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `status`           ENUM('active','finished','cancelled') NOT NULL DEFAULT 'active',
    `last_advanced_on` DATE NULL DEFAULT NULL COMMENT 'Última vez que el cron avanzó de semana',
    -- alta-entrenador: lo que el entrenador fija al mandar el programa.
    `target_kcal`      SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Calorías al día que propone el entrenador',
    `target_protein_g` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `checkin_day`      TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 = lunes … 7 = domingo',
    `welcome_message`  VARCHAR(1000) NULL DEFAULT NULL,
    `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_program_assignments_client` (`client_id`, `status`),
    KEY `idx_program_assignments_program` (`program_id`),
    CONSTRAINT `fk_program_assignments_program`
        FOREIGN KEY (`program_id`) REFERENCES `coach_programs` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_program_assignments_client`
        FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- checkins: el parte semanal del cliente. Un minuto de formulario:
-- peso, cuatro caritas del 1 al 5 y lo que quiera contar.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `checkins`;
CREATE TABLE `checkins` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assignment_id` INT UNSIGNED NOT NULL,
    `week_number`   TINYINT UNSIGNED NOT NULL,
    `weight_kg`     DECIMAL(5,2) NULL DEFAULT NULL,
    `energy`        TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `sleep`         TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `hunger`        TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `adherence`     TINYINT UNSIGNED NULL DEFAULT NULL COMMENT '1 a 5',
    `notes`         TEXT NULL DEFAULT NULL,
    `photo_ids`     JSON NULL DEFAULT NULL COMMENT 'Ids de progress_photos que el cliente adjunta',
    `submitted_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_checkins_week` (`assignment_id`, `week_number`),
    CONSTRAINT `fk_checkins_assignment`
        FOREIGN KEY (`assignment_id`) REFERENCES `program_assignments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- groups: grupos privados («Los del gym de las 7»). Nada de un grupo es
-- visible sin sesión: no hay ninguna ruta pública. `groups` es palabra
-- reservada en MySQL 8, así que va SIEMPRE entre acentos graves.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `groups`;
CREATE TABLE `groups` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `owner_id`    INT UNSIGNED NOT NULL,
    `name`        VARCHAR(80) NOT NULL,
    `slug`        VARCHAR(60) NOT NULL,
    `description` VARCHAR(300) NULL DEFAULT NULL,
    `visibility`  ENUM('private','link') NOT NULL DEFAULT 'private'
                  COMMENT 'private = solo por invitación; link = cualquiera con el enlace puede entrar',
    `invite_code` VARCHAR(20) NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_groups_slug` (`slug`),
    UNIQUE KEY `uq_groups_invite_code` (`invite_code`),
    KEY `idx_groups_owner` (`owner_id`),
    CONSTRAINT `fk_groups_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `group_members`;
CREATE TABLE `group_members` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id`        INT UNSIGNED NOT NULL,
    `user_id`         INT UNSIGNED NOT NULL,
    `role`            ENUM('owner','admin','member') NOT NULL DEFAULT 'member',
    `show_in_ranking` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = no quiero salir en el ranking del grupo',
    `joined_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_group_members` (`group_id`, `user_id`),
    KEY `idx_group_members_user` (`user_id`),
    CONSTRAINT `fk_group_members_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_members_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `group_posts`;
CREATE TABLE `group_posts` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id`      INT UNSIGNED NOT NULL,
    `user_id`       INT UNSIGNED NOT NULL,
    `body`          VARCHAR(1000) NOT NULL DEFAULT '',
    `attached_kind` ENUM('none','workout','pr','share_card') NOT NULL DEFAULT 'none',
    `attached_id`   INT UNSIGNED NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_group_posts_group` (`group_id`, `created_at`),
    CONSTRAINT `fk_group_posts_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_posts_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `group_post_likes`;
CREATE TABLE `group_post_likes` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_group_post_likes` (`post_id`, `user_id`),
    CONSTRAINT `fk_group_post_likes_post`
        FOREIGN KEY (`post_id`) REFERENCES `group_posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_group_post_likes_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La clave foránea de challenges.group_id se añade aquí, cuando `groups`
-- ya existe (la columna se declara arriba, con el resto de challenges).
ALTER TABLE `challenges`
    ADD CONSTRAINT `fk_challenges_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE;


-- =====================================================================
-- 9. CARDIO Y SALUD (cardio-y-salud)
-- =====================================================================

-- ---------------------------------------------------------------------
-- activities: cardio y actividades con duración.
--
-- Separadas de workout_sessions a propósito: un entreno de gimnasio se
-- mide en series y el cardio en minutos, distancia y pulsaciones. Meter
-- las dos cosas en la misma tabla obligaba a dejar media tabla vacía.
--
-- external_id es el identificador del registro en el aparato de origen
-- (el UUID del HKWorkout de Apple Salud, o el id que manda Health Auto
-- Export). Es único POR USUARIO: así, importar dos veces el mismo export
-- no duplica nada. Lo que se mete a mano lo deja a NULL, y MySQL permite
-- tantos NULL como quiera en un índice único.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `activities`;
CREATE TABLE `activities` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `activity_date` DATE         NOT NULL,
    `kind`          ENUM('run','bike','swim','walk','row','hiit','other') NOT NULL DEFAULT 'other',
    `duration_sec`  INT UNSIGNED NOT NULL COMMENT 'Duración en segundos',
    `distance_m`    INT UNSIGNED NULL DEFAULT NULL COMMENT 'Distancia en metros; NULL si no aplica',
    `avg_hr`        SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Frecuencia cardiaca media (ppm)',
    `kcal`          SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Calorías; si no vienen, se estiman por MET',
    `source`        ENUM('manual','apple_health','import','api') NOT NULL DEFAULT 'manual',
    `external_id`   VARCHAR(64)  NULL DEFAULT NULL COMMENT 'Id del registro en el origen, para no duplicar',
    `notes`         VARCHAR(255) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_activities_external` (`user_id`, `external_id`),
    KEY `idx_activities_user_date` (`user_id`, `activity_date`),
    CONSTRAINT `fk_activities_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sleep_logs: una fila por NOCHE.
--
-- sleep_date es el día en que TERMINA esa noche: si te acuestas el lunes
-- y te levantas el martes, la fila es del martes. Es el criterio de Apple
-- Salud y el que la gente espera al mirar «cuánto dormí anoche».
--
-- Un único registro por noche (índice único): volver a guardar la misma
-- noche sobrescribe, como en body_weights.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `sleep_logs`;
CREATE TABLE `sleep_logs` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `sleep_date`  DATE         NOT NULL COMMENT 'El día en que TERMINA esa noche',
    `in_bed_min`  SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Minutos en la cama',
    `asleep_min`  SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Minutos dormido de verdad',
    `deep_min`    SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Sueño profundo',
    `rem_min`     SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Sueño REM',
    `quality`     TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Cómo te has levantado, de 1 a 5',
    `source`      ENUM('manual','apple_health','import','api') NOT NULL DEFAULT 'manual',
    `external_id` VARCHAR(64)  NULL DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sleep_logs_night` (`user_id`, `sleep_date`),
    KEY `idx_sleep_logs_user` (`user_id`, `sleep_date`),
    CONSTRAINT `fk_sleep_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cycle_logs: reglas anotadas, para estimar la fase del ciclo.
--
-- Es opcional y viene apagado: la tabla solo se llena si la persona
-- enciende el interruptor de Perfil > Salud. Se guarda lo mínimo (cuándo
-- empezó y cuándo terminó cada regla), nada más.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `cycle_logs`;
CREATE TABLE `cycle_logs` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `period_start` DATE         NOT NULL,
    `period_end`   DATE         NULL DEFAULT NULL,
    `notes`        VARCHAR(255) NULL DEFAULT NULL,
    `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cycle_logs_start` (`user_id`, `period_start`),
    KEY `idx_cycle_logs_user` (`user_id`, `period_start`),
    CONSTRAINT `fk_cycle_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- api_tokens: tokens personales de la API de salud.
--
-- Del token solo se guarda el hash SHA-256, igual que con una contraseña:
-- si alguien se lleva la base de datos, no se lleva ningún token usable.
-- El valor completo se enseña UNA sola vez, al crearlo.
--
-- window_started_at y window_count llevan la cuenta del límite de
-- peticiones por hora sin necesidad de otra tabla: cuando la ventana
-- caduca, el contador se reinicia.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `api_tokens`;
CREATE TABLE `api_tokens` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED NOT NULL,
    `name`              VARCHAR(60)  NOT NULL COMMENT 'Para reconocerlo: «iPhone de Ana»',
    `token_hash`        CHAR(64)     NOT NULL COMMENT 'SHA-256 del token; el token en claro no se guarda',
    `last_used_at`      DATETIME     NULL DEFAULT NULL,
    `window_started_at` DATETIME     NULL DEFAULT NULL COMMENT 'Inicio de la ventana del límite por hora',
    `window_count`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `revoked_at`        DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_tokens_hash` (`token_hash`),
    KEY `idx_api_tokens_user` (`user_id`, `revoked_at`),
    CONSTRAINT `fk_api_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- ---------------------------------------------------------------------
-- entrenar-mejor
-- mobility_routines / mobility_poses: el catálogo de movilidad y
-- estiramientos. Es global (sin user_id): las mismas cuatro rutinas para
-- todo el mundo. exercise_hint es el nombre con el que se busca una
-- imagen o GIF en el catálogo de ejercicios; si no hay ninguna, la
-- pantalla pinta un icono.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `mobility_poses`;
DROP TABLE IF EXISTS `mobility_routines`;
CREATE TABLE `mobility_routines` (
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

CREATE TABLE `mobility_poses` (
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



-- =====================================================================
-- comer-mejor: planificador semanal, batch cooking, porciones reales,
-- cafeína y alcohol.
-- =====================================================================

-- ---------------------------------------------------------------------
-- meal_plan_slots: el calendario lunes-domingo x (desayuno, comida,
-- cena, snack). Cada casilla apunta a UNA cosa: una receta, una
-- plantilla o un alimento. Es un plan, no un registro: hasta que no se
-- vuelca al diario (y se confirma allí) no cuenta ni una caloría.
-- sent_on evita que la precarga diaria duplique la casilla.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `meal_plan_slots`;
CREATE TABLE `meal_plan_slots` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `plan_date`   DATE         NOT NULL,
    `meal_type`   ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'lunch',
    `recipe_id`   INT UNSIGNED NULL DEFAULT NULL,
    `template_id` INT UNSIGNED NULL DEFAULT NULL,
    `food_id`     INT UNSIGNED NULL DEFAULT NULL,
    `label`       VARCHAR(180) NOT NULL COMMENT 'Nombre mostrado, copiado al planificar',
    `servings`    DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Raciones si es receta',
    `quantity_g`  DECIMAL(7,2) NULL DEFAULT NULL COMMENT 'Gramos si es alimento',
    `position`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `sent_on`     DATE NULL DEFAULT NULL COMMENT 'Día en que se volcó al diario',
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meal_plan_slots_user_date` (`user_id`, `plan_date`, `meal_type`, `position`),
    KEY `idx_meal_plan_slots_recipe` (`recipe_id`),
    KEY `idx_meal_plan_slots_template` (`template_id`),
    KEY `idx_meal_plan_slots_food` (`food_id`),
    CONSTRAINT `fk_meal_plan_slots_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_template`
        FOREIGN KEY (`template_id`) REFERENCES `meal_templates` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_meal_plan_slots_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- recipe_batches: batch cooking. «Cocinada: 5 raciones el lunes». Cada
-- vez que esa receta va al diario se descuentan raciones del lote más
-- antiguo que quede vivo (lo cocinado antes se come antes).
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `recipe_batches`;
CREATE TABLE `recipe_batches` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `recipe_id`      INT UNSIGNED NOT NULL,
    `cooked_on`      DATE         NOT NULL,
    `servings_total` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `servings_left`  DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_recipe_batches_user` (`user_id`, `recipe_id`, `cooked_on`),
    KEY `idx_recipe_batches_recipe` (`recipe_id`),
    CONSTRAINT `fk_recipe_batches_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_recipe_batches_recipe`
        FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- food_portions: porciones reales de un alimento («1 huevo M» = 60 g).
-- Nadie pesa un huevo: se registra en porciones y por dentro se guardan
-- los gramos de siempre. Para los alimentos de Open Food Facts se
-- precarga serving_size si viene; el resto los define el usuario.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `food_portions`;
CREATE TABLE `food_portions` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `food_id`    INT UNSIGNED NOT NULL,
    `label`      VARCHAR(60)  NOT NULL COMMENT 'Ej: "1 huevo M", "1 rebanada"',
    `grams`      DECIMAL(7,2) NOT NULL DEFAULT 100.00,
    `is_default` TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_food_portions_label` (`food_id`, `label`),
    KEY `idx_food_portions_food` (`food_id`, `is_default`),
    CONSTRAINT `fk_food_portions_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- food_favorites: alimentos que cada usuario marca con la estrella. Salen
-- primero al buscar y tienen su lista en la hoja de añadir. Se van solos
-- al borrar la cuenta o el alimento.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `food_favorites`;
CREATE TABLE `food_favorites` (
    `user_id`    INT UNSIGNED NOT NULL,
    `food_id`    INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `food_id`),
    KEY `idx_food_favorites_food` (`food_id`),
    CONSTRAINT `fk_food_favorites_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_food_favorites_food`
        FOREIGN KEY (`food_id`) REFERENCES `foods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- stimulant_logs: cafeína y alcohol. El alcohol además crea su entrada
-- en el diario (7 kcal por gramo), y meal_entry_id las mantiene unidas
-- para que borrar el registro borre también las calorías.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `stimulant_logs`;
CREATE TABLE `stimulant_logs` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `log_date`      DATE     NOT NULL,
    `logged_at`     DATETIME NOT NULL,
    `kind`          ENUM('caffeine','alcohol') NOT NULL DEFAULT 'caffeine',
    `label`         VARCHAR(60)  NOT NULL,
    `amount`        DECIMAL(7,2) NOT NULL DEFAULT 0.00 COMMENT 'mg de cafeína o g de alcohol',
    `unit`          VARCHAR(16)  NOT NULL DEFAULT 'mg',
    `kcal`          DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    `meal_entry_id` INT UNSIGNED NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_stimulant_logs_user_date` (`user_id`, `log_date`, `kind`),
    KEY `idx_stimulant_logs_entry` (`meal_entry_id`),
    CONSTRAINT `fk_stimulant_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_stimulant_logs_entry`
        FOREIGN KEY (`meal_entry_id`) REFERENCES `meal_entries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- deload_weeks: semanas de descarga (DeloadService). Tras varias semanas
-- seguidas entrenando, Fuerzalia propone una semana suave; 'active' es una
-- descarga en curso o pasada y 'skipped' un «ahora no», que solo esconde
-- la propuesta hasta ends_on. Solo las 'active' reinician la cuenta.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `deload_weeks`;
CREATE TABLE `deload_weeks` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `starts_on`  DATE NOT NULL,
    `ends_on`    DATE NOT NULL COMMENT 'Último día incluido',
    `status`     ENUM('active','skipped') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_deload_weeks_user` (`user_id`, `status`, `ends_on`),
    CONSTRAINT `fk_deload_weeks_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Fin del esquema.
