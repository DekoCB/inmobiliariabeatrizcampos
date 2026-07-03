<?php
require_once 'configg.php';
$db = getDB();

// Manejar peticiones AJAX para obtener un servicio
if (isset($_GET['id']) && !isset($_GET['action'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT * FROM servicios WHERE id = ?");
    $stmt->execute([$id]);
    $servicio = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($servicio) {
        echo json_encode($servicio);
    } else {
        echo json_encode(['error' => 'Servicio no encontrado']);
    }
    exit;
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'agregar') {
        try {
            $nombre = limpiar_entrada($_POST['nombre']);
            $descripcion = limpiar_entrada($_POST['descripcion'] ?? '');
            $precio = floatval($_POST['precio']);
            $duracion = limpiar_entrada($_POST['duracion'] ?? '30 min');
            $categoria = limpiar_entrada($_POST['categoria'] ?? 'General');
            $tienda = limpiar_entrada($_POST['tienda'] ?? 'General');
            
            $stmt = $db->prepare("INSERT INTO servicios (nombre, descripcion, precio, duracion, categoria, tienda) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $descripcion, $precio, $duracion, $categoria, $tienda]);
            
            echo json_encode(['success' => true, 'message' => 'Servicio agregado exitosamente']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'editar') {
        try {
            $id = intval($_POST['id']);
            $nombre = limpiar_entrada($_POST['nombre']);
            $descripcion = limpiar_entrada($_POST['descripcion'] ?? '');
            $precio = floatval($_POST['precio']);
            $duracion = limpiar_entrada($_POST['duracion'] ?? '30 min');
            $categoria = limpiar_entrada($_POST['categoria'] ?? 'General');
            $tienda = limpiar_entrada($_POST['tienda'] ?? 'General');
            
            $stmt = $db->prepare("UPDATE servicios SET nombre = ?, descripcion = ?, precio = ?, duracion = ?, categoria = ?, tienda = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $precio, $duracion, $categoria, $tienda, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Servicio actualizado']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'eliminar') {
        try {
            $id = intval($_POST['id']);
            $stmt = $db->prepare("DELETE FROM servicios WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Servicio eliminado']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
}

// Verificar si las columnas existen antes de consultarlas
try {
    // Obtener servicios con estadísticas
    $stmt = $db->query("SELECT s.*, 
                        COUNT(v.id) as total_ventas,
                        COALESCE(SUM(v.precio_total), 0) as ingresos_totales
                        FROM servicios s
                        LEFT JOIN ventas v ON s.id = v.servicio_id
                        GROUP BY s.id
                        ORDER BY s.nombre");
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Si hay error, intentar sin las columnas nuevas
    $stmt = $db->query("SELECT s.*, 
                        COUNT(v.id) as total_ventas,
                        COALESCE(SUM(v.precio_total), 0) as ingresos_totales
                        FROM servicios s
                        LEFT JOIN ventas v ON s.id = v.servicio_id
                        GROUP BY s.id
                        ORDER BY s.nombre");
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Agregar valores por defecto si no existen
foreach ($servicios as &$servicio) {
    if (!isset($servicio['duracion']) || empty($servicio['duracion'])) {
        $servicio['duracion'] = '30 min';
    }
    if (!isset($servicio['categoria']) || empty($servicio['categoria'])) {
        $servicio['categoria'] = 'General';
    }
}

// Agrupar servicios por categoría
$servicios_por_categoria = [];
foreach ($servicios as $servicio) {
    $categoria = $servicio['categoria'] ?: 'General';
    if (!isset($servicios_por_categoria[$categoria])) {
        $servicios_por_categoria[$categoria] = [];
    }
    $servicios_por_categoria[$categoria][] = $servicio;
}

// Estadísticas generales
$total_servicios = count($servicios);
$ingresos_totales = array_sum(array_column($servicios, 'ingresos_totales'));
$servicios_mas_vendidos = array_filter($servicios, fn($s) => $s['total_ventas'] > 0);
?>

<style>
    .service-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        border-left: 4px solid #c9a961;
        position: relative;
        overflow: hidden;
        height: 100%;
    }

    .service-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, rgba(201,169,97,0.1), transparent);
        border-radius: 0 0 0 100%;
    }

    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(201,169,97,0.2);
    }

    .service-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #c9a961, #d4af6a);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        color: white;
        margin-bottom: 15px;
    }

    .service-title {
        font-size: 18px;
        font-weight: 700;
        color: #1a1a2e;
        margin-bottom: 8px;
    }

    .service-description {
        color: #6b7280;
        font-size: 14px;
        margin-bottom: 15px;
        line-height: 1.5;
        min-height: 60px;
    }

    .service-price {
        font-size: 24px;
        font-weight: 700;
        color: #10b981;
        margin-bottom: 10px;
    }

    .service-stats {
        display: flex;
        gap: 15px;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #f3f4f6;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 13px;
        color: #6b7280;
    }

    .stat-item i {
        color: #c9a961;
    }

    .category-header {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: white;
        padding: 20px 25px;
        border-radius: 12px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .category-icon {
        width: 50px;
        height: 50px;
        background: rgba(255,255,255,0.15);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .btn-service {
        border-radius: 8px;
        padding: 8px 15px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .stats-overview {
        background: linear-gradient(135deg, #c9a961 0%, #d4af6a 100%);
        border-radius: 15px;
        padding: 25px;
        color: white;
        margin-bottom: 30px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .stat-box {
        text-align: center;
    }

    .stat-box-value {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .stat-box-label {
        font-size: 14px;
        opacity: 0.9;
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-spa"></i> Gestión de Servicios del Spa</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalServicio">
                <i class="fas fa-plus-circle"></i> Nuevo Servicio
            </button>
        </div>
    </div>

    <!-- Estadísticas Generales -->
    <div class="stats-overview">
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-box-value"><?php echo $total_servicios; ?></div>
                <div class="stat-box-label"><i class="fas fa-concierge-bell me-2"></i>Servicios Activos</div>
            </div>
            <div class="stat-box">
                <div class="stat-box-value"><?php echo count($servicios_mas_vendidos); ?></div>
                <div class="stat-box-label"><i class="fas fa-fire me-2"></i>Servicios Vendidos</div>
            </div>
            <div class="stat-box">
                <div class="stat-box-value"><?php echo formatear_moneda($ingresos_totales); ?></div>
                <div class="stat-box-label"><i class="fas fa-hand-holding-usd me-2"></i>Ingresos Totales</div>
            </div>
            <div class="stat-box">
                <div class="stat-box-value"><?php echo count($servicios_por_categoria); ?></div>
                <div class="stat-box-label"><i class="fas fa-layer-group me-2"></i>Categorías</div>
            </div>
        </div>
    </div>

    <!-- Servicios por Categoría -->
    <?php if (!empty($servicios_por_categoria)): ?>
        <?php foreach ($servicios_por_categoria as $categoria => $servicios_cat): ?>
        <div class="mb-5">
            <div class="category-header">
                <div class="category-icon">
                    <?php
                    $iconos = [
                        'Uñas' => 'fas fa-hand-sparkles',
                        'Masajes' => 'fas fa-hands',
                        'Faciales' => 'fas fa-face-smile',
                        'Corporales' => 'fas fa-person',
                        'Depilación' => 'fas fa-wind',
                        'Peinados' => 'fas fa-cut'
                    ];
                    $icono = $iconos[$categoria] ?? 'fas fa-spa';
                    ?>
                    <i class="<?php echo $icono; ?>"></i>
                </div>
                <div>
                    <h4 class="mb-0"><?php echo htmlspecialchars($categoria); ?></h4>
                    <small><?php echo count($servicios_cat); ?> servicios disponibles</small>
                </div>
            </div>

            <div class="row">
                <?php foreach ($servicios_cat as $servicio): ?>
                <div class="col-md-4 col-lg-3 mb-4">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="<?php echo $icono; ?>"></i>
                        </div>
                        <div class="service-title"><?php echo htmlspecialchars($servicio['nombre']); ?></div>
                        <div class="service-description">
                            <?php 
                            $desc = $servicio['descripcion'] ?? '';
                            echo htmlspecialchars(substr($desc, 0, 80)); 
                            echo strlen($desc) > 80 ? '...' : ''; 
                            ?>
                        </div>
                        <div class="service-price"><?php echo formatear_moneda($servicio['precio']); ?></div>
                        
                        <div class="service-stats">
                            <div class="stat-item">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($servicio['duracion']); ?></span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-shopping-cart"></i>
                                <span><?php echo $servicio['total_ventas']; ?> ventas</span>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-sm btn-warning btn-service flex-fill" 
                                    onclick="editarServicio(<?php echo $servicio['id']; ?>)">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <button class="btn btn-sm btn-danger btn-service" 
                                    onclick="eliminarServicio(<?php echo $servicio['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle fa-2x mb-3"></i>
        <h5>No hay servicios registrados</h5>
        <p>Comienza agregando servicios para tu spa usando el botón "Nuevo Servicio"</p>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Servicio -->
<div class="modal fade" id="modalServicio" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-spa me-2"></i>Agregar Servicio</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formServicio">
                <div class="modal-body">
                    <input type="hidden" name="action" value="agregar">
                    <input type="hidden" name="id" id="servicioId">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Nombre del Servicio *</label>
                                <input type="text" class="form-control" name="nombre" id="servicioNombre" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Precio *</label>
                                <input type="number" class="form-control" name="precio" id="servicioPrecio" 
                                       step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" id="servicioDescripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Categoría *</label>
                                <select class="form-select" name="categoria" id="servicioCategoria" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Uñas">💅 Uñas</option>
                                    <option value="Masajes">🤲 Masajes</option>
                                    <option value="Faciales">😊 Faciales</option>
                                    <option value="Corporales">🧘 Corporales</option>
                                    <option value="Depilación">🌬️ Depilación</option>
                                    <option value="Peinados">✂️ Peinados</option>
                                    <option value="__crear_nueva__" style="border-top: 2px solid #c9a961; font-weight: 600; color: #c9a961;">
                                        ➕ Crear nueva categoría...
                                    </option>
                                </select>
                                
                                <!-- Campo para nueva categoría -->
                                <div id="nuevaCategoriaContainer" class="mt-3" style="display: none;">
                                    <label class="form-label text-primary">
                                        <i class="fas fa-tag"></i> Nueva Categoría
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">🎯</span>
                                        <input type="text" class="form-control" id="nuevaCategoriaInput" 
                                               placeholder="Ej: Tratamientos Especiales" maxlength="50">
                                    </div>
                                    <small class="text-muted">Escribe el nombre de la nueva categoría</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Duración</label>
                                <select class="form-select" name="duracion" id="servicioDuracion">
                                    <option value="15 min">15 minutos</option>
                                    <option value="30 min" selected>30 minutos</option>
                                    <option value="45 min">45 minutos</option>
                                    <option value="1 hora">1 hora</option>
                                    <option value="1.5 horas">1.5 horas</option>
                                    <option value="2 horas">2 horas</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Tienda</label>
                                <select class="form-select" name="tienda" id="servicioTienda">
                                    <option value="General">General</option>
                                    <option value="Tienda 1">Tienda 1</option>
                                    <option value="Tienda 2">Tienda 2</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Servicio
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
console.log('=== INICIO SCRIPT SERVICIOS ===');

// Usar DOMContentLoaded para asegurar que el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Cargado');
    inicializarServicios();
});

// También ejecutar inmediatamente por si ya está cargado
if (document.readyState === 'loading') {
    console.log('DOM aún cargando, esperando...');
} else {
    console.log('DOM ya listo, ejecutando inmediatamente');
    inicializarServicios();
}

function inicializarServicios() {
    console.log('=== Inicializando Servicios ===');
    
    // Verificar que existan los elementos
    const selectCategoria = document.getElementById('servicioCategoria');
    const nuevaCategoriaContainer = document.getElementById('nuevaCategoriaContainer');
    const nuevaCategoriaInput = document.getElementById('nuevaCategoriaInput');
    
    console.log('selectCategoria:', selectCategoria);
    console.log('nuevaCategoriaContainer:', nuevaCategoriaContainer);
    console.log('nuevaCategoriaInput:', nuevaCategoriaInput);
    
    if (!selectCategoria) {
        console.error('❌ NO SE ENCONTRÓ el select de categoría');
        return;
    }
    
    if (!nuevaCategoriaContainer) {
        console.error('❌ NO SE ENCONTRÓ el contenedor de nueva categoría');
        return;
    }
    
    // Manejar cambio de categoría
    selectCategoria.addEventListener('change', function() {
        console.log('📋 Categoría seleccionada:', this.value);
        
        if (this.value === '__crear_nueva__') {
            console.log('✅ Mostrando campo de nueva categoría');
            nuevaCategoriaContainer.style.display = 'block';
            nuevaCategoriaInput.required = true;
            
            setTimeout(function() {
                nuevaCategoriaInput.focus();
            }, 100);
        } else {
            console.log('❌ Ocultando campo de nueva categoría');
            nuevaCategoriaContainer.style.display = 'none';
            nuevaCategoriaInput.required = false;
            nuevaCategoriaInput.value = '';
        }
    });
    
    console.log('✅ Listener agregado correctamente');
    
    // Función para agregar nueva categoría al select
    window.agregarCategoriaAlSelect = function(nombreCategoria, icono = '🎯') {
        console.log('Agregando categoría:', nombreCategoria);
        const select = document.getElementById('servicioCategoria');
        const opciones = Array.from(select.options);
        const existe = opciones.some(opt => opt.value === nombreCategoria);
        
        if (!existe) {
            const opcionCrear = select.querySelector('option[value="__crear_nueva__"]');
            const nuevaOpcion = document.createElement('option');
            nuevaOpcion.value = nombreCategoria;
            nuevaOpcion.textContent = icono + ' ' + nombreCategoria;
            
            if (opcionCrear) {
                select.insertBefore(nuevaOpcion, opcionCrear);
            } else {
                select.appendChild(nuevaOpcion);
            }
            
            select.value = nombreCategoria;
        }
        
        return nombreCategoria;
    };

    // Enviar formulario
    const formServicio = document.getElementById('formServicio');
    if (formServicio) {
        formServicio.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('📤 Enviando formulario');
            
            const selectCat = document.getElementById('servicioCategoria');
            const inputNuevaCat = document.getElementById('nuevaCategoriaInput');
            
            if (selectCat.value === '__crear_nueva__') {
                const nuevaCategoria = inputNuevaCat.value.trim();
                
                if (!nuevaCategoria) {
                    alert('⚠️ Por favor ingresa el nombre de la nueva categoría');
                    inputNuevaCat.focus();
                    return;
                }
                
                console.log('✅ Creando nueva categoría:', nuevaCategoria);
                window.agregarCategoriaAlSelect(nuevaCategoria);
                nuevaCategoriaContainer.style.display = 'none';
                inputNuevaCat.required = false;
            }
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            
            fetch('servicioss.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                } else {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                alert('Error al procesar solicitud');
                console.error(error);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
    }

    // Función editar servicio
    window.editarServicio = function(id) {
        console.log('✏️ Editando servicio:', id);
        fetch('servicioss.php?id=' + id)
            .then(response => response.json())
            .then(servicio => {
                if (servicio.error) {
                    alert(servicio.error);
                    return;
                }
                
                document.querySelector('[name="action"]').value = 'editar';
                document.getElementById('servicioId').value = servicio.id;
                document.getElementById('servicioNombre').value = servicio.nombre;
                document.getElementById('servicioDescripcion').value = servicio.descripcion || '';
                document.getElementById('servicioPrecio').value = servicio.precio;
                document.getElementById('servicioDuracion').value = servicio.duracion || '30 min';
                
                const selectCat = document.getElementById('servicioCategoria');
                const categoriaActual = servicio.categoria || '';
                const opciones = Array.from(selectCat.options);
                const existeCategoria = opciones.some(opt => opt.value === categoriaActual);
                
                if (categoriaActual && !existeCategoria) {
                    window.agregarCategoriaAlSelect(categoriaActual);
                }
                
                selectCat.value = categoriaActual;
                document.getElementById('servicioTienda').value = servicio.tienda || 'General';
                
                document.querySelector('.modal-title').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Servicio';
                new bootstrap.Modal(document.getElementById('modalServicio')).show();
            })
            .catch(error => {
                alert('Error al cargar el servicio');
                console.error(error);
            });
    };

    // Función eliminar servicio
    window.eliminarServicio = function(id) {
        if (confirm('¿Estás seguro de eliminar este servicio? Esta acción no se puede deshacer.')) {
            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id', id);
            
            fetch('servicioss.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    location.reload();
                }
            })
            .catch(error => {
                alert('Error al eliminar servicio');
                console.error(error);
            });
        }
    };

    // Resetear formulario al cerrar modal
    const modalServicio = document.getElementById('modalServicio');
    if (modalServicio) {
        modalServicio.addEventListener('hidden.bs.modal', function () {
            console.log('🔄 Reseteando formulario');
            document.getElementById('formServicio').reset();
            document.querySelector('[name="action"]').value = 'agregar';
            document.getElementById('servicioId').value = '';
            document.querySelector('.modal-title').innerHTML = '<i class="fas fa-spa me-2"></i>Agregar Servicio';
            nuevaCategoriaContainer.style.display = 'none';
            nuevaCategoriaInput.value = '';
            nuevaCategoriaInput.required = false;
        });
    }
    
    console.log('=== ✅ SERVICIOS INICIALIZADO CORRECTAMENTE ===');
}
</script>