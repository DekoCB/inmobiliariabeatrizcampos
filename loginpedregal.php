<?php
// Archivo: login.php
// Iniciar sesión
session_start();

// Variables para mensajes
$error = "";
$mensaje = "";

// Verificar si ya hay una sesión activa
if(isset($_SESSION['usuario'])) {
    // Si ya hay sesión, redirigir al dashboard
}

// Procesar el formulario cuando se envía
if($_SERVER["REQUEST_METHOD"] == "POST") {
    // Configuración de conexión a la base de datos
$servername = "localhost";
$username = "u188616411_pedregal_leon";
$password = "Pedr3gal";
$dbname = "u188616411_pedregal";   // Cambia esto por el nombre de tu base de datos
    
    // Crear conexión
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Verificar conexión
    if ($conn->connect_error) {
        $error = "Error de conexión a la base de datos: " . $conn->connect_error;
    } else {
        // Obtener valores del formulario
        $usuario = $conn->real_escape_string($_POST['usuario']);
        $contrasena = $_POST['contrasena'];
        
        // Para debugging (quitar en producción)
        $mensaje = "Intentando autenticar usuario: " . $usuario;
        
        // Consulta para verificar las credenciales - VERSIÓN SIMPLIFICADA SIN HASH
        $sql = "SELECT id, nombre, contrasena FROM usuarios WHERE usuario = '$usuario' AND contrasena = '$contrasena'";
        $result = $conn->query($sql);
        
        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();
            // Credenciales correctas, iniciar sesión
            $_SESSION['id'] = $row['id'];
            $_SESSION['usuario'] = $usuario;
            $_SESSION['nombre'] = $row['nombre'];
            
            // Redirigir al dashboard
            header("Location: pedregaldash.php"); // Cambia esto a la ruta de tu dashboard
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
    <title>León Inmobiliaria - Acceso</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;900&family=Montserrat:wght@300;400;500;600;700&family=Cormorant+Garamond:wght@400;500;600&display=swap');
        
        :root {
            /* Paleta de colores de lujo */
            --primary: #c9a55c; /* Dorado elegante */
            --primary-light: #e3c989;
            --primary-dark: #a88339;
            --primary-gradient: linear-gradient(135deg, #c9a55c 0%, #e3c989 50%, #c9a55c 100%);
            --secondary: #141921; /* Negro sofisticado */
            --tertiary: #2c323c;
            --light: #f8f9fa;
            --white: #ffffff;
            --text-dark: #1a1a1a;
            --text-light: #6c757d;
            --error: #d64045;
            
            /* Sombras y efectos */
            --shadow-soft: 0 10px 30px rgba(0, 0, 0, 0.08);
            --shadow-card: 0 15px 35px rgba(0, 0, 0, 0.1);
            --shadow-strong: 0 20px 50px rgba(0, 0, 0, 0.15);
            --shadow-primary: 0 10px 25px rgba(201, 165, 92, 0.25);
            --transition-smooth: all 0.6s cubic-bezier(0.19, 1, 0.22, 1);
            
            /* Tipografía */
            --font-title: 'Playfair Display', serif;
            --font-body: 'Montserrat', sans-serif;
            --font-accent: 'Cormorant Garamond', serif;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        body {
            font-family: var(--font-body);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: var(--light);
            background-image: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            position: relative;
            overflow: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1516156008625-3a9d6067fab5?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            opacity: 0.1;
            filter: blur(2px) saturate(0.8);
            z-index: -1;
        }
        
        .login-wrapper {
            display: flex;
            width: 900px;
            max-width: 95%;
            height: 560px;
            box-shadow: var(--shadow-strong);
            border-radius: 20px;
            overflow: hidden;
            position: relative;
            z-index: 1;
            transition: var(--transition-smooth);
        }
        
        .login-wrapper:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
        }
        
        .branding-side {
            width: 50%;
            background-color: var(--secondary);
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        
        .branding-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1494526585095-c41746248156?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            filter: brightness(0.7) contrast(1.1);
            opacity: 0.65;
            transition: var(--transition-smooth);
        }
        
        .login-wrapper:hover .branding-image {
            transform: scale(1.05);
            filter: brightness(0.6) contrast(1.15);
        }
        
        .branding-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(20, 25, 33, 0.9) 0%, rgba(20, 25, 33, 0.75) 100%);
            z-index: 1;
        }
        
        .branding-content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .logo-container {
            margin-bottom: 30px;
        }
        
        .logo {
            font-family: var(--font-title);
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--white);
            letter-spacing: 1px;
            text-transform: uppercase;
            animation: fadeIn 1.2s both;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        
        .logo span {
            color: var(--primary);
            position: relative;
        }
        
        .logo span::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--primary);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.6s cubic-bezier(0.19, 1, 0.22, 1);
        }
        
        .login-wrapper:hover .logo span::after {
            transform: scaleX(1);
            transform-origin: left;
        }
        
        .branding-tagline {
            font-family: var(--font-accent);
            font-size: 1.8rem;
            color: var(--white);
            font-weight: 400;
            margin-top: 10px;
            opacity: 0.9;
            max-width: 80%;
            letter-spacing: 0.5px;
            line-height: 1.4;
        }
        
        .branding-quote {
            margin-top: auto;
            font-size: 1rem;
            color: var(--white);
            opacity: 0.7;
            font-style: italic;
            letter-spacing: 0.5px;
            line-height: 1.6;
            position: relative;
            padding-left: 20px;
            max-width: 90%;
        }
        
        .branding-quote::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: var(--primary-gradient);
            border-radius: 20px;
        }
        
        .login-side {
            width: 50%;
            background-color: var(--white);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        .corner-decoration {
            position: absolute;
            width: 80px;
            height: 80px;
            top: 0;
            right: 0;
            border-top: 3px solid var(--primary);
            border-right: 3px solid var(--primary);
            opacity: 0.3;
        }
        
        .login-header {
            margin-bottom: 40px;
            text-align: center;
        }
        
        .login-title {
            font-family: var(--font-title);
            font-size: 2rem;
            color: var(--secondary);
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .login-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 2px;
            background: var(--primary-gradient);
            border-radius: 20px;
        }
        
        .login-subtitle {
            font-size: 1rem;
            color: var(--text-light);
            font-weight: 400;
            margin-top: 15px;
        }
        
        .message-container {
            margin-bottom: 20px;
        }
        
        .error-message {
            background-color: rgba(214, 64, 69, 0.1);
            color: var(--error);
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            animation: shakeX 0.75s;
        }
        
        .error-message i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .message {
            background-color: rgba(201, 165, 92, 0.1);
            color: var(--primary-dark);
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .message i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--text-dark);
            font-size: 0.95rem;
            transition: var(--transition-smooth);
        }
        
        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            color: var(--text-dark);
            background-color: rgba(248, 249, 250, 0.7);
            transition: var(--transition-smooth);
            font-family: var(--font-body);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(201, 165, 92, 0.2);
            background-color: var(--white);
        }
        
        .form-group i {
            position: absolute;
            right: 15px;
            top: 45px;
            color: var(--text-light);
            transition: var(--transition-smooth);
        }
        
        .form-group input:focus + i {
            color: var(--primary);
        }
        
        .btn-login {
            background: var(--primary-gradient);
            color: var(--secondary);
            border: none;
            padding: 16px 24px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: var(--shadow-primary);
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(201, 165, 92, 0.35);
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .extra-links {
            text-align: center;
            margin-top: 30px;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .forgot-password {
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-smooth);
        }
        
        .forgot-password:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .separator {
            width: 100%;
            text-align: center;
            margin: 30px 0;
            position: relative;
        }
        
        .separator::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 42%;
            height: 1px;
            background-color: #e0e0e0;
        }
        
        .separator::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            width: 42%;
            height: 1px;
            background-color: #e0e0e0;
        }
        
        .separator span {
            background-color: var(--white);
            padding: 0 15px;
            font-size: 0.9rem;
            color: var(--text-light);
            position: relative;
            z-index: 1;
        }
        
        .social-login {
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .social-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: var(--light);
            color: var(--text-dark);
            transition: var(--transition-smooth);
            cursor: pointer;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        
        .social-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .social-btn.google:hover {
            background-color: #DB4437;
            color: white;
        }
        
        .social-btn.microsoft:hover {
            background-color: #00A4EF;
            color: white;
        }
        
        .footer-text {
            text-align: center;
            margin-top: auto;
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes shakeX {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        /* Responsivo */
        @media (max-width: 992px) {
            .login-wrapper {
                width: 750px;
                height: 520px;
            }
            
            .branding-tagline {
                font-size: 1.6rem;
            }
        }
        
        @media (max-width: 768px) {
            .login-wrapper {
                flex-direction: column;
                width: 450px;
                height: auto;
            }
            
            .branding-side {
                width: 100%;
                padding: 30px;
                height: 200px;
            }
            
            .login-side {
                width: 100%;
                padding: 40px 30px;
            }
            
            .branding-quote {
                display: none;
            }
            
            .branding-tagline {
                font-size: 1.4rem;
                margin-top: 5px;
            }
            
            .logo {
                font-size: 2rem;
            }
        }
        
        @media (max-width: 480px) {
            .login-wrapper {
                width: 95%;
            }
            
            .branding-side {
                height: 180px;
                padding: 25px;
            }
            
            .login-side {
                padding: 30px 25px;
            }
            
            .login-title {
                font-size: 1.8rem;
            }
            
            .branding-tagline {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="branding-side">
            <div class="branding-image"></div>
            <div class="branding-overlay"></div>
            <div class="branding-content">
                <div>
                    <div class="logo-container">
                        <div class="logo">León <span>Inmobiliaria</span></div>
                    </div>
                    <p class="branding-tagline">Excelencia y distinción en bienes raíces.</p>
                </div>
                <p class="branding-quote">"El verdadero lujo es sentirse en casa."</p>
            </div>
        </div>
        
        <div class="login-side">
            <div class="corner-decoration"></div>
            
            <div class="login-header">
                <h2 class="login-title">Bienvenido</h2>
                <p class="login-subtitle">Ingrese sus credenciales para acceder</p>
            </div>
            
            <div class="message-container">
                <?php if(!empty($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if(!empty($mensaje)): ?>
                    <div class="message">
                        <i class="fas fa-info-circle"></i>
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" required>
                    <i class="fas fa-user"></i>
                </div>
                
                <div class="form-group">
                    <label for="contrasena">Contraseña</label>
                    <input type="password" id="contrasena" name="contrasena" required>
                    <i class="fas fa-lock"></i>
                </div>
                
                <button type="submit" class="btn-login">Ingresar</button>
            </form>
            
            <div class="extra-links">
                <a href="#" class="forgot-password">¿Olvidó su contraseña?</a>
            </div>
            
            <div class="separator">
                <span>o</span>
            </div>
            
            <div class="social-login">
                <div class="social-btn google">
                    <i class="fab fa-google"></i>
                </div>
                <div class="social-btn microsoft">
                    <i class="fab fa-microsoft"></i>
                </div>
            </div>
            
            <div class="footer-text">
                © 2025 León Inmobiliaria. Todos los derechos reservados.
            </div>
        </div>
    </div>