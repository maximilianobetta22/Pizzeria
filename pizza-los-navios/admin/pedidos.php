<?php

require_once "proteger.php";
require_once "../config/conexion.php";

function escapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$estadosValidos = [
    "pendiente" => "Pendiente",
    "en_preparacion" => "En preparación",
    "listo_o_en_camino" => "Listo / En camino",
    "entregado" => "Entregado",
    "cancelado" => "Cancelado"
];

$mensaje = "";
$tipoMensaje = "";

// =====================================================
// PROCESAR CAMBIO DE ESTADO (POST + CSRF)
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token_csrf"] ?? "";

    if (!hash_equals($_SESSION["token_csrf"], $token)) {
        http_response_code(403);
        exit("Solicitud no válida.");
    }

    $idPedido = filter_var($_POST["id_pedido"] ?? null, FILTER_VALIDATE_INT);
    $nuevoEstado = trim((string) ($_POST["nuevo_estado"] ?? ""));

    if ($idPedido === false || $idPedido <= 0 || !array_key_exists($nuevoEstado, $estadosValidos)) {
        $mensaje = "Datos inválidos al intentar actualizar el pedido.";
        $tipoMensaje = "error";
    } else {
        $stmtActualizar = $conexion->prepare("
            UPDATE pedidos
            SET estado = ?
            WHERE id_pedido = ?
        ");
        $stmtActualizar->bind_param("si", $nuevoEstado, $idPedido);

        if ($stmtActualizar->execute()) {
            $mensaje = "Estado del pedido actualizado a \"" . $estadosValidos[$nuevoEstado] . "\".";
            $tipoMensaje = "exito";
        } else {
            $mensaje = "No se pudo actualizar el estado del pedido.";
            $tipoMensaje = "error";
        }

        $stmtActualizar->close();
    }
}

// =====================================================
// FILTRO DE PEDIDOS
// =====================================================

$filtro = $_GET["filtro"] ?? "activos";

