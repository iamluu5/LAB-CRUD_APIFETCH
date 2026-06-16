/**
 * ============================================================
 *  ARCHIVO: script.js
 *  DESCRIPCIÓN: Lógica del cliente. Captura eventos del
 *               formulario, envía datos con Fetch API y
 *               muestra resultados con SweetAlert2.
 *               Usa switch(accion) igual que el backend.
 * ============================================================
 */

// ── Esperamos que el DOM esté completamente cargado ───────────
document.addEventListener("DOMContentLoaded", () => {

    // ── Referencias a elementos del HTML ──────────────────────
    const form      = document.getElementById("formProducto");
    const btnGuardar= document.getElementById("btnGuardar");
    const btnBuscar = document.getElementById("btnBuscar");
    const inputBuscar = document.getElementById("inputBuscar");

    // ─────────────────────────────────────────────────────────
    //  EVENTO: Clic en botón Registrar / Actualizar
    //  Determina si es Guardar o Modificar según si hay un ID
    //  oculto en el formulario (campo #hiddenId).
    // ─────────────────────────────────────────────────────────
    btnGuardar.addEventListener("click", () => {

        // Leemos si hay un ID cargado (modo edición)
        const hiddenId = document.getElementById("hiddenId").value;
        const accion   = hiddenId ? "Modificar" : "Guardar";

        // Validación del lado del cliente antes de enviar
        // (OWASP recomienda validar en ambos lados)
        if (!validarFormulario(accion)) return;

        // Creamos el FormData automáticamente desde el formulario
        const formData = new FormData(form);
        formData.set("Accion", accion); // Le decimos al backend qué hacer

        // Enviamos con Fetch
        enviarFetch(formData, accion);
    });

    // ─────────────────────────────────────────────────────────
    //  EVENTO: Clic en botón Buscar
    // ─────────────────────────────────────────────────────────
    btnBuscar.addEventListener("click", () => {
        const termino = inputBuscar.value.trim();

        if (termino === "") {
            // Si no hay término, listamos todo
            ListarProductos();
            return;
        }

        const formData = new FormData();
        formData.set("Accion",  "Buscar");
        formData.set("termino", termino);

        enviarFetch(formData, "Buscar");
    });

    // También buscamos al presionar Enter en el campo de búsqueda
    inputBuscar.addEventListener("keyup", (e) => {
        if (e.key === "Enter") btnBuscar.click();
    });

    // Cargamos la tabla de productos al iniciar la página
    ListarProductos();
});

