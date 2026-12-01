-- =============================================================
-- BASE DE DONNÉES : gestion_ecole
-- Version : 3.0 — isolation multi-écoles (admin_schools)
-- Mots de passe EN CLAIR (dev uniquement — à hasher plus tard)
-- =============================================================
-- ⚠️  ATTENTION : ce script SUPPRIME la base existante.
-- =============================================================

DROP DATABASE IF EXISTS `gestion_ecole`;
CREATE DATABASE `gestion_ecole`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
USE `gestion_ecole`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- =============================================================
-- 1. schools
-- =============================================================
CREATE TABLE `schools` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       varchar(150) NOT NULL,
    `code`       varchar(30)  NOT NULL,
    `email`      varchar(150) DEFAULT NULL,
    `phone`      varchar(30)  DEFAULT NULL,
    `address`    varchar(255) DEFAULT NULL,
    `status`     enum('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `deleted_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `schools` (`id`, `name`, `code`, `email`, `phone`, `address`, `status`) VALUES
(1, 'Établissement Habib Bourguiba', 'EHB-2026', 'contact@habib-bourguiba.tn',
    '+216 73 000 000', 'Avenue Habib Bourguiba, Tunis', 'ACTIVE'),
(2, 'École El Manar', 'ELM-2026', 'contact@el-manar.tn',
    '+216 71 111 222', 'Rue El Manar, Tunis', 'ACTIVE');

-- =============================================================
-- 2. users
--    Règle : SUPER_ADMIN => school_id NULL
--            Autres rôles => school_id NOT NULL
--    school_id = école "principale" / d'affectation
-- =============================================================
CREATE TABLE `users` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom`        varchar(100) NOT NULL,
    `prenom`     varchar(100) NOT NULL,
    `email`      varchar(150) NOT NULL,
    `password`   varchar(255) NOT NULL,
    `role`       enum('SUPER_ADMIN','ADMIN','COMPTABLE','ENSEIGNANT','PARENT','ELEVE') NOT NULL,
    `statut`     enum('EN_ATTENTE','ACTIF','REJETE') NOT NULL DEFAULT 'EN_ATTENTE',
    `telephone`  varchar(30)  DEFAULT NULL,
    `school_id`  bigint(20) UNSIGNED DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `deleted_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `email` (`email`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `users_ibfk_school` FOREIGN KEY (`school_id`)
        REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users`
    (`id`, `nom`, `prenom`, `email`, `password`, `role`, `statut`, `telephone`, `school_id`) VALUES
-- SUPER_ADMIN (pas d'école)
(1, 'Super', 'Admin', 'superadmin@gmail.com', 'super123', 'SUPER_ADMIN', 'ACTIF', '+216 71 000 000', NULL),

-- École 1 : Habib Bourguiba
(2, 'Ben Salah', 'Mohamed', 'admin@gmail.com',      'admin123',     'ADMIN',       'ACTIF', '+216 71 000 001', 1),
(3, 'Trabelsi',  'Fatma',   'prof@gmail.com',       'prof123',      'ENSEIGNANT',  'ACTIF', '+216 71 000 002', 1),
(4, 'Ben Ali',   'Ahmed',   'parent@gmail.com',     'parent123',    'PARENT',      'ACTIF', '+216 71 000 003', 1),
(5, 'Gharbi',    'Sonia',   'comptable@gmail.com',  'comptable123', 'COMPTABLE',   'ACTIF', '+216 71 000 004', 1),
(6, 'Ben Ali',   'Yassine', 'eleve@gmail.com',      'eleve123',     'ELEVE',       'ACTIF', '+216 71 000 005', 1),

-- École 2 : El Manar
(7, 'Khelifi',   'Sami',    'admin2@gmail.com',     'admin123',     'ADMIN',       'ACTIF', '+216 71 100 001', 2),
(8, 'Mansour',   'Nadia',   'prof2@gmail.com',      'prof123',      'ENSEIGNANT',  'ACTIF', '+216 71 100 002', 2),

-- Comptes en attente (pour tester la validation)
(9,  'Sassi', 'Rania', 'rania@email.com', 'parent123', 'PARENT',     'EN_ATTENTE', '+216 30 123 456', 1),
(10, 'Hamdi', 'Bilel', 'bilel@email.com', 'prof123',   'ENSEIGNANT', 'EN_ATTENTE', '+216 31 789 012', 1);

-- =============================================================
-- 2.bis admin_schools  ← NOUVEAU
--    Périmètre de gestion d'un ADMIN :
--    - is_primary = 1 → école principale de l'admin
--    - is_primary = 0 → école supplémentaire gérée
-- =============================================================
CREATE TABLE `admin_schools` (
    `admin_id`   bigint(20) UNSIGNED NOT NULL,
    `school_id`  bigint(20) UNSIGNED NOT NULL,
    `is_primary` tinyint(1) NOT NULL DEFAULT 0,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`admin_id`, `school_id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `as_ibfk_admin`  FOREIGN KEY (`admin_id`)  REFERENCES `users` (`id`)   ON DELETE CASCADE,
    CONSTRAINT `as_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admin_schools` (`admin_id`, `school_id`, `is_primary`) VALUES
(2, 1, 1),   -- Mohamed Ben Salah → école principale : 1
(2, 2, 0),   -- Mohamed Ben Salah → gère aussi l'école 2
(7, 2, 1);   -- Sami Khelifi → école principale : 2

-- =============================================================
-- 3. academic_years
-- =============================================================
CREATE TABLE `academic_years` (
    `annee_scolaire` varchar(9) NOT NULL,
    `date_debut`     date NOT NULL,
    `date_fin`       date NOT NULL,
    `is_current`     tinyint(1) DEFAULT 0,
    PRIMARY KEY (`annee_scolaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `academic_years` VALUES
('2026-2027', '2026-09-01', '2027-06-30', 1);

-- =============================================================
-- 4. niveaux
-- =============================================================
CREATE TABLE `niveaux` (
    `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `code`    varchar(20)  NOT NULL,
    `libelle` varchar(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `niveaux` VALUES
(1, 'CP',  'Cours Préparatoire'),
(2, 'CE1', 'Cours Élémentaire 1'),
(3, 'CE2', 'Cours Élémentaire 2'),
(4, 'CM1', 'Cours Moyen 1'),
(5, 'CM2', 'Cours Moyen 2'),
(6, '6',   'Sixième'),
(7, '5',   'Cinquième'),
(8, '4',   'Quatrième'),
(9, '3',   'Troisième');

-- =============================================================
-- 5. school_classes
-- =============================================================
CREATE TABLE `school_classes` (
    `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`       bigint(20) UNSIGNED NOT NULL,
    `nom`             varchar(50) NOT NULL,
    `niveau_id`       bigint(20) UNSIGNED DEFAULT NULL,
    `annee_scolaire`  varchar(9)  NOT NULL,
    `capacite`        int(11) DEFAULT 30,
    `effectif_actuel` int(11) DEFAULT 0,
    `deleted_at`      timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `niveau_id` (`niveau_id`),
    KEY `annee_scolaire` (`annee_scolaire`),
    CONSTRAINT `sc_ibfk_school` FOREIGN KEY (`school_id`)       REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `sc_ibfk_niveau` FOREIGN KEY (`niveau_id`)       REFERENCES `niveaux` (`id`)        ON DELETE SET NULL,
    CONSTRAINT `sc_ibfk_annee`  FOREIGN KEY (`annee_scolaire`)  REFERENCES `academic_years` (`annee_scolaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `school_classes` (`id`, `school_id`, `nom`, `niveau_id`, `annee_scolaire`, `capacite`) VALUES
(1, 1, 'CP-A',  1, '2026-2027', 30),
(2, 1, 'CE1-A', 2, '2026-2027', 25),
(3, 2, 'CP-A',  1, '2026-2027', 28);

-- =============================================================
-- 6. subjects
-- =============================================================
CREATE TABLE `subjects` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `nom`         varchar(100) NOT NULL,
    `coefficient` int(11) DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `sub_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `subjects` (`id`, `school_id`, `nom`, `coefficient`) VALUES
(1, 1, 'Mathématiques', 3),
(2, 1, 'Français', 3),
(3, 1, 'Arabe', 2),
(4, 1, 'Anglais', 2),
(5, 2, 'Mathématiques', 3),
(6, 2, 'Français', 3);

-- =============================================================
-- 7. rooms
-- =============================================================
CREATE TABLE `rooms` (
    `id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` bigint(20) UNSIGNED NOT NULL,
    `nom`       varchar(50) NOT NULL,
    `capacite`  int(11) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `room_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `rooms` (`id`, `school_id`, `nom`, `capacite`) VALUES
(1, 1, 'Salle 101', 30),
(2, 1, 'Salle 102', 25),
(3, 2, 'Salle A1', 28);

-- =============================================================
-- 8. teachers
-- =============================================================
CREATE TABLE `teachers` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`  bigint(20) UNSIGNED NOT NULL,
    `user_id`    bigint(20) UNSIGNED NOT NULL,
    `specialite` varchar(100) DEFAULT NULL,
    `matricule`  varchar(50)  DEFAULT NULL,
    `deleted_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`),
    UNIQUE KEY `matricule` (`matricule`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `tea_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `tea_ibfk_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `teachers` (`id`, `school_id`, `user_id`, `specialite`, `matricule`) VALUES
(1, 1, 3,  'Mathématiques', 'ENS-0001'),
(2, 2, 8,  'Français',       'ENS-0002'),
(3, 1, 10, 'Sciences',       'ENS-0003');

-- =============================================================
-- 9. parents
-- =============================================================
CREATE TABLE `parents` (
    `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`    bigint(20) UNSIGNED NOT NULL,
    `user_id`      bigint(20) UNSIGNED NOT NULL,
    `telephone`    varchar(20) DEFAULT NULL,
    `lien_parente` enum('PERE','MERE','TUTEUR') DEFAULT 'TUTEUR',
    `deleted_at`   timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `par_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `par_ibfk_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `parents` (`id`, `school_id`, `user_id`, `telephone`, `lien_parente`) VALUES
(1, 1, 4, '+216 71 000 003', 'PERE'),
(2, 1, 9, '+216 30 123 456', 'MERE');

-- =============================================================
-- 10. comptables
-- =============================================================
CREATE TABLE `comptables` (
    `id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` bigint(20) UNSIGNED NOT NULL,
    `user_id`   bigint(20) UNSIGNED NOT NULL,
    `matricule` varchar(50) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`),
    UNIQUE KEY `matricule` (`matricule`),
    KEY `school_id` (`school_id`),
    CONSTRAINT `com_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `com_ibfk_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `comptables` (`id`, `school_id`, `user_id`, `matricule`) VALUES
(1, 1, 5, 'COMP-0001');

-- =============================================================
-- 11. students
-- =============================================================
CREATE TABLE `students` (
    `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`      bigint(20) UNSIGNED NOT NULL,
    `user_id`        bigint(20) UNSIGNED DEFAULT NULL,
    `matricule`      varchar(50) DEFAULT NULL,
    `nom`            varchar(100) NOT NULL,
    `prenom`         varchar(100) NOT NULL,
    `date_naissance` date DEFAULT NULL,
    `sexe`           enum('M','F') DEFAULT NULL,
    `class_id`       bigint(20) UNSIGNED DEFAULT NULL,
    `parent_id`      bigint(20) UNSIGNED DEFAULT NULL,
    `statut`         enum('ACTIF','ABANDON','TRANSFERE') NOT NULL DEFAULT 'ACTIF',
    `deleted_at`     timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`),
    UNIQUE KEY `matricule` (`matricule`),
    KEY `school_id` (`school_id`),
    KEY `class_id` (`class_id`),
    KEY `parent_id` (`parent_id`),
    CONSTRAINT `stu_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `stu_ibfk_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)   ON DELETE SET NULL,
    CONSTRAINT `stu_ibfk_class`  FOREIGN KEY (`class_id`)  REFERENCES `school_classes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `stu_ibfk_parent` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `students` (`id`, `school_id`, `user_id`, `matricule`, `nom`, `prenom`, `date_naissance`, `sexe`, `class_id`, `parent_id`, `statut`) VALUES
(1, 1, 6,    'ELV-0001', 'Ben Ali', 'Yassine', '2015-05-12', 'M', 1, 1, 'ACTIF'),
(2, 1, NULL, 'ELV-0002', 'Ben Ali', 'Sara',    '2016-08-20', 'F', 1, 1, 'ACTIF'),
(3, 2, NULL, 'ELV-0003', 'Khelifi', 'Omar',    '2016-03-10', 'M', 3, NULL, 'ACTIF');

-- =============================================================
-- 12. evaluations
-- =============================================================
CREATE TABLE `evaluations` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `titre`       varchar(150) NOT NULL,
    `class_id`    bigint(20) UNSIGNED NOT NULL,
    `subject_id`  bigint(20) UNSIGNED NOT NULL,
    `teacher_id`  bigint(20) UNSIGNED DEFAULT NULL,
    `type`        enum('CONTINU','EXAMEN') DEFAULT 'CONTINU',
    `trimestre`   enum('T1','T2','T3') DEFAULT 'T1',
    `date_eval`   date NOT NULL,
    `bareme`      decimal(5,2) DEFAULT 20.00,
    `coefficient` decimal(3,1) DEFAULT 1.0,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `class_id` (`class_id`),
    KEY `subject_id` (`subject_id`),
    KEY `teacher_id` (`teacher_id`),
    CONSTRAINT `eva_ibfk_school`  FOREIGN KEY (`school_id`)  REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `eva_ibfk_class`   FOREIGN KEY (`class_id`)   REFERENCES `school_classes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `eva_ibfk_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `eva_ibfk_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `evaluations` (`id`, `school_id`, `titre`, `class_id`, `subject_id`, `teacher_id`, `type`, `trimestre`, `date_eval`, `bareme`, `coefficient`) VALUES
(1, 1, 'Contrôle Continu N°1', 1, 1, 1, 'CONTINU', 'T1', '2026-10-15', 20.00, 1.0),
(2, 2, 'Examen de Français',   3, 6, 2, 'EXAMEN',  'T1', '2026-10-20', 20.00, 2.0);

-- =============================================================
-- 13. grades (school_id hérité de l'évaluation → pas nécessaire)
-- =============================================================
CREATE TABLE `grades` (
    `id`            bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `evaluation_id` bigint(20) UNSIGNED NOT NULL,
    `student_id`    bigint(20) UNSIGNED NOT NULL,
    `note`          decimal(4,2) DEFAULT NULL,
    `commentaire`   text DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_eval_student` (`evaluation_id`,`student_id`),
    KEY `student_id` (`student_id`),
    CONSTRAINT `gra_ibfk_eval`    FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `gra_ibfk_student` FOREIGN KEY (`student_id`)    REFERENCES `students` (`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `grades` (`id`, `evaluation_id`, `student_id`, `note`, `commentaire`) VALUES
(1, 1, 1, 15.50, 'Bon travail'),
(2, 1, 2, 12.00, 'Peut mieux faire');

-- =============================================================
-- 14. payments
-- =============================================================
CREATE TABLE `payments` (
    `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`      bigint(20) UNSIGNED NOT NULL,
    `student_id`     bigint(20) UNSIGNED NOT NULL,
    `comptable_id`   bigint(20) UNSIGNED DEFAULT NULL,
    `annee_scolaire` varchar(9) NOT NULL,
    `recu_numero`    varchar(60) NOT NULL,
    `montant`        decimal(10,2) NOT NULL,
    `date_paiement`  datetime DEFAULT current_timestamp(),
    `mode_paiement`  enum('ESPECES','VIREMENT','MOBILE_MONEY','CHEQUE') NOT NULL,
    `statut`         enum('VALIDE','ANNULE') NOT NULL DEFAULT 'VALIDE',
    `recu_url`       varchar(500) DEFAULT NULL,
    `deleted_at`     timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `recu_numero` (`recu_numero`),
    KEY `school_id` (`school_id`),
    KEY `student_id` (`student_id`),
    KEY `annee_scolaire` (`annee_scolaire`),
    CONSTRAINT `pay_ibfk_school` FOREIGN KEY (`school_id`)      REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `pay_ibfk_stu`    FOREIGN KEY (`student_id`)     REFERENCES `students` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `pay_ibfk_comp`   FOREIGN KEY (`comptable_id`)   REFERENCES `comptables` (`id`)     ON DELETE SET NULL,
    CONSTRAINT `pay_ibfk_annee`  FOREIGN KEY (`annee_scolaire`) REFERENCES `academic_years` (`annee_scolaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `payments` (`id`, `school_id`, `student_id`, `comptable_id`, `annee_scolaire`, `recu_numero`, `montant`, `mode_paiement`, `statut`) VALUES
(1, 1, 1, 1, '2026-2027', 'REC-2026-0001', 500.00, 'ESPECES', 'VALIDE');

-- =============================================================
-- 15. timetable
-- =============================================================
CREATE TABLE `timetable` (
    `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`      bigint(20) UNSIGNED NOT NULL,
    `annee_scolaire` varchar(9) NOT NULL,
    `class_id`       bigint(20) UNSIGNED NOT NULL,
    `teacher_id`     bigint(20) UNSIGNED NOT NULL,
    `subject_id`     bigint(20) UNSIGNED NOT NULL,
    `room_id`        bigint(20) UNSIGNED NOT NULL,
    `jour`           enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
    `heure_debut`    time NOT NULL,
    `heure_fin`      time NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_teacher` (`annee_scolaire`,`teacher_id`,`jour`,`heure_debut`),
    UNIQUE KEY `uq_room`    (`annee_scolaire`,`room_id`,`jour`,`heure_debut`),
    UNIQUE KEY `uq_class`   (`annee_scolaire`,`class_id`,`jour`,`heure_debut`),
    KEY `school_id` (`school_id`),
    KEY `class_id` (`class_id`),
    KEY `teacher_id` (`teacher_id`),
    KEY `subject_id` (`subject_id`),
    KEY `room_id` (`room_id`),
    CONSTRAINT `tim_ibfk_school`  FOREIGN KEY (`school_id`)      REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `tim_ibfk_annee`   FOREIGN KEY (`annee_scolaire`) REFERENCES `academic_years` (`annee_scolaire`),
    CONSTRAINT `tim_ibfk_class`   FOREIGN KEY (`class_id`)       REFERENCES `school_classes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `tim_ibfk_teacher` FOREIGN KEY (`teacher_id`)     REFERENCES `teachers` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `tim_ibfk_subject` FOREIGN KEY (`subject_id`)     REFERENCES `subjects` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `tim_ibfk_room`    FOREIGN KEY (`room_id`)        REFERENCES `rooms` (`id`)          ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =============================================================
-- 16. bulletins
-- =============================================================
CREATE TABLE `bulletins` (
    `id`               bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`        bigint(20) UNSIGNED NOT NULL,
    `eleve_id`         bigint(20) UNSIGNED NOT NULL,
    `classe_id`        bigint(20) UNSIGNED NOT NULL,
    `trimestre`        enum('T1','T2','T3') NOT NULL,
    `annee_scolaire`   varchar(9) NOT NULL,
    `moyenne_generale` decimal(5,2) DEFAULT NULL,
    `rang`             int(11) DEFAULT NULL,
    `appreciation`     text DEFAULT NULL,
    `pdf_url`          varchar(500) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bulletin` (`eleve_id`,`trimestre`,`annee_scolaire`),
    KEY `school_id` (`school_id`),
    KEY `classe_id` (`classe_id`),
    KEY `annee_scolaire` (`annee_scolaire`),
    CONSTRAINT `bul_ibfk_school` FOREIGN KEY (`school_id`)      REFERENCES `schools` (`id`)        ON DELETE CASCADE,
    CONSTRAINT `bul_ibfk_eleve`  FOREIGN KEY (`eleve_id`)       REFERENCES `students` (`id`)       ON DELETE CASCADE,
    CONSTRAINT `bul_ibfk_classe` FOREIGN KEY (`classe_id`)      REFERENCES `school_classes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `bul_ibfk_annee`  FOREIGN KEY (`annee_scolaire`) REFERENCES `academic_years` (`annee_scolaire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =============================================================
-- 17. announcements
-- =============================================================
CREATE TABLE `announcements` (
    `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`  bigint(20) UNSIGNED NOT NULL,
    `title`      varchar(255) NOT NULL,
    `content`    text NOT NULL,
    `type`       enum('INFORMATION','URGENT','EVENEMENT') DEFAULT 'INFORMATION',
    `audience`   enum('TOUS','PARENTS','ENSEIGNANTS','ELEVES') DEFAULT 'TOUS',
    `created_by` bigint(20) UNSIGNED NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `deleted_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `created_by` (`created_by`),
    CONSTRAINT `ann_ibfk_school` FOREIGN KEY (`school_id`)  REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `ann_ibfk_user`   FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `announcements` (`id`, `school_id`, `title`, `content`, `type`, `audience`, `created_by`) VALUES
(1, 1, 'Rentrée scolaire', 'La rentrée aura lieu le 1er Septembre 2026.', 'INFORMATION', 'TOUS', 2),
(2, 2, 'Réunion parents',  'Réunion le 20 octobre à 17h.',             'EVENEMENT',   'PARENTS', 7);

-- =============================================================
-- 18. reclamations
-- =============================================================
CREATE TABLE `reclamations` (
    `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id`   bigint(20) UNSIGNED NOT NULL,
    `user_id`     bigint(20) UNSIGNED NOT NULL,
    `sujet`       varchar(255) NOT NULL,
    `description` text NOT NULL,
    `statut`      enum('OUVERTE','EN_COURS','RESOLUE','FERMEE') DEFAULT 'OUVERTE',
    `created_at`  timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `school_id` (`school_id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `rec_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `rec_ibfk_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `reclamations` (`id`, `school_id`, `user_id`, `sujet`, `description`, `statut`) VALUES
(1, 1, 4, 'Problème de facturation',
    'Je conteste le montant de la facture du mois d''octobre.', 'OUVERTE');

COMMIT;