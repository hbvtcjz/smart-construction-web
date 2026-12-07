<?php
/**
 * 全局布局：顶部标题栏 + 左侧边栏导航 + 内容区 + 底部信息栏
 * 变量：$content 页面内容、$menuKey 当前导航 key
 * 侧边栏导航由 app/config.php 的 $menus 数组驱动（按用户权限过滤），按当前路由高亮 active
 * 站点名称 / Logo / 底部文字 / 技术支持方 / 备案号 来自站点配置（site_config）
 */
$cfg   = require __DIR__ . '/../../app/config.php';
$menus = $cfg['menus'];
$menuKey = $menuKey ?? '';
$user  = $_SESSION['user'] ?? ['realname' => '游客', 'username' => 'guest', 'role_id' => 0];

// 按用户权限过滤导航
$menus = array_values(array_filter($menus, function ($m) use ($user) {
    return Permission::can($user, $m['key']);
}));

$site = SiteConfig::all();

// 侧边栏菜单图标（key => SVG path）
$menuIcons = [
    'overview' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
    'process'  => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'video'    => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/>',
    'message'  => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>',
    'export'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    'user'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'site'     => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
];

// 横幅下方六大核心板块（总览为全局驾驶舱，其余为独立模块页，不显示左侧栏）
$modules = [
    ['key' => 'overview',      'name' => '总览',     'url' => '/overview',     'icon' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>'],
    ['key' => 'detect',        'name' => '画面检测', 'url' => '/detect',       'icon' => '<rect x="2" y="4" width="20" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-9 9"/>'],
    ['key' => 'acoustic',      'name' => '声学检测', 'url' => '/acoustic',     'icon' => '<path d="M11 5L6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>'],
    ['key' => 'fusion',        'name' => '数字合模', 'url' => '/fusion',       'icon' => '<path d="M12 2l9 5v10l-9 5-9-5V7z"/><path d="M12 22V12"/><path d="M21 7l-9 5-9-5"/>'],
    ['key' => 'twin',          'name' => '长效监管', 'url' => '/twin',         'icon' => '<path d="M2 12h4l3-8 4 16 3-8h6"/>'],
    ['key' => 'construction',  'name' => '施工画面', 'url' => '/construction', 'icon' => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/>'],
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($site['site_name']) ?></title>
<link rel="stylesheet" href="/assets/css/dashboard.css?v=<?= filemtime(__DIR__ . '/../../public/assets/css/dashboard.css') ?>">
</head>
<body>
<!-- 大屏画布：1920×1080 固定设计稿，JS 等比缩放铺满 -->
<div id="screen">
  <!-- ===== 顶部标题栏：大屏名称居中 + 科技感横幅特效 ===== -->
  <header class="topbar">
    <div class="topbar-brand">
      <span class="logo-icon">
        <?php if ($site['logo'] !== ''): ?>
          <img src="<?= htmlspecialchars($site['logo']) ?>" alt="logo" style="height:26px;max-width:120px">
        <?php else: ?>
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#f7941d" stroke-width="2">
          <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6"/>
        </svg>
        <?php endif; ?>
      </span>
    </div>

    <!-- 大屏显示名称：屏幕正中央科技感横幅 -->
    <div class="topbar-banner">
      <i class="corner tl"></i><i class="corner tr"></i>
      <i class="corner bl"></i><i class="corner br"></i>
      <h1><?= htmlspecialchars($site['screen_name'] !== '' ? $site['screen_name'] : $site['site_name']) ?></h1>
    </div>

    <div class="topbar-right">
      <!-- 通知铃铛（未读角标） -->
      <button class="icon-btn" id="bellBtn" title="消息中心">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>
        </svg>
        <span class="badge" id="msgBadge" style="display:none">0</span>
      </button>
      <!-- 全屏切换 -->
      <button class="icon-btn" id="fullBtn" title="全屏切换">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/>
        </svg>
      </button>
      <!-- 用户头像 / 退出 -->
      <div class="user-box">
        <span class="avatar"><?= mb_substr($user['realname'] ?: '用', 0, 1) ?></span>
        <span class="uname"><?= htmlspecialchars($user['realname']) ?></span>
        <a class="logout" href="/logout" title="退出登录">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>
          </svg>
        </a>
      </div>
    </div>
  </header>

  <!-- ===== 横幅下方：六大核心板块入口 ===== -->
  <nav class="module-bar">
    <?php foreach ($modules as $mod): ?>
      <a href="<?= htmlspecialchars($mod['url']) ?>"
         class="module-item <?= $mod['key'] === $menuKey ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <?= $mod['icon'] ?>
        </svg>
        <span><?= htmlspecialchars($mod['name']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- ===== 主体：左侧边栏 + 页面内容 ===== -->
  <div class="main-wrap">
    <!-- 侧边栏导航（PHP 数组配置驱动；独立模块页通过 $hideSidebar 隐藏） -->
    <?php if (empty($hideSidebar)): ?>
    <aside class="sidebar">
      <nav class="side-nav">
        <?php foreach ($menus as $m): ?>
          <a href="<?= htmlspecialchars($m['url']) ?>"
             class="side-nav-item <?= $m['key'] === $menuKey ? 'active' : '' ?>">
            <svg class="side-nav-icon" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <?= $menuIcons[$m['key']] ?? '<circle cx="12" cy="12" r="9"/>' ?>
            </svg>
            <span><?= htmlspecialchars($m['name']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </aside>
    <?php endif; ?>

    <!-- 页面内容 -->
    <div class="page-body">
      <?= $content ?>
    </div>
  </div>

  <!-- ===== 底部信息栏：站点配置（底部文字 / 技术支持方 / 备案号） ===== -->
  <footer class="footer-bar">
    <span class="footer-left"><?= htmlspecialchars($site['footer_text']) ?></span>
    <span class="footer-right">
      <?php if ($site['tech_support'] !== ''): ?>技术支持：<?= htmlspecialchars($site['tech_support']) ?><?php endif; ?>
      <?php if ($site['icp'] !== ''): ?><a href="https://beian.miit.gov.cn" target="_blank" rel="noopener"><?= htmlspecialchars($site['icp']) ?></a><?php endif; ?>
    </span>
  </footer>
</div>

<script src="/assets/js/echarts.min.js"></script>
<script src="/assets/js/countup.umd.js"></script>
<script src="/assets/js/flv.min.js"></script>
<script src="/assets/js/hls.min.js"></script>
<script src="/assets/js/scale.js"></script>
<script src="/assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/dashboard.js') ?>"></script>
<script src="/assets/js/closed-loop.js?v=<?= filemtime(__DIR__ . '/../../public/assets/js/closed-loop.js') ?>"></script>
<script>window.CURRENT_USER = <?= json_encode(['id' => $user['id'] ?? 0, 'username' => $user['username'] ?? '', 'realname' => $user['realname'] ?? '', 'role_id' => $user['role_id'] ?? 0], JSON_UNESCAPED_UNICODE) ?>;</script>
</body>
</html>
