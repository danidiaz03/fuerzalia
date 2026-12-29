-- «Sentadilla con barra» y «Sentadilla trasera» son el mismo ejercicio. La
-- primera la creaban los datos de ejemplo de las cuentas de invitado; todo lo
-- que cuelga de ella pasa a «Sentadilla trasera» y se borra la repetida.
--
-- Solo toca el catálogo global: un ejercicio propio con ese nombre se queda.
-- Idempotente: sin la repetida (o sin la buena) no hace nada.
START TRANSACTION;

SET @buena    := (SELECT id FROM exercises WHERE user_id IS NULL AND name = 'Sentadilla trasera' LIMIT 1);
SET @repetida := (SELECT id FROM exercises WHERE user_id IS NULL AND name = 'Sentadilla con barra' AND @buena IS NOT NULL LIMIT 1);

-- Si en un mismo entreno están las dos, las series de la repetida van detrás.
UPDATE workout_sets ws
INNER JOIN (SELECT session_id, MAX(set_number) AS ultima FROM workout_sets WHERE exercise_id = @buena GROUP BY session_id) b
        ON b.session_id = ws.session_id
SET ws.set_number = ws.set_number + b.ultima
WHERE ws.exercise_id = @repetida;

UPDATE workout_sets      SET exercise_id = @buena WHERE exercise_id = @repetida;
UPDATE routine_exercises SET exercise_id = @buena WHERE exercise_id = @repetida;
UPDATE workout_swaps     SET exercise_id = @buena WHERE exercise_id = @repetida;
UPDATE personal_records  SET exercise_id = @buena WHERE exercise_id = @repetida;
UPDATE goals             SET exercise_id = @buena WHERE exercise_id = @repetida;

-- Una nota por persona y ejercicio: si tenía las dos, se juntan.
UPDATE exercise_notes a
INNER JOIN exercise_notes b ON b.user_id = a.user_id AND b.exercise_id = @repetida
SET a.note = LEFT(CONCAT(a.note, '\n', b.note), 500)
WHERE a.exercise_id = @buena;
UPDATE IGNORE exercise_notes SET exercise_id = @buena WHERE exercise_id = @repetida;

DELETE FROM exercises WHERE id = @repetida;

COMMIT;
