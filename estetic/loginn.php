<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Si ya está logueado, redirigir a indexx.php
if (isset($_SESSION['user_id']) && isset($_SESSION['tipo_usuario'])) {
    header('Location: indexx.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Estetic - Acceso</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --gold-accent: #c9a961;
            --gold-light: #d4af6a;
            --gold-dark: #b8935c;
            --text-light: #e4e4e4;
            --text-muted: #a0a0a0;
            --bg-light: #f8f9fa;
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
            background-repeat: no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px 10px;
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
            background: rgba(0, 0, 0, 0.65);
            z-index: 0;
        }

        body::after {
            content: '';
            position: fixed;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(201,169,97,0.08) 0%, transparent 70%);
            animation: pulse 10s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.4; }
            50% { transform: scale(1.1) rotate(5deg); opacity: 0.7; }
        }

        .main-container {
            width: 100%;
            max-width: 1050px;
            position: relative;
            z-index: 1;
        }

        .header-section {
            text-align: center;
            margin-bottom: 20px;
            color: white;
        }

        .header-section .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            box-shadow: 0 10px 30px rgba(201,169,97,0.5);
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        .header-section .logo-icon i {
            font-size: 24px;
            color: var(--primary-dark);
        }

        .header-section h1 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 4px;
            text-shadow: 0 4px 20px rgba(0,0,0,0.8);
            letter-spacing: -1px;
        }

        .header-section p {
            font-size: 13px;
            opacity: 0.95;
            color: var(--text-light);
            font-weight: 400;
            text-shadow: 0 2px 10px rgba(0,0,0,0.5);
        }

        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
            max-width: 1000px;
            margin: 0 auto;
        }

        .access-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.9));
            backdrop-filter: blur(20px);
            border-radius: 18px;
            padding: 32px 26px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.1);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
        }

        .access-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--card-color), var(--card-color-light));
            box-shadow: 0 2px 15px rgba(var(--card-color-rgb), 0.5);
        }

        .access-card::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.5s ease;
            pointer-events: none;
        }

        .access-card:hover::after {
            opacity: 1;
        }

        .access-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 30px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.2);
        }

        .access-card.administrador {
            --card-color: #8b7355;
            --card-color-light: #a68968;
            --card-color-rgb: 139, 115, 85;
        }

        .access-card.cliente {
            --card-color: #2c5f4f;
            --card-color-light: #3a7863;
            --card-color-rgb: 44, 95, 79;
        }

        .access-card.vendedor {
            --card-color: #1e3a5f;
            --card-color-light: #2d5080;
            --card-color-rgb: 30, 58, 95;
        }

        .card-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--card-color), var(--card-color-light));
            box-shadow: 0 10px 30px rgba(var(--card-color-rgb), 0.4);
            position: relative;
        }

        .card-icon::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--card-color-light), var(--card-color));
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .access-card:hover .card-icon::before {
            opacity: 1;
        }

        .card-icon i {
            font-size: 32px;
            color: white;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }

        .card-title {
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            color: #1f2937;
            letter-spacing: -0.5px;
        }

        .card-description {
            text-align: center;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 0;
            min-height: 60px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .cards-container {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .header-section h1 {
                font-size: 26px;
            }

            .access-card {
                padding: 28px 22px;
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .access-card {
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
        }

        .access-card:nth-child(1) { animation-delay: 0.1s; }
        .access-card:nth-child(2) { animation-delay: 0.25s; }
        .access-card:nth-child(3) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="header-section">
            <div class="logo-icon">
                <i class="fas fa-gem"></i>
            </div>
            <h1>Sistema Estetic</h1>
            <p>Gestión Empresarial Premium</p>
        </div>

        <div class="cards-container">
            <div class="access-card administrador" onclick="window.location.href='login_admin.php'">
                <div class="card-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h2 class="card-title">Administración</h2>
                <p class="card-description">
                    Centro de control administrativo. Gestión de usuarios, configuración del sistema y reportes ejecutivos.
                </p>
            </div>

            <div class="access-card cliente" onclick="window.location.href='login_cliente.php'">
                <div class="card-icon">
                    <i class="fas fa-user"></i>
                </div>
                <h2 class="card-title">Clientes</h2>
                <p class="card-description">
                    Portal de clientes. Realiza pedidos, consulta tu historial de compras y gestiona tu perfil.
                </p>
            </div>

            <div class="access-card vendedor" onclick="window.location.href='login_vendedor.php'">
                <div class="card-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h2 class="card-title">Vendedores</h2>
                <p class="card-description">
                    Sistema de ventas y gestión comercial. Registra ventas, gestiona clientes y consulta inventario.
                </p>
            </div>
        </div>
    </div>
</body>
</html>