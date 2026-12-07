<?php
/**
 * 施工画面 · 多路实时监控 + 作业前安全核验 + 八步工艺法打卡
 * 支持填报无人机航线高度（底面 15.5m / 顶面 100m）与安全核验照片上传，
 * 记录超边界 100mm 铲除、PWM 喷涂流量 / 智能配色参数及完工红外无损复检，
 * 并一键生成竣工版《外墙修缮施工维修报告》。
 */
?>
<div class="cl-construction">
  <div class="cl-construction-toolbar">
    <div class="cl-construction-title">
      <i class="title-bar"></i>施工画面 · 多路实时监控与标准修复流程
    </div>
    <div class="cl-construction-actions">
      <button class="cl-btn-primary" id="clConstructionPdf">📄 导出竣工《外墙修缮施工维修报告》</button>
    </div>
  </div>

  <div class="cl-construction-main">
    <div class="cl-left">
      <div class="card cl-video">
        <div class="card-title"><i class="title-bar"></i>多路实时监控画面</div>
        <div class="card-body cl-video-grid">
          <div class="cl-cam"><span class="cl-cam-tag">西立面 · 20 层作业面</span><span class="cl-cam-live">LIVE</span></div>
          <div class="cl-cam"><span class="cl-cam-tag">无人机喷涂特写</span><span class="cl-cam-live">LIVE</span></div>
          <div class="cl-cam"><span class="cl-cam-tag">爬壁机器人声学复核</span><span class="cl-cam-live">LIVE</span></div>
          <div class="cl-cam"><span class="cl-cam-tag">安全员全景监管</span><span class="cl-cam-live">LIVE</span></div>
        </div>
      </div>

      <div class="card cl-safety">
        <div class="card-title"><i class="title-bar"></i>作业前安全核验</div>
        <div class="card-body cl-safety-body">
          <div class="cl-safety-row">
            <label>无人机航线底面高度</label>
            <input type="number" id="clBottom" placeholder="15.5" step="0.1"> <span>m</span>
            <label>顶面高度</label>
            <input type="number" id="clTop" placeholder="100" step="1"> <span>m</span>
          </div>
          <div class="cl-safety-photos">
            <div class="cl-photo">
              <label>无人机拼装照片
                <input type="file" id="clDronePhoto" accept="image/*">
              </label>
              <img id="clDronePrev" class="cl-photo-prev" alt="无人机拼装预览">
            </div>
            <div class="cl-photo">
              <label>五点式安全带穿戴照片
                <input type="file" id="clHarnessPhoto" accept="image/*">
              </label>
              <img id="clHarnessPrev" class="cl-photo-prev" alt="安全带穿戴预览">
            </div>
          </div>
          <div class="cl-safety-row">
            <label>核验人</label>
            <input type="text" id="clChecker" placeholder="如：张建国">
            <button class="cl-btn-primary" id="clSafetySave">保存核验记录</button>
          </div>
          <div class="cl-safety-status" id="clSafetyStatus">尚未填写本次作业核验</div>
        </div>
      </div>
    </div>

    <div class="card cl-steps">
      <div class="card-title"><i class="title-bar"></i>八步工艺法标准修复流程打卡</div>
      <div class="card-body cl-steps-body" id="clSteps">
        <div class="cl-loading">加载中…</div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/jspdf.umd.min.js"></script>