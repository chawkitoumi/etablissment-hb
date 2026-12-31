-- =============================================================
-- VERSION 4.0 — Journal d'audit, absences, devoirs, comptabilité,
-- messagerie, affectations enseignants, pré-inscriptions
-- Compatible MariaDB / MySQL. À exécuter APRÈS le script principal.
-- =============================================================

-- 19. audit_logs : journal de TOUTES les actions admin ----------
CREATE TABLE `audit_logs` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED DEFAULT NULL,
    `user_id`     bigint(20) UNSIGNED DEFAULT NULL,
    `user_nom`    varchar(200) DEFAULT NULL,
    `user_role`   varchar(30)  DEFAULT NULL,
    `action`      varchar(40)  NOT NULL,
    `entity`      varchar(60)  NOT NULL,
    `entity_id`   bigint(20) UNSIGNED DEFAULT NULL,
    `description` varchar(500) DEFAULT NULL,
    `details`     text DEFAULT NULL,
    `ip_address`  varchar(45)  DEFAULT NULL,
    `created_at`  timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `user_id` (`user_id`),
    KEY `entity` (`entity`),
    KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 20. teacher_assignments : quel enseignant enseigne quoi, où --
CREATE TABLE `teacher_assignments` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`  bigint(20) UNSIGNED NOT NULL,
    `teacher_id` bigint(20) UNSIGNED NOT NULL,
    `class_id`   bigint(20) UNSIGNED NOT NULL,
    `subject_id` bigint(20) UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_assign` (`teacher_id`,`class_id`,`subject_id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `ta_ibfk_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `ta_ibfk_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `ta_ibfk_class`   FOREIGN KEY (`class_id`)   REFERENCES `school_classes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `ta_ibfk_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 21. attendance : absences et retards --------------------------
CREATE TABLE `attendance` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `student_id`  bigint(20) UNSIGNED NOT NULL,
    `class_id`    bigint(20) UNSIGNED DEFAULT NULL,
    `teacher_id`  bigint(20) UNSIGNED DEFAULT NULL,
    `date_abs`    date NOT NULL,
    `type`        enum('ABSENT','RETARD') NOT NULL DEFAULT 'ABSENT',
    `justifie`    tinyint(1) NOT NULL DEFAULT 0,
    `motif`       varchar(255) DEFAULT NULL,
    `created_at`  timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_att` (`student_id`,`date_abs`),
    KEY `school_id` (`school_id`),
    KEY `class_id` (`class_id`),
    CONSTRAINT `att_ibfk_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools` (`id`)  ON DELETE CASCADE,
    CONSTRAINT `att_ibfk_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 22. homework : devoirs ----------------------------------------
CREATE TABLE `homework` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `class_id`    bigint(20) UNSIGNED NOT NULL,
    `subject_id`  bigint(20) UNSIGNED NOT NULL,
    `teacher_id`  bigint(20) UNSIGNED NOT NULL,
    `titre`       varchar(200) NOT NULL,
    `description` text DEFAULT NULL,
    `date_limite` date NOT NULL,
    `created_at`  timestamp NOT NULL DEFAULT current_timestamp(),
    `deleted_at`  timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `class_id` (`class_id`),
    CONSTRAINT `hw_ibfk_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `hw_ibfk_class`   FOREIGN KEY (`class_id`)   REFERENCES `school_classes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `hw_ibfk_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `hw_ibfk_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 23. fee_structure : grille tarifaire --------------------------
--     niveau_id NULL = tarif par défaut de l'école
CREATE TABLE `fee_structure` (
    `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`      bigint(20) UNSIGNED NOT NULL,
    `niveau_id`      bigint(20) UNSIGNED DEFAULT NULL,
    `annee_scolaire` varchar(9) NOT NULL,
    `libelle`        varchar(150) NOT NULL DEFAULT 'Frais de scolarité annuels',
    `montant`        decimal(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fee` (`school_id`,`niveau_id`,`annee_scolaire`),
    CONSTRAINT `fee_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 24. suppliers + expenses : charges de l'école -----------------
CREATE TABLE `suppliers` (
    `id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` bigint(20) UNSIGNED NOT NULL,
    `nom`       varchar(150) NOT NULL,
    `categorie` varchar(80)  DEFAULT NULL,
    `telephone` varchar(30)  DEFAULT NULL,
    `email`     varchar(150) DEFAULT NULL,
    `deleted_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `sup_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `expenses` (
    `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`    bigint(20) UNSIGNED NOT NULL,
    `supplier_id`  bigint(20) UNSIGNED DEFAULT NULL,
    `categorie`    enum('SALAIRES','FOURNITURES','MAINTENANCE','ELECTRICITE_EAU','TRANSPORT','AUTRE') NOT NULL DEFAULT 'AUTRE',
    `libelle`      varchar(200) NOT NULL,
    `montant`      decimal(10,2) NOT NULL,
    `date_depense` date NOT NULL,
    `created_by`   bigint(20) UNSIGNED DEFAULT NULL,
    `deleted_at`   timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `date_depense` (`date_depense`),
    CONSTRAINT `exp_ibfk_school`   FOREIGN KEY (`school_id`)   REFERENCES `schools` (`id`)   ON DELETE CASCADE,
    CONSTRAINT `exp_ibfk_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 25. messages : messagerie interne -----------------------------
CREATE TABLE `messages` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `sender_id`   bigint(20) UNSIGNED NOT NULL,
    `receiver_id` bigint(20) UNSIGNED NOT NULL,
    `subject`     varchar(200) DEFAULT NULL,
    `body`        text NOT NULL,
    `is_read`     tinyint(1) NOT NULL DEFAULT 0,
    `created_at`  timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `sender_id` (`sender_id`),
    KEY `receiver_id` (`receiver_id`),
    CONSTRAINT `msg_ibfk_sender`   FOREIGN KEY (`sender_id`)   REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `msg_ibfk_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 26. pre_registrations : demandes d'inscription d'un enfant -----
CREATE TABLE `pre_registrations` (
    `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`      bigint(20) UNSIGNED NOT NULL,
    `parent_id`      bigint(20) UNSIGNED NOT NULL,
    `nom`            varchar(100) NOT NULL,
    `prenom`         varchar(100) NOT NULL,
    `date_naissance` date DEFAULT NULL,
    `sexe`           enum('M','F') DEFAULT NULL,
    `niveau_id`      bigint(20) UNSIGNED DEFAULT NULL,
    `statut`         enum('EN_ATTENTE','ACCEPTEE','REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
    `created_at`     timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `parent_id` (`parent_id`),
    CONSTRAINT `pre_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `pre_ibfk_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Bulletins : mention, absences, traçabilité --------------------
ALTER TABLE `bulletins`
    ADD COLUMN `mention`      varchar(30) DEFAULT NULL,
    ADD COLUMN `nb_absences`  int(11) NOT NULL DEFAULT 0,
    ADD COLUMN `generated_at` timestamp NULL DEFAULT NULL,
    ADD COLUMN `generated_by` bigint(20) UNSIGNED DEFAULT NULL;

-- Utilisateurs : dernière connexion -----------------------------
ALTER TABLE `users` ADD COLUMN `last_login` timestamp NULL DEFAULT NULL;

-- =============================================================
-- DONNÉES DE DÉMONSTRATION
-- =============================================================
INSERT INTO `teacher_assignments` (`school_id`,`teacher_id`,`class_id`,`subject_id`) VALUES
(1, 1, 1, 1), (1, 1, 2, 1), (1, 1, 1, 2), (2, 2, 3, 6), (2, 2, 3, 5);

INSERT INTO `evaluations` (`id`,`school_id`,`titre`,`class_id`,`subject_id`,`teacher_id`,`type`,`trimestre`,`date_eval`,`bareme`,`coefficient`) VALUES
(3, 1, 'Dictée',            1, 2, 1, 'CONTINU', 'T1', '2026-10-22', 20.00, 1.0),
(4, 1, 'Examen Maths T1',   1, 1, 1, 'EXAMEN',  'T1', '2026-11-30', 20.00, 2.0);

INSERT INTO `grades` (`evaluation_id`,`student_id`,`note`,`commentaire`) VALUES
(3, 1, 17.00, 'Très bien'),   (3, 2, 9.50,  'Orthographe à revoir'),
(4, 1, 14.00, NULL),          (4, 2, 16.50, 'Excellent');

INSERT INTO `fee_structure` (`school_id`,`niveau_id`,`annee_scolaire`,`libelle`,`montant`) VALUES
(1, NULL, '2026-2027', 'Frais de scolarité (tarif par défaut)', 800.00),
(1, 1,    '2026-2027', 'Scolarité CP',  800.00),
(1, 2,    '2026-2027', 'Scolarité CE1', 850.00),
(2, NULL, '2026-2027', 'Frais de scolarité (tarif par défaut)', 780.00);

INSERT INTO `suppliers` (`school_id`,`nom`,`categorie`,`telephone`,`email`) VALUES
(1, 'Librairie El Ilm',  'Fournitures', '+216 71 222 333', 'contact@elilm.tn'),
(1, 'STEG',              'Électricité', '+216 71 444 555', NULL),
(1, 'Clean Pro Services','Maintenance', '+216 71 666 777', NULL);

INSERT INTO `expenses` (`school_id`,`supplier_id`,`categorie`,`libelle`,`montant`,`date_depense`,`created_by`) VALUES
(1, NULL, 'SALAIRES',        'Salaires enseignants — septembre', 3200.00, '2026-09-30', 5),
(1, 1,    'FOURNITURES',     'Cahiers et fournitures rentrée',    650.00, '2026-09-05', 5),
(1, 2,    'ELECTRICITE_EAU', 'Facture électricité T3',            380.00, '2026-10-12', 5),
(1, NULL, 'SALAIRES',        'Salaires enseignants — octobre',   3200.00, '2026-10-31', 5),
(1, 3,    'MAINTENANCE',     'Nettoyage et entretien',           420.00, '2026-11-08', 5);

INSERT INTO `payments` (`school_id`,`student_id`,`comptable_id`,`annee_scolaire`,`recu_numero`,`montant`,`date_paiement`,`mode_paiement`,`statut`) VALUES
(1, 2, 1, '2026-2027', 'REC-2026-0002', 300.00, '2026-09-20 10:15:00', 'VIREMENT',     'VALIDE'),
(1, 1, 1, '2026-2027', 'REC-2026-0003', 200.00, '2026-10-18 09:40:00', 'CHEQUE',       'VALIDE'),
(1, 2, 1, '2026-2027', 'REC-2026-0004', 250.00, '2026-11-05 11:05:00', 'MOBILE_MONEY', 'VALIDE');

INSERT INTO `attendance` (`school_id`,`student_id`,`class_id`,`teacher_id`,`date_abs`,`type`,`justifie`,`motif`) VALUES
(1, 2, 1, 1, '2026-10-08', 'ABSENT', 1, 'Rendez-vous médical'),
(1, 2, 1, 1, '2026-11-03', 'RETARD', 0, NULL),
(1, 1, 1, 1, '2026-11-12', 'ABSENT', 0, NULL);

INSERT INTO `homework` (`school_id`,`class_id`,`subject_id`,`teacher_id`,`titre`,`description`,`date_limite`) VALUES
(1, 1, 1, 1, 'Exercices page 42',  'Faire les exercices 1 à 6 sur les additions.', '2026-12-10'),
(1, 1, 2, 1, 'Lecture du chapitre 3', 'Lire le chapitre et répondre aux questions.', '2026-12-15');

INSERT INTO `messages` (`school_id`,`sender_id`,`receiver_id`,`subject`,`body`,`is_read`) VALUES
(1, 3, 4, 'Suivi de Yassine', 'Bonjour, Yassine progresse bien en mathématiques.', 0),
(1, 4, 3, 'Re: Suivi de Yassine', 'Merci beaucoup pour votre retour.', 1);
