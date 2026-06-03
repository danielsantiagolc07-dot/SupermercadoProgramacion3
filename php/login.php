<?php
session_start();
include("conexion.php");

$error = "";
$success = "";
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'login';

// ─── REGISTRO ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registrar') {

    $nombre    = trim(mysqli_real_escape_string($conexion, $_POST['nombre']));
    $apellido  = trim(mysqli_real_escape_string($conexion, $_POST['apellido']));
    $correo    = trim(mysqli_real_escape_string($conexion, $_POST['correo']));
    $telefono  = trim(mysqli_real_escape_string($conexion, $_POST['telefono']));
    $direccion = trim(mysqli_real_escape_string($conexion, $_POST['direccion']));
    $password  = $_POST['password'];
    $confirmar = $_POST['confirmar'];

    if (empty($nombre) || empty($apellido) || empty($correo) || empty($password)) {
        $error = "Por favor completa todos los campos obligatorios.";
        $modo  = 'registro';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
        $modo  = 'registro';

    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
        $modo  = 'registro';

    } elseif ($password !== $confirmar) {
        $error = "Las contraseñas no coinciden.";
        $modo  = 'registro';

    } else {
        // Verificar correo duplicado
        $check = mysqli_query($conexion, "SELECT id_usuario FROM usuarios WHERE correo = '$correo'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Ya existe una cuenta con ese correo electrónico.";
            $modo  = 'registro';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $rol  = 'cliente'; // por defecto

            $sql = "INSERT INTO usuarios (nombre, apellido, correo, contraseña, telefono, direccion, rol)
                    VALUES ('$nombre', '$apellido', '$correo', '$hash', '$telefono', '$direccion', '$rol')";

            if (mysqli_query($conexion, $sql)) {
                $success = "¡Cuenta creada exitosamente! Ya puedes iniciar sesión.";
                $modo    = 'login';
            } else {
                $error = "Error al registrar: " . mysqli_error($conexion);
                $modo  = 'registro';
            }
        }
    }
}

