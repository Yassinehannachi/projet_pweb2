<?php
/**
 * Uber-Cueillette — Gestion des candidatures d'une offre (Agriculteur)
 * Voir tous les candidats, accepter/refuser, noter après la récolte
 */

$pageTitle = 'Candidatures';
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
$stmt = $conn->prepare("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom
                         FROM offre o
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                         WHERE o.id_offre = ? AND o.id_agriculteur = ?");
$stmt->bind_param("ii", $id_offre, $userId);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();

if (!$offre) {
    setFlashError('Offre non trouvée ou accès refusé.');
    header('Location: mes_offres.php');
    exit;
}

// Compter les acceptés
$stmtCount = $conn->prepare("SELECT COUNT(*) as total FROM candidature WHERE id_offre = ? AND decision = 'accepte'");
$stmtCount->bind_param("i", $id_offre);
$stmtCount->execute();
$nbAcceptes = $stmtCount->get_result()->fetch_assoc()['total'];

$quotaAtteint = $nbAcceptes >= $offre['nombre_ouvriers'];
$isFinished = strtotime($offre['date_fin']) < time();

// Récupérer les candidatures
$stmt = $conn->prepare("SELECT c.*, ov.nom, ov.prenom, ov.photo, ov.description, ov.email
                         FROM candidature c
                         JOIN ouvrier ov ON c.id_ouvrier = ov.id_ouvrier
                         WHERE c.id_offre = ?
                         ORDER BY c.decision = 'en_attente' DESC, c.date_candidature DESC");
$stmt->bind_param("i", $id_offre);
$stmt->execute();
$candidatures = $stmt->get_result();

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="mes_offres.php">Mes offres</a></li>
                <li class="breadcrumb-item active">Candidatures</li>
            </ol>
        </nav>
        <h1><i class="bi bi-people me-3"></i>Candidatures</h1>
        <p>Offre: <?php echo htmlspecialchars($offre['fruit']); ?> — <?php echo htmlspecialchars($offre['gouvernorat_nom']); ?></p>
    </div>
</div>

<section class="uc-section" style="padding-top:30px;">
    <div class="container">

        <?php echo displayFlashMessages(); ?>

        <!-- Offer Summary -->
        <div class="dash-card mb-4 fade-in">
            <div class="dash-card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-2"><?php echo htmlspecialchars($offre['fruit']); ?> — <?php echo htmlspecialchars($offre['gouvernorat_nom']); ?></h5>
                        <div class="d-flex flex-wrap gap-3">
                            <span><i class="bi bi-calendar text-green me-1"></i> <?php echo date('d/m/Y', strtotime($offre['date_debut'])); ?> — <?php echo date('d/m/Y', strtotime($offre['date_fin'])); ?></span>
                            <span><i class="bi bi-cash text-green me-1"></i> <?php echo number_format($offre['prix_journee'], 0); ?> DT/jour</span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <div class="d-flex align-items-center justify-content-md-end gap-2">
                            <span class="badge bg-<?php echo $quotaAtteint ? 'info' : 'success'; ?> p-2 px-3" style="font-size:0.9rem;">
                                <i class="bi bi-people me-1"></i> <?php echo $nbAcceptes; ?> / <?php echo $offre['nombre_ouvriers']; ?> acceptés
                            </span>
                            <?php if ($quotaAtteint): ?>
                                <span class="badge bg-warning p-2 px-3">Quota atteint</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Candidatures List -->
        <?php if ($candidatures->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($cand = $candidatures->fetch_assoc()): ?>
                    <div class="col-lg-6 fade-in">
                        <div class="worker-card" style="flex-direction:column;">
                            <div class="d-flex gap-3 w-100">
                                <!-- Photo -->
                                <?php if ($cand['photo'] && file_exists($cand['photo'])): ?>
                                    <img src="<?php echo htmlspecialchars($cand['photo']); ?>" class="worker-photo" alt="Photo">
                                <?php else: ?>
                                    <div class="worker-photo-placeholder">
                                        <?php echo strtoupper(substr($cand['prenom'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Info -->
                                <div class="flex-grow-1">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($cand['prenom'] . ' ' . $cand['nom']); ?></h5>
                                    <small class="text-muted d-block mb-1">
                                        <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($cand['email']); ?>
                                    </small>
                                    <small class="text-muted d-block mb-2">
                                        <i class="bi bi-calendar me-1"></i>Postulé le <?php echo date('d/m/Y', strtotime($cand['date_candidature'])); ?>
                                    </small>

                                    <!-- Status Badge -->
                                    <span class="badge-status badge-<?php echo $cand['decision']; ?>">
                                        <?php
                                        echo $cand['decision'] === 'en_attente' ? 'En attente' :
                                            ($cand['decision'] === 'accepte' ? 'Accepté' : 'Refusé');
                                        ?>
                                    </span>

                                    <?php if ($cand['note'] !== null): ?>
                                        <span class="badge-status ms-2" style="background:rgba(241,196,15,0.15);color:#f1c40f;">
                                            <i class="bi bi-star-fill text-warning"></i> <?php echo $cand['note']; ?>/10
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($cand['description']): ?>
                                <p class="mt-3 mb-0 small text-muted" style="border-top:1px solid var(--gray-100);padding-top:12px;">
                                    <?php echo htmlspecialchars(substr($cand['description'], 0, 200)); ?>
                                    <?php echo strlen($cand['description']) > 200 ? '...' : ''; ?>
                                </p>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div class="mt-3 d-flex gap-2 w-100" style="border-top:1px solid var(--gray-100);padding-top:12px;">
                                <?php if ($cand['decision'] === 'en_attente'): ?>
                                    <?php if (!$quotaAtteint): ?>
                                        <a href="traiter_candidature.php?id=<?php echo $cand['id_candidature']; ?>&action=accepte&offre=<?php echo $id_offre; ?>"
                                           class="btn btn-sm" style="background:var(--success);color:#fff;border-radius:8px;padding:6px 16px;"
                                           onclick="return confirm('Accepter ce candidat ?');">
                                            <i class="bi bi-check-lg me-1"></i> Accepter
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-sm" disabled style="border-radius:8px;padding:6px 16px;">
                                            Quota atteint
                                        </button>
                                    <?php endif; ?>
                                    <a href="traiter_candidature.php?id=<?php echo $cand['id_candidature']; ?>&action=refuse&offre=<?php echo $id_offre; ?>"
                                       class="btn btn-sm" style="background:var(--danger);color:#fff;border-radius:8px;padding:6px 16px;"
                                       onclick="return confirm('Refuser ce candidat ?');">
                                        <i class="bi bi-x-lg me-1"></i> Refuser
                                    </a>
                                <?php elseif ($cand['decision'] === 'accepte' && $isFinished && $cand['note'] === null): ?>
                                    <a href="noter_ouvrier.php?id=<?php echo $cand['id_candidature']; ?>"
                                       class="btn btn-uc-primary btn-sm-uc">
                                        <i class="bi bi-star me-1"></i> Noter cet ouvrier
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state fade-in">
                <i class="bi bi-inbox"></i>
                <h4>Aucune candidature</h4>
                <p>Personne n'a encore postulé à cette offre.</p>
                <a href="mes_offres.php" class="btn btn-uc-outline">Retour aux offres</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
