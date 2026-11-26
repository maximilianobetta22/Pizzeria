console.log("Pizzas Los Navíos - Página cargada correctamente.");

/* ========================================
   FILTRAR PRODUCTOS POR CATEGORÍA
======================================== */

const botonesCategoria = document.querySelectorAll(".boton-categoria");
const tarjetasProducto = document.querySelectorAll(".tarjeta-producto");
const mensajeCategoriaVacia = document.getElementById(
  "mensaje-categoria-vacia",
);

botonesCategoria.forEach((boton) => {
  boton.addEventListener("click", () => {
    const categoriaSeleccionada = boton.dataset.categoria;
    let productosVisibles = 0;

    botonesCategoria.forEach((botonCategoria) => {
      botonCategoria.classList.remove("activo");
    });

    boton.classList.add("activo");

    tarjetasProducto.forEach((tarjeta) => {
      const categoriaProducto = tarjeta.dataset.categoria;

      if (
        categoriaSeleccionada === "todos" ||
        categoriaProducto === categoriaSeleccionada
      ) {
        tarjeta.style.display = "";
        productosVisibles++;
      } else {
        tarjeta.style.display = "none";
      }
    });

    if (mensajeCategoriaVacia) {
      mensajeCategoriaVacia.style.display =
        productosVisibles === 0 ? "block" : "none";
    }
  });
});

/* =========================================================
   APERTURA Y CIERRE DEL CARRITO
   ========================================================= */

const botonCarrito = document.getElementById("boton-carrito");
const botonCerrarCarrito = document.getElementById("boton-cerrar-carrito");
const panelCarrito = document.getElementById("panel-carrito");
const fondoCarrito = document.getElementById("fondo-carrito");

function abrirCarrito() {
  panelCarrito.classList.add("activo");
  fondoCarrito.classList.add("activo");

  document.body.style.overflow = "hidden";
}

function cerrarCarrito() {
  panelCarrito.classList.remove("activo");
  fondoCarrito.classList.remove("activo");

  document.body.style.overflow = "";
}

if (botonCarrito) {
  botonCarrito.addEventListener("click", function () {
    abrirCarrito();
  });
}

if (botonCerrarCarrito) {
  botonCerrarCarrito.addEventListener("click", function () {
    cerrarCarrito();
  });
}

if (fondoCarrito) {
  fondoCarrito.addEventListener("click", function () {
    cerrarCarrito();
  });
}

document.addEventListener("keydown", function (evento) {
  if (evento.key === "Escape") {
    cerrarCarrito();
  }
});

/* =========================================================
   AGREGAR PRODUCTOS Y CONTROLAR LAS CANTIDADES DEL CARRITO
   ========================================================= */

const botonesAgregar = document.querySelectorAll(".boton-agregar");
const contadorCarrito = document.getElementById("contador-carrito");
const productosCarrito = document.getElementById("productos-carrito");
const totalCarrito = document.getElementById("total-carrito");

let carrito = [];

/* =========================================================
   FORMATEAR PRECIOS
   ========================================================= */

function convertirPrecioANumero(precioTexto) {
  return Number(precioTexto.replace(/\D/g, ""));
}

function formatearPrecio(precio) {
  return "$" + precio.toLocaleString("es-CL");
}

/* =========================================================
   AGREGAR PRODUCTOS
   ========================================================= */

botonesAgregar.forEach(function (boton) {
  boton.addEventListener("click", function () {
    const tarjeta = boton.closest(".tarjeta-producto");

    const id = boton.dataset.id;
    const nombre = tarjeta.querySelector("h3").textContent.trim();
    const precioTexto = tarjeta.querySelector(".precio-producto").textContent;

    const precio = convertirPrecioANumero(precioTexto);

    const productoExistente = carrito.find(function (producto) {
      return producto.id === id;
    });

    if (productoExistente) {
      productoExistente.cantidad++;
    } else {
      carrito.push({
        id: id,
        nombre: nombre,
        precio: precio,
        cantidad: 1,
      });
    }

    actualizarCarrito();
    abrirCarrito();
  });
});

/* =========================================================
   MOSTRAR EL CONTENIDO DEL CARRITO
   ========================================================= */

