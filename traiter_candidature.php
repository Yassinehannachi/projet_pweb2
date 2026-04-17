<?php
/**
 * Uber-Cueillette — Traiter une candidature (accepter/refuser)
 * Handler PHP pour les actions sur les candidatures
 */

require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$userId     = getUserId();
$id_cand    = intval($_GET['id'] ?? 0);
$action     = $_GET['action'] ?? '';
$id_offre   = intval($_GET['offre'] ?? 0);

if ($id_cand <= 0 || !in_array($action, ['accepte', 'refuse']) || $id_offre <= 0) {
    setFlashError('Requête invalide.');
    header('Location: mes_offres.php');
    exit;
}

// Vérifier que l'offre appartient à l'agriculteur
$stmt = $conn->prepare("SELECT o.id_offre, o.nombre_ouvriers FROM offre o
                         JOIN candidature c ON c.id_offre = o.id_offre
                         WHERE c.id_candidature = ? AND o.id_agriculteur = ?");
$stmt->bind_param("ii", $id_cand, $userId);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if (!$result) {
    setFlashError('Accès refusé.');
    header('Location: mes_offres.php');
    exit;
}

// Si on accepte, vérifier le quota
if ($action === 'accepte') {
    $stmtCount = $conn->prepare("SELECT COUNT(*) as total FROM candidature WHERE id_offre = ? AND decision = 'accepte'");
    $stmtCount->bind_param("i", $result['id_offre']);
    $stmtCount->execute();
    $nbAcceptes = $stmtCount->get_result()->fetch_assoc()['total'];

    if ($nbAcceptes >= $result['nombre_ouvriers']) {
        setFlashError('Le quota d\'ouvriers est déjà atteint. Impossible d\'accepter plus de candidats.');
        header('Location: candidatures_offre.php?id=' . $id_offre);
        exit;
    }
}

// Mettre à jour la décision
$stmt = $conn->prepare("UPDATE candidature SET decision = ? WHERE id_candidature = ?");
$stmt->bind_param("si", $action, $id_cand);

if ($stmt->execute()) {
    $msg = $action === 'accepte' ? 'Candidat accepté avec succès.' : 'Candidat refusé.';
    setFlashSuccess($msg);
} else {
    setFlashError('Erreur lors du traitement.');
}

header('Location: candidatures_offre.php?id=' . $id_offre);
exit;
