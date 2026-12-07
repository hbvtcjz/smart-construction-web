<?php
/**
 * Web 页面路由
 * 格式：'METHOD /path/{param}' => [控制器类, 方法名]
 */
return [
    'GET  /'          => [PageController::class, 'video'],
    'GET  /overview'  => [PageController::class, 'overview'],
    'GET  /process'   => [PageController::class, 'process'],
    'GET  /video'     => [PageController::class, 'video'],
    'GET  /message'   => [PageController::class, 'message'],
    'GET  /export'    => [PageController::class, 'export'],

    // 横幅下方独立模块（无侧边栏）
    'GET  /acoustic'      => [PageController::class, 'acoustic'],
    'GET  /detect'        => [PageController::class, 'detect'],
    'GET  /issue-export'  => [PageController::class, 'issueExport'],
    'GET  /twin'          => [PageController::class, 'twin'],
    'GET  /fusion'        => [PageController::class, 'fusion'],
    'GET  /construction'  => [PageController::class, 'construction'],

    // 用户中心 / 站点管理
    'GET  /user'      => [PageController::class, 'user'],
    'GET  /site'      => [PageController::class, 'site'],

    // 登录认证
    'GET  /login'     => [AuthController::class, 'showLogin'],
    'POST /login'     => [AuthController::class, 'login'],
    'GET  /logout'    => [AuthController::class, 'logout'],
];
