-- Database: volleyball_livescore
-- Integration for phpMyAdmin (username: root, password: "")

CREATE DATABASE IF NOT EXISTS `volleyball_livescore`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `volleyball_livescore`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `live_history`;
DROP TABLE IF EXISTS `matches`;
DROP TABLE IF EXISTS `group_teams`;
DROP TABLE IF EXISTS `phase_groups`;
DROP TABLE IF EXISTS `tournament_phases`;
DROP TABLE IF EXISTS `team_players`;
DROP TABLE IF EXISTS `team_officials`;
DROP TABLE IF EXISTS `teams`;
DROP TABLE IF EXISTS `tournaments`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tournaments
CREATE TABLE `tournaments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `province` VARCHAR(100) NOT NULL,
  `venue` VARCHAR(150) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `division` ENUM('Man','Women') NOT NULL DEFAULT 'Man',
  `category` VARCHAR(50) NOT NULL DEFAULT 'Senior',
  `status` ENUM('Aktif','Akan Datang','Selesai','Draft') NOT NULL DEFAULT 'Aktif',
  `logo_left` VARCHAR(255) DEFAULT NULL,
  `logo_banner` VARCHAR(255) DEFAULT NULL,
  `logo_right` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Teams
CREATE TABLE `teams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `country` VARCHAR(10) NOT NULL DEFAULT 'INA',
  `name` VARCHAR(150) NOT NULL,
  `division` VARCHAR(50) NOT NULL DEFAULT 'Senior',
  `category` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
  `jersey_color_1` VARCHAR(30) DEFAULT 'Red',
  `jersey_color_2` VARCHAR(30) DEFAULT 'White',
  `jersey_color_3` VARCHAR(30) DEFAULT '',
  `logo` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Team Officials
CREATE TABLE `team_officials` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `team_id` INT NOT NULL,
  `role` VARCHAR(30) NOT NULL,
  `bench` VARCHAR(20) NOT NULL DEFAULT '',
  `full_name` VARCHAR(150) NOT NULL,
  `sort_order` INT DEFAULT 0,
  CONSTRAINT `fk_officials_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Team Players
CREATE TABLE `team_players` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `team_id` INT NOT NULL,
  `is_captain` TINYINT(1) DEFAULT 0,
  `jersey_no` INT NOT NULL,
  `position` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `jersey_name` VARCHAR(60) NOT NULL DEFAULT '',
  `birth_date` DATE DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  CONSTRAINT `fk_players_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tournament Phases
CREATE TABLE `tournament_phases` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tournament_id` INT NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phase_type` ENUM('group','knockout') NOT NULL,
  `category` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
  `division` VARCHAR(50) NOT NULL DEFAULT 'Senior',
  `best_of` TINYINT NOT NULL DEFAULT 3,
  `knockout_size` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_phases_tournament` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Phase Groups
CREATE TABLE `phase_groups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `phase_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `initial_code` VARCHAR(10) NOT NULL DEFAULT 'A',
  `sort_order` INT DEFAULT 0,
  CONSTRAINT `fk_groups_phase` FOREIGN KEY (`phase_id`) REFERENCES `tournament_phases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Group Teams
CREATE TABLE `group_teams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `group_id` INT NOT NULL,
  `team_id` INT DEFAULT NULL,
  `seed_code` VARCHAR(20) NOT NULL,
  `team_name` VARCHAR(150) NOT NULL,
  `team_code` VARCHAR(20) NOT NULL DEFAULT '',
  `sort_order` INT DEFAULT 0,
  CONSTRAINT `fk_group_teams_group` FOREIGN KEY (`group_id`) REFERENCES `phase_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_teams_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Matches
