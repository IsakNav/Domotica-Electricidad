<?php
// ==============================================================================
// buscar.php - Consulta Pública de Proyectos (Mobile-First)
// ==============================================================================

// 1. PROCESAMIENTO DE PETICIÓN AJAX (CONTROLADOR)
if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
    header('Content-Type: application/json; charset=utf-8');
    
    $response = ['success' => false, 'message' => ''];
    $dni = isset($_GET['dni']) ? trim($_GET['dni']) : '';
    
    if (empty($dni) || !preg_match('/^\d{8}$/', $dni)) {
        $response['message'] = 'Por favor, ingrese un DNI válido (exactamente 8 dígitos numéricos).';
        echo json_encode($response);
        exit;
    }
    
    require_once __DIR__ . '/config/database.php';
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (!$conn) {
            $response['message'] = 'Error de conexión con la base de datos.';
            echo json_encode($response);
            exit;
        }
        
        // Consultar el cliente y su proyecto más reciente
        $sql = "SELECT 
                    p.id AS proyecto_id,
                    p.estado,
                    c.nombre AS cliente_nombre,
                    t.nombre AS tecnico_nombre
                FROM proyectos p
                INNER JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN tecnicos t ON p.tecnico_id = t.id
                WHERE c.dni = :dni
                ORDER BY p.created_at DESC
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([':dni' => $dni]);
        $proyecto = $stmt->fetch();
        
        if (!$proyecto) {
            // El DNI no existe o no tiene ningún proyecto
            $response['message'] = 'No encontramos una orden activa con ese DNI';
            echo json_encode($response);
            exit;
        }
        
        // Obtener la lista de productos/servicios contratados (sin importes, precios ni totales)
        $sql_items = "SELECT 
                          pi.cantidad,
                          prod.nombre AS producto_nombre,
                          prod.tipo AS producto_tipo
                      FROM proyecto_items pi
                      INNER JOIN productos prod ON pi.producto_id = prod.id
                      WHERE pi.proyecto_id = :proyecto_id";
                      
        $stmt_items = $conn->prepare($sql_items);
        $stmt_items->execute([':proyecto_id' => $proyecto['proyecto_id']]);
        $items = $stmt_items->fetchAll();
        
        $response['success'] = true;
        $response['data'] = [
            'cliente' => $proyecto['cliente_nombre'],
            'tecnico' => $proyecto['tecnico_nombre'] ?? 'Técnico no asignado aún',
            'estado' => $proyecto['estado'],
            'items' => $items
        ];
        
    } catch (Exception $e) {
        $response['message'] = 'Ocurrió un error en el servidor. Inténtelo más tarde.';
        // Opcional para depuración: $response['error'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Estado de Proyecto | Domótica & Electricidad</title>
    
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
            --border-glow: 0 0 15px rgba(59, 130, 246, 0.15);
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
            min-height: 100vh;
            color: #1e293b; /* Slate 800 */
            display: flex;
            flex-direction: column;
        }

        /* Contenedor principal de la app */
        .app-container {
            max-width: 800px;
            margin: 0 auto;
            width: 100%;
        }

        /* Estilo de la tarjeta principal */
        .card-custom {
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8); /* Slate 200 */
            border-radius: 1.25rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .card-custom:hover {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08);
        }

        /* Títulos */
        .header-title {
            font-weight: 800;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        /* Campo de texto de búsqueda */
        .search-input-group {
            position: relative;
        }
        
        .search-input-group .bi-search {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.1rem;
            z-index: 10;
        }

        .form-control-custom {
            padding: 0.875rem 1.25rem 0.875rem 3rem;
            border-radius: 50rem;
            border: 2px solid #e2e8f0;
            font-size: 1.05rem;
            font-weight: 500;
            color: #1e293b;
            transition: all 0.3s ease;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: var(--border-glow);
            outline: 0;
        }

        .btn-custom {
            border-radius: 50rem;
            padding: 0.875rem 2rem;
            font-weight: 600;
            background-color: var(--primary-color);
            border: none;
            color: #fff;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
        }

        .btn-custom:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
        }

        .btn-custom:active {
            transform: translateY(1px);
        }

        /* Animación Fade In */
        .fade-in {
            animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(15px);
        }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ==============================================================================
           ESTILOS DEL TIMELINE (RESPONSIVO)
           ============================================================================== */
        .timeline-container {
            position: relative;
            margin: 2.5rem 0;
            padding: 0 1rem;
        }

        .timeline-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
        }

        /* Línea base de fondo */
        .timeline-line {
            position: absolute;
            top: 26px; /* Centrado vertical con respecto a círculos de 52px */
            left: 50px;
            right: 50px;
            height: 4px;
            background-color: #e2e8f0;
            z-index: 1;
            border-radius: 2px;
        }

        /* Línea de progreso activa */
        .timeline-line-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--success-color));
            width: var(--progress, 0%);
            border-radius: 2px;
            transition: width 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .timeline-step {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 130px;
            transition: all 0.3s ease;
        }

        /* Esfera de paso del timeline */
        .timeline-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background-color: #ffffff;
            border: 3px solid #cbd5e1; /* Slate 300 */
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #94a3b8;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* Paso completado */
        .timeline-step.completed .timeline-icon-box {
            background-color: var(--success-color);
            border-color: var(--success-color);
            color: #ffffff;
        }

        /* Paso activo */
        .timeline-step.active .timeline-icon-box {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: #ffffff;
            transform: scale(1.12);
        }

        /* Pulsación del nodo activo */
        @keyframes activePulse {
            0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.6); }
            70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
            100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
        }

        .timeline-step.active .timeline-icon-box {
            animation: activePulse 2s infinite;
        }

        /* Etiquetas de texto del timeline */
        .timeline-label {
            margin-top: 0.75rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            text-align: center;
            transition: color 0.3s ease;
        }

        .timeline-step.active .timeline-label {
            color: var(--primary-color);
            font-weight: 700;
        }

        .timeline-step.completed .timeline-label {
            color: var(--success-color);
        }

        /* ==============================================================================
           DISEÑO MÓVIL (MOBILE-FIRST VERTICAL TIMELINE)
           ============================================================================== */
        @media (max-width: 767.98px) {
            .timeline-steps {
                flex-direction: column;
                align-items: flex-start;
                padding-left: 1rem;
            }

            .timeline-line {
                top: 26px;
                bottom: 26px;
                left: calc(1rem + 26px); /* Alineado con el centro de las esferas */
                width: 4px;
                height: auto;
                right: auto;
            }

            .timeline-line-progress {
                width: 100%;
                height: var(--progress, 0%);
                background: linear-gradient(180deg, var(--primary-color), var(--success-color));
                transition: height 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            .timeline-step {
                flex-direction: row;
                width: 100%;
                margin-bottom: 2rem;
                justify-content: flex-start;
            }

            .timeline-step:last-child {
                margin-bottom: 0;
            }

            .timeline-label {
                margin-top: 0;
                margin-left: 1.25rem;
                text-align: left;
                font-size: 0.95rem;
            }
        }

        /* Insignias de tipo de producto */
        .badge-domotica {
            background-color: rgba(99, 102, 241, 0.15);
            color: #4f46e5;
            border: 1px solid rgba(99, 102, 241, 0.2);
            font-weight: 600;
        }

        .badge-tradicional {
            background-color: rgba(100, 116, 139, 0.1);
            color: #475569;
            border: 1px solid rgba(100, 116, 139, 0.15);
            font-weight: 600;
        }

        /* Mensajes de error */
        .alert-custom {
            border-radius: 1rem;
            border: 1px solid rgba(239, 68, 68, 0.15);
            background-color: rgba(254, 242, 242, 0.9);
            color: #991b1b;
            font-weight: 500;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        /* Estilo para los ítems contratados */
        .product-list-item {
            border-bottom: 1px solid #f1f5f9;
            padding: 0.85rem 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .product-list-item:last-child {
            border-bottom: none;
        }
        
        .footer-text {
            font-size: 0.85rem;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <div class="container py-4 my-auto app-container">
        
        <!-- CABECERA -->
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-circle shadow-sm p-3 mb-2 border border-light">
                <i class="bi bi-lightning-charge-fill text-warning fs-3"></i>
            </div>
            <h2 class="header-title mb-1">Domótica & Electricidad</h2>
            <p class="text-muted fs-6">Consulte el estado actual de su orden en tiempo real</p>
        </div>

        <!-- TARJETA DE BÚSQUEDA -->
        <div class="card card-custom p-4 mb-4">
            <form id="searchForm" autocomplete="off">
                <div class="row g-3 align-items-center">
                    <div class="col-md-8 col-12">
                        <div class="search-input-group">
                            <i class="bi bi-search"></i>
                            <input type="text" id="dniInput" class="form-control form-control-custom" placeholder="DNI de 8 dígitos..." required maxlength="8" pattern="\d{8}">
                        </div>
                    </div>
                    <div class="col-md-4 col-12">
                        <button type="submit" class="btn btn-custom w-100 d-flex align-items-center justify-content-center gap-2">
                            <span id="btnSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            <span id="btnText">Consultar estado</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- CONTENEDOR DE MENSAJE DE ERROR -->
        <div id="errorContainer" class="d-none alert alert-custom d-flex align-items-center gap-2 fade-in" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div id="errorMessage">No encontramos una orden activa con ese DNI</div>
        </div>

        <!-- CONTENEDOR DE RESULTADOS (INICIALMENTE OCULTO) -->
        <div id="resultsContainer" class="d-none">
            
            <!-- INFORMACIÓN DEL CLIENTE Y TÉCNICO -->
            <div class="card card-custom p-4 mb-4 fade-in">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle text-primary"></i> Datos Generales
                </h5>
                <div class="row g-3">
                    <div class="col-sm-6 col-12">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block text-uppercase fw-bold fs-7 mb-1">Cliente</small>
                            <span id="clienteNombre" class="fw-semibold text-dark fs-6">-</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-12">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block text-uppercase fw-bold fs-7 mb-1">Técnico Asignado</small>
                            <span id="tecnicoNombre" class="fw-semibold text-dark fs-6">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TIMELINE VISUAL DE ESTADO -->
            <div class="card card-custom p-4 mb-4 fade-in">
                <h5 class="fw-bold mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-arrow-left-right text-primary d-none d-md-inline"></i>
                    <i class="bi bi-arrow-down-up text-primary d-inline d-md-none"></i>
                    Progreso de la Orden
                </h5>
                
                <div class="timeline-container">
                    <!-- Línea del tiempo -->
                    <div class="timeline-line">
                        <div id="timelineProgress" class="timeline-line-progress"></div>
                    </div>
                    
                    <!-- Pasos del timeline -->
                    <div class="timeline-steps" id="timelineSteps">
                        <!-- Paso 1 -->
                        <div class="timeline-step" data-step="cotizado">
                            <div class="timeline-icon-box">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                            <div class="timeline-label">Cotizado</div>
                        </div>
                        <!-- Paso 2 -->
                        <div class="timeline-step" data-step="preparacion">
                            <div class="timeline-icon-box">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div class="timeline-label">Materiales en Preparación</div>
                        </div>
                        <!-- Paso 3 -->
                        <div class="timeline-step" data-step="instalacion">
                            <div class="timeline-icon-box">
                                <i class="bi bi-tools"></i>
                            </div>
                            <div class="timeline-label">Instalación</div>
                        </div>
                        <!-- Paso 4 -->
                        <div class="timeline-step" data-step="finalizado">
                            <div class="timeline-icon-box">
                                <i class="bi bi-check-circle"></i>
                            </div>
                            <div class="timeline-label">Finalizado</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EQUIPOS Y SERVICIOS CONTRATADOS -->
            <div class="card card-custom p-4 mb-4 fade-in">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-hdd-network text-primary"></i> Equipos & Servicios Contratados
                </h5>
                <div class="table-responsive">
                    <div id="itemsContainer" class="list-group list-group-flush">
                        <!-- Los ítems se cargarán dinámicamente aquí -->
                    </div>
                </div>
            </div>

        </div>
        
        <!-- PIE DE PÁGINA -->
        <div class="text-center py-3 footer-text">
            &copy; 2026 Domótica & Electricidad. Todos los derechos reservados.
        </div>

    </div>

    <!-- Bootstrap 5 Bundle JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Script de control AJAX -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchForm = document.getElementById('searchForm');
            const dniInput = document.getElementById('dniInput');
            const btnSpinner = document.getElementById('btnSpinner');
            const btnText = document.getElementById('btnText');
            const errorContainer = document.getElementById('errorContainer');
            const errorMessage = document.getElementById('errorMessage');
            const resultsContainer = document.getElementById('resultsContainer');
            
            // Elementos de datos generales
            const clienteNombre = document.getElementById('clienteNombre');
            const tecnicoNombre = document.getElementById('tecnicoNombre');
            
            // Elementos del timeline
            const timelineProgress = document.getElementById('timelineProgress');
            const timelineSteps = document.querySelectorAll('.timeline-step');
            const stepsMap = ['cotizado', 'preparacion', 'instalacion', 'finalizado'];
            
            // Contenedor de productos
            const itemsContainer = document.getElementById('itemsContainer');

            // Validación en tiempo real del DNI (solo números y longitud 8)
            dniInput.addEventListener('input', () => {
                dniInput.value = dniInput.value.replace(/\D/g, '');
                if (/^\d{8}$/.test(dniInput.value)) {
                    dniInput.classList.remove('is-invalid');
                } else {
                    dniInput.classList.add('is-invalid');
                }
            });

            // Verificar si hay DNI en la URL al cargar y ejecutar búsqueda
            const urlParams = new URLSearchParams(window.location.search);
            const urlDni = urlParams.get('dni');
            if (urlDni) {
                dniInput.value = urlDni;
                // Disparar submit de forma asíncrona para permitir que se registren los event listeners
                setTimeout(() => {
                    searchForm.dispatchEvent(new Event('submit'));
                }, 50);
            }

            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                
                const dni = dniInput.value.trim();
                if (!dni) return;

                const dniRegex = /^\d{8}$/;
                if (!dniRegex.test(dni)) {
                    errorMessage.textContent = 'El DNI debe tener exactamente 8 dígitos numéricos.';
                    errorContainer.classList.remove('d-none');
                    dniInput.classList.add('is-invalid');
                    return;
                } else {
                    dniInput.classList.remove('is-invalid');
                }

                // Mostrar spinner, bloquear botón
                btnSpinner.classList.remove('d-none');
                btnText.textContent = 'Buscando...';
                dniInput.blur();

                // Ocultar resultados anteriores y mensajes de error
                errorContainer.classList.add('d-none');
                resultsContainer.classList.add('d-none');

                // Realizar petición AJAX (GET)
                fetch(`buscar.php?ajax=1&dni=${encodeURIComponent(dni)}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Error en la respuesta del servidor');
                        }
                        return response.json();
                    })
                    .then(res => {
                        if (res.success && res.data) {
                            // Cargar datos generales
                            clienteNombre.textContent = res.data.cliente;
                            tecnicoNombre.textContent = res.data.tecnico;

                            // Actualizar Timeline
                            updateTimeline(res.data.estado);

                            // Cargar ítems contratados
                            renderItems(res.data.items);

                            // Mostrar resultados
                            resultsContainer.classList.remove('d-none');
                        } else {
                            // Mostrar mensaje de error
                            errorMessage.textContent = res.message || 'No encontramos una orden activa con ese DNI';
                            errorContainer.classList.remove('d-none');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        errorMessage.textContent = 'Ocurrió un error al procesar su solicitud. Intente nuevamente.';
                        errorContainer.classList.remove('d-none');
                    })
                    .finally(() => {
                        // Restablecer botón
                        btnSpinner.classList.add('d-none');
                        btnText.textContent = 'Consultar estado';
                    });
            });

            function updateTimeline(currentEstado) {
                const activeIndex = stepsMap.indexOf(currentEstado);
                
                // Calcular porcentaje de progreso
                // 0 -> 0%, 1 -> 33.33%, 2 -> 66.66%, 3 -> 100%
                let percentage = 0;
                if (activeIndex >= 0) {
                    percentage = (activeIndex / (stepsMap.length - 1)) * 100;
                }

                // Aplicar variable de progreso al contenedor para que CSS la use
                document.querySelector('.timeline-container').style.setProperty('--progress', percentage + '%');

                // Asignar clases active y completed a cada paso
                timelineSteps.forEach((step, index) => {
                    const stepEstado = step.dataset.step;
                    step.classList.remove('active', 'completed');

                    if (index < activeIndex) {
                        step.classList.add('completed');
                    } else if (index === activeIndex) {
                        step.classList.add('active');
                    }
                });
            }

            function renderItems(items) {
                itemsContainer.innerHTML = '';
                
                if (!items || items.length === 0) {
                    itemsContainer.innerHTML = `
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-info-circle fs-4 d-block mb-2"></i>
                            No hay productos o servicios registrados en esta orden.
                        </div>
                    `;
                    return;
                }

                items.forEach(item => {
                    const isDomotica = item.producto_tipo === 'domotica';
                    const badgeClass = isDomotica ? 'badge-domotica' : 'badge-tradicional';
                    const badgeLabel = isDomotica ? 'Domótica' : 'Tradicional';
                    const itemIcon = isDomotica ? 'bi-cpu text-indigo' : 'bi-toggle-off text-secondary';
                    
                    const itemHtml = `
                        <div class="product-list-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center justify-content-center bg-light rounded-circle" style="width: 40px; height: 40px;">
                                    <i class="bi ${itemIcon} fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">${escapeHtml(item.producto_nombre)}</div>
                                    <div class="text-muted fs-7">Cantidad: <strong class="text-dark">${item.cantidad}</strong></div>
                                </div>
                            </div>
                            <span class="badge ${badgeClass} rounded-pill px-2.5 py-1.5 fs-8">${badgeLabel}</span>
                        </div>
                    `;
                    itemsContainer.insertAdjacentHTML('beforeend', itemHtml);
                });
            }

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
