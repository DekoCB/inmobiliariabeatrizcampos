<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (isset($_SESSION['user_id']) && isset($_SESSION['tipo_usuario'])) {
    header('Location: indexx.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $host = "localhost";
        $db_name = "u188616411_estetic";
        $username = "u188616411_estetic";
        $password = "Estetic_2025";
        
        $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // LOGIN
        if ($_POST['action'] === 'login') {
            $dni = trim($_POST['dni']);
            $password_input = $_POST['password'];
            
            $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido, email, dni, celular, password, tipo_usuario, estado FROM usuarios WHERE dni = ? AND tipo_usuario = 'cliente' AND estado = 'activo'");
            $stmt->execute([$dni]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password_input, $user['password'])) {
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['usuario_id'] = $user['id_usuario'];
                $_SESSION['nombre'] = $user['nombre'];
                $_SESSION['apellido'] = $user['apellido'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['dni'] = $user['dni'];
                $_SESSION['celular'] = $user['celular'];
                $_SESSION['tipo_usuario'] = $user['tipo_usuario'];
                
                $token = bin2hex(random_bytes(32));
                $ip = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                $stmt_sesion = $conn->prepare("INSERT INTO sesiones (id_usuario, token, ip_address, user_agent, fecha_expiracion) VALUES (?, ?, ?, ?, ?)");
                $stmt_sesion->execute([$user['id_usuario'], $token, $ip, $user_agent, $expiracion]);
                
                $_SESSION['session_token'] = $token;
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'redirect' => 'indexx.php']);
                exit();
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'DNI o contraseña incorrectos']);
            exit();
        }
        
        // REGISTRO
        if ($_POST['action'] === 'register') {
            $dni = trim($_POST['dni']);
            $nombre = trim($_POST['nombre']);
            $apellido = trim($_POST['apellido']);
            $celular = trim($_POST['celular']);
            $email = trim($_POST['email']);
            $password_input = $_POST['password'];
            $password_confirm = $_POST['password_confirm'];
            
            // Validaciones
            if (empty($dni) || empty($nombre) || empty($apellido) || empty($celular) || empty($email) || empty($password_input)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
                exit();
            }
            
            // Validar DNI (8 dígitos para Perú)
            if (!preg_match('/^\d{8}$/', $dni)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'El DNI debe tener 8 dígitos']);
                exit();
            }
            
            // Validar celular (9 dígitos para Perú, empezando con 9)
            if (!preg_match('/^9\d{8}$/', $celular)) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'El celular debe tener 9 dígitos y empezar con 9']);
                exit();
            }
            
            if ($password_input !== $password_confirm) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Las contraseñas no coinciden']);
                exit();
            }
            
            if (strlen($password_input) < 6) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
                exit();
            }
            
            // Verificar si el DNI ya existe en usuarios
            $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE dni = ?");
            $stmt->execute([$dni]);
            if ($stmt->fetch()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Este DNI ya está registrado']);
                exit();
            }
            
            // Verificar si el email ya existe
            $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Este correo ya está registrado']);
                exit();
            }
            
            // Verificar si el celular ya existe
            $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE celular = ?");
            $stmt->execute([$celular]);
            if ($stmt->fetch()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Este número de celular ya está registrado']);
                exit();
            }
            
            // Iniciar transacción para crear usuario Y cliente
            $conn->beginTransaction();
            
            try {
                // 1. Crear usuario
                $password_hash = password_hash($password_input, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO usuarios (dni, nombre, apellido, celular, email, password, tipo_usuario, estado, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, 'cliente', 'activo', NOW())");
                $stmt->execute([$dni, $nombre, $apellido, $celular, $email, $password_hash]);
                
                $new_user_id = $conn->lastInsertId();
                
                // 2. Crear registro en tabla clientes (para que los administradores lo vean)
                $nombre_completo = $nombre . ' ' . $apellido;
                $direccion = ''; // Dirección vacía inicialmente
                
                $stmt_cliente = $conn->prepare("INSERT INTO clientes (nombre, email, telefono, direccion, usuario_id, fecha_registro) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt_cliente->execute([$nombre_completo, $email, $celular, $direccion, $new_user_id]);
                
                // Confirmar transacción
                $conn->commit();
                
                // 3. Crear sesión automáticamente
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['usuario_id'] = $new_user_id;
                $_SESSION['dni'] = $dni;
                $_SESSION['nombre'] = $nombre;
                $_SESSION['apellido'] = $apellido;
                $_SESSION['celular'] = $celular;
                $_SESSION['email'] = $email;
                $_SESSION['tipo_usuario'] = 'cliente';
                
                $token = bin2hex(random_bytes(32));
                $ip = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                $stmt_sesion = $conn->prepare("INSERT INTO sesiones (id_usuario, token, ip_address, user_agent, fecha_expiracion) VALUES (?, ?, ?, ?, ?)");
                $stmt_sesion->execute([$new_user_id, $token, $ip, $user_agent, $expiracion]);
                
                $_SESSION['session_token'] = $token;
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Registro exitoso', 'redirect' => 'indexx.php']);
                exit();
                
            } catch (Exception $e) {
                // Revertir en caso de error
                $conn->rollBack();
                throw $e;
            }
        }
        
    } catch (PDOException $e) {
        error_log("Error: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()]);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Clientes - Sistema Estetic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --card-color: #2c5f4f;
            --card-color-light: #3a7863;
            --card-color-rgb: 44, 95, 79;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-image: url('spa.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.65);
            z-index: 0;
        }

        .back-button {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: white;
            color: var(--card-color);
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }

        .login-container {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.9));
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            max-width: 550px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            position: relative;
            z-index: 1;
            border-top: 4px solid var(--card-color);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            box-shadow: 0 10px 30px rgba(var(--card-color-rgb), 0.4);
        }

        .logo-icon i {
            font-size: 32px;
            color: white;
        }

        h1 {
            font-size: 26px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .subtitle {
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            background: #f3f4f6;
            padding: 5px;
            border-radius: 12px;
        }

        .tab-button {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #6b7280;
        }

        .tab-button.active {
            background: white;
            color: var(--card-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-custom {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            display: none;
            animation: slideDown 0.3s ease;
        }

        .alert-custom.show {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 3px solid #ef4444;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 3px solid #10b981;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 13px;
            display: block;
        }

        .input-group-custom {
            position: relative;
        }

        .input-group-custom i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            z-index: 1;
            font-size: 15px;
        }

        .form-control-custom {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f9fafb;
            font-weight: 500;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--card-color);
            background: white;
            box-shadow: 0 0 0 3px rgba(var(--card-color-rgb), 0.1);
        }

        .input-group-custom:has(.form-control-custom:focus) i {
            color: var(--card-color);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.4s ease;
            background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(var(--card-color-rgb), 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(var(--card-color-rgb), 0.4);
        }

        .btn-submit.loading {
            opacity: 0.8;
            pointer-events: none;
        }

        .spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
        }

        .btn-submit.loading .spinner {
            display: inline-block;
        }

        .btn-submit.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @media (max-width: 576px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .login-container {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <button class="back-button" onclick="window.location.href='loginn.php'">
        <i class="fas fa-arrow-left me-2"></i>Volver
    </button>

    <div class="login-container">
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-user"></i>
            </div>
            <h1>Portal de Clientes</h1>
            <p class="subtitle">Accede o crea tu cuenta</p>
        </div>

        <div class="tabs">
            <button class="tab-button active" onclick="switchTab('login')">Iniciar Sesión</button>
            <button class="tab-button" onclick="switchTab('register')">Registrarse</button>
        </div>

        <div class="alert-custom alert-error" id="alert-mensaje"></div>

        <!-- TAB LOGIN -->
        <div id="tab-login" class="tab-content active">
            <form id="login-form" onsubmit="return handleLogin(event)">
                <div class="form-group">
                    <label class="form-label">DNI</label>
                    <div class="input-group-custom">
                        <i class="fas fa-id-card"></i>
                        <input type="text" class="form-control-custom" name="dni" placeholder="12345678" maxlength="8" pattern="\d{8}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control-custom" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <span class="btn-text"><i class="fas fa-sign-in-alt"></i>Iniciar Sesión</span>
                    <div class="spinner"></div>
                </button>
            </form>
        </div>

        <!-- TAB REGISTRO -->
        <div id="tab-register" class="tab-content">
            <form id="register-form" onsubmit="return handleRegister(event)">
                <div class="form-group">
                    <label class="form-label">DNI</label>
                    <div class="input-group-custom">
                        <i class="fas fa-id-card"></i>
                        <input type="text" class="form-control-custom" name="dni" placeholder="12345678" maxlength="8" pattern="\d{8}" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nombres</label>
                        <div class="input-group-custom">
                            <i class="fas fa-user"></i>
                            <input type="text" class="form-control-custom" name="nombre" placeholder="Juan Carlos" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Apellidos</label>
                        <div class="input-group-custom">
                            <i class="fas fa-user"></i>
                            <input type="text" class="form-control-custom" name="apellido" placeholder="Pérez López" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Número de Celular</label>
                    <div class="input-group-custom">
                        <i class="fas fa-mobile-alt"></i>
                        <input type="tel" class="form-control-custom" name="celular" placeholder="987654321" maxlength="9" pattern="9\d{8}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Correo Electrónico</label>
                    <div class="input-group-custom">
                        <i class="fas fa-envelope"></i>
                        <input type="email" class="form-control-custom" name="email" placeholder="cliente@email.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control-custom" name="password" placeholder="Mínimo 6 caracteres" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirmar Contraseña</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control-custom" name="password_confirm" placeholder="Repite la contraseña" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <span class="btn-text"><i class="fas fa-user-plus"></i>Crear Cuenta</span>
                    <div class="spinner"></div>
                </button>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');

            document.getElementById('alert-mensaje').classList.remove('show');
        }

        function showAlert(mensaje, isSuccess = false) {
            const alert = document.getElementById('alert-mensaje');
            alert.className = `alert-custom ${isSuccess ? 'alert-success' : 'alert-error'} show`;
            alert.innerHTML = `<i class="fas fa-${isSuccess ? 'check' : 'exclamation'}-circle"></i><span>${mensaje}</span>`;
            
            setTimeout(() => {
                alert.classList.remove('show');
            }, 5000);
        }

        async function handleLogin(e) {
            e.preventDefault();
            const form = e.target;
            const btn = form.querySelector('.btn-submit');
            btn.classList.add('loading');

            const formData = new FormData(form);
            formData.append('action', 'login');

            try {
                const response = await fetch('login_cliente.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    showAlert('¡Bienvenido! Redirigiendo...', true);
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1000);
                } else {
                    showAlert(data.message || 'DNI o contraseña incorrectos');
                    btn.classList.remove('loading');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error de conexión. Intenta nuevamente.');
                btn.classList.remove('loading');
            }

            return false;
        }

        async function handleRegister(e) {
            e.preventDefault();
            const form = e.target;
            const btn = form.querySelector('.btn-submit');
            btn.classList.add('loading');

            const formData = new FormData(form);
            formData.append('action', 'register');

            try {
                const response = await fetch('login_cliente.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    showAlert('¡Cuenta creada exitosamente! Redirigiendo...', true);
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1500);
                } else {
                    showAlert(data.message || 'Error al crear la cuenta');
                    btn.classList.remove('loading');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error de conexión. Intenta nuevamente.');
                btn.classList.remove('loading');
            }

            return false;
        }

        // Validación en tiempo real para DNI (solo números)
        document.addEventListener('DOMContentLoaded', function() {
            const dniInputs = document.querySelectorAll('input[name="dni"]');
            dniInputs.forEach(input => {
                input.addEventListener('input', function(e) {
                    this.value = this.value.replace(/\D/g, '').slice(0, 8);
                });
            });

            // Validación en tiempo real para celular
            const celularInput = document.querySelector('input[name="celular"]');
            if (celularInput) {
                celularInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/\D/g, '').slice(0, 9);
                });
            }
        });
    </script>
</body>
</html>