-- 27. email_logs : file d'attente + historique des e-mails envoyés par la plateforme
CREATE TABLE `email_logs` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`  bigint(20) UNSIGNED DEFAULT NULL,
    `user_id`    bigint(20) UNSIGNED DEFAULT NULL,
    `event`      varchar(40)  DEFAULT NULL,
    `to_email`   varchar(190) NOT NULL,
    `to_name`    varchar(200) DEFAULT NULL,
    `subject`    varchar(255) NOT NULL,
    `body`       mediumtext NOT NULL,
    `status`     enum('PENDING','SENT','FAILED','SIMULE') NOT NULL DEFAULT 'PENDING',
    `error`      varchar(500) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `sent_at`    timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `status` (`status`),
    KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
