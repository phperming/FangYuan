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
-- Table structure for table `channel_config`
--

DROP TABLE IF EXISTS `channel_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `channel_config` (
  `id` int NOT NULL AUTO_INCREMENT COMMENT '渠道ID',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '渠道名称',
  `channel` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '渠道号，API提供',
  `secretkey` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '秘钥，API提供',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态，1启用，2禁用，3已删除',
  `remark` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '备注',
  `source_type` tinyint NOT NULL DEFAULT '0' COMMENT '渠道来源，1：资源方一、2：资源方二、3：资源方三、4：资源方四、5：资源方五、6资源方六、7资源方七',
  `limit_pids` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '已经限制拿号的产品，多个用逗号隔开',
  `curl_ip` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '请求出口IP',
  `cp` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci COMMENT '国家价格配置，json数据，国家编码 => 价格：{"AA":1.5,"TH":1.6,"US":1.7}',
  `chn` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '渠道国家配置，国家编码，多个用逗号隔开',
  `currency` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '币种',
  `req_rate` int NOT NULL DEFAULT '100' COMMENT '请求转发率，默认100',
  `create_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  `update_time` int NOT NULL DEFAULT '0' COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC COMMENT='渠道配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `channel_config`
--

LOCK TABLES `channel_config` WRITE;
/*!40000 ALTER TABLE `channel_config` DISABLE KEYS */;
INSERT INTO `channel_config` VALUES (1,'小楠-混合','126','=$wxwFO7',1,'xiaonan2',6,'','',NULL,'','',80,1748609683,1757354230),(2,'小楠-印度','127','=X8FuYxc',1,'xiaonan2',6,'','',NULL,'','',100,1749038905,0),(3,'YH-混合','M4qu0XIU','19bbc15b15a14332a8c33ba3c3190f79',1,'YH',4,'','',NULL,'','',50,1749097345,1757559401),(4,'小楠-混合1','wan34','EPF8T8VBE8YS2AAFM42PY9D4DQL7M39Z',3,'xiaonan',5,'','',NULL,'','',50,1750140357,1750743836),(5,'ALI','onlyyouyou666@gmail.com','qJbwmHW8ygunjeRkUsgcQMaVRxwQIpwXRHIxUxfpj52nQl89v7',3,'',7,'','',NULL,'','',80,1751361106,1754995371),(6,'w34-混合','wan34','EPF8T8VBE8YS2AAFM42PY9D4DQL7M39Z',1,'w34',5,'','',NULL,'','',10,1754295523,1757477787),(7,'小楠-GMS','XN-GMS','WMX5QCYPS7K69E2EAU0IUR2OZNVLUHVX',2,'XN-GMS',8,'','',NULL,'','',1,1756203069,1757388128);
/*!40000 ALTER TABLE `channel_config` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-11 14:09:38
