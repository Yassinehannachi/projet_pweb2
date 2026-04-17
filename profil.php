<?php
/**
 * Uber-Cueillette — Profil utilisateur
 * Édition du profil pour agriculteurs et ouvriers
 */

$pageTitle = 'Mon profil';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireLogin();

$userId = getUserId();
$role   = getUserRole();
$errors = [];
$success = '';

// Récupérer les données actuelles
if ($role === 'agriculteur') {
    $stmt = $conn->prepare("SELECT * FROM agriculteur WHERE id_agriculteur = ?");
} else {
    $stmt = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier = ?");
}
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    setFlashError('Profil introuvable.');
    header('Location: index.php');
    exit;
}

// ── Traitement du formulaire ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = cleanInput($_POST['nom'] ?? '');
    $prenom = cleanInput($_POST['prenom'] ?? '');
    $email  = cleanInput($_POST['email'] ?? '');

    if (empty($nom)) $errors[] = 'Le nom est requis.';
    if (empty($prenom)) $errors[] = 'Le prénom est requis.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';

    // Vérifier unicité de l'email (sauf le sien)
    $table = ($role === 'agriculteur') ? 'agriculteur' : 'ouvrier';
    $idCol = ($role === 'agriculteur') ? 'id_agriculteur' : 'id_ouvrier';
    $stmtEmail = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE email = ? AND $idCol != ?");
    $stmtEmail->bind_param("si", $email, $userId);
    $stmtEmail->execute();
    if ($stmtEmail->get_result()->fetch_assoc()['cnt'] > 0) {
        $errors[] = 'Cette adresse email est déjà utilisée.';
    }

    // Changement de mot de passe (optionnel)
    $newPassword = null;
    if (!empty($_POST['new_password'])) {
        $oldPassword = $_POST['old_password'] ?? '';

        if (!password_verify($oldPassword, $user['password'])) {
            $errors[] = 'L\'ancien mot de passe est incorrect.';
        } elseif (!validatePassword($_POST['new_password'])) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères (lettres/chiffres) et se terminer par $ ou #.';
        } elseif ($_POST['new_password'] !== ($_POST['confirm_new_password'] ?? '')) {
            $errors[] = 'Les nouveaux mots de passe ne correspondent pas.';
        } else {
            $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        }
    }

    if (empty($errors)) {
        if ($role === 'agriculteur') {
            $adresse = cleanInput($_POST['adresse'] ?? '');
            if ($newPassword) {
                $stmt = $conn->prepare("UPDATE agriculteur SET nom=?, prenom=?, email=?, adresse=?, password=? WHERE id_agriculteur=?");
                $stmt->bind_param("sssssi", $nom, $prenom, $email, $adresse, $newPassword, $userId);
            } else {
                $stmt = $conn->prepare("UPDATE agriculteur SET nom=?, prenom=?, email=?, adresse=? WHERE id_agriculteur=?");
                $stmt->bind_param("ssssi", $nom, $prenom, $email, $adresse, $userId);
            }
        } else {
            $description = cleanInput($_POST['description'] ?? '');
            $photoPath = $user['photo'];

            // Gestion nouvelle photo
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (in_array($_FILES['photo']['type'], $allowedTypes) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $photoName = 'ouvrier_' . $userId . '_' . time() . '.' . $ext;
                    $newPhotoPath = 'uploads/' . $photoName;

                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $newPhotoPath)) {
                        // Supprimer l'ancienne photo
                        if ($photoPath && file_exists($photoPath) && $photoPath !== $newPhotoPath) {
                            unlink($photoPath);
                        }
                        $photoPath = $newPhotoPath;
                    }
                } else {
                    $errors[] = 'Photo invalide. JPG/PNG/WebP, max 2 Mo.';
                }
            }

            if (empty($errors)) {
                if ($newPassword) {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?, prenom=?, email=?, description=?, photo=?, password=? WHERE id_ouvrier=?");
                    $stmt->bind_param("ssssssi", $nom, $prenom, $email, $description, $photoPath, $newPassword, $userId);
                } else {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?, prenom=?, email=?, description=?, photo=? WHERE id_ouvrier=?");
                    $stmt->bind_param("sssssi", $nom, $prenom, $email, $description, $photoPath, $userId);
                }
            }
        }

        if (empty($errors) && $stmt->execute()) {
            // Mettre à jour la session
            $_SESSION['nom'] = $nom;
            $_SESSION['prenom'] = $prenom;
            if ($role === 'ouvrier') $_SESSION['photo'] = $photoPath;

            setFlashSuccess('Profil mis à jour avec succès !');
            header('Location: profil.php');
            exit;
        } elseif (empty($errors)) {
            $errors[] = 'Erreur lors de la mise à jour.';
        }
    }

    // Mettre à jour les données locales pour réafficher le formulaire
    $user = array_merge($user, $_POST);
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Mon profil</li>
            </ol>
        </nav>
        <h1><i class="bi bi-person-gear me-3"></i>Mon profil</h1>
        <p>Gérez vos informations personnelles.</p>
    </div>
