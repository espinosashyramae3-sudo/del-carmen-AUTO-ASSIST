
<?php

require_once __DIR__ . "/php/fastapi_services.php";

$result = getServicesFromFastAPI();

?>

<!DOCTYPE html>
<html>
<head>
    <title>FastAPI Integration Test</title>
</head>
<body>

    <h1>FastAPI Integration Test</h1>

    <h3>
        <?= htmlspecialchars($result["message"]) ?>
    </h3>

    <?php if ($result["success"]): ?>

        <p>PHP successfully received data from FastAPI.</p>

        <h3>Available Repair Services</h3>

        <?php foreach ($result["data"] as $service): ?>

            <p>
                <?= htmlspecialchars($service["service_name"] ?? "Service") ?>
            </p>

        <?php endforeach; ?>

    <?php else: ?>

        <p><?= htmlspecialchars($result["message"]) ?></p>

    <?php endif; ?>

</body>
</html>
