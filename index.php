<?php
// ============================================================
// CONFIGURACIÓN DE BASE DE DATOS
// ============================================================
$db_host = 'localhost';
$db_user = 'dgame_user';
$db_pass = 'contraseña123';
$db_name = 'tienda_db';

function getConn() {
    global $db_host, $db_user, $db_pass, $db_name;
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        return null;
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ============================================================
// LÓGICA DE SECCIONES Y CONSULTAS
// ============================================================
$section = isset($_GET['section']) ? $_GET['section'] : 'home';
$conn = getConn();

$data = [];
$query_title = '';
$query_sql = '';

if ($conn) {
    switch($section) {
        case 'clientes':
            $query_title = 'Clientes Registrados';
            $query_sql = 'SELECT id_cliente, nombre, email, telefono, ciudad, fecha_registro FROM clientes ORDER BY fecha_registro DESC';
            $result = $conn->query($query_sql);
            while($row = $result->fetch_assoc()) $data[] = $row;
            break;

        case 'productos':
            $cat = isset($_GET['cat']) ? $conn->real_escape_string($_GET['cat']) : '';
            $query_title = 'Productos' . ($cat ? " — $cat" : '');
            $query_sql = $cat
                ? "SELECT * FROM productos WHERE categoria='$cat' ORDER BY nombre"
                : "SELECT * FROM productos ORDER BY categoria, nombre";
            $result = $conn->query($query_sql);
            while($row = $result->fetch_assoc()) $data[] = $row;

            $cats_result = $conn->query("SELECT DISTINCT categoria FROM productos ORDER BY categoria");
            $categorias = [];
            while($c = $cats_result->fetch_assoc()) $categorias[] = $c['categoria'];
            break;

        case 'pedidos':
            $query_title = 'Pedidos con Detalle por Cliente';
            $query_sql = "SELECT p.id_pedido, c.nombre AS cliente, c.ciudad, p.fecha, p.estado, p.total
                          FROM pedidos p
                          JOIN clientes c ON p.id_cliente = c.id_cliente
                          ORDER BY p.fecha DESC";
            $result = $conn->query($query_sql);
            while($row = $result->fetch_assoc()) $data[] = $row;
            break;

        case 'proveedores':
            // Consulta 3: productos con stock bajo (≤20)
            $query_title = 'Productos con Stock Bajo (≤ 20 unidades)';
            $query_sql = "SELECT nombre, categoria, precio, stock FROM productos WHERE stock <= 20 ORDER BY stock ASC";
            $result = $conn->query($query_sql);
            while($row = $result->fetch_assoc()) $data[] = $row;
            break;

        case 'inscribete':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $nombre = $conn->real_escape_string($_POST['nombre'] ?? '');
                $email  = $conn->real_escape_string($_POST['email'] ?? '');
                $tel    = $conn->real_escape_string($_POST['telefono'] ?? '');
                $ciudad = $conn->real_escape_string($_POST['ciudad'] ?? '');
                $hoy    = date('Y-m-d');
                if ($nombre && $email) {
                    $ins = $conn->query("INSERT INTO clientes (nombre, email, telefono, ciudad, fecha_registro) VALUES ('$nombre','$email','$tel','$ciudad','$hoy')");
                    $msg = $ins ? 'success' : 'error';
                }
            }
            break;

        case 'admin':
            // Stats for admin dashboard
            $stats = [];
            $r = $conn->query("SELECT COUNT(*) as total FROM clientes"); $stats['clientes'] = $r->fetch_assoc()['total'];
            $r = $conn->query("SELECT COUNT(*) as total FROM productos"); $stats['productos'] = $r->fetch_assoc()['total'];
            $r = $conn->query("SELECT COUNT(*) as total FROM pedidos");  $stats['pedidos']   = $r->fetch_assoc()['total'];
            $r = $conn->query("SELECT SUM(total) as total FROM pedidos WHERE estado='entregado'"); $stats['ingresos'] = $r->fetch_assoc()['total'];
            // Recent orders
            $result = $conn->query("SELECT p.id_pedido, c.nombre, p.fecha, p.estado, p.total FROM pedidos p JOIN clientes c ON p.id_cliente=c.id_cliente ORDER BY p.fecha DESC LIMIT 5");
            while($row = $result->fetch_assoc()) $data[] = $row;
            break;
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NexaStore — D'Game Engineers</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
<style>
/* =============================================
   VARIABLES & RESET
   ============================================= */
:root {
  --bg:        #0a0a0f;
  --bg2:       #111118;
  --bg3:       #1a1a25;
  --border:    rgba(255,255,255,0.07);
  --accent:    #e8ff47;
  --accent2:   #47d9ff;
  --text:      #f0f0f5;
  --muted:     #7a7a95;
  --danger:    #ff4757;
  --success:   #2ed573;
  --warning:   #ffa502;
  --card-bg:   rgba(255,255,255,0.03);
  --radius:    14px;
  --transition: 0.3s cubic-bezier(.4,0,.2,1);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  font-family: 'DM Sans', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  overflow-x: hidden;
}
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }

/* =============================================
   NOISE TEXTURE OVERLAY
   ============================================= */
body::before {
  content: '';
  position: fixed; inset: 0; z-index: 0;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
  pointer-events: none;
}

/* =============================================
   SIDEBAR NAV
   ============================================= */
.sidebar {
  position: fixed; left: 0; top: 0; bottom: 0;
  width: 240px;
  background: var(--bg2);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column;
  z-index: 100;
  padding: 0 0 24px;
}
.sidebar-logo {
  padding: 28px 24px 24px;
  border-bottom: 1px solid var(--border);
}
.sidebar-logo .logo-mark {
  font-family: 'Syne', sans-serif;
  font-size: 22px; font-weight: 800;
  letter-spacing: -0.5px;
  color: var(--accent);
  display: flex; align-items: center; gap: 8px;
}
.sidebar-logo .logo-mark span {
  width: 32px; height: 32px;
  background: var(--accent);
  border-radius: 8px;
  display: grid; place-items: center;
  color: var(--bg);
  font-size: 16px;
}
.sidebar-logo .tagline {
  font-size: 11px; color: var(--muted);
  margin-top: 4px; letter-spacing: 1px;
  text-transform: uppercase;
}
.sidebar-nav {
  flex: 1; padding: 16px 12px;
  display: flex; flex-direction: column; gap: 2px;
  overflow-y: auto;
}
.nav-label {
  font-size: 10px; letter-spacing: 1.5px;
  text-transform: uppercase; color: var(--muted);
  padding: 12px 12px 6px;
}
.nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 10px 14px; border-radius: 10px;
  font-size: 14px; font-weight: 500;
  color: var(--muted);
  cursor: pointer; transition: var(--transition);
  border: 1px solid transparent;
  position: relative;
}
.nav-item:hover {
  background: var(--card-bg);
  color: var(--text);
  border-color: var(--border);
}
.nav-item.active {
  background: rgba(232,255,71,0.08);
  color: var(--accent);
  border-color: rgba(232,255,71,0.2);
}
.nav-item.active::before {
  content: '';
  position: absolute; left: -12px; top: 50%; transform: translateY(-50%);
  width: 3px; height: 20px;
  background: var(--accent); border-radius: 2px;
}
.nav-icon { font-size: 16px; flex-shrink: 0; }
.sidebar-footer {
  padding: 16px 24px 0;
  border-top: 1px solid var(--border);
  font-size: 11px; color: var(--muted);
}
.status-dot {
  display: inline-block;
  width: 7px; height: 7px;
  background: var(--success);
  border-radius: 50%;
  margin-right: 6px;
  animation: pulse 2s infinite;
}
@keyframes pulse {
  0%,100% { opacity: 1; }
  50% { opacity: 0.4; }
}

