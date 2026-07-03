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
        
        if ($_POST['action'] === 'login') {
            $email = trim($_POST['email']);
            $password_input = $_POST['password'];
            
            $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido, email, password, tipo_usuario, estado FROM usuarios WHERE email = ? AND tipo_usuario = 'administrador' AND estado = 'activo'");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password_input, $user['password'])) {
                $_SESSION['user_id'] = $user['id_usuario'];
                $_SESSION['usuario_id'] = $user['id_usuario'];
                $_SESSION['nombre'] = $user['nombre'];
                $_SESSION['apellido'] = $user['apellido'];
                $_SESSION['email'] = $user['email'];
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
            echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas']);
            exit();
        }
        
    } catch (PDOException $e) {
        error_log("Error en login: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrador - Sistema Estetic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --gold-accent: #c9a961;
            --gold-light: #d4af6a;
            --card-color: #8b7355;
            --card-color-light: #a68968;
            --card-color-rgb: 139, 115, 85;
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
            max-width: 450px;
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
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 14px;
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
            font-size: 16px;
        }

        .form-control-custom {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 15px;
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

        .btn-login {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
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

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(var(--card-color-rgb), 0.4);
        }

        .btn-login.loading {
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

        .btn-login.loading .spinner {
            display: inline-block;
        }

        .btn-login.loading .btn-text {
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
    </style>
</head>
<body>
    <button class="back-button" onclick="window.location.href='loginn.php'">
        <i class="fas fa-arrow-left me-2"></i>Volver
    </button>

    <div class="login-container">
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1>Administración</h1>
            <p class="subtitle">Acceso al panel de control</p>
        </div>

        <div class="alert-custom alert-error" id="alert-mensaje"></div>

        <form id="login-form" onsubmit="return handleLogin(event)">
            <div class="form-group">
                <label class="form-label">Correo Electrónico</label>
                <div class="input-group-custom">
                    <i class="fas fa-envelope"></i>
                    <input type="email" class="form-control-custom" name="email" placeholder="admin@estetic.com" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Contraseña</label>
                <div class="input-group-custom">
                    <i class="fas fa-lock"></i>
                    <input type="password" class="form-control-custom" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <span class="btn-text"><i class="fas fa-sign-in-alt"></i>Iniciar Sesión</span>
                <div class="spinner"></div>
            </button>
        </form>
    </div>

    <script>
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
            const btn = form.querySelector('.btn-login');
            btn.classList.add('loading');

            const formData = new FormData(form);
            formData.append('action', 'login');

            try {
                const response = await fetch('login_admin.php', {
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
                    showAlert(data.message || 'Credenciales incorrectas');
                    btn.classList.remove('loading');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error de conexión. Intenta nuevamente.');
                btn.classList.remove('loading');
            }

            return false;
        }
    </script>
</body>
</html>