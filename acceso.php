<?php
session_start();

define('MASTER_PASSWORD', 'beatrizcampo#01');
define('ACCESS_REGISTER_PASSWORD', 'beatrizcampo#01');

$error = "";
$mensaje = "";
$registro_error = "";
$registro_success = "";

if(isset($_SESSION['usuario'])) {
    header("Location: loginguindales.php");
    exit();
}

$access_granted = false;
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'verificar_acceso') {
    if (isset($_POST['access_password']) && $_POST['access_password'] === ACCESS_REGISTER_PASSWORD) {
        $access_granted = true;
        $_SESSION['registro_autorizado'] = true;
    } else {
        $registro_error = "Contraseña incorrecta. No tienes autorización para crear usuarios.";
    }
}

if (isset($_SESSION['registro_autorizado']) && $_SESSION['registro_autorizado'] === true) {
    $access_granted = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'registro') {
    if (!isset($_SESSION['registro_autorizado']) || $_SESSION['registro_autorizado'] !== true) {
        $registro_error = "No tienes autorización para crear usuarios.";
    } else {
        $servername = "localhost";
        $username = "u188616411_info";
        $password = "jU3uw&*K6t";
        $dbname = "u188616411_info";
        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            $registro_error = "Error de conexión a la base de datos";
        } else {
            $nombre = $conn->real_escape_string(trim($_POST['nombre']));
            $usuario = $conn->real_escape_string(trim($_POST['usuario']));
            $contrasena = $_POST['contrasena'];
            $confirmar_contrasena = $_POST['confirmar_contrasena'];
            if (isset($_POST['rol']) && !empty($_POST['rol'])) {
                $rol = strtolower(trim($conn->real_escape_string($_POST['rol'])));
            } else {
                $registro_error = "Debes seleccionar o ingresar un rol";
            }
            if (empty($registro_error) && $contrasena !== $confirmar_contrasena) {
                $registro_error = "Las contraseñas no coinciden";
            } else if (empty($registro_error) && strlen($contrasena) < 6) {
                $registro_error = "La contraseña debe tener al menos 6 caracteres";
            } else if (empty($registro_error) && ($rol === 'gerencia' || $rol === 'dueño')) {
                if (!isset($_POST['master_password']) || $_POST['master_password'] !== MASTER_PASSWORD) {
                    $registro_error = "No tienes autorización para crear rol " . strtoupper($rol) . ".";
                } else {
                    $check_sql = "SELECT id FROM usuarios WHERE usuario = '$usuario'";
                    $check_result = $conn->query($check_sql);
                    if ($check_result->num_rows > 0) {
                        $registro_error = "El nombre de usuario ya existe.";
                    } else {
                        $insert_sql = "INSERT INTO usuarios (nombre, usuario, contrasena, rol, fecha_registro) VALUES ('$nombre', '$usuario', '$contrasena', '$rol', NOW())";
                        if ($conn->query($insert_sql) === TRUE) {
                            $registro_success = "Usuario creado exitosamente.";
                            unset($_SESSION['registro_autorizado']);
                        } else {
                            $registro_error = "Error: " . $conn->error;
                        }
                    }
                }
            } else if (empty($registro_error)) {
                $check_sql = "SELECT id FROM usuarios WHERE usuario = '$usuario'";
                $check_result = $conn->query($check_sql);
                if ($check_result->num_rows > 0) {
                    $registro_error = "El nombre de usuario ya existe.";
                } else {
                    $insert_sql = "INSERT INTO usuarios (nombre, usuario, contrasena, rol, fecha_registro) VALUES ('$nombre', '$usuario', '$contrasena', '$rol', NOW())";
                    if ($conn->query($insert_sql) === TRUE) {
                        $registro_success = "Usuario creado exitosamente.";
                        unset($_SESSION['registro_autorizado']);
                    } else {
                        $registro_error = "Error: " . $conn->error;
                    }
                }
            }
            $conn->close();
        }
    }
}

