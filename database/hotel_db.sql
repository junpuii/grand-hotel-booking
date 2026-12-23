-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: hotel_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `booking_items`
--

DROP TABLE IF EXISTS `booking_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_items` (
  `item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int(10) unsigned NOT NULL,
  `room_id` int(10) unsigned DEFAULT NULL,
  `room_name` varchar(255) NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_price` decimal(15,2) unsigned NOT NULL,
  `subtotal` decimal(15,2) unsigned NOT NULL,
  PRIMARY KEY (`item_id`),
  KEY `fk_items_booking` (`booking_id`),
  KEY `fk_items_room` (`room_id`),
  CONSTRAINT `fk_items_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_items`
--

LOCK TABLES `booking_items` WRITE;
/*!40000 ALTER TABLE `booking_items` DISABLE KEYS */;
INSERT INTO `booking_items` VALUES (1,1,2,'Deluxe Double City View (Phòng 201)',1,1500000.00,3000000.00),(2,2,1,'Standard Cozy Single (Phòng 101)',1,850000.00,1700000.00),(3,3,5,'Executive Premium Suite (Phòng 401)',1,2800000.00,5600000.00),(4,4,7,'Royal President Suite (Phòng 601)',1,6500000.00,13000000.00);
/*!40000 ALTER TABLE `booking_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `booking_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `booking_code` varchar(30) NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_id_card` varchar(50) DEFAULT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `adults` int(10) unsigned NOT NULL DEFAULT 2,
  `children` int(10) unsigned NOT NULL DEFAULT 0,
  `special_notes` text DEFAULT NULL,
  `total_amount` decimal(15,2) unsigned NOT NULL DEFAULT 0.00,
  `status` enum('pending','confirmed','checkedin','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `idx_booking_code` (`booking_code`),
  KEY `idx_customer_phone` (`customer_phone`),
  KEY `idx_customer_email` (`customer_email`),
  KEY `idx_check_in` (`check_in`),
  KEY `fk_bookings_user` (`user_id`),
  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'GH2026-9988',3,'Nguyễn Văn An','0912345678','an.nguyen@gmail.com','079201009876','2026-10-10','2026-10-12',2,0,'Phòng tầng cao, 1 giường lớn',3240000.00,'confirmed','2026-10-01 10:00:00'),(2,'GH2026-9989',4,'Trần Thị Bích','0988777666','bich.tran@gmail.com','079201005544','2026-10-11','2026-10-13',1,0,'Nhận phòng muộn sau 18h',1700000.00,'confirmed','2026-10-02 14:20:00'),(3,'GH2026-9990',5,'Lê Hoàng Nam','0933222111','nam.le@gmail.com','079201001122','2026-10-14','2026-10-16',2,0,'Cần hóa đơn VAT công ty',5600000.00,'checkedin','2026-10-03 09:30:00'),(4,'GH2026-9975',NULL,'Vũ Đình Trọng','0977444555','trong.vu@gmail.com','079201003344','2026-10-01','2026-10-03',4,0,'Đưa đón sân bay',13000000.00,'completed','2026-09-25 11:15:00');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `contact_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') NOT NULL DEFAULT 'unread',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`contact_id`),
  KEY `idx_contact_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts`
--

LOCK TABLES `contacts` WRITE;
/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
INSERT INTO `contacts` VALUES (1,'Đỗ Minh Tuấn','tuan.do@gmail.com','0918889999','Hỏi dịch vụ đón sân bay','Tôi muốn đặt xe đón 4 người tại ga quốc tế Tân Sơn Nhất vào tối thứ Sáu.','replied','2026-10-05 14:00:00'),(2,'Phạm Quỳnh Nga','nga.pham@gmail.com','0905556677','Tổ chức tiệc sinh nhật','Khách sạn có hỗ trợ set up bàn tiệc nến và hoa lãng mạn tại nhà hàng không?','replied','2026-10-04 16:30:00'),(6,'Test QA','qa@example.com','0901234567',NULL,'Kiểm tra form liên hệ.','replied','2026-11-26 16:45:25');
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `payment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int(10) unsigned NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'banking',
  `amount` decimal(15,2) unsigned NOT NULL,
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uniq_payments_booking` (`booking_id`),
  KEY `fk_payments_booking` (`booking_id`),
  CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'banking',3240000.00,'paid','2026-11-27 01:28:12','2026-10-01 10:05:00'),(2,2,'credit_card',1700000.00,'paid','2026-10-02 14:25:00','2026-10-02 14:20:00'),(3,3,'pay_at_hotel',5600000.00,'paid','2026-10-14 09:30:00','2026-10-03 09:30:00'),(4,4,'banking',13000000.00,'paid','2026-09-25 11:20:00','2026-09-25 11:15:00');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_categories`
--

DROP TABLE IF EXISTS `room_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `category_name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `idx_slug` (`slug`),
  KEY `fk_categories_parent` (`parent_id`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `room_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_categories`
--

LOCK TABLES `room_categories` WRITE;
/*!40000 ALTER TABLE `room_categories` DISABLE KEYS */;
INSERT INTO `room_categories` VALUES (1,NULL,'Standard','standard','Hạng phòng cơ bản tiện nghi, phù hợp khách công tác',1),(2,NULL,'Deluxe','deluxe','Hạng phòng sang trọng không gian rộng rãi, cửa kính panorama',1),(3,2,'Deluxe City View','deluxe-city-view','Phòng Deluxe hướng nhìn toàn cảnh trung tâm thành phố',1),(4,2,'Deluxe River View','deluxe-river-view','Phòng Deluxe hướng sông thoáng mát',1),(5,NULL,'Suite','suite','Hạng phòng thượng hạng có phòng khách và bồn tắm cao cấp',1),(6,5,'Executive Suite','executive-suite','Phòng Suite phong cách doanh nhân với bàn làm việc lớn',1),(7,5,'President Suite','president-suite','Căn phòng hoàng gia tổng thống đỉnh cao với ban công riêng',1);
/*!40000 ALTER TABLE `room_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_inventory`
--

DROP TABLE IF EXISTS `room_inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_inventory` (
  `inventory_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` int(10) unsigned NOT NULL,
  `total_rooms` int(10) unsigned NOT NULL DEFAULT 1,
  `reserved_rooms` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`inventory_id`),
  UNIQUE KEY `idx_inventory_room` (`room_id`),
  CONSTRAINT `fk_inventory_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_inventory`
--

LOCK TABLES `room_inventory` WRITE;
/*!40000 ALTER TABLE `room_inventory` DISABLE KEYS */;
INSERT INTO `room_inventory` VALUES (1,1,10,0,'2026-11-26 01:05:14'),(2,2,8,0,'2026-11-27 01:28:12'),(3,3,6,0,'2026-11-26 00:10:58'),(4,4,8,0,'2026-11-26 00:10:58'),(5,5,4,1,'2026-11-26 00:10:58'),(6,6,6,0,'2026-11-27 17:49:39'),(7,7,4,0,'2026-11-27 17:49:39'),(8,8,8,0,'2026-11-26 00:10:58'),(9,9,8,0,'2026-11-20 18:06:52'),(10,10,6,0,'2026-11-26 00:10:58'),(11,11,6,0,'2026-11-20 18:06:52'),(12,12,4,0,'2026-11-20 18:06:52'),(23,23,6,0,'2026-11-27 17:49:39'),(24,24,5,0,'2026-11-27 17:49:39'),(25,25,4,0,'2026-11-27 17:49:39'),(26,26,3,0,'2026-11-27 17:49:39'),(27,27,2,0,'2026-11-27 17:49:39'),(28,28,2,0,'2026-11-27 17:49:39'),(29,29,8,0,'2026-11-27 18:45:48'),(30,30,6,0,'2026-11-27 18:45:48'),(31,31,6,0,'2026-11-27 18:45:48'),(32,32,5,0,'2026-11-27 18:45:48'),(33,33,6,0,'2026-11-27 18:45:48'),(34,34,4,0,'2026-11-27 18:45:48'),(35,35,4,0,'2026-11-27 18:45:48'),(36,36,4,0,'2026-11-27 18:45:48'),(37,37,3,0,'2026-11-27 18:45:48'),(38,38,2,0,'2026-11-27 18:45:48');
/*!40000 ALTER TABLE `room_inventory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_specifications`
--

DROP TABLE IF EXISTS `room_specifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_specifications` (
  `spec_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` int(10) unsigned NOT NULL,
  `spec_name` varchar(100) NOT NULL,
  `spec_value` varchar(255) NOT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`spec_id`),
  KEY `fk_specs_room` (`room_id`),
  CONSTRAINT `fk_specs_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=299 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_specifications`
--

LOCK TABLES `room_specifications` WRITE;
/*!40000 ALTER TABLE `room_specifications` DISABLE KEYS */;
INSERT INTO `room_specifications` VALUES (1,1,'Diện tích','28 m²',1),(2,1,'Giường ngủ','1 Giường Đơn',2),(3,1,'Sức chứa','1 Khách',3),(4,1,'Hướng nhìn','Nội khu yên tĩnh',4),(5,2,'Diện tích','36 m²',1),(6,2,'Giường ngủ','1 Giường King cỡ lớn',2),(7,2,'Sức chứa','2 Người lớn + 1 Trẻ em',3),(8,2,'Hướng nhìn','Toàn cảnh thành phố (City View)',4),(9,3,'Diện tích','38 m²',1),(10,3,'Giường ngủ','1 Giường King cỡ lớn',2),(11,3,'Sức chứa','2 Khách',3),(12,3,'Hướng nhìn','Hướng sông Sài Gòn',4),(13,4,'Diện tích','38 m²',1),(14,4,'Giường ngủ','2 Giường Đơn',2),(15,4,'Sức chứa','2 - 3 Khách',3),(16,4,'Hướng nhìn','Hướng thành phố',4),(17,5,'Diện tích','52 m²',1),(18,5,'Giường ngủ','1 Giường Super King',2),(19,5,'Sức chứa','2 Khách',3),(20,5,'Hướng nhìn','Skyview tầng cao',4),(21,7,'Diện tích','110 m²',1),(22,7,'Giường ngủ','1 Giường Hoàng Gia + 2 Giường phụ',2),(23,7,'Sức chứa','4 - 6 Khách',3),(24,7,'Hướng nhìn','Toàn cảnh 360 độ ngắm trọn thành phố',4),(25,8,'Diện tích','30 m²',1),(26,8,'Giường ngủ','2 Giường Đơn',2),(27,8,'Sức chứa','2 Khách',3),(28,8,'Hướng nhìn','Hướng sân vườn yên tĩnh',4),(29,9,'Diện tích','32 m²',1),(30,9,'Giường ngủ','1 Giường King',2),(31,9,'Sức chứa','2 Khách',3),(32,9,'Hướng nhìn','Hướng thành phố nhộn nhịp',4),(33,10,'Diện tích','42 m²',1),(34,10,'Giường ngủ','1 Giường Super King',2),(35,10,'Sức chứa','2 Khách',3),(36,10,'Hướng nhìn','Góc Panorama 2 mặt kính',4),(37,11,'Diện tích','45 m²',1),(38,11,'Giường ngủ','1 Giường King Lớn',2),(39,11,'Sức chứa','2 Khách',3),(40,11,'Hướng nhìn','Hướng sông có ban công riêng',4),(41,12,'Diện tích','58 m²',1),(42,12,'Giường ngủ','1 Giường Super King',2),(43,12,'Sức chứa','3 Khách',3),(44,12,'Hướng nhìn','Skyview tầng cao Landmark',4),(45,6,'Diện tích','60 m²',1),(46,6,'Giường ngủ','2 Giường Queen',2),(47,6,'Sức chứa','4 Khách',3),(48,6,'Hướng nhìn','Hướng biển & Thành phố',4),(49,1,'Tiện ích','Wifi tốc độ cao',10),(50,1,'Tiện ích','Bữa sáng miễn phí',11),(51,1,'Tiện ích','Smart TV 4K',12),(52,1,'Tiện ích','Máy sấy tóc',13),(53,1,'Tiện ích','Két sắt bảo mật',14),(54,2,'Tiện ích','Wifi tốc độ cao',10),(55,2,'Tiện ích','Bữa sáng miễn phí',11),(56,2,'Tiện ích','Bồn tắm nằm',12),(57,2,'Tiện ích','Smart TV 4K',13),(58,2,'Tiện ích','Két sắt bảo mật',14),(59,3,'Tiện ích','Wifi tốc độ cao',10),(60,3,'Tiện ích','Bữa sáng miễn phí',11),(61,3,'Tiện ích','Ban công view sông',12),(62,3,'Tiện ích','Smart TV 4K',13),(63,3,'Tiện ích','Máy sấy tóc',14),(64,4,'Tiện ích','Wifi tốc độ cao',10),(65,4,'Tiện ích','Bữa sáng miễn phí',11),(66,4,'Tiện ích','Smart TV 4K',12),(67,4,'Tiện ích','Máy sấy tóc',13),(68,4,'Tiện ích','Két sắt bảo mật',14),(69,5,'Tiện ích','Wifi tốc độ cao',10),(70,5,'Tiện ích','Bữa sáng miễn phí',11),(71,5,'Tiện ích','Bồn tắm nằm',12),(72,5,'Tiện ích','Máy pha cafe',13),(73,5,'Tiện ích','Smart TV 4K',14),(74,5,'Tiện ích','Két sắt bảo mật',15),(75,6,'Tiện ích','Wifi tốc độ cao',10),(76,6,'Tiện ích','Bữa sáng miễn phí',11),(77,6,'Tiện ích','Bồn tắm nằm',12),(78,6,'Tiện ích','Ban công view sông',13),(79,6,'Tiện ích','Smart TV 4K',14),(80,6,'Tiện ích','Két sắt bảo mật',15),(81,7,'Tiện ích','Wifi tốc độ cao',10),(82,7,'Tiện ích','Bữa sáng miễn phí',11),(83,7,'Tiện ích','Bồn tắm nằm',12),(84,7,'Tiện ích','Ban công view sông',13),(85,7,'Tiện ích','Máy pha cafe',14),(86,7,'Tiện ích','Smart TV 4K',15),(87,7,'Tiện ích','Két sắt bảo mật',16),(88,8,'Tiện ích','Wifi tốc độ cao',10),(89,8,'Tiện ích','Bữa sáng miễn phí',11),(90,8,'Tiện ích','Smart TV 4K',12),(91,8,'Tiện ích','Máy sấy tóc',13),(92,9,'Tiện ích','Wifi tốc độ cao',10),(93,9,'Tiện ích','Bữa sáng miễn phí',11),(94,9,'Tiện ích','Máy pha cafe',12),(95,9,'Tiện ích','Smart TV 4K',13),(96,9,'Tiện ích','Két sắt bảo mật',14),(97,10,'Tiện ích','Wifi tốc độ cao',10),(98,10,'Tiện ích','Bữa sáng miễn phí',11),(99,10,'Tiện ích','Bồn tắm nằm',12),(100,10,'Tiện ích','Smart TV 4K',13),(101,10,'Tiện ích','Máy pha cafe',14),(102,11,'Tiện ích','Wifi tốc độ cao',10),(103,11,'Tiện ích','Bữa sáng miễn phí',11),(104,11,'Tiện ích','Ban công view sông',12),(105,11,'Tiện ích','Smart TV 4K',13),(106,11,'Tiện ích','Máy pha cafe',14),(107,12,'Tiện ích','Wifi tốc độ cao',10),(108,12,'Tiện ích','Bữa sáng miễn phí',11),(109,12,'Tiện ích','Bồn tắm nằm',12),(110,12,'Tiện ích','Máy pha cafe',13),(111,12,'Tiện ích','Smart TV 4K',14),(112,12,'Tiện ích','Két sắt bảo mật',15),(166,23,'Diện tích','50 m²',1),(167,23,'Giường ngủ','2 Giường Queen',2),(168,23,'Sức chứa','4 Khách',3),(169,23,'Hướng nhìn','Hướng Thành Phố',4),(170,23,'Tiện ích','Wifi tốc độ cao',10),(171,23,'Tiện ích','Bữa sáng miễn phí',11),(172,23,'Tiện ích','Bồn tắm nằm',12),(173,23,'Tiện ích','Smart TV 4K',13),(174,24,'Diện tích','75 m²',1),(175,24,'Giường ngủ','2 Giường King + 1 Giường Phụ',2),(176,24,'Sức chứa','5 Khách',3),(177,24,'Hướng nhìn','Hướng Sông & Thành Phố',4),(178,24,'Tiện ích','Wifi tốc độ cao',10),(179,24,'Tiện ích','Bữa sáng miễn phí',11),(180,24,'Tiện ích','Ban công view sông',12),(181,24,'Tiện ích','Bồn tắm nằm',13),(182,24,'Tiện ích','Smart TV 4K',14),(183,25,'Diện tích','88 m²',1),(184,25,'Giường ngủ','3 Giường Queen',2),(185,25,'Sức chứa','6 Khách',3),(186,25,'Hướng nhìn','Skyview Tầng Cao',4),(187,25,'Tiện ích','Wifi tốc độ cao',10),(188,25,'Tiện ích','Bữa sáng miễn phí',11),(189,25,'Tiện ích','Bồn tắm nằm',12),(190,25,'Tiện ích','Máy pha cafe',13),(191,25,'Tiện ích','Smart TV 4K',14),(192,26,'Diện tích','135 m²',1),(193,26,'Giường ngủ','3 Giường King + 2 Giường Đơn',2),(194,26,'Sức chứa','8 Khách',3),(195,26,'Hướng nhìn','Toàn Cảnh 360 Độ',4),(196,26,'Tiện ích','Wifi tốc độ cao',10),(197,26,'Tiện ích','Bữa sáng miễn phí',11),(198,26,'Tiện ích','Ban công view sông',12),(199,26,'Tiện ích','Bồn tắm nằm',13),(200,26,'Tiện ích','Máy pha cafe',14),(201,26,'Tiện ích','Smart TV 4K',15),(202,27,'Diện tích','165 m²',1),(203,27,'Giường ngủ','4 Giường King + 2 Giường Đơn',2),(204,27,'Sức chứa','10 Khách',3),(205,27,'Hướng nhìn','Penthouse Toàn Cảnh Thành Phố',4),(206,27,'Tiện ích','Wifi tốc độ cao',10),(207,27,'Tiện ích','Bữa sáng miễn phí',11),(208,27,'Tiện ích','Ban công view sông',12),(209,27,'Tiện ích','Bồn tắm nằm',13),(210,27,'Tiện ích','Máy pha cafe',14),(211,27,'Tiện ích','Smart TV 4K',15),(212,28,'Diện tích','195 m²',1),(213,28,'Giường ngủ','4 Giường King + 4 Giường Đơn',2),(214,28,'Sức chứa','12 Khách',3),(215,28,'Hướng nhìn','Penthouse Panorama Độc Bản',4),(216,28,'Tiện ích','Wifi tốc độ cao',10),(217,28,'Tiện ích','Bữa sáng miễn phí',11),(218,28,'Tiện ích','Ban công view sông',12),(219,28,'Tiện ích','Bồn tắm nằm',13),(220,28,'Tiện ích','Máy pha cafe',14),(221,28,'Tiện ích','Smart TV 4K',15),(222,29,'Diện tích','30 m²',1),(223,29,'Giường ngủ','1 Giường Queen',2),(224,29,'Sức chứa','2 Khách',3),(225,29,'Hướng nhìn','Nội khu sân vườn',4),(226,29,'Tiện ích','Wifi tốc độ cao',10),(227,29,'Tiện ích','Bữa sáng miễn phí',11),(228,29,'Tiện ích','Smart TV 4K',12),(229,30,'Diện tích','34 m²',1),(230,30,'Giường ngủ','1 Giường King',2),(231,30,'Sức chứa','2 Khách',3),(232,30,'Hướng nhìn','Hướng Thành Phố',4),(233,30,'Tiện ích','Wifi tốc độ cao',10),(234,30,'Tiện ích','Bữa sáng miễn phí',11),(235,30,'Tiện ích','Máy pha cafe',12),(236,31,'Diện tích','40 m²',1),(237,31,'Giường ngủ','1 Giường King',2),(238,31,'Sức chứa','2 Khách',3),(239,31,'Hướng nhìn','Toàn cảnh Skyline',4),(240,31,'Tiện ích','Wifi tốc độ cao',10),(241,31,'Tiện ích','Bữa sáng miễn phí',11),(242,31,'Tiện ích','Bồn tắm nằm',12),(243,32,'Diện tích','44 m²',1),(244,32,'Giường ngủ','1 Giường King + Sofa Bed',2),(245,32,'Sức chứa','3 Khách',3),(246,32,'Hướng nhìn','Ban công hướng sông',4),(247,32,'Tiện ích','Wifi tốc độ cao',10),(248,32,'Tiện ích','Bữa sáng miễn phí',11),(249,32,'Tiện ích','Ban công view sông',12),(250,33,'Diện tích','54 m²',1),(251,33,'Giường ngủ','2 Giường King',2),(252,33,'Sức chứa','4 Khách',3),(253,33,'Hướng nhìn','Hướng Thành Phố',4),(254,33,'Tiện ích','Wifi tốc độ cao',10),(255,33,'Tiện ích','Bữa sáng miễn phí',11),(256,33,'Tiện ích','Bồn tắm nằm',12),(257,34,'Diện tích','62 m²',1),(258,34,'Giường ngủ','1 Giường Super King',2),(259,34,'Sức chứa','3 Khách',3),(260,34,'Hướng nhìn','Skyview Tầng Cao',4),(261,34,'Tiện ích','Wifi tốc độ cao',10),(262,34,'Tiện ích','Bữa sáng miễn phí',11),(263,34,'Tiện ích','Bồn tắm nằm',12),(264,34,'Tiện ích','Máy pha cafe',13),(265,35,'Diện tích','82 m²',1),(266,35,'Giường ngủ','2 Giường King + 1 Giường Đơn',2),(267,35,'Sức chứa','5 Khách',3),(268,35,'Hướng nhìn','Hướng Hồ Bơi Vô Cực',4),(269,35,'Tiện ích','Wifi tốc độ cao',10),(270,35,'Tiện ích','Bữa sáng miễn phí',11),(271,35,'Tiện ích','Bồn tắm nằm',12),(272,35,'Tiện ích','Ban công view sông',13),(273,36,'Diện tích','96 m²',1),(274,36,'Giường ngủ','3 Giường King',2),(275,36,'Sức chứa','6 Khách',3),(276,36,'Hướng nhìn','Toàn Cảnh Công Viên & Sông',4),(277,36,'Tiện ích','Wifi tốc độ cao',10),(278,36,'Tiện ích','Bữa sáng miễn phí',11),(279,36,'Tiện ích','Bồn tắm nằm',12),(280,36,'Tiện ích','Smart TV 4K',13),(281,37,'Diện tích','145 m²',1),(282,37,'Giường ngủ','4 Giường King',2),(283,37,'Sức chứa','8 Khách',3),(284,37,'Hướng nhìn','Panorama 360 Độ',4),(285,37,'Tiện ích','Wifi tốc độ cao',10),(286,37,'Tiện ích','Bữa sáng miễn phí',11),(287,37,'Tiện ích','Ban công view sông',12),(288,37,'Tiện ích','Bồn tắm nằm',13),(289,37,'Tiện ích','Máy pha cafe',14),(290,38,'Diện tích','180 m²',1),(291,38,'Giường ngủ','4 Giường King + 2 Giường Đơn',2),(292,38,'Sức chứa','10 Khách',3),(293,38,'Hướng nhìn','Tầng Thượng Toàn Cảnh',4),(294,38,'Tiện ích','Wifi tốc độ cao',10),(295,38,'Tiện ích','Bữa sáng miễn phí',11),(296,38,'Tiện ích','Ban công view sông',12),(297,38,'Tiện ích','Bồn tắm nằm',13),(298,38,'Tiện ích','Máy pha cafe',14);
/*!40000 ALTER TABLE `room_specifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rooms` (
  `room_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `room_number` varchar(50) NOT NULL,
  `room_name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `price` decimal(15,2) unsigned NOT NULL,
  `sale_price` decimal(15,2) unsigned DEFAULT NULL,
  `area` int(10) unsigned NOT NULL DEFAULT 35,
  `capacity` int(10) unsigned NOT NULL DEFAULT 2,
  `bed_type` varchar(100) NOT NULL DEFAULT '1 Giường King',
  `view_direction` varchar(100) NOT NULL DEFAULT 'Hướng Thành Phố',
  `short_description` text DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Còn trống, 2: Đang ở, 0: Đang dọn dẹp/bảo trì',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `idx_room_number` (`room_number`),
  UNIQUE KEY `idx_room_slug` (`slug`),
  KEY `fk_rooms_category` (`category_id`),
  CONSTRAINT `fk_rooms_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`category_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'P.101','Standard Cozy Single','standard-cozy-single',950000.00,850000.00,28,1,'1 Giường Đơn','Nội khu yên tĩnh','Phòng đơn ấm cúng tiện nghi cho chuyến công tác, bàn làm việc và wifi cáp quang tốc độ cao.','assets/images/room-p101.jpg',1,'2026-10-01 09:00:00'),(2,3,'P.201','Deluxe Double City View','deluxe-double-city-view',1650000.00,1500000.00,36,2,'1 Giường King lớn','Toàn cảnh thành phố','Cửa sổ panorama kính lớn ngắm trọn vẹn vẻ đẹp lung linh của thành phố khi đêm về, bồn tắm nằm đá cẩm thạch.','assets/images/room-p201.jpg',1,'2026-10-01 09:00:00'),(3,4,'P.202','Deluxe River View','deluxe-river-view',1800000.00,1650000.00,38,2,'1 Giường King lớn','Hướng sông Sài Gòn','Không gian thoáng đãng ngắm trọn bình minh hướng sông, thiết kế đón gió tự nhiên tạo cảm giác thư giãn.','assets/images/room-p202.jpg',1,'2026-10-01 09:00:00'),(4,3,'P.301','Deluxe Twin Two Beds','deluxe-twin-two-beds',1900000.00,1750000.00,38,3,'2 Giường Đơn','Hướng Thành Phố','Phòng 2 giường đơn riêng biệt cho bạn bè và đồng nghiệp, sofa tiếp khách và minibar nhập khẩu.','assets/images/room-p301.jpg',1,'2026-10-01 09:00:00'),(5,6,'P.401','Executive Premium Suite','executive-premium-suite',3100000.00,2800000.00,52,2,'1 Giường Super King','Toàn cảnh Skyview','Có phòng khách riêng biệt, bồn sục Jacuzzi massage thư giãn, đặc quyền sử dụng Executive Lounge.','assets/images/room-p401.jpg',1,'2026-10-01 09:00:00'),(6,5,'P.501','Family Ocean & City Suite','family-ocean-city-suite',3500000.00,3200000.00,60,4,'2 Giường Queen','Hướng biển & Thành phố','Không gian rộng mở cho cả gia đình, 2 phòng ngủ nối liền và khu vực sinh hoạt chung ấm cúng.','assets/images/room-p501.jpg',1,'2026-10-01 09:00:00'),(7,7,'P.601','Royal President Suite','royal-president-suite',7200000.00,6500000.00,110,6,'1 Giường Hoàng Gia','360 độ Panorama','Căn penthouse hoàng gia đỉnh cao với quản gia phục vụ 24/7, phòng xông hơi và quầy bar riêng.','assets/images/room-p601.jpg',1,'2026-10-01 09:00:00'),(8,1,'P.102','Standard Garden Twin','standard-garden-twin',1100000.00,950000.00,30,2,'2 Giường Đơn','Hướng Sân Vườn Yên Tĩnh','Không gian tĩnh lặng view vườn cây xanh mát, 2 giường êm ái thích hợp cho kỳ nghỉ tái tạo năng lượng.','assets/images/room-p102.jpg',1,'2026-11-20 18:06:52'),(9,1,'P.103','Standard Business King','standard-business-king',1250000.00,990000.00,32,2,'1 Giường King','Hướng Thành Phố','Trang bị bàn làm việc lớn công thái học, wifi cáp quang riêng và máy pha cà phê cao cấp tại phòng.','assets/images/room-p103.jpg',1,'2026-11-20 18:06:52'),(10,3,'P.203','Deluxe Panorama Corner','deluxe-panorama-corner',2100000.00,1850000.00,42,2,'1 Giường Super King','Góc Panorama 2 Mặt Kính','Phòng góc 2 mặt kính đón trọn ánh sáng tự nhiên, bồn tắm nằm nhìn toàn cảnh hoàng hôn đô thị rực rỡ.','assets/images/room-p203.jpg',1,'2026-11-20 18:06:52'),(11,4,'P.204','Deluxe Executive Balcony','deluxe-executive-balcony',2300000.00,1950000.00,45,2,'1 Giường King Lớn','Hướng Sông Có Ban Công','Ban công rộng rãi bàn trà ngoài trời đón gió sông mát lành, nội thất gỗ óc chó thủ công sang trọng.','assets/images/room-p204.jpg',1,'2026-11-20 18:06:52'),(12,6,'P.402','Grand Signature Suite','grand-signature-suite',3400000.00,2900000.00,58,3,'1 Giường Super King','Tầng Cao View Landmark','Phòng khách biệt lập đón tiếp bạn bè, bồn sục Jacuzzi massage thư giãn và đặc quyền Executive Lounge.','assets/images/room-p402.jpg',1,'2026-11-20 18:06:52'),(23,3,'P.302','Deluxe Family Connecting','deluxe-family-connecting',2450000.00,2150000.00,50,4,'2 Giường Queen','Hướng Thành Phố','Hai phòng Deluxe thông nhau tiện nghi cho gia đình nhỏ 4 người, không gian sinh hoạt rộng rãi.','assets/images/room-p302.jpg',1,'2026-11-27 17:49:39'),(24,5,'P.502','Grand Family Two-Bedroom Suite','grand-family-two-bedroom-suite',4100000.00,3650000.00,75,5,'2 Giường King + 1 Giường Phụ','Hướng Sông & Thành Phố','Suite gia đình 2 phòng ngủ riêng biệt cho tối đa 5 khách, phòng khách rộng và ban công thoáng đãng.','assets/images/room-p502.jpg',1,'2026-11-27 17:49:39'),(25,6,'P.503','Executive Family Residence','executive-family-residence',4800000.00,4300000.00,88,6,'3 Giường Queen','Skyview Tầng Cao','Căn hộ nghỉ dưỡng gia đình cao cấp cho 6 người, có phòng ăn nhỏ, sofa lớn và đặc quyền Executive Lounge.','assets/images/room-p503.jpg',1,'2026-11-27 17:49:39'),(26,7,'P.602','Skyline Family Villa Suite','skyline-family-villa-suite',8500000.00,7600000.00,135,8,'3 Giường King + 2 Giường Đơn','Toàn Cảnh 360 Độ','Không gian villa trên cao dành cho đại gia đình hoặc nhóm 8 khách, 3 phòng ngủ nối liền và quầy bar riêng.','assets/images/room-p602.jpg',1,'2026-11-27 17:49:39'),(27,7,'P.701','Imperial Grand Penthouse','imperial-grand-penthouse',10800000.00,9500000.00,165,10,'4 Giường King + 2 Giường Đơn','Penthouse Toàn Cảnh Thành Phố','Penthouse 4 phòng ngủ dành cho gia đình nhiều thế hệ hoặc đoàn 10 khách, có phòng khách lớn và quản gia riêng.','assets/images/room-p701.jpg',1,'2026-11-27 17:49:39'),(28,7,'P.702','Grand Ambassador Residence','grand-ambassador-residence',12900000.00,11500000.00,195,12,'4 Giường King + 4 Giường Đơn','Penthouse Panorama Độc Bản','Dinh thự trên không đẳng cấp nhất Grand Hotel với 5 phòng ngủ phục vụ đoàn hoặc đại gia đình lên tới 12 khách.','assets/images/room-p702.jpg',1,'2026-11-27 17:49:39'),(29,1,'P.105','Standard Classic Queen','standard-classic-queen',1180000.00,980000.00,30,2,'1 Giường Queen','Nội khu sân vườn','Phòng Standard giường Queen ấm áp, ánh sáng tự nhiên và đầy đủ tiện nghi chuẩn 5 sao.','assets/images/room-p105.jpg',1,'2026-11-27 18:45:48'),(30,1,'P.106','Standard Corner Studio','standard-corner-studio',1350000.00,1150000.00,34,2,'1 Giường King','Hướng Thành Phố','Studio góc thoáng sáng, phù hợp khách công tác dài ngày hoặc cặp đôi thích không gian riêng tư.','assets/images/room-p106.jpg',1,'2026-11-27 18:45:48'),(31,3,'P.205','Deluxe Skyline King','deluxe-skyline-king',2200000.00,1890000.00,40,2,'1 Giường King','Toàn cảnh Skyline','Tầm nhìn tầng trung hướng toàn cảnh đô thị, bồn tắm đứng mưa nhiệt đới và sofa thư giãn.','assets/images/room-p205.jpg',1,'2026-11-27 18:45:48'),(32,4,'P.206','Deluxe Riverside Terrace','deluxe-riverside-terrace',2400000.00,2090000.00,44,3,'1 Giường King + Sofa Bed','Ban công hướng sông','Sân hiên riêng hướng sông Sài Gòn lộng gió, nội thất gỗ ấm cúng cho tối đa 3 khách.','assets/images/room-p206.jpg',1,'2026-11-27 18:45:48'),(33,3,'P.303','Deluxe Quadruple Family','deluxe-quadruple-family',2750000.00,2390000.00,54,4,'2 Giường King','Hướng Thành Phố','Phòng gia đình 2 giường King rộng rãi cho 4 người lớn hoặc gia đình có trẻ nhỏ.','assets/images/room-p303.jpg',1,'2026-11-27 18:45:48'),(34,6,'P.403','Executive Lounge Suite','executive-lounge-suite',3600000.00,3150000.00,62,3,'1 Giường Super King','Skyview Tầng Cao','Phòng suite doanh nhân sang trọng với phòng tiếp khách riêng và quyền vào Executive Lounge.','assets/images/room-p403.jpg',1,'2026-11-27 18:45:48'),(35,5,'P.504','Prestige Pool Access Suite','prestige-pool-access-suite',4950000.00,4450000.00,82,5,'2 Giường King + 1 Giường Đơn','Hướng Hồ Bơi Vô Cực','Suite nghỉ dưỡng đẳng cấp có lối ra thẳng khu hồ bơi và bồn sục riêng cho gia đình 5 khách.','assets/images/room-p504.jpg',1,'2026-11-27 18:45:48'),(36,5,'P.505','Emerald Family Duplex Suite','emerald-family-duplex-suite',5400000.00,4850000.00,96,6,'3 Giường King','Toàn Cảnh Công Viên & Sông','Suite thông tầng 3 giường King rộng rãi cho gia đình 6 người, phòng khách trần cao thoáng đãng.','assets/images/room-p505.jpg',1,'2026-11-27 18:45:48'),(37,7,'P.603','Crown Horizon Villa Suite','crown-horizon-villa-suite',9200000.00,8200000.00,145,8,'4 Giường King','Panorama 360 Độ','Villa trên cao với 4 phòng ngủ riêng biệt cho đoàn 8 khách, bàn tiệc riêng và dịch vụ quản gia 24/7.','assets/images/room-p603.jpg',1,'2026-11-27 18:45:48'),(38,7,'P.703','Grand Sovereign Penthouse','grand-sovereign-penthouse',11800000.00,10500000.00,180,10,'4 Giường King + 2 Giường Đơn','Tầng Thượng Toàn Cảnh','Penthouse hạng tổng thống dành cho đại gia đình hoặc đoàn VIP 10 người, sân thượng riêng ngắm trọn thành phố.','assets/images/room-p703.jpg',1,'2026-11-27 18:45:48');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `service_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `service_name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price_text` varchar(100) NOT NULL DEFAULT 'Miễn phí cho khách lưu trú',
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`service_id`),
  UNIQUE KEY `idx_service_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Hồ Bơi Vô Cực Tầng Thượng','ho-boi-vo-cuc','Tọa lạc tại tầng 25 với tầm nhìn 360 độ ngắm trọn thành phố. Phục vụ cocktail và mocktail tại quầy bar bên hồ bơi từ 06:00 đến 22:00 hàng ngày.','Miễn phí cho khách lưu trú','assets/images/service-pool.jpg',1),(2,'The Lotus Spa & Wellness','the-lotus-spa','Liệu trình trị liệu bấm huyệt cổ truyền kết hợp tinh dầu thảo mộc cao cấp, phòng xông hơi đá muối Himalaya giúp tái tạo năng lượng hoàn hảo.','Từ 450.000đ / liệu trình','assets/images/service-spa.jpg',1),(3,'Nhà Hàng Ẩm Thực Imperial','nha-hang-imperial','Thực đơn phong phú từ các món hải sản tươi sống, bò Wagyu nướng than hồng cho tới các món truyền thống Việt Nam chuẩn vị hoàng cung.','Buffet sáng tặng kèm theo phòng','assets/images/service-food.jpg',1),(4,'Xe Đưa Đón Sân Bay Cao Cấp','xe-dua-don-san-bay','Đội xe Mercedes & Sedona đời mới với tài xế riêng chu đáo, đón khách đúng giờ tại sân bay Tân Sơn Nhất về khách sạn an toàn, tiện lợi.','Từ 350.000đ / chuyến','assets/images/service-car.jpg',1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','receptionist','customer') NOT NULL DEFAULT 'customer',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `idx_username` (`username`),
  UNIQUE KEY `idx_email` (`email`),
  KEY `idx_phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$1MGg0dBMlBljDuQjypj6RefKBtWRrDqjioWp5d2JIsjpfX2iOOZz.','Quản Trị Viên Khách Sạn','admin@grandhotel.vn','0901000001','admin',1,'2026-10-01 08:00:00'),(2,'reception01','$2y$10$fSld4MgVwhhdLjO4Weqj/O90YIJ/HTmJ1SK5VWwXVSJCjbk4WORPi','Lễ Tân Minh Thư','letan01@grandhotel.vn','0901000002','receptionist',1,'2026-10-01 08:00:00'),(3,'khachhang','$2y$10$MqQCOIbd4WufnB0nqOjVPe4T5TQM3RUxr.uoVJBcRh7cDNtkHEifu','Nguyễn Văn An','khachhang@gmail.com','0912345678','customer',1,'2026-10-02 09:00:00'),(4,'khach02','$2y$10$MqQCOIbd4WufnB0nqOjVPe4T5TQM3RUxr.uoVJBcRh7cDNtkHEifu','Trần Thị Bích','bich.tran@gmail.com','0988777666','customer',1,'2026-10-03 10:00:00'),(5,'khach03','$2y$10$MqQCOIbd4WufnB0nqOjVPe4T5TQM3RUxr.uoVJBcRh7cDNtkHEifu','Lê Hoàng Nam','nam.le@gmail.com','0933222111','customer',1,'2026-10-04 11:00:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_active_bookings`
--

DROP TABLE IF EXISTS `v_active_bookings`;
/*!50001 DROP VIEW IF EXISTS `v_active_bookings`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_active_bookings` AS SELECT
 1 AS `booking_id`,
  1 AS `booking_code`,
  1 AS `customer_name`,
  1 AS `customer_phone`,
  1 AS `customer_email`,
  1 AS `check_in`,
  1 AS `check_out`,
  1 AS `total_nights`,
  1 AS `total_amount`,
  1 AS `booking_status`,
  1 AS `item_id`,
  1 AS `room_id`,
  1 AS `room_name`,
  1 AS `unit_price`,
  1 AS `payment_id`,
  1 AS `payment_method`,
  1 AS `payment_status`,
  1 AS `thumbnail`,
  1 AS `category_name` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_room_catalog`
--

DROP TABLE IF EXISTS `v_room_catalog`;
/*!50001 DROP VIEW IF EXISTS `v_room_catalog`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_room_catalog` AS SELECT
 1 AS `room_id`,
  1 AS `room_number`,
  1 AS `room_name`,
  1 AS `room_slug`,
  1 AS `price`,
  1 AS `sale_price`,
  1 AS `active_price`,
  1 AS `area`,
  1 AS `capacity`,
  1 AS `bed_type`,
  1 AS `view_direction`,
  1 AS `thumbnail`,
  1 AS `room_status`,
  1 AS `category_id`,
  1 AS `category_name`,
  1 AS `category_slug`,
  1 AS `total_inventory`,
  1 AS `reserved_inventory` */;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `v_active_bookings`
--

/*!50001 DROP VIEW IF EXISTS `v_active_bookings`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8 */;
/*!50001 SET character_set_results     = utf8 */;
/*!50001 SET collation_connection      = utf8_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_active_bookings` AS select `b`.`booking_id` AS `booking_id`,`b`.`booking_code` AS `booking_code`,`b`.`customer_name` AS `customer_name`,`b`.`customer_phone` AS `customer_phone`,`b`.`customer_email` AS `customer_email`,`b`.`check_in` AS `check_in`,`b`.`check_out` AS `check_out`,to_days(`b`.`check_out`) - to_days(`b`.`check_in`) AS `total_nights`,`b`.`total_amount` AS `total_amount`,`b`.`status` AS `booking_status`,`bi`.`item_id` AS `item_id`,`bi`.`room_id` AS `room_id`,`bi`.`room_name` AS `room_name`,`bi`.`unit_price` AS `unit_price`,`p`.`payment_id` AS `payment_id`,`p`.`payment_method` AS `payment_method`,`p`.`payment_status` AS `payment_status`,`r`.`thumbnail` AS `thumbnail`,`rc`.`category_name` AS `category_name` from ((((`bookings` `b` left join `booking_items` `bi` on(`b`.`booking_id` = `bi`.`booking_id`)) left join `payments` `p` on(`b`.`booking_id` = `p`.`booking_id`)) left join `rooms` `r` on(`bi`.`room_id` = `r`.`room_id`)) left join `room_categories` `rc` on(`r`.`category_id` = `rc`.`category_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_room_catalog`
--

/*!50001 DROP VIEW IF EXISTS `v_room_catalog`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8 */;
/*!50001 SET character_set_results     = utf8 */;
/*!50001 SET collation_connection      = utf8_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_room_catalog` AS select `r`.`room_id` AS `room_id`,`r`.`room_number` AS `room_number`,`r`.`room_name` AS `room_name`,`r`.`slug` AS `room_slug`,`r`.`price` AS `price`,`r`.`sale_price` AS `sale_price`,coalesce(`r`.`sale_price`,`r`.`price`) AS `active_price`,`r`.`area` AS `area`,`r`.`capacity` AS `capacity`,`r`.`bed_type` AS `bed_type`,`r`.`view_direction` AS `view_direction`,`r`.`thumbnail` AS `thumbnail`,`r`.`status` AS `room_status`,`rc`.`category_id` AS `category_id`,`rc`.`category_name` AS `category_name`,`rc`.`slug` AS `category_slug`,coalesce(`ri`.`total_rooms`,1) AS `total_inventory`,coalesce(`ri`.`reserved_rooms`,0) AS `reserved_inventory` from ((`rooms` `r` join `room_categories` `rc` on(`r`.`category_id` = `rc`.`category_id`)) left join `room_inventory` `ri` on(`r`.`room_id` = `ri`.`room_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-27 18:45:48
