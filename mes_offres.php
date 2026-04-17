<?php
/**
 * Uber-Cueillette — Mes offres (Agriculteur)
 * Liste de toutes les offres publiées par l'agriculteur connecté
 */

$pageTitle = 'Mes offres';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$userId = getUserId();

// Récupérer les offres
$stmt = $conn->prepare("SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
                                (SELECT COUNT(*) FROM candidature WHERE id_offre = o.id_offre) AS nb_candidatures,
                                (SELECT COUNT(*) FROM candidature WHERE id_offre = o.id_offre AND decision = 'accepte') AS nb_acceptes
                         FROM offre o
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                         WHERE o.id_agriculteur = ?
                         ORDER BY o.date_creation DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$offres = $stmt->get_result();

// Icônes Bootstrap utilisées à la place des emojis

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="dashboard_agriculteur.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mes offres</li>
            </ol>
        </nav>
        <h1><i class="bi bi-briefcase me-3"></i>Mes offres</h1>
        <p>Gérez toutes vos offres de cueillette publiées.</p>
    </div>
</div>

<section class="uc-section" style="padding-top:30px;">
    <div class="container">

        <?php echo displayFlashMessages(); ?>

        <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
            <h4 class="mb-0"><?php echo $offres->num_rows; ?> offre(s) au total</h4>
            <a href="creer_offre.php" class="btn btn-uc-primary">
                <i class="bi bi-plus-circle me-2"></i> Nouvelle offre
            </a>
        </div>

        <?php if ($offres->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($offre = $offres->fetch_assoc()):

                    $isActive = strtotime($offre['date_limite']) >= time();
                    $isFull = $offre['nb_acceptes'] >= $offre['nombre_ouvriers'];
                    $isFinished = strtotime($offre['date_fin']) < time();
                ?>
                    <div class="col-lg-4 col-md-6 fade-in">
                        <div class="offer-card">
                            <div class="offer-card-header">
                                <div>
                                    <span class="offer-fruit-badge"><i class="bi bi-flower1 me-1"></i><?php echo htmlspecialchars($offre['fruit']); ?></span>
                                    <div class="mt-2">
                                        <?php if ($isFull): ?>
                                            <span class="badge bg-info">Complet</span>
                                        <?php elseif (!$isActive): ?>
                                            <span class="badge bg-secondary">Expirée</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="offer-price text-end">
                                    <?php echo number_format($offre['prix_journee'], 0); ?> DT<br><small>/jour</small>
                                </div>
                            </div>
                            <div class="offer-card-body">
                                <div class="offer-detail"><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($offre['gouvernorat_nom']); ?></div>
                                <div class="offer-detail"><i class="bi bi-calendar-range"></i> <?php echo date('d/m/Y', strtotime($offre['date_debut'])) . ' — ' . date('d/m/Y', strtotime($offre['date_fin'])); ?></div>
                                <div class="offer-detail"><i class="bi bi-people"></i> <?php echo $offre['nb_acceptes'] . '/' . $offre['nombre_ouvriers']; ?> ouvriers acceptés</div>
                                <div class="offer-detail"><i class="bi bi-inbox"></i> <?php echo $offre['nb_candidatures']; ?> candidature(s)</div>
                            </div>
                            <div class="offer-card-footer">
                                <div class="d-flex gap-2 w-100">
                                    <a href="candidatures_offre.php?id=<?php echo $offre['id_offre']; ?>"
                                       class="btn btn-uc-primary btn-sm-uc flex-grow-1">
                                        <i class="bi bi-people"></i> Candidats
                                    </a>
                                    <a href="modifier_offre.php?id=<?php echo $offre['id_offre']; ?>"
                                       class="btn btn-uc-outline btn-sm-uc">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="supprimer_offre.php?id=<?php echo $offre['id_offre']; ?>"
                                       class="btn btn-sm-uc" style="background:var(--danger);color:#fff;border-radius:var(--btn-radius);padding:8px 14px;"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette offre ?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state fade-in">
                <i class="bi bi-briefcase"></i>
                <h4>Aucune offre publiée</h4>
                <p>Commencez par créer votre première offre de cueillette.</p>
                <a href="creer_offre.php" class="btn btn-uc-primary">
                    <i class="bi bi-plus-circle me-2"></i> Créer une offre
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
