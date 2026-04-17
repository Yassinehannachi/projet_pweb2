<?php
/**
 * Uber-Cueillette — Page d'inscription
 * Formulaire d'inscription pour agriculteurs et ouvriers
 * Avec validation côté serveur de toutes les règles métier
 */

$pageTitle = 'Inscription';
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    header('Location: ' . (isAgriculteur() ? 'dashboard_agriculteur.php' : 'dashboard_ouvrier.php'));
    exit;
}

$errors  = [];
$success = '';
$formData = [];

// ── Traitement du formulaire ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer et nettoyer les données
    $role      = cleanInput($_POST['role'] ?? '');
    $nom       = cleanInput($_POST['nom'] ?? '');
    $prenom    = cleanInput($_POST['prenom'] ?? '');
    $cin       = cleanInput($_POST['cin'] ?? '');
    $email     = cleanInput($_POST['email'] ?? '');
    $pseudo    = cleanInput($_POST['pseudo'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $adresse   = cleanInput($_POST['adresse'] ?? '');
    $description = cleanInput($_POST['description'] ?? '');

    // Conserver les données saisies pour le repopulation
    $formData = $_POST;

    // ── Validations ──
    if (!in_array($role, ['agriculteur', 'ouvrier'])) {
        $errors[] = 'Veuillez choisir un rôle (Agriculteur ou Ouvrier).';
    }

    if (empty($nom) || !preg_match('/^[a-zA-ZÀ-ÿ\s\'-]+$/', $nom)) {
        $errors[] = 'Le nom est requis et doit contenir uniquement des lettres.';
    }

    if (empty($prenom) || !preg_match('/^[a-zA-ZÀ-ÿ\s\'-]+$/', $prenom)) {
        $errors[] = 'Le prénom est requis et doit contenir uniquement des lettres.';
    }

    if (!validateCIN($cin)) {
        $errors[] = 'Le CIN doit contenir exactement 8 chiffres.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Veuillez entrer une adresse email valide.';
    }

    if (!validatePseudo($pseudo)) {
        $errors[] = 'Le pseudo doit contenir uniquement des lettres (sans espaces ni chiffres).';
    }

    if (!validatePassword($password)) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères (lettres/chiffres) et se terminer par $ ou #.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    // Vérifier l'unicité du pseudo, email, CIN dans les DEUX tables
    if (empty($errors)) {
        foreach (['agriculteur', 'ouvrier'] as $table) {
            $stmtCheck = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE pseudo = ? OR email = ? OR CIN = ?");
            $stmtCheck->bind_param("sss", $pseudo, $email, $cin);
            $stmtCheck->execute();
            $result = $stmtCheck->get_result()->fetch_assoc();
            if ($result['cnt'] > 0) {
                // Vérifier lequel est en double
                $stmtPseudo = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE pseudo = ?");
                $stmtPseudo->bind_param("s", $pseudo);
                $stmtPseudo->execute();
                if ($stmtPseudo->get_result()->fetch_assoc()['cnt'] > 0) {
                    $errors[] = 'Ce pseudo est déjà utilisé.';
                }

                $stmtEmail = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE email = ?");
                $stmtEmail->bind_param("s", $email);
                $stmtEmail->execute();
                if ($stmtEmail->get_result()->fetch_assoc()['cnt'] > 0) {
                    $errors[] = 'Cette adresse email est déjà utilisée.';
                }

                $stmtCIN = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE CIN = ?");
                $stmtCIN->bind_param("s", $cin);
                $stmtCIN->execute();
                if ($stmtCIN->get_result()->fetch_assoc()['cnt'] > 0) {
                    $errors[] = 'Ce CIN est déjà enregistré.';
                }
            }
        }
    }

    // Gestion de la photo (ouvrier uniquement)
    $photoPath = null;
    if ($role === 'ouvrier' && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $fileType = $_FILES['photo']['type'];
        $fileSize = $_FILES['photo']['size'];

        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = 'La photo doit être au format JPG, PNG ou WebP.';
        } elseif ($fileSize > 2 * 1024 * 1024) { // 2MB max
            $errors[] = 'La photo ne doit pas dépasser 2 Mo.';
        } else {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photoName = 'ouvrier_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $photoPath = 'uploads/' . $photoName;
        }
    }

    // ── Insertion en base ──
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        if ($role === 'agriculteur') {
            $stmt = $conn->prepare("INSERT INTO agriculteur (nom, prenom, CIN, email, adresse, pseudo, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $nom, $prenom, $cin, $email, $adresse, $pseudo, $hashedPassword);
        } else {
            $stmt = $conn->prepare("INSERT INTO ouvrier (nom, prenom, CIN, email, photo, description, pseudo, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $nom, $prenom, $cin, $email, $photoPath, $description, $pseudo, $hashedPassword);
        }

        if ($stmt->execute()) {
            // Déplacer la photo si nécessaire
            if ($photoPath && isset($_FILES['photo'])) {
                move_uploaded_file($_FILES['photo']['tmp_name'], $photoPath);
            }

            setFlashSuccess('Inscription réussie ! Vous pouvez maintenant vous connecter.');
            header('Location: connexion.php');
            exit;
        } else {
            $errors[] = 'Erreur lors de l\'inscription. Veuillez réessayer.';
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
                <li class="breadcrumb-item active">Inscription</li>
            </ol>
        </nav>
        <h1>Créer un compte</h1>
        <p>Rejoignez la communauté Uber-Cueillette en quelques minutes.</p>
    </div>
</div>

<section class="auth-page" style="padding-top:40px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="uc-form-card">
                    <div class="uc-form-header">
                        <img src="assets/images/logo.png" alt="Uber-Cueillette" style="height:50px;margin-bottom:16px;">
                        <h2>Inscription</h2>
                        <p>Choisissez votre rôle et remplissez le formulaire ci-dessous</p>
                    </div>

                    <div class="uc-form-body">
                        <!-- Afficher les erreurs -->
                        <?php if (!empty($errors)): ?>
                            <div class="uc-alert uc-alert-danger mb-4">
                                <div>
                                    <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Erreur(s) :</strong>
                                    <ul class="mb-0 mt-2">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?php echo $error; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form id="form-inscription" method="POST" enctype="multipart/form-data" novalidate>

                            <!-- ── Sélection du rôle ── -->
                            <h5 class="mb-3"><i class="bi bi-person-badge me-2 text-green"></i>Je suis un(e)...</h5>
                            <div class="role-selector mb-4">
                                <div class="role-card <?php echo (($formData['role'] ?? '') === 'agriculteur') ? 'selected' : ''; ?>">
                                    <input type="radio" name="role" value="agriculteur"
                                           <?php echo (($formData['role'] ?? '') === 'agriculteur') ? 'checked' : ''; ?>>
                                    <div class="role-icon"><i class="bi bi-tree" style="font-size:2.5rem;color:var(--green-600);"></i></div>
                                    <h5>Agriculteur</h5>
                                    <p>Je cherche des ouvriers pour ma récolte</p>
                                </div>
                                <div class="role-card <?php echo (($formData['role'] ?? '') === 'ouvrier') ? 'selected' : ''; ?>">
                                    <input type="radio" name="role" value="ouvrier"
                                           <?php echo (($formData['role'] ?? '') === 'ouvrier') ? 'checked' : ''; ?>>
                                    <div class="role-icon"><i class="bi bi-person-workspace" style="font-size:2.5rem;color:var(--green-600);"></i></div>
                                    <h5>Ouvrier</h5>
                                    <p>Je cherche du travail saisonnier</p>
                                </div>
                            </div>

                            <!-- ── Informations personnelles ── -->
                            <h5 class="mb-3"><i class="bi bi-person me-2 text-green"></i>Informations personnelles</h5>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="nom" name="nom"
                                               placeholder="Nom" data-validate="nom" required
                                               value="<?php echo htmlspecialchars($formData['nom'] ?? ''); ?>">
                                        <label for="nom">Nom *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="prenom" name="prenom"
                                               placeholder="Prénom" data-validate="prenom" required
                                               value="<?php echo htmlspecialchars($formData['prenom'] ?? ''); ?>">
                                        <label for="prenom">Prénom *</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="cin" name="cin"
                                               placeholder="CIN" data-validate="cin" required maxlength="8"
                                               value="<?php echo htmlspecialchars($formData['cin'] ?? ''); ?>">
                                        <label for="cin">CIN (8 chiffres) *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="email" class="form-control" id="email" name="email"
                                               placeholder="Email" data-validate="email" required
                                               value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>">
                                        <label for="email">Email *</label>
                                    </div>
                                </div>
                            </div>

                            <!-- ── Champs spécifiques Agriculteur ── -->
                            <div id="fields-agriculteur" style="display:<?php echo (($formData['role'] ?? '') === 'agriculteur') ? 'block' : 'none'; ?>;">
                                <div class="form-floating mb-3">
                                    <textarea class="form-control" id="adresse" name="adresse"
                                              placeholder="Adresse" style="height:80px;"><?php echo htmlspecialchars($formData['adresse'] ?? ''); ?></textarea>
                                    <label for="adresse">Adresse</label>
                                </div>
                            </div>

                            <!-- ── Champs spécifiques Ouvrier ── -->
                            <div id="fields-ouvrier" style="display:<?php echo (($formData['role'] ?? '') === 'ouvrier') ? 'block' : 'none'; ?>;">
                                <div class="mb-3">
                                    <label for="photo" class="form-label fw-500">Photo de profil</label>
                                    <input type="file" class="form-control" id="photo" name="photo"
                                           accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text">JPG, PNG ou WebP. Max 2 Mo.</div>
                                </div>
                                <div class="form-floating mb-3">
                                    <textarea class="form-control" id="description" name="description"
                                              placeholder="Description" style="height:100px;"><?php echo htmlspecialchars($formData['description'] ?? ''); ?></textarea>
                                    <label for="description">Décrivez votre expérience</label>
                                </div>
                            </div>

                            <!-- ── Identifiants ── -->
                            <h5 class="mb-3 mt-4"><i class="bi bi-key me-2 text-green"></i>Identifiants de connexion</h5>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="pseudo" name="pseudo"
                                       placeholder="Pseudo" data-validate="pseudo" required
                                       value="<?php echo htmlspecialchars($formData['pseudo'] ?? ''); ?>">
                                <label for="pseudo">Pseudo (lettres uniquement) *</label>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="password" name="password"
                                               placeholder="Mot de passe" data-validate="password" required>
                                        <label for="password">Mot de passe *</label>
                                    </div>
                                    <div class="form-text">Min 8 caractères, lettres/chiffres, finir par $ ou #</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="confirm_password"
                                               name="confirm_password" placeholder="Confirmer" required>
                                        <label for="confirm_password">Confirmer le mot de passe *</label>
                                    </div>
                                </div>
                            </div>

                            <!-- ── Submit ── -->
                            <button type="submit" class="btn btn-uc-primary w-100 py-3">
                                <i class="bi bi-person-plus me-2"></i> Créer mon compte
                            </button>

                            <p class="text-center mt-4 mb-0">
                                Vous avez déjà un compte ?
                                <a href="connexion.php" class="text-green fw-600">Se connecter</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
