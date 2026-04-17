<?php
/**
 * Uber-Cueillette — Page d'accueil
 * Landing page avec hero, comment ça marche, offres récentes, témoignages, CTA
 */

$pageTitle = 'Accueil';
require_once 'config/database.php';
require_once 'includes/header.php';

// ── Récupérer les dernières offres ──
$queryOffres = "SELECT o.*, tf.libelle AS fruit, g.libelle AS gouvernorat_nom,
                       a.nom AS agri_nom, a.prenom AS agri_prenom,
                       (SELECT COUNT(*) FROM candidature c WHERE c.id_offre = o.id_offre AND c.decision = 'accepte') AS nb_acceptes
                FROM offre o
                JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
                JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
                JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
                WHERE o.date_limite >= CURDATE()
                ORDER BY o.date_creation DESC
                LIMIT 6";
$resultOffres = $conn->query($queryOffres);

// ── Statistiques ──
$statsAgri    = $conn->query("SELECT COUNT(*) as total FROM agriculteur")->fetch_assoc()['total'];
$statsOuvrier = $conn->query("SELECT COUNT(*) as total FROM ouvrier")->fetch_assoc()['total'];
$statsOffres  = $conn->query("SELECT COUNT(*) as total FROM offre")->fetch_assoc()['total'];
?>

<!-- ═══════════════════════════════════════════════════
     HERO SECTION
     ═══════════════════════════════════════════════════ -->
<section class="hero-section" id="hero">
    <div class="hero-shape hero-shape-1"></div>
    <div class="hero-shape hero-shape-2"></div>
    <div class="hero-shape hero-shape-3"></div>

    <div class="container hero-content">
        <div class="row align-items-center">
            <div class="col-lg-7">

                <h1 class="hero-title fade-in">
                    Connectez <span class="text-gradient">agriculteurs</span>
                    et <span class="text-gradient">ouvriers</span>
                    pour la récolte
                </h1>

                <p class="hero-subtitle fade-in">
                    Trouvez les meilleurs ouvriers saisonniers pour votre récolte d'olives,
                    d'agrumes, de tomates et plus encore. Simple, rapide et fiable.
                </p>

                <div class="hero-buttons fade-in">
                    <?php if (!isLoggedIn()): ?>
                        <a href="inscription.php" class="btn btn-uc-primary">
                            <i class="bi bi-arrow-right-circle me-2"></i> Commencer maintenant
                        </a>
                        <a href="offres.php" class="btn btn-uc-white">
                            <i class="bi bi-search me-2"></i> Voir les offres
                        </a>
                    <?php elseif (isAgriculteur()): ?>
                        <a href="creer_offre.php" class="btn btn-uc-primary">
                            <i class="bi bi-plus-circle me-2"></i> Publier une offre
                        </a>
                        <a href="dashboard_agriculteur.php" class="btn btn-uc-white">
                            <i class="bi bi-speedometer2 me-2"></i> Mon tableau de bord
                        </a>
                    <?php else: ?>
                        <a href="offres.php" class="btn btn-uc-primary">
                            <i class="bi bi-search me-2"></i> Trouver du travail
                        </a>
                        <a href="dashboard_ouvrier.php" class="btn btn-uc-white">
                            <i class="bi bi-speedometer2 me-2"></i> Mon tableau de bord
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Hero Stats -->
                <div class="hero-stats fade-in">
                    <div class="hero-stat">
                        <div class="hero-stat-number counter" data-target="<?php echo $statsAgri; ?>"><?php echo $statsAgri; ?></div>
                        <div class="hero-stat-label">Agriculteurs</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-number counter" data-target="<?php echo $statsOuvrier; ?>"><?php echo $statsOuvrier; ?></div>
                        <div class="hero-stat-label">Ouvriers</div>
                    </div>
                    <div class="hero-stat">
                        <div class="hero-stat-number counter" data-target="<?php echo $statsOffres; ?>"><?php echo $statsOffres; ?></div>
                        <div class="hero-stat-label">Offres publiées</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════
     COMMENT ÇA MARCHE
     ═══════════════════════════════════════════════════ -->
