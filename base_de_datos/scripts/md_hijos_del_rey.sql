-- =====================================================
-- BASE DE DATOS COMPLETA - M&D HIJOS DEL REY
-- Versión: 2.0 FUSIONADA
-- Fecha: 2025
-- 
-- IMPORTANTE: Este script fusiona lo mejor de ambas versiones:
-- 1. Incluye los 18 productos reales del catálogo (de la v2).
-- 2. Conserva todos los Triggers, Vistas, Procedimientos (de la v1).
-- 3. Conserva todos los índices de optimización (de la v1).
-- 4. Incluye los datos de prueba de cotizaciones (de la v1).
-- =====================================================

-- Eliminar base de datos si existe
DROP DATABASE IF EXISTS md_hijos_del_rey;

-- Crear base de datos con charset UTF-8
CREATE DATABASE md_hijos_del_rey 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE md_hijos_del_rey;

-- =====================================================
-- TABLA: roles
-- Descripción: Gestión de roles de usuario (admin, cliente)
-- =====================================================
CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    permisos TEXT COMMENT 'JSON con permisos específicos',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_nombre_rol (nombre_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: usuarios
-- Descripción: Usuarios del sistema (clientes y administradores)
-- =====================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_rol INT NOT NULL DEFAULT 2,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    estado ENUM('activo', 'inactivo', 'suspendido') DEFAULT 'activo',
    email_verificado BOOLEAN DEFAULT FALSE,
    token_verificacion VARCHAR(100),
    token_recuperacion VARCHAR(100),
    fecha_token_recuperacion TIMESTAMP NULL,
    
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE RESTRICT,
    INDEX idx_email (email),
    INDEX idx_estado (estado),
    INDEX idx_fecha_registro (fecha_registro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: categorias
-- Descripción: Categorías de productos (jerárquicas)
-- =====================================================
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre_categoria VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    imagen VARCHAR(255),
    categoria_padre INT NULL,
    orden INT DEFAULT 0,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (categoria_padre) REFERENCES categorias(id_categoria) ON DELETE SET NULL,
    INDEX idx_categoria_padre (categoria_padre),
    INDEX idx_estado (estado),
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: productos
-- Descripción: Catálogo de productos
-- =====================================================
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT NOT NULL,
    sku VARCHAR(50) NOT NULL UNIQUE,
    nombre_producto VARCHAR(200) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    precio_rebajado DECIMAL(10,2) NULL COMMENT 'Precio con descuento',
    stock INT DEFAULT 0,
    imagen_principal VARCHAR(255),
    materiales VARCHAR(500) COMMENT 'Materiales del producto',
    dimensiones VARCHAR(200) COMMENT 'Dimensiones (largo x ancho x alto)',
    peso DECIMAL(8,2) COMMENT 'Peso en kg',
    tiempo_entrega INT DEFAULT 7 COMMENT 'Días de entrega estimados',
    destacado ENUM('si', 'no') DEFAULT 'no',
    estado ENUM('activo', 'inactivo', 'agotado') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria) ON DELETE RESTRICT,
    INDEX idx_categoria (id_categoria),
    INDEX idx_sku (sku),
    INDEX idx_destacado (destacado),
    INDEX idx_estado (estado),
    INDEX idx_precio (precio),
    FULLTEXT idx_busqueda (nombre_producto, descripcion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: carrito
-- Descripción: Carrito de compras de usuarios
-- =====================================================
CREATE TABLE carrito (
    id_carrito INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE,
    UNIQUE KEY unique_usuario_producto (id_usuario, id_producto),
    INDEX idx_usuario (id_usuario),
    INDEX idx_producto (id_producto),
    INDEX idx_fecha_agregado (fecha_agregado) -- <-- Recuperado de v1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: direcciones
-- Descripción: Direcciones de envío y facturación
-- =====================================================
CREATE TABLE direcciones (
    id_direccion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    nombre_destinatario VARCHAR(150) NOT NULL,
    tipo_envio ENUM('principal', 'secundario') DEFAULT 'secundario',
    calle VARCHAR(150) NOT NULL,
    numero VARCHAR(20) NOT NULL,
    colonia VARCHAR(100),
    ciudad VARCHAR(100) NOT NULL,
    estado VARCHAR(100) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    pais VARCHAR(100) DEFAULT 'Colombia',
    telefono VARCHAR(20),
    referencias TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_usuario (id_usuario),
    INDEX idx_tipo_envio (tipo_envio) -- <-- Recuperado de v1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: pedidos
-- Descripción: Pedidos realizados por clientes
-- =====================================================
CREATE TABLE pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    numero_pedido VARCHAR(50) NOT NULL UNIQUE,
    subtotal DECIMAL(10,2) NOT NULL,
    costo_envio DECIMAL(10,2) DEFAULT 0.00,
    descuento DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'transferencia', 'tarjeta', 'paypal', 'mercadopago') NOT NULL,
    estado_pedido ENUM('pendiente', 'confirmado', 'procesando', 'enviado', 'entregado', 'cancelado') DEFAULT 'pendiente',
    estado_pago ENUM('pendiente', 'pagado', 'rechazado') DEFAULT 'pendiente',
    id_direccion_envio INT,
    id_direccion_facturacion INT,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega_estimada DATE,
    fecha_entrega_real TIMESTAMP NULL,
    notas_pedido TEXT,
    tracking_number VARCHAR(100),
    
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    FOREIGN KEY (id_direccion_envio) REFERENCES direcciones(id_direccion) ON DELETE SET NULL,
    FOREIGN KEY (id_direccion_facturacion) REFERENCES direcciones(id_direccion) ON DELETE SET NULL,
    INDEX idx_usuario (id_usuario),
    INDEX idx_numero_pedido (numero_pedido),
    INDEX idx_estado_pedido (estado_pedido),
    INDEX idx_estado_pago (estado_pago), -- <-- Recuperado de v1
    INDEX idx_fecha_pedido (fecha_pedido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: detalle_pedido
-- Descripción: Productos incluidos en cada pedido
-- =====================================================
CREATE TABLE detalle_pedido (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    nombre_producto VARCHAR(200) NOT NULL COMMENT 'Guardado para histórico', -- <-- Recuperado de v1
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE RESTRICT,
    INDEX idx_pedido (id_pedido),
    INDEX idx_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: resenas
-- Descripción: Reseñas y calificaciones de productos
-- =====================================================
CREATE TABLE resenas (
    id_resena INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    calificacion INT NOT NULL CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha_resena TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('aprobada', 'pendiente', 'rechazada') DEFAULT 'pendiente',
    respuesta_admin TEXT,
    fecha_respuesta TIMESTAMP NULL,
    
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    UNIQUE KEY unique_usuario_producto (id_usuario, id_producto),
    INDEX idx_producto (id_producto),
    INDEX idx_usuario (id_usuario), -- <-- Recuperado de v1
    INDEX idx_estado (estado),
    INDEX idx_calificacion (calificacion) -- <-- Recuperado de v1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: cotizaciones
-- Descripción: Solicitudes de cotización personalizadas
-- =====================================================
CREATE TABLE cotizaciones (
    id_cotizacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_cliente VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    tipo_mueble VARCHAR(100) NOT NULL COMMENT 'Ej: Comedor, Sala, Escritorio',
    descripcion TEXT NOT NULL,
    material VARCHAR(200) COMMENT 'Material preferido',
    dimensiones VARCHAR(200) COMMENT 'Dimensiones deseadas',
    presupuesto_aprox DECIMAL(10,2) COMMENT 'Presupuesto aproximado del cliente',
    archivo_adjunto VARCHAR(255) COMMENT 'Imagen de referencia',
    estado ENUM('nueva', 'en_proceso', 'respondida', 'cerrada', 'rechazada') DEFAULT 'nueva',
    respuesta TEXT,
    monto_cotizado DECIMAL(10,2),
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta TIMESTAMP NULL,
    observaciones TEXT,
    
    INDEX idx_email (email),
    INDEX idx_estado (estado),
    INDEX idx_fecha_solicitud (fecha_solicitud)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: contacto
-- Descripción: Mensajes del formulario de contacto
-- =====================================================
CREATE TABLE contacto (
    id_contacto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    asunto VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    estado ENUM('nuevo', 'leido', 'respondido') DEFAULT 'nuevo',
    fecha_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta TIMESTAMP NULL,
    
    INDEX idx_estado (estado),
    INDEX idx_fecha_envio (fecha_envio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERTAR DATOS INICIALES
-- =====================================================

-- Roles del sistema (Datos de v2)
INSERT INTO roles (id_rol, nombre_rol, descripcion) VALUES
(1, 'admin', 'Administrador con acceso completo'),
(2, 'cliente', 'Cliente con acceso limitado');

-- Usuarios (Datos de v2)
-- Admin: admin@mdhijosdelrey.com / Admin123!
INSERT INTO usuarios (id_rol, nombre, apellido, email, password, telefono, estado, email_verificado) VALUES
(1, 'Administrador', 'Sistema', 'admin@mdhijosdelrey.com', 
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 '3001234567', 'activo', TRUE);

-- Clientes: cliente@prueba.com / Cliente123!
INSERT INTO usuarios (id_rol, nombre, apellido, email, password, telefono, estado, email_verificado) VALUES
(2, 'Juan', 'Pérez García', 'cliente@prueba.com', 
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 '3009876543', 'activo', TRUE),
(2, 'María', 'López Rodríguez', 'maria.lopez@email.com', 
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
 '3105551234', 'activo', TRUE);

-- Categorías (Datos de v2)
INSERT INTO categorias (nombre_categoria, slug, descripcion, estado, orden) VALUES
('Comedores', 'comedores', 'Mesas, sillas y conjuntos para comedor', 'activo', 1),
('Salas', 'salas', 'Sofás, mesas de centro y muebles de sala', 'activo', 2),
('Dormitorios', 'dormitorios', 'Camas, mesas de noche y muebles de dormitorio', 'activo', 3),
('Oficina', 'oficina', 'Escritorios, sillas y muebles de oficina', 'activo', 4),
('Poltronas', 'poltronas', 'Sillas individuales y butacas', 'activo', 5),
('Decoración', 'decoracion', 'Mesas auxiliares y elementos decorativos', 'activo', 6);

-- =====================================================
-- 18 PRODUCTOS REALES DEL CATÁLOGO (Datos de v2)
-- =====================================================

INSERT INTO productos (id_categoria, sku, nombre_producto, descripcion, precio, precio_rebajado, stock, imagen_principal, materiales, dimensiones, peso, tiempo_entrega, destacado, estado) VALUES

-- COMEDORES (6 productos)
(1, 'COM-001', 'Mesa de Comedor Rústica', 
 'Mesa de comedor en madera maciza con acabado natural. Perfecta para 6 personas con detalles artesanales únicos.', 
 1200000.00, NULL, 8, 'Mesa de Comedor Rústica.png', 'Madera de pino, Acabado natural', '180 x 90 x 75 cm', 65.5, 18, 'si', 'activo'),

(1, 'COM-002', 'Mesa de Centro Minimalista', 
 'Mesa de centro con diseño minimalista y acabado natural. Perfecta para espacios modernos.', 
 550000.00, NULL, 15, 'Mesa de Centro Minimalista.jpg', 'MDF enchapado, Con compartimento', '100 x 60 x 45 cm', 28.0, 10, 'no', 'activo'),

(1, 'COM-003', 'Escritorio Clásico', 
 'Escritorio ejecutivo con cajones laterales y organizadores integrados. Ideal para home office.', 
 950000.00, NULL, 14, 'Escritorio Clásico.jpg', 'Madera de cedro, 3 cajones', '120 x 60 x 75 cm', 32.0, 12, 'no', 'activo'),

(1, 'COM-004', 'Comedor Moderno 4 Puestos', 
 'Ideal para apartamentos y espacios contemporáneos. Combina vidrio y madera para un look ligero y moderno.', 
 2100000.00, NULL, 7, 'Comedor Moderno 4 Puestos.jpeg', 'Vidrio templado, Base de madera', '120 cm diámetro x 75 cm alto', 48.0, 20, 'si', 'activo'),

(1, 'COM-005', 'Juego de Sillas Modernas (4)', 
 'Juego de 4 sillas con respaldo ergonómico y estructura de madera maciza.', 
 980000.00, NULL, 24, 'Mesa de Comedor Rústica.png', 'Madera maciza, Tapizado premium', '45 x 50 x 85 cm', 6.5, 8, 'no', 'activo'),

(1, 'COM-006', 'Comedor Redondo 4 Puestos', 
 'Mesa redonda con base central y 4 sillas tapizadas a juego.', 
 1650000.00, NULL, 6, 'Mesa de Centro Minimalista.jpg', 'Madera, 4 sillas incluidas', '120 cm diámetro', 55.0, 20, 'no', 'activo'),

-- SALAS / SOFÁS (3 productos)
(2, 'SALA-001', 'Sofá Modular Gris', 
 'Sofá versátil de 3 puestos con tapicería en tela antifluidos y estructura de madera sostenible.', 
 2800000.00, NULL, 5, 'Sofá Modular Gris.jpg', 'Tela antifluidos, 3 módulos', '210 x 90 x 85 cm', 78.0, 15, 'si', 'activo'),

(2, 'SALA-002', 'Sofá Chesterfield Cuero', 
 'Un ícono del diseño. Sofá en cuero genuino con capitoneado profundo.', 
 4500000.00, NULL, 3, 'Sofá Modular Gris.jpg', 'Cuero genuino, Capitoneado', '200 x 90 x 80 cm', 95.0, 25, 'si', 'activo'),

(2, 'SALA-003', 'Sofá Cama Multifuncional', 
 'Sofá cama de 2 puestos que se convierte en cama doble con sistema desplegable.', 
 1950000.00, NULL, 10, 'Comedor Moderno 4 Puestos.jpeg', 'Multifuncional, 2 en 1', '180 x 90 x 85 cm', 68.0, 18, 'no', 'activo'),

-- DORMITORIOS (3 productos)
(3, 'DORM-001', 'Juego de Habitación Premium', 
 'Juego completo: cama King size, 2 mesas de noche y cómoda. Madera de cedro con acabado en laca brillante.', 
 4800000.00, NULL, 3, 'Cama King Size Lujo.png', 'Cedro, King size, 4 piezas', '200 x 200 x 120 cm', 145.0, 25, 'si', 'activo'),

(3, 'DORM-002', 'Cama Individual Juvenil', 
 'Cama individual con cajones inferiores para almacenamiento extra.', 
 850000.00, NULL, 12, 'Cama King Size Lujo.png', 'Pino, Con cajones', '100 x 200 x 85 cm', 45.0, 12, 'no', 'activo'),

(3, 'DORM-003', 'Cómoda 5 Cajones', 
 'Cómoda vertical con 5 cajones amplios, rieles metálicos y manijas modernas.', 
 679000.00, 599000.00, 10, 'Cama King Size Lujo.png', 'Madera pino, Metal', '80 x 45 x 120 cm', 45.0, 15, 'no', 'activo'),

-- OFICINA (2 productos)
(4, 'OFI-001', 'Escritorio Home Office', 
 'Escritorio para trabajo en casa con cajón lateral y organizador de cables.', 
 449000.00, NULL, 14, 'Escritorio Clásico.jpg', 'MDF, Metal', '120 x 60 x 75 cm', 32.0, 10, 'si', 'activo'),

(4, 'OFI-002', 'Biblioteca Clásica', 
 'Estantería de 5 niveles en madera de cedro con acabado vintage.', 
 1100000.00, NULL, 8, 'Escritorio Clásico.jpg', '5 niveles, Cedro', '180 x 80 x 30 cm', 42.0, 16, 'no', 'activo'),

-- POLTRONAS (3 productos)
(5, 'POL-001', 'Poltrona Reclinable Luxury', 
 'Poltrona con mecanismo reclinable, tapizada en cuero sintético de alta calidad.', 
 1350000.00, NULL, 6, 'Mesa de Comedor Rústica.png', 'Reclinable, Cuero sintético', '85 x 90 x 95 cm', 35.0, 14, 'si', 'activo'),

(5, 'POL-002', 'Poltrona Giratoria Moderna', 
 'Poltrona giratoria 360° con base de acero y tapizado ergonómico.', 
 980000.00, NULL, 10, 'Mesa de Comedor Rústica.png', 'Giratoria, Base de acero', '60 x 60 x 110 cm', 15.5, 11, 'no', 'activo'),

(5, 'POL-003', 'Poltrona Vintage con Otomana', 
 'Conjunto vintage de poltrona y otomana tapizados en terciopelo suave.', 
 1580000.00, NULL, 5, 'Comedor Moderno 4 Puestos.jpeg', 'Vintage, Con otomana', '80 x 85 x 95 cm', 28.0, 17, 'no', 'activo'),

-- DECORACIÓN (1 producto)
(6, 'DECO-001', 'Mesa Auxiliar Vintage', 
 'Mesa auxiliar redonda con diseño vintage y patas torneadas.', 
 380000.00, NULL, 12, 'Mesa de Centro Minimalista.jpg', 'Vintage, Redonda', '50 x 50 x 60 cm', 6.8, 7, 'no', 'activo');

-- Direcciones (Datos de v2)
INSERT INTO direcciones (id_usuario, nombre_destinatario, tipo_envio, calle, numero, colonia, ciudad, estado, codigo_postal, pais, telefono) VALUES
(2, 'Juan Pérez García', 'principal', 'Calle 50', '25-30', 'El Poblado', 'Medellín', 'Antioquia', '050021', 'Colombia', '3009876543'),
(2, 'Juan Pérez García', 'secundario', 'Carrera 43A', '10-50', 'Laureles', 'Medellín', 'Antioquia', '050010', 'Colombia', '3009876543');

-- Reseñas (Datos de v2)
INSERT INTO resenas (id_producto, id_usuario, calificacion, comentario, estado) VALUES
(1, 2, 5, 'Excelente mesa, muy resistente y el acabado es de alta calidad.', 'aprobada'),
(7, 2, 5, 'El sofá es muy cómodo, perfecto para mi sala.', 'aprobada'),
(10, 3, 4, 'La cama es hermosa, aunque el tiempo de entrega fue un poco largo.', 'aprobada');

-- Cotizaciones (Datos de v1, ya que v2 no tenía)
INSERT INTO cotizaciones (nombre_cliente, email, telefono, tipo_mueble, descripcion, material, dimensiones, presupuesto_aprox, estado) VALUES
('Carlos Martínez', 'carlos.martinez@email.com', '3201234567', 'Biblioteca a medida', 
 'Necesito una biblioteca que cubra toda la pared del estudio, con puertas de vidrio en la parte inferior y estantes abiertos arriba.', 
 'Madera nogal', '4.50 x 2.50 metros', 3500000.00, 'nueva'),
('Ana Rodríguez', 'ana.rodriguez@email.com', '3159876543', 'Mesa de comedor', 
 'Busco una mesa de comedor extensible para 8-10 personas con sillas tapizadas en cuero.', 
 'Madera maciza', '2.00 x 1.00 metros (extensible)', 2800000.00, 'nueva');

-- =====================================================
-- TRIGGERS Y PROCEDIMIENTOS ALMACENADOS (Recuperados de v1)
-- =====================================================

DELIMITER //

-- Trigger: Actualizar fecha_actualizacion en productos
CREATE TRIGGER before_producto_update
BEFORE UPDATE ON productos
FOR EACH ROW
BEGIN
    SET NEW.fecha_actualizacion = CURRENT_TIMESTAMP;
END//

-- Procedimiento: Obtener resumen de ventas por período
CREATE PROCEDURE sp_resumen_ventas(
    IN fecha_inicio DATE,
    IN fecha_fin DATE
)
BEGIN
    SELECT 
        DATE(p.fecha_pedido) as fecha,
        COUNT(DISTINCT p.id_pedido) as total_pedidos,
        COUNT(DISTINCT p.id_usuario) as total_clientes,
        SUM(p.total) as ventas_totales,
        AVG(p.total) as ticket_promedio
    FROM pedidos p
    WHERE p.fecha_pedido BETWEEN fecha_inicio AND fecha_fin
        AND p.estado_pedido NOT IN ('cancelado')
    GROUP BY DATE(p.fecha_pedido)
    ORDER BY fecha DESC;
END//

-- Procedimiento: Productos más vendidos
CREATE PROCEDURE sp_productos_mas_vendidos(
    IN limite INT
)
BEGIN
    SELECT 
        p.id_producto,
        p.nombre_producto,
        p.sku,
        c.nombre_categoria,
        SUM(dp.cantidad) as total_vendido,
        SUM(dp.subtotal) as ingresos_totales
    FROM detalle_pedido dp
    JOIN productos p ON dp.id_producto = p.id_producto
    JOIN categorias c ON p.id_categoria = c.id_categoria
    JOIN pedidos ped ON dp.id_pedido = ped.id_pedido
    WHERE ped.estado_pedido NOT IN ('cancelado')
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT limite;
END//

-- Procedimiento: Verificar y actualizar stock
CREATE PROCEDURE sp_verificar_stock(
    IN p_id_producto INT,
    IN p_cantidad INT,
    OUT p_disponible BOOLEAN
)
BEGIN
    DECLARE stock_actual INT;
    
    SELECT stock INTO stock_actual
    FROM productos
    WHERE id_producto = p_id_producto;
    
    IF stock_actual >= p_cantidad THEN
        SET p_disponible = TRUE;
    ELSE
        SET p_disponible = FALSE;
    END IF;
END//

DELIMITER ;

-- =====================================================
-- VISTAS ÚTILES (Recuperadas de v1)
-- =====================================================

-- Vista: Productos con información completa
CREATE VIEW v_productos_completos AS
SELECT 
    p.id_producto,
    p.sku,
    p.nombre_producto,
    p.descripcion,
    p.precio,
    p.precio_rebajado,
    IFNULL(p.precio_rebajado, p.precio) as precio_final,
    p.stock,
    p.imagen_principal,
    p.materiales,
    p.dimensiones,
    p.peso,
    p.tiempo_entrega,
    p.destacado,
    p.estado,
    c.id_categoria,
    c.nombre_categoria,
    c.slug as categoria_slug,
    IFNULL(AVG(r.calificacion), 0) as calificacion_promedio,
    COUNT(DISTINCT r.id_resena) as total_resenas
FROM productos p
JOIN categorias c ON p.id_categoria = c.id_categoria
LEFT JOIN resenas r ON p.id_producto = r.id_producto AND r.estado = 'aprobada'
GROUP BY p.id_producto;

-- Vista: Pedidos con información de cliente
CREATE VIEW v_pedidos_completos AS
SELECT 
    p.id_pedido,
    p.numero_pedido,
    p.subtotal,
    p.costo_envio,
    p.total,
    p.metodo_pago,
    p.estado_pedido,
    p.estado_pago,
    p.fecha_pedido,
    p.fecha_entrega_estimada,
    u.id_usuario,
    u.nombre,
    u.apellido,
    u.email,
    u.telefono,
    COUNT(dp.id_detalle) as total_items,
    SUM(dp.cantidad) as total_productos
FROM pedidos p
JOIN usuarios u ON p.id_usuario = u.id_usuario
LEFT JOIN detalle_pedido dp ON p.id_pedido = dp.id_pedido
GROUP BY p.id_pedido;

-- =====================================================
-- ÍNDICES ADICIONALES PARA OPTIMIZACIÓN (Recuperados de v1)
-- =====================================================

-- Índice compuesto para búsquedas de productos
CREATE INDEX idx_productos_busqueda ON productos(estado, destacado, id_categoria);

-- Índice para reportes de ventas
CREATE INDEX idx_pedidos_reportes ON pedidos(fecha_pedido, estado_pedido, total);

-- Índice para carrito de usuario
CREATE INDEX idx_carrito_usuario_fecha ON carrito(id_usuario, fecha_agregado);

-- =====================================================
-- COMENTARIOS FINALES Y VERIFICACIÓN
-- =====================================================

/*
VERIFICACIÓN POST-INSTALACIÓN:

1. Contar productos (debe ser 18):
   SELECT COUNT(*) FROM productos;

2. Ver productos por categoría:
   SELECT c.nombre_categoria, COUNT(p.id_producto) as total
   FROM categorias c
   LEFT JOIN productos p ON c.id_categoria = p.id_categoria
   GROUP BY c.id_categoria;

3. Verificar creación de tablas:
   SHOW TABLES;

4. Verificar relaciones:
   SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE 
   FROM information_schema.TABLE_CONSTRAINTS 
   WHERE TABLE_SCHEMA = 'md_hijos_del_rey';

5. Probar credenciales:
   Admin: admin@mdhijos_del_rey.com / Admin123!
   Cliente: cliente@prueba.com / Cliente123!
*/