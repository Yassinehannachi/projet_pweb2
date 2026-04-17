<?php
/**
 * Uber-Cueillette — Tableau de bord Ouvrier
 * Dashboard avec statistiques, candidatures récentes et offres recommandées
 */

$pageTitle = 'Tableau de bord';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireOuvrier();

$userId = getUserId();

// ── Statistiques ──
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature WHERE id_ouvrier = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalCandidatures = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature WHERE id_ouvrier = ? AND decision = 'accepte'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$acceptees = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COALESCE(SUM(remuneration), 0) as total FROM candidature WHERE id_ouvrier = ? AND remuneration IS NOT NULL");
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalGains = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COALESCE(AVG(note), 0) as avg_note FROM candidature WHERE id_ouvrier = ? AND note IS NOT NULL");
$stmt->bind_param("i", $userId);
$stmt->execute();
$moyenneNote = round($stmt->get_result()->fetch_assoc()['avg_note'], 1);

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature WHERE id_ouvrier = ? AND decision = 'en_attente'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$enAttente = $stmt->get_result()->fetch_assoc()['total'];

// ── Mes candidatures récentes ──
$stmt = $conn->prepare("SELECT c.*, o.prix_journee, o.date_debut, o.date_fin,
                                tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
                                a.nom AS agri_nom, a.prenom AS agri_prenom
                         FROM candidature c
                         JOIN offre o ON c.id_offre = o.id_offre
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                         JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
                         WHERE c.id_ouvrier = ?
                         ORDER BY c.date_candidature DESC LIMIT 5");
$stmt->bind_param("i", $userId);
$stmt->execute();
$recentCandidatures = $stmt->get_result();

// ── Offres recommandées (dernières offres ouvertes) ──
$stmtOffres = $conn->query("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom
                             FROM offre o
                             JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                             JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                             WHERE o.date_limite >= CURDATE()
                             AND o.id_offre NOT IN (SELECT id_offre FROM candidature WHERE id_ouvrier = $userId)
                             ORDER BY o.date_creation DESC LIMIT 4");

// Icônes Bootstrap utilisées

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Tableau de bord Ouvrier</li>
            </ol>
        </nav>
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1>Bonjour, <?php echo htmlspecialchars($_SESSION['prenom']); ?> !</h1>
                <p>Bienvenue sur votre espace. Trouvez du travail et gérez vos candidatures facilement.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="offres.php" class="btn btn-uc-white">
                    <i class="bi bi-search me-2"></i> Trouver du travail
                </a>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-wrapper" style="padding-top: 40px; min-height: 80vh; background: var(--gray-50);">
    <div class="container">

        <?php echo displayFlashMessages(); ?>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="bi bi-send"></i></div>
                    <div class="stat-number"><?php echo $totalCandidatures; ?></div>
                    <div class="stat-label">Candidatures envoyées</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="bi bi-check-circle"></i></div>
                    <div class="stat-number"><?php echo $acceptees; ?></div>
                    <div class="stat-label">Acceptées</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-number"><?php echo number_format($totalGains, 0, ',', ' '); ?></div>
                    <div class="stat-label">Gains totaux (DT)</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="bi bi-star"></i></div>
                    <div class="stat-number"><?php echo $moyenneNote; ?><small>/10</small></div>
                    <div class="stat-label">Note moyenne</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Candidatures récentes -->
            <div class="col-lg-7 fade-in">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-file-text me-2 text-green"></i>Mes candidatures récentes
                            <?php if ($enAttente > 0): ?>
                                <span class="badge bg-warning ms-2"><?php echo $enAttente; ?> en attente</span>
                            <?php endif; ?>
                        </h5>
                        <a href="mes_candidatures.php" class="text-green text-decoration-none" style="font-size:0.9rem;">
                            Tout voir <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="dash-card-body">
                        <?php if ($recentCandidatures->num_rows > 0): ?>
                            <?php while ($c = $recentCandidatures->fetch_assoc()): ?>
                                <div class="activity-item">
                                    <div class="activity-dot <?php
                                        echo $c['decision'] === 'accepte' ? 'green' :
                                            ($c['decision'] === 'refuse' ? 'red' : 'orange');
                                    ?>"></div>
                                    <div class="activity-content flex-grow-1">
                                        <p>
                                            
                                            <strong><?php echo htmlspecialchars($c['fruit']); ?></strong>
                                            — <?php echo htmlspecialchars($c['gouvernorat_nom']); ?>
                                            <span class="badge-status badge-<?php echo $c['decision']; ?> ms-2">
                                                <?php echo $c['decision'] === 'en_attente' ? 'En attente' :
                                                    ($c['decision'] === 'accepte' ? 'Accepté' : 'Refusé'); ?>
                                            </span>
                                        </p>
                                        <div class="d-flex gap-3">
                                            <span class="activity-time"><?php echo date('d/m/Y', strtotime($c['date_candidature'])); ?></span>
                                            <span class="activity-time"><?php echo number_format($c['prix_journee'], 0); ?> DT/jour</span>
                                            <?php if ($c['note'] !== null): ?>
                                                <span class="activity-time"><i class="bi bi-star-fill text-warning"></i> <?php echo $c['note']; ?>/10</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state py-4">
                                <i class="bi bi-file-text"></i>
                                <h4>Aucune candidature</h4>
                                <p>Commencez à postuler aux offres !</p>
                                <a href="offres.php" class="btn btn-uc-primary btn-sm-uc">Voir les offres</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Offres recommandées -->
            <div class="col-lg-5 fade-in">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-lightbulb me-2 text-green"></i>Pour vous</h5>
                    </div>
                    <div class="dash-card-body">
                        <?php if ($stmtOffres && $stmtOffres->num_rows > 0): ?>
                            <?php while ($o = $stmtOffres->fetch_assoc()): ?>
                                <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                                    <div>
                                        <div class="fw-600">
                                            <?php echo htmlspecialchars($o['fruit']); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($o['gouvernorat_nom']); ?>
                                            · <?php echo number_format($o['prix_journee'], 0); ?> DT/jour
                                        </small>
                                    </div>
                                    <a href="postuler.php?id=<?php echo $o['id_offre']; ?>"
                                       class="btn btn-uc-primary btn-sm-uc">Postuler</a>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <p>Pas de nouvelles offres pour le moment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
