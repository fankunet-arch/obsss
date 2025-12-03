-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- 主机： mhdlmskp2kpxguj.mysql.db
-- 生成日期： 2025-12-03 17:20:34
-- 服务器版本： 8.4.6-6
-- PHP 版本： 8.1.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `mhdlmskp2kpxguj`
--
CREATE DATABASE IF NOT EXISTS `mhdlmskp2kpxguj` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `mhdlmskp2kpxguj`;

-- --------------------------------------------------------

--
-- 表的结构 `obs_daily_summaries`
--

DROP TABLE IF EXISTS `obs_daily_summaries`;
CREATE TABLE `obs_daily_summaries` (
  `id` bigint NOT NULL,
  `store_id` int NOT NULL,
  `summary_date` date NOT NULL,
  `gender_age_key` varchar(16) NOT NULL,
  `enter_count` int NOT NULL DEFAULT '0',
  `leave_count` int NOT NULL DEFAULT '0',
  `stay_estimate` int NOT NULL DEFAULT '0',
  `generated_at` datetime(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `obs_people_logs`
--

DROP TABLE IF EXISTS `obs_people_logs`;
CREATE TABLE `obs_people_logs` (
  `id` bigint NOT NULL,
  `store_id` int NOT NULL,
  `recorded_at_utc` datetime(6) NOT NULL,
  `recorded_epoch` bigint NOT NULL,
  `gender_age_key` varchar(16) NOT NULL,
  `action_key` varchar(8) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime(6) NOT NULL,
  `is_deleted_flag` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- 表的结构 `obs_stores`
--

DROP TABLE IF EXISTS `obs_stores`;
CREATE TABLE `obs_stores` (
  `id` int NOT NULL,
  `store_code` varchar(32) NOT NULL,
  `display_title` varchar(128) NOT NULL,
  `created_at` datetime(6) NOT NULL,
  `updated_at` datetime(6) DEFAULT NULL,
  `is_deleted_flag` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- 转储表的索引
--

--
-- 表的索引 `obs_daily_summaries`
--
ALTER TABLE `obs_daily_summaries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_daily` (`store_id`,`summary_date`,`gender_age_key`);

--
-- 表的索引 `obs_people_logs`
--
ALTER TABLE `obs_people_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_logs_store_time` (`store_id`,`recorded_at_utc`),
  ADD KEY `idx_logs_dims` (`store_id`,`gender_age_key`,`action_key`);

--
-- 表的索引 `obs_stores`
--
ALTER TABLE `obs_stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_obs_store_code` (`store_code`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `obs_daily_summaries`
--
ALTER TABLE `obs_daily_summaries`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `obs_people_logs`
--
ALTER TABLE `obs_people_logs`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- 使用表AUTO_INCREMENT `obs_stores`
--
ALTER TABLE `obs_stores`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- 限制导出的表
--

--
-- 限制表 `obs_daily_summaries`
--
ALTER TABLE `obs_daily_summaries`
  ADD CONSTRAINT `fk_daily_store` FOREIGN KEY (`store_id`) REFERENCES `obs_stores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 限制表 `obs_people_logs`
--
ALTER TABLE `obs_people_logs`
  ADD CONSTRAINT `fk_logs_store` FOREIGN KEY (`store_id`) REFERENCES `obs_stores` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
