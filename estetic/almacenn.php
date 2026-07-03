<?php
require_once 'configg.php';
$db = getDB();

// Manejar peticiones AJAX para obtener un producto
if (isset($_GET['id']) && !isset($_GET['tienda'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($producto) {
        echo json_encode($producto);
    } else {
        echo json_encode(['error' => 'Producto no encontrado']);
    }
    exit;
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'agregar') {
        $nombre = limpiar_entrada($_POST['nombre']);
        $descripcion = limpiar_entrada($_POST['descripcion']);
        $precio = floatval($_POST['precio']);
        $stock = intval($_POST['stock']);
        $tienda = limpiar_entrada($_POST['tienda']);
        
        $imagen = '';
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
            $imagen = subir_imagen($_FILES['imagen']);
        }
        
        $stmt = $db->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, imagen, tienda) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nombre, $descripcion, $precio, $stock, $imagen, $tienda]);
        
        echo json_encode(['success' => true, 'message' => 'Producto agregado exitosamente']);
        exit;
    }
    
    if ($action === 'editar') {
        $id = intval($_POST['id']);
        $nombre = limpiar_entrada($_POST['nombre']);
        $descripcion = limpiar_entrada($_POST['descripcion']);
        $precio = floatval($_POST['precio']);
        $stock = intval($_POST['stock']);
        $tienda = limpiar_entrada($_POST['tienda']);
        
        $sql = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, tienda = ?";
        $params = [$nombre, $descripcion, $precio, $stock, $tienda];
        
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
            $imagen = subir_imagen($_FILES['imagen']);
            $sql .= ", imagen = ?";
            $params[] = $imagen;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['success' => true, 'message' => 'Producto actualizado']);
        exit;
    }
    
    if ($action === 'eliminar') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Producto eliminado']);
        exit;
    }
}