CREATE TABLE `matches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tournament_id` INT NOT NULL,
  `phase_id` INT NOT NULL,
  `group_id` INT DEFAULT NULL,
  `match_no` INT NOT NULL,
  `round_name` VARCHAR(60) DEFAULT '',
  `round_order` INT DEFAULT 1,
  `bracket_slot` INT DEFAULT 1,
  `next_match_id` INT DEFAULT NULL,
  `next_match_side` ENUM('A','B') DEFAULT NULL,
  `match_datetime` DATETIME DEFAULT NULL,
  `venue` VARCHAR(150) DEFAULT '',
  `team_a_id` INT DEFAULT NULL,
  `team_a_name` VARCHAR(150) DEFAULT 'TBD',
  `team_a_code` VARCHAR(20) DEFAULT 'TBD',
  `team_a_seed` VARCHAR(20) DEFAULT '',
  `team_b_id` INT DEFAULT NULL,
  `team_b_name` VARCHAR(150) DEFAULT 'TBD',
  `team_b_code` VARCHAR(20) DEFAULT 'TBD',
  `team_b_seed` VARCHAR(20) DEFAULT '',
  `sets_won_a` TINYINT DEFAULT 0,
  `sets_won_b` TINYINT DEFAULT 0,
  `set_scores_json` TEXT DEFAULT NULL,
  `current_set` TINYINT DEFAULT 1,
  `live_score_a` INT DEFAULT 0,
  `live_score_b` INT DEFAULT 0,
  `serving` ENUM('A','B') DEFAULT 'A',
  `timeouts_a` TINYINT DEFAULT 0,
  `timeouts_b` TINYINT DEFAULT 0,
  `vc_a` TINYINT DEFAULT 0,
  `vc_b` TINYINT DEFAULT 0,
  `sub_a` TINYINT DEFAULT 0,
  `sub_b` TINYINT DEFAULT 0,
  `foul_a` TINYINT DEFAULT 0,
  `foul_b` TINYINT DEFAULT 0,
  `match_started_at` DATETIME DEFAULT NULL,
  `swapped` TINYINT(1) DEFAULT 0,
  `status` ENUM('scheduled','live','finished') DEFAULT 'scheduled',
  `winner_side` ENUM('A','B') DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_matches_tournament` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_matches_phase` FOREIGN KEY (`phase_id`) REFERENCES `tournament_phases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_matches_group` FOREIGN KEY (`group_id`) REFERENCES `phase_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. TV Board Sponsorship Logos
CREATE TABLE IF NOT EXISTS `tv_sponsors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL DEFAULT '',
  `logo` VARCHAR(255) NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Admin Login History Logs (hidden from FE, audited via phpMyAdmin)
CREATE TABLE IF NOT EXISTS `admin_login_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `device_type` VARCHAR(40) DEFAULT 'Unknown',
  `os` VARCHAR(60) DEFAULT 'Unknown',
  `browser` VARCHAR(60) DEFAULT 'Unknown',
  `screen_size` VARCHAR(30) DEFAULT '',
  `user_agent` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(64) DEFAULT '',
  `session_id` VARCHAR(128) DEFAULT '',
  `login_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `logout_at` DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Live Score History (Undo Stack)
