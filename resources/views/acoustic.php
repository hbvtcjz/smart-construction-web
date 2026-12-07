<?php
/**
 * 声学检测 · 负压爬壁机器人定点声学复核
 * ECharts 渲染机械锤击回声频谱波形图，与机器人局部墙面实拍画面同屏展示，
 * 重点高亮 1 号异常区厘米级边界标定与实测面积（1.28㎡）。
 */
?>
<div class="cl-acoustic">
  <div class="cl-acoustic-title">
    <i class="title-bar"></i>声学检测 · 负压爬壁机器人定点声学复核
  </div>

  <div class="cl-acoustic-main">
    <div class="card cl-acoustic-left">
      <div class="card-title"><i class="title-bar"></i>机械锤击回声频谱波形</div>
      <div class="card-body cl-chart-box">
        <div id="clAcousticChart" class="cl-chart"></div>
      </div>
    </div>

    <div class="card cl-acoustic-right">
      <div class="card-title"><i class="title-bar"></i>1号异常区 · 厘米级边界标定</div>
      <div class="card-body cl-acoustic-body">
        <div class="cl-acoustic-focus">
          <div class="cl-robot-shot">
            <span class="cl-robot-tag">爬壁机器人 · 局部墙面实拍</span>
            <svg id="clBoundarySvg" class="cl-boundary" viewBox="0 0 110 100" preserveAspectRatio="none"></svg>
          </div>
          <div class="cl-area-badge">
            实测面积 <b>1.28㎡</b>
          </div>
        </div>
        <div class="cl-acoustic-info">
          <div class="cl-info-row"><span class="cl-info-k">异常区编号</span><span class="cl-info-v">H-01 · 西立面 20 层</span></div>
          <div class="cl-info-row"><span class="cl-info-k">边界标定</span><span class="cl-info-v">128cm × 98cm（厘米级）</span></div>
          <div class="cl-info-row"><span class="cl-info-k">回声主峰</span><span class="cl-info-v">6.4kHz（空鼓共振）</span></div>
          <div class="cl-info-row"><span class="cl-info-k">复核定级</span><span class="cl-info-v"><span class="cl-grade cl-serious">较严重</span> 建议拆除复核</span></div>
        </div>
      </div>
    </div>
  </div>
</div>