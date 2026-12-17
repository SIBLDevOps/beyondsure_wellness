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
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (20,'Insurance','insurance',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(21,'Ayurveda','ayurveda',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(22,'Wellness Assist','wellness-assist',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(23,'Dental Cover','dental-cover',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(24,'HealthCare - 3','healthcare-3',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(25,'Healthcare Consult','healthcare-consult',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(26,'Life & Hospicash Insurance','life-hospicash-insurance',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(27,'RSA Assist','rsa-assist',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(28,'Digital','digital',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(29,'Dental Insurance (Voluntary)','dental-insurance-voluntary',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(30,'Diagnostic','diagnostic',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(31,'Fitness','fitness',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(32,'Free Add-on','free-add-on',1,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(33,'Roll-On','roll-on',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(34,'Herbal Tea','herbal-tea',0,'2026-12-17 05:33:32','2026-12-17 05:33:32'),(35,'Herb Tantra','herb-tantra',0,'2026-12-17 05:33:32','2026-12-17 05:33:32');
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
) ENGINE=InnoDB AUTO_INCREMENT=166 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (86,25,'AI Face Scan','HCC-AI','AI-powered face scanner that measures your wellbeing score.',10.00,50.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(87,25,'GP Teleconsultation','HCC-GP','Video/phone consultation with a general physician for common illnesses, advice and prescriptions.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(88,25,'Specialist Consultation','HCC-SPL','Teleconsultation with a specialist doctor for focused diagnosis and treatment advice.',500.00,1250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(89,25,'Dental Consultation','HCC-DEN','Consultation with a dental professional for oral health concerns and treatment guidance.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(90,25,'Mental Wellness Session','HCC-MW','One-on-one session with a qualified counsellor for stress, anxiety and emotional wellbeing.',250.00,625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(91,25,'Nutrition Consultation','HCC-NUT','Personalised diet and nutrition consultation with a qualified nutritionist.',250.00,625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(92,25,'Second Medical Opinion','HCC-SMO','Expert review of an existing diagnosis or treatment plan by a specialist before major decisions.',200.00,500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(93,20,'Group Personal Accident: 1 Lakh SI','GPA-1L','Group personal accident cover with Rs.1 lakh sum insured against accidental death and disability.',25.00,62.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(94,20,'Group Personal Accident: 3 Lakh SI','GPA-3L','Group personal accident cover with Rs.3 lakh sum insured against accidental death and disability.',75.00,187.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(95,20,'Group Personal Accident: 5 Lakh SI','GPA-5L','Group personal accident cover with Rs.5 lakh sum insured against accidental death and disability.',125.00,312.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(96,20,'Hospicash','INS-HOSP','Hospital daily cash cover: fixed cash payout for each day of hospitalisation to ease out-of-pocket costs.',110.00,275.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(97,20,'Critical Illness Cover: 1Lakh SI','CIC-1L','Critical illness cover: Rs.1 lakh lump-sum payout on diagnosis of a listed critical illness.',80.00,200.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(98,23,'Dental Wallet Rs.1,000','DWL-1K','Prepaid dental wallet of Rs.1,000 for dental treatments and care.',49.00,122.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(99,23,'Dental Wallet Rs.3,000','DWL-3K','Prepaid dental wallet of Rs.3,000 for dental treatments and care.',99.00,247.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(100,23,'Dental Wallet Rs.6,000','DWL-6K','Prepaid dental wallet of Rs.6,000 for dental treatments and care.',299.00,747.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(101,23,'Dental Wallet Rs.8,000','DWL-8K','Prepaid dental wallet of Rs.8,000 for dental treatments and care.',359.00,897.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(102,23,'Dental Wallet Rs.10,000','DWL-10K','Prepaid dental wallet of Rs.10,000 for dental treatments and care.',450.00,1125.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(103,29,'Dental Insurance (Voluntary) - Individual Rs.30,000 SI','DNV-IND-30K','Voluntary dental insurance for one individual with Rs.30,000 sum insured.',8610.00,21525.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(104,29,'Dental Insurance (Voluntary) - Individual Rs.50,000 SI','DNV-IND-50K','Voluntary dental insurance for one individual with Rs.50,000 sum insured.',11545.00,28862.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(105,29,'Dental Insurance (Voluntary) - Family Rs.20,000 SI','DNV-FAM-20K','Voluntary dental insurance for a family with Rs.20,000 sum insured.',7140.00,17850.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(106,29,'Dental Insurance (Voluntary) - Family Rs.50,000 SI','DNV-FAM-50K','Voluntary dental insurance for a family with Rs.50,000 sum insured.',10385.00,25962.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(107,29,'Dental Insurance (Voluntary) - Family Rs.75,000 SI','DNV-FAM-75K','Voluntary dental insurance for a family with Rs.75,000 sum insured.',17945.00,44862.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(108,30,'Diagnostic - Mini Package (57 tests)','DIAG-MINI','Entry-level preventive health check covering 57 tests.',675.00,1687.50,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(109,30,'Diagnostic - Package 1','DIAG-P1','Basic preventive health check package (Package 1).',900.00,2250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(110,30,'Diagnostic - Package 2','DIAG-P2','Basic preventive health check package (Package 2).',880.00,2200.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(111,30,'Diagnostic - Package 3 Male','DIAG-P3-M','Mid-tier comprehensive health check package (Package 3) designed for men.',1700.00,4250.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(112,30,'Diagnostic - Package 3 Female','DIAG-P3-F','Mid-tier comprehensive health check package (Package 3) designed for women.',1850.00,4625.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(113,30,'Diagnostic - Package 4 Male','DIAG-P4-M','Mid-tier comprehensive health check package (Package 4) designed for men.',1380.00,3450.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(114,30,'Diagnostic - Package 4 Female','DIAG-P4-F','Mid-tier comprehensive health check package (Package 4) designed for women.',1640.00,4100.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(115,30,'Diagnostic - Package 5 Male','DIAG-P5-M','Premium, most comprehensive full-body health check package (Package 5) for men.',4600.00,11500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(116,30,'Diagnostic - Package 5 Female','DIAG-P5-F','Premium, most comprehensive full-body health check package (Package 5) for women.',5000.00,12500.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(117,31,'Cult Home - Quarterly','FIT-CULT-Q','Cult Home fitness membership for 3 months: at-home workout sessions.',200.00,500.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(118,31,'Cult Home - Half Yearly','FIT-CULT-H','Cult Home fitness membership for 6 months: at-home workout sessions.',270.00,675.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(119,31,'Cult Home - Yearly','FIT-CULT-Y','Cult Home fitness membership for 12 months: at-home workout sessions.',425.00,1062.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(120,31,'Fitness Pass - 3 Months (from)','FIT-PASS-3M','3-month fitness centre access pass; starting price, final rate varies by city and centre.',3390.00,8475.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(121,31,'Fitness Pass - 6 Months (from)','FIT-PASS-6M','6-month fitness centre access pass; starting price, final rate varies by city and centre.',4873.00,12182.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(122,31,'Fitness Pass - 12 Months (from)','FIT-PASS-12M','12-month fitness centre access pass; starting price, final rate varies by city and centre.',6568.00,16420.00,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(123,32,'Lab Test Discount','FREE-LAB','Complimentary discount on diagnostic lab tests booked through the platform.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(124,32,'Medicine Discount','FREE-MED','Complimentary discount on medicines ordered through the platform.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(125,32,'Personal Health Record','FREE-PHR','Complimentary digital health locker to store reports, prescriptions and medical history in one place.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(126,32,'Family Member Add-on','FREE-FAM','Complimentary option to extend benefits to additional family members.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(127,32,'Emergency Assistance','FREE-EMG','Complimentary emergency assistance support for medical emergencies.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(128,32,'Annual Health Report','FREE-AHR','Complimentary annual summary report of the member\'s health records and activity.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(129,32,'Fitness Discount','FREE-FIT','Complimentary discount on fitness memberships and passes.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(130,21,'Vitanora Multivitamin Syrup','AYU-SYR-01','Ayurvedic multivitamin syrup for daily nutrition, energy and general wellness.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(131,21,'Enzora Digestive Enzyme Syrup','AYU-SYR-02','Ayurvedic digestive enzyme syrup to support digestion and gut comfort.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(132,21,'Livnora Liver Wellness Syrup','AYU-SYR-03','Ayurvedic syrup to support liver health and detox.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(133,21,'Narivya Women\'s Wellness Syrup','AYU-SYR-04','Ayurvedic wellness syrup formulated for women\'s health and hormonal balance.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(134,21,'Pachiva Digestive Wellness Syrup','AYU-SYR-05','Ayurvedic syrup for digestive wellness, relief from indigestion and acidity.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(135,21,'Imunara - Immunity Syrup','AYU-SYR-06','Ayurvedic immunity syrup to build natural resistance and everyday defence.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(136,21,'Seabuckthorn','AYU-SYR-07','Seabuckthorn-based Ayurvedic wellness syrup for immunity and antioxidant support.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(137,21,'Advance Pachiva Digestive Wellness Syrup','AYU-SYR-08','Advanced-formula Pachiva syrup for stronger digestive wellness support.',100.00,250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(138,33,'Migraine Go Headache Roll-On','ROL-01','Herbal roll-on for quick, on-the-go relief from migraine and headache.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(139,33,'No Congest Sinus Relief Roll-On','ROL-02','Herbal roll-on for sinus relief and easier breathing.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(140,33,'Cramp Aid Menstrual Roll-On','ROL-03','Herbal roll-on for relief from menstrual cramps.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(141,33,'Calm Down Roll-On','ROL-04','Herbal roll-on to calm the mind and ease stress.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(142,33,'Tummy kiss roll on for kids 9 ml','ROL-05','9 ml gentle herbal roll-on for kids\' tummy discomfort.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(143,33,'Travel ease motion sickness roll on 9ml','ROL-06','9 ml herbal roll-on for relief from motion sickness and nausea during travel.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(144,33,'Zzznooze Roll On For Better Sleep','ROL-07','Herbal roll-on to relax the mind and support better sleep.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(145,33,'No Congest Junior Roll On','ROL-08','Gentle herbal roll-on for kids\' nasal congestion and blocked nose.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(146,34,'Throat Care Herbal Tea','TEA-01','Herbal tea blend to soothe throat irritation and support throat comfort.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(147,34,'Digest Well Herbal Tea','TEA-02','Herbal tea blend to aid digestion and reduce bloating.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(148,34,'Cramp Aid Herbal Tea','TEA-03','Herbal tea blend to ease menstrual cramps and period discomfort.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(149,34,'Calm Down Herbal Tea','TEA-04','Herbal tea blend to calm the mind and relieve stress.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(150,34,'Sleep Buddy Herbal Tea','TEA-05','Herbal tea blend to relax the mind and support restful sleep.',120.00,300.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(151,35,'Migraine Relief Kit','HT-MRK','Herb Tantra herbal kit for migraine relief.',500.00,1250.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(152,35,'Period Comfort Combo Kit','HT-PCK','Herb Tantra combo kit for menstrual comfort and period relief.',270.00,675.00,5.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(153,22,'Across Assist - Wellness Plan 2','ASST-WEL-2','Wellness plan bundling 24x7 unlimited doctor consultation, pharmacy and diagnostic discounts, 2 nutrition sessions, plus complimentary accident, accidental hospitalisation and Hospicash cover.',239.00,597.50,18.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(154,32,'24x7 Doctor Consultation - Unlimited','ASST-WEL-2-01','Unlimited 24x7 doctor consultations as part of the Wellness Plan 2.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(155,32,'Prescribed Pharmacy Delivery - upto 15% off','ASST-WEL-2-02','Prescribed medicines delivered at home with up to 15% discount.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(156,32,'Prescribed Discount Diagnostic - upto 30% off','ASST-WEL-2-03','Up to 30% discount on prescribed diagnostic tests.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(157,32,'Nutrition Session -  2','ASST-WEL-2-04','2 nutrition consultation sessions per plan.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(158,32,'Complimentary Accidental Hospitalization - 2 Lakh','ASST-WEL-2-05','Complimentary accidental hospitalisation cover with Rs.2 lakh sum insured.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(159,32,'Complimentary Personal Accident - 1 Lakhs','ASST-WEL-2-06','Complimentary personal accident cover with Rs.1 lakh sum insured.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43'),(160,32,'Complimentary Hospicash','ASST-WEL-2-07','Complimentary Hospicash: daily cash benefit for each day of hospitalisation.',0.00,0.00,0.00,NULL,NULL,NULL,1,'2026-12-17 05:33:43','2026-12-17 05:33:43');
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plans`
--

LOCK TABLES `plans` WRITE;
/*!40000 ALTER TABLE `plans` DISABLE KEYS */;
INSERT INTO `plans` VALUES (8,'Essential','essential','Includes 4 Ayurveda syrups, 1 roll-on, 1 herbal tea, Group Personal Accident Rs.1 lakh, Hospicash and Dental Wallet Rs.1,000. Free: lab test discount up to 30%, medicine discount up to 10%, Cult.fit discount up to 30%, Personal Health Record.',2500.00,1000.00,1,'2026-12-17 05:33:54','2026-12-17 05:33:54',1),(9,'Plus','plus','Includes 6 Ayurveda syrups, 2 roll-ons, 2 herbal teas, Group Personal Accident Rs.3 lakh, Hospicash, Dental Wallet Rs.3,000 and Critical Illness Cover Rs.1 lakh. Free: lab test discount up to 30%, medicine discount up to 10%, Cult.fit discount up to 30%, Personal Health Record.',5000.00,2000.00,1,'2026-12-17 05:33:54','2026-12-17 05:33:54',1),(10,'Prime','prime','Includes 8 Ayurveda syrups, 3 roll-ons, 3 herbal teas, Group Personal Accident Rs.5 lakh, Hospicash, Dental Wallet Rs.6,000, Critical Illness Cover Rs.1 lakh, Cult Home Quarterly and Diagnostic Mini Package (57 tests). Free: lab test discount up to 30%, medicine discount up to 10%, Cult.fit discount up to 30%, Personal Health Record, unlimited teleconsultations, 2 nutrition sessions per year, Hospicash.',10000.00,4000.00,1,'2026-12-17 05:33:54','2026-12-17 05:33:54',1),(11,'Elite','elite','Includes 8 Ayurveda syrups, 6 roll-ons, 4 herbal teas, Group Personal Accident Rs.5 lakh, Hospicash, Dental Wallet Rs.10,000, Critical Illness Cover Rs.1 lakh, Cult Home Yearly, Diagnostic Package 1, Migraine Relief Kit and Period Comfort Combo Kit. Free: lab test discount up to 30%, medicine discount up to 10%, Cult.fit discount up to 30%, Personal Health Record, unlimited teleconsultations, 2 nutrition sessions per year, Hospicash.',15000.00,6000.00,1,'2026-12-17 05:33:54','2026-12-17 05:33:54',1);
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
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_products`
--

LOCK TABLES `plan_products` WRITE;
/*!40000 ALTER TABLE `plan_products` DISABLE KEYS */;
INSERT INTO `plan_products` VALUES (20,8,130,1,NULL,NULL),(21,8,131,1,NULL,NULL),(22,8,132,1,NULL,NULL),(23,8,133,1,NULL,NULL),(24,8,138,1,NULL,NULL),(25,8,150,1,NULL,NULL),(26,8,93,1,NULL,NULL),(27,8,96,1,NULL,NULL),(28,8,98,1,NULL,NULL),(29,8,123,1,NULL,NULL),(30,8,124,1,NULL,NULL),(31,8,129,1,NULL,NULL),(32,8,125,1,NULL,NULL),(33,9,130,1,NULL,NULL),(34,9,131,1,NULL,NULL),(35,9,132,1,NULL,NULL),(36,9,133,1,NULL,NULL),(37,9,134,1,NULL,NULL),(38,9,135,1,NULL,NULL),(39,9,138,1,NULL,NULL),(40,9,139,1,NULL,NULL),(41,9,150,2,NULL,NULL),(42,9,94,1,NULL,NULL),(43,9,96,1,NULL,NULL),(44,9,99,1,NULL,NULL),(45,9,97,1,NULL,NULL),(46,9,123,1,NULL,NULL),(47,9,124,1,NULL,NULL),(48,9,129,1,NULL,NULL),(49,9,125,1,NULL,NULL),(50,10,130,1,NULL,NULL),(51,10,131,1,NULL,NULL),(52,10,132,1,NULL,NULL),(53,10,133,1,NULL,NULL),(54,10,134,1,NULL,NULL),(55,10,135,1,NULL,NULL),(56,10,136,1,NULL,NULL),(57,10,137,1,NULL,NULL),(58,10,138,1,NULL,NULL),(59,10,139,1,NULL,NULL),(60,10,140,1,NULL,NULL),(61,10,150,3,NULL,NULL),(62,10,95,1,NULL,NULL),(63,10,96,1,NULL,NULL),(64,10,100,1,NULL,NULL),(65,10,97,1,NULL,NULL),(66,10,117,1,NULL,NULL),(67,10,108,1,NULL,NULL),(68,10,123,1,NULL,NULL),(69,10,124,1,NULL,NULL),(70,10,129,1,NULL,NULL),(71,10,125,1,NULL,NULL),(72,10,154,1,NULL,NULL),(73,10,157,1,NULL,NULL),(74,10,160,1,NULL,NULL),(75,11,130,1,NULL,NULL),(76,11,131,1,NULL,NULL),(77,11,132,1,NULL,NULL),(78,11,133,1,NULL,NULL),(79,11,134,1,NULL,NULL),(80,11,135,1,NULL,NULL),(81,11,136,1,NULL,NULL),(82,11,137,1,NULL,NULL),(83,11,138,1,NULL,NULL),(84,11,139,1,NULL,NULL),(85,11,140,1,NULL,NULL),(86,11,141,1,NULL,NULL),(87,11,143,1,NULL,NULL),(88,11,144,1,NULL,NULL),(89,11,150,4,NULL,NULL),(90,11,95,1,NULL,NULL),(91,11,96,1,NULL,NULL),(92,11,102,1,NULL,NULL),(93,11,97,1,NULL,NULL),(94,11,119,1,NULL,NULL),(95,11,109,1,NULL,NULL),(96,11,151,1,NULL,NULL),(97,11,152,1,NULL,NULL),(98,11,123,1,NULL,NULL),(99,11,124,1,NULL,NULL),(100,11,129,1,NULL,NULL),(101,11,125,1,NULL,NULL),(102,11,154,1,NULL,NULL),(103,11,157,1,NULL,NULL),(104,11,160,1,NULL,NULL);
/*!40000 ALTER TABLE `plan_products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 17:00:05
