<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'auth_checkk.php';
require_once 'configg.php';

// Verificar que sea cliente
if (!es_cliente()) {
    header('Location: indexx.php');
    exit();
}

try {
    $db = getDB();

    // Primero verificar qué columnas tiene la tabla productos
    $columns = $db->query("SHOW COLUMNS FROM productos")->fetchAll(PDO::FETCH_COLUMN);
    
    // Determinar el nombre correcto de la columna ID
    $id_column = 'id_producto';
    if (in_array('id', $columns)) {
        $id_column = 'id';
    } elseif (in_array('producto_id', $columns)) {
        $id_column = 'producto_id';
    }
    
    // Construir SELECT dinámico basado en columnas existentes
    $select_parts = ["{$id_column} as id_producto"];
    
    // Columnas requeridas
    if (in_array('nombre', $columns)) $select_parts[] = 'nombre';
    if (in_array('precio', $columns)) $select_parts[] = 'precio';
    if (in_array('stock', $columns)) $select_parts[] = 'stock';
    
    // Columnas opcionales
    if (in_array('descripcion', $columns)) {
        $select_parts[] = 'descripcion';
    } else {
        $select_parts[] = "'' as descripcion";
    }
    
    if (in_array('imagen', $columns)) {
        $select_parts[] = 'imagen';
    } else {
        $select_parts[] = "'' as imagen";
    }
    
    if (in_array('categoria', $columns)) {
        $select_parts[] = 'categoria';
    } else {
        $select_parts[] = "'' as categoria";
    }
    
    $select_sql = implode(', ', $select_parts);

    // Obtener productos con stock
    $stmt = $db->query("
        SELECT {$select_sql}
        FROM productos 
        WHERE stock > 0
        ORDER BY nombre ASC
    ");
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$productos) {
        $productos = [];
    }
    // Obtener citas del cliente
$mis_citas = [];
try {
    // Obtener ID del cliente desde usuario
    $usuario_id = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id'] ?? null;
    
    if ($usuario_id) {
        $stmt = $db->prepare("SELECT id FROM clientes WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($cliente) {
            $stmt = $db->prepare("
                SELECT * FROM citas 
                WHERE id_cliente = ? 
                ORDER BY fecha_cita DESC, hora_cita DESC
            ");
            $stmt->execute([$cliente['id']]);
            $mis_citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    error_log("Error obteniendo citas: " . $e->getMessage());
    $mis_citas = [];
}
// Obtener TODOS los servicios para el modal de citas
try {
    $stmt = $db->query("
        SELECT id, nombre, precio, descripcion, duracion
        FROM servicios 
        ORDER BY nombre ASC
    ");
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $servicios = [];
}
} catch (Exception $e) {
    error_log("Error en catalogo_cliente.php: " . $e->getMessage());
    echo "<!DOCTYPE html><html><head><title>Error</title></head><body>";
    echo "<h1>Error al cargar productos</h1>";
    echo "<p>Detalles: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><a href='indexx.php'>Volver al inicio</a></p>";
    echo "</body></html>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos - Estetic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
    --primary-dark: #1a1a2e;
    --secondary-dark: #16213e;
    --tertiary-dark: #0f1419;
    --gold-accent: #c9a961;
    --gold-light: #d4af6a;
    --gold-dark: #b8935c;
    --text-light: #e4e4e4;
    --success-green: #10b981;
    --success-green-light: #34d399;
    --danger-red: #ef4444;
    --danger-red-light: #f87171;
    --info-blue: #3b82f6;
    --info-blue-light: #60a5fa;
    --warning-orange: #f59e0b;
    --warning-orange-light: #fbbf24;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #0f1419 0%, #1a1a2e 50%, #16213e 100%);
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

/* Efectos de fondo animados */
body::before {
    content: '';
    position: fixed;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle at 30% 50%, rgba(201,169,97,0.08) 0%, transparent 50%),
                radial-gradient(circle at 70% 80%, rgba(16,185,129,0.05) 0%, transparent 50%);
    animation: float-background 20s ease-in-out infinite;
    pointer-events: none;
    z-index: 0;
}

body::after {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        linear-gradient(90deg, rgba(201,169,97,0.03) 1px, transparent 1px),
        linear-gradient(rgba(201,169,97,0.03) 1px, transparent 1px);
    background-size: 100px 100px;
    pointer-events: none;
    z-index: 0;
    opacity: 0.3;
}

@keyframes float-background {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -50px) rotate(5deg); }
    66% { transform: translate(-20px, 20px) rotate(-5deg); }
}

/* Header Premium Mejorado */
.header {
    background: rgba(15, 20, 25, 0.95);
    backdrop-filter: blur(30px) saturate(180%);
    border-bottom: 2px solid rgba(201, 169, 97, 0.3);
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.6), 0 0 80px rgba(201, 169, 97, 0.1);
    color: white;
    padding: 18px 0;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
    gap: 30px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 18px;
}

.logo-icon {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, var(--gold-accent) 0%, var(--gold-light) 100%);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.4), 0 0 60px rgba(201, 169, 97, 0.2);
    animation: float-logo 3s ease-in-out infinite;
    position: relative;
}

.logo-icon::before {
    content: '';
    position: absolute;
    inset: -3px;
    background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
    border-radius: 16px;
    z-index: -1;
    opacity: 0.5;
    filter: blur(10px);
}

@keyframes float-logo {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-6px) rotate(2deg); }
}

.logo-icon i {
    color: var(--primary-dark);
    font-size: 26px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
}

.logo-text h1 {
    font-size: 26px;
    font-weight: 900;
    margin: 0;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light), #fff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.5px;
    filter: drop-shadow(0 2px 10px rgba(201, 169, 97, 0.3));
}

.logo-text p {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    margin: 0;
    font-weight: 500;
    text-shadow: 0 2px 8px rgba(0,0,0,0.5);
}

.header-actions {
    display: flex;
    gap: 16px;
    align-items: center;
}

.user-info {
    text-align: right;
    padding: 12px 20px;
    background: linear-gradient(135deg, rgba(201, 169, 97, 0.15), rgba(201, 169, 97, 0.08));
    border-radius: 14px;
    border: 2px solid rgba(201, 169, 97, 0.3);
    box-shadow: 0 4px 20px rgba(201, 169, 97, 0.15);
    transition: all 0.3s ease;
}

.user-info:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 25px rgba(201, 169, 97, 0.25);
    border-color: rgba(201, 169, 97, 0.5);
}

.user-info .name {
    font-weight: 700;
    font-size: 14px;
    color: var(--gold-light);
    text-shadow: 0 2px 8px rgba(201, 169, 97, 0.3);
}

.user-info .role {
    font-size: 12px;
    color: rgba(255,255,255,0.65);
    margin-top: 2px;
    font-weight: 600;
}

/* Botón Agendar Cita */
.appointment-btn {
    position: relative;
    background: linear-gradient(135deg, var(--info-blue), var(--info-blue-light));
    color: white;
    border: none;
    padding: 14px 28px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 8px 30px rgba(59, 130, 246, 0.4), 0 0 50px rgba(59, 130, 246, 0.2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    overflow: hidden;
}

.appointment-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s ease;
}

.appointment-btn:hover::before {
    left: 100%;
}

.appointment-btn:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 12px 40px rgba(59, 130, 246, 0.5), 0 0 70px rgba(59, 130, 246, 0.3);
}

.cart-btn {
    position: relative;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    color: var(--primary-dark);
    border: none;
    padding: 14px 28px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    overflow: visible;
    z-index: 1;
}

.cart-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(201, 169, 97, 0.4);
}

.cart-btn:active {
    transform: translateY(0);
}

.cart-badge {
    position: absolute;
    top: -10px;
    right: -10px;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    min-width: 24px;
    height: 24px;
    padding: 0 6px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 800;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
    border: 2px solid var(--primary-dark);
    z-index: 100;
    line-height: 1;
    pointer-events: none;
}

@keyframes pulse-badge {
    0%, 100% { 
        transform: scale(1); 
    }
    50% { 
        transform: scale(1.1); 
    }
}

/* Botón Logout Mejorado */
.logout-btn {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(220, 38, 38, 0.15));
    color: #fca5a5;
    border: 2px solid rgba(239, 68, 68, 0.4);
    padding: 12px 22px;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 700;
    font-size: 14px;
    box-shadow: 0 4px 20px rgba(239, 68, 68, 0.2);
}

