<?php
/**
 * Uber-Cueillette — Liste des offres (publique)
 * Filtrage par fruit, gouvernorat, prix, date
 */

$pageTitle = 'Offres de cueillette';
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Récupérer les options de filtres
$fruitsQuery   = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvQuery     = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

// Filtres
$filterFruit = intval($_GET['fruit'] ?? 0);
$filterGouv  = intval($_GET['gouvernorat'] ?? 0);
$filterPrixMin = floatval($_GET['prix_min'] ?? 0);
$filterPrixMax = floatval($_GET['prix_max'] ?? 0);
$filterSort = $_GET['tri'] ?? 'recent';

// Construire la requête avec les filtres
$sql = "SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
               a.nom AS agri_nom, a.prenom AS agri_prenom,
               (SELECT COUNT(*) FROM candidature c WHERE c.id_offre = o.id_offre AND c.decision = 'accepte') AS nb_acceptes
        FROM offre o
        JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
        JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
        JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
        WHERE o.date_limite >= CURDATE()";

$params = [];
$types = '';

if ($filterFruit > 0) {
    $sql .= " AND o.id_type_fruit = ?";
    $params[] = $filterFruit;
    $types .= 'i';
}

if ($filterGouv > 0) {
    $sql .= " AND o.id_gouvernorat = ?";
    $params[] = $filterGouv;
    $types .= 'i';
}

if ($filterPrixMin > 0) {
    $sql .= " AND o.prix_journee >= ?";
    $params[] = $filterPrixMin;
    $types .= 'd';
}

if ($filterPrixMax > 0) {
    $sql .= " AND o.prix_journee <= ?";
    $params[] = $filterPrixMax;
    $types .= 'd';
}