/* =============================================
   MAIN CONTENT
   ============================================= */
.main {
  margin-left: 240px;
  min-height: 100vh;
  position: relative; z-index: 1;
}
.topbar {
  position: sticky; top: 0; z-index: 50;
  background: rgba(10,10,15,0.85);
  backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border);
  padding: 0 40px;
  height: 60px;
  display: flex; align-items: center; justify-content: space-between;
}
.topbar-title {
  font-family: 'Syne', sans-serif;
  font-size: 16px; font-weight: 700;
  color: var(--text);
}
.topbar-right {
  display: flex; align-items: center; gap: 16px;
}
.db-badge {
  font-size: 11px; padding: 4px 10px;
  background: rgba(46,213,115,0.1);
  color: var(--success);
  border: 1px solid rgba(46,213,115,0.2);
  border-radius: 20px;
}
.db-badge.error {
  background: rgba(255,71,87,0.1);
  color: var(--danger);
  border-color: rgba(255,71,87,0.2);
}

.content { padding: 40px; }

/* =============================================
   PAGE HEADER
   ============================================= */
.page-header {
  margin-bottom: 36px;
  animation: fadeUp 0.5s ease both;
}
.page-header h1 {
  font-family: 'Syne', sans-serif;
  font-size: 32px; font-weight: 800;
  letter-spacing: -1px;
  line-height: 1.1;
}
.page-header h1 em {
  color: var(--accent); font-style: normal;
}
.page-header p {
  color: var(--muted); font-size: 14px;
  margin-top: 8px; max-width: 480px;
}

/* =============================================
   CARDS & GRID
   ============================================= */
.card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  transition: var(--transition);
}
.card:hover {
  border-color: rgba(255,255,255,0.12);
  background: rgba(255,255,255,0.04);
}
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.grid-3 { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; }
.grid-4 { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; }

/* =============================================
   STAT CARDS
   ============================================= */
