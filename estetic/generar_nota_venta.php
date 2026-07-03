<?php
require_once 'configg.php';

$venta_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$venta_id) {
    die('ID de venta no válido');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT v.*, 
           c.nombre as cliente_nombre,
           c.telefono as cliente_telefono,
           c.email as cliente_email,
           p.nombre as producto_nombre,
           s.nombre as servicio_nombre
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    LEFT JOIN productos p ON v.producto_id = p.id
    LEFT JOIN servicios s ON v.servicio_id = s.id
    WHERE v.id = ?
");
$stmt->execute([$venta_id]);
$venta = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$venta) {
    die('Venta no encontrada');
}

$item_nombre = $venta['tipo'] === 'producto' ? $venta['producto_nombre'] : $venta['servicio_nombre'];
$cliente = $venta['cliente_nombre'] ?: 'Cliente General';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota de Venta #<?php echo str_pad($venta_id, 6, '0', STR_PAD_LEFT); ?> - Sistema Premium</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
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
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--secondary-dark) 50%, #0f3460 100%);
            min-height: 100vh;
            padding: 30px 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Efecto de partículas de fondo */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(201,169,97,0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(201,169,97,0.08) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(212,175,106,0.06) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }

        .actions {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            margin-bottom: 25px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            animation: slideDown 0.5s ease-out;
            position: relative;
            z-index: 10;
            border: 1px solid rgba(201,169,97,0.2);
        }

        .btn {
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-family: inherit;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-print {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
            box-shadow: 0 4px 15px rgba(26, 26, 46, 0.4);
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26, 26, 46, 0.5);
        }

        .btn-download {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            color: var(--primary-dark);
            box-shadow: 0 4px 15px rgba(201, 169, 97, 0.4);
        }

        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(201, 169, 97, 0.5);
            background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
        }

        .btn-back {
            background: linear-gradient(135deg, #4a5568, #2d3748);
            color: var(--text-light);
            box-shadow: 0 4px 15px rgba(74, 85, 104, 0.4);
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 85, 104, 0.5);
        }

        .ticket-wrapper {
            width: 80mm;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4), 0 0 0 1px rgba(201,169,97,0.1);
            overflow: hidden;
            animation: scaleIn 0.5s ease-out 0.2s both;
            position: relative;
            z-index: 10;
        }

        .ticket {
            padding: 20px;
            font-size: 11px;
            line-height: 1.6;
        }

        .header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px dashed rgba(201,169,97,0.3);
            margin-bottom: 20px;
            background: linear-gradient(180deg, rgba(248,249,250,0) 0%, rgba(201,169,97,0.03) 100%);
            margin: -20px -20px 20px;
            padding: 30px 20px 20px;
        }

        .logo-circle {
            width: 70px;
            height: 70px;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(201, 169, 97, 0.4), 0 0 0 3px rgba(201,169,97,0.1);
            position: relative;
        }

        .logo-circle::before {
            content: '';
            position: absolute;
            width: 85px;
            height: 85px;
            border: 2px solid rgba(201,169,97,0.2);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.5;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.2;
            }
        }

        .logo-circle i {
            color: var(--primary-dark);
            font-size: 32px;
            position: relative;
            z-index: 2;
        }

        .business-name {
            font-size: 22px;
            font-weight: 900;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .business-slogan {
            font-size: 11px;
            color: var(--gold-accent);
            font-weight: 600;
            margin-bottom: 12px;
            letter-spacing: 1px;
        }

        .business-info {
            font-size: 9.5px;
            color: #718096;
            line-height: 1.8;
        }

        .business-info div {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin: 3px 0;
        }

        .business-info i {
            color: var(--gold-accent);
            width: 14px;
        }

        .nota-title {
            text-align: center;
            font-size: 16px;
            font-weight: 800;
            margin: 20px 0;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
            border-radius: 8px;
            letter-spacing: 1px;
            box-shadow: 0 4px 10px rgba(26, 26, 46, 0.2);
        }

        .nota-title i {
            color: var(--gold-accent);
            margin-right: 8px;
        }

        .info-section {
            margin: 20px 0;
            background: linear-gradient(135deg, rgba(248,249,250,1), rgba(237,242,247,1));
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(201,169,97,0.1);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 10.5px;
        }

        .label {
            font-weight: 700;
            color: var(--primary-dark);
        }

        .label i {
            color: var(--gold-accent);
            margin-right: 6px;
            width: 12px;
        }

        .value {
            color: #4a5568;
            text-align: right;
            font-weight: 600;
        }

        .items-section {
            margin: 20px 0;
            padding: 15px 0;
            border-top: 2px solid rgba(201,169,97,0.2);
            border-bottom: 2px solid rgba(201,169,97,0.2);
        }

        .items-header {
            display: grid;
            grid-template-columns: 1fr 60px 70px;
            gap: 10px;
            font-weight: 700;
            font-size: 10px;
            margin-bottom: 12px;
            padding: 10px;
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .item-row {
            display: grid;
            grid-template-columns: 1fr 60px 70px;
            gap: 10px;
            margin: 10px 0;
            font-size: 10.5px;
            padding: 10px;
            background: linear-gradient(135deg, #f8f9fa, #edf2f7);
            border-radius: 6px;
            border: 1px solid rgba(201,169,97,0.1);
        }

        .item-name {
            font-weight: 600;
            color: var(--primary-dark);
            line-height: 1.4;
        }

        .item-qty {
            text-align: center;
            color: #4a5568;
            font-weight: 600;
        }

        .item-price {
            text-align: right;
            color: var(--gold-accent);
            font-weight: 700;
        }

        .item-detail {
            grid-column: 1 / -1;
            font-size: 9.5px;
            color: #718096;
            margin-top: 5px;
            padding: 8px;
            background: white;
            border-radius: 4px;
            border-left: 3px solid var(--gold-accent);
        }

        .totals-section {
            margin: 20px 0;
            background: linear-gradient(135deg, rgba(26,26,46,0.05), rgba(22,33,62,0.05));
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(201,169,97,0.2);
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 11px;
            color: var(--primary-dark);
        }

        .total-row.grand-total {
            font-size: 18px;
            font-weight: 800;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid var(--gold-accent);
            background: linear-gradient(135deg, rgba(201,169,97,0.1), rgba(212,175,106,0.1));
            padding: 15px;
            margin: 15px -15px -15px;
            border-radius: 0 0 8px 8px;
            color: var(--gold-accent);
        }

        .barcode-section {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: linear-gradient(135deg, #f8f9fa, #edf2f7);
            border-radius: 8px;
            border: 1px solid rgba(201,169,97,0.1);
        }

        .barcode {
            font-family: 'Libre Barcode 128', 'Courier New', monospace;
            font-size: 45px;
            letter-spacing: 3px;
            color: var(--primary-dark);
            margin: 10px 0;
        }

        .barcode-number {
            font-size: 10px;
            color: #718096;
            font-weight: 600;
            letter-spacing: 2px;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px dashed rgba(201,169,97,0.3);
        }

        .thank-you {
            font-weight: 800;
            font-size: 14px;
            margin: 15px 0;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 1px;
        }

        .footer-info {
            font-size: 9px;
            color: #718096;
            line-height: 1.8;
            margin: 5px 0;
        }

        .footer-icons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 15px 0;
        }

        .footer-icons i {
            color: var(--gold-accent);
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .footer-icons i:hover {
            color: var(--gold-light);
            transform: scale(1.2);
        }

        .legal-note {
            font-size: 8.5px;
            color: #a0aec0;
            font-style: italic;
            margin-top: 15px;
            padding: 10px;
            background: rgba(248,249,250,0.8);
            border-radius: 6px;
            border: 1px solid rgba(201,169,97,0.1);
        }

        .legal-note i {
            color: var(--gold-accent);
            margin-right: 4px;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            body::before {
                display: none;
            }
            
            .actions {
                display: none !important;
            }

            .ticket-wrapper {
                box-shadow: none;
                border-radius: 0;
                width: 80mm;
                margin: 0;
            }

            .ticket {
                padding: 10mm;
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px 10px;
            }

            .actions {
                padding: 15px;
                gap: 8px;
            }

            .btn {
                padding: 12px 18px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> Imprimir
        </button>
        <button onclick="descargarPDF()" class="btn btn-download">
            <i class="fas fa-file-pdf"></i> Descargar PDF
        </button>
        <a href="ventass.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>

    <div class="ticket-wrapper">
        <div class="ticket" id="ticket-content">
            <!-- Header -->
            <div class="header">
                <div class="logo-circle">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="business-name">Sistema Premium</div>
                <div class="business-slogan">Gestión Empresarial</div>
                <div class="business-info">
                    <div><i class="fas fa-map-marker-alt"></i> Calle Real #123, Huancayo</div>
                    <div><i class="fas fa-phone"></i> (064) 123-456</div>
                    <div><i class="fas fa-mobile-alt"></i> 987 654 321</div>
                    <div><i class="fas fa-envelope"></i> contacto@empresa.com</div>
                </div>
            </div>

            <!-- Título -->
            <div class="nota-title">
                <i class="fas fa-receipt"></i> NOTA DE VENTA
            </div>

            <!-- Información de la venta -->
            <div class="info-section">
                <div class="info-row">
                    <span class="label"><i class="fas fa-hashtag"></i> Nº de Nota:</span>
                    <span class="value"><?php echo str_pad($venta_id, 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-calendar-alt"></i> Fecha:</span>
                    <span class="value"><?php echo date('d/m/Y', strtotime($venta['fecha_venta'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-clock"></i> Hora:</span>
                    <span class="value"><?php echo date('H:i:s', strtotime($venta['fecha_venta'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-user"></i> Cliente:</span>
                    <span class="value"><?php echo $cliente; ?></span>
                </div>
                <?php if ($venta['cliente_telefono']): ?>
                <div class="info-row">
                    <span class="label"><i class="fas fa-phone"></i> Teléfono:</span>
                    <span class="value"><?php echo $venta['cliente_telefono']; ?></span>
                </div>
                <?php endif; ?>
                <?php if ($venta['cliente_email']): ?>
                <div class="info-row">
                    <span class="label"><i class="fas fa-envelope"></i> Email:</span>
                    <span class="value"><?php echo $venta['cliente_email']; ?></span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="label"><i class="fas fa-store"></i> Tienda:</span>
                    <span class="value"><?php echo $venta['tienda']; ?></span>
                </div>
                <div class="info-row">
                    <span class="label"><i class="fas fa-tag"></i> Tipo:</span>
                    <span class="value"><?php echo strtoupper($venta['tipo']); ?></span>
                </div>
            </div>

            <!-- Items -->
            <div class="items-section">
                <div class="items-header">
                    <div>DESCRIPCIÓN</div>
                    <div style="text-align: center;">CANT.</div>
                    <div style="text-align: right;">IMPORTE</div>
                </div>

                <div class="item-row">
                    <div class="item-name"><?php echo $item_nombre; ?></div>
                    <div class="item-qty"><?php echo $venta['cantidad']; ?></div>
                    <div class="item-price">S/ <?php echo number_format($venta['precio_total'], 2); ?></div>
                    
                    <div class="item-detail">
                        <i class="fas fa-info-circle"></i> 
                        Precio unitario: S/ <?php echo number_format($venta['precio_unitario'], 2); ?>
                        <?php if ($venta['descripcion']): ?>
                        | Nota: <?php echo $venta['descripcion']; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Totales -->
            <div class="totals-section">
                <div class="total-row">
                    <span class="label">Subtotal:</span>
                    <span>S/ <?php echo number_format($venta['precio_total'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span class="label">IGV (0%):</span>
                    <span>S/ 0.00</span>
                </div>
                <div class="total-row grand-total">
                    <span>TOTAL A PAGAR:</span>
                    <span>S/ <?php echo number_format($venta['precio_total'], 2); ?></span>
                </div>
            </div>

            <!-- Código de barras -->
            <div class="barcode-section">
                <div class="barcode">*<?php echo str_pad($venta_id, 6, '0', STR_PAD_LEFT); ?>*</div>
                <div class="barcode-number"><?php echo str_pad($venta_id, 6, '0', STR_PAD_LEFT); ?></div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <div class="thank-you">
                    ✨ ¡GRACIAS POR SU COMPRA! ✨
                </div>
                <div class="footer-info">Esperamos verle pronto</div>
                <div class="footer-info">Síguenos en nuestras redes sociales</div>
                
                <div class="footer-icons">
                    <i class="fab fa-facebook"></i>
                    <i class="fab fa-instagram"></i>
                    <i class="fab fa-whatsapp"></i>
                    <i class="fab fa-tiktok"></i>
                </div>

                <div class="footer-info" style="font-weight: 600; margin-top: 10px;">
                    www.empresa.com
                </div>

                <div class="legal-note">
                    <i class="fas fa-exclamation-circle"></i>
                    Este documento no tiene validez fiscal. Conserve esta nota como comprobante de su compra.
                    <br>
                    Documento generado electrónicamente el <?php echo date('d/m/Y H:i:s'); ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function descargarPDF() {
            const elemento = document.getElementById('ticket-content');
            
            const opt = {
                margin: [5, 3, 5, 3],
                filename: 'nota_venta_<?php echo str_pad($venta_id, 6, '0', STR_PAD_LEFT); ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 3,
                    logging: false,
                    letterRendering: true,
                    useCORS: true
                },
                jsPDF: { 
                    unit: 'mm', 
                    format: [80, 297], 
                    orientation: 'portrait',
                    compress: true
                }
            };

            const btnDownload = event.target.closest('.btn-download');
            const originalText = btnDownload.innerHTML;
            btnDownload.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
            btnDownload.disabled = true;

            html2pdf().set(opt).from(elemento).save().then(() => {
                btnDownload.innerHTML = originalText;
                btnDownload.disabled = false;
            }).catch((error) => {
                console.error('Error al generar PDF:', error);
                btnDownload.innerHTML = originalText;
                btnDownload.disabled = false;
                alert('Error al generar el PDF. Por favor, intenta nuevamente.');
            });
        }

        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                descargarPDF();
            }
        });

        console.log('%c✨ Nota de Venta Premium ✨', 'color: #c9a961; font-size: 20px; font-weight: bold;');
        console.log('%cPresiona Ctrl+P para imprimir o Ctrl+S para descargar', 'color: #a0a0a0; font-size: 12px;');
    </script>
</body>
</html>