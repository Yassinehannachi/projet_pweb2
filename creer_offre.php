<?php
/**
 * Uber-Cueillette — Créer une offre
 * Formulaire de publication d'offre de cueillette (agriculteur)
 */

$pageTitle = 'Créer une offre';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$errors = [];
$formData = [];

// Récupérer les types de fruits et gouvernorats
$fruits = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

// ── Traitement du formulaire ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = $_POST;

    $id_type_fruit  = intval($_POST['id_type_fruit'] ?? 0);
    $id_gouvernorat = intval($_POST['id_gouvernorat'] ?? 0);
    $adresse        = cleanInput($_POST['adresse'] ?? '');
    $date_debut     = $_POST['date_debut'] ?? '';
    $date_fin       = $_POST['date_fin'] ?? '';
    $nombre_ouvriers = intval($_POST['nombre_ouvriers'] ?? 0);
    $prix_journee   = floatval($_POST['prix_journee'] ?? 0);
    $date_limite    = $_POST['date_limite'] ?? '';

    // Validations
    if ($id_type_fruit <= 0) $errors[] = 'Veuillez sélectionner un type de fruit.';
    if ($id_gouvernorat <= 0) $errors[] = 'Veuillez sélectionner un gouvernorat.';
    if (empty($adresse)) $errors[] = 'L\'adresse est requise.';
    if (empty($date_debut)) $errors[] = 'La date de début est requise.';
    if (empty($date_fin)) $errors[] = 'La date de fin est requise.';
    if ($nombre_ouvriers <= 0) $errors[] = 'Le nombre d\'ouvriers doit être au moins 1.';
    if ($prix_journee <= 0) $errors[] = 'Le prix par jour doit être positif.';
    if (empty($date_limite)) $errors[] = 'La date limite est requise.';

    // Vérifier la cohérence des dates
    if ($date_debut && $date_fin && strtotime($date_fin) <= strtotime($date_debut)) {
        $errors[] = 'La date de fin doit être après la date de début.';
    }
    if ($date_debut && $date_limite && strtotime($date_limite) >= strtotime($date_debut)) {
        $errors[] = 'La date limite de candidature doit être avant la date de début.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO offre (id_type_fruit, id_gouvernorat, adresse, date_debut, date_fin, nombre_ouvriers, prix_journee, date_limite, id_agriculteur) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssidsi", $id_type_fruit, $id_gouvernorat, $adresse, $date_debut, $date_fin, $nombre_ouvriers, $prix_journee, $date_limite, $_SESSION['user_id']);

        if ($stmt->execute()) {
            setFlashSuccess('Offre publiée avec succès !');
            header('Location: mes_offres.php');
            exit;
        } else {
            $errors[] = 'Erreur lors de la publication. Veuillez réessayer.';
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
                <li class="breadcrumb-item"><a href="dashboard_agriculteur.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Créer une offre</li>
            </ol>
        </nav>
        <h1><i class="bi bi-plus-circle me-3"></i>Publier une offre</h1>
        <p>Définissez les détails de votre offre de cueillette.</p>
    </div>
</div>

<section class="uc-section" style="padding-top:40px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="uc-form-card fade-in">
                    <div class="uc-form-body">

                        <!-- Erreurs -->
                        <?php if (!empty($errors)): ?>
                            <div class="uc-alert uc-alert-danger mb-4">
                                <div>
                                    <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Erreur(s) :</strong>
                                    <ul class="mb-0 mt-2">
                                        <?php foreach ($errors as $e): ?>
                                            <li><?php echo $e; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form id="form-offre" method="POST" novalidate>

                            <!-- Type de fruit & Gouvernorat -->
                            <h5 class="mb-3"><i class="bi bi-tree me-2 text-green"></i>Type de récolte</h5>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" id="id_type_fruit" name="id_type_fruit" required>
                                            <option value="">Choisir...</option>
                                            <?php while ($f = $fruits->fetch_assoc()): ?>
                                                <option value="<?php echo $f['id_type_fruit']; ?>"
                                                    <?php echo (($formData['id_type_fruit'] ?? '') == $f['id_type_fruit']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($f['libelle']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label for="id_type_fruit">Type de fruit *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" id="id_gouvernorat" name="id_gouvernorat" required>
                                            <option value="">Choisir...</option>
                                            <?php while ($g = $gouvernorats->fetch_assoc()): ?>
                                                <option value="<?php echo $g['id_gouvernorat']; ?>"
                                                    <?php echo (($formData['id_gouvernorat'] ?? '') == $g['id_gouvernorat']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($g['libelle']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label for="id_gouvernorat">Gouvernorat *</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Adresse -->
                            <div class="form-floating mb-4">
                                <textarea class="form-control" id="adresse" name="adresse" placeholder="Adresse"
                                          style="height:80px;" required><?php echo htmlspecialchars($formData['adresse'] ?? ''); ?></textarea>
                                <label for="adresse">Adresse exacte du terrain *</label>
                            </div>

                            <!-- Dates -->
                            <h5 class="mb-3"><i class="bi bi-calendar-range me-2 text-green"></i>Période de travail</h5>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" id="date_debut" name="date_debut"
                                               required value="<?php echo htmlspecialchars($formData['date_debut'] ?? ''); ?>">
                                        <label for="date_debut">Début *</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" id="date_fin" name="date_fin"
                                               required value="<?php echo htmlspecialchars($formData['date_fin'] ?? ''); ?>">
                                        <label for="date_fin">Fin *</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" id="date_limite" name="date_limite"
                                               required value="<?php echo htmlspecialchars($formData['date_limite'] ?? ''); ?>">
                                        <label for="date_limite">Date limite *</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Ouvriers & Prix -->
                            <h5 class="mb-3"><i class="bi bi-cash-stack me-2 text-green"></i>Détails de l'offre</h5>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="number" class="form-control" id="nombre_ouvriers" name="nombre_ouvriers"
                                               min="1" required value="<?php echo htmlspecialchars($formData['nombre_ouvriers'] ?? ''); ?>">
                                        <label for="nombre_ouvriers">Nombre d'ouvriers *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="number" class="form-control" id="prix_journee" name="prix_journee"
                                               min="1" step="0.5" required value="<?php echo htmlspecialchars($formData['prix_journee'] ?? ''); ?>">
                                        <label for="prix_journee">Prix par jour (DT) *</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="d-flex gap-3">
                                <button type="submit" class="btn btn-uc-primary flex-grow-1">
                                    <i class="bi bi-check-circle me-2"></i> Publier l'offre
                                </button>
                                <a href="dashboard_agriculteur.php" class="btn btn-uc-outline">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Date validation on the client side
document.getElementById('form-offre')?.addEventListener('submit', function(e) {
    if (!validateOffreDates(this)) {
        e.preventDefault();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
