<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beatriz Campos Inmobiliaria — Sistema de Acceso</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --pink:    #E8287A;
            --pink-light: #F472B6;
            --pink-pale: #FDE8F1;
            --purple:  #7B2D8B;
            --purple-dark: #5A1F68;
            --purple-pale: #F3E8F7;
            --gray:    #4A4A5A;
            --gray-light: #F7F5F8;
            --white:   #FFFFFF;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
        }

        /* ── PANEL IZQUIERDO ── */
        .left {
            background: var(--purple-dark);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem 2.5rem;
            position: relative;
            overflow: hidden;
        }

        /* Círculos decorativos de fondo */
        .left::before {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            border-radius: 50%;
            border: 60px solid rgba(232,40,122,0.12);
            top: -120px; left: -120px;
        }
        .left::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            border: 40px solid rgba(232,40,122,0.08);
            bottom: -80px; right: -80px;
        }

        .left-inner {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2rem;
            text-align: center;
        }

        /* Logo card */
        .logo-card {
            background: var(--white);
            border-radius: 20px;
            padding: 1.5rem 2.2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
            width: 100%;
            max-width: 300px;
            animation: fadeUp 0.7s ease both;
        }

        .logo-card img {
            width: 100%;
            max-width: 220px;
            height: auto;
            object-fit: contain;
        }

        /* Si no hay imagen, mostrar el SVG fallback */
        .logo-svg { display: none; }
        .logo-card img[src="LOGO-LEON.png"]:not([complete]),
        .logo-card img[src=""]{
            display: none;
        }

        /* Tagline */
        .tagline {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            font-weight: 300;
            letter-spacing: 0.06em;
            max-width: 240px;
            line-height: 1.7;
            animation: fadeUp 0.7s 0.15s ease both;
        }

        /* Quote decorativa */
        .quote {
            color: var(--white);
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            line-height: 1.4;
            max-width: 280px;
            animation: fadeUp 0.7s 0.1s ease both;
        }
        .quote span { color: var(--pink-light); }

        /* Dots */
        .dots {
            display: flex;
            gap: 7px;
            animation: fadeUp 0.7s 0.2s ease both;
        }
        .dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: rgba(255,255,255,0.25);
        }
        .dot.on { background: var(--pink); width: 20px; border-radius: 4px; }

        /* ── PANEL DERECHO ── */
        .right {
            background: var(--gray-light);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2.5rem;
        }

        .right-inner {
            width: 100%;
            max-width: 420px;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            animation: fadeUp 0.7s 0.05s ease both;
        }

        .eyebrow {
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--pink);
            margin-bottom: 10px;
            display: block;
        }

        .right-title {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            font-weight: 600;
            color: var(--purple-dark);
            line-height: 1.25;
            margin-top: 8px;
            margin-bottom: 10px;
        }

        .right-sub {
            font-size: 14px;
            color: var(--gray);
            line-height: 1.7;
        }

        .divider {
            height: 1px;
            background: linear-gradient(to right, var(--pink), transparent);
            opacity: 0.35;
        }

        .section-label {
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--gray);
            margin-bottom: 10px;
        }

        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        /* Botón principal — cliente */
        .btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 22px;
            border-radius: 14px;
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn:hover { transform: translateY(-2px); }
        .btn:active { transform: translateY(0); }

        .btn-client {
            background: var(--pink);
            color: var(--white);
            box-shadow: 0 6px 24px rgba(232,40,122,0.35);
        }
        .btn-client:hover {
            background: #d01f6b;
            box-shadow: 0 10px 30px rgba(232,40,122,0.45);
        }

        .btn-admin {
            background: var(--white);
            color: var(--purple-dark);
            border: 1.5px solid rgba(123,45,139,0.25);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .btn-admin:hover {
            border-color: var(--purple);
            box-shadow: 0 6px 20px rgba(123,45,139,0.15);
        }

        .btn-left {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .btn-icon {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .btn-client .btn-icon { background: rgba(255,255,255,0.2); }
        .btn-admin  .btn-icon { background: var(--purple-pale); }

        .btn-icon svg { width: 18px; height: 18px; }

        .btn-text {}
        .btn-title { font-size: 15px; font-weight: 500; display: block; }
        .btn-desc  { font-size: 12px; opacity: 0.7; display: block; margin-top: 1px; }

        .btn-arrow { font-size: 18px; opacity: 0.7; }

        /* Footer */
        .footer-note {
            font-size: 12px;
            color: var(--gray);
            opacity: 0.6;
            text-align: center;
        }

        /* Animación */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 700px) {
            body {
                grid-template-columns: 1fr;
                grid-template-rows: auto 1fr;
                overflow: auto;
            }

            .left {
                padding: 2rem 1.5rem;
                min-height: 220px;
            }
            .left-inner { gap: 1rem; }
            .logo-card {
                padding: 1rem 1.5rem;
                max-width: 220px;
            }
            .quote { font-size: 17px; }
            .tagline { display: none; }

            .right {
                padding: 2rem 1.5rem;
                align-items: flex-start;
            }
            .right-inner {
                max-width: 100%;
                gap: 1.5rem;
            }
            .right-title { font-size: 28px; }
        }

        @media (max-width: 400px) {
            .right-title { font-size: 24px; }
            .btn { padding: 14px 16px; }
            .btn-title { font-size: 14px; }
        }
    </style>
</head>
<body>

    <!-- PANEL IZQUIERDO -->
    <div class="left">
        <div class="left-inner">

            <div class="logo-card">
                <!-- Cambia "LOGO-LEON.png" por la ruta real de tu logo -->
                <img src="beatriz.png" alt="Beatriz Campos Inmobiliaria"
                     onerror="this.style.display='none'; document.getElementById('logo-fallback').style.display='flex';">
                <!-- Fallback SVG si no hay imagen -->
                <div id="logo-fallback" style="display:none; flex-direction:column; align-items:center; gap:6px;">
                    <svg width="56" height="56" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 26L28 6L50 26" stroke="#E8287A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="14" y="26" width="28" height="22" rx="2" fill="#FDE8F1" stroke="#E8287A" stroke-width="2"/>
                        <rect x="23" y="35" width="10" height="13" rx="1" fill="#E8287A"/>
                        <rect x="17" y="30" width="8" height="7" rx="1" fill="#7B2D8B"/>
                        <rect x="31" y="30" width="8" height="7" rx="1" fill="#7B2D8B"/>
                        <path d="M18 50 Q28 44 38 50" stroke="#E8287A" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                        <path d="M14 54 Q28 47 42 54" stroke="#F472B6" stroke-width="2" fill="none" stroke-linecap="round"/>
                    </svg>
                    <span style="font-family:'DM Sans',sans-serif;font-size:16px;font-weight:500;color:#7B2D8B;">Beatriz Campos</span>
                    <span style="font-family:'DM Sans',sans-serif;font-size:11px;letter-spacing:0.12em;color:#E8287A;text-transform:uppercase;">Inmobiliaria</span>
                </div>
            </div>

            <p class="quote">Tu <span>hogar ideal</span><br>está más cerca<br>de lo que crees.</p>

            <p class="tagline">Propiedades seleccionadas con atención personalizada para cada familia.</p>

            <div class="dots">
                <div class="dot on"></div>
                <div class="dot"></div>
                <div class="dot"></div>
            </div>

        </div>
    </div>

    <!-- PANEL DERECHO -->
    <div class="right">
        <div class="right-inner">

            <div>
                <span class="eyebrow">Sistema de acceso</span>
                <h1 class="right-title">Bienvenido</h1>
                <p class="right-sub">Selecciona el tipo de acceso para continuar.</p>
            </div>

            <div class="divider"></div>

            <div>
                <p class="section-label">Ingresar como</p>
                <div class="btn-group">

                    <a href="Asistemaclientes.php" class="btn btn-client">
                        <div class="btn-left">
                            <div class="btn-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                                </svg>
                            </div>
                            <div class="btn-text">
                                <span class="btn-title">Acceso cliente</span>
                                <span class="btn-desc">Consulta propiedades y citas</span>
                            </div>
                        </div>
                        <span class="btn-arrow">→</span>
                    </a>

                    <a href="acceso.php" class="btn btn-admin">
                        <div class="btn-left">
                            <div class="btn-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="#7B2D8B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                                    <circle cx="12" cy="16" r="1" fill="#7B2D8B"/>
                                </svg>
                            </div>
                            <div class="btn-text">
                                <span class="btn-title">Acceso administrativo</span>
                                <span class="btn-desc">Gestión interna del sistema</span>
                            </div>
                        </div>
                        <span class="btn-arrow">→</span>
                    </a>

                </div>
            </div>

            <p class="footer-note">© 2025 Beatriz Campos Inmobiliaria. Todos los derechos reservados.</p>

        </div>
    </div>

</body>
</html>