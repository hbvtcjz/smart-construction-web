<?php
/**
 * 数字合模 · BIM 底座 + 多源病害空间坐标融合映射
 * 基于 Three.js 加载 7 号楼外立面三维模型（本地 .glb 上传预览），
 * 将画面检测红外冷斑与声学检测空鼓边界映射至西立面 20 层；
 * 点击病害点位弹窗查看详情与处置建议（轻度注浆 / 较严重拆除复核）；
 * 支持导出 MR 实景交底资源包与一键生成《外墙空鼓病害分析报告》(jsPDF)。
 */
?>
<div class="cl-fusion">
  <div class="cl-fusion-toolbar">
    <div class="cl-fusion-title">
      <i class="title-bar"></i>数字合模 · BIM 底座 + 多源病害空间坐标融合
    </div>
    <div class="cl-fusion-actions">
      <button class="cl-btn-primary" id="clFusionMrBtn">⬡ 导出 MR 实景交底资源包</button>
      <button class="cl-btn-primary" id="clFusionPdfBtn">📄 生成《外墙空鼓病害分析报告》</button>
    </div>
  </div>

  <div class="cl-fusion-main">
    <div class="cl-fusion-model card">
      <div class="card-title"><i class="title-bar"></i>BIM 底座 · 7 号楼外立面三维模型</div>
      <div class="card-body cl-fusion-stage-wrap">
        <div class="cl-fusion-stage" id="clFusionStage"></div>
        <div class="cl-fusion-empty" id="clFusionEmpty">
          <p>请上传本地 .glb 模型进行三维映射预览</p>
          <label class="cl-btn-ghost">选择 .glb 模型<input type="file" id="clFusionFile" accept=".glb,.gltf"></label>
        </div>
        <label class="cl-fusion-upload-tag" id="clFusionUploadTag">加载 .glb<input type="file" id="clFusionFile2" accept=".glb,.gltf"></label>
      </div>
    </div>

    <div class="cl-fusion-map card">
      <div class="card-title"><i class="title-bar"></i>多源病害空间坐标融合映射 · 西立面 20 层</div>
      <div class="card-body cl-map-body">
        <div class="cl-map" id="clFusionMap"></div>
        <div class="cl-legend">
          <span><i class="cl-dot cl-mild"></i>轻度（注浆）</span>
          <span><i class="cl-dot cl-serious"></i>较严重（拆除复核）</span>
        </div>
      </div>
    </div>
  </div>

  <!-- 病害详情弹窗 -->
  <div class="cl-modal-mask" id="clFusionModal">
    <div class="cl-modal">
      <div class="cl-modal-head">
        <b>病害点位详情</b>
        <button class="cl-modal-close" id="clModalClose">×</button>
      </div>
      <div class="cl-modal-body">
        <div class="cl-info-row"><span class="cl-info-k">异常区编号</span><span class="cl-info-v" id="clModalCode">--</span></div>
        <div class="cl-info-row"><span class="cl-info-k">空间位置</span><span class="cl-info-v" id="clModalPos">--</span></div>
        <div class="cl-info-row"><span class="cl-info-k">病害面积</span><span class="cl-info-v" id="clModalArea">--</span></div>
        <div class="cl-info-row"><span class="cl-info-k">初判等级</span><span class="cl-info-v"><span class="cl-grade" id="clModalGrade">--</span></span></div>
        <div class="cl-info-row"><span class="cl-info-k">病害来源</span><span class="cl-info-v" id="clModalSrc">--</span></div>
        <div class="cl-info-row"><span class="cl-info-k">处置建议</span><span class="cl-info-v" id="clModalSug">--</span></div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/three.min.js"></script>
<script src="/assets/js/GLTFLoader.js"></script>
<script src="/assets/js/OrbitControls.js"></script>
<script src="/assets/js/jspdf.umd.min.js"></script>
<script>
  // 两处上传控件共享同一个文件输入逻辑（由 closed-loop.js 监听主输入）
  (function () {
    var main = document.getElementById('clFusionFile');
    var second = document.getElementById('clFusionFile2');
    if (main && second) {
      second.addEventListener('change', function () {
        var f = second.files && second.files[0];
        if (!f) return;
        var dt = new DataTransfer();
        dt.items.add(f);
        main.files = dt.files;
        main.dispatchEvent(new Event('change'));
      });
    }
  })();
</script>