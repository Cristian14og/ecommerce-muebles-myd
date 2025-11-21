<?php
// Reportes - Administrador
require_once __DIR__ . '/../../includes/sesion.php';
require_once __DIR__ . '/../../conexion/db_conexion.php';
require_once __DIR__ . '/../../controladores/ReporteController.php';

verificarSesion();
verificarRol(1);

// Obtener la conexión a la base de datos
 $pdo = $GLOBALS['pdo']; // O simplemente $pdo; si la variable está disponible globalmente
 $reporteController = new ReporteController($pdo);

// Instanciar el controlador con la conexión PDO
 $reporteController = new ReporteController($pdo);

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $datos = $_POST;
    
    switch ($accion) {
        case 'ventas':
            $resultado = $reporteController->reporteVentas($datos['fecha_inicio'] ?? null, $datos['fecha_fin'] ?? null);
            echo json_encode($resultado);
            exit;
            
        case 'productos_mas_vendidos':
            $resultado = $reporteController->reporteProductosMasVendidos(
                $datos['fecha_inicio'] ?? null, 
                $datos['fecha_fin'] ?? null, 
                $datos['limite'] ?? 10
            );
            echo json_encode($resultado);
            exit;
            
        case 'clientes':
            $resultado = $reporteController->reporteClientes($datos['limite'] ?? 10);
            echo json_encode($resultado);
            exit;
            
        case 'inventario':
            $resultado = $reporteController->reporteInventario();
            echo json_encode($resultado);
            exit;
            
        case 'exportar':
            $resultado = $reporteController->exportarCSV($datos['tipo'], $datos);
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
    <title>Reportes - M&D Hijos del Rey</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <h1 class="h2">Reportes</h1>
                </div>

                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Filtros de Reporte</h5>
                    </div>
                    <div class="card-body">
                        <form id="formFiltros">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Fecha Inicio</label>
                                        <input type="date" class="form-control" name="fecha_inicio" id="fecha_inicio">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Fecha Fin</label>
                                        <input type="date" class="form-control" name="fecha_fin" id="fecha_fin">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Tipo de Reporte</label>
                                        <select class="form-control" name="tipo_reporte" id="tipo_reporte">
                                            <option value="ventas">Ventas</option>
                                            <option value="productos_mas_vendidos">Productos Más Vendidos</option>
                                            <option value="clientes">Clientes</option>
                                            <option value="inventario">Inventario</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <button type="button" class="btn btn-primary" onclick="generarReporte()">
                                        <i class="fas fa-chart-bar me-2"></i>Generar Reporte
                                    </button>
                                    <button type="button" class="btn btn-success" onclick="exportarReporte()">
                                        <i class="fas fa-download me-2"></i>Exportar CSV
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Contenido del Reporte -->
                <div id="contenidoReporte">
                    <!-- Gráficos y tablas se cargarán dinámicamente -->
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Establecer fechas por defecto (mes actual)
        document.addEventListener('DOMContentLoaded', function() {
            var hoy = new Date();
            var primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
            var ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
            
            document.getElementById('fecha_inicio').value = primerDia.toISOString().split('T')[0];
            document.getElementById('fecha_fin').value = ultimoDia.toISOString().split('T')[0];
            
            // Generar reporte inicial
            generarReporte();
        });

        function generarReporte() {
            var tipo = $('#tipo_reporte').val();
            var datos = {
                accion: tipo,
                fecha_inicio: $('#fecha_inicio').val(),
                fecha_fin: $('#fecha_fin').val()
            };

            $.ajax({
                url: '',
                type: 'POST',
                data: datos,
                success: function(response) {
                    if (response.estado === 'success') {
                        mostrarReporte(tipo, response.datos);
                    } else {
                        $('#contenidoReporte').html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Error: ${response.mensaje}
                            </div>
                        `);
                    }
                },
                error: function() {
                    $('#contenidoReporte').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error al generar el reporte
                        </div>
                    `);
                }
            });
        }

        function mostrarReporte(tipo, datos) {
            var html = '';

            switch (tipo) {
                case 'ventas':
                    html = mostrarReporteVentas(datos);
                    break;
                case 'productos_mas_vendidos':
                    html = mostrarReporteProductosMasVendidos(datos);
                    break;
                case 'clientes':
                    html = mostrarReporteClientes(datos);
                    break;
                case 'inventario':
                    html = mostrarReporteInventario(datos);
                    break;
            }

            $('#contenidoReporte').html(html);
        }

        function mostrarReporteVentas(datos) {
            var html = `
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Total Ventas</h5>
                                <h3 class="text-primary">$${datos.resumen.total_ventas.toFixed(2)}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Total Pedidos</h5>
                                <h3 class="text-info">${datos.resumen.total_pedidos}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Pedidos Completados</h5>
                                <h3 class="text-success">${datos.resumen.pedidos_completados}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Ticket Promedio</h5>
                                <h3 class="text-warning">$${datos.resumen.ticket_promedio.toFixed(2)}</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Gráfico de Ventas por Día</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="graficoVentas"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Últimas Ventas</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Pedido</th>
                                                <th>Cliente</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
            `;

            datos.ventas.slice(0, 10).forEach(function(venta) {
                html += `
                    <tr>
                        <td>${venta.numero_pedido}</td>
                        <td>${venta.cliente}</td>
                        <td>$${parseFloat(venta.total).toFixed(2)}</td>
                    </tr>
                `;
            });

            html += `
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Crear gráfico
            setTimeout(function() {
                var ctx = document.getElementById('graficoVentas').getContext('2d');
                var fechas = Object.keys(datos.ventas_por_dia);
                var montos = Object.values(datos.ventas_por_dia).map(v => v.total);

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: fechas,
                        datasets: [{
                            label: 'Ventas Diarias',
                            data: montos,
                            borderColor: 'rgb(75, 192, 192)',
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toFixed(2);
                                    }
                                }
                            }
                        }
                    }
                });
            }, 100);

            return html;
        }

        function mostrarReporteProductosMasVendidos(datos) {
            var html = `
                <div class="card">
                    <div class="card-header">
                        <h5>Productos Más Vendidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <canvas id="graficoProductos"></canvas>
                            </div>
                            <div class="col-md-6">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Producto</th>
                                                <th>Cantidad</th>
                                                <th>Ingresos</th>
                                            </tr>
                                        </thead>
                                        <tbody>
            `;

            datos.productos.forEach(function(producto) {
                html += `
                    <tr>
                        <td>${producto.nombre}</td>
                        <td>${producto.total_vendido}</td>
                        <td>$${parseFloat(producto.total_revenue).toFixed(2)}</td>
                    </tr>
                `;
            });

            html += `
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Crear gráfico
            setTimeout(function() {
                var ctx = document.getElementById('graficoProductos').getContext('2d');
                var nombres = datos.productos.map(p => p.nombre);
                var cantidades = datos.productos.map(p => p.total_vendido);

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: nombres,
                        datasets: [{
                            label: 'Unidades Vendidas',
                            data: cantidades,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }, 100);

            return html;
        }

        function mostrarReporteClientes(datos) {
            var html = `
                <div class="card">
                    <div class="card-header">
                        <h5>Mejores Clientes</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>Email</th>
                                        <th>Total Pedidos</th>
                                        <th>Total Comprado</th>
                                        <th>Última Compra</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            datos.forEach(function(cliente) {
                html += `
                    <tr>
                        <td>${cliente.nombre}</td>
                        <td>${cliente.email}</td>
                        <td>${cliente.total_pedidos}</td>
                        <td>$${parseFloat(cliente.total_comprado).toFixed(2)}</td>
                        <td>${cliente.ultima_compra ? new Date(cliente.ultima_compra).toLocaleDateString() : 'N/A'}</td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            return html;
        }

        function mostrarReporteInventario(datos) {
            var html = `
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Total Productos</h5>
                                <h3 class="text-primary">${datos.resumen.total_productos}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Bajo Stock</h5>
                                <h3 class="text-danger">${datos.resumen.bajo_stock}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Stock Medio</h5>
                                <h3 class="text-warning">${datos.resumen.stock_medio}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Valor Inventario</h5>
                                <h3 class="text-success">$${datos.resumen.valor_total_inventario.toFixed(2)}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            if (datos.alertas.length > 0) {
                html += `
                    <div class="alert alert-warning">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Productos con Bajo Stock</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Categoría</th>
                                        <th>Stock Actual</th>
                                        <th>Vendidos</th>
                                    </tr>
                                </thead>
                                <tbody>
                `;

                datos.alertas.forEach(function(producto) {
                    html += `
                        <tr>
                            <td>${producto.nombre}</td>
                            <td>${producto.categoria_nombre}</td>
                            <td><span class="badge bg-danger">${producto.stock}</span></td>
                            <td>${producto.total_vendido}</td>
                        </tr>
                    `;
                });

                html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
            }

            html += `
                <div class="card">
                    <div class="card-header">
                        <h5>Listado Completo de Inventario</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Categoría</th>
                                        <th>Stock</th>
                                        <th>Precio</th>
                                        <th>Vendidos</th>
                                        <th>Stock Disponible</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            datos.productos.forEach(function(producto) {
                var stockClass = producto.stock < 5 ? 'danger' : (producto.stock < 20 ? 'warning' : 'success');
                html += `
                    <tr>
                        <td>${producto.nombre}</td>
                        <td>${producto.categoria_nombre}</td>
                        <td><span class="badge bg-${stockClass}">${producto.stock}</span></td>
                        <td>$${parseFloat(producto.precio).toFixed(2)}</td>
                        <td>${producto.total_vendido}</td>
                        <td>${producto.stock_disponible}</td>
                    </tr>
                `;
            });

            html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;

            return html;
        }

        function exportarReporte() {
            var tipo = $('#tipo_reporte').val();
            var datos = {
                accion: 'exportar',
                tipo: tipo,
                fecha_inicio: $('#fecha_inicio').val(),
                fecha_fin: $('#fecha_fin').val()
            };

            $.ajax({
                url: '',
                type: 'POST',
                data: datos,
                success: function(response) {
                    if (response.estado === 'success') {
                        // Descargar archivo
                        window.open(response.datos.download_url, '_blank');
                    } else {
                        alert('Error: ' + response.mensaje);
                    }
                },
                error: function() {
                    alert('Error al exportar el reporte');
                }
            });
        }
    </script>
</body>
</html>
?>