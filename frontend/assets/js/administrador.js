/**
 * ADMINISTRADOR.JS - Panel de Administración
 * M&D Hijos del Rey
 */

const ADMIN_CONFIG = {
    API_BASE_URL: typeof APP_CONFIG !== 'undefined' ? APP_CONFIG.API_BASE_URL : 'http://localhost/md-hijos-del-rey/backend/api',
    DASHBOARD_URL: typeof APP_CONFIG !== 'undefined' ? APP_CONFIG.ENDPOINTS.ADMIN_DASHBOARD : '/backend/api/admin/dashboard.php'
};

// Variables globales
let ventasChart = null;
let pedidosChart = null;

// Inicialización
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Iniciando panel de administración');
    
    // Verificar sesión
    verificarSesion();
    
    // Cargar datos del dashboard
    cargarDashboard();
    
    // Configurar eventos
    configurarEventos();
});

/**
 * Verificar sesión de administrador
 */
function verificarSesion() {
    const usuario = JSON.parse(localStorage.getItem('usuario') || '{}');
    const sesionActiva = localStorage.getItem('sesion_activa') === 'true';
    
    if (!sesionActiva || usuario.id_rol != 1) {
        alert('Debes iniciar sesión como administrador');
        window.location.href = 'login.html';
        return;
    }
    
    // Mostrar nombre de usuario
    const userNameEl = document.getElementById('userName');
    if (userNameEl) {
        userNameEl.textContent = usuario.nombre || 'Administrador';
    }
}

/**
 * Cargar datos del dashboard
 */
async function cargarDashboard() {
    try {
        mostrarLoading(true);
        
        // Hacer petición al endpoint JSON del dashboard
        const response = await fetch(`${ADMIN_CONFIG.API_BASE_URL}/admin/dashboard_api.php`, {
            method: 'GET',
            credentials: 'include'
        });
        
        if (!response.ok) {
            if (response.status === 401) {
                window.location.href = 'login.html';
                return;
            }
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.estado === 'success') {
            // Cargar estadísticas
            await cargarEstadisticas(data.datos);
            await cargarPedidos(data.datos);
            
            mostrarLoading(false);
            mostrarContenido(true);
        } else {
            throw new Error(data.mensaje || 'Error desconocido');
        }
        
    } catch (error) {
        console.error('Error al cargar dashboard:', error);
        mostrarError('Error al cargar el dashboard: ' + error.message);
        mostrarLoading(false);
        
        // Si hay error, cargar datos básicos
        await cargarEstadisticas();
        mostrarContenido(true);
    }
}

/**
 * Cargar estadísticas
 */
async function cargarEstadisticas(datos = null) {
    try {
        if (datos) {
            // Usar datos del dashboard si están disponibles
            document.getElementById('totalProductos').textContent = datos.total_productos || 0;
            document.getElementById('totalUsuarios').textContent = datos.total_usuarios || 0;
            document.getElementById('totalPedidos').textContent = datos.total_pedidos || 0;
            document.getElementById('ventasMes').textContent = '$' + (datos.ventas_mes || 0).toLocaleString('es-CO');
        } else {
            // Cargar productos
            const productosResponse = await fetch(`${ADMIN_CONFIG.API_BASE_URL}/productos/listar.php?por_pagina=1000`);
            const productosData = await productosResponse.json();
            
            if (productosData.estado === 'success') {
                document.getElementById('totalProductos').textContent = productosData.datos.total || 0;
            }
            
            // Por defecto
            document.getElementById('totalPedidos').textContent = '0';
            document.getElementById('totalUsuarios').textContent = '0';
            document.getElementById('ventasMes').textContent = '$0';
        }
    } catch (error) {
        console.error('Error al cargar estadísticas:', error);
    }
}

/**
 * Cargar pedidos recientes
 */
async function cargarPedidos(datos = null) {
    try {
        const tbody = document.getElementById('pedidosTableBody');
        if (!tbody) return;
        
        if (datos && datos.ultimos_pedidos && datos.ultimos_pedidos.length > 0) {
            tbody.innerHTML = datos.ultimos_pedidos.map(pedido => `
                <tr>
                    <td>#${pedido.numero_pedido || pedido.id_pedido || 'N/A'}</td>
                    <td>${pedido.cliente || pedido.nombre_cliente || 'N/A'}</td>
                    <td>$${parseFloat(pedido.total || 0).toLocaleString('es-CO')}</td>
                    <td>
                        <span class="badge bg-${pedido.estado === 'completado' ? 'success' : pedido.estado === 'pendiente' ? 'warning' : 'info'}">
                            ${pedido.estado || 'N/A'}
                        </span>
                    </td>
                    <td>${pedido.fecha_pedido ? new Date(pedido.fecha_pedido).toLocaleDateString('es-CO') : 'N/A'}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No hay pedidos registrados</td></tr>';
        }
    } catch (error) {
        console.error('Error al cargar pedidos:', error);
        const tbody = document.getElementById('pedidosTableBody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">Error al cargar pedidos</td></tr>';
        }
    }
}

/**
 * Mostrar/ocultar loading
 */
function mostrarLoading(mostrar) {
    const spinner = document.getElementById('loadingSpinner');
    if (spinner) {
        spinner.style.display = mostrar ? 'block' : 'none';
    }
}

/**
 * Mostrar/ocultar contenido
 */
function mostrarContenido(mostrar) {
    document.getElementById('statsCards').style.display = mostrar ? 'flex' : 'none';
    document.getElementById('chartsRow').style.display = mostrar ? 'flex' : 'none';
    document.getElementById('recentOrdersRow').style.display = mostrar ? 'block' : 'none';
}

/**
 * Mostrar error
 */
function mostrarError(mensaje) {
    const errorEl = document.getElementById('errorMessage');
    if (errorEl) {
        errorEl.textContent = mensaje;
        errorEl.style.display = 'block';
    }
}

/**
 * Configurar eventos
 */
function configurarEventos() {
    // Sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarToggleTop = document.getElementById('sidebarToggleTop');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('show');
        });
    }
    
    if (sidebarToggleTop) {
        sidebarToggleTop.addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('show');
        });
    }
    
    // Inicializar gráficos
    inicializarGraficos();
}

/**
 * Inicializar gráficos
 */
function inicializarGraficos() {
    // Gráfico de ventas
    const ventasCtx = document.getElementById('ventasChart');
    if (ventasCtx) {
        ventasChart = new Chart(ventasCtx, {
            type: 'line',
            data: {
                labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'],
                datasets: [{
                    label: 'Ventas',
                    data: [0, 0, 0, 0, 0, 0],
                    borderColor: 'rgb(78, 115, 223)',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
    
    // Gráfico de pedidos
    const pedidosCtx = document.getElementById('pedidosChart');
    if (pedidosCtx) {
        pedidosChart = new Chart(pedidosCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pendientes', 'Procesando', 'Completados'],
                datasets: [{
                    data: [0, 0, 0],
                    backgroundColor: [
                        'rgb(246, 194, 62)',
                        'rgb(54, 185, 204)',
                        'rgb(28, 200, 138)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
}

/**
 * Cerrar sesión
 */
function cerrarSesion() {
    if (confirm('¿Estás seguro de cerrar sesión?')) {
        localStorage.removeItem('sesion_activa');
        localStorage.removeItem('usuario');
        window.location.href = 'login.html';
    }
}

/**
 * Ver perfil
 */
function verPerfil() {
    alert('Funcionalidad de perfil en desarrollo');
}

/**
 * Generar reporte
 */
function generarReporte() {
    alert('Funcionalidad de reportes en desarrollo');
}

