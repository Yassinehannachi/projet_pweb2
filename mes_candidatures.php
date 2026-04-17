<?php
/**
 * Uber-Cueillette — Mes candidatures (Ouvrier)
 * Suivi de toutes les candidatures envoyées
 */

$pageTitle = 'Mes candidatures';
require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireOuvrier();

$userId = getUserId();

// Récupérer toutes les candidatures
$stmt = $conn->prepare("SELECT c.*, o.prix_journee, o.date_debut, o.date_fin, o.nombre_ouvriers, o.adresse AS offre_adresse,
                                tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
                                a.nom AS agri_nom, a.prenom AS agri_prenom
                         FROM candidature c
                         JOIN offre o ON c.id_offre = o.id_offre
                         JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                         JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                         JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
                         WHERE c.id_ouvrier = ?
                         ORDER BY c.date_candidature DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$candidatures = $stmt->get_result();

// Icônes Bootstrap utilisées

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item"><a href="dashboard_ouvrier.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mes candidatures</li>
            </ol>
        </nav>
        <h1><i class="bi bi-file-earmark-text me-3"></i>Mes candidatures</h1>
        <p>Suivez l'état de toutes vos candidatures.</p>
    </div>
</div>

<section class="uc-section" style="padding-top:30px;">
    <div class="container">

        <?php echo displayFlashMessages(); ?>

        <?php if ($candidatures->num_rows > 0): ?>

            <!-- Summary Stats -->
            <div class="row g-3 mb-4 fade-in">
                <?php
                $stats = ['en_attente' => 0, 'accepte' => 0, 'refuse' => 0];
                $candidatures->data_seek(0);
                $allCands = [];
                while ($c = $candidatures->fetch_assoc()) {
                    $stats[$c['decision']]++;
                    $allCands[] = $c;
                }
                ?>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 text-center" style="background:rgba(243,156,18,0.08);">
                        <h3 class="mb-0" style="color:#e67e22;"><?php echo $stats['en_attente']; ?></h3>
                        <small class="text-muted">En attente</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 text-center" style="background:rgba(46,204,113,0.08);">
                        <h3 class="mb-0" style="color:#27ae60;"><?php echo $stats['accepte']; ?></h3>
                        <small class="text-muted">Acceptées</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 rounded-3 text-center" style="background:rgba(231,76,60,0.08);">
                        <h3 class="mb-0" style="color:#c0392b;"><?php echo $stats['refuse']; ?></h3>
                        <small class="text-muted">Refusées</small>
                    </div>
                </div>
            </div>

            <!-- Candidatures Table -->
            <div class="dash-card fade-in">
                <div class="dash-card-body p-0">
                    <div class="table-responsive">
                        <table class="uc-table">
                            <thead>
                                <tr>
                                    <th>Offre</th>
                                    <th>Lieu</th>
                                    <th>Période</th>
                                    <th>Prix/jour</th>
                                    <th>Statut</th>
                                    <th>Note</th>
                                    <th>Rémunération</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allCands as $c):

                                ?>
                                    <tr>
                                        <td>
                                            <div class="fw-600"><i class="bi bi-flower1 me-1 text-green"></i><?php echo htmlspecialchars($c['fruit']); ?></div>
                                            <small class="text-muted">par <?php echo htmlspecialchars($c['agri_prenom'] . ' ' . $c['agri_nom']); ?></small>
                                        </td>
                                        <td>
                                            <i class="bi bi-geo-alt text-green me-1"></i>
                                            <?php echo htmlspecialchars($c['gouvernorat_nom']); ?>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('d/m', strtotime($c['date_debut'])) . ' — ' . date('d/m/Y', strtotime($c['date_fin'])); ?>
                                            </small>
                                        </td>
                                        <td class="fw-600"><?php echo number_format($c['prix_journee'], 0); ?> DT</td>
                                        <td>
                                            <span class="badge-status badge-<?php echo $c['decision']; ?>">
                                                <?php echo $c['decision'] === 'en_attente' ? 'En attente' :
                                                    ($c['decision'] === 'accepte' ? 'Accepté' : 'Refusé'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($c['note'] !== null): ?>
                                                <span style="color:#f1c40f;"><i class="bi bi-star-fill"></i> <?php echo $c['note']; ?>/10</span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($c['remuneration'] !== null): ?>
                                                <span class="fw-700 text-green"><?php echo number_format($c['remuneration'], 2); ?> DT</span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="empty-state fade-in">
                <i class="bi bi-file-earmark-text"></i>
                <h4>Aucune candidature</h4>
                <p>Vous n'avez pas encore postulé à une offre. Explorez les offres disponibles !</p>
                <a href="offres.php" class="btn btn-uc-primary">
                    <i class="bi bi-search me-2"></i> Voir les offres
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