.logout-btn:hover {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.3), rgba(220, 38, 38, 0.25));
    border-color: rgba(239, 68, 68, 0.6);
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(239, 68, 68, 0.4);
    color: #fecaca;
}

/* Contenedor Principal */
.main-container {
    max-width: 1400px;
    margin: 35px auto;
    padding: 0 40px;
    position: relative;
    z-index: 1;
}

/* Filtros Mejorados */
.filters {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(255, 255, 255, 0.95));
    backdrop-filter: blur(30px) saturate(180%);
    padding: 28px 35px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3), 0 0 80px rgba(201, 169, 97, 0.1);
    margin-bottom: 35px;
    border: 2px solid rgba(201, 169, 97, 0.2);
    position: relative;
    overflow: hidden;
}

.filters::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--gold-accent), var(--gold-light), var(--success-green));
}

.search-box {
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 16px 24px 16px 58px;
    border: 2px solid rgba(201, 169, 97, 0.3);
    border-radius: 16px;
    font-size: 15px;
    font-weight: 500;
    transition: all 0.3s ease;
    background: linear-gradient(135deg, rgba(249, 249, 249, 0.9), white);
    box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);
}

.search-box input:focus {
    outline: none;
    border-color: var(--gold-accent);
    background: white;
    box-shadow: 0 0 0 5px rgba(201, 169, 97, 0.15), inset 0 2px 8px rgba(0, 0, 0, 0.05);
    transform: translateY(-2px);
}

.search-box i {
    position: absolute;
    left: 22px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gold-accent);
    font-size: 18px;
    transition: all 0.3s ease;
}

.search-box input:focus ~ i {
    color: var(--gold-light);
    transform: translateY(-50%) scale(1.1);
}

/* Grid de Productos */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 24px;
}

.product-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(255, 255, 255, 0.95));
    backdrop-filter: blur(30px) saturate(180%);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2), 0 0 50px rgba(0, 0, 0, 0.05);
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    border: 2px solid rgba(201, 169, 97, 0.15);
    position: relative;
}

.product-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--gold-accent), var(--gold-light));
    opacity: 0;
    transition: opacity 0.3s ease;
}

.product-card:hover {
    transform: translateY(-10px) scale(1.02);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3), 0 0 80px rgba(201, 169, 97, 0.2);
    border-color: var(--gold-accent);
}

.product-card:hover::before {
    opacity: 1;
}

.product-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    background: linear-gradient(135deg, var(--tertiary-dark) 0%, var(--primary-dark) 100%);
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.product-card:hover .product-image {
    transform: scale(1.1) rotate(2deg);
}

.product-body {
    padding: 20px;
}

.product-category {
    display: inline-block;
    padding: 5px 12px;
    background: linear-gradient(135deg, rgba(201,169,97,0.2), rgba(201,169,97,0.15));
    color: var(--gold-dark);
    border-radius: 8px;
    font-size: 10px;
    font-weight: 800;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    border: 2px solid rgba(201,169,97,0.3);
    box-shadow: 0 2px 6px rgba(201, 169, 97, 0.2);
}

.product-name {
    font-size: 17px;
    font-weight: 900;
    color: var(--primary-dark);
    margin-bottom: 8px;
    line-height: 1.3;
    letter-spacing: -0.3px;
}

.product-description {
    font-size: 12px;
    color: #64748b;
    margin-bottom: 14px;
    line-height: 1.6;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-weight: 500;
}

.product-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 14px;
    border-top: 2px solid rgba(201, 169, 97, 0.15);
}

.product-price {
    font-size: 24px;
    font-weight: 900;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -1px;
    filter: drop-shadow(0 2px 4px rgba(201, 169, 97, 0.3));
}

.product-stock {
    font-size: 11px;
    color: var(--success-green);
    font-weight: 800;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(16, 185, 129, 0.1));
    padding: 5px 10px;
    border-radius: 8px;
    border: 2px solid rgba(16, 185, 129, 0.3);
    box-shadow: 0 2px 6px rgba(16, 185, 129, 0.2);
}

.add-to-cart-btn {
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    color: var(--primary-dark);
    border: none;
    padding: 12px 20px;
    border-radius: 12px;
    font-weight: 800;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    width: 100%;
    margin-top: 14px;
    box-shadow: 0 5px 16px rgba(201, 169, 97, 0.35);
    text-transform: uppercase;
    letter-spacing: 0.6px;
    position: relative;
    overflow: hidden;
}

.add-to-cart-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    transition: left 0.5s ease;
}

.add-to-cart-btn:hover::before {
    left: 100%;
}

.add-to-cart-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(201, 169, 97, 0.5);
    background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
}

.add-to-cart-btn:active {
    transform: translateY(-1px);
}

/* Modal Carrito Mejorado */
.cart-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(15px) saturate(180%);
    z-index: 2000;
    padding: 20px;
    overflow-y: auto;
}

.cart-modal.active {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.cart-content {
    background: linear-gradient(135deg, #ffffff, #fafafa);
    border-radius: 28px;
    max-width: 950px;
    width: 100%;
    margin-top: 40px;
    box-shadow: 0 30px 100px rgba(0, 0, 0, 0.6), 0 0 150px rgba(201, 169, 97, 0.2);
    animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    border: 3px solid rgba(201, 169, 97, 0.3);
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.cart-header {
    background: linear-gradient(135deg, var(--tertiary-dark), var(--primary-dark), var(--secondary-dark));
    color: white;
    padding: 32px 45px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 4px solid var(--gold-accent);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
}

.cart-header h2 {
    margin: 0;
    font-size: 28px;
    font-weight: 900;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light), #fff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.5px;
}

.close-cart {
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.3);
    color: white;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 22px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
}

.close-cart:hover {
    background: rgba(239, 68, 68, 0.3);
    border-color: rgba(239, 68, 68, 0.5);
    transform: rotate(90deg) scale(1.1);
    box-shadow: 0 6px 25px rgba(239, 68, 68, 0.4);
}

.cart-body {
    padding: 40px 45px;
    max-height: 520px;
    overflow-y: auto;
    background: linear-gradient(135deg, #fafafa, #ffffff);
}

.cart-body::-webkit-scrollbar {
    width: 10px;
}

.cart-body::-webkit-scrollbar-track {
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    border-radius: 10px;
}

.cart-body::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    border-radius: 10px;
    box-shadow: inset 0 0 6px rgba(0, 0, 0, 0.3);
}

.cart-item {
    display: flex;
    gap: 22px;
    padding: 28px;
    background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(249,250,251,0.9));
    border-radius: 20px;
    margin-bottom: 20px;
    border: 2px solid rgba(201, 169, 97, 0.15);
    transition: all 0.4s ease;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    position: relative;
    overflow: hidden;
}

.cart-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 5px;
    background: linear-gradient(180deg, var(--gold-accent), var(--gold-light));
    opacity: 0;
    transition: opacity 0.3s ease;
}

.cart-item:hover {
    transform: translateX(8px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    border-color: var(--gold-accent);
}

.cart-item:hover::before {
    opacity: 1;
}

.cart-item-image {
    width: 100px;
    height: 100px;
    border-radius: 16px;
    object-fit: cover;
    background: linear-gradient(135deg, var(--tertiary-dark), var(--primary-dark));
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
    border: 3px solid rgba(201, 169, 97, 0.2);
}

.cart-item-info {
    flex: 1;
}

.cart-item-name {
    font-weight: 900;
    font-size: 18px;
    color: var(--primary-dark);
    margin-bottom: 10px;
    letter-spacing: -0.3px;
}

.cart-item-price {
    color: var(--gold-accent);
    font-weight: 800;
    font-size: 16px;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 14px;
}

.qty-btn {
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    color: white;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 800;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(201, 169, 97, 0.3);
    font-size: 14px;
}

.qty-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(201, 169, 97, 0.5);
    background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
}

.qty-btn:active {
    transform: translateY(-1px);
}

.qty-input {
    width: 65px;
    text-align: center;
    border: 2px solid rgba(201, 169, 97, 0.3);
    border-radius: 10px;
    padding: 10px;
    font-weight: 800;
    font-size: 15px;
    background: white;
    box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.05);
}

.qty-input:focus {
    outline: none;
    border-color: var(--gold-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.15);
}

