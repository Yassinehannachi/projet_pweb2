<?php
/**
 * Uber-Cueillette — Page de connexion
 * Authentification avec détection automatique du rôle
 */

$pageTitle = 'Connexion';
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    header('Location: ' . (isAgriculteur() ? 'dashboard_agriculteur.php' : 'dashboard_ouvrier.php'));
    exit;
}

$error = '';
$pseudo = '';

// ── Traitement du formulaire ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo   = cleanInput($_POST['pseudo'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($pseudo) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $user = null;
        $role = '';

        // Chercher dans la table agriculteur
        $stmt = $conn->prepare("SELECT id_agriculteur AS id, nom, prenom, pseudo, password FROM agriculteur WHERE pseudo = ?");
        $stmt->bind_param("s", $pseudo);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $role = 'agriculteur';
        } else {
            // Chercher dans la table ouvrier
            $stmt2 = $conn->prepare("SELECT id_ouvrier AS id, nom, prenom, pseudo, password, photo FROM ouvrier WHERE pseudo = ?");
            $stmt2->bind_param("s", $pseudo);
            $stmt2->execute();
            $result2 = $stmt2->get_result();

            if ($result2->num_rows === 1) {
                $user = $result2->fetch_assoc();
                $role = 'ouvrier';
            }
        }

        // Vérifier le mot de passe
        if ($user && password_verify($password, $user['password'])) {
            // Créer la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['pseudo']  = $user['pseudo'];
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['prenom']  = $user['prenom'];
            $_SESSION['role']    = $role;

            if ($role === 'ouvrier' && isset($user['photo'])) {
                $_SESSION['photo'] = $user['photo'];
            }

            setFlashSuccess('Bienvenue, ' . htmlspecialchars($user['prenom']) . ' !');

            // Rediriger vers le tableau de bord approprié
            header('Location: ' . ($role === 'agriculteur' ? 'dashboard_agriculteur.php' : 'dashboard_ouvrier.php'));
            exit;
        } else {
            $error = 'Pseudo ou mot de passe incorrect.';
        }
    }
}

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Connexion</li>
            </ol>
        </nav>
        <h1>Connexion</h1>
        <p>Connectez-vous à votre espace personnel.</p>
    </div>
</div>

<section class="auth-page" style="padding-top:40px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="row g-0 shadow-lg rounded-4 overflow-hidden">

                    <!-- Left: Illustration -->
                    <div class="col-lg-5 d-none d-lg-block">
                        <div class="auth-illustration">
                            <div style="font-size:4rem;margin-bottom:24px;"><i class="bi bi-leaf" style="color:var(--green-400);"></i></div>
                            <h3>Heureux de vous revoir !</h3>
                            <p class="mb-4">Connectez-vous pour accéder à votre tableau de bord, gérer vos offres et suivre vos candidatures.</p>

                            <div class="mt-auto pt-4" style="border-top:1px solid rgba(255,255,255,0.15);">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <i class="bi bi-shield-check" style="font-size:1.5rem;"></i>
                                    <span>Connexion sécurisée</span>
                                </div>
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <i class="bi bi-speedometer2" style="font-size:1.5rem;"></i>
                                    <span>Accès instantané au dashboard</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-bell" style="font-size:1.5rem;"></i>
                                    <span>Notifications en temps réel</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Login Form -->
                    <div class="col-lg-7">
                        <div style="padding:48px 40px;background:#fff;height:100%;">

                            <div class="text-center mb-4">
                                <img src="assets/images/logo.png" alt="Uber-Cueillette" style="height:50px;margin-bottom:16px;">
                                <h3>Connexion</h3>
                                <p class="text-muted">Entrez vos identifiants pour continuer</p>
                            </div>

                            <!-- Flash Messages -->
                            <?php echo displayFlashMessages(); ?>

                            <!-- Error -->
                            <?php if ($error): ?>
                                <div class="uc-alert uc-alert-danger mb-4">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                    <?php echo $error; ?>
                                </div>
                            <?php endif; ?>

                            <form id="form-connexion" method="POST" novalidate>
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="pseudo" name="pseudo"
                                           placeholder="Pseudo" required autofocus
                                           value="<?php echo htmlspecialchars($pseudo); ?>">
                                    <label for="pseudo"><i class="bi bi-person me-2"></i>Pseudo</label>
                                </div>

                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control" id="password" name="password"
                                           placeholder="Mot de passe" required>
                                    <label for="password"><i class="bi bi-lock me-2"></i>Mot de passe</label>
                                </div>

                                <button type="submit" class="btn btn-uc-primary w-100 py-3 mb-3">
                                    <i class="bi bi-box-arrow-in-right me-2"></i> Se connecter
                                </button>

                                <div class="text-center">
                                    <p class="mb-0">
                                        Pas encore de compte ?
                                        <a href="inscription.php" class="text-green fw-600">Créer un compte</a>
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
