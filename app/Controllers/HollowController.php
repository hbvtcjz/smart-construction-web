<?php
/**
 * 闭环业务控制器：空鼓病害 / 数字合模映射 / 24h 温度场 / 长效监测报警
 * 对应「精准采集—智能诊断—数智修复—智慧监测」中「智能诊断 / 智慧监测」环节数据
 */
class HollowController
{
    /**
     * 空鼓病害列表（统一数据源，默认示范对象 7号楼 project_id=1）
     * GET /api/hollow/list?project_id=1
     * 返回 data：{ list: [{id, code, facade, floor, x, y, w, h, area, grade, source, suggestion, status}], total }
     */
    public function list(): void
    {
        $pid  = (int)($_GET['project_id'] ?? 1);
        $st   = Database::pdo()->prepare("SELECT * FROM hollow_disease WHERE project_id = ? ORDER BY id ASC");
        $st->execute([$pid]);
        $rows = $st->fetchAll();

        $list = [];
        foreach ($rows as $r) {
            $list[] = [
                'id'         => (int)$r['id'],
                'code'       => $r['code'],
                'facade'     => $r['facade'],
                'floor'      => (int)$r['floor'],
                'x'          => (float)$r['x'],
                'y'          => (float)$r['y'],
                'w'          => (float)$r['w'],
                'h'          => (float)$r['h'],
                'area'       => (float)$r['area'],
                'grade'      => $r['grade'],
                'source'     => $r['source'],
                'suggestion' => $r['suggestion'],
                'status'     => (int)$r['status'],
            ];
        }
        Response::json(['list' => $list, 'total' => count($list)]);
    }

    /**
     * 单条空鼓病害详情（数字合模点击点位弹窗）
     * GET /api/hollow/detail?id=
     */
    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $st = Database::pdo()->prepare("SELECT * FROM hollow_disease WHERE id = ?");
        $st->execute([$id]);
        $r = $st->fetch();
        if (!$r) {
            Response::error('病害记录不存在', 404);
        }
        Response::json([
            'id'         => (int)$r['id'],
            'code'       => $r['code'],
            'facade'     => $r['facade'],
            'floor'      => (int)$r['floor'],
            'x'          => (float)$r['x'],
            'y'          => (float)$r['y'],
            'w'          => (float)$r['w'],
            'h'          => (float)$r['h'],
            'area'       => (float)$r['area'],
            'grade'      => $r['grade'],
            'source'     => $r['source'],
            'suggestion' => $r['suggestion'],
            'status'     => (int)$r['status'],
        ]);
    }

    /**
     * 24 小时外墙温度场监测曲线（长效监管页）
     * GET /api/monitor/temperature
     * 返回 data：{ hours:[24], threshold, series:[{name, data:[24]}] }
     */
    public function temperature(): void
    {
        $hours = [];
        for ($i = 0; $i < 24; $i++) {
            $hours[] = sprintf('%02d:00', $i);
        }
        $normal = [];
        $zone1  = [];
        $zone2  = [];
        for ($i = 0; $i < 24; $i++) {
            // 以 08:00~14:00 为升温、夜间降温的昼夜正弦温变
            $base = 26 + 5 * sin((($i - 8) / 24) * 2 * M_PI);
            $normal[] = round($base, 1);
            $zone1[]  = round($base + 3.4, 1); // 修复1号区局部偏高
            $zone2[]  = round($base + 1.6, 1); // 修复2号区略高
        }
        Response::json([
            'hours'     => $hours,
            'threshold' => 35,
            'series'    => [
                ['name' => '修复1号区·西立面20层', 'data' => $zone1],
                ['name' => '修复2号区·西立面20层', 'data' => $zone2],
                ['name' => '正常外墙基准',          'data' => $normal],
            ],
        ]);
    }

    /**
     * 长效监测报警日志
     * GET /api/monitor/alarm/log
     */
    public function alarmLog(): void
    {
        $st = Database::pdo()->prepare("SELECT * FROM monitor_alarm_log WHERE project_id = 1 ORDER BY id DESC LIMIT 50");
        $st->execute();
        $rows = $st->fetchAll();
        $list = [];
        foreach ($rows as $r) {
            $list[] = [
                'id'          => (int)$r['id'],
                'type'        => $r['type'],
                'level'       => $r['level'],
                'content'     => $r['content'],
                'zone'        => $r['zone'],
                'temperature' => (float)$r['temperature'],
                'push_status' => (int)$r['push_status'],
                'created_at'  => $r['created_at'],
            ];
        }
        Response::json(['list' => $list]);
    }

    /**
     * 模拟渗水异常触发（演示交互：一键写入红色超限预警）
     * POST /api/monitor/alarm/trigger
     * 入参（可选）：{ zone, temperature }
     */
    public function triggerAlarm(): void
    {
        $input = ApiAuth::input();
        $zone  = trim((string)($input['zone'] ?? '西立面20层1号修复区')) ?: '西立面20层1号修复区';
        $temp  = round((float)($input['temperature'] ?? 38.6), 1);
        $content = '雨水渗入导致「' . $zone . '」温度场异常（' . $temp . '℃），触发超限预警';

        $st = Database::pdo()->prepare("INSERT INTO monitor_alarm_log
            (project_id, type, level, content, zone, temperature, push_status, created_at)
            VALUES (1, '渗水异常', '紧急', ?, ?, ?, 1, NOW())");
        $st->execute([$content, $zone, $temp]);

        Response::json([
            'id'          => (int)Database::pdo()->lastInsertId(),
            'type'        => '渗水异常',
            'level'       => '紧急',
            'content'     => $content,
            'zone'        => $zone,
            'temperature' => $temp,
            'pushed_to'   => '运维责任人手机终端（张建国 · 已送达）',
        ]);
    }
}