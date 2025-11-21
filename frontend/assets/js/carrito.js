/**
 * CARRITO DE COMPRAS - M&D Hijos Del Rey
 * Archivo: frontend/assets/js/carrito.js
 */

// ========================================
// 1. CONFIGURACIÓN
// ========================================

// Usar configuración centralizada si existe, si no usar valores por defecto
const CARRITO_CONFIG = typeof APP_CONFIG !== 'undefined' ? {
    API_BASE_URL: APP_CONFIG.API_BASE_URL,
    IMAGEN_BASE_URL: APP_CONFIG.IMAGEN_BASE_URL,
    IMAGEN_PLACEHOLDER: APP_CONFIG.IMAGEN_PLACEHOLDER
} : {
    API_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/api',
    IMAGEN_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/uploads/productos',
    IMAGEN_PLACEHOLDER: 'assets/imagenes/productos/placeholder.jpg'
};

// ========================================
// 2. INICIALIZACIÓN
// ========================================

document.addEventListener('DOMContentLoaded', () => {
    console.log('🛒 Iniciando carrito de compras');
    mostrarCarrito();
    configurarEventListeners();
});

// ========================================
// 3. MOSTRAR CARRITO
// ========================================

function mostrarCarrito() {
    const contenedor = document.getElementById('cart-items');
    const totalEl = document.getElementById('cart-total');
    const subtotalEl = document.getElementById('subtotal');
    const cartEmpty = document.getElementById('cart-empty-message');
    const cartContent = document.getElementById('cart-content');
    
    if (!contenedor) return;
    
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    
    // Si el carrito está vacío
    if (carrito.length === 0) {
        if (cartEmpty) cartEmpty.style.display = 'block';
        if (cartContent) cartContent.style.display = 'none';
        return;
    }
    
    // Mostrar contenido del carrito
    if (cartEmpty) cartEmpty.style.display = 'none';
    if (cartContent) cartContent.style.display = 'block';
    
    // Renderizar items
    contenedor.innerHTML = carrito.map((item, index) => crearItemCarrito(item, index)).join('');
    
    // Calcular totales
    const total = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);
    
    if (subtotalEl) subtotalEl.textContent = `$${total.toLocaleString('es-CO')}`;
    if (totalEl) totalEl.textContent = `$${total.toLocaleString('es-CO')}`;
}

function crearItemCarrito(item, index) {
    // Usar imagen_url si está disponible (viene del backend), sino construir la URL
    const imagen = item.imagen_url || (item.imagen_principal 
        ? `${CARRITO_CONFIG.IMAGEN_BASE_URL}/${item.imagen_principal}`
        : CARRITO_CONFIG.IMAGEN_PLACEHOLDER);
    
    const subtotal = item.precio * item.cantidad;
    
    return `
        <div class="cart-item">
            <div class="cart-item-image">
                <img src="${imagen}" alt="${item.nombre_producto}">
            </div>
            <div class="cart-item-info">
                <h4>${item.nombre_producto}</h4>
                <p class="cart-item-price">$${item.precio.toLocaleString('es-CO')}</p>
            </div>
            <div class="cart-item-quantity">
                <button onclick="cambiarCantidad(${index}, ${item.cantidad - 1})" class="qty-btn" ${item.cantidad <= 1 ? 'disabled' : ''}>
                    <i class="fas fa-minus"></i>
                </button>
                <input type="number" 
                       value="${item.cantidad}" 
                       min="1" 
                       max="${item.stock}"
                       onchange="cambiarCantidad(${index}, this.value)"
                       class="qty-input">
                <button onclick="cambiarCantidad(${index}, ${item.cantidad + 1})" class="qty-btn" ${item.cantidad >= item.stock ? 'disabled' : ''}>
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div class="cart-item-subtotal">
                <p>$${subtotal.toLocaleString('es-CO')}</p>
            </div>
            <div class="cart-item-remove">
                <button onclick="eliminarProducto(${index})" class="btn-remove">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `;
}

// ========================================
// 4. OPERACIONES DEL CARRITO
// ========================================

function cambiarCantidad(index, nuevaCantidad) {
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    
    nuevaCantidad = parseInt(nuevaCantidad);
    
    if (isNaN(nuevaCantidad) || nuevaCantidad < 1) {
        nuevaCantidad = 1;
    }
    
    if (nuevaCantidad > carrito[index].stock) {
        alert(`Solo hay ${carrito[index].stock} unidades disponibles`);
        nuevaCantidad = carrito[index].stock;
    }
    
    carrito[index].cantidad = nuevaCantidad;
    localStorage.setItem('carrito', JSON.stringify(carrito));
    mostrarCarrito();
}

function eliminarProducto(index) {
    if (!confirm('¿Estás seguro de eliminar este producto?')) return;
    
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    carrito.splice(index, 1);
    localStorage.setItem('carrito', JSON.stringify(carrito));
    mostrarCarrito();
    
    // Actualizar contador en el header
    actualizarContadorCarrito();
}

function vaciarCarrito() {
    if (!confirm('¿Estás seguro de vaciar todo el carrito?')) return;
    
    localStorage.removeItem('carrito');
    mostrarCarrito();
    actualizarContadorCarrito();
}

function actualizarContadorCarrito() {
    const carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    const totalItems = carrito.reduce((total, item) => total + item.cantidad, 0);
    
    const carritoIcon = document.querySelector('.user-actions a[href="carrito.html"]');
    if (carritoIcon) {
        const badgeExistente = carritoIcon.querySelector('.cart-badge');
        if (badgeExistente) badgeExistente.remove();
        
        if (totalItems > 0) {
            const badge = document.createElement('span');
            badge.className = 'cart-badge';
            badge.textContent = totalItems;
            carritoIcon.appendChild(badge);
        }
    }
}

// ========================================
// 5. CHECKOUT
// ========================================

function procederAlPago() {
    const carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    
    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }
    
    // Verificar si el usuario está logueado
    const usuario = JSON.parse(localStorage.getItem('usuario')) || null;
    
    if (!usuario) {
        alert('Debes iniciar sesión para continuar con la compra');
        window.location.href = 'login.html?redirect=carrito.html';
        return;
    }
    
    // Aquí se implementará la lógica de checkout en la siguiente fase
    alert('Funcionalidad de pago en desarrollo. Próximamente disponible.');
}

function aplicarCupon() {
    const codigoCupon = document.getElementById('coupon-code').value.trim();
    
    if (!codigoCupon) {
        alert('Ingresa un código de cupón');
        return;
    }
    
    // Aquí se implementará la validación de cupones con el backend
    alert('Funcionalidad de cupones en desarrollo');
}

// ========================================
// 6. EVENT LISTENERS
// ========================================

function configurarEventListeners() {
    // Botón de vaciar carrito (si existe)
    const btnVaciar = document.getElementById('btn-vaciar-carrito');
    if (btnVaciar) {
        btnVaciar.addEventListener('click', vaciarCarrito);
    }
}

// ========================================
// 7. EXPORTAR FUNCIONES GLOBALES
// ========================================

window.cambiarCantidad = cambiarCantidad;
window.eliminarProducto = eliminarProducto;
window.procederAlPago = procederAlPago;
window.aplicarCupon = aplicarCupon;
window.vaciarCarrito = vaciarCarrito;