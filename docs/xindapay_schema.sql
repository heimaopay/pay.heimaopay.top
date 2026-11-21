-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: xindapay
-- ------------------------------------------------------
-- Server version	8.0.46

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
-- Table structure for table `pay_alipay_bill`
--

DROP TABLE IF EXISTS `pay_alipay_bill`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_alipay_bill` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL COMMENT '商户ID',
  `trade_time` datetime DEFAULT NULL COMMENT '交易时间',
  `category` varchar(64) DEFAULT '' COMMENT '交易分类',
  `counterparty` varchar(128) DEFAULT '' COMMENT '交易对方',
  `counterparty_account` varchar(128) DEFAULT '' COMMENT '对方账号',
  `product` varchar(255) DEFAULT '' COMMENT '商品说明',
  `direction` varchar(16) DEFAULT '' COMMENT '收/支',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '金额',
  `pay_method` varchar(64) DEFAULT '' COMMENT '收付款方式',
  `trade_status` varchar(32) DEFAULT '' COMMENT '交易状态',
  `alipay_trade_no` varchar(64) DEFAULT '' COMMENT '支付宝交易号',
  `merchant_trade_no` varchar(64) DEFAULT '' COMMENT '商家订单号',
  `remark` varchar(255) DEFAULT '' COMMENT '备注',
  `matched_trade_no` char(19) DEFAULT NULL COMMENT '匹配的系统订单号',
  `match_status` tinyint(1) DEFAULT '0' COMMENT '0未匹配 1已匹配 2金额不符',
  `batch_id` varchar(32) DEFAULT '' COMMENT '上传批次号',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `deleted_by` int unsigned DEFAULT '0',
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `trade_time` (`trade_time`),
  KEY `match_status` (`match_status`),
  KEY `batch_id` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='支付宝官方账单';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_anounce`
--

DROP TABLE IF EXISTS `pay_anounce`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_anounce` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `content` text,
  `color` varchar(10) DEFAULT NULL,
  `sort` int NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_apk_order`
--

DROP TABLE IF EXISTS `pay_apk_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_apk_order` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL,
  `trade_no` varchar(64) DEFAULT '',
  `license_code` varchar(32) DEFAULT '',
  `amount` decimal(10,2) DEFAULT '50.00',
  `days` int DEFAULT '30',
  `status` tinyint DEFAULT '0' COMMENT '0待支付 1已支付 2已发码',
  `pay_type` varchar(20) DEFAULT 'usdt',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `paytime` datetime DEFAULT NULL,
  `receive_type` varchar(20) DEFAULT 'tg' COMMENT 'tg/email',
  `receive_value` varchar(100) DEFAULT '' COMMENT 'TG ID 或 邮箱',
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`),
  KEY `idx_trade_no` (`trade_no`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_batch`
--

