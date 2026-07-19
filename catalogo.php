<?php
// ==============================================================================
// catalogo.php - Catálogo Público de Productos y Pre-Cotización (Mobile-First)
// ==============================================================================

require_once __DIR__ . '/config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    if (!$conn) {
        die("Error al conectar con la base de datos.");
    }
    
    // Obtener catálogo de productos
    $stmt = $conn->query("SELECT id, nombre, tipo, descripcion, precio_sugerido, stock FROM productos ORDER BY tipo ASC, nombre ASC");
    $productos = $stmt->fetchAll();
} catch (Exception $e) {
    die("Error al cargar productos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Productos | Domótica & Electricidad</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Font - Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #3b82f6;      /* Azul moderno */
            --primary-hover: #2563eb;
            --success-color: #10b981;      /* Verde esmeralda */
            --bg-gradient-start: #f8fafc;  /* Slate 50 */
            --bg-gradient-end: #f1f5f9;    /* Slate 100 */
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            --badge-indigo: rgba(99, 102, 241, 0.15);
            --text-indigo: #4f46e5;
            --badge-slate: rgba(100, 116, 139, 0.1);
            --text-slate: #475569;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            min-height: 100vh;
            color: #1e293b;
            display: flex;
            flex-direction: column;
            padding-bottom: 5rem; /* Margen inferior para que el botón flotante no tape contenido */
        }

        .navbar-custom {
            background-color: #ffffff;
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .header-title {
            font-weight: 800;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        /* Estilo de filtros en tabs */
        .filter-nav {
            background-color: #ffffff;
            padding: 0.375rem;
            border-radius: 50rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            border: 1px solid rgba(226, 232, 240, 0.8);
            display: inline-flex;
            width: 100%;
            justify-content: space-between;
        }

        .filter-tab {
            font-size: 0.9rem;
            font-weight: 600;
            color: #64748b;
            border: none;
            background: transparent;
            padding: 0.625rem 1.25rem;
            border-radius: 50rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            flex-grow: 1;
            text-align: center;
        }

        .filter-tab.active {
            background-color: var(--primary-color);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.25);
        }

        /* Tarjeta de producto */
        .product-card {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08);
        }

        .product-type-badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.35rem 0.75rem;
            border-radius: 50rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-domotica {
            background-color: var(--badge-indigo);
            color: var(--text-indigo);
        }

        .badge-tradicional {
            background-color: var(--badge-slate);
            color: var(--text-slate);
        }

        .product-price {
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
        }

        .btn-add-cart {
            border-radius: 50rem;
            font-weight: 600;
            padding: 0.6rem 1.25rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .stock-badge {
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Botón flotante del carrito */
        .floating-cart-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: #ffffff;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.4);
            z-index: 1040;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .floating-cart-btn:hover {
            background-color: var(--primary-hover);
            transform: scale(1.08);
            box-shadow: 0 12px 28px rgba(59, 130, 246, 0.5);
            color: #ffffff;
        }

        .floating-cart-btn:active {
            transform: scale(0.95);
        }

        .cart-badge-count {
            position: absolute;
            top: -4px;
            right: -4px;
            background-color: #ef4444; /* Rojo vibrante */
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 50rem;
            min-width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid #ffffff;
            transition: transform 0.3s ease;
        }

        /* Animación de vibración */
        @keyframes jiggle {
            0% { transform: scale(1); }
            10% { transform: scale(0.9) rotate(-3deg); }
            20% { transform: scale(0.9) rotate(-3deg); }
            30% { transform: scale(1.1) rotate(3deg); }
            40% { transform: scale(1.1) rotate(-3deg); }
            50% { transform: scale(1.1) rotate(3deg); }
            60% { transform: scale(1.1) rotate(-3deg); }
            70% { transform: scale(1.1) rotate(3deg); }
            80% { transform: scale(1.1) rotate(-3deg); }
            90% { transform: scale(1.1) rotate(3deg); }
            100% { transform: scale(1) rotate(0); }
        }

        .jiggle {
            animation: jiggle 0.6s ease;
        }

        /* Animación Fade In */
        .fade-in {
            animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(10px);
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Estilos del panel lateral (Offcanvas) */
        .offcanvas-custom {
            width: 420px !important;
            border-top-left-radius: 1.5rem;
            border-bottom-left-radius: 1.5rem;
            box-shadow: -10px 0 30px rgba(0,0,0,0.05);
        }

        @media (max-width: 575.98px) {
            .offcanvas-custom {
                width: 100% !important;
                border-top-left-radius: 0;
                border-bottom-left-radius: 0;
            }
            .floating-cart-btn {
                bottom: 1.5rem;
                right: 1.5rem;
                width: 56px;
                height: 56px;
                font-size: 1.4rem;
            }
        }

        /* Items del Carrito */
        .cart-item-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .cart-item-row:last-child {
            border-bottom: none;
        }

        .cart-qty-btn {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: bold;
            transition: all 0.2s ease;
        }

        .cart-qty-btn:hover {
            background-color: #f1f5f9;
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .cart-qty-val {
            font-size: 0.95rem;
            font-weight: 600;
            width: 24px;
            text-align: center;
        }

        .btn-delete-item {
            color: #ef4444;
            background: transparent;
            border: none;
            padding: 0.25rem 0.5rem;
            font-size: 1.1rem;
            transition: color 0.2s ease;
        }

        .btn-delete-item:hover {
            color: #b91c1c;
        }

        /* Banner de Enlace */
        .nav-link-custom {
            font-weight: 600;
            color: #64748b;
            font-size: 0.95rem;
            transition: color 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link-custom:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>

    <!-- MENÚ SUPERIOR / NAVBAR -->
    <nav class="navbar navbar-expand navbar-custom py-3 mb-4">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="#">
                <i class="bi bi-lightning-charge-fill text-warning fs-4"></i>
                <span class="fw-bold text-dark fs-5">Domótica & Electricidad</span>
            </a>
            <div class="ms-auto">
                <a href="buscar.php" class="nav-link-custom">
                    <i class="bi bi-search"></i> Consultar Orden
                </a>
            </div>
        </div>
    </nav>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="container px-3">
        
        <div class="text-center mb-4">
            <h2 class="header-title mb-1">Catálogo de Productos & Servicios</h2>
            <p class="text-muted">Seleccione los elementos para armar su propuesta de cotización</p>
        </div>

        <!-- FILTROS (TABS) -->
        <div class="text-center mb-5">
            <div class="filter-nav w-100 max-width-md mx-auto" style="max-width: 550px;">
                <button class="filter-tab active" data-filter="all">Todos</button>
                <button class="filter-tab" data-filter="domotica">Domótica & Sensores</button>
                <button class="filter-tab" data-filter="tradicional">Tradicional & Eléctrico</button>
            </div>
        </div>

        <!-- REJILLA DE PRODUCTOS -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="productsGrid">
            <?php foreach ($productos as $p): 
                $isDomotica = $p['tipo'] === 'domotica';
                $tipoClase = $isDomotica ? 'badge-domotica' : 'badge-tradicional';
                $tipoEtiqueta = $isDomotica ? 'Domótica' : 'Tradicional';
                $tieneStock = $p['stock'] > 0;
            ?>
                <div class="col product-card-item fade-in" data-tipo="<?= $p['tipo'] ?>">
                    <div class="product-card p-3">
                        <!-- Cabecera de Tarjeta -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="product-type-badge <?= $tipoClase ?>">
                                <?= $tipoEtiqueta ?>
                            </span>
                            <?php if ($tieneStock): ?>
                                <span class="badge bg-success-subtle text-success stock-badge px-2 py-1 rounded">
                                    Disponible
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger stock-badge px-2 py-1 rounded">
                                    Agotado
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Cuerpo de Tarjeta -->
                        <div class="flex-grow-1 mb-3">
                            <h6 class="fw-bold text-dark mb-2"><?= htmlspecialchars($p['nombre']) ?></h6>
                            <p class="text-muted small mb-0" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; height: 3.5rem;">
                                <?= htmlspecialchars($p['descripcion'] ?? 'Sin descripción disponible.') ?>
                            </p>
                        </div>
                        
                        <!-- Pie de Tarjeta -->
                        <div class="border-top pt-3 d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted d-block fs-8">Precio sug.</small>
                                <span class="product-price">$<?= number_format($p['precio_sugerido'], 2, '.', '') ?></span>
                            </div>
                            
                            <button class="btn btn-primary btn-add-cart" 
                                    data-id="<?= $p['id'] ?>" 
                                    data-nombre="<?= htmlspecialchars($p['nombre']) ?>" 
                                    data-precio="<?= $p['precio_sugerido'] ?>"
                                    <?= !$tieneStock ? 'disabled' : '' ?>>
                                <i class="bi bi-cart-plus-fill"></i> Agregar
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <!-- BOTÓN FLOTANTE DEL CARRITO -->
    <button class="floating-cart-btn" id="floatingCartBtn" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-controls="cartOffcanvas">
        <i class="bi bi-cart3"></i>
        <span class="cart-badge-count d-none" id="cartBadgeCount">0</span>
    </button>

    <!-- PANEL LATERAL DE COTIZACIÓN (OFFCANVAS) -->
    <div class="offcanvas offcanvas-end offcanvas-custom" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartOffcanvasLabel">
        <div class="offcanvas-header border-bottom py-3">
            <h5 class="offcanvas-title fw-bold" id="cartOffcanvasLabel">
                <i class="bi bi-cart3 text-primary"></i> Propuesta de Cotización
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        
        <div class="offcanvas-body d-flex flex-column justify-content-between p-4">
            
            <!-- Lista de items agregados -->
            <div id="cartItemsContainer" class="flex-grow-1 overflow-y-auto mb-3" style="max-height: 60vh;">
                <!-- Cargado por JS -->
            </div>

            <!-- Resumen y Acciones -->
            <div class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted fw-bold">Total Estimado:</span>
                    <span id="cartTotal" class="fw-bold fs-4 text-primary">$0.00</span>
                </div>
                
                <div class="row g-2">
                    <div class="col-6">
                        <button id="clearCartBtn" class="btn btn-outline-danger w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-1">
                            <i class="bi bi-trash3"></i> Vaciar
                        </button>
                    </div>
                    <div class="col-6">
                        <button id="checkoutBtn" class="btn btn-success w-100 py-2.5 fw-bold d-flex align-items-center justify-content-center gap-1">
                            <i class="bi bi-check-circle"></i> Cotizar
                        </button>
                    </div>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Lógica del Carrito y Filtros -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // ==============================================================================
            // FILTRADO DE PRODUCTOS
            // ==============================================================================
            const filterTabs = document.querySelectorAll('.filter-tab');
            const productItems = document.querySelectorAll('.product-card-item');

            filterTabs.forEach(tab => {
                tab.addEventListener('click', (e) => {
                    e.preventDefault();
                    filterTabs.forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');

                    const filterType = tab.dataset.filter; // 'all', 'domotica', 'tradicional'

                    productItems.forEach(item => {
                        if (filterType === 'all' || item.dataset.tipo === filterType) {
                            item.classList.remove('d-none');
                            item.classList.add('fade-in');
                        } else {
                            item.classList.add('d-none');
                            item.classList.remove('fade-in');
                        }
                    });
                });
            });

            // ==============================================================================
            // LOGICA DEL CARRITO EN SESSION STORAGE
            // ==============================================================================
            let cart = [];

            // Cargar carrito existente de sessionStorage
            const storedCart = sessionStorage.getItem('cotizacion_cart');
            if (storedCart) {
                try {
                    cart = JSON.parse(storedCart);
                } catch (e) {
                    cart = [];
                }
            }

            // Elementos del DOM del carrito
            const floatingCartBtn = document.getElementById('floatingCartBtn');
            const cartBadgeCount = document.getElementById('cartBadgeCount');
            const cartItemsContainer = document.getElementById('cartItemsContainer');
            const cartTotal = document.getElementById('cartTotal');
            const clearCartBtn = document.getElementById('clearCartBtn');
            const checkoutBtn = document.getElementById('checkoutBtn');

            // Actualiza visualmente el carrito entero
            function updateCartUI() {
                // 1. Contador del botón flotante
                const totalItems = cart.reduce((sum, item) => sum + item.cantidad, 0);
                if (totalItems > 0) {
                    cartBadgeCount.textContent = totalItems;
                    cartBadgeCount.classList.remove('d-none');
                } else {
                    cartBadgeCount.classList.add('d-none');
                }

                // 2. Contenedor de items en el offcanvas
                cartItemsContainer.innerHTML = '';
                if (cart.length === 0) {
                    cartItemsContainer.innerHTML = `
                        <div class="text-center text-muted py-5 my-auto">
                            <i class="bi bi-cart-x fs-1 d-block mb-3 text-secondary" style="opacity: 0.5;"></i>
                            <p class="fw-semibold mb-1">Tu carrito de cotización está vacío</p>
                            <small class="fs-7 text-muted">Agrega productos del catálogo para comenzar.</small>
                        </div>
                    `;
                    cartTotal.textContent = '$0.00';
                    clearCartBtn.disabled = true;
                    checkoutBtn.disabled = true;
                    return;
                }

                clearCartBtn.disabled = false;
                checkoutBtn.disabled = false;

                let grandTotal = 0;

                cart.forEach(item => {
                    const itemSubtotal = item.precio * item.cantidad;
                    grandTotal += itemSubtotal;

                    const itemHtml = `
                        <div class="cart-item-row" data-id="${item.id}">
                            <div class="me-2" style="max-width: 60%;">
                                <div class="fw-semibold text-dark text-truncate small" title="${escapeHtml(item.nombre)}">
                                    ${escapeHtml(item.nombre)}
                                </div>
                                <small class="text-muted d-block fs-8">
                                    $${parseFloat(item.precio).toFixed(2)} c/u &bull; <strong class="text-primary">$${itemSubtotal.toFixed(2)}</strong>
                                </small>
                            </div>
                            
                            <div class="d-flex align-items-center gap-2">
                                <div class="d-flex align-items-center bg-light rounded-pill p-1 border">
                                    <button class="cart-qty-btn qty-minus" data-id="${item.id}">&minus;</button>
                                    <span class="cart-qty-val">${item.cantidad}</span>
                                    <button class="cart-qty-btn qty-plus" data-id="${item.id}">&plus;</button>
                                </div>
                                
                                <button class="btn-delete-item" data-id="${item.id}" title="Eliminar artículo">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    cartItemsContainer.insertAdjacentHTML('beforeend', itemHtml);
                });

                cartTotal.textContent = `$${grandTotal.toFixed(2)}`;
            }

            // Guarda el estado del carrito en sessionStorage
            function saveCart() {
                sessionStorage.setItem('cotizacion_cart', JSON.stringify(cart));
                updateCartUI();
            }

            // Anima el botón flotante del carrito
            function triggerCartJiggle() {
                floatingCartBtn.classList.remove('jiggle');
                // Forzar reflujo de animación
                void floatingCartBtn.offsetWidth;
                floatingCartBtn.classList.add('jiggle');
            }

            // Escuchar clicks de agregar en la cuadrícula de productos
            document.querySelectorAll('.btn-add-cart').forEach(btn => {
                btn.addEventListener('click', () => {
                    const id = btn.dataset.id;
                    const nombre = btn.dataset.nombre;
                    const precio = parseFloat(btn.dataset.precio);

                    // Buscar si ya está en el carrito
                    const existingItem = cart.find(item => item.id === id);
                    if (existingItem) {
                        existingItem.cantidad += 1;
                    } else {
                        cart.push({
                            id: id,
                            nombre: nombre,
                            precio: precio,
                            cantidad: 1
                        });
                    }

                    saveCart();
                    triggerCartJiggle();

                    // Animación de feedback temporal en el botón
                    const origHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check-lg"></i> ¡Agregado!';
                    btn.classList.replace('btn-primary', 'btn-success');
                    btn.disabled = true;

                    setTimeout(() => {
                        btn.innerHTML = origHtml;
                        btn.classList.replace('btn-success', 'btn-primary');
                        btn.disabled = false;
                    }, 1200);
                });
            });

            // Escuchar clicks para modificar cantidades o borrar ítems
            cartItemsContainer.addEventListener('click', (e) => {
                const target = e.target;
                
                // Botón Menos (-)
                if (target.classList.contains('qty-minus') || target.closest('.qty-minus')) {
                    const id = target.dataset.id || target.closest('.qty-minus').dataset.id;
                    const item = cart.find(item => item.id === id);
                    if (item) {
                        item.cantidad -= 1;
                        if (item.cantidad <= 0) {
                            cart = cart.filter(item => item.id !== id);
                        }
                        saveCart();
                    }
                }
                
                // Botón Más (+)
                if (target.classList.contains('qty-plus') || target.closest('.qty-plus')) {
                    const id = target.dataset.id || target.closest('.qty-plus').dataset.id;
                    const item = cart.find(item => item.id === id);
                    if (item) {
                        item.cantidad += 1;
                        saveCart();
                    }
                }

                // Botón Eliminar
                if (target.classList.contains('btn-delete-item') || target.closest('.btn-delete-item')) {
                    const id = target.dataset.id || target.closest('.btn-delete-item').dataset.id;
                    cart = cart.filter(item => item.id !== id);
                    saveCart();
                }
            });

            // Botón de Vaciar Carrito
            clearCartBtn.addEventListener('click', () => {
                if (confirm('¿Estás seguro de que deseas vaciar todos los artículos de esta cotización?')) {
                    cart = [];
                    saveCart();
                }
            });

            // Botón de Cotizar
            checkoutBtn.addEventListener('click', () => {
                window.location.href = 'cotizar.php';
            });

            // Inicializar la interfaz al cargar
            updateCartUI();

            // Función auxiliar para escapar texto HTML y evitar XSS
            function escapeHtml(text) {
                if (!text) return '';
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.replace(/[&<>"']/g, function(m) { return map[m]; });
            }
        });
    </script>
</body>
</html>
