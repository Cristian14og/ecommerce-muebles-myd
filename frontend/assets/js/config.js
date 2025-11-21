/**
 * CONFIGURACIÓN CENTRALIZADA - M&D Hijos Del Rey
 * Archivo de configuración compartido para todo el frontend
 */

const APP_CONFIG = {
    // URLs base
    BASE_URL: 'http://localhost/md-hijos-del-rey',
    API_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/api',
    BACKEND_URL: 'http://localhost/md-hijos-del-rey/backend',
    
    // Rutas de imágenes
    IMAGEN_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/uploads/productos',
    IMAGEN_PLACEHOLDER: 'assets/imagenes/productos/placeholder.jpg',
    
    // Endpoints de API
    ENDPOINTS: {
        // Autenticación
        LOGIN: '/backend/api/auth/login.php',
        REGISTRO: '/backend/api/auth/registro.php',
        LOGOUT: '/backend/api/auth/logout.php',
        VERIFICAR: '/backend/api/auth/verificar.php',
        
        // Productos
        PRODUCTOS_LISTAR: '/backend/api/productos/listar.php',
        PRODUCTOS_DETALLE: '/backend/api/productos/detalle.php',
        PRODUCTOS_BUSCAR: '/backend/api/productos/buscar.php',
        PRODUCTOS_DESTACADOS: '/backend/api/productos/destacados.php',
        PRODUCTOS_FILTRAR: '/backend/api/productos/filtrar.php',
        
        // Carrito
        CARRITO_AGREGAR: '/backend/api/carrito/agregar.php',
        CARRITO_LISTAR: '/backend/api/carrito/listar.php',
        CARRITO_ACTUALIZAR: '/backend/api/carrito/actualizar.php',
        CARRITO_ELIMINAR: '/backend/api/carrito/eliminar.php',
        
        // Pedidos
        PEDIDOS_CREAR: '/backend/api/pedidos/crear.php',
        PEDIDOS_LISTAR: '/backend/api/pedidos/listar.php',
        PEDIDOS_HISTORIAL: '/backend/api/pedidos/historial.php',
        PEDIDOS_ESTADO: '/backend/api/pedidos/estado.php',
        
        // Admin
        ADMIN_DASHBOARD: '/backend/api/admin/dashboard.php',
        ADMIN_PRODUCTOS: '/backend/api/admin/productos_admin.php',
        ADMIN_PEDIDOS: '/backend/api/admin/pedidos_admin.php',
        ADMIN_USUARIOS: '/backend/api/admin/usuarios.php'
    },
    
    // Configuración de paginación
    PRODUCTOS_POR_PAGINA: 12,
    PEDIDOS_POR_PAGINA: 10,
    
    // Configuración de sesión
    SESION_STORAGE_KEY: 'sesion_activa',
    USUARIO_STORAGE_KEY: 'usuario',
    CARRITO_STORAGE_KEY: 'carrito'
};

// Función helper para construir URLs completas
function getApiUrl(endpoint) {
    return APP_CONFIG.BASE_URL + endpoint;
}

// Función helper para obtener información del usuario
function getUsuario() {
    const usuarioStr = localStorage.getItem(APP_CONFIG.USUARIO_STORAGE_KEY);
    return usuarioStr ? JSON.parse(usuarioStr) : null;
}

// Función helper para verificar si hay sesión activa
function haySesionActiva() {
    return localStorage.getItem(APP_CONFIG.SESION_STORAGE_KEY) === 'true';
}

// Función helper para verificar si el usuario es administrador
function esAdministrador() {
    const usuario = getUsuario();
    return usuario && (usuario.id_rol === 1 || usuario.id_rol === '1');
}

// Función helper para hacer peticiones fetch con configuración estándar
async function fetchAPI(endpoint, options = {}) {
    const url = getApiUrl(endpoint);
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            ...options.headers
        },
        ...options
    };
    
    // Agregar token de sesión si existe
    if (haySesionActiva()) {
        const usuario = getUsuario();
        if (usuario && usuario.token) {
            defaultOptions.headers['Authorization'] = `Bearer ${usuario.token}`;
        }
    }
    
    try {
        const response = await fetch(url, defaultOptions);
        
        // Verificar si la respuesta es JSON
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            const data = await response.json();
            
            // Si hay un error de autenticación, redirigir al login
            if (response.status === 401 || (data.estado === 'error' && data.mensaje && data.mensaje.includes('sesión'))) {
                localStorage.removeItem(APP_CONFIG.SESION_STORAGE_KEY);
                localStorage.removeItem(APP_CONFIG.USUARIO_STORAGE_KEY);
                if (window.location.pathname !== '/frontend/login.html') {
                    window.location.href = APP_CONFIG.BASE_URL + '/frontend/login.html';
                }
                return null;
            }
            
            return data;
        } else {
            // Si no es JSON, devolver la respuesta como texto
            return await response.text();
        }
    } catch (error) {
        console.error('Error en fetchAPI:', error);
        throw error;
    }
}

// Exportar configuración para uso en otros archivos
if (typeof module !== 'undefined' && module.exports) {
    module.exports = APP_CONFIG;
}

