# PC端施工平台大屏管理系统

建筑工程渗漏/病害治理全流程可视化监管大屏。深色科技风（深蓝 `#0a1a33` + 橙色 `#f7941d` + 蓝色 `#2f7ff5`），适配 1920×1080 及以上分辨率，浏览器全屏铺满、等比缩放。

- 后端：PHP 8.x 原生 MVC（自研轻量路由 / PDO）
- 数据库：MySQL 8.0（兼容 5.7）
- 前端：原生 HTML/CSS/JS + ECharts 5 + countUp + flv.js / hls.js（预留）

---

## 一、环境要求

| 项目 | 要求 |
| --- | --- |
| PHP | 8.0 及以上（需开启 pdo_mysql、mbstring、json） |
| MySQL | 5.7 / 8.0 |
| 浏览器 | Chrome / Edge 等现代浏览器 |

本项目基于 phpstudy_pro 环境开发验证（PHP 8.2.9 NTS，MySQL 5.7.26）。

## 二、目录结构

```
SmartConstruction/
├── app/
│   ├── Controllers/            # 控制器
│   │   ├── AuthController.php      # 登录/退出
│   │   ├── PageController.php      # 页面渲染
│   │   ├── StatController.php      # 统计接口（驾驶舱/状态分布/报验趋势）
│   │   ├── CameraController.php    # 摄像头/通道接口
│   │   ├── ProcessController.php   # 工序台账/报验/导出
│   │   ├── DataController.php      # 施工员/报验/告警/消息数据
│   │   ├── UserController.php      # 用户/角色权限接口
│   │   └── SiteController.php      # 站点配置/Logo 上传接口
│   ├── core/                   # 核心类
│   │   ├── Database.php            # PDO 单例
│   │   ├── Response.php            # 统一 JSON 输出
│   │   ├── View.php                # 视图渲染
│   │   ├── Permission.php          # 角色权限校验
│   │   └── SiteConfig.php          # 站点配置读写
│   └── config.php              # 全局配置（数据库、导航 $menus、状态映射）
├── database/
│   ├── migrations/
│   │   ├── 001_create_tables.sql       # 建表 SQL
│   │   └── 002_upgrade_user_site.sql   # 升级 SQL（用户中心+站点管理）
│   └── seeders/seed.php                  # 种子数据（含默认账号）
├── public/                     # Web 文档根目录
│   ├── index.php               # 入口文件
│   ├── router.php              # PHP 内置服务器路由脚本
│   └── assets/
│       ├── css/dashboard.css   # 大屏样式（深色科技风/发光边框/缩放）
│       └── js/
│           ├── dashboard.js    # 图表/九宫格/表格/30 秒自动刷新
│           ├── scale.js        # transform:scale() 等比缩放
│           ├── echarts.min.js  # ECharts 5
│           ├── countup.umd.js  # 数字滚动动画
│           ├── flv.min.js      # FLV 播放（预留）
│           └── hls.min.js      # HLS 播放（预留）
├── resources/views/            # 视图（PHP 模板）
│   ├── layout.php              # 公共布局（顶部导航/底部信息栏）
│   ├── login.php               # 登录页
│   ├── dashboard.php           # 视频监视主大屏（默认页）
│   ├── overview.php            # 总览
│   ├── process.php             # 工序台账
│   ├── message.php             # 消息中心
│   ├── export.php              # 资料导出
│   ├── user.php                # 用户中心（个人信息/用户管理/权限配置）
│   └── site.php                # 站点管理
├── docs/
│   └── API.md                  # API 接口文档
└── routes/
    ├── web.php                 # 页面路由
    └── api.php                 # API 路由
```

## 三、安装步骤

### 1. 创建数据库并导入表结构

用 phpstudy 自带 phpMyAdmin 或命令行执行：

```bash
# 创建数据库（用户名/密码：zhgd / 123321）
mysql -u zhgd -p123321 -e "CREATE DATABASE IF NOT EXISTS zhgd DEFAULT CHARSET utf8mb4;"

# 导入建表 SQL
mysql -u zhgd -p123321 zhgd < database/migrations/001_create_tables.sql

# 导入升级 SQL（用户中心 + 站点管理；全新安装同样需要执行）
mysql -u zhgd -p123321 zhgd < database/migrations/002_upgrade_user_site.sql
```

> 存量库升级只需执行 `002_upgrade_user_site.sql`（可重复执行，已存在的字段/表自动跳过）。

### 2. 导入种子数据

```bash
D:\phpstudy_pro\Extensions\php\php8.2.9nts\php.exe database/seeders/seed.php
```

种子数据包含：3 个项目、220 条工序、12 名人员、9 路摄像头（含 1 路离线）、近 7 日报验记录、告警与消息，以及默认管理员账号。

