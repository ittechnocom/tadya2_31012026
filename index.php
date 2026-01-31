<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบควบคุมรถตัดหญ้าอัจฉริยะ</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2dd4bf;
            --primary-dark: #0d9488;
            --secondary-color: #818cf8;
            --secondary-dark: #4f46e5;
            --accent-color: #fb923c;
            --accent-dark: #ea580c;
            --bg-color: #f8fafc;
            --panel-bg: #ffffff;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border-color: #e2e8f0;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            font-family: 'Prompt', sans-serif;
            background: linear-gradient(180deg, #f8fafc 0%, #eef2f5 100%);
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .container { width: 100%; max-width: 1200px; margin: 0 auto; padding: 15px; display: flex; flex-direction: column; min-height: 100vh; }

        .header { background-color: var(--panel-bg); border-radius: 24px; padding: 15px 25px; margin-bottom: 20px; box-shadow: var(--shadow); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border: 1px solid var(--border-color); }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo h1 { font-size: 1.5rem; font-weight: 600; color: var(--text-dark); }
        .logo .fa-leaf { color: var(--primary-color); filter: drop-shadow(0 0 5px rgba(45, 212, 191, 0.5)); }
        .status-bar { display: flex; gap: 20px; flex-wrap: wrap; }
        .status-item { display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 0.9rem; }
        .status-indicator { width: 10px; height: 10px; border-radius: 50%; animation: pulse 2s infinite ease-in-out; }
        .status-indicator.online { background: var(--primary-dark); box-shadow: 0 0 8px var(--primary-color); }
        .status-indicator.offline { background: #ef4444; }
        @keyframes pulse { 0%,100%{transform:scale(1);opacity:1} 50%{transform:scale(0.9);opacity:0.7} }

        .main-content { display: grid; grid-template-columns: 1fr; gap: 20px; flex-grow: 1; }
        .panel { background-color: var(--panel-bg); border-radius: 24px; padding: 25px; box-shadow: var(--shadow); border: 1px solid var(--border-color); transition: box-shadow 0.3s ease; }
        .panel:hover { box-shadow: var(--shadow-lg); }
        .panel-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .panel-section { margin-bottom: 25px; }
        .panel-section:last-child { margin-bottom: 0; }
        .section-title { font-size: 1rem; font-weight: 600; margin-bottom: 15px; color: var(--text-dark); padding-left: 10px; border-left: 3px solid var(--primary-color); }

        /* Sensor thresholds UI */
        .sensor-settings { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .sensor-setting { background: #f8fafc; border: 1px solid var(--border-color); border-radius: 12px; padding: 12px; }
        .sensor-setting label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text-dark); }
        .range-container { display: flex; align-items: center; gap: 15px; }
        .threshold-slider { flex-grow: 1; -webkit-appearance: none; height: 6px; border-radius: 3px; background: #e2e8f0; outline: none; }
        .threshold-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 18px; height: 18px; border-radius: 50%; background: var(--primary-color); cursor: pointer; transition: all 0.2s; }
        .threshold-slider::-moz-range-thumb { width: 18px; height: 18px; border-radius: 50%; background: var(--primary-color); cursor: pointer; border: none; transition: all 0.2s; }
        .threshold-input { width: 110px; padding: 8px 10px; font-size: 1.05rem; border: 1px solid var(--border-color); border-radius: 10px; text-align: center; }
        .threshold-input:focus { outline: 2px solid var(--primary-color); border-color: var(--primary-dark); }
        .range-value { min-width: 32px; text-align: center; font-weight: 700; color: var(--primary-dark); }
        .btn-save { background-color: var(--primary-color); color: white; border: none; padding: 10px 16px; border-radius: 10px; font-weight: 600; cursor: pointer; transition: background-color 0.2s; }
        .btn-save:hover { background-color: var(--primary-dark); }
        .status-message { margin-top: 10px; font-size: 0.9rem; display: none; }
        .status-message.show { display: block; }
        .status-message.success { color: #166534; }
        .status-message.error { color: #991b1b; }

        /* Distance list */
        .distance-list { list-style: none; }
        .distance-list li { display: flex; justify-content: space-between; align-items: center; padding: 14px 5px; border-bottom: 1px solid var(--border-color); transition: background-color 0.2s ease; }
        .distance-list li:hover { background-color: var(--bg-color); }
        .distance-list li:last-child { border-bottom: none; }
        .distance-list .label { color: var(--text-light); font-weight: 500; display: flex; align-items: center; gap: 10px; }
        .distance-value { font-weight: 700; color: var(--secondary-dark); font-size: 1rem; background-color: #eef2ff; padding: 4px 10px; border-radius: 8px; }

        /* Blade height control */
        .blade-height-control { background-color: #fff7ed; border-radius: 16px; padding: 20px; }
        .height-display { text-align: center; margin-bottom: 12px; }
        .height-value { font-size: 2.4rem; font-weight: 800; color: #c2410c; text-shadow: 1px 1px 2px rgba(251,146,60,0.2); }
        .height-controls { display: flex; justify-content: center; gap: 14px; align-items: center; }
        .height-btn { border: none; border-radius: 50%; width: 50px; height: 50px; color: white; font-size: 1.2rem; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; align-items: center; justify-content: center; }
        #blade-down { background: linear-gradient(145deg, var(--accent-color), var(--accent-dark)); }
        #blade-up { background: linear-gradient(145deg, var(--primary-color), var(--primary-dark)); }
        .height-btn:hover { transform: translateY(-3px) scale(1.05); }
        .height-btn:active { transform: translateY(0px) scale(1); box-shadow: inset 0 2px 4px rgba(0,0,0,0.2); }

        /* Controls */
        .mode-selector { display: flex; gap: 10px; margin-bottom: 20px; }
        .mode-btn { flex: 1; padding: 12px; border: 2px solid var(--border-color); border-radius: 12px; background: white; cursor: pointer; transition: all 0.2s ease; font-weight: 600; font-size: 0.9rem; }
        .mode-btn:hover { border-color: var(--primary-color); color: var(--primary-dark); transform: translateY(-2px); }
        .mode-btn.active { background-color: var(--primary-color); border-color: var(--primary-dark); color: white; box-shadow: 0 2px 5px rgba(45, 212, 191, 0.3); }
        .control-group-wrapper { display: flex; flex-direction: column; gap: 20px; }
        .control-arrow-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; justify-items: center; margin-bottom: 20px; }
        .control-btn { padding: 12px; border: none; border-radius: 12px; background: linear-gradient(145deg, var(--secondary-color), var(--secondary-dark)); color: white; font-weight: 700; font-size: 0.95rem; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; gap: 8px; width: 100%; justify-content: center; position: relative; }
        .control-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(129, 140, 248, 0.3); }
        .control-btn:active { transform: translateY(0); box-shadow: inset 0 2px 4px rgba(0,0,0,0.2); }
        .control-btn.blocked { background: linear-gradient(145deg, #9ca3af, #6b7280); cursor: not-allowed; opacity: 0.6; }
        .control-btn.blocked:hover { transform: none; box-shadow: none; }
        .power-btn { background: linear-gradient(145deg, #ef4444, #b91c1c); padding: 15px; font-size: 1rem; }
        .power-btn.active { background: linear-gradient(145deg, var(--primary-color), var(--primary-dark)); }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-leaf fa-2x"></i>
                <h1>รถตัดหญ้าอัจฉริยะ</h1>
            </div>
            
            <div class="status-bar">
                <div class="status-item">
                    <span id="status-indicator" class="status-indicator offline"></span>
                    <span id="status-text">ออฟไลน์</span>
                </div>
            </div>
        </div>
            
        <div class="main-content">
            <div class="panel">
                <h2 class="panel-title"><i class="fas fa-sliders-h"></i> ตั้งค่าระยะตรวจจับ</h2>
                <div class="sensor-settings">
                    <div class="sensor-setting">
                        <label>ระยะตรวจจับด้านหน้า (ซม.) <small style="color: #64748b">ช่วง 10–20</small></label>
                        <div class="range-container">
                            <input type="number" id="frontThreshold" min="10" max="20" step="1" value="15" class="threshold-input">
                            <span id="frontThresholdValue" class="range-value">15</span>
                        </div>
                    </div>
                    <div class="sensor-setting">
                        <label>ระยะตรวจจับด้านหลัง (ซม.) <small style="color: #64748b">ช่วง 10–20</small></label>
                        <div class="range-container">
                            <input type="number" id="backThreshold" min="10" max="20" step="1" value="15" class="threshold-input">
                            <span id="backThresholdValue" class="range-value">15</span>
                        </div>
                    </div>
                    <div class="sensor-setting">
                        <label>ระยะตรวจจับด้านซ้าย (ซม.) <small style="color: #64748b">ช่วง 30–40</small></label>
                        <div class="range-container">
                            <input type="number" id="leftThreshold" min="30" max="40" step="1" value="35" class="threshold-input">
                            <span id="leftThresholdValue" class="range-value">35</span>
                        </div>
                    </div>
                    <div class="sensor-setting">
                        <label>ระยะตรวจจับด้านขวา (ซม.) <small style="color: #64748b">ช่วง 30–40</small></label>
                        <div class="range-container">
                            <input type="number" id="rightThreshold" min="30" max="40" step="1" value="35" class="threshold-input">
                            <span id="rightThresholdValue" class="range-value">35</span>
                        </div>
                    </div>
                </div>
                <div style="margin-top: 12px; display:flex; gap:8px; align-items:center;">
                    <button id="saveThresholds" class="btn-save"><i class="fas fa-save"></i> บันทึกการตั้งค่า</button>
                    <span id="settingsStatus" class="status-message"></span>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title"><i class="fas fa-tachometer-alt"></i> ข้อมูลเซ็นเซอร์</h2>
                <div class="panel-section">
                    <h3 class="section-title">ระยะห่างจากสิ่งกีดขวาง</h3>
                    <ul class="distance-list">
                        <li>
                            <span class="label"><i class="fas fa-arrow-up"></i> ด้านหน้า</span>
                            <span class="distance-value" id="distance-front">0 ซม.</span>
                        </li>
                        <li>
                            <span class="label"><i class="fas fa-arrow-down"></i> ด้านหลัง</span>
                            <span class="distance-value" id="distance-back">0 ซม.</span>
                        </li>
                        <li>
                            <span class="label"><i class="fas fa-arrow-left"></i> ด้านซ้าย</span>
                            <span class="distance-value" id="distance-left">0 ซม.</span>
                        </li>
                        <li>
                            <span class="label"><i class="fas fa-arrow-right"></i> ด้านขวา</span>
                            <span class="distance-value" id="distance-right">0 ซม.</span>
                        </li>
                    </ul>
                    <div style="margin-top:8px;color:#334155;">
                        <strong>สถานะการตรวจจับ:</strong> <span id="obstacle-status">ปกติ</span>
                    </div>
                </div>

                <div class="panel-section">
                    <h3 class="section-title">โหมดการทำงาน</h3>
                    <div class="mode-selector">
                        <button class="mode-btn active" id="mode-manual">ควบคุมด้วยตัวเอง</button>
                        <button class="mode-btn" id="mode-auto">อัตโนมัติ</button>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title"><i class="fas fa-gamepad"></i> แผงควบคุมหลัก</h2>
                <div class="panel-section">
                    <h3 class="section-title">การควบคุมรถและใบตัด</h3>
                    <div class="control-group-wrapper">
                        <div class="blade-height-control">
                            <div class="height-display">
                                <div class="height-value" id="blade-height">0</div>
                                <div style="color: #9a3412; font-weight: 500;">เซนติเมตร</div>
                            </div>
                            <div class="height-controls">
                                <button class="height-btn" id="blade-down"><i class="fas fa-arrow-down"></i></button>
                                <span style="color: #9a3412; font-weight: 700;">ปรับระดับใบตัด (ครั้งละ 2 ซม.)</span>
                                <button class="height-btn" id="blade-up"><i class="fas fa-arrow-up"></i></button>
                            </div>
                            <div style="text-align:center; color:#9a3412; font-size: 0.9rem; margin-top:6px;">ช่วงการใช้งาน: 0–10 ซม. (ยกขึ้นสุด = 0 ซม., กดลงครั้งละ 2 ซม.)</div>
                        </div>

                        <div class="control-arrow-grid">
                            <div></div>
                            <button class="control-btn" id="btn-up"><i class="fas fa-arrow-up"></i><span>เดินหน้า</span></button>
                            <div></div>
                            <button class="control-btn" id="btn-left"><i class="fas fa-arrow-left"></i><span>เลี้ยวซ้าย</span></button>
                            <button class="control-btn" id="btn-stop"><i class="fas fa-hand-paper"></i><span>หยุด</span></button>
                            <button class="control-btn" id="btn-right"><i class="fas fa-arrow-right"></i><span>เลี้ยวขวา</span></button>
                            <div></div>
                            <button class="control-btn" id="btn-down"><i class="fas fa-arrow-down"></i><span>ถอยหลัง</span></button>
                            <div></div>
                        </div>
                        <button class="control-btn power-btn" id="btn-power">
                            <i class="fas fa-power-off"></i><span>เปิดการทำงาน</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="notification" id="notification" style="position:fixed;bottom:20px;right:20px;background:#fff;border:1px solid var(--border-color);border-radius:12px;padding:14px;display:flex;gap:8px;align-items:center;box-shadow:var(--shadow);opacity:0;transform:translateY(20px);transition:all .3s ease;z-index:1000;">
            <i class="fas fa-info-circle" style="color:var(--primary-color)"></i>
            <span id="notification-text"></span>
        </div>

        <script>
            // --- State ---
            const STEP_CM = 2;
            const MIN_BLADE_CM = 0;
            const MAX_BLADE_CM = 10;
            const COLLISION_THRESHOLD = 10; // ระยะขั้นต่ำที่ถือว่าอันตราย (เซนติเมตร)
            
            let currentBladeHeight = MIN_BLADE_CM;
            let commandIntervals = {};
            let isAutoMode = false;
            let isPowerOn = false;
            let latestDistances = { front: 999, back: 999, left: 999, right: 999 };

            // --- Elements ---
            const bladeHeightEl = document.getElementById('blade-height');
            const notificationEl = document.getElementById('notification');
            const notificationTextEl = document.getElementById('notification-text');
            const powerBtn = document.getElementById('btn-power');
            const statusTextEl = document.getElementById('status-text');
            const statusIndicatorEl = document.getElementById('status-indicator');
            const powerBtnSpan = powerBtn.querySelector('span');

            // Control buttons
            const btnUp = document.getElementById('btn-up');
            const btnDown = document.getElementById('btn-down');
            const btnLeft = document.getElementById('btn-left');
            const btnRight = document.getElementById('btn-right');

            // Sensor threshold elements
            const frontThresholdSlider = document.getElementById('frontThreshold');
            const backThresholdSlider = document.getElementById('backThreshold');
            const leftThresholdSlider = document.getElementById('leftThreshold');
            const rightThresholdSlider = document.getElementById('rightThreshold');
            const frontThresholdValue = document.getElementById('frontThresholdValue');
            const backThresholdValue = document.getElementById('backThresholdValue');
            const leftThresholdValue = document.getElementById('leftThresholdValue');
            const rightThresholdValue = document.getElementById('rightThresholdValue');
            const saveThresholdsBtn = document.getElementById('saveThresholds');
            const settingsStatus = document.getElementById('settingsStatus');
            let sensorThresholds = { front: 15, back: 15, left: 35, right: 35 };
            
            function clampInRange(el){
                const min = parseInt(el.min), max = parseInt(el.max);
                let v = parseInt(el.value || min);
                if (isNaN(v)) v = min;
                v = Math.min(Math.max(v, min), max);
                el.value = v;
                const id = el.id;
                const valEl = document.getElementById(id + 'Value');
                if (valEl) valEl.textContent = v;
                const map = { frontThreshold: 'front', backThreshold: 'back', leftThreshold: 'left', rightThreshold: 'right' };
                if (map[id]) sensorThresholds[map[id]] = v;
            }

            function updateObstacleIndicators(data){
                try {
                    const df = parseInt(data.distance_front || 999);
                    const db = parseInt(data.distance_back  || 999);
                    const dl = parseInt(data.distance_left  || 999);
                    const dr = parseInt(data.distance_right || 999);
                    
                    // อัปเดตระยะห่างล่าสุด
                    latestDistances = { front: df, back: db, left: dl, right: dr };
                    
                    const st = sensorThresholds;
                    const frontDanger = df>0 && df<st.front;
                    const backDanger  = db>0 && db<st.back;
                    const leftCaution = dl>0 && dl<st.left;
                    const rightCaution= dr>0 && dr<st.right;
                    
                    // ตรวจสอบการชน (ระยะน้อยกว่า 10 ซม.)
                    const frontCollision = df>0 && df<COLLISION_THRESHOLD;
                    const backCollision  = db>0 && db<COLLISION_THRESHOLD;
                    const leftCollision  = dl>0 && dl<COLLISION_THRESHOLD;
                    const rightCollision = dr>0 && dr<COLLISION_THRESHOLD;
                    
                    // อัปเดต UI ของปุ่มควบคุม
                    updateButtonStates();
                    
                    function setBadge(id, collision, danger, caution){
                        const el=document.getElementById(id);
                        if(!el) return;
                        el.style.backgroundColor = collision? '#7f1d1d' : (danger? '#fee2e2' : (caution? '#fff7ed':'#eef2ff'));
                        el.style.color = collision? '#ffffff' : (danger? '#b91c1c' : (caution? '#9a3412':'#3730a3'));
                        if(collision) el.style.fontWeight = 'bold';
                        else el.style.fontWeight = 'normal';
                    }
                    setBadge('distance-front', frontCollision, frontDanger, false);
                    setBadge('distance-back',  backCollision, backDanger,  false);
                    setBadge('distance-left',  leftCollision, false,       leftCaution);
                    setBadge('distance-right', rightCollision, false,       rightCaution);
                    
                    const os = document.getElementById('obstacle-status');
                    if (os){
                        if (frontCollision || backCollision || leftCollision || rightCollision) {
                            let sides = [];
                            if(frontCollision) sides.push('หน้า');
                            if(backCollision) sides.push('หลัง');
                            if(leftCollision) sides.push('ซ้าย');
                            if(rightCollision) sides.push('ขวา');
                            os.textContent = '🚨 ฉุกเฉิน! ใกล้ชนด้าน' + sides.join(', ') + ' (< 10 ซม.) - ระบบล็อก';
                            os.style.color = '#7f1d1d';
                            os.style.fontWeight = 'bold';
                        } else if (frontDanger || backDanger) {
                            os.textContent = 'อันตราย: ระยะใกล้ด้าน' + (frontDanger? 'หน้า':'หลัง');
                            os.style.color = '#b91c1c';
                            os.style.fontWeight = 'normal';
                        } else if (leftCaution || rightCaution) {
                            os.textContent = 'ควรระวัง: ใกล้สิ่งกีดขวางด้าน' + (leftCaution? 'ซ้าย':'ขวา');
                            os.style.color = '#9a3412';
                            os.style.fontWeight = 'normal';
                        } else {
                            os.textContent = 'ปกติ';
                            os.style.color = '#334155';
                            os.style.fontWeight = 'normal';
                        }
                    }
                } catch(e){
                    console.error('Error updating obstacle indicators:', e);
                }
            }

            // อัปเดตสถานะปุ่มควบคุม
            function updateButtonStates() {
                btnUp.classList.toggle('blocked', latestDistances.front > 0 && latestDistances.front < COLLISION_THRESHOLD);
                btnDown.classList.toggle('blocked', latestDistances.back > 0 && latestDistances.back < COLLISION_THRESHOLD);
                btnLeft.classList.toggle('blocked', latestDistances.left > 0 && latestDistances.left < COLLISION_THRESHOLD);
                btnRight.classList.toggle('blocked', latestDistances.right > 0 && latestDistances.right < COLLISION_THRESHOLD);
            }

            // --- Helpers ---
            function showNotification(message) {
                notificationTextEl.textContent = message;
                notificationEl.style.opacity = '1';
                notificationEl.style.transform = 'translateY(0)';
                setTimeout(() => {
                    notificationEl.style.opacity = '0';
                    notificationEl.style.transform = 'translateY(20px)';
                }, 3000);
            }

            function sendControl(controlData, note) {
                // เพิ่มค่า blade ปัจจุบันไปกับทุก request เพื่อป้องกันการรีเซ็ต
                const payload = { ...controlData, control_blade: currentBladeHeight };
                
                return fetch('update_control.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'success') {
                        if (note) showNotification(note);
                        return true;
                    } else {
                        showNotification('เกิดข้อผิดพลาด: ' + (d.message || 'ไม่ทราบสาเหตุ'));
                        return false;
                    }
                })
                .catch(e => { 
                    console.error(e); 
                    showNotification('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้'); 
                    return false; 
                });
            }

            // --- ระบบป้องกันการชน ---
            function isMovementBlocked(command) {
                // ตรวจสอบว่าคำสั่งนั้นถูกบล็อกเพราะใกล้ชนหรือไม่
                if (command === 'up' && latestDistances.front > 0 && latestDistances.front < COLLISION_THRESHOLD) {
                    showNotification('⚠️ ไม่สามารถเดินหน้าได้ - ระยะด้านหน้าน้อยกว่า 10 ซม.');
                    return true;
                }
                if (command === 'down' && latestDistances.back > 0 && latestDistances.back < COLLISION_THRESHOLD) {
                    showNotification('⚠️ ไม่สามารถถอยหลังได้ - ระยะด้านหลังน้อยกว่า 10 ซม.');
                    return true;
                }
                if (command === 'left' && latestDistances.left > 0 && latestDistances.left < COLLISION_THRESHOLD) {
                    showNotification('⚠️ ไม่สามารถเลี้ยวซ้ายได้ - ระยะด้านซ้ายน้อยกว่า 10 ซม.');
                    return true;
                }
                if (command === 'right' && latestDistances.right > 0 && latestDistances.right < COLLISION_THRESHOLD) {
                    showNotification('⚠️ ไม่สามารถเลี้ยวขวาได้ - ระยะด้านขวาน้อยกว่า 10 ซม.');
                    return true;
                }
                return false;
            }

            // --- Movement commands with press/hold และระบบป้องกันการชน ---
            function startCommandInterval(command) {
                // ตรวจสอบการบล็อกก่อนเริ่มคำสั่ง
                if (isMovementBlocked(command)) {
                    return; // ยกเลิกการทำงานทันที
                }
                
                // Clear any existing intervals to prevent multiple commands
                Object.values(commandIntervals).forEach(clearInterval);
                commandIntervals = {};
                
                const commandText = { up: 'ไปข้างหน้า', down: 'ถอยหลัง', left: 'เลี้ยวซ้าย', right: 'เลี้ยวขวา', stop: 'หยุด' };
                let payload = { control_f:0, control_b:0, control_l:0, control_r:0, control_s:0 };
                if (command === 'up') payload.control_f = 1;
                if (command === 'down') payload.control_b = 1;
                if (command === 'left') payload.control_l = 1;
                if (command === 'right') payload.control_r = 1;
                if (command === 'stop') payload.control_s = 1;

                sendControl(payload, `คำสั่ง: ${commandText[command]}`);
                commandIntervals[command] = setInterval(() => {
                    // ตรวจสอบการบล็อกทุกครั้งที่ส่งคำสั่งซ้ำ
                    if (isMovementBlocked(command)) {
                        stopCommandInterval(command);
                        return;
                    }
                    sendControl(payload); // No notification for repeated commands
                }, 300);
            }
            
            function stopCommandInterval(command) {
                if (commandIntervals[command]) {
                    clearInterval(commandIntervals[command]);
                    delete commandIntervals[command];
                }
                // Send a stop command upon release for safety
                if (command !== 'stop') {
                    sendControl({ control_s: 1 });
                }
            }

            // --- Blade Height Control ---
            function adjustBladeHeight(direction) {
                let newBladeCm = currentBladeHeight;
                
                // สลับการทำงานของปุ่ม up/down
                // up = ยกใบมีดขึ้น = ค่าลดลง (เข้าใกล้ 0)
                // down = ลดใบมีดลง = ค่าเพิ่มขึ้น (ห่างจาก 0)
                if (direction === 'up' && currentBladeHeight > MIN_BLADE_CM) {
                    newBladeCm = Math.max(currentBladeHeight - STEP_CM, MIN_BLADE_CM);
                } else if (direction === 'down' && currentBladeHeight < MAX_BLADE_CM) {
                    newBladeCm = Math.min(currentBladeHeight + STEP_CM, MAX_BLADE_CM);
                }
                
                if (newBladeCm !== currentBladeHeight) {
                    currentBladeHeight = newBladeCm;
                    sendControl({ control_blade: currentBladeHeight }, `ปรับความสูงใบมีด: ${currentBladeHeight} ซม.`);
                    updateBladeDisplay();
                }
            }

            function updateBladeDisplay() {
                bladeHeightEl.textContent = currentBladeHeight;
            }

            // --- Sensor data polling ---
            function updateSensorValues() {
                fetch('json.php')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        document.getElementById('distance-front').textContent = `${data.distance_front} ซม.`;
                        document.getElementById('distance-back').textContent = `${data.distance_back} ซม.`;
                        document.getElementById('distance-left').textContent = `${data.distance_left} ซม.`;
                        document.getElementById('distance-right').textContent = `${data.distance_right} ซม.`;
                        
                        updateObstacleIndicators(data);
                        
                        if (typeof data.blade !== 'undefined') {
                            const parsed = parseInt(data.blade);
                            if (!isNaN(parsed)) {
                                // ปัดค่าที่ได้จาก server ให้เป็นเลขคู่เสมอ (0, 2, 4, 6, 8, 10)
                                let snapped = Math.round(parsed / STEP_CM) * STEP_CM;
                                const clamped = Math.min(Math.max(snapped, MIN_BLADE_CM), MAX_BLADE_CM);

                                // อัปเดตค่าในหน้าเว็บเฉพาะเมื่อมันต่างจากค่าปัจจุบัน
                                if (clamped !== currentBladeHeight) {
                                    currentBladeHeight = clamped;
                                    updateBladeDisplay();
                                }
                            }
                        }
                        
                        // อัปเดตสถานะปุ่ม Power
                        const serverPowerState = data.blade_power === 1;
                        if (serverPowerState !== isPowerOn) {
                           isPowerOn = serverPowerState;
                           powerBtn.classList.toggle('active', isPowerOn);
                           powerBtnSpan.textContent = isPowerOn ? 'ปิดการทำงาน' : 'เปิดการทำงาน';
                           
                           if (statusTextEl) statusTextEl.textContent = isPowerOn ? 'ออนไลน์' : 'ออฟไลน์';
                           if (statusIndicatorEl) {
                                statusIndicatorEl.classList.toggle('online', isPowerOn);
                                statusIndicatorEl.classList.toggle('offline', !isPowerOn);
                           }
                        }
                    }
                })
                .catch(err => console.error('fetch sensor error', err));
            }

            // --- Sensor thresholds load/save ---
            function bindThresholdSliders() {
                frontThresholdSlider.addEventListener('input', e => {clampInRange(e.target); frontThresholdValue.textContent = e.target.value});
                backThresholdSlider.addEventListener('input', e => {clampInRange(e.target); backThresholdValue.textContent = e.target.value});
                leftThresholdSlider.addEventListener('input', e => {clampInRange(e.target); leftThresholdValue.textContent = e.target.value});
                rightThresholdSlider.addEventListener('input', e => {clampInRange(e.target); rightThresholdValue.textContent = e.target.value});
            }
            
            function loadSensorThresholds() {
                fetch('set_sensor_thresholds.php?mower_id=1')
                    .then(r => r.json())
                    .then(res => {
                        if (res.status === 'success' && res.data) {
                            const d = res.data;
                            frontThresholdSlider.value = d.front_threshold; frontThresholdValue.textContent = d.front_threshold;
                            backThresholdSlider.value = d.back_threshold; backThresholdValue.textContent = d.back_threshold;
                            leftThresholdSlider.value = d.left_threshold; leftThresholdValue.textContent = d.left_threshold;
                            rightThresholdSlider.value = d.right_threshold; rightThresholdValue.textContent = d.right_threshold;
                            sensorThresholds = { front: parseInt(d.front_threshold), back: parseInt(d.back_threshold), left: parseInt(d.left_threshold), right: parseInt(d.right_threshold) };
                        }
                    })
                    .catch(err => console.error('load thresholds error', err));
            }
            
            function saveSensorThresholds() {
                [frontThresholdSlider, backThresholdSlider, leftThresholdSlider, rightThresholdSlider].forEach(el => clampInRange(el));
                const payload = {
                    mower_id: 1,
                    front_threshold: parseInt(frontThresholdSlider.value),
                    back_threshold: parseInt(backThresholdSlider.value),
                    left_threshold: parseInt(leftThresholdSlider.value),
                    right_threshold: parseInt(rightThresholdSlider.value)
                };
                fetch('set_sensor_thresholds.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'success') {
                        settingsStatus.textContent = 'บันทึกการตั้งค่าสำเร็จ';
                        settingsStatus.className = 'status-message show success';
                        showNotification('บันทึกการตั้งค่าระยะตรวจจับเรียบร้อย');
                        setTimeout(() => settingsStatus.className = 'status-message', 2500);
                    } else {
                        settingsStatus.textContent = 'เกิดข้อผิดพลาด: ' + (res.message || 'ไม่ทราบสาเหตุ');
                        settingsStatus.className = 'status-message show error';
                    }
                })
                .catch(e => {
                    console.error(e);
                    settingsStatus.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                    settingsStatus.className = 'status-message show error';
                });
            }

            // --- Event Listeners ---
            ['up','down','left','right','stop'].forEach(cmd => {
                const el = document.getElementById(`btn-${cmd}`);
                el.addEventListener('mousedown', () => startCommandInterval(cmd));
                el.addEventListener('mouseup', () => stopCommandInterval(cmd));
                el.addEventListener('mouseleave', () => stopCommandInterval(cmd));
                el.addEventListener('touchstart', (e) => { e.preventDefault(); startCommandInterval(cmd); }, { passive: false });
                el.addEventListener('touchend', () => stopCommandInterval(cmd));
            });

            // สลับการทำงานของปุ่มตามคำอธิบาย: Up (ยกขึ้น/ค่าลดลง), Down (ลดลง/ค่าเพิ่มขึ้น)
            document.getElementById('blade-up').addEventListener('click', () => adjustBladeHeight('up'));
            document.getElementById('blade-down').addEventListener('click', () => adjustBladeHeight('down'));

            powerBtn.addEventListener('click', function() {
                isPowerOn = !this.classList.contains('active');
                this.classList.toggle('active', isPowerOn);

                const newPowerState = isPowerOn ? 1 : 0;
                
                if (isPowerOn) {
                    powerBtnSpan.textContent = 'ปิดการทำงาน';
                    if (statusTextEl) statusTextEl.textContent = 'ออนไลน์';
                    showNotification('เปิดการทำงานของรถตัดหญ้า');
                } else {
                    powerBtnSpan.textContent = 'เปิดการทำงาน';
                    if (statusTextEl) statusTextEl.textContent = 'ออฟไลน์';
                    showNotification('ปิดการทำงานของรถตัดหญ้า');
                }
                
                if (statusIndicatorEl) {
                    statusIndicatorEl.classList.toggle('online', isPowerOn);
                    statusIndicatorEl.classList.toggle('offline', !isPowerOn);
                }
                
                // ส่งคำสั่งเปิด/ปิดใบมีด และส่งคำสั่งหยุดรถเมื่อปิดระบบ
                let payload = { control_blade_power: newPowerState };
                if (!isPowerOn) {
                    payload.control_s = 1;
                }
                sendControl(payload);
            });

            document.getElementById('mode-manual').addEventListener('click', function() {
                document.getElementById('mode-auto').classList.remove('active');
                this.classList.add('active');
                isAutoMode = false;
                sendControl({ control_mode: 'manual' }, 'เปลี่ยนเป็นโหมด: ควบคุมด้วยตัวเอง');
            });
            
            document.getElementById('mode-auto').addEventListener('click', function() {
                document.getElementById('mode-manual').classList.remove('active');
                this.classList.add('active');
                isAutoMode = true;
                // ในโหมด Auto ให้ส่งค่าหยุด (s=1) เพื่อให้บอร์ดเริ่มทำงานตาม logic ของมัน
                sendControl({ control_mode: 'auto', control_s: 1 }, 'เปลี่ยนเป็นโหมด: อัตโนมัติ');
            });

            saveThresholdsBtn.addEventListener('click', saveSensorThresholds);
            bindThresholdSliders();

            // --- Initial Setup ---
            updateSensorValues(); // Initial fetch
            setInterval(updateSensorValues, 1000); // Fetch data every second
            loadSensorThresholds();
            setTimeout(() => showNotification('ยินดีต้อนรับสู่ระบบควบคุมรถตัดหญ้า 🌿'), 800);
        </script>
    </div>
</body>
</html>