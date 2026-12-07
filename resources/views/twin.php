<?php
/**
 * 长效监管（数字孪生）· 全生命周期数字孪生运维与 24 小时红外超限预警
 * 结合三维数字孪生场景与 ECharts 24 小时外墙温度场监测曲线，展示重点修复区域实时健康状态。
 * 内置「模拟渗水异常测试」按钮：触发后 3D 修复区变色闪烁、弹出红色超限预警弹窗、
 * 浏览器报警提示音，并显示预警推送状态卡片。
 */
?>
<div class="cl-twin">
  <div class="cl-twin-toolbar">
    <div class="cl-twin-title">
      <i class="title-bar"></i>长效监管 · 全生命周期数字孪生运维与 24h 红外超限预警
    </div>
    <div class="cl-twin-actions">
      <span class="cl-twin-alarm-count">今日预警 <b id="clTwinAlertCount">0</b></span>
      <button class="cl-btn-danger" id="clTwinAlertBtn">⚠ 模拟渗水异常测试</button>
    </div>
  </div>

  <div class="cl-twin-main">
    <div class="cl-twin-model card">
      <div class="card-title"><i class="title-bar"></i>三维数字孪生场景 · 重点修复区</div>
      <div class="card-body cl-twin-stage-wrap">
        <div class="cl-twin-stage" id="clTwinStage"></div>
        <!-- 修复区域变色闪烁覆盖层（模拟渗水异常时激活） -->
        <div class="cl-twin-zone" id="clTwinZone"><span>西立面 20 层 · 1 号修复区</span></div>
        <div class="cl-fusion-empty" id="clTwinEmpty">
          <p>请上传本地 .glb 模型进行数字孪生预览</p>
          <label class="cl-btn-ghost">选择 .glb 模型<input type="file" id="clTwinFile" accept=".glb,.gltf"></label>
        </div>
      </div>
    </div>

    <div class="cl-twin-right">
      <div class="card cl-twin-chart-card">
        <div class="card-title"><i class="title-bar"></i>24 小时外墙温度场监测曲线</div>
        <div class="card-body cl-chart-box">
          <div id="clTwinChart" class="cl-chart"></div>
        </div>
      </div>
      <div class="card cl-twin-log-card">
        <div class="card-title"><i class="title-bar"></i>长效监测报警日志</div>
        <div class="card-body cl-twin-log" id="clTwinLog">
          <div class="cl-log-empty">加载中…</div>
        </div>
      </div>
    </div>
  </div>

  <!-- 红色超限预警弹窗 -->
  <div class="cl-modal-mask cl-alarm-mask" id="clTwinAlarmModal">
    <div class="cl-modal cl-alarm-modal">
      <div class="cl-alarm-icon">⚠</div>
      <div class="cl-alarm-title">红外超限预警</div>
      <div class="cl-alarm-zone">异常区域：<b id="clAlarmZone">--</b></div>
      <div class="cl-alarm-temp">当前温度：<b id="clAlarmTemp">--</b></div>
      <p class="cl-alarm-tip">预警信息已推送至运维责任人手机终端</p>
      <button class="cl-btn-danger" id="clAlarmClose">确认收到</button>
    </div>
  </div>

  <!-- 预警推送状态卡片 -->
  <div class="cl-push-card" id="clTwinPush" style="display:none">
    <div class="cl-push-dot"></div>
    <div class="cl-push-text">
      <b>预警信息已推送至运维责任人手机终端</b>
      <span id="clPushText">--</span>
    </div>
  </div>
</div>

<script src="/assets/js/three.min.js"></script>
<script src="/assets/js/GLTFLoader.js"></script>
<script src="/assets/js/OrbitControls.js"></script>