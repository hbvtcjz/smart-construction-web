-- =============================================================
-- 数据库增量升级脚本 010：老旧小区外墙脱落数智化治理与运维
-- （精准采集—智能诊断—数智修复—智慧监测 四阶闭环）
-- 适用：已执行过 001~009 的存量库
-- 数据库：zhgd  字符集：utf8mb4  兼容 MySQL 5.7 / 8.0
-- 执行方式：mysql -uzhgd -p123321 zhgd < database/migrations/010_upgrade_closed_loop.sql
-- 特点：可重复执行（CREATE TABLE IF NOT EXISTS / 列存在则跳过）
-- =============================================================

USE zhgd;

-- -------------------------------------------------------------
-- [010-1] 示范项目基础档案扩展：project 表新增「楼层数 / 外墙类型」
--         支撑总览驾驶舱展示「某小区7号楼（33层、面砖外墙）」
--         幂等：判断列不存在时才 ALTER ADD COLUMN
-- -------------------------------------------------------------

-- 楼层数 floors
SET @col_floors := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'zhgd' AND TABLE_NAME = 'project' AND COLUMN_NAME = 'floors');
SET @ddl := IF(@col_floors = 0,
  'ALTER TABLE `project` ADD COLUMN `floors` INT NOT NULL DEFAULT 33 COMMENT ''楼层数'' AFTER `address`',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 外墙类型 facade_type
SET @col_facade := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'zhgd' AND TABLE_NAME = 'project' AND COLUMN_NAME = 'facade_type');
SET @ddl := IF(@col_facade = 0,
  'ALTER TABLE `project` ADD COLUMN `facade_type` VARCHAR(30) NOT NULL DEFAULT ''面砖外墙'' COMMENT ''外墙类型'' AFTER `floors`',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------
-- [010-2] 空鼓病害统一数据源（画面/声学/数字合模/报告共用，共 11 处）
--         concentrated 于西立面 20 层；1 号区实测面积 1.28 ㎡
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hollow_disease` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `project_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属项目',
  `code` VARCHAR(20) NOT NULL DEFAULT '' COMMENT '病害编号（1号~11号）',
  `facade` VARCHAR(20) NOT NULL DEFAULT '西立面' COMMENT '所在立面',
  `floor` TINYINT NOT NULL DEFAULT 20 COMMENT '所在楼层',
  `x` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '归一化横坐标（立面内 0~1）',
  `y` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '归一化纵坐标（立面内 0~1）',
  `w` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '归一化宽度',
  `h` DECIMAL(10,4) NOT NULL DEFAULT 0 COMMENT '归一化高度',
  `area` DECIMAL(8,2) NOT NULL DEFAULT 0 COMMENT '实测面积（㎡）',
  `grade` VARCHAR(20) NOT NULL DEFAULT '轻度' COMMENT '初判等级：轻度/较严重',
  `source` VARCHAR(30) NOT NULL DEFAULT '画面检测' COMMENT '来源：画面检测/声学检测',
  `suggestion` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '处置建议：轻度注浆/较严重拆除复核',
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '处置状态：0-待处置 1-已注浆 2-已拆除复核',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_project` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='空鼓病害统一数据源（11处）';

-- -------------------------------------------------------------
-- [010-3] 作业前安全核验记录（无人机航线高度 + 拼装/安全带核验照片）
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `safety_check` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `project_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属项目',
  `drone_bottom_height` DECIMAL(8,2) NOT NULL DEFAULT 15.50 COMMENT '无人机航线底面高度(m)',
  `drone_top_height` DECIMAL(8,2) NOT NULL DEFAULT 100.00 COMMENT '无人机航线顶面高度(m)',
  `drone_photo` TEXT NOT NULL COMMENT '无人机拼装核验照片（base64）',
  `harness_photo` TEXT NOT NULL COMMENT '施工人员五点式安全带穿戴核验照片（base64）',
  `checker` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '核验人',
  `status` TINYINT NOT NULL DEFAULT 1 COMMENT '核验状态：0-未通过 1-已通过',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '核验时间',
  PRIMARY KEY (`id`),
  KEY `idx_project` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='作业前安全核验记录';

-- -------------------------------------------------------------
-- [010-4] 八步工艺法标准修复流程明细
--         记录超边界 100mm 铲除、PWM 喷涂流量/智能配色及完工红外复检结论
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `repair_step` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `project_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属项目',
  `step_no` TINYINT NOT NULL DEFAULT 0 COMMENT '步骤序号（1~8）',
  `step_name` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '步骤名称',
  `finished` TINYINT NOT NULL DEFAULT 0 COMMENT '是否已完成：0-未完成 1-已完成',
  `over_edge_scraped` TINYINT NOT NULL DEFAULT 0 COMMENT '超边界 100mm 是否已铲除：0-否 1-是',
  `pwm_flow` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '无人机 PWM 喷涂流量',
  `color_param` VARCHAR(80) NOT NULL DEFAULT '' COMMENT '智能配色参数',
  `ir_conclusion` VARCHAR(200) NOT NULL DEFAULT '' COMMENT '完工红外无损复检结论',
  `finished_at` DATETIME NULL DEFAULT NULL COMMENT '完成时间',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_project_step` (`project_id`, `step_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='八步工艺法修复流程明细';

-- -------------------------------------------------------------
-- [010-5] 长效监测报警日志（24 小时红外超限预警 / 模拟渗水异常）
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `monitor_alarm_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键',
  `project_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属项目',
  `type` VARCHAR(50) NOT NULL DEFAULT '渗水异常' COMMENT '预警类型',
  `level` VARCHAR(20) NOT NULL DEFAULT '严重' COMMENT '级别：提示/一般/严重/紧急',
  `content` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '预警内容',
  `zone` VARCHAR(80) NOT NULL DEFAULT '' COMMENT '异常区域（重点修复区）',
  `temperature` DECIMAL(6,2) NOT NULL DEFAULT 0 COMMENT '异常温度(℃)',
  `push_status` TINYINT NOT NULL DEFAULT 1 COMMENT '推送状态：0-未推送 1-已推送责任人手机',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '报警时间',
  PRIMARY KEY (`id`),
  KEY `idx_project` (`project_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='长效监测报警日志';

-- -------------------------------------------------------------
-- 兼容已创建过表结构（字段原为 VARCHAR）的存量库：
-- 把安全核验照片字段提升为 TEXT，以容纳 base64 照片数据（MODIFY 幂等可重复执行）
-- -------------------------------------------------------------
ALTER TABLE `safety_check` MODIFY `drone_photo` TEXT NOT NULL COMMENT '无人机拼装核验照片（base64）';
ALTER TABLE `safety_check` MODIFY `harness_photo` TEXT NOT NULL COMMENT '施工人员五点式安全带穿戴核验照片（base64）';