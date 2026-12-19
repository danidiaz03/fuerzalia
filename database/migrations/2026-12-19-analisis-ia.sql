-- Análisis con IA de un entreno (un día) o de una rutina.
-- Idempotente: se puede ejecutar más de una vez.

ALTER TABLE `ai_conversations`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes','analysis') NOT NULL DEFAULT 'chat';

ALTER TABLE `ai_usage_daily`
    MODIFY `type` ENUM('chat','diet_plan','alternatives','photo','text_meal','label','routine','coach','recipes','analysis') NOT NULL;

CREATE TABLE IF NOT EXISTS `ai_training_analyses` (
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
