<?php
/**
 * 种子数据 Seeder
 * 运行方式：php database/seeders/seed.php
 * 功能：向 zhgd 库写入演示数据（用户、项目、人员、工序、摄像头、报验、告警、消息）
 *       + 老旧小区外墙脱落数智化治理闭环数据（空鼓病害/安全核验/八步工艺法/长效监测报警）
 * 说明：可重复执行（先清空各表再插入）
 *       roles / site_config 为增量写入（不覆盖用户已修改的配置与自定义角色）
 */

$cfg = require __DIR__ . '/../../app/config.php';
$db  = $cfg['db'];

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['dbname'], $db['charset']),
    $db['user'],
    $db['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// 清空表（按外键依赖顺序）
foreach (['monitor_alarm_log', 'repair_step', 'safety_check', 'hollow_disease', 'message', 'alarm', 'report', 'camera', 'process', 'worker', 'project', 'users'] as $t) {
    $pdo->exec("TRUNCATE TABLE `{$t}`");
}

/* ---------- 0. 角色（权限配置，存在则跳过） ---------- */
$pdo->exec("INSERT IGNORE INTO roles (id, name, permissions, remark) VALUES
  (1, '超级管理员', '*', '拥有全部模块权限，含用户中心与站点管理'),
  (2, '项目经理',   'overview,process,video,message,export', '大屏业务模块全量查看与操作'),
  (3, '普通用户',   'overview,video', '仅可查看总览与视频监视')");

/* ---------- 0.1 站点配置（缺键补齐，不覆盖已修改值） ---------- */
$siteDefaults = [
    ['site_name',    '网站名称',     'PC端施工平台大屏管理系统'],
    ['screen_name',  '大屏显示名称', '施工平台可视化监管大屏'],
    ['icp',          '备案号',       ''],
    ['logo',         '站点Logo',     ''],
    ['footer_text',  '底部文字',     '建筑工程渗漏/病害治理全流程可视化监管平台'],
    ['tech_support', '技术支持方',   ''],
];
$st = $pdo->prepare("INSERT IGNORE INTO site_config (config_key, config_name, config_value) VALUES (?, ?, ?)");
foreach ($siteDefaults as $c) {
    $st->execute($c);
}

/* ---------- 1. 用户（默认账号 admin / admin123） ---------- */
$pdo->prepare("INSERT INTO users (username, password, realname, phone, email, role_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)")
    ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), '系统管理员', '138****0000', 'admin@example.com', 1, 1]);

/* ---------- 2. 项目（3 个；project_id=1 为示范对象「某小区7号楼」） ---------- */
$projects = [
    ['某小区7号楼外墙脱落治理工程', 'XM-2026-003', '和平路7号楼（33层·面砖外墙）', '王海涛', 33, '面砖外墙'],
    ['滨江花园渗漏治理工程', 'XM-2026-001', '滨江大道 128 号', '张建国', 18, '涂料外墙'],
    ['科创中心防水改造工程', 'XM-2026-002', '科创园区 3 号楼', '李志强', 26, '玻璃幕墙'],
];
$st = $pdo->prepare("INSERT INTO project (name, code, address, manager, status, floors, facade_type) VALUES (?, ?, ?, ?, 1, ?, ?)");
foreach ($projects as $p) {
    $st->execute($p);
}

/* ---------- 3. 施工人员（12 人，其中在线 8 人） ---------- */
$workers = [
    ['陈小明', '施工员', '138****1201', 1],
    ['刘大伟', '施工员', '138****1202', 1],
    ['赵晓峰', '施工员', '138****1203', 1],
    ['孙丽丽', '施工员', '138****1204', 1],
    ['周建军', '施工员', '138****1205', 1],
    ['吴小刚', '施工员', '138****1206', 1],
    ['郑安全', '安全员', '138****1207', 1],
    ['冯志强', '安全员', '138****1208', 1],
    ['褚大鹏', '施工员', '138****1209', 0],
    ['卫青松', '施工员', '138****1210', 0],
    ['蒋文斌', '安全员', '138****1211', 0],
    ['沈红梅', '安全员', '138****1212', 0],
];
$st = $pdo->prepare("INSERT INTO worker (name, role, phone, online_status) VALUES (?, ?, ?, ?)");
foreach ($workers as $w) {
    $st->execute($w);
}