// ─── LOGIN ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'login') {

    $correo   = trim(mysqli_real_escape_string($conexion, $_POST['correo']));
    $password = $_POST['password'];

    if (empty($correo) || empty($password)) {
        $error = "Por favor ingresa tu correo y contraseña.";
    } else {
        $sql       = "SELECT * FROM usuarios WHERE correo = '$correo' LIMIT 1";
        $resultado = mysqli_query($conexion, $sql);

        if ($resultado && mysqli_num_rows($resultado) === 1) {
            $usuario = mysqli_fetch_assoc($resultado);

            if (password_verify($password, $usuario['contraseña'])) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre']     = $usuario['nombre'];
                $_SESSION['apellido']   = $usuario['apellido'];
                $_SESSION['correo']     = $usuario['correo'];
                $_SESSION['rol']        = $usuario['rol'];

                // Redirigir según rol
                if ($usuario['rol'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: ../inicio.html");
                }
                exit();
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "No existe una cuenta con ese correo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $modo === 'registro' ? 'Registro' : 'Inicio de Sesión'; ?> - Supermercados El Líder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f6f1dc;
            font-family: 'Lato', Arial, sans-serif;
            padding: 20px;
        }

        /* ── Contenedor principal ── */
        .login-container {
            width: 420px;
            background: white;
            padding: 44px 40px 36px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            border: 2px solid #f0d46b;
            text-align: center;
            animation: aparecer 0.4s ease;
        }

        @keyframes aparecer {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .login-container h1 {
            font-family: 'Playfair Display', serif;
            color: #b8860b;
            font-size: 36px;
            letter-spacing: 2px;
            margin-bottom: 4px;
        }

        .login-container .subtitulo {
            color: #999;
            font-size: 13px;
            margin-bottom: 6px;
        }

        /* ── Tabs ── */
        .tabs {
            display: flex;
            border-radius: 9px;
            overflow: hidden;
            border: 2px solid #f0d46b;
            margin-bottom: 28px;
        }

        .tab-btn {
            flex: 1;
            padding: 10px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            color: #b8860b;
            transition: 0.25s;
            font-family: 'Lato', Arial, sans-serif;
        }

        .tab-btn.activo {
            background: #d4a017;
            color: white;
        }

        .tab-btn:hover:not(.activo) {
            background: #fef7e0;
        }

        /* ── Mensajes ── */
        .mensaje {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 13.5px;
            margin-bottom: 18px;
            text-align: left;
        }

        .mensaje.error {
            background: #fff0f0;
            border: 1px solid #f5b8b8;
            color: #c0392b;
        }

        .mensaje.success {
            background: #f0fff4;
            border: 1px solid #a0d9b0;
            color: #1e7e34;
        }

        /* ── Grupos de input ── */
        .input-group {
            margin-bottom: 16px;
            text-align: left;
        }

        .input-group label {
            display: block;
            margin-bottom: 6px;
            color: #8b6508;
            font-weight: bold;
            font-size: 13.5px;
        }

        .input-group input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14.5px;
            outline: none;
            transition: 0.3s;
            color: #333;
            font-family: 'Lato', Arial, sans-serif;
        }

        .input-group input:focus {
            border-color: #d4a017;
            box-shadow: 0 0 5px rgba(212,160,23,0.35);
        }

        .fila-dos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* ── Botón principal ── */
        .btn-login {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: #d4a017;
            color: white;
            font-size: 17px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
            font-family: 'Lato', Arial, sans-serif;
            margin-top: 6px;
        }

        .btn-login:hover {
            background: #b8860b;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(184,134,11,0.35);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* ── Footer ── */
        .footer-texto {
            margin-top: 20px;
            font-size: 12px;
            color: #aaa;
        }

        /* ── Ocultar panel ── */
        .panel { display: none; }
        .panel.visible { display: block; }

        /* ── Opcional obligatorio hint ── */
        .hint {
            font-size: 11.5px;
            color: #aaa;
            text-align: left;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>

<div class="login-container">

    <h1>EL LÍDER</h1>
    <p class="subtitulo">Sistema de gestión · Supermercados El Líder</p>

    <!-- Tabs -->
    <div class="tabs" style="margin-top:20px;">
        <button class="tab-btn <?php echo $modo === 'login'   ? 'activo' : ''; ?>"
                onclick="cambiarTab('login')">
            Iniciar sesión
        </button>
        <button class="tab-btn <?php echo $modo === 'registro' ? 'activo' : ''; ?>"
                onclick="cambiarTab('registro')">
            Registrarse
        </button>
    </div>

    <!-- Mensajes globales -->
    <?php if ($error):   ?><div class="mensaje error">⚠️ <?php echo htmlspecialchars($error);   ?></div><?php endif; ?>
    <?php if ($success): ?><div class="mensaje success">✅ <?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <!-- ══ PANEL LOGIN ══ -->
    <div class="panel <?php echo $modo === 'login' ? 'visible' : ''; ?>" id="panel-login">
        <form method="POST" action="login.php">
            <input type="hidden" name="accion" value="login">

            <div class="input-group">
                <label>Correo electrónico</label>
                <input type="email" name="correo"
                       placeholder="ejemplo@correo.com"
                       value="<?php echo isset($_POST['correo']) && $_POST['accion']==='login' ? htmlspecialchars($_POST['correo']) : ''; ?>"
                       required>
            </div>

            <div class="input-group">
                <label>Contraseña</label>
                <input type="password" name="password"
                       placeholder="Tu contraseña"
                       required>
            </div>

            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>
    </div>

    <!-- ══ PANEL REGISTRO ══ -->
    <div class="panel <?php echo $modo === 'registro' ? 'visible' : ''; ?>" id="panel-registro">
        <p class="hint">* Campos obligatorios</p>
        <form method="POST" action="login.php">
            <input type="hidden" name="accion" value="registrar">

            <div class="fila-dos">
                <div class="input-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre"
                           placeholder="Tu nombre"
                           value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>"
                           required>
                </div>
                <div class="input-group">
                    <label>Apellido *</label>
                    <input type="text" name="apellido"
                           placeholder="Tu apellido"
                           value="<?php echo isset($_POST['apellido']) ? htmlspecialchars($_POST['apellido']) : ''; ?>"
                           required>
                </div>
            </div>

            <div class="input-group">
                <label>Correo electrónico *</label>
                <input type="email" name="correo"
                       placeholder="ejemplo@correo.com"
                       value="<?php echo isset($_POST['correo']) && $_POST['accion']==='registrar' ? htmlspecialchars($_POST['correo']) : ''; ?>"
                       required>
            </div>

            <div class="fila-dos">
                <div class="input-group">
                    <label>Teléfono</label>
                    <input type="tel" name="telefono"
                           placeholder="300 123 4567"
                           value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>">
                </div>
                <div class="input-group" style="grid-column: span 1;">
                    <label>Dirección</label>
                    <input type="text" name="direccion"
                           placeholder="Tu dirección"
                           value="<?php echo isset($_POST['direccion']) ? htmlspecialchars($_POST['direccion']) : ''; ?>">
                </div>
            </div>

            <div class="fila-dos">
                <div class="input-group">
                    <label>Contraseña *</label>
                    <input type="password" name="password"
                           placeholder="Mín. 6 caracteres"
                           required>
                </div>
                <div class="input-group">
                    <label>Confirmar *</label>
                    <input type="password" name="confirmar"
                           placeholder="Repetir contraseña"
                           required>
                </div>
            </div>

            <button type="submit" class="btn-login">Crear cuenta</button>
        </form>
    </div>

    <p class="footer-texto">Sistema de gestión | Supermercados El Líder</p>
</div>

<script>
    function cambiarTab(tab) {
        document.querySelectorAll('.panel').forEach(p => p.classList.remove('visible'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('activo'));

        document.getElementById('panel-' + tab).classList.add('visible');
        event.currentTarget.classList.add('activo');
    }
</script>

</body>
</html>
