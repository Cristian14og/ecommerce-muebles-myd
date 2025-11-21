<?php
// Gestión de Pedidos - Administrador
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/AdminController.php';

verificarSesion();
verificarRol(1);

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo']; // O simplemente $pdo; si la variable está disponible globalmente
 $adminController = new AdminController($pdo);

// Instanciar el controlador con la conexión PDO
 $adminController = new AdminController($pdo);

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $datos = $_POST;
    
    switch ($accion) {
        case 'actualizar_estado':
            $resultado = $adminController->gestionarPedidos('actualizar_estado', $datos);
            echo json_encode($resultado);
            exit;
        case 'detalle':
            $resultado = $adminController->gestionarPedidos('detalle', $datos);
            echo json_encode($resultado);
            exit;
    }
}

// Obtener lista de pedidos
 $pedidos = $adminController->gestionarPedidos('listar');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pedidos - M&D Hijos del Rey</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <?php include __DIR__ . '/../../includes/navbar.php'; ?>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Pedidos</h1>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lista de Pedidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="pedidosTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Número</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($pedidos['success']): ?>
                                        <?php foreach ($pedidos['data'] as $pedido): ?>
                                            <tr>
                                                <td><?php echo $pedido['id']; ?></td>
                                                <td><?php echo $pedido['numero_pedido']; ?></td>
                                                <td><?php echo $pedido['cliente']; ?></td>
                                                <td>$<?php echo number_format($pedido['total'], 2); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $pedido['estado'] == 'entregado' ? 'success' : 
                                                             ($pedido['estado'] == 'pendiente' ? 'warning' : 'info'); 
                                                    ?>">
                                                        <?php echo ucfirst($pedido['estado']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($pedido['fecha_pedido'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-info" onclick="verDetalle(<?php echo $pedido['id']; ?>)">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-primary" onclick="cambiarEstado(<?php echo $pedido['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">
                                                <div class="alert alert-danger"><?php echo $pedidos['message']; ?></div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal Detalle Pedido -->
    <div class="modal fade" id="modalDetalle" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalle del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="contenidoDetalle">
                    <!-- Se cargará dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cambiar Estado -->
    <div class="modal fade" id="modalEstado" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar Estado del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEstado">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nuevo Estado</label>
                            <select class="form-control" name="estado" required>
                                <option value="pendiente">Pendiente</option>
                                <option value="confirmado">Confirmado</option>
                                <option value="preparando">Preparando</option>
                                <option value="enviado">Enviado</option>
                                <option value="entregado">Entregado</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>
                        <input type="hidden" name="accion" value="actualizar_estado">
                        <input type="hidden" name="id" id="pedido_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function verDetalle(id) {
            $.post('', {
                accion: 'detalle',
                id: id
            }, function(response) {
                if (response.estado === 'success') {
                    var pedido = response.datos;
                    var html = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Información del Pedido</h6>
                                <p><strong>Número:</strong> ${pedido.numero_pedido}</p>
                                <p><strong>Fecha:</strong> ${new Date(pedido.fecha_pedido).toLocaleDateString()}</p>
                                <p><strong>Estado:</strong> <span class="badge bg-info">${pedido.estado}</span></p>
                                <p><strong>Total:</strong> $${parseFloat(pedido.total).toFixed(2)}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Información del Cliente</h6>
                                <p><strong>Nombre:</strong> ${pedido.cliente}</p>
                                <p><strong>Email:</strong> ${pedido.cliente_email}</p>
                            </div>
                        </div>
                        <hr>
                        <h6>Productos del Pedido</h6>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio Unitario</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;
                    
                    pedido.detalles.forEach(function(detalle) {
                        html += `
                            <tr>
                                <td>${detalle.producto_nombre}</td>
                                <td>${detalle.cantidad}</td>
                                <td>$${parseFloat(detalle.precio_unitario).toFixed(2)}</td>
                                <td>$${parseFloat(detalle.subtotal).toFixed(2)}</td>
                            </tr>
                        `;
                    });
                    
                    html += `
                                </tbody>
                            </table>
                        </div>
                    `;
                    
                    $('#contenidoDetalle').html(html);
                    $('#modalDetalle').modal('show');
                } else {
                    alert('Error: ' + response.mensaje);
                }
            });
        }

        function cambiarEstado(id) {
            $('#pedido_id').val(id);
            $('#modalEstado').modal('show');
        }

        $('#formEstado').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: '',
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    if (response.estado === 'success') {
                        alert('Estado actualizado correctamente');
                        location.reload();
                    } else {
                        alert('Error: ' + response.mensaje);
                    }
                },
                error: function() {
                    alert('Error al procesar la solicitud');
                }
            });
        });
    </script>
</body>
</html>
?>