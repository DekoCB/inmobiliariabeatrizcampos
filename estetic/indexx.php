<?php
require_once 'auth_checkk.php';
require_once 'configg.php';

// Si es cliente, redirigir al catálogo
if (es_cliente()) {
    header('Location: catalogo_cliente.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
    
    
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión Empresarial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
            --shadow: 0 2px 10px rgba(0,0,0,0.08);
            --shadow-hover: 0 4px 20px rgba(201,169,97,0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-light);
            color: #333;
            overflow-x: hidden;
        }

        /* Botón Flotante de Cerrar Sesión */
        .logout-btn {
            position: fixed;
            top: 30px;
            right: 30px;
            z-index: 1001;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            border: none;
            box-shadow: 0 4px 15px rgba(201,169,97,0.3);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: var(--primary-dark);
            font-size: 20px;
        }

        .logout-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 25px rgba(201,169,97,0.4);
            background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
        }

        .logout-btn:active {
            transform: translateY(-1px) scale(0.98);
        }

        .logout-btn i {
            transition: transform 0.3s ease;
        }

        .logout-btn:hover i {
            transform: rotate(-15deg);
        }

        /* Tooltip para el botón */
        .logout-btn::before {
            content: 'Cerrar Sesión';
            position: absolute;
            right: 60px;
            background: var(--primary-dark);
            color: var(--text-light);
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .logout-btn::after {
            content: '';
            position: absolute;
            right: 52px;
            border: 6px solid transparent;
            border-left-color: var(--primary-dark);
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover::before,
        .logout-btn:hover::after {
            opacity: 1;
        }

        /* Sidebar Elegante */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary-dark) 0%, var(--secondary-dark) 100%);
            position: fixed;
            width: 280px;
            left: 0;
            top: 0;
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .sidebar .logo-section {
            padding: 40px 30px 30px;
            border-bottom: 1px solid rgba(201,169,97,0.2);
            text-align: center;
        }

        .sidebar .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(201,169,97,0.3);
        }

        .sidebar .logo-icon i {
            color: var(--primary-dark);
            font-size: 28px;
        }

        .sidebar .logo-text {
            color: var(--text-light);
            font-size: 20px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .sidebar .logo-subtitle {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 400;
            margin-top: 5px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .sidebar a.nav-link {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 14px 30px;
            margin: 2px 15px;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 15px;
            font-weight: 500;
            position: relative;
        }

        .sidebar a.nav-link i {
            margin-right: 15px;
            width: 20px;
            font-size: 18px;
            transition: all 0.3s ease;
        }

        .sidebar a.nav-link:hover {
            background: rgba(201,169,97,0.1);
            color: var(--gold-light);
            transform: translateX(5px);
        }

        .sidebar a.nav-link:hover i {
            transform: scale(1.1);
        }

        .sidebar a.nav-link.active {
            background: linear-gradient(135deg, rgba(201,169,97,0.15), rgba(201,169,97,0.08));
            color: var(--gold-accent);
            box-shadow: 0 2px 10px rgba(201,169,97,0.2);
        }

        .sidebar a.nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 70%;
            background: var(--gold-accent);
            border-radius: 0 4px 4px 0;
        }

        /* Contenido Principal */
        .content {
            margin-left: 280px;
            min-height: 100vh;
            background: var(--bg-light);
            transition: all 0.3s ease;
        }

        .main-content {
            display: none;
            padding: 30px;
        }

        .main-content.active {
            display: block;
            animation: fadeInUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes fadeInUp {
            from { 
                opacity: 0; 
                transform: translateY(20px);
            }
            to { 
                opacity: 1; 
                transform: translateY(0);
            }
        }

        /* Loading State */
        .loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 60vh;
            color: #666;
        }

        .loading i {
            color: var(--gold-accent);
            margin-bottom: 20px;
        }

        .loading-text {
            font-size: 16px;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Cards Mejoradas */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }

        .card-header {
            background: white;
            border-bottom: 1px solid rgba(201,169,97,0.1);
            padding: 20px 25px;
            font-weight: 600;
        }

        /* Botones Elegantes */
        .btn {
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            color: var(--primary-dark);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
            color: var(--primary-dark);
            box-shadow: 0 4px 15px rgba(201,169,97,0.3);
            transform: translateY(-2px);
        }

        /* Badges Elegantes */
        .badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 12px;
        }

        .bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
        }

        .bg-warning {
            background: linear-gradient(135deg, #f59e0b, #d97706) !important;
        }

        .bg-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626) !important;
        }

        .bg-info {
            background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
        }

        /* Tablas Elegantes */
        .table {
            border-radius: 12px;
            overflow: hidden;
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background: rgba(201,169,97,0.05);
            transform: scale(1.01);
        }

        /* Scrollbar Personalizada */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gold-accent);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gold-dark);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }

            .content {
                margin-left: 0;
            }

            .main-content {
                padding: 15px;
            }

            .logout-btn {
                top: 15px;
                right: 15px;
                width: 45px;
                height: 45px;
                font-size: 18px;
            }

            .logout-btn::before {
                display: none;
            }

            .logout-btn::after {
                display: none;
            }
        }

        /* Animaciones Suaves */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Modal Mejorado */
        .modal-content {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }

        .modal-header {
            border-bottom: 1px solid rgba(201,169,97,0.1);
            border-radius: 16px 16px 0 0;
        }

        .modal-footer {
            border-top: 1px solid rgba(201,169,97,0.1);
        }

        /* Form Controls */
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 0.2rem rgba(201,169,97,0.15);
        }

        /* Alert Mejorado */
        .alert {
            border: none;
            border-radius: 12px;
            padding: 15px 20px;
        }
    </style>