<section class="uc-section uc-section-spaced" id="comment-ca-marche">
    <div class="container">
        <div class="section-header fade-in">
            <span class="section-label">Comment ça marche</span>
            <h2 class="section-title">Simple comme bonjour</h2>
            <p class="section-desc">
                Rejoignez notre plateforme en 3 étapes simples et commencez
                à connecter avec les meilleurs partenaires de récolte.
            </p>
        </div>

        <div class="row g-5 align-items-stretch">
            <div class="col-lg-4 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number">
                        <i class="bi bi-person-plus"></i>
                    </div>
                    <h4>Inscrivez-vous</h4>
                    <p>Créez votre compte en tant qu'agriculteur ou ouvrier saisonnier en quelques minutes.</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number">
                        <i class="bi bi-send"></i>
                    </div>
                    <h4>Publiez ou postulez</h4>
                    <p>Les agriculteurs publient leurs offres, les ouvriers postulent en un seul clic.</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-12 fade-in">
                <div class="step-card h-100">
                    <div class="step-number">
                        <i class="bi bi-hand-thumbs-up"></i>
                    </div>
                    <h4>Récoltez ensemble</h4>
                    <p>Travaillez ensemble, évaluez-vous mutuellement et construisez votre réputation.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════
     OFFRES RÉCENTES
     ═══════════════════════════════════════════════════ -->
