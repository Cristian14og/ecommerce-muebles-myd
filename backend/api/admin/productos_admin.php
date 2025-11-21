<?php
// Gestión de Productos - Administrador
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ProductoController.php';
require_once __DIR__ . '/../../modelos/Producto.php';

verificarSesion();
verificarRol(1);

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo']; // Variable disponible globalmente después de incluir db_conexion.php

// Instanciar el controlador con la conexión PDO
 $productoController = new ProductoController($pdo);

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $accion = $_POST['accion'] ?? '';
    
    try {
        switch ($accion) {
            case 'crear':
                $datos = $_POST;
                // Manejar imagen si se sube
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    require_once __DIR__ . '/../../config/config.php';
                    require_once __DIR__ . '/../../includes/funciones.php';
                    
                    $subida = subirArchivo($_FILES['imagen'], PRODUCTOS_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    if (isset($subida['error'])) {
                        echo json_encode(['estado' => 'error', 'mensaje' => $subida['error']]);
                        exit;
                    }
                    $datos['imagen_principal'] = $subida['nombre'];
                }
                
                // Llamar directamente al modelo
                $productoModel = new Producto($pdo);
                $resultado = $productoModel->crear($datos);
                if (isset($resultado['error'])) {
                    echo json_encode(['estado' => 'error', 'mensaje' => $resultado['error']]);
                } else {
                    echo json_encode(['estado' => 'success', 'mensaje' => $resultado['success']]);
                }
                exit;
                
            case 'actualizar':
                $id_producto = $_POST['id_producto'] ?? null;
                if (!$id_producto) {
                    echo json_encode(['estado' => 'error', 'mensaje' => 'ID de producto requerido']);
                    exit;
                }
                
                $datos = $_POST;
                // Manejar imagen si se sube
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    require_once __DIR__ . '/../../config/config.php';
                    require_once __DIR__ . '/../../includes/funciones.php';
                    
                    $subida = subirArchivo($_FILES['imagen'], PRODUCTOS_UPLOAD_PATH, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    if (isset($subida['error'])) {
                        echo json_encode(['estado' => 'error', 'mensaje' => $subida['error']]);
                        exit;
                    }
                    $datos['imagen_principal'] = $subida['nombre'];
                }
                
                // Llamar directamente al modelo
                $productoModel = new Producto($pdo);
                $resultado = $productoModel->actualizar($id_producto, $datos);
                if (isset($resultado['error'])) {
                    echo json_encode(['estado' => 'error', 'mensaje' => $resultado['error']]);
                } else {
                    echo json_encode(['estado' => 'success', 'mensaje' => $resultado['success']]);
                }
                exit;
                
            case 'eliminar':
                $id_producto = $_POST['id_producto'] ?? null;
                if (!$id_producto) {
                    echo json_encode(['estado' => 'error', 'mensaje' => 'ID de producto requerido']);
                    exit;
                }
                
                // Llamar directamente al modelo
                $productoModel = new Producto($pdo);
                $resultado = $productoModel->eliminar($id_producto);
                if (isset($resultado['error'])) {
                    echo json_encode(['estado' => 'error', 'mensaje' => $resultado['error']]);
                } else {
                    echo json_encode(['estado' => 'success', 'mensaje' => $resultado['success']]);
                }
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['estado' => 'error', 'mensaje' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Obtener lista de productos directamente desde la base de datos
try {
    $sql = "SELECT p.*, c.nombre_categoria 
            FROM productos p 
            LEFT JOIN categorias c ON p.id_categoria = c.id_categoria 
            ORDER BY p.nombre_producto";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener categorías
    $sql = "SELECT * FROM categorias WHERE estado = 'activo' ORDER BY nombre_categoria";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
    $productos = [];
    $categorias = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - M&D Hijos del Rey</title>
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
                    <h1 class="h2">Gestión de Productos</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProducto">
                        <i class="fas fa-plus me-2"></i>Nuevo Producto
                    </button>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lista de Productos</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="productosTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Imagen</th>
                                        <th>Nombre</th>
                                        <th>Precio</th>
                                        <th>Stock</th>
                                        <th>Categoría</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($productos) > 0): ?>
                                        <?php foreach ($productos as $producto): ?>
                                            <tr>
                                                <td><?php echo $producto['id_producto']; ?></td>
                                                <td>
                                                    <?php if ($producto['imagen_principal']): ?>
                                                        <img src="../../uploads/productos/<?php echo htmlspecialchars($producto['imagen_principal']); ?>" 
                                                             alt="<?php echo htmlspecialchars($producto['nombre_producto']); ?>" 
                                                             style="width: 50px; height: 50px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <img src="https://via.placeholder.com/50x50" alt="Sin imagen">
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($producto['nombre_producto']); ?></td>
                                                <td>$<?php echo number_format($producto['precio'], 0, ',', '.'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $producto['stock'] < 10 ? 'danger' : 'success'; ?>">
                                                        <?php echo $producto['stock']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($producto['nombre_categoria'] ?? 'Sin categoría'); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $producto['estado'] == 'activo' ? 'success' : 'danger'; ?>">
                                                        <?php echo ucfirst($producto['estado']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-primary" onclick="editarProducto(<?php echo $producto['id_producto']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="eliminarProducto(<?php echo $producto['id_producto']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="alert alert-info">No hay productos registrados</div>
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

    <!-- Modal Producto -->
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formProducto" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" class="form-control" name="nombre_producto" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">SKU</label>
                                    <input type="text" class="form-control" name="sku" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="descripcion" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Precio</label>
                                    <input type="number" class="form-control" name="precio" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Stock</label>
                                    <input type="number" class="form-control" name="stock" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Categoría</label>
                                    <select class="form-control" name="id_categoria" required>
                                        <option value="">Seleccionar</option>
                                        <?php
                                        // Obtener categorías (ya obtenidas arriba)
                                        foreach ($categorias as $categoria) {
                                            echo "<option value='{$categoria['id_categoria']}'>" . htmlspecialchars($categoria['nombre_categoria']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen</label>
                            <input type="file" class="form-control" name="imagen" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="destacado" value="1">
                                <label class="form-check-label">Producto destacado</label>
                            </div>
                        </div>
                        <input type="hidden" name="accion" value="crear">
                        <input type="hidden" name="id_producto" id="id_producto">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        $('#formProducto').on('submit', function(e) {
            e.preventDefault();
            
            var formData = new FormData(this);
            var accion = formData.get('accion');
            var idProducto = $('#id_producto').val();
            
            // Si es actualizar, agregar el ID
            if (accion === 'actualizar' && idProducto) {
                formData.append('id_producto', idProducto);
            }
            
            $.ajax({
                url: '',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.estado === 'success') {
                        alert('Producto guardado correctamente');
                        location.reload();
                    } else {
                        alert('Error: ' + (response.mensaje || 'Error desconocido'));
                    }
                },
                error: function(xhr) {
                    var errorMsg = 'Error al procesar la solicitud';
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.mensaje) {
                            errorMsg = response.mensaje;
                        }
                    } catch(e) {}
                    alert(errorMsg);
                }
            });
        });

        function editarProducto(id) {
            // Cargar datos del producto y mostrar en el modal
            $.get('../../api/productos/detalle.php?id=' + id, function(response) {
                if (response.estado === 'success') {
                    var producto = response.datos;
                    $('input[name="nombre_producto"]').val(producto.nombre_producto);
                    $('input[name="sku"]').val(producto.sku);
                    $('textarea[name="descripcion"]').val(producto.descripcion);
                    $('input[name="precio"]').val(producto.precio);
                    $('input[name="stock"]').val(producto.stock);
                    $('select[name="id_categoria"]').val(producto.id_categoria);
                    $('input[name="destacado"]').prop('checked', producto.destacado == 'si' || producto.destacado == 1);
                    $('input[name="accion"]').val('actualizar');
                    $('#id_producto').val(producto.id_producto);
                    
                    $('.modal-title').text('Editar Producto');
                    $('#modalProducto').modal('show');
                }
            });
        }

        function eliminarProducto(id) {
            if (confirm('¿Está seguro de eliminar este producto?')) {
                $.post('', {
                    accion: 'eliminar',
                    id_producto: id
                }, function(response) {
                    if (response.estado === 'success') {
                        alert('Producto eliminado correctamente');
                        location.reload();
                    } else {
                        alert('Error: ' + response.mensaje);
                    }
                });
            }
        }

        // Resetear formulario al cerrar modal
        $('#modalProducto').on('hidden.bs.modal', function() {
            $('#formProducto')[0].reset();
            $('input[name="accion"]').val('crear');
            $('#id_producto').val('');
            $('.modal-title').text('Nuevo Producto');
        });
    </script>
</body>
</html>
?>