<?php

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "ok" => false,
        "error" => "Método no permitido."
    ]);
    exit;
}

try {
    require_once "../config/conexion.php";

    $cuerpoCrudo = file_get_contents("php://input");
    $datos = json_decode($cuerpoCrudo, true);

    if (!is_array($datos)) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "Formato de solicitud inválido."
        ]);
        exit;
    }

    $clienteNombre = trim((string) ($datos["cliente_nombre"] ?? ""));
    $clienteTelefono = trim((string) ($datos["cliente_telefono"] ?? ""));
    $tipoEntrega = trim((string) ($datos["tipo_entrega"] ?? "retiro"));
    $direccionEntrega = trim((string) ($datos["direccion_entrega"] ?? ""));
    $notas = trim((string) ($datos["notas"] ?? ""));
    $items = $datos["items"] ?? [];

    if ($clienteNombre === "" || mb_strlen($clienteNombre) > 100) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "Ingresa tu nombre (máximo 100 caracteres)."
        ]);
        exit;
    }

    if ($clienteTelefono === "" || mb_strlen($clienteTelefono) > 30) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "Ingresa un teléfono de contacto válido."
        ]);
        exit;
    }

    if (!in_array($tipoEntrega, ["retiro", "delivery"], true)) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "Selecciona un tipo de entrega válido."
        ]);
        exit;
    }

    if ($tipoEntrega === "delivery") {
        if ($direccionEntrega === "" || mb_strlen($direccionEntrega) > 255) {
            http_response_code(400);
            echo json_encode([
                "ok" => false,
                "error" => "Ingresa la dirección de entrega para delivery."
            ]);
            exit;
        }
    } else {
        $direccionEntrega = null;
    }

    if (mb_strlen($notas) > 255) {
        $notas = mb_substr($notas, 0, 255);
    }
    $notasParam = $notas !== "" ? $notas : null;

    if (!is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode([
            "ok" => false,
            "error" => "El carrito está vacío."
        ]);
        exit;
    }

    $cantidadesPorProducto = [];
    foreach ($items as $item) {
        $idProducto = filter_var($item["id_producto"] ?? null, FILTER_VALIDATE_INT);
        $cantidad = filter_var($item["cantidad"] ?? null, FILTER_VALIDATE_INT);

        if ($idProducto === false || $idProducto <= 0 || $cantidad === false || $cantidad <= 0 || $cantidad > 50) {
            http_response_code(400);
            echo json_encode([
                "ok" => false,
                "error" => "Uno de los productos o cantidades no es válido."
            ]);
            exit;
        }

        if (!isset($cantidadesPorProducto[$idProducto])) {
            $cantidadesPorProducto[$idProducto] = 0;
        }
        $cantidadesPorProducto[$idProducto] += $cantidad;
    }

    $sqlProducto = "
        SELECT p.id_producto, p.nombre, p.precio
        FROM productos p
        INNER JOIN categorias c ON p.id_categoria = c.id_categoria
        WHERE p.id_producto = ?
          AND p.disponible = 1
          AND c.activo = 1
        LIMIT 1
    ";

    $stmtProducto = $conexion->prepare($sqlProducto);
    $lineasConfirmadas = [];
    $totalPedido = 0;

    foreach ($cantidadesPorProducto as $idProducto => $cantidad) {
        $stmtProducto->bind_param("i", $idProducto);
        $stmtProducto->execute();
        $resultado = $stmtProducto->get_result();
        $fila = $resultado->fetch_assoc();

        if (!$fila) {
            $stmtProducto->close();
            http_response_code(400);
            echo json_encode([
                "ok" => false,
                "error" => "Uno de los productos seleccionados ya no está disponible."
            ]);
            exit;
        }

        $precioUnitario = (int) $fila["precio"];
        $subtotal = $precioUnitario * $cantidad;
        $totalPedido += $subtotal;

        $lineasConfirmadas[] = [
            "id_producto" => (int) $fila["id_producto"],
            "nombre_producto" => $fila["nombre"],
            "cantidad" => $cantidad,
            "precio_unitario" => $precioUnitario,
            "subtotal" => $subtotal
        ];
    }

    $stmtProducto->close();

    // Generar código único PLN-XXXX
    $alfabeto = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $longitud = strlen($alfabeto);
    $codigoSeguimiento = null;

    $stmtVerificar = $conexion->prepare(
        "SELECT id_pedido FROM pedidos WHERE codigo_seguimiento = ? LIMIT 1"
    );

    for ($intento = 0; $intento < 15; $intento++) {
        $sufijo = "";
        $bytes = random_bytes(4);
        for ($i = 0; $i < 4; $i++) {
            $sufijo .= $alfabeto[ord($bytes[$i]) % $longitud];
        }
        $candidato = "PLN-" . $sufijo;

        $stmtVerificar->bind_param("s", $candidato);
        $stmtVerificar->execute();
        $res = $stmtVerificar->get_result();

        if ($res->num_rows === 0) {
            $codigoSeguimiento = $candidato;
            break;
        }
    }
    $stmtVerificar->close();

    if ($codigoSeguimiento === null) {
        throw new RuntimeException("No se pudo generar un código único.");
    }

    $conexion->begin_transaction();

    try {
        $sqlInsertPedido = "
            INSERT INTO pedidos (
                codigo_seguimiento,
                cliente_nombre,
                cliente_telefono,
                tipo_entrega,
                direccion_entrega,
                notas,
                total,
                estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')
        ";

        $stmtPedido = $conexion->prepare($sqlInsertPedido);
        $stmtPedido->bind_param(
            "ssssssi",
            $codigoSeguimiento,
            $clienteNombre,
            $clienteTelefono,
            $tipoEntrega,
            $direccionEntrega,
            $notasParam,
            $totalPedido
        );
        $stmtPedido->execute();

        $idPedido = (int) $conexion->insert_id;
        $stmtPedido->close();

        $sqlInsertDetalle = "
            INSERT INTO detalle_pedidos (
                id_pedido,
                id_producto,
                nombre_producto,
                cantidad,
                precio_unitario,
                subtotal
            ) VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmtDetalle = $conexion->prepare($sqlInsertDetalle);

        foreach ($lineasConfirmadas as $linea) {
            $stmtDetalle->bind_param(
                "iisiii",
                $idPedido,
                $linea["id_producto"],
                $linea["nombre_producto"],
                $linea["cantidad"],
                $linea["precio_unitario"],
                $linea["subtotal"]
            );
            $stmtDetalle->execute();
        }

        $stmtDetalle->close();
        $conexion->commit();

        http_response_code(201);
        echo json_encode([
            "ok" => true,
            "codigo_seguimiento" => $codigoSeguimiento,
            "total" => $totalPedido,
            "url_seguimiento" => "seguimiento.php?codigo=" . urlencode($codigoSeguimiento),
            "items" => $lineasConfirmadas
        ]);
    } catch (Throwable $txError) {
        $conexion->rollback();
        throw $txError;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Error del servidor: " . $e->getMessage()
    ]);
}
