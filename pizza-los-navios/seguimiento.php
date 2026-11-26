<?php

require_once "config/conexion.php";

function escapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$codigoIngresado = strtoupper(trim((string) ($_GET["codigo"] ?? "")));
$pedido = null;
$itemsPedido = [];
$errorBusqueda = "";

if ($codigoIngresado !== "") {
    if (!preg_match('/^PLN-[A-Z0-9]{4,10}$/', $codigoIngresado)) {
        $errorBusqueda = "El código debe tener el formato PLN-XXXX (por ejemplo, PLN-A4F9).";
    } else {
        $stmt = $conexion->prepare("
            SELECT
                id_pedido,
                codigo_seguimiento,
                cliente_nombre,
                tipo_entrega,
                direccion_entrega,
                notas,
                total,
                estado,
                fecha_creacion,
                fecha_actualizacion
            FROM pedidos
            WHERE codigo_seguimiento = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $codigoIngresado);
        $stmt->execute();
        $res = $stmt->get_result();
        $pedido = $res->fetch_assoc();
        $stmt->close();

        if (!$pedido) {
            $errorBusqueda = "No encontramos ningún pedido con el código " . $codigoIngresado . ".";
        } else {
            $idPedido = (int) $pedido["id_pedido"];
            $stmtItems = $conexion->prepare("
                SELECT nombre_producto, cantidad, precio_unitario, subtotal
                FROM detalle_pedidos
                WHERE id_pedido = ?
                ORDER BY id_detalle ASC
            ");
            $stmtItems->bind_param("i", $idPedido);
            $stmtItems->execute();
            $resItems = $stmtItems->get_result();
            $itemsPedido = $resItems->fetch_all(MYSQLI_ASSOC);
            $stmtItems->close();
        }
    }
}

$etiquetasEstado = [
    "pendiente" => "Pedido recibido",
    "en_preparacion" => "En preparación",
    "listo_o_en_camino" => ($pedido && $pedido["tipo_entrega"] === "delivery")
        ? "En camino a tu domicilio"
        : "Listo para retirar en local",
    "entregado" => "Entregado",
    "cancelado" => "Pedido cancelado"
];

$ordenPasos = [
    "pendiente" => 1,
    "en_preparacion" => 2,
    "listo_o_en_camino" => 3,
    "entregado" => 4
];

$pasoActual = ($pedido && isset($ordenPasos[$pedido["estado"]]))
    ? $ordenPasos[$pedido["estado"]]
    : 0;

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de pedido | Pizzas Los Navíos</title>
    <link rel="stylesheet" href="css/estilos.css?v=3">
    <link rel="stylesheet" href="css/seguimiento.css?v=2">
</head>

<body>

    <header class="cabecera">
        <nav class="barra-navegacion">
            <div class="contenedor">
                <a href="index.php#inicio" class="logo">
                    <span class="logo-texto">Pizzas Los Navíos</span>
                </a>

                <div class="enlaces-navegacion">
                    <a href="index.php#inicio">Inicio</a>
                    <a href="index.php#carta">Carta</a>
                    <a href="seguimiento.php" class="enlace-activo">Seguir pedido</a>
                    <a href="index.php#ubicacion">Ubicación</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="pagina-seguimiento">
        <div class="contenedor">

            <div class="encabezado-seccion">
                <span class="etiqueta-seccion">SEGUIMIENTO EN VIVO</span>
                <h1>¿Cómo va tu pedido?</h1>
                <p>Ingresa tu código de seguimiento para ver el estado en tiempo real.</p>
            </div>

            <form method="GET" action="seguimiento.php" class="buscador-seguimiento">
                <input
                    type="text"
                    name="codigo"
                    id="input-codigo-seguimiento"
                    placeholder="Ej: PLN-A4F9"
                    maxlength="15"
                    value="<?= escapar($codigoIngresado) ?>"
                    required>
                <button type="submit" class="boton-principal">Consultar</button>
            </form>

            <div id="acceso-ultimo-pedido" class="acceso-ultimo-pedido" style="display: none;"></div>

            <?php if ($errorBusqueda !== ""): ?>
                <div class="alerta-seguimiento error">
                    <?= escapar($errorBusqueda) ?>
                </div>
            <?php endif; ?>

            <?php if ($pedido): ?>
                <section
                    class="tarjeta-seguimiento"
                    id="tarjeta-seguimiento"
                    data-codigo="<?= escapar($pedido["codigo_seguimiento"]) ?>"
                    data-estado="<?= escapar($pedido["estado"]) ?>"
                    data-entrega="<?= escapar($pedido["tipo_entrega"]) ?>">

                    <div class="cabecera-tarjeta-seguimiento">
                        <div>
                            <span class="etiqueta-codigo">CÓDIGO DE PEDIDO</span>
                            <h2><?= escapar($pedido["codigo_seguimiento"]) ?></h2>
                            <p class="subtitulo-cliente">
                                Para <strong><?= escapar($pedido["cliente_nombre"]) ?></strong> -
                                <?= $pedido["tipo_entrega"] === "delivery" ? "Delivery" : "Retiro en local" ?>
                            </p>
                        </div>

                        <div class="estado-actual-box">
                            <span class="badge-estado estado-<?= escapar($pedido["estado"]) ?>" id="badge-estado-actual">
                                <?= escapar($etiquetasEstado[$pedido["estado"]] ?? $pedido["estado"]) ?>
                            </span>
                            <small id="indicador-vivo" class="indicador-vivo">
                                <?php if (in_array($pedido["estado"], ["entregado", "cancelado"], true)): ?>
                                    Pedido finalizado
                                <?php else: ?>
                                    Actualizando automáticamente
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>

                    <div
                        id="banner-cancelado"
                        class="alerta-seguimiento error"
                        style="<?= $pedido["estado"] === "cancelado" ? "" : "display: none;" ?>">
                        Este pedido fue cancelado. Si tienes dudas, contáctanos por WhatsApp o teléfono.
                    </div>

                    <div
                        id="linea-pasos-seguimiento"
                        class="linea-pasos-seguimiento"
                        style="<?= $pedido["estado"] === "cancelado" ? "display: none;" : "" ?>">

                        <div class="paso-seguimiento <?= $pasoActual >= 1 ? "completado" : "" ?> <?= $pasoActual === 1 ? "actual" : "" ?>" data-paso="1">
                            <div class="circulo-paso">1</div>
                            <span>Recibido</span>
                        </div>

                        <div class="paso-seguimiento <?= $pasoActual >= 2 ? "completado" : "" ?> <?= $pasoActual === 2 ? "actual" : "" ?>" data-paso="2">
                            <div class="circulo-paso">2</div>
                            <span>En preparación</span>
                        </div>

                        <div class="paso-seguimiento <?= $pasoActual >= 3 ? "completado" : "" ?> <?= $pasoActual === 3 ? "actual" : "" ?>" data-paso="3">
                            <div class="circulo-paso">3</div>
                            <span id="texto-paso-3">
                                <?= $pedido["tipo_entrega"] === "delivery" ? "En camino" : "Listo para retiro" ?>
                            </span>
                        </div>

                        <div class="paso-seguimiento <?= $pasoActual >= 4 ? "completado" : "" ?> <?= $pasoActual === 4 ? "actual" : "" ?>" data-paso="4">
                            <div class="circulo-paso">4</div>
                            <span>Entregado</span>
                        </div>
                    </div>

                    <div class="detalles-entrega-seguimiento">
                        <?php if ($pedido["tipo_entrega"] === "delivery" && !empty($pedido["direccion_entrega"])): ?>
                            <p><strong>Dirección de entrega:</strong> <?= escapar($pedido["direccion_entrega"]) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($pedido["notas"])): ?>
                            <p><strong>Notas del pedido:</strong> <?= escapar($pedido["notas"]) ?></p>
                        <?php endif; ?>

                        <p>
                            <strong>Hora del pedido:</strong>
                            <?= escapar(date("d/m/Y H:i", strtotime($pedido["fecha_creacion"]))) ?>
                            - <strong>Última actualización:</strong>
                            <span id="hora-actualizacion">
                                <?= escapar(date("H:i:s", strtotime($pedido["fecha_actualizacion"]))) ?>
                            </span>
                        </p>
                    </div>

                    <div class="resumen-productos-seguimiento">
                        <h3>Detalle de tu pedido</h3>
                        <ul class="lista-items-seguimiento">
                            <?php foreach ($itemsPedido as $item): ?>
                                <li>
                                    <span>
                                        <strong><?= (int) $item["cantidad"] ?>x</strong>
                                        <?= escapar($item["nombre_producto"]) ?>
                                    </span>
                                    <span>$<?= number_format((int) $item["subtotal"], 0, ",", ".") ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="total-seguimiento">
                            <span>Total</span>
                            <strong>$<?= number_format((int) $pedido["total"], 0, ",", ".") ?></strong>
                        </div>
                    </div>

                    <div class="acciones-seguimiento">
                        <a href="index.php#carta" class="boton-secundario">Volver a la carta</a>
                        <a
                            href="https://wa.me/56962673186?text=<?= urlencode("Hola, consulto por mi pedido " . $pedido["codigo_seguimiento"]) ?>"
                            target="_blank"
                            class="boton-principal">
                            Consultar por WhatsApp
                        </a>
                    </div>

                </section>
            <?php endif; ?>

        </div>
    </main>

    <footer class="pie-pagina">
        <div class="contenedor">
            <p>&copy; <?= date("Y") ?> Pizzas Los Navíos. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script>
        (function() {
            const inputCodigo = document.getElementById("input-codigo-seguimiento");
            const accesoUltimo = document.getElementById("acceso-ultimo-pedido");
            const ultimoGuardado = localStorage.getItem("pln_ultimo_pedido");

            if (accesoUltimo && ultimoGuardado && (!inputCodigo || inputCodigo.value.trim() !== ultimoGuardado)) {
                const enlace = document.createElement("a");
                enlace.href = "seguimiento.php?codigo=" + encodeURIComponent(ultimoGuardado);
                enlace.textContent = "Ver mi último pedido (" + ultimoGuardado + ")";
                accesoUltimo.appendChild(enlace);
                accesoUltimo.style.display = "block";
            }

            const tarjeta = document.getElementById("tarjeta-seguimiento");
            if (!tarjeta) return;

            const codigo = tarjeta.dataset.codigo;
            const tipoEntrega = tarjeta.dataset.entrega;
            let estadoActual = tarjeta.dataset.estado;

            const etiquetasEstado = {
                pendiente: "Pedido recibido",
                en_preparacion: "En preparación",
                listo_o_en_camino: tipoEntrega === "delivery" ?
                    "En camino a tu domicilio" : "Listo para retirar en local",
                entregado: "Entregado",
                cancelado: "Pedido cancelado"
            };

            const ordenPasos = {
                pendiente: 1,
                en_preparacion: 2,
                listo_o_en_camino: 3,
                entregado: 4
            };

            function aplicarEstadoEnVista(pedido) {
                const nuevoEstado = pedido.estado;
                const badge = document.getElementById("badge-estado-actual");
                const indicador = document.getElementById("indicador-vivo");
                const bannerCancelado = document.getElementById("banner-cancelado");
                const lineaPasos = document.getElementById("linea-pasos-seguimiento");
                const horaActualizacion = document.getElementById("hora-actualizacion");

                if (badge) {
                    badge.textContent = etiquetasEstado[nuevoEstado] || nuevoEstado;
                    badge.className = "badge-estado estado-" + nuevoEstado;
                }

                if (horaActualizacion && pedido.fecha_actualizacion) {
                    const partes = pedido.fecha_actualizacion.split(" ");
                    horaActualizacion.textContent = partes[1] || pedido.fecha_actualizacion;
                }

                if (nuevoEstado === "cancelado") {
                    if (bannerCancelado) bannerCancelado.style.display = "block";
                    if (lineaPasos) lineaPasos.style.display = "none";
                } else {
                    if (bannerCancelado) bannerCancelado.style.display = "none";
                    if (lineaPasos) lineaPasos.style.display = "grid";

                    const pasoNum = ordenPasos[nuevoEstado] || 0;
                    document.querySelectorAll(".paso-seguimiento").forEach(function(el) {
                        const n = Number(el.dataset.paso);
                        el.classList.toggle("completado", n <= pasoNum);
                        el.classList.toggle("actual", n === pasoNum);
                    });
                }

                if (nuevoEstado === "entregado" || nuevoEstado === "cancelado") {
                    if (indicador) indicador.textContent = "Pedido finalizado";
                    clearInterval(temporizador);
                }

                estadoActual = nuevoEstado;
            }

            if (estadoActual === "entregado" || estadoActual === "cancelado") {
                return;
            }

            const temporizador = setInterval(async function() {
                try {
                    const respuesta = await fetch(
                        "api/estado_pedido.php?codigo=" + encodeURIComponent(codigo), {
                            cache: "no-store"
                        }
                    );
                    if (!respuesta.ok) return;

                    const datos = await respuesta.json();
                    if (datos.ok && datos.pedido) {
                        aplicarEstadoEnVista(datos.pedido);
                    }
                } catch (e) {
                    // Silenciar fallos temporales de red
                }
            }, 8000);
        })();
    </script>

</body>

</html>