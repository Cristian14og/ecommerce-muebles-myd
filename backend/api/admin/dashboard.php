<?php
// Dashboard del Administrador
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/AdminController.php';

// Verificar sesión y rol
verificarSesion();
verificarRol(1); // 1 = Administrador

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo']; // O simplemente $pdo; si la variable está disponible globalmente
 $adminController = new AdminController($pdo);

// Instanciar el controlador con la conexión PDO
 $adminController = new AdminController($pdo);
 $dashboard = $adminController->obtenerDashboard();

if (!$dashboard['success']) {
    $error = $dashboard['message'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - M&D Hijos del Rey</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stat-card h3 {
            margin: 0;
            font-size: 2rem;
            font-weight: bold;
        }
        .sidebar {
            background-color: #2c3e50;
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: white;
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 5px;
        }
        .sidebar .nav-link:hover {
            background-color: #34495e;
        }
        .sidebar .nav-link.active {
            background-color: #3498db;
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <h4 class="text-center mb-4">M&D Admin</h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="usuarios.php">
                                <i class="fas fa-users me-2"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="productos_admin.php">
                                <i class="fas fa-box me-2"></i> Productos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pedidos_admin.php">
                                <i class="fas fa-shopping-cart me-2"></i> Pedidos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reportes.php">
                                <i class="fas fa-chart-bar me-2"></i> Reportes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../../includes/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="text-muted">Bienvenido, <?php echo $_SESSION['usuario_nombre']; ?></span>
                        </div>
                    </div>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if ($dashboard['success']): ?>
                    <!-- Estadísticas Principales -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h3><?php echo number_format($dashboard['data']['total_productos']); ?></h3>
                                <p class="mb-0">Productos</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h3><?php echo number_format($dashboard['data']['total_usuarios']); ?></h3>
                                <p class="mb-0">Usuarios</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h3><?php echo number_format($dashboard['data']['total_pedidos']); ?></h3>
                                <p class="mb-0">Pedidos</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card">
                                <h3>$<?php echo number_format($dashboard['data']['ventas_mes'], 2); ?></h3>
                                <p class="mb-0">Ventas del Mes</p>
                            </div>
                        </div>
                    </div>

                    <!-- Alertas -->
                    <?php if ($dashboard['data']['pedidos_pendientes'] > 0 || $dashboard['data']['productos_bajo_stock'] > 0): ?>
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Alertas del Sistema</h5>
                                    <?php if ($dashboard['data']['pedidos_pendientes'] > 0): ?>
                                        <p><i class="fas fa-clock me-2"></i><?php echo $dashboard['data']['pedidos_pendientes']; ?> pedidos pendientes de procesar</p>
                                    <?php endif; ?>
                                    <?php if ($dashboard['data']['productos_bajo_stock'] > 0): ?>
                                        <p><i class="fas fa-box me-2"></i><?php echo $dashboard['data']['productos_bajo_stock']; ?> productos con bajo stock</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Últimos Pedidos y Productos Más Vendidos -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Últimos Pedidos</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Pedido</th>
                                                    <th>Cliente</th>
                                                    <th>Total</th>
                                                    <th>Estado</th>
                                                    <th>Fecha</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($dashboard['data']['ultimos_pedidos'] as $pedido): ?>
                                                    <tr>
                                                        <td>#<?php echo $pedido['numero_pedido']; ?></td>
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
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Productos Más Vendidos</h5>
                                </div>
                                <div class="card-body">
                                    <?php foreach ($dashboard['data']['productos_mas_vendidos'] as $producto): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span><?php echo $producto['nombre']; ?></span>
                                            <span class="badge bg-primary"><?php echo $producto['total_vendido']; ?> vendidos</span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
?>