function actualizarCarrito() {
  productosCarrito.replaceChildren();

  let cantidadTotal = 0;
  let precioTotal = 0;

  if (carrito.length === 0) {
    const mensajeVacio = document.createElement("p");

    mensajeVacio.classList.add("carrito-vacio");
    mensajeVacio.textContent = "Tu carrito está vacío.";

    productosCarrito.appendChild(mensajeVacio);
  }

  carrito.forEach(function (producto) {
    const elemento = document.createElement("div");
    elemento.classList.add("elemento-carrito");

    const informacion = document.createElement("div");
    informacion.classList.add("informacion-elemento-carrito");

    const nombre = document.createElement("h3");
    nombre.textContent = producto.nombre;

    const precioUnitario = document.createElement("p");
    precioUnitario.textContent =
      "Precio unitario: " + formatearPrecio(producto.precio);

    informacion.appendChild(nombre);
    informacion.appendChild(precioUnitario);

    const controles = document.createElement("div");
    controles.classList.add("controles-carrito");

    const botonRestar = document.createElement("button");
    botonRestar.type = "button";
    botonRestar.classList.add("boton-cantidad");
    botonRestar.dataset.accion = "restar";
    botonRestar.dataset.id = producto.id;
    botonRestar.textContent = "-";
    botonRestar.setAttribute("aria-label", "Restar una unidad");

    const cantidad = document.createElement("span");
    cantidad.classList.add("cantidad-carrito");
    cantidad.textContent = producto.cantidad;

    const botonSumar = document.createElement("button");
    botonSumar.type = "button";
    botonSumar.classList.add("boton-cantidad");
    botonSumar.dataset.accion = "sumar";
    botonSumar.dataset.id = producto.id;
    botonSumar.textContent = "+";
    botonSumar.setAttribute("aria-label", "Agregar una unidad");

    controles.appendChild(botonRestar);
    controles.appendChild(cantidad);
    controles.appendChild(botonSumar);

    informacion.appendChild(controles);

    const subtotal = producto.precio * producto.cantidad;

    const precioElemento = document.createElement("div");
    precioElemento.classList.add("precio-elemento-carrito");
    precioElemento.textContent = formatearPrecio(subtotal);

    elemento.appendChild(informacion);
    elemento.appendChild(precioElemento);

    productosCarrito.appendChild(elemento);

    cantidadTotal += producto.cantidad;
    precioTotal += subtotal;
  });

  contadorCarrito.textContent = cantidadTotal;
  totalCarrito.textContent = formatearPrecio(precioTotal);
}

/* =========================================================
   BOTONES + Y - DEL CARRITO
   ========================================================= */

productosCarrito.addEventListener("click", function (evento) {
  const boton = evento.target.closest(".boton-cantidad");

  if (!boton || !productosCarrito.contains(boton)) {
    return;
  }

  const id = boton.dataset.id;
  const accion = boton.dataset.accion;

  const producto = carrito.find(function (elemento) {
    return elemento.id === id;
  });

  if (!producto) {
    return;
  }

  if (accion === "sumar") {
    producto.cantidad++;
  }

  if (accion === "restar") {
    producto.cantidad--;
  }

  carrito = carrito.filter(function (elemento) {
    return elemento.cantidad > 0;
  });

  actualizarCarrito();
});

/* ========================================
   REALIZAR PEDIDO (BD + WHATSAPP + SEGUIMIENTO)
======================================== */

const botonPedido = document.getElementById("boton-pedido");
const selectEntrega = document.getElementById("pedido-entrega");
const grupoDireccion = document.getElementById("grupo-direccion");
const inputNombre = document.getElementById("pedido-nombre");
const inputTelefono = document.getElementById("pedido-telefono");
const inputDireccion = document.getElementById("pedido-direccion");
const inputNotas = document.getElementById("pedido-notas");
const errorCarrito = document.getElementById("error-carrito");

const numeroWhatsApp = "56962673186";

function mostrarErrorCarrito(mensaje) {
  if (!errorCarrito) {
    alert(mensaje);
    return;
  }
  errorCarrito.textContent = mensaje;
  errorCarrito.style.display = "block";
}

function ocultarErrorCarrito() {
  if (errorCarrito) {
    errorCarrito.textContent = "";
    errorCarrito.style.display = "none";
  }
}

