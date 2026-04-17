<?php
/**
 * Uber-Cueillette — Noter un ouvrier (Agriculteur)
 * Formulaire de notation et calcul de rémunération après la récolte
 */

$pageTitle = 'Noter un ouvrier';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$userId = getUserId();
$id_cand = intval($_GET['id'] ?? 0);

if ($id_cand <= 0) {
    setFlashError('Candidature non trouvée.');
    header('Location: mes_offres.php');
    exit;
}

// Récupérer la candidature avec infos de l'offre et de l'ouvrier
$stmt = $conn->prepare("SELECT c.*, o.prix_journee, o.date_debut, o.date_fin, o.id_agriculteur,
                                tf.libelle AS fruit, ov.nom, ov.prenom, ov.photo
                         FROM candidature c
                         JOIN offre o ON c.id_offre = o.id_offre
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN ouvrier ov ON c.id_ouvrier = ov.id_ouvrier
                         WHERE c.id_candidature = ? AND o.id_agriculteur = ? AND c.decision = 'accepte'");
$stmt->bind_param("ii", $id_cand, $userId);
$stmt->execute();
$cand = $stmt->get_result()->fetch_assoc();

if (!$cand) {
    setFlashError('Candidature non trouvée ou non encore acceptée.');
    header('Location: mes_offres.php');
    exit;
}

// Vérifier que la récolte est terminée
if (strtotime($cand['date_fin']) >= time()) {
    setFlashError('Vous ne pouvez noter un ouvrier qu\'après la fin de la récolte.');
    header('Location: candidatures_offre.php?id=' . $cand['id_offre']);
    exit;
}

// Vérifier si déjà noté
if ($cand['note'] !== null) {
    setFlashError('Cet ouvrier a déjà été noté pour cette mission.');
    header('Location: candidatures_offre.php?id=' . $cand['id_offre']);
    exit;
}

// Calculer la rémunération (prix_journee × nombre de jours)
$dateDebut = new DateTime($cand['date_debut']);
$dateFin   = new DateTime($cand['date_fin']);
$nbJours   = $dateDebut->diff($dateFin)->days + 1;
$remuneration = $cand['prix_journee'] * $nbJours;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = floatval($_POST['note'] ?? -1);
    $commentaire = cleanInput($_POST['commentaire'] ?? '');

    if ($note < 0 || $note > 10) {
        $errors[] = 'La note doit être entre 0 et 10.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE candidature SET note = ?, commentaire = ?, remuneration = ? WHERE id_candidature = ?");
        $stmt->bind_param("dsdi", $note, $commentaire, $remuneration, $id_cand);

        if ($stmt->execute()) {
            setFlashSuccess('Ouvrier noté avec succès ! Rémunération : ' . number_format($remuneration, 2) . ' DT');
            header('Location: candidatures_offre.php?id=' . $cand['id_offre']);
            exit;
        } else {
            $errors[] = 'Erreur lors de l\'enregistrement.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="mes_offres.php">Mes offres</a></li>
                <li class="breadcrumb-item active">Noter un ouvrier</li>
            </ol>
        </nav>
        <h1><i class="bi bi-star me-3"></i>Évaluer un ouvrier</h1>
    </div>
</div>

<section class="uc-section" style="padding-top:40px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="uc-form-card fade-in">
                    <div class="uc-form-header">
                        <h2>Évaluation</h2>
                        <p>Notez le travail de cet ouvrier après la récolte</p>
                    </div>
                    <div class="uc-form-body">

                        <!-- Worker Info -->
                        <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3" style="background:var(--gray-50);">
                            <?php if ($cand['photo'] && file_exists($cand['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($cand['photo']); ?>" class="worker-photo" style="width:60px;height:60px;" alt="Photo">
                            <?php else: ?>
                                <div class="worker-photo-placeholder" style="width:60px;height:60px;font-size:1.5rem;">
                                    <?php echo strtoupper(substr($cand['prenom'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <h5 class="mb-0"><?php echo htmlspecialchars($cand['prenom'] . ' ' . $cand['nom']); ?></h5>
                                <small class="text-muted">Mission : <?php echo htmlspecialchars($cand['fruit']); ?> | <?php echo $nbJours; ?> jours</small>
                            </div>
                        </div>

                        <!-- Remuneration Info -->
                        <div class="uc-alert uc-alert-info mb-4">
                            <i class="bi bi-cash-stack"></i>
                            <div>
                                Rémunération calculée : <strong><?php echo number_format($remuneration, 2); ?> DT</strong>
                                <br><small>(<?php echo number_format($cand['prix_journee'], 2); ?> DT/jour × <?php echo $nbJours; ?> jours)</small>
                            </div>
                        </div>

                        <?php if (!empty($errors)): ?>
                            <div class="uc-alert uc-alert-danger mb-4">
                                <div>
                                    <?php foreach ($errors as $e): ?><p class="mb-0"><?php echo $e; ?></p><?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form id="form-note" method="POST" novalidate>
                            <!-- Star Rating -->
                            <div class="mb-4 text-center">
                                <label class="form-label fw-600 d-block mb-3">Note (0-10) <i class="bi bi-star-fill text-warning"></i></label>
                                <div class="rating-stars-interactive d-flex justify-content-center gap-2" data-input="#note">
                                    <?php for ($i = 1; $i <= 10; $i++): ?>
                                        <span class="star" style="font-size:2rem;cursor:pointer;" title="<?php echo $i; ?>/10">
                                            <i class="bi bi-star"></i>
                                        </span>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" id="note" name="note" data-validate="note" value="">
                                <small class="text-muted mt-2 d-block">Cliquez sur les étoiles pour noter</small>
                            </div>

                            <!-- Numeric Input as fallback -->
                            <div class="form-floating mb-3">
                                <input type="number" class="form-control" id="note_input" name="note"
                                       min="0" max="10" step="0.5" data-validate="note">
                                <label for="note_input">Ou saisissez une note (0-10)</label>
                            </div>

                            <!-- Comment -->
                            <div class="form-floating mb-4">
                                <textarea class="form-control" name="commentaire" placeholder="Commentaire"
                                          style="height:100px;"></textarea>
                                <label>Commentaire (optionnel)</label>
                            </div>

                            <div class="d-flex gap-3">
                                <button type="submit" class="btn btn-uc-primary flex-grow-1">
                                    <i class="bi bi-check-circle me-2"></i> Enregistrer l'évaluation
                                </button>
                                <a href="candidatures_offre.php?id=<?php echo $cand['id_offre']; ?>" class="btn btn-uc-outline">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Interactive stars → update hidden + numeric inputs
document.querySelectorAll('.rating-stars-interactive .star').forEach((star, idx) => {
    star.addEventListener('click', () => {
        const val = idx + 1;
        document.getElementById('note_input').value = val;
        document.querySelectorAll('.rating-stars-interactive .star i').forEach((s, i) => {
            s.className = i < val ? 'bi bi-star-fill' : 'bi bi-star';
            s.style.color = i < val ? '#f1c40f' : '';
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
