<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: loginguindales.php"); exit(); }
$conn = new mysqli("localhost","u188616411_selva","Selva_club12","u188616411_selva");
if ($conn->connect_error) die("Error: ".$conn->connect_error);
$conn->set_charset("utf8");
function puedeVerTodo(){return isset($_SESSION['puede_ver_todo'])&&$_SESSION['puede_ver_todo']===true;}
function obtenerFiltroAsesor($conn){if(puedeVerTodo())return "";if(isset($_SESSION['asesor_nombre'])){$n=$conn->real_escape_string($_SESSION['asesor_nombre']);return " AND c.asesor='$n'";}return "";}
$rol=isset($_SESSION['rol'])?$_SESSION['rol']:'asesor';
$puede_ver_todo=in_array($rol,['gerencia','dueño','admin','administracion']);
$_SESSION['puede_ver_todo']=$puede_ver_todo;
if(!isset($_SESSION['asesor_nombre']))$_SESSION['asesor_nombre']=isset($_SESSION['responsable_nombre'])?$_SESSION['responsable_nombre']:$_SESSION['nombre'];
$anio_actual=isset($_GET['anio'])?(int)$_GET['anio']:(int)date('Y');
$filtro_estado=isset($_GET['estado'])?$_GET['estado']:'todos';
$busqueda=isset($_GET['buscar'])?trim($_GET['buscar']):'';
$filtroAsesor=obtenerFiltroAsesor($conn);
$sqlClientes="SELECT c.id,c.nombres,c.apellidos,c.dni,c.manzana,c.lote,c.precio_lote,c.cuota_mensual,c.total_pagado,c.precio_restante,c.estado,c.numero_cuotas,c.asesor,COALESCE(c.telefono,'') AS celular,ROUND((c.total_pagado/NULLIF(c.precio_lote,0))*100,1) AS porcentaje_pagado FROM clientes c WHERE 1=1 $filtroAsesor";
if($filtro_estado!=='todos'){$fe=$conn->real_escape_string($filtro_estado);$sqlClientes.=" AND c.estado='$fe'";}
if(!empty($busqueda)){$b=$conn->real_escape_string($busqueda);$sqlClientes.=" AND (c.nombres LIKE '%$b%' OR c.apellidos LIKE '%$b%' OR c.dni LIKE '%$b%' OR c.manzana LIKE '%$b%' OR c.lote LIKE '%$b%' OR c.telefono LIKE '%$b%')";}
$sqlClientes.=" ORDER BY c.apellidos ASC,c.nombres ASC";
$resultClientes=$conn->query($sqlClientes);
$clientes=[];
while($row=$resultClientes->fetch_assoc())$clientes[]=$row;
$meses=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
$meses_completos=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$pagos_por_cliente=[];
foreach($clientes as $cliente){
    $cid=$cliente['id'];
    $stmt=$conn->prepare("SELECT MONTH(fecha_pago) AS mes,SUM(monto) AS total_mes,COUNT(*) AS num_pagos,GROUP_CONCAT(estado SEPARATOR ',') AS estados FROM pagos WHERE cliente_lote_id=? AND YEAR(fecha_pago)=? GROUP BY MONTH(fecha_pago) ORDER BY mes ASC");
    $stmt->bind_param("ii",$cid,$anio_actual);$stmt->execute();$res=$stmt->get_result();
    $pagos_mes=array_fill(1,12,null);
    while($p=$res->fetch_assoc())$pagos_mes[(int)$p['mes']]=$p;
    $pagos_por_cliente[$cid]=$pagos_mes;$stmt->close();
}
$mes_actual=(int)date('n');$anio_hoy=(int)date('Y');
$total_clientes=count($clientes);
$total_pagado_global=array_sum(array_column($clientes,'total_pagado'));
$total_esperado_global=array_sum(array_column($clientes,'precio_lote'));
$porcentaje_global=$total_esperado_global>0?round(($total_pagado_global/$total_esperado_global)*100,1):0;
$clientes_al_dia=0;$clientes_atrasados=0;
foreach($clientes as $c){
    $terminado=in_array(strtolower($c['estado']),['pagado','contado']);
    if($terminado)continue;
    if(!empty($pagos_por_cliente[$c['id']][$mes_actual]))$clientes_al_dia++;
    else $clientes_atrasados++;
}
$meses_transcurridos=($anio_actual===$anio_hoy)?$mes_actual:12;
$cuotas_esperadas_anio=0;$cuotas_pagadas_anio=0;$monto_esperado_anio=0;$monto_cobrado_anio=0;
$totales_mes=array_fill(1,12,0);$count_pagados_mes=array_fill(1,12,0);$total_anio_global=0;
foreach($clientes as $c){
    $terminado=in_array(strtolower($c['estado']),['pagado','contado']);
    for($m=1;$m<=12;$m++){
        $pago=$pagos_por_cliente[$c['id']][$m]??null;
        if($pago){$totales_mes[$m]+=$pago['total_mes'];$count_pagados_mes[$m]++;$monto_cobrado_anio+=$pago['total_mes'];$total_anio_global+=$pago['total_mes'];if(!$terminado&&$c['cuota_mensual']>0)$cuotas_pagadas_anio++;}
        if(!$terminado&&$c['cuota_mensual']>0&&$m<=$meses_transcurridos){$cuotas_esperadas_anio++;$monto_esperado_anio+=$c['cuota_mensual'];}
    }
}
$cuotas_por_cobrar=max(0,$cuotas_esperadas_anio-$cuotas_pagadas_anio);
$monto_por_cobrar=max(0,$monto_esperado_anio-$monto_cobrado_anio);
$pct_cobro=$cuotas_esperadas_anio>0?round(($cuotas_pagadas_anio/$cuotas_esperadas_anio)*100,1):0;
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vista de Cuotas &middot; LEON INMOBILIARIA</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<style>
:root{
  --ink:#0d1117;--ink-2:#1e2a3a;--ink-3:#2d3748;
  --surface:#f4f5f9;--surface-2:#eaecf4;--border:#d8dce8;
  --accent:#3b5bdb;--accent-2:#364fc7;--accent-glow:rgba(59,91,219,.14);
  --green:#0ca678;--green-light:#c3fae8;
  --red:#e03131;--red-light:#ffe3e3;
  --yellow:#e67700;--yellow-light:#fff3bf;
  --gray:#868e96;
  --radius:12px;--radius-sm:7px;
  --shadow:0 2px 16px rgba(13,17,23,.07);
  --shadow-md:0 6px 28px rgba(13,17,23,.11);
  --font-head:'Playfair Display',Georgia,serif;
  --font-body:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font-body);background:var(--surface);color:var(--ink);min-height:100vh;padding-top:64px;font-size:14px;-webkit-font-smoothing:antialiased}
