<?php
require_once __DIR__ . "/../php/auth_helpers.php";

// Get the role from the URL (?role=client or ?role=admin), default to 'client'
$role = $_GET['role'] ?? 'client';
if ($role !== 'client' && $role !== 'admin') {
    $role = 'client';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#d9bd13">
  <meta name="description" content="Choose whether to continue as a customer or service provider with Del Carmen Poblacion Auto Assist.">
  <title>Continue as | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/style.css/Client_Role_Select.css">
</head>
<body>
  <main class="role-page">
    <section class="role-card" aria-labelledby="roleTitle">
      <img
        class="role-logo"src="../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"        alt="Del Carmen Poblacion Auto Assist"
      >
      <h1 id="roleTitle">Welcome to Del Carmen Poblacion Auto Assist</h1>
      <p class="role-subtitle">Find Local Vehicle Repair Services</p>

<nav class="role-options" aria-label="Choose how to continue">

  <a class="role-button" href="User_login.php">
    Continue as Customer
</a>

    <div class="role-divider" aria-hidden="true">
        <span>or</span>
    </div>

    <a class="role-button" href="User_login.php">
        Continue as Admin
    </a>

</nav>
    </section>
  </main>
</body>
</html>