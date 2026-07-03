<?php
// Configuración para las notas de venta (tickets)

// Información del negocio
define('NEGOCIO_NOMBRE', 'ESTETIC');
define('NEGOCIO_ESLOGAN', 'Centro de Estética y Belleza');
define('NEGOCIO_RUC', '20123456789');
define('NEGOCIO_DIRECCION', 'Calle Real #123');
define('NEGOCIO_CIUDAD', 'Huancayo - Perú');
define('NEGOCIO_TELEFONO', '(064) 123-456');
define('NEGOCIO_CELULAR', '987 654 321');
define('NEGOCIO_EMAIL', 'contacto@estetic.com');
define('NEGOCIO_WEB', 'www.estetic.com');

// Configuración del ticket
define('TICKET_ANCHO', '80mm'); // Ancho estándar de impresoras térmicas
define('TICKET_MOSTRAR_LOGO', true); // Mostrar logo (puedes usar texto estilizado)
define('TICKET_MOSTRAR_BARCODE', true); // Mostrar código de barras
define('TICKET_MENSAJE_AGRADECIMIENTO', '¡GRACIAS POR SU COMPRA!');
define('TICKET_MENSAJE_DESPEDIDA', 'Esperamos verle pronto');
define('TICKET_NOTA_LEGAL', 'Este documento no tiene validez fiscal');

// Configuración de impresión automática
define('AUTO_IMPRIMIR', false); // true = imprimir automáticamente al abrir la nota

// Opciones de diseño
define('TICKET_TEMA', 'elegante'); // elegante, clasico, moderno, minimalista

// Temas disponibles
$temas_ticket = [
    'elegante' => [
        'color_principal' => '#1a1a2e',
        'color_secundario' => '#c9a961',
        'fuente' => "'Courier New', monospace",
        'estilo_borde' => 'dashed'
    ],
    'clasico' => [
        'color_principal' => '#000000',
        'color_secundario' => '#666666',
        'fuente' => "'Courier New', monospace",
        'estilo_borde' => 'solid'
    ],
    'moderno' => [
        'color_principal' => '#2c3e50',
        'color_secundario' => '#3498db',
        'fuente' => "'Arial', sans-serif",
        'estilo_borde' => 'solid'
    ],
    'minimalista' => [
        'color_principal' => '#333333',
        'color_secundario' => '#999999',
        'fuente' => "'Helvetica', sans-serif",
        'estilo_borde' => 'dotted'
    ]
];

// Obtener tema actual
function obtenerTemaTicket() {
    global $temas_ticket;
    $tema_actual = TICKET_TEMA;
    return isset($temas_ticket[$tema_actual]) ? $temas_ticket[$tema_actual] : $temas_ticket['elegante'];
}
?>