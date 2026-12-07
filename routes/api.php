<?php
/**
 * API 接口路由
 * 格式：'METHOD /path/{param}' => [控制器类, 方法名, 权限标识]
 * 权限标识：public-免登录；auth-仅需登录；其余为角色权限标识（overview/process/video/message/export/user/site）
 * JSON 返回结构：{ code: 0, msg: "ok", data: {...} }（401/403 时 code 与 HTTP 状态码一致）
 */
return [
    // 认证（登录 / 刷新 / 退出 / 个人信息）
    'POST /api/auth/login'            => [AuthApiController::class, 'login', 'public'],
    'POST /api/auth/refresh'          => [AuthApiController::class, 'refresh', 'public'],
    'POST /api/auth/logout'           => [AuthApiController::class, 'logout', 'auth'],
    'GET  /api/auth/profile'          => [AuthApiController::class, 'profile', 'auth'],

    // 统计
    'GET  /api/stats/overview'        => [StatController::class, 'overview', 'overview'],
    'GET  /api/stats/process-status'  => [StatController::class, 'processStatus', 'overview'],
    'GET  /api/stats/report-trend'    => [StatController::class, 'reportTrend', 'overview'],

    // 视频
    'GET  /api/camera/list'           => [CameraController::class, 'list', 'video'],
    'GET  /api/camera/{id}/channel'   => [CameraController::class, 'channels', 'video'],

    // 工序台账
    'GET  /api/process/list'          => [ProcessController::class, 'list', 'process'],
    'GET  /api/process/export'        => [ProcessController::class, 'export', 'export'],

    // 报验
    'POST /api/report/add'            => [ProcessController::class, 'addReport', 'process'],

    // 底部 Tab 数据
    'GET  /api/worker/list'           => [DataController::class, 'workerList', 'process'],
    'GET  /api/report/list'           => [DataController::class, 'reportList', 'process'],
    'GET  /api/alarm/list'            => [DataController::class, 'alarmList', 'process'],

    // 消息
    'GET  /api/message/list'          => [DataController::class, 'messageList', 'message'],
    'POST /api/message/read'          => [DataController::class, 'messageRead', 'message'],

    // 用户中心：用户管理 / 个人信息
    'GET  /api/user/list'             => [UserController::class, 'list', 'user'],
    'GET  /api/user/detail'           => [UserController::class, 'detail', 'user'],
    'POST /api/user/add'              => [UserController::class, 'add', 'user'],
    'POST /api/user/update'           => [UserController::class, 'update', 'user'],
    'POST /api/user/delete'           => [UserController::class, 'delete', 'user'],
    'POST /api/user/profile'          => [UserController::class, 'profile', 'auth'],

    // 用户中心：角色权限配置
    'GET  /api/role/list'             => [UserController::class, 'roleList', 'user'],
    'POST /api/role/save'             => [UserController::class, 'roleSave', 'user'],
    'POST /api/role/delete'           => [UserController::class, 'roleDelete', 'user'],

    // 站点管理
    'GET  /api/site/config'           => [SiteController::class, 'config', 'public'],
    'POST /api/site/config'           => [SiteController::class, 'save', 'site'],
    'POST /api/site/logo'             => [SiteController::class, 'uploadLogo', 'site'],
    'POST /api/site/twin-model'       => [SiteController::class, 'uploadTwinModel', 'site'],

    // 总览驾驶舱：四阶闭环进度（7号楼档案 + 阶段 + 设备在线率）
    'GET  /api/stats/closed-loop'     => [StatController::class, 'closedLoop', 'overview'],

    // 画面检测 / 数字合模：空鼓病害数据源
    'GET  /api/hollow/list'           => [HollowController::class, 'list', 'video'],
    'GET  /api/hollow/detail'         => [HollowController::class, 'detail', 'video'],

    // 长效监管：24h 温度场 + 报警日志 + 模拟渗水异常
    'GET  /api/monitor/temperature'   => [HollowController::class, 'temperature', 'video'],
    'GET  /api/monitor/alarm/log'     => [HollowController::class, 'alarmLog', 'video'],
    'POST /api/monitor/alarm/trigger' => [HollowController::class, 'triggerAlarm', 'video'],

    // 施工画面：作业前安全核验 + 八步工艺法
    'GET  /api/safety-check/latest'   => [RepairController::class, 'safetyLatest', 'process'],
    'POST /api/safety-check/save'     => [RepairController::class, 'safetySave', 'process'],
    'GET  /api/repair-step/list'      => [RepairController::class, 'stepList', 'process'],
    'POST /api/repair-step/save'      => [RepairController::class, 'stepSave', 'process'],
];
