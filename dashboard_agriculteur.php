<?php
/**
 * Uber-Cueillette — Tableau de bord Agriculteur
 * Dashboard avec statistiques, actions rapides et activité récente
 */

$pageTitle = 'Tableau de bord';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$userId = getUserId();

// ── Statistiques ──
// Total offres
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM offre WHERE id_agriculteur = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalOffres = $stmt->get_result()->fetch_assoc()['total'];

// Offres actives (date_limite >= aujourd'hui)
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM offre WHERE id_agriculteur = ? AND date_limite >= CURDATE()");
$stmt->bind_param("i", $userId);
$stmt->execute();
$offresActives = $stmt->get_result()->fetch_assoc()['total'];

// Total candidatures reçues
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature c JOIN offre o ON c.id_offre = o.id_offre WHERE o.id_agriculteur = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$totalCandidatures = $stmt->get_result()->fetch_assoc()['total'];

// Ouvriers acceptés
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature c JOIN offre o ON c.id_offre = o.id_offre WHERE o.id_agriculteur = ? AND c.decision = 'accepte'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$ouvriersAcceptes = $stmt->get_result()->fetch_assoc()['total'];

// Candidatures en attente
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM candidature c JOIN offre o ON c.id_offre = o.id_offre WHERE o.id_agriculteur = ? AND c.decision = 'en_attente'");
$stmt->bind_param("i", $userId);
$stmt->execute();
$enAttente = $stmt->get_result()->fetch_assoc()['total'];

