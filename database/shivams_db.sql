/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `banners` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `eyebrow` varchar(120) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `cta_text` varchar(80) DEFAULT NULL,
  `cta_link` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `highlights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`highlights`)),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES
(1,'SH-NB30 WIRELESS NECKBAND','Dolby Sound Experience — 250H Standby','Stable Wireless Connection • Lightweight • Magnetic Buds','Explore Products','/products','uploads/banners/hero-nb30.jpg','[{\"icon\":\"fa-shield-alt\",\"label\":\"Trusted Brand\"},{\"icon\":\"fa-award\",\"label\":\"Wide Range\"},{\"icon\":\"fa-handshake\",\"label\":\"Best Support\"},{\"icon\":\"fa-truck\",\"label\":\"Pan India Supply\"}]',1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(2,'SH-EB30 TUNE TWS • SINCE 2002','24 Hours Playback & Crystal Clear Calls','220 Hour Standby • High-Margin Retailer & Wholesaler Supply','Order Bulk Now','/products?new_launches=1','uploads/banners/hero-eb30.jpg','[{\"icon\":\"fa-boxes\",\"label\":\"Ready Stock\"},{\"icon\":\"fa-tags\",\"label\":\"Dealer Pricing\"},{\"icon\":\"fa-sync-alt\",\"label\":\"Easy Replace\"},{\"icon\":\"fa-headset\",\"label\":\"Dedicated Team\"}]',2,1,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_id_product_id_unique` (`cart_id`,`product_id`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `session_id` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `carts_user_id_foreign` (`user_id`),
  KEY `carts_session_id_index` (`session_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `price_group_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `icon_class` varchar(80) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_price_group_id_foreign` (`price_group_id`),
  CONSTRAINT `categories_price_group_id_foreign` FOREIGN KEY (`price_group_id`) REFERENCES `price_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,1,'Earbuds / TWS','earbuds-tws','Explore Shivam\'s premium Earbuds / TWS collection for retailers and wholesalers.','uploads/categories/cat-earbuds.png','fa-headphones',1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(2,1,'Neckbands','neckbands','Explore Shivam\'s premium Neckbands collection for retailers and wholesalers.','uploads/categories/cat-neckbands.png','fa-music',2,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(3,1,'Chargers','chargers','Explore Shivam\'s premium Chargers collection for retailers and wholesalers.','uploads/categories/cat-chargers.png','fa-bolt',3,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(4,1,'Cables','cables','Explore Shivam\'s premium Cables collection for retailers and wholesalers.','uploads/categories/cat-cables.png','fa-plug',4,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(5,1,'Powerbanks','powerbanks','Explore Shivam\'s premium Powerbanks collection for retailers and wholesalers.','uploads/categories/cat-powerbanks.png','fa-battery-full',5,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(6,3,'Batteries','batteries','Explore Shivam\'s premium Batteries collection for retailers and wholesalers.','uploads/categories/cat-batteries.png','fa-battery-three-quarters',6,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(7,1,'Memory Cards','memory-cards','Explore Shivam\'s premium Memory Cards collection for retailers and wholesalers.','uploads/categories/cat-memory-cards.png','fa-sd-card',7,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(8,1,'Mobile Stands','mobile-stands','Explore Shivam\'s premium Mobile Stands collection for retailers and wholesalers.','uploads/categories/cat-mobile-stands.png','fa-mobile-alt',8,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(9,1,'Car Accessories','car-accessories','Explore Shivam\'s premium Car Accessories collection for retailers and wholesalers.','uploads/categories/cat-car-accessories.png','fa-car',9,1,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `homepage_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `homepage_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(80) NOT NULL,
  `title` varchar(160) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content`)),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `homepage_sections_section_key_unique` (`section_key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `homepage_sections` WRITE;
/*!40000 ALTER TABLE `homepage_sections` DISABLE KEYS */;
INSERT INTO `homepage_sections` VALUES
(1,'order_cta','Order Now CTA','Half-width Order Now bar at top of storefront','{\"button_text\":\"ORDER NOW\",\"button_link\":\"\\/order-now\"}',1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(2,'hero_banner','Hero Banner Carousel','Sliding banner carousel at the top of the storefront','[]',2,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(3,'retailer_banner','Retailer or Wholesaler Banner','Are You a Retailer or Wholesaler?','{\"prefix_text\":\"Are You a\",\"highlight_one\":\"Retailer\",\"middle_text\":\"or\",\"highlight_two\":\"Wholesaler?\",\"description\":\"Get Best Prices, Bulk Deals & Dedicated Business Support.\",\"button_text\":\"Contact Us\",\"button_link\":\"#wholesale-inquiry\",\"image\":\"uploads\\/seed\\/retailer-shop.svg\"}',3,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(4,'categories','Shop by Category','Browse mobile accessories by category','{\"show_all_card\":true,\"all_card_label\":\"All Products\"}',4,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(5,'featured_products','Products','Fast-moving mobile accessories ready for instant ordering','{\"limit\":12}',5,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(6,'new_launches','New Launches','Explore Our Latest & Most Innovative Products.','{\"highlight_word\":\"New\",\"rest_title\":\"Launches\",\"description\":\"Explore Our Latest & Most Innovative Products.\",\"button_text\":\"View All New Launches\",\"button_link\":\"\\/products?new_launches=1\",\"image\":\"uploads\\/banners\\/hero-eb30.jpg\"}',6,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(7,'reels','Product Reels & Shorts','Watch quick demos, speed tests & unboxing highlights','[]',7,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(8,'benefits','Benefits & Service Highlights','Why thousands of dealers trust Shivam’s','{\"items\":[{\"icon\":\"fa-shipping-fast\",\"title\":\"Pan India Delivery\"},{\"icon\":\"fa-shield-alt\",\"title\":\"Genuine Products\"},{\"icon\":\"fa-sync-alt\",\"title\":\"Easy Replacement\"},{\"icon\":\"fa-headset\",\"title\":\"After-Sales Support\"}]}',8,1,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `homepage_sections` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_code` varchar(60) NOT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `file_type` varchar(20) NOT NULL DEFAULT 'csv',
  `import_mode` varchar(30) NOT NULL DEFAULT 'mixed',
  `total_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `valid_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `error_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `new_products_count` int(10) unsigned NOT NULL DEFAULT 0,
  `updates_count` int(10) unsigned NOT NULL DEFAULT 0,
  `errors_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`errors_json`)),
  `status` varchar(30) NOT NULL DEFAULT 'pending_review',
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rolled_back_at` timestamp NULL DEFAULT NULL,
  `rolled_back_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_batches_batch_code_unique` (`batch_code`),
  KEY `import_batches_uploaded_by_foreign` (`uploaded_by`),
  KEY `import_batches_reviewed_by_foreign` (`reviewed_by`),
  KEY `import_batches_rolled_back_by_foreign` (`rolled_back_by`),
  CONSTRAINT `import_batches_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_batches_rolled_back_by_foreign` FOREIGN KEY (`rolled_back_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_batches_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `import_batches` WRITE;
/*!40000 ALTER TABLE `import_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `import_batches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `media_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `media_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `folder` varchar(50) NOT NULL DEFAULT 'general',
  `mime_type` varchar(100) DEFAULT NULL,
  `file_size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_items_file_path_unique` (`file_path`),
  KEY `media_items_uploaded_by_foreign` (`uploaded_by`),
  KEY `media_items_folder_index` (`folder`),
  CONSTRAINT `media_items_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `media_items` WRITE;
/*!40000 ALTER TABLE `media_items` DISABLE KEYS */;
INSERT INTO `media_items` VALUES
(1,'hero-eb30','uploads/banners/hero-eb30.jpg','banners','image/jpeg',99339,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(2,'hero-nb30','uploads/banners/hero-nb30.jpg','banners','image/jpeg',108815,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(3,'cat-batteries','uploads/categories/cat-batteries.png','categories','image/png',56789,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(4,'cat-batteries','uploads/categories/cat-batteries.svg','categories','image/svg+xml',279,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(5,'cat-cables','uploads/categories/cat-cables.png','categories','image/png',20068,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(6,'cat-cables','uploads/categories/cat-cables.svg','categories','image/svg+xml',604,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(7,'cat-car-accessories','uploads/categories/cat-car-accessories.png','categories','image/png',70264,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(8,'cat-car-accessories','uploads/categories/cat-car-accessories.svg','categories','image/svg+xml',521,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(9,'cat-chargers','uploads/categories/cat-chargers.png','categories','image/png',26093,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(10,'cat-chargers','uploads/categories/cat-chargers.svg','categories','image/svg+xml',451,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(11,'cat-earbuds','uploads/categories/cat-earbuds.png','categories','image/png',44150,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(12,'cat-earbuds','uploads/categories/cat-earbuds.svg','categories','image/svg+xml',403,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(13,'cat-memory-cards','uploads/categories/cat-memory-cards.png','categories','image/png',25771,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(14,'cat-memory-cards','uploads/categories/cat-memory-cards.svg','categories','image/svg+xml',485,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(15,'cat-mobile-stands','uploads/categories/cat-mobile-stands.png','categories','image/png',48935,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(16,'cat-mobile-stands','uploads/categories/cat-mobile-stands.svg','categories','image/svg+xml',422,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(17,'cat-neckbands','uploads/categories/cat-neckbands.png','categories','image/png',42038,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(18,'cat-neckbands','uploads/categories/cat-neckbands.svg','categories','image/svg+xml',399,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(19,'cat-powerbanks','uploads/categories/cat-powerbanks.png','categories','image/png',29739,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(20,'cat-powerbanks','uploads/categories/cat-powerbanks.svg','categories','image/svg+xml',500,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(21,'20261130064724_FpdzQh9bs3','uploads/products/20261130064724_FpdzQh9bs3.jpg','products','image/jpeg',3191,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(22,'20261130064812_0tFSZPbhhi','uploads/products/20261130064812_0tFSZPbhhi.jpg','products','image/jpeg',3191,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(23,'prod-battery-uni','uploads/products/prod-battery-uni.svg','products','image/svg+xml',914,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(24,'prod-cable-3in1','uploads/products/prod-cable-3in1.svg','products','image/svg+xml',1176,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(25,'prod-cable-typec','uploads/products/prod-cable-typec.svg','products','image/svg+xml',1177,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(26,'prod-car-charger','uploads/products/prod-car-charger.svg','products','image/svg+xml',1024,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(27,'prod-car-mount-v2','uploads/products/prod-car-mount-v2.svg','products','image/svg+xml',1045,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(28,'prod-car-mount','uploads/products/prod-car-mount.svg','products','image/svg+xml',1032,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(29,'prod-charger-20w','uploads/products/prod-charger-20w.svg','products','image/svg+xml',1167,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(30,'prod-charger-45w','uploads/products/prod-charger-45w.svg','products','image/svg+xml',1170,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(31,'prod-neckband-bass','uploads/products/prod-neckband-bass.svg','products','image/svg+xml',1031,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(32,'prod-neckband-pro','uploads/products/prod-neckband-pro.svg','products','image/svg+xml',1037,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(33,'prod-pb-10k','uploads/products/prod-pb-10k.svg','products','image/svg+xml',1204,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(34,'prod-pb-20k','uploads/products/prod-pb-20k.svg','products','image/svg+xml',1203,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(35,'prod-sd-128','uploads/products/prod-sd-128.svg','products','image/svg+xml',1104,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(36,'prod-sh-eb30','uploads/products/prod-sh-eb30.jpg','products','image/jpeg',99339,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(37,'prod-sh-nb25','uploads/products/prod-sh-nb25.jpg','products','image/jpeg',360494,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(38,'prod-sh-nb30','uploads/products/prod-sh-nb30.jpg','products','image/jpeg',367525,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(39,'prod-stand-alu','uploads/products/prod-stand-alu.svg','products','image/svg+xml',1040,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(40,'prod-tws-air','uploads/products/prod-tws-air.svg','products','image/svg+xml',1108,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(41,'prod-tws-pro','uploads/products/prod-tws-pro.svg','products','image/svg+xml',1106,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(42,'reel-1','uploads/reels/reel-1.svg','reels','image/svg+xml',1012,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(43,'reel-2','uploads/reels/reel-2.svg','reels','image/svg+xml',1008,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(44,'reel-3','uploads/reels/reel-3.svg','reels','image/svg+xml',1012,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(45,'reel-4','uploads/reels/reel-4.svg','reels','image/svg+xml',1010,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(46,'hero-accessories','uploads/seed/hero-accessories.svg','seed','image/svg+xml',5142,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(47,'new-launch-cables','uploads/seed/new-launch-cables.svg','seed','image/svg+xml',986,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(48,'retailer-shop','uploads/seed/retailer-shop.svg','seed','image/svg+xml',2184,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01'),
(49,'shivams-logo','uploads/settings/shivams-logo.jpg','settings','image/jpeg',28907,NULL,'2026-12-01 04:08:01','2026-12-01 04:08:01');
/*!40000 ALTER TABLE `media_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_11_30_045553_add_profile_fields_to_users_table',1),
(5,'2026_11_30_045554_create_categories_table',1),
(6,'2026_11_30_045555_create_products_table',1),
(7,'2026_11_30_045556_create_import_batches_table',1),
(8,'2026_11_30_045557_create_product_import_items_table',1),
(9,'2026_11_30_045558_create_product_update_logs_table',1),
(10,'2026_11_30_045559_create_carts_table',1),
(11,'2026_11_30_045600_create_cart_items_table',1),
(12,'2026_11_30_045601_create_orders_table',1),
(13,'2026_11_30_045602_create_order_items_table',1),
(14,'2026_11_30_045603_create_reels_table',1),
(15,'2026_11_30_045604_create_banners_table',1),
(16,'2026_11_30_045605_create_homepage_sections_table',1),
(17,'2026_11_30_045606_create_site_settings_table',1),
(18,'2026_11_30_045607_create_wholesale_inquiries_table',1),
(19,'2026_11_30_064230_create_media_items_table',1),
(20,'2026_11_30_070000_apply_shivams_uploaded_images',1),
(21,'2026_12_01_043559_create_price_groups_table',1),
(22,'2026_12_01_060000_update_shivams_official_contact_settings',1),
(23,'2026_12_01_080000_reorder_homepage_sections_for_v2_layout',1),
(24,'2026_12_01_090000_restore_uniform_category_icons',1),
(25,'2026_12_01_100000_use_png_category_icons',1),
(26,'2026_12_01_110000_update_shivams_reels_to_mp4_carousel',1),
(27,'2026_12_01_120000_polish_desktop_assets_and_descriptions',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `category_name` varchar(120) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `unit` varchar(40) NOT NULL DEFAULT 'Piece',
  `quantity` int(10) unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES
(1,1,5,'Chargers','Shivam\'s 45W GaN Super Fast PD Charger','SHV-CHG-045','Piece',10,499.00,4990.00,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(2,1,7,'Cables','Shivam\'s 65W Braided Type-C to Type-C Cable','SHV-CBL-065','Piece',20,89.00,1780.00,1,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `shop_name` varchar(160) DEFAULT NULL,
  `mobile` varchar(25) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `order_notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `price_authorized` tinyint(1) NOT NULL DEFAULT 0,
  `total_items` int(10) unsigned NOT NULL DEFAULT 0,
  `total_quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'Pending',
  `pdf_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_status_index` (`status`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES
(1,'SHV-20261201-0001',2,'Rajesh Sharma','Shree Ganesh Mobile World','9811111111','retailer@shivams.in','Shop 22, Star Mobile Market, Station Road','Pune','Maharashtra','411001','Please pack in master carton with GST bill.',NULL,1,2,30,6770.00,0.00,6770.00,'Confirmed',NULL,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `price_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `price_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `price_visible` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `price_groups_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `price_groups` WRITE;
/*!40000 ALTER TABLE `price_groups` DISABLE KEYS */;
INSERT INTO `price_groups` VALUES
(1,'01','SHIVAMS ALL ACCESSORIES','shivams-all-accessories','Complete range of Chargers, Earphones, Neckbands, Cables, Powerbanks & Mobile Accessories.','uploads/banners/hero-nb30.jpg',0,1,1,'2026-12-01 04:08:02','2026-12-01 04:08:02'),
(2,'02','SHIVAMS RUNNING SCHEMES','shivams-running-schemes','Special dealer schemes, new launches, and high-margin bulk combo offers.','uploads/banners/hero-eb30.jpg',0,2,1,'2026-12-01 04:08:02','2026-12-01 04:08:02'),
(3,'03','SHIVAMS BATTERY','shivams-battery','High-capacity mobile replacement batteries with dual IC protection.','uploads/categories/cat-batteries.png',0,3,1,'2026-12-01 04:08:02','2026-12-01 04:08:02');
/*!40000 ALTER TABLE `price_groups` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `product_import_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_import_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `import_batch_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `action_type` varchar(20) NOT NULL DEFAULT 'update',
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`new_data`)),
  `old_price` decimal(12,2) DEFAULT NULL,
  `new_price` decimal(12,2) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_import_items_import_batch_id_foreign` (`import_batch_id`),
  KEY `product_import_items_product_id_foreign` (`product_id`),
  KEY `product_import_items_reviewed_by_foreign` (`reviewed_by`),
  KEY `product_import_items_sku_index` (`sku`),
  CONSTRAINT `product_import_items_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_import_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_import_items_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_import_items` WRITE;
/*!40000 ALTER TABLE `product_import_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_import_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `product_update_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_update_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `import_batch_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `action` varchar(40) NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_update_logs_product_id_foreign` (`product_id`),
  KEY `product_update_logs_import_batch_id_foreign` (`import_batch_id`),
  KEY `product_update_logs_user_id_foreign` (`user_id`),
  KEY `product_update_logs_sku_index` (`sku`),
  CONSTRAINT `product_update_logs_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_update_logs_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_update_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_update_logs` WRITE;
/*!40000 ALTER TABLE `product_update_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_update_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `price_group_id` bigint(20) unsigned DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `short_description` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `mrp` decimal(12,2) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `min_order_qty` int(11) NOT NULL DEFAULT 1,
  `unit` varchar(40) NOT NULL DEFAULT 'Piece',
  `image` varchar(255) DEFAULT NULL,
  `gallery` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gallery`)),
  `specifications` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`specifications`)),
  `is_new_launch` tinyint(1) NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_price_group_id_foreign` (`price_group_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_price_group_id_foreign` FOREIGN KEY (`price_group_id`) REFERENCES `price_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,1,1,'SHV-TWS-001','Shivam\'s SH-EB30 Tune TWS Earbuds','shivams-airpro-anc-earbuds-tws','220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit.','220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',699.00,1999.00,180,2,'Piece','uploads/products/prod-sh-eb30.jpg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(2,1,1,'SHV-TWS-002','Shivam\'s Sonic AirPods Lite TWS','shivams-sonic-airpods-lite-tws','Bluetooth 5.3 instant pairing, punchy bass drivers, compact pocket case.','Bluetooth 5.3 instant pairing, punchy bass drivers, compact pocket case. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',449.00,1299.00,240,5,'Piece','uploads/products/prod-tws-air.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(3,2,1,'SHV-NB-101','Shivam\'s SH-NB30 Dolby Wireless Neckband','shivams-bassband-x1-wireless-neckband','250 Hour standby, Dolby sound experience, magnetic earbuds, lightweight comfort.','250 Hour standby, Dolby sound experience, magnetic earbuds, lightweight comfort. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',349.00,999.00,320,5,'Piece','uploads/products/prod-sh-nb30.jpg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(4,2,1,'SHV-NB-102','Shivam\'s SH-NB25 Touch Fingerprint Neckband','shivams-prosport-dual-pairing-neckband','250 Hour standby, Voice Changer, Vibration alert, Fingerprint touch control.','250 Hour standby, Voice Changer, Vibration alert, Fingerprint touch control. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',419.00,1199.00,150,5,'Piece','uploads/products/prod-sh-nb25.jpg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(5,3,1,'SHV-CHG-045','Shivam\'s 45W GaN Super Fast PD Charger','shivams-45w-gan-super-fast-pd-charger','PPS + PD 3.0 fast charging with Type-C cable included, BIS certified.','PPS + PD 3.0 fast charging with Type-C cable included, BIS certified. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',499.00,1499.00,400,5,'Piece','uploads/products/prod-charger-45w.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(6,3,1,'SHV-CHG-020','Shivam\'s 20W QC 3.0 Compact Wall Adapter','shivams-20w-qc-30-compact-wall-adapter','Dual output USB-A + Type-C PD with smart IC surge protection.','Dual output USB-A + Type-C PD with smart IC surge protection. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',215.00,699.00,550,10,'Piece','uploads/products/prod-charger-20w.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(7,4,1,'SHV-CBL-065','Shivam\'s 65W Braided Type-C to Type-C Cable','shivams-65w-braided-type-c-cable','1.2m tangle-free nylon braided cord, 10,000+ bend tested, 480Mbps sync.','1.2m tangle-free nylon braided cord, 10,000+ bend tested, 480Mbps sync. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',89.00,349.00,900,10,'Piece','uploads/products/prod-cable-typec.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(8,4,2,'SHV-CBL-3IN1','Shivam\'s 3-in-1 Heavy Duty Fast Charging Cable','shivams-3-in-1-heavy-duty-cable','Micro USB + Type-C + Lightning connectors in one durable 1.2m cable.','Micro USB + Type-C + Lightning connectors in one durable 1.2m cable. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',115.00,399.00,620,10,'Piece','uploads/products/prod-cable-3in1.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(9,5,1,'SHV-PB-10K','Shivam\'s 10000mAh 22.5W Slim PD Powerbank','shivams-10000mah-22-5w-slim-pd-powerbank','Lithium polymer cell, dual USB + Type-C bidirectional fast charging.','Lithium polymer cell, dual USB + Type-C bidirectional fast charging. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',649.00,1799.00,210,2,'Piece','uploads/products/prod-pb-10k.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(10,5,2,'SHV-PB-20K','Shivam\'s 20000mAh Mega Powerbank LED Display','shivams-20000mah-mega-powerbank-led','Digital battery percentage display, 3-device simultaneous fast charge.','Digital battery percentage display, 3-device simultaneous fast charge. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',989.00,2499.00,130,2,'Piece','uploads/products/prod-pb-20k.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(11,6,3,'SHV-BAT-500','Shivam\'s High-Capacity Mobile Replacement Battery','shivams-high-capacity-mobile-battery','True-rated lithium-ion battery with dual IC overcharge protection.','True-rated lithium-ion battery with dual IC overcharge protection. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',240.00,599.00,340,5,'Piece','uploads/products/prod-battery-uni.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(12,6,3,'SHV-BAT-600','Shivam\'s Ultra-Power 4500mAh Smartphone Battery','shivams-ultra-power-4500mah-battery','Zero-cycle A+ Li-Polymer cell for long backup and fast charging.','Zero-cycle A+ Li-Polymer cell for long backup and fast charging. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',295.00,699.00,280,5,'Piece','uploads/products/prod-battery-uni.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(13,7,1,'SHV-SD-128','Shivam\'s 128GB Class 10 UHS-I microSD Card','shivams-128gb-class10-microsd-card','Up to 100MB/s read speed, waterproof & shockproof for phones & cameras.','Up to 100MB/s read speed, waterproof & shockproof for phones & cameras. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',480.00,1199.00,260,5,'Piece','uploads/products/prod-sd-128.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(14,8,1,'SHV-STD-360','Shivam\'s 360° Rotating Metal Desk Mobile Stand','shivams-360-metal-desk-mobile-stand','Foldable carbon-steel base with anti-slip silicone grip for phones & tablets.','Foldable carbon-steel base with anti-slip silicone grip for phones & tablets. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',145.00,499.00,420,5,'Piece','uploads/products/prod-stand-alu.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',1,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(15,9,2,'SHV-CAR-MNT','Shivam\'s Gravity Lock Dashboard Car Phone Mount','shivams-gravity-lock-car-phone-mount','Strong suction cup + AC vent clip with 360-degree ball joint rotation.','Strong suction cup + AC vent clip with 360-degree ball joint rotation. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',179.00,549.00,290,5,'Piece','uploads/products/prod-car-mount-v2.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,0,1,'2026-12-01 04:08:03','2026-12-01 04:08:03'),
(16,9,1,'SHV-CAR-48W','Shivam\'s 48W Metal Dual-Port PD Car Charger','shivams-48w-metal-dual-port-car-charger','Aluminum alloy body, 30W Type-C PD + 18W QC 3.0 fast car charging.','Aluminum alloy body, 30W Type-C PD + 18W QC 3.0 fast car charging. Designed for Indian retail counters and wholesale distribution with Shivam\'s quality assurance and easy replacement support.',225.00,649.00,310,5,'Piece','uploads/products/prod-car-charger.svg',NULL,'{\"Brand\":\"Shivam\'s\",\"Warranty\":\"6 Months Replacement\",\"Packaging\":\"Retail Box Packed\",\"Origin\":\"India Tested & Packed\"}',0,1,1,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `reels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `video_type` varchar(30) NOT NULL DEFAULT 'upload',
  `video_url` varchar(500) DEFAULT NULL,
  `video_file` varchar(255) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reels_product_id_foreign` (`product_id`),
  CONSTRAINT `reels_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `reels` WRITE;
/*!40000 ALTER TABLE `reels` DISABLE KEYS */;
INSERT INTO `reels` VALUES
(1,'SH-NB30 Dolby Wireless Neckband','250H Standby • Dolby Audio Experience','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-1.mp4','uploads/products/prod-sh-nb30.jpg',3,1,1,'2026-12-01 04:08:02','2026-12-01 04:08:03'),
(2,'SH-EB30 Tune TWS Earbuds','24H Playback • Clear Voice Calls','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-2.mp4','uploads/products/prod-sh-eb30.jpg',1,2,1,'2026-12-01 04:08:02','2026-12-01 04:08:03'),
(3,'SH-NB25 Touch Fingerprint Neckband','Fingerprint Control • Vibration Alert','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-3.mp4','uploads/products/prod-sh-nb25.jpg',4,3,1,'2026-12-01 04:08:02','2026-12-01 04:08:03'),
(4,'Dolby Studio Neckband Showcase','Stable Wireless Connection • Magnetic Buds','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-4-v2.mp4','uploads/banners/hero-nb30.jpg',3,4,1,'2026-12-01 04:08:02','2026-12-01 04:08:03'),
(5,'Tune TWS Series Launching Highlights','220H Standby • Since 2002','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-5-v2.mp4','uploads/banners/hero-eb30.jpg',1,5,1,'2026-12-01 04:08:02','2026-12-01 04:08:03'),
(6,'Shivam\'s Pan India Wholesale Supply','Best Dealer Margins & Fast Dispatch','upload','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','uploads/reels/shivams-reel-6.mp4','uploads/settings/shivams-logo.jpg',NULL,6,1,'2026-12-01 04:08:02','2026-12-01 04:08:02');
/*!40000 ALTER TABLE `reels` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES
(1,'contact_phone','+91 70705 21111, +91 89870 17699','contact','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(2,'contact_email','shivamsglobe@gmail.com','contact','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(3,'contact_address','A.N Road Dukh Harni Mandir Gaya 823001','contact','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(4,'business_hours','10:00 AM To 9:00 PM','contact','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(5,'gst_info','GSTIN: 10ABCCS5349C1ZT • Pan India Wholesale Supply','contact','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(6,'whatsapp_number','918987017699','social','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(7,'instagram_url','https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==','social','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(8,'whatsapp_channel_url','https://whatsapp.com/channel/0029Vb1Of2q60eBmKXdVMR0x','social','2026-12-01 04:08:02','2026-12-01 04:08:02'),
(9,'site_name','Shivam\'s','branding','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(10,'site_tagline','Mobile Accessories • High-Quality • Reliable • Affordable','branding','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(11,'site_logo','uploads/settings/shivams-logo.jpg','branding','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(12,'whatsapp_prefill','Hello Shivam\'s Team, I would like to inquire about wholesale/retail mobile accessories & price access.','social','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(13,'show_floating_social','1','social','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(14,'price_visibility_mode','category_toggle','pricing','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(15,'allow_orders_without_price_access','1','pricing','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(16,'currency_symbol','₹','pricing','2026-12-01 04:08:03','2026-12-01 04:08:03'),
(17,'footer_about','Shivam\'s is a trusted Indian mobile accessories brand delivering high-performance chargers, braided cables, TWS earbuds, powerbanks, and retail bulk solutions nationwide.','branding','2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `mobile` varchar(25) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'customer',
  `shop_name` varchar(160) DEFAULT NULL,
  `business_type` varchar(40) NOT NULL DEFAULT 'retailer',
  `gst_number` varchar(40) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `price_access` tinyint(1) NOT NULL DEFAULT 0,
  `price_access_requested_at` timestamp NULL DEFAULT NULL,
  `price_access_note` text DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_mobile_unique` (`mobile`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Shivam Admin','admin@shivams.in','7070521111',NULL,'$2y$12$gbBoTVcoFg.qGlYpiM.p1u5Sc1EmYIylwQbsmTJ0Ei5O9liaBZa5W','admin','Shivam\'s Head Office','wholesaler',NULL,NULL,'Gaya','Bihar','823001',1,1,NULL,NULL,NULL,'2026-12-01 04:08:02','2026-12-01 04:08:02'),
(2,'Rajesh Sharma','retailer@shivams.in','9811111111',NULL,'$2y$12$.9fzz4vJCrl.a8DovS5icuv/7nhu.WYVpL3Zvsx2YpKXWg9cK1cmC','customer','Shree Ganesh Mobile World','retailer','27AABCS1429B1Z5','Shop 22, Star Mobile Market, Station Road','Pune','Maharashtra','411001',1,1,NULL,NULL,NULL,'2026-12-01 04:08:02','2026-12-01 04:08:02'),
(3,'Vikram Patel','dealer@shivams.in','9822222222',NULL,'$2y$12$Mt1ltvIzDuXDTn5GYb5MTudZYcL/YRtEziNvip1m0psNXOYa7Sg9.','customer','Metro Telecom Hub','wholesaler',NULL,'45 Relief Road, Near City Arcade','Ahmedabad','Gujarat','380001',1,0,'2026-12-01 01:08:03','Wholesaler looking for bulk chargers and Type-C cables pricing.',NULL,'2026-12-01 04:08:03','2026-12-01 04:08:03');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `wholesale_inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wholesale_inquiries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `shop_name` varchar(160) DEFAULT NULL,
  `mobile` varchar(25) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `business_type` varchar(40) NOT NULL DEFAULT 'retailer',
  `city` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wholesale_inquiries_user_id_foreign` (`user_id`),
  CONSTRAINT `wholesale_inquiries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wholesale_inquiries` WRITE;
/*!40000 ALTER TABLE `wholesale_inquiries` DISABLE KEYS */;
/*!40000 ALTER TABLE `wholesale_inquiries` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