.remove-btn {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    cursor: pointer;
    margin-left: auto;
    font-weight: 800;
    font-size: 13px;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(239, 68, 68, 0.3);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.remove-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(239, 68, 68, 0.5);
    background: linear-gradient(135deg, #dc2626, #b91c1c);
}

.remove-btn:active {
    transform: translateY(-1px);
}

.cart-footer {
    padding: 35px 45px;
    border-top: 3px solid rgba(201, 169, 97, 0.3);
    background: linear-gradient(135deg, rgba(249,250,251,0.9), white);
}

.cart-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 28px;
    font-size: 24px;
    font-weight: 900;
    color: var(--primary-dark);
}

.cart-total span:last-child {
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-size: 36px;
    filter: drop-shadow(0 2px 4px rgba(201, 169, 97, 0.3));
}

.checkout-btn {
    width: 100%;
    background: linear-gradient(135deg, var(--success-green), var(--success-green-light));
    color: white;
    border: none;
    padding: 20px;
    border-radius: 16px;
    font-size: 17px;
    font-weight: 900;
    cursor: pointer;
    transition: all 0.4s ease;
    box-shadow: 0 8px 30px rgba(16, 185, 129, 0.4);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    position: relative;
    overflow: hidden;
}

.checkout-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s ease;
}

.checkout-btn:hover::before {
    left: 100%;
}

.checkout-btn:hover {
    transform: translateY(-4px) scale(1.01);
    box-shadow: 0 12px 40px rgba(16, 185, 129, 0.5);
}

.checkout-btn:active {
    transform: translateY(-2px);
}

.empty-cart {
    text-align: center;
    padding: 90px 20px;
    color: #94a3b8;
}

.empty-cart i {
    font-size: 90px;
    margin-bottom: 30px;
    color: #cbd5e1;
    opacity: 0.6;
}

.empty-cart h3 {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 12px;
    color: #64748b;
}

.empty-cart p {
    font-size: 15px;
    color: #94a3b8;
    font-weight: 500;
}

.no-products {
    text-align: center;
    padding: 140px 20px;
    color: rgba(255, 255, 255, 0.8);
    grid-column: 1/-1;
}

.no-products i {
    font-size: 90px;
    color: rgba(201, 169, 97, 0.4);
    margin-bottom: 30px;
    filter: drop-shadow(0 4px 10px rgba(201, 169, 97, 0.3));
}

.no-products h3 {
    font-size: 28px;
    font-weight: 900;
    margin-bottom: 12px;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.no-products p {
    font-size: 16px;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 500;
}

/* Modal Agendar Cita - COMPLETO */
.appointment-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(15px) saturate(180%);
    z-index: 2000;
    padding: 20px;
    overflow-y: auto;
}

.appointment-modal.active {
    display: flex;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease;
}

.appointment-content {
    background: linear-gradient(135deg, #ffffff, #fafafa);
    border-radius: 28px;
    max-width: 650px;
    width: 100%;
    box-shadow: 0 30px 100px rgba(0, 0, 0, 0.6), 0 0 150px rgba(201, 169, 97, 0.3);
    animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    border: 3px solid rgba(201, 169, 97, 0.4);
}

.appointment-header {
    background: linear-gradient(135deg, var(--tertiary-dark), var(--primary-dark), var(--secondary-dark));
    color: white;
    padding: 32px 45px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
    border-bottom: 4px solid var(--gold-accent);
}

.appointment-header h2 {
    margin: 0;
    font-size: 28px;
    font-weight: 900;
    letter-spacing: -0.5px;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light), #fff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 2px 8px rgba(201, 169, 97, 0.3));
}

/* Botón cerrar (X) con colores dorados */
.appointment-header .close-cart {
    background: rgba(201, 169, 97, 0.2);
    border: 2px solid rgba(201, 169, 97, 0.4);
    color: var(--gold-light);
    width: 46px;
    height: 46px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 22px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(201, 169, 97, 0.3);
}

.appointment-header .close-cart:hover {
    background: rgba(239, 68, 68, 0.3);
    border-color: rgba(239, 68, 68, 0.5);
    color: #fca5a5;
    transform: rotate(90deg) scale(1.1);
    box-shadow: 0 6px 25px rgba(239, 68, 68, 0.4);
}

.appointment-body {
    padding: 40px 45px;
    background: linear-gradient(135deg, #fafafa, #ffffff);
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    font-weight: 800;
    font-size: 14px;
    color: var(--primary-dark);
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group label i {
    color: var(--gold-accent);
    margin-right: 6px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid rgba(201, 169, 97, 0.3);
    border-radius: 12px;
    font-size: 15px;
    font-weight: 500;
    transition: all 0.3s ease;
    background: white;
    font-family: 'Inter', sans-serif;
    color: var(--primary-dark);
}

.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #94a3b8;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--gold-accent);
    box-shadow: 0 0 0 5px rgba(201, 169, 97, 0.15);
    transform: translateY(-2px);
    background: #ffffff;
}

.form-group select {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23c9a961' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    padding-right: 40px;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
    font-family: 'Inter', sans-serif;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.submit-appointment-btn {
    width: 100%;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    color: var(--primary-dark);
    border: none;
    padding: 18px;
    border-radius: 14px;
    font-size: 16px;
    font-weight: 900;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 6px 20px rgba(201, 169, 97, 0.4);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 10px;
    position: relative;
    overflow: hidden;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

.submit-appointment-btn i {
    margin-right: 8px;
}

.submit-appointment-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s ease;
}

.submit-appointment-btn:hover::before {
    left: 100%;
}

.submit-appointment-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(201, 169, 97, 0.5);
}

.submit-appointment-btn:active {
    transform: translateY(-1px);
}

.submit-appointment-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* Responsive para el modal */
@media (max-width: 768px) {
    .appointment-content {
        margin-top: 20px;
    }

    .appointment-header, .appointment-body {
        padding: 25px 30px;
    }

    .form-row {
        grid-template-columns: 1fr;
    }
    
    .appointment-header h2 {
        font-size: 22px;
    }
}

/* Toast Notification Mejorado */
.toast-notification {
    position: fixed;
    top: 100px;
    right: 30px;
    background: linear-gradient(135deg, var(--success-green), var(--success-green-light));
    color: white;
    padding: 20px 32px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(16, 185, 129, 0.5), 0 0 60px rgba(16, 185, 129, 0.3);
    z-index: 3000;
    font-weight: 800;
    font-size: 15px;
    animation: slideInRight 0.4s ease, slideOutRight 0.4s ease 1.6s;
    border: 2px solid rgba(255, 255, 255, 0.3);
}

@keyframes slideInRight {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(400px);
        opacity: 0;
    }
}

/* Sección Mis Citas */
.my-citas-section {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(255, 255, 255, 0.95));
    backdrop-filter: blur(30px) saturate(180%);
    padding: 28px 35px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3), 0 0 80px rgba(201, 169, 97, 0.1);
    border: 2px solid rgba(201, 169, 97, 0.2);
    margin-bottom: 35px;
    position: relative;
    z-index: 1;
}

.citas-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 3px solid rgba(201, 169, 97, 0.3);
}

.citas-header h3 {
    margin: 0;
    font-size: 22px;
    font-weight: 900;
    color: var(--primary-dark);
}

.btn-view-all {
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
    color: var(--primary-dark);
    border: none;
    padding: 10px 18px;
    border-radius: 12px;
    cursor: pointer;
    font-weight: 800;
    font-size: 13px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(201, 169, 97, 0.3);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.btn-view-all:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(201, 169, 97, 0.5);
}

.citas-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.cita-item {
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.05), rgba(59, 130, 246, 0.02));
    border: 2px solid rgba(59, 130, 246, 0.3);
    border-radius: 16px;
    padding: 20px;
    transition: all 0.4s ease;
    position: relative;
    overflow: hidden;
}

.cita-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 5px;
    background: linear-gradient(180deg, var(--info-blue), var(--info-blue-light));
}

.cita-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(59, 130, 246, 0.25);
    border-color: var(--info-blue);
}

.cita-item-service {
    font-size: 18px;
    font-weight: 900;
    color: var(--primary-dark);
    margin-bottom: 12px;
    margin-left: 12px;
}

