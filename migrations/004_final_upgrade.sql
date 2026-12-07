-- =============================================================
-- 004 — Mise à niveau d'une base EXISTANTE vers la version finale
-- (inutile si vous importez gestion_ecole.sql : il contient déjà tout)
-- À exécuter UNE SEULE FOIS après les migrations 002 et 003.
-- =============================================================
ALTER TABLE `schools`
  ADD COLUMN `zone` varchar(80) DEFAULT NULL,
  ADD COLUMN `license_plan` enum('STANDARD','PREMIUM','ENTERPRISE') DEFAULT NULL,
  ADD COLUMN `license_start` date DEFAULT NULL,
  ADD COLUMN `license_expiry` date DEFAULT NULL,
  ADD COLUMN `student_quota` int(11) NOT NULL DEFAULT 0;

ALTER TABLE `parents`  ADD COLUMN `adresse` varchar(255) DEFAULT NULL;
ALTER TABLE `students` ADD COLUMN `lieu_naissance` varchar(100) DEFAULT NULL, ADD COLUMN `medical_info` varchar(255) DEFAULT NULL;
ALTER TABLE `pre_registrations` ADD COLUMN `lieu_naissance` varchar(100) DEFAULT NULL, ADD COLUMN `medical_info` varchar(255) DEFAULT NULL;

ALTER TABLE `fee_structure`
  ADD COLUMN `frais_inscription` decimal(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `nb_echeances` int(11) NOT NULL DEFAULT 3;

ALTER TABLE `payments`
  ADD COLUMN `type_frais` enum('SCOLARITE','INSCRIPTION','CANTINE','TRANSPORT','AUTRE') NOT NULL DEFAULT 'SCOLARITE',
  ADD COLUMN `reference` varchar(80) DEFAULT NULL,
  ADD COLUMN `note` varchar(255) DEFAULT NULL;

-- Niveaux alignés sur le formulaire d'inscription (7ème, 8ème, 9ème, lycée)
UPDATE `niveaux` SET `code` = '7', `libelle` = '7ème année (Collège)' WHERE `code` = '6';
UPDATE `niveaux` SET `code` = '8', `libelle` = '8ème année (Collège)' WHERE `code` = '5';
UPDATE `niveaux` SET `code` = '9', `libelle` = '9ème année (Collège)' WHERE `code` = '4';
UPDATE `niveaux` SET `code` = 'L1', `libelle` = '1ère année secondaire' WHERE `code` = '3';
INSERT IGNORE INTO `niveaux` (`code`, `libelle`) VALUES ('L2', '2ème année secondaire'), ('L3', 'Terminale (Baccalauréat)');

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, `email` varchar(150) NOT NULL, `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`), KEY `email` (`email`), KEY `ip_address` (`ip_address`), KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, `user_id` bigint(20) UNSIGNED NOT NULL, `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL, `used_at` datetime DEFAULT NULL, `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), UNIQUE KEY `token_hash` (`token_hash`), KEY `user_id` (`user_id`),
  CONSTRAINT `pr_ibfk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, `school_id` bigint(20) UNSIGNED NOT NULL, `nom` varchar(150) NOT NULL, `email` varchar(150) NOT NULL,
  `message` text NOT NULL, `traite` tinyint(1) NOT NULL DEFAULT 0, `ip_address` varchar(45) DEFAULT NULL, `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), KEY `school_id` (`school_id`), CONSTRAINT `cm_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `certificates` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, `school_id` bigint(20) UNSIGNED NOT NULL, `student_id` bigint(20) UNSIGNED NOT NULL, `numero` varchar(30) NOT NULL,
  `type` enum('SCOLARITE','INSCRIPTION','REUSSITE','ASSIDUITE','CONDUITE','RADIATION') NOT NULL, `annee_scolaire` varchar(9) NOT NULL, `date_emission` date NOT NULL,
  `motif` varchar(255) DEFAULT NULL, `statut` enum('VALIDE','ANNULE') NOT NULL DEFAULT 'VALIDE', `emis_par` bigint(20) UNSIGNED DEFAULT NULL, `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), UNIQUE KEY `numero` (`numero`), KEY `school_id` (`school_id`), KEY `student_id` (`student_id`),
  CONSTRAINT `cert_ibfk_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cert_ibfk_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cert_ibfk_user` FOREIGN KEY (`emis_par`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