.stat-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  position: relative; overflow: hidden;
  animation: fadeUp 0.5s ease both;
}
.stat-card::after {
  content: '';
  position: absolute; top: 0; left: 0; right: 0;
  height: 2px;
}
.stat-card.c1::after { background: var(--accent); }
.stat-card.c2::after { background: var(--accent2); }
.stat-card.c3::after { background: var(--warning); }
.stat-card.c4::after { background: var(--success); }
.stat-label { font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
.stat-value {
  font-family: 'Syne', sans-serif;
  font-size: 36px; font-weight: 800;
  margin: 8px 0 4px;
  letter-spacing: -1px;
}
.stat-icon {
  position: absolute; right: 20px; top: 20px;
  font-size: 28px; opacity: 0.15;
}

/* =============================================
   TABLE
   ============================================= */
.table-wrap {
  border: 1px solid var(--border);
  border-radius: var(--radius);
  overflow: hidden;
  animation: fadeUp 0.5s ease 0.1s both;
}
.table-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 16px 20px;
  background: rgba(255,255,255,0.02);
  border-bottom: 1px solid var(--border);
}
.table-header h3 {
  font-family: 'Syne', sans-serif;
  font-size: 14px; font-weight: 700;
}
.table-count {
  font-size: 11px; padding: 3px 10px;
  background: rgba(232,255,71,0.1);
  color: var(--accent);
  border-radius: 20px;
}
table { width: 100%; border-collapse: collapse; }
thead th {
  padding: 12px 16px;
  font-size: 11px; font-weight: 600;
  letter-spacing: 1px; text-transform: uppercase;
  color: var(--muted);
  background: rgba(255,255,255,0.02);
  text-align: left;
  border-bottom: 1px solid var(--border);
}
tbody tr {
  border-bottom: 1px solid rgba(255,255,255,0.04);
  transition: var(--transition);
}
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: rgba(255,255,255,0.03); }
tbody td {
  padding: 13px 16px;
  font-size: 13px; color: var(--text);
}
tbody td.muted { color: var(--muted); }

/* =============================================
   BADGES
   ============================================= */
.badge {
  display: inline-flex; align-items: center;
  font-size: 11px; font-weight: 600;
  padding: 3px 10px; border-radius: 20px;
  letter-spacing: 0.3px;
}
.badge-entregado { background: rgba(46,213,115,0.12); color: var(--success); }
.badge-enviado   { background: rgba(71,217,255,0.12); color: var(--accent2); }
.badge-pendiente { background: rgba(255,165,2,0.12);  color: var(--warning); }
.badge-cancelado { background: rgba(255,71,87,0.12);  color: var(--danger); }
.badge-stock-ok  { background: rgba(46,213,115,0.12); color: var(--success); }
.badge-stock-low { background: rgba(255,71,87,0.12);  color: var(--danger); }

/* =============================================
   PRODUCT GRID
   ============================================= */
.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.product-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 20px;
  transition: var(--transition);
  animation: fadeUp 0.4s ease both;
  position: relative; overflow: hidden;
}
.product-card:hover {
  border-color: rgba(232,255,71,0.2);
  transform: translateY(-2px);
}
.product-card::before {
  content: '';
  position: absolute; top: -40px; right: -40px;
  width: 100px; height: 100px;
  background: radial-gradient(circle, rgba(232,255,71,0.06) 0%, transparent 70%);
  pointer-events: none;
}
.product-category {
  font-size: 10px; letter-spacing: 1.5px;
  text-transform: uppercase; color: var(--accent);
  margin-bottom: 10px;
}
.product-name {
  font-family: 'Syne', sans-serif;
  font-size: 15px; font-weight: 700;
  margin-bottom: 14px; line-height: 1.3;
}
.product-price {
  font-size: 20px; font-weight: 600;
  color: var(--accent);
  font-family: 'Syne', sans-serif;
}
.product-price small { font-size: 12px; color: var(--muted); font-weight: 400; font-family: 'DM Sans', sans-serif; }
.product-footer {
  display: flex; align-items: center; justify-content: space-between;
  margin-top: 14px; padding-top: 14px;
  border-top: 1px solid var(--border);
}

/* =============================================
   FILTER TABS
   ============================================= */
.filter-tabs {
  display: flex; gap: 8px; flex-wrap: wrap;
  margin-bottom: 24px;
}
.filter-tab {
  padding: 7px 16px; border-radius: 8px;
  font-size: 13px; font-weight: 500;
  border: 1px solid var(--border);
  background: transparent; color: var(--muted);
  cursor: pointer; transition: var(--transition);
}
.filter-tab:hover, .filter-tab.active {
  background: rgba(232,255,71,0.1);
  color: var(--accent);
  border-color: rgba(232,255,71,0.3);
}

/* =============================================
   HOME HERO
   ============================================= */
