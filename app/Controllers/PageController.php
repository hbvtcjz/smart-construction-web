<?php
/**
 * 页面控制器：渲染各导航页面
 * 视频监视（/video）为主大屏页面
 */
class PageController
{
    /** 总览页（全域驾驶舱，全屏无侧边栏） */
    public function overview(): void
    {
        View::render('overview', ['menuKey' => 'overview', 'hideSidebar' => true]);
    }

    /** 工序台账页（独立全屏表格） */
    public function process(): void
    {
        View::render('process', ['menuKey' => 'process']);
    }

    /** 视频监视主大屏 */
    public function video(): void
    {
        View::render('dashboard', ['menuKey' => 'video']);
    }

    /** 消息中心 */
    public function message(): void
    {
        View::render('message', ['menuKey' => 'message']);
    }

    /** 资料导出 */
    public function export(): void
    {
        View::render('export', ['menuKey' => 'export']);
    }

    /** 空鼓声学检测（独立模块页，不显示侧边栏） */
    public function acoustic(): void
    {
        View::render('acoustic', ['menuKey' => 'acoustic', 'hideSidebar' => true]);
    }

    /** 画面检测（独立模块页，不显示侧边栏） */
    public function detect(): void
    {
        View::render('detect', ['menuKey' => 'detect', 'hideSidebar' => true]);
    }

    /** 问题导出（独立模块页，不显示侧边栏） */
    public function issueExport(): void
    {
        View::render('issue-export', ['menuKey' => 'issue-export', 'hideSidebar' => true]);
    }

    /** 数字孪生平台（独立模块页，不显示侧边栏） */
    public function twin(): void
    {
        View::render('twin', ['menuKey' => 'twin', 'hideSidebar' => true]);
    }

    /** 数字合模（BIM 底座 + 多源病害空间融合，独立模块页，不显示侧边栏） */
    public function fusion(): void
    {
        View::render('fusion', ['menuKey' => 'fusion', 'hideSidebar' => true]);
    }

    /** 施工画面（独立模块页，不显示侧边栏） */
    public function construction(): void
    {
        View::render('construction', ['menuKey' => 'construction', 'hideSidebar' => true]);
    }

    /** 用户中心（需 user 权限） */
    public function user(): void
    {
        $this->requirePerm('user');
        View::render('user', ['menuKey' => 'user']);
    }

    /** 站点管理（需 site 权限） */
    public function site(): void
    {
        $this->requirePerm('site');
        View::render('site', ['menuKey' => 'site']);
    }

    /** 页面级权限校验：无权限时提示并跳回主页 */
    private function requirePerm(string $key): void
    {
        $user = $_SESSION['user'] ?? [];
        if (!Permission::can($user, $key)) {
            http_response_code(403);
            echo '无权限访问该页面';
            exit;
        }
    }
}
