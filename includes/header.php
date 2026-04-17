<?php
/**
 * Uber-Cueillette — Header / Barre de navigation
 * Navbar responsive Bootstrap 5 avec détection de rôle
 */

// Inclure auth_check pour les fonctions de session
require_once __DIR__ . '/auth_check.php';

// Déterminer la page active pour le style
$currentPage = basename($_SERVER['PHP_SELF']);

// Vérifier si on est sur la page d'accueil (pour le style transparent de la navbar)
$isHomePage = ($currentPage === 'index.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Uber-Cueillette — Plateforme de mise en relation entre agriculteurs et ouvriers saisonniers pour la cueillette en Tunisie.">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — Uber-Cueillette' : 'Uber-Cueillette — Récoltez ensemble'; ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar navbar-expand-lg uc-navbar" id="mainNavbar" data-transparent="true">
    <div class="container">

        <!-- Logo -->
        <a class="navbar-brand" href="index.php">
            <img src="assets/images/logo_blanc.png" alt="Uber-Cueillette" class="logo-white" id="navLogoWhite">
            <img src="assets/images/logo.png" alt="Uber-Cueillette" class="logo-dark" id="navLogoDark">
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="navbarContent">
            <ul class="navbar-nav me-auto ms-lg-4">
                <?php if (!isLoggedIn()): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>"
                       href="index.php">Accueil</a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'offres.php' ? 'active' : ''; ?>"
                       href="offres.php">Offres</a>
                </li>

                <?php if (isAgriculteur()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'dashboard_agriculteur.php' ? 'active' : ''; ?>"
                           href="dashboard_agriculteur.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'mes_offres.php' ? 'active' : ''; ?>"
                           href="mes_offres.php">Mes offres</a>
                    </li>
                <?php elseif (isOuvrier()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'dashboard_ouvrier.php' ? 'active' : ''; ?>"
                           href="dashboard_ouvrier.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'mes_candidatures.php' ? 'active' : ''; ?>"
                           href="mes_candidatures.php">Mes candidatures</a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right Side: Auth -->
            <div class="nav-auth d-flex align-items-center gap-2">
                <?php if (isLoggedIn()): ?>
                    <!-- Logged-in User Dropdown -->
                    <div class="dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#"
                           role="button" data-bs-toggle="dropdown">
                            <div style="width:34px;height:34px;border-radius:10px;background:var(--green-600);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:0.85rem;">
                                <?php echo strtoupper(substr($_SESSION['prenom'] ?? 'U', 0, 1) . substr($_SESSION['nom'] ?? '', 0, 1)); ?>
                            </div>
                            <span class="d-none d-lg-inline"><?php echo getUserFullName(); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3" style="min-width:220px;">
                            <li class="px-3 py-2">
                                <small class="text-muted">
                                    <i class="bi bi-<?php echo isAgriculteur() ? 'tree' : 'person-workspace'; ?> me-1"></i>
                                    <?php echo isAgriculteur() ? 'Agriculteur' : 'Ouvrier'; ?>
                                </small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="profil.php">
                                    <i class="bi bi-person"></i> Mon profil
                                </a>
                            </li>
                            <?php if (isAgriculteur()): ?>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="dashboard_agriculteur.php">
                                        <i class="bi bi-speedometer2"></i> Tableau de bord
                                    </a>
                                </li>
                            <?php else: ?>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="dashboard_ouvrier.php">
                                        <i class="bi bi-speedometer2"></i> Tableau de bord
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="deconnexion.php">
                                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Guest -->
                    <a href="connexion.php" class="btn btn-nav-login btn-sm-uc" title="Connexion">
                        <i class="bi bi-person"></i>
                    </a>
                    <a href="inscription.php" class="btn btn-nav-signup btn-sm-uc">S'inscrire</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content Container -->
<main>