DROP TABLE IF EXISTS `pay_batch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_batch` (
  `batch` varchar(20) NOT NULL,
  `allmoney` decimal(10,2) NOT NULL,
  `count` int NOT NULL DEFAULT '0',
  `time` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`batch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_blacklist`
--

DROP TABLE IF EXISTS `pay_blacklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_blacklist` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `content` varchar(50) NOT NULL,
  `addtime` datetime NOT NULL,
  `endtime` datetime DEFAULT NULL,
  `remark` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content` (`content`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_bot_log`
--

DROP TABLE IF EXISTS `pay_bot_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_bot_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `bot` varchar(16) NOT NULL COMMENT 'main/customer/sandbox',
  `tg_id` bigint DEFAULT NULL,
  `username` varchar(64) DEFAULT NULL,
  `action` varchar(32) DEFAULT NULL COMMENT 'message/callback/command',
  `content` text COMMENT 'raw content max 500 chars',
  `update_id` bigint DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bot_time` (`bot`,`created_at`),
  KEY `idx_tg` (`tg_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_cache`
--

DROP TABLE IF EXISTS `pay_cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_cache` (
  `k` varchar(32) NOT NULL,
  `v` longtext,
  `expire` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_channel`
--

DROP TABLE IF EXISTS `pay_channel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_channel` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `mode` tinyint(1) DEFAULT '0',
  `type` int unsigned NOT NULL,
  `plugin` varchar(30) NOT NULL,
  `name` varchar(30) NOT NULL,
  `rate` decimal(5,2) NOT NULL DEFAULT '100.00',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `apptype` varchar(50) DEFAULT NULL,
  `daytop` int DEFAULT '0',
  `daystatus` tinyint(1) DEFAULT '0',
  `paymin` varchar(10) DEFAULT NULL,
  `paymax` varchar(10) DEFAULT NULL,
  `appwxmp` int DEFAULT NULL,
  `appwxa` int DEFAULT NULL,
  `costrate` decimal(5,2) DEFAULT NULL,
  `config` text,
  `daymaxorder` int DEFAULT '0',
  `timestart` int DEFAULT NULL,
  `timestop` int DEFAULT NULL,
  `belong_province` varchar(20) DEFAULT '' COMMENT '归属省份',
  `belong_city` varchar(20) DEFAULT '' COMMENT '归属城市',
  PRIMARY KEY (`id`),
  KEY `type` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_config`
--

DROP TABLE IF EXISTS `pay_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_config` (
  `k` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `v` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_demo_orders`
--

DROP TABLE IF EXISTS `pay_demo_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_demo_orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` varchar(64) NOT NULL,
  `tg_user_id` bigint NOT NULL,
  `chat_id` bigint NOT NULL,
  `amount` decimal(10,2) DEFAULT '2.00',
  `status` tinyint DEFAULT '0' COMMENT '0待支付 1已支付 2已发放',
  `trade_id` varchar(64) DEFAULT '',
  `created_at` int DEFAULT NULL,
  `paid_at` int DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `idx_user` (`tg_user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_domain`
--

DROP TABLE IF EXISTS `pay_domain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_domain` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `domain` varchar(128) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `domain` (`domain`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_group`
--

DROP TABLE IF EXISTS `pay_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_group` (
  `gid` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `info` varchar(1024) DEFAULT NULL,
  `isbuy` tinyint(1) NOT NULL DEFAULT '0',
  `price` decimal(10,2) DEFAULT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `expire` int NOT NULL DEFAULT '0',
  `config` text,
  `settings` text,
  `visible` varchar(30) DEFAULT NULL,
  `index` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`gid`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_invitecode`
--

DROP TABLE IF EXISTS `pay_invitecode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_invitecode` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `addtime` datetime NOT NULL,
  `usetime` datetime DEFAULT NULL,
  `uid` int DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_iproute`
--

DROP TABLE IF EXISTS `pay_iproute`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_iproute` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL DEFAULT '0',
  `match_province` varchar(20) NOT NULL DEFAULT '' COMMENT '匹配省份，空=不限',
  `match_city` varchar(20) NOT NULL DEFAULT '' COMMENT '匹配城市，空=不限',
  `match_isp` varchar(20) NOT NULL DEFAULT '' COMMENT '匹配运营商，空=不限',
  `channel_id` int NOT NULL DEFAULT '0',
  `target_url` varchar(255) DEFAULT '',
  `priority` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_match` (`uid`,`match_province`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_license`
--

DROP TABLE IF EXISTS `pay_license`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_license` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` char(20) NOT NULL,
  `uid` int unsigned DEFAULT NULL,
  `email` varchar(100) DEFAULT '',
  `device_id` varchar(64) DEFAULT NULL,
  `device_info` varchar(200) DEFAULT '',
  `token` char(48) DEFAULT NULL,
  `status` tinyint(1) DEFAULT '0',
  `is_trial` tinyint(1) DEFAULT '0',
  `expire_time` datetime DEFAULT NULL,
  `activate_time` datetime DEFAULT NULL,
  `last_beat` datetime DEFAULT NULL,
  `remark` varchar(100) DEFAULT '',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `secret` char(32) DEFAULT '' COMMENT 'APK上报密钥',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `uid` (`uid`),
  KEY `status` (`status`),
  KEY `token` (`token`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_listen_log`
--

DROP TABLE IF EXISTS `pay_listen_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_listen_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned DEFAULT '0' COMMENT '商户ID',
  `pkg` varchar(64) DEFAULT '' COMMENT 'App包名',
  `amount` decimal(10,2) DEFAULT '0.00' COMMENT '金额',
  `raw` text COMMENT '通知原文',
  `report_time` datetime DEFAULT NULL COMMENT 'App上报时间',
  `server_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '服务器接收时间',
  `order_trade_no` char(19) DEFAULT NULL COMMENT '匹配订单号',
  `match_status` tinyint(1) DEFAULT '0' COMMENT '0未匹配 1已匹配',
  `ip` varchar(50) DEFAULT '' COMMENT '来源IP',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `match_status` (`match_status`),
  KEY `server_time` (`server_time`)
) ENGINE=InnoDB AUTO_INCREMENT=2945 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='到账监听日志';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_log`
--

DROP TABLE IF EXISTS `pay_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `type` varchar(20) DEFAULT NULL,
  `date` datetime NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `city` varchar(20) DEFAULT NULL,
  `data` text,
  PRIMARY KEY (`id`),
  KEY `logincheck` (`ip`,`date`,`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_mail_campaign`
--

DROP TABLE IF EXISTS `pay_mail_campaign`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_mail_campaign` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL DEFAULT '0',
  `tpl_id` int unsigned DEFAULT '0',
  `name` varchar(128) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `from_email` varchar(128) NOT NULL,
  `from_name` varchar(64) DEFAULT NULL,
  `body_html` mediumtext,
  `total_count` int unsigned DEFAULT '0',
  `sent_count` int unsigned DEFAULT '0',
  `failed_count` int unsigned DEFAULT '0',
  `open_count` int unsigned DEFAULT '0',
  `unique_open_count` int unsigned DEFAULT '0',
  `click_count` int unsigned DEFAULT '0',
  `unique_click_count` int unsigned DEFAULT '0',
  `status` tinyint DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `started_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`),
  KEY `idx_tpl` (`tpl_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_mail_event`
--

DROP TABLE IF EXISTS `pay_mail_event`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_mail_event` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int unsigned NOT NULL,
  `recipient_id` int unsigned NOT NULL,
  `token` char(32) NOT NULL,
  `event_type` varchar(10) NOT NULL,
  `event_name` varchar(32) DEFAULT NULL,
  `event_data` text,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `target_url` varchar(512) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_campaign_time` (`campaign_id`,`created_at`),
  KEY `idx_token` (`token`),
  KEY `idx_type` (`event_type`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_mail_pending`
--

DROP TABLE IF EXISTS `pay_mail_pending`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_mail_pending` (
  `id` int NOT NULL AUTO_INCREMENT,
  `trade_no` char(19) NOT NULL,
  `uid` int unsigned NOT NULL,
  `to_email` varchar(100) NOT NULL,
  `token` char(64) NOT NULL,
  `action` varchar(10) DEFAULT NULL,
  `status` tinyint DEFAULT '0' COMMENT '0待确认 1已确认 2已忽略',
  `sent_at` datetime NOT NULL,
  `expire_at` datetime NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `confirm_ip` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_token` (`token`),
  KEY `idx_trade` (`trade_no`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='邮件推送回调待确认';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_mail_recipient`
--

DROP TABLE IF EXISTS `pay_mail_recipient`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_mail_recipient` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int unsigned NOT NULL,
  `token` char(32) NOT NULL,
  `to_email` varchar(128) NOT NULL,
  `uid` int unsigned DEFAULT NULL,
  `status` tinyint DEFAULT '0',
  `priority` tinyint DEFAULT '0',
  `sent_at` datetime DEFAULT NULL,
  `error_msg` varchar(255) DEFAULT NULL,
  `open_count` int unsigned DEFAULT '0',
  `first_open_at` datetime DEFAULT NULL,
  `last_open_at` datetime DEFAULT NULL,
  `click_count` int unsigned DEFAULT '0',
  `first_click_at` datetime DEFAULT NULL,
  `last_click_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_token` (`token`),
  KEY `idx_campaign` (`campaign_id`),
  KEY `idx_email` (`to_email`),
  KEY `idx_uid` (`uid`),
  KEY `idx_priority` (`priority`)
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_mail_template`
--

DROP TABLE IF EXISTS `pay_mail_template`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_mail_template` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(128) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body_html` mediumtext,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_order`
--

DROP TABLE IF EXISTS `pay_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_order` (
  `trade_no` char(19) NOT NULL,
  `out_trade_no` varchar(150) NOT NULL,
  `api_trade_no` varchar(150) DEFAULT NULL,
  `uid` int unsigned NOT NULL,
  `tid` tinyint unsigned NOT NULL DEFAULT '0',
  `type` int unsigned NOT NULL,
  `channel` int unsigned NOT NULL,
  `name` varchar(64) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `realmoney` decimal(10,2) DEFAULT NULL,
  `getmoney` decimal(10,2) DEFAULT NULL,
  `profitmoney` decimal(10,2) DEFAULT NULL,
  `refundmoney` decimal(10,2) DEFAULT NULL,
  `notify_url` varchar(255) DEFAULT NULL,
  `return_url` varchar(255) DEFAULT NULL,
  `param` text,
  `addtime` datetime NOT NULL,
  `endtime` datetime DEFAULT NULL,
  `date` date DEFAULT NULL,
  `domain` varchar(64) DEFAULT NULL,
  `domain2` varchar(64) DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `buyer` varchar(100) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `notify` int NOT NULL DEFAULT '0',
  `notifytime` datetime DEFAULT NULL,
  `invite` int unsigned NOT NULL DEFAULT '0',
  `invitemoney` decimal(10,2) DEFAULT NULL,
  `combine` tinyint(1) NOT NULL DEFAULT '0',
  `profits` int NOT NULL DEFAULT '0',
  `profits2` int NOT NULL DEFAULT '0',
  `settle` tinyint(1) NOT NULL DEFAULT '0',
  `subchannel` int NOT NULL DEFAULT '0',
  `payurl` varchar(500) DEFAULT NULL,
  `ext` text,
  `version` tinyint(1) NOT NULL DEFAULT '0',
  `bill_trade_no` varchar(150) DEFAULT NULL,
  `bill_mch_trade_no` varchar(150) DEFAULT NULL,
  `mobile` varchar(100) DEFAULT NULL,
  `cert_info` varchar(300) DEFAULT NULL,
  `province` varchar(2) DEFAULT NULL,
  `is_test` tinyint(1) DEFAULT '0' COMMENT '1=测试沙箱订单',
  `test_tg_id` bigint DEFAULT '0',
  PRIMARY KEY (`trade_no`),
  KEY `uid` (`uid`),
  KEY `out_trade_no` (`out_trade_no`,`uid`),
  KEY `api_trade_no` (`api_trade_no`),
  KEY `bill_trade_no` (`bill_trade_no`),
  KEY `bill_mch_trade_no` (`bill_mch_trade_no`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_plugin`
--

DROP TABLE IF EXISTS `pay_plugin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_plugin` (
  `name` varchar(30) NOT NULL,
  `showname` varchar(60) DEFAULT NULL,
  `author` varchar(60) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `types` varchar(500) DEFAULT NULL,
  `transtypes` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_plugin_inquiry`
--

DROP TABLE IF EXISTS `pay_plugin_inquiry`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_plugin_inquiry` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL,
  `plugin` varchar(30) NOT NULL,
  `tg_id` bigint DEFAULT NULL,
  `message` varchar(500) DEFAULT '',
  `status` tinyint(1) DEFAULT '0',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `plugin` (`plugin`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_plugin_market`
--

DROP TABLE IF EXISTS `pay_plugin_market`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_plugin_market` (
  `plugin` varchar(30) NOT NULL,
  `subtitle` varchar(100) DEFAULT '',
  `price_usdt` decimal(10,2) DEFAULT '0.00',
  `sort` int DEFAULT '0',
  `status` tinyint(1) DEFAULT '1',
  `remark` varchar(200) DEFAULT '',
  `features` text,
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`plugin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_psorder`
--

DROP TABLE IF EXISTS `pay_psorder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_psorder` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `rid` int NOT NULL,
  `trade_no` char(19) NOT NULL,
  `api_trade_no` varchar(150) NOT NULL,
  `sub_trade_no` varchar(25) DEFAULT NULL,
  `settle_no` varchar(150) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `result` text,
  `addtime` datetime DEFAULT NULL,
  `delay` tinyint(1) NOT NULL DEFAULT '0',
  `retry` tinyint(1) NOT NULL DEFAULT '0',
  `rdata` text,
  PRIMARY KEY (`id`),
  KEY `trade_no` (`trade_no`),
  KEY `addtime` (`addtime`,`delay`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_psreceiver`
--

DROP TABLE IF EXISTS `pay_psreceiver`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_psreceiver` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `channel` int NOT NULL,
  `subchannel` int DEFAULT NULL,
  `mode` tinyint(1) NOT NULL DEFAULT '0',
  `uid` int DEFAULT NULL,
  `account` varchar(128) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `rate` varchar(10) DEFAULT NULL,
  `minmoney` varchar(10) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `info` varchar(1024) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `channel` (`channel`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_qrcode`
--

DROP TABLE IF EXISTS `pay_qrcode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_qrcode` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL DEFAULT '0',
  `channel` varchar(20) NOT NULL DEFAULT 'wechat',
  `category` varchar(20) DEFAULT 'qrcode' COMMENT 'qrcode/account/token',
  `remark` varchar(64) DEFAULT '',
  `qrcode_content` text,
  `qrcode_img` varchar(255) DEFAULT '',
  `pay_account` varchar(100) DEFAULT '' COMMENT '账号/手机号/卡号',
  `pay_name` varchar(50) DEFAULT '' COMMENT '户名/收款人',
  `pay_bank` varchar(50) DEFAULT '' COMMENT '银行名称',
  `pay_extra` text COMMENT '口令/额外内容',
  `use_count` int NOT NULL DEFAULT '0',
  `last_used` int NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  `float_rate` decimal(5,2) DEFAULT '0.00' COMMENT '金额浮动百分比',
  `min_amount` decimal(10,2) DEFAULT '0.00' COMMENT '单笔最低',
  `max_amount` decimal(10,2) DEFAULT '0.00' COMMENT '单笔最高',
  `day_limit` int DEFAULT '0' COMMENT '每日笔数限制',
  `day_max_amount` decimal(10,2) DEFAULT '0.00' COMMENT '每日金额限制',
  `today_count` int DEFAULT '0' COMMENT '今日已用笔数',
  `today_amount` decimal(10,2) DEFAULT '0.00' COMMENT '今日已用金额',
  `today_date` date DEFAULT NULL COMMENT '统计日期',
  `group_id` bigint DEFAULT '0',
  `operator_tg` bigint DEFAULT '0',
  `operator_name` varchar(64) DEFAULT '',
  `mail_to` varchar(255) DEFAULT NULL COMMENT '码绑定的收件邮箱',
  `mail_enabled` tinyint(1) DEFAULT '0' COMMENT '该码是否启用邮件推送',
  `region_province` varchar(20) DEFAULT NULL COMMENT '归属省份',
  `region_city` varchar(30) DEFAULT NULL COMMENT '归属城市',
  `is_test` tinyint(1) DEFAULT '0' COMMENT '1=测试沙箱码',
  `test_tg_id` bigint DEFAULT '0',
  `bind_ip` varchar(45) DEFAULT NULL,
  `bind_province` varchar(20) DEFAULT NULL,
  `bind_city` varchar(30) DEFAULT NULL,
  `weight` int unsigned NOT NULL DEFAULT '100' COMMENT '权重（默认100，越大越容易被选中）',
  PRIMARY KEY (`id`),
  KEY `idx_uid_channel` (`uid`,`channel`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_qrcode_route`
--

DROP TABLE IF EXISTS `pay_qrcode_route`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_qrcode_route` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL COMMENT '上级商户 uid（只有他能配）',
  `name` varchar(64) NOT NULL COMMENT '规则名',
  `match_type` varchar(16) NOT NULL COMMENT 'province/city/ip/device/weight/all',
  `match_value` text NOT NULL COMMENT 'JSON 匹配值',
  `priority` int DEFAULT '100' COMMENT '越小越优先',
  `status` tinyint DEFAULT '1',
  `remark` varchar(255) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_uid` (`uid`),
  KEY `idx_priority` (`priority`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_record`
--

DROP TABLE IF EXISTS `pay_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_record` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL,
  `action` tinyint(1) NOT NULL DEFAULT '0',
  `money` decimal(10,2) NOT NULL,
  `oldmoney` decimal(10,2) NOT NULL,
  `newmoney` decimal(10,2) NOT NULL,
  `type` varchar(20) DEFAULT NULL,
  `trade_no` varchar(64) DEFAULT NULL,
  `date` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `trade_no` (`trade_no`)
) ENGINE=InnoDB AUTO_INCREMENT=505 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_refundorder`
--

DROP TABLE IF EXISTS `pay_refundorder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_refundorder` (
  `refund_no` char(19) NOT NULL,
  `out_refund_no` varchar(150) NOT NULL,
  `trade_no` char(19) NOT NULL,
  `uid` int NOT NULL DEFAULT '0',
  `money` decimal(10,2) NOT NULL,
  `reducemoney` decimal(10,2) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  PRIMARY KEY (`refund_no`),
  KEY `out_refund_no` (`out_refund_no`,`uid`),
  KEY `trade_no` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_regcode`
--

DROP TABLE IF EXISTS `pay_regcode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_regcode` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `scene` varchar(20) NOT NULL DEFAULT '',
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `code` varchar(32) NOT NULL,
  `to` varchar(32) DEFAULT NULL,
  `time` int NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `errcount` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `code` (`to`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_risk`
--

DROP TABLE IF EXISTS `pay_risk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_risk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `url` varchar(64) DEFAULT NULL,
  `content` varchar(64) DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_roll`
--

DROP TABLE IF EXISTS `pay_roll`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_roll` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` int unsigned NOT NULL,
  `name` varchar(30) NOT NULL,
  `kind` int unsigned NOT NULL DEFAULT '0',
  `info` text,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `index` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_route_log`
--

DROP TABLE IF EXISTS `pay_route_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_route_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `trade_no` varchar(32) NOT NULL,
  `uid` int unsigned DEFAULT '0',
  `client_ip` varchar(45) DEFAULT '',
  `province` varchar(32) DEFAULT '',
  `city` varchar(32) DEFAULT '',
  `isp` varchar(32) DEFAULT '',
  `device` varchar(16) DEFAULT '',
  `matched_rule_id` int unsigned DEFAULT '0',
  `matched_rule_name` varchar(64) DEFAULT '',
  `channel_id` int unsigned DEFAULT '0',
  `channel_name` varchar(64) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trade` (`trade_no`),
  KEY `idx_time` (`created_at`),
  KEY `idx_channel` (`channel_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_route_rule`
--

DROP TABLE IF EXISTS `pay_route_rule`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_route_rule` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL,
  `priority` int DEFAULT '100',
  `match_type` varchar(16) NOT NULL,
  `match_value` text NOT NULL,
  `channel_id` int unsigned DEFAULT '0',
  `status` tinyint DEFAULT '1',
  `remark` varchar(255) DEFAULT '',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_priority` (`priority`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_route_weight`
--

DROP TABLE IF EXISTS `pay_route_weight`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_route_weight` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `rule_id` int unsigned DEFAULT '0',
  `channel_id` int unsigned NOT NULL,
  `weight` int DEFAULT '100',
  `daily_limit` int DEFAULT '0',
  `daily_used` int DEFAULT '0',
  `last_reset` date DEFAULT NULL,
  `status` tinyint DEFAULT '1',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rule` (`rule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_sandbox_rate`
--

DROP TABLE IF EXISTS `pay_sandbox_rate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_sandbox_rate` (
  `tg_id` bigint NOT NULL,
  `hour_count` int DEFAULT '0',
  `day_count` int DEFAULT '0',
  `total_count` int DEFAULT '0',
  `hour_start` int DEFAULT '0',
  `day_start` int DEFAULT '0',
  `last_test` int DEFAULT '0',
  `created_at` int DEFAULT '0',
  `updated_at` int DEFAULT '0',
  PRIMARY KEY (`tg_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='沙箱测试限流';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_service_order`
--

DROP TABLE IF EXISTS `pay_service_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_service_order` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` int unsigned NOT NULL,
  `trade_no` varchar(64) NOT NULL,
  `months` int DEFAULT '1',
  `extra_devices` int DEFAULT '0',
  `amount` decimal(10,2) NOT NULL,
  `status` tinyint DEFAULT '0',
  `pay_type` varchar(20) DEFAULT 'usdt',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `paytime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_trade_no` (`trade_no`),
  KEY `idx_uid` (`uid`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_settle`
--

DROP TABLE IF EXISTS `pay_settle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_settle` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL,
  `batch` varchar(20) DEFAULT NULL,
  `auto` tinyint(1) NOT NULL DEFAULT '1',
  `type` tinyint(1) NOT NULL DEFAULT '1',
  `account` varchar(128) NOT NULL,
  `username` varchar(128) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `realmoney` decimal(10,2) NOT NULL,
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `transfer_no` varchar(64) DEFAULT NULL,
  `transfer_channel` int unsigned DEFAULT NULL,
  `transfer_status` tinyint(1) NOT NULL DEFAULT '0',
  `transfer_result` varchar(64) DEFAULT NULL,
  `transfer_date` datetime DEFAULT NULL,
  `transfer_ext` text,
  `result` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `batch` (`batch`),
  KEY `transfer_no` (`transfer_no`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_subchannel`
--

DROP TABLE IF EXISTS `pay_subchannel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_subchannel` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `channel` int NOT NULL,
  `uid` int NOT NULL,
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `info` text,
  `addtime` datetime DEFAULT NULL,
  `usetime` datetime DEFAULT NULL,
  `apply_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `channel` (`channel`),
  KEY `uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_suborder`
--

DROP TABLE IF EXISTS `pay_suborder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_suborder` (
  `sub_trade_no` varchar(25) NOT NULL,
  `trade_no` char(19) NOT NULL,
  `api_trade_no` varchar(150) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `refundmoney` decimal(10,2) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `settle` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`sub_trade_no`),
  KEY `trade_no` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_sys_request`
--

DROP TABLE IF EXISTS `pay_sys_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_sys_request` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tg_id` bigint NOT NULL,
  `req_type` varchar(50) DEFAULT NULL,
  `req_content` text,
  `status` tinyint DEFAULT '0' COMMENT '0待审批 1通过 2拒绝',
  `reviewer_id` bigint DEFAULT '0',
  `review_time` datetime DEFAULT NULL,
  `review_note` varchar(255) DEFAULT NULL,
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_tg` (`tg_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_audit`
--

DROP TABLE IF EXISTS `pay_tg_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_audit` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tg_id` bigint DEFAULT NULL,
  `role` varchar(20) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `target` varchar(100) DEFAULT NULL,
  `detail` text,
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tg` (`tg_id`),
  KEY `idx_time` (`addtime`)
) ENGINE=InnoDB AUTO_INCREMENT=110 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_chat_history`
--

DROP TABLE IF EXISTS `pay_tg_chat_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_chat_history` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `content` text NOT NULL,
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customer` (`customer_id`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=151 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_human_session`
--

DROP TABLE IF EXISTS `pay_tg_human_session`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_human_session` (
  `customer_id` bigint NOT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `started_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_pending_order`
--

DROP TABLE IF EXISTS `pay_tg_pending_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_pending_order` (
  `id` int NOT NULL AUTO_INCREMENT,
  `trade_no` char(19) NOT NULL,
  `uid` int unsigned NOT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `pkg` varchar(64) DEFAULT NULL,
  `tg_chat_id` bigint DEFAULT NULL,
  `tg_msg_id` bigint DEFAULT NULL,
  `status` tinyint DEFAULT '0' COMMENT '0待确认 1已确认 2已忽略 3超时',
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `confirm_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_trade_no` (`trade_no`),
  KEY `idx_uid_status` (`uid`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_reg_state`
--

DROP TABLE IF EXISTS `pay_tg_reg_state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_reg_state` (
  `tg_user_id` bigint NOT NULL,
  `step` varchar(20) NOT NULL,
  `email` varchar(64) DEFAULT '',
  `pwd` varchar(64) DEFAULT '',
  `code` varchar(10) DEFAULT '',
  `code_time` int DEFAULT '0',
  `created_at` int DEFAULT NULL,
  `uid` int DEFAULT '0',
  `userkey` varchar(32) DEFAULT '',
  `pay_order_id` varchar(64) DEFAULT '',
  PRIMARY KEY (`tg_user_id`),
  KEY `idx_step` (`step`),
  KEY `idx_pay_order` (`pay_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_relay`
--

DROP TABLE IF EXISTS `pay_tg_relay`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_relay` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint NOT NULL,
  `customer_name` varchar(100) DEFAULT '',
  `customer_uname` varchar(100) DEFAULT '',
  `admin_msg_id` bigint DEFAULT NULL,
  `group_msg_id` bigint DEFAULT NULL,
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `admin_msg_id` (`admin_msg_id`),
  KEY `group_msg_id` (`group_msg_id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tg_state`
--

DROP TABLE IF EXISTS `pay_tg_state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tg_state` (
  `tg_id` bigint NOT NULL,
  `action` varchar(50) DEFAULT NULL,
  `data` text,
  `updated_at` int DEFAULT NULL,
  PRIMARY KEY (`tg_id`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tgadmin`
--

DROP TABLE IF EXISTS `pay_tgadmin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tgadmin` (
  `tg_id` bigint NOT NULL,
  `username` varchar(64) DEFAULT NULL,
  `remark` varchar(64) DEFAULT NULL,
  `addtime` datetime DEFAULT CURRENT_TIMESTAMP,
  `level` tinyint DEFAULT '2' COMMENT '1=超管 2=管理员',
  `add_by` bigint DEFAULT '0',
  `status` tinyint DEFAULT '1',
  `last_active` int DEFAULT '0',
  PRIMARY KEY (`tg_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tgbind`
--

DROP TABLE IF EXISTS `pay_tgbind`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tgbind` (
  `tg_id` bigint NOT NULL,
  `uid` int unsigned NOT NULL,
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`tg_id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tggroup`
--

DROP TABLE IF EXISTS `pay_tggroup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tggroup` (
  `chat_id` bigint NOT NULL,
  `uid` int unsigned NOT NULL,
  `title` varchar(128) DEFAULT '',
  `addtime` datetime DEFAULT NULL,
  `muted` tinyint DEFAULT '0',
  `muted_by` bigint DEFAULT '0',
  `muted_at` datetime DEFAULT NULL,
  `is_merchant_group` tinyint DEFAULT '0' COMMENT '1=商户群',
  `set_by` bigint DEFAULT '0' COMMENT '绑定人TG',
  `set_time` datetime DEFAULT NULL,
  `push_orders` tinyint DEFAULT '1' COMMENT '推送订单',
  PRIMARY KEY (`chat_id`),
  KEY `idx_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tggroup_operator`
--

DROP TABLE IF EXISTS `pay_tggroup_operator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tggroup_operator` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` bigint NOT NULL,
  `tg_id` bigint NOT NULL,
  `tg_username` varchar(64) DEFAULT NULL,
  `tg_name` varchar(64) DEFAULT NULL,
  `added_by` bigint DEFAULT NULL,
  `added_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` tinyint DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_group_tg` (`group_id`,`tg_id`),
  KEY `idx_group` (`group_id`),
  KEY `idx_tg` (`tg_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tguser`
--

DROP TABLE IF EXISTS `pay_tguser`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tguser` (
  `tg_id` bigint NOT NULL,
  `username` varchar(64) DEFAULT '',
  `first_name` varchar(64) DEFAULT '',
  `last_name` varchar(64) DEFAULT '',
  `last_seen` int DEFAULT '0',
  PRIMARY KEY (`tg_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_transfer`
--

DROP TABLE IF EXISTS `pay_transfer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_transfer` (
  `biz_no` char(19) NOT NULL,
  `out_biz_no` varchar(150) NOT NULL DEFAULT '',
  `pay_order_no` varchar(80) DEFAULT NULL,
  `uid` int NOT NULL,
  `type` varchar(10) NOT NULL,
  `channel` int unsigned NOT NULL,
  `account` varchar(128) NOT NULL,
  `username` varchar(128) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `costmoney` decimal(10,2) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `paytime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `api` tinyint(1) NOT NULL DEFAULT '0',
  `desc` varchar(80) DEFAULT NULL,
  `result` varchar(80) DEFAULT NULL,
  `ext` text,
  PRIMARY KEY (`biz_no`),
  KEY `uid` (`uid`),
  KEY `out_biz_no` (`out_biz_no`,`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_tronwatch`
--

DROP TABLE IF EXISTS `pay_tronwatch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_tronwatch` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `address` varchar(40) NOT NULL,
  `remark` varchar(64) DEFAULT '',
  `chat_id` bigint NOT NULL,
  `last_tx_id` varchar(80) DEFAULT '',
  `min_amount` decimal(10,2) DEFAULT '1.00',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_addr_chat` (`address`,`chat_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_type`
--

DROP TABLE IF EXISTS `pay_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_type` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `device` int unsigned NOT NULL DEFAULT '0',
  `showname` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `name` (`name`,`device`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_usdt_recharge`
--

DROP TABLE IF EXISTS `pay_usdt_recharge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_usdt_recharge` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `trade_no` varchar(32) NOT NULL,
  `uid` int unsigned NOT NULL DEFAULT '0',
  `amount_cny` decimal(10,2) NOT NULL DEFAULT '0.00',
  `amount_usdt` decimal(20,6) NOT NULL DEFAULT '0.000000',
  `rate` decimal(10,4) NOT NULL DEFAULT '0.0000',
  `address` varchar(64) NOT NULL DEFAULT '',
  `txid` varchar(128) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待支付 1已确认 2已过期',
  `expire_time` datetime DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `paytime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trade_no` (`trade_no`),
  KEY `uid` (`uid`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='USDT充值订单';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_user`
--

DROP TABLE IF EXISTS `pay_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_user` (
  `uid` int unsigned NOT NULL AUTO_INCREMENT,
  `gid` int unsigned NOT NULL DEFAULT '0',
  `upid` int unsigned NOT NULL DEFAULT '0',
  `key` varchar(32) NOT NULL,
  `pwd` varchar(32) DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT '',
  `totp_open` tinyint(1) NOT NULL DEFAULT '0',
  `account` varchar(128) DEFAULT NULL,
  `username` varchar(128) DEFAULT NULL,
  `codename` varchar(32) DEFAULT NULL,
  `settle_id` tinyint NOT NULL DEFAULT '1',
  `alipay_uid` varchar(32) DEFAULT NULL,
  `qq_uid` varchar(32) DEFAULT NULL,
  `wx_uid` varchar(32) DEFAULT NULL,
  `wxa_uid` varchar(32) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL,
  `rate` decimal(5,2) DEFAULT '0.00' COMMENT '商户费率（%）',
  `email` varchar(32) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `qq` varchar(20) DEFAULT NULL,
  `url` varchar(64) DEFAULT NULL,
  `cert` tinyint NOT NULL DEFAULT '0',
  `certtype` tinyint NOT NULL DEFAULT '0',
  `certmethod` tinyint NOT NULL DEFAULT '0',
  `certno` varchar(18) DEFAULT NULL,
  `certname` varchar(32) DEFAULT NULL,
  `certtime` datetime DEFAULT NULL,
  `certtoken` varchar(64) DEFAULT NULL,
  `certcorpno` varchar(30) DEFAULT NULL,
  `certcorpname` varchar(80) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `lasttime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `level` tinyint(1) NOT NULL DEFAULT '1',
  `pay` tinyint(1) NOT NULL DEFAULT '1',
  `settle` tinyint(1) NOT NULL DEFAULT '1',
  `keylogin` tinyint(1) NOT NULL DEFAULT '1',
  `apply` tinyint(1) NOT NULL DEFAULT '0',
  `mode` tinyint NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '0',
  `refund` tinyint(1) NOT NULL DEFAULT '1',
  `transfer` tinyint(1) NOT NULL DEFAULT '0',
  `keytype` tinyint(1) NOT NULL DEFAULT '0',
  `publickey` varchar(500) DEFAULT NULL,
  `channelinfo` text,
  `ordername` varchar(255) DEFAULT NULL,
  `msgconfig` text,
  `remain_money` varchar(20) DEFAULT NULL,
  `open_code` tinyint(1) NOT NULL DEFAULT '0',
  `deposit` decimal(10,2) DEFAULT NULL,
  `voice_order` tinyint(1) NOT NULL DEFAULT '0',
  `voice_devid` varchar(30) DEFAULT NULL,
  `print_order` tinyint(1) NOT NULL DEFAULT '0',
  `print_config` varchar(300) DEFAULT NULL,
  `pay_maxmoney` varchar(10) DEFAULT NULL,
  `pay_minmoney` varchar(10) DEFAULT NULL,
  `extra_plugins` text,
  `tg_confirm` tinyint(1) DEFAULT '0' COMMENT '1=商户手动确认 0=自动完成',
  `login_count` int NOT NULL DEFAULT '0' COMMENT '累计登录次数',
  `security_qa` text COMMENT '密保JSON [{q,a},...]',
  `bind_required` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否强制跳转绑定页',
  `login_bot_token` varchar(64) DEFAULT NULL COMMENT '商户自建TG机器人Token',
  `login_bot_chatid` varchar(32) DEFAULT NULL COMMENT '接收通知的TG Chat ID',
  `admin_bot_token` varchar(64) DEFAULT NULL COMMENT '管理员登录推送用bot token',
  `admin_bot_chatid` varchar(32) DEFAULT NULL COMMENT '管理员接收登录推送的TG ID',
  `is_test` tinyint(1) DEFAULT '0' COMMENT '1=测试沙箱商户',
  `service_expire` datetime DEFAULT NULL COMMENT '服务到期时间',
  `service_trial_end` datetime DEFAULT NULL COMMENT '试用结束时间',
  `apk_quota` int unsigned NOT NULL DEFAULT '3' COMMENT 'APK设备额度',
  `sub_level` tinyint NOT NULL DEFAULT '1' COMMENT '层级 1/2/3',
  `sub_push_tg` varchar(32) DEFAULT NULL COMMENT '下级填的 TG Chat ID',
  `sub_push_email` varchar(64) DEFAULT NULL COMMENT '下级填的邮箱',
  `sub_push_smtp_host` varchar(100) DEFAULT NULL,
  `sub_push_smtp_user` varchar(100) DEFAULT NULL,
  `sub_push_smtp_pwd` varchar(255) DEFAULT NULL,
  `sub_push_smtp_secure` varchar(10) DEFAULT 'ssl',
  `sub_push_status` tinyint DEFAULT '0' COMMENT '0待审 1通过 2拒绝',
  PRIMARY KEY (`uid`),
  KEY `email` (`email`),
  KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=10005 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_user_botconfig`
--

DROP TABLE IF EXISTS `pay_user_botconfig`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_user_botconfig` (
  `uid` int unsigned NOT NULL,
  `notice_paid` tinyint(1) DEFAULT '1' COMMENT '到账通知',
  `notice_created` tinyint(1) DEFAULT '0' COMMENT '下单通知',
  `addtime` datetime DEFAULT NULL,
  `use_own_bot` tinyint(1) DEFAULT '0' COMMENT '是否使用自建机器人推送订单',
  `own_bot_token` varchar(64) DEFAULT NULL COMMENT '商户自建机器人Token',
  `own_bot_chatid` varchar(32) DEFAULT NULL COMMENT '推送目标Chat ID',
  `own_bot_groupid` varchar(32) DEFAULT NULL COMMENT '推送到群时的群ID（-100xxx）',
  `own_bot_webhook_key` varchar(64) DEFAULT NULL COMMENT 'Webhook 唯一标识',
  `mail_enabled` tinyint(1) DEFAULT '0' COMMENT '邮件推送开关',
  `mail_to` varchar(255) DEFAULT NULL COMMENT '商户收件邮箱',
  `mail_smtp_host` varchar(100) DEFAULT NULL COMMENT '商户SMTP服务器',
  `mail_smtp_port` int DEFAULT '465' COMMENT 'SMTP端口',
  `mail_smtp_user` varchar(100) DEFAULT NULL COMMENT '发件邮箱(也是SMTP用户名)',
  `mail_smtp_pwd` varchar(500) DEFAULT NULL COMMENT '应用密码(加密存储)',
  `mail_smtp_secure` varchar(10) DEFAULT 'ssl' COMMENT 'tls/ssl/none',
  `mail_from_name` varchar(64) DEFAULT NULL COMMENT '发件人显示名',
  PRIMARY KEY (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_weixin`
--

DROP TABLE IF EXISTS `pay_weixin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_weixin` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint unsigned NOT NULL DEFAULT '0',
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `appid` varchar(150) DEFAULT NULL,
  `appsecret` varchar(250) DEFAULT NULL,
  `access_token` varchar(300) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  `expiretime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_wework`
--

DROP TABLE IF EXISTS `pay_wework`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_wework` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `appid` varchar(150) DEFAULT NULL,
  `appsecret` varchar(250) DEFAULT NULL,
  `access_token` varchar(300) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `updatetime` datetime DEFAULT NULL,
  `expiretime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_wxkfaccount`
--

DROP TABLE IF EXISTS `pay_wxkfaccount`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_wxkfaccount` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `wid` int unsigned NOT NULL,
  `openkfid` varchar(60) NOT NULL,
  `url` varchar(100) DEFAULT NULL,
  `cursor` varchar(30) DEFAULT NULL,
  `name` varchar(300) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `usetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `openkfid` (`openkfid`),
  KEY `wid` (`wid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pay_wxkflog`
--

DROP TABLE IF EXISTS `pay_wxkflog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pay_wxkflog` (
  `trade_no` char(19) NOT NULL,
  `aid` int unsigned NOT NULL,
  `sid` char(32) NOT NULL,
  `payurl` varchar(500) NOT NULL,
  `addtime` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`trade_no`),
  KEY `sid` (`sid`),
  KEY `addtime` (`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'xindapay'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-21  1:27:36