function obtenerPaginasPermitidas($rol) {
    $paginas_base = ['loginguindales.php','añaegresos.php'];
    switch($rol) {
        case 'asesor': return array_merge($paginas_base, ['apata1cliente.php','apata1lotes.php','apata2cliente.php','apata2lotes.php','clientes.php','guindales.php','orcoclientes.php','orcolotes.php','pedregalclientes.php','pedregallotes.php','pilcomayocliente.php','pilcomayolotes.php','sicayacliente.php','sicayalotes.php','selvacliente.php','selvalotes.php','hacilotes.php','hacicliente.php','villalotes.php','villacliente.php']);
        case 'marketing': return array_merge($paginas_base, ['clientes.php','guindales.php']);
        case 'administracion': return array_merge($paginas_base, ['clientes.php','guindales.php']);
        case 'gerencia': return array_merge($paginas_base, ['apata1cliente.php','apata1lotes.php','apata2cliente.php','apata2lotes.php','clientes.php','guindales.php','orcoclientes.php','orcolotes.php','pedregalclientes.php','pedregallotes.php','pilcomayocliente.php','pilcomayolotes.php','sicayacliente.php','sicayalotes.php','selvacliente.php','selvalotes.php','hacilotes.php','hacicliente.php','villalotes.php','villacliente.php','reportes.php','estadisticas.php']);
        case 'dueño': return [];
        default: return $paginas_base;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && (!isset($_POST['action']) || $_POST['action'] == 'login')) {
    $servername = "localhost";
    $username = "u188616411_info";
    $password = "jU3uw&*K6t";
    $dbname = "u188616411_info";
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($servername, $username, $password, $dbname);
    if (!$conn || $conn->connect_error) {
        $error = "Error de conexión a la base de datos. Verifica que MySQL esté corriendo y la base de datos exista.";
    } else {
        $usuario = $conn->real_escape_string($_POST['usuario']);
        $contrasena = $_POST['contrasena'];
        $sql = "SELECT id, nombre, usuario, contrasena, rol, paginas_permitidas FROM usuarios WHERE usuario = '$usuario' AND contrasena = '$contrasena'";
        $result = $conn->query($sql);
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            $rol = strtolower(trim($row['rol']));
            $paginas_permitidas = json_decode($row['paginas_permitidas'], true);
            if (!is_array($paginas_permitidas)) { $paginas_permitidas = []; }
            $_SESSION['id'] = $row['id'];
            $_SESSION['usuario'] = $usuario;
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $rol;
            $_SESSION['paginas_permitidas'] = $paginas_permitidas;
            $_SESSION['responsable_nombre'] = $row['nombre'];
            $_SESSION['es_admin'] = in_array($rol, ['dueño', 'gerencia']);
            header("Location: loginguindales.php");
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos";
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beatriz Campos Inmobiliaria — Acceso</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --pk:   #E8287A;
            --pkhv: #C81F65;
            --pu:   #7B2D8B;
            --pud:  #4A1A57;
            --w:    #FFFFFF;
            --err:  #C0392B;
            --ok:   #1E8449;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            background-color: #140820;
            background-image:
                radial-gradient(ellipse 60% 50% at 15% 20%, rgba(232,40,122,.20) 0%, transparent 60%),
                radial-gradient(ellipse 50% 60% at 85% 80%, rgba(123,45,139,.25) 0%, transparent 55%),
                radial-gradient(ellipse 40% 40% at 55% 10%, rgba(74,26,87,.18) 0%, transparent 50%);
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: repeating-linear-gradient(
                45deg, transparent, transparent 38px,
                rgba(232,40,122,.025) 38px, rgba(232,40,122,.025) 39px
            );
            pointer-events: none;
        }

        .orb {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            animation: floatOrb 9s ease-in-out infinite;
        }
        .orb1 { width:380px; height:380px; background: radial-gradient(circle, rgba(232,40,122,.13), transparent 70%); top:-100px; left:-120px; animation-delay:0s; }
        .orb2 { width:300px; height:300px; background: radial-gradient(circle, rgba(123,45,139,.17), transparent 70%); bottom:-80px; right:-80px; animation-delay:-4s; }
        .orb3 { width:200px; height:200px; background: radial-gradient(circle, rgba(232,40,122,.07), transparent 70%); top:40%; right:8%; animation-delay:-7s; }

        @keyframes floatOrb {
            0%,100% { transform: translateY(0); }
            50%      { transform: translateY(-22px); }
        }

        /* ─── CARD ─── */
        .card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 440px;
            background: rgba(255,255,255,.04);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(232,40,122,.18);
            border-radius: 28px;
            overflow: hidden;
            box-shadow:
                inset 0 0 0 1px rgba(255,255,255,.05),
                0 40px 80px rgba(0,0,0,.55);
            animation: slideUp .65s cubic-bezier(.22,1,.36,1) both;
        }

        @keyframes slideUp {
            from { opacity:0; transform:translateY(36px) scale(.96); }
            to   { opacity:1; transform:translateY(0) scale(1); }
        }

        .card-stripe {
            height: 3px;
            background: linear-gradient(90deg, var(--pk) 0%, var(--pu) 50%, var(--pk) 100%);
            background-size: 200%;
            animation: stripeMove 4s linear infinite;
        }
        @keyframes stripeMove {
            0%   { background-position: 0% 0; }
            100% { background-position: 200% 0; }
        }

        .card-body { padding: 2.4rem 2.4rem 1.8rem; }

        /* ─── LOGO ─── */
        .logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .6rem;
            margin-bottom: 2rem;
        }
        .logo-pill {
            background: rgba(255,255,255,.96);
            border-radius: 14px;
            padding: .85rem 1.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .logo-pill img {
            height: 56px;
            width: auto;
            display: block;
        }
        .logo-pill-fb {
            display: none;
            flex-direction: column;
            align-items: center;
            gap: 3px;
        }
        .logo-pill-fb .fn {
            font-family: 'Cormorant Garamond', serif;
            font-size: 18px; font-weight: 700;
            color: var(--pu); line-height: 1.1;
            text-align: center;
        }
        .logo-pill-fb .fs {
            font-size: 10px; font-weight: 500;
            letter-spacing: .14em; text-transform: uppercase;
            color: var(--pk);
        }
        .logo-tag {
            font-family: 'Cormorant Garamond', serif;
            font-size: 14px; font-weight: 400;
            color: rgba(255,255,255,.38);
            letter-spacing: .05em;
        }

        /* ─── HEADING ─── */
        .heading {
            text-align: center;
            margin-bottom: 1.8rem;
        }
        .heading h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 38px; font-weight: 700;
            color: #fff; line-height: 1;
            margin-bottom: 5px;
        }
        .heading h1 em { color: var(--pk); font-style: normal; }
        .heading p { font-size: 13px; color: rgba(255,255,255,.35); font-weight: 300; }

        /* ─── ALERTS ─── */
        .alert {
            display: flex; align-items: flex-start; gap: 9px;
            padding: 11px 13px; border-radius: 10px;
            font-size: 13px; line-height: 1.5;
            margin-bottom: 1.1rem;
        }
        .alert i { flex-shrink:0; margin-top:1px; font-size: 13px; }
        .a-err { background:rgba(192,57,43,.14); color:#F1948A; border:1px solid rgba(192,57,43,.3); }
        .a-ok  { background:rgba(30,132,73,.14);  color:#82E0AA; border:1px solid rgba(30,132,73,.3); }
        .a-inf { background:rgba(123,45,139,.2);   color:#D7BEF5; border:1px solid rgba(123,45,139,.3); }

        /* ─── FORM ─── */
        .field { display:flex; flex-direction:column; gap:5px; margin-bottom:.9rem; }
        .field label {
            font-size: 11px; font-weight: 500;
            letter-spacing: .07em; text-transform: uppercase;
            color: rgba(255,255,255,.45);
        }
        .field label .req { color: var(--pk); }
        .ir { position: relative; }
        .ir input, .ir select {
            width: 100%;
            padding: 13px 42px 13px 15px;
            background: rgba(255,255,255,.055);
            border: 1px solid rgba(255,255,255,.11);
            border-radius: 11px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: #fff;
            transition: border-color .2s, background .2s, box-shadow .2s;
            appearance: none;
        }
        .ir input::placeholder { color: rgba(255,255,255,.2); }
        .ir select option { background:#1e0a28; color:#fff; }
        .ir input:focus, .ir select:focus {
            outline: none;
            border-color: var(--pk);
            background: rgba(232,40,122,.07);
            box-shadow: 0 0 0 3px rgba(232,40,122,.14);
        }
        .ir .ic {
            position:absolute; right:13px; top:50%;
            transform:translateY(-50%);
            color:rgba(255,255,255,.22); font-size:13px;
            pointer-events:none;
        }
        .fhint { font-size:11px; color:rgba(255,255,255,.25); }

        /* ─── BUTTONS ─── */
        .btn-main {
            display:flex; align-items:center; justify-content:center; gap:8px;
            width:100%; padding:14px;
            background:var(--pk); color:#fff;
            border:none; border-radius:12px;
            font-family:'Inter',sans-serif; font-size:15px; font-weight:500;
            cursor:pointer;
            transition:background .2s,transform .15s,box-shadow .2s;
            box-shadow:0 5px 22px rgba(232,40,122,.38);
            text-decoration:none; margin-top:.3rem;
        }
        .btn-main:hover { background:var(--pkhv); transform:translateY(-2px); box-shadow:0 9px 28px rgba(232,40,122,.48); }
        .btn-main:active { transform:translateY(0); }

        .btn-line {
            display:flex; align-items:center; justify-content:center; gap:8px;
            width:100%; padding:13px;
            background:transparent; color:rgba(255,255,255,.6);
            border:1px solid rgba(255,255,255,.16); border-radius:12px;
            font-family:'Inter',sans-serif; font-size:14px; font-weight:400;
            cursor:pointer;
            transition:border-color .2s,background .2s,color .2s,transform .15s;
            text-decoration:none;
        }
        .btn-line:hover { border-color:var(--pk); color:var(--pk); background:rgba(232,40,122,.06); transform:translateY(-1px); }

        .div-sep {
            display:flex; align-items:center; gap:12px;
            margin:1.1rem 0;
        }
        .div-sep-l { flex:1; height:1px; background:rgba(255,255,255,.09); }
        .div-sep span { font-size:11px; color:rgba(255,255,255,.22); }

        .link-sm { text-align:center; font-size:13px; color:rgba(255,255,255,.3); margin-top:.5rem; }
        .link-sm a { color:rgba(232,40,122,.8); text-decoration:none; font-weight:500; }
        .link-sm a:hover { color:var(--pk); text-decoration:underline; }

        /* ─── FOOTER ─── */
        .card-foot {
            border-top:1px solid rgba(255,255,255,.06);
            padding:.9rem 2.4rem;
            text-align:center;
            font-size:11px; color:rgba(255,255,255,.18);
            letter-spacing:.03em;
        }

        /* ─── MODALES ─── */
        .mwrap {
            display:none; position:fixed; inset:0;
            background:rgba(8,0,14,.78);
            backdrop-filter:blur(10px);
            z-index:999;
            align-items:center; justify-content:center;
            padding:1.5rem;
        }
        .mwrap.open { display:flex; }

        .mbox {
            background:#1c0828;
            border:1px solid rgba(232,40,122,.22);
            border-radius:22px;
            width:100%; max-width:480px;
            max-height:92vh; overflow-y:auto;
            box-shadow:0 28px 64px rgba(0,0,0,.65);
            animation:slideUp .3s cubic-bezier(.22,1,.36,1) both;
        }
        .mbox-stripe { height:3px; background:linear-gradient(90deg,var(--pk),var(--pu)); border-radius:22px 22px 0 0; }
        .mhead {
            padding:1.6rem 1.8rem 1.1rem;
            border-bottom:1px solid rgba(255,255,255,.06);
            position:relative;
        }
        .mhead h2 {
            font-family:'Cormorant Garamond',serif;
            font-size:22px; font-weight:700; color:#fff;
            margin:0 0 3px 0;
        }
        .mhead h2 i { color:var(--pk); margin-right:8px; }
        .mhead p { font-size:13px; color:rgba(255,255,255,.35); }
        .mx {
            position:absolute; right:1.3rem; top:1.3rem;
            width:28px; height:28px; border-radius:50%;
            background:rgba(255,255,255,.06); border:none;
            color:rgba(255,255,255,.45); font-size:14px;
            cursor:pointer; display:flex; align-items:center; justify-content:center;
            transition:background .2s,transform .2s,color .2s;
        }
        .mx:hover { background:rgba(232,40,122,.18); color:var(--pk); transform:rotate(90deg); }
        .mbody { padding:1.4rem 1.8rem 1.8rem; display:flex; flex-direction:column; gap:.9rem; }

        .warnbox {
            display:flex; gap:10px; align-items:flex-start;
            background:rgba(245,166,35,.09);
            border:1px solid rgba(245,166,35,.22);
            border-radius:10px; padding:11px 13px;
            font-size:13px; color:#F8C471; line-height:1.5;
        }
        .warnbox i { color:#F5A623; flex-shrink:0; margin-top:1px; }

        .mfield { display:none; flex-direction:column; gap:.9rem; }
        .mfield.show { display:flex; }

        /* ─── RESPONSIVE ─── */
        @media (max-width:480px) {
            .card-body { padding:2rem 1.5rem 1.5rem; }
            .card-foot { padding:.8rem 1.5rem; }
            .heading h1 { font-size:32px; }
            .mbody { padding:1.2rem 1.3rem 1.5rem; }
            .mhead { padding:1.3rem 1.3rem .9rem; }
        }
    </style>
</head>
<body>

<div class="orb orb1"></div>
<div class="orb orb2"></div>
<div class="orb orb3"></div>

<div class="card">
    <div class="card-stripe"></div>
    <div class="card-body">

        <!-- LOGO -->
        <div class="logo-wrap">
            <div class="logo-pill">
                <img src="beatriz.png" alt="Beatriz Campos Inmobiliaria"
                     onerror="this.style.display='none'; document.getElementById('lfb').style.display='flex';">
                <div id="lfb" class="logo-pill-fb">
                    <svg width="44" height="44" viewBox="0 0 56 56" fill="none">
                        <path d="M6 26L28 6L50 26" stroke="#E8287A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="14" y="26" width="28" height="22" rx="2" fill="#FEF0F6" stroke="#E8287A" stroke-width="2"/>
                        <rect x="23" y="35" width="10" height="13" rx="1" fill="#E8287A"/>
                        <rect x="17" y="30" width="8" height="7" rx="1" fill="#7B2D8B"/>
                        <rect x="31" y="30" width="8" height="7" rx="1" fill="#7B2D8B"/>
                        <path d="M16 50 Q28 44 40 50" stroke="#E8287A" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    </svg>
                    <span class="fn">Beatriz Campos</span>
                    <span class="fs">Inmobiliaria</span>
                </div>
            </div>
            <span class="logo-tag">Sistema de gestión inmobiliaria</span>
        </div>

        <!-- HEADING -->
        <div class="heading">
            <h1>Iniciar <em>sesión</em></h1>
            <p>Ingresa tus credenciales para acceder al sistema</p>
        </div>

        <!-- MENSAJES -->
        <?php if(!empty($error)): ?>
        <div class="alert a-err"><i class="fas fa-circle-xmark"></i><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if(!empty($mensaje)): ?>
        <div class="alert a-inf"><i class="fas fa-circle-info"></i><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <!-- FORM LOGIN -->
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="field">
                <label for="usuario">Usuario</label>
                <div class="ir">
                    <input type="text" id="usuario" name="usuario" placeholder="Tu nombre de usuario" required autocomplete="username">
                    <i class="fas fa-user ic"></i>
                </div>
            </div>
            <div class="field">
                <label for="contrasena">Contraseña</label>
                <div class="ir">
                    <input type="password" id="contrasena" name="contrasena" placeholder="••••••••" required autocomplete="current-password">
                    <i class="fas fa-lock ic"></i>
                </div>
            </div>
            <button type="submit" class="btn-main">
                <i class="fas fa-right-to-bracket"></i> Ingresar al sistema
            </button>
        </form>

        <div class="link-sm"><a href="#">¿Olvidaste tu contraseña?</a></div>

        <div class="div-sep"><div class="div-sep-l"></div><span>o</span><div class="div-sep-l"></div></div>

        <button type="button" class="btn-line" onclick="openM('mAccess')">
            <i class="fas fa-user-plus"></i> Crear nuevo usuario
        </button>

    </div>
    <div class="card-foot">© 2025 Beatriz Campos Inmobiliaria — Todos los derechos reservados</div>
</div>


<!-- ══════════ MODAL ACCESO ══════════ -->
<div id="mAccess" class="mwrap">
    <div class="mbox">
        <div class="mbox-stripe"></div>
        <div class="mhead">
            <button class="mx" onclick="closeM('mAccess')">&#x2715;</button>
            <h2><i class="fas fa-shield-halved"></i>Zona restringida</h2>
            <p>Solo personal autorizado puede registrar usuarios</p>
        </div>
        <div class="mbody">
            <?php if(!empty($registro_error) && !$access_granted): ?>
            <div class="alert a-err"><i class="fas fa-circle-xmark"></i><?php echo htmlspecialchars($registro_error); ?></div>
            <?php endif; ?>
            <div class="alert a-inf"><i class="fas fa-circle-info"></i>Ingresa la contraseña de administrador para continuar.</div>
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <input type="hidden" name="action" value="verificar_acceso">
                <div class="field">
                    <label for="access_password">Contraseña maestra <span class="req">*</span></label>
                    <div class="ir">
                        <input type="password" id="access_password" name="access_password" placeholder="Contraseña de administrador" required autocomplete="off">
                        <i class="fas fa-key ic"></i>
                    </div>
                </div>
                <button type="submit" class="btn-main"><i class="fas fa-unlock"></i> Verificar acceso</button>
            </form>
        </div>
    </div>
</div>


<!-- ══════════ MODAL REGISTRO ══════════ -->
<div id="mRegister" class="mwrap">
    <div class="mbox">
        <div class="mbox-stripe"></div>
        <div class="mhead">
            <button class="mx" onclick="closeM('mRegister')">&#x2715;</button>
            <h2><i class="fas fa-user-plus"></i>Nuevo usuario</h2>
            <p>Completa el formulario para crear la cuenta</p>
        </div>
        <div class="mbody">
            <?php if(!empty($registro_error) && $access_granted): ?>
            <div class="alert a-err"><i class="fas fa-circle-xmark"></i><?php echo htmlspecialchars($registro_error); ?></div>
            <?php endif; ?>
            <?php if(!empty($registro_success)): ?>
            <div class="alert a-ok"><i class="fas fa-circle-check"></i><?php echo htmlspecialchars($registro_success); ?></div>
            <?php endif; ?>

            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="regForm">
                <input type="hidden" name="action" value="registro">

                <div class="field">
                    <label>Nombre completo <span class="req">*</span></label>
                    <div class="ir">
                        <input type="text" name="nombre" required
                               value="<?php echo (isset($_POST['nombre'])&&isset($_POST['action'])&&$_POST['action']=='registro')?htmlspecialchars($_POST['nombre']):''; ?>">
                        <i class="fas fa-user ic"></i>
                    </div>
                </div>

                <div class="field">
                    <label>Nombre de usuario <span class="req">*</span></label>
                    <div class="ir">
                        <input type="text" name="usuario" required
                               value="<?php echo (isset($_POST['usuario'])&&isset($_POST['action'])&&$_POST['action']=='registro')?htmlspecialchars($_POST['usuario']):''; ?>">
                        <i class="fas fa-at ic"></i>
                    </div>
                </div>

                <div class="field">
                    <label>Rol <span class="req">*</span></label>
                    <div class="ir">
                        <select id="reg_rol" name="rol_tipo" onchange="onRol()" required>
                            <option value="">Selecciona un rol</option>
                            <option value="asesor">Asesor</option>
                            <option value="marketing">Marketing</option>
                            <option value="administracion">Administración</option>
                            <option value="gerencia">Gerencia (requiere autorización)</option>
                            <option value="dueño">Dueño (requiere autorización)</option>
                            <option value="custom">Crear rol personalizado</option>
                        </select>
                        <i class="fas fa-id-badge ic"></i>
                    </div>
                </div>

                <div class="field" id="customRolField" style="display:none;">
                    <label>Nombre del rol <span class="req">*</span></label>
                    <div class="ir">
                        <input type="text" id="customRolInput" name="rol_custom" placeholder="Ej: Supervisor, Contabilidad...">
                        <i class="fas fa-pen ic"></i>
                    </div>
                    <span class="fhint">Permisos básicos por defecto.</span>
                </div>

                <input type="hidden" id="rolFinal" name="rol" value="">

                <div class="mfield" id="masterField">
                    <div class="warnbox">
                        <i class="fas fa-triangle-exclamation"></i>
                        <span>Este rol requiere contraseña maestra. Solo personal autorizado puede crearlo.</span>
                    </div>
                    <div class="field">
                        <label>Contraseña maestra <span class="req">*</span></label>
                        <div class="ir">
                            <input type="password" id="masterPwd" name="master_password" placeholder="Contraseña de autorización" autocomplete="off">
                            <i class="fas fa-key ic"></i>
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label>Contraseña personal <span class="req">*</span></label>
                    <div class="ir">
                        <input type="password" id="pwd1" name="contrasena" required minlength="6" placeholder="Mínimo 6 caracteres">
                        <i class="fas fa-lock ic"></i>
                    </div>
                    <span class="fhint">Mínimo 6 caracteres.</span>
                </div>

                <div class="field">
                    <label>Confirmar contraseña <span class="req">*</span></label>
                    <div class="ir">
                        <input type="password" id="pwd2" name="confirmar_contrasena" required minlength="6" placeholder="Repite tu contraseña">
                        <i class="fas fa-lock ic"></i>
                    </div>
                </div>

                <button type="submit" class="btn-main"><i class="fas fa-user-plus"></i> Crear cuenta</button>
            </form>
        </div>
    </div>
</div>

<script>
    function openM(id){ document.getElementById(id).classList.add('open'); document.body.style.overflow='hidden'; }
    function closeM(id){ document.getElementById(id).classList.remove('open'); document.body.style.overflow=''; }
    window.addEventListener('click', function(e){
        ['mAccess','mRegister'].forEach(function(id){ if(e.target===document.getElementById(id)) closeM(id); });
    });

    <?php if($access_granted): ?> openM('mRegister'); <?php endif; ?>
    <?php if(!empty($registro_error)&&!$access_granted): ?> openM('mAccess'); <?php endif; ?>
    <?php if((!empty($registro_error)||!empty($registro_success))&&$access_granted): ?> openM('mRegister'); <?php endif; ?>
    <?php if(!empty($registro_success)): ?> setTimeout(function(){ closeM('mRegister'); }, 3000); <?php endif; ?>

    function onRol(){
        var v=document.getElementById('reg_rol').value;
        var cf=document.getElementById('customRolField');
        var ci=document.getElementById('customRolInput');
        var mf=document.getElementById('masterField');
        var mi=document.getElementById('masterPwd');
        var rf=document.getElementById('rolFinal');
        cf.style.display = v==='custom' ? 'flex':'none';
        ci.required = v==='custom';
        if(v!=='custom'){ ci.value=''; rf.value=v; } else { rf.value=''; }
        var priv = v==='gerencia'||v==='dueño';
        mf.classList.toggle('show', priv);
        mi.required=priv;
        if(!priv) mi.value='';
    }
    document.getElementById('customRolInput').addEventListener('input',function(){
        document.getElementById('rolFinal').value=this.value.toLowerCase().trim();
    });
    document.getElementById('regForm').addEventListener('submit',function(e){
        if(document.getElementById('pwd1').value!==document.getElementById('pwd2').value){
            e.preventDefault(); alert('Las contraseñas no coinciden.');
        }
    });
</script>
</body>
</html>