<section class="uc-section uc-section-light uc-section-spaced" id="offres-recentes">
    <div class="container">
        <div class="section-header fade-in">
            <span class="section-label">Offres récentes</span>
            <h2 class="section-title">Opportunités disponibles</h2>
            <p class="section-desc">
                Découvrez les dernières offres de cueillette publiées par nos agriculteurs partenaires.
            </p>
        </div>

        <div class="row g-4">
            <?php if ($resultOffres && $resultOffres->num_rows > 0): ?>
                <?php while ($offre = $resultOffres->fetch_assoc()):
                    $placesRestantes = $offre['nombre_ouvriers'] - $offre['nb_acceptes'];
                    $dateLimite = new DateTime($offre['date_limite']);
                    $today = new DateTime();
                    $diff = $today->diff($dateLimite)->days;
                    $urgent = $diff <= 3;
                ?>
                    <div class="col-lg-4 col-md-6 fade-in">
                        <div class="offer-card">
                            <?php 
                                $fruitLower = strtolower(trim($offre['fruit']));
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
                                    <span class="offer-fruit-badge">
                                        <i class="bi bi-flower1"></i>
                                        <?php echo htmlspecialchars($offre['fruit']); ?>
                                    </span>
                                </div>
                                <div class="offer-price-tag">
                                    <?php echo number_format($offre['prix_journee'], 0, ',', ' '); ?> DT
                                    <small>/j</small>
                                </div>
                            </div>
                            <div class="offer-card-body">
                                <h4>Cueillette orientée</h4>
                                <div class="offer-details-grid">
                                    <div class="offer-detail">
                                        <i class="bi bi-geo-alt mt-1"></i>
                                        <div>
                                            <strong>Lieu</strong>
                                            <?php echo htmlspecialchars($offre['gouvernorat_nom']); ?>
                                        </div>
                                    </div>
                                    <div class="offer-detail">
                                        <i class="bi bi-calendar-event mt-1"></i>
                                        <div>
                                            <strong>Durée</strong>
                                            <?php echo date('d/m', strtotime($offre['date_debut'])) . ' - ' . date('d/m', strtotime($offre['date_fin'])); ?>
                                        </div>
                                    </div>
                                    <div class="offer-detail">
                                        <i class="bi bi-people mt-1"></i>
                                        <div>
                                            <strong>Places</strong>
                                            <?php echo $placesRestantes; ?> dispo(s)
                                        </div>
                                    </div>
                                    <div class="offer-detail">
                                        <i class="bi bi-person-badge mt-1"></i>
                                        <div>
                                            <strong>Agriculteur</strong>
                                            <?php echo htmlspecialchars($offre['agri_prenom'] . ' ' . substr($offre['agri_nom'], 0, 1) . '.'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="offer-card-footer">
                                <span class="offer-deadline <?php echo $urgent ? 'urgent' : ''; ?>">
                                    <i class="bi bi-clock"></i>
                                    <?php echo $urgent ? "$diff jour(s) restant(s)" : "Limite: " . date('d/m', strtotime($offre['date_limite'])); ?>
                                </span>
                                <?php if (isOuvrier()): ?>
                                    <a href="postuler.php?id=<?php echo $offre['id_offre']; ?>" class="btn btn-uc-primary btn-sm-uc" style="padding: 8px 16px;">
                                        Postuler
                                    </a>
                                <?php else: ?>
                                    <a href="offres.php" class="btn btn-uc-outline btn-sm-uc" style="padding: 8px 16px;">Détails</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- Empty state when DB is empty -->
                <div class="col-12 fade-in">
                    <div class="empty-state">
                        <i class="bi bi-box-seam"></i>
                        <h4>Aucune offre pour le moment</h4>
                        <p>Les agriculteurs n'ont pas encore publié d'offres de cueillette.<br>Revenez bientôt ou inscrivez-vous pour être alerté des nouvelles opportunités.</p>
                        <a href="inscription.php" class="btn btn-uc-primary mt-2">S'inscrire maintenant</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-5 fade-in">
            <a href="offres.php" class="btn btn-uc-primary">
                <i class="bi bi-arrow-right me-2"></i> Voir toutes les offres
            </a>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════
     POURQUOI NOUS CHOISIR
     ═══════════════════════════════════════════════════ -->
<section class="uc-section uc-section-spaced" id="pourquoi">
    <div class="container">
        <div class="section-header fade-in">
            <span class="section-label">Nos avantages</span>
            <h2 class="section-title">Pourquoi Uber-Cueillette ?</h2>
        </div>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number" style="background:linear-gradient(135deg, rgba(52,152,219,0.12), rgba(52,152,219,0.2));color:#2980b9;">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h4>Sécurisé</h4>
                    <p>Tous les profils sont vérifiés par CIN. Vos données sont protégées.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number" style="background:linear-gradient(135deg, rgba(46,204,113,0.12), rgba(46,204,113,0.2));color:#27ae60;">
                        <i class="bi bi-lightning-charge"></i>
                    </div>
                    <h4>Rapide</h4>
                    <p>Postulez en un clic. Trouvez des ouvriers en quelques heures.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number" style="background:linear-gradient(135deg, rgba(244,162,97,0.12), rgba(244,162,97,0.2));color:#e67e22;">
                        <i class="bi bi-star"></i>
                    </div>
                    <h4>Fiable</h4>
                    <p>Système de notation (0-10) pour évaluer et choisir les meilleurs.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 fade-in">
                <div class="step-card h-100">
                    <div class="step-number" style="background:linear-gradient(135deg, rgba(155,89,182,0.12), rgba(155,89,182,0.2));color:#8e44ad;">
                        <i class="bi bi-geo-alt"></i>
                    </div>
                    <h4>Partout en Tunisie</h4>
                    <p>Couvrant les 24 gouvernorats. Du nord au sud, trouvez des offres près de chez vous.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════
     TÉMOIGNAGES
     ═══════════════════════════════════════════════════ -->
<section class="uc-section uc-section-light uc-section-spaced" id="temoignages">
    <div class="container">
        <div class="section-header fade-in">
            <span class="section-label">Témoignages</span>
            <h2 class="section-title">Ce que disent nos utilisateurs</h2>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6 fade-in">
                <div class="testimonial-card">
                    <div class="mb-3">
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                    </div>
                    <p class="testimonial-text">
                        "Grâce à Uber-Cueillette, j'ai trouvé 15 ouvriers pour ma récolte d'olives en 2 jours.
                        Une plateforme indispensable pour tout agriculteur tunisien !"
                    </p>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">MB</div>
                        <div>
                            <div class="testimonial-name">Mohamed B.</div>
                            <div class="testimonial-role">Agriculteur — Sfax</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 fade-in">
                <div class="testimonial-card">
                    <div class="mb-3">
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-half text-warning"></i>
                    </div>
                    <p class="testimonial-text">
                        "Je trouve facilement du travail saisonnier grâce à cette plateforme.
                        Le système de notation m'aide à construire ma réputation."
                    </p>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">FA</div>
                        <div>
                            <div class="testimonial-name">Fatma A.</div>
                            <div class="testimonial-role">Ouvrière — Nabeul</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-12 fade-in">
                <div class="testimonial-card">
                    <div class="mb-3">
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                        <i class="bi bi-star-fill text-warning"></i>
                    </div>
                    <p class="testimonial-text">
                        "Excellente plateforme ! J'ai pu recruter rapidement des ouvriers qualifiés pour ma
                        plantation d'agrumes. Je recommande vivement."
                    </p>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar">AK</div>
                        <div>
                            <div class="testimonial-name">Ahmed K.</div>
                            <div class="testimonial-role">Agriculteur — Bizerte</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════
     CTA SECTION
     ═══════════════════════════════════════════════════ -->
<section class="cta-section">
    <div class="container position-relative" style="z-index:2;">
        <h2 class="fade-in">Prêt à rejoindre la communauté ?</h2>
        <p class="fade-in">
            Inscrivez-vous gratuitement et commencez dès aujourd'hui à trouver
            les meilleurs partenaires pour votre prochaine récolte.
        </p>
        <div class="fade-in">
            <a href="inscription.php" class="btn btn-uc-white me-3">
                <i class="bi bi-person-plus me-2"></i> Créer un compte
            </a>
            <a href="offres.php" class="btn btn-uc-outline" style="border-color:rgba(255,255,255,0.5);color:#fff;">
                <i class="bi bi-search me-2"></i> Explorer les offres
            </a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
