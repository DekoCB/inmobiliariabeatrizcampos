<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'verificar_permisos.php';
date_default_timezone_set('America/Lima');

$db_host = 'localhost'; $db_user = 'u188616411_info';
$db_pass = 'jU3uw&*K6t'; $db_name = 'u188616411_info';
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) die("Error de conexion: " . $conn->connect_error);
$conn->set_charset("utf8");

$conn->query("CREATE TABLE IF NOT EXISTS asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL,
    tipo ENUM('entrada','salida') NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    foto_path VARCHAR(255) DEFAULT NULL,
    latitud DECIMAL(10,8) DEFAULT NULL,
    longitud DECIMAL(11,8) DEFAULT NULL,
    notas TEXT DEFAULT NULL,
    registrado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario_fecha (usuario, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS permisos_asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    puede_marcar TINYINT(1) DEFAULT 1,
    puede_ver_reportes TINYINT(1) DEFAULT 0,
    modificado_por VARCHAR(100) DEFAULT NULL,
    modificado_en DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS asistencias_config (
    clave VARCHAR(100) PRIMARY KEY,
    valor VARCHAR(255) NOT NULL,
    modificado_por VARCHAR(100) DEFAULT NULL,
    modificado_en DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS asistencias_permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    motivo TEXT NOT NULL,
    tipo_permiso ENUM('vacaciones','enfermedad','personal','otro') DEFAULT 'personal',
    aprobado_por VARCHAR(100) DEFAULT NULL,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$upload_dir = __DIR__ . '/uploads/asistencias/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

$usuario_actual = strtoupper(trim($_SESSION['usuario'] ?? ''));
if (empty($usuario_actual)) { header("Location: acceso.php"); exit(); }

$rol_actual = strtolower(trim($_SESSION['rol'] ?? ''));
$es_admin   = in_array($rol_actual, ['dueno','gerencia','administracion','admin','dueño']);

// ── HELPERS ─────────────────────────────────────────────────────────
function getPermisos($conn, $usuario) {
    $stmt = $conn->prepare("SELECT puede_marcar, puede_ver_reportes FROM permisos_asistencias WHERE usuario=?");
    $stmt->bind_param("s", $usuario); $stmt->execute();
    $r = $stmt->get_result();
    if ($row = $r->fetch_assoc()) { $stmt->close(); return $row; }
    $stmt->close();
    return array('puede_marcar'=>1,'puede_ver_reportes'=>0);
}

function getConfig($conn, $clave, $default='') {
    $c = $conn->real_escape_string($clave);
    $r = $conn->query("SELECT valor FROM asistencias_config WHERE clave='$c'");
    if ($r && $row = $r->fetch_assoc()) return $row['valor'];
    return $default;
}

function setConfig($conn, $clave, $valor, $usuario) {
    $stmt = $conn->prepare("INSERT INTO asistencias_config (clave,valor,modificado_por) VALUES(?,?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor), modificado_por=VALUES(modificado_por)");
    $stmt->bind_param("sss",$clave,$valor,$usuario); $stmt->execute(); $stmt->close();
}

function xlsCol($n) {
    $s=''; while($n>0){$n--;$s=chr(65+$n%26).$s;$n=(int)($n/26);} return $s;
}

function calcHoras($fechaE, $horaE, $fechaS, $horaS) {
    if (!$horaE || !$horaS) return 0;
    return max(0, round((strtotime($fechaS.' '.$horaS) - strtotime($fechaE.' '.$horaE)) / 3600, 2));
}

function tienePermiso($conn, $usuario, $fecha) {
    $stmt = $conn->prepare("SELECT id FROM asistencias_permisos WHERE usuario=? AND fecha_inicio<=? AND fecha_fin>=?");
    $stmt->bind_param("sss",$usuario,$fecha,$fecha); $stmt->execute();
    $r = $stmt->get_result()->num_rows > 0; $stmt->close(); return $r;
}

// XML escape seguro para celdas
function xe($v) {
    $v = (string)$v;
    // Forzar UTF-8 valido
    $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    $v = str_replace(array('&',  '<',  '>',  '"',  "'"),
                     array('&amp;','&lt;','&gt;','&quot;','&apos;'), $v);
    // Eliminar todos los caracteres invalidos en XML 1.0
    $v = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $v);
    return $v;
}

// Construye XML de una hoja - funcion global fuera de xlsxAsistencias
function buildSheetXml($rows, $merges, $colWidths, $freezeRows) {
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

    // sheetViews debe ir ANTES de sheetFormatPr y cols segun esquema OOXML
    if ($freezeRows > 0) {
        $next = $freezeRows + 1;
        $x .= '<sheetViews><sheetView workbookViewId="0">';
        $x .= '<pane ySplit="'.$freezeRows.'" topLeftCell="A'.$next.'" activePane="bottomLeft" state="frozen"/>';
        $x .= '</sheetView></sheetViews>';
    }

    $x .= '<sheetFormatPr defaultRowHeight="15"/>';

    if (!empty($colWidths)) {
        $x .= '<cols>';
        foreach ($colWidths as $i => $w) {
            $col = $i + 1;
            $x .= '<col min="'.$col.'" max="'.$col.'" width="'.$w.'" customWidth="1"/>';
        }
        $x .= '</cols>';
    }

    $x .= '<sheetData>';
    foreach ($rows as $ri => $rowInfo) {
        $cells  = $rowInfo[0];
        $height = isset($rowInfo[1]) ? $rowInfo[1] : null;
        $rNum   = $ri + 1;
        $hAttr  = $height ? ' ht="'.$height.'" customHeight="1"' : '';
        $x .= '<row r="'.$rNum.'"'.$hAttr.'>';
        foreach ($cells as $ci => $c) {
            $ref  = xlsCol($ci + 1) . $rNum;
            $s    = ' s="'.intval($c['s'] ?? 0).'"';
            $v    = $c['v'] ?? '';
            $t    = $c['t'] ?? 's';
            if ($t === 'n') {
                $x .= '<c r="'.$ref.'"'.$s.'><v>'.floatval($v).'</v></c>';
            } else {
                $x .= '<c r="'.$ref.'" t="inlineStr"'.$s.'><is><t>'.xe($v).'</t></is></c>';
            }
        }
        $x .= '</row>';
    }
    $x .= '</sheetData>';

    if (!empty($merges)) {
        $x .= '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $m) {
            $x .= '<mergeCell ref="'.xe($m).'"/>';
        }
        $x .= '</mergeCells>';
    }

    $x .= '</worksheet>';
    return $x;
}

$permisos      = getPermisos($conn, $usuario_actual);
$puede_marcar  = $es_admin || $permisos['puede_marcar'];
$puede_ver_rep = $es_admin || $permisos['puede_ver_reportes'];

$cfg_tarifa         = floatval(getConfig($conn,'tarifa_hora','0'));
$cfg_hora_ini       = getConfig($conn,'hora_entrada_oficial','09:00');
$cfg_hora_fin       = getConfig($conn,'hora_salida_oficial','18:00');
$cfg_extra_umbral   = floatval(getConfig($conn,'horas_extra_umbral','8'));
$cfg_descuento      = floatval(getConfig($conn,'descuento_falta','0'));
$cfg_tolerancia_min = intval(getConfig($conn,'tolerancia_entrada','0'));

$mensaje=''; $tipo_msg='';

// ── ACCIONES POST ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='marcar_asistencia') {
    if (!$puede_marcar) { $mensaje="Sin permiso."; $tipo_msg="danger"; }
    else {
        $tipo  = $_POST['tipo'] ?? '';
        $notas = trim($_POST['notas'] ?? '');
        $latitud  = !empty($_POST['latitud'])  ? floatval($_POST['latitud'])  : null;
        $longitud = !empty($_POST['longitud']) ? floatval($_POST['longitud']) : null;
        $fecha_hoy = date('Y-m-d'); $hora_ahora = date('H:i:s');
        if (!in_array($tipo,array('entrada','salida'))) { $mensaje="Tipo invalido."; $tipo_msg="danger"; }
        else {
            $stmt_dup = $conn->prepare("SELECT id FROM asistencias WHERE usuario=? AND tipo=? AND fecha=?");
            $stmt_dup->bind_param("sss",$usuario_actual,$tipo,$fecha_hoy);
            $stmt_dup->execute(); $dup=$stmt_dup->get_result(); $stmt_dup->close();
            if ($dup->num_rows>0) { $mensaje="Ya registraste ".($tipo==='entrada'?'entrada':'salida')." hoy."; $tipo_msg="warning"; }
            else {
                $foto_path=null;
                if (!empty($_POST['foto_base64'])) {
                    $b64=$_POST['foto_base64'];
                    if (preg_match('/^data:image\/(\w+);base64,/',$b64,$tm)) {
                        $ext=strtolower($tm[1]); if($ext==='jpeg')$ext='jpg';
                        $img=base64_decode(substr($b64,strpos($b64,',')+1));
                        if ($img!==false) {
                            $fn='asist_'.$usuario_actual.'_'.$tipo.'_'.date('Ymd_His').'.'.$ext;
                            if (file_put_contents($upload_dir.$fn,$img)) $foto_path='uploads/asistencias/'.$fn;
                        }
                    }
                }
                $si=$conn->prepare("INSERT INTO asistencias (usuario,tipo,fecha,hora,foto_path,latitud,longitud,notas) VALUES(?,?,?,?,?,?,?,?)");
                $si->bind_param("sssssdds",$usuario_actual,$tipo,$fecha_hoy,$hora_ahora,$foto_path,$latitud,$longitud,$notas);
                if ($si->execute()) { $mensaje=($tipo==='entrada'?'Entrada':'Salida').' registrada a las '.date('H:i').'.'; $tipo_msg="success"; }
                else { $mensaje="Error: ".$conn->error; $tipo_msg="danger"; }
                $si->close();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='eliminar_asistencia' && $es_admin) {
    $did=intval($_POST['asist_id']??0);
    if ($did>0) {
        $rf=$conn->prepare("SELECT foto_path FROM asistencias WHERE id=?"); $rf->bind_param("i",$did); $rf->execute();
        $fr=$rf->get_result()->fetch_assoc(); $rf->close();
        if (!empty($fr['foto_path']) && file_exists(__DIR__.'/'.$fr['foto_path'])) @unlink(__DIR__.'/'.$fr['foto_path']);
        $sd=$conn->prepare("DELETE FROM asistencias WHERE id=?"); $sd->bind_param("i",$did); $sd->execute(); $sd->close();
        $mensaje="Registro eliminado."; $tipo_msg="success";
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='editar_asistencia' && $es_admin) {
    $eid=intval($_POST['asist_id']??0);
    $et=in_array($_POST['edit_tipo']??'',array('entrada','salida'))?$_POST['edit_tipo']:null;
    $eh=$_POST['edit_hora']??''; $ef=$_POST['edit_fecha']??''; $en=trim($_POST['edit_notas']??'');
    if ($eid>0&&$et&&$eh&&$ef) {
        $se=$conn->prepare("UPDATE asistencias SET tipo=?,hora=?,fecha=?,notas=? WHERE id=?");
        $se->bind_param("ssssi",$et,$eh,$ef,$en,$eid); $se->execute(); $se->close();
        $mensaje="Registro actualizado."; $tipo_msg="success";
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='update_permisos' && $es_admin) {
    $tu=$_POST['target_usuario']??'';
    $pm=isset($_POST['puede_marcar'])?1:0; $pvr=isset($_POST['puede_ver_reportes'])?1:0;
    if (!empty($tu)) {
        $sp=$conn->prepare("INSERT INTO permisos_asistencias (usuario,puede_marcar,puede_ver_reportes,modificado_por) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE puede_marcar=VALUES(puede_marcar),puede_ver_reportes=VALUES(puede_ver_reportes),modificado_por=VALUES(modificado_por)");
        $sp->bind_param("siis",$tu,$pm,$pvr,$usuario_actual); $sp->execute(); $sp->close();
        $mensaje="Permisos actualizados para $tu."; $tipo_msg="success";
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='guardar_config' && $es_admin) {
    setConfig($conn,'tarifa_hora',          floatval($_POST['tarifa_hora']??0),        $usuario_actual);
    setConfig($conn,'hora_entrada_oficial', $_POST['hora_entrada_oficial']??'09:00',   $usuario_actual);
    setConfig($conn,'hora_salida_oficial',  $_POST['hora_salida_oficial']??'18:00',    $usuario_actual);
    setConfig($conn,'horas_extra_umbral',   floatval($_POST['horas_extra_umbral']??8), $usuario_actual);
    setConfig($conn,'descuento_falta',      floatval($_POST['descuento_falta']??0),    $usuario_actual);
    setConfig($conn,'tolerancia_entrada',   intval($_POST['tolerancia_entrada']??0),   $usuario_actual);
    $cfg_tarifa         = floatval($_POST['tarifa_hora']??0);
    $cfg_hora_ini       = $_POST['hora_entrada_oficial']??'09:00';
    $cfg_hora_fin       = $_POST['hora_salida_oficial']??'18:00';
    $cfg_extra_umbral   = floatval($_POST['horas_extra_umbral']??8);
    $cfg_descuento      = floatval($_POST['descuento_falta']??0);
    $cfg_tolerancia_min = intval($_POST['tolerancia_entrada']??0);
    $mensaje="Configuracion guardada."; $tipo_msg="success";
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='agregar_permiso' && $es_admin) {
    $pu=$_POST['perm_usuario']??''; $pi=$_POST['perm_inicio']??''; $pf=$_POST['perm_fin']??'';
    $pm_mot=$conn->real_escape_string($_POST['perm_motivo']??''); $pt=$_POST['perm_tipo']??'personal';
    if ($pu&&$pi&&$pf&&$pm_mot) {
        $ins=$conn->prepare("INSERT INTO asistencias_permisos (usuario,fecha_inicio,fecha_fin,motivo,tipo_permiso,aprobado_por) VALUES(?,?,?,?,?,?)");
        $ins->bind_param("ssssss",$pu,$pi,$pf,$pm_mot,$pt,$usuario_actual); $ins->execute(); $ins->close();
        $mensaje="Permiso registrado."; $tipo_msg="success";
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='eliminar_permiso' && $es_admin) {
    $pid=intval($_POST['perm_id']??0);
    if ($pid>0) { $conn->query("DELETE FROM asistencias_permisos WHERE id=$pid"); $mensaje="Permiso eliminado."; $tipo_msg="success"; }
}

// ── CARGAR DATOS ─────────────────────────────────────────────────
$hoy = date('Y-m-d');
$stmt_hoy = $conn->prepare("SELECT * FROM asistencias WHERE usuario=? AND fecha=? ORDER BY hora ASC");
$stmt_hoy->bind_param("ss",$usuario_actual,$hoy); $stmt_hoy->execute();
$records_hoy = $stmt_hoy->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_hoy->close();

$tiene_entrada_hoy=$tiene_salida_hoy=false;
foreach ($records_hoy as $r) {
    if ($r['tipo']==='entrada') $tiene_entrada_hoy=true;
    if ($r['tipo']==='salida')  $tiene_salida_hoy=true;
}

$filtro_desde  = $_GET['desde'] ?? date('Y-m-d',strtotime('-30 days'));
$filtro_hasta  = $_GET['hasta'] ?? $hoy;
$filtro_usr    = $_GET['filtro_usuario'] ?? '';
$monto_hora_filtro = $cfg_tarifa;

$reporte_data=array();
if ($puede_ver_rep) {
    $sql_rep="SELECT a.* FROM asistencias a WHERE a.fecha BETWEEN ? AND ?";
    $params=array($filtro_desde,$filtro_hasta); $types="ss";
    if (!$es_admin) { $sql_rep.=" AND a.usuario=?"; $params[]=$usuario_actual; $types.="s"; }
    elseif (!empty($filtro_usr)) { $sql_rep.=" AND a.usuario=?"; $params[]=$filtro_usr; $types.="s"; }
    $sql_rep.=" ORDER BY a.fecha ASC, a.usuario ASC, a.hora ASC";
    $sr=$conn->prepare($sql_rep); $sr->bind_param($types,...$params); $sr->execute();
    $reporte_data=$sr->get_result()->fetch_all(MYSQLI_ASSOC); $sr->close();
}

$todos_usuarios=array();
if ($es_admin) {
    $ru=$conn->query("SELECT usuario,rol,nombre FROM usuarios ORDER BY usuario");
    if ($ru) $todos_usuarios=$ru->fetch_all(MYSQLI_ASSOC);
}

$permisos_todos=array();
if ($es_admin) {
    $rp=$conn->query("SELECT * FROM permisos_asistencias");
    if ($rp) while($row=$rp->fetch_assoc()) $permisos_todos[$row['usuario']]=$row;
}

$permisos_list=array();
if ($es_admin) {
    $rpl=$conn->query("SELECT * FROM asistencias_permisos ORDER BY fecha_inicio DESC");
    if ($rpl) $permisos_list=$rpl->fetch_all(MYSQLI_ASSOC);
}

$mes_ini = date('Y-m-01'); $mes_fin = date('Y-m-t');
$sql_mes="SELECT a.* FROM asistencias a WHERE a.fecha BETWEEN '$mes_ini' AND '$mes_fin'";
if (!$es_admin) $sql_mes.=" AND a.usuario='".addslashes($usuario_actual)."'";
$result_mes=$conn->query($sql_mes);
$asist_mes_raw=array(); if($result_mes) $asist_mes_raw=$result_mes->fetch_all(MYSQLI_ASSOC);

function agruparAsistencias($data) {
    $g=array();
    foreach ($data as $r) {
        $u=$r['usuario']; $f=$r['fecha'];
        if (!isset($g[$u][$f])) $g[$u][$f]=array('e'=>null,'es'=>null,'s'=>null,'ss'=>null);
        if ($r['tipo']==='entrada') { $g[$u][$f]['e']=$r['hora']; $g[$u][$f]['es']=$r; }
        else { $g[$u][$f]['s']=$r['hora']; $g[$u][$f]['ss']=$r; }
    }
    return $g;
}

$agrupado_mes = agruparAsistencias($asist_mes_raw);

function diasLaborables($ini, $fin) {
    $d=array(); $cur=strtotime($ini);
    while ($cur<=strtotime($fin)) {
        if (date('N',$cur)<=6) $d[]=date('Y-m-d',$cur);
        $cur+=86400;
    }
    return $d;
}
$dias_lab_mes = diasLaborables($mes_ini, min($mes_fin, $hoy));

$total_empleados = count($todos_usuarios) ?: 1;
$total_horas_mes=0; $total_extras_mes=0; $total_faltas=0;
$usuarios_stats_mes=array();

foreach ($agrupado_mes as $u => $fechas) {
    $uh=0; $ue=0; $ud=0; $uf=0;
    foreach ($dias_lab_mes as $dl) {
        $tieneP = tienePermiso($conn, $u, $dl);
        if (isset($fechas[$dl]) && ($fechas[$dl]['e']||$fechas[$dl]['s'])) {
            $ud++;
            $h=calcHoras($dl,$fechas[$dl]['e']??null,$dl,$fechas[$dl]['s']??null);
            $uh+=$h; $ue+=max(0,$h-$cfg_extra_umbral);
        } elseif (!$tieneP && $dl<=$hoy) {
            $uf++;
        }
    }
    $usuarios_stats_mes[$u]=array('dias'=>$ud,'horas'=>$uh,'extras'=>$ue,'faltas'=>$uf,
        'pago'=>round($uh*$cfg_tarifa,2), 'descuento'=>round($uf*$cfg_descuento,2));
    $total_horas_mes+=$uh; $total_extras_mes+=$ue; $total_faltas+=$uf;
}

$usuarios_hoy_in=0;
if ($es_admin) {
    $rh=$conn->query("SELECT tipo, COUNT(DISTINCT usuario) as c FROM asistencias WHERE fecha='$hoy' GROUP BY tipo");
    if ($rh) while($rw=$rh->fetch_assoc()) { if($rw['tipo']==='entrada') $usuarios_hoy_in=$rw['c']; }
}

$ausentes_hoy=array();
if ($es_admin) {
    $presentes_hoy=$conn->query("SELECT DISTINCT usuario FROM asistencias WHERE fecha='$hoy'")->fetch_all(MYSQLI_ASSOC);
    $presentes_set=array_column($presentes_hoy,'usuario');
    foreach ($todos_usuarios as $usr) {
        if (!in_array($usr['usuario'],$presentes_set)) {
            $ausentes_hoy[]=array_merge($usr,array('permiso'=>tienePermiso($conn,$usr['usuario'],$hoy)));
        }
    }
}

function asist_hhmm($h) {
    $total_min = (int)round(max(0, floatval($h)) * 60);
    return floor($total_min / 60) . ':' . str_pad($total_min % 60, 2, '0', STR_PAD_LEFT);
}

function asist_fmt12h($t) {
    if (!$t) return '-';
    $ts = strtotime('2000-01-01 ' . $t);
    if (!$ts) return '-';
    $h = (int)date('G', $ts);
    $m = date('i', $ts);
    $ampm = $h >= 12 ? 'PM' : 'AM';
    $h12 = $h % 12 ?: 12;
    return $h12 . ':' . $m . ' ' . $ampm;
}

// ══════════════════════════════════════════════════════════════════
// FUNCION XLSX - hoja resumen + hojas por usuario (plantilla)
// ══════════════════════════════════════════════════════════════════
function xlsxAsistencias($data, $desde, $hasta, $usr_filtro, $monto_hora,
                          $cfg_hora_ini, $cfg_hora_fin, $cfg_extra_umbral,
                          $cfg_descuento, $cfg_tolerancia_min, $conn=null) {

    if (!class_exists('ZipArchive')) return null;

    // Nombres de dias sin tildes para evitar problemas
    $dias_nombre = array(
        'Monday'    => 'Lunes',
        'Tuesday'   => 'Martes',
        'Wednesday' => 'Miercoles',
        'Thursday'  => 'Jueves',
        'Friday'    => 'Viernes',
        'Saturday'  => 'Sabado',
        'Sunday'    => 'Domingo',
    );

    // Indices de estilos cellXfs
    // 0=normal borde, 1=bold, 2=titulo(blanco bg oscuro grande), 3=header(purpura),
    // 4=usuario-fila, 5=numero, 6=subtotal-lbl, 7=subtotal-num,
    // 8=total-lbl, 9=total-num, 10=center, 11=falta(rojo),
    // 12=tardanza(amarillo), 13=ok(verde), 14=decimal, 15=header-resumen,
    // 16=verde-num, 17=rojo-num, 18=naranja-num, 19=gris-center, 20=titulo-usr

    $S_NORM=0; $S_BOLD=1; $S_TITULO=2; $S_HEADER=3; $S_USRROW=4;
    $S_NUM=5; $S_STLBL=6; $S_STNUM=7; $S_TOTLBL=8; $S_TOTNUM=9;
    $S_CTR=10; $S_FALTA=11; $S_TARD=12; $S_OK=13; $S_DEC=14;
    $S_HRES=15; $S_VERDE=16; $S_ROJO=17; $S_NARJ=18; $S_GRIS=19; $S_TITUSR=20;

    // Helpers de celda
    $s  = function($v, $st=0) { return array('v'=>(string)$v, 's'=>$st, 't'=>'s'); };
    $n  = function($v, $st=0) { return array('v'=>floatval($v), 's'=>$st, 't'=>'n'); };
    $e  = function($cnt, $st=0) { return array_fill(0, $cnt, array('v'=>'', 's'=>$st, 't'=>'s')); };

    // Dias del periodo (Mon-Sat para resumen; todos los dias para hojas individuales)
    $dias_periodo = array();
    $dias_periodo_full = array();
    $cur = strtotime($desde);
    $fin_ts = strtotime($hasta);
    while ($cur <= $fin_ts) {
        $dias_periodo_full[] = date('Y-m-d',$cur);
        if (date('N',$cur) <= 6) $dias_periodo[] = date('Y-m-d',$cur);
        $cur += 86400;
    }

    // Cargar permisos del periodo desde BD
    $perms_periodo = array();
    if ($conn) {
        $stmt_perms = $conn->prepare(
            "SELECT usuario, fecha_inicio, fecha_fin, tipo_permiso FROM asistencias_permisos ".
            "WHERE fecha_inicio <= ? AND fecha_fin >= ?"
        );
        $stmt_perms->bind_param("ss", $hasta, $desde);
        $stmt_perms->execute();
        $perms_rows = $stmt_perms->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_perms->close();
        foreach ($perms_rows as $pr) {
            $cu2 = strtotime($pr['fecha_inicio']);
            $eu2 = strtotime($pr['fecha_fin']);
            while ($cu2 <= $eu2) {
                $fd2 = date('Y-m-d', $cu2);
                if ($fd2 >= $desde && $fd2 <= $hasta) {
                    $perms_periodo[$pr['usuario']][$fd2] = $pr['tipo_permiso'];
                }
                $cu2 += 86400;
            }
        }
    }

    // Agrupar data
    $g = array();
    foreach ($data as $r) {
        $u=$r['usuario']; $f=$r['fecha'];
        if (!isset($g[$u][$f])) $g[$u][$f]=array('e'=>null,'s'=>null,'n'=>'','lat'=>null,'lon'=>null);
        if ($r['tipo']==='entrada') {
            $g[$u][$f]['e']=$r['hora'];
            if (!empty($r['latitud'])) { $g[$u][$f]['lat']=$r['latitud']; $g[$u][$f]['lon']=$r['longitud']; }
        } else {
            $g[$u][$f]['s']=$r['hora'];
        }
        if (!empty($r['notas'])) $g[$u][$f]['n']=$r['notas'];
    }
    ksort($g);
    foreach ($g as &$fd) ksort($fd);
    unset($fd);

    // ── ESTILOS (sin tildes en el XML) ──────────────────────────
    $styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    .'<numFmts count="2">'
    .'<numFmt numFmtId="164" formatCode="#,##0.00"/>'
    .'<numFmt numFmtId="165" formatCode="0.0"/>'
    .'</numFmts>'
    .'<fonts count="8">'
    .'<font><sz val="10"/><name val="Calibri"/></font>'                                          // 0 normal
    .'<font><b/><sz val="10"/><name val="Calibri"/></font>'                                      // 1 bold
    .'<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'               // 2 titulo
    .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'               // 3 header
    .'<font><b/><sz val="10"/><color rgb="FF1F4E79"/><name val="Calibri"/></font>'               // 4 subtotal
    .'<font><sz val="10"/><color rgb="FF155724"/><name val="Calibri"/></font>'                   // 5 verde
    .'<font><sz val="10"/><color rgb="FF721C24"/><name val="Calibri"/></font>'                   // 6 rojo
    .'<font><sz val="10"/><color rgb="FF7B4F00"/><name val="Calibri"/></font>'                   // 7 naranja
    .'</fonts>'
    .'<fills count="17">'
    .'<fill><patternFill patternType="none"/></fill>'
    .'<fill><patternFill patternType="gray125"/></fill>'
    .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'     // 2 ink
    .'<fill><patternFill patternType="solid"><fgColor rgb="FF7B2D8B"/></patternFill></fill>'     // 3 purple
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFEBD5F5"/></patternFill></fill>'     // 4 light purple
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF2CC"/></patternFill></fill>'     // 5 yellow
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFD5E8D4"/></patternFill></fill>'     // 6 green
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFFDE8E6"/></patternFill></fill>'     // 7 red
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFE8F5E9"/></patternFill></fill>'     // 8 green light
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF0CC"/></patternFill></fill>'     // 9 yellow light
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'     // 10 gris claro
    .'<fill><patternFill patternType="solid"><fgColor rgb="FF4A235A"/></patternFill></fill>'     // 11 dark purple
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFF9D0D0"/></patternFill></fill>'     // 12 salmon (domingo)
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFCCCC"/></patternFill></fill>'     // 13 lt red (falta/permiso)
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFFCE4D6"/></patternFill></fill>'     // 14 lt orange (sin salida)
    .'<fill><patternFill patternType="solid"><fgColor rgb="FF217346"/></patternFill></fill>'     // 15 dk green (header cols)
    .'<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/></patternFill></fill>'     // 16 lt gray (total row)
    .'</fills>'
    .'<borders count="3">'
    .'<border><left/><right/><top/><bottom/><diagonal/></border>'
    .'<border>'
    .'<left style="thin"><color rgb="FFBFBFBF"/></left>'
    .'<right style="thin"><color rgb="FFBFBFBF"/></right>'
    .'<top style="thin"><color rgb="FFBFBFBF"/></top>'
    .'<bottom style="thin"><color rgb="FFBFBFBF"/></bottom>'
    .'<diagonal/>'
    .'</border>'
    .'<border>'
    .'<left style="medium"><color rgb="FF1E293B"/></left>'
    .'<right style="medium"><color rgb="FF1E293B"/></right>'
    .'<top style="medium"><color rgb="FF1E293B"/></top>'
    .'<bottom style="medium"><color rgb="FF1E293B"/></bottom>'
    .'<diagonal/>'
    .'</border>'
    .'</borders>'
    .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    .'<cellXfs count="33">'
    // 0 normal
    .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
    // 1 bold
    .'<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'
    // 2 titulo grande blanco/ink
    .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
    // 3 header purpura
    .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
    // 4 usuario row light purple
    .'<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 5 numero decimal right
    .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 6 subtotal label amarillo
    .'<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 7 subtotal numero amarillo
    .'<xf numFmtId="164" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 8 total label verde
    .'<xf numFmtId="0" fontId="1" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 9 total numero verde
    .'<xf numFmtId="164" fontId="1" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 10 centrado normal
    .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 11 falta rojo
    .'<xf numFmtId="0" fontId="6" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 12 tardanza amarillo
    .'<xf numFmtId="0" fontId="7" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 13 ok verde
    .'<xf numFmtId="0" fontId="5" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 14 decimal 1 cifra
    .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 15 header resumen dark purple
    .'<xf numFmtId="0" fontId="2" fillId="11" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
    // 16 verde num
    .'<xf numFmtId="164" fontId="5" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 17 rojo num
    .'<xf numFmtId="164" fontId="6" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 18 naranja num
    .'<xf numFmtId="165" fontId="7" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
    // 19 gris centrado
    .'<xf numFmtId="0" fontId="0" fillId="10" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 20 titulo usuario ink bold grande
    .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
    // 21 centrado con borde (celdas de datos normales)
    .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 22 domingo - salmon bold izq
    .'<xf numFmtId="0" fontId="1" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 23 domingo - salmon bold centro
    .'<xf numFmtId="0" fontId="1" fillId="12" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 24 falta/permiso-rojo izq
    .'<xf numFmtId="0" fontId="0" fillId="13" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>'
    // 25 falta/permiso-rojo centro
    .'<xf numFmtId="0" fontId="0" fillId="13" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 26 permiso-amarillo izq
    .'<xf numFmtId="0" fontId="7" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 27 permiso-amarillo centro
    .'<xf numFmtId="0" fontId="7" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 28 sin-salida naranja izq
    .'<xf numFmtId="0" fontId="7" fillId="14" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 29 sin-salida naranja centro
    .'<xf numFmtId="0" fontId="7" fillId="14" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    // 30 header columnas verde
    .'<xf numFmtId="0" fontId="3" fillId="15" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
    // 31 total label gris
    .'<xf numFmtId="0" fontId="1" fillId="16" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
    // 32 total valor gris centro
    .'<xf numFmtId="0" fontId="1" fillId="16" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
    .'</cellXfs>'
    .'</styleSheet>';

    $has_tarifa = ($monto_hora > 0);

    // ── HOJA 1: RESUMEN GENERAL ──────────────────────────────────
    $rows1  = array();
    $mrg1   = array();
    $NC1    = 10; // columnas

    $addR = function($cells, $ht=null) use (&$rows1) { $rows1[] = array($cells, $ht); };

    // Titulo
    $row = array_merge(array($s('REPORTE CONSOLIDADO DE ASISTENCIAS', $S_TITULO)), $e($NC1-1, $S_TITULO));
    $addR($row, 32);
    $rn = count($rows1);
    $mrg1[] = 'A'.$rn.':'.xlsCol($NC1).$rn;

    // Info periodo
    $info = 'Periodo: '.date('d/m/Y',strtotime($desde)).' al '.date('d/m/Y',strtotime($hasta));
    if ($usr_filtro) $info .= '  |  Usuario: '.$usr_filtro;
    if ($monto_hora > 0) $info .= '  |  Tarifa: S/ '.number_format($monto_hora,2,'.',',').'/hora';
    $row = array_merge(array($s($info, $S_GRIS)), $e($NC1-1, $S_GRIS));
    $addR($row, 16);
    $rn = count($rows1);
    $mrg1[] = 'A'.$rn.':'.xlsCol($NC1).$rn;

    $addR($e($NC1, 0));

    // Headers
    $addR(array(
        $s('COLABORADOR', $S_HEADER), $s('DIAS', $S_HEADER), $s('HORAS', $S_HEADER),
        $s('H.EXTRA', $S_HEADER), $s('FALTAS', $S_HEADER), $s('TARDANZAS', $S_HEADER),
        $s('A PAGAR', $S_HEADER), $s('DESCUENTO', $S_HEADER), $s('NETO EST.', $S_HEADER),
        $s('ESTADO', $S_HEADER)
    ), 18);

    $gt_dias=0; $gt_horas=0; $gt_extras=0; $gt_faltas=0; $gt_tard=0; $gt_pago=0; $gt_desc=0;

    foreach ($g as $u => $fechas) {
        $ud=0; $uh=0; $ue=0; $uf=0; $ut=0;
        foreach ($dias_periodo as $dl) {
            if (isset($fechas[$dl]) && ($fechas[$dl]['e'] || $fechas[$dl]['s'])) {
                $ud++;
                $h = 0;
                if ($fechas[$dl]['e'] && $fechas[$dl]['s']) {
                    $h = max(0, round((strtotime($dl.' '.$fechas[$dl]['s']) - strtotime($dl.' '.$fechas[$dl]['e'])) / 3600, 2));
                }
                $uh += $h;
                $ue += max(0, $h - $cfg_extra_umbral);
                if ($fechas[$dl]['e'] && $cfg_hora_ini) {
                    $lim = strtotime($dl.' '.$cfg_hora_ini) + ($cfg_tolerancia_min * 60);
                    if (strtotime($dl.' '.$fechas[$dl]['e']) > $lim) $ut++;
                }
            } else {
                $uf++;
            }
        }
        $upago = $has_tarifa ? round($uh * $monto_hora, 2) : 0;
        $udesc = round($uf * $cfg_descuento, 2);
        $neto  = $upago - $udesc;
        $gt_dias+=$ud; $gt_horas+=$uh; $gt_extras+=$ue; $gt_faltas+=$uf; $gt_tard+=$ut; $gt_pago+=$upago; $gt_desc+=$udesc;

        if ($uf==0 && $ut==0) { $est='Sin incidencias'; $es=$S_OK; }
        elseif ($uf>0 && $ut>0) { $est=$uf.'f / '.$ut.'t'; $es=$S_FALTA; }
        elseif ($uf>0) { $est=$uf.' falta(s)'; $es=$S_FALTA; }
        else { $est=$ut.' tard.'; $es=$S_TARD; }

        $addR(array(
            $s($u, $S_BOLD),
            $n($ud, $S_CTR),
            $n($uh, $S_DEC),
            $ue>0 ? $n($ue, $S_NARJ) : $s('0', $S_CTR),
            $uf>0 ? $n($uf, $S_FALTA) : $s('0', $S_OK),
            $ut>0 ? $n($ut, $S_TARD)  : $s('0', $S_OK),
            $has_tarifa ? $n($upago, $S_VERDE) : $s('-', $S_CTR),
            $has_tarifa && $udesc>0 ? $n($udesc, $S_ROJO) : $s('-', $S_CTR),
            $has_tarifa ? $n($neto, $S_BOLD) : $s('-', $S_CTR),
            $s($est, $es)
        ));
    }

    $addR($e($NC1, 0));
    $addR(array(
        $s('TOTALES', $S_TOTLBL), $n($gt_dias,$S_TOTLBL), $n($gt_horas,$S_TOTNUM),
        $n($gt_extras,$S_TOTNUM), $n($gt_faltas,$S_TOTLBL), $n($gt_tard,$S_TOTLBL),
        $has_tarifa ? $n($gt_pago,$S_TOTNUM)       : $s('-',$S_TOTLBL),
        $has_tarifa ? $n($gt_desc,$S_TOTNUM)       : $s('-',$S_TOTLBL),
        $has_tarifa ? $n($gt_pago-$gt_desc,$S_TOTNUM) : $s('-',$S_TOTLBL),
        $s('', $S_TOTLBL)
    ), 18);

    $cw1 = array(28,9,9,9,8,10,12,12,12,16);
    $sheet1_xml = buildSheetXml($rows1, $mrg1, $cw1, 4);

    // ── HOJAS POR USUARIO (formato plantilla) ────────────────────
    $sheets_data = array();
    $sheet_names = array('Resumen');

    // Constantes de estilo para hojas de usuario
    $S_CTR_BDR  = 21; // centrado con borde, blanco
    $S_SUN      = 22; // domingo salmon bold izq
    $S_SUN_CTR  = 23; // domingo salmon bold centro
    $S_RED_ROW  = 24; // falta/permiso-rojo izq
    $S_RED_CTR  = 25; // falta/permiso-rojo centro
    $S_YEL_ROW  = 26; // permiso-amarillo izq
    $S_YEL_CTR  = 27; // permiso-amarillo centro
    $S_ORG_ROW  = 28; // sin-salida naranja izq
    $S_ORG_CTR  = 29; // sin-salida naranja centro
    $S_GRN_HDR  = 30; // header columnas verde
    $S_TOT2_LBL = 31; // total label gris
    $S_TOT2_VAL = 32; // total valor gris centro

    $mes_nombres = array(
        '01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril',
        '05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto',
        '09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'
    );

    foreach ($g as $u => $fechas) {
        $rowsU = array();
        $mrgU  = array();
        $NC2   = 6; // FECHA | DIA | HORA ENTRADA | HORA SALIDA | HORAS TRAB | OBSERVACIONES

        $addU = function($cells, $ht=null) use (&$rowsU) { $rowsU[] = array($cells, $ht); };

        // Titulo: detectar si es un mes completo
        $d_d = strtotime($desde); $d_h = strtotime($hasta);
        if (date('Y-m',$d_d) === date('Y-m',$d_h) &&
            date('d',$d_d) === '01' && date('d',$d_h) === date('t',$d_h)) {
            $titulo_periodo = ($mes_nombres[date('m',$d_d)] ?? date('m',$d_d)) . '-' . date('Y',$d_d);
        } else {
            $titulo_periodo = date('d/m/Y',$d_d) . ' al ' . date('d/m/Y',$d_h);
        }

        // Fila 1: Titulo "NOMBRE (Mes-Año)"
        $row = array_merge(array($s(strtoupper($u).' ('.$titulo_periodo.')', $S_TITULO)), $e($NC2-1, $S_TITULO));
        $addU($row, 28);
        $rn = count($rowsU);
        $mrgU[] = 'A'.$rn.':'.xlsCol($NC2).$rn;

        // Fila 2: Headers verdes
        $addU(array(
            $s('FECHA',            $S_GRN_HDR),
            $s('DIA',              $S_GRN_HDR),
            $s('HORA DE ENTRADA',  $S_GRN_HDR),
            $s('HORA DE SALIDA',   $S_GRN_HDR),
            $s('HORAS TRABAJADAS', $S_GRN_HDR),
            $s('OBSERVACIONES',    $S_GRN_HDR)
        ), 28);

        $total_min_u = 0;
        $perms_u = $perms_periodo[$u] ?? array();

        foreach ($dias_periodo_full as $dl) {
            $dow     = (int)date('N', strtotime($dl));
            $dia_nom = $dias_nombre[date('l', strtotime($dl))] ?? '';
            $has_perm  = isset($perms_u[$dl]);
            $tipo_perm = $has_perm ? $perms_u[$dl] : '';
            $reg     = $fechas[$dl] ?? null;
            $has_ent = $reg && !empty($reg['e']);
            $has_sal = $reg && !empty($reg['s']);

            // Horas trabajadas
            $h_dec = 0; $h_str = '';
            if ($has_ent && $has_sal) {
                $h_dec = max(0, (strtotime($dl.' '.$reg['s']) - strtotime($dl.' '.$reg['e'])) / 3600);
                $total_min_u += (int)round($h_dec * 60);
                $h_str = asist_hhmm($h_dec);
            }
            $ent_str = $has_ent ? asist_fmt12h($reg['e']) : '-';
            $sal_str = $has_sal ? asist_fmt12h($reg['s']) : '-';

            if ($dow === 7) {
                // DOMINGO
                $addU(array(
                    $s($dl, $S_SUN), $s($dia_nom, $S_SUN),
                    $s('', $S_SUN_CTR), $s('', $S_SUN_CTR),
                    $s('', $S_SUN_CTR), $s('DOMINICAL', $S_SUN)
                ));
            } elseif ($has_perm && !$has_ent && !$has_sal) {
                // Permiso dia completo sin asistencia
                $obs = 'PERMISO POR ' . strtoupper($tipo_perm ?: 'PERMISO');
                $es_rojo = in_array($tipo_perm, array('duelo','enfermedad'));
                $st  = $es_rojo ? $S_RED_ROW : $S_YEL_ROW;
                $stc = $es_rojo ? $S_RED_CTR : $S_YEL_CTR;
                $addU(array(
                    $s($dl, $st), $s($dia_nom, $st),
                    $s('', $stc), $s('', $stc),
                    $s('', $stc), $s($obs, $st)
                ));
            } elseif ($has_ent && $has_sal) {
                // Trabajo (normal o con permiso parcial)
                $obs = $has_perm ? 'PERMISO' : 'Se trabajo normal';
                $st  = $has_perm ? $S_YEL_ROW : $S_NORM;
                $stc = $has_perm ? $S_YEL_CTR : $S_CTR_BDR;
                $addU(array(
                    $s($dl, $st), $s($dia_nom, $st),
                    $s($ent_str, $stc), $s($sal_str, $stc),
                    $s($h_str, $stc), $s($obs, $st)
                ));
            } elseif ($has_ent && !$has_sal) {
                $addU(array(
                    $s($dl, $S_ORG_ROW), $s($dia_nom, $S_ORG_ROW),
                    $s($ent_str, $S_ORG_CTR), $s('-', $S_ORG_CTR),
                    $s('', $S_ORG_CTR), $s('NO REPORTO SU SALIDA', $S_ORG_ROW)
                ));
            } elseif (!$has_ent && $has_sal) {
                $addU(array(
                    $s($dl, $S_ORG_ROW), $s($dia_nom, $S_ORG_ROW),
                    $s('-', $S_ORG_CTR), $s($sal_str, $S_ORG_CTR),
                    $s('', $S_ORG_CTR), $s('NO REPORTO SU ENTRADA', $S_ORG_ROW)
                ));
            } else {
                // Falta (no domingo, sin permiso, sin registros)
                $addU(array(
                    $s($dl, $S_RED_ROW), $s($dia_nom, $S_RED_ROW),
                    $s('-', $S_RED_CTR), $s('-', $S_RED_CTR),
                    $s('', $S_RED_CTR), $s('FALTA', $S_RED_ROW)
                ));
            }
        }

        // Fila TOTAL
        $tot_h = floor($total_min_u / 60);
        $tot_m = str_pad($total_min_u % 60, 2, '0', STR_PAD_LEFT);
        $addU(array(
            $s('', $S_TOT2_LBL), $s('', $S_TOT2_LBL),
            $s('', $S_TOT2_LBL), $s('', $S_TOT2_LBL),
            $s('TOTAL:', $S_TOT2_LBL), $s($tot_h.':'.$tot_m, $S_TOT2_VAL)
        ), 16);

        $cwU = array(12, 12, 15, 15, 16, 26);
        $sheets_data[$u] = buildSheetXml($rowsU, $mrgU, $cwU, 2);

        // Nombre hoja (max 31 chars, sin caracteres especiales)
        $sname = preg_replace('/[\/\\\?\*\[\]:\'"]/', '', $u);
        $sname = substr(trim($sname), 0, 31);
        if (empty($sname)) $sname = 'Hoja'.count($sheet_names);
        $sheet_names[] = $sname;
    }

    // ── CONSTRUIR ZIP ────────────────────────────────────────────
    $total_sheets = 1 + count($sheets_data); // resumen + usuarios

    // Content Types
    $ct  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $ct .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
    $ct .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
    $ct .= '<Default Extension="xml" ContentType="application/xml"/>';
    $ct .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
    for ($i = 1; $i <= $total_sheets; $i++) {
        $ct .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    }
    $ct .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    $ct .= '</Types>';

    // Root rels
    $root_rels  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $root_rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    $root_rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
    $root_rels .= '</Relationships>';

    // Workbook
    $wb  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $wb .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
    $wb .= '<sheets>';
    foreach ($sheet_names as $idx => $sn) {
        $wb .= '<sheet name="'.xe($sn).'" sheetId="'.($idx+1).'" r:id="rId'.($idx+1).'"/>';
    }
    $wb .= '</sheets>';
    $wb .= '</workbook>';

    // Workbook rels
    $wb_rels  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $wb_rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    for ($i = 1; $i <= $total_sheets; $i++) {
        $wb_rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
    }
    $wb_rels .= '<Relationship Id="rId'.($total_sheets+1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    $wb_rels .= '</Relationships>';

    // Crear ZIP
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx_asist_');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return null;

    $zip->addFromString('[Content_Types].xml', $ct);
    $zip->addFromString('_rels/.rels', $root_rels);
    $zip->addFromString('xl/workbook.xml', $wb);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wb_rels);
    $zip->addFromString('xl/styles.xml', $styles_xml);
$zip->addFromString('xl/worksheets/sheet1.xml', ltrim($sheet1_xml));

$si = 2;
foreach ($sheets_data as $u => $sx) {
    $zip->addFromString('xl/worksheets/sheet'.$si.'.xml', ltrim($sx));
    $si++;
}
    $zip->close();
    $content = file_get_contents($tmp);
    @unlink($tmp);
    return $content;
}

// ── EXPORTS ──────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export']==='csv' && $puede_ver_rep && !empty($reporte_data)) {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="asistencias_'.$filtro_desde.'_a_'.$filtro_hasta.'.csv"');
    $out = fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, array('Usuario','Tipo','Fecha','Hora','Foto','GPS','Notas'));
    foreach ($reporte_data as $row) {
        fputcsv($out, array(
            $row['usuario'], strtoupper($row['tipo']),
            date('d/m/Y',strtotime($row['fecha'])), date('H:i',strtotime($row['hora'])),
            !empty($row['foto_path'])?'Si':'No',
            (!empty($row['latitud'])?$row['latitud'].','.$row['longitud']:''),
            $row['notas']??''
        ));
    }
    fclose($out); exit;
}

if (isset($_GET['export']) && $_GET['export']==='xlsx' && $puede_ver_rep) {
    while (ob_get_level() > 0) ob_end_clean();
    $xlsx = xlsxAsistencias(
        $reporte_data, $filtro_desde, $filtro_hasta, $filtro_usr, $monto_hora_filtro,
        $cfg_hora_ini, $cfg_hora_fin, $cfg_extra_umbral, $cfg_descuento, $cfg_tolerancia_min, $conn
    );
    if ($xlsx) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="asistencias_'.$filtro_desde.'_a_'.$filtro_hasta.'.xlsx"');
        header('Content-Length: '.strlen($xlsx));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $xlsx;
    }
    exit;
}

$vista = $_GET['vista'] ?? 'marcar';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Control de Asistencias</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root{--ink:#1e293b;--paper:#f9fafb;--cream:#f3f4f6;--accent:#E91E8C;--gold:#e3c989;--sage:#10b981;--slate:#8B4789;--muted:#6b7280;--card-r:16px;--shadow:0 2px 20px rgba(30,41,59,.08);}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:'DM Sans',sans-serif;background:var(--paper);color:var(--ink);min-height:100vh;}
h1,h2,h3,h4,h5,h6{font-family:Arial,Helvetica,sans-serif;}
.hero{background:var(--ink);color:#fff;padding:0;position:relative;overflow:hidden;}
.hero-bg-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);background-size:40px 40px;pointer-events:none;}
.hero-accent-bar{height:4px;background:linear-gradient(90deg,var(--accent),var(--gold),var(--sage));}
.hero-inner{padding:28px 36px 24px;position:relative;z-index:1;}
.hero-title{font-size:clamp(1.4rem,3vw,2rem);font-weight:800;letter-spacing:-.02em;line-height:1.1;}
.hero-sub{color:rgba(255,255,255,.5);font-size:.82rem;margin-top:4px;}
.hero-clock{font-family:monospace;font-size:clamp(1.8rem,4vw,3rem);font-weight:700;color:var(--gold);letter-spacing:.05em;line-height:1;}
.hero-date{font-size:.78rem;color:rgba(255,255,255,.45);text-transform:uppercase;letter-spacing:.1em;}
.stats-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0;background:var(--ink);border-top:1px solid rgba(255,255,255,.08);}
.stat-pill{padding:18px 20px;border-right:1px solid rgba(255,255,255,.06);}
.stat-pill:last-child{border-right:none;}
.stat-pill-val{font-size:1.7rem;font-weight:800;line-height:1;}
.stat-pill-lbl{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:rgba(255,255,255,.4);margin-top:4px;}
.c-accent{color:var(--accent);}.c-gold{color:var(--gold);}.c-sage{color:#6fcf88!important;}.c-slate{color:#7eb4f7;}.c-warn{color:#f0b429;}
.nav-strip{background:var(--cream);border-bottom:2px solid rgba(13,13,20,.07);padding:0 36px;display:flex;gap:0;overflow-x:auto;}
.nav-strip a{display:inline-flex;align-items:center;gap:7px;padding:14px 20px;font-weight:600;font-size:.82rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);text-decoration:none;border-bottom:3px solid transparent;margin-bottom:-2px;transition:color .2s,border-color .2s;white-space:nowrap;}
.nav-strip a:hover{color:var(--ink);}.nav-strip a.active{color:var(--ink);border-bottom-color:var(--accent);}
.main-wrap{padding:28px 36px;max-width:1400px;margin:0 auto;}
@media(max-width:768px){.main-wrap{padding:16px;}.hero-inner{padding:20px 16px 16px;}.nav-strip{padding:0 8px;}}
.card-x{background:#fff;border-radius:var(--card-r);box-shadow:var(--shadow);border:1px solid rgba(13,13,20,.06);overflow:hidden;}
.card-x-head{padding:18px 24px;border-bottom:1px solid rgba(13,13,20,.06);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.card-x-title{font-weight:700;font-size:.95rem;color:var(--ink);}
.card-x-body{padding:24px;}
.btn-mark{display:inline-flex;align-items:center;gap:10px;padding:14px 32px;border:none;border-radius:10px;font-weight:700;font-size:1rem;cursor:pointer;transition:.2s;}
.btn-entrada{background:var(--sage);color:#fff;box-shadow:0 4px 16px rgba(16,185,129,.3);}
.btn-entrada:hover{background:#0d9669;transform:translateY(-1px);}
.btn-salida{background:var(--accent);color:#fff;box-shadow:0 4px 16px rgba(233,30,140,.3);}
.btn-salida:hover{background:#c01478;transform:translateY(-1px);}
.btn-dis{opacity:.4;cursor:not-allowed;}
.record-item{display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--cream);}
.record-item:last-child{border-bottom:none;}
.tipo-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.dot-entrada{background:var(--sage);}.dot-salida{background:var(--accent);}
.foto-thumb{width:48px;height:48px;border-radius:8px;object-fit:cover;cursor:pointer;border:2px solid var(--cream);}
.foto-placeholder{width:48px;height:48px;border-radius:8px;background:var(--cream);display:flex;align-items:center;justify-content:center;color:var(--muted);}
.badge-x{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.72rem;font-weight:700;}
.badge-entrada{background:#e8f4ec;color:var(--sage);}.badge-salida{background:#fde8e6;color:var(--accent);}
.badge-extra{background:#fff4e0;color:#b45309;}.badge-falta{background:#fde8e6;color:var(--accent);}
.badge-perm{background:#e8f4ec;color:var(--sage);}.badge-tard{background:#fef9c3;color:#854d0e;}
.table-x{width:100%;border-collapse:collapse;font-size:.85rem;}
.table-x th{background:var(--ink);color:#fff;padding:11px 14px;font-weight:600;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;}
.table-x td{padding:10px 14px;border-bottom:1px solid var(--cream);vertical-align:middle;}
.table-x tr:hover td{background:rgba(13,13,20,.02);}
.table-x tr.falta-row td{background:#fff8f7;}.table-x tr.extra-row td{background:#fffbf0;}.table-x tr.tard-row td{background:#fefce8;}
.form-x input,.form-x select,.form-x textarea{width:100%;padding:10px 14px;border:1.5px solid var(--cream);border-radius:8px;font-size:.9rem;background:#fff;color:var(--ink);transition:.2s;}
.form-x input:focus,.form-x select:focus,.form-x textarea:focus{outline:none;border-color:var(--slate);}
.form-x label{display:block;font-size:.78rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:5px;}
.btn-x{display:inline-flex;align-items:center;gap:7px;padding:10px 22px;border:none;border-radius:8px;font-weight:700;font-size:.85rem;cursor:pointer;transition:.15s;}
.btn-ink{background:var(--ink);color:#fff;}.btn-ink:hover{background:#2d3748;}
.btn-sage{background:var(--sage);color:#fff;}.btn-sage:hover{background:#0d9669;}
.btn-acct{background:var(--accent);color:#fff;}.btn-acct:hover{background:#c01478;}
.btn-gold{background:var(--gold);color:var(--ink);}.btn-gold:hover{background:#d4af37;}
.btn-ghost{background:transparent;border:1.5px solid var(--cream);color:var(--ink);}.btn-ghost:hover{background:var(--cream);}
.btn-green-dark{background:#1D6F42;color:#fff;}.btn-green-dark:hover{background:#155232;}
.gps-box{display:flex;align-items:center;gap:10px;padding:10px 16px;border-radius:8px;background:var(--cream);border:1.5px solid rgba(13,13,20,.08);transition:.3s;font-size:.82rem;}
.alert-x{padding:12px 18px;border-radius:8px;font-size:.88rem;font-weight:500;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
.alert-success{background:#e8f4ec;color:var(--sage);border:1px solid #b8dcc4;}
.alert-danger{background:#fde8e6;color:var(--accent);border:1px solid #f5bdb7;}
.alert-warning{background:#fff4e0;color:#a07a10;border:1px solid #f0d78a;}
.cam-wrap{text-align:center;}
.cam-preview{width:100%;max-width:320px;border-radius:12px;background:#111;}
.cam-placeholder{width:280px;height:180px;border-radius:12px;background:var(--ink);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3);margin:0 auto;flex-direction:column;gap:8px;}
.kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:20px;}
.kpi{padding:18px 20px;border-radius:12px;position:relative;overflow:hidden;}
.kpi-val{font-size:1.9rem;font-weight:800;line-height:1;}
.kpi-lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;margin-top:4px;opacity:.7;}
.kpi-dark{background:var(--ink);color:#fff;}.kpi-accent{background:var(--accent);color:#fff;}
.kpi-sage{background:var(--sage);color:#fff;}.kpi-gold{background:var(--gold);color:var(--ink);}
.kpi-cream{background:var(--cream);color:var(--ink);}
.toggle{position:relative;display:inline-block;width:40px;height:22px;}
.toggle input{opacity:0;width:0;height:0;}
.toggle-slider{position:absolute;inset:0;background:var(--cream);border-radius:22px;cursor:pointer;transition:.2s;border:1.5px solid rgba(13,13,20,.1);}
.toggle-slider:before{content:'';position:absolute;height:14px;width:14px;left:3px;top:50%;transform:translateY(-50%);background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 4px rgba(0,0,0,.2);}
.toggle input:checked+.toggle-slider{background:var(--sage);}
.toggle input:checked+.toggle-slider:before{transform:translateY(-50%) translateX(18px);}
.modal-x{display:none;position:fixed;inset:0;background:rgba(13,13,20,.6);z-index:9999;align-items:center;justify-content:center;}
.modal-x.open{display:flex;}
.modal-box{background:#fff;border-radius:16px;padding:28px;width:min(480px,95vw);box-shadow:0 20px 60px rgba(0,0,0,.2);max-height:90vh;overflow-y:auto;}
.modal-title{font-weight:800;font-size:1.1rem;margin-bottom:18px;color:var(--ink);}
.avatar{width:34px;height:34px;border-radius:50%;background:var(--slate);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;}
.tab-usr-strip{display:flex;gap:0;overflow-x:auto;border-bottom:2px solid var(--cream);scrollbar-width:thin;}
.tab-usr{padding:11px 20px;cursor:pointer;font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);border-bottom:3px solid transparent;margin-bottom:-2px;white-space:nowrap;transition:.15s;}
.tab-usr:hover{color:var(--ink);}.tab-usr.active{color:var(--ink);border-bottom-color:var(--accent);}
.tab-pane{display:none;}.tab-pane.active{display:block;}
.pag-btn{padding:6px 13px;border-radius:6px;border:1.5px solid var(--cream);background:#fff;cursor:pointer;font-size:.8rem;font-weight:600;color:var(--ink);transition:.15s;}
.pag-btn:hover{background:var(--cream);}.pag-btn.active{background:var(--ink);color:#fff;border-color:var(--ink);}
</style>
</head>
<body>

<div class="hero">
  <div class="hero-accent-bar"></div>
  <div class="hero-bg-grid"></div>
  <div class="hero-inner">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <div class="hero-title">Control de Asistencias</div>
        <div class="hero-sub"><?php echo htmlspecialchars($usuario_actual); ?> &middot; <?php echo $es_admin?'Administrador':'Colaborador'; ?></div>
      </div>
      <div class="text-end">
        <div class="hero-clock" id="reloj">--:--:--</div>
        <div class="hero-date" id="fecha-hoy-str"></div>
        <a href="loginguindales.php" class="btn-x btn-gold mt-2" style="font-size:.75rem;padding:7px 16px;text-decoration:none;"><i class="fas fa-arrow-left"></i> Dashboard</a>
      </div>
    </div>
  </div>

  <?php if ($es_admin): ?>
  <div class="stats-strip">
    <div class="stat-pill"><div class="stat-pill-val c-sage"><?php echo $usuarios_hoy_in; ?></div><div class="stat-pill-lbl">Presentes hoy</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-accent"><?php echo count($ausentes_hoy); ?></div><div class="stat-pill-lbl">Ausentes hoy</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-gold"><?php echo number_format($total_horas_mes,1); ?>h</div><div class="stat-pill-lbl">Horas mes</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-warn"><?php echo number_format($total_extras_mes,1); ?>h</div><div class="stat-pill-lbl">Horas extra</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-accent"><?php echo $total_faltas; ?></div><div class="stat-pill-lbl">Faltas mes</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-slate"><?php echo $cfg_tarifa>0?'S/'.number_format($cfg_tarifa,2):'--'; ?></div><div class="stat-pill-lbl">Tarifa/hora</div></div>
    <div class="stat-pill"><div class="stat-pill-val" style="color:#6fcf88;">S/ <?php echo number_format(array_sum(array_column($usuarios_stats_mes,'pago')),0,'.',','); ?></div><div class="stat-pill-lbl">Planilla est.</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-accent">S/ <?php echo number_format(array_sum(array_column($usuarios_stats_mes,'descuento')),0,'.',','); ?></div><div class="stat-pill-lbl">Descuentos</div></div>
  </div>
  <?php else:
    $my_stats = $usuarios_stats_mes[$usuario_actual] ?? array('dias'=>0,'horas'=>0,'extras'=>0,'faltas'=>0,'pago'=>0,'descuento'=>0); ?>
  <div class="stats-strip">
    <div class="stat-pill"><div class="stat-pill-val c-sage"><?php echo $my_stats['dias']; ?></div><div class="stat-pill-lbl">Dias asistidos</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-gold"><?php echo number_format($my_stats['horas'],1); ?>h</div><div class="stat-pill-lbl">Horas</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-warn"><?php echo number_format($my_stats['extras'],1); ?>h</div><div class="stat-pill-lbl">H. extra</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-accent"><?php echo $my_stats['faltas']; ?></div><div class="stat-pill-lbl">Faltas</div></div>
    <?php if($cfg_tarifa>0): ?>
    <div class="stat-pill"><div class="stat-pill-val" style="color:#6fcf88;">S/ <?php echo number_format($my_stats['pago'],2); ?></div><div class="stat-pill-lbl">A cobrar</div></div>
    <div class="stat-pill"><div class="stat-pill-val c-accent">-S/ <?php echo number_format($my_stats['descuento'],2); ?></div><div class="stat-pill-lbl">Descuentos</div></div>
    <?php endif; ?>
    <?php if($tiene_entrada_hoy): ?><div class="stat-pill"><div class="stat-pill-val c-sage">OK</div><div class="stat-pill-lbl">Entrada ok</div></div><?php endif; ?>
    <?php if($tiene_salida_hoy): ?><div class="stat-pill"><div class="stat-pill-val c-sage">OK</div><div class="stat-pill-lbl">Salida ok</div></div><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="nav-strip">
  <a href="?vista=marcar" class="<?php echo $vista==='marcar'?'active':''; ?>"><i class="fas fa-fingerprint"></i> Marcar</a>
  <?php if($puede_ver_rep): ?><a href="?vista=reporte" class="<?php echo $vista==='reporte'?'active':''; ?>"><i class="fas fa-chart-bar"></i> Reportes</a><?php endif; ?>
  <?php if($es_admin): ?>
    <a href="?vista=ausentes" class="<?php echo $vista==='ausentes'?'active':''; ?>"><i class="fas fa-user-times"></i> Ausentes<?php if(count($ausentes_hoy)>0): ?> <span style="background:var(--accent);color:#fff;border-radius:10px;padding:1px 7px;font-size:.7rem;"><?php echo count($ausentes_hoy); ?></span><?php endif; ?></a>
    <a href="?vista=permisos_list" class="<?php echo $vista==='permisos_list'?'active':''; ?>"><i class="fas fa-calendar-check"></i> Permisos</a>
    <a href="?vista=config" class="<?php echo $vista==='config'?'active':''; ?>"><i class="fas fa-sliders-h"></i> Configurar</a>
    <a href="?vista=gestion_permisos" class="<?php echo $vista==='gestion_permisos'?'active':''; ?>"><i class="fas fa-shield-alt"></i> Accesos</a>
  <?php endif; ?>
</div>

<div class="main-wrap">

<?php if(!empty($mensaje)): ?>
<div class="alert-x alert-<?php echo $tipo_msg; ?>">
  <?php echo $tipo_msg==='success'?'<i class="fas fa-check-circle"></i>':($tipo_msg==='danger'?'<i class="fas fa-times-circle"></i>':'<i class="fas fa-exclamation-triangle"></i>'); ?>
  <?php echo htmlspecialchars($mensaje); ?>
</div>
<?php endif; ?>

<?php if($vista==='marcar'): ?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-x">
      <div class="card-x-head">
        <span class="card-x-title"><i class="fas fa-camera me-2 text-muted"></i>Marcar Asistencia &mdash; Hoy</span>
        <span style="font-size:.78rem;color:var(--muted);"><?php echo date('d/m/Y'); ?></span>
      </div>
      <div class="card-x-body">
        <?php if(!$puede_marcar): ?>
          <div class="alert-x alert-warning"><i class="fas fa-lock"></i> Sin permiso para marcar asistencia.</div>
        <?php else: ?>
        <div class="cam-wrap mb-4">
          <video id="cameraPreview" class="cam-preview d-none" autoplay playsinline style="max-height:220px;"></video>
          <canvas id="cameraCanvas" class="d-none"></canvas>
          <img id="photoPreview" class="cam-preview d-none" alt="Foto">
          <div id="camPlaceholder" class="cam-placeholder"><i class="fas fa-camera fa-2x"></i><span style="font-size:.8rem;">Activa la camara</span></div>
          <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
            <button type="button" class="btn-x btn-ink" onclick="abrirCamara()"><i class="fas fa-video"></i> Activar</button>
            <button type="button" class="btn-x btn-ghost d-none" id="btnRotar" onclick="rotarCamara()"><i class="fas fa-sync-alt"></i> Rotar</button>
            <button type="button" class="btn-x btn-sage d-none" id="btnCapt" onclick="capturarFoto()"><i class="fas fa-camera"></i> Capturar</button>
            <button type="button" class="btn-x btn-gold d-none" id="btnRetomar" onclick="retomar()"><i class="fas fa-redo"></i> Retomar</button>
          </div>
        </div>
        <form method="POST" enctype="multipart/form-data" id="formAsist" class="form-x">
          <input type="hidden" name="action" value="marcar_asistencia">
          <input type="hidden" name="foto_base64" id="inputFotoB64">
          <input type="hidden" name="latitud" id="inputLat">
          <input type="hidden" name="longitud" id="inputLng">
          <div class="mb-3">
            <div class="gps-box" id="gpsBox">
              <span class="spinner-border spinner-border-sm text-primary flex-shrink-0" id="gpsSpinner"></span>
              <span id="gpsOkIcon" class="d-none">&#128205;</span>
              <span id="gpsErrIcon" class="d-none">&#9888;&#65039;</span>
              <div class="flex-grow-1">
                <div id="gpsTxt" style="font-weight:600;">Obteniendo ubicacion...</div>
                <div id="gpsCoords" style="font-size:.72rem;color:var(--muted);"></div>
              </div>
              <button type="button" class="btn-x btn-ghost d-none py-1 px-2" id="btnRetryGPS" onclick="iniciarGPS()" style="font-size:.72rem;"><i class="fas fa-redo"></i></button>
            </div>
          </div>
          <div class="mb-4"><label>Notas (opcional)</label><input type="text" name="notas" placeholder="Ej: Llegue tarde por trafico..."></div>
          <div class="d-flex gap-3 flex-wrap">
            <?php if(!$tiene_entrada_hoy): ?>
              <button type="submit" name="tipo" value="entrada" class="btn-mark btn-entrada" onclick="return confirmar('entrada')"><i class="fas fa-sign-in-alt"></i> Marcar Entrada</button>
            <?php else: ?>
              <button type="button" class="btn-mark btn-entrada btn-dis" disabled><i class="fas fa-check"></i> Entrada registrada</button>
            <?php endif; ?>
            <?php if($tiene_entrada_hoy && !$tiene_salida_hoy): ?>
              <button type="submit" name="tipo" value="salida" class="btn-mark btn-salida" onclick="return confirmar('salida')"><i class="fas fa-sign-out-alt"></i> Marcar Salida</button>
            <?php elseif($tiene_salida_hoy): ?>
              <button type="button" class="btn-mark btn-salida btn-dis" disabled><i class="fas fa-check"></i> Salida registrada</button>
            <?php else: ?>
              <button type="button" class="btn-mark btn-salida btn-dis" disabled><i class="fas fa-sign-out-alt"></i> Salida</button>
            <?php endif; ?>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-x">
      <div class="card-x-head"><span class="card-x-title"><i class="fas fa-list-ul me-2 text-muted"></i>Registros de hoy</span></div>
      <div class="card-x-body" style="padding:16px 20px;">
        <?php if(empty($records_hoy)): ?>
          <div style="text-align:center;padding:30px;color:var(--muted);"><i class="fas fa-clock fa-2x d-block mb-2"></i> Sin registros hoy</div>
        <?php else: foreach($records_hoy as $rec): ?>
          <div class="record-item">
            <div class="tipo-dot <?php echo $rec['tipo']==='entrada'?'dot-entrada':'dot-salida'; ?>"></div>
            <?php if(!empty($rec['foto_path'])): ?>
              <img src="<?php echo htmlspecialchars($rec['foto_path']); ?>" class="foto-thumb" onclick="verFoto('<?php echo htmlspecialchars($rec['foto_path']); ?>')" alt="Foto">
            <?php else: ?><div class="foto-placeholder"><i class="fas fa-user fa-sm"></i></div><?php endif; ?>
            <div class="flex-grow-1">
              <span class="badge-x <?php echo $rec['tipo']==='entrada'?'badge-entrada':'badge-salida'; ?>"><?php echo strtoupper($rec['tipo']); ?></span>
              <strong style="margin-left:6px;"><?php echo date('H:i',strtotime($rec['hora'])); ?></strong>
              <?php if(!empty($rec['notas'])): ?><div style="font-size:.78rem;color:var(--muted);margin-top:2px;"><?php echo htmlspecialchars($rec['notas']); ?></div><?php endif; ?>
              <?php if(!empty($rec['latitud'])): ?><div style="font-size:.72rem;margin-top:2px;"><a href="https://www.google.com/maps?q=<?php echo $rec['latitud']; ?>,<?php echo $rec['longitud']; ?>" target="_blank" style="color:var(--accent);text-decoration:none;"><i class="fas fa-map-marker-alt"></i> Ver en Maps</a></div><?php endif; ?>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <?php $my_s=$usuarios_stats_mes[$usuario_actual]??array('dias'=>0,'horas'=>0,'extras'=>0,'faltas'=>0,'pago'=>0,'descuento'=>0); ?>
    <div class="card-x mt-3">
      <div class="card-x-head"><span class="card-x-title">Mi resumen &mdash; <?php echo date('F Y'); ?></span></div>
      <div class="card-x-body">
        <div class="kpi-row">
          <div class="kpi kpi-sage"><div class="kpi-val"><?php echo $my_s['dias']; ?></div><div class="kpi-lbl">Dias asistidos</div></div>
          <div class="kpi kpi-gold"><div class="kpi-val"><?php echo number_format($my_s['horas'],1); ?>h</div><div class="kpi-lbl">Horas</div></div>
          <div class="kpi kpi-accent"><div class="kpi-val"><?php echo $my_s['faltas']; ?></div><div class="kpi-lbl">Faltas</div></div>
          <?php if($my_s['extras']>0): ?><div class="kpi kpi-cream" style="border:2px solid var(--gold);"><div class="kpi-val" style="color:var(--gold);"><?php echo number_format($my_s['extras'],1); ?>h</div><div class="kpi-lbl">Extras</div></div><?php endif; ?>
        </div>
        <?php if($cfg_tarifa>0): ?>
        <div style="display:flex;justify-content:space-between;padding:12px 0;border-top:1px solid var(--cream);margin-top:4px;">
          <span style="font-size:.82rem;color:var(--muted);">A cobrar estimado</span><strong style="color:var(--sage);">S/ <?php echo number_format($my_s['pago'],2); ?></strong>
        </div>
        <?php if($my_s['descuento']>0): ?>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid var(--cream);">
          <span style="font-size:.82rem;color:var(--muted);">Descuentos</span><strong style="color:var(--accent);">-S/ <?php echo number_format($my_s['descuento'],2); ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding:12px 0;border-top:2px solid var(--ink);margin-top:4px;">
          <strong>Neto estimado</strong><strong style="color:var(--sage);font-size:1.1rem;">S/ <?php echo number_format($my_s['pago']-$my_s['descuento'],2); ?></strong>
        </div>
        <?php endif; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php elseif($vista==='reporte' && $puede_ver_rep): ?>

<!-- Filtros -->
<div class="card-x mb-4">
  <div class="card-x-head">
    <span class="card-x-title"><i class="fas fa-filter me-2"></i>Filtros y exportacion</span>
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end form-x">
      <input type="hidden" name="vista" value="reporte">
      <div><label>Desde</label><input type="date" name="desde" value="<?php echo htmlspecialchars($filtro_desde); ?>" style="width:148px;"></div>
      <div><label>Hasta</label><input type="date" name="hasta" value="<?php echo htmlspecialchars($filtro_hasta); ?>" style="width:148px;"></div>
      <?php if($es_admin): ?><div><label>Usuario</label><input type="text" name="filtro_usuario" value="<?php echo htmlspecialchars($filtro_usr); ?>" placeholder="Todos" style="width:130px;"></div><?php endif; ?>
      <input type="hidden" name="export" id="exportType" value="">
      <button type="submit" class="btn-x btn-ink" style="margin-top:18px;"><i class="fas fa-filter"></i> Filtrar</button>
      <button type="button" class="btn-x btn-ghost" style="margin-top:18px;" onclick="document.getElementById('exportType').value='csv';this.form.submit();setTimeout(function(){document.getElementById('exportType').value='';},500);"><i class="fas fa-file-csv"></i> CSV</button>
      <button type="button" class="btn-x btn-green-dark" style="margin-top:18px;" onclick="document.getElementById('exportType').value='xlsx';this.form.submit();setTimeout(function(){document.getElementById('exportType').value='';},500);"><i class="fas fa-file-excel"></i> Excel (Resumen + pestanas)</button>
    </form>
  </div>
  <?php if(!empty($reporte_data)): ?>
  <div style="padding:8px 24px;background:#f0fdf4;border-top:1px solid #b8dcc4;font-size:.78rem;color:#155724;font-weight:500;">
    <i class="fas fa-info-circle me-1"></i> El Excel genera: <strong>Hoja Resumen</strong> con todos los colaboradores + <strong>una hoja detallada por cada colaborador</strong> con tardanzas, faltas diarias y totales.
  </div>
  <?php endif; ?>
</div>

<?php if($es_admin && !empty($usuarios_stats_mes)): ?>
<div class="card-x mb-4">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-users me-2"></i>Resumen del mes &mdash; <?php echo date('F Y'); ?></span></div>
  <div class="card-x-body"><div style="overflow-x:auto;">
  <table class="table-x">
    <thead><tr>
      <th>Usuario</th><th>Dias</th><th>Horas</th><th>H.Extra</th><th>Faltas</th>
      <?php if($cfg_tarifa>0): ?><th>A pagar</th><th>Descuento</th><th>Neto</th><?php endif; ?>
    </tr></thead>
    <tbody>
      <?php foreach($usuarios_stats_mes as $u=>$s): ?>
      <tr class="<?php echo $s['faltas']>0?'falta-row':''; ?><?php echo $s['extras']>0?' extra-row':''; ?>">
        <td><div style="display:flex;align-items:center;gap:8px;"><div class="avatar"><?php echo strtoupper(substr($u,0,1)); ?></div><?php echo htmlspecialchars($u); ?></div></td>
        <td><?php echo $s['dias']; ?></td>
        <td><?php echo number_format($s['horas'],1); ?>h</td>
        <td><?php echo $s['extras']>0?'<span class="badge-x badge-extra">'.number_format($s['extras'],1).'h</span>':'--'; ?></td>
        <td><?php echo $s['faltas']>0?'<span class="badge-x badge-falta">'.$s['faltas'].'</span>':'<span class="badge-x badge-perm">OK</span>'; ?></td>
        <?php if($cfg_tarifa>0): ?>
        <td style="color:var(--sage);font-weight:600;">S/ <?php echo number_format($s['pago'],2); ?></td>
        <td style="color:var(--accent);"><?php echo $s['descuento']>0?'-S/ '.number_format($s['descuento'],2):'--'; ?></td>
        <td style="font-weight:700;">S/ <?php echo number_format($s['pago']-$s['descuento'],2); ?></td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div></div>
</div>
<?php endif; ?>

<?php
// Agrupar reporte
$agr_rep = agruparAsistencias($reporte_data);
$usuarios_rep = array_keys($agr_rep);
$dias_es_html = array('Monday'=>'Lunes','Tuesday'=>'Martes','Wednesday'=>'Miercoles',
                       'Thursday'=>'Jueves','Friday'=>'Viernes','Saturday'=>'Sabado','Sunday'=>'Domingo');
?>
<?php if(empty($reporte_data)): ?>
<div class="card-x"><div class="card-x-body" style="text-align:center;padding:40px;color:var(--muted);">Sin registros en el periodo seleccionado.</div></div>
<?php else: ?>
<div class="card-x">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-table me-2"></i>Detalle por colaborador</span></div>

  <div class="tab-usr-strip">
    <?php foreach($usuarios_rep as $idx_u=>$u_tab): ?>
    <div class="tab-usr <?php echo $idx_u===0?'active':''; ?>" onclick="cambiarTab(this,'pane_<?php echo htmlspecialchars($u_tab,ENT_QUOTES); ?>')" >
      <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($u_tab); ?>
    </div>
    <?php endforeach; ?>
  </div>

  <?php foreach($usuarios_rep as $idx_u=>$u_tab):
    $fechas_usr = $agr_rep[$u_tab] ?? array();
    $dias_periodo_rep = array();
    $cur=strtotime($filtro_desde); $fin_ts=strtotime($filtro_hasta);
    while($cur<=$fin_ts){ if(date('N',$cur)<=6) $dias_periodo_rep[]=date('Y-m-d',$cur); $cur+=86400; }
    $PG=15; $total_d=count($dias_periodo_rep);
    // calcular stats de usuario en periodo
    $u_dias=0;$u_horas=0;$u_faltas=0;$u_extras=0;$u_tard=0;
    foreach($dias_periodo_rep as $dl){
      if(isset($fechas_usr[$dl])&&($fechas_usr[$dl]['e']||$fechas_usr[$dl]['s'])){
        $u_dias++; $h=0;
        if($fechas_usr[$dl]['e']&&$fechas_usr[$dl]['s']) $h=max(0,round((strtotime($dl.' '.$fechas_usr[$dl]['s'])-strtotime($dl.' '.$fechas_usr[$dl]['e']))/3600,2));
        $u_horas+=$h; $u_extras+=max(0,$h-$cfg_extra_umbral);
        if($fechas_usr[$dl]['e']&&$cfg_hora_ini){$lim=strtotime($dl.' '.$cfg_hora_ini)+$cfg_tolerancia_min*60;if(strtotime($dl.' '.$fechas_usr[$dl]['e'])>$lim)$u_tard++;}
      } else { $u_faltas++; }
    }
    $u_pago=$cfg_tarifa>0?round($u_horas*$cfg_tarifa,2):0;
    $u_desc=round($u_faltas*$cfg_descuento,2);
  ?>
  <div class="tab-pane <?php echo $idx_u===0?'active':''; ?>" id="pane_<?php echo htmlspecialchars($u_tab,ENT_QUOTES); ?>">
    <!-- KPIs usuario -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:0;border-bottom:1px solid var(--cream);">
      <div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:var(--sage);"><?php echo $u_dias; ?></div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">Dias asist.</div></div>
      <div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:var(--gold);"><?php echo number_format($u_horas,1); ?>h</div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">Horas</div></div>
      <div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:var(--accent);"><?php echo $u_faltas; ?></div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">Faltas</div></div>
      <div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:#854d0e;"><?php echo $u_tard; ?></div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">Tardanzas</div></div>
      <?php if($u_extras>0): ?><div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:#b45309;"><?php echo number_format($u_extras,1); ?>h</div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">H.Extra</div></div><?php endif; ?>
      <?php if($cfg_tarifa>0): ?>
      <div style="padding:12px 18px;border-right:1px solid var(--cream);"><div style="font-size:1.4rem;font-weight:800;color:var(--sage);">S/<?php echo number_format($u_pago,2); ?></div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">A cobrar</div></div>
      <?php if($u_desc>0): ?><div style="padding:12px 18px;"><div style="font-size:1.4rem;font-weight:800;color:var(--accent);">-S/<?php echo number_format($u_desc,2); ?></div><div style="font-size:.67rem;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);">Desc.</div></div><?php endif; ?>
      <?php endif; ?>
    </div>

    <div style="overflow-x:auto;">
    <table class="table-x">
      <thead><tr>
        <th>#</th><th>Fecha</th><th>Dia</th><th>Entrada</th><th>Salida</th>
        <th>Horas</th><th>H.Extra</th><th>Tardanza</th><th>Estado</th><th>Notas</th><th>GPS</th>
        <?php if($es_admin): ?><th>Acc.</th><?php endif; ?>
      </tr></thead>
      <tbody>
      <?php $fila_n=0; foreach($dias_periodo_rep as $dl):
        $fila_n++;
        $dow=date('N',strtotime($dl));
        $dia_nom=isset($dias_es_html[date('l',strtotime($dl))])?$dias_es_html[date('l',strtotime($dl))]:'';
        $es_sab=($dow==6);
        $disp=$fila_n<=15?'':'none';
        if(isset($fechas_usr[$dl])&&($fechas_usr[$dl]['e']||$fechas_usr[$dl]['s'])):
          $reg=$fechas_usr[$dl];
          $ent=$reg['e']?date('H:i',strtotime($reg['e'])):'--';
          $sal=$reg['s']?date('H:i',strtotime($reg['s'])):'--';
          $h=0; if($reg['e']&&$reg['s']) $h=max(0,round((strtotime($dl.' '.$reg['s'])-strtotime($dl.' '.$reg['e']))/3600,2));
          $extra=max(0,$h-$cfg_extra_umbral);
          $es_tarde=false;
          if($reg['e']&&$cfg_hora_ini){$lim=strtotime($dl.' '.$cfg_hora_ini)+$cfg_tolerancia_min*60;if(strtotime($dl.' '.$reg['e'])>$lim)$es_tarde=true;}
          $tr_cls=($extra>0?'extra-row ':' ').($es_tarde?'tard-row':'');
          $id_e=null;$id_s=null;
          foreach($reporte_data as $rrd){if($rrd['usuario']===$u_tab&&$rrd['fecha']===$dl){if($rrd['tipo']==='entrada')$id_e=$rrd['id'];else $id_s=$rrd['id'];}}
      ?>
      <tr class="<?php echo $tr_cls; ?>" style="display:<?php echo $disp; ?>;" data-row="<?php echo $fila_n; ?>">
        <td style="color:var(--muted);font-size:.75rem;"><?php echo $fila_n; ?></td>
        <td <?php echo $es_sab?'style="color:var(--muted);"':''; ?>><?php echo date('d/m/Y',strtotime($dl)); ?></td>
        <td <?php echo $es_sab?'style="color:var(--muted);font-size:.78rem;"':''; ?>><?php echo $dia_nom; ?></td>
        <td><strong><?php echo $ent; ?></strong></td>
        <td><strong><?php echo $sal; ?></strong></td>
        <td><?php echo $h>0?'<strong>'.number_format($h,1).'h</strong>':'--'; ?></td>
        <td><?php echo $extra>0?'<span class="badge-x badge-extra">+'.number_format($extra,1).'h</span>':'--'; ?></td>
        <td><?php echo $es_tarde?'<span class="badge-x badge-tard"><i class="fas fa-clock me-1"></i>Si</span>':'<span style="color:var(--muted);font-size:.75rem;">No</span>'; ?></td>
        <td><?php
          if(!$reg['e']&&!$reg['s']) echo '<span class="badge-x" style="background:#f3f4f6;color:var(--muted);">Sin datos</span>';
          elseif(!$reg['s']) echo '<span class="badge-x badge-tard">Solo entrada</span>';
          elseif(!$reg['e']) echo '<span class="badge-x badge-tard">Solo salida</span>';
          elseif($es_tarde) echo '<span class="badge-x badge-tard">Tardanza</span>';
          elseif($extra>0) echo '<span class="badge-x badge-extra">Con extras</span>';
          else echo '<span class="badge-x badge-perm">Completo</span>';
        ?></td>
        <td style="font-size:.78rem;color:var(--muted);"><?php echo htmlspecialchars($reg['n']??''); ?></td>
        <td><?php if(!empty($reg['es']['latitud'])): ?><a href="https://www.google.com/maps?q=<?php echo $reg['es']['latitud']; ?>,<?php echo $reg['es']['longitud']; ?>" target="_blank" class="btn-x btn-ghost py-1 px-2" style="font-size:.7rem;text-decoration:none;display:inline-flex;"><i class="fas fa-map-marker-alt me-1" style="color:var(--accent);"></i>Maps</a><?php else: ?>--<?php endif; ?></td>
        <?php if($es_admin): ?>
        <td>
          <div style="display:flex;gap:3px;">
            <?php if($id_e): ?><button class="btn-x btn-ghost py-1 px-2" style="font-size:.68rem;" onclick="abrirEdit(<?php echo $id_e; ?>,'entrada','<?php echo $dl; ?>','<?php echo substr($reg['e'],0,5); ?>','')"><i class="fas fa-edit" style="color:var(--sage);"></i></button><?php endif; ?>
            <?php if($id_s): ?><button class="btn-x btn-ghost py-1 px-2" style="font-size:.68rem;" onclick="abrirEdit(<?php echo $id_s; ?>,'salida','<?php echo $dl; ?>','<?php echo substr($reg['s'],0,5); ?>','')"><i class="fas fa-edit" style="color:var(--accent);"></i></button><?php endif; ?>
            <?php if($id_e): ?><form method="POST" style="display:inline;" onsubmit="return confirm('Eliminar?')"><input type="hidden" name="action" value="eliminar_asistencia"><input type="hidden" name="asist_id" value="<?php echo $id_e; ?>"><button type="submit" class="btn-x btn-acct py-1 px-2" style="font-size:.68rem;"><i class="fas fa-trash"></i></button></form><?php endif; ?>
          </div>
        </td>
        <?php endif; ?>
      </tr>
      <?php else: ?>
      <tr class="falta-row" style="display:<?php echo $disp; ?>;" data-row="<?php echo $fila_n; ?>">
        <td style="color:var(--muted);font-size:.75rem;"><?php echo $fila_n; ?></td>
        <td style="color:var(--accent);"><?php echo date('d/m/Y',strtotime($dl)); ?></td>
        <td style="color:var(--accent);"><?php echo $dia_nom; ?></td>
        <td>--</td><td>--</td><td>--</td><td>--</td><td>--</td>
        <td><span class="badge-x badge-falta"><i class="fas fa-times me-1"></i>FALTA</span></td>
        <td></td><td>--</td>
        <?php if($es_admin): ?><td>--</td><?php endif; ?>
      </tr>
      <?php endif; endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php if($total_d>$PG): ?>
    <div style="padding:12px 20px;border-top:1px solid var(--cream);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
      <span style="font-size:.78rem;color:var(--muted);"><?php echo $total_d; ?> dias &middot; paginas de <?php echo $PG; ?></span>
      <div style="display:flex;gap:5px;flex-wrap:wrap;" id="pag_<?php echo htmlspecialchars($u_tab,ENT_QUOTES); ?>">
        <?php $npags=ceil($total_d/$PG); for($pp=1;$pp<=$npags;$pp++): ?>
        <button class="pag-btn <?php echo $pp===1?'active':''; ?>" onclick="irPag('<?php echo htmlspecialchars($u_tab,ENT_QUOTES); ?>',<?php echo $pp; ?>,<?php echo $PG; ?>)"><?php echo $pp; ?></button>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <div style="padding:10px 20px;font-size:.75rem;color:var(--muted);border-top:1px solid var(--cream);">
    <?php echo count($reporte_data); ?> registros &middot; <?php echo date('d/m/Y',strtotime($filtro_desde)); ?> &ndash; <?php echo date('d/m/Y',strtotime($filtro_hasta)); ?>
    &middot; Tarifa: <?php echo $cfg_tarifa>0?'S/ '.number_format($cfg_tarifa,2).'/hora':'Sin configurar'; ?>
    <?php if($cfg_tolerancia_min>0): ?>&middot; Tolerancia: <?php echo $cfg_tolerancia_min; ?> min<?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php elseif($vista==='ausentes' && $es_admin): ?>
<div class="card-x">
  <div class="card-x-head">
    <span class="card-x-title"><i class="fas fa-user-times me-2" style="color:var(--accent);"></i>Ausentes hoy &mdash; <?php echo date('d/m/Y'); ?></span>
    <span style="font-size:.82rem;color:var(--muted);"><?php echo count($ausentes_hoy); ?> de <?php echo count($todos_usuarios); ?></span>
  </div>
  <div class="card-x-body">
    <?php if(empty($ausentes_hoy)): ?>
      <div style="text-align:center;padding:30px;color:var(--sage);"><i class="fas fa-check-circle fa-3x d-block mb-2"></i> Todos asistieron hoy.</div>
    <?php else: ?>
    <div style="overflow-x:auto;"><table class="table-x">
      <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Descuento est.</th></tr></thead>
      <tbody>
        <?php foreach($ausentes_hoy as $aus): ?>
        <tr class="<?php echo !$aus['permiso']?'falta-row':''; ?>">
          <td><div style="display:flex;align-items:center;gap:8px;"><div class="avatar"><?php echo strtoupper(substr($aus['usuario'],0,1)); ?></div><?php echo htmlspecialchars($aus['usuario']); ?><?php if(!empty($aus['nombre'])): ?><span style="font-size:.78rem;color:var(--muted);">(<?php echo htmlspecialchars($aus['nombre']); ?>)</span><?php endif; ?></div></td>
          <td><span style="font-size:.78rem;background:var(--cream);padding:3px 8px;border-radius:4px;"><?php echo htmlspecialchars($aus['rol']??'--'); ?></span></td>
          <td><?php echo $aus['permiso']?'<span class="badge-x badge-perm"><i class="fas fa-calendar-check me-1"></i>Permiso</span>':'<span class="badge-x badge-falta"><i class="fas fa-times me-1"></i>Falta</span>'; ?></td>
          <td><?php echo !$aus['permiso']&&$cfg_descuento>0?'<strong style="color:var(--accent);">-S/ '.number_format($cfg_descuento,2).'</strong>':'--'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if($cfg_descuento>0): $fsf=count(array_filter($ausentes_hoy,function($a){return !$a['permiso'];})); ?>
    <div style="margin-top:14px;padding:14px;background:var(--cream);border-radius:10px;display:flex;justify-content:space-between;align-items:center;">
      <span style="font-weight:600;">Total descuentos hoy</span>
      <strong style="color:var(--accent);font-size:1.1rem;">-S/ <?php echo number_format($fsf*$cfg_descuento,2); ?></strong>
    </div>
    <?php endif; endif; ?>
  </div>
</div>
<div class="card-x mt-4">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-history me-2"></i>Faltas del mes &mdash; <?php echo date('F Y'); ?></span></div>
  <div class="card-x-body">
    <?php $tf=false; foreach($usuarios_stats_mes as $u=>$s) if($s['faltas']>0){$tf=true;break;} ?>
    <?php if(!$tf): ?><div style="text-align:center;padding:20px;color:var(--muted);">Sin faltas este mes.</div><?php else: ?>
    <div style="overflow-x:auto;"><table class="table-x">
      <thead><tr><th>Usuario</th><th>Dias asistidos</th><th>Faltas</th><?php if($cfg_descuento>0): ?><th>Descuento total</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach($usuarios_stats_mes as $u=>$s): if($s['faltas']<1)continue; ?>
        <tr class="falta-row">
          <td><div style="display:flex;align-items:center;gap:8px;"><div class="avatar"><?php echo strtoupper(substr($u,0,1)); ?></div><?php echo htmlspecialchars($u); ?></div></td>
          <td><?php echo $s['dias']; ?></td>
          <td><span class="badge-x badge-falta"><?php echo $s['faltas']; ?></span></td>
          <?php if($cfg_descuento>0): ?><td><strong style="color:var(--accent);">-S/ <?php echo number_format($s['descuento'],2); ?></strong></td><?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
</div>

<?php elseif($vista==='permisos_list' && $es_admin): ?>
<div class="card-x mb-4">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-calendar-plus me-2"></i>Registrar Permiso / Justificacion</span></div>
  <div class="card-x-body form-x">
    <form method="POST"><input type="hidden" name="action" value="agregar_permiso">
      <div class="row g-3">
        <div class="col-md-3"><label>Usuario</label><select name="perm_usuario"><?php foreach($todos_usuarios as $u): ?><option value="<?php echo htmlspecialchars($u['usuario']); ?>"><?php echo htmlspecialchars($u['usuario']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label>Desde</label><input type="date" name="perm_inicio" required></div>
        <div class="col-md-2"><label>Hasta</label><input type="date" name="perm_fin" required></div>
        <div class="col-md-2"><label>Tipo</label><select name="perm_tipo"><option value="vacaciones">Vacaciones</option><option value="enfermedad">Enfermedad</option><option value="personal" selected>Personal</option><option value="otro">Otro</option></select></div>
        <div class="col-md-3"><label>Motivo</label><input type="text" name="perm_motivo" required placeholder="Descripcion breve..."></div>
      </div>
      <button type="submit" class="btn-x btn-sage mt-3"><i class="fas fa-plus"></i> Registrar</button>
    </form>
  </div>
</div>
<div class="card-x">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-list me-2"></i>Permisos registrados</span></div>
  <div style="overflow-x:auto;"><table class="table-x">
    <thead><tr><th>#</th><th>Usuario</th><th>Desde</th><th>Hasta</th><th>Tipo</th><th>Motivo</th><th>Aprobado por</th><th>Accion</th></tr></thead>
    <tbody>
      <?php if(empty($permisos_list)): ?>
        <tr><td colspan="8" style="text-align:center;padding:20px;color:var(--muted);">Sin permisos.</td></tr>
      <?php else: foreach($permisos_list as $p): ?>
      <tr>
        <td><?php echo $p['id']; ?></td><td><?php echo htmlspecialchars($p['usuario']); ?></td>
        <td><?php echo date('d/m/Y',strtotime($p['fecha_inicio'])); ?></td>
        <td><?php echo date('d/m/Y',strtotime($p['fecha_fin'])); ?></td>
        <td><span class="badge-x badge-perm"><?php echo htmlspecialchars($p['tipo_permiso']); ?></span></td>
        <td style="font-size:.82rem;"><?php echo htmlspecialchars($p['motivo']); ?></td>
        <td style="font-size:.78rem;color:var(--muted);"><?php echo htmlspecialchars($p['aprobado_por']??'--'); ?></td>
        <td><form method="POST" onsubmit="return confirm('Eliminar?')"><input type="hidden" name="action" value="eliminar_permiso"><input type="hidden" name="perm_id" value="<?php echo $p['id']; ?>"><button type="submit" class="btn-x btn-acct py-1 px-2" style="font-size:.72rem;"><i class="fas fa-trash"></i></button></form></td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div>

<?php elseif($vista==='config' && $es_admin): ?>
<div class="card-x" style="max-width:600px;">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-sliders-h me-2"></i>Configuracion de Asistencias</span></div>
  <div class="card-x-body form-x">
    <form method="POST"><input type="hidden" name="action" value="guardar_config">
      <div class="mb-4"><label>Tarifa por hora (S/)</label><input type="number" name="tarifa_hora" step="0.01" min="0" value="<?php echo $cfg_tarifa; ?>" placeholder="0.00"><small style="color:var(--muted);font-size:.75rem;display:block;margin-top:4px;">Valor manual. No cambia automaticamente.</small></div>
      <div class="mb-4"><label>Hora de entrada oficial</label><input type="time" name="hora_entrada_oficial" value="<?php echo $cfg_hora_ini; ?>"></div>
      <div class="mb-4"><label>Hora de salida oficial</label><input type="time" name="hora_salida_oficial" value="<?php echo $cfg_hora_fin; ?>"></div>
      <div class="mb-4"><label>Umbral horas extra (horas/dia)</label><input type="number" name="horas_extra_umbral" step="0.5" min="1" max="24" value="<?php echo $cfg_extra_umbral; ?>"><small style="color:var(--muted);font-size:.75rem;display:block;margin-top:4px;">Horas/dia a partir de las cuales se cuenta como hora extra.</small></div>
      <div class="mb-4"><label>Descuento por falta injustificada (S/)</label><input type="number" name="descuento_falta" step="0.01" min="0" value="<?php echo $cfg_descuento; ?>" placeholder="0.00"></div>
      <div class="mb-4">
        <label>Tolerancia de entrada (minutos)</label>
        <input type="number" name="tolerancia_entrada" step="1" min="0" max="120" value="<?php echo $cfg_tolerancia_min; ?>" placeholder="0">
        <small style="color:var(--muted);font-size:.75rem;display:block;margin-top:4px;">Minutos de gracia despues de la hora oficial antes de marcar tardanza.<?php if($cfg_tolerancia_min>0): ?> Limite actual: <?php echo date('H:i',strtotime($cfg_hora_ini.' + '.$cfg_tolerancia_min.' minutes')); ?><?php endif; ?></small>
      </div>
      <div style="background:var(--cream);padding:16px;border-radius:10px;margin-bottom:20px;font-size:.82rem;line-height:1.9;color:var(--muted);">
        <strong style="font-size:.88rem;color:var(--ink);display:block;margin-bottom:6px;">Configuracion activa</strong>
        Tarifa: <strong style="color:var(--ink);"><?php echo $cfg_tarifa>0?'S/ '.number_format($cfg_tarifa,2).'/hora':'No configurada'; ?></strong><br>
        Horario: <strong style="color:var(--ink);"><?php echo $cfg_hora_ini; ?> &ndash; <?php echo $cfg_hora_fin; ?></strong><br>
        Umbral extras: <strong style="color:var(--ink);"><?php echo $cfg_extra_umbral; ?>h/dia</strong><br>
        Descuento/falta: <strong style="color:var(--ink);"><?php echo $cfg_descuento>0?'S/ '.number_format($cfg_descuento,2):'No configurado'; ?></strong><br>
        Tolerancia entrada: <strong style="color:var(--ink);"><?php echo $cfg_tolerancia_min>0?$cfg_tolerancia_min.' minutos':'Sin tolerancia'; ?></strong>
      </div>
      <button type="submit" class="btn-x btn-ink"><i class="fas fa-save"></i> Guardar configuracion</button>
    </form>
  </div>
</div>

<?php elseif($vista==='gestion_permisos' && $es_admin): ?>
<div class="card-x">
  <div class="card-x-head"><span class="card-x-title"><i class="fas fa-shield-alt me-2"></i>Accesos por usuario</span></div>
  <div class="card-x-body" style="padding:0;">
    <table class="table-x">
      <thead><tr><th>Usuario</th><th>Rol</th><th>Puede marcar</th><th>Ver reportes</th></tr></thead>
      <tbody>
        <?php foreach($todos_usuarios as $usr): $pu=$permisos_todos[$usr['usuario']]??array('puede_marcar'=>1,'puede_ver_reportes'=>0); ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:8px;"><div class="avatar"><?php echo strtoupper(substr($usr['usuario'],0,1)); ?></div><?php echo htmlspecialchars($usr['usuario']); ?></div></td>
          <td><span style="font-size:.78rem;background:var(--cream);padding:3px 8px;border-radius:4px;"><?php echo htmlspecialchars($usr['rol']??'--'); ?></span></td>
          <td><form method="POST" style="display:inline;"><input type="hidden" name="action" value="update_permisos"><input type="hidden" name="target_usuario" value="<?php echo htmlspecialchars($usr['usuario']); ?>"><input type="hidden" name="puede_ver_reportes" value="<?php echo $pu['puede_ver_reportes']; ?>"><label class="toggle"><input type="checkbox" name="puede_marcar" <?php echo $pu['puede_marcar']?'checked':''; ?> onchange="this.form.submit()"><span class="toggle-slider"></span></label></form></td>
          <td><form method="POST" style="display:inline;"><input type="hidden" name="action" value="update_permisos"><input type="hidden" name="target_usuario" value="<?php echo htmlspecialchars($usr['usuario']); ?>"><input type="hidden" name="puede_marcar" value="<?php echo $pu['puede_marcar']; ?>"><label class="toggle"><input type="checkbox" name="puede_ver_reportes" <?php echo $pu['puede_ver_reportes']?'checked':''; ?> onchange="this.form.submit()"><span class="toggle-slider"></span></label></form></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div style="text-align:center;margin-top:36px;margin-bottom:12px;">
  <a href="loginguindales.php" class="btn-x btn-ink" style="text-decoration:none;padding:14px 36px;font-size:.95rem;"><i class="fas fa-arrow-left"></i> Volver al Dashboard</a>
</div>
</div>

<?php if($es_admin): ?>
<div class="modal-x" id="modalEditar">
  <div class="modal-box form-x">
    <div class="modal-title"><i class="fas fa-edit me-2"></i>Editar Asistencia</div>
    <form method="POST">
      <input type="hidden" name="action" value="editar_asistencia">
      <input type="hidden" name="asist_id" id="editId">
      <div class="mb-3"><label>Tipo</label><select name="edit_tipo" id="editTipo"><option value="entrada">Entrada</option><option value="salida">Salida</option></select></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label>Fecha</label><input type="date" name="edit_fecha" id="editFecha" required></div>
        <div class="col-6"><label>Hora</label><input type="time" name="edit_hora" id="editHora" step="1" required></div>
      </div>
      <div class="mb-4"><label>Notas</label><input type="text" name="edit_notas" id="editNotas" placeholder="Opcional"></div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn-x btn-ink"><i class="fas fa-save"></i> Guardar</button>
        <button type="button" class="btn-x btn-ghost" onclick="cerrarModal('modalEditar')">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="modal-x" id="modalFoto" onclick="cerrarModal('modalFoto')">
  <div class="modal-box" style="text-align:center;background:transparent;box-shadow:none;padding:0;" onclick="event.stopPropagation()">
    <img id="fotoGrande" src="" alt="Foto" style="max-width:90vw;max-height:85vh;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,.5);">
    <div style="margin-top:10px;"><button class="btn-x btn-acct" onclick="cerrarModal('modalFoto')"><i class="fas fa-times"></i> Cerrar</button></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var dias=['Domingo','Lunes','Martes','Miercoles','Jueves','Viernes','Sabado'];
var meses=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
function tick(){
  var n=new Date();
  var h=String(n.getHours()).padStart(2,'0'),m=String(n.getMinutes()).padStart(2,'0'),s=String(n.getSeconds()).padStart(2,'0');
  var r=document.getElementById('reloj'); if(r) r.textContent=h+':'+m+':'+s;
  var f=document.getElementById('fecha-hoy-str');
  if(f) f.textContent=dias[n.getDay()]+', '+n.getDate()+' de '+meses[n.getMonth()]+' '+n.getFullYear();
}
setInterval(tick,1000); tick();

var stream=null, facing='user';
function abrirCamara(){
  if(stream) stream.getTracks().forEach(function(t){t.stop();});
  navigator.mediaDevices.getUserMedia({video:{facingMode:facing},audio:false}).then(function(st){
    stream=st;
    document.getElementById('cameraPreview').srcObject=st;
    document.getElementById('cameraPreview').classList.remove('d-none');
    document.getElementById('camPlaceholder').classList.add('d-none');
    document.getElementById('photoPreview').classList.add('d-none');
    document.getElementById('btnCapt').classList.remove('d-none');
    document.getElementById('btnRotar').classList.remove('d-none');
    document.getElementById('btnRetomar').classList.add('d-none');
    document.getElementById('inputFotoB64').value='';
  }).catch(function(e){alert('No se pudo acceder a la camara: '+e.message);});
}
function rotarCamara(){facing=facing==='user'?'environment':'user';abrirCamara();}
function capturarFoto(){
  var v=document.getElementById('cameraPreview'),c=document.getElementById('cameraCanvas');
  c.width=v.videoWidth; c.height=v.videoHeight; c.getContext('2d').drawImage(v,0,0);
  var d=c.toDataURL('image/jpeg',.8);
  document.getElementById('inputFotoB64').value=d;
  document.getElementById('photoPreview').src=d;
  document.getElementById('photoPreview').classList.remove('d-none');
  document.getElementById('cameraPreview').classList.add('d-none');
  document.getElementById('btnCapt').classList.add('d-none');
  document.getElementById('btnRotar').classList.add('d-none');
  document.getElementById('btnRetomar').classList.remove('d-none');
  if(stream) stream.getTracks().forEach(function(t){t.stop();});
}
function retomar(){document.getElementById('photoPreview').classList.add('d-none');document.getElementById('inputFotoB64').value='';abrirCamara();}

function iniciarGPS(){
  var box=document.getElementById('gpsBox'),sp=document.getElementById('gpsSpinner'),
      ok=document.getElementById('gpsOkIcon'),er=document.getElementById('gpsErrIcon'),
      tx=document.getElementById('gpsTxt'),co=document.getElementById('gpsCoords'),
      rb=document.getElementById('btnRetryGPS');
  sp.classList.remove('d-none');ok.classList.add('d-none');er.classList.add('d-none');rb.classList.add('d-none');
  tx.textContent='Obteniendo ubicacion...';co.textContent='';
  box.style.background='var(--cream)';box.style.borderColor='rgba(13,13,20,.08)';
  if(!navigator.geolocation){sp.classList.add('d-none');er.classList.remove('d-none');tx.textContent='Geolocalizacion no soportada.';return;}
  navigator.geolocation.getCurrentPosition(function(pos){
    document.getElementById('inputLat').value=pos.coords.latitude.toFixed(6);
    document.getElementById('inputLng').value=pos.coords.longitude.toFixed(6);
    sp.classList.add('d-none');ok.classList.remove('d-none');
    tx.textContent='Ubicacion capturada';tx.style.color='var(--sage)';
    co.textContent=pos.coords.latitude.toFixed(6)+', '+pos.coords.longitude.toFixed(6)+' (+-'+Math.round(pos.coords.accuracy)+'m)';
    box.style.background='#f0fdf4';box.style.borderColor='#b8dcc4';
  },function(err){
    sp.classList.add('d-none');er.classList.remove('d-none');rb.classList.remove('d-none');
    box.style.background='#fff8f0';box.style.borderColor='#ffc89a';
    var msgs={1:'Permiso denegado.',2:'No se pudo obtener ubicacion.',3:'Tiempo agotado.'};
    tx.textContent=msgs[err.code]||'Error GPS.';tx.style.color='var(--accent)';
  },{enableHighAccuracy:true,timeout:15000,maximumAge:0});
}
iniciarGPS();

function confirmar(tipo){
  var lat=document.getElementById('inputLat').value;
  if(!lat&&!confirm('Sin GPS. Continuar sin coordenadas?')) return false;
  var lbl=tipo==='entrada'?'ENTRADA':'SALIDA';
  var t=new Date().toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit'});
  return confirm('Confirmar '+lbl+' a las '+t+'?');
}

function cambiarTab(el,paneId){
  document.querySelectorAll('.tab-usr').forEach(function(t){t.classList.remove('active');});
  document.querySelectorAll('.tab-pane').forEach(function(p){p.classList.remove('active');});
  el.classList.add('active');
  var pane=document.getElementById(paneId);
  if(pane) pane.classList.add('active');
}

function irPag(usr,pg,pgSize){
  var pane=document.getElementById('pane_'+usr);
  if(!pane) return;
  var rows=pane.querySelectorAll('tbody tr[data-row]');
  var ini=(pg-1)*pgSize+1, fin=pg*pgSize;
  rows.forEach(function(r){
    var n=parseInt(r.getAttribute('data-row'));
    r.style.display=(n>=ini&&n<=fin)?'':'none';
  });
  pane.querySelectorAll('.pag-btn').forEach(function(b){b.classList.remove('active');});
  var btns=document.querySelectorAll('#pag_'+usr+' .pag-btn');
  if(btns[pg-1]) btns[pg-1].classList.add('active');
}

function abrirEdit(id,tipo,fecha,hora,notas){
  document.getElementById('editId').value=id;
  document.getElementById('editTipo').value=tipo;
  document.getElementById('editFecha').value=fecha;
  document.getElementById('editHora').value=hora;
  document.getElementById('editNotas').value=notas;
  document.getElementById('modalEditar').classList.add('open');
}
function verFoto(src){document.getElementById('fotoGrande').src=src;document.getElementById('modalFoto').classList.add('open');}
function cerrarModal(id){document.getElementById(id).classList.remove('open');}
document.addEventListener('keydown',function(e){if(e.key==='Escape') document.querySelectorAll('.modal-x.open').forEach(function(m){m.classList.remove('open');});});
</script>
</body>
</html>