### 3. 配置数据库连接

编辑 `app/config.php`，按实际环境修改：

```php
'db' => [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'zhgd',
    'user'    => 'zhgd',
    'pass'    => '123321',
    'charset' => 'utf8mb4',
],
```

顶部导航菜单同样在该文件中由 PHP 数组 `$menus` 配置驱动，按当前路由自动高亮。

### 4. 启动服务

> **重要**：必须用 `-t public` 指定文档根目录为 `public/`，否则静态资源（CSS/JS/图片）会 404。

```bash
D:\phpstudy_pro\Extensions\php\php8.2.9nts\php.exe -S 0.0.0.0:8000 -t public public/router.php
```

浏览器访问：`http://localhost:8000/`（默认进入「视频监视」主大屏）。

若使用 Apache/Nginx，将站点根目录指向 `public/`，并将请求重写到 `index.php` 即可（参考 `public/.htaccess`）。

## 四、默认账号

| 账号 | 密码 |
| --- | --- |
| admin | admin123 |

## 五、API 接口清单

统一返回结构：`{ "code": 0, "msg": "ok", "data": {...} }`。

> **`/api/*` 接口统一 Token 鉴权**（登录换取 Token，请求头携带 `Authorization: Bearer <token>`；兼容 PC 端 Session 通道）；页面路由仍需登录并按角色权限访问。详见 [docs/API.md](docs/API.md) 零、认证接口。

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/auth/login` | 登录（账号或手机号+密码），返回 Token/refresh_token 与用户信息 |
| POST | `/api/auth/refresh` | 刷新 Token（refresh_token 轮换） |
| POST | `/api/auth/logout` | 退出登录（吊销 Token） |
| GET | `/api/auth/profile` | 获取当前登录人信息 |
| GET | `/api/stats/overview` | 驾驶舱指标：项目总数、工序完成率、报验照片、在线人员、告警待处理 |
| GET | `/api/stats/process-status` | 工序状态分布（已完成/施工中/待开工/已延期） |
| GET | `/api/stats/report-trend` | 近 7 日报验趋势（报验数量/通过数量） |
| GET | `/api/camera/list` | 摄像头列表（id、name、process_name、stream_url、cover_img、status、channel、record_time） |
| GET | `/api/camera/{id}/channel` | 摄像头多通道列表 |
| GET | `/api/process/list?page=1&limit=10&status=&keyword=&sort=` | 工序台账分页（支持状态筛选、名称搜索、按开工时间排序） |
| GET | `/api/process/export?type=process\|report\|alarm` | CSV 导出（工序台账/报验趋势/告警记录，带 UTF-8 BOM） |
| POST | `/api/report/add` | 新增报验 |
| GET | `/api/worker/list` | 施工员/安全员列表 |
| GET | `/api/report/list` | 实时报验列表 |
| GET | `/api/alarm/list` | 实时告警列表 |
| GET | `/api/message/list` | 消息列表 |
| POST | `/api/message/read` | 标记消息已读 |
| GET | `/api/user/list` | 用户分页列表 |
| GET | `/api/user/detail?id=` | 用户详情 |
| POST | `/api/user/add` | 新增用户 |
| POST | `/api/user/update` | 更新用户（可重置密码） |
| POST | `/api/user/delete` | 删除用户 |
| POST | `/api/user/profile` | 修改个人信息（改密需校验原密码） |
| GET | `/api/role/list` | 角色权限列表 |
| POST | `/api/role/save` | 新增/更新角色及权限 |
| POST | `/api/role/delete` | 删除角色 |
| GET | `/api/site/config` | 获取站点配置 |
| POST | `/api/site/config` | 保存站点配置 |
| POST | `/api/site/logo` | 上传站点 Logo |

详细参数与返回示例见 [docs/API.md](docs/API.md)。

页面路由：`/`（视频监视）、`/overview`、`/process`、`/video`、`/message`、`/export`、`/user`、`/site`、`/login`、`/logout`。

## 六、功能要点

- **顶部导航**：标题「PC端施工平台大屏管理系统」；Tab 切换（总览/工序台账/视频监视/消息中心/资料导出），当前项橙色渐变高亮+发光边框；铃铛未读角标、全屏切换、用户头像/退出。
- **左侧数据栏（25%）**：
  - 项目驾驶舱：项目总数、工序完成率（大号橙色）、报验照片、在线人员、告警待处理（红色角标），数字 countUp 滚动动画；
  - 工序状态分布：ECharts 环形图，外圈整数百分比标签，右侧图例带数量；
  - 近 7 日报验趋势：双系列柱状图（橙=报验数量、蓝=通过数量），悬浮 tooltip。
- **右侧视频监视（75%）**：3×3 九宫格，圆角橙色细边框、hover 发光放大；左上工序标签、右上「通道▸」切换弹窗、右下录制时长；已预留 `<video>` + flv.js / hls.js 实时流容器（接入 `stream_url` 即可播放）；离线摄像头显示「信号丢失」遮罩。
- **底部工序台账（约 180px）**：四个 Tab（工序台账/施工员/实时报验/实时告警）+ 新增报验 + 导出；彩色状态标签（已完成绿/施工中橙/待开工灰/已延期红）；分页、按名称/状态筛选、按开工时间排序，AJAX 异步渲染。
- **自动刷新**：驾驶舱与趋势统计数据每 30 秒自动刷新一次。
- **用户中心**（`/user`）：个人信息修改（姓名/电话/邮箱/改密，改密需校验原密码）；用户管理（新增/编辑/删除/重置密码/禁用）；权限配置（角色管理，按模块勾选权限，导航与页面按角色过滤）。
- **站点管理**（`/site`）：网站名称（标题/登录页）、大屏显示名称（顶栏标题）、备案号（底部栏链接工信部）、站点 Logo（上传至 `public/uploads/`）、底部文字、技术支持方；改动即时作用于布局与登录页。
- **API Token 鉴权**：`/api/*` 统一鉴权中间件（未登录 401、无权限 403），支持 Token 滑动续期与 refresh_token 自动刷新，为小程序等第三方端对接。
- **大屏适配**：`transform: scale()` 按 1920×1080 设计稿等比缩放，监听 `resize`。

## 七、常见问题

1. **页面无样式 / 图片 404**：启动命令缺少 `-t public`，请按第三节命令重新启动。
2. **CSV 导出乱码**：导出文件已带 UTF-8 BOM，可用 Excel/WPS 直接打开。
3. **数据库连接失败**：确认 MySQL 服务已启动，并核对 `app/config.php` 中的账号密码（默认 zhgd / 123321）。

## 八、版本更新日志

每次功能变更后在此追加版本记录。

### Ver0.0.9（2026-12-07）

- **系统重构为「老旧小区外墙脱落数智化治理与运维平台」**（示范对象：某小区 7 号楼 · 33 层 · 面砖外墙），支撑「精准采集 — 智能诊断 — 数智修复 — 智慧监测」四阶闭环业务流与现场汇报演示。
- **顶部导航重构为 6 大核心板块**：总览（global 驾驶舱）、画面检测、声学检测、数字合模、长效监管（数字孪生）、施工画面，保留原权限校验与站点切换逻辑。
- **画面检测**升级：新增「启动 AI 批量识别」交互动效（扫描进度条 + 动态框选 11 处疑似空鼓区），输出病害坐标与初判等级（6 轻度 / 5 较严重）。
- **声学检测**升级为「负压爬壁机器人定点声学复核」：ECharts 机械锤击回声频谱波形 + 机器人局部墙面实拍同屏，高亮 1 号异常区厘米级边界标定与实测面积 1.28㎡。
- **数字合模**（新增 `/fusion`）：BIM 底座 + 多源病害空间坐标融合映射，Three.js 加载 7 号楼外立面模型，11 处病害映射至西立面 20 层；点击点位弹窗详情与处置建议（轻度注浆 / 较严重拆除复核）；「导出 MR 实景交底资源包」生成带病害边界坐标的模型配置 JSON；jsPDF 一键生成《外墙空鼓病害分析报告》。
- **长效监管（数字孪生）**升级：全生命周期孪生运维 + 24h 红外超限预警；「模拟渗水异常测试」触发 3D 修复区变色闪烁、红色超限预警弹窗、浏览器报警提示音与「预警已推送至运维责任人手机终端」状态卡片。
- **施工画面**升级：多路监控 +「作业前安全核验」面板（无人机航线底面 15.5m / 顶面 100m、无人机拼装与五点式安全带穿戴核验照片上传）+「八步工艺法」标准修复流程打卡（记录超边界 100mm 铲除、PWM 喷涂流量 / 智能配色、完工红外无损复检）+ 一键导出竣工版《外墙修缮施工维修报告》。
- **数据库增量脚本**：新增 `010_upgrade_closed_loop.sql`（hollow_disease 空鼓病害 / safety_check 安全核验 / repair_step 八步工艺法 / monitor_alarm_log 长效监测报警四表，project 新增 floors / facade_type）；`seed.php` 更新为全系统共用同一套自洽演示数据。
- **新增接口**：`/api/stats/closed-loop`（四阶闭环进度）、`/api/hollow/*`（空鼓病害）、`/api/monitor/*`（温度场 / 报警日志 / 模拟渗水）、`/api/safety-check/*` 与 `/api/repair-step/*`（安全核验与八步工艺法）。

### Ver0.0.8（2026-12-07）

- **同一空鼓目标只提示一次**：按检测框位置（中心点距离容差）去重，同一目标在后续帧中持续出现不再重复弹出提示；点「清空」后去重缓存重置，目标可重新提示。
- **「空鼓检测提示」列表最多保留 20 条**：超出自动移除最旧记录（原上限 50 条）。
- 提示统计（空鼓处数 / 面积占比 / 最大空鼓 / 坐标）只计算本轮新出现的目标。

### Ver0.0.7（2026-12-07）

- **画面检测页对接 YOLO 状态 API**：改为每 0.5 秒轮询 `{接口地址}/api/status`，用 `latest_result` 实时驱动右侧「空鼓检测提示」弹出提示（含空鼓处数 / 面积占比 / 坐标位置），替代原 1.5 秒 `/api/detect` 轮询。
- **空鼓检测提示面板自动显隐**：无检测提示时整个面板隐藏、视频画面自动占满；出现提示或点「清空」后按内容自动显示 / 隐藏。
- **YOLO 检测服务（`e:/dev/yolo`）新增 CORS 跨域支持**（`Access-Control-Allow-Origin` 等响应头），修复浏览器跨域轮询 `api/status` / `api/detect` 被拦截的问题，需重启识别软件生效。

### Ver0.0.6（2026-12-07）

- **画面检测页对接 YOLO 检测服务**（按 `api_doc.md`）：实时画面播放 MJPEG 视频流（`{接口地址}/video`），每 1.5 秒轮询 `{接口地址}/api/detect` 获取检测结果，检测告警 3 秒节流写入「问题导出」问题记录。
- **视频画面满屏适配**：播放器 `object-fit: contain` 自适应占满面板；右上角新增检测服务连接状态灯（绿 = 已连接 / 红 = 连接失败）。
- **站点管理 → 接口设置**新增「画面检测接口地址」配置项（`detect_api_url`，默认 `http://127.0.0.1:5000`），无需改代码即可切换检测服务。
- 数据库迁移脚本 `009_detect_api_url.sql`（已并入 `database/upgrade_20261130_night.sql` 增量脚本）。

### Ver0.0.5（2026-12-03）

- **数字孪生页面重写**为「某小区外墙施工数字孪生监控平台」（建筑行业版）：顶部标题栏（实时时间 + 设置入口）+ 左侧项目概况 / 模型控制面板 + 右侧监控状态 / 外墙施工进度 / 实时告警面板 + 底部状态栏，3D 主视口居中。
- **三维场景优化**：移除底部网格图样；新增天空全景环境贴图（`assets/img/sky.jpg`，360° 环绕背景）；无光影平渲（材质转 MeshBasicMaterial，无光源 / 无阴影，整体直接照亮）；模型底面铺满场景并随视口自适应大小（窗口变化保留旋转 / 缩放视角）。
- **模型加载改为浏览器本地预览**：`.glb / .gltf` 经 File → ObjectURL 在浏览器内直接解析，不经过服务器 / OSS，刷新后需重新选择。
- **修复数字孪生页面图标乱码**：7 处 `sc-icons` 字体图标（字体不存在）全部替换为内联 SVG。
- 站点配置表单输入框过窄修复（提示文字独占一行，不再挤压输入框）。
- 首次建立版本更新日志章节。

### Ver0.0.4（2026-12-01）

- 数字孪生模型加载体验优化：自动居中 / 贴地 / 加载失败提示、视口自适应取景。

### Ver0.0.3（2026-12-01）

- 新增模块：施工画面（多路视频流 + 转流网关前缀转换）、画面检测、问题导出、数字孪生平台（three.js + GLTFLoader 模型预览）。
- 空鼓声学检测音频提交接口配置项。
- 站点管理分类整理为「基础设置 / 视频配置 / 接口设置 / OSS 存储」子菜单式配置区。
- 阿里云 OSS 模型上传（V1 签名直传 + 自定义域名 URL + 本地存储降级），内置 CA 证书包。
- 数据库迁移脚本 004~008，及合并增量升级脚本 `database/upgrade_20261130_night.sql`。

### Ver0.0.2（2026-11-29）

- 用户中心（个人信息 / 用户管理 / 角色权限配置）。
- 站点管理（网站名称 / 大屏标题 / 备案号 / Logo / 底部文字，改动即时生效）。
- API Token 鉴权（`/api/*` 统一鉴权 + 滑动续期 + refresh_token 刷新）。
- 数据库迁移脚本 001~003。

### Ver0.0.1（2026-11-26）

- 项目初始化：原生 PHP MVC 大屏系统（登录 / 驾驶舱 KPI / 环形图 / 柱状图 / 视频九宫格 / 工序台账 / 消息中心 / 资料导出）。
- 深色科技风主题（深蓝 + 橙色 + 蓝色），1920×1080 等比缩放全屏适配。
