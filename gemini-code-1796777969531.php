<?php
mysqli_report(MYSQLI_REPORT_OFF);

function getMeta($path) {
    $ch = curl_init("http://169.254.169.254/latest/api/token");
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => "PUT", CURLOPT_HTTPHEADER => ["X-aws-ec2-metadata-token-ttl-seconds: 60"], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1]);
    $token = curl_exec($ch);
    if (!$token) return "instancia-local";
    $ch2 = curl_init("http://169.254.169.254/latest/meta-data/" . $path);
    curl_setopt_array($ch2, [CURLOPT_HTTPHEADER => ["X-aws-ec2-metadata-token: $token"], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1]);
    return curl_exec($ch2) ?: "desconocido";
}

$instanceId = getMeta("instance-id");
$az = getMeta("placement/availability-zone");

$dbHost = getenv("DB_HOST") ?: "PENDIENTE_ENDPOINT_RDS";
$dbUser = getenv("DB_USER") ?: "vegeta";
$dbPass = getenv("DB_PASS") ?: "";
$dbName = getenv("DB_NAME") ?: "techstore_la";
$s3Img  = getenv("S3_IMG")  ?: "";

$conn = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
$dbOk = ($conn && !$conn->connect_error);
$msg  = "";

if ($dbOk) {
    $conn->query("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        categoria VARCHAR(60) NOT NULL,
        precio INT NOT NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST["nombre"])) {
        $stmt = $conn->prepare("INSERT INTO productos (nombre, categoria, precio) VALUES (?, ?, ?)");
        $precio = (int)$_POST["precio"];
        $stmt->bind_param("ssi", $_POST["nombre"], $_POST["categoria"], $precio);
        $stmt->execute();
        $msg = "Producto registrado en RDS Multi-AZ.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>TechStore Cloud — LA</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 20px; }
        .card { max-width: 760px; margin: auto; background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
        .badge { display: inline-block; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: bold; margin: 4px 4px 12px 0; }
        .ec2 { background: #dbeafe; color: #1e40af; }
        .ok { background: #dcfce7; color: #166534; }
        .err { background: #fee2e2; color: #991b1b; }
        img { width: 100%; max-height: 210px; object-fit: cover; border-radius: 8px; margin-bottom: 16px; }
        input, select, button { width: 100%; padding: 10px; margin: 6px 0 12px; box-sizing: border-box; }
        button { background: #1b365d; color: #fff; border: none; font-weight: bold; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #1b365d; color: #fff; }
    </style>
</head>
<body>
<div class="card">
    <h2>TechStore Cloud — Arquitectura 3 Capas (LA)</h2>
    <div>
        <span class="badge ec2">Servidor EC2: <?= htmlspecialchars($instanceId) ?></span>
        <span class="badge ec2">AZ: <?= htmlspecialchars($az) ?></span>
        <span class="badge <?= $dbOk ? 'ok' : 'err' ?>">
            RDS MySQL: <?= $dbOk ? 'Conectado (Multi-AZ)' : 'Sin conexión (' . htmlspecialchars($conn->connect_error ?? '') . ')' ?>
        </span>
    </div>

    <?php if ($s3Img): ?>
        <img src="<?= htmlspecialchars($s3Img) ?>" alt="Banner estático desde Amazon S3">
    <?php endif; ?>

    <?php if ($msg): ?><p style="color:#166534;font-weight:bold;"><?= $msg ?></p><?php endif; ?>

    <form method="POST">
        <label>Nombre del producto:</label>
        <input type="text" name="nombre" placeholder="Ej: Monitor 27 pulgadas 144Hz" required>
        <label>Categoría:</label>
        <select name="categoria">
            <option value="Hardware">Hardware</option>
            <option value="Periféricos">Periféricos</option>
            <option value="Redes">Redes</option>
        </select>
        <label>Precio (CLP):</label>
        <input type="number" name="precio" placeholder="Ej: 189990" required>
        <button type="submit">Agregar al Catálogo RDS</button>
    </form>

    <?php if ($dbOk): ?>
        <table>
            <tr><th>ID</th><th>Producto</th><th>Categoría</th><th>Precio</th></tr>
            <?php
            $res = $conn->query("SELECT * FROM productos ORDER BY id DESC LIMIT 10");
            while ($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['categoria']) ?></td>
                    <td>$<?= number_format($row['precio'], 0, ',', '.') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>
</body>
</html>