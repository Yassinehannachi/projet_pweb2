<?php
/**
 * Uber-Cueillette — Vérification d'authentification
 * Fonctions utilitaires pour la gestion des sessions et l'accès
 */

// Démarrer la session si pas encore active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Vérifie si l'utilisateur est un agriculteur
 * @return bool
 */
function isAgriculteur() {
    return isLoggedIn() && $_SESSION['role'] === 'agriculteur';
}

/**
 * Vérifie si l'utilisateur est un ouvrier
 * @return bool
 */
function isOuvrier() {
    return isLoggedIn() && $_SESSION['role'] === 'ouvrier';
}

/**
 * Redirige si l'utilisateur n'est pas connecté
 * @param string $redirect - URL de redirection
 */
function requireLogin($redirect = 'connexion.php') {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Veuillez vous connecter pour accéder à cette page.';
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Redirige si l'utilisateur n'est pas un agriculteur
 */
function requireAgriculteur() {
    requireLogin();
    if (!isAgriculteur()) {
        $_SESSION['flash_error'] = 'Accès réservé aux agriculteurs.';
        header('Location: index.php');
        exit;
    }
}

/**
 * Redirige si l'utilisateur n'est pas un ouvrier
 */
function requireOuvrier() {
    requireLogin();
    if (!isOuvrier()) {
        $_SESSION['flash_error'] = 'Accès réservé aux ouvriers.';
        header('Location: index.php');
        exit;
    }
}

/**
 * Retourne le prénom et nom de l'utilisateur connecté
 * @return string
 */
function getUserFullName() {
    return isset($_SESSION['prenom']) && isset($_SESSION['nom'])
        ? htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom'])
        : 'Utilisateur';
}

/**
 * Retourne l'ID de l'utilisateur connecté
 * @return int|null
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Retourne le rôle de l'utilisateur connecté
 * @return string|null
 */
function getUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Définit un message flash (succès)
 * @param string $message
 */
function setFlashSuccess($message) {
    $_SESSION['flash_success'] = $message;
}

/**
 * Définit un message flash (erreur)
 * @param string $message
 */
function setFlashError($message) {
    $_SESSION['flash_error'] = $message;
}

/**
 * Affiche les messages flash et les supprime
 * @return string HTML
 */
function displayFlashMessages() {
    $output = '';

    if (isset($_SESSION['flash_success'])) {
        $msg = htmlspecialchars($_SESSION['flash_success']);
        $output .= '<div class="uc-alert uc-alert-success" data-dismiss="5000">
                        <i class="bi bi-check-circle-fill"></i> ' . $msg . '
                    </div>';
        unset($_SESSION['flash_success']);
    }

    if (isset($_SESSION['flash_error'])) {
        $msg = htmlspecialchars($_SESSION['flash_error']);
        $output .= '<div class="uc-alert uc-alert-danger" data-dismiss="5000">
                        <i class="bi bi-exclamation-triangle-fill"></i> ' . $msg . '
                    </div>';
        unset($_SESSION['flash_error']);
    }

    if (isset($_SESSION['flash_warning'])) {
        $msg = htmlspecialchars($_SESSION['flash_warning']);
        $output .= '<div class="uc-alert uc-alert-warning" data-dismiss="5000">
                        <i class="bi bi-exclamation-circle-fill"></i> ' . $msg . '
                    </div>';
        unset($_SESSION['flash_warning']);
    }

    return $output;
}

/**
 * Valide un pseudo (lettres uniquement)
 * @param string $pseudo
 * @return bool
 */
function validatePseudo($pseudo) {
    return preg_match('/^[a-zA-Z]+$/', $pseudo);
}

/**
 * Valide un mot de passe (min 8 car, alphanum, finit par $ ou #)
 * @param string $password
 * @return bool
 */
function validatePassword($password) {
    return preg_match('/^[a-zA-Z0-9]{7,}[#$]$/', $password);
}

/**
 * Valide un CIN (exactement 8 chiffres)
 * @param string $cin
 * @return bool
 */
function validateCIN($cin) {
    return preg_match('/^\d{8}$/', $cin);
}

/**
 * Nettoie une entrée utilisateur
 * @param string $data
 * @return string
 */
function cleanInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
