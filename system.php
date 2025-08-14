<?php
// Gerçek sunucu bilgilerini al
function getRealServerInfo() {
    // CPU Load - sistem genel load
    $load = sys_getloadavg();
    $cpuLoad = round($load[0] * 100, 2);
    
    // Memory Usage - gerçek sistem belleği
    if (function_exists('shell_exec')) {
        $memInfo = shell_exec('cat /proc/meminfo');
        if ($memInfo) {
            preg_match('/MemTotal:\s+(\d+)/', $memInfo, $totalMem);
            preg_match('/MemAvailable:\s+(\d+)/', $memInfo, $availableMem);
            $totalMemory = intval($totalMem[1]) / 1024; // KB to MB
            $availableMemory = intval($availableMem[1]) / 1024; // KB to MB
            $usedMemory = $totalMemory - $availableMemory;
            $memoryUsage = round($usedMemory, 2);
            $memoryPercent = round(($usedMemory / $totalMemory) * 100, 2);
        } else {
            $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
            $memoryPercent = round((memory_get_usage(true) / memory_get_peak_usage(true)) * 100, 2);
        }
    } else {
        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
        $memoryPercent = round((memory_get_usage(true) / (512*1024*1024)) * 100, 2);
    }
    
    // Ping test
    $ping = 0;
    if (function_exists('shell_exec')) {
        $pingResult = shell_exec('ping -c 1 8.8.8.8 2>&1');
        if (preg_match('/time=([0-9.]+) ms/', $pingResult, $matches)) {
            $ping = round(floatval($matches[1]), 2);
        }
    }
    
    // Disk usage - gerçek disk kullanımı
    $diskTotal = disk_total_space('/');
    $diskFree = disk_free_space('/');
    $diskUsed = $diskTotal - $diskFree;
    $diskPercent = round(($diskUsed / $diskTotal) * 100, 2);
    
    // Server IP
    $serverIP = $_SERVER['SERVER_ADDR'] ?? shell_exec('hostname -I') ?? 'localhost';
    $serverIP = trim($serverIP);
    
    // Process count
    $processCount = 0;
    if (function_exists('shell_exec')) {
        $processCount = intval(shell_exec('ps aux | wc -l'));
    }
    
    // Network interfaces info
    $networkInfo = shell_exec('hostname -I') ?? 'UNKNOWN';
    
    return [
        'cpu_load' => $cpuLoad,
        'memory_usage' => $memoryUsage,
        'memory_percent' => $memoryPercent,
        'ping' => $ping,
        'disk_percent' => $diskPercent,
        'server_ip' => $serverIP,
        'process_count' => $processCount,
        'network_info' => trim($networkInfo),
        'timestamp' => date('H:i:i:s')
    ];
}

// AJAX isteği kontrolü
if(isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(getRealServerInfo());
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: DARKNET SURVEILLANCE ::</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-color: #000000;
            color: #00ff41;
            font-family: 'Courier New', monospace;
            overflow: hidden;
            height: 100vh;
            background-image: 
                linear-gradient(rgba(0, 255, 65, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 255, 65, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
        }
        
        .terminal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: repeating-linear-gradient(
                0deg,
                rgba(0, 0, 0, 0.1),
                rgba(0, 0, 0, 0.1) 1px,
                transparent 1px,
                transparent 3px
            );
            pointer-events: none;
            z-index: 1;
        }
        
        .scan-line {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(to bottom, rgba(0, 255, 65, 0.4), transparent);
            box-shadow: 0 0 15px rgba(0, 255, 65, 0.7);
            animation: scan 2s linear infinite;
            z-index: 1000;
            pointer-events: none;
        }
        
        @keyframes scan {
            0% { top: 0; }
            100% { top: 100%; }
        }
        
        .container {
            position: relative;
            z-index: 10;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: rgba(0, 20, 0, 0.9);
            border: 1px solid #00ff41;
            box-shadow: 
                0 0 20px rgba(0, 255, 65, 0.3),
                inset 0 0 25px rgba(0, 60, 0, 0.9);
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #00ff41;
            position: relative;
        }
        
        .header h1 {
            font-size: 26px;
            letter-spacing: 4px;
            text-shadow: 
                0 0 8px #00ff41,
                0 0 15px #00ff41,
                0 0 25px #008822;
            margin-bottom: 12px;
            font-weight: normal;
        }
        
        .header-status {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            font-size: 14px;
        }
        
        .status-led {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background-color: #00ff41;
            box-shadow: 0 0 12px #00ff41;
            animation: pulse 0.8s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; box-shadow: 0 0 12px #00ff41; }
            50% { opacity: 0.4; box-shadow: 0 0 4px #008822; }
        }
        
        .main-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .metric-card {
            background-color: rgba(0, 30, 0, 0.8);
            border: 1px solid #008822;
            padding: 15px;
            text-align: center;
            transition: all 0.2s;
            position: relative;
            overflow: hidden;
        }
        
        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 255, 65, 0.1), transparent);
            animation: shimmer 3s infinite;
        }
        
        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        
        .metric-card:hover {
            border-color: #00ff41;
            box-shadow: 0 0 20px rgba(0, 255, 65, 0.4);
            transform: translateY(-2px);
        }
        
        .metric-value {
            font-size: 32px;
            font-weight: bold;
            color: #00ff41;
            text-shadow: 0 0 12px rgba(0, 255, 65, 0.8);
            margin: 12px 0;
            letter-spacing: 1px;
        }
        
        .metric-label {
            font-size: 13px;
            color: #00aa33;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }
        
        .metric-bar {
            width: 100%;
            height: 8px;
            background-color: #002200;
            margin: 12px 0;
            border-radius: 4px;
            overflow: hidden;
            border: 1px solid #004411;
        }
        
        .metric-fill {
            height: 100%;
            background: linear-gradient(90deg, #008822, #00ff41);
            border-radius: 4px;
            transition: width 0.3s ease, background 0.3s ease;
            box-shadow: 0 0 8px rgba(0, 255, 65, 0.6);
        }
        
        .system-info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 25px;
        }
        
        .info-card {
            background-color: rgba(0, 25, 0, 0.7);
            border: 1px solid #006622;
            padding: 18px;
            font-size: 14px;
        }
        
        .info-card:hover {
            border-color: #00aa33;
            box-shadow: 0 0 15px rgba(0, 170, 51, 0.3);
        }
        
        .info-card h3 {
            color: #00ff41;
            margin-bottom: 12px;
            font-size: 18px;
            border-bottom: 1px solid #004411;
            padding-bottom: 8px;
            text-shadow: 0 0 5px rgba(0, 255, 65, 0.7);
        }
        
        .terminal-log {
            background-color: rgba(0, 15, 0, 0.95);
            border: 1px solid #004411;
            padding: 15px;
            height: 180px;
            overflow-y: auto;
            font-size: 13px;
            margin-top: 25px;
            box-shadow: inset 0 0 20px rgba(0, 30, 0, 0.8);
        }
        
        .log-entry {
            margin: 6px 0;
            padding: 4px 8px;
            border-left: 2px solid #008822;
            background-color: rgba(0, 20, 0, 0.3);
            animation: logFadeIn 0.3s;
        }
        
        @keyframes logFadeIn {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .critical {
            color: #ff0044;
            text-shadow: 0 0 8px rgba(255, 0, 68, 0.8);
        }
        
        .warning {
            color: #ffaa00;
            text-shadow: 0 0 8px rgba(255, 170, 0, 0.8);
        }
        
        .info {
            color: #00aaff;
            text-shadow: 0 0 5px rgba(0, 170, 255, 0.7);
        }
        
        .binary-rain {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }
        
        .binary-column {
            position: absolute;
            top: -100px;
            color: #00ff41;
            opacity: 0.4;
            font-size: 18px;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            text-shadow: 0 0 5px rgba(0, 255, 65, 0.8);
            animation: fall linear infinite;
        }
        
        @keyframes fall {
            to { transform: translateY(100vh); }
        }
        
        .time-display {
            text-align: center;
            font-size: 20px;
            margin: 18px 0;
            color: #00ff41;
            text-shadow: 0 0 10px rgba(0, 255, 65, 0.9);
            letter-spacing: 2px;
        }
        
        .controls {
            text-align: center;
            margin-top: 25px;
        }
        
        .refresh-btn {
            background-color: #000000;
            color: #00ff41;
            border: 1px solid #00ff41;
            padding: 14px 30px;
            font-family: 'Courier New', monospace;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
            letter-spacing: 2px;
            text-shadow: 0 0 5px rgba(0, 255, 65, 0.7);
        }
        
        .refresh-btn:hover {
            background-color: #003311;
            box-shadow: 0 0 25px rgba(0, 255, 65, 0.9);
            transform: scale(1.05);
        }
        
        .connection-status {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 10px;
            font-size: 12px;
        }
        
        .status-item {
            padding: 8px 15px;
            background-color: rgba(0, 25, 0, 0.6);
            border: 1px solid #006622;
        }
    </style>
</head>
<body>
    <div class="scan-line"></div>
    <div class="terminal-overlay"></div>
    <div class="binary-rain" id="binaryRain"></div>
    
    <div class="container">
        <div class="header">
            <h1>DARKNET :: REAL-TIME SURVEIANCE :: v5.0</h1>
            <div class="header-status">
                <div class="status-led"></div>
                <span>SYSTEM STATUS: <span id="systemStatus">ONLINE</span> | ACCESS: ROOT | SECURITY: MILITARY GRADE</span>
                <div class="status-led"></div>
            </div>
        </div>
        
        <div class="time-display">
            <span>> LAST UPDATE: <span id="updateTime"><?php echo date('H:i:s'); ?></span> <<</span>
        </div>
        
        <div class="main-grid" id="metricsGrid">
            <div class="metric-card">
                <div class="metric-label">CPU LOAD</div>
                <div class="metric-value" id="cpuLoad">0%</div>
                <div class="metric-bar">
                    <div class="metric-fill" id="cpuFill" style="width: 0%;"></div>
                </div>
                <div class="metric-label">PROCESSOR USAGE</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">MEMORY</div>
                <div class="metric-value" id="memoryUsage">0 MB</div>
                <div class="metric-bar">
                    <div class="metric-fill" id="memoryFill" style="width: 0%;"></div>
                </div>
                <div class="metric-label">RAM ALLOCATED</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">NETWORK PING</div>
                <div class="metric-value" id="pingValue">0 ms</div>
                <div class="metric-bar">
                    <div class="metric-fill" id="pingFill" style="width: 0%; background: linear-gradient(90deg, #880022, #ff0044);"></div>
                </div>
                <div class="metric-label">LATENCY</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">DISK USAGE</div>
                <div class="metric-value" id="diskUsage">0%</div>
                <div class="metric-bar">
                    <div class="metric-fill" id="diskFill" style="width: 0%; background: linear-gradient(90deg, #886600, #ffaa00);"></div>
                </div>
                <div class="metric-label">STORAGE</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">REFRESH RATE</div>
                <div class="metric-value" id="fpsValue">0 FPS</div>
                <div class="metric-bar">
                    <div class="metric-fill" id="fpsFill" style="width: 0%; background: linear-gradient(90deg, #0066aa, #00aaff);"></div>
                </div>
                <div class="metric-label">UI PERFORMANCE</div>
            </div>
        </div>
        
        <div class="connection-status">
            <div class="status-item">ENCRYPTION: <span class="info">AES-256</span></div>
            <div class="status-item">PROTOCOL: <span class="info">TCP/IP v4.0</span></div>
            <div class="status-item">SESSION: <span class="info"><?php echo substr(session_id(), 0, 8); ?>***</span></div>
        </div>
        
        <div class="terminal-log" id="terminalLog">
            <div class="log-entry">>> DARKNET SURIOANCE ACTIVATED...</div>
            <div class="log-entry">>> REAL-TIME SYSTEM MONITORING INITIATED...</div>
            <div class="log-entry">>> CONNECTION ESTABLISHED WITH ROOT ACCESS...</div>
        </div>
        
        <div class="system-info-grid">
            <div class="info-card">
                <h3>[SERVER NODE]</h3>
                <p>IP ADDRESS: <span id="serverIP" class="info">0.0.0.0</span></p>
                <p>HOSTNAME: <span id="hostname" class="info"><?php echo gethostname(); ?></span></p>
                <p>OS: <span id="osInfo" class="info"><?php echo php_uname('s'); ?></span></p>
            </div>
            
            <div class="info-card">
                <h3>[PROCESS DATA]</h3>
                <p>ACTIVE PROCESSES: <span id="processCount" class="info">0</span></p>
                <p>PHP VERSION: <span id="phpVersion" class="info"><?php echo phpversion(); ?></span></p>
                <p>SERVER TYPE: <span id="serverType" class="info"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'UNKNOWN'; ?></span></p>
            </div>
            
            <div class="info-card">
                <h3>[NETWORK PORTS]</h3>
                <p>INTERFACES: <span id="networkInfo" class="info">LOADING...</span></p>
                <p>MONITORING PORT: <span class="info">80/HTTP</span></p>
                <p>SECURITY LEVEL: <span class="info">MAXIMUM</span></p>
            </div>
        </div>
        
        <div class="controls">
            <button class="refresh-btn" onclick="manualRefresh()">[ FORCE REFRESH ]</button>
        </div>
    </div>

    <script>
        // FPS hesaplama için değişkenler
        let frameCount = 0;
        let lastTime = performance.now();
        let currentFPS = 0;
        
        // Binary rain efekti oluştur
        function createBinaryRain() {
            const rain = document.getElementById('binaryRain');
            rain.innerHTML = '';
            const columns = Math.floor(window.innerWidth / 25);
            
            for(let i = 0; i < columns; i++) {
                const column = document.createElement('div');
                column.className = 'binary-column';
                column.style.left = (i * 25) + 'px';
                column.style.animationDuration = (Math.random() * 5 + 3) + 's';
                column.style.animationDelay = (Math.random() * 2) + 's';
                column.style.opacity = Math.random() * 0.3 + 0.2;
                
                let binaryString = '';
                const length = Math.floor(Math.random() * 40) + 30;
                for(let j = 0; j < length; j++) {
                    binaryString += Math.random() > 0.5 ? '1' : '0';
                }
                column.innerHTML = binaryString;
                
                rain.appendChild(column);
            }
        }
        
        // Terminal loguna mesaj ekle
        function addLogMessage(message) {
            const log = document.getElementById('terminalLog');
            const entry = document.createElement('div');
            entry.className = 'log-entry';
            entry.innerHTML = message;
            log.appendChild(entry);
            log.scrollTop = log.scrollHeight;
            
            // Maksimum log sayısı kontrolü
            while(log.children.length > 20) {
                log.removeChild(log.firstChild);
            }
        }
        
        // FPS hesaplama
        function calculateFPS() {
            frameCount++;
            const currentTime = performance.now();
            const deltaTime = currentTime - lastTime;
            
            if(deltaTime >= 1000) {
                currentFPS = Math.round((frameCount * 1000) / deltaTime);
                frameCount = 0;
                lastTime = currentTime;
            }
            
            return currentFPS;
        }
        
        // Sunucu verilerini AJAX ile al
        function fetchServerData() {
            const fps = calculateFPS();
            
            const xhr = new XMLHttpRequest();
            xhr.open('GET', '<?php echo $_SERVER['PHP_SELF']; ?>?ajax=1&t=' + Date.now(), true);
            xhr.timeout = 5000;
            xhr.onreadystatechange = function() {
                if(xhr.readyState === 4) {
                    if(xhr.status === 200) {
                        try {
                            const data = JSON.parse(xhr.responseText);
                            data.fps = fps; // FPS değerini verilere ekle
                            updateDisplay(data);
                            addLogMessage(`[${data.timestamp}] SYSTEM DATA REFRESHED | CPU: ${data.cpu_load}% | RAM: ${Math.round(data.memory_usage)}MB | DISK: ${data.disk_percent}% | FPS: ${data.fps}`);
                        } catch(e) {
                            addLogMessage('[ERROR] Data parsing failed: ' + e.message);
                        }
                    } else {
                        addLogMessage('[ERROR] Server connection failed');
                    }
                }
            };
            xhr.onerror = function() {
                addLogMessage('[ERROR] Network error occurred');
            };
            xhr.ontimeout = function() {
                addLogMessage('[ERROR] Request timeout');
            };
            xhr.send();
        }
        
        // Verileri ekranda güncelle
        function updateDisplay(data) {
            // CPU Load
            document.getElementById('cpuLoad').textContent = data.cpu_load + '%';
            document.getElementById('cpuFill').style.width = Math.min(100, data.cpu_load) + '%';
            
            // CPU Status coloring
            const cpuValue = document.getElementById('cpuLoad');
            cpuValue.className = 'metric-value';
            if(data.cpu_load > 80) {
                cpuValue.classList.add('critical');
            } else if(data.cpu_load > 60) {
                cpuValue.classList.add('warning');
            }
            
            // Memory Usage
            document.getElementById('memoryUsage').textContent = Math.round(data.memory_usage) + ' MB';
            document.getElementById('memoryFill').style.width = Math.min(100, data.memory_percent) + '%';
            
            // Memory Status coloring
            const memoryValue = document.getElementById('memoryUsage');
            memoryValue.className = 'metric-value';
            if(data.memory_percent > 85) {
                memoryValue.classList.add('critical');
            } else if(data.memory_percent > 70) {
                memoryValue.classList.add('warning');
            }
            
            // Ping
            document.getElementById('pingValue').textContent = data.ping + ' ms';
            const pingPercent = Math.min(100, (data.ping / 200) * 100);
            document.getElementById('pingFill').style.width = pingPercent + '%';
            
            // Ping Status coloring
            const pingValue = document.getElementById('pingValue');
            pingValue.className = 'metric-value';
            if(data.ping > 100) {
                pingValue.classList.add('critical');
            } else if(data.ping > 50) {
                pingValue.classList.add('warning');
            }
            
            // Disk Usage
            document.getElementById('diskUsage').textContent = data.disk_percent + '%';
            document.getElementById('diskFill').style.width = data.disk_percent + '%';
            
            // Disk Status coloring
            const diskValue = document.getElementById('diskUsage');
            diskValue.className = 'metric-value';
            if(data.disk_percent > 90) {
                diskValue.classList.add('critical');
            } else if(data.disk_percent > 75) {
                diskValue.classList.add('warning');
            }
            
            // FPS
            document.getElementById('fpsValue').textContent = data.fps + ' FPS';
            const fpsPercent = Math.min(100, (data.fps / 60) * 100);
            document.getElementById('fpsFill').style.width = fpsPercent + '%';
            
            // FPS Status coloring
            const fpsValue = document.getElementById('fpsValue');
            fpsValue.className = 'metric-value';
            if(data.fps < 20) {
                fpsValue.classList.add('critical');
            } else if(data.fps < 40) {
                fpsValue.classList.add('warning');
            }
            
            // System Info
            document.getElementById('serverIP').textContent = data.server_ip;
            document.getElementById('processCount').textContent = data.process_count;
            document.getElementById('networkInfo').textContent = data.network_info;
            document.getElementById('updateTime').textContent = data.timestamp;
        }
        
        // Manuel yenileme
        function manualRefresh() {
            addLogMessage('[INFO] Manual refresh initiated...');
            fetchServerData();
        }
        
        // Otomatik veri yenileme (100ms interval ile daha doğru FPS ölçümü)
        setInterval(fetchServerData, 1000);
        
        // FPS ölçümü için requestAnimationFrame kullan
        let fpsInterval = null;
        let fpsFrameCount = 0;
        let fpsLastTime = performance.now();
        
        function fpsLoop() {
            fpsFrameCount++;
            const currentTime = performance.now();
            if(currentTime - fpsLastTime >= 1000) {
                currentFPS = fpsFrameCount;
                fpsFrameCount = 0;
                fpsLastTime = currentTime;
            }
            requestioAnimationFrame(fpsLoop);
        }
        
        // Sayfa yüklendiğinde başlat
        window.onload = function() {
            createBinaryRain();
            fetchServerData();
            fpsLoop(); // FPS ölçümü için başlat
            
            // İlk yükleme logu
            addLogMessage('[SYSTEM] DARKNET SURVEILLANCE v5.0 ACTIVATED');
            addLogMessage('[STATUS] REAL-TIME MONITORING ENGINE RUNNING');
            addLogMessage('[SECURITY] AES-256 ENCRYPTION ENABLED');
        };
        
        // Window resize event
        window.addEventListener('resize', function() {
            createBinaryRain();
        });
    </script>
</body>
</html>
