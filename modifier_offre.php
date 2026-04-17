<?php
/**
 * Uber-Cueillette — Modifier une offre (Agriculteur)
 */

$pageTitle = 'Modifier une offre';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$userId = getUserId();
$id_offre = intval($_GET['id'] ?? 0);

if ($id_offre <= 0) {
    setFlashError('Offre non trouvée.');
    header('Location: mes_offres.php');
    exit;
}

// Récupérer l'offre et vérifier ownership
$stmt = $conn->prepare("SELECT * FROM offre WHERE id_offre = ? AND id_agriculteur = ?");
$stmt->bind_param("ii", $id_offre, $userId);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();

if (!$offre) {
    setFlashError('Offre non trouvée ou accès refusé.');
    header('Location: mes_offres.php');
    exit;
}

$errors = [];
$fruits = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

// ── Traitement du formulaire ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_type_fruit  = intval($_POST['id_type_fruit'] ?? 0);
    $id_gouvernorat = intval($_POST['id_gouvernorat'] ?? 0);
    $adresse        = cleanInput($_POST['adresse'] ?? '');
    $date_debut     = $_POST['date_debut'] ?? '';
    $date_fin       = $_POST['date_fin'] ?? '';
    $nombre_ouvriers = intval($_POST['nombre_ouvriers'] ?? 0);
    $prix_journee   = floatval($_POST['prix_journee'] ?? 0);
    $date_limite    = $_POST['date_limite'] ?? '';

    if ($id_type_fruit <= 0) $errors[] = 'Veuillez sélectionner un type de fruit.';
    if ($id_gouvernorat <= 0) $errors[] = 'Veuillez sélectionner un gouvernorat.';
    if (empty($adresse)) $errors[] = 'L\'adresse est requise.';
    if (empty($date_debut) || empty($date_fin) || empty($date_limite)) $errors[] = 'Toutes les dates sont requises.';
    if ($nombre_ouvriers <= 0) $errors[] = 'Le nombre d\'ouvriers doit être au moins 1.';
    if ($prix_journee <= 0) $errors[] = 'Le prix par jour doit être positif.';

    if ($date_debut && $date_fin && strtotime($date_fin) <= strtotime($date_debut)) {
        $errors[] = 'La date de fin doit être après la date de début.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE offre SET id_type_fruit=?, id_gouvernorat=?, adresse=?, date_debut=?, date_fin=?, nombre_ouvriers=?, prix_journee=?, date_limite=? WHERE id_offre=? AND id_agriculteur=?");
        $stmt->bind_param("iisssiisii", $id_type_fruit, $id_gouvernorat, $adresse, $date_debut, $date_fin, $nombre_ouvriers, $prix_journee, $date_limite, $id_offre, $userId);

        if ($stmt->execute()) {
            setFlashSuccess('Offre modifiée avec succès !');
            header('Location: mes_offres.php');
            exit;
        } else {
            $errors[] = 'Erreur lors de la modification.';
        }
    }

    // Mettre à jour les données de l'offre pour le formulaire
    $offre = array_merge($offre, $_POST);
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="mes_offres.php">Mes offres</a></li>
                <li class="breadcrumb-item active">Modifier</li>
            </ol>
        </nav>
        <h1><i class="bi bi-pencil me-3"></i>Modifier l'offre</h1>
    </div>
</div>

<section class="uc-section" style="padding-top:40px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="uc-form-card fade-in">
                    <div class="uc-form-body">

                        <?php if (!empty($errors)): ?>
                            <div class="uc-alert uc-alert-danger mb-4">
                                <div>
                                    <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Erreur(s) :</strong>
                                    <ul class="mb-0 mt-2">
                                        <?php foreach ($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" novalidate>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" name="id_type_fruit" required>
                                            <option value="">Choisir...</option>
                                            <?php while ($f = $fruits->fetch_assoc()): ?>
                                                <option value="<?php echo $f['id_type_fruit']; ?>"
                                                    <?php echo ($offre['id_type_fruit'] == $f['id_type_fruit']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($f['libelle']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label>Type de fruit *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" name="id_gouvernorat" required>
                                            <option value="">Choisir...</option>
                                            <?php while ($g = $gouvernorats->fetch_assoc()): ?>
                                                <option value="<?php echo $g['id_gouvernorat']; ?>"
                                                    <?php echo ($offre['id_gouvernorat'] == $g['id_gouvernorat']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($g['libelle']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label>Gouvernorat *</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-floating mb-4">
                                <textarea class="form-control" name="adresse" style="height:80px;" required><?php echo htmlspecialchars($offre['adresse']); ?></textarea>
                                <label>Adresse exacte *</label>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" name="date_debut" required value="<?php echo $offre['date_debut']; ?>">
                                        <label>Début *</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" name="date_fin" required value="<?php echo $offre['date_fin']; ?>">
                                        <label>Fin *</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-floating">
                                        <input type="date" class="form-control" name="date_limite" required value="<?php echo $offre['date_limite']; ?>">
                                        <label>Date limite *</label>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="number" class="form-control" name="nombre_ouvriers" min="1" required value="<?php echo $offre['nombre_ouvriers']; ?>">
                                        <label>Nombre d'ouvriers *</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="number" class="form-control" name="prix_journee" min="1" step="0.5" required value="<?php echo $offre['prix_journee']; ?>">
                                        <label>Prix par jour (DT) *</label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-3">
                                <button type="submit" class="btn btn-uc-primary flex-grow-1">
                                    <i class="bi bi-check-circle me-2"></i> Enregistrer
                                </button>
                                <a href="mes_offres.php" class="btn btn-uc-outline">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