// Tri
switch ($filterSort) {
    case 'prix_asc':
        $sql .= " ORDER BY o.prix_journee ASC";
        break;
    case 'prix_desc':
        $sql .= " ORDER BY o.prix_journee DESC";
        break;
    case 'date_debut':
        $sql .= " ORDER BY o.date_debut ASC";
        break;
    default:
        $sql .= " ORDER BY o.date_creation DESC";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$offres = $stmt->get_result();

// Si ouvrier connecté, récupérer les offres déjà postulées
$alreadyApplied = [];
if (isOuvrier()) {
    $stmtApplied = $conn->prepare("SELECT id_offre FROM candidature WHERE id_ouvrier = ?");
    $stmtApplied->bind_param("i", $_SESSION['user_id']);
    $stmtApplied->execute();
    $resApplied = $stmtApplied->get_result();
    while ($row = $resApplied->fetch_assoc()) {
        $alreadyApplied[] = $row['id_offre'];
    }
}

// Pas d'emojis - utilisation d'icônes Bootstrap

require_once 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                <li class="breadcrumb-item active">Offres</li>
            </ol>
        </nav>
        <h1><i class="bi bi-briefcase me-3"></i>Offres de cueillette</h1>
        <p>Trouvez l'offre qui vous correspond parmi nos opportunités disponibles.</p>
    </div>
</div>

<section class="uc-section" style="padding-top:30px;">
    <div class="container">

        <?php echo displayFlashMessages(); ?>

        <!-- Filter Bar -->
        <div class="filter-bar fade-in">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-600 small">Type de fruit</label>
                    <select class="form-select" name="fruit">
                        <option value="">Tous les fruits</option>
                        <?php while ($f = $fruitsQuery->fetch_assoc()): ?>
                            <option value="<?php echo $f['id_type_fruit']; ?>"
                                <?php echo ($filterFruit == $f['id_type_fruit']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($f['libelle']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600 small">Gouvernorat</label>
                    <select class="form-select" name="gouvernorat">
                        <option value="">Toute la Tunisie</option>
                        <?php while ($g = $gouvQuery->fetch_assoc()): ?>
                            <option value="<?php echo $g['id_gouvernorat']; ?>"
                                <?php echo ($filterGouv == $g['id_gouvernorat']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['libelle']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-600 small">Prix min (DT)</label>
                    <input type="number" class="form-control" name="prix_min" min="0" placeholder="Min"
                           value="<?php echo $filterPrixMin > 0 ? $filterPrixMin : ''; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-600 small">Prix max (DT)</label>
                    <input type="number" class="form-control" name="prix_max" min="0" placeholder="Max"
                           value="<?php echo $filterPrixMax > 0 ? $filterPrixMax : ''; ?>">
                </div>
                <div class="col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-uc-primary flex-grow-1">
                            <i class="bi bi-search"></i>
                        </button>
                        <a href="offres.php" class="btn btn-uc-outline" title="Réinitialiser">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>
            </form>

            <!-- Sort -->
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3" style="border-top:1px solid var(--gray-100);">
                <span class="text-muted"><?php echo $offres->num_rows; ?> offre(s) trouvée(s)</span>
                <div class="d-flex gap-2 align-items-center">
                    <small class="text-muted">Trier par :</small>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'recent'])); ?>"
                       class="btn btn-sm <?php echo $filterSort === 'recent' ? 'btn-success' : 'btn-outline-secondary'; ?>" style="border-radius:8px;">
                        Récent
                    </a>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'prix_asc'])); ?>"
                       class="btn btn-sm <?php echo $filterSort === 'prix_asc' ? 'btn-success' : 'btn-outline-secondary'; ?>" style="border-radius:8px;">
                        Prix ↑
                    </a>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'prix_desc'])); ?>"
                       class="btn btn-sm <?php echo $filterSort === 'prix_desc' ? 'btn-success' : 'btn-outline-secondary'; ?>" style="border-radius:8px;">
                        Prix ↓
                    </a>
                </div>
            </div>
        </div>

        <!-- Offers Grid -->
        <?php if ($offres->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($o = $offres->fetch_assoc()):

                    $placesRestantes = $o['nombre_ouvriers'] - $o['nb_acceptes'];
                    $dateLimite = new DateTime($o['date_limite']);
                    $today = new DateTime();
                    $diff = $today->diff($dateLimite)->days;
                    $urgent = $diff <= 3;
                    $applied = in_array($o['id_offre'], $alreadyApplied);
                ?>
                    <div class="col-lg-4 col-md-6 fade-in">
                        <div class="offer-card">
                            <?php 
                                $fruitLower = strtolower(trim($o['fruit']));
                                $bgImage = 'assets/images/fruits/generic.png';
                                if (strpos($fruitLower, 'olive') !== false) {
                                    $bgImage = 'assets/images/fruits/olives.png';
                                } elseif (strpos($fruitLower, 'agrume') !== false || strpos($fruitLower, 'orange') !== false || strpos($fruitLower, 'citron') !== false) {
                                    $bgImage = 'assets/images/fruits/agrumes.png';
                                } elseif (strpos($fruitLower, 'tomate') !== false) {
                                    $bgImage = 'assets/images/fruits/tomates.png';
                                } elseif (strpos($fruitLower, 'datte') !== false) {
                                    // Utiliser notre image générique pour le moment, ou un url web si souhaité
                                    $bgImage = 'assets/images/fruits/generic.png'; 
                                }
                            ?>
                            <div class="offer-card-header" style="background-image: url('<?php echo $bgImage; ?>');">
                                <div>
                                    <span class="offer-fruit-badge"><i class="bi bi-flower1"></i> <?php echo htmlspecialchars($o['fruit']); ?></span>
                                </div>
                                <div class="offer-price-tag">
                                    <?php echo number_format($o['prix_journee'], 0, ',', ' '); ?> DT
                                    <small>/j</small>
                                </div>
                            </div>
                            <div class="offer-card-body">
                                <h4>Cueillette orientée</h4>
                                <div class="offer-details-grid">
                                    <div class="offer-detail" style="grid-column: 1 / -1;">
                                        <i class="bi bi-map mt-1"></i>
                                        <div>
                                            <strong>Lieu & Adresse</strong>
                                            <?php echo htmlspecialchars($o['gouvernorat_nom']) . ' - ' . htmlspecialchars($o['adresse']); ?>
                                        </div>
                                    </div>
                                    <div class="offer-detail">
                                        <i class="bi bi-calendar-event mt-1"></i>
                                        <div>
                                            <strong>Durée</strong>
                                            <?php echo date('d/m', strtotime($o['date_debut'])) . ' - ' . date('d/m', strtotime($o['date_fin'])); ?>
                                        </div>
                                    </div>
                                    <div class="offer-detail">
                                        <i class="bi bi-people mt-1"></i>
                                        <div>
                                            <strong>Places</strong>
                                            <?php echo $placesRestantes; ?> dispo(s)
                                        </div>
                                    </div>
                                    <div class="offer-detail" style="grid-column: 1 / -1;">
                                        <i class="bi bi-person-badge mt-1"></i>
                                        <div>
                                            <strong>Propriétaire</strong>
                                            <?php echo htmlspecialchars($o['agri_prenom'] . ' ' . $o['agri_nom']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="offer-card-footer">
                                <span class="offer-deadline <?php echo $urgent ? 'urgent' : ''; ?>">
                                    <?php echo $urgent ? "$diff jour(s) restant(s)" : "Limite: " . date('d/m/Y', strtotime($o['date_limite'])); ?>
                                </span>
                                <?php if (isOuvrier()): ?>
                                    <?php if ($applied): ?>
                                        <span class="badge-status badge-en-attente">✓ Déjà postulé</span>
                                    <?php elseif ($placesRestantes > 0): ?>
                                        <a href="postuler.php?id=<?php echo $o['id_offre']; ?>"
                                           class="btn btn-uc-primary btn-sm-uc"
                                           onclick="return confirm('Confirmer votre candidature ?');">
                                            <i class="bi bi-send me-1"></i> Postuler
                                        </a>
                                    <?php else: ?>
                                        <span class="badge-status badge-full">Complet</span>
                                    <?php endif; ?>
                                <?php elseif (!isLoggedIn()): ?>
                                    <a href="connexion.php" class="btn btn-uc-outline btn-sm-uc">Se connecter</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state fade-in">
                <i class="bi bi-search"></i>
                <h4>Aucune offre trouvée</h4>
                <p>Aucune offre ne correspond à vos critères. Essayez de modifier vos filtres.</p>
                <a href="offres.php" class="btn btn-uc-primary">Voir toutes les offres</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