if ($filtro === "activos") {
    $sqlPedidos = "
        SELECT *
        FROM pedidos
        WHERE estado IN ('pendiente', 'en_preparacion', 'listo_o_en_camino')
        ORDER BY fecha_creacion ASC
    ";
    $resultadoPedidos = $conexion->query($sqlPedidos);
} elseif (array_key_exists($filtro, $estadosValidos)) {
    $stmtFiltrar = $conexion->prepare("
        SELECT *
        FROM pedidos
        WHERE estado = ?
        ORDER BY fecha_creacion DESC
    ");
    $stmtFiltrar->bind_param("s", $filtro);
    $stmtFiltrar->execute();
    $resultadoPedidos = $stmtFiltrar->get_result();
} else {
    $filtro = "todos";
    $sqlPedidos = "
        SELECT *
        FROM pedidos
        ORDER BY fecha_creacion DESC
        LIMIT 100
    ";
    $resultadoPedidos = $conexion->query($sqlPedidos);
}

$pedidos = $resultadoPedidos ? $resultadoPedidos->fetch_all(MYSQLI_ASSOC) : [];

// =====================================================
// OBTENER DETALLES DE LOS PEDIDOS LISTADOS (SIN N+1)
// =====================================================

$detallesPorPedido = [];

if (count($pedidos) > 0) {
    $ids = array_map(fn($p) => (int) $p["id_pedido"], $pedidos);
    $placeholders = implode(",", array_fill(0, count($ids), "?"));
    $tipos = str_repeat("i", count($ids));

    $stmtDetalles = $conexion->prepare("
        SELECT id_pedido, nombre_producto, cantidad, subtotal
        FROM detalle_pedidos
        WHERE id_pedido IN ($placeholders)
        ORDER BY id_detalle ASC
    ");
    $stmtDetalles->bind_param($tipos, ...$ids);
    $stmtDetalles->execute();
    $resDetalles = $stmtDetalles->get_result();

    while ($fila = $resDetalles->fetch_assoc()) {
        $detallesPorPedido[(int) $fila["id_pedido"]][] = $fila;
    }

    $stmtDetalles->close();
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar pedidos | Pizzas Los Navíos</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 16px;
            color: #292929;
            background: #f7f7f7;
        }

        .barra-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .nav-admin {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-admin a {
            text-decoration: none;
            padding: 9px 14px;
            border-radius: 6px;
            background: #ffffff;
            color: #333;
            border: 1px solid #ddd;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .nav-admin a.activo {
            background: #a62929;
            color: #ffffff;
            border-color: #a62929;
        }

        .filtros-pedidos {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filtros-pedidos a {
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 999px;
            background: #e9e9e9;
            color: #333;
            font-size: 0.88rem;
            font-weight: bold;
        }

        .filtros-pedidos a.activo {
            background: #292929;
            color: #ffffff;
        }

        .mensaje {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .exito {
            background: #d8f3dc;
            color: #1b5e20;
        }

        .error {
            background: #ffe0e0;
            color: #9b1c1c;
        }

        .lista-pedidos-admin {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 18px;
        }

        .tarjeta-pedido-admin {
            background: #ffffff;
            border-radius: 10px;
            padding: 18px;
            border: 1px solid #e2e2e2;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
        }

        .cabecera-pedido-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .codigo-pedido-admin {
            font-size: 1.2rem;
            font-weight: bold;
            color: #a62929;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .badge-pendiente {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-en_preparacion {
            background: #ffedd5;
            color: #9a3412;
        }

        .badge-listo_o_en_camino {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-entregado {
            background: #dcfce7;
            color: #166534;
        }

        .badge-cancelado {
            background: #fee2e2;
            color: #991b1b;
        }

        .datos-cliente-admin p {
            margin: 4px 0;
            font-size: 0.92rem;
        }

        .items-pedido-admin {
            background: #fafafa;
            padding: 10px 12px;
            border-radius: 8px;
            list-style: none;
            margin: 0;
        }

        .items-pedido-admin li {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 0.92rem;
        }

        .total-pedido-admin {
            font-weight: bold;
            font-size: 1.05rem;
            text-align: right;
            margin-top: 6px;
        }

        .form-estado-admin {
            display: flex;
            gap: 8px;
            margin-top: 8px;
        }

        .form-estado-admin select {
            flex: 1;
            padding: 9px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        button {
            padding: 9px 14px;
            cursor: pointer;
            background: #a62929;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .sin-pedidos-admin {
            background: #ffffff;
            padding: 28px;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }
    </style>
</head>

<body>

    <div class="barra-admin">
        <div>
            <h1 style="margin: 0;">Gestión de pedidos</h1>
            <small style="color: #666;">Actualización automática cada 15 segundos</small>
        </div>

        <nav class="nav-admin">
            <a href="pedidos.php" class="activo">Pedidos</a>
            <a href="productos.php">Productos</a>
            <a href="categorias.php">Categorías</a>
        </nav>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje <?= escapar($tipoMensaje) ?>">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <div class="filtros-pedidos">
        <a href="pedidos.php?filtro=activos" class="<?= $filtro === "activos" ? "activo" : "" ?>">
            Activos en cocina
        </a>
        <?php foreach ($estadosValidos as $clave => $etiqueta): ?>
            <a href="pedidos.php?filtro=<?= escapar($clave) ?>" class="<?= $filtro === $clave ? "activo" : "" ?>">
                <?= escapar($etiqueta) ?>
            </a>
        <?php endforeach; ?>
        <a href="pedidos.php?filtro=todos" class="<?= $filtro === "todos" ? "activo" : "" ?>">
            Todos
        </a>
    </div>

    <?php if (count($pedidos) === 0): ?>
        <div class="sin-pedidos-admin">
            No hay pedidos en esta vista en este momento.
        </div>
    <?php else: ?>
        <div class="lista-pedidos-admin">
            <?php foreach ($pedidos as $pedido): ?>
                <?php $id = (int) $pedido["id_pedido"]; ?>
                <article class="tarjeta-pedido-admin">
                    <div>
                        <div class="cabecera-pedido-admin">
                            <span class="codigo-pedido-admin">
                                <?= escapar($pedido["codigo_seguimiento"]) ?>
                            </span>
                            <span class="badge badge-<?= escapar($pedido["estado"]) ?>">
                                <?= escapar($estadosValidos[$pedido["estado"]] ?? $pedido["estado"]) ?>
                            </span>
                        </div>

                        <div class="datos-cliente-admin">
                            <p><strong>Cliente:</strong> <?= escapar($pedido["cliente_nombre"]) ?></p>
                            <p><strong>Teléfono:</strong> <?= escapar($pedido["cliente_telefono"]) ?></p>
                            <p>
                                <strong>Entrega:</strong>
                                <?= $pedido["tipo_entrega"] === "delivery" ? "Delivery" : "Retiro en local" ?>
                            </p>
                            <?php if (!empty($pedido["direccion_entrega"])): ?>
                                <p><strong>Dirección:</strong> <?= escapar($pedido["direccion_entrega"]) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($pedido["notas"])): ?>
                                <p><strong>Notas:</strong> <?= escapar($pedido["notas"]) ?></p>
                            <?php endif; ?>
                            <p style="color: #666; font-size: 0.84rem;">
                                Recibido: <?= escapar(date("d/m/Y H:i", strtotime($pedido["fecha_creacion"]))) ?>
                            </p>
                        </div>

                        <ul class="items-pedido-admin">
                            <?php foreach ($detallesPorPedido[$id] ?? [] as $item): ?>
                                <li>
                                    <span><?= (int) $item["cantidad"] ?>x <?= escapar($item["nombre_producto"]) ?></span>
                                    <span>$<?= number_format((int) $item["subtotal"], 0, ",", ".") ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="total-pedido-admin">
                            Total: $<?= number_format((int) $pedido["total"], 0, ",", ".") ?>
                        </div>
                    </div>

                    <form method="POST" action="pedidos.php?filtro=<?= escapar($filtro) ?>" class="form-estado-admin">
                        <input
                            type="hidden"
                            name="token_csrf"
                            value="<?= escapar($_SESSION["token_csrf"]) ?>">
                        <input
                            type="hidden"
                            name="id_pedido"
                            value="<?= $id ?>">

                        <select name="nuevo_estado" class="selector-estado">
                            <?php foreach ($estadosValidos as $clave => $etiqueta): ?>
                                <option
                                    value="<?= escapar($clave) ?>"
                                    <?= $pedido["estado"] === $clave ? "selected" : "" ?>>
                                    <?= escapar($etiqueta) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">Actualizar</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="logout.php" style="margin-top: 28px;">
        <input
            type="hidden"
            name="token_csrf"
            value="<?= escapar($_SESSION["token_csrf"]) ?>">
        <button type="submit">Cerrar sesión</button>
    </form>

    <script>
        (function() {
            let interactuando = false;

            document.querySelectorAll(".selector-estado").forEach(function(select) {
                select.addEventListener("focus", function() {
                    interactuando = true;
                });
                select.addEventListener("blur", function() {
                    interactuando = false;
                });
            });

            setInterval(function() {
                if (!interactuando) {
                    window.location.reload();
                }
            }, 15000);
        })();
    </script>

</body>

</html>