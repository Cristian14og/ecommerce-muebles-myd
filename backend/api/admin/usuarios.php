<?php
// Gestión de Usuarios
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/AdminController.php';
require_once __DIR__ . '/../../controladores/UsuarioController.php';

verificarSesion();
verificarRol(1);

// Obtener la conexión a la base de datos
  $pdo = $GLOBALS['pdo']; // O simplemente $pdo; si la variable está disponible globalmente
 $adminController = new AdminController($pdo);
 $usuarioController = new UsuarioController($pdo);
 
// Instanciar los controladores con la conexión PDO
 $adminController = new AdminController($pdo);
 $usuarioController = new UsuarioController($pdo);

 $usuarios = $adminController->gestionarUsuarios('listar');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $datos = $_POST;
    
    switch ($accion) {
        case 'actualizar_estado':
            $resultado = $adminController->gestionarUsuarios('actualizar_estado', $datos);
            echo json_encode($resultado);
            exit;
        case 'eliminar':
            $resultado = $adminController->gestionarUsuarios('eliminar', $datos);
            echo json_encode($resultado);
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - M&D Hijos del Rey</title>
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
                    <h1 class="h2">Gestión de Usuarios</h1>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lista de Usuarios</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="usuariosTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($usuarios['success']): ?>
                                        <?php foreach ($usuarios['data'] as $usuario): ?>
                                            <tr>
                                                <td><?php echo $usuario['id']; ?></td>
                                                <td><?php echo $usuario['nombre']; ?></td>
                                                <td><?php echo $usuario['email']; ?></td>
                                                <td><?php echo $usuario['telefono'] ?? 'N/A'; ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $usuario['rol_nombre']; ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $usuario['estado'] == 'activo' ? 'success' : 'danger'; ?>">
                                                        <?php echo ucfirst($usuario['estado']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-<?php echo $usuario['estado'] == 'activo' ? 'warning' : 'success'; ?>" 
                                                                onclick="cambiarEstado(<?php echo $usuario['id']; ?>, '<?php echo $usuario['estado'] == 'activo' ? 'inactivo' : 'activo'; ?>')">
                                                            <i class="fas fa-<?php echo $usuario['estado'] == 'activo' ? 'ban' : 'check'; ?>"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="eliminarUsuario(<?php echo $usuario['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="alert alert-danger"><?php echo $usuarios['message']; ?></div>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function cambiarEstado(id, estado) {
            if (confirm('¿Está seguro de cambiar el estado del usuario?')) {
                $.post('', {
                    accion: 'actualizar_estado',
                    id: id,
                    estado: estado
                }, function(response) {
                    if (response.estado === 'success') {
                        location.reload();
                    } else {
                        alert('Error: ' + response.mensaje);
                    }
                });
            }
        }

        function eliminarUsuario(id) {
            if (confirm('¿Está seguro de eliminar este usuario? Esta acción no se puede deshacer.')) {
                $.post('', {
                    accion: 'eliminar',
                    id: id
                }, function(response) {
                    if (response.estado === 'success') {
                        location.reload();
                    } else {
                        alert('Error: ' + response.mensaje);
                    }
                });
            }
        }
    </script>
</body>
</html>
?>