/* ---------- 4. 工序台账（共 220 条：已完成13 / 待开工45 / 施工中66 / 已延期96） ---------- */
$now = new DateTime('today');

// 参考图中的 6 条核心工序（排在最前）
$core = [
    // [名称, 状态, 施工员ID, 安全员ID, 开工偏移天, 完工偏移天, 进度]
    ['无人机广域红外初筛',        2, 1, 7, -30, -27, 100],
    ['爬壁机器人病害精检核验',    2, 2, 8, -27, -24, 100],
    ['AI平台病害诊断与方案编制',  1, 3, 7, -22, null, 65],
    ['基层处理与防水施工',        1, 4, 8, -18, null, 45],
    ['饰面复原施工',              0, 5, 7, null, null, 0],
    ['完工质量验收',              3, 6, 8, null, null, 0],
];
$st = $pdo->prepare("INSERT INTO process (project_id, name, sort, status, worker_id, safety_id, start_time, end_time, progress)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$sort = 1;
foreach ($core as $c) {
    $start = $c[4] === null ? null : (clone $now)->modify(($c[4]) . ' days')->format('Y-m-d 08:30:00');
    $end   = $c[5] === null ? null : (clone $now)->modify(($c[5]) . ' days')->format('Y-m-d 17:30:00');
    $st->execute([1, $c[0], $sort++, $c[1], $c[2], $c[3], $start, $end, $c[6]]);
}

// 其余 214 条按目标状态数量生成
$pool = [
    // 状态 => 需要生成的条数（总数减去核心工序已占用的）
    2 => 13 - 2,  // 已完成
    0 => 45 - 1,  // 待开工
    1 => 66 - 2,  // 施工中
    3 => 96 - 1,  // 已延期
];
$names = [
    0 => ['待开工-外墙渗漏排查', '待开工-窗框密封检测', '待开工-屋面排水疏通', '待开工-裂缝注浆准备'],
    1 => ['施工中-基层清理打磨', '施工中-防水涂料涂刷', '施工中-墙面找平处理', '施工中-节点增强处理'],
    2 => ['已完成-红外热像扫描', '已完成-渗漏点位标记', '已完成-防水层蓄水试验', '已完成-保护层施工'],
    3 => ['已延期-外墙饰面拆除', '已延期-脚手架搭设', '已延期-幕墙打胶修复', '已延期-排水管更换'],
];
foreach ($pool as $status => $count) {
    for ($i = 1; $i <= $count; $i++) {
        $base = $names[$status][$i % 4];
        $name = sprintf('%s（%d标段-%02d）', $base, ($i % 3) + 1, $i);
        $pid  = ($i % 3) + 1;
        $workerId = ($i % 6) + 1;
        $safetyId = ($i % 2) ? 7 : 8;
        switch ($status) {
            case 2: // 已完成
                $start = (clone $now)->modify('-' . (20 + $i % 30) . ' days')->format('Y-m-d 08:30:00');
                $end   = (clone $now)->modify('-' . (10 + $i % 10) . ' days')->format('Y-m-d 17:30:00');
                $progress = 100;
                break;
            case 1: // 施工中
                $start = (clone $now)->modify('-' . (1 + $i % 15) . ' days')->format('Y-m-d 08:30:00');
                $end   = null;
                $progress = 62 + $i % 35;
                break;
            case 3: // 已延期（进度普遍较高但停滞）
                $start = (clone $now)->modify('-' . (5 + $i % 20) . ' days')->format('Y-m-d 08:30:00');
                $end   = null;
                $progress = 55 + $i % 45;
                break;
            default: // 待开工
                $start = (clone $now)->modify('+' . (1 + $i % 20) . ' days')->format('Y-m-d 08:30:00');
                $end   = null;
                $progress = 0;
        }
        $st->execute([$pid, $name, $sort++, $status, $workerId, $safetyId, $start, $end, $progress]);
    }
}

/* ---------- 5. 摄像头（9 路，含 1 路离线） ---------- */
$covers = [
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=aerial%20drone%20view%20of%20building%20facade%20inspection%20on%20high-rise%20apartment%2C%20construction%20site%2C%20blue%20sky%2C%20realistic%20photo%2C%20highly%20detailed&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=professional%20drone%20photograph%20of%20exterior%20wall%20crack%20inspection%2C%20urban%20building%2C%20construction%20engineers%20below%2C%20realistic%20photo&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=wall%20climbing%20inspection%20robot%20on%20high-rise%20building%20exterior%20wall%2C%20industrial%20maintenance%2C%20realistic%20photo%2C%20highly%20detailed&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=construction%20worker%20preparing%20concrete%20base%20layer%20with%20trowel%20on%20building%20wall%2C%20protective%20helmet%2C%20realistic%20photo&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=construction%20workers%20scraping%20and%20preparing%20wall%20surface%20before%20waterproofing%2C%20construction%20site%2C%20realistic%20photo&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=worker%20installing%20black%20waterproof%20membrane%20layer%20on%20rooftop%2C%20construction%20site%2C%20realistic%20photo%2C%20highly%20detailed&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=construction%20worker%20applying%20liquid%20waterproof%20coating%20on%20building%20terrace%2C%20roller%20brush%2C%20realistic%20photo&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=safety%20engineer%20in%20orange%20helmet%20checking%20construction%20site%20with%20clipboard%2C%20realistic%20photo%2C%20highly%20detailed&image_size=landscape_16_9',
    'https://trae-api-cn.mchost.guru/api/ide/v1/text_to_image?prompt=engineer%20inspecting%20completed%20restored%20building%20facade%20with%20tablet%2C%20sunny%20day%2C%20realistic%20photo%2C%20highly%20detailed&image_size=landscape_16_9',
];
// [名称, 工序标签, 通道数, 录制时长, 状态]
$cameras = [
    ['1号机位-南立面', '建筑外立面巡检', 4, '01:00:00', 1],
    ['2号机位-南立面', '建筑外立面巡检', 4, '01:12:36', 1],
    ['3号机位-东立面', '爬壁机器人检测', 2, '00:45:18', 1],
    ['4号机位-西立面', '工人基层处理',   4, '01:28:00', 1],
    ['5号机位-北立面', '工人基层处理',   4, '00:56:42', 1],
    ['6号机位-屋面',   '防水层处理',     2, '02:03:11', 1],
    ['7号机位-屋面',   '防水施工',       2, '01:47:29', 1],
    ['8号机位-中庭',   '安全员现场核查', 1, '00:32:55', 1],
    ['9号机位-中庭',   '完工复检',       1, '00:18:07', 0], // 离线：信号丢失
];
$st = $pdo->prepare("INSERT INTO camera (project_id, name, process_id, process_name, stream_url, cover_img, channel, record_time, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($cameras as $i => $c) {
    $st->execute([($i % 3) + 1, $c[0], $i + 1, $c[1], '', $covers[$i], $c[2], $c[3], $c[4]]);
}

/* ---------- 6. 报验记录（近 7 天 × 3 个项目，用于趋势图与照片统计） ----------
 * 近 7 天每日报验照片合计：528 / 612 / 486 / 726 / 664 / 592 / 128（今日）
 * 每日报验通过合计：    480 / 560 / 442 / 690 / 618 / 551 /  96（今日）
 * 「报验照片 128 张」指标 = 今日报验照片数（SUM(photo_count) WHERE report_date = CURDATE()）
 */
$dailyPhoto = [528, 612, 486, 726, 664, 592, 128];
$dailyPass  = [480, 560, 442, 690, 618, 551, 96];
$st = $pdo->prepare("INSERT INTO report (project_id, process_id, photo_count, pass_count, report_date) VALUES (?, ?, ?, ?, ?)");
foreach ($dailyPhoto as $d => $total) {
    $date = (clone $now)->modify('-' . (6 - $d) . ' days')->format('Y-m-d');
    // 按 3 个项目拆分，余数并入第一个项目
    $p1 = (int)floor($total / 3) + $total % 3;
    $p2 = (int)floor($total / 3);
    $p3 = $total - $p1 - $p2;
    $s1 = (int)floor($dailyPass[$d] / 3) + $dailyPass[$d] % 3;
    $s2 = (int)floor($dailyPass[$d] / 3);
    $s3 = $dailyPass[$d] - $s1 - $s2;
    $st->execute([1, 1, $p1, $s1, $date]);
    $st->execute([2, 2, $p2, $s2, $date]);
    $st->execute([3, 3, $p3, $s3, $date]);
}

/* ---------- 7. 告警（2 条待处理 + 5 条已处理） ---------- */
$alarms = [
    ['渗漏告警', '紧急', '3号楼屋面防水层蓄水试验渗漏点超限，请立即复查', 0],
    ['设备告警', '严重', '9号机位摄像头信号丢失，请检查供电与网络', 0],
    ['进度告警', '一般', '饰面复原施工进度滞后 15%，请关注', 1],
    ['安全告警', '严重', '西立面脚手架搭设区域未设置警戒隔离', 1],
    ['质量告警', '一般', '防水涂料涂刷厚度抽检不达标，已要求返工', 1],
    ['环境告警', '提示', '明日预报有中雨，室外防水作业请注意防护', 1],
    ['设备告警', '提示', '3号机位爬壁机器人电量低于 20%', 1],
];
$st = $pdo->prepare("INSERT INTO alarm (project_id, type, level, content, handle_status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($alarms as $i => $a) {
    $time = (clone $now)->modify('-' . ($i * 3) . ' hours')->format('Y-m-d H:i:s');
    $st->execute([($i % 3) + 1, $a[0], $a[1], $a[2], $a[3], $time]);
}

/* ---------- 8. 消息（8 条，3 条未读） ---------- */
$messages = [
    ['告警', '新的紧急告警', '3号楼屋面防水层蓄水试验渗漏点超限，请立即复查处理', 0],
    ['报验', '报验单待审核', '基层处理与防水施工（2标段）提交报验单，请及时审核', 0],
    ['系统', '系统维护通知', '本周日 02:00-04:00 视频存储服务升级，期间录像回看暂停', 0],
    ['告警', '告警已处理', '西立面脚手架警戒隔离缺失问题已整改完成', 1],
    ['报验', '报验通过', '爬壁机器人病害精检核验报验已通过', 1],
    ['任务', '任务派发', '新增任务：老小区 3 标段外墙渗漏排查，负责人陈小明', 1],
    ['系统', '数据备份完成', '11月24日数据库自动备份已完成', 1],
    ['告警', '设备恢复', '8号机位摄像头信号已恢复正常', 1],
];
$st = $pdo->prepare("INSERT INTO message (type, title, content, is_read, created_at) VALUES (?, ?, ?, ?, ?)");
foreach ($messages as $i => $m) {
    $time = (clone $now)->modify('-' . ($i * 5) . ' hours')->format('Y-m-d H:i:s');
    $st->execute([$m[0], $m[1], $m[2], $m[3], $time]);
}

/* ---------- 9. 空鼓病害统一数据源（11 处，西立面 20 层；6 轻度 + 5 较严重；1 号 1.28㎡） ---------- */
$hollows = [
    // [code, x, y, w, h, area, grade, source, suggestion]
    ['1号', 0.38, 0.58, 0.12, 0.09, 1.28, '较严重', '声学检测', '较严重拆除复核'],
    ['2号', 0.62, 0.57, 0.10, 0.07, 0.85, '较严重', '画面检测', '较严重拆除复核'],
    ['3号', 0.16, 0.60, 0.08, 0.06, 0.62, '较严重', '画面检测', '较严重拆除复核'],
    ['4号', 0.85, 0.56, 0.09, 0.06, 0.48, '较严重', '画面检测', '较严重拆除复核'],
    ['5号', 0.50, 0.61, 0.07, 0.05, 0.39, '较严重', '画面检测', '较严重拆除复核'],
    ['6号', 0.28, 0.55, 0.06, 0.05, 0.31, '轻度',   '画面检测', '轻度注浆'],
    ['7号', 0.73, 0.59, 0.06, 0.04, 0.27, '轻度',   '画面检测', '轻度注浆'],
    ['8号', 0.09, 0.57, 0.05, 0.04, 0.22, '轻度',   '画面检测', '轻度注浆'],
    ['9号', 0.55, 0.63, 0.05, 0.04, 0.18, '轻度',   '画面检测', '轻度注浆'],
    ['10号', 0.90, 0.58, 0.04, 0.03, 0.15, '轻度',  '画面检测', '轻度注浆'],
    ['11号', 0.44, 0.53, 0.04, 0.03, 0.12, '轻度',  '画面检测', '轻度注浆'],
];
$st = $pdo->prepare("INSERT INTO hollow_disease
    (project_id, code, facade, `floor`, x, y, w, h, area, grade, source, suggestion, status)
    VALUES (1, ?, '西立面', 20, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
foreach ($hollows as $h) {
    $st->execute($h);
}

/* ---------- 10. 作业前安全核验（无人机航高 15.5m~100m，五点式安全带核验） ---------- */
$pdo->prepare("INSERT INTO safety_check
    (project_id, drone_bottom_height, drone_top_height, drone_photo, harness_photo, checker, status)
    VALUES (1, 15.50, 100.00, '', '', '郑安全', 1)")->execute();

/* ---------- 11. 八步工艺法修复流程（示范已完工；超边界100mm铲除 / PWM流量 / 配色 / 完工红外复检） ---------- */
$steps = [
    ['基层清理',           1, 1, '',      '',          ''],
    ['渗透结晶防水',       1, 0, '',      '',          ''],
    ['交接缝密封胶',       1, 0, '',      '',          ''],
    ['聚合物砂浆找平',     1, 0, '',      '',          ''],
    ['挂耐碱玻纤网',       1, 0, '',      '',          ''],
    ['外墙耐水腻子',       1, 0, '',      '',          ''],
    ['抗碱封闭底漆',       1, 0, '',      '',          ''],
    ['无人机面层喷涂',     0, 0, '38% 流量稳定', '米白 #E9E0D4', ''],
];
$st = $pdo->prepare("INSERT INTO repair_step
    (project_id, step_no, step_name, finished, over_edge_scraped, pwm_flow, color_param, ir_conclusion, finished_at)
    VALUES (1, ?, ?, ?, ?, ?, ?, ?, NOW())");
foreach ($steps as $i => $s) {
    $st->execute([$i + 1, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]]);
}

/* ---------- 12. 长效监测报警日志（历史 2 条已推送） ---------- */
$alarmLogs = [
    ['设备告警', '提示', '西立面20层红外探头自动校准完成', '西立面20层', 25.30],
    ['温度异常', '一般', '西立面20层1号修复区温度场局部偏高 +2.3℃，建议持续关注', '西立面20层1号修复区', 28.60],
];
$st = $pdo->prepare("INSERT INTO monitor_alarm_log
    (project_id, type, level, content, zone, temperature, push_status, created_at)
    VALUES (1, ?, ?, ?, ?, ?, 1, ?)");
foreach ($alarmLogs as $i => $a) {
    $time = (clone $now)->modify('-' . (2 - $i) . ' hours')->format('Y-m-d H:i:s');
    $st->execute([$a[0], $a[1], $a[2], $a[3], $a[4], $time]);
}

echo "种子数据写入完成：\n";
foreach (['users', 'project', 'worker', 'process', 'camera', 'report', 'alarm', 'message', 'hollow_disease', 'safety_check', 'repair_step', 'monitor_alarm_log'] as $t) {
    $n = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    echo sprintf("  %-18s %d 行\n", $t, $n);
}
