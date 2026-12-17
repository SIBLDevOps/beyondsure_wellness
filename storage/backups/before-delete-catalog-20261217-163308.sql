-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: beyondsure_wellness
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_free` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Wellness','wellness',0,'2026-11-17 06:31:40','2026-11-17 06:31:40'),(2,'Wellness Syrup','wellness-syrup',0,'2026-12-06 01:19:54','2026-12-06 01:19:54'),(3,'Roll-On','roll-on',0,'2026-12-06 01:19:54','2026-12-17 05:29:33'),(4,'Herbal Tea','herbal-tea',0,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(5,'Complimentary Services','complimentary',1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(6,'Insurance','insurance',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(7,'Ayurveda','ayurveda',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(8,'Wellness Assist','wellness-assist',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(9,'Dental Cover','dental-cover',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(10,'HealthCare - 3','healthcare-3',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(11,'Healthcare Consult','healthcare-consult',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(12,'Life & Hospicash Insurance','life-hospicash-insurance',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(13,'RSA Assist','rsa-assist',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(14,'Digital','digital',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(15,'Dental Insurance (Voluntary)','dental-insurance-voluntary',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(16,'Diagnostic','diagnostic',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(17,'Fitness','fitness',0,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(18,'Free Add-on','free-add-on',1,'2026-12-17 05:29:33','2026-12-17 05:29:33'),(19,'Herb Tantra','herb-tantra',0,'2026-12-17 05:29:33','2026-12-17 05:29:33');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `cost_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sell_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gst_pct` decimal(5,2) DEFAULT NULL,
  `benefit_group` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usage_limit` int unsigned DEFAULT NULL,
  `usage_period` enum('year','month','lifetime') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=86 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'Immunity Booster','IMM-001','Daily immunity support with herbal extracts. One month pack.',500.00,1200.00,12.00,NULL,NULL,NULL,1,'2026-11-17 06:31:40','2026-11-17 06:31:40'),(2,1,'Joint Care','JNT-001','Supports joint comfort and mobility. One month pack.',700.00,1800.00,12.00,NULL,NULL,NULL,1,'2026-11-17 06:31:40','2026-11-17 06:31:40'),(3,1,'Daily Detox','DTX-001','Gentle daily detox blend for better digestion. One month pack.',400.00,1000.00,12.00,NULL,NULL,NULL,1,'2026-11-17 06:31:40','2026-11-17 06:31:40'),(4,2,'Immunity Wellness Syrup 200ml','SYR-001',NULL,150.00,300.00,NULL,NULL,NULL,NULL,1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(5,3,'Pain Relief Roll-on','ROL-001',NULL,80.00,200.00,NULL,NULL,NULL,NULL,1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(6,4,'Herbal Detox Tea Box','TEA-001',NULL,50.00,150.00,NULL,NULL,NULL,NULL,1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(7,5,'Doctor Teleconsultation','BEN-TELE',NULL,0.00,0.00,NULL,'Health & Digital Care',2,'year',1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(8,5,'Roadside Assistance','BEN-ROAD',NULL,0.00,0.00,NULL,'Roadside & Emergency Assistance',2,'year',1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(9,5,'Pharmacy Discount Card','BEN-DISC',NULL,0.00,0.00,NULL,'Everyday Discounts',NULL,NULL,1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(10,5,'Personal Accident Cover','BEN-PA',NULL,0.00,0.00,NULL,'Protection Cover',NULL,NULL,1,'2026-12-06 01:19:55','2026-12-06 01:19:55'),(11,11,'AI Face Scan','HCC-AI','AI-powered face scanner that measures your wellbeing score.',10.00,50.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(12,11,'GP Teleconsultation','HCC-GP','Video/phone consultation with a general physician for common illnesses, advice and prescriptions.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(13,11,'Specialist Consultation','HCC-SPL','Teleconsultation with a specialist doctor for focused diagnosis and treatment advice.',500.00,1250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(14,11,'Dental Consultation','HCC-DEN','Consultation with a dental professional for oral health concerns and treatment guidance.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(15,11,'Mental Wellness Session','HCC-MW','One-on-one session with a qualified counsellor for stress, anxiety and emotional wellbeing.',250.00,625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(16,11,'Nutrition Consultation','HCC-NUT','Personalised diet and nutrition consultation with a qualified nutritionist.',250.00,625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(17,11,'Second Medical Opinion','HCC-SMO','Expert review of an existing diagnosis or treatment plan by a specialist before major decisions.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(18,6,'Group Personal Accident: 1 Lakh SI','GPA-1L','Group personal accident cover with Rs.1 lakh sum insured against accidental death and disability.',25.00,62.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(19,6,'Group Personal Accident: 3 Lakh SI','GPA-3L','Group personal accident cover with Rs.3 lakh sum insured against accidental death and disability.',75.00,187.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(20,6,'Group Personal Accident: 5 Lakh SI','GPA-5L','Group personal accident cover with Rs.5 lakh sum insured against accidental death and disability.',125.00,312.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(21,6,'Hospicash','INS-HOSP','Hospital daily cash cover: fixed cash payout for each day of hospitalisation to ease out-of-pocket costs.',110.00,275.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(22,6,'Critical Illness Cover: 1Lakh SI','CIC-1L','Critical illness cover: Rs.1 lakh lump-sum payout on diagnosis of a listed critical illness.',80.00,200.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(23,9,'Dental Wallet Rs.1,000','DWL-1K','Prepaid dental wallet of Rs.1,000 for dental treatments and care.',49.00,122.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(24,9,'Dental Wallet Rs.3,000','DWL-3K','Prepaid dental wallet of Rs.3,000 for dental treatments and care.',99.00,247.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(25,9,'Dental Wallet Rs.6,000','DWL-6K','Prepaid dental wallet of Rs.6,000 for dental treatments and care.',299.00,747.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(26,9,'Dental Wallet Rs.8,000','DWL-8K','Prepaid dental wallet of Rs.8,000 for dental treatments and care.',359.00,897.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(27,9,'Dental Wallet Rs.10,000','DWL-10K','Prepaid dental wallet of Rs.10,000 for dental treatments and care.',450.00,1125.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(28,15,'Dental Insurance (Voluntary) - Individual Rs.30,000 SI','DNV-IND-30K','Voluntary dental insurance for one individual with Rs.30,000 sum insured.',8610.00,21525.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(29,15,'Dental Insurance (Voluntary) - Individual Rs.50,000 SI','DNV-IND-50K','Voluntary dental insurance for one individual with Rs.50,000 sum insured.',11545.00,28862.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(30,15,'Dental Insurance (Voluntary) - Family Rs.20,000 SI','DNV-FAM-20K','Voluntary dental insurance for a family with Rs.20,000 sum insured.',7140.00,17850.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(31,15,'Dental Insurance (Voluntary) - Family Rs.50,000 SI','DNV-FAM-50K','Voluntary dental insurance for a family with Rs.50,000 sum insured.',10385.00,25962.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(32,15,'Dental Insurance (Voluntary) - Family Rs.75,000 SI','DNV-FAM-75K','Voluntary dental insurance for a family with Rs.75,000 sum insured.',17945.00,44862.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(33,16,'Diagnostic - Mini Package (57 tests)','DIAG-MINI','Entry-level preventive health check covering 57 tests.',675.00,1687.50,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(34,16,'Diagnostic - Package 1','DIAG-P1','Basic preventive health check package (Package 1).',900.00,2250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(35,16,'Diagnostic - Package 2','DIAG-P2','Basic preventive health check package (Package 2).',880.00,2200.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(36,16,'Diagnostic - Package 3 Male','DIAG-P3-M','Mid-tier comprehensive health check package (Package 3) designed for men.',1700.00,4250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(37,16,'Diagnostic - Package 3 Female','DIAG-P3-F','Mid-tier comprehensive health check package (Package 3) designed for women.',1850.00,4625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(38,16,'Diagnostic - Package 4 Male','DIAG-P4-M','Mid-tier comprehensive health check package (Package 4) designed for men.',1380.00,3450.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(39,16,'Diagnostic - Package 4 Female','DIAG-P4-F','Mid-tier comprehensive health check package (Package 4) designed for women.',1640.00,4100.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(40,16,'Diagnostic - Package 5 Male','DIAG-P5-M','Premium, most comprehensive full-body health check package (Package 5) for men.',4600.00,11500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(41,16,'Diagnostic - Package 5 Female','DIAG-P5-F','Premium, most comprehensive full-body health check package (Package 5) for women.',5000.00,12500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(42,17,'Cult Home - Quarterly','FIT-CULT-Q','Cult Home fitness membership for 3 months: at-home workout sessions.',200.00,500.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(43,17,'Cult Home - Half Yearly','FIT-CULT-H','Cult Home fitness membership for 6 months: at-home workout sessions.',270.00,675.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(44,17,'Cult Home - Yearly','FIT-CULT-Y','Cult Home fitness membership for 12 months: at-home workout sessions.',425.00,1062.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(45,17,'Fitness Pass - 3 Months (from)','FIT-PASS-3M','3-month fitness centre access pass; starting price, final rate varies by city and centre.',3390.00,8475.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(46,17,'Fitness Pass - 6 Months (from)','FIT-PASS-6M','6-month fitness centre access pass; starting price, final rate varies by city and centre.',4873.00,12182.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(47,17,'Fitness Pass - 12 Months (from)','FIT-PASS-12M','12-month fitness centre access pass; starting price, final rate varies by city and centre.',6568.00,16420.00,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(48,18,'Lab Test Discount','FREE-LAB','Complimentary discount on diagnostic lab tests booked through the platform.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(49,18,'Medicine Discount','FREE-MED','Complimentary discount on medicines ordered through the platform.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(50,18,'Personal Health Record','FREE-PHR','Complimentary digital health locker to store reports, prescriptions and medical history in one place.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(51,18,'Family Member Add-on','FREE-FAM','Complimentary option to extend benefits to additional family members.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(52,18,'Emergency Assistance','FREE-EMG','Complimentary emergency assistance support for medical emergencies.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(53,18,'Annual Health Report','FREE-AHR','Complimentary annual summary report of the member\'s health records and activity.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(54,18,'Fitness Discount','FREE-FIT','Complimentary discount on fitness memberships and passes.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(55,7,'Vitanora Multivitamin Syrup','AYU-SYR-01','Ayurvedic multivitamin syrup for daily nutrition, energy and general wellness.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(56,7,'Enzora Digestive Enzyme Syrup','AYU-SYR-02','Ayurvedic digestive enzyme syrup to support digestion and gut comfort.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(57,7,'Livnora Liver Wellness Syrup','AYU-SYR-03','Ayurvedic syrup to support liver health and detox.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(58,7,'Narivya Women\'s Wellness Syrup','AYU-SYR-04','Ayurvedic wellness syrup formulated for women\'s health and hormonal balance.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(59,7,'Pachiva Digestive Wellness Syrup','AYU-SYR-05','Ayurvedic syrup for digestive wellness, relief from indigestion and acidity.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(60,7,'Imunara - Immunity Syrup','AYU-SYR-06','Ayurvedic immunity syrup to build natural resistance and everyday defence.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(61,7,'Seabuckthorn','AYU-SYR-07','Seabuckthorn-based Ayurvedic wellness syrup for immunity and antioxidant support.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(62,7,'Advance Pachiva Digestive Wellness Syrup','AYU-SYR-08','Advanced-formula Pachiva syrup for stronger digestive wellness support.',100.00,250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(63,3,'Migraine Go Headache Roll-On','ROL-01','Herbal roll-on for quick, on-the-go relief from migraine and headache.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(64,3,'No Congest Sinus Relief Roll-On','ROL-02','Herbal roll-on for sinus relief and easier breathing.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(65,3,'Cramp Aid Menstrual Roll-On','ROL-03','Herbal roll-on for relief from menstrual cramps.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(66,3,'Calm Down Roll-On','ROL-04','Herbal roll-on to calm the mind and ease stress.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(67,3,'Tummy kiss roll on for kids 9 ml','ROL-05','9 ml gentle herbal roll-on for kids\' tummy discomfort.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(68,3,'Travel ease motion sickness roll on 9ml','ROL-06','9 ml herbal roll-on for relief from motion sickness and nausea during travel.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(69,3,'Zzznooze Roll On For Better Sleep','ROL-07','Herbal roll-on to relax the mind and support better sleep.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(70,3,'No Congest Junior Roll On','ROL-08','Gentle herbal roll-on for kids\' nasal congestion and blocked nose.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(71,4,'Throat Care Herbal Tea','TEA-01','Herbal tea blend to soothe throat irritation and support throat comfort.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(72,4,'Digest Well Herbal Tea','TEA-02','Herbal tea blend to aid digestion and reduce bloating.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(73,4,'Cramp Aid Herbal Tea','TEA-03','Herbal tea blend to ease menstrual cramps and period discomfort.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(74,4,'Calm Down Herbal Tea','TEA-04','Herbal tea blend to calm the mind and relieve stress.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(75,4,'Sleep Buddy Herbal Tea','TEA-05','Herbal tea blend to relax the mind and support restful sleep.',120.00,300.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(76,19,'Migraine Relief Kit','HT-MRK','Herb Tantra herbal kit for migraine relief.',500.00,1250.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(77,19,'Period Comfort Combo Kit','HT-PCK','Herb Tantra combo kit for menstrual comfort and period relief.',270.00,675.00,0.05,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(78,8,'Across Assist - Wellness Plan 2','ASST-WEL-2','Wellness plan bundling 24x7 unlimited doctor consultation, pharmacy and diagnostic discounts, 2 nutrition sessions, plus complimentary accident, accidental hospitalisation and Hospicash cover.',239.00,597.50,0.18,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(79,18,'24x7 Doctor Consultation - Unlimited','ASST-WEL-2-01','Unlimited 24x7 doctor consultations as part of the Wellness Plan 2.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(80,18,'Prescribed Pharmacy Delivery - upto 15% off','ASST-WEL-2-02','Prescribed medicines delivered at home with up to 15% discount.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(81,18,'Prescribed Discount Diagnostic - upto 30% off','ASST-WEL-2-03','Up to 30% discount on prescribed diagnostic tests.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(82,18,'Nutrition Session -  2','ASST-WEL-2-04','2 nutrition consultation sessions per plan.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(83,18,'Complimentary Accidental Hospitalization - 2 Lakh','ASST-WEL-2-05','Complimentary accidental hospitalisation cover with Rs.2 lakh sum insured.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(84,18,'Complimentary Personal Accident - 1 Lakhs','ASST-WEL-2-06','Complimentary personal accident cover with Rs.1 lakh sum insured.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13'),(85,18,'Complimentary Hospicash','ASST-WEL-2-07','Complimentary Hospicash: daily cash benefit for each day of hospitalisation.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:30:13','2026-12-17 05:30:13');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(12,2) NOT NULL,
  `bv` decimal(12,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `region_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`),
  KEY `plans_region_id_foreign` (`region_id`),
  CONSTRAINT `plans_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plans`
--

LOCK TABLES `plans` WRITE;
/*!40000 ALTER TABLE `plans` DISABLE KEYS */;
INSERT INTO `plans` VALUES (1,'Wellness Starter','wellness-starter','Everything you need to begin: immunity and detox for one month.',2500.00,1000.00,1,'2026-11-17 06:31:40','2026-11-17 06:31:40',1),(2,'Family Wellness','family-wellness','A fuller month for the whole family: double immunity plus joint care.',5000.00,2000.00,1,'2026-11-17 06:31:40','2026-11-17 06:31:40',1),(3,'Premium Wellness','premium-wellness','The complete programme: immunity, joint care and detox, in larger quantities.',10000.00,4000.00,1,'2026-11-17 06:31:40','2026-11-17 06:31:40',1),(4,'Essential','essential','Essential wellness bundle — 4 syrup / 1 roll-on / 1 tea, plus complimentary benefits.',2000.00,800.00,1,'2026-12-06 01:19:55','2026-12-06 01:19:55',NULL),(5,'Plus','plus','Plus wellness bundle — 6 syrup / 2 roll-on / 2 tea, plus complimentary benefits.',3500.00,1400.00,1,'2026-12-06 01:19:55','2026-12-06 01:19:55',NULL),(6,'Prime','prime','Prime wellness bundle — 8 syrup / 3 roll-on / 3 tea, plus complimentary benefits.',6000.00,2400.00,1,'2026-12-06 01:19:55','2026-12-06 01:19:55',NULL),(7,'Elite','elite','Elite wellness bundle — 8 syrup / 6 roll-on / 4 tea, plus complimentary benefits.',10000.00,4000.00,1,'2026-12-06 01:19:55','2026-12-06 01:19:55',NULL);
/*!40000 ALTER TABLE `plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_products`
--

DROP TABLE IF EXISTS `plan_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plan_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_products_plan_id_product_id_unique` (`plan_id`,`product_id`),
  KEY `plan_products_product_id_foreign` (`product_id`),
  CONSTRAINT `plan_products_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `plan_products_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_products`
--

LOCK TABLES `plan_products` WRITE;
/*!40000 ALTER TABLE `plan_products` DISABLE KEYS */;
INSERT INTO `plan_products` VALUES (1,1,1,1,NULL,NULL),(2,1,3,1,NULL,NULL),(3,2,1,2,NULL,NULL),(4,2,2,1,NULL,NULL),(5,3,1,3,NULL,NULL),(6,3,2,2,NULL,NULL),(7,3,3,2,NULL,NULL),(8,4,4,4,NULL,NULL),(9,4,5,1,NULL,NULL),(10,4,6,1,NULL,NULL),(11,5,4,6,NULL,NULL),(12,5,5,2,NULL,NULL),(13,5,6,2,NULL,NULL),(14,6,4,8,NULL,NULL),(15,6,5,3,NULL,NULL),(16,6,6,3,NULL,NULL),(17,7,4,8,NULL,NULL),(18,7,5,6,NULL,NULL),(19,7,6,4,NULL,NULL);
/*!40000 ALTER TABLE `plan_products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `taxable_amount` decimal(12,2) DEFAULT NULL,
  `gst_amount` decimal(12,2) DEFAULT NULL,
  `bv` decimal(12,2) NOT NULL,
  `billing_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `razorpay_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending_payment','paid','settled','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_payment',
  `is_repurchase` tinyint(1) NOT NULL DEFAULT '0',
  `cycle_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `invoice_number` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_code_unique` (`order_code`),
  UNIQUE KEY `orders_invoice_number_unique` (`invoice_number`),
  KEY `orders_member_id_foreign` (`member_id`),
  KEY `orders_plan_id_foreign` (`plan_id`),
  KEY `orders_cycle_id_foreign` (`cycle_id`),
  CONSTRAINT `orders_cycle_id_foreign` FOREIGN KEY (`cycle_id`) REFERENCES `cycles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `orders_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'ORD-LVPGJY0I',1,1,2800.00,2500.00,300.00,1000.00,'Tejas Jain',NULL,'9999999999',NULL,'order_U1EfzIoQScSWCU','paid',0,NULL,'2026-11-17 06:33:39','2026-11-17 06:34:19','INV/2026-27/00001','2026-11-17'),(2,'ORD-DVWYBB7A',2,1,2800.00,2500.00,300.00,1000.00,'ZYX','t@gmail.com','8765432111',NULL,'order_U1EiCK8pE1NWpg','paid',0,NULL,'2026-11-17 06:35:44','2026-11-17 06:36:14','INV/2026-27/00002','2026-11-17'),(3,'ORD-UVT1U0GR',3,1,2800.00,2500.00,300.00,1000.00,'direct','d@gmail.com','7654321234',NULL,'order_U1EjnTilgE2Lh1','paid',0,NULL,'2026-11-17 06:37:15','2026-11-17 06:37:43','INV/2026-27/00003','2026-11-17'),(4,'ORD-35GECYWB',4,1,2800.00,2500.00,300.00,1000.00,'petpet','p@gmail.com','9876567898',NULL,'order_U1Ewi9OAjeKpaG','paid',0,NULL,'2026-11-17 06:49:21','2026-11-17 06:50:12','INV/2026-27/00004','2026-11-17'),(5,'ORD-XP6CEAJN',5,1,2800.00,2500.00,300.00,1000.00,'tejas sponsor','td@gmail.com','9876543211',NULL,'order_U1F3mSN3wjj9wP','paid',0,NULL,'2026-11-17 06:56:10','2026-11-17 06:56:37','INV/2026-27/00005','2026-11-17');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `method` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank_transfer',
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','verified','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_order_id_foreign` (`order_id`),
  KEY `payments_verified_by_foreign` (`verified_by`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'razorpay','pay_U1EgJpeswH1DJh','verified',NULL,'2026-11-17 06:34:19','2026-11-17 06:34:19','2026-11-17 06:34:19','2026-11-17 06:34:19'),(2,2,'razorpay','pay_U1EiL3x7HH2kuu','verified',NULL,'2026-11-17 06:36:14','2026-11-17 06:36:14','2026-11-17 06:36:14','2026-11-17 06:36:14'),(3,3,'razorpay','pay_U1EjseCzZi4Cx3','verified',NULL,'2026-11-17 06:37:43','2026-11-17 06:37:43','2026-11-17 06:37:43','2026-11-17 06:37:43'),(4,4,'razorpay','pay_U1EwocyRFOjeDp','verified',NULL,'2026-11-17 06:50:12','2026-11-17 06:50:12','2026-11-17 06:50:12','2026-11-17 06:50:12'),(5,5,'razorpay','pay_U1F3rYg5Nx5m0L','verified',NULL,'2026-11-17 06:56:36','2026-11-17 06:56:37','2026-11-17 06:56:37','2026-11-17 06:56:37');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_notes`
--

DROP TABLE IF EXISTS `credit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `credit_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_on` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `taxable_amount` decimal(12,2) NOT NULL,
  `gst_amount` decimal(12,2) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `refund_method` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refund_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refunded_on` date DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_notes_order_id_unique` (`order_id`),
  UNIQUE KEY `credit_notes_number_unique` (`number`),
  KEY `credit_notes_created_by_foreign` (`created_by`),
  CONSTRAINT `credit_notes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credit_notes_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_notes`
--

LOCK TABLES `credit_notes` WRITE;
/*!40000 ALTER TABLE `credit_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ledger_entries`
--

DROP TABLE IF EXISTS `ledger_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ledger_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `source_member_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `cycle_id` bigint unsigned DEFAULT NULL,
  `withdrawal_id` bigint unsigned DEFAULT NULL,
  `type` enum('self','sponsor','matching','rank','withdrawal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ledger_entries_source_member_id_foreign` (`source_member_id`),
  KEY `ledger_entries_order_id_foreign` (`order_id`),
  KEY `ledger_entries_cycle_id_foreign` (`cycle_id`),
  KEY `ledger_entries_member_id_type_index` (`member_id`,`type`),
  KEY `ledger_entries_withdrawal_id_foreign` (`withdrawal_id`),
  CONSTRAINT `ledger_entries_cycle_id_foreign` FOREIGN KEY (`cycle_id`) REFERENCES `cycles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_entries_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ledger_entries_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_entries_source_member_id_foreign` FOREIGN KEY (`source_member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ledger_entries_withdrawal_id_foreign` FOREIGN KEY (`withdrawal_id`) REFERENCES `withdrawals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ledger_entries`
--

LOCK TABLES `ledger_entries` WRITE;
/*!40000 ALTER TABLE `ledger_entries` DISABLE KEYS */;
INSERT INTO `ledger_entries` VALUES (1,1,1,1,NULL,NULL,'self',100.00,'Self income on order ORD-LVPGJY0I','2026-11-17 06:45:45','2026-11-17 06:45:45'),(2,2,2,2,NULL,NULL,'self',100.00,'Self income on order ORD-DVWYBB7A','2026-11-17 06:45:45','2026-11-17 06:45:45'),(3,1,2,2,NULL,NULL,'sponsor',200.00,'Sponsor income on order ORD-DVWYBB7A','2026-11-17 06:45:45','2026-11-17 06:45:45'),(4,3,3,3,NULL,NULL,'self',100.00,'Self income on order ORD-UVT1U0GR','2026-11-17 06:45:45','2026-11-17 06:45:45'),(5,1,3,3,NULL,NULL,'sponsor',200.00,'Sponsor income on order ORD-UVT1U0GR','2026-11-17 06:45:45','2026-11-17 06:45:45'),(6,4,4,4,NULL,NULL,'self',100.00,'Self income on order ORD-35GECYWB','2026-11-17 06:50:12','2026-11-17 06:50:12'),(7,3,4,4,NULL,NULL,'sponsor',200.00,'Sponsor income on order ORD-35GECYWB','2026-11-17 06:50:12','2026-11-17 06:50:12'),(8,5,5,5,NULL,NULL,'self',100.00,'Self income on order ORD-XP6CEAJN','2026-11-17 06:56:37','2026-11-17 06:56:37'),(9,1,5,5,NULL,NULL,'sponsor',200.00,'Sponsor income on order ORD-XP6CEAJN','2026-11-17 06:56:37','2026-11-17 06:56:37');
/*!40000 ALTER TABLE `ledger_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `locked_incomes`
--

DROP TABLE IF EXISTS `locked_incomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `locked_incomes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `source_member_id` bigint unsigned DEFAULT NULL,
  `cycle_id` bigint unsigned DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'matching',
  `level` tinyint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `locked_incomes_source_member_id_foreign` (`source_member_id`),
  KEY `locked_incomes_cycle_id_foreign` (`cycle_id`),
  KEY `locked_incomes_order_id_foreign` (`order_id`),
  KEY `locked_incomes_member_id_type_index` (`member_id`,`type`),
  CONSTRAINT `locked_incomes_cycle_id_foreign` FOREIGN KEY (`cycle_id`) REFERENCES `cycles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `locked_incomes_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `locked_incomes_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `locked_incomes_source_member_id_foreign` FOREIGN KEY (`source_member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `locked_incomes`
--

LOCK TABLES `locked_incomes` WRITE;
/*!40000 ALTER TABLE `locked_incomes` DISABLE KEYS */;
/*!40000 ALTER TABLE `locked_incomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sponsor_id` bigint unsigned DEFAULT NULL,
  `placement_id` bigint unsigned DEFAULT NULL,
  `position` enum('left','right') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rank` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inactive',
  `activated_at` timestamp NULL DEFAULT NULL,
  `bank_account_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_ifsc` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upi_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_verified_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `region_id` bigint unsigned DEFAULT NULL,
  `interested_plan_id` bigint unsigned DEFAULT NULL,
  `email_opt_out` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `members_member_code_unique` (`member_code`),
  UNIQUE KEY `members_phone_unique` (`phone`),
  UNIQUE KEY `members_email_unique` (`email`),
  KEY `members_sponsor_id_foreign` (`sponsor_id`),
  KEY `members_placement_id_foreign` (`placement_id`),
  KEY `members_path_index` (`path`),
  KEY `members_region_id_foreign` (`region_id`),
  KEY `members_interested_plan_id_foreign` (`interested_plan_id`),
  CONSTRAINT `members_interested_plan_id_foreign` FOREIGN KEY (`interested_plan_id`) REFERENCES `plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_placement_id_foreign` FOREIGN KEY (`placement_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_region_id_foreign` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`),
  CONSTRAINT `members_sponsor_id_foreign` FOREIGN KEY (`sponsor_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES (1,'BSUNBPSS','Tejas Jain',NULL,'9999999999',NULL,NULL,NULL,NULL,NULL,'none','active','2026-11-17 06:34:19',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-17 06:32:54','2026-11-17 06:34:19',1,NULL,0),(2,'BSHDQFUZ','ZYX','t@gmail.com','8765432111',NULL,1,1,'left','1.','none','active','2026-11-17 06:36:14',NULL,NULL,NULL,NULL,NULL,'2026-11-17 06:35:44',NULL,NULL,'2026-11-17 06:35:44','2026-11-17 06:36:14',1,1,0),(3,'BSS6OYUZ','direct','d@gmail.com','7654321234',NULL,1,1,'right','1.','none','active','2026-11-17 06:37:43',NULL,NULL,NULL,NULL,NULL,'2026-11-17 06:37:15',NULL,NULL,'2026-11-17 06:37:15','2026-11-17 06:37:43',1,1,0),(4,'BSBT2OFK','petpet','p@gmail.com','9876567898',NULL,3,3,'left','1.3.','none','active','2026-11-17 06:50:12',NULL,NULL,NULL,NULL,NULL,'2026-11-17 06:49:20',NULL,NULL,'2026-11-17 06:49:20','2026-11-17 06:50:12',1,1,0),(5,'BSETYFIT','tejas sponsor','td@gmail.com','9876543211',NULL,1,3,'right','1.3.','none','active','2026-11-17 06:56:37',NULL,NULL,NULL,NULL,NULL,'2026-11-17 06:56:10',NULL,NULL,'2026-11-17 06:56:10','2026-11-17 06:56:37',1,1,0);
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 16:33:08
