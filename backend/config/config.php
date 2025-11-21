<?php
/**
 * Archivo de Configuración Principal
 * /backend/config/config.php
 * - Zona horaria: America/Bogota (Colombia)
 * - Constantes actualizadas para Colombia
 * - Eliminadas constantes duplicadas
 */

// =====================================================
// CONFIGURACIÓN DE ENTORNO
// =====================================================

// Modo de desarrollo (cambiar a false en producción)
define('DEBUG_MODE', true);

// Zona horaria - CORREGIDO PARA COLOMBIA
date_default_timezone_set('America/Bogota');

// =====================================================
// CONFIGURACIÓN DE BASE DE DATOS
// =====================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'md_hijos_del_rey');
define('DB_USER', 'root');
define('DB_PASS', ''); // Vacío por defecto en XAMPP
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// =====================================================
// CONFIGURACIÓN DE RUTAS
// =====================================================

// URL base del proyecto
define('BASE_URL', 'http://localhost/md-hijos-del-rey');
define('FRONTEND_URL', BASE_URL . '/frontend');
define('BACKEND_URL', BASE_URL . '/backend');
define('API_URL', BACKEND_URL . '/api');

// Rutas del sistema de archivos
define('ROOT_PATH', __DIR__ . '/..');
define('FRONTEND_PATH', ROOT_PATH . '/../frontend');
define('BACKEND_PATH', ROOT_PATH);
define('UPLOADS_PATH', BACKEND_PATH . '/uploads');

// =====================================================
// CONFIGURACIÓN DE UPLOADS
// =====================================================

// Directorios de carga de archivos
define('PRODUCTOS_UPLOAD_PATH', UPLOADS_PATH . '/productos');
define('COTIZACIONES_UPLOAD_PATH', UPLOADS_PATH . '/cotizaciones');
define('DOCUMENTOS_UPLOAD_PATH', UPLOADS_PATH . '/documentos');

// URLs públicas de archivos
define('PRODUCTOS_UPLOAD_URL', BACKEND_URL . '/uploads/productos');
define('COTIZACIONES_UPLOAD_URL', BACKEND_URL . '/uploads/cotizaciones');
define('DOCUMENTOS_UPLOAD_URL', BACKEND_URL . '/uploads/documentos');

// Tamaños máximos de archivo (en bytes)
define('MAX_FILE_SIZE', 10485760); // 10MB
define('MAX_IMAGE_SIZE', 5242880);  // 5MB
define('MAX_DOCUMENT_SIZE', 10485760); // 10MB

