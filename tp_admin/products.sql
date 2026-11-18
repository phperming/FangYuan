-- MySQL dump 10.13  Distrib 8.0.37, for Linux (x86_64)
--
-- Host: localhost    Database: sms_api
-- ------------------------------------------------------
-- Server version	8.0.37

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
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `product_id` int NOT NULL AUTO_INCREMENT COMMENT '产品ID',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '产品名称',
  `api_pid` int DEFAULT '0' COMMENT '对应API方的pid（资源方一）',
  `p2` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '' COMMENT '对应API方的product（资源方二）',
  `p3` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '' COMMENT '对应API方act（资源方三）',
  `p4` int DEFAULT '0' COMMENT '对应API方productID（资源方四）',
  `p5` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '' COMMENT '对应API方business（资源方五）',
  `p6` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT '' COMMENT '对应API方appCode（资源方六）',
  `p7` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT '对应API方appCode（资源方七）',
  `p8` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`product_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=151 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='平台产品表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Whatsapp 印度',6,'Whatsapp-IN','wa',6,'ws','WhatsApp','wa',NULL),(2,'WhatsApp 混合',6,'Whatsapp','wa',6,'ws','WhatsApp','wa',NULL),(3,'VK',3,'VK','vk',0,'','','',NULL),(4,'Telegram 印度',9,'','tg',190,'tg','Telegram','tg',NULL),(5,'Telegram 混合',9,'Telegram','tg',190,'tg','Telegram','tg',NULL),(6,'Google',6,'Gmail','gg',9,'','','go',NULL),(7,'Facebook',7,'Facebook','fb',0,'','','fb',NULL),(9,'Tinder',9,'Tinder','',0,'','','oi',NULL),(10,'LINE',10,'Line','li',17,'','','ln',NULL),(13,'Plenty',13,'','',0,'','','pf',NULL),(14,'Kakaotalk',14,'Kakaotalk','',0,'','','kt',NULL),(15,'eBay',15,'eBay','',0,'','','dh',NULL),(16,'PayPal',16,'PayPal','',0,'','','payp',NULL),(17,'Nike',17,'Nike','',0,'','','ew',NULL),(18,'Viber',18,'Viber','vb',18,'viber','','vi',NULL),(19,'Naver',19,'Naver','',0,'','','nv',NULL),(20,'Uber',20,'Uber','',0,'','','ub',NULL),(21,'Netflix',21,'Netflix','',0,'','','nf',NULL),(22,'Twitter',22,'Twitter','tw',0,'','','tw',NULL),(23,'Microsoft',23,'Microsoft','',0,'','','mm',NULL),(24,'Instagram',24,'Instagram','it',10,'','Instagram','ig',NULL),(25,'foodpanda',25,'FoodPanda','',0,'','','nz',NULL),(26,'Shopee',26,'Shopee','',0,'','','ka',NULL),(27,'Imo',27,'Imo','',0,'','','im',NULL),(28,'craigslist',28,'Craigslist','',0,'','','wc',NULL),(29,'Yahoo',29,'Yahoo','yh',0,'','','mb',NULL),(30,'Papara',30,'Papara','',0,'','',NULL,NULL),(31,'Amazon',31,'Amazon','',0,'','','am',NULL),(32,'BitClout',32,'BitClout','',0,'','',NULL,NULL),(33,'adidas',33,'Adidas','',0,'','','an',NULL),(34,'Hopi',34,'Hopi','',0,'','',NULL,NULL),(35,'iFood',35,'IFood','',0,'','',NULL,NULL),(37,'Signal',37,'Signal','',0,'','','bw',NULL),(38,'Yemeksepeti',38,'Yemeksepeti','',0,'','',NULL,NULL),(40,'Moneylion',40,'MoneyLion','',0,'','','qo',NULL),(42,'Apple',98,'Apple','',0,'','','wx',NULL),(43,'zalo',43,'zalo','zl',0,'','','mj',NULL),(44,'Yalla',46,'Yalla','',0,'','','yl',NULL),(45,'Skout',47,'','',0,'','','skt',NULL),(46,'Coinbase',50,'Coinbase','',0,'','','re',NULL),(47,'AOL',51,'','',0,'','','pm',NULL),(48,'Lazada',52,'Lazada','',0,'','','dl',NULL),(49,'Deliveroo',53,'Deliveroo','',0,'','','zk',NULL),(50,'Careem',54,'Careem','',0,'','',NULL,NULL),(51,'Steam',56,'Steam','',0,'','','mt',NULL),(52,'Blizzard',57,'Blizzard','',0,'','','bz',NULL),(53,'Womply',59,'','',0,'','',NULL,NULL),(54,'Geyir',62,'','',0,'','',NULL,NULL),(55,'Ctpc',64,'','',0,'','',NULL,NULL),(56,'venmo',65,'Venmo','',0,'','','yy',NULL),(57,'Albert',67,'','',0,'','',NULL,NULL),(58,'Dream11',68,'Dream11','de',0,'','','ve',NULL),(59,'Sneakerboy',69,'','',0,'','',NULL,NULL),(60,'gofundme',70,'','',0,'','',NULL,NULL),(61,'HEPSIBURADA',71,'Hepsiburada','',0,'','',NULL,NULL),(62,'lifepay',72,'','',0,'','',NULL,NULL),(63,'WithlYC',75,'','',0,'','',NULL,NULL),(64,'Poshmark',76,'','',0,'','','oz',NULL),(65,'HB',77,'','',0,'','',NULL,NULL),(66,'myy_app',78,'','',0,'','',NULL,NULL),(67,'Discord',84,'Discord','dc',0,'','','ds',NULL),(68,'Zogo',92,'','',0,'','',NULL,NULL),(69,'OLX',93,'OLX','',0,'','',NULL,NULL),(70,'Bolt',94,'','',0,'','','tx',NULL),(71,'Walmart',95,'','',0,'','','wr',NULL),(72,'Okcupid',96,'Okcupid','',0,'','','vm',NULL),(73,'Hinge',97,'Hinge','',0,'','','vz',NULL),(74,'GoogleVoice',99,'GoogleVoice','',0,'','',NULL,NULL),(75,'Payoneer',102,'Payoneer','',0,'','','payn',NULL),(76,'BlaBlaCar',103,'','',0,'','',NULL,NULL),(77,'MailRu',104,'','',0,'','',NULL,NULL),(78,'Paysafecard',105,'','',0,'','',NULL,NULL),(79,'PaxFuL',106,'','',0,'','',NULL,NULL),(80,'Yandex',107,'','',0,'','','ya',NULL),(81,'Airbnb',108,'Airbnb','',0,'','',NULL,NULL),(82,'Hotmail',109,'','',0,'','',NULL,NULL),(83,'Wolt',111,'Wolt','',0,'','','rr',NULL),(84,'ProtonMail',112,'','',0,'','',NULL,NULL),(85,'Happn',113,'','',0,'','',NULL,NULL),(86,'Bumble',114,'Bumble','',0,'','','mo',NULL),(87,'Skype',115,'Skype','',0,'','',NULL,NULL),(88,'PayTM',117,'','',0,'','',NULL,NULL),(89,'Hepsi',122,'','',0,'','',NULL,NULL),(90,'Revolut',123,'','',0,'','','ij',NULL),(91,'Ininal',124,'Ininal','',0,'','',NULL,NULL),(92,'Parimatch',125,'','',0,'','',NULL,NULL),(93,'Yubo',126,'','',0,'','',NULL,NULL),(94,'OffGamers',127,'','',0,'','',NULL,NULL),(95,'Grindr',128,'Grindr','',0,'','','yw',NULL),(96,'99app',129,'','',0,'','',NULL,NULL),(97,'Binance',130,'','',0,'','',NULL,NULL),(98,'Moj',285,'','mj',0,'','',NULL,NULL),(99,'CMB',390,'','',0,'','',NULL,NULL),(100,'Pyyp',391,'','',0,'','',NULL,NULL),(101,'OLDUBIL',392,'OlduBil','',0,'','',NULL,NULL),(102,'Trendyol',393,'Trendyol','',0,'','',NULL,NULL),(103,'Astropay',394,'','',0,'','',NULL,NULL),(104,'HUD',395,'','',0,'','',NULL,NULL),(105,'doordash',396,'DoorDash','',0,'','','ac',NULL),(106,'Rumble',397,'','',0,'','',NULL,NULL),(107,'WalletHub',398,'','',0,'','','wlhb',NULL),(108,'RICEPO',399,'','',0,'','',NULL,NULL),(109,'DOSI',400,'','',0,'','',NULL,NULL),(110,'Uygulamaya',401,'','',0,'','',NULL,NULL),(111,'WalmartMoneyCard',402,'','',0,'','',NULL,NULL),(112,'Stash',403,'','',0,'','',NULL,NULL),(113,'foloosi',414,'','',0,'','',NULL,NULL),(114,'trip',416,'','',0,'','',NULL,NULL),(115,'Winzo',417,'Winzo','wz',0,'','',NULL,NULL),(116,'RummyNabob',420,'','',0,'','',NULL,NULL),(117,'RummyCulture',421,'','',0,'','',NULL,NULL),(118,'IPLwin',422,'','',0,'','',NULL,NULL),(119,'TradingLeauges',423,'','',0,'','',NULL,NULL),(120,'Airtel',424,'','',0,'','',NULL,NULL),(121,'Jiomart',425,'','',0,'','',NULL,NULL),(122,'RummyOla',426,'','',0,'','',NULL,NULL),(123,'Hobigames',427,'','',0,'','',NULL,NULL),(124,'Rush',428,'','',0,'','',NULL,NULL),(125,'Investro',429,'','',0,'','',NULL,NULL),(126,'tiktok',415,'tiktok','',0,'','','lf',NULL),(127,'OpenAI',382,'OpenAI','',0,'','',NULL,NULL),(128,'Zupee',315,'Zupee','',0,'','',NULL,NULL),(129,'GoChat',446,'','',0,'','',NULL,NULL),(130,'noon',444,'','',0,'','',NULL,NULL),(131,'sadapay',445,'','',0,'','',NULL,NULL),(132,'GMS',451,'GMS','gm',189,'gms','gms',NULL,'rcs'),(133,'linkedin',168,'LinkedIn','lk',0,'','','tn',NULL),(134,'swiggy',378,'','',0,'','',NULL,NULL),(135,'ozan',1009,'','',0,'','',NULL,NULL),(136,'IRCTC',377,'IRCTC','ir',164,'','',NULL,NULL),(137,'claude',0,'','',0,'','',NULL,NULL),(138,'Anthropic',0,'','',0,'','',NULL,NULL),(139,'Fastwin',1015,'','',0,'','',NULL,NULL),(140,'Flipkart',434,'','',0,'','',NULL,NULL),(141,'MEESHO',435,'','',0,'','',NULL,NULL),(142,'Bajaj',1000,'','',0,'','',NULL,NULL),(143,'ludoplus',1016,'','',0,'','',NULL,NULL),(144,'comfirmtkt',1017,'','',0,'','',NULL,NULL),(145,'Namaskar',1019,'','',0,'','',NULL,NULL),(146,'temu',985,'temu','',0,'','','ep',NULL),(147,'hpgas',1026,'','',0,'','',NULL,NULL),(150,'Suno',0,'','su',209,'','','sno',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-11 14:02:02