.hero {
  position: relative; overflow: hidden;
  background: linear-gradient(135deg, rgba(232,255,71,0.04) 0%, rgba(71,217,255,0.03) 100%);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 60px 48px;
  margin-bottom: 32px;
  animation: fadeUp 0.5s ease both;
}
.hero::before {
  content: '';
  position: absolute; top: -80px; right: -80px;
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(232,255,71,0.06) 0%, transparent 70%);
  pointer-events: none;
}
.hero-eyebrow {
  font-size: 11px; letter-spacing: 2px;
  text-transform: uppercase; color: var(--accent);
  margin-bottom: 16px;
}
.hero h1 {
  font-family: 'Syne', sans-serif;
  font-size: clamp(36px, 5vw, 60px);
  font-weight: 800; line-height: 1.05;
  letter-spacing: -2px;
  max-width: 580px;
}
.hero h1 .highlight {
  color: var(--accent);
  position: relative;
}
.hero p {
  font-size: 16px; color: var(--muted);
  max-width: 460px; line-height: 1.6;
  margin-top: 20px;
}
.hero-actions { display: flex; gap: 12px; margin-top: 32px; flex-wrap: wrap; }
.btn-primary {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 12px 24px; border-radius: 10px;
  background: var(--accent); color: var(--bg);
  font-weight: 700; font-size: 14px;
  border: none; cursor: pointer;
  transition: var(--transition);
}
.btn-primary:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(232,255,71,0.25); }
.btn-outline {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 12px 24px; border-radius: 10px;
  border: 1px solid var(--border);
  background: transparent; color: var(--text);
  font-weight: 500; font-size: 14px;
  cursor: pointer; transition: var(--transition);
}
.btn-outline:hover { border-color: rgba(255,255,255,0.2); background: var(--card-bg); }

/* Feature cards on home */
.feature-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 32px; }
.feature-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  animation: fadeUp 0.5s ease both;
}
.feature-icon {
  font-size: 28px; margin-bottom: 14px;
  display: block;
}
.feature-card h3 {
  font-family: 'Syne', sans-serif;
  font-size: 16px; font-weight: 700;
  margin-bottom: 8px;
}
.feature-card p { font-size: 13px; color: var(--muted); line-height: 1.6; }

/* =============================================
   NOSOTROS
   ============================================= */
.team-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; }
.team-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px; text-align: center;
  transition: var(--transition);
  animation: fadeUp 0.4s ease both;
}
.team-card:hover { border-color: rgba(71,217,255,0.3); transform: translateY(-3px); }
.avatar {
  width: 64px; height: 64px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  display: flex; align-items: center; justify-content: center;
  font-family: 'Syne', sans-serif;
  font-size: 22px; font-weight: 800;
  color: var(--bg);
  margin: 0 auto 14px;
}
.team-name { font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700; }
.team-role { font-size: 12px; color: var(--muted); margin-top: 4px; }

/* =============================================
   EVENTOS
   ============================================= */