</head>
<body>
    <!-- Botón Flotante de Cerrar Sesión -->
    <button class="logout-btn" onclick="cerrarSesion()">
        <i class="fas fa-sign-out-alt"></i>
    </button>

    <!-- Sidebar Elegante -->
    <div class="sidebar">
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-gem"></i>
            </div>
            <div class="logo-text">Sistema Premium</div>
            <div class="logo-subtitle">Gestión Empresarial</div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-link active" data-page="dashboard">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="#almacen" class="nav-link" data-page="almacen">
                <i class="fas fa-warehouse"></i>
                <span>Almacén</span>
            </a>
            <a href="#servicios" class="nav-link" data-page="servicios">
                <i class="fas fa-spa"></i>
                <span>Servicios</span>
            </a>
            <a href="#ventas" class="nav-link" data-page="ventas">
                <i class="fas fa-cash-register"></i>
                <span>Ventas</span>
            </a>
            <a href="#ingresos" class="nav-link" data-page="ingresos">
                <i class="fas fa-arrow-trend-up"></i>
                <span>Ingresos</span>
            </a>
            <a href="#egresos" class="nav-link" data-page="egresos">
                <i class="fas fa-arrow-trend-down"></i>
                <span>Egresos</span>
            </a>
            <a href="#flujo-caja" class="nav-link" data-page="flujo-caja">
                <i class="fas fa-money-bill-wave"></i>
                <span>Flujo de Caja</span>
            </a>
            <a href="#clientes" class="nav-link" data-page="clientes">
                <i class="fas fa-users"></i>
                <span>Clientes</span>
            </a>
            <a href="#recordatorios" class="nav-link" data-page="recordatorios">
                <i class="fas fa-bell"></i>
                <span>Recordatorios</span>
            </a>
        </nav>
    </div>

    <!-- Contenido Principal -->
    <div class="content">
        <div id="dashboard-content" class="main-content active"></div>
        <div id="almacen-content" class="main-content"></div>
        <div id="servicios-content" class="main-content"></div>
        <div id="ventas-content" class="main-content"></div>
        <div id="ingresos-content" class="main-content"></div>
        <div id="egresos-content" class="main-content"></div>
        <div id="flujo-caja-content" class="main-content"></div>
        <div id="clientes-content" class="main-content"></div>
        <div id="recordatorios-content" class="main-content"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para cerrar sesión
        function cerrarSesion() {
            if (confirm('¿Está seguro que desea cerrar sesión?')) {
                window.location.href = 'logoutt.php';
            }
        }

        // Variable para cachear páginas cargadas
        const paginasCargadas = {};

        // Navegación con animaciones suaves
        document.addEventListener('DOMContentLoaded', function() {
            // Limpiar cualquier hash en la URL al cargar
            if (window.location.hash) {
                history.replaceState(null, null, window.location.pathname);
            }
            
            // Asegurar que dashboard esté activo
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
            document.querySelector('[data-page="dashboard"]').classList.add('active');
            
            // Cargar dashboard
            cargarPagina('dashboard');

            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const page = this.getAttribute('data-page');
                    
                    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                    
                    cargarPagina(page);
                    
                    // Actualizar hash en la URL
                    window.location.hash = page;
                });
            });

            window.addEventListener('hashchange', function() {
                const hash = window.location.hash.substring(1);
                if (hash) {
                    const link = document.querySelector(`[data-page="${hash}"]`);
                    if (link) {
                        link.click();
                    }
                } else {
                    // Si no hay hash, volver a dashboard
                    const dashboardLink = document.querySelector('[data-page="dashboard"]');
                    if (dashboardLink) {
                        dashboardLink.click();
                    }
                }
            });
        });

        function cargarPagina(page) {
            const archivoMap = {
                'almacen': 'almacenn.php',
                'clientes': 'clientess.php',
                'dashboard': 'dashboaard.php',
                'egresos': 'egresoss.php',
                'flujo-caja': 'flujo_cajaa.php',
                'ingresos': 'ingresoss.php',
                'recordatorios': 'recordatorioss.php',
                'servicios': 'servicioss.php',
                'ventas': 'ventass.php'
            };

            document.querySelectorAll('.main-content').forEach(content => {
                content.classList.remove('active');
            });

            const contentDiv = document.getElementById(page + '-content');
            
            if (!contentDiv) {
                console.error('No se encontró el contenedor para:', page);
                return;
            }
            
            contentDiv.classList.add('active');
            
            // Páginas que siempre se recargan para mostrar datos actualizados
            const paginasQueSeRecargan = ['flujo-caja', 'egresos', 'ingresos', 'dashboard'];
            
            // Si la página ya está cargada, no la volvemos a cargar (excepto las páginas financieras)
            if (paginasCargadas[page] && !paginasQueSeRecargan.includes(page)) {
                return;
            }
            
            // CRÍTICO: Limpiar scripts antiguos de esta página antes de cargar nuevos
            const oldScripts = contentDiv.querySelectorAll('script[data-page="' + page + '"]');
            oldScripts.forEach(script => script.remove());
            
            contentDiv.innerHTML = `
                <div class="loading">
                    <i class="fas fa-spinner fa-spin fa-3x"></i>
                    <p class="loading-text mt-3">Cargando contenido...</p>
                </div>
            `;

            const archivo = archivoMap[page] || (page + '.php');

            fetch(archivo)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error al cargar: ' + response.status);
                    }
                    return response.text();
                })
                .then(html => {
                    contentDiv.innerHTML = html;
                    
                    // Marcar como cargada
                    paginasCargadas[page] = true;
                    
                    const scripts = contentDiv.querySelectorAll('script');
                    const externalScripts = [];
                    const inlineScripts = [];
                    
                    scripts.forEach(oldScript => {
                        if (oldScript.src) {
                            externalScripts.push(oldScript.src);
                        } else {
                            inlineScripts.push(oldScript.textContent);
                        }
                    });
                    
                    let scriptPromise = Promise.resolve();
                    
                    externalScripts.forEach(src => {
                        scriptPromise = scriptPromise.then(() => {
                            return new Promise((resolve, reject) => {
                                const existingScript = document.querySelector(`script[src="${src}"]`);
                                if (existingScript) {
                                    resolve();
                                    return;
                                }
                                
                                const script = document.createElement('script');
                                script.src = src;
                                script.onload = resolve;
                                script.onerror = reject;
                                document.head.appendChild(script);
                            });
                        });
                    });
                    
                    scriptPromise.then(() => {
                        setTimeout(() => {
                            inlineScripts.forEach(code => {
                                try {
                                    // Envolver el código en un IIFE para evitar contaminación de scope
                                    const wrappedCode = `
                                        (function() {
                                            ${code}
                                        })();
                                    `;
                                    const script = document.createElement('script');
                                    script.textContent = wrappedCode;
                                    script.setAttribute('data-page', page);
                                    contentDiv.appendChild(script);
                                } catch (e) {
                                    console.error('Error ejecutando script:', e);
                                }
                            });
                        }, 50);
                    }).catch(err => {
                        console.error('Error cargando scripts externos:', err);
                        paginasCargadas[page] = false;
                    });
                })
                .catch(error => {
                    console.error('Error:', error);
                    paginasCargadas[page] = false;
                    contentDiv.innerHTML = `
                        <div class="alert alert-danger fade-in">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Error al cargar la página</h5>
                            <p class="mb-1"><strong>Archivo:</strong> ${archivo}</p>
                            <p class="mb-0"><strong>Error:</strong> ${error.message}</p>
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>