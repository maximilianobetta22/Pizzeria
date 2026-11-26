<?php

require_once "proteger.php";
require_once "../config/conexion.php";

function escapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token_csrf"] ?? "";

    if (!hash_equals($_SESSION["token_csrf"], $token)) {
        http_response_code(403);
        exit("Solicitud no válida.");
    }

    $nombre = trim((string) ($_POST["nombre"] ?? ""));
    $descripcion = trim((string) ($_POST["descripcion"] ?? ""));
    $precio = filter_var($_POST["precio"] ?? null, FILTER_VALIDATE_INT);
    $idCategoria = filter_var($_POST["id_categoria"] ?? null, FILTER_VALIDATE_INT);
    $destacado = isset($_POST["destacado"]) ? 1 : 0;

    if ($nombre === "" || mb_strlen($nombre) > 150) {
        $mensaje = "Ingresa un nombre válido para el producto (máximo 150 caracteres).";
        $tipoMensaje = "error";
    } elseif ($precio === false || $precio <= 0) {
        $mensaje = "Ingresa un precio válido en pesos chilenos.";
        $tipoMensaje = "error";
    } elseif ($idCategoria === false || $idCategoria <= 0) {
        $mensaje = "Selecciona una categoría válida.";
        $tipoMensaje = "error";
    } else {
        $rutaImagen = null;
        $errorImagen = false;

        if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES["imagen"]["error"] !== UPLOAD_ERR_OK) {
                $mensaje = "Ocurrió un error al subir la imagen.";
                $tipoMensaje = "error";
                $errorImagen = true;
            } elseif ($_FILES["imagen"]["size"] > 5 * 1024 * 1024) {
                $mensaje = "La imagen no puede superar los 5 MB.";
                $tipoMensaje = "error";
                $errorImagen = true;
            } else {
                $tmpPath = $_FILES["imagen"]["tmp_name"];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeReal = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);

                $extensionesPermitidas = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!array_key_exists($mimeReal, $extensionesPermitidas) || getimagesize($tmpPath) === false) {
                    $mensaje = "Formato de imagen no permitido. Usa JPG, PNG o WEBP.";
                    $tipoMensaje = "error";
                    $errorImagen = true;
                } else {
                    $directorioDestino = "../img/productos";
                    if (!is_dir($directorioDestino)) {
                        mkdir($directorioDestino, 0755, true);
                    }

                    $nombreArchivo = bin2hex(random_bytes(16)) . "." . $extensionesPermitidas[$mimeReal];
                    $destinoCompleto = $directorioDestino . "/" . $nombreArchivo;

                    if (move_uploaded_file($tmpPath, $destinoCompleto)) {
                        $rutaImagen = "img/productos/" . $nombreArchivo;
                    } else {
                        $mensaje = "No se pudo guardar la imagen en el servidor.";
                        $tipoMensaje = "error";
                        $errorImagen = true;
                    }
                }
            }
        }

        if (!$errorImagen) {
            $stmtInsertar = $conexion->prepare("
                INSERT INTO productos (
                    id_categoria,
                    nombre,
                    descripcion,
                    precio,
                    imagen,
                    disponible,
                    destacado
                ) VALUES (?, ?, ?, ?, ?, 1, ?)
            ");
            $stmtInsertar->bind_param(
                "issisi",
                $idCategoria,
                $nombre,
                $descripcion,
                $precio,
                $rutaImagen,
                $destacado
            );

            if ($stmtInsertar->execute()) {
                $mensaje = "Producto guardado correctamente.";
                $tipoMensaje = "exito";
            } else {
                $mensaje = "No se pudo guardar el producto en la base de datos.";
                $tipoMensaje = "error";
            }

            $stmtInsertar->close();
        }
    }
}

$resultadoCategorias = $conexion->query("
    SELECT id_categoria, nombre
    FROM categorias
    WHERE activo = 1
    ORDER BY nombre ASC
");
$categorias = $resultadoCategorias ? $resultadoCategorias->fetch_all(MYSQLI_ASSOC) : [];

$resultadoProductos = $conexion->query("
    SELECT
        p.id_producto,
        p.nombre,
        p.precio,
        p.disponible,
        p.destacado,
        c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON p.id_categoria = c.id_categoria
    ORDER BY p.id_producto DESC
");
$productos = $resultadoProductos ? $resultadoProductos->fetch_all(MYSQLI_ASSOC) : [];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar productos | Pizzas Los Navíos</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 16px;
            color: #292929;
            background: #f7f7f7;
        }

        h1,
        h2 {
            color: #333;
        }

        .barra-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e2e2e2;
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
            color: #333333;
            border: 1px solid #dddddd;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .nav-admin a.activo {
            background: #a62929;
            color: #ffffff;
            border-color: #a62929;
        }

        .formulario-tarjeta,
        .contenedor-tabla {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 28px;
        }

        label {
            display: block;
            margin-top: 14px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            margin-top: 6px;
        }

        input[type="checkbox"] {
            width: auto;
        }

        button {
            margin-top: 18px;
            padding: 12px 18px;
            cursor: pointer;
            background: #a62929;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #eee;
        }

        .mensaje {
            padding: 12px;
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

        .tabla-desplazable {
            overflow-x: auto;
        }

        .acciones-celda {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .enlace-editar {
            color: #1d4ed8;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .boton-tabla {
            margin-top: 0;
            padding: 8px 12px;
            font-size: 0.85rem;
        }
    </style>
</head>

<body>

    <div class="barra-admin">
        <h1 style="margin: 0;">Administración de productos</h1>

        <nav class="nav-admin">
            <a href="pedidos.php">Pedidos</a>
            <a href="productos.php" class="activo">Productos</a>
            <a href="categorias.php">Categorías</a>
        </nav>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje <?= escapar($tipoMensaje) ?>">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="productos.php" enctype="multipart/form-data" class="formulario-tarjeta">
        <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">

        <h2 style="margin-top: 0;">Agregar nuevo producto</h2>

        <label for="nombre">Nombre del producto</label>
        <input type="text" id="nombre" name="nombre" maxlength="150" required>

        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="3"></textarea>

        <label for="precio">Precio en pesos chilenos</label>
        <input type="number" id="precio" name="precio" min="1" step="1" required>

        <label for="id_categoria">Categoría</label>
        <select id="id_categoria" name="id_categoria" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria["id_categoria"] ?>">
                    <?= escapar($categoria["nombre"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="imagen">Imagen del producto (JPG, PNG o WEBP, máx. 5 MB)</label>
        <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

        <label style="font-weight: normal; margin-top: 16px;">
            <input type="checkbox" name="destacado" value="1">
            Mostrar como producto destacado
        </label>

        <button type="submit">Guardar producto</button>
    </form>

    <h2>Productos registrados</h2>

    <div class="contenedor-tabla tabla-desplazable">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Disponible</th>
                    <th>Destacado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($productos) === 0): ?>
                    <tr>
                        <td colspan="7">No hay productos registrados todavía.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td><?= (int) $producto["id_producto"] ?></td>
                            <td><?= escapar($producto["nombre"]) ?></td>
                            <td><?= escapar($producto["categoria"]) ?></td>
                            <td>$<?= number_format((int) $producto["precio"], 0, ",", ".") ?></td>
                            <td><?= $producto["disponible"] ? "Sí" : "No" ?></td>
                            <td><?= $producto["destacado"] ? "Sí" : "No" ?></td>
                            <td>
                                <div class="acciones-celda">
                                    <a href="editar_producto.php?id=<?= (int) $producto["id_producto"] ?>" class="enlace-editar">
                                        Editar
                                    </a>

                                    <form method="POST" action="cambiar_disponibilidad.php" style="margin: 0;">
                                        <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">
                                        <input type="hidden" name="id_producto" value="<?= (int) $producto["id_producto"] ?>">
                                        <button type="submit" class="boton-tabla">
                                            <?= $producto["disponible"] ? "Desactivar" : "Activar" ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <form method="POST" action="logout.php">
        <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">
        <button type="submit">Cerrar sesión</button>
    </form>

</body>

</html>