// Obtener productos
$filtro_tienda = $_GET['tienda'] ?? '';
$sql = "SELECT * FROM productos";
if ($filtro_tienda) {
    $sql .= " WHERE tienda = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$filtro_tienda]);
} else {
    $stmt = $db->query($sql);
}
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .almacen-header {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: white;
        padding: 40px;
        border-radius: 20px;
        margin-bottom: 30px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .almacen-header h2 {
        font-weight: 700;
        font-size: 32px;
        margin: 0;
    }

    .btn-elegant {
        background: linear-gradient(135deg, #c9a961, #d4af6a);
        border: none;
        border-radius: 12px;
        padding: 12px 28px;
        font-weight: 600;
        color: #1a1a2e;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(201,169,97,0.3);
    }

    .btn-elegant:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(201,169,97,0.4);
        color: #1a1a2e;
    }

    .filter-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }

    .form-select-elegant {
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px 20px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .form-select-elegant:focus {
        border-color: #c9a961;
        box-shadow: 0 0 0 0.2rem rgba(201,169,97,0.15);
    }

    .product-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 40px rgba(201,169,97,0.2);
    }

    .product-image {
        height: 220px;
        overflow: hidden;
        position: relative;
        background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }

    .product-card:hover .product-image img {
        transform: scale(1.1);
    }

    .product-image-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        background: linear-gradient(135deg, #e5e7eb, #d1d5db);
    }

    .product-image-placeholder i {
        font-size: 60px;
        color: #9ca3af;
    }

    .product-body {
        padding: 25px;
    }

    .product-title {
        font-size: 18px;
        font-weight: 700;
        color: #1a1a2e;
        margin-bottom: 10px;
        min-height: 50px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-description {
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 15px;
        min-height: 40px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-info {
        margin-bottom: 15px;
    }

    .product-price {
        font-size: 24px;
        font-weight: 700;
        color: #c9a961;
        margin-bottom: 10px;
    }

    .product-stock {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .stock-badge {
        padding: 6px 16px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
    }

    .stock-badge.low {
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #92400e;
    }

    .stock-badge.good {
        background: linear-gradient(135deg, #d1fae5, #a7f3d0);
        color: #065f46;
    }

    .product-tienda {
        font-size: 12px;
        color: #9ca3af;
        font-weight: 500;
        margin-top: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .product-footer {
        padding: 20px 25px;
        background: #f9fafb;
        border-top: 1px solid #f3f4f6;
        display: flex;
        gap: 10px;
    }

    .btn-action {
        flex: 1;
        border: none;
        border-radius: 10px;
        padding: 10px;
        font-weight: 600;
        font-size: 13px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
    }

    .btn-edit {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: white;
    }

    .btn-edit:hover {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(251,191,36,0.3);
    }

    .btn-delete {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
    }

    .btn-delete:hover {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239,68,68,0.3);
    }

    .modal-elegant .modal-content {
        border: none;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    }

    .modal-elegant .modal-header {
        background: linear-gradient(135deg, #1a1a2e, #16213e);
        color: white;
        border: none;
        border-radius: 20px 20px 0 0;
        padding: 25px 30px;
    }

    .modal-elegant .modal-title {
        font-weight: 700;
        font-size: 20px;
    }

    .modal-elegant .modal-body {
        padding: 30px;
    }

    .modal-elegant .modal-footer {
        border: none;
        padding: 20px 30px;
        background: #f9fafb;
    }

    .form-label-elegant {
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-control-elegant {
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 12px 16px;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .form-control-elegant:focus {
        border-color: #c9a961;
        box-shadow: 0 0 0 0.2rem rgba(201,169,97,0.15);
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-product {
        animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }
</style>

<div class="container-fluid">
    <!-- Header Elegante -->
    <div class="almacen-header">
        <div>
            <h2><i class="fas fa-warehouse me-3"></i>Gestión de Almacén</h2>
            <p style="margin: 0; opacity: 0.8; font-size: 15px;">Administra tu inventario de productos</p>
        </div>
        <button class="btn-elegant" data-bs-toggle="modal" data-bs-target="#modalProducto">
            <i class="fas fa-plus me-2"></i>Nuevo Producto
        </button>
    </div>

    <!-- Filtros -->
    <div class="filter-card">
        <div class="row align-items-center">
            <div class="col-md-3">
                <label class="form-label-elegant">
                    <i class="fas fa-filter me-2"></i>Filtrar por Tienda
                </label>
            </div>
            <div class="col-md-4">
                <select class="form-select form-select-elegant" id="filtroTienda">
                    <option value="">Todas las tiendas</option>
                    <option value="Tienda 1">Tienda 1</option>
                    <option value="Tienda 2">Tienda 2</option>
                    <option value="General">General</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Lista de productos -->
    <div class="row" id="listaProductos">
        <?php foreach ($productos as $index => $producto): ?>
        <div class="col-md-6 col-lg-4 col-xl-3 mb-4 animate-product" style="animation-delay: <?php echo $index * 0.05; ?>s">
            <div class="product-card">
                <div class="product-image">
                    <?php if ($producto['imagen']): ?>
                        <img src="uploads/<?php echo $producto['imagen']; ?>" alt="<?php echo $producto['nombre']; ?>">
                    <?php else: ?>
                        <div class="product-image-placeholder">
                            <i class="fas fa-image"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="product-body">
                    <h5 class="product-title"><?php echo $producto['nombre']; ?></h5>
                    <p class="product-description"><?php echo $producto['descripcion']; ?></p>
                    
                    <div class="product-info">
                        <div class="product-price">
                            <i class="fas fa-tag me-2" style="font-size: 20px;"></i>
                            <?php echo formatear_moneda($producto['precio']); ?>
                        </div>
                        
                        <div class="product-stock">
                            <strong style="color: #6b7280; font-size: 14px;">Stock:</strong>
                            <span class="stock-badge <?php echo $producto['stock'] < 10 ? 'low' : 'good'; ?>">
                                <i class="fas fa-box me-1"></i>
                                <?php echo $producto['stock']; ?> unidades
                            </span>
                        </div>
                        
                        <div class="product-tienda">
                            <i class="fas fa-store"></i>
                            <?php echo $producto['tienda']; ?>
                        </div>
                    </div>
                </div>
                
                <div class="product-footer">
                    <button class="btn-action btn-edit" data-id="<?php echo $producto['id']; ?>">
                        <i class="fas fa-edit"></i>Editar
                    </button>
                    <button class="btn-action btn-delete" data-id="<?php echo $producto['id']; ?>">
                        <i class="fas fa-trash"></i>Eliminar
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Producto -->
<div class="modal fade modal-elegant" id="modalProducto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-box me-2"></i>Agregar Producto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formProducto" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="agregar">
                    <input type="hidden" name="id" id="productoId">
                    
                    <div class="mb-3">
                        <label class="form-label-elegant">Nombre del Producto *</label>
                        <input type="text" class="form-control form-control-elegant" name="nombre" id="productoNombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label-elegant">Descripción</label>
                        <textarea class="form-control form-control-elegant" name="descripcion" id="productoDescripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label-elegant">Precio *</label>
                            <div class="input-group">
                                <span class="input-group-text">S/</span>
                                <input type="number" step="0.01" class="form-control form-control-elegant" name="precio" id="productoPrecio" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label-elegant">Stock *</label>
                            <input type="number" class="form-control form-control-elegant" name="stock" id="productoStock" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label-elegant">Tienda</label>
                        <select class="form-select form-select-elegant" name="tienda" id="productoTienda">
                            <option value="General">General</option>
                            <option value="Tienda 1">Tienda 1</option>
                            <option value="Tienda 2">Tienda 2</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label-elegant">Imagen del Producto</label>
                        <input type="file" class="form-control form-control-elegant" name="imagen" id="productoImagen" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-elegant">
                        <i class="fas fa-check me-2"></i>Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// EJECUTAR INMEDIATAMENTE - Sin esperar DOMContentLoaded
(function() {
    'use strict';
    
    console.log('🔧 Inicializando módulo de almacén...');
    
    // Esperar un momento para que el DOM esté listo
    setTimeout(function() {
        inicializarAlmacen();
    }, 100);
    
    function inicializarAlmacen() {
        console.log('✅ Almacén inicializado');
        
        // Form submit
        const formProducto = document.getElementById('formProducto');
        if (formProducto) {
            formProducto.removeEventListener('submit', handleFormSubmit); // Remover listener previo
            formProducto.addEventListener('submit', handleFormSubmit);
            console.log('✅ Form listener agregado');
        }
        
        // Event delegation para botones de editar
        document.removeEventListener('click', handleEditClick); // Remover listener previo
        document.addEventListener('click', handleEditClick);
        
        // Event delegation para botones de eliminar
        document.removeEventListener('click', handleDeleteClick); // Remover listener previo
        document.addEventListener('click', handleDeleteClick);
        
        console.log('✅ Botones configurados');
        
        // Filtro de tienda
        const filtroTienda = document.getElementById('filtroTienda');
        if (filtroTienda) {
            filtroTienda.removeEventListener('change', filtrarTienda); // Remover listener previo
            filtroTienda.addEventListener('change', filtrarTienda);
            console.log('✅ Filtro configurado');
        }
        
        // Modal reset
        const modalProducto = document.getElementById('modalProducto');
        if (modalProducto) {
            modalProducto.removeEventListener('hidden.bs.modal', resetearFormulario); // Remover listener previo
            modalProducto.addEventListener('hidden.bs.modal', resetearFormulario);
            console.log('✅ Modal configurado');
        }
    }
    
    function handleEditClick(e) {
        const btnEdit = e.target.closest('.btn-edit');
        if (btnEdit) {
            e.preventDefault();
            e.stopPropagation();
            const id = btnEdit.getAttribute('data-id');
            console.log('🔧 Editando producto:', id);
            editarProducto(id);
        }
    }
    
    function handleDeleteClick(e) {
        const btnDelete = e.target.closest('.btn-delete');
        if (btnDelete) {
            e.preventDefault();
            e.stopPropagation();
            const id = btnDelete.getAttribute('data-id');
            console.log('🗑️ Eliminando producto:', id);
            eliminarProducto(id);
        }
    }
    
    function handleFormSubmit(e) {
        e.preventDefault();
        console.log('📤 Enviando formulario...');
        
        const formData = new FormData(e.target);
        
        fetch('almacenn.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            }
        })
        .catch(error => {
            alert('Error al procesar la solicitud');
            console.error(error);
        });
    }
    
    function editarProducto(id) {
        console.log('📥 Cargando producto:', id);
        
        fetch('almacenn.php?id=' + id)
            .then(response => {
                if (!response.ok) throw new Error('Producto no encontrado');
                return response.json();
            })
            .then(producto => {
                if (producto.error) {
                    alert(producto.error);
                    return;
                }
                
                console.log('✅ Producto cargado:', producto);
                
                document.querySelector('[name="action"]').value = 'editar';
                document.getElementById('productoId').value = producto.id;
                document.getElementById('productoNombre').value = producto.nombre;
                document.getElementById('productoDescripcion').value = producto.descripcion;
                document.getElementById('productoPrecio').value = producto.precio;
                document.getElementById('productoStock').value = producto.stock;
                document.getElementById('productoTienda').value = producto.tienda;
                
                document.querySelector('.modal-title').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Producto';
                
                // Verificar que Bootstrap esté disponible
                if (typeof bootstrap !== 'undefined') {
                    const modalEl = document.getElementById('modalProducto');
                    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modal.show();
                    console.log('✅ Modal abierto');
                } else {
                    console.error('❌ Bootstrap no está disponible');
                }
            })
            .catch(error => {
                alert('Error al cargar el producto: ' + error.message);
                console.error(error);
            });
    }
    
    function eliminarProducto(id) {
        if (confirm('¿Estás seguro de eliminar este producto?')) {
            console.log('🗑️ Confirmado eliminar:', id);
            
            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id', id);
            
            fetch('almacenn.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                }
            })
            .catch(error => {
                alert('Error al eliminar el producto');
                console.error(error);
            });
        }
    }
    
    function filtrarTienda() {
        const tienda = document.getElementById('filtroTienda').value;
        console.log('🔍 Filtrando por:', tienda);
        window.location.href = 'almacenn.php?tienda=' + tienda;
    }
    
    function resetearFormulario() {
        const form = document.getElementById('formProducto');
        if (form) {
            form.reset();
            document.querySelector('[name="action"]').value = 'agregar';
            document.querySelector('.modal-title').innerHTML = '<i class="fas fa-box me-2"></i>Agregar Producto';
            console.log('🔄 Formulario reseteado');
        }
    }
    
})();
</script>