.cita-item-detail {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 8px;
    margin-left: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.cita-item-detail i {
    color: var(--info-blue);
    width: 16px;
}

.cita-item-estado {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    margin-left: 12px;
    margin-top: 10px;
    border: 2px solid;
}

.cita-item-estado.estado-pendiente {
    background: #fef3c7;
    color: #92400e;
    border-color: #f59e0b;
}

.cita-item-estado.estado-confirmada {
    background: #dbeafe;
    color: #1e40af;
    border-color: #3b82f6;
}

.cita-item-estado.estado-completada {
    background: #d1fae5;
    color: #065f46;
    border-color: #10b981;
}

/* BOTONES DE ACCIONES DE CITA - ULTRA PREMIUM */
.cita-item-actions {
    display: flex;
    gap: 10px;
    margin-top: 16px;
    margin-left: 12px;
    flex-wrap: wrap;
}

.cita-item-actions button {
    flex: 1;
    min-width: calc(50% - 5px);
    padding: 11px 16px;
    border: none;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    letter-spacing: 0.8px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.cita-item-actions button::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s ease;
}

.cita-item-actions button:hover::before {
    left: 100%;
}

.cita-item-actions button i {
    margin-right: 6px;
    font-size: 13px;
}

/* Botón Detalles - Azul Premium */
.btn-detalles {
    background: linear-gradient(135deg, var(--info-blue), var(--info-blue-light));
    color: white;
    box-shadow: 0 5px 18px rgba(59, 130, 246, 0.4),
                0 2px 8px rgba(59, 130, 246, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.btn-detalles:hover {
    transform: translateY(-4px) scale(1.03);
    box-shadow: 0 8px 28px rgba(59, 130, 246, 0.6),
                0 4px 12px rgba(59, 130, 246, 0.4),
                0 0 40px rgba(59, 130, 246, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-detalles:active {
    transform: translateY(-2px) scale(1.01);
}

/* Botón Editar - Naranja Premium */
.btn-editar-cita {
    background: linear-gradient(135deg, var(--warning-orange), var(--warning-orange-light));
    color: white;
    box-shadow: 0 5px 18px rgba(245, 158, 11, 0.4),
                0 2px 8px rgba(245, 158, 11, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.btn-editar-cita:hover {
    transform: translateY(-4px) scale(1.03);
    box-shadow: 0 8px 28px rgba(245, 158, 11, 0.6),
                0 4px 12px rgba(245, 158, 11, 0.4),
                0 0 40px rgba(245, 158, 11, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-editar-cita:active {
    transform: translateY(-2px) scale(1.01);
}

/* Botón Cancelar - Rojo Premium */
.btn-cancelar-cita {
    background: linear-gradient(135deg, var(--danger-red), var(--danger-red-light));
    color: white;
    box-shadow: 0 5px 18px rgba(239, 68, 68, 0.4),
                0 2px 8px rgba(239, 68, 68, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
}

.btn-cancelar-cita:hover {
    transform: translateY(-4px) scale(1.03);
    box-shadow: 0 8px 28px rgba(239, 68, 68, 0.6),
                0 4px 12px rgba(239, 68, 68, 0.4),
                0 0 40px rgba(239, 68, 68, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
}

.btn-cancelar-cita:active {
    transform: translateY(-2px) scale(1.01);
}

.sin-citas {
    text-align: center;
    padding: 40px 20px;
    color: #94a3b8;
    grid-column: 1/-1;
}

.sin-citas i {
    font-size: 48px;
    margin-bottom: 15px;
    color: rgba(59, 130, 246, 0.3);
}

.sin-citas p {
    font-size: 14px;
    font-weight: 500;
}

/* Modal Detalles Cita - COMPLETO CON PALETA DORADA */
.cita-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(15px) saturate(180%);
    z-index: 2500;
    padding: 20px;
    overflow-y: auto;
}

.cita-modal.active {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    animation: fadeIn 0.3s ease;
}

.cita-modal-content {
    background: linear-gradient(135deg, #ffffff, #fafafa);
    border-radius: 28px;
    max-width: 600px;
    width: 100%;
    margin-top: 40px;
    box-shadow: 0 30px 100px rgba(0, 0, 0, 0.6), 0 0 150px rgba(201, 169, 97, 0.3);
    overflow: hidden;
    border: 3px solid rgba(201, 169, 97, 0.4);
    animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.cita-modal-header {
    background: linear-gradient(135deg, var(--tertiary-dark), var(--primary-dark), var(--secondary-dark));
    color: white;
    padding: 32px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
    border-bottom: 4px solid var(--gold-accent);
}

.cita-modal-header h2 {
    margin: 0;
    font-size: 26px;
    font-weight: 900;
    background: linear-gradient(135deg, var(--gold-accent), var(--gold-light), #fff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    filter: drop-shadow(0 2px 8px rgba(201, 169, 97, 0.3));
}

.cita-modal-header h2 i {
    margin-right: 12px;
    color: var(--gold-light);
    filter: drop-shadow(0 2px 8px rgba(201, 169, 97, 0.5));
}

.cita-close {
    background: rgba(201, 169, 97, 0.2);
    border: 2px solid rgba(201, 169, 97, 0.4);
    color: var(--gold-light);
    width: 46px;
    height: 46px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 22px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(201, 169, 97, 0.3);
}

.cita-close:hover {
    background: rgba(239, 68, 68, 0.3);
    border-color: rgba(239, 68, 68, 0.5);
    color: #fca5a5;
    transform: rotate(90deg) scale(1.1);
    box-shadow: 0 6px 25px rgba(239, 68, 68, 0.4);
}

.cita-modal-body {
    padding: 40px;
    background: linear-gradient(135deg, #fafafa, #ffffff);
}

.cita-info-row {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 2px solid rgba(201, 169, 97, 0.15);
    transition: all 0.3s ease;
}

.cita-info-row:hover {
    padding-left: 10px;
    border-bottom-color: rgba(201, 169, 97, 0.3);
}

.cita-info-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.cita-info-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(201, 169, 97, 0.2), rgba(201, 169, 97, 0.1));
    border: 2px solid rgba(201, 169, 97, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--gold-accent);
    font-size: 22px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.2);
    transition: all 0.3s ease;
}

.cita-info-row:hover .cita-info-icon {
    transform: scale(1.1);
    background: linear-gradient(135deg, rgba(201, 169, 97, 0.3), rgba(201, 169, 97, 0.15));
    box-shadow: 0 6px 16px rgba(201, 169, 97, 0.3);
}

.cita-info-content {
    flex: 1;
}

.cita-info-content h4 {
    margin: 0 0 5px 0;
    font-size: 12px;
    font-weight: 800;
    color: var(--gold-dark);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.cita-info-content p {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--primary-dark);
    line-height: 1.4;
}

/* Badges de estado con paleta dorada */
.cita-estado-badge {
    display: inline-block;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    border: 2px solid;
    margin-top: 15px;
    letter-spacing: 0.5px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.cita-estado-badge.pendiente {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
    border-color: #f59e0b;
    box-shadow: 0 3px 10px rgba(245, 158, 11, 0.3);
}

.cita-estado-badge.confirmada {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1e40af;
    border-color: #3b82f6;
    box-shadow: 0 3px 10px rgba(59, 130, 246, 0.3);
}

.cita-estado-badge.completada {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
    border-color: #10b981;
    box-shadow: 0 3px 10px rgba(16, 185, 129, 0.3);
}

.cita-estado-badge i {
    margin-right: 6px;
}

/* Responsive */
@media (max-width: 768px) {
    .cita-modal-content {
        margin-top: 20px;
    }

    .cita-modal-header {
        padding: 25px 30px;
    }
    
    .cita-modal-header h2 {
        font-size: 22px;
    }

    .cita-modal-body {
        padding: 30px 25px;
    }

    .cita-info-icon {
        width: 45px;
        height: 45px;
        font-size: 20px;
    }

    .cita-info-content h4 {
        font-size: 11px;
    }

    .cita-info-content p {
        font-size: 15px;
    }
}
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="logo-text">
                    <h1>Catálogo Premium</h1>
                    <p>Bienvenido, <?php echo htmlspecialchars(obtener_nombre()); ?></p>
                </div>
            </div>
            
            <div class="header-actions">
                <div class="user-info">
                    <div class="name"><i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars(obtener_nombre_usuario()); ?></div>
                    <div class="role"><?php echo htmlspecialchars(obtener_rol_usuario()); ?></div>
                </div>

                <button class="appointment-btn" onclick="toggleAppointment()">
                    <i class="fas fa-calendar-check"></i>
                    <span>Agendar Cita</span>
                </button>
                
                <button class="cart-btn" onclick="toggleCart()">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Mi Carrito</span>
                    <span class="cart-badge" id="cart-count">0</span>
                </button>
                
                <button class="logout-btn" onclick="cerrarSesion()">
                    <i class="fas fa-sign-out-alt me-2"></i>Salir
                </button>
            </div>
        </div>
    </div>

    <!-- Contenedor Principal -->
    <div class="main-container">
        <!-- Filtros -->
        <div class="filters">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Buscar productos por nombre o categoría..." onkeyup="filtrarProductos()">
            </div>
        </div>
<!-- Sección de Mis Citas -->
<div class="my-citas-section" style="margin-bottom: 40px;">
    <div class="citas-header">
        <h3><i class="fas fa-calendar-check"></i> Mis Citas Agendadas</h3>
        <button class="btn-view-all" onclick="toggleMisCitas()">
            <i class="fas fa-chevron-down"></i> Ver todas
        </button>
    </div>
    <div class="citas-container" id="citasContainer" style="display: none;">
        <?php if (empty($mis_citas)): ?>
            <div class="sin-citas">
                <i class="fas fa-calendar-times"></i>
                <p>No tienes citas agendadas</p>
            </div>
        <?php else: ?>
            <?php foreach ($mis_citas as $cita): ?>
            <div class="cita-item" data-cita-id="<?php echo $cita['id']; ?>">
                <div class="cita-item-service">
                    <i class="fas fa-spa me-2"></i><?php echo htmlspecialchars($cita['servicio']); ?>
                </div>
                <div class="cita-item-detail">
                    <i class="fas fa-calendar"></i>
                    <span><?php echo date('d/m/Y', strtotime($cita['fecha_cita'])); ?></span>
                </div>
                <div class="cita-item-detail">
                    <i class="fas fa-clock"></i>
                    <span><?php echo $cita['hora_cita']; ?></span>
                </div>
                <?php if ($cita['descripcion']): ?>
                <div class="cita-item-detail">
                    <i class="fas fa-comment"></i>
                    <span><?php echo htmlspecialchars($cita['descripcion']); ?></span>
                </div>
                <?php endif; ?>
                <div class="cita-item-estado estado-<?php echo $cita['estado']; ?>">
                    <?php 
                    $iconos = [
                        'pendiente' => 'fa-clock',
                        'confirmada' => 'fa-check-circle',
                        'completada' => 'fa-check-double'
                    ];
                    $icono = $iconos[$cita['estado']] ?? 'fa-question-circle';
                    ?>
                    <i class="fas <?php echo $icono; ?>"></i>
                    <?php echo strtoupper($cita['estado']); ?>
                </div>
                <div class="cita-item-actions">
                    <?php if ($cita['estado'] === 'pendiente'): ?>
                    <button class="btn-editar-cita" onclick='editarCitaCliente(<?php echo htmlspecialchars(json_encode($cita)); ?>)'>
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <?php endif; ?>
                    
                    <button class="btn-detalles" onclick="verDetallesCita(<?php echo htmlspecialchars(json_encode($cita)); ?>)">
                        <i class="fas fa-eye"></i> Detalles
                    </button>
                    
                    <?php if ($cita['estado'] !== 'completada'): ?>
                    <button class="btn-cancelar-cita" onclick="cancelarCitaCliente(<?php echo $cita['id']; ?>)">
                        <i class="fas fa-times-circle"></i> Cancelar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
        <!-- Grid de Productos -->
        <div class="products-grid" id="productsGrid">
            <?php if (empty($productos)): ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <h3>No hay productos disponibles</h3>
                    <p>En este momento no hay productos con stock</p>
                </div>
            <?php else: ?>
                <?php foreach ($productos as $producto): ?>
                <div class="product-card" data-nombre="<?php echo strtolower($producto['nombre']); ?>" data-categoria="<?php echo isset($producto['categoria']) ? strtolower($producto['categoria']) : ''; ?>">
                    <?php
                    // Construir URL de imagen correctamente
                    $imagen_url = 'https://via.placeholder.com/260x200/1a1a2e/c9a961?text=Sin+Imagen';
                    if (!empty($producto['imagen'])) {
                        $img_path = $producto['imagen'];
                        
                        // Si ya tiene http/https, usar tal cual
                        if (preg_match('/^https?:\/\//', $img_path)) {
                            $imagen_url = htmlspecialchars($img_path);
                        } 
                        // Si ya tiene uploads/, usar tal cual
                        elseif (strpos($img_path, 'uploads/') === 0) {
                            $imagen_url = htmlspecialchars($img_path);
                        }
                        // Si solo es el nombre del archivo, agregar uploads/
                        else {
                            $imagen_url = 'uploads/' . htmlspecialchars($img_path);
                        }
                    }
                    ?>
                    <img src="<?php echo $imagen_url; ?>" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                         class="product-image"
                         onerror="this.src='https://via.placeholder.com/260x200/1a1a2e/c9a961?text=Sin+Imagen'">
                    
                    <div class="product-body">
                        <?php if (!empty($producto['categoria'])): ?>
                        <span class="product-category"><?php echo htmlspecialchars($producto['categoria']); ?></span>
                        <?php endif; ?>
                        
                        <h3 class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        
                        <?php if (!empty($producto['descripcion'])): ?>
                        <p class="product-description"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                        <?php endif; ?>
                        
                        <div class="product-footer">
                            <div>
                                <div class="product-price">S/ <?php echo number_format($producto['precio'], 2); ?></div>
                                <div class="product-stock">
                                    <i class="fas fa-box me-1"></i><?php echo $producto['stock']; ?> disponibles
                                </div>
                            </div>
                        </div>
                        
                        <button class="add-to-cart-btn" 
                                onclick='agregarAlCarrito(<?php 
                                    // Preparar imagen para JSON
                                    $imagen_json = 'https://via.placeholder.com/100/1a1a2e/c9a961?text=Producto';
                                    if (!empty($producto['imagen'])) {
                                        $img_path = $producto['imagen'];
                                        
                                        if (preg_match('/^https?:\/\//', $img_path)) {
                                            $imagen_json = $img_path;
                                        } elseif (strpos($img_path, 'uploads/') === 0) {
                                            $imagen_json = $img_path;
                                        } else {
                                            $imagen_json = 'uploads/' . $img_path;
                                        }
                                    }
                                    
                                    echo json_encode([
                                        "id" => (int)$producto["id_producto"],
                                        "nombre" => $producto["nombre"],
                                        "precio" => (float)$producto["precio"],
                                        "stock" => (int)$producto["stock"],
                                        "imagen" => $imagen_json
                                    ]); 
                                ?>)'>
                            <i class="fas fa-cart-plus me-2"></i>Agregar
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Agendar Cita -->
    <div class="appointment-modal" id="appointmentModal">
        <div class="appointment-content">
            <div class="appointment-header">
                <h2><i class="fas fa-calendar-plus me-3"></i>Agendar Nueva Cita</h2>
                <button class="close-cart" onclick="toggleAppointment()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="appointment-body">
                <form id="appointmentForm" onsubmit="submitAppointment(event)">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fecha_cita"><i class="fas fa-calendar me-2"></i>Fecha</label>
                            <input type="date" id="fecha_cita" name="fecha_cita" required 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="hora_cita"><i class="fas fa-clock me-2"></i>Hora</label>
                            <input type="time" id="hora_cita" name="hora_cita" required 
                                   min="08:00" max="20:00">
                        </div>
                    </div>
                    
                    <div class="form-group">
    <label for="servicio"><i class="fas fa-spa me-2"></i>Servicio</label>
    <select id="servicio" name="servicio" required>
        <option value="">Seleccione un servicio</option>
        <?php if (!empty($servicios)): ?>
            <?php foreach ($servicios as $servicio): ?>
                <option value="<?php echo htmlspecialchars($servicio['nombre']); ?>">
                    <?php echo htmlspecialchars($servicio['nombre']); ?>
                    <?php if (!empty($servicio['precio']) && $servicio['precio'] > 0): ?>
                        - S/. <?php echo number_format($servicio['precio'], 2); ?>
                    <?php endif; ?>
                    <?php if (!empty($servicio['duracion'])): ?>
                        (<?php echo $servicio['duracion']; ?> min)
                    <?php endif; ?>
                </option>
            <?php endforeach; ?>
        <?php else: ?>
            <option value="" disabled>No hay servicios disponibles</option>
        <?php endif; ?>
    </select>
    <?php if (empty($servicios)): ?>
        <small style="display: block; margin-top: 8px; font-size: 12px; color: #ef4444; font-weight: 600;">
            <i class="fas fa-exclamation-triangle me-1"></i>
            No hay servicios registrados. Contacte al administrador.
        </small>
    <?php endif; ?>
</div>
                    
                    <div class="form-group">
                        <label for="descripcion"><i class="fas fa-comment-dots me-2"></i>Descripción (Opcional)</label>
                        <textarea id="descripcion" name="descripcion" 
                                  placeholder="Describa detalles adicionales de su cita..."></textarea>
                    </div>
                    
                    <button type="submit" class="submit-appointment-btn">
                        <i class="fas fa-check-circle me-2"></i>Confirmar Cita
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Carrito -->
    <div class="cart-modal" id="cartModal">
        <div class="cart-content">
            <div class="cart-header">
                <h2><i class="fas fa-shopping-cart me-3"></i>Mi Carrito de Compras</h2>
                <button class="close-cart" onclick="toggleCart()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="cart-body" id="cartBody">
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Tu carrito está vacío</h3>
                    <p>Agrega productos para comenzar tu compra</p>
                </div>
            </div>
            
            <div class="cart-footer" id="cartFooter" style="display: none;">
                <div class="cart-total">
                    <span>Total a Pagar:</span>
                    <span id="cartTotal">S/ 0.00</span>
                </div>
                <button class="checkout-btn" onclick="realizarPedido()">
                    <i class="fas fa-check-circle me-2"></i>Realizar Pedido
                </button>
            </div>
        </div>
    </div>
<!-- Modal Detalles de Cita -->
<div class="cita-modal" id="citaModal">
    <div class="cita-modal-content" id="citaModalContent">
        <!-- Se llena dinámicamente -->
    </div>
</div>
   <script>
let carrito = [];

// Toggle modal de citas
// Busca y reemplaza esta función:
function toggleAppointment() {
    const modal = document.getElementById('appointmentModal');
    const estaAbriendo = !modal.classList.contains('active');
    
    modal.classList.toggle('active');
    
    // Solo limpiar si está cerrando el modal
    if (!estaAbriendo) {
        limpiarFormularioCita();
    }
}

// Cerrar modal al hacer clic fuera
document.getElementById('appointmentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        toggleAppointment();
    }
});

// Enviar cita
// Busca esta función en tu catalogo_cliente.php y reemplázala completamente:
// Reemplazar toda la función submitAppointment:
async function submitAppointment(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);

// ✅ Obtener hora y asegurar formato HH:MM
let hora_cita = formData.get('hora_cita');
// Si viene con segundos (HH:MM:SS), quitarlos
if (hora_cita && hora_cita.length > 5) {
    hora_cita = hora_cita.substring(0, 5);
}

const data = {
    fecha_cita: formData.get('fecha_cita'),
    hora_cita: hora_cita,
    servicio: formData.get('servicio'),
    descripcion: formData.get('descripcion') || ''
};
    
    // ✅ VERIFICAR SI ES EDICIÓN
    const citaId = event.target.dataset.editandoCitaId;
    const esEdicion = citaId ? true : false;
    
    if (esEdicion) {
        data.cita_id = citaId;
        data.accion = 'editar';
    }
    
    // Validación
    if (!data.fecha_cita || !data.hora_cita || !data.servicio) {
        alert('❌ Complete todos los campos requeridos');
        return;
    }
    
    // Deshabilitar botón
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const textoOriginal = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
    
    try {
        const response = await fetch('procesar_cita.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        if (!response.ok) {
            throw new Error('Error del servidor (HTTP ' + response.status + ')');
        }
        
        const text = await response.text();
        
        let result;
        try {
            result = JSON.parse(text);
        } catch (e) {
            console.error('Respuesta no JSON:', text);
            throw new Error('El servidor devolvió una respuesta inválida.');
        }
        
        if (result.success) {
            if (esEdicion) {
                // ✅ ACTUALIZAR CITA EXISTENTE
                actualizarCitaEnLista(citaId, data, result);
                
                mostrarMensaje('✓ Cita actualizada correctamente', 'success');
                alert('✓ ¡Cita actualizada exitosamente!\n\n' + 
                      '📆 Nueva fecha: ' + result.fecha + '\n' +
                      '🕐 Nueva hora: ' + result.hora + '\n' +
                      '💆 Servicio: ' + result.servicio);
            } else {
                // ✅ AGREGAR NUEVA CITA
                const nuevaCita = {
                    id: result.cita_id,
                    servicio: result.servicio,
                    fecha_cita: data.fecha_cita,
                    hora_cita: data.hora_cita,
                    descripcion: data.descripcion,
                    estado: 'pendiente'
                };
                
                agregarCitaALista(nuevaCita);
                
                let mensaje = '✓ ¡Cita agendada exitosamente!\n\n';
                mensaje += '📆 Fecha: ' + result.fecha + '\n';
                mensaje += '🕐 Hora: ' + result.hora + '\n';
                mensaje += '💆 Servicio: ' + result.servicio + '\n';
                mensaje += '⏱️ Duración: ' + result.duracion + ' minutos\n';
                
                if (result.notificacion_creada) {
                    mensaje += '\n📋 El administrador ha sido notificado';
                }
                
                mensaje += '\n\n✨ Tu cita aparece ahora en la lista.';
                
                mostrarMensaje('✓ Cita agendada correctamente', 'success');
                alert(mensaje);
            }
            
            toggleAppointment();
            limpiarFormularioCita();
            
            // Expandir sección de citas
            const citasContainer = document.getElementById('citasContainer');
            if (citasContainer.style.display === 'none') {
                citasContainer.style.display = 'grid';
            }
            
            // Scroll suave
            setTimeout(() => {
                document.querySelector('.my-citas-section').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }, 300);
            
        } else {
            alert('❌ Error: ' + (result.message || 'Error desconocido'));
        }
    } catch (error) {
        console.error('Error completo:', error);
        alert('❌ Error al procesar la cita:\n\n' + error.message);
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = textoOriginal;
    }
}
// Función para editar cita
// Busca la función editarCitaCliente y reemplázala completa:
function editarCitaCliente(cita) {
    // Verificar que la cita esté pendiente
    if (cita.estado !== 'pendiente') {
        alert('⚠️ Solo puedes editar citas en estado PENDIENTE.\n\nEsta cita ya ha sido ' + cita.estado + '.');
        return;
    }
    
    // Verificar que la fecha no haya pasado
    const fechaHoraCita = new Date(cita.fecha_cita + 'T' + cita.hora_cita);
    const ahora = new Date();
    
    if (fechaHoraCita < ahora) {
        alert('⚠️ No puedes editar una cita que ya pasó.');
        return;
    }
    
    // PRIMERO abrir el modal
    const modal = document.getElementById('appointmentModal');
    modal.classList.add('active');
    
    // LUEGO llenar el formulario (con un pequeño delay para asegurar que el modal esté visible)
    setTimeout(() => {
        document.getElementById('fecha_cita').value = cita.fecha_cita;
        // ✅ Asegurar que la hora esté en formato HH:MM
let horaFormateada = cita.hora_cita;
if (horaFormateada && horaFormateada.length > 5) {
    horaFormateada = horaFormateada.substring(0, 5);
}
document.getElementById('hora_cita').value = horaFormateada;
        document.getElementById('servicio').value = cita.servicio;
        document.getElementById('descripcion').value = cita.descripcion || '';
        
        // Guardar el ID de la cita que se está editando
        document.getElementById('appointmentForm').dataset.editandoCitaId = cita.id;
        
        // Cambiar el título del modal
        document.querySelector('.appointment-header h2').innerHTML = 
            '<i class="fas fa-edit me-3"></i>Editar Mi Cita';
        
        // Cambiar el texto del botón
        document.querySelector('.submit-appointment-btn').innerHTML = 
            '<i class="fas fa-save me-2"></i>Guardar Cambios';
    }, 100);
}

// Función para actualizar cita en la lista
function actualizarCitaEnLista(citaId, datosNuevos, resultado) {
    const citaElement = document.querySelector(`[data-cita-id="${citaId}"]`);
    
    if (!citaElement) {
        location.reload();
        return;
    }
    
    const fecha = new Date(datosNuevos.fecha_cita);
    const fechaFormato = fecha.toLocaleDateString('es-ES', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
    
    // Actualizar servicio
    citaElement.querySelector('.cita-item-service').innerHTML = 
        `<i class="fas fa-spa me-2"></i>${escapeHtml(datosNuevos.servicio)}`;
    
    // Actualizar fecha
    citaElement.querySelectorAll('.cita-item-detail')[0].innerHTML = 
        `<i class="fas fa-calendar"></i><span>${fechaFormato}</span>`;
    
    // Actualizar hora
    citaElement.querySelectorAll('.cita-item-detail')[1].innerHTML = 
        `<i class="fas fa-clock"></i><span>${datosNuevos.hora_cita}</span>`;
    
    // Actualizar descripción
    const descripcionElements = citaElement.querySelectorAll('.cita-item-detail');
    if (descripcionElements.length > 2) {
        if (datosNuevos.descripcion) {
            descripcionElements[2].innerHTML = 
                `<i class="fas fa-comment"></i><span>${escapeHtml(datosNuevos.descripcion)}</span>`;
        } else {
            descripcionElements[2].remove();
        }
    } else if (datosNuevos.descripcion) {
        const estadoElement = citaElement.querySelector('.cita-item-estado');
        estadoElement.insertAdjacentHTML('beforebegin', 
            `<div class="cita-item-detail"><i class="fas fa-comment"></i><span>${escapeHtml(datosNuevos.descripcion)}</span></div>`);
    }
    
    // Animación
    citaElement.style.animation = 'pulseUpdate 0.6s ease';
}

// Función para cancelar cita
async function cancelarCitaCliente(citaId) {
    if (!confirm('⚠️ ¿Estás seguro de que deseas CANCELAR esta cita?\n\nEsta acción no se puede deshacer.')) {
        return;
    }
    
    try {
        const response = await fetch('procesar_cita.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ 
                accion: 'cancelar',
                cita_id: citaId 
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            mostrarMensaje('✓ Cita cancelada', 'warning');
            
            // Remover con animación
            const citaElement = document.querySelector(`[data-cita-id="${citaId}"]`);
            if (citaElement) {
                citaElement.style.animation = 'fadeOut 0.5s ease';
                setTimeout(() => {
                    citaElement.remove();
                    
                    // Verificar si no quedan citas
                    const citasContainer = document.getElementById('citasContainer');
                    if (citasContainer.children.length === 0) {
                        citasContainer.innerHTML = `
                            <div class="sin-citas">
                                <i class="fas fa-calendar-times"></i>
                                <p>No tienes citas agendadas</p>
                            </div>
                        `;
                    }
                }, 500);
            }
            
            alert('✓ Cita cancelada exitosamente');
        } else {
            alert('❌ Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al cancelar la cita');
    }
}

// Función para limpiar formulario
// Si no existe esta función, agrégala:
function limpiarFormularioCita() {
    const form = document.getElementById('appointmentForm');
    form.reset();
    delete form.dataset.editandoCitaId;
    
    // Restaurar título original
    document.querySelector('.appointment-header h2').innerHTML = 
        '<i class="fas fa-calendar-plus me-3"></i>Agendar Nueva Cita';
    
    // Restaurar texto del botón
    document.querySelector('.submit-appointment-btn').innerHTML = 
        '<i class="fas fa-check-circle me-2"></i>Confirmar Cita';
}

// Función auxiliar para escapar HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
// AGREGAR esta función nueva al script
// BUSCA Y REEMPLAZA TODA la función agregarCitaALista:
function agregarCitaALista(cita) {
    const citasContainer = document.getElementById('citasContainer');
    
    // Verificar si ya existe el mensaje "sin citas"
    const sinCitas = citasContainer.querySelector('.sin-citas');
    if (sinCitas) {
        sinCitas.remove();
    }
    
    const fecha = new Date(cita.fecha_cita);
    const fechaFormato = fecha.toLocaleDateString('es-ES', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
    
    const estadoIconos = {
        'pendiente': 'fa-clock',
        'confirmada': 'fa-check-circle',
        'completada': 'fa-check-double'
    };
    
    const icono = estadoIconos[cita.estado] || 'fa-clock';
    
    // ✅ CREAR EL OBJETO COMPLETO DE LA CITA PARA LOS ONCLICK
    const citaJSON = JSON.stringify(cita).replace(/"/g, '&quot;');
    
    // Crear elemento de la nueva cita con TODOS los botones
    const nuevaCitaHTML = `
        <div class="cita-item cita-nueva" data-cita-id="${cita.id}" style="animation: slideInNew 0.5s ease;">
            <div class="cita-item-service">
                <i class="fas fa-spa me-2"></i>${escapeHtml(cita.servicio)}
            </div>
            <div class="cita-item-detail">
                <i class="fas fa-calendar"></i>
                <span>${fechaFormato}</span>
            </div>
            <div class="cita-item-detail">
                <i class="fas fa-clock"></i>
                <span>${cita.hora_cita}</span>
            </div>
            ${cita.descripcion ? `
            <div class="cita-item-detail">
                <i class="fas fa-comment"></i>
                <span>${escapeHtml(cita.descripcion)}</span>
            </div>
            ` : ''}
            <div class="cita-item-estado estado-${cita.estado}">
                <i class="fas ${icono}"></i>
                ${cita.estado.toUpperCase()}
            </div>
            <div class="cita-item-actions">
                ${cita.estado === 'pendiente' ? `
                <button class="btn-editar-cita" onclick='editarCitaCliente(${citaJSON})'>
                    <i class="fas fa-edit"></i> Editar
                </button>
                ` : ''}
                
                <button class="btn-detalles" onclick='verDetallesCita(${citaJSON})'>
                    <i class="fas fa-eye"></i> Detalles
                </button>
                
                ${cita.estado !== 'completada' ? `
                <button class="btn-cancelar-cita" onclick="cancelarCitaCliente(${cita.id})">
                    <i class="fas fa-times-circle"></i> Cancelar
                </button>
                ` : ''}
            </div>
        </div>
    `;
    
    // Insertar al inicio del contenedor
    citasContainer.insertAdjacentHTML('afterbegin', nuevaCitaHTML);
    
    // Remover la clase de animación después de que termine
    setTimeout(() => {
        const nuevaCitaElement = citasContainer.querySelector('.cita-nueva');
        if (nuevaCitaElement) {
            nuevaCitaElement.classList.remove('cita-nueva');
        }
    }, 500);
}

// Función auxiliar para escapar HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Cargar carrito del localStorage
function cargarCarrito() {
    const carritoGuardado = localStorage.getItem('carrito_estetic');
    if (carritoGuardado) {
        try {
            carrito = JSON.parse(carritoGuardado);
            actualizarCarrito();
        } catch (e) {
            console.error('Error cargando carrito:', e);
            carrito = [];
        }
    }
}

// Guardar carrito
function guardarCarrito() {
    localStorage.setItem('carrito_estetic', JSON.stringify(carrito));
}

// Agregar al carrito
function agregarAlCarrito(producto) {
    const existente = carrito.find(item => item.id === producto.id);
    
    if (existente) {
        if (existente.cantidad < producto.stock) {
            existente.cantidad++;
        } else {
            alert('⚠️ No hay más stock disponible');
            return;
        }
    } else {
        carrito.push({...producto, cantidad: 1});
    }
    
    guardarCarrito();
    actualizarCarrito();
    mostrarMensaje('✓ Producto agregado al carrito');
}

// Actualizar cantidad
function actualizarCantidad(id, cantidad) {
    const item = carrito.find(item => item.id === id);
    if (item) {
        if (cantidad > 0 && cantidad <= item.stock) {
            item.cantidad = cantidad;
            guardarCarrito();
            actualizarCarrito();
        } else if (cantidad <= 0) {
            eliminarDelCarrito(id);
        } else {
            alert('⚠️ Cantidad excede el stock disponible');
        }
    }
}

// Eliminar del carrito
function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    guardarCarrito();
    actualizarCarrito();
    mostrarMensaje('🗑️ Producto eliminado', 'warning');
}

// Actualizar vista del carrito
function actualizarCarrito() {
    const cartCount = document.getElementById('cart-count');
    const cartBody = document.getElementById('cartBody');
    const cartFooter = document.getElementById('cartFooter');
    const cartTotal = document.getElementById('cartTotal');
    
    const totalItems = carrito.reduce((sum, item) => sum + item.cantidad, 0);
    cartCount.textContent = totalItems;
    
    if (carrito.length === 0) {
        cartBody.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Tu carrito está vacío</h3>
                <p>Agrega productos para comenzar</p>
            </div>
        `;
        cartFooter.style.display = 'none';
    } else {
        let total = 0;
        cartBody.innerHTML = carrito.map(item => {
            const subtotal = item.precio * item.cantidad;
            total += subtotal;
            
            return `
                <div class="cart-item">
                    <img src="${item.imagen || 'https://via.placeholder.com/100/1a1a2e/c9a961?text=Producto'}" 
                         alt="${item.nombre}" 
                         class="cart-item-image"
                         onerror="this.src='https://via.placeholder.com/100/1a1a2e/c9a961?text=Producto'">
                    <div class="cart-item-info">
                        <div class="cart-item-name">${item.nombre}</div>
                        <div class="cart-item-price">S/ ${item.precio.toFixed(2)} × ${item.cantidad}</div>
                        <div class="cart-item-controls">
                            <button class="qty-btn" onclick="actualizarCantidad(${item.id}, ${item.cantidad - 1})">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" class="qty-input" value="${item.cantidad}" 
                                   onchange="actualizarCantidad(${item.id}, parseInt(this.value) || 0)"
                                   min="1" max="${item.stock}">
                            <button class="qty-btn" onclick="actualizarCantidad(${item.id}, ${item.cantidad + 1})">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button class="remove-btn" onclick="eliminarDelCarrito(${item.id})">
                                <i class="fas fa-trash-alt me-1"></i>Eliminar
                            </button>
                        </div>
                    </div>
                    <div style="font-weight: 900; font-size: 22px; background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        S/ ${subtotal.toFixed(2)}
                    </div>
                </div>
            `;
        }).join('');
        
        cartTotal.textContent = `S/ ${total.toFixed(2)}`;
        cartFooter.style.display = 'block';
    }
}

// Toggle carrito
function toggleCart() {
    document.getElementById('cartModal').classList.toggle('active');
}

// Cerrar carrito al hacer clic fuera
document.getElementById('cartModal').addEventListener('click', function(e) {
    if (e.target === this) {
        toggleCart();
    }
});

// Filtrar productos
function filtrarProductos() {
    const searchValue = document.getElementById('searchInput').value.toLowerCase();
    const products = document.querySelectorAll('.product-card');
    
    products.forEach(product => {
        const nombre = product.dataset.nombre || '';
        const categoria = product.dataset.categoria || '';
        
        if (nombre.includes(searchValue) || categoria.includes(searchValue)) {
            product.style.display = 'block';
        } else {
            product.style.display = 'none';
        }
    });
}

// Realizar pedido
// Realizar pedido con registro automático de ventas
async function realizarPedido() {
    if (carrito.length === 0) {
        alert('❌ El carrito está vacío');
        return;
    }
    
    const total = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);
    
    let mensaje = '📋 Resumen del Pedido:\n\n';
    mensaje += '📦 Productos: ' + carrito.length + '\n';
    mensaje += '💰 Total: S/ ' + total.toFixed(2) + '\n\n';
    carrito.forEach(item => {
        mensaje += `• ${item.nombre} (x${item.cantidad})\n`;
    });
    mensaje += '\n¿Confirmar pedido?';
    
    if (!confirm(mensaje)) {
        return;
    }
    
    // Deshabilitar botón mientras procesa
    const checkoutBtn = document.querySelector('.checkout-btn');
    const btnOriginalText = checkoutBtn.innerHTML;
    checkoutBtn.disabled = true;
    checkoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando pedido...';
    
    try {
        const response = await fetch('procesar_pedido.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                productos: carrito
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Mensaje de éxito detallado
            let mensajeExito = '✅ ¡PEDIDO REALIZADO CON ÉXITO!\n\n';
            mensajeExito += '📝 Número de Pedido: #' + data.pedido_id + '\n';
            mensajeExito += '💵 Total: S/ ' + data.total.toFixed(2) + '\n';
            mensajeExito += '🛒 Productos: ' + carrito.length + '\n';
            mensajeExito += '📊 Ventas registradas: ' + data.ventas_registradas + '\n\n';
            mensajeExito += '✨ Tu pedido ha sido enviado al administrador.\n';
            mensajeExito += '📧 Recibirás confirmación pronto.\n\n';
            mensajeExito += '¡Gracias por tu compra! 🎉';
            
            alert(mensajeExito);
            
            // Limpiar carrito
            carrito = [];
            guardarCarrito();
            actualizarCarrito();
            toggleCart();
            
            // Recargar página después de 1 segundo
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            alert('❌ Error al procesar pedido:\n\n' + data.message);
            checkoutBtn.disabled = false;
            checkoutBtn.innerHTML = btnOriginalText;
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al procesar el pedido:\n\n' + error.message);
        checkoutBtn.disabled = false;
        checkoutBtn.innerHTML = btnOriginalText;
    }
}

// Cerrar sesión
function cerrarSesion() {
    if (confirm('¿Cerrar sesión?')) {
        window.location.href = 'logoutt.php';
    }
}

// Mostrar mensaje
function mostrarMensaje(texto, tipo = 'success') {
    const mensaje = document.createElement('div');
    mensaje.className = 'toast-notification';
    
    if (tipo === 'warning') {
        mensaje.style.background = 'linear-gradient(135deg, #f59e0b, #d97706)';
    }
    
    mensaje.innerHTML = `<i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>${texto}`;
    document.body.appendChild(mensaje);
    
    setTimeout(() => mensaje.remove(), 2000);
}

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    cargarCarrito();
    
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('fecha_cita').setAttribute('min', today);
});

// Prevenir cierre con carrito lleno
window.addEventListener('beforeunload', function (e) {
    if (carrito.length > 0) {
        e.preventDefault();
        e.returnValue = '';
    }
});
// Mostrar/ocultar mis citas
// Reemplazar la función toggleMisCitas existente:
function toggleMisCitas() {
    const container = document.getElementById('citasContainer');
    const button = document.querySelector('.btn-view-all i');
    
    if (container.style.display === 'none') {
        container.style.display = 'grid';
        button.className = 'fas fa-chevron-up';
    } else {
        container.style.display = 'none';
        button.className = 'fas fa-chevron-down';
    }
}

// Ver detalles de la cita
function verDetallesCita(cita) {
    const estadoIconos = {
        'pendiente': 'fa-hourglass-half',
        'confirmada': 'fa-check-circle',
        'completada': 'fa-check-double'
    };
    
    const fecha = new Date(cita.fecha_cita);
    const fechaFormato = fecha.toLocaleDateString('es-ES', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    const icono = estadoIconos[cita.estado] || 'fa-question-circle';
    
    const html = `
        <div class="cita-modal-header">
            <h2><i class="fas fa-calendar-check me-3"></i>Detalles de la Cita</h2>
            <button class="cita-close" onclick="cerrarDetallesCita()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="cita-modal-body">
            <div class="cita-info-row">
                <div class="cita-info-icon">
                    <i class="fas fa-spa"></i>
                </div>
                <div class="cita-info-content">
                    <h4>Servicio</h4>
                    <p>${cita.servicio}</p>
                </div>
            </div>

            <div class="cita-info-row">
                <div class="cita-info-icon">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="cita-info-content">
                    <h4>Fecha</h4>
                    <p>${fechaFormato}</p>
                </div>
            </div>

            <div class="cita-info-row">
                <div class="cita-info-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="cita-info-content">
                    <h4>Hora</h4>
                    <p>${cita.hora_cita}</p>
                </div>
            </div>

            ${cita.descripcion ? `
            <div class="cita-info-row">
                <div class="cita-info-icon">
                    <i class="fas fa-comment"></i>
                </div>
                <div class="cita-info-content">
                    <h4>Notas</h4>
                    <p>${cita.descripcion}</p>
                </div>
            </div>
            ` : ''}

            <div class="cita-info-row">
                <div class="cita-info-icon">
                    <i class="fas ${icono}"></i>
                </div>
                <div class="cita-info-content">
                    <h4>Estado</h4>
                    <div class="cita-estado-badge ${cita.estado}">
                        ${cita.estado.toUpperCase()}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('citaModalContent').innerHTML = html;
    document.getElementById('citaModal').classList.add('active');
}

// Cerrar detalles de cita
function cerrarDetallesCita() {
    document.getElementById('citaModal').classList.remove('active');
}

// Cerrar modal al hacer clic fuera
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('citaModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarDetallesCita();
        }
    });
});
</script>
</body>
</html>