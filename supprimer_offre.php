<?php
/**
 * Uber-Cueillette — Supprimer une offre (Agriculteur)
 */

require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireAgriculteur();

$id_offre = intval($_GET['id'] ?? 0);
$userId = getUserId();

if ($id_offre <= 0) {
    setFlashError('Offre non trouvée.');
    header('Location: mes_offres.php');
    exit;
}

// Vérifier que l'offre appartient à l'agriculteur
$stmt = $conn->prepare("SELECT id_offre FROM offre WHERE id_offre = ? AND id_agriculteur = ?");
$stmt->bind_param("ii", $id_offre, $userId);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    setFlashError('Offre non trouvée ou accès refusé.');
    header('Location: mes_offres.php');
    exit;
}

// Supprimer (les candidatures seront supprimées en cascade grâce au FK ON DELETE CASCADE)
$stmt = $conn->prepare("DELETE FROM offre WHERE id_offre = ? AND id_agriculteur = ?");
$stmt->bind_param("ii", $id_offre, $userId);

if ($stmt->execute()) {
    setFlashSuccess('Offre supprimée avec succès.');
} else {
    setFlashError('Erreur lors de la suppression.');
}

header('Location: mes_offres.php');
exit;