if (selectEntrega && grupoDireccion) {
  selectEntrega.addEventListener("change", function () {
    grupoDireccion.style.display =
      selectEntrega.value === "delivery" ? "flex" : "none";
  });
}

if (botonPedido) {
  botonPedido.addEventListener("click", async function () {
    ocultarErrorCarrito();

    if (carrito.length === 0) {
      mostrarErrorCarrito(
        "Tu carrito está vacío. Agrega un producto antes de realizar el pedido.",
      );
      return;
    }

    const clienteNombre = inputNombre ? inputNombre.value.trim() : "";
    const clienteTelefono = inputTelefono ? inputTelefono.value.trim() : "";
    const tipoEntrega = selectEntrega ? selectEntrega.value : "retiro";
    const direccionEntrega = inputDireccion ? inputDireccion.value.trim() : "";
    const notas = inputNotas ? inputNotas.value.trim() : "";

    if (!clienteNombre) {
      mostrarErrorCarrito("Por favor ingresa tu nombre.");
      if (inputNombre) inputNombre.focus();
      return;
    }

    if (!clienteTelefono) {
      mostrarErrorCarrito("Por favor ingresa tu teléfono de contacto.");
      if (inputTelefono) inputTelefono.focus();
      return;
    }

    if (tipoEntrega === "delivery" && !direccionEntrega) {
      mostrarErrorCarrito("Ingresa tu dirección para el envío por delivery.");
      if (inputDireccion) inputDireccion.focus();
      return;
    }

    const payload = {
      cliente_nombre: clienteNombre,
      cliente_telefono: clienteTelefono,
      tipo_entrega: tipoEntrega,
      direccion_entrega: tipoEntrega === "delivery" ? direccionEntrega : "",
      notas: notas,
      items: carrito.map(function (producto) {
        return {
          id_producto: Number(producto.id),
          cantidad: producto.cantidad,
        };
      }),
    };

    botonPedido.disabled = true;
    const textoOriginal = botonPedido.textContent;
    botonPedido.textContent = "Registrando pedido...";

    try {
      const respuesta = await fetch("api/crear_pedido.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
      });

      const resultado = await respuesta.json();

      if (!respuesta.ok || !resultado.ok) {
        mostrarErrorCarrito(
          resultado.error ||
            "No se pudo registrar el pedido. Intenta nuevamente.",
        );
        botonPedido.disabled = false;
        botonPedido.textContent = textoOriginal;
        return;
      }

      const codigo = resultado.codigo_seguimiento;
      const urlSeguimientoAbsoluta = new URL(
        resultado.url_seguimiento,
        window.location.href,
      ).href;

      localStorage.setItem("pln_ultimo_pedido", codigo);

      let mensaje = "Hola, acabo de registrar el pedido *" + codigo + "*:\n\n";
      mensaje += "*Cliente:* " + clienteNombre + "\n";
      mensaje +=
        "*Entrega:* " +
        (tipoEntrega === "delivery"
          ? "Delivery (" + direccionEntrega + ")"
          : "Retiro en local") +
        "\n";
      if (notas) {
        mensaje += "*Notas:* " + notas + "\n";
      }
      mensaje += "\n";

      resultado.items.forEach(function (item) {
        mensaje +=
          "- " +
          item.nombre_producto +
          " x" +
          item.cantidad +
          " (" +
          formatearPrecio(item.subtotal) +
          ")\n";
      });

      mensaje += "\n*Total:* " + formatearPrecio(resultado.total) + "\n";
      mensaje += "*Seguimiento en vivo:* " + urlSeguimientoAbsoluta;

      const enlaceWhatsApp =
        "https://wa.me/" +
        numeroWhatsApp +
        "?text=" +
        encodeURIComponent(mensaje);

      carrito = [];
      actualizarCarrito();

      window.open(enlaceWhatsApp, "_blank");
      window.location.href = resultado.url_seguimiento;
    } catch (error) {
      mostrarErrorCarrito(
        "Error de conexión con el servidor. Verifica tu internet e intenta otra vez.",
      );
      botonPedido.disabled = false;
      botonPedido.textContent = textoOriginal;
    }
  });
}
