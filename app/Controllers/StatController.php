<?php
/**
 * 统计数据控制器（驾驶舱、工序状态分布、报验趋势）
 */
class StatController
{
    /**
     * 项目驾驶舱指标
     * GET /api/stats/overview
     * 返回 data：{
     *   project_total,        int  项目总数
     *   process_done_rate,    int  工序完成率（%）
     *   report_photo_today,   int  报验照片（今日张数）
     *   online_workers,       int  在线人员
     *   alarm_pending         int  告警待处理
     * }
     */
    public function overview(): void
    {
        $pdo = Database::pdo();
        $data = [];
        $data['project_total'] = (int)$pdo->query("SELECT COUNT(*) FROM project WHERE status = 1")->fetchColumn();

        // 工序完成率 = 全部工序平均进度（process.progress 均值）
        $data['process_done_rate'] = (int)round((float)$pdo->query("SELECT IFNULL(AVG(progress),0) FROM process")->fetchColumn());

        // 报验照片 = 今日报验照片数
        $data['report_photo_today'] = (int)$pdo->query("SELECT IFNULL(SUM(photo_count),0) FROM report WHERE report_date = CURDATE()")->fetchColumn();

        $data['online_workers'] = (int)$pdo->query("SELECT COUNT(*) FROM worker WHERE online_status = 1")->fetchColumn();
        $data['alarm_pending']  = (int)$pdo->query("SELECT COUNT(*) FROM alarm WHERE handle_status = 0")->fetchColumn();

        Response::json($data);
    }

    /**
     * 工序状态分布（环形图）
     * GET /api/stats/process-status
     * 返回 data：{ list: [{name, value, status}...], total }
     */
    public function processStatus(): void
    {
        $cfg  = require __DIR__ . '/../config.php';
        $rows = Database::pdo()->query("SELECT status, COUNT(*) AS c FROM process GROUP BY status")->fetchAll();
        $map  = [];
        foreach ($rows as $r) {
            $map[(int)$r['status']] = (int)$r['c'];
        }
        $list = [];
        $total = 0;
        foreach ($cfg['status'] as $st => $item) {
            $value = $map[$st] ?? 0;
            $total += $value;
            $list[] = ['name' => $item['name'], 'value' => $value, 'status' => $st];
        }
        Response::json(['list' => $list, 'total' => $total]);
    }

    /**
     * 近 7 日报验趋势（柱状图）
     * GET /api/stats/report-trend
     * 返回 data：{ dates: ["10/9"...], report: [int...], pass: [int...] }
     * report = 每日报验照片合计，pass = 每日报验通过合计
     */
    public function reportTrend(): void
    {
        $rows = Database::pdo()->query("
            SELECT report_date,
                   SUM(photo_count) AS photo,
                   SUM(pass_count)  AS pass
            FROM report
            WHERE report_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY report_date
            ORDER BY report_date
        ")->fetchAll();

        $dates = [];
        $report = [];
        $pass = [];
        foreach ($rows as $r) {
            $dt = new DateTime($r['report_date']);
            $dates[]  = $dt->format('n/j');
            $report[] = (int)$r['photo'];
            $pass[]   = (int)$r['pass'];
        }
        Response::json(['dates' => $dates, 'report' => $report, 'pass' => $pass]);
    }

    /**
     * 总览驾驶舱：7号楼基础档案 + 四阶闭环进度 + 设备在线率
     * GET /api/stats/closed-loop
     * 返回 data：{
     *   project: {name, code, address, manager, floors, facade_type},
     *   stage:   [{name, rate, desc}],   // 四阶闭环
     *   device:  {total, online, rate}
     * }
     */
    public function closedLoop(): void
    {
        $pdo = Database::pdo();

        // 示范对象档案（project_id = 1：某小区7号楼）
        $p = $pdo->query("SELECT * FROM project WHERE id = 1")->fetch();
        $project = [
            'name'        => $p['name'] ?? '某小区7号楼外墙脱落治理工程',
            'code'        => $p['code'] ?? 'XM-2026-003',
            'address'     => $p['address'] ?? '',
            'manager'     => $p['manager'] ?? '',
            'floors'      => (int)($p['floors'] ?? 33),
            'facade_type' => $p['facade_type'] ?? '面砖外墙',
        ];

        // 四阶闭环进度：数智修复按八步工艺法完成比例计算
        $stepTotal = (int)$pdo->query("SELECT COUNT(*) FROM repair_step WHERE project_id = 1")->fetchColumn();
        $stepDone  = (int)$pdo->query("SELECT COUNT(*) FROM repair_step WHERE project_id = 1 AND finished = 1")->fetchColumn();
        $repairRate = $stepTotal ? (int)round($stepDone / $stepTotal * 100) : 0;

        $stage = [
            ['name' => '精准采集', 'rate' => 100,        'desc' => '无人机定点采集 11 处疑似空鼓'],
            ['name' => '智能诊断', 'rate' => 100,        'desc' => '6 处轻度 · 5 处较严重已判级'],
            ['name' => '数智修复', 'rate' => $repairRate, 'desc' => $stepDone . '/' . $stepTotal . ' 步工艺法推进'],
            ['name' => '智慧监测', 'rate' => 60,         'desc' => '24h 红外温度场预警运行中'],
        ];

        // 设备在线率（视频监控 + 传感设备，以 camera 表统计）
        $total  = (int)$pdo->query("SELECT COUNT(*) FROM camera")->fetchColumn();
        $online = (int)$pdo->query("SELECT COUNT(*) FROM camera WHERE status = 1")->fetchColumn();
        $device = ['total' => $total, 'online' => $online, 'rate' => $total ? (int)round($online / $total * 100) : 0];

        Response::json(['project' => $project, 'stage' => $stage, 'device' => $device]);
    }
}
