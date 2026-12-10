-- ============================================================================
-- HUMANITARIAN360 - Database schema (MySQL 8+ / MariaDB 10.5+)
-- Creates the database, all tables, primary/foreign keys and indexes.
-- ============================================================================
CREATE DATABASE IF NOT EXISTS `humanitarian360` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `humanitarian360`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `email_log`, `notifications`, `events`, `emergency_updates`, `emergency_team`,
  `emergency_requests`, `emergencies`, `stock_movements`, `stock_levels`, `inventory_items`, `warehouses`,
  `attendance`, `volunteer_assignments`, `volunteers`, `donations`, `campaigns`, `donation_categories`,
  `donors`, `assistance`, `project_updates`, `projects`, `assessments`, `beneficiaries`, `households`,
  `role_permissions`, `settings`, `audit_logs`, `login_history`, `password_resets`, `users`, `regions`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- reference
CREATE TABLE `regions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `province` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regions_name` (`name`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- users & security
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','manager','staff','volunteer','donor') NOT NULL DEFAULT 'staff',
  `phone` VARCHAR(30) NULL,
  `avatar` VARCHAR(255) NULL,
  `status` ENUM('active','inactive','pending') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`,`status`)
) ENGINE=InnoDB;

CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pr_token` (`token_hash`),
  KEY `idx_pr_user` (`user_id`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `login_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `email` VARCHAR(190) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `reason` VARCHAR(80) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lh_email_time` (`email`,`created_at`),
  KEY `idx_lh_ip_time` (`ip_address`,`created_at`),
  KEY `idx_lh_user` (`user_id`),
  CONSTRAINT `fk_lh_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(40) NOT NULL,
  `entity` VARCHAR(60) NULL,
  `entity_id` INT UNSIGNED NULL,
  `summary` VARCHAR(255) NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_time` (`created_at`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_entity` (`entity`,`entity_id`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `settings` (
  `skey` VARCHAR(80) NOT NULL,
  `svalue` TEXT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB;

CREATE TABLE `role_permissions` (
  `role` ENUM('admin','manager','staff','volunteer','donor') NOT NULL,
  `module` VARCHAR(40) NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`role`,`module`)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- beneficiaries
CREATE TABLE `households` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `head_name` VARCHAR(120) NOT NULL,
  `address` VARCHAR(255) NULL,
  `region_id` INT UNSIGNED NULL,
  `members_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `monthly_income` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `housing_type` ENUM('owned','rented','temporary_shelter','damaged','homeless') NOT NULL DEFAULT 'owned',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_households_code` (`code`),
  KEY `idx_households_region` (`region_id`),
  CONSTRAINT `fk_households_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `beneficiaries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `household_id` INT UNSIGNED NULL,
  `relation_to_head` VARCHAR(40) NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `gender` ENUM('male','female','other') NOT NULL,
  `date_of_birth` DATE NULL,
  `national_id` VARCHAR(30) NULL,
  `phone` VARCHAR(30) NULL,
  `email` VARCHAR(190) NULL,
  `address` VARCHAR(255) NULL,
  `region_id` INT UNSIGNED NULL,
  `marital_status` ENUM('single','married','widowed','divorced','separated') NOT NULL DEFAULT 'single',
  `occupation` VARCHAR(100) NULL,
  `vulnerability` ENUM('none','elderly','disabled','child_headed','widow','displaced','chronic_illness','other') NOT NULL DEFAULT 'none',
  `status` ENUM('active','inactive','graduated') NOT NULL DEFAULT 'active',
  `registered_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_beneficiaries_code` (`code`),
  KEY `idx_ben_name` (`full_name`),
  KEY `idx_ben_region` (`region_id`),
  KEY `idx_ben_household` (`household_id`),
  KEY `idx_ben_status` (`status`),
  KEY `idx_ben_vuln` (`vulnerability`),
  CONSTRAINT `fk_ben_household` FOREIGN KEY (`household_id`) REFERENCES `households`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ben_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ben_user` FOREIGN KEY (`registered_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `assessments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `beneficiary_id` INT UNSIGNED NOT NULL,
  `assessed_by` INT UNSIGNED NULL,
  `assessed_on` DATE NOT NULL,
  `score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `eligibility` ENUM('eligible','ineligible','pending') NOT NULL DEFAULT 'pending',
  `needs` VARCHAR(255) NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assess_ben` (`beneficiary_id`),
  CONSTRAINT `fk_assess_ben` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assess_user` FOREIGN KEY (`assessed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- projects
CREATE TABLE `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `objectives` TEXT NULL,
  `region_id` INT UNSIGNED NULL,
  `budget` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `spent` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `start_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `status` ENUM('planning','active','on_hold','completed','cancelled') NOT NULL DEFAULT 'planning',
  `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `manager_id` INT UNSIGNED NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_code` (`code`),
  KEY `idx_projects_status` (`status`),
  KEY `idx_projects_region` (`region_id`),
  KEY `idx_projects_manager` (`manager_id`),
  KEY `idx_projects_start` (`start_date`),
  CONSTRAINT `fk_projects_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_manager` FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `project_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `progress` TINYINT UNSIGNED NOT NULL,
  `note` VARCHAR(500) NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pu_project` (`project_id`,`created_at`),
  CONSTRAINT `fk_pu_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pu_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- emergencies (declared before assistance)
CREATE TABLE `emergencies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `emergency_type` ENUM('flood','landslide','drought','cyclone','fire','epidemic','conflict','other') NOT NULL DEFAULT 'other',
  `description` TEXT NULL,
  `region_id` INT UNSIGNED NULL,
  `affected_area` VARCHAR(255) NULL,
  `affected_people` INT UNSIGNED NOT NULL DEFAULT 0,
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` ENUM('reported','responding','stabilized','resolved','closed') NOT NULL DEFAULT 'reported',
  `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `reported_on` DATE NOT NULL,
  `lead_id` INT UNSIGNED NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_emerg_code` (`code`),
  KEY `idx_emerg_status` (`status`),
  KEY `idx_emerg_priority` (`priority`),
  KEY `idx_emerg_region` (`region_id`),
  CONSTRAINT `fk_emerg_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emerg_lead` FOREIGN KEY (`lead_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emerg_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `assistance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `beneficiary_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NULL,
  `emergency_id` INT UNSIGNED NULL,
  `assistance_type` ENUM('food','cash','shelter','medical','education','water','livelihood','other') NOT NULL,
  `description` VARCHAR(255) NULL,
  `value` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `given_on` DATE NOT NULL,
  `given_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assist_ben` (`beneficiary_id`,`given_on`),
  KEY `idx_assist_project` (`project_id`),
  KEY `idx_assist_emerg` (`emergency_id`),
  CONSTRAINT `fk_assist_ben` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assist_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_assist_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_assist_user` FOREIGN KEY (`given_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- donations & campaigns
CREATE TABLE `donors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `donor_type` ENUM('individual','organization','corporate') NOT NULL DEFAULT 'individual',
  `email` VARCHAR(190) NULL,
  `phone` VARCHAR(30) NULL,
  `address` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_donors_user` (`user_id`),
  KEY `idx_donors_name` (`name`),
  CONSTRAINT `fk_donors_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `donation_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `category_type` ENUM('cash','in_kind') NOT NULL DEFAULT 'cash',
  `description` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dcat_name` (`name`)
) ENGINE=InnoDB;

CREATE TABLE `campaigns` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `objective` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `target_amount` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `start_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `status` ENUM('draft','active','paused','completed','cancelled') NOT NULL DEFAULT 'draft',
  `project_id` INT UNSIGNED NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_campaigns_status` (`status`),
  KEY `idx_campaigns_project` (`project_id`),
  CONSTRAINT `fk_campaigns_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_campaigns_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `donations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_no` VARCHAR(30) NOT NULL,
  `donor_id` INT UNSIGNED NOT NULL,
  `campaign_id` INT UNSIGNED NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `donation_type` ENUM('cash','in_kind') NOT NULL DEFAULT 'cash',
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `item_description` VARCHAR(255) NULL,
  `payment_method` ENUM('cash','bank_transfer','cheque','card_offline','other') NOT NULL DEFAULT 'bank_transfer',
  `donated_on` DATE NOT NULL,
  `status` ENUM('pending','received','cancelled') NOT NULL DEFAULT 'received',
  `notes` VARCHAR(500) NULL,
  `recorded_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_donations_receipt` (`receipt_no`),
  KEY `idx_don_donor` (`donor_id`),
  KEY `idx_don_campaign` (`campaign_id`),
  KEY `idx_don_category` (`category_id`),
  KEY `idx_don_date` (`donated_on`),
  KEY `idx_don_status` (`status`),
  CONSTRAINT `fk_don_donor` FOREIGN KEY (`donor_id`) REFERENCES `donors`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_don_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_don_category` FOREIGN KEY (`category_id`) REFERENCES `donation_categories`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_don_user` FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- volunteers
CREATE TABLE `volunteers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `code` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NULL,
  `phone` VARCHAR(30) NULL,
  `region_id` INT UNSIGNED NULL,
  `skills` VARCHAR(255) NULL,
  `experience` TEXT NULL,
  `availability` ENUM('weekdays','weekends','evenings','full_time','flexible') NOT NULL DEFAULT 'flexible',
  `status` ENUM('active','inactive','on_leave') NOT NULL DEFAULT 'active',
  `joined_on` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vol_code` (`code`),
  UNIQUE KEY `uq_vol_user` (`user_id`),
  KEY `idx_vol_status` (`status`),
  KEY `idx_vol_name` (`full_name`),
  CONSTRAINT `fk_vol_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vol_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `volunteer_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `volunteer_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NULL,
  `emergency_id` INT UNSIGNED NULL,
  `role_title` VARCHAR(100) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `status` ENUM('assigned','active','completed','withdrawn') NOT NULL DEFAULT 'assigned',
  `assigned_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_va_vol` (`volunteer_id`),
  KEY `idx_va_project` (`project_id`),
  KEY `idx_va_emerg` (`emergency_id`),
  CONSTRAINT `fk_va_vol` FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_va_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_va_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_va_user` FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `volunteer_id` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NULL,
  `work_date` DATE NOT NULL,
  `hours` DECIMAL(4,1) NOT NULL DEFAULT 0,
  `status` ENUM('present','late','absent') NOT NULL DEFAULT 'present',
  `notes` VARCHAR(255) NULL,
  `recorded_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_att_vol_date` (`volunteer_id`,`work_date`),
  KEY `idx_att_project` (`project_id`),
  KEY `idx_att_date` (`work_date`),
  CONSTRAINT `fk_att_vol` FOREIGN KEY (`volunteer_id`) REFERENCES `volunteers`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_att_user` FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- inventory
CREATE TABLE `warehouses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `location` VARCHAR(255) NULL,
  `region_id` INT UNSIGNED NULL,
  `manager_name` VARCHAR(120) NULL,
  `capacity_units` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wh_name` (`name`),
  CONSTRAINT `fk_wh_region` FOREIGN KEY (`region_id`) REFERENCES `regions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `inventory_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(30) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `category` ENUM('food','medical','shelter','water_sanitation','clothing','education','equipment','other') NOT NULL DEFAULT 'other',
  `unit` VARCHAR(20) NOT NULL DEFAULT 'pcs',
  `reorder_level` INT UNSIGNED NOT NULL DEFAULT 0,
  `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `description` VARCHAR(255) NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_items_sku` (`sku`),
  KEY `idx_items_name` (`name`),
  KEY `idx_items_category` (`category`)
) ENGINE=InnoDB;

CREATE TABLE `stock_levels` (
  `item_id` INT UNSIGNED NOT NULL,
  `warehouse_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`item_id`,`warehouse_id`),
  KEY `idx_sl_wh` (`warehouse_id`),
  CONSTRAINT `fk_sl_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sl_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `stock_movements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` INT UNSIGNED NOT NULL,
  `warehouse_id` INT UNSIGNED NOT NULL,
  `movement_type` ENUM('in','out','distribution','allocation') NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `project_id` INT UNSIGNED NULL,
  `emergency_id` INT UNSIGNED NULL,
  `beneficiary_id` INT UNSIGNED NULL,
  `reference` VARCHAR(60) NULL,
  `notes` VARCHAR(255) NULL,
  `moved_on` DATE NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_item` (`item_id`,`moved_on`),
  KEY `idx_sm_wh` (`warehouse_id`),
  KEY `idx_sm_project` (`project_id`),
  KEY `idx_sm_emerg` (`emergency_id`),
  KEY `idx_sm_date` (`moved_on`),
  CONSTRAINT `fk_sm_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_wh` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sm_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sm_ben` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sm_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- emergency response
CREATE TABLE `emergency_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emergency_id` INT UNSIGNED NOT NULL,
  `beneficiary_id` INT UNSIGNED NULL,
  `requester_name` VARCHAR(120) NOT NULL,
  `request_type` ENUM('food','shelter','medical','water','rescue','other') NOT NULL DEFAULT 'other',
  `description` VARCHAR(500) NULL,
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` ENUM('open','in_progress','fulfilled','rejected') NOT NULL DEFAULT 'open',
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_er_emerg` (`emergency_id`,`status`),
  CONSTRAINT `fk_er_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_er_ben` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_er_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `emergency_team` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emergency_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `team_role` VARCHAR(80) NOT NULL,
  `assigned_on` DATE NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_et_member` (`emergency_id`,`user_id`),
  CONSTRAINT `fk_et_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_et_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `emergency_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emergency_id` INT UNSIGNED NOT NULL,
  `progress` TINYINT UNSIGNED NOT NULL,
  `note` VARCHAR(500) NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_eu_emerg` (`emergency_id`,`created_at`),
  CONSTRAINT `fk_eu_emerg` FOREIGN KEY (`emergency_id`) REFERENCES `emergencies`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_eu_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- events, notifications, mail
CREATE TABLE `events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `event_type` ENUM('meeting','training','distribution','fundraiser','field_visit','other') NOT NULL DEFAULT 'meeting',
  `event_date` DATETIME NOT NULL,
  `location` VARCHAR(200) NULL,
  `description` VARCHAR(500) NULL,
  `project_id` INT UNSIGNED NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`),
  CONSTRAINT `fk_events_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_events_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(30) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(500) NULL,
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `email_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient` VARCHAR(190) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `status` ENUM('sent','failed','skipped') NOT NULL,
  `error` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_time` (`created_at`)
) ENGINE=InnoDB;
