<?php
//Descripción: Constantes del sistema M&D Hijos del Rey

// Estados de usuario
if (!defined('USUARIO_ACTIVO')) define('USUARIO_ACTIVO', 'activo');
if (!defined('USUARIO_INACTIVO')) define('USUARIO_INACTIVO', 'inactivo');
if (!defined('USUARIO_BLOQUEADO')) define('USUARIO_BLOQUEADO', 'bloqueado');

// Estados de producto
if (!defined('PRODUCTO_ACTIVO')) define('PRODUCTO_ACTIVO', 'activo');
if (!defined('PRODUCTO_INACTIVO')) define('PRODUCTO_INACTIVO', 'inactivo');

// Estados de pedido
if (!defined('PEDIDO_PENDIENTE')) define('PEDIDO_PENDIENTE', 'pendiente');
if (!defined('PEDIDO_CONFIRMADO')) define('PEDIDO_CONFIRMADO', 'confirmado');
if (!defined('PEDIDO_PREPARANDO')) define('PEDIDO_PREPARANDO', 'preparando');
if (!defined('PEDIDO_ENVIADO')) define('PEDIDO_ENVIADO', 'enviado');
if (!defined('PEDIDO_ENTREGADO')) define('PEDIDO_ENTREGADO', 'entregado');
if (!defined('PEDIDO_CANCELADO')) define('PEDIDO_CANCELADO', 'cancelado');

// Métodos de pago
if (!defined('PAGO_TARJETA')) define('PAGO_TARJETA', 'tarjeta');
if (!defined('PAGO_TRANSFERENCIA')) define('PAGO_TRANSFERENCIA', 'transferencia');
if (!defined('PAGO_PAYPAL')) define('PAGO_PAYPAL', 'paypal');
if (!defined('PAGO_EFECTIVO')) define('PAGO_EFECTIVO', 'efectivo');

// Estados de cotización
if (!defined('COTIZACION_NUEVA')) define('COTIZACION_NUEVA', 'nueva');
if (!defined('COTIZACION_EN_PROCESO')) define('COTIZACION_EN_PROCESO', 'en_proceso');
if (!defined('COTIZACION_RESPONDIDA')) define('COTIZACION_RESPONDIDA', 'respondida');
if (!defined('COTIZACION_CERRADA')) define('COTIZACION_CERRADA', 'cerrada');

// Estados de reseña
if (!defined('RESENA_APROBADA')) define('RESENA_APROBADA', 'aprobada');
if (!defined('RESENA_PENDIENTE')) define('RESENA_PENDIENTE', 'pendiente');
if (!defined('RESENA_RECHAZADA')) define('RESENA_RECHAZADA', 'rechazada');

// Tipos de dirección
if (!defined('DIRECCION_ENVIO')) define('DIRECCION_ENVIO', 'envio');
if (!defined('DIRECCION_FACTURACION')) define('DIRECCION_FACTURACION', 'facturacion');

// Roles de usuario
if (!defined('ROL_ADMINISTRADOR')) define('ROL_ADMINISTRADOR', 1);
if (!defined('ROL_CLIENTE')) define('ROL_CLIENTE', 2);
if (!defined('ROL_VENDEDOR')) define('ROL_VENDEDOR', 3);

// Productos destacados
if (!defined('DESTACADO_SI')) define('DESTACADO_SI', 'si');
if (!defined('DESTACADO_NO')) define('DESTACADO_NO', 'no');

// Tipos de archivo permitidos
if (!defined('TIPOS_IMAGEN_PERMITIDOS')) define('TIPOS_IMAGEN_PERMITIDOS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
if (!defined('TIPOS_DOCUMENTO_PERMITIDOS')) define('TIPOS_DOCUMENTO_PERMITIDOS', ['pdf', 'doc', 'docx']);

// Mensajes de respuesta
if (!defined('MENSAJE_EXITO')) define('MENSAJE_EXITO', 'success');
if (!defined('MENSAJE_ERROR')) define('MENSAJE_ERROR', 'error');
if (!defined('MENSAJE_ADVERTENCIA')) define('MENSAJE_ADVERTENCIA', 'warning');
if (!defined('MENSAJE_INFORMACION')) define('MENSAJE_INFORMACION', 'info');

// Códigos de respuesta HTTP
if (!defined('HTTP_OK')) define('HTTP_OK', 200);
if (!defined('HTTP_CREATED')) define('HTTP_CREATED', 201);
if (!defined('HTTP_BAD_REQUEST')) define('HTTP_BAD_REQUEST', 400);
if (!defined('HTTP_UNAUTHORIZED')) define('HTTP_UNAUTHORIZED', 401);
if (!defined('HTTP_FORBIDDEN')) define('HTTP_FORBIDDEN', 403);
if (!defined('HTTP_NOT_FOUND')) define('HTTP_NOT_FOUND', 404);
if (!defined('HTTP_INTERNAL_ERROR')) define('HTTP_INTERNAL_ERROR', 500);

// Configuración general
if (!defined('PRODUCTOS_POR_PAGINA')) define('PRODUCTOS_POR_PAGINA', 10);

?>