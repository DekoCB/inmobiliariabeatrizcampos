    <?php
    session_start();
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

    if (!isset($_SESSION['usuario'])) {
        header("Location: acceso.php");
        exit();
    }

    // Cargar proyectos dinámicos
    $proyectos_dinamicos = [];
    if (file_exists(__DIR__ . '/_proyectos_config.php')) {
        $proyectos_dinamicos = include __DIR__ . '/_proyectos_config.php';
    }
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>Beatriz Campos Inmobiliaria - Dashboard</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Montserrat:wght@300;400;500;600;700;800&display=swap');

            :root {
                --pk:  #E91E8C;
                --pk2: #FF4DB8;
                --pk3: #C0156E;
                --pu:  #7B2D8B;
                --pu2: #A855C8;
                --pu3: #4A1A57;
                --dark:  #08010F;
                --dark2: #110222;
                --dark3: #1C0338;
                --white: #FFFFFF;
                --light: #F7F2FB;
                --text-dark: #1A0330;
                --text-mid:  #6B6B7A;
                --glow-pk: 0 0 20px rgba(233,30,140,0.35);
                --glow-pu: 0 0 20px rgba(123,45,139,0.35);
                --transition: all 0.32s cubic-bezier(0.4, 0, 0.2, 1);
                --font-title: 'Playfair Display', serif;
                --font-body:  'Montserrat', sans-serif;
                --sidebar-width: 260px;
                --topbar-h: 62px;

                /* legacy aliases so existing HTML still works */
                --primary: #E91E8C;
                --primary-light: #FF4DB8;
                --primary-dark: #C0156E;
                --morado: #7B2D8B;
                --morado-light: #A855C8;
                --morado-dark: #4A1A57;
                --shadow-soft: 0 8px 28px rgba(123,45,139,0.12);
                --shadow-strong: 0 20px 50px rgba(123,45,139,0.22);
                --transition-smooth: all 0.32s cubic-bezier(0.4,0,0.2,1);
            }
            
            * { margin: 0; padding: 0; box-sizing: border-box; }

            body {
                background:
                    radial-gradient(ellipse 70% 55% at 12% 8%,  rgba(123,45,139,0.40) 0%, transparent 55%),
                    radial-gradient(ellipse 55% 60% at 88% 88%, rgba(233,30,140,0.25) 0%, transparent 55%),
                    radial-gradient(ellipse 45% 35% at 55% 45%, rgba(100,30,130,0.22) 0%, transparent 58%),
                    linear-gradient(135deg, #0c0128 0%, #160238 45%, #1c0445 100%);
                color: rgba(255,255,255,0.88);
                font-family: var(--font-body);
                font-weight: 400;
                line-height: 1.6;
                letter-spacing: 0.2px;
                overflow-x: hidden;
            }

            /* ══════════════════════════════════════
            SIDEBAR
            ══════════════════════════════════════ */
            .sidebar {
                position: fixed;
                left: 0; top: 0;
                width: var(--sidebar-width);
                height: 100vh;
                background: linear-gradient(180deg,
                    #060014 0%,
                    #0a0220 20%,
                    #0f0330 40%,
                    #150440 60%,
                    #1a054e 80%,
                    #1f0658 100%);
                z-index: 1000;
                transform: translateX(0);
                transition: transform 0.38s cubic-bezier(0.4,0,0.2,1);
                overflow-y: auto;
                overflow-x: hidden;
                border-right: 1px solid rgba(233,30,140,0.28);
                box-shadow: 6px 0 50px rgba(2,0,7,0.95), 0 0 0 1px rgba(233,30,140,0.10);
            }

            .sidebar::before {
                content: '';
                position: absolute; inset: 0;
                background:
                    radial-gradient(ellipse 280% 90% at 50% -30%,
                        rgba(233,30,140,0.95) 0%,
                        rgba(233,30,140,0.55) 22%,
                        rgba(168,30,120,0.20) 45%,
                        transparent 62%),
                    radial-gradient(ellipse 130% 80% at 105% 22%, rgba(255,77,184,0.20) 0%, transparent 52%),
                    radial-gradient(ellipse 90%  65% at -5%  75%, rgba(80,10,120,0.28) 0%,  transparent 55%),
                    radial-gradient(ellipse 60%  40% at 50% 100%, rgba(30,5,70,0.40) 0%, transparent 60%);
                pointer-events: none; z-index: 0;
                animation: sidebarPulse 5s ease-in-out infinite;
            }

            @keyframes sidebarPulse {
                0%, 100% { opacity: 0.78; }
                50%       { opacity: 1.00; }
            }

            .sidebar::after {
                content: '';
                position: absolute; top: 0; left: 0; right: 0; height: 160px;
                background: linear-gradient(180deg,
                    rgba(255,130,210,0.18) 0%,
                    rgba(233,30,140,0.06) 35%,
                    transparent 100%);
                pointer-events: none; z-index: 0;
            }

            .sidebar.collapsed { transform: translateX(-100%); }

            .sidebar::-webkit-scrollbar { width: 3px; }
            .sidebar::-webkit-scrollbar-thumb {
                background: linear-gradient(180deg, var(--pk), var(--pu));
                border-radius: 3px;
            }
            .sidebar::-webkit-scrollbar-track { background: transparent; }

            /* Header */
            .sidebar-header {
                padding: 28px 18px 22px;
                text-align: center;
                position: relative;
                z-index: 1;
                cursor: pointer;
            }

            .sidebar-header::after {
                content: '';
                position: absolute;
                bottom: 0; left: 8%; right: 8%;
                height: 1px;
                background: linear-gradient(90deg,
                    transparent, rgba(168,85,200,0.6), rgba(123,45,139,0.4), transparent);
            }

            .sidebar-logo-icon {
                display: block;
                margin: 0 auto 10px;
                width: 130px; height: auto;
                filter: drop-shadow(0 0 14px rgba(233,30,140,0.45));
                transition: filter 0.3s;
                position: relative; z-index: 1;
            }
            .sidebar-header:hover .sidebar-logo-icon {
                filter: drop-shadow(0 0 24px rgba(233,30,140,0.75));
            }

            .sidebar-logo {
                font-family: var(--font-title);
                font-size: 1.3rem; font-weight: 900;
                color: var(--white);
                letter-spacing: 0.4px; margin-bottom: 3px; line-height: 1.2;
                position: relative; z-index: 1;
            }
            .sidebar-logo span { color: var(--pk2); }

            .sidebar-subtitle {
                font-size: 0.6rem;
                color: rgba(255,255,255,0.65);
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 3px;
                opacity: 0.85;
                position: relative; z-index: 1;
            }

            /* ─── Sidebar Search ─── */
            .sidebar-search {
                padding: 13px 16px;
                border-bottom: 1px solid rgba(233,30,140,0.1);
                position: relative; z-index: 1;
            }

            .search-container { position: relative; display: flex; align-items: center; }

            .search-icon {
                position: absolute; left: 11px;
                color: rgba(233,30,140,0.80); font-size: 0.8rem;
                pointer-events: none; z-index: 1;
            }

            .search-input {
                width: 100%;
                padding: 8px 30px 8px 32px;
                background: rgba(255,255,255,0.04);
                border: 1px solid rgba(233,30,140,0.22);
                border-radius: 10px;
                color: var(--white);
                font-family: var(--font-body);
                font-size: 0.8rem;
                transition: var(--transition);
                backdrop-filter: blur(10px);
            }
            .search-input::placeholder { color: rgba(255,255,255,0.25); }
            .search-input:focus {
                outline: none;
                background: rgba(233,30,140,0.07);
                border-color: var(--pk);
                box-shadow: 0 0 0 3px rgba(233,30,140,0.12), 0 0 18px rgba(233,30,140,0.1);
            }

            .search-clear {
                position: absolute; right: 7px;
                background: none; border: none;
                color: rgba(233,30,140,0.55); cursor: pointer;
                padding: 4px; border-radius: 4px;
                transition: var(--transition);
                display: flex; align-items: center; justify-content: center;
            }
            .search-clear:hover { background: rgba(168,85,200,0.22); color: #A855C8; }

            /* ─── Sidebar search on dark zone ─── */
            .sidebar-search {
                padding: 13px 16px;
                border-bottom: 1px solid rgba(233,30,140,0.15);
                position: relative; z-index: 1;
                background: transparent;
            }
            .search-input {
                background: rgba(255,255,255,0.07);
                border-color: rgba(233,30,140,0.3);
                color: #fff;
            }
            .search-input::placeholder { color: rgba(255,255,255,0.3); }
            .search-input:focus {
                background: rgba(233,30,140,0.1);
            }

            /* ─── Nav ─── */
            .sidebar-nav { padding: 10px 0; position: relative; z-index: 1; }
            .nav-section { margin-bottom: 4px; }

            .nav-section-title {
                padding: 10px 18px 5px;
                font-size: 0.59rem;
                font-weight: 700;
                color: rgba(255,190,230,0.58);
                text-transform: uppercase;
                letter-spacing: 2.5px;
            }

            .nav-item {
                display: flex; align-items: center;
                padding: 10px 18px;
                color: rgba(255,255,255,0.70);
                text-decoration: none;
                font-weight: 500; font-size: 0.84rem;
                transition: color 0.22s, background 0.22s, border-color 0.22s;
                position: relative; cursor: pointer;
                border-left: 3px solid transparent;
                border-radius: 0 6px 6px 0;
            }

            .nav-item:hover {
                color: #ffffff;
                border-left-color: #E91E8C;
                background: rgba(255,255,255,0.07);
            }

            /* Efecto al presionar */
            .nav-item:active {
                background: rgba(233,30,140,0.18);
                border-left-color: #ffffff;
                color: #ffffff;
            }

            /* Estado activo */
            .nav-item.active {
                color: #ffffff;
                border-left-color: #E91E8C;
                background: rgba(233,30,140,0.20);
                font-weight: 700;
            }

            .nav-item i {
                width: 18px; margin-right: 12px;
                font-size: 0.88rem; text-align: center;
                color: rgba(233,30,140,0.85);
                transition: color 0.22s, transform 0.22s;
                flex-shrink: 0;
            }
            .nav-item:hover i {
                color: #FF4DB8;
                transform: translateX(2px);
            }
            .nav-item:active i {
                color: #ffffff;
            }
            .nav-item.active i {
                color: #FF4DB8;
            }

            .nav-item.logout-btn {
                margin-top: 8px;
                border-top: 1px solid rgba(255,255,255,0.1);
                padding-top: 16px;
                color: rgba(255,180,190,0.75);
            }
            .nav-item.logout-btn i { color: rgba(255,130,150,0.65); }
            .nav-item.logout-btn::before {
                background: linear-gradient(100deg,
                    rgba(200,30,50,0.40) 0%, rgba(220,50,70,0.18) 50%, transparent 100%);
            }
            .nav-item.logout-btn:hover {
                color: #fff;
                border-left-color: #ff6b80;
                text-shadow: 0 0 12px rgba(255,100,120,0.55);
            }
            .nav-item.logout-btn:hover i {
                color: #ff8a9a;
                filter: drop-shadow(0 0 6px rgba(255,100,120,0.65));
            }
            .nav-item.logout-btn:active {
                border-left-color: #ffffff;
            }

            .nav-item.search-hidden { display: none !important; }
            .nav-section.all-hidden { display: none !important; }
            .nav-item.search-highlight { background: rgba(233,30,140,0.14) !important; }

            /* ══════════════════════════════════════
            MAIN
            ══════════════════════════════════════ */
            .main-container {
                margin-left: var(--sidebar-width);
                min-height: 100vh;
                transition: margin-left 0.38s cubic-bezier(0.4,0,0.2,1);
            }
            .main-container.expanded { margin-left: 0; }

            /* ─── Topbar ─── */
            .topbar {
                background: rgba(16, 2, 44, 0.90);
                backdrop-filter: blur(24px);
                -webkit-backdrop-filter: blur(24px);
                padding: 0 30px;
                height: var(--topbar-h);
                display: flex; justify-content: space-between; align-items: center;
                position: sticky; top: 0; z-index: 999;
                border-bottom: 1px solid rgba(233,30,140,0.14);
                box-shadow: 0 4px 40px rgba(0,0,0,0.55);
            }

            /* Animated gradient underline */
            .topbar::after {
                content: '';
                position: absolute;
                bottom: 0; left: 0; right: 0; height: 1.5px;
                background: linear-gradient(90deg,
                    transparent,
                    rgba(233,30,140,0.35),
                    rgba(255,100,180,0.55),
                    rgba(233,30,140,0.35),
                    transparent);
                background-size: 300%;
                animation: barSlide 7s ease-in-out infinite;
                opacity: 0.75;
            }
            @keyframes barSlide {
                0%   { background-position: 0%;   }
                100% { background-position: 300%; }
            }

            .topbar-left { display: flex; align-items: center; }

            .menu-toggle {
                background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08);
                font-size: 1.1rem; color: rgba(255,255,255,0.78);
                cursor: pointer; margin-right: 18px;
                padding: 9px 10px; border-radius: 10px;
                transition: var(--transition);
            }
            .menu-toggle:hover {
                background: rgba(233,30,140,0.18);
                border-color: rgba(233,30,140,0.35);
                color: #FF4DB8;
                box-shadow: 0 0 18px rgba(233,30,140,0.25);
            }

            .breadcrumb {
                font-family: var(--font-title);
                font-size: 1.45rem; font-weight: 700; color: rgba(255,255,255,0.95);
            }
            .breadcrumb span {
                background: linear-gradient(135deg, #fff 0%, #E91E8C 40%, #8B4789 60%, #fff 100%);
                background-size: 300% 100%;
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
                animation: bcGlow 4s ease-in-out infinite;
            }
            @keyframes bcGlow {
                0%, 100% { background-position: 0% 50%; }
                50% { background-position: 100% 50%; }
            }

            .topbar-right { display: flex; align-items: center; gap: 14px; }

            .user-info {
                display: flex; align-items: center; gap: 10px;
                padding: 7px 16px 7px 8px;
                background: rgba(255,255,255,0.06);
                backdrop-filter: blur(12px);
                border-radius: 50px;
                font-size: 0.84rem; color: rgba(255,255,255,0.88); font-weight: 600;
                border: 1px solid rgba(233,30,140,0.22);
                box-shadow: 0 2px 16px rgba(0,0,0,0.30);
                transition: var(--transition);
            }
            .user-info:hover {
                background: rgba(233,30,140,0.12);
                border-color: rgba(233,30,140,0.45);
                box-shadow: 0 0 25px rgba(233,30,140,0.22), 0 4px 20px rgba(0,0,0,0.30);
            }

            .user-avatar {
                width: 34px; height: 34px;
                background: linear-gradient(135deg, var(--pk), var(--pu));
                border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                color: var(--white); font-weight: 800; font-size: 0.64rem;
                box-shadow: 0 3px 14px rgba(233,30,140,0.55), 0 0 20px rgba(233,30,140,0.20);
                letter-spacing: 0.5px;
            }

            /* ─── Content ─── */
            .content {
                padding: 0;
                min-height: calc(100vh - var(--topbar-h));
                background: transparent;
                overflow: hidden;
            }

            /* Marco del iframe: sin padding ni borde, fondo uniforme */
            .content { padding: 0 !important; background: #160238 !important; }
            .main-container { background: #160238 !important; }
            #dashboardFrame {
                border-radius: 0 !important;
                box-shadow: none !important;
                background: #160238 !important;
                border: none !important;
            }
            
            /* ─── Quick cards (global overrides) ─── */
            .qcard {
                background: rgba(255,255,255,0.05);
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                border-radius: 12px; padding: 10px 14px;
                border: 1px solid rgba(255,255,255,0.08);
                cursor: pointer;
                display: flex; align-items: center; gap: 14px;
                transition: all 0.30s cubic-bezier(0.4,0,0.2,1);
                position: relative; overflow: hidden;
                box-shadow:
                    0 4px 24px rgba(0,0,0,0.35),
                    inset 0 1px 0 rgba(255,255,255,0.06);
            }
            .qcard::before {
                content: '';
                position: absolute; inset: 0;
                background: linear-gradient(135deg,
                    rgba(233,30,140,0.10), rgba(123,45,139,0.08));
                opacity: 0; transition: opacity 0.28s;
            }
            .qcard:hover::before { opacity: 1; }
            .qcard:hover {
                transform: translateY(-6px);
                background: rgba(255,255,255,0.08);
                border-color: rgba(233,30,140,0.40);
                box-shadow:
                    0 0 40px rgba(233,30,140,0.22),
                    0 14px 40px rgba(0,0,0,0.45),
                    inset 0 1px 0 rgba(255,255,255,0.10);
            }

            .welcome-card {
                background: var(--white);
                border-radius: 16px; padding: 34px;
                margin-bottom: 22px;
                box-shadow: var(--shadow-soft);
                border-top: 4px solid var(--pk);
                position: relative; overflow: hidden;
            }
            .welcome-card::before {
                content: '';
                position: absolute; right: -40px; top: -40px;
                width: 200px; height: 200px; border-radius: 50%;
                background: linear-gradient(135deg, rgba(233,30,140,0.06), rgba(123,45,139,0.06));
            }
            .welcome-title {
                font-family: var(--font-title);
                font-size: 2.2rem; font-weight: 700;
                color: var(--pu3); margin-bottom: 10px;
            }
            .welcome-subtitle {
                font-size: 1rem; color: var(--text-mid);
                margin-bottom: 20px; line-height: 1.7; max-width: 600px;
            }

            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 14px; margin-top: 18px;
            }
            .stat-card {
                background: linear-gradient(135deg, #fdf0f8, #f5e8fc);
                padding: 20px; border-radius: 12px; text-align: center;
                border: 1px solid rgba(233,30,140,0.12);
            }
            .stat-number {
                font-family: var(--font-title);
                font-size: 1.9rem; font-weight: 700;
                color: var(--pk); margin-bottom: 5px;
            }
            .stat-label {
                font-size: 0.73rem; color: var(--text-mid);
                text-transform: uppercase; letter-spacing: 1px;
            }

            .quick-actions {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 16px; margin-top: 18px;
            }
            .action-card {
                background: var(--white);
                border-radius: 14px; padding: 22px;
                box-shadow: var(--shadow-soft);
                border: 1px solid rgba(123,45,139,0.1);
                cursor: pointer; transition: var(--transition);
            }
            .action-card:hover {
                transform: translateY(-5px);
                box-shadow: var(--shadow-strong);
                border-color: var(--pk2);
            }
            .action-icon {
                width: 46px; height: 46px;
                background: linear-gradient(135deg, var(--pk), var(--pu));
                border-radius: 12px;
                display: flex; align-items: center; justify-content: center;
                color: var(--white); font-size: 1.05rem; margin-bottom: 13px;
                box-shadow: 0 4px 14px rgba(233,30,140,0.3);
            }
            .action-title { font-weight: 600; color: var(--pu3); margin-bottom: 5px; font-size: 0.98rem; }
            .action-desc { font-size: 0.83rem; color: var(--text-mid); line-height: 1.5; }

            /* ─── Mobile ─── */
            @media (max-width: 768px) {
                .sidebar { transform: translateX(-100%); }
                .sidebar.open { transform: translateX(0); }
                .main-container { margin-left: 0; }
                .topbar { padding: 0 16px; }
                .breadcrumb { font-size: 1.28rem; }
                .user-info span { display: none; }
            }

            .sidebar-overlay {
                position: fixed; inset: 0;
                background: rgba(8,1,15,0.72);
                backdrop-filter: blur(5px);
                z-index: 999;
                opacity: 0; visibility: hidden;
                transition: var(--transition);
            }
            .sidebar-overlay.active { opacity: 1; visibility: visible; }

            .nav-item.dragging { opacity: 0.5 !important; transform: scale(0.97); }
            .nav-item.drag-over { border-top: 2px solid var(--pk) !important; }
            .nav-section.drag-over { background: rgba(233,30,140,0.05); border: 2px dashed var(--pk); border-radius: 8px; padding: 4px; }
            .nav-item[draggable="true"] { user-select: none; }

            @keyframes fadeInUp {
                from { opacity: 0; transform: translateY(16px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            .content > * { animation: fadeInUp 0.55s ease-out forwards; }

            /* Projects toggle */
            #listaProyectos {
                overflow: hidden;
                max-height: 2000px;
                transition: max-height 0.4s ease, opacity 0.3s ease;
                opacity: 1;
            }
            #listaProyectos.collapsed { max-height: 0; opacity: 0; }
            #iconToggleProyectos { transition: transform 0.3s ease; }
            #iconToggleProyectos.rotated { transform: rotate(180deg); }
            /* ─── Botón Ver Proyectos ─── */
            .proyectos-btn {
                display: flex; align-items: center; gap: 12px;
                width: calc(100% - 28px); margin: 6px 14px 14px;
                padding: 13px 16px;
                background: linear-gradient(135deg, rgba(233,30,140,0.16), rgba(123,45,139,0.24));
                border: 1px solid rgba(233,30,140,0.48);
                border-radius: 14px; color: #fff;
                font-family: var(--font-body); font-size: 0.86rem; font-weight: 700;
                cursor: pointer; position: relative; overflow: hidden;
                transition: all 0.32s cubic-bezier(0.4,0,0.2,1);
                box-shadow: 0 4px 22px rgba(233,30,140,0.18), inset 0 1px 0 rgba(255,255,255,0.07);
                animation: proyBtnPulse 3.5s ease-in-out infinite;
                text-align: left; letter-spacing: 0.3px;
            }
            .proyectos-btn::before {
                content: '';
                position: absolute; inset: 0;
                background: linear-gradient(135deg, rgba(233,30,140,0.32), rgba(123,45,139,0.38));
                opacity: 0; transition: opacity 0.28s;
            }
            .proyectos-btn::after {
                content: '';
                position: absolute; top: -50%; left: -80%;
                width: 50%; height: 200%;
                background: linear-gradient(90deg, transparent, rgba(255,255,255,0.14), transparent);
                transform: skewX(-14deg);
                transition: left 0.60s cubic-bezier(0.4,0,0.2,1);
            }
            .proyectos-btn:hover::before { opacity: 1; }
            .proyectos-btn:hover::after  { left: 135%; }
            .proyectos-btn:hover {
                animation: none;
                border-color: rgba(233,30,140,0.85);
                transform: translateY(-2px);
                box-shadow: 0 0 32px rgba(233,30,140,0.42), 0 8px 28px rgba(0,0,0,0.30),
                            inset 0 1px 0 rgba(255,255,255,0.12);
            }
            @keyframes proyBtnPulse {
                0%,100% { box-shadow: 0 4px 22px rgba(233,30,140,0.18), inset 0 1px 0 rgba(255,255,255,0.07); }
                50%      { box-shadow: 0 4px 32px rgba(233,30,140,0.38), 0 0 18px rgba(233,30,140,0.16), inset 0 1px 0 rgba(255,255,255,0.07); }
            }
            .proyectos-btn .pb-icon {
                font-size: 1.05rem; color: #FF4DB8;
                filter: drop-shadow(0 0 8px rgba(255,77,184,0.85));
                position: relative; z-index: 1; flex-shrink: 0;
            }
            .proyectos-btn .pb-text { position: relative; z-index: 1; flex: 1; }
            .proyectos-btn .pb-badge {
                background: linear-gradient(135deg, #E91E8C, #7B2D8B);
                color: #fff; font-size: 0.65rem; font-weight: 800;
                padding: 2px 8px; border-radius: 20px;
                position: relative; z-index: 1;
                box-shadow: 0 2px 10px rgba(233,30,140,0.50); flex-shrink: 0;
            }

            /* ─── Modal Proyectos ─── */
            .pm-overlay {
                position: fixed; inset: 0;
                background: rgba(4,0,16,0.82);
                backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
                z-index: 3000;
                opacity: 0; visibility: hidden;
                transition: all 0.32s cubic-bezier(0.4,0,0.2,1);
                display: flex; align-items: center; justify-content: center; padding: 20px;
            }
            .pm-overlay.open { opacity: 1; visibility: visible; }

            .pm-panel {
                background: linear-gradient(145deg, rgba(12,2,36,0.97), rgba(18,4,52,0.97));
                backdrop-filter: blur(30px);
                border: 1px solid rgba(233,30,140,0.22);
                border-radius: 22px; padding: 28px;
                width: min(92vw, 880px); max-height: 85vh; overflow-y: auto;
                position: relative;
                box-shadow: 0 0 80px rgba(233,30,140,0.16), 0 30px 80px rgba(0,0,0,0.65),
                            inset 0 1px 0 rgba(255,255,255,0.07);
                transform: scale(0.90) translateY(24px);
                transition: transform 0.35s cubic-bezier(0.4,0,0.2,1);
            }
            .pm-overlay.open .pm-panel { transform: scale(1) translateY(0); }

            .pm-panel::before {
                content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
                background: linear-gradient(90deg, var(--pk), var(--pu2), var(--pk));
                background-size: 200%; animation: barSlide 4s linear infinite;
                border-radius: 22px 22px 0 0;
            }

            .pm-header {
                display: flex; align-items: center; justify-content: space-between;
                margin-bottom: 22px;
            }
            .pm-title {
                font-family: var(--font-title); font-size: 1.45rem; font-weight: 700;
                color: #fff; display: flex; align-items: center; gap: 12px;
            }
            .pm-title i { color: #FF4DB8; filter: drop-shadow(0 0 10px rgba(255,77,184,0.80)); }
            .pm-close {
                width: 34px; height: 34px;
                background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.10);
                border-radius: 50%; color: rgba(255,255,255,0.65); cursor: pointer;
                display: flex; align-items: center; justify-content: center; font-size: 0.85rem;
                transition: all 0.25s;
            }
            .pm-close:hover {
                background: rgba(233,30,140,0.22); border-color: rgba(233,30,140,0.55);
                color: #FF4DB8; box-shadow: 0 0 16px rgba(233,30,140,0.30);
            }

            .pm-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 12px;
            }

            .pm-card {
                background: rgba(255,255,255,0.05);
                border: 1px solid rgba(255,255,255,0.08);
                border-radius: 16px; padding: 18px 16px 32px;
                cursor: pointer; position: relative; overflow: hidden;
                transition: all 0.28s cubic-bezier(0.4,0,0.2,1);
                box-shadow: 0 4px 18px rgba(0,0,0,0.30), inset 0 1px 0 rgba(255,255,255,0.05);
            }
            .pm-card::before {
                content: ''; position: absolute; inset: 0;
                background: linear-gradient(135deg, rgba(233,30,140,0.12), rgba(123,45,139,0.10));
                opacity: 0; transition: opacity 0.28s;
            }
            .pm-card:hover::before { opacity: 1; }
            .pm-card:hover {
                transform: translateY(-5px);
                border-color: rgba(233,30,140,0.45);
                box-shadow: 0 0 32px rgba(233,30,140,0.22), 0 12px 32px rgba(0,0,0,0.42),
                            inset 0 1px 0 rgba(255,255,255,0.10);
            }
            .pm-card-icon {
                width: 46px; height: 46px; border-radius: 13px;
                display: flex; align-items: center; justify-content: center;
                font-size: 1.1rem; color: #fff; margin-bottom: 12px;
                position: relative; z-index: 1;
            }
            .pm-card-name {
                font-size: 0.79rem; font-weight: 700; color: rgba(255,255,255,0.92);
                line-height: 1.3; position: relative; z-index: 1; letter-spacing: 0.3px;
            }
            .pm-card-sub {
                font-size: 0.67rem; color: rgba(255,255,255,0.38);
                position: relative; z-index: 1; margin-top: 4px;
            }
            .pm-card-arrow {
                position: absolute; bottom: 12px; right: 14px;
                color: rgba(233,30,140,0.45); font-size: 0.75rem;
                transition: all 0.25s; z-index: 1;
            }
            .pm-card:hover .pm-card-arrow {
                color: #FF4DB8; transform: translateX(3px);
                filter: drop-shadow(0 0 5px rgba(255,77,184,0.70));
            }

            .pm-panel::-webkit-scrollbar { width: 4px; }
            .pm-panel::-webkit-scrollbar-thumb {
                background: linear-gradient(180deg, var(--pk), var(--pu)); border-radius: 4px;
            }
            .pm-panel::-webkit-scrollbar-track { background: transparent; }
        </style>
    </head>
    <body>

    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header" onclick="loadPage('dashboardgeneral.php','General')" style="cursor:pointer;" title="Ir al Dashboard">
            <img src="beatriz.png" alt="Beatriz Campos Inmobiliaria" class="sidebar-logo-icon">
            <div class="sidebar-subtitle">Dashboard</div>
        </div>
        <div class="sidebar-search">
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="sidebarSearchInput" class="search-input" placeholder="Buscar proyectos...">
                <button class="search-clear" id="searchClear" style="display:none;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="sidebar-nav" id="sidebarNav">

            <!-- ===== CLIENTES ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Clientes</div>
                <a href="#" class="nav-item premium" data-url="buscarclientetotal.php"><i class="fas fa-search"></i><span>Buscar Cliente</span></a>
                <a href="#" class="nav-item premium" data-url="clientestotales.php"><i class="fas fa-users"></i><span>Clientes Totales</span></a>
                <a href="#" class="nav-item premium" data-url="leadsleon.php"><i class="fas fa-user-plus"></i><span>Gestión de Leads</span></a>
                <a href="#" class="nav-item premium" data-url="excelboletas.php"><i class="fas fa-file-excel"></i><span>Excel Boletas</span></a>
            </div>

            <div class="nav-section" id="seccionProyectos">
                <div class="nav-section-title" style="display:flex;align-items:center;justify-content:space-between;">
                    <span>Proyectos</span>
                    <?php
                    $rolUser = $_SESSION['rol'] ?? '';
                    if (in_array($rolUser, ['admin','dueño','gerencia','administracion'])):
                    ?>
                    <a href="crear_proyecto.php" title="Crear nuevo proyecto"
                    style="background:linear-gradient(135deg,#e91e8c,#c0156e);color:#fff;border-radius:6px;padding:2px 8px;font-size:.7rem;font-weight:700;text-decoration:none;white-space:nowrap;">
                        <i class="fas fa-plus"></i> Nuevo
                    </a>
                    <?php endif; ?>
                </div>
                <button class="proyectos-btn" onclick="abrirModalProyectos()">
                    <i class="fas fa-city pb-icon"></i>
                    <span class="pb-text">Ver Residenciales</span>
                    <span class="pb-badge"><?= 9 + count($proyectos_dinamicos) ?></span>
                </button>
            </div>

            <!-- ===== FINANZAS ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Finanzas</div>
                <a href="#" class="nav-item premium" data-url="cajageneral.php"><i class="fas fa-university"></i><span>Caja General</span></a>
                <a href="#" class="nav-item premium" data-url="caja333.php"><i class="fas fa-cash-register"></i><span>Caja Chica</span></a>
                <a href="#" class="nav-item premium" data-url="añaegresos.php"><i class="fas fa-receipt"></i><span>Egresos Generales</span></a>
                <a href="#" class="nav-item premium" data-url="requerimientos.php"><i class="fas fa-clipboard-list"></i><span>Requerimientos General</span></a>
                <a href="#" class="nav-item premium" data-url="pedidoscajachica.php"><i class="fas fa-clipboard-check"></i><span>Requerimientos Caja Chica</span></a>
                <a href="#" class="nav-item premium" data-url="fechas.php"><i class="fas fa-calendar-alt"></i><span>Fechas de Vencimiento</span></a>
            </div>

            <!-- ===== CONTABILIDAD ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Contabilidad</div>
                <a href="#" class="nav-item premium" data-url="contabilidadge.php"><i class="fas fa-calculator"></i><span>Contabilidad General</span></a>
                <a href="#" class="nav-item premium" data-url="cts.php"><i class="fas fa-file-invoice-dollar"></i><span>Datos Contables</span></a>
                <a href="#" class="nav-item premium" data-url="colaboradores.php"><i class="fas fa-id-badge"></i><span>Planilla</span></a>
                <a href="#" class="nav-item premium" data-url="distribuidores.php"><i class="fas fa-truck"></i><span>Proveedores</span></a>
            </div>

            <!-- ===== ARQUITECTURA & PLANOS ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Arquitectura & Planos</div>
                <a href="#" class="nav-item premium" data-url="arquitectura.php"><i class="fas fa-drafting-compass"></i><span>Arquitectura</span></a>
                <a href="#" class="nav-item premium" data-url="visualizar_lote.php"><i class="fas fa-map"></i><span>Planos de Clientes</span></a>
                <a href="#" class="nav-item premium" data-url="admin_lotes_3d.php"><i class="fas fa-cube"></i><span>Subir Plano 3D</span></a>
            </div>

            <!-- ===== MARKETING ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Marketing & Analytics</div>
                <a href="#" class="nav-item premium" data-url="marketingpedregal.php"><i class="fas fa-chart-line"></i><span>Marketing</span></a>
            </div>

            <!-- ===== OPERACIONES ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Operaciones</div>
                <a href="#" class="nav-item premium" data-url="ofi_almacen.php"><i class="fas fa-box"></i><span>Inventario Oficina</span></a>
                <a href="#" class="nav-item premium" data-url="asistencias.php"><i class="fas fa-user-clock"></i><span>Asistencia</span></a>
            </div>

            <!-- ===== SISTEMA ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Sistema</div>
                <a href="#" class="nav-item premium" data-url="gestion_permisos.php"><i class="fas fa-user-shield"></i><span>Gestión de Permisos</span></a>
                <a href="#" class="nav-item premium" data-url="proyectosanti.php"><i class="fas fa-archive"></i><span>Historial de Documentos</span></a>
                <a href="#" class="nav-item premium" data-url="usuariosleon.php"><i class="fas fa-users-cog"></i><span>Usuarios del Sistema</span></a>
            </div>

            <!-- ===== CUENTA ===== -->
            <div class="nav-section">
                <div class="nav-section-title">Cuenta</div>
                <a href="#" class="nav-item logout-btn" id="logoutBtn">
                    <i class="fas fa-sign-out-alt"></i><span>Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="main-container" id="mainContainer">
        <div class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="breadcrumb" onclick="loadPage('dashboardgeneral.php','General')" style="cursor:pointer;" title="Volver al Dashboard"><span>Dashboard General</span></div>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <div class="user-avatar"><?= strtoupper(substr($_SESSION['nombre'] ?? 'BC', 0, 2)) ?></div>
                    <span><?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?></span>
                </div>
            </div>
        </div>

        <div class="content" style="padding:0;overflow:hidden;height:calc(100vh - 68px);display:flex;flex-direction:column;">

            <!-- Dashboard / content frame -->
            <iframe
                id="dashboardFrame"
                src="dashboardgeneral.php?embedded=1"
                style="width:100%; flex:1; min-height:0; border:none; display:block;"
                scrolling="yes"
                allowtransparency="true">
            </iframe>
        </div>
    </div>

    <!-- ═══ MODAL PROYECTOS RESIDENCIALES ═══ -->
    <div class="pm-overlay" id="pmOverlay" onclick="cerrarModalPM(event)">
        <div class="pm-panel" id="pmPanel">
            <div class="pm-header">
                <div class="pm-title">
                    <i class="fas fa-city"></i> Proyectos Residenciales
                </div>
                <button class="pm-close" onclick="cerrarModalPM()"><i class="fas fa-times"></i></button>
            </div>
            <div class="pm-grid">
                <div class="pm-card" onclick="elegirProyecto('victorlotes.php','Residencial Victor Campos')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#E91E8C,#C0156E);box-shadow:0 6px 20px rgba(233,30,140,0.50);">
                        <i class="fas fa-home"></i></div>
                    <div class="pm-card-name">VICTOR CAMPOS</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('hogarlotes.php','Residencial Mi Hogar')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#7B2D8B,#4A1A57);box-shadow:0 6px 20px rgba(123,45,139,0.50);">
                        <i class="fas fa-house-chimney"></i></div>
                    <div class="pm-card-name">MI HOGAR</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('auroralotes.php','Residencial Aurora')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#C0156E,#7B2D8B);box-shadow:0 6px 20px rgba(192,21,110,0.50);">
                        <i class="fas fa-sun"></i></div>
                    <div class="pm-card-name">AURORA</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('colinalotes.php','Residencial La Colina')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#A855C8,#7B2D8B);box-shadow:0 6px 20px rgba(168,85,200,0.50);">
                        <i class="fas fa-mountain"></i></div>
                    <div class="pm-card-name">LA COLINA</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('bosquelotes.php','Residencial El Bosque')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#E91E8C,#A855C8);box-shadow:0 6px 20px rgba(233,30,140,0.45);">
                        <i class="fas fa-tree"></i></div>
                    <div class="pm-card-name">EL BOSQUE</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('amelialotes.php','Residencial Amelia')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#4A1A57,#7B2D8B);box-shadow:0 6px 20px rgba(74,26,87,0.60);">
                        <i class="fas fa-star"></i></div>
                    <div class="pm-card-name">AMELIA</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('velizlotes.php','Residencial Veliz')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#C0156E,#E91E8C);box-shadow:0 6px 20px rgba(192,21,110,0.50);">
                        <i class="fas fa-map-pin"></i></div>
                    <div class="pm-card-name">VELIZ</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('trujillolotes.php','Residencial Trujillo')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#7B2D8B,#C0156E);box-shadow:0 6px 20px rgba(123,45,139,0.50);">
                        <i class="fas fa-building"></i></div>
                    <div class="pm-card-name">TRUJILLO</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <div class="pm-card" onclick="elegirProyecto('ignaciolotes.php','Residencial San Ignacio')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,#A855C8,#4A1A57);box-shadow:0 6px 20px rgba(168,85,200,0.50);">
                        <i class="fas fa-landmark"></i></div>
                    <div class="pm-card-name">SAN IGNACIO</div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <?php foreach ($proyectos_dinamicos as $pKey => $pData):
                    $c = htmlspecialchars($pData['color']);
                    $n = htmlspecialchars(strtoupper($pData['nombre']));
                    $u = htmlspecialchars($pKey) . 'lotes.php';
                ?>
                <div class="pm-card" onclick="elegirProyecto('<?= $u ?>','<?= $n ?>')">
                    <div class="pm-card-icon" style="background:linear-gradient(135deg,<?= $c ?>,#4A1A57);box-shadow:0 6px 20px <?= $c ?>55;">
                        <i class="fas fa-home"></i></div>
                    <div class="pm-card-name"><?= $n ?></div>
                    <div class="pm-card-sub">Residencial</div>
                    <i class="fas fa-arrow-right pm-card-arrow"></i>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        const NAV_VERSION = 'v6';
        const NAV_KEY = 'navItemsOrder_bc_' + NAV_VERSION;
        // Limpiar TODAS las versiones viejas del localStorage
        ['navItemsOrder_bc','navItemsOrder_bc_v1','navItemsOrder_bc_v2','navItemsOrder_bc_v3','navItemsOrder_bc_v4','navItemsOrder_bc_v5'].forEach(k => localStorage.removeItem(k));

        const sidebar = document.getElementById('sidebar');
        const mainContainer = document.getElementById('mainContainer');
        const menuToggle = document.getElementById('menuToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function loadPage(url, title) {
            const frame = document.getElementById('dashboardFrame');
            const isDashboard = !url || url === 'dashboardgeneral.php' || url === 'dashboardgeneral.php?embedded=1';
            const targetUrl = isDashboard ? 'dashboardgeneral.php?embedded=1' : url;
            if (isDashboard) {
                document.querySelector('.breadcrumb').innerHTML = '<span>Dashboard General</span>';
            } else {
                document.querySelector('.breadcrumb').innerHTML = '<span>' + (title || url) + '</span>';
            }
            try {
                frame.contentWindow.location.href = targetUrl;
            } catch(e) {
                frame.src = targetUrl;
            }
        }

        function initializeNavItemClicks() {
            document.querySelectorAll('.nav-item').forEach(item => {
                item.onclick = function(e) {
                    e.preventDefault();
                    document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');
                    const url = this.getAttribute('data-url');
                    if (url) {
                        if (window.innerWidth <= 768) {
                            sidebar.classList.remove('open');
                            sidebarOverlay.classList.remove('active');
                            document.body.style.overflow = '';
                        }
                        const title = this.querySelector('span')?.textContent?.trim() || '';
                        loadPage(url, title);
                    }
                };
            });
        }

        window.addEventListener('DOMContentLoaded', function() {
            // Limpiar localStorage de versiones anteriores
            ['navItemsOrder_bc','navItemsOrder_bc_v1','navItemsOrder_bc_v2','navItemsOrder_bc_v3','navItemsOrder_bc_v4','navItemsOrder_bc_v5','navItemsOrder_bc_v6'].forEach(k => localStorage.removeItem(k));
            initializeNavItemClicks();
        });

        function toggleSidebar() {
            const isMobile = window.innerWidth <= 768;
            if (isMobile) {
                sidebar.classList.toggle('open');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
            } else {
                sidebar.classList.toggle('collapsed');
                mainContainer.classList.toggle('expanded');
            }
        }

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });

        menuToggle.addEventListener('click', toggleSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        document.querySelectorAll('.action-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            observer.observe(card);
        });

        document.getElementById('logoutBtn').addEventListener('click', (e) => {
            e.preventDefault();
            if (confirm('¿Estás seguro de que deseas cerrar sesión?')) {
                window.location.href = 'logout.php';
            }
        });

        function navigateTo(url, title) { loadPage(url, title); }

        // Toggle Proyectos (residencias)
        function toggleProyectosLista() {
            const lista = document.getElementById('listaProyectos');
            const icon = document.getElementById('iconToggleProyectos');
            const collapsed = lista.classList.toggle('collapsed');
            icon.classList.toggle('rotated', collapsed);
            localStorage.setItem('proyectosCollapsed', collapsed ? '1' : '0');
        }

        // Restaurar estado del toggle al cargar
        (function() {
            const estado = localStorage.getItem('proyectosCollapsed');
            if (estado === '1') {
                const lista = document.getElementById('listaProyectos');
                const icon = document.getElementById('iconToggleProyectos');
                lista.classList.add('collapsed');
                icon.classList.add('rotated');
            }
        })();

        // Buscador
        const searchInput = document.getElementById('sidebarSearchInput');
        const searchClear = document.getElementById('searchClear');

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const navItems = document.querySelectorAll('.nav-item:not(.logout-btn)');
            const navSections = document.querySelectorAll('.nav-section');
            searchClear.style.display = searchTerm ? 'flex' : 'none';
            if (searchTerm === '') {
                navItems.forEach(item => item.classList.remove('search-hidden', 'search-highlight'));
                navSections.forEach(section => section.classList.remove('all-hidden'));
                return;
            }
            navItems.forEach(item => {
                const text = item.querySelector('span').textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    item.classList.remove('search-hidden');
                    item.classList.add('search-highlight');
                } else {
                    item.classList.add('search-hidden');
                    item.classList.remove('search-highlight');
                }
            });
            navSections.forEach(section => {
                const visibleItems = section.querySelectorAll('.nav-item:not(.search-hidden):not(.logout-btn)');
                if (visibleItems.length === 0 && !section.querySelector('.logout-btn')) {
                    section.classList.add('all-hidden');
                } else {
                    section.classList.remove('all-hidden');
                }
            });
        });

        searchClear.addEventListener('click', function() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        });

        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
                this.blur();
            }
        });

        // ═══ Modal Proyectos ═══
        function abrirModalPM() { abrirModalProyectos(); }
        function abrirModalProyectos() {
            document.getElementById('pmOverlay').classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function cerrarModalPM(e) {
            if (!e || e.target === document.getElementById('pmOverlay')) {
                document.getElementById('pmOverlay').classList.remove('open');
                document.body.style.overflow = '';
            }
        }
        function elegirProyecto(url, nombre) {
            document.getElementById('pmOverlay').classList.remove('open');
            document.body.style.overflow = '';
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            loadPage(url, nombre);
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('open');
                document.getElementById('sidebarOverlay').classList.remove('active');
            }
        }
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') cerrarModalPM();
        });
    </script>
    </body>
    </html>