// ── Dernières candidatures ──
$stmt = $conn->prepare("SELECT c.*, o.id_offre, tf.libelle AS fruit, ov.nom, ov.prenom, ov.photo
                         FROM candidature c
                         JOIN offre o ON c.id_offre = o.id_offre
                         JOIN ouvrier ov ON c.id_ouvrier = ov.id_ouvrier
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         WHERE o.id_agriculteur = ?
                         ORDER BY c.date_candidature DESC
                         LIMIT 5");
$stmt->bind_param("i", $userId);
$stmt->execute();
$dernieresCandidatures = $stmt->get_result();

// ── Mes offres récentes ──
$stmt = $conn->prepare("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
                                (SELECT COUNT(*) FROM candidature WHERE id_offre = o.id_offre) AS nb_candidatures,
                                (SELECT COUNT(*) FROM candidature WHERE id_offre = o.id_offre AND decision = 'accepte') AS nb_acceptes
                         FROM offre o
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                         WHERE o.id_agriculteur = ?
                         ORDER BY o.date_creation DESC
                         LIMIT 5");
$stmt->bind_param("i", $userId);
$stmt->execute();
$mesOffres = $stmt->get_result();

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Tableau de bord Agriculteur</li>
            </ol>
        </nav>
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1>Bonjour, <?php echo htmlspecialchars($_SESSION['prenom']); ?> !</h1>
                <p>Bienvenue sur votre espace de gestion. Suivez vos offres et vos candidats en temps réel.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="creer_offre.php" class="btn btn-uc-white">
                    <i class="bi bi-plus-circle me-2"></i> Nouvelle offre
                </a>
            </div>
        </div>
    </div>
</div>

<div class="dashboard-wrapper" style="padding-top: 40px; min-height: 80vh; background: var(--gray-50);">
    <div class="container">

        <!-- Flash Messages -->
        <?php echo displayFlashMessages(); ?>

        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="bi bi-file-earmark-text"></i></div>
                    <div class="stat-number"><?php echo $totalOffres; ?></div>
                    <div class="stat-label">Total offres</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="bi bi-broadcast"></i></div>
                    <div class="stat-number"><?php echo $offresActives; ?></div>
                    <div class="stat-label">Offres actives</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="bi bi-people"></i></div>
                    <div class="stat-number"><?php echo $totalCandidatures; ?></div>
                    <div class="stat-label">Candidatures reçues</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="bi bi-person-check"></i></div>
                    <div class="stat-number"><?php echo $ouvriersAcceptes; ?></div>
                    <div class="stat-label">Ouvriers acceptés</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-4 mb-4">
            <div class="col-md-4 fade-in">
                <a href="creer_offre.php" class="quick-action">
                    <div class="quick-action-icon" style="background:var(--green-100);color:var(--green-700);">
                        <i class="bi bi-plus-lg"></i>
                    </div>
                    <div>
                        <h6>Créer une offre</h6>
                        <p>Publier une nouvelle offre de cueillette</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4 fade-in">
                <a href="mes_offres.php" class="quick-action">
                    <div class="quick-action-icon" style="background:rgba(52,152,219,0.12);color:#2980b9;">
                        <i class="bi bi-list-ul"></i>
                    </div>
                    <div>
                        <h6>Mes offres</h6>
                        <p>Gérer toutes vos offres publiées</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4 fade-in">
                <a href="profil.php" class="quick-action">
                    <div class="quick-action-icon" style="background:rgba(244,162,97,0.12);color:#e67e22;">
                        <i class="bi bi-person-gear"></i>
                    </div>
                    <div>
                        <h6>Mon profil</h6>
                        <p>Modifier mes informations</p>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <!-- Dernières candidatures -->
            <div class="col-lg-7 fade-in">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-inbox me-2 text-green"></i>Dernières candidatures
                            <?php if ($enAttente > 0): ?>
                                <span class="badge bg-warning ms-2"><?php echo $enAttente; ?> en attente</span>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="dash-card-body">
                        <?php if ($dernieresCandidatures->num_rows > 0): ?>
                            <?php while ($cand = $dernieresCandidatures->fetch_assoc()): ?>
                                <div class="activity-item">
                                    <div class="activity-dot <?php
                                        echo $cand['decision'] === 'accepte' ? 'green' :
                                            ($cand['decision'] === 'refuse' ? 'red' : 'orange');
                                    ?>"></div>
                                    <div class="activity-content flex-grow-1">
                                        <p>
                                            <strong><?php echo htmlspecialchars($cand['prenom'] . ' ' . $cand['nom']); ?></strong>
                                            a postulé pour
                                            <strong><?php echo htmlspecialchars($cand['fruit']); ?></strong>
                                            <span class="badge-status badge-<?php echo $cand['decision']; ?> ms-2">
                                                <?php echo $cand['decision'] === 'en_attente' ? 'En attente' :
                                                    ($cand['decision'] === 'accepte' ? 'Accepté' : 'Refusé'); ?>
                                            </span>
                                        </p>
                                        <span class="activity-time"><?php echo date('d/m/Y', strtotime($cand['date_candidature'])); ?></span>
                                    </div>
                                    <?php if ($cand['decision'] === 'en_attente'): ?>
                                        <a href="candidatures_offre.php?id=<?php echo $cand['id_offre']; ?>"
                                           class="btn btn-uc-outline btn-sm-uc">Gérer</a>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state py-4">
                                <i class="bi bi-inbox"></i>
                                <h4>Aucune candidature</h4>
                                <p>Vous n'avez pas encore reçu de candidatures.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Mes offres récentes -->
            <div class="col-lg-5 fade-in">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h5><i class="bi bi-briefcase me-2 text-green"></i>Mes offres</h5>
                        <a href="mes_offres.php" class="text-green text-decoration-none" style="font-size:0.9rem;">
                            Voir tout <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="dash-card-body">
                        <?php if ($mesOffres->num_rows > 0): ?>
                            <?php while ($offre = $mesOffres->fetch_assoc()):
                                $isActive = strtotime($offre['date_limite']) >= time();
                                $isFull = $offre['nb_acceptes'] >= $offre['nombre_ouvriers'];
                            ?>
                                <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                                    <div>
                                        <div class="fw-600"><?php echo htmlspecialchars($offre['fruit']); ?></div>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($offre['gouvernorat_nom']); ?>
                                            · <?php echo $offre['nb_candidatures']; ?> candidature(s)
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($isFull): ?>
                                            <span class="badge-status badge-full">Complet</span>
                                        <?php elseif ($isActive): ?>
                                            <span class="badge-status badge-active">Active</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-expired">Expirée</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state py-4">
                                <i class="bi bi-briefcase"></i>
                                <h4>Aucune offre</h4>
                                <p>Publiez votre première offre !</p>
                                <a href="creer_offre.php" class="btn btn-uc-primary btn-sm-uc">Créer une offre</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
