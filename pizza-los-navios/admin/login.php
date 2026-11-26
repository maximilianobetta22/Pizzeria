<?php

require_once "sesion.php";
require_once "../config/conexion.php";

function escapar($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

if (!empty($_SESSION["id_administrador"])) {
    header("Location: pedidos.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token_csrf"] ?? "";

    if (!hash_equals($_SESSION["token_csrf"], $token)) {
        http_response_code(403);
        exit("Solicitud no válida.");
    }

    $usuario = trim((string) ($_POST["usuario"] ?? ""));
    $contrasena = (string) ($_POST["contrasena"] ?? "");

    if ($usuario === "" || $contrasena === "") {
        $error = "Ingresa tu usuario y contraseña.";
    } else {
        $stmt = $conexion->prepare("
            SELECT id_administrador, usuario, contrasena
            FROM administradores
            WHERE usuario = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $admin = $resultado->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($contrasena, $admin["contrasena"])) {
            session_regenerate_id(true);
            $_SESSION["id_administrador"] = (int) $admin["id_administrador"];
            $_SESSION["usuario_admin"] = $admin["usuario"];

            header("Location: pedidos.php");
            exit;
        } else {
            $error = "Usuario o contraseña incorrectos.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso administración | Pizzas Los Navíos</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            color: #292929;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
        }

        .caja-login {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }

        h1 {
            margin: 0 0 6px;
            font-size: 1.5rem;
            color: #a62929;
        }

        p {
            margin: 0 0 20px;
            color: #666;
            font-size: 0.92rem;
        }

        label {
            display: block;
            margin-top: 14px;
            font-weight: bold;
            font-size: 0.9rem;
        }

        input {
            box-sizing: border-box;
            width: 100%;
            padding: 11px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 0.95rem;
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            background: #a62929;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
        }

        .error {
            background: #ffe0e0;
            color: #9b1c1c;
            padding: 10px 12px;
            border-radius: 6px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }

        .enlace-volver {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #555;
            text-decoration: none;
            font-size: 0.88rem;
        }
    </style>
</head>

<body>

    <div class="caja-login">
        <h1>Pizzas Los Navíos</h1>
        <p>Panel de administración</p>

        <?php if ($error !== ""): ?>
            <div class="error"><?= escapar($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="token_csrf" value="<?= escapar($_SESSION["token_csrf"]) ?>">

            <label for="usuario">Usuario</label>
            <input type="text" id="usuario" name="usuario" required autofocus>

            <label for="contrasena">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena" required>

            <button type="submit">Ingresar</button>
        </form>

        <a href="../index.php" class="enlace-volver">Volver al sitio público</a>
    </div>

</body>

</html>