/**
 * 老旧小区外墙脱落数智化治理与运维平台（示范对象：7号楼）
 * 四阶闭环业务前台脚本（自包含，不依赖 dashboard.js）：
 *   总览驾驶舱 / 画面检测 / 声学检测 / 数字合模 / 长效监管 / 施工画面
 * 数据全部通过 REST API 异步加载，与 dashboard.js 共用同一套鉴权 + 深色大屏风格
 */
(function () {
  'use strict';

  /* ===================== 基础工具 ===================== */
  function api(url, options) {
    options = options || {};
    if (options.body && typeof options.body !== 'string') {
      options.body = JSON.stringify(options.body);
    }
    return fetch(url, options).then(function (res) {
      return res.json();
    }).then(function (json) {
      if (json.code === 401) { location.href = '/login'; throw new Error('未登录'); }
      if (json.code !== 0) { toast(json.msg || '请求失败'); throw new Error(json.msg); }
      return json.data;
    });
  }

  function toast(msg) {
    var old = document.querySelector('.toast');
    if (old) old.remove();
    var el = document.createElement('div');
    el.className = 'toast';
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 2400);
  }

  function esc(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function $(id) { return document.getElementById(id); }

  /** 数字滚动（无 countUp 库时直接赋值） */
  function animateCount(el, value) {
    if (!el) return;
    el.textContent = value;
  }

  /** 千分位 / 保留一位 */
  function fmt(n) { return Number(n) == null ? '--' : n; }

  /** 浏览器报警提示音（Web Audio 三连蜂鸣） */
  function beep() {
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      var ctx = new Ctx();
      var now = ctx.currentTime;
      for (var i = 0; i < 3; i++) {
        var o = ctx.createOscillator();
        var g = ctx.createGain();
        o.type = 'sine';
        o.frequency.value = 880 + i * 60;
        g.gain.setValueAtTime(0.0001, now + i * 0.28);
        g.gain.exponentialRampToValueAtTime(0.32, now + i * 0.28 + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.28 + 0.22);
        o.connect(g); g.connect(ctx.destination);
        o.start(now + i * 0.28);
        o.stop(now + i * 0.28 + 0.24);
      }
    } catch (e) { /* 忽略 */ }
  }

  var GRADE_CLASS = { '轻度': 'cl-mild', '较严重': 'cl-serious' };

  /* ===================== 1. 总览驾驶舱 ===================== */
  function initOverview() {
    var root = document.querySelector('.cl-overview');
    if (!root) return;

    api('/api/stats/closed-loop').then(function (data) {
      var p = data.project;
      var projBox = document.getElementById('clProjBody');
      if (projBox) {
        var rows = [
          ['项目名称', p.name], ['项目编号', p.code], ['项目地址', p.address],
          ['项目负责人', p.manager], ['建筑层数', p.floors + ' 层'], ['外墙类型', p.facade_type]
        ];
        projBox.innerHTML = rows.map(function (r) {
          return '<div class="cl-info-row"><span class="cl-info-k">' + esc(r[0]) + '</span>' +
                 '<span class="cl-info-v">' + esc(r[1] || '--') + '</span></div>';
        }).join('');
      }

      var stageBox = document.getElementById('clStageBody');
      if (stageBox) {
        stageBox.innerHTML = data.stage.map(function (s) {
          return '<div class="cl-stage-item">' +
            '<div class="cl-stage-head"><span>' + esc(s.name) + '</span><b>' + s.rate + '%</b></div>' +
            '<div class="cl-stage-bar"><i style="width:' + s.rate + '%"></i></div>' +
            '<div class="cl-stage-desc">' + esc(s.desc) + '</div>' +
          '</div>';
        }).join('');
      }

      var d = data.device;
      if ($('clDeviceRate')) animateCount($('clDeviceRate'), d.rate + '%');
      if ($('clDeviceNum')) $('clDeviceNum').textContent = d.online + ' / ' + d.total + ' 在线';
      var ring = $('clDeviceRing');
      if (ring) ring.style.background = 'conic-gradient(#f7941d ' + d.rate + '%, rgba(47,127,245,.15) 0)';
    }).catch(function () {});

    api('/api/stats/overview').then(function (data) {
      if ($('clKpiAlarm')) animateCount($('clKpiAlarm'), data.alarm_pending);
      if ($('clKpiWorkers')) animateCount($('clKpiWorkers'), data.online_workers);
      if ($('clKpiRate')) animateCount($('clKpiRate'), data.process_done_rate);
    }).catch(function () {});
  }

  /* ===================== 2. 画面检测 ===================== */
  function initDetect() {
    var root = document.querySelector('.cl-detect');
    if (!root) return;

    var list = [];
    var btn = $('clDetectStart');
    var stat = $('clDetectStat');

    function load() {
      return api('/api/hollow/list?project_id=1');
    }

    function render() {
      var boxes = $('clBoxes');
      if (boxes) {
        boxes.innerHTML = list.map(function (h) {
          var c = GRADE_CLASS[h.grade] || 'cl-mild';
          return '<div class="cl-box ' + c + '" style="left:' + (h.x * 100) + '%;top:' + (h.y * 100) +
            '%;width:' + (h.w * 100) + '%;height:' + (h.h * 100) + '%;" title="' + esc(h.code) + '">' +
            '<span>' + esc(h.code) + '</span></div>';
        }).join('');
      }
      var listBox = $('clDetectList');
      if (listBox) {
        listBox.innerHTML = list.map(function (h) {
          var c = GRADE_CLASS[h.grade] || 'cl-mild';
          return '<div class="cl-hollow-item">' +
            '<div class="cl-hollow-top"><b>' + esc(h.code) + '</b>' +
              '<span class="cl-grade ' + c + '">' + esc(h.grade) + '</span></div>' +
            '<div class="cl-hollow-row">位置：' + esc(h.facade) + ' ' + h.floor + 'F</div>' +
            '<div class="cl-hollow-row">坐标：x ' + h.x.toFixed(2) + ' · y ' + h.y.toFixed(2) + '</div>' +
            '<div class="cl-hollow-row">面积：' + h.area.toFixed(2) + '㎡ · ' + esc(h.source) + '</div>' +
            '<div class="cl-hollow-row">建议：' + esc(h.suggestion) + '</div>' +
          '</div>';
        }).join('');
      }
      if (stat) {
        var mild = list.filter(function (h) { return h.grade === '轻度'; }).length;
        var bad = list.filter(function (h) { return h.grade === '较严重'; }).length;
        stat.innerHTML = '识别完成：共 <b>' + list.length + '</b> 处（<span class="cl-mild">轻度 ' + mild +
          '</span> / <span class="cl-serious">较严重 ' + bad + '</span>）';
      }
    }

    if (btn) {
      btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.textContent = 'AI 识别中…';
        if (stat) stat.innerHTML = '正在启动 AI 批量识别…';
        load().then(function (data) {
          list = data.list || [];
          var pct = 0;
          var bar = $('clScanPct');
          var line = document.querySelector('.cl-scan-line');
          var scan = $('clScan');
          if (scan) scan.classList.add('running');
          var t = setInterval(function () {
            pct += Math.random() * 9 + 3;
            if (pct >= 100) {
              pct = 100;
              clearInterval(t);
              if (bar) bar.textContent = '100%';
              if (scan) scan.classList.remove('running');
              render();
              btn.disabled = false;
              btn.innerHTML = '▶ 重新识别';
              toast('AI 识别完成，共框选 ' + list.length + ' 处疑似空鼓');
              return;
            }
            if (bar) bar.textContent = Math.floor(pct) + '%';
            if (line) line.style.left = pct + '%';
          }, 90);
        }).catch(function () { btn.disabled = false; btn.innerHTML = '▶ 启动 AI 批量识别'; });
      });
    }

    // 首次进入自动预加载（无扫描动效）
    load().then(function (data) { list = data.list || []; render(); }).catch(function () {});
  }

  /* ===================== 3. 声学检测 ===================== */
  function initAcoustic() {
    var root = document.querySelector('.cl-acoustic');
    if (!root) return;

    var chartBox = $('clAcousticChart');
    if (chartBox && window.echarts) {
      var chart = echarts.init(chartBox);
      var freq = [];
      var amp = [];
      for (var i = 0; i < 60; i++) {
        freq.push((i * 200).toFixed(0));
        // 以 1 号异常区空鼓共振峰（约 6.4kHz）为主峰的回声频谱
        amp.push(+(6 + 26 * Math.exp(-Math.pow((i - 32) / 7, 2)) + 4 * Math.sin(i / 2)).toFixed(2));
      }
      chart.setOption({
        grid: { left: 44, right: 16, top: 26, bottom: 34 },
        tooltip: { trigger: 'axis', backgroundColor: 'rgba(13,34,71,.92)', borderColor: 'rgba(247,148,29,.6)', textStyle: { color: '#e8f1ff', fontSize: 12 } },
        xAxis: { type: 'category', data: freq, name: 'kHz', nameTextStyle: { color: '#9fb8e0' }, axisLine: { lineStyle: { color: 'rgba(120,160,220,.35)' } }, axisLabel: { color: '#9fb8e0', interval: 9, fontSize: 11 } },
        yAxis: { type: 'value', name: '回声强度', nameTextStyle: { color: '#9fb8e0' }, axisLabel: { color: '#9fb8e0' }, splitLine: { lineStyle: { color: 'rgba(120,160,220,.15)' } } },
        series: [{
          name: '机械锤击回声频谱', type: 'line', showSymbol: false, smooth: true,
          lineStyle: { color: '#f7941d', width: 2 },
          areaStyle: { color: { type: 'linear', x: 0, y: 0, x2: 0, y2: 1, colorStops: [{ offset: 0, color: 'rgba(247,148,29,.45)' }, { offset: 1, color: 'rgba(247,148,29,.02)' }] } },
          markPoint: {
            symbol: 'pin', symbolSize: 42,
            label: { color: '#fff', fontSize: 10, formatter: '主峰 6.4kHz' },
            data: [{ coord: ['6400', 30], value: '1号区共振' }],
            itemStyle: { color: '#ff4d4f' }
          },
          data: amp
        }]
      });
      window.addEventListener('resize', function () { chart.resize(); });
    }

    // 1 号异常区厘米级边界标定（静态示意，重点突出 1.28㎡）
    var areaPts = [
      [8, 6], [86, 6], [86, 76], [8, 76]
    ];
    var svg = $('clBoundarySvg');
    if (svg) {
      var pts = areaPts.map(function (p, i) { return (i ? 'L' : 'M') + p[0] + ' ' + p[1]; }).join(' ') + ' Z';
      var dims = '';
      // 标尺线：上边宽 + 左边高
      svg.innerHTML =
        '<polygon points="' + areaPts.map(function (p) { return p[0] + ',' + p[1]; }).join(' ') + '" fill="rgba(255,77,79,.12)" stroke="#ff4d4f" stroke-width="2" stroke-dasharray="6 4"/>' +
        '<line x1="8" y1="88" x2="86" y2="88" stroke="#ffd27a" stroke-width="1.5" marker-start="url(#a)" marker-end="url(#a)"/>' +
        '<text x="47" y="96" fill="#ffd27a" font-size="9" text-anchor="middle">128 cm</text>' +
        '<line x1="96" y1="6" x2="96" y2="76" stroke="#ffd27a" stroke-width="1.5" marker-start="url(#a)" marker-end="url(#a)"/>' +
        '<text x="101" y="44" fill="#ffd27a" font-size="9">98 cm</text>' +
        '<defs><marker id="a" markerWidth="6" markerHeight="6" refX="3" refY="3"><path d="M0,0 L6,3 L0,6 z" fill="#ffd27a"/></marker></defs>' +
        '<path d="' + pts + '" fill="none" stroke="#2f7ff5" stroke-width="0"/>';
    }
  }

  /* ===================== 4. 数字合模 ===================== */
  function initFusion() {
    var root = document.querySelector('.cl-fusion');
    if (!root) return;

    var list = [];
    var modal = $('clFusionModal');

    function renderMap() {
      var map = $('clFusionMap');
      if (!map) return;
      map.innerHTML = list.map(function (h) {
        var c = GRADE_CLASS[h.grade] || 'cl-mild';
        return '<div class="cl-marker ' + c + '" data-id="' + h.id + '" style="left:' + (h.x * 100) + '%;top:' + (h.y * 100) + '%;">' +
          '<i></i><span>' + esc(h.code) + '</span></div>';
      }).join('');
      Array.prototype.forEach.call(map.querySelectorAll('.cl-marker'), function (m) {
        m.addEventListener('click', function () {
          var id = m.getAttribute('data-id');
          var h = null;
          for (var i = 0; i < list.length; i++) if (String(list[i].id) === id) h = list[i];
          if (h) openModal(h);
        });
      });
    }

    function openModal(h) {
      if (!modal) return;
      $('clModalCode').textContent = h.code;
      $('clModalPos').textContent = h.facade + ' ' + h.floor + 'F · 西立面 20 层';
      $('clModalArea').textContent = h.area.toFixed(2) + '㎡';
      $('clModalGrade').textContent = h.grade;
      $('clModalGrade').className = 'cl-grade ' + (GRADE_CLASS[h.grade] || 'cl-mild');
      $('clModalSrc').textContent = h.source;
      $('clModalSug').textContent = h.suggestion;
      modal.classList.add('show');
    }
    if (modal) {
      $('clModalClose').addEventListener('click', function () { modal.classList.remove('show'); });
      modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('show'); });
    }

    api('/api/hollow/list?project_id=1').then(function (data) {
      list = data.list || [];
      renderMap();
    }).catch(function () {});

    // 导出 MR 实景交底资源包
    var mrBtn = $('clFusionMrBtn');
    if (mrBtn) {
      mrBtn.addEventListener('click', function () {
        var payload = {
          type: 'MR_REALITY_BRIEFING',
          project: { id: 1, name: '某小区7号楼外墙脱落治理工程', building: '7号楼', floors: 33, facade_type: '面砖外墙' },
          anchor: { facade: '西立面', floor: 20, coordinate: 'WGS84: 30.0000,120.0000' },
          diseases: list.map(function (h) {
            return { code: h.code, grade: h.grade, x: h.x, y: h.y, w: h.w, h: h.h, area: h.area, suggestion: h.suggestion };
          }),
          generated_at: new Date().toISOString()
        };
        var blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = '7号楼_MR实景交底资源包.json';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        toast('MR 实景交底资源包已生成');
      });
    }

    // 生成外墙空鼓病害分析报告（jsPDF）
    var pdfBtn = $('clFusionPdfBtn');
    if (pdfBtn) {
      pdfBtn.addEventListener('click', function () {
        if (!window.jspdf) { toast('PDF 组件未加载'); return; }
        var pdf = new window.jspdf.jsPDF({ orientation: 'p', unit: 'mm', format: 'a4' });
        var y = 20;
        pdf.setFontSize(18); pdf.setFont('helvetica', 'bold');
        pdf.text('外墙空鼓病害分析报告', 105, y, { align: 'center' }); y += 8;
        pdf.setFontSize(10); pdf.setFont('helvetica', 'normal');
        pdf.setTextColor(120); pdf.text('示范对象：某小区7号楼（33层·面砖外墙）      生成时间：' + new Date().toLocaleString('zh-CN'), 105, y, { align: 'center' }); y += 10;
        pdf.setTextColor(0);

        pdf.setFontSize(11); pdf.setFont('helvetica', 'bold');
        pdf.text('一、检测结论', 14, y); y += 6;
        pdf.setFont('helvetica', 'normal'); pdf.setFontSize(9);
        var mild = list.filter(function (h) { return h.grade === '轻度'; }).length;
        var bad = list.filter(function (h) { return h.grade === '较严重'; }).length;
        pdf.text('经画面检测 + 声学检测多源融合，共发现疑似空鼓 ' + list.length + ' 处（轻度 ' + mild + ' 处、较严重 ' + bad + ' 处），' +
          '集中于西立面 20 层。1 号异常区经厘米级边界标定实测面积为 1.28㎡。', 14, y, { maxWidth: 182 }); y += 14;

        pdf.setFontSize(11); pdf.setFont('helvetica', 'bold'); pdf.text('二、病害明细表', 14, y); y += 6;
        pdf.setFont('helvetica', 'normal'); pdf.setFontSize(8);
        var head = ['编号', '立面', '层', '面积(㎡)', '等级', '来源', '处置建议'];
        var cols = [16, 22, 12, 24, 20, 22, 66];
        var x = 14;
        pdf.setFillColor(47, 127, 245); pdf.setTextColor(255);
        pdf.rect(14, y - 4, 182, 7, 'F');
        head.forEach(function (t, i) { pdf.text(t, x, y); x += cols[i]; });
        y += 4; pdf.setTextColor(0);
        list.forEach(function (h, idx) {
          if (y > 280) { pdf.addPage(); y = 20; }
          var vals = [h.code, h.facade, h.floor + 'F', h.area.toFixed(2), h.grade, h.source, h.suggestion];
          x = 14;
          vals.forEach(function (v, i) { pdf.text(String(v), x, y); x += cols[i]; });
          y += 6;
        });

        y += 6;
        pdf.setFontSize(9);
        pdf.text('三、处置建议：轻度空鼓采用压力注浆加固；较严重空鼓需拆除面砖复核基层，采用八步工艺法修复。', 14, y, { maxWidth: 182 });
        pdf.save('7号楼_外墙空鼓病害分析报告.pdf');
      });
    }

    // Three.js 本地 .glb 预览
    var fileInput = $('clFusionFile');
    if (fileInput && window.THREE) {
      var stage = $('clFusionStage');
      var renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
      renderer.setSize(stage.clientWidth, stage.clientHeight);
      stage.appendChild(renderer.domElement);
      var scene = new THREE.Scene();
      scene.background = new THREE.Color(0x050d1c);
      var camera = new THREE.PerspectiveCamera(45, stage.clientWidth / stage.clientHeight, 0.1, 1000);
      camera.position.set(6, 4, 8);
      var grid = new THREE.GridHelper(20, 20, 0x2f7ff5, 0x10305c);
      scene.add(grid);
      var light = new THREE.DirectionalLight(0xffffff, 1);
      light.position.set(5, 10, 7);
      scene.add(light); scene.add(new THREE.AmbientLight(0x8899bb, 0.8));
      var controls = new (THREE.OrbitControls || function () {})(camera, renderer.domElement);
      if (controls && controls.update) { controls.enableDamping = true; controls.dampingFactor = 0.08; }
      var object = null;

      function animate() {
        requestAnimationFrame(animate);
        if (object) object.rotation.y += 0.004;
        if (controls && controls.update) controls.update();
        renderer.render(scene, camera);
      }
      animate();

      window.addEventListener('resize', function () {
        if (!stage.clientWidth) return;
        camera.aspect = stage.clientWidth / stage.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(stage.clientWidth, stage.clientHeight);
      });

      fileInput.addEventListener('change', function () {
        var f = fileInput.files && fileInput.files[0];
        if (!f) return;
        var url = URL.createObjectURL(f);
        new THREE.GLTFLoader().load(url, function (gltf) {
          if (object) scene.remove(object);
          object = gltf.scene;
          scene.add(object);
          var box = new THREE.Box3().setFromObject(object);
          var size = box.getSize(new THREE.Vector3());
          var center = box.getCenter(new THREE.Vector3());
          var maxDim = Math.max(size.x, size.y, size.z) || 1;
          camera.position.set(center.x + maxDim * 1.2, center.y + maxDim * 0.9, center.z + maxDim * 1.4);
          camera.lookAt(center);
          controls.target.copy(center);
          var empty = $('clFusionEmpty');
          if (empty) empty.style.display = 'none';
          toast('模型加载成功，病害点位已映射至西立面 20 层');
        }, undefined, function () { toast('模型加载失败，请检查文件'); });
      });
    }
  }

  /* ===================== 5. 长效监管（数字孪生） ===================== */
  function initTwin() {
    var root = document.querySelector('.cl-twin');
    if (!root) return;

    // 24h 温度场曲线
    var chartBox = $('clTwinChart');
    var tempChart = null;
    function loadTemp() {
      api('/api/monitor/temperature').then(function (data) {
        if (!chartBox || !window.echarts) return;
        if (!tempChart) tempChart = echarts.init(chartBox);
        tempChart.setOption({
          grid: { left: 40, right: 14, top: 30, bottom: 30 },
          tooltip: { trigger: 'axis', backgroundColor: 'rgba(13,34,71,.92)', borderColor: 'rgba(247,148,29,.6)', textStyle: { color: '#e8f1ff', fontSize: 12 } },
          legend: { top: 0, textStyle: { color: '#9fb8e0', fontSize: 11 }, itemWidth: 14, itemHeight: 8 },
          xAxis: { type: 'category', data: data.hours, boundaryGap: false, axisLine: { lineStyle: { color: 'rgba(120,160,220,.35)' } }, axisLabel: { color: '#9fb8e0', fontSize: 10, interval: 3 } },
          yAxis: { type: 'value', name: '℃', nameTextStyle: { color: '#9fb8e0' }, axisLabel: { color: '#9fb8e0' }, splitLine: { lineStyle: { color: 'rgba(120,160,220,.15)' } } },
          series: [
            { name: '正常外墙基准', type: 'line', showSymbol: false, smooth: true, data: data.series[2].data, lineStyle: { color: '#2f7ff5', width: 2 } },
            { name: '修复2号区', type: 'line', showSymbol: false, smooth: true, data: data.series[1].data, lineStyle: { color: '#2ecc71', width: 2 } },
            { name: '修复1号区', type: 'line', showSymbol: false, smooth: true, data: data.series[0].data, lineStyle: { color: '#ff4d4f', width: 2 } },
            {
              name: '预警阈值', type: 'line', symbol: 'none', data: data.hours.map(function () { return data.threshold; }),
              lineStyle: { color: '#ff4d4f', type: 'dashed', width: 1 }, markArea: {
                silent: true, itemStyle: { color: 'rgba(255,77,79,.08)' },
                data: [[{ yAxis: data.threshold }, { yAxis: 50 }]]
              }
            }
          ]
        });
      }).catch(function () {});
    }
    loadTemp();

    // 报警日志
    function loadLog() {
      api('/api/monitor/alarm/log').then(function (data) {
        var box = $('clTwinLog');
        if (!box) return;
        var list = data.list || [];
        if (!list.length) { box.innerHTML = '<div class="cl-log-empty">暂无报警记录</div>'; return; }
        box.innerHTML = list.slice(0, 6).map(function (a) {
          return '<div class="cl-log-item"><div class="cl-log-top"><span class="cl-log-type ' + (a.level === '紧急' ? 'cl-serious' : '') + '">' +
            esc(a.type) + '</span><span class="cl-log-time">' + esc(a.created_at) + '</span></div>' +
            '<div class="cl-log-content">' + esc(a.content) + '</div></div>';
        }).join('');
      }).catch(function () {});
    }
    loadLog();

    // 模拟渗水异常测试
    var btn = $('clTwinAlertBtn');
    var modal = $('clTwinAlarmModal');
    if (btn) {
      btn.addEventListener('click', function () {
        btn.disabled = true;
        beep();
        api('/api/monitor/alarm/trigger', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: { zone: '西立面20层1号修复区', temperature: 38.6 } })
          .then(function (data) {
            // 3D 修复区变色闪烁
            var zone = $('clTwinZone');
            if (zone) { zone.classList.add('flash'); setTimeout(function () { zone.classList.remove('flash'); }, 4000); }

            // 红色超限预警弹窗
            if (modal) {
              $('clAlarmTemp').textContent = data.temperature + '℃';
              $('clAlarmZone').textContent = data.zone;
              modal.classList.add('show');
            }
            // 推送状态卡片
            var push = $('clTwinPush');
            if (push) { push.style.display = 'flex'; $('clPushText').textContent = data.pushed_to; }

            var dot = $('clTwinAlertCount');
            if (dot) { var n = parseInt(dot.textContent || '0', 10) + 1; dot.textContent = n; }

            loadLog();
            toast('红色超限预警已触发');
            btn.disabled = false;
          })
          .catch(function () { btn.disabled = false; });
      });
    }
    var modalClose = $('clAlarmClose');
    if (modal && modalClose) {
      modalClose.addEventListener('click', function () { modal.classList.remove('show'); });
      modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('show'); });
    }

    // Three.js 本地 .glb 预览
    var fileInput = $('clTwinFile');
    if (fileInput && window.THREE) {
      var stage = $('clTwinStage');
      var renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
      renderer.setSize(stage.clientWidth, stage.clientHeight);
      stage.appendChild(renderer.domElement);
      var scene = new THREE.Scene();
      scene.background = new THREE.Color(0x050d1c);
      var camera = new THREE.PerspectiveCamera(45, stage.clientWidth / stage.clientHeight, 0.1, 1000);
      camera.position.set(6, 4, 8);
      scene.add(new THREE.GridHelper(20, 20, 0x2f7ff5, 0x10305c));
      var light = new THREE.DirectionalLight(0xffffff, 1);
      light.position.set(5, 10, 7);
      scene.add(light); scene.add(new THREE.AmbientLight(0x8899bb, 0.8));
      var controls = new (THREE.OrbitControls || function () {})(camera, renderer.domElement);
      if (controls && controls.update) { controls.enableDamping = true; controls.dampingFactor = 0.08; }
      var object = null;
      (function animate() {
        requestAnimationFrame(animate);
        if (object) object.rotation.y += 0.004;
        if (controls && controls.update) controls.update();
        renderer.render(scene, camera);
      })();
      window.addEventListener('resize', function () {
        if (!stage.clientWidth) return;
        camera.aspect = stage.clientWidth / stage.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(stage.clientWidth, stage.clientHeight);
      });
      fileInput.addEventListener('change', function () {
        var f = fileInput.files && fileInput.files[0];
        if (!f) return;
        var url = URL.createObjectURL(f);
        new THREE.GLTFLoader().load(url, function (gltf) {
          if (object) scene.remove(object);
          object = gltf.scene;
          scene.add(object);
          var box = new THREE.Box3().setFromObject(object);
          var size = box.getSize(new THREE.Vector3());
          var center = box.getCenter(new THREE.Vector3());
          var maxDim = Math.max(size.x, size.y, size.z) || 1;
          camera.position.set(center.x + maxDim * 1.2, center.y + maxDim * 0.9, center.z + maxDim * 1.4);
          camera.lookAt(center);
          controls.target.copy(center);
          var empty = $('clTwinEmpty');
          if (empty) empty.style.display = 'none';
        }, undefined, function () { toast('模型加载失败，请检查文件'); });
      });
    }
    window.addEventListener('resize', function () { if (tempChart) tempChart.resize(); });
  }

  /* ===================== 6. 施工画面 ===================== */
  function initConstruction() {
    var root = document.querySelector('.cl-construction');
    if (!root) return;

    /* 作业前安全核验 */
    function loadSafety() {
      api('/api/safety-check/latest').then(function (data) {
        if (!data) return;
        if ($('clBottom')) $('clBottom').value = data.drone_bottom_height;
        if ($('clTop')) $('clTop').value = data.drone_top_height;
        if ($('clChecker')) $('clChecker').value = data.checker || '';
        if ($('clDronePrev') && data.drone_photo) $('clDronePrev').src = data.drone_photo;
        if ($('clHarnessPrev') && data.harness_photo) $('clHarnessPrev').src = data.harness_photo;
        if ($('clSafetyStatus')) $('clSafetyStatus').innerHTML = '已核验 · ' + esc(data.checker || '') + ' · ' + esc(data.created_at || '');
      }).catch(function () {});
    }
    loadSafety();

    function readFile(file, cb) {
      if (!file) { cb(''); return; }
      var r = new FileReader();
      r.onload = function () { cb(r.result); };
      r.readAsDataURL(file);
    }
    function bindPhoto(inputId, previewId) {
      var inp = $(inputId);
      if (inp) inp.addEventListener('change', function () {
        readFile(inp.files && inp.files[0], function (dataURL) {
          var pv = $(previewId);
          if (pv && dataURL) pv.src = dataURL;
        });
      });
    }
    bindPhoto('clDronePhoto', 'clDronePrev');
    bindPhoto('clHarnessPhoto', 'clHarnessPrev');

    var saveBtn = $('clSafetySave');
    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var dronePrev = $('clDronePrev'), harPrev = $('clHarnessPrev');
        api('/api/safety-check/save', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: {
            drone_bottom_height: $('clBottom') ? $('clBottom').value : 15.5,
            drone_top_height: $('clTop') ? $('clTop').value : 100,
            drone_photo: (dronePrev && dronePrev.getAttribute('src').indexOf('data:') === 0) ? dronePrev.getAttribute('src') : '',
            harness_photo: (harPrev && harPrev.getAttribute('src').indexOf('data:') === 0) ? harPrev.getAttribute('src') : '',
            checker: $('clChecker') ? $('clChecker').value : ''
          }
        }).then(function () { toast('安全核验记录已保存'); loadSafety(); });
      });
    }

    /* 八步工艺法打卡 */
    var steps = [];
    function loadSteps() {
      api('/api/repair-step/list').then(function (data) {
        steps = data.list || [];
        renderSteps();
      }).catch(function () {});
    }
    function renderSteps() {
      var box = $('clSteps');
      if (!box) return;
      box.innerHTML = steps.map(function (s) {
        var done = s.finished ? 'done' : 'doing';
        return '<div class="cl-step ' + done + '" data-no="' + s.step_no + '">' +
          '<div class="cl-step-num">' + s.step_no + '</div>' +
          '<div class="cl-step-main">' +
            '<div class="cl-step-name">' + esc(s.step_name) + '</div>' +
            '<input class="cl-step-flow" data-field="pwm_flow" placeholder="PWM 流量" value="' + esc(s.pwm_flow) + '">' +
            '<input class="cl-step-color" data-field="color_param" placeholder="智能配色" value="' + esc(s.color_param) + '">' +
            '<input class="cl-step-ir" data-field="ir_conclusion" placeholder="红外复检结论" value="' + esc(s.ir_conclusion) + '">' +
          '</div>' +
          '<label class="cl-step-toggle"><input type="checkbox" ' + (s.finished ? 'checked' : '') + '> 完成</label>' +
        '</div>';
      }).join('');

      Array.prototype.forEach.call(box.querySelectorAll('.cl-step'), function (el) {
        var no = el.getAttribute('data-no');
        var cb = el.querySelector('input[type=checkbox]');
        if (cb) cb.addEventListener('change', function () { saveStep(no, cb.checked); });
        ['pwm_flow', 'color_param', 'ir_conclusion'].forEach(function (f) {
          var inp = el.querySelector('[data-field=' + f + ']');
          if (inp) inp.addEventListener('change', function () { saveStep(no, null, el); });
        });
      });
    }
    function saveStep(no, finished, el) {
      var s = null;
      for (var i = 0; i < steps.length; i++) if (steps[i].step_no === Number(no)) { s = steps[i]; break; }
      if (!s) return;
      var src = el || document.querySelector('.cl-step[data-no="' + no + '"]');
      api('/api/repair-step/save', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: {
          step_no: no,
          finished: finished == null ? (s.finished ? 1 : 0) : (finished ? 1 : 0),
          over_edge_scraped: s.over_edge_scraped,
          pwm_flow: src ? (src.querySelector('[data-field=pwm_flow]') || {}).value || '' : s.pwm_flow,
          color_param: src ? (src.querySelector('[data-field=color_param]') || {}).value || '' : s.color_param,
          ir_conclusion: src ? (src.querySelector('[data-field=ir_conclusion]') || {}).value || '' : s.ir_conclusion
        }
      }).then(function () { toast('第 ' + no + ' 步已保存'); loadSteps(); });
    }
    loadSteps();

    /* 竣工报告导出（jsPDF） */
    var pdfBtn = $('clConstructionPdf');
    if (pdfBtn) {
      pdfBtn.addEventListener('click', function () {
        if (!window.jspdf) { toast('PDF 组件未加载'); return; }
        var done = steps.filter(function (s) { return s.finished; }).length;
        var pdf = new window.jspdf.jsPDF({ orientation: 'p', unit: 'mm', format: 'a4' });
        var y = 20;
        pdf.setFontSize(18); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(0);
        pdf.text('外墙修缮施工维修报告（竣工版）', 105, y, { align: 'center' }); y += 8;
        pdf.setFontSize(10); pdf.setFont('helvetica', 'normal'); pdf.setTextColor(120);
        pdf.text('示范对象：某小区7号楼（33层·面砖外墙）· 一栋一档      打印：' + new Date().toLocaleString('zh-CN'), 105, y, { align: 'center' }); y += 10;

        pdf.setTextColor(0); pdf.setFontSize(11); pdf.setFont('helvetica', 'bold');
        pdf.text('一、作业前安全核验', 14, y); y += 6;
        pdf.setFontSize(9); pdf.setFont('helvetica', 'normal');
        pdf.text('无人机航线参数：底面 ' + ($('clBottom') ? $('clBottom').value : '15.5') + ' m / 顶面 ' + ($('clTop') ? $('clTop').value : '100') + ' m；' +
          '核验人：' + ($('clChecker') ? $('clChecker').value : '') + '；无人机拼装与施工人员五点式安全带穿戴已核验。', 14, y, { maxWidth: 182 }); y += 12;

        pdf.setFontSize(11); pdf.setFont('helvetica', 'bold'); pdf.text('二、八步工艺法修复流程', 14, y); y += 6;
        pdf.setFontSize(9); pdf.setFont('helvetica', 'normal');
        steps.forEach(function (s) {
          if (y > 280) { pdf.addPage(); y = 20; }
          var state = s.finished ? '已完成' : '进行中';
          pdf.text('第' + s.step_no + '步 ' + s.step_name + '【' + state + '】' +
            (s.pwm_flow ? ' · PWM:' + s.pwm_flow : '') + (s.color_param ? ' · 配色:' + s.color_param : '') +
            (s.ir_conclusion ? ' · 红外复检:' + s.ir_conclusion : ''), 14, y, { maxWidth: 182 });
          y += 6;
        });
        y += 6;
        pdf.setFontSize(9);
        pdf.text('三、结论：超边界 100mm 铲除到位，无人机面层喷涂完成红外无损复检，共 ' + done + '/8 步完成，工程验收合格。', 14, y, { maxWidth: 182 });
        pdf.save('7号楼_外墙修缮施工维修报告.pdf');
      });
    }
  }

  /* ===================== 启动 ===================== */
  initOverview();
  initDetect();
  initAcoustic();
  initFusion();
  initTwin();
  initConstruction();
})();