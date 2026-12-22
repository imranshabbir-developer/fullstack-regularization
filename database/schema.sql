
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `amendment_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amendment_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned DEFAULT NULL,
  `requester_name` varchar(150) DEFAULT NULL,
  `requester_role` varchar(40) DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`changes`)),
  `reason` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'PENDING',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `amendment_requests_application_id_foreign` (`application_id`),
  KEY `amendment_requests_requested_by_foreign` (`requested_by`),
  KEY `amendment_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `amendment_requests_status_created_at_index` (`status`,`created_at`),
  CONSTRAINT `amendment_requests_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amendment_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `amendment_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `applicants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applicants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `full_name` varchar(150) NOT NULL,
  `full_name_ur` varchar(200) DEFAULT NULL,
  `parentage_type` enum('FATHER','HUSBAND') NOT NULL DEFAULT 'FATHER',
  `parentage_name` varchar(150) NOT NULL,
  `cnic` varchar(13) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `alternate_contact` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `gender` enum('MALE','FEMALE','OTHER') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `postal_address` text NOT NULL,
  `address_district_id` bigint(20) unsigned DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `thumb_impression_path` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `applicants_user_id_foreign` (`user_id`),
  KEY `applicants_address_district_id_foreign` (`address_district_id`),
  KEY `applicants_cnic_index` (`cnic`),
  CONSTRAINT `applicants_address_district_id_foreign` FOREIGN KEY (`address_district_id`) REFERENCES `districts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applicants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `application_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `application_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `document_type_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL,
  `sha256` char(64) NOT NULL,
  `is_certified_copy` tinyint(1) NOT NULL DEFAULT 0,
  `issuing_authority` varchar(200) DEFAULT NULL,
  `document_date` date DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('PENDING','VERIFIED','DEFICIENT','REJECTED','WAIVED') NOT NULL DEFAULT 'PENDING',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_remarks` text DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_documents_document_type_id_foreign` (`document_type_id`),
  KEY `idx_doc_app_type` (`application_id`,`document_type_id`),
  KEY `application_documents_sha256_index` (`sha256`),
  KEY `application_documents_status_index` (`status`),
  CONSTRAINT `application_documents_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `application_documents_document_type_id_foreign` FOREIGN KEY (`document_type_id`) REFERENCES `document_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `application_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `application_status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(40) DEFAULT NULL,
  `to_status` varchar(40) NOT NULL,
  `action` varchar(60) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_role` varchar(40) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status_hist_app_time` (`application_id`,`occurred_at`),
  CONSTRAINT `application_status_history_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_no` varchar(60) NOT NULL,
  `applicant_id` bigint(20) unsigned NOT NULL,
  `property_id` bigint(20) unsigned NOT NULL,
  `district_id` bigint(20) unsigned NOT NULL,
  `office_id` bigint(20) unsigned DEFAULT NULL,
  `unit_profile_id` bigint(20) unsigned NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'DRAFT',
  `payment_status` enum('PENDING','PAID') NOT NULL DEFAULT 'PENDING',
  `payment_confirmed_at` timestamp NULL DEFAULT NULL,
  `payment_confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `previous_status` varchar(40) DEFAULT NULL,
  `status_remarks` text DEFAULT NULL,
  `assigned_do_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_admin_id` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `scrutiny_started_at` timestamp NULL DEFAULT NULL,
  `first_notice_date` date DEFAULT NULL,
  `assessment_due_date` date DEFAULT NULL,
  `assessment_extended_to` date DEFAULT NULL,
  `extension_order_ref` varchar(100) DEFAULT NULL,
  `admin_approval_due_date` date DEFAULT NULL,
  `rent_fixed_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `regularized_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `is_sub_judice` tinyint(1) NOT NULL DEFAULT 0,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `assessed_monthly_rent` decimal(15,2) DEFAULT NULL,
  `total_arrears` decimal(15,2) NOT NULL DEFAULT 0.00,
  `arrears_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `arrears_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applications_application_no_unique` (`application_no`),
  KEY `applications_applicant_id_foreign` (`applicant_id`),
  KEY `applications_property_id_foreign` (`property_id`),
  KEY `applications_office_id_foreign` (`office_id`),
  KEY `applications_unit_profile_id_foreign` (`unit_profile_id`),
  KEY `idx_app_district_status` (`district_id`,`status`),
  KEY `applications_status_index` (`status`),
  KEY `applications_assigned_do_id_index` (`assigned_do_id`),
  KEY `applications_assigned_admin_id_index` (`assigned_admin_id`),
  KEY `applications_is_sub_judice_index` (`is_sub_judice`),
  KEY `applications_payment_status_index` (`payment_status`),
  CONSTRAINT `applications_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`),
  CONSTRAINT `applications_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`),
  CONSTRAINT `applications_office_id_foreign` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applications_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`),
  CONSTRAINT `applications_unit_profile_id_foreign` FOREIGN KEY (`unit_profile_id`) REFERENCES `unit_conversion_profiles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `level` enum('DISTRICT_OFFICER','ADMINISTRATOR','CHAIRMAN') NOT NULL,
  `action` enum('APPROVE','REJECT','RETURN','DEFER','REMAND') NOT NULL,
  `reasons` text NOT NULL,
  `conditions` text DEFAULT NULL,
  `acted_by` bigint(20) unsigned NOT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `due_by` date DEFAULT NULL,
  `is_within_sla` tinyint(1) NOT NULL DEFAULT 1,
  `days_taken` smallint(5) unsigned DEFAULT NULL,
  `order_reference` varchar(120) DEFAULT NULL,
  `order_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_approval_app_level` (`application_id`,`level`),
  CONSTRAINT `approvals_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `arrears_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `arrears_ledger` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `assessment_round_id` bigint(20) unsigned DEFAULT NULL,
  `period_year` smallint(5) unsigned NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `monthly_rent` decimal(15,2) NOT NULL,
  `months_applicable` decimal(8,4) NOT NULL DEFAULT 12.0000,
  `amount_due` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remission_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(15,2) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ledger_app_year` (`application_id`,`period_year`),
  KEY `arrears_ledger_assessment_round_id_foreign` (`assessment_round_id`),
  CONSTRAINT `arrears_ledger_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `arrears_ledger_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_comparables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_comparables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_round_id` bigint(20) unsigned NOT NULL,
  `property_description` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `area_sqft` decimal(18,4) DEFAULT NULL,
  `monthly_rent` decimal(15,2) NOT NULL,
  `usage_type` enum('RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL',
  `distance_meters` decimal(10,2) DEFAULT NULL,
  `information_source` varchar(200) DEFAULT NULL,
  `observed_on` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_comparables_assessment_round_id_foreign` (`assessment_round_id`),
  CONSTRAINT `assessment_comparables_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_decisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_decisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_round_id` bigint(20) unsigned NOT NULL,
  `determined_monthly_rent` decimal(15,2) NOT NULL,
  `rate_per_sqft` decimal(15,4) DEFAULT NULL,
  `reasons` text NOT NULL,
  `objections_considered` text DEFAULT NULL,
  `decided_by` bigint(20) unsigned NOT NULL,
  `decided_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_superseded` tinyint(1) NOT NULL DEFAULT 0,
  `superseded_by_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_decisions_assessment_round_id_foreign` (`assessment_round_id`),
  CONSTRAINT `assessment_decisions_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_rate_inputs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_rate_inputs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_round_id` bigint(20) unsigned NOT NULL,
  `rate_source_id` bigint(20) unsigned NOT NULL,
  `rate_value` decimal(15,2) NOT NULL,
  `rate_unit` enum('PER_SQFT_PER_MONTH','PER_MARLA_PER_MONTH','PER_MONTH_TOTAL','PER_SQFT_VALUE','PER_MARLA_VALUE','TOTAL_VALUE') NOT NULL DEFAULT 'PER_SQFT_PER_MONTH',
  `notification_no` varchar(120) DEFAULT NULL,
  `notification_date` date DEFAULT NULL,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `valuator_name` varchar(150) DEFAULT NULL,
  `valuator_licence_no` varchar(80) DEFAULT NULL,
  `report_no` varchar(120) DEFAULT NULL,
  `report_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_rate_inputs_assessment_round_id_foreign` (`assessment_round_id`),
  KEY `assessment_rate_inputs_rate_source_id_foreign` (`rate_source_id`),
  CONSTRAINT `assessment_rate_inputs_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_rate_inputs_rate_source_id_foreign` FOREIGN KEY (`rate_source_id`) REFERENCES `rate_sources` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_rounds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_rounds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `property_id` bigint(20) unsigned NOT NULL,
  `round_no` smallint(5) unsigned NOT NULL DEFAULT 1,
  `round_type` enum('INITIAL','PERIODICAL','REVISION') NOT NULL DEFAULT 'INITIAL',
  `base_date` date NOT NULL,
  `effective_from` date NOT NULL,
  `enhancement_rate` decimal(5,2) NOT NULL DEFAULT 8.00,
  `enhancement_method` enum('SIMPLE','COMPOUND') NOT NULL DEFAULT 'COMPOUND',
  `reassessment_cycle_years` smallint(5) unsigned NOT NULL DEFAULT 6,
  `status` varchar(40) NOT NULL DEFAULT 'DRAFT',
  `district_officer_id` bigint(20) unsigned DEFAULT NULL,
  `first_notice_date` date DEFAULT NULL,
  `completion_due_date` date DEFAULT NULL,
  `extended_to` date DEFAULT NULL,
  `extension_reference` varchar(120) DEFAULT NULL,
  `extension_approved_by` bigint(20) unsigned DEFAULT NULL,
  `proposed_monthly_rent` decimal(15,2) DEFAULT NULL,
  `determined_monthly_rent` decimal(15,2) DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_round` (`application_id`,`round_no`),
  KEY `assessment_rounds_property_id_foreign` (`property_id`),
  KEY `assessment_rounds_status_index` (`status`),
  CONSTRAINT `assessment_rounds_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_rounds_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attachable_type` varchar(100) NOT NULL,
  `attachable_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) unsigned NOT NULL,
  `sha256` char(64) NOT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attachable` (`attachable_type`,`attachable_id`),
  KEY `attachments_sha256_index` (`sha256`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `auditable_type` varchar(100) DEFAULT NULL,
  `auditable_id` bigint(20) unsigned DEFAULT NULL,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `table_name` varchar(80) DEFAULT NULL,
  `event` varchar(40) NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(150) DEFAULT NULL,
  `user_role` varchar(60) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `method` varchar(10) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_auditable` (`auditable_type`,`auditable_id`),
  KEY `idx_audit_user_time` (`user_id`,`created_at`),
  KEY `idx_audit_event` (`event`),
  KEY `audit_logs_application_id_index` (`application_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `districts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `districts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `province_id` bigint(20) unsigned NOT NULL,
  `division_id` bigint(20) unsigned DEFAULT NULL,
  `code` varchar(15) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_ur` varchar(150) DEFAULT NULL,
  `unit_profile_id` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `districts_code_unique` (`code`),
  KEY `districts_province_id_foreign` (`province_id`),
  KEY `districts_division_id_foreign` (`division_id`),
  KEY `districts_unit_profile_id_foreign` (`unit_profile_id`),
  CONSTRAINT `districts_division_id_foreign` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `districts_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`),
  CONSTRAINT `districts_unit_profile_id_foreign` FOREIGN KEY (`unit_profile_id`) REFERENCES `unit_conversion_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=143 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `divisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `divisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `province_id` bigint(20) unsigned NOT NULL,
  `code` varchar(15) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_ur` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `divisions_code_unique` (`code`),
  KEY `divisions_province_id_foreign` (`province_id`),
  CONSTRAINT `divisions_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `document_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `name_ur` varchar(200) DEFAULT NULL,
  `category` varchar(60) NOT NULL DEFAULT 'EVIDENCE',
  `description` text DEFAULT NULL,
  `is_certified_copy_required` tinyint(1) NOT NULL DEFAULT 0,
  `is_mandatory` tinyint(1) NOT NULL DEFAULT 0,
  `is_waivable` tinyint(1) NOT NULL DEFAULT 1,
  `proves_possession_date` tinyint(1) NOT NULL DEFAULT 0,
  `allowed_mime` varchar(255) NOT NULL DEFAULT 'application/pdf,image/jpeg,image/png,image/tiff',
  `max_size_kb` int(10) unsigned NOT NULL DEFAULT 10240,
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_types_code_unique` (`code`),
  KEY `document_types_category_index` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `document_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_verifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_document_id` bigint(20) unsigned NOT NULL,
  `action` enum('VERIFIED','MARKED_DEFICIENT','REJECTED','WAIVED','RE_OPENED') NOT NULL,
  `remarks` text DEFAULT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_role` varchar(40) DEFAULT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `document_verifications_application_document_id_foreign` (`application_document_id`),
  CONSTRAINT `document_verifications_application_document_id_foreign` FOREIGN KEY (`application_document_id`) REFERENCES `application_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ejectment_proceedings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ejectment_proceedings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `property_id` bigint(20) unsigned DEFAULT NULL,
  `proceeding_no` varchar(60) NOT NULL,
  `ground_of_ejectment` text NOT NULL,
  `show_cause_issued_on` date NOT NULL,
  `show_cause_days` smallint(5) unsigned NOT NULL DEFAULT 7,
  `show_cause_deadline` date NOT NULL,
  `cause_shown` longtext DEFAULT NULL,
  `cause_shown_on` date DEFAULT NULL,
  `hearing_id` bigint(20) unsigned DEFAULT NULL,
  `is_satisfied_with_cause` tinyint(1) DEFAULT NULL,
  `ejectment_order_date` date DEFAULT NULL,
  `ejectment_order_text` longtext DEFAULT NULL,
  `vacation_period_days` smallint(5) unsigned DEFAULT NULL,
  `vacate_by` date DEFAULT NULL,
  `vacated_on` date DEFAULT NULL,
  `status` enum('SHOW_CAUSE_ISSUED','CAUSE_RECEIVED','HEARING','ORDER_PASSED','VACATED','DROPPED','UNDER_APPEAL') NOT NULL DEFAULT 'SHOW_CAUSE_ISSUED',
  `initiated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ejectment_proceedings_proceeding_no_unique` (`proceeding_no`),
  KEY `ejectment_proceedings_application_id_foreign` (`application_id`),
  KEY `ejectment_proceedings_property_id_foreign` (`property_id`),
  KEY `ejectment_proceedings_hearing_id_foreign` (`hearing_id`),
  KEY `ejectment_proceedings_status_index` (`status`),
  CONSTRAINT `ejectment_proceedings_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ejectment_proceedings_hearing_id_foreign` FOREIGN KEY (`hearing_id`) REFERENCES `hearings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ejectment_proceedings_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `instrument_type` enum('PAY_ORDER','BANKERS_CHEQUE','DEMAND_DRAFT','JAZZCASH','EASYPAISA') NOT NULL DEFAULT 'PAY_ORDER',
  `instrument_no` varchar(60) NOT NULL,
  `instrument_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 5000.00,
  `payee` varchar(150) NOT NULL DEFAULT 'Chairman ETPB',
  `bank_name` varchar(150) NOT NULL,
  `branch_name` varchar(150) NOT NULL,
  `branch_code` varchar(30) DEFAULT NULL,
  `district_id` bigint(20) unsigned DEFAULT NULL,
  `depositor_name` varchar(150) NOT NULL,
  `depositor_cnic` varchar(13) NOT NULL,
  `depositor_contact` varchar(20) NOT NULL,
  `submission_date` date NOT NULL,
  `scan_path` varchar(255) DEFAULT NULL,
  `status` enum('PENDING','VERIFIED','BOUNCED','REJECTED','REFUNDED') NOT NULL DEFAULT 'PENDING',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `bank_confirmation_ref` varchar(100) DEFAULT NULL,
  `verification_remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_payments_application_id_foreign` (`application_id`),
  KEY `fee_payments_district_id_foreign` (`district_id`),
  KEY `fee_payments_status_index` (`status`),
  CONSTRAINT `fee_payments_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_payments_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hearings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hearings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `assessment_round_id` bigint(20) unsigned DEFAULT NULL,
  `hearing_no` varchar(80) DEFAULT NULL,
  `scheduled_for` datetime NOT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `presiding_officer_id` bigint(20) unsigned DEFAULT NULL,
  `presiding_designation` varchar(120) DEFAULT NULL,
  `parties_summoned` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`parties_summoned`)),
  `attendance` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attendance`)),
  `proceedings` longtext DEFAULT NULL,
  `adjourned_to` date DEFAULT NULL,
  `adjournment_reason` text DEFAULT NULL,
  `status` enum('SCHEDULED','HELD','ADJOURNED','CANCELLED') NOT NULL DEFAULT 'SCHEDULED',
  `minutes_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hearings_application_id_foreign` (`application_id`),
  KEY `hearings_assessment_round_id_foreign` (`assessment_round_id`),
  KEY `hearings_status_index` (`status`),
  CONSTRAINT `hearings_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hearings_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `instalment_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `instalment_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `instalment_count` smallint(5) unsigned NOT NULL,
  `instalment_amount` decimal(15,2) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `justification` text DEFAULT NULL,
  `status` enum('PROPOSED','APPROVED','REJECTED','COMPLETED','DEFAULTED') NOT NULL DEFAULT 'PROPOSED',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_reasons` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `instalment_plans_application_id_foreign` (`application_id`),
  KEY `instalment_plans_status_index` (`status`),
  CONSTRAINT `instalment_plans_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `instalment_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `instalment_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `instalment_plan_id` bigint(20) unsigned NOT NULL,
  `instalment_no` smallint(5) unsigned NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(15,2) NOT NULL,
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_on` date DEFAULT NULL,
  `receipt_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('PENDING','PAID','PARTIAL','OVERDUE') NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plan_instalment` (`instalment_plan_id`,`instalment_no`),
  KEY `instalment_schedules_receipt_id_foreign` (`receipt_id`),
  KEY `instalment_schedules_status_index` (`status`),
  CONSTRAINT `instalment_schedules_instalment_plan_id_foreign` FOREIGN KEY (`instalment_plan_id`) REFERENCES `instalment_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `instalment_schedules_receipt_id_foreign` FOREIGN KEY (`receipt_id`) REFERENCES `payment_receipts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intake_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intake_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(60) NOT NULL,
  `applicant_id` bigint(20) unsigned NOT NULL,
  `district_id` bigint(20) unsigned NOT NULL,
  `deposit_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`deposit_payload`)),
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'NEW',
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `contacted_at` timestamp NULL DEFAULT NULL,
  `contacted_by` bigint(20) unsigned DEFAULT NULL,
  `officer_remarks` text DEFAULT NULL,
  `converted_at` timestamp NULL DEFAULT NULL,
  `converted_by` bigint(20) unsigned DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` bigint(20) unsigned DEFAULT NULL,
  `closed_reason` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `intake_requests_reference_no_unique` (`reference_no`),
  KEY `intake_requests_applicant_id_foreign` (`applicant_id`),
  KEY `intake_requests_user_id_foreign` (`user_id`),
  KEY `intake_requests_application_id_foreign` (`application_id`),
  KEY `idx_intake_district_status` (`district_id`,`status`),
  KEY `intake_requests_status_index` (`status`),
  CONSTRAINT `intake_requests_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`),
  CONSTRAINT `intake_requests_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE SET NULL,
  CONSTRAINT `intake_requests_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`),
  CONSTRAINT `intake_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `litigations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `litigations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `property_id` bigint(20) unsigned DEFAULT NULL,
  `court_name` varchar(200) NOT NULL,
  `case_no` varchar(80) NOT NULL,
  `case_title` varchar(255) DEFAULT NULL,
  `case_type` enum('CIVIL_SUIT','WRIT_PETITION','APPEAL','REVISION','EXECUTION','CONTEMPT','DIRECTION_CASE','OTHER') NOT NULL DEFAULT 'CIVIL_SUIT',
  `filed_on` date DEFAULT NULL,
  `petitioner` varchar(255) DEFAULT NULL,
  `respondent` varchar(255) DEFAULT NULL,
  `is_pending` tinyint(1) NOT NULL DEFAULT 1,
  `has_restraining_order` tinyint(1) NOT NULL DEFAULT 0,
  `restraining_order_date` date DEFAULT NULL,
  `restraining_order_text` text DEFAULT NULL,
  `is_direction_case` tinyint(1) NOT NULL DEFAULT 0,
  `direction_summary` text DEFAULT NULL,
  `next_hearing_date` date DEFAULT NULL,
  `last_order_summary` text DEFAULT NULL,
  `last_order_date` date DEFAULT NULL,
  `disposal_date` date DEFAULT NULL,
  `outcome` enum('ALLOWED','DISMISSED','WITHDRAWN','COMPROMISED','REMANDED','ABATED','PENDING') NOT NULL DEFAULT 'PENDING',
  `outcome_detail` text DEFAULT NULL,
  `counsel_name` varchar(150) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `litigations_application_id_foreign` (`application_id`),
  KEY `litigations_property_id_foreign` (`property_id`),
  KEY `idx_litigation_case` (`case_no`,`court_name`),
  KEY `litigations_is_pending_index` (`is_pending`),
  KEY `litigations_has_restraining_order_index` (`has_restraining_order`),
  CONSTRAINT `litigations_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `litigations_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(191) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `successful` tinyint(1) NOT NULL DEFAULT 0,
  `failure_reason` varchar(120) DEFAULT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_identifier_time` (`identifier`,`attempted_at`),
  KEY `login_attempts_identifier_index` (`identifier`),
  KEY `login_attempts_ip_address_index` (`ip_address`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mouzas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mouzas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tehsil_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `name_ur` varchar(200) DEFAULT NULL,
  `hadbast_no` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mouza_tehsil_name` (`tehsil_id`,`name`),
  CONSTRAINT `mouzas_tehsil_id_foreign` FOREIGN KEY (`tehsil_id`) REFERENCES `tehsils` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nominee_heirs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nominee_heirs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nominee_id` bigint(20) unsigned NOT NULL,
  `heir_name` varchar(150) NOT NULL,
  `relationship` varchar(80) NOT NULL,
  `cnic` varchar(13) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nominee_heirs_nominee_id_foreign` (`nominee_id`),
  CONSTRAINT `nominee_heirs_nominee_id_foreign` FOREIGN KEY (`nominee_id`) REFERENCES `nominees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nominees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nominees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `nominee_name` varchar(150) NOT NULL,
  `nominee_parentage` varchar(150) DEFAULT NULL,
  `relationship` varchar(80) NOT NULL,
  `nominee_cnic` varchar(13) DEFAULT NULL,
  `nominee_contact` varchar(20) DEFAULT NULL,
  `nominee_address` text DEFAULT NULL,
  `share_percentage` decimal(5,2) DEFAULT NULL,
  `form_received_on` date NOT NULL,
  `form_path` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nominees_application_id_foreign` (`application_id`),
  CONSTRAINT `nominees_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications_queue` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `channel` enum('IN_APP','EMAIL','SMS') NOT NULL DEFAULT 'IN_APP',
  `recipient` varchar(191) DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `body` text NOT NULL,
  `category` varchar(60) DEFAULT NULL,
  `action_url` varchar(500) DEFAULT NULL,
  `status` enum('QUEUED','SENT','FAILED','READ') NOT NULL DEFAULT 'QUEUED',
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_queue_application_id_foreign` (`application_id`),
  KEY `notifications_queue_user_id_index` (`user_id`),
  KEY `notifications_queue_status_index` (`status`),
  CONSTRAINT `notifications_queue_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `objection_decisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `objection_decisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `objection_id` bigint(20) unsigned NOT NULL,
  `hearing_id` bigint(20) unsigned DEFAULT NULL,
  `decision` enum('ACCEPTED','REJECTED','PARTIALLY_ACCEPTED','WITHDRAWN') NOT NULL,
  `reasons` text NOT NULL,
  `rent_impact` decimal(15,2) DEFAULT NULL,
  `decided_by` bigint(20) unsigned NOT NULL,
  `decided_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `order_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `objection_decisions_objection_id_foreign` (`objection_id`),
  KEY `objection_decisions_hearing_id_foreign` (`hearing_id`),
  CONSTRAINT `objection_decisions_hearing_id_foreign` FOREIGN KEY (`hearing_id`) REFERENCES `hearings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `objection_decisions_objection_id_foreign` FOREIGN KEY (`objection_id`) REFERENCES `objections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `objections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `objections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `public_notice_id` bigint(20) unsigned DEFAULT NULL,
  `objection_no` varchar(80) NOT NULL,
  `objector_name` varchar(150) NOT NULL,
  `objector_parentage` varchar(150) DEFAULT NULL,
  `objector_cnic` varchar(13) DEFAULT NULL,
  `objector_address` text DEFAULT NULL,
  `objector_contact` varchar(20) DEFAULT NULL,
  `relationship_to_property` varchar(150) DEFAULT NULL,
  `plea` longtext NOT NULL,
  `filed_on` date NOT NULL,
  `is_within_time` tinyint(1) NOT NULL DEFAULT 1,
  `late_filing_reason` text DEFAULT NULL,
  `status` enum('FILED','UNDER_HEARING','DECIDED','WITHDRAWN') NOT NULL DEFAULT 'FILED',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `objections_objection_no_unique` (`objection_no`),
  KEY `objections_application_id_foreign` (`application_id`),
  KEY `objections_public_notice_id_foreign` (`public_notice_id`),
  KEY `objections_status_index` (`status`),
  CONSTRAINT `objections_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `objections_public_notice_id_foreign` FOREIGN KEY (`public_notice_id`) REFERENCES `public_notices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `occupant_offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `occupant_offers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `occupant_name` varchar(150) NOT NULL,
  `occupant_parentage` varchar(150) DEFAULT NULL,
  `occupant_cnic` varchar(13) DEFAULT NULL,
  `occupant_contact` varchar(20) DEFAULT NULL,
  `occupant_address` text DEFAULT NULL,
  `portion_occupied` varchar(200) DEFAULT NULL,
  `area_sqft` decimal(18,4) DEFAULT NULL,
  `rent_offered` decimal(15,2) NOT NULL,
  `offer_date` date NOT NULL,
  `terms_offered` text DEFAULT NULL,
  `possession_since` date DEFAULT NULL,
  `status` enum('RECORDED','UNDER_CONSIDERATION','ACCEPTED','REJECTED','WITHDRAWN') NOT NULL DEFAULT 'RECORDED',
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `occupant_offers_application_id_foreign` (`application_id`),
  KEY `occupant_offers_status_index` (`status`),
  CONSTRAINT `occupant_offers_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `offices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(25) NOT NULL,
  `name` varchar(150) NOT NULL,
  `office_type` enum('HEAD_OFFICE','ZONAL','DISTRICT') NOT NULL DEFAULT 'DISTRICT',
  `district_id` bigint(20) unsigned DEFAULT NULL,
  `province_id` bigint(20) unsigned DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offices_code_unique` (`code`),
  KEY `offices_district_id_foreign` (`district_id`),
  KEY `offices_province_id_foreign` (`province_id`),
  CONSTRAINT `offices_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `offices_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `receipt_no` varchar(60) NOT NULL,
  `receipt_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_mode` enum('CASH','PAY_ORDER','BANKERS_CHEQUE','DEMAND_DRAFT','BANK_TRANSFER','CHALLAN') NOT NULL DEFAULT 'CASH',
  `instrument_no` varchar(60) DEFAULT NULL,
  `bank_name` varchar(150) DEFAULT NULL,
  `branch_code` varchar(30) DEFAULT NULL,
  `applied_to` enum('ARREARS','CURRENT_RENT','PENALTY','PROCESSING_FEE','OTHER') NOT NULL DEFAULT 'ARREARS',
  `applied_year` smallint(5) unsigned DEFAULT NULL,
  `scan_path` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('POSTED','BOUNCED','CANCELLED') NOT NULL DEFAULT 'POSTED',
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_receipts_receipt_no_unique` (`receipt_no`),
  KEY `payment_receipts_application_id_foreign` (`application_id`),
  KEY `payment_receipts_status_index` (`status`),
  CONSTRAINT `payment_receipts_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `penalties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penalties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `property_id` bigint(20) unsigned DEFAULT NULL,
  `penalty_no` varchar(60) NOT NULL,
  `breach_description` text NOT NULL,
  `is_rectifiable` tinyint(1) NOT NULL DEFAULT 1,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `imposed_on` date NOT NULL,
  `imposed_by` bigint(20) unsigned NOT NULL,
  `show_cause_reference` varchar(120) DEFAULT NULL,
  `show_cause_date` date DEFAULT NULL,
  `hearing_id` bigint(20) unsigned DEFAULT NULL,
  `order_text` text DEFAULT NULL,
  `rectification_deadline` date DEFAULT NULL,
  `status` enum('SHOW_CAUSE_ISSUED','IMPOSED','PAID','WAIVED','TENANCY_CANCELLED','UNDER_APPEAL') NOT NULL DEFAULT 'SHOW_CAUSE_ISSUED',
  `amount_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `penalties_penalty_no_unique` (`penalty_no`),
  KEY `penalties_application_id_foreign` (`application_id`),
  KEY `penalties_property_id_foreign` (`property_id`),
  KEY `penalties_hearing_id_foreign` (`hearing_id`),
  KEY `penalties_status_index` (`status`),
  CONSTRAINT `penalties_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `penalties_hearing_id_foreign` FOREIGN KEY (`hearing_id`) REFERENCES `hearings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `penalties_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `module` varchar(60) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_code_unique` (`code`),
  KEY `permissions_module_index` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `possession_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `possession_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `date_of_possession` date NOT NULL,
  `possession_nature` enum('SELF','INHERITED','PURCHASED','ALLOTTED','OTHER') NOT NULL DEFAULT 'SELF',
  `possession_description` text DEFAULT NULL,
  `date_of_judicial_verdict` date DEFAULT NULL,
  `court_name` varchar(200) DEFAULT NULL,
  `judicial_reference` varchar(150) DEFAULT NULL,
  `judgment_gist` text DEFAULT NULL,
  `arrears_from` date NOT NULL,
  `arrears_from_basis` enum('STATUTORY_2000','DATE_OF_OCCUPATION','JUDICIAL_VERDICT') NOT NULL DEFAULT 'STATUTORY_2000',
  `is_eligible` tinyint(1) NOT NULL DEFAULT 0,
  `eligibility_reason` text DEFAULT NULL,
  `cutoff_applied` date NOT NULL,
  `is_pre_independence_plot` tinyint(1) NOT NULL DEFAULT 0,
  `is_colony_cluster` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `possession_details_application_id_foreign` (`application_id`),
  CONSTRAINT `possession_details_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `properties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `properties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `property_no` varchar(60) DEFAULT NULL,
  `sub_unit_no` varchar(60) DEFAULT NULL,
  `property_type` enum('RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL',
  `usage_type` enum('RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL',
  `address` text NOT NULL,
  `province_id` bigint(20) unsigned NOT NULL,
  `district_id` bigint(20) unsigned NOT NULL,
  `tehsil_id` bigint(20) unsigned DEFAULT NULL,
  `mouza_id` bigint(20) unsigned DEFAULT NULL,
  `city` varchar(120) DEFAULT NULL,
  `khewat_no` varchar(40) DEFAULT NULL,
  `khatooni_no` varchar(40) DEFAULT NULL,
  `khasra_no` varchar(40) DEFAULT NULL,
  `survey_no` varchar(60) DEFAULT NULL,
  `street_no` varchar(60) DEFAULT NULL,
  `block_no` varchar(60) DEFAULT NULL,
  `boundaries` text DEFAULT NULL,
  `number_of_floors` tinyint(3) unsigned DEFAULT NULL,
  `floor_wise_covered_area` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`floor_wise_covered_area`)),
  `is_rural_agricultural` tinyint(1) NOT NULL DEFAULT 0,
  `land_reforms_note` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `properties_province_id_foreign` (`province_id`),
  KEY `properties_district_id_foreign` (`district_id`),
  KEY `properties_tehsil_id_foreign` (`tehsil_id`),
  KEY `properties_mouza_id_foreign` (`mouza_id`),
  KEY `idx_property_identity` (`property_no`,`sub_unit_no`,`district_id`),
  CONSTRAINT `properties_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`),
  CONSTRAINT `properties_mouza_id_foreign` FOREIGN KEY (`mouza_id`) REFERENCES `mouzas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `properties_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`),
  CONSTRAINT `properties_tehsil_id_foreign` FOREIGN KEY (`tehsil_id`) REFERENCES `tehsils` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `property_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_areas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` bigint(20) unsigned NOT NULL,
  `unit_profile_id` bigint(20) unsigned NOT NULL,
  `entry_mode` enum('SINGLE','COMPOUND') NOT NULL DEFAULT 'SINGLE',
  `entered_unit_code` varchar(20) DEFAULT NULL,
  `entered_value` decimal(18,4) DEFAULT NULL,
  `acres` decimal(18,4) DEFAULT NULL,
  `kanals` decimal(18,4) DEFAULT NULL,
  `marlas` decimal(18,4) DEFAULT NULL,
  `sarsais` decimal(18,4) DEFAULT NULL,
  `square_yards` decimal(18,4) DEFAULT NULL,
  `square_feet_direct` decimal(18,4) DEFAULT NULL,
  `area_sqft` decimal(18,4) NOT NULL,
  `covered_area_sqft` decimal(18,4) DEFAULT NULL,
  `open_area_sqft` decimal(18,4) DEFAULT NULL,
  `conversion_trace` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`conversion_trace`)),
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `property_areas_property_id_foreign` (`property_id`),
  KEY `property_areas_unit_profile_id_foreign` (`unit_profile_id`),
  CONSTRAINT `property_areas_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `property_areas_unit_profile_id_foreign` FOREIGN KEY (`unit_profile_id`) REFERENCES `unit_conversion_profiles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `property_geo_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `property_geo_tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `property_id` bigint(20) unsigned NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracy_meters` decimal(8,2) DEFAULT NULL,
  `source` enum('GPS_DEVICE','MOBILE','MANUAL','SATELLITE','SURVEY') NOT NULL DEFAULT 'MANUAL',
  `polygon` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`polygon`)),
  `image_path` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `captured_at` timestamp NULL DEFAULT NULL,
  `captured_by` bigint(20) unsigned DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `property_geo_tags_property_id_foreign` (`property_id`),
  CONSTRAINT `property_geo_tags_property_id_foreign` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `provinces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `provinces` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_ur` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provinces_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `public_notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `public_notices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `assessment_round_id` bigint(20) unsigned DEFAULT NULL,
  `notice_no` varchar(80) NOT NULL,
  `notice_type` enum('PUBLIC','TENANT','OBJECTOR','SHOW_CAUSE','HEARING') NOT NULL DEFAULT 'PUBLIC',
  `issued_on` date NOT NULL,
  `served_on` date DEFAULT NULL,
  `service_mode` enum('HAND','REGISTERED_POST','COURIER','NEWSPAPER','NOTICE_BOARD','AFFIXATION','EMAIL','SMS') NOT NULL DEFAULT 'HAND',
  `newspaper_name` varchar(150) DEFAULT NULL,
  `published_on` date DEFAULT NULL,
  `publication_reference` varchar(150) DEFAULT NULL,
  `objection_deadline` date NOT NULL,
  `subject` text DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `status` enum('DRAFT','ISSUED','SERVED','PUBLISHED','EXPIRED') NOT NULL DEFAULT 'DRAFT',
  `issued_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `public_notices_notice_no_unique` (`notice_no`),
  KEY `public_notices_application_id_foreign` (`application_id`),
  KEY `public_notices_assessment_round_id_foreign` (`assessment_round_id`),
  KEY `public_notices_status_index` (`status`),
  CONSTRAINT `public_notices_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `public_notices_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rate_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rate_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `is_operative` tinyint(1) NOT NULL DEFAULT 0,
  `requires_reference_no` tinyint(1) NOT NULL DEFAULT 0,
  `requires_reasons` tinyint(1) NOT NULL DEFAULT 0,
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rate_sources_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `regularization_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `regularization_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `order_no` varchar(80) NOT NULL,
  `order_date` date NOT NULL,
  `issued_by` bigint(20) unsigned NOT NULL,
  `issued_by_designation` varchar(120) DEFAULT NULL,
  `order_text` longtext NOT NULL,
  `regularized_area_sqft` decimal(18,4) DEFAULT NULL,
  `monthly_rent_fixed` decimal(15,2) DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `status` enum('DRAFT','ISSUED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `regularization_orders_order_no_unique` (`order_no`),
  KEY `regularization_orders_application_id_foreign` (`application_id`),
  KEY `regularization_orders_status_index` (`status`),
  CONSTRAINT `regularization_orders_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `remissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `remissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `ground` enum('INCAPABLE','OTHER') NOT NULL,
  `remission_type` enum('NOMINAL_RENT','REMIT_RENT','REMIT_ARREARS','PARTIAL') NOT NULL,
  `nominal_monthly_rent` decimal(15,2) DEFAULT NULL,
  `remitted_amount` decimal(15,2) DEFAULT NULL,
  `remitted_percentage` decimal(5,2) DEFAULT NULL,
  `grounds_detail` text NOT NULL,
  `supporting_evidence` text DEFAULT NULL,
  `status` enum('PROPOSED','APPROVED','REJECTED') NOT NULL DEFAULT 'PROPOSED',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_reasons` text DEFAULT NULL,
  `order_reference` varchar(120) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `remissions_application_id_foreign` (`application_id`),
  KEY `remissions_status_index` (`status`),
  CONSTRAINT `remissions_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rent_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rent_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_round_id` bigint(20) unsigned NOT NULL,
  `application_id` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `monthly_rent` decimal(15,2) NOT NULL,
  `annual_rent` decimal(15,2) NOT NULL,
  `enhancement_applied_pct` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `years_elapsed` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_reassessment_year` tinyint(1) NOT NULL DEFAULT 0,
  `is_milestone_year` tinyint(1) NOT NULL DEFAULT 0,
  `computation_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_round_year` (`assessment_round_id`,`year`),
  KEY `idx_sched_app_year` (`application_id`,`year`),
  CONSTRAINT `rent_schedules_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rent_schedules_assessment_round_id_foreign` FOREIGN KEY (`assessment_round_id`) REFERENCES `assessment_rounds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `report_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `report_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `report_code` varchar(60) NOT NULL,
  `title` varchar(200) NOT NULL,
  `parameters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`parameters`)),
  `application_id` bigint(20) unsigned DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `format` varchar(20) NOT NULL DEFAULT 'PDF',
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `content_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `report_snapshots_application_id_foreign` (`application_id`),
  KEY `report_snapshots_report_code_index` (`report_code`),
  CONSTRAINT `report_snapshots_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permission` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_permission` (`role_id`,`permission_id`),
  KEY `role_permission_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permission_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=315 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_ur` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `hierarchy_level` smallint(5) unsigned NOT NULL DEFAULT 50,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(80) NOT NULL,
  `value` text NOT NULL,
  `value_type` enum('STRING','INT','DECIMAL','DATE','BOOL','JSON') NOT NULL DEFAULT 'STRING',
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `label` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `legal_reference` varchar(150) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_editable` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key_effective` (`key`,`effective_from`),
  KEY `settings_key_index` (`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tehsils`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tehsils` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `district_id` bigint(20) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_ur` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tehsils_code_unique` (`code`),
  KEY `tehsils_district_id_foreign` (`district_id`),
  CONSTRAINT `tehsils_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tenancy_agreements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenancy_agreements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `agreement_no` varchar(80) NOT NULL,
  `executed_on` date NOT NULL,
  `executed_by` bigint(20) unsigned NOT NULL,
  `applicant_id` bigint(20) unsigned NOT NULL,
  `monthly_rent` decimal(15,2) NOT NULL,
  `security_amount` decimal(15,2) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `valid_till` date DEFAULT NULL,
  `terms` longtext DEFAULT NULL,
  `stamp_paper_no` varchar(80) DEFAULT NULL,
  `stamp_paper_value` decimal(15,2) DEFAULT NULL,
  `stamp_paper_date` date DEFAULT NULL,
  `signed_scan_path` varchar(255) DEFAULT NULL,
  `status` enum('DRAFT','EXECUTED','ACTIVE','TERMINATED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenancy_agreements_agreement_no_unique` (`agreement_no`),
  KEY `tenancy_agreements_application_id_foreign` (`application_id`),
  KEY `tenancy_agreements_applicant_id_foreign` (`applicant_id`),
  KEY `tenancy_agreements_status_index` (`status`),
  CONSTRAINT `tenancy_agreements_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`),
  CONSTRAINT `tenancy_agreements_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unit_conversion_factors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit_conversion_factors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `unit_profile_id` bigint(20) unsigned NOT NULL,
  `unit_code` varchar(20) NOT NULL,
  `unit_name` varchar(60) NOT NULL,
  `unit_name_ur` varchar(80) DEFAULT NULL,
  `sqft_per_unit` decimal(18,4) NOT NULL,
  `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_compound_component` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_profile_unit` (`unit_profile_id`,`unit_code`),
  CONSTRAINT `unit_conversion_factors_unit_profile_id_foreign` FOREIGN KEY (`unit_profile_id`) REFERENCES `unit_conversion_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unit_conversion_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit_conversion_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unit_conversion_profiles_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_role` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_role` (`user_id`,`role_id`),
  KEY `user_role_role_id_foreign` (`role_id`),
  CONSTRAINT `user_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `user_role_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `cnic` varchar(13) DEFAULT NULL,
  `designation` varchar(120) DEFAULT NULL,
  `contact` varchar(20) DEFAULT NULL,
  `office_id` bigint(20) unsigned DEFAULT NULL,
  `district_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('ACTIVE','SUSPENDED','LOCKED','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `force_password_change` tinyint(1) NOT NULL DEFAULT 1,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  `two_factor_secret` varchar(255) DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `failed_login_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_cnic_unique` (`cnic`),
  KEY `users_office_id_index` (`office_id`),
  KEY `users_district_id_index` (`district_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