// Tipos de archivo permitidos
define('TIPOS_IMAGEN_PERMITIDOS', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('TIPOS_DOCUMENTO_PERMITIDOS', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// =====================================================
// CONFIGURACIÓN DE PAGINACIÓN
// =====================================================

define('PRODUCTOS_POR_PAGINA', 12);
define('PEDIDOS_POR_PAGINA', 10);
define('USUARIOS_POR_PAGINA', 15);
define('COTIZACIONES_POR_PAGINA', 10);

// =====================================================
// CONFIGURACIÓN DE SESIÓN
// =====================================================

// Tiempo de expiración de sesión (en segundos)
define('SESSION_LIFETIME', 7200); // 2 horas
define('SESSION_NAME', 'MD_HIJOS_DEL_REY_SESSION');
define('SESSION_COOKIE_LIFETIME', 0); // Hasta cerrar navegador

// Configuración de seguridad de sesión
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    session_name(SESSION_NAME);
    session_start();
}

// =====================================================
// CONFIGURACIÓN DE SEGURIDAD
// =====================================================

// Clave secreta para tokens (CAMBIAR EN PRODUCCIÓN)
define('SECRET_KEY', 'myd_hijos_del_rey_secret_key_2024_change_in_production');

// Algoritmo de encriptación
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// Salt para hashing
define('HASH_SALT', 'myd_hijos_del_rey_salt_2024');

// =====================================================
// CONFIGURACIÓN DE CORS
// =====================================================

// Permitir CORS (útil para desarrollo)
if (DEBUG_MODE) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    // Manejar preflight requests
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

// =====================================================
// CONFIGURACIÓN DE ERRORES
// =====================================================

if (DEBUG_MODE) {
    // Modo desarrollo: mostrar todos los errores
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    // Modo producción: ocultar errores
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', ROOT_PATH . '/logs/php_errors.log');
}

// =====================================================
// CONFIGURACIÓN DE EMAIL (OPCIONAL)
// =====================================================

// Configuración SMTP
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_email@gmail.com'); // Cambiar
define('SMTP_PASS', 'tu_contraseña'); // Cambiar
define('SMTP_FROM', 'noreply@mdhijosdelrey.com');
define('SMTP_FROM_NAME', 'M&D Hijos del Rey');

// =====================================================
// CONFIGURACIÓN DE MONEDA (COLOMBIA)
// =====================================================

define('CURRENCY_SYMBOL', '$');
define('CURRENCY_CODE', 'COP');
define('CURRENCY_DECIMALS', 0); // Peso colombiano no usa decimales
define('CURRENCY_DECIMAL_SEPARATOR', ',');
define('CURRENCY_THOUSANDS_SEPARATOR', '.');

// =====================================================
// CONFIGURACIÓN DE ENVÍOS (COLOMBIA)
// =====================================================

define('COSTO_ENVIO_GRATIS_DESDE', 200000); // Envío gratis desde $200.000 COP
define('COSTO_ENVIO_BASE', 15000); // $15.000 COP
define('TIEMPO_ENTREGA_MIN', 5); // Días mínimos
define('TIEMPO_ENTREGA_MAX', 15); // Días máximos

// =====================================================
// INFORMACIÓN DE LA EMPRESA
// =====================================================

define('COMPANY_NAME', 'M&D Hijos del Rey');
define('COMPANY_EMAIL', 'contacto@mdhijosdelrey.com');
define('COMPANY_PHONE', '+57 300 123 4567');
define('COMPANY_ADDRESS', 'Calle 50 #25-30, Sampues, Sucre');
define('COMPANY_CITY', 'Sampues');
define('COMPANY_STATE', 'Sucre');
define('COMPANY_COUNTRY', 'Colombia');
define('COMPANY_POSTAL_CODE', '705070');

// =====================================================
// REDES SOCIALES
// =====================================================

define('SOCIAL_FACEBOOK', 'https://facebook.com/mdhijosdelrey');
define('SOCIAL_INSTAGRAM', 'https://instagram.com/mdhijosdelrey');
define('SOCIAL_WHATSAPP', 'https://wa.me/573001234567');

// =====================================================
// VERSIÓN DEL SISTEMA
// =====================================================

define('APP_VERSION', '1.0.0');
define('APP_NAME', 'M&D Hijos del Rey E-Commerce');
define('APP_DESCRIPTION', 'Sistema de comercio electrónico para venta de muebles personalizados');

// =====================================================
// LOGS Y AUDITORÍA
// =====================================================

define('ENABLE_LOGS', true);
define('LOG_PATH', ROOT_PATH . '/logs');
define('LOG_FILE', LOG_PATH . '/app.log');

// Crear directorio de logs si no existe
if (!file_exists(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// =====================================================
// FUNCIONES AUXILIARES DE CONFIGURACIÓN
// =====================================================

/**
 * Obtener URL completa de un archivo subido
 * @param string $filename Nombre del archivo
 * @param string $tipo Tipo (productos, cotizaciones, documentos)
 * @return string URL completa
 */
function getUploadUrl($filename, $tipo = 'productos') {
    switch ($tipo) {
        case 'productos':
            return PRODUCTOS_UPLOAD_URL . '/' . $filename;
        case 'cotizaciones':
            return COTIZACIONES_UPLOAD_URL . '/' . $filename;
        case 'documentos':
            return DOCUMENTOS_UPLOAD_URL . '/' . $filename;
        default:
            return BACKEND_URL . '/uploads/' . $filename;
    }
}

/**
 * Formatear precio en pesos colombianos
 * @param float $precio Precio a formatear
 * @return string Precio formateado
 */
function formatearPrecio($precio) {
    return CURRENCY_SYMBOL . number_format(
        $precio, 
        CURRENCY_DECIMALS, 
        CURRENCY_DECIMAL_SEPARATOR, 
        CURRENCY_THOUSANDS_SEPARATOR
    );
}

/**
 * Registrar log del sistema
 * @param string $mensaje Mensaje a registrar
 * @param string $nivel Nivel (INFO, ERROR, WARNING)
 */
function registrarLog($mensaje, $nivel = 'INFO') {
    if (!ENABLE_LOGS) return;
    
    $fecha = date('Y-m-d H:i:s');
    $log = "[{$fecha}] [{$nivel}] {$mensaje}" . PHP_EOL;
    
    file_put_contents(LOG_FILE, $log, FILE_APPEND);
}

// =====================================================
// VERIFICAR DIRECTORIOS NECESARIOS
// =====================================================

$directorios_requeridos = [
    UPLOADS_PATH,
    PRODUCTOS_UPLOAD_PATH,
    COTIZACIONES_UPLOAD_PATH,
    DOCUMENTOS_UPLOAD_PATH,
    LOG_PATH
];

foreach ($directorios_requeridos as $directorio) {
    if (!file_exists($directorio)) {
        mkdir($directorio, 0755, true);
        registrarLog("Directorio creado: {$directorio}", 'INFO');
    }
}

// =====================================================
// MENSAJE DE CARGA EXITOSA
// =====================================================

if (DEBUG_MODE) {
    registrarLog("Configuración cargada correctamente - Versión: " . APP_VERSION, 'INFO');
}

// =====================================================
// NOTAS IMPORTANTES
// =====================================================

/*
CONFIGURACIÓN POST-INSTALACIÓN:

1. Cambiar SECRET_KEY en producción
2. Configurar credenciales SMTP para emails
3. Cambiar DEBUG_MODE a false en producción
4. Configurar SSL/HTTPS (session.cookie_secure = 1)
5. Actualizar información de la empresa
6. Configurar redes sociales

PARA COLOMBIA:
- Zona horaria: America/Bogota ✅
- Moneda: Peso colombiano (COP) ✅
- Formato: $1.000.000 (sin decimales) ✅
- Ubicación: Sampues, Sucre ✅
*/
?>