<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Productos — Fetch API + PHP + MySQL</title>

    <!--
    ============================================================
     ARCHIVO: index.html
     DESCRIPCIÓN: Interfaz principal. Layout de dos columnas:
       - Izquierda: formulario de registro / edición
       - Derecha:   tabla de productos con buscar, editar
     CDNs:
       Bootstrap 5.3, Bootstrap Icons, SweetAlert2
    ============================================================
    -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        /* ── Fondo general ──────────────────────────────────── */
        body {
            background-color: #1a1a2e;
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
        }

        /* ── Header principal ───────────────────────────────── */
        .app-header {
            background: linear-gradient(135deg, #16213e 0%, #0f3460 100%);
            border-bottom: 2px solid #e94560;
            padding: 1rem 0;
            margin-bottom: 1.5rem;
        }
        .app-header h1 {
            color: #ffffff;
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .app-header small {
            color: #a8b2d8;
        }

        /* ── Card del formulario (izquierda) ────────────────── */
        .card-form {
            background: #16213e;
            border: 1px solid #0f3460;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4);
        }
        .card-form .card-header {
            background: #0f3460;
            border-radius: 10px 10px 0 0;
            border-bottom: 2px solid #e94560;
            padding: 1rem 1.2rem;
        }
        .card-form .card-header h5 {
            color: #ffffff;
            font-weight: 700;
            margin: 0;
            text-align: center;
            font-size: 1.1rem;
        }
        .card-form .card-body {
            padding: 1.4rem;
        }

        /* ── Labels e inputs del formulario ─────────────────── */
        .form-label {
            color: #a8b2d8;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .form-control {
            background-color: #0d1b2a;
            border: 1px solid #0f3460;
            color: #e0e0e0;
            border-radius: 6px;
        }
        .form-control:focus {
            background-color: #0d1b2a;
            border-color: #e94560;
            color: #ffffff;
            box-shadow: 0 0 0 0.2rem rgba(233,69,96,0.25);
        }
        .form-control::placeholder { color: #4a5568; }

        /* ── Botón registrar (azul como el video) ────────────── */
        .btn-registrar {
            background: #2563eb;
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 6px;
            padding: 0.5rem;
            width: 100%;
            transition: background 0.2s;
        }
        .btn-registrar:hover  { background: #1d4ed8; color: white; }
        .btn-registrar.editar { background: #d97706; }
        .btn-registrar.editar:hover { background: #b45309; }

        /* ── Card de la tabla (derecha) ─────────────────────── */
        .card-tabla {
            background: #16213e;
            border: 1px solid #0f3460;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4);
        }
        .card-tabla .card-header {
            background: #0f3460;
            border-radius: 10px 10px 0 0;
            border-bottom: 2px solid #e94560;
            padding: 0.85rem 1.2rem;
        }
        .card-tabla .card-header h5 {
            color: #ffffff;
            font-weight: 700;
            margin: 0;
            font-size: 1rem;
        }

        /* ── Tabla ───────────────────────────────────────────── */
        .table {
            color: #c8d0e7;
            margin: 0;
        }
        .table thead th {
            background-color: #0d1b2a;
            color: #a8b2d8;
            border-color: #0f3460;
            font-weight: 600;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.7rem 1rem;
        }
        .table tbody tr {
            border-color: #0f3460;
            transition: background 0.15s;
        }
        .table tbody tr:hover { background-color: #1e2d4a; }
        .table tbody td {
            border-color: #0f3460;
            padding: 0.65rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        /* ── Botones Editar / Eliminar (como el video) ───────── */
        .btn-editar   { background:#16a34a; border:none; color:#fff; font-size:0.8rem; padding:4px 12px; border-radius:5px; }
        .btn-editar:hover   { background:#15803d; color:#fff; }
        .btn-eliminar { background:#dc2626; border:none; color:#fff; font-size:0.8rem; padding:4px 12px; border-radius:5px; }
        .btn-eliminar:hover { background:#b91c1c; color:#fff; }

        /* ── Barra de búsqueda ───────────────────────────────── */
        .input-buscar {
            background:#0d1b2a;
            border:1px solid #0f3460;
            color:#e0e0e0;
            border-radius:6px 0 0 6px;
            font-size:0.85rem;
        }
        .input-buscar:focus {
            background:#0d1b2a;
            border-color:#e94560;
            color:#fff;
            box-shadow:none;
        }
        .btn-buscar {
            background:#e94560;
            border:none;
            color:#fff;
            font-size:0.85rem;
            border-radius:0 6px 6px 0;
        }
        .btn-buscar:hover { background:#c0392b; color:#fff; }

        /* ── Badge cantidad baja ─────────────────────────────── */
        .badge-stock { font-size:0.78rem; }
    </style>
</head>
<body>

    <!-- ENCABEZADO -->
    <div class="app-header text-center">
        <h1><i class="bi bi-box-seam-fill me-2"></i>Gestión de Productos</h1>
        <small>CRUD · Fetch API · PHP OOP · MySQL</small>
    </div>

    <div class="container-fluid px-4 pb-5">
        <div class="row g-4">

            <!-- ══════════════════════════════════════════════
                 COLUMNA IZQUIERDA — Formulario
                 Layout igual al video: formulario a la izquierda
            ══════════════════════════════════════════════ -->
            <div class="col-lg-3 col-md-4">
                <div class="card-form">
                    <div class="card-header">
                        <h5><i class="bi bi-box-seam me-2"></i>Registro de Productos</h5>
                    </div>
                    <div class="card-body">

                        <!--
                            Sin action ni method → Fetch lo maneja todo.
                            novalidate → usamos nuestra propia validación en JS.
                        -->
                        <form id="formProducto" novalidate>

                            <!-- ID oculto: vacío = Guardar, con valor = Modificar -->
                            <input type="hidden" id="hiddenId" name="id" value="">

                            <div class="mb-3">
                                <label for="codigo" class="form-label">Código</label>
                                <input type="text" class="form-control" id="codigo"
                                       name="codigo" placeholder="Ej: PROD-001" maxlength="20">
                            </div>

                            <div class="mb-3">
                                <label for="producto" class="form-label">Producto</label>
                                <input type="text" class="form-control" id="producto"
                                       name="producto" placeholder="Descripción" maxlength="100">
                            </div>

                            <div class="mb-3">
                                <label for="precio" class="form-label">Precio</label>
                                <input type="number" class="form-control" id="precio"
                                       name="precio" placeholder="Precio" step="0.01" min="0.01">
                            </div>

                            <div class="mb-3">
                                <label for="cantidad" class="form-label">Cantidad</label>
                                <!--
                                    min="1" para nuevos registros (regla de negocio).
                                    script.js lo cambia a min="0" al entrar en modo edición.
                                -->
                                <input type="number" class="form-control" id="cantidad"
                                       name="cantidad" placeholder="cantidad" step="1" min="1">
                            </div>

                            <!-- Botón principal: cambia texto según modo -->
                            <button type="button" class="btn-registrar" id="btnGuardar">
                                Registrar
                            </button>

                            <!-- Cancelar edición (aparece útil siempre) -->
                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm w-100 mt-2"
                                    onclick="limpiarFormulario()">
                                <i class="bi bi-x-circle me-1"></i>Cancelar / Limpiar
                            </button>

                        </form>
                    </div>
                </div>
            </div><!-- /col formulario -->

            <!-- ══════════════════════════════════════════════
                 COLUMNA DERECHA — Tabla de productos
            ══════════════════════════════════════════════ -->
            <div class="col-lg-9 col-md-8">
                <div class="card-tabla">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5><i class="bi bi-table me-2"></i>Lista de Productos</h5>

                        <!-- Barra de búsqueda -->
                        <div class="input-group" style="max-width:340px;">
                            <input type="text" class="input-buscar form-control"
                                   id="inputBuscar" placeholder="Buscar código o nombre...">
                            <button class="btn-buscar btn" id="btnBuscar">
                                <i class="bi bi-search"></i>
                            </button>
                            <button class="btn btn-outline-secondary btn-sm ms-1"
                                    onclick="ListarProductos()" title="Ver todos">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Código</th>
                                    <th>Descripción</th>
                                    <th>Precio</th>
                                    <th>Cantidad</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <!--
                                tbody se llena dinámicamente con renderizarTabla()
                                en script.js al cargar la página y tras cada operación.
                            -->
                            <tbody id="tablaBody">
                                <tr>
                                    <td colspan="6" class="text-center py-4" style="color:#4a5568;">
                                        <i class="bi bi-hourglass-split me-1"></i>Cargando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div><!-- /col tabla -->

        </div><!-- /row -->
    </div><!-- /container -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="script.js"></script>
</body>
</html>