.event-list { display: flex; flex-direction: column; gap: 12px; }
.event-item {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 20px 24px;
  display: flex; align-items: center; gap: 20px;
  transition: var(--transition);
  animation: fadeUp 0.4s ease both;
}
.event-item:hover { border-color: rgba(232,255,71,0.2); }
.event-date {
  text-align: center; flex-shrink: 0;
  width: 52px;
}
.event-date .day {
  font-family: 'Syne', sans-serif;
  font-size: 28px; font-weight: 800;
  color: var(--accent); line-height: 1;
}
.event-date .month { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
.event-body { flex: 1; }
.event-body h3 { font-family: 'Syne', sans-serif; font-size: 16px; font-weight: 700; }
.event-body p { font-size: 13px; color: var(--muted); margin-top: 4px; }

/* =============================================
   FORM
   ============================================= */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-group.full { grid-column: 1 / -1; }
label { font-size: 12px; font-weight: 600; color: var(--muted); letter-spacing: 0.5px; text-transform: uppercase; }
input[type=text], input[type=email], input[type=tel], select, textarea {
  background: rgba(255,255,255,0.04);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px 14px;
  color: var(--text); font-size: 14px;
  transition: var(--transition);
  outline: none;
}
input:focus, select:focus, textarea:focus {
  border-color: var(--accent);
  background: rgba(232,255,71,0.03);
  box-shadow: 0 0 0 3px rgba(232,255,71,0.08);
}
select option { background: var(--bg2); }
.alert {
  padding: 14px 18px; border-radius: 10px;
  font-size: 14px; margin-bottom: 20px;
  display: flex; align-items: center; gap: 10px;
}
.alert-success { background: rgba(46,213,115,0.1); border: 1px solid rgba(46,213,115,0.3); color: var(--success); }
.alert-error   { background: rgba(255,71,87,0.1);  border: 1px solid rgba(255,71,87,0.3);  color: var(--danger); }

/* =============================================
   SQL QUERY DISPLAY
   ============================================= */
.sql-display {
  background: rgba(0,0,0,0.3);
  border: 1px solid var(--border);
  border-left: 3px solid var(--accent);
  border-radius: var(--radius);
  padding: 16px 20px; margin-bottom: 24px;
  font-family: 'Courier New', monospace;
  font-size: 12px; color: var(--accent2);
  overflow-x: auto; white-space: pre;
  animation: fadeUp 0.4s ease both;
}

/* =============================================
   ANIMATIONS
   ============================================= */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(18px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* =============================================
   RESPONSIVE
   ============================================= */
@media (max-width: 900px) {
  .sidebar { width: 200px; }
  .main { margin-left: 200px; }
  .grid-4, .grid-3, .feature-grid { grid-template-columns: 1fr 1fr; }
  .content { padding: 24px; }
}
@media (max-width: 640px) {
  .sidebar { transform: translateX(-100%); }
  .main { margin-left: 0; }
  .grid-4, .grid-3, .grid-2, .feature-grid { grid-template-columns: 1fr; }
  .hero { padding: 32px 24px; }
  .form-grid { grid-template-columns: 1fr; }
}

/* Admin chart bars */
.mini-bar-wrap { display: flex; align-items: flex-end; gap: 4px; height: 50px; }
.mini-bar {
  flex: 1; border-radius: 4px 4px 0 0;
  background: var(--accent); opacity: 0.7;
  animation: barGrow 0.8s ease both;
}
@keyframes barGrow {
  from { transform: scaleY(0); transform-origin: bottom; }
  to   { transform: scaleY(1); transform-origin: bottom; }
}
</style>
</head>
<body>

<!-- =============================================
     SIDEBAR
     ============================================= -->
<nav class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-mark">
      <span>N</span> NexaStore
    </div>
    <div class="tagline">D'Game Engineers Inc.</div>
  </div>

  <div class="sidebar-nav">
    <div class="nav-label">Principal</div>
    <a href="?section=home"        class="nav-item <?= $section==='home'        ? 'active' : '' ?>"><span class="nav-icon">⬡</span> Home</a>
    <a href="?section=nosotros"    class="nav-item <?= $section==='nosotros'    ? 'active' : '' ?>"><span class="nav-icon">◈</span> Nosotros</a>
    <a href="?section=eventos"     class="nav-item <?= $section==='eventos'     ? 'active' : '' ?>"><span class="nav-icon">◷</span> Eventos</a>

    <div class="nav-label">Catálogo</div>
    <a href="?section=productos"   class="nav-item <?= $section==='productos'   ? 'active' : '' ?>"><span class="nav-icon">▣</span> Productos</a>
    <a href="?section=proveedores" class="nav-item <?= $section==='proveedores' ? 'active' : '' ?>"><span class="nav-icon">⬨</span> Proveedores</a>

    <div class="nav-label">Gestión</div>
    <a href="?section=clientes"    class="nav-item <?= $section==='clientes'    ? 'active' : '' ?>"><span class="nav-icon">◉</span> Clientes</a>
    <a href="?section=pedidos"     class="nav-item <?= $section==='pedidos'     ? 'active' : '' ?>"><span class="nav-icon">⬡</span> Pedidos</a>
    <a href="?section=inscribete"  class="nav-item <?= $section==='inscribete'  ? 'active' : '' ?>"><span class="nav-icon">✦</span> Inscríbete</a>

    <div class="nav-label">Sistema</div>
    <a href="?section=admin"       class="nav-item <?= $section==='admin'       ? 'active' : '' ?>"><span class="nav-icon">⬡</span> Admin</a>
  </div>

  <div class="sidebar-footer">
    <span class="status-dot"></span>
    <?= $conn === null ? '<span style="color:var(--danger)">BD Desconectada</span>' : 'Sistema operativo' ?>
  </div>
</nav>

<!-- =============================================
     TOPBAR
     ============================================= -->
<div class="main">
<div class="topbar">
  <div class="topbar-title">
    <?php
    $titles = [
      'home'=>'Dashboard Principal','nosotros'=>'Sobre Nosotros','eventos'=>'Próximos Eventos',
      'productos'=>'Catálogo de Productos','proveedores'=>'Stock Crítico',
      'clientes'=>'Gestión de Clientes','pedidos'=>'Historial de Pedidos',
      'inscribete'=>'Registro de Cliente','admin'=>'Panel Administrativo'
    ];
    echo $titles[$section] ?? 'NexaStore';
    ?>
  </div>
  <div class="topbar-right">
    <?php if(getConn()): ?>
      <span class="db-badge">● BD Conectada — tienda_db</span>
    <?php else: ?>
      <span class="db-badge error">✕ BD Desconectada</span>
    <?php endif; ?>
  </div>
</div>

<!-- =============================================
     CONTENT
     ============================================= -->
<div class="content">

<?php /* ==================== HOME ==================== */ ?>
<?php if($section === 'home'): ?>
<div class="hero">
  <div class="hero-eyebrow">▸ Bienvenido al sistema</div>
  <h1>La tienda del<br><span class="highlight">futuro digital</span><br>está aquí.</h1>
  <p>NexaStore es la plataforma de gestión comercial de D'Game Engineers Inc. Administra clientes, productos, pedidos y más desde un solo panel.</p>
  <div class="hero-actions">
    <a href="?section=productos" class="btn-primary">Ver Productos →</a>
    <a href="?section=inscribete" class="btn-outline">Registrarse</a>
  </div>
</div>

<div class="feature-grid">
  <div class="feature-card" style="animation-delay:.05s">
    <span class="feature-icon">🖥️</span>
    <h3>Tecnología Premium</h3>
    <p>Laptops, monitores, periféricos y componentes de las mejores marcas del mercado.</p>
  </div>
  <div class="feature-card" style="animation-delay:.1s">
    <span class="feature-icon">🚀</span>
    <h3>Envíos Rápidos</h3>
    <p>Despachos en 24–48 horas a todo el país con trazabilidad en tiempo real.</p>
  </div>
  <div class="feature-card" style="animation-delay:.15s">
    <span class="feature-icon">🛡️</span>
    <h3>Garantía Total</h3>
    <p>Todos los productos con garantía de fábrica y soporte técnico especializado.</p>
  </div>
</div>

<?php /* ==================== NOSOTROS ==================== */ ?>
<?php elseif($section === 'nosotros'): ?>
<div class="page-header">
  <h1>Quiénes <em>somos</em></h1>
  <p>D'Game Engineers Inc. es una empresa líder en tecnología y equipos para gaming, fundada con el propósito de democratizar el acceso a hardware de calidad en Colombia.</p>
</div>

<div class="grid-2" style="margin-bottom:32px">
  <div class="card">
    <h3 style="font-family:'Syne',sans-serif;font-size:18px;font-weight:800;margin-bottom:12px;color:var(--accent)">Nuestra Misión</h3>
    <p style="color:var(--muted);line-height:1.8;font-size:14px">Proveer soluciones tecnológicas de alta calidad a gamer, profesionales y empresas, con un servicio excepcional y precios competitivos que transformen la experiencia digital de nuestros clientes.</p>
  </div>
  <div class="card">
    <h3 style="font-family:'Syne',sans-serif;font-size:18px;font-weight:800;margin-bottom:12px;color:var(--accent2)">Nuestra Visión</h3>
    <p style="color:var(--muted);line-height:1.8;font-size:14px">Ser para 2030 la plataforma de tecnología gaming más reconocida de Latinoamérica, con presencia en 10 países y una comunidad de más de 500.000 clientes activos.</p>
  </div>
</div>

<div class="page-header" style="margin-bottom:20px"><h1 style="font-size:22px">Nuestro <em>Equipo</em></h1></div>
<div class="team-grid">
  <?php
  $team = [
    ['iniciales'=>'DR','nombre'=>'Diego Ramírez','rol'=>'CEO & Fundador'],
    ['iniciales'=>'VG','nombre'=>'Valeria Gómez','rol'=>'CTO'],
    ['iniciales'=>'AC','nombre'=>'Andrés Castro','rol'=>'Jefe de Ventas'],
    ['iniciales'=>'LM','nombre'=>'Laura Moreno','rol'=>'Diseño UX'],
    ['iniciales'=>'JP','nombre'=>'Julián Pinto','rol'=>'Backend Dev'],
    ['iniciales'=>'SM','nombre'=>'Sara Mejía','rol'=>'Logística'],
  ];
  foreach($team as $i=>$m): ?>
  <div class="team-card" style="animation-delay:<?=$i*0.07?>s">
    <div class="avatar"><?=$m['iniciales']?></div>
    <div class="team-name"><?=$m['nombre']?></div>
    <div class="team-role"><?=$m['rol']?></div>
  </div>
  <?php endforeach; ?>
</div>

<?php /* ==================== EVENTOS ==================== */ ?>
<?php elseif($section === 'eventos'): ?>
<div class="page-header">
  <h1>Próximos <em>Eventos</em></h1>
  <p>Torneos, lanzamientos y exposiciones tech organizadas por NexaStore.</p>
</div>
<div class="event-list">
  <?php
  $eventos = [
    ['dia'=>'15','mes'=>'Ago','titulo'=>'LAN Party Bucaramanga 2025','desc'=>'Torneo multijugador — Sede Centro de Convenciones Bucaramanga','cat'=>'Torneo'],
    ['dia'=>'03','mes'=>'Sep','titulo'=>'Tech Expo Colombia','desc'=>'Exposición de nuevos equipos y periféricos — 200 stands','cat'=>'Exposición'],
    ['dia'=>'20','mes'=>'Sep','titulo'=>'Gaming Night Medellín','desc'=>'Noche de gaming y networking para la comunidad','cat'=>'Comunidad'],
    ['dia'=>'10','mes'=>'Oct','titulo'=>'Lanzamiento RTX 5090','desc'=>'Presentación oficial + demo en vivo de la nueva GPU','cat'=>'Lanzamiento'],
    ['dia'=>'28','mes'=>'Oct','titulo'=>'Hackathon Hardware 2025','desc'=>'Reto de 24 horas para desarrolladores y entusiastas','cat'=>'Hackathon'],
  ];
  foreach($eventos as $i=>$e): ?>
  <div class="event-item" style="animation-delay:<?=$i*0.08?>s">
    <div class="event-date">
      <div class="day"><?=$e['dia']?></div>
      <div class="month"><?=$e['mes']?></div>
    </div>
    <div class="event-body">
      <h3><?=$e['titulo']?></h3>
      <p><?=$e['desc']?></p>
    </div>
    <span class="badge badge-enviado"><?=$e['cat']?></span>
  </div>
  <?php endforeach; ?>
</div>

<?php /* ==================== PRODUCTOS (CONSULTA 1) ==================== */ ?>
<?php elseif($section === 'productos'): ?>
<div class="page-header">
  <h1>Catálogo de <em>Productos</em></h1>
  <p>Filtra por categoría o explora toda la oferta disponible.</p>
</div>

<?php if(!empty($query_sql)): ?>
<div class="sql-display">-- CONSULTA 1: Productos por categoría
<?= htmlspecialchars($query_sql) ?></div>
<?php endif; ?>

<div class="filter-tabs">
  <a href="?section=productos" class="filter-tab <?= !isset($_GET['cat']) ? 'active' : '' ?>">Todos</a>
  <?php foreach(($categorias??[]) as $c): ?>
  <a href="?section=productos&cat=<?=urlencode($c)?>" class="filter-tab <?= (isset($_GET['cat'])&&$_GET['cat']===$c)?'active':'' ?>"><?=$c?></a>
  <?php endforeach; ?>
</div>

<div class="product-grid">
  <?php foreach($data as $i=>$p): ?>
  <div class="product-card" style="animation-delay:<?=$i*0.06?>s">
    <div class="product-category"><?= htmlspecialchars($p['categoria']) ?></div>
    <div class="product-name"><?= htmlspecialchars($p['nombre']) ?></div>
    <div class="product-footer">
      <div>
        <div class="product-price">$<?= number_format($p['precio'],0,',','.') ?> <small>COP</small></div>
      </div>
      <span class="badge <?= $p['stock']>20?'badge-stock-ok':'badge-stock-low' ?>">
        <?= $p['stock'] ?> uds
      </span>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if(empty($data)): ?>
  <p style="color:var(--muted);padding:20px;grid-column:1/-1">No hay productos en esta categoría.</p>
  <?php endif; ?>
</div>

<?php /* ==================== PROVEEDORES / STOCK BAJO (CONSULTA 3) ==================== */ ?>
<?php elseif($section === 'proveedores'): ?>
<div class="page-header">
  <h1>Alerta de <em>Stock Bajo</em></h1>
  <p>Productos con 20 unidades o menos que requieren reabastecimiento urgente.</p>
</div>

<div class="sql-display">-- CONSULTA 3: Productos con stock bajo (≤ 20 unidades)
<?= htmlspecialchars($query_sql) ?></div>

<div class="table-wrap">
  <div class="table-header">
    <h3>Productos Críticos</h3>
    <span class="table-count"><?= count($data) ?> productos</span>
  </div>
  <table>
    <thead>
      <tr>
        <th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock Actual</th><th>Estado</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($data as $p): ?>
      <tr>
        <td><?= htmlspecialchars($p['nombre']) ?></td>
        <td class="muted"><?= htmlspecialchars($p['categoria']) ?></td>
        <td>$<?= number_format($p['precio'],0,',','.') ?></td>
        <td><strong><?= $p['stock'] ?></strong></td>
        <td>
          <span class="badge <?= $p['stock']<=10?'badge-cancelado':'badge-pendiente' ?>">
            <?= $p['stock']<=10?'⚠ Crítico':'Bajo' ?>
          </span>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php /* ==================== CLIENTES (CONSULTA implícita) ==================== */ ?>
<?php elseif($section === 'clientes'): ?>
<div class="page-header">
  <h1>Gestión de <em>Clientes</em></h1>
  <p>Todos los clientes registrados en la base de datos.</p>
</div>

<div class="sql-display">-- Clientes registrados
SELECT id_cliente, nombre, email, telefono, ciudad, fecha_registro
FROM clientes ORDER BY fecha_registro DESC</div>

<div class="table-wrap">
  <div class="table-header">
    <h3>Clientes</h3>
    <span class="table-count"><?= count($data) ?> registros</span>
  </div>
  <table>
    <thead>
      <tr><th>#</th><th>Nombre</th><th>Email</th><th>Teléfono</th><th>Ciudad</th><th>Registro</th></tr>
    </thead>
    <tbody>
      <?php foreach($data as $c): ?>
      <tr>
        <td class="muted"><?= $c['id_cliente'] ?></td>
        <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
        <td class="muted"><?= htmlspecialchars($c['email']) ?></td>
        <td class="muted"><?= htmlspecialchars($c['telefono']) ?></td>
        <td><?= htmlspecialchars($c['ciudad']) ?></td>
        <td class="muted"><?= $c['fecha_registro'] ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php /* ==================== PEDIDOS (CONSULTA 2) ==================== */ ?>
<?php elseif($section === 'pedidos'): ?>
<div class="page-header">
  <h1>Historial de <em>Pedidos</em></h1>
  <p>Vista completa de todos los pedidos con su respectivo cliente y estado.</p>
</div>

<div class="sql-display">-- CONSULTA 2: Pedidos con detalle por cliente
<?= htmlspecialchars($query_sql) ?></div>

<div class="table-wrap">
  <div class="table-header">
    <h3>Todos los Pedidos</h3>
    <span class="table-count"><?= count($data) ?> pedidos</span>
  </div>
  <table>
    <thead>
      <tr><th>#Pedido</th><th>Cliente</th><th>Ciudad</th><th>Fecha</th><th>Total</th><th>Estado</th></tr>
    </thead>
    <tbody>
      <?php foreach($data as $p): ?>
      <tr>
        <td class="muted">#<?= str_pad($p['id_pedido'],4,'0',STR_PAD_LEFT) ?></td>
        <td><strong><?= htmlspecialchars($p['cliente']) ?></strong></td>
        <td class="muted"><?= htmlspecialchars($p['ciudad']) ?></td>
        <td class="muted"><?= $p['fecha'] ?></td>
        <td><strong>$<?= number_format($p['total'],0,',','.') ?></strong></td>
        <td><span class="badge badge-<?= $p['estado'] ?>"><?= ucfirst($p['estado']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php /* ==================== INSCRÍBETE ==================== */ ?>
<?php elseif($section === 'inscribete'): ?>
<div class="page-header">
  <h1>Únete a <em>NexaStore</em></h1>
  <p>Regístrate como cliente y accede a promociones exclusivas.</p>
</div>

<?php if(isset($msg)): ?>
  <?php if($msg==='success'): ?>
  <div class="alert alert-success">✓ ¡Registro exitoso! Bienvenido a NexaStore.</div>
  <?php else: ?>
  <div class="alert alert-error">✕ Error al registrar. El correo puede estar en uso.</div>
  <?php endif; ?>
<?php endif; ?>

<div class="card" style="max-width:680px">
  <h3 style="font-family:'Syne',sans-serif;font-weight:800;margin-bottom:24px">Formulario de Registro</h3>
  <form method="POST" action="?section=inscribete">
    <div class="form-grid">
      <div class="form-group">
        <label>Nombre completo *</label>
        <input type="text" name="nombre" placeholder="Ej: Ana Torres" required>
      </div>
      <div class="form-group">
        <label>Correo electrónico *</label>
        <input type="email" name="email" placeholder="correo@ejemplo.com" required>
      </div>
      <div class="form-group">
        <label>Teléfono</label>
        <input type="tel" name="telefono" placeholder="310-000-0000">
      </div>
      <div class="form-group">
        <label>Ciudad</label>
        <select name="ciudad">
          <option value="">Selecciona...</option>
          <?php foreach(['Bogotá','Medellín','Cali','Barranquilla','Bucaramanga','Cartagena','Pereira','Manizales','Otra'] as $c): ?>
          <option><?=$c?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="margin-top:24px">
      <button type="submit" class="btn-primary" style="width:100%;justify-content:center;padding:14px">
        Crear cuenta →
      </button>
    </div>
  </form>
</div>

<?php /* ==================== ADMIN ==================== */ ?>
<?php elseif($section === 'admin'): ?>
<div class="page-header">
  <h1>Panel <em>Admin</em></h1>
  <p>Resumen ejecutivo del sistema NexaStore.</p>
</div>

<div class="grid-4" style="margin-bottom:32px">
  <div class="stat-card c1" style="animation-delay:.0s">
    <span class="stat-icon">◉</span>
    <div class="stat-label">Clientes</div>
    <div class="stat-value"><?= $stats['clientes'] ?? 0 ?></div>
  </div>
  <div class="stat-card c2" style="animation-delay:.08s">
    <span class="stat-icon">▣</span>
    <div class="stat-label">Productos</div>
    <div class="stat-value"><?= $stats['productos'] ?? 0 ?></div>
  </div>
  <div class="stat-card c3" style="animation-delay:.16s">
    <span class="stat-icon">⬡</span>
    <div class="stat-label">Pedidos</div>
    <div class="stat-value"><?= $stats['pedidos'] ?? 0 ?></div>
  </div>
  <div class="stat-card c4" style="animation-delay:.24s">
    <span class="stat-icon">$</span>
    <div class="stat-label">Ingresos</div>
    <div class="stat-value" style="font-size:24px">$<?= number_format(($stats['ingresos']??0)/1000000,1) ?>M</div>
  </div>
</div>

<div class="table-wrap">
  <div class="table-header">
    <h3>Últimos 5 Pedidos</h3>
    <a href="?section=pedidos" style="font-size:12px;color:var(--accent)">Ver todos →</a>
  </div>
  <table>
    <thead>
      <tr><th>#</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th></tr>
    </thead>
    <tbody>
      <?php foreach($data as $p): ?>
      <tr>
        <td class="muted">#<?= str_pad($p['id_pedido'],4,'0',STR_PAD_LEFT) ?></td>
        <td><?= htmlspecialchars($p['nombre']) ?></td>
        <td class="muted"><?= $p['fecha'] ?></td>
        <td><strong>$<?= number_format($p['total'],0,',','.') ?></strong></td>
        <td><span class="badge badge-<?= $p['estado'] ?>"><?= ucfirst($p['estado']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php endif; ?>

</div><!-- /content -->
</div><!-- /main -->
</body>
</html>