</div>

<section class="uc-section" style="padding-top:30px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <?php echo displayFlashMessages(); ?>

                <div class="uc-form-card fade-in">

                    <!-- Profile Header -->
                    <div class="profile-header">
                        <?php if ($role === 'ouvrier' && $user['photo'] && file_exists($user['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($user['photo']); ?>" class="profile-avatar" alt="Photo">
                        <?php else: ?>
                            <div class="profile-avatar-placeholder">
                                <?php echo strtoupper(substr($user['prenom'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <h3 style="color:#fff;margin-bottom:4px;"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h3>
                        <p style="color:rgba(255,255,255,0.7);margin:0;">
                            <?php echo $role === 'agriculteur' ? 'Agriculteur' : 'Ouvrier saisonnier'; ?>
                            · @<?php echo htmlspecialchars($user['pseudo']); ?>
                        </p>
                    </div>

                    <div class="uc-form-body">

                        <!-- Errors -->
                        <?php if (!empty($errors)): ?>
                            <div class="uc-alert uc-alert-danger mb-4">
                                <div>
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form id="form-profil" method="POST" enctype="multipart/form-data" novalidate>

                            <!-- Informations personnelles -->
                            <h5 class="mb-3"><i class="bi bi-person me-2 text-green"></i>Informations personnelles</h5>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                                        <label>Nom</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                                        <label>Prénom</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['CIN']); ?>" disabled>
                                        <label>CIN (non modifiable)</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" data-validate="email" required>
                                        <label>Email</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['pseudo']); ?>" disabled>
                                <label>Pseudo (non modifiable)</label>
                            </div>

                            <?php if ($role === 'agriculteur'): ?>
                                <div class="form-floating mb-4">
                                    <textarea class="form-control" name="adresse" style="height:80px;"><?php echo htmlspecialchars($user['adresse'] ?? ''); ?></textarea>
                                    <label>Adresse</label>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label fw-500">Photo de profil</label>
                                    <input type="file" class="form-control" name="photo" accept="image/jpeg,image/png,image/webp">
                                    <div class="form-text">Laisser vide pour garder la photo actuelle.</div>
                                </div>
                                <div class="form-floating mb-4">
                                    <textarea class="form-control" name="description" style="height:100px;"><?php echo htmlspecialchars($user['description'] ?? ''); ?></textarea>
                                    <label>Description / Expérience</label>
                                </div>
                            <?php endif; ?>

                            <!-- Changement de mot de passe -->
                            <h5 class="mb-3 mt-4"><i class="bi bi-key me-2 text-green"></i>Changer le mot de passe <small class="text-muted">(optionnel)</small></h5>

                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" name="old_password" placeholder="Ancien mot de passe">
                                <label>Ancien mot de passe</label>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" name="new_password" data-validate="password" placeholder="Nouveau">
                                        <label>Nouveau mot de passe</label>
                                    </div>
                                    <div class="form-text">Min 8 car., lettres/chiffres, finir par $ ou #</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" name="confirm_new_password" placeholder="Confirmer">
                                        <label>Confirmer</label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-uc-primary w-100 py-3">
                                <i class="bi bi-check-circle me-2"></i> Enregistrer les modifications
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
