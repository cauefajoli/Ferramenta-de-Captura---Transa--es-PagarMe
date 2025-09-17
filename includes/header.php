<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Painel'; ?> - Rua do Café</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <img src="assets/img/logo-ruadocafe.svg" alt="Logo Rua do Café">
            </a>
        </div>
        <ul class="nav flex-column sidebar-nav">
            <li class="nav-title">Navegação</li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($currentPage == 'capturar-pagamentos.php') ? 'active' : ''; ?>" href="capturar-pagamentos.php">
                    <i class="bi bi-credit-card-2-front"></i> Capturar Pagamentos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo ($currentPage == 'recebedores.php') ? 'active' : ''; ?>" href="recebedores.php">
                    <i class="bi bi-people-fill"></i> Recebedores
                </a>
            </li>
        </ul>
    </nav>

    <div class="main-wrapper">
        <main class="content-area">