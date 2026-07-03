<?php
$color = $cita["color"] ?? "#3b82f6";
$estado_class = "estado-" . $cita["estado"];
?>
<div class="cita-card" style="border-left-color: <?php echo $color; ?>">
    <div class="d-flex justify-content-between">
        <div>
            <div class="cita-titulo"><?php echo htmlspecialchars($cita["titulo"]); ?></div>
            <div class="cita-info">
                <i class="fas fa-calendar"></i> <?php echo date("d/m/Y", strtotime($cita["fecha"])); ?>
                <i class="fas fa-clock ms-2"></i> <?php echo date("h:i A", strtotime($cita["hora"])); ?>
            </div>
            <?php if ($cita["cliente_nombre"]): ?>
                <div class="cita-info">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($cita["cliente_nombre"]); ?>
                </div>
            <?php endif; ?>
        </div>
        <div>
            <span class="estado-badge <?php echo $estado_class; ?>">
                <?php echo ucfirst($cita["estado"]); ?>
            </span>
        </div>
    </div>
    <div class="cita-acciones">
        <?php if ($cita["estado"] === "pendiente"): ?>
            <button class="btn btn-sm btn-info" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'confirmada')">Confirmar</button>
        <?php endif; ?>
        <button class="btn btn-sm btn-success" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'completada')">Completar</button>
        <button class="btn btn-sm btn-primary" onclick="editarCita(<?php echo $cita['id']; ?>)">Editar</button>
        <button class="btn btn-sm btn-danger" onclick="eliminarCita(<?php echo $cita['id']; ?>)">Eliminar</button>
    </div>
</div>