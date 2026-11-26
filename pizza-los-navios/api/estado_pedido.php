<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "ok" => false,
        "error" => "Método no permitido."
    ]);
    exit;
}

try {
    require_once "../config/conexion.php";

    $codigo = strtoupper(trim((string) ($_GET["codigo"] ?? "")));

    if (!preg_match('/^PLN-[A-Z0-9]{4,10}$/', $codigo)) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "Código de seguimiento inválido. Ejemplo: PLN-A4F9."
        ]);
        exit;
    }

    $sqlPedido = "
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
    ";

    $stmtPedido = $conexion->prepare($sqlPedido);
    $stmtPedido->bind_param("s", $codigo);
    $stmtPedido->execute();
    $resultadoPedido = $stmtPedido->get_result();
    $pedido = $resultadoPedido->fetch_assoc();
    $stmtPedido->close();

    if (!$pedido) {
        http_response_code(404);
        echo json_encode([
            "ok" => false,
            "error" => "No encontramos ningún pedido con ese código."
        ]);
        exit;
    }

    $idPedido = (int) $pedido["id_pedido"];

    $sqlDetalle = "
        SELECT
            nombre_producto,
            cantidad,
            precio_unitario,
            subtotal
        FROM detalle_pedidos
        WHERE id_pedido = ?
        ORDER BY id_detalle ASC
    ";

    $stmtDetalle = $conexion->prepare($sqlDetalle);
    $stmtDetalle->bind_param("i", $idPedido);
    $stmtDetalle->execute();
    $resultadoDetalle = $stmtDetalle->get_result();
    $items = [];

    while ($fila = $resultadoDetalle->fetch_assoc()) {
        $items[] = [
            "nombre_producto" => $fila["nombre_producto"],
            "cantidad" => (int) $fila["cantidad"],
            "precio_unitario" => (int) $fila["precio_unitario"],
            "subtotal" => (int) $fila["subtotal"]
        ];
    }
    $stmtDetalle->close();

    echo json_encode([
        "ok" => true,
        "pedido" => [
            "codigo_seguimiento" => $pedido["codigo_seguimiento"],
            "cliente_nombre" => $pedido["cliente_nombre"],
            "tipo_entrega" => $pedido["tipo_entrega"],
            "direccion_entrega" => $pedido["direccion_entrega"],
            "notas" => $pedido["notas"],
            "total" => (int) $pedido["total"],
            "estado" => $pedido["estado"],
            "fecha_creacion" => $pedido["fecha_creacion"],
            "fecha_actualizacion" => $pedido["fecha_actualizacion"],
            "items" => $items
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Error del servidor: " . $e->getMessage()
    ]);
}