CREATE TABLE `live_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `match_id` INT NOT NULL,
  `action_type` VARCHAR(40) NOT NULL,
  `prev_state_json` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_history_match` FOREIGN KEY (`match_id`) REFERENCES `matches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Tournaments
INSERT INTO `tournaments` (`id`, `name`, `province`, `venue`, `start_date`, `end_date`, `division`, `category`, `status`) VALUES
(1, 'KEJURPROV DKI JAKARTA 2026', 'DKI JAKARTA', 'GOR Bulungan', '2026-10-05', '2026-10-11', 'Man', 'Senior', 'Aktif'),
(2, 'PIALA KETUA UMUM JAKARTA TIMUR CUP 2026', 'DKI JAKARTA', 'GOR BRAHMASTA', '2026-11-28', '2026-11-29', 'Man', 'Youth', 'Aktif');

-- Teams (matching reference list)
INSERT INTO `teams` (`id`, `code`, `country`, `name`, `division`, `category`, `jersey_color_1`, `jersey_color_2`, `jersey_color_3`) VALUES
(1, 'INA', 'INA', 'Indonesia', 'Senior', 'Putra', 'Red', 'White', 'Green'),
(2, 'VIE', 'VIE', 'Vietnam', 'Senior', 'Putra', 'White', 'Blue', 'Red'),
(3, 'BJB', 'INA', 'BANDUNG', 'Senior', 'Putri', 'Yellow', 'Black', 'Green'),
(4, 'JPP', 'INA', 'JKT POP POLWAN', 'Senior', 'Putri', 'Black', 'Brown', 'Red'),
(5, 'JVC', 'INA', 'PBV JVC', 'Junior', 'Putri', 'Red', 'White', ''),
(6, 'TAU', 'INA', 'PBV TNI AU', 'Senior', 'Putra', 'Red', 'White', ''),
(7, 'QBC', 'INA', 'QUBIC', 'U-15', 'Putra', 'Black', 'Yellow', 'Red'),
(8, 'AGKS', 'INA', 'ANGKASA', 'U-15', 'Putra', 'Green', 'Blue', ''),
(9, 'URB', 'INA', 'URBAN', 'U-15', 'Putra', 'White', 'Green', 'Black'),
(10, 'AVBC', 'INA', 'AREST', 'U-15', 'Putra', 'Red', 'Blue', ''),
(11, 'SPO', 'INA', 'SPORTIVO', 'U-15', 'Putra', 'Yellow', 'Red', '');

-- Officials for Indonesia (team_id=1)
INSERT INTO `team_officials` (`team_id`, `role`, `bench`, `full_name`, `sort_order`) VALUES
(1, 'C', 'C', 'JIE JIANG', 1),
(1, 'AC1', 'AC1', 'EFENDI NOVIE', 2),
(1, 'AC2', 'AC2', 'RUSNI ERWIN', 3),
(1, 'M', 'M', 'HENDRO SAPUTRO', 4),
(1, 'PH', 'PH', 'DR. ADI PRATAMA', 5);

-- Players for Indonesia (team_id=1)
INSERT INTO `team_players` (`team_id`, `is_captain`, `jersey_no`, `position`, `full_name`, `jersey_name`, `birth_date`, `sort_order`) VALUES
(1, 0, 1, 'MB', 'MAULUDDANI DAFFA NAUFAL', 'DAFFA', '1998-07-16', 1),
(1, 0, 2, 'L', 'PRASOJO PRASOJO', 'PRAS', '1999-02-28', 2),
(1, 0, 3, 'OH', 'ARABI BOY ARNEZ', 'BOY', '2003-10-22', 3),
(1, 0, 4, 'MB', 'KURNIAWAN HENDRA', 'HENDRA', '2003-05-27', 4),
(1, 0, 8, 'S', 'KILANTA JASEN NATANAEL', 'JASEN', '1999-02-20', 5),
(1, 0, 9, 'OP', 'FAUZAN RAMA FAZZA', 'RAMA', '2002-09-09', 6),
(1, 0, 10, 'OH', 'PUTRATAMA FAHRI SEPTIAN', 'FAHRI', '1998-09-26', 7),
(1, 0, 11, 'MB', 'SYAHPUTRA TEDY OKA', 'TEDY', '2000-10-23', 8),
(1, 1, 12, 'OP', 'NURMULKI RIVAN', 'RIVAN', '1995-07-16', 9),
(1, 0, 13, 'MB', 'SINA KRISTOFORUS', 'KRISTO SINA', '2002-11-24', 10),
(1, 0, 16, 'S', 'PRATAMA ALFIN DANIEL', 'ALFIN', '2002-05-02', 11),
(1, 0, 19, 'L', 'ABHINAYA FAHREZA RAKHA', 'RAKHA', '2006-12-06', 12),
(1, 0, 20, 'OH', 'AGIL ANGGA ANGGARA', 'AGIL', '2000-05-15', 13),
(1, 0, 21, 'OH', 'DONI HARYONO', 'DONI', '1999-02-21', 14);

-- Sample Officials for U-15 Teams
INSERT INTO `team_officials` (`team_id`, `role`, `bench`, `full_name`, `sort_order`) VALUES
(7, 'C', 'C', 'BUDI SANTOSO', 1),
(7, 'AC1', 'AC1', 'ANDI WIJAYA', 2),
(8, 'C', 'C', 'DEDY KURNIAWAN', 1),
(8, 'AC1', 'AC1', 'RENDY PRATAMA', 2),
(9, 'C', 'C', 'FAJAR HIDAYAT', 1),
(10, 'C', 'C', 'YOGA SAPUTRA', 1),
(11, 'C', 'C', 'REZA MAHENDRA', 1);

-- Phase: Pool A on Tournament 2 (matching Screenshot 5)
INSERT INTO `tournament_phases` (`id`, `tournament_id`, `name`, `phase_type`, `category`, `division`, `best_of`, `knockout_size`) VALUES
(1, 2, 'Pool A', 'group', 'Putra', 'U-15', 3, NULL);

INSERT INTO `phase_groups` (`id`, `phase_id`, `name`, `initial_code`, `sort_order`) VALUES
(1, 1, 'Pool A', 'A', 1);

INSERT INTO `group_teams` (`group_id`, `team_id`, `seed_code`, `team_name`, `team_code`, `sort_order`) VALUES
(1, 8, 'A1', 'ANGKASA', 'AGKS', 1),
(1, 9, 'A2', 'URBAN', 'URB', 2),
(1, 7, 'A3', 'QUBIC', 'QBC', 3);

-- Matches for Pool A (exact scores from Screenshot 5)
INSERT INTO `matches` (
  `id`, `tournament_id`, `phase_id`, `group_id`, `match_no`, `round_name`, `round_order`, `bracket_slot`,
  `match_datetime`, `venue`,
  `team_a_id`, `team_a_name`, `team_a_code`, `team_a_seed`,
  `team_b_id`, `team_b_name`, `team_b_code`, `team_b_seed`,
  `sets_won_a`, `sets_won_b`, `set_scores_json`, `current_set`, `live_score_a`, `live_score_b`,
  `serving`, `status`, `winner_side`
) VALUES
(1, 2, 1, 1, 1, 'Pool A', 1, 1,
 '2026-11-28 08:00:00', 'GOR BRAHMASTA',
 7, 'QUBIC', 'QBC', 'A3',
 8, 'ANGKASA', 'AGKS', 'A1',
 0, 2, '[{"a":21,"b":25},{"a":22,"b":25}]', 2, 22, 25,
 'B', 'finished', 'B'),
(2, 2, 1, 1, 3, 'Pool A', 1, 2,
 '2026-11-28 10:00:00', 'GOR BRAHMASTA',
 7, 'QUBIC', 'QBC', 'A3',
 9, 'URBAN', 'URB', 'A2',
 1, 2, '[{"a":22,"b":25},{"a":25,"b":19},{"a":11,"b":15}]', 3, 11, 15,
 'B', 'finished', 'B'),
(3, 2, 1, 1, 5, 'Pool A', 1, 3,
 '2026-11-28 12:00:00', 'GOR BRAHMASTA',
 8, 'ANGKASA', 'AGKS', 'A1',
 9, 'URBAN', 'URB', 'A2',
 2, 1, '[{"a":26,"b":28},{"a":25,"b":23},{"a":15,"b":10}]', 3, 15, 10,
 'A', 'finished', 'A');

-- Phase: Knockout 4 Besar on Tournament 1 (Sample Live Match + Bracket)
INSERT INTO `tournament_phases` (`id`, `tournament_id`, `name`, `phase_type`, `category`, `division`, `best_of`, `knockout_size`) VALUES
(2, 1, 'Babak Gugur 4 Besar', 'knockout', 'Putra', 'Senior', 5, 4);

INSERT INTO `phase_groups` (`id`, `phase_id`, `name`, `initial_code`, `sort_order`) VALUES
(2, 2, 'Knockout 4 Besar', 'K', 1);

INSERT INTO `group_teams` (`group_id`, `team_id`, `seed_code`, `team_name`, `team_code`, `sort_order`) VALUES
(2, 1, 'K1', 'Indonesia', 'INA', 1),
(2, 2, 'K2', 'Vietnam', 'VIE', 2),
(2, 6, 'K3', 'PBV TNI AU', 'TAU', 3),
(2, 8, 'K4', 'ANGKASA', 'AGKS', 4);

-- Final first (id=6) so SF can point next_match_id=6
INSERT INTO `matches` (
  `id`, `tournament_id`, `phase_id`, `group_id`, `match_no`, `round_name`, `round_order`, `bracket_slot`,
  `next_match_id`, `next_match_side`, `match_datetime`, `venue`,
  `team_a_id`, `team_a_name`, `team_a_code`, `team_a_seed`,
  `team_b_id`, `team_b_name`, `team_b_code`, `team_b_seed`,
  `sets_won_a`, `sets_won_b`, `set_scores_json`, `current_set`, `live_score_a`, `live_score_b`,
  `serving`, `status`, `winner_side`
) VALUES
(6, 1, 2, 2, 3, 'Final', 2, 1,
 NULL, NULL, '2026-10-11 19:00:00', 'GOR Bulungan',
 NULL, 'TBD', 'TBD', 'SF1',
 NULL, 'TBD', 'TBD', 'SF2',
 0, 0, '[]', 1, 0, 0,
 'A', 'scheduled', NULL),
(4, 1, 2, 2, 1, 'Semi Final', 1, 1,
 6, 'A', '2026-10-10 15:00:00', 'GOR Bulungan',
 1, 'Indonesia', 'INA', 'K1',
 2, 'Vietnam', 'VIE', 'K2',
 2, 1, '[{"a":25,"b":22},{"a":23,"b":25},{"a":25,"b":20}]', 4, 18, 16,
 'A', 'live', NULL),
(5, 1, 2, 2, 2, 'Semi Final', 1, 2,
 6, 'B', '2026-10-10 17:30:00', 'GOR Bulungan',
 6, 'PBV TNI AU', 'TAU', 'K3',
 8, 'ANGKASA', 'AGKS', 'K4',
 0, 0, '[]', 1, 0, 0,
 'A', 'scheduled', NULL);
