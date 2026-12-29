-- =====================================================================
-- Fuerzalia - Migración: 53 ejercicios más en el catálogo global
--
-- Sobre todo máquinas y poleas de gimnasio que faltaban, y la sentadilla
-- sin peso. La técnica de cada uno está en app/data/tecnica-ejercicios.php,
-- con el mismo nombre. Se puede ejecutar más de una vez sin duplicar nada.
-- Desde cero no hace falta: seeds.sql ya los incluye.
-- =====================================================================

SET NAMES utf8mb4;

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