.topbar{position:fixed;top:0;left:0;right:0;height:64px;background:#fff;border-bottom:1px solid var(--border);z-index:1000;display:flex;align-items:center;padding:0 24px;gap:12px;box-shadow:0 1px 8px rgba(13,17,23,.06)}
.topbar-logo{font-family:var(--font-head);font-size:16px;font-weight:700;color:var(--ink);text-decoration:none;display:flex;align-items:center;gap:8px}
.topbar-logo img{height:30px}
.topbar-sep{width:1px;height:26px;background:var(--border)}
.topbar-nav{display:flex;gap:2px;flex:1;flex-wrap:wrap}
.topbar-nav a{font-size:13px;font-weight:500;color:var(--ink-3);text-decoration:none;padding:6px 11px;border-radius:var(--radius-sm);transition:all .15s;display:flex;align-items:center;gap:5px}
.topbar-nav a:hover{background:var(--surface-2);color:var(--accent)}
.topbar-nav a.active{background:var(--accent-glow);color:var(--accent);font-weight:600}
.topbar-user{margin-left:auto;display:flex;align-items:center;gap:8px}
.user-badge{background:var(--surface-2);border:1px solid var(--border);border-radius:20px;padding:4px 12px;font-size:12px;font-weight:600;color:var(--ink-3)}
.page{max-width:1700px;margin:0 auto;padding:24px 20px 60px}
.page-header{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px}
.page-title{font-family:var(--font-head);font-size:28px;font-weight:700;color:var(--ink);letter-spacing:-.4px;line-height:1.15}
.page-title span{display:block;font-size:13px;font-weight:400;font-family:var(--font-body);color:var(--gray);margin-top:3px;font-style:italic}
.year-nav{display:flex;align-items:center;gap:4px;background:var(--surface-2);border:1px solid var(--border);border-radius:var(--radius-sm);padding:3px}
.year-btn{width:28px;height:28px;display:flex;align-items:center;justify-content:center;background:transparent;border:none;border-radius:5px;cursor:pointer;color:var(--ink-3);font-size:12px;transition:all .15s;text-decoration:none}
.year-btn:hover{background:white;color:var(--accent)}
.year-label{font-family:var(--font-head);font-size:15px;font-weight:700;color:var(--ink);min-width:42px;text-align:center}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:13px}
.stat-card{background:white;border:1px solid var(--border);border-radius:var(--radius);padding:18px 20px;position:relative;overflow:hidden;transition:all .2s}
.stat-card::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--grad)}
.stat-card:nth-child(1){--grad:linear-gradient(90deg,#3b5bdb,#7048e8)}
.stat-card:nth-child(2){--grad:linear-gradient(90deg,#0ca678,#12b886)}
.stat-card:nth-child(3){--grad:linear-gradient(90deg,#e67700,#f59f00)}
.stat-card:nth-child(4){--grad:linear-gradient(90deg,#c2255c,#e64980)}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
.stat-label{font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.9px;color:var(--gray);margin-bottom:7px}
.stat-value{font-family:var(--font-head);font-size:26px;font-weight:700;color:var(--ink);line-height:1}
.stat-sub{font-size:11.5px;color:var(--gray);margin-top:5px}
.dashboard-cuotas{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:13px}
.dash-card{background:white;border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;display:flex;flex-direction:column;gap:9px}
.dash-card-title{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--gray);display:flex;align-items:center;gap:6px}
.dash-card-main{display:flex;align-items:center;gap:12px}
.dash-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.dash-icon.green{background:var(--green-light);color:var(--green)}
.dash-icon.red{background:var(--red-light);color:var(--red)}
.dash-icon.blue{background:#dbe4ff;color:#3b5bdb}
.dash-numbers{flex:1}
.dash-big{font-family:var(--font-head);font-size:24px;font-weight:700;line-height:1}
.dash-big.green{color:var(--green)}.dash-big.red{color:var(--red)}.dash-big.blue{color:#3b5bdb}
.dash-sub{font-size:11.5px;color:var(--gray);margin-top:2px}
.dash-progress-track{height:6px;background:var(--surface-2);border-radius:3px;overflow:hidden}
.dash-progress-fill{height:100%;border-radius:3px;transition:width .7s cubic-bezier(.4,0,.2,1)}
.meses-chart-wrap{background:white;border:1px solid var(--border);border-radius:var(--radius);padding:16px 20px;margin-bottom:13px}
.meses-chart-title{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.7px;color:var(--gray);margin-bottom:12px;display:flex;align-items:center;gap:7px}
.meses-chart{display:grid;grid-template-columns:repeat(12,1fr);gap:5px;align-items:end}
.mes-bar-wrap{display:flex;flex-direction:column;align-items:center;gap:3px}
.mes-bar-container{width:100%;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:76px}
.mes-bar{width:100%;border-radius:5px 5px 0 0;min-height:4px;transition:height .55s cubic-bezier(.4,0,.2,1);position:relative;cursor:default}
.mes-bar.has-data{background:linear-gradient(180deg,#4c6ef5,#364fc7)}
.mes-bar.no-data{background:var(--surface-2)}
.mes-bar.current-bar{background:linear-gradient(180deg,#12b886,#0ca678)}
.mes-bar:hover::after{content:attr(data-tip);position:absolute;bottom:calc(100% + 5px);left:50%;transform:translateX(-50%);background:var(--ink);color:white;font-size:11px;font-weight:500;padding:4px 8px;border-radius:5px;white-space:nowrap;z-index:50}
.mes-bar-label{font-size:10px;font-weight:600;color:var(--gray);text-align:center}
.mes-bar-label.current-label{color:var(--accent);font-weight:700}
.mes-bar-amount{font-size:9px;font-weight:600;color:var(--ink-3);text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.filters-bar{background:white;border:1px solid var(--border);border-radius:var(--radius);padding:12px 16px;margin-bottom:15px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.filter-group{display:flex;align-items:center;gap:6px;flex:1;min-width:150px}
.filter-group label{font-size:11px;font-weight:700;color:var(--gray);white-space:nowrap;text-transform:uppercase;letter-spacing:.6px}
.filter-input{border:1px solid var(--border);background:var(--surface);border-radius:var(--radius-sm);padding:7px 11px;font-family:var(--font-body);font-size:13px;color:var(--ink);outline:none;transition:all .15s;flex:1}
.filter-input:focus{border-color:var(--accent);background:white;box-shadow:0 0 0 3px var(--accent-glow)}
.btn-filter{padding:7px 16px;background:var(--accent);color:white;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;display:flex;align-items:center;gap:5px;white-space:nowrap}
.btn-filter:hover{background:var(--accent-2);transform:translateY(-1px)}
.btn-reset{padding:7px 13px;background:var(--surface-2);color:var(--ink-3);border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;font-weight:500;cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;gap:5px}
.btn-reset:hover{background:white;color:var(--ink)}
.table-wrap{background:white;border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-scroll{overflow-x:auto;overflow-y:visible}
.cuotas-table{width:100%;border-collapse:collapse;font-size:13px;font-family:var(--font-body)}
/* STICKY HEADER - top:64px exacto = altura topbar, SIN tapar primer cliente */
.cuotas-table thead th{background:#1e2a3a;color:rgba(255,255,255,.88);font-family:var(--font-body);font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.8px;padding:12px 10px;text-align:left;border-right:1px solid rgba(255,255,255,.07);white-space:nowrap;position:sticky;top:2px;z-index:10}
.cuotas-table thead th.col-sticky{position:sticky;left:0;background:#111827;z-index:20}
.cuotas-table thead th.mes-head{text-align:center;min-width:66px;padding:10px 3px}
.cuotas-table thead th.mes-head.current-month{background:rgba(59,91,219,.28);color:#a5b4fc!important}
.cuotas-table tbody tr{border-bottom:1px solid var(--surface-2);transition:background .1s}
.cuotas-table tbody tr:hover{background:rgba(59,91,219,.03)}
.cuotas-table tbody tr:last-child{border-bottom:none}
td.col-cliente{position:sticky;left:0;background:white;z-index:5;border-right:1px solid var(--surface-2);padding:12px 14px;min-width:210px}
.cuotas-table tbody tr:hover td.col-cliente{background:rgba(59,91,219,.03)}
.client-cell{display:flex;flex-direction:column;gap:2px}
.client-name{font-weight:600;font-size:13px;color:var(--ink);line-height:1.25}
.client-meta{font-size:11px;color:var(--gray);display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:1px}
.client-lote{background:var(--surface-2);border-radius:4px;padding:1px 6px;font-weight:700;color:var(--ink-3);font-size:10.5px}
.client-phone{display:flex;align-items:center;gap:3px;font-size:11px;color:#3b5bdb;font-weight:600;text-decoration:none;margin-top:2px}
.client-phone:hover{text-decoration:underline}
.progress-col{padding:11px 13px;min-width:178px;border-right:1px solid var(--surface-2)}
.progress-wrapper{display:flex;flex-direction:column;gap:4px}
.progress-track{height:5px;background:var(--surface-2);border-radius:3px;overflow:hidden}
.progress-fill{height:100%;border-radius:3px;transition:width .55s cubic-bezier(.4,0,.2,1)}
.progress-numbers{display:flex;justify-content:space-between;align-items:center}
.progress-pct{font-family:var(--font-head);font-size:13px;font-weight:700}
.progress-amounts{font-size:10px;color:var(--gray);text-align:right;line-height:1.45}
.pct-low{color:var(--red)}.pct-mid{color:var(--yellow)}.pct-high{color:var(--green)}
.fill-low{background:linear-gradient(90deg,#e03131,#f03e3e)}
.fill-mid{background:linear-gradient(90deg,#e67700,#f59f00)}
.fill-high{background:linear-gradient(90deg,#0ca678,#12b886)}
.estado-badge{display:inline-block;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.3px}
.estado-pagado{background:var(--green-light);color:#087f5b}
.estado-financiamiento,.estado-financiado{background:#dbe4ff;color:#3b5bdb}
.estado-reservado{background:var(--yellow-light);color:#7c4a00}
.estado-contado{background:#c0eb75;color:#2b8a3e}
.estado-default{background:var(--surface-2);color:var(--ink-3)}
.mes-cell{text-align:center;padding:8px 3px;border-right:1px solid var(--surface-2);vertical-align:middle}
.mes-dot-wrap{position:relative;display:flex;flex-direction:column;align-items:center;gap:2px}
.mes-dot{width:32px;height:32px;border-radius:50%;margin:0 auto;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;transition:all .18s;cursor:default}
.mes-dot.pagado{background:var(--green);color:white;box-shadow:0 2px 7px rgba(12,166,120,.35)}
.mes-dot.futuro{background:var(--surface-2);color:var(--gray);border:1.5px dashed var(--border)}
.mes-dot.no-aplica{background:transparent;color:var(--border);font-size:11px}
.mes-dot.hoy-mes{outline:2.5px solid var(--accent);outline-offset:2px}
.mes-dot:hover{transform:scale(1.14)}
.mes-monto{font-size:8.5px;font-weight:700;color:var(--ink-3);text-align:center;line-height:1.1;white-space:nowrap}
.tooltip-custom{position:absolute;bottom:calc(100% + 7px);left:50%;transform:translateX(-50%);background:#111827;color:white;font-size:11px;font-weight:500;padding:5px 9px;border-radius:6px;white-space:nowrap;pointer-events:none;opacity:0;transition:opacity .15s;z-index:200}
.tooltip-custom::after{content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);border:4px solid transparent;border-top-color:#111827}
.mes-dot-wrap:hover .tooltip-custom{opacity:1}
.legend{display:flex;gap:16px;padding:12px 18px;border-top:1px solid var(--surface-2);background:var(--surface);align-items:center;flex-wrap:wrap}
.legend-item{display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--gray);font-weight:500}
.legend-dot{width:11px;height:11px;border-radius:50%}
.summary-row td{background:var(--surface-2)!important;font-weight:700;border-top:2px solid var(--border)}
.empty-state{text-align:center;padding:70px 20px;color:var(--gray)}
.empty-state i{font-size:40px;opacity:.3;display:block;margin-bottom:12px}
.empty-state h3{font-family:var(--font-head);font-size:20px;color:var(--ink-3);margin-bottom:6px}
@keyframes fadeUp{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
.stat-card{animation:fadeUp .35s ease both}
.stat-card:nth-child(1){animation-delay:.04s}.stat-card:nth-child(2){animation-delay:.08s}
.stat-card:nth-child(3){animation-delay:.12s}.stat-card:nth-child(4){animation-delay:.16s}
.dashboard-cuotas{animation:fadeUp .4s .14s ease both}
.meses-chart-wrap{animation:fadeUp .4s .19s ease both}
.table-wrap{animation:fadeUp .45s .22s ease both}
mark{background:rgba(59,91,219,.18);color:var(--accent);border-radius:2px;padding:0 2px}
@media(max-width:900px){.stats-row,.dashboard-cuotas{grid-template-columns:1fr 1fr}.topbar-nav{display:none}.meses-chart{grid-template-columns:repeat(6,1fr)}}
@media(max-width:600px){.stats-row,.dashboard-cuotas{grid-template-columns:1fr}.page{padding:14px 10px}}
</style>
</head>
<body>
<header class="topbar">
  <a href="loginguindales.php" class="topbar-logo">
    <img src="LOGO-LEON.png" alt="LEON" onerror="this.style.display='none'"> LEON
  </a>
  <div class="topbar-sep"></div>
  <nav class="topbar-nav">
    <a href="selvadash.php"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a href="selvalotes.php"><i class="bi bi-map"></i> Lotes</a>
    <a href="selvacliente.php"><i class="bi bi-people"></i> Clientes</a>
    <a href="selvacobranza.php"><i class="bi bi-cash-stack"></i> Cobranza</a>
    <a href="vista_cuotas.php" class="active"><i class="bi bi-calendar3"></i> Vista Cuotas</a>
    <a href="selvaingresos.php"><i class="bi bi-arrow-up-circle"></i> Ingresos</a>
    <a href="selvaflujo_caja.php"><i class="bi bi-activity"></i> Caja</a>
  </nav>
  <div class="topbar-user">
    <span class="user-badge"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['usuario']) ?></span>
    <?php if(!$puede_ver_todo): ?><span class="user-badge" style="background:#fff3bf;border-color:#ffe066;color:#7c4a00;"><i class="bi bi-eye"></i> Solo mis clientes</span><?php endif; ?>
  </div>
</header>

<div class="page">
  <div class="page-header">
    <div class="page-title">Vista de Cuotas<span>Seguimiento mensual de pagos &middot; <?= $anio_actual ?></span></div>
    <div class="year-nav">
      <a href="?anio=<?= $anio_actual-1 ?>&estado=<?= urlencode($filtro_estado) ?>&buscar=<?= urlencode($busqueda) ?>" class="year-btn"><i class="bi bi-chevron-left"></i></a>
      <span class="year-label"><?= $anio_actual ?></span>
      <a href="?anio=<?= $anio_actual+1 ?>&estado=<?= urlencode($filtro_estado) ?>&buscar=<?= urlencode($busqueda) ?>" class="year-btn"><i class="bi bi-chevron-right"></i></a>
    </div>
  </div>

  <div class="stats-row">
    <div class="stat-card"><div class="stat-label">Total Clientes</div><div class="stat-value"><?= $total_clientes ?></div><div class="stat-sub">en el sistema</div></div>
    <div class="stat-card"><div class="stat-label">Total Recaudado</div><div class="stat-value">S/. <?= number_format($total_pagado_global,0,'.',',') ?></div><div class="stat-sub">de S/. <?= number_format($total_esperado_global,0,'.',',') ?> &middot; <?= $porcentaje_global ?>%</div></div>
    <div class="stat-card"><div class="stat-label">Al d&iacute;a &middot; <?= $meses_completos[$mes_actual-1] ?></div><div class="stat-value" style="color:var(--green)"><?= $clientes_al_dia ?></div><div class="stat-sub">pagaron este mes</div></div>
    <div class="stat-card"><div class="stat-label">Sin pagar este mes</div><div class="stat-value" style="color:var(--red)"><?= $clientes_atrasados ?></div><div class="stat-sub">pendientes de cobro</div></div>
  </div>

  <div class="dashboard-cuotas">
    <div class="dash-card">
      <div class="dash-card-title"><i class="bi bi-check-circle-fill" style="color:var(--green)"></i> Cuotas Pagadas <?= $anio_actual ?></div>
      <div class="dash-card-main"><div class="dash-icon green"><i class="bi bi-check-lg"></i></div><div class="dash-numbers"><div class="dash-big green"><?= number_format($cuotas_pagadas_anio) ?></div><div class="dash-sub">S/. <?= number_format($monto_cobrado_anio,0,'.',',') ?> cobrado</div></div></div>
      <div class="dash-progress-track"><div class="dash-progress-fill" style="width:<?= $pct_cobro ?>%;background:linear-gradient(90deg,var(--green),#12b886)"></div></div>
      <div style="font-size:11px;color:var(--gray)"><?= $pct_cobro ?>% efectividad &middot; <?= $meses_transcurridos ?> mes<?= $meses_transcurridos>1?'es':'' ?> evaluado<?= $meses_transcurridos>1?'s':'' ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-title"><i class="bi bi-clock-fill" style="color:var(--red)"></i> Cuotas por Cobrar <?= $anio_actual ?></div>
      <div class="dash-card-main"><div class="dash-icon red"><i class="bi bi-hourglass-split"></i></div><div class="dash-numbers"><div class="dash-big red"><?= number_format($cuotas_por_cobrar) ?></div><div class="dash-sub">S/. <?= number_format($monto_por_cobrar,0,'.',',') ?> pendiente</div></div></div>
      <div class="dash-progress-track"><div class="dash-progress-fill" style="width:<?= min(100,100-$pct_cobro) ?>%;background:linear-gradient(90deg,var(--red),#f03e3e)"></div></div>
      <div style="font-size:11px;color:var(--gray)"><?= round(100-$pct_cobro,1) ?>% de cuotas sin cobrar</div>
    </div>
    <div class="dash-card">
      <div class="dash-card-title"><i class="bi bi-calendar-check-fill" style="color:#3b5bdb"></i> Este mes &middot; <?= $meses_completos[$mes_actual-1] ?></div>
      <div class="dash-card-main"><div class="dash-icon blue"><i class="bi bi-cash-coin"></i></div><div class="dash-numbers"><div class="dash-big blue">S/. <?= number_format($totales_mes[$mes_actual]??0,0,'.',',') ?></div><div class="dash-sub"><?= $count_pagados_mes[$mes_actual]??0 ?> pago<?= ($count_pagados_mes[$mes_actual]??0)!=1?'s':'' ?> registrado<?= ($count_pagados_mes[$mes_actual]??0)!=1?'s':'' ?></div></div></div>
      <div class="dash-progress-track"><?php $pct_mes=($clientes_al_dia+$clientes_atrasados)>0?round($clientes_al_dia/($clientes_al_dia+$clientes_atrasados)*100):0; ?><div class="dash-progress-fill" style="width:<?= $pct_mes ?>%;background:linear-gradient(90deg,#3b5bdb,#4c6ef5)"></div></div>
      <div style="font-size:11px;color:var(--gray)"><?= $clientes_al_dia ?> pagaron &middot; <?= $clientes_atrasados ?> pendientes</div>
    </div>
  </div>

  <div class="meses-chart-wrap">
    <div class="meses-chart-title"><i class="bi bi-bar-chart-fill" style="color:var(--accent)"></i> Montos cobrados por mes &middot; <?= $anio_actual ?></div>
    <?php $max_mes=max(array_values($totales_mes)?:[1]);if($max_mes<=0)$max_mes=1; ?>
    <div class="meses-chart">
    <?php for($m=1;$m<=12;$m++):$monto_m=$totales_mes[$m]??0;$altura=round(($monto_m/$max_mes)*72);$es_act=($m===$mes_actual&&$anio_actual===$anio_hoy);$barclass=$monto_m>0?($es_act?'current-bar':'has-data'):'no-data'; ?>
    <div class="mes-bar-wrap">
      <div class="mes-bar-container"><div class="mes-bar <?= $barclass ?>" style="height:<?= max(4,$altura) ?>px" data-tip="<?= $meses_completos[$m-1] ?>: S/. <?= number_format($monto_m,0,'.',',') ?>"></div></div>
      <div class="mes-bar-label <?= $es_act?'current-label':'' ?>"><?= $meses[$m-1] ?></div>
      <div class="mes-bar-amount"><?= $monto_m>0?'S/'.number_format($monto_m/1000,1).'k':'—' ?></div>
    </div>
    <?php endfor; ?>
    </div>
  </div>

  <form method="GET" action="">
    <input type="hidden" name="anio" value="<?= $anio_actual ?>">
    <div class="filters-bar">
      <div class="filter-group"><label>Buscar</label><input type="text" name="buscar" class="filter-input" placeholder="Nombre, DNI, lote, tel&eacute;fono..." value="<?= htmlspecialchars($busqueda) ?>"></div>
      <div class="filter-group" style="max-width:185px;"><label>Estado</label>
        <select name="estado" class="filter-input">
          <option value="todos" <?= $filtro_estado=='todos'?'selected':'' ?>>Todos</option>
          <option value="financiamiento" <?= $filtro_estado=='financiamiento'?'selected':'' ?>>Financiamiento</option>
          <option value="financiado" <?= $filtro_estado=='financiado'?'selected':'' ?>>Financiado</option>
          <option value="reservado" <?= $filtro_estado=='reservado'?'selected':'' ?>>Reservado</option>
          <option value="pagado" <?= $filtro_estado=='pagado'?'selected':'' ?>>Pagado</option>
          <option value="contado" <?= $filtro_estado=='contado'?'selected':'' ?>>Contado</option>
        </select>
      </div>
      <button type="submit" class="btn-filter"><i class="bi bi-search"></i> Filtrar</button>
      <a href="vista_cuotas.php?anio=<?= $anio_actual ?>" class="btn-reset"><i class="bi bi-x-circle"></i> Limpiar</a>
      <div style="margin-left:auto;font-size:12px;color:var(--gray);"><strong><?= $total_clientes ?></strong> cliente<?= $total_clientes!=1?'s':'' ?></div>
    </div>
  </form>

  <?php if(empty($clientes)): ?>
  <div class="table-wrap"><div class="empty-state"><i class="bi bi-calendar-x"></i><h3>No se encontraron clientes</h3><p>Ajusta los filtros.</p></div></div>
  <?php else: ?>

  <div class="table-wrap"><div class="table-scroll">
  <table class="cuotas-table">
    <thead><tr>
      <th class="col-sticky">Cliente / Lote</th>
      <th style="min-width:176px;">Avance</th>
      <th style="min-width:90px;">Estado</th>
      <th style="min-width:68px;text-align:right;padding-right:14px;">Cuota</th>
      <?php foreach($meses as $i=>$mes): ?>
      <th class="mes-head <?= ($i+1===$mes_actual&&$anio_actual===$anio_hoy)?'current-month':'' ?>"><?= $mes ?></th>
      <?php endforeach; ?>
      <th style="min-width:88px;text-align:center;">Total <?= $anio_actual ?></th>
    </tr></thead>
    <tbody>
    <?php foreach($clientes as $c):
      $pct=min(100,(float)$c['porcentaje_pagado']);
      $pct_class=$pct<30?'pct-low':($pct<70?'pct-mid':'pct-high');
      $fill_class=$pct<30?'fill-low':($pct<70?'fill-mid':'fill-high');
      $estado_lower=strtolower(trim($c['estado']));
      $es_terminado=in_array($estado_lower,['pagado','contado']);
      $total_anio_cliente=0;
      for($m=1;$m<=12;$m++)if(!empty($pagos_por_cliente[$c['id']][$m]))$total_anio_cliente+=$pagos_por_cliente[$c['id']][$m]['total_mes'];
      $nombre_display=htmlspecialchars($c['apellidos'].' '.$c['nombres']);
      if(!empty($busqueda))$nombre_display=preg_replace('/('.preg_quote(htmlspecialchars($busqueda),'/').')/i','<mark>$1</mark>',$nombre_display);
      $badge_class='estado-default';
      if($estado_lower==='pagado')$badge_class='estado-pagado';
      elseif($estado_lower==='contado')$badge_class='estado-contado';
      elseif(in_array($estado_lower,['financiamiento','financiado']))$badge_class='estado-financiamiento';
      elseif($estado_lower==='reservado')$badge_class='estado-reservado';
    ?>
    <tr>
      <td class="col-cliente">
        <div class="client-cell">
          <div class="client-name"><?= $nombre_display ?></div>
          <div class="client-meta">
            <span class="client-lote"><?= htmlspecialchars($c['manzana']) ?>-<?= htmlspecialchars($c['lote']) ?></span>
            <span><?= htmlspecialchars($c['dni']) ?></span>
          </div>
          <?php if(!empty($c['celular'])): ?>
          <a href="tel:<?= htmlspecialchars($c['celular']) ?>" class="client-phone"><i class="bi bi-telephone-fill"></i> <?= htmlspecialchars($c['celular']) ?></a>
          <?php else: ?>
          <span style="font-size:10.5px;color:var(--border);margin-top:2px;"><i class="bi bi-telephone" style="opacity:.35"></i> Sin tel&eacute;fono</span>
          <?php endif; ?>
          <?php if(!empty($c['asesor'])): ?><div style="font-size:10px;color:var(--gray);margin-top:1px;"><i class="bi bi-person"></i> <?= htmlspecialchars($c['asesor']) ?></div><?php endif; ?>
        </div>
      </td>
      <td class="progress-col">
        <div class="progress-wrapper">
          <div class="progress-numbers">
            <span class="progress-pct <?= $pct_class ?>"><?= $pct ?>%</span>
            <div class="progress-amounts"><div>S/. <?= number_format($c['total_pagado'],0,'.',',') ?> pag.</div><div>S/. <?= number_format(max(0,$c['precio_lote']-$c['total_pagado']),0,'.',',') ?> rest.</div></div>
          </div>
          <div class="progress-track"><div class="progress-fill <?= $fill_class ?>" style="width:<?= $pct ?>%"></div></div>
          <div style="font-size:10px;color:var(--gray);">Total: S/. <?= number_format($c['precio_lote'],0,'.',',') ?></div>
        </div>
      </td>
      <td style="padding:10px 11px;vertical-align:middle;border-right:1px solid var(--surface-2);"><span class="estado-badge <?= $badge_class ?>"><?= ucfirst($estado_lower) ?></span></td>
      <td style="padding:10px 12px;text-align:right;font-family:var(--font-head);font-size:12.5px;font-weight:700;vertical-align:middle;border-right:1px solid var(--surface-2);white-space:nowrap;">
        <?= $c['cuota_mensual']>0?'S/. '.number_format($c['cuota_mensual'],0,'.',','):'<span style="color:var(--border)">—</span>' ?>
      </td>
      <?php for($m=1;$m<=12;$m++):
        $pago_mes=$pagos_por_cliente[$c['id']][$m]??null;
        $es_act=($m===$mes_actual&&$anio_actual===$anio_hoy);
        $es_futuro=($anio_actual===$anio_hoy&&$m>$mes_actual)||($anio_actual>$anio_hoy);
        if($pago_mes){$dot_class='pagado';$icon='<i class="bi bi-check-lg"></i>';$tooltip='S/. '.number_format($pago_mes['total_mes'],2).' &middot; '.$pago_mes['num_pagos'].' pago(s)';$monto_disp='S/'.number_format($pago_mes['total_mes'],0,'.',',');}
        elseif($es_terminado){$dot_class='no-aplica';$icon='—';$tooltip='Pagado al contado';$monto_disp='';}
        elseif($es_futuro){$dot_class='futuro';$icon='<i class="bi bi-circle" style="font-size:9px"></i>';$tooltip='Pendiente';$monto_disp='';}
        else{$dot_class='futuro';$icon='<i class="bi bi-circle" style="font-size:9px"></i>';$tooltip='Sin pago';$monto_disp='';}
      ?>
      <td class="mes-cell" style="<?= $es_act?'background:rgba(59,91,219,.04);':'' ?>">
        <div class="mes-dot-wrap">
          <div class="mes-dot <?= $dot_class ?> <?= $es_act?'hoy-mes':'' ?>"><?= $icon ?></div>
          <?php if($monto_disp): ?><div class="mes-monto"><?= $monto_disp ?></div><?php endif; ?>
          <div class="tooltip-custom"><?= $tooltip ?></div>
        </div>
      </td>
      <?php endfor; ?>
      <td style="text-align:center;padding:10px 11px;font-family:var(--font-head);font-size:12.5px;font-weight:700;vertical-align:middle;">
        <?= $total_anio_cliente>0?'<span style="color:var(--green)">S/. '.number_format($total_anio_cliente,0,'.',',').'</span>':'<span style="color:var(--border)">—</span>' ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <tr class="summary-row">
      <td class="col-cliente" style="background:var(--surface-2)!important;"><div class="client-cell"><div class="client-name" style="font-family:var(--font-head);">TOTALES</div><div class="client-meta"><?= $total_clientes ?> clientes</div></div></td>
      <td style="padding:13px 13px;background:var(--surface-2);border-right:1px solid var(--border);">
        <div style="font-size:12px;color:var(--gray);"><strong style="color:var(--green);font-family:var(--font-head);">S/. <?= number_format($total_pagado_global,0,'.',',') ?></strong> / S/. <?= number_format($total_esperado_global,0,'.',',') ?></div>
        <div class="progress-track" style="margin-top:5px;"><div class="progress-fill fill-high" style="width:<?= $porcentaje_global ?>%"></div></div>
        <div style="font-size:10.5px;color:var(--gray);margin-top:3px;"><?= $porcentaje_global ?>% global</div>
      </td>
      <td style="padding:13px 11px;background:var(--surface-2);border-right:1px solid var(--border)"></td>
      <td style="padding:13px 11px;background:var(--surface-2);border-right:1px solid var(--border)"></td>
      <?php for($m=1;$m<=12;$m++): ?>
      <td style="text-align:center;padding:8px 3px;background:var(--surface-2);border-right:1px solid var(--border);">
        <?php if($totales_mes[$m]>0): ?>
        <div style="font-family:var(--font-head);font-size:11px;font-weight:700;color:var(--green);">S/.<?= number_format($totales_mes[$m],0) ?></div>
        <div style="font-size:9.5px;color:var(--gray);"><?= $count_pagados_mes[$m] ?> pgos</div>
        <?php else: ?><span style="color:var(--border);font-size:11px;">—</span><?php endif; ?>
      </td>
      <?php endfor; ?>
      <td style="text-align:center;padding:10px 11px;background:var(--surface-2);"><span style="font-family:var(--font-head);font-size:13px;font-weight:700;color:var(--accent);">S/. <?= number_format($total_anio_global,0,'.',',') ?></span></td>
    </tr>
    </tbody>
  </table>
  </div>
  <div class="legend">
    <div class="legend-item"><div class="legend-dot" style="background:var(--green)"></div> Pago registrado</div>
    <div class="legend-item"><div class="legend-dot" style="background:var(--surface-2);border:1.5px dashed var(--border)"></div> Sin pago</div>
    <div class="legend-item"><div class="legend-dot" style="background:transparent;border:2.5px solid var(--accent);border-radius:50%"></div> Mes actual</div>
    <div style="margin-left:auto;font-size:11px;color:var(--gray);"><i class="bi bi-info-circle"></i> Pasa el cursor sobre los c&iacute;rculos para ver el monto</div>
  </div>
  </div>
  <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('.progress-fill,.dash-progress-fill').forEach(f=>{const w=f.style.width;f.style.width='0';requestAnimationFrame(()=>setTimeout(()=>f.style.width=w,80));});
  document.querySelectorAll('.mes-bar').forEach(b=>{const h=b.style.height;b.style.height='4px';requestAnimationFrame(()=>setTimeout(()=>b.style.height=h,120));});
  <?php if($anio_actual===$anio_hoy): ?>
  setTimeout(()=>{const th=document.querySelector('.mes-head.current-month');if(th)th.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});},600);
  <?php endif; ?>
});
</script>
</body>
</html>