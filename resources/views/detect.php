<?php
/**
 * 画面检测 · 无人机外墙空鼓 AI 批量识别
 * 启动 AI 批量识别交互动效（扫描进度条 -> 动态框选 11 处疑似空鼓），
 * 输出病害坐标与初判等级（6 处轻度 / 5 处较严重）。
 */
?>
<div class="cl-detect">
  <div class="cl-detect-toolbar">
    <div class="cl-detect-title">
      <i class="title-bar"></i>画面检测 · 无人机外墙空鼓 AI 识别
    </div>
    <button class="cl-btn-primary" id="clDetectStart">▶ 启动 AI 批量识别</button>
    <span class="cl-detect-stat" id="clDetectStat">待启动</span>
  </div>

  <div class="cl-detect-main">
    <div class="cl-detect-stage card">
      <div class="cl-facade" id="clFacade">
        <!-- 面砖外墙示意背景（CSS 渐变 + 网格砖缝） -->
        <span class="cl-facade-flag">西立面 · 33 层 · 面砖外墙</span>
      </div>

      <!-- 扫描进度条 -->
      <div class="cl-scan" id="clScan">
        <div class="cl-scan-line"></div>
        <span class="cl-scan-pct" id="clScanPct">0%</span>
      </div>

      <!-- AI 框选结果 -->
      <div class="cl-boxes" id="clBoxes"></div>
    </div>

    <div class="cl-detect-side card">
      <div class="card-title"><i class="title-bar"></i>疑似空鼓病害清单</div>
      <div class="card-body cl-detect-list" id="clDetectList">
        <div class="cl-loading">启动 AI 识别后展示病害坐标与初判等级…</div>
      </div>
    </div>
  </div>
</div>