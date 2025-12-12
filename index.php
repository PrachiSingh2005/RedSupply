<?php
/**
 * =================================================================================
 * PROJECT: SANJIVANI ENTERPRISE - STATE BLOOD BANK REGISTRY
 * VERSION: 5.1 (Fixed: Full page - JS + PHP)
 * =================================================================================
 */

// -------------------------- CONFIGURATION --------------------------
define('DB_HOST', 'sql312.infinityfree.com');
define('DB_NAME', 'if0_40662851_bloodbank_db');
define('DB_USER', 'if0_40662851');
define('DB_PASS', 'prachisingh23');
define('APP_NAME', 'RedSupply');

// Show errors for debugging (disable on production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// -------------------------- DATABASE SERVICE --------------------------
class DatabaseService {
    private static $instance = null;

    public static function getInstance() {
        if (self::$instance === null) {
            try {
                $conn = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance = $conn;
            } catch (PDOException $e) {
                die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
                        <h1>Database Connection Failed!</h1>
                        <p>Error: " . htmlspecialchars($e->getMessage()) . "</p>
                        <p>Please ensure your database credentials are correct and the database exists.</p>
                    </div>");
            }
        }
        return self::$instance;
    }

    public static function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

// -------------------------- API HANDLER --------------------------
if (isset($_GET['action'])) {
    $db = DatabaseService::getInstance();

    if ($_GET['action'] === 'api_search') {
        $q = trim((string)($_GET['q'] ?? ''));
        $type = trim((string)($_GET['type'] ?? ''));
        $district = trim((string)($_GET['district'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 12;
        $offset = ($page - 1) * $limit;

        $where = ["1=1"];
        $params = [];

        if ($q !== '') { $where[] = "(name LIKE :q OR location LIKE :q)"; $params[':q'] = "%$q%"; }
        if ($type !== '') { $where[] = "type = :type"; $params[':type'] = $type; }
        if ($district !== '') { $where[] = "location LIKE :dist"; $params[':dist'] = "%$district%"; }

        $sqlWhere = implode(' AND ', $where);

        try {
            // Total count
            $countStmt = $db->prepare("SELECT COUNT(*) FROM institutes WHERE $sqlWhere");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Data
            $dataStmt = $db->prepare("SELECT public_id, name, type, location, contact, status FROM institutes WHERE $sqlWhere ORDER BY name ASC LIMIT :limit OFFSET :offset");
            // bind params for limit/offset explicitly as integers
            foreach ($params as $k=>$v) $dataStmt->bindValue($k, $v);
            $dataStmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $dataStmt->execute();
            $data = $dataStmt->fetchAll();

            DatabaseService::jsonResponse([
                'status' => 'success',
                'data' => $data,
                'meta' => [
                    'total' => $total,
                    'pages' => ($total === 0 ? 1 : ceil($total / $limit)),
                    'current' => $page
                ]
            ]);
        } catch (PDOException $e) {
            DatabaseService::jsonResponse(['status'=>'error','error'=>$e->getMessage()], 500);
        }

    } elseif ($_GET['action'] === 'export_csv') {
        $db = DatabaseService::getInstance();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="blood_banks_export.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Name', 'Category', 'Location', 'Contact', 'Status']);
        $stmt = $db->query("SELECT public_id, name, type, location, contact, status FROM institutes ORDER BY name ASC");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }
}

// -------------------------- PAGE RENDER: Non-API --------------------------
$db = DatabaseService::getInstance();

// Fetch dropdowns and stats with safe fallbacks
try {
    $types = $db->query("SELECT DISTINCT type FROM institutes ORDER BY type ASC")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $locs = $db->query("SELECT DISTINCT location FROM institutes LIMIT 2000")->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Exception $e) {
    $types = [];
    $locs = [];
}

$districts = [];
foreach($locs as $l) {
    if (preg_match('/Dist\.?\s*([a-zA-Z\s]+)/i', $l, $m)) $districts[] = trim($m[1]);
}
$districts = array_values(array_unique($districts));
sort($districts);

try {
    $stats = [
        'total' => (int)$db->query("SELECT COUNT(*) FROM institutes")->fetchColumn(),
        'govt' => (int)$db->query("SELECT COUNT(*) FROM institutes WHERE type LIKE 'Govt%'")->fetchColumn()
    ];
} catch (Exception $e) {
    $stats = ['total'=>0,'govt'=>0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title><?php echo htmlspecialchars(APP_NAME); ?> | Professional Portal</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* (CSS is the same as before, kept for brevity) */
        :root {
            --primary: #e63946;
            --primary-dark: #d62828;
            --secondary: #1d3557;
            --background: #f1faee;
            --surface: #ffffff;
            --text-main: #1d3557;
            --text-sub: #457b9d;
            --border: #e1e8ed;
            --shadow-md: 0 8px 16px rgba(0,0,0,0.08);
            --radius-md: 16px;
            --ease: cubic-bezier(0.23, 1, 0.32, 1);
        }
        [data-theme="dark"] {
            --secondary: #f1faee;
            --background: #0f172a;
            --surface: #1e293b;
            --text-main: #f8fafc;
            --text-sub: #94a3b8;
            --border: #334155;
            --shadow-md: 0 8px 16px rgba(0,0,0,0.4);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; outline: none; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--background); color: var(--text-main); transition: background 0.3s var(--ease), color 0.3s; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 24px; }
        .navbar { position: fixed; top: 0; width: 100%; z-index: 100; background: var(--surface); backdrop-filter: blur(12px); border-bottom: 1px solid var(--border); padding: 15px 0; }
        .nav-container { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 10px; }
        .nav-actions { display: flex; gap: 12px; align-items: center; }
        .btn-icon { width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--border); background: var(--surface); color: var(--text-main); display: grid; place-items: center; cursor: pointer; transition: 0.2s; }
        .btn-primary { background: var(--primary); color: white; padding: 10px 24px; border-radius: 50px; font-weight: 600; border: none; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .hero { margin-top: 80px; padding: 80px 20px; text-align: center; }
        .hero h1 { font-size: 3.5rem; font-weight: 800; line-height: 1.1; margin-bottom: 20px; background: linear-gradient(135deg, var(--text-main) 0%, var(--primary) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero p { font-size: 1.1rem; color: var(--text-sub); max-width: 600px; margin: 0 auto 40px; }
        .stats-bar { display: flex; justify-content: center; gap: 30px; margin-top: 60px; }
        .stat-val { font-size: 2rem; font-weight: 700; color: var(--text-main); }
        .stat-lbl { font-size: 0.85rem; color: var(--text-sub); text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .search-wrapper { max-width: 1000px; margin: 0 auto; background: var(--surface); padding: 10px; border-radius: 100px; border: 1px solid var(--border); box-shadow: var(--shadow-md); display: flex; gap: 10px; position: relative; transform: translateY(20px); opacity: 0; animation: slideUp 0.6s var(--ease) forwards 0.2s; }
        .input-group { flex: 1; position: relative; }
        .input-group i { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--text-sub); pointer-events: none; }
        .form-control { width: 100%; height: 50px; padding: 0 20px 0 50px; border: none; background: transparent; font-size: 1rem; color: var(--text-main); font-family: inherit; }
        .divider { width: 1px; background: var(--border); margin: 8px 0; }
        .btn-search { height: 50px; padding: 0 35px; border-radius: 50px; background: var(--secondary); color: white; border: none; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 10px; }
        .btn-search:hover { background: var(--primary); }
        .main-content { max-width: 1280px; margin: 60px auto; padding: 0 24px; }
        .results-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 30px; }
        .card { background: var(--surface); border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow-md); transition: 0.4s var(--ease); display: flex; flex-direction: column; position: relative; padding-bottom: 10px; }
        .card:hover { transform: translateY(-8px); box-shadow: 0 16px 32px rgba(0,0,0,0.1); border-color: rgba(230, 57, 70, 0.3); }
        .card-badge { display: inline-block; padding: 6px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; margin-bottom: 15px; }
        .badge-Govt { background: #e0f2fe; color: #0284c7; }
        .badge-Private { background: #fee2e2; color: #dc2626; }
        .badge-Charitable { background: #dcfce7; color: #16a34a; }
        .card h3 { font-size: 1.25rem; font-weight: 700; margin-bottom: 5px; line-height: 1.4; }
        .card-body { padding: 0 25px 20px; flex: 1; color: var(--text-sub); font-size: 0.95rem; }
        .info-row { display: flex; gap: 12px; margin-top: 12px; align-items: flex-start; }
        .info-row i { color: var(--primary); margin-top: 4px; }
        .card-actions { padding: 10px 25px; border-top: 1px solid var(--border); background: rgba(0,0,0,0.01); display: flex; gap: 10px; }
        .btn-card { flex: 1; padding: 12px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text-main); font-weight: 600; cursor: pointer; transition: 0.2s; text-align: center; }
        .btn-card:hover { background: var(--text-main); color: white; border-color: var(--text-main); }
        .btn-card.primary { background: rgba(230, 57, 70, 0.1); color: var(--primary); border-color: transparent; }
        .btn-card.primary:hover { background: var(--primary); color: white; }
        .loading { grid-column: 1 / -1; text-align: center; padding: 50px; color: var(--text-sub); display: none; }
        .loading.active { display: block; }
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1000; background: rgba(0,0,0,0.4); backdrop-filter: blur(8px); display: none; justify-content: center; align-items: center; opacity: 0; pointer-events: none; transition: 0.3s; }
        .modal-overlay.open { display: flex; opacity: 1; pointer-events: all; }
        .modal { background: var(--surface); width: 90%; max-width: 600px; border-radius: 24px; padding: 0; box-shadow: 0 30px 60px rgba(0,0,0,0.3); transform: scale(0.9); transition: 0.3s var(--ease); overflow: hidden; }
        .modal-overlay.open .modal { transform: scale(1); }
        .modal-header { padding: 25px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 1.4rem; }
        .btn-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-sub); }
        .modal-body { padding: 30px; display: flex; gap: 20px; }
        .detail-group { margin-bottom: 20px; }
        .detail-lbl { font-size: 0.75rem; text-transform: uppercase; color: var(--text-sub); font-weight: 700; margin-bottom: 5px; }
        .detail-val { font-size: 1.1rem; color: var(--text-main); font-weight: 500; }
        .map-frame { width: 100%; height: 250px; border-radius: 8px; border: none; background: #eee; margin-top: 10px; }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @media(max-width: 768px) {
            .hero h1 { font-size: 2.5rem; }
            .search-wrapper { flex-direction: column; border-radius: 20px; padding: 20px; }
            .divider { display: none; }
            .form-control { border-bottom: 1px solid var(--border); padding-left: 20px; }
            .input-group i { display: none; }
            .btn-search { width: 100%; justify-content: center; margin-top: 10px; }
            .modal-body { flex-direction: column; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-container container">
            <a href="index.php" class="logo"><i class="fa-solid fa-heart-pulse"></i> <?php echo htmlspecialchars(APP_NAME); ?></a>
            <div class="nav-actions">
                <button class="btn-icon" id="themeToggle" title="Toggle Dark Mode"><i class="fa-solid fa-moon"></i></button>
                <a href="?action=export_csv" class="btn-primary" target="_blank"><i class="fa-solid fa-download"></i> Export Data</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <h1>Find Blood Banks <br> Save Lives Instantly</h1>
        <p>The official, most comprehensive real-time registry of <?php echo number_format($stats['total']); ?> blood banks across the state.</p>
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-val"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-lbl">Total Centers</div>
            </div>
            <div class="stat-item">
                <div class="stat-val"><?php echo number_format($stats['govt']); ?></div>
                <div class="stat-lbl">Govt Funded</div>
            </div>
            <div class="stat-item">
                <div class="stat-val">99%</div>
                <div class="stat-lbl">Data Accuracy</div>
            </div>
        </div>
    </section>

    <div class="search-wrapper container">
        <div class="input-group">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="searchInput" class="form-control" placeholder="Search your District...">
        </div>
        <div class="divider"></div>
        <div class="input-group">
            <i class="fa-solid fa-map-location-dot"></i>
            <select id="distInput" class="form-control">
                <option value="">All Districts</option>
                <?php foreach($districts as $d) echo '<option value="'.htmlspecialchars($d).'">'.htmlspecialchars($d).'</option>'; ?>
            </select>
        </div>
        <div class="divider"></div>
        <div class="input-group">
            <i class="fa-solid fa-filter"></i>
            <select id="typeInput" class="form-control">
                <option value="">All Types</option>
                <?php foreach($types as $t) echo '<option value="'.htmlspecialchars($t).'">'.htmlspecialchars($t).'</option>'; ?>
            </select>
        </div>
        <button class="btn-search" id="searchBtn"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </div>

    <main class="main-content container">
        <div class="results-info">
            <span id="resultCount">Loading database...</span>
            <div style="font-size: 0.9rem; color: var(--text-sub);">
                <i class="fa-solid fa-circle-check"></i> Data Sourced from Official Registry
            </div>
        </div>

        <div id="gridContainer" class="grid"></div>

        <div id="loader" class="loading">
            <i class="fa-solid fa-spinner fa-spin fa-3x"></i>
            <p style="margin-top: 10px;">Fetching records. Please wait for the AJAX magic...</p>
        </div>

        <div id="pagination" class="pagination" style="margin-top:20px; display:flex; gap:8px; justify-content:center;"></div>
    </main>

    <footer class="container" style="margin:40px auto; text-align:center; color:var(--text-sub);">
        <p>© <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. Built with <i class="fa-solid fa-heart" style="color:var(--primary)"></i> For the JeevanSeva Project.</p>
    </footer>

    <div class="modal-overlay" id="detailModal" onclick="if(event.target.id === 'detailModal') closeModal()">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="mName">
            <div class="modal-header">
                <h2 id="mName">Institute Name</h2>
                <button class="btn-close" onclick="closeModal()">×</button>
            </div>
            <div class="modal-body">
                <div style="flex:1">
                    <div class="detail-group">
                        <div class="detail-lbl">Category</div>
                        <div class="detail-val" id="mType">--</div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-lbl">Contact Details (Phone / Email)</div>
                        <div class="detail-val" id="mContact" style="font-size: 1rem;">--</div>
                    </div>
                    <div class="detail-group">
                        <div class="detail-lbl">Booking Simulation</div>
                        <button id="mBookingBtn" class="btn-primary" style="display:block; text-align:center; width:100%; margin-top:5px;" onclick="alert('Appointment simulated!')">
                            <i class="fa-solid fa-calendar-check"></i> Book Visit / Appointment
                        </button>
                    </div>
                    <a href="#" id="mCallBtn" class="btn-primary" style="display:inline-block; text-align:center; width:100%; margin-top:10px; background:#27ae60;">
                        <i class="fa-solid fa-phone"></i> Direct Call
                    </a>
                </div>
                <div style="flex:1">
                    <div class="detail-group">
                        <div class="detail-lbl">Address / Location</div>
                        <div class="detail-val" id="mLoc" style="font-size: 0.9rem;">--</div>
                    </div>
                    <div class="detail-group">
                         <div class="detail-lbl">Map & Directions</div>
                         <iframe id="mMap" class="map-frame" src="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ---- State & DOM ----
        const state = { page: 1, q: '', type: '', district: '' };
        const grid = document.getElementById('gridContainer');
        const loader = document.getElementById('loader');
        const pagination = document.getElementById('pagination');
        const resultCount = document.getElementById('resultCount');
        const modal = document.getElementById('detailModal');
        // store last fetched items so modal can reference them safely
        window.__items = [];

        // ---- Onload init ----
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('searchBtn').addEventListener('click', () => loadData(1));
            document.getElementById('typeInput').addEventListener('change', (e) => { state.type = e.target.value; loadData(1); });
            document.getElementById('distInput').addEventListener('change', (e) => { state.district = e.target.value; loadData(1); });

            // search input with debounce
            let t = null;
            document.getElementById('searchInput').addEventListener('input', (e) => {
                clearTimeout(t);
                state.q = e.target.value;
                t = setTimeout(() => loadData(1), 500);
            });

            // Theme toggle
            const themeBtn = document.getElementById('themeToggle');
            const isDark = localStorage.getItem('theme') === 'dark';
            if (isDark) {
                document.body.setAttribute('data-theme', 'dark');
                themeBtn.innerHTML = '<i class="fa-solid fa-sun"></i>';
            } else themeBtn.innerHTML = '<i class="fa-solid fa-moon"></i>';
            themeBtn.addEventListener('click', () => {
                const nowDark = document.body.getAttribute('data-theme') === 'dark';
                const newTheme = nowDark ? 'light' : 'dark';
                document.body.setAttribute('data-theme', newTheme);
                themeBtn.innerHTML = nowDark ? '<i class="fa-solid fa-moon"></i>' : '<i class="fa-solid fa-sun"></i>';
                localStorage.setItem('theme', newTheme);
            });

            // initial load
            loadData(1);
        });

        // ---- Helpers ----
        function sanitizeClassName(str = '') {
            return String(str).replace(/[^a-zA-Z0-9_-]/g, '-');
        }

        // ---- Core: loadData (AJAX) ----
        async function loadData(page = 1) {
            state.page = page;
            grid.innerHTML = '';
            pagination.innerHTML = '';
            loader.classList.add('active');
            resultCount.innerText = 'Loading...';

            const params = new URLSearchParams({
                action: 'api_search',
                q: state.q || '',
                type: state.type || '',
                district: state.district || '',
                page: state.page
            });

            try {
                const response = await fetch(`?${params.toString()}`);
                if (!response.ok) throw new Error('Network response not OK: ' + response.status);
                const json = await response.json();
                loader.classList.remove('active');

                if (json.status === 'error') {
                    throw new Error(json.error || 'Server returned error');
                }

                const items = Array.isArray(json.data) ? json.data : [];
                window.__items = items; // store for modal lookup

                if (items.length === 0) {
                    grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:40px;">
                        <i class="fa-solid fa-folder-open" style="font-size:3rem; color:var(--border);"></i>
                        <h3>No Results Found</h3>
                        <p>Try adjusting your search filters.</p>
                    </div>`;
                    resultCount.innerText = `0 results found`;
                    renderPagination(1, json.meta ? json.meta.pages : 1);
                    return;
                }

                resultCount.innerText = `Showing ${items.length} of ${json.meta.total} results`;

                // Render cards safely
                items.forEach((item, idx) => {
                    const badgeClass = sanitizeClassName((item.type || 'Unknown').split('/')[0].split(' ')[0]);
                    const contact = item.contact || '';
                    const phone = (contact.split(',')[0] || '').split('/')[0].trim();

                    const card = document.createElement('div');
                    card.className = 'card';
                    card.innerHTML = `
                        <div style="padding:20px;">
                            <span class="card-badge badge-${badgeClass}">${escapeHtml(item.type || '--')}</span>
                            <h3>${escapeHtml(item.name || 'Unnamed')}</h3>
                        </div>
                        <div class="card-body">
                            <div class="info-row"><i class="fa-solid fa-location-dot"></i><span>${escapeHtml(item.location || '--')}</span></div>
                            <div class="info-row"><i class="fa-solid fa-phone"></i><span>${escapeHtml(contact.substring(0, 80))}${contact.length>80?'...':''}</span></div>
                        </div>
                        <div class="card-actions">
                            <a ${phone ? `href="tel:${encodeURIComponent(phone)}"` : 'href="#" onclick="return false;"'} class="btn-card primary"><i class="fa-solid fa-phone"></i> Call</a>
                            <button class="btn-card" data-idx="${idx}" type="button"><i class="fa-solid fa-eye"></i> Details</button>
                        </div>
                    `;

                    // attach click listener for the details button
                    const detailsBtn = card.querySelector('button[data-idx]');
                    detailsBtn.addEventListener('click', () => openModalIndex(idx));

                    grid.appendChild(card);
                });

                renderPagination(json.meta.current, json.meta.pages);

            } catch (err) {
                console.error('AJAX Error:', err);
                loader.classList.remove('active');
                grid.innerHTML = `<p style="color:var(--primary); text-align:center; grid-column:1/-1;">Critical Error during data fetch. Check console for details.</p>`;
                resultCount.innerText = 'Error fetching data';
            }
        }

        // ---- Pagination renderer ----
        function renderPagination(current, total) {
            pagination.innerHTML = '';
            if (!total || total <= 1) return;

            const createBtn = (label, onClickHtml, isActive=false) =>
                `<button class="page-btn ${isActive ? 'active' : ''}" onclick="${onClickHtml}" style="padding:8px 10px; border-radius:6px; border:1px solid var(--border); background:${isActive?'var(--primary)':'transparent'}; color:${isActive?'white':'inherit'}">${label}</button>`;

            if (current > 1) pagination.innerHTML += createBtn('<i class="fa-solid fa-chevron-left"></i>', `loadData(${current-1})`);

            // render numbers (smart)
            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
                    pagination.innerHTML += createBtn(i, `loadData(${i})`, i === current);
                } else if (i === current - 2 || i === current + 2) {
                    pagination.innerHTML += `<span style="padding:8px 10px; color:var(--text-sub)">...</span>`;
                }
            }

            if (current < total) pagination.innerHTML += createBtn('<i class="fa-solid fa-chevron-right"></i>', `loadData(${current+1})`);
        }

        // ---- Modal: open by index ----
        function openModalIndex(idx) {
            const item = window.__items[idx];
            if (!item) return;
            document.getElementById('mName').innerText = item.name || 'Unnamed';
            document.getElementById('mType').innerText = item.type || '--';
            document.getElementById('mLoc').innerText = item.location || '--';
            document.getElementById('mContact').innerText = item.contact || '--';

            // call link
            const contact = item.contact || '';
            const phone = (contact.split(',')[0] || '').split('/')[0].trim();
            const callBtn = document.getElementById('mCallBtn');
            if (phone) {
                callBtn.href = `tel:${phone}`;
                callBtn.style.display = 'inline-block';
            } else {
                callBtn.href = '#';
                callBtn.style.display = 'none';
            }

            // set map (safely)
            const query = encodeURIComponent((item.name || '') + ' ' + (item.location || ''));
            const mapSrc = query ? `https://maps.google.com/maps?q=${query}&t=&z=13&ie=UTF8&iwloc=&output=embed` : '';
            document.getElementById('mMap').src = mapSrc;

            modal.classList.add('open');
        }

        function closeModal() {
            modal.classList.remove('open');
            document.getElementById('mMap').src = '';
        }

        // ---- small html escape helper ----
        function escapeHtml(s) {
            if (s == null) return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    </script>
</body>
</html>
