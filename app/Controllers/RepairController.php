<?php
/**
 * 闭环业务控制器：作业前安全核验 / 八步工艺法修复流程
 * 对应「数智修复」环节数据
 */
class RepairController
{
    /**
     * 最新一条作业前安全核验记录
     * GET /api/safety-check/latest
     */
    public function safetyLatest(): void
    {
        $st = Database::pdo()->prepare("SELECT * FROM safety_check WHERE project_id = 1 ORDER BY id DESC LIMIT 1");
        $st->execute();
        $r = $st->fetch();
        if (!$r) {
            Response::json(null);
        }
        Response::json([
            'id'                  => (int)$r['id'],
            'drone_bottom_height' => (float)$r['drone_bottom_height'],
            'drone_top_height'    => (float)$r['drone_top_height'],
            'drone_photo'         => $r['drone_photo'],
            'harness_photo'       => $r['harness_photo'],
            'checker'             => $r['checker'],
            'status'              => (int)$r['status'],
            'created_at'          => $r['created_at'],
        ]);
    }

    /**
     * 保存作业前安全核验（新增一条记录；照片以 base64 dataURL 存储）
     * POST /api/safety-check/save
     * 入参：{ drone_bottom_height, drone_top_height, drone_photo, harness_photo, checker }
     */
    public function safetySave(): void
    {
        $input  = ApiAuth::input();
        $bottom = round((float)($input['drone_bottom_height'] ?? 15.5), 2);
        $top    = round((float)($input['drone_top_height'] ?? 100), 2);
        $drone  = (string)($input['drone_photo'] ?? '');
        $harness = (string)($input['harness_photo'] ?? '');
        $checker = trim((string)($input['checker'] ?? $_SESSION['user']['realname'] ?? ''));

        $st = Database::pdo()->prepare("INSERT INTO safety_check
            (project_id, drone_bottom_height, drone_top_height, drone_photo, harness_photo, checker, status, created_at)
            VALUES (1, ?, ?, ?, ?, ?, 1, NOW())");
        $st->execute([$bottom, $top, $drone, $harness, $checker]);

        Response::json(['id' => (int)Database::pdo()->lastInsertId(), 'saved' => true]);
    }

    /**
     * 八步工艺法流程列表
     * GET /api/repair-step/list
     */
    public function stepList(): void
    {
        $st = Database::pdo()->prepare("SELECT * FROM repair_step WHERE project_id = 1 ORDER BY step_no ASC");
        $st->execute();
        $rows = $st->fetchAll();
        $list = [];
        foreach ($rows as $r) {
            $list[] = [
                'id'                => (int)$r['id'],
                'step_no'           => (int)$r['step_no'],
                'step_name'         => $r['step_name'],
                'finished'          => (int)$r['finished'],
                'over_edge_scraped' => (int)$r['over_edge_scraped'],
                'pwm_flow'          => $r['pwm_flow'],
                'color_param'       => $r['color_param'],
                'ir_conclusion'     => $r['ir_conclusion'],
                'finished_at'       => $r['finished_at'],
            ];
        }
        Response::json(['list' => $list]);
    }

    /**
     * 保存/打卡八步工艺法某一步
     * POST /api/repair-step/save
     * 入参：{ step_no, finished, over_edge_scraped, pwm_flow, color_param, ir_conclusion }
     */
    public function stepSave(): void
    {
        $input = ApiAuth::input();
        $no    = (int)($input['step_no'] ?? 0);
        if ($no < 1 || $no > 8) {
            Response::error('步骤序号无效');
        }
        $finished = (int)(!empty($input['finished']) ? 1 : 0);
        $over     = (int)(!empty($input['over_edge_scraped']) ? 1 : 0);
        $pwm      = (string)($input['pwm_flow'] ?? '');
        $color    = (string)($input['color_param'] ?? '');
        $concl    = (string)($input['ir_conclusion'] ?? '');

        $st = Database::pdo()->prepare("UPDATE repair_step SET
            finished = ?, over_edge_scraped = ?, pwm_flow = ?, color_param = ?, ir_conclusion = ?,
            finished_at = IF(? = 1, NOW(), finished_at)
            WHERE project_id = 1 AND step_no = ?");
        $st->execute([$finished, $over, $pwm, $color, $concl, $finished, $no]);

        Response::json(['step_no' => $no, 'saved' => true]);
    }
}