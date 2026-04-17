<?php
/**
 * Uber-Cueillette — Postuler à une offre (Ouvrier)
 * Handler de candidature en un clic
 */

require_once 'config/database.php';
require_once 'includes/auth_check.php';
requireOuvrier();

$userId = getUserId();
$id_offre = intval($_GET['id'] ?? 0);

if ($id_offre <= 0) {
    setFlashError('Offre non trouvée.');
    header('Location: offres.php');
    exit;
}

// Vérifier que l'offre existe et est encore ouverte
$stmt = $conn->prepare("SELECT o.*, (SELECT COUNT(*) FROM candidature WHERE id_offre = o.id_offre AND decision = 'accepte') AS nb_acceptes
                         FROM offre o WHERE o.id_offre = ? AND o.date_limite >= CURDATE()");
$stmt->bind_param("i", $id_offre);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();

if (!$offre) {
    setFlashError('Cette offre n\'existe pas ou n\'est plus disponible.');
    header('Location: offres.php');
    exit;
}

// Vérifier si déjà postulé
$stmt = $conn->prepare("SELECT id_candidature FROM candidature WHERE id_offre = ? AND id_ouvrier = ?");
$stmt->bind_param("ii", $id_offre, $userId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    setFlashError('Vous avez déjà postulé à cette offre.');
    header('Location: offres.php');
    exit;
}

// Vérifier s'il reste des places
if ($offre['nb_acceptes'] >= $offre['nombre_ouvriers']) {
    setFlashError('Cette offre est complète, aucune place disponible.');
    header('Location: offres.php');
    exit;
}

// Créer la candidature
$today = date('Y-m-d');
$stmt = $conn->prepare("INSERT INTO candidature (id_offre, id_ouvrier, decision, date_candidature) VALUES (?, ?, 'en_attente', ?)");
$stmt->bind_param("iis", $id_offre, $userId, $today);

if ($stmt->execute()) {
    setFlashSuccess('Candidature envoyée avec succès ! L\'agriculteur examinera votre profil.');
} else {
    setFlashError('Erreur lors de l\'envoi de votre candidature.');
}

header('Location: offres.php');
exit;
