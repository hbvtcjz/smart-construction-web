<?php
/**
 * 总览 · 全局驾驶舱（示范对象：7号楼）
 * 展示 7 号楼基础档案、四阶闭环进度、设备在线率，
 * 并整合工序台账 / 站点管理 / 用户中心 / 消息入口与双报告导出中心
 */
?>
<div class="cl-overview">
  <!-- 顶部三卡：项目档案 / 四阶闭环 / 设备在线率 -->
  <div class="cl-top">
    <section class="card cl-project">
      <div class="card-title"><i class="title-bar"></i>示范对象档案 · 7号楼</div>
      <div class="card-body cl-project-body" id="clProjBody">
        <div class="cl-info-row"><span class="cl-info-k">项目名称</span><span class="cl-info-v">加载中…</span></div>
      </div>
    </section>

    <section class="card cl-loop">
      <div class="card-title"><i class="title-bar"></i>四阶闭环进度</div>
      <div class="card-body cl-loop-body">
        <div class="cl-loop-head">
          <span class="cl-loop-step-tag">精准采集</span><i>→</i><span class="cl-loop-step-tag">智能诊断</span><i>→</i><span class="cl-loop-step-tag">数智修复</span><i>→</i><span class="cl-loop-step-tag">智慧监测</span>
        </div>
        <div class="cl-stage-list" id="clStageBody"><div class="cl-loading">加载中…</div></div>
      </div>
    </section>

    <section class="card cl-device">
      <div class="card-title"><i class="title-bar"></i>设备在线率</div>
      <div class="card-body cl-device-body">
        <div class="cl-ring" id="clDeviceRing">
          <div class="cl-ring-inner">
            <b id="clDeviceRate">--</b>
            <span>在线率</span>
          </div>
        </div>
        <div class="cl-device-num" id="clDeviceNum">-- / -- 在线</div>
        <div class="cl-kpi-row">
          <div class="cl-kpi"><b id="clKpiRate">--</b><span>工序完成率(%)</span></div>
          <div class="cl-kpi"><b id="clKpiWorkers">--</b><span>在线人员</span></div>
          <div class="cl-kpi"><b id="clKpiAlarm">--</b><span>待处理预警</span></div>
        </div>
      </div>
    </section>
  </div>

  <!-- 底部：双报告导出中心 + 业务入口 -->
  <div class="cl-bottom">
    <section class="card cl-export">
      <div class="card-title"><i class="title-bar"></i>双报告导出中心</div>
      <div class="card-body cl-export-body">
        <a class="cl-report-card" href="/fusion">
          <div class="cl-report-icon">📄</div>
          <div class="cl-report-text">
            <b>《外墙空鼓病害分析报告》</b>
            <span>多源病害融合诊断 · 一键生成 PDF</span>
          </div>
          <i class="cl-arrow">→</i>
        </a>
        <a class="cl-report-card" href="/construction">
          <div class="cl-report-icon">🏗️</div>
          <div class="cl-report-text">
            <b>《外墙修缮施工维修报告》</b>
            <span>八步工艺法 · 竣工版一栋一档</span>
          </div>
          <i class="cl-arrow">→</i>
        </a>
      </div>
    </section>

    <section class="card cl-entry">
      <div class="card-title"><i class="title-bar"></i>业务入口</div>
      <div class="card-body cl-entry-grid">
        <a class="cl-entry-card" href="/process"><b>工序台账</b><span>八步工艺法进度与工序流转</span></a>
        <a class="cl-entry-card" href="/site"><b>站点管理</b><span>监控站点与视频转流配置</span></a>
        <a class="cl-entry-card" href="/user"><b>用户中心</b><span>账号与角色权限管理</span></a>
        <a class="cl-entry-card" href="/message"><b>消息中心</b><span>通知与预警推送记录</span></a>
      </div>
    </section>
  </div>
</div>