// ─────────────────────────────────────────────────────────────
//  enviarFetch(formData, accion)
//  Función principal que hace la llamada HTTP con Fetch API.
//  Recibe el FormData ya armado y la acción a ejecutar.
// ─────────────────────────────────────────────────────────────
function enviarFetch(formData, accion) {

    // Mostramos un loading mientras esperamos la respuesta
    Swal.fire({
        title: "Procesando...",
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch("registrar.php", {
        method: "POST",   // Siempre POST para operaciones CRUD
        body:   formData  // FormData envía como multipart/form-data
    })
    .then(response => {
        // Verificamos que el servidor respondió correctamente
        if (!response.ok) {
            throw new Error(`Error HTTP: ${response.status}`);
        }
        // Convertimos la respuesta a JSON
        return response.json();
    })
    .then(data => {
        // ── Switch en JavaScript (espejo del switch en PHP) ──
        //    Procesa la respuesta según la acción ejecutada
        switch (accion) {

            case "Guardar":
                if (data.success) {
                    Swal.fire({
                        icon:  "success",
                        title: "¡Guardado!",
                        text:  data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    limpiarFormulario();
                    ListarProductos(); // Recargar tabla
                } else {
                    mostrarErrores(data);
                }
                break;

            case "Modificar":
                if (data.success) {
                    Swal.fire({
                        icon:  "success",
                        title: "¡Actualizado!",
                        text:  data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    limpiarFormulario();
                    ListarProductos();
                } else {
                    mostrarErrores(data);
                }
                break;

            case "Buscar":
                Swal.close(); // Cerramos el loading
                if (data.success && data.total > 0) {
                    renderizarTabla(data.datos);
                } else {
                    Swal.fire({
                        icon:  "info",
                        title: "Sin resultados",
                        text:  "No se encontraron productos con ese término."
                    });
                    renderizarTabla([]);
                }
                break;

            case "Listar":
                Swal.close();
                renderizarTabla(data.datos || []);
                break;

            case "Eliminar":
                if (data.success) {
                    Swal.fire({
                        icon:  "success",
                        title: "¡Eliminado!",
                        text:  data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    ListarProductos();
                } else {
                    mostrarErrores(data);
                }
                break;

            default:
                Swal.fire({
                    icon:  "warning",
                    title: "Respuesta inesperada",
                    text:  data.message || "Acción no reconocida."
                });
        }
    })
    .catch(error => {
        // Error de red o de parseo JSON
        console.error("Fetch error:", error);
        Swal.fire({
            icon:  "error",
            title: "Error de conexión",
            text:  "No se pudo comunicar con el servidor. Verifica que WAMP esté activo."
        });
    });
}

// ─────────────────────────────────────────────────────────────
//  ListarProductos()
//  Solicita todos los productos al servidor y actualiza la tabla.
//  Se llama al cargar la página y después de cada operación.
// ─────────────────────────────────────────────────────────────
function ListarProductos() {
    const formData = new FormData();
    formData.set("Accion", "Listar");
    enviarFetch(formData, "Listar");
}

// ─────────────────────────────────────────────────────────────
//  renderizarTabla(productos)
//  Genera dinámicamente las filas de la tabla con los datos
//  recibidos del servidor.
// ─────────────────────────────────────────────────────────────
function renderizarTabla(productos) {
    const tbody = document.getElementById("tablaBody");
    tbody.innerHTML = ""; // Limpiamos la tabla antes de rellenar

    if (productos.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center text-muted py-3">
                    No hay productos registrados.
                </td>
            </tr>`;
        return;
    }

    productos.forEach(p => {
        const fila = document.createElement("tr");
        fila.innerHTML = `
            <td>${p.id}</td>
            <td>${p.codigo}</td>
            <td>${p.producto}</td>
            <td>$${parseFloat(p.precio).toFixed(2)}</td>
            <td>${p.cantidad}</td>
            <td class="d-flex gap-1">
                <!-- Botón Editar — clase Bootstrap btn btn-success -->
                <button class="btn btn-success btn-sm"
                        onclick="cargarEdicion(${p.id})">
                    <i class="bi bi-pencil-fill"></i> Editar
                </button>
                <!-- Botón Eliminar — clase Bootstrap btn btn-danger
                     (la funcionalidad DELETE es reto extra según la guía,
                      el botón queda visible pero muestra aviso) -->
                <button class="btn btn-danger btn-sm"
                        onclick="confirmarEliminar(${p.id})">
                    <i class="bi bi-trash-fill"></i> Eliminar
                </button>
            </td>`;
        tbody.appendChild(fila);
    });
}

// ─────────────────────────────────────────────────────────────
//  cargarEdicion(id)
//  Llama a editar.php pasando el ID, recibe el producto desde
//  la BD en JSON, y llena cada input del formulario.
// ─────────────────────────────────────────────────────────────
function cargarEdicion(id) {

    // Armamos el FormData solo con el ID
    const formData = new FormData();
    formData.set("id", id);

    // Loading mientras consultamos
    Swal.fire({
        title: "Cargando producto...",
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    // Fetch a editar.php (archivo separado, como en el video)
    fetch("editar.php", {
        method: "POST",
        body:   formData
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP error: ${response.status}`);
        return response.json();
    })
    .then(data => {
        Swal.close();

        if (!data.success) {
            Swal.fire({ icon: "error", title: "Error", text: data.message });
            return;
        }

        // ── Llenamos cada input con los datos que vienen de la BD ──
        const p = data.producto; // { id, codigo, producto, precio, cantidad }

        document.getElementById("hiddenId").value  = p.id;       // campo oculto
        document.getElementById("codigo").value    = p.codigo;
        document.getElementById("producto").value  = p.producto;
        document.getElementById("precio").value    = p.precio;
        document.getElementById("cantidad").value  = p.cantidad;

        // En edición la cantidad puede ser 0 (producto agotado)
        // → cambiamos el min del input para no bloquear el envío
        document.getElementById("cantidad").min = "0";

        // ── Cambiamos el botón a modo "Actualizar" ─────────────
        const btn = document.getElementById("btnGuardar");
        btn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Actualizar';
        btn.classList.replace("btn-primary", "btn-warning");

        // Scrolleamos al formulario para que el usuario lo vea
        document.getElementById("formProducto").scrollIntoView({ behavior: "smooth" });
    })
    .catch(error => {
        console.error("Error en cargarEdicion:", error);
        Swal.fire({
            icon:  "error",
            title: "Error de conexión",
            text:  "No se pudo cargar el producto. Verifica que WAMP esté activo."
        });
    });
}

// ─────────────────────────────────────────────────────────────
//  limpiarFormulario()
//  Resetea el formulario y el botón a su estado original.
// ─────────────────────────────────────────────────────────────
function limpiarFormulario() {
    document.getElementById("formProducto").reset();
    document.getElementById("hiddenId").value = "";

    // Restauramos min="1" (regla de negocio para nuevos registros)
    document.getElementById("cantidad").min = "1";

    const btn = document.getElementById("btnGuardar");
    btn.innerHTML = '<i class="bi bi-save-fill"></i> Registrar';
    btn.classList.replace("btn-warning", "btn-primary");
}

// ─────────────────────────────────────────────────────────────
//  validarFormulario(accion)
//  Validación del lado del cliente antes de enviar el Fetch.
//  Retorna true si todo está bien, false si hay errores.
// ─────────────────────────────────────────────────────────────
function validarFormulario(accion) {
    const codigo   = document.getElementById("codigo").value.trim();
    const producto = document.getElementById("producto").value.trim();
    const precio   = parseFloat(document.getElementById("precio").value);
    const cantidad = parseInt(document.getElementById("cantidad").value);

    const errores = [];

    if (!codigo)          errores.push("El código es obligatorio.");
    if (!producto)        errores.push("El nombre del producto es obligatorio.");
    if (isNaN(precio) || precio <= 0) errores.push("El precio debe ser mayor a 0.");

    // Misma regla de negocio que en PHP
    if (accion === "Guardar"   && (isNaN(cantidad) || cantidad < 1))
        errores.push("Al registrar debes ingresar al menos 1 unidad.");
    if (accion === "Modificar" && (isNaN(cantidad) || cantidad < 0))
        errores.push("La cantidad no puede ser negativa.");

    if (errores.length > 0) {
        Swal.fire({
            icon:  "warning",
            title: "Campos incompletos",
            html:  "<ul class='text-start'>" +
                   errores.map(e => `<li>${e}</li>`).join("") +
                   "</ul>"
        });
        return false;
    }

    return true;
}

// ─────────────────────────────────────────────────────────────
//  mostrarErrores(data)
//  Muestra los errores de validación del servidor con SweetAlert2.
// ─────────────────────────────────────────────────────────────
function mostrarErrores(data) {
    let html = data.message || "Ocurrió un error.";

    // Si el servidor envió un array de errores, los listamos
    if (data.errors && data.errors.length > 0) {
        html += "<ul class='text-start mt-2'>" +
                data.errors.map(e => `<li>${e}</li>`).join("") +
                "</ul>";
    }

    Swal.fire({
        icon:  "error",
        title: "Error",
        html:  html
    });
}

// ─────────────────────────────────────────────────────────────
//  confirmarEliminar(id)
//  Muestra confirmación con SweetAlert2 antes de eliminar.
//  La guía menciona DELETE como reto extra, pero el botón
//  ya está listo y conectado para cuando se implemente.
// ─────────────────────────────────────────────────────────────
function confirmarEliminar(id) {
    Swal.fire({
        icon:              "warning",
        title:             "¿Eliminar producto?",
        text:              "Esta acción no se puede deshacer.",
        showCancelButton:  true,
        confirmButtonColor:"#dc2626",
        cancelButtonColor: "#6b7280",
        confirmButtonText: "Sí, eliminar",
        cancelButtonText:  "Cancelar"
    }).then(result => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.set("Accion", "Eliminar");
            formData.set("id", id);
            enviarFetch(formData, "Eliminar");
        }
    });
}
