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

    $accion = trim((string) ($_POST["accion"] ?? ""));

    if ($accion === "crear") {
        $nombre = trim((string) ($_POST["nombre"] ?? ""));
        $descripcion = trim((string) ($_POST["descripcion"] ?? ""));

        if ($nombre === "" || mb_strlen($nombre) > 100) {
            $mensaje = "Ingresa un nombre válido para la categoría (máximo 100 caracteres).";
            $tipoMensaje = "error";
        } else {
            $stmtCrear = $conexion->prepare("
                INSERT INTO categorias (nombre, descripcion, activo)
                VALUES (?, ?, 1)
            ");
            $stmtCrear->bind_param("ss", $nombre, $descripcion);

            if ($stmtCrear->execute()) {
                $mensaje = "Categoría creada correctamente.";
                $tipoMensaje = "exito";
            } else {
                $mensaje = "No se pudo crear la categoría.";
                $tipoMensaje = "error";
            }

            $stmtCrear->close();
        }
    } elseif ($accion === "editar") {
        $idCategoria = filter_var($_POST["id_categoria"] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($_POST["nombre"] ?? ""));
        $descripcion = trim((string) ($_POST["descripcion"] ?? ""));

        if ($idCategoria === false || $idCategoria <= 0 || $nombre === "" || mb_strlen($nombre) > 100) {
            $mensaje = "Datos inválidos al actualizar la categoría.";
            $tipoMensaje = "error";
        } else {
            $stmtEditar = $conexion->prepare("
                UPDATE categorias
                SET nombre = ?, descripcion = ?
                WHERE id_categoria = ?
            ");
            $stmtEditar->bind_param("ssi", $nombre, $descripcion, $idCategoria);

            if ($stmtEditar->execute()) {
                $mensaje = "Categoría actualizada correctamente.";
                $tipoMensaje = "exito";
            } else {
                $mensaje = "No se pudo actualizar la categoría.";
                $tipoMensaje = "error";
            }

            $stmtEditar->close();
        }
    } elseif ($accion === "cambiar_estado") {
        $idCategoria = filter_var($_POST["id_categoria"] ?? null, FILTER_VALIDATE_INT);

        if ($idCategoria === false || $idCategoria <= 0) {
            $mensaje = "Identificador de categoría inválido.";
            $tipoMensaje = "error";
        } else {
            $stmtEstado = $conexion->prepare("
                UPDATE categorias
                SET activo = NOT activo
                WHERE id_categoria = ?
            ");
            $stmtEstado->bind_param("i", $idCategoria);

            if ($stmtEstado->execute()) {
                $mensaje = "Estado de la categoría actualizado.";
                $tipoMensaje = "exito";
            } else {
                $mensaje = "No se pudo cambiar el estado de la categoría.";
                $tipoMensaje = "error";
            }

            $stmtEstado->close();
        }
    }
}

$resultadoCategorias = $conexion->query("
    SELECT id_categoria, nombre, descripcion, activo
    FROM categorias
    ORDER BY id_categoria ASC
");
$categorias = $resultadoCategorias ? $resultadoCategorias->fetch_all(MYSQLI_ASSOC) : [];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar categorías | Pizzas Los Navíos</title>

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
        textarea {
            box-sizing: border-box;
            width: 100%;
            padding: 10px;
            margin-top: 6px;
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
            vertical-align: top;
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

        .input-inline {
            margin-top: 0;
            padding: 7px 9px;
            font-size: 0.9rem;
        }

        .boton-tabla {
            margin-top: 0;
            padding: 8px 12px;
            font-size: 0.85rem;
        }

        .boton-secundario-admin {
            background: #374151;
        }
    </style>
</head>

<body>

    <div class="barra-admin">
        <h1 style="margin: 0;">Administración de categorías</h1>

        <nav class="nav-admin">
            <a href="pedidos.php">Pedidos</a>
            <a href="productos.php">Productos</a>
            <a href="categorias.php" class="activo">Categorías</a>
        </nav>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="mensaje <?= escapar($tipoMensaje) ?>">
            <?= escapar($mensaje) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="categorias.php" class="formulario-tarjeta">
        <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">
        <input type="hidden" name="accion" value="crear">

        <h2 style="margin-top: 0;">Agregar nueva categoría</h2>

        <label for="nombre">Nombre de la categoría</label>
        <input type="text" id="nombre" name="nombre" maxlength="100" required>

        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="2"></textarea>

        <button type="submit">Guardar categoría</button>
    </form>

    <h2>Categorías registradas</h2>

    <div class="contenedor-tabla tabla-desplazable">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre y descripción</th>
                    <th>Activa</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($categorias) === 0): ?>
                    <tr>
                        <td colspan="4">No hay categorías registradas.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categorias as $categoria): ?>
                        <tr>
                            <td><?= (int) $categoria["id_categoria"] ?></td>
                            <td>
                                <form method="POST" action="categorias.php" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                    <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">
                                    <input type="hidden" name="accion" value="editar">
                                    <input type="hidden" name="id_categoria" value="<?= (int) $categoria["id_categoria"] ?>">

                                    <input
                                        type="text"
                                        name="nombre"
                                        class="input-inline"
                                        style="max-width: 210px;"
                                        maxlength="100"
                                        value="<?= escapar($categoria["nombre"]) ?>"
                                        required>

                                    <input
                                        type="text"
                                        name="descripcion"
                                        class="input-inline"
                                        style="max-width: 280px;"
                                        maxlength="255"
                                        value="<?= escapar($categoria["descripcion"] ?? "") ?>"
                                        placeholder="Descripción">

                                    <button type="submit" class="boton-tabla boton-secundario-admin">
                                        Guardar
                                    </button>
                                </form>
                            </td>
                            <td><?= $categoria["activo"] ? "Sí" : "No" ?></td>
                            <td>
                                <form method="POST" action="categorias.php">
                                    <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">
                                    <input type="hidden" name="accion" value="cambiar_estado">
                                    <input type="hidden" name="id_categoria" value="<?= (int) $categoria["id_categoria"] ?>">

                                    <button type="submit" class="boton-tabla">
                                        <?= $categoria["activo"] ? "Desactivar" : "Activar" ?>
                                    </button>
                                </form>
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