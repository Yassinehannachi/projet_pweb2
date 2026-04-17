/**
 * Uber-Cueillette — Validation côté client
 * Règles métier :
 *   - Pseudo : lettres uniquement
 *   - Mot de passe : min 8 caractères (lettres/chiffres), finir par $ ou #
 *   - CIN : exactement 8 chiffres
 *   - Email : format standard
 */

'use strict';

// ── Regex Patterns ──
const PATTERNS = {
    pseudo:   /^[a-zA-Z]+$/,
    password: /^[a-zA-Z0-9]{7,}[#$]$/,
    cin:      /^\d{8}$/,
    email:    /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    letters:  /^[a-zA-ZÀ-ÿ\s'-]+$/
};

// ── Messages d'erreur en français ──
const MESSAGES = {
    pseudo:       'Le pseudo doit contenir uniquement des lettres (sans espaces ni chiffres).',
    password:     'Le mot de passe doit contenir au moins 8 caractères (lettres/chiffres) et se terminer par $ ou #.',
    passwordMatch:'Les mots de passe ne correspondent pas.',
    cin:          'Le CIN doit contenir exactement 8 chiffres.',
    email:        'Veuillez entrer une adresse email valide.',
    nom:          'Le nom est requis et doit contenir uniquement des lettres.',
    prenom:       'Le prénom est requis et doit contenir uniquement des lettres.',
    required:     'Ce champ est requis.',
    dateOrder:    'La date de fin doit être après la date de début.',
    dateLimite:   'La date limite doit être avant la date de début.',
    nombre:       'Le nombre d\'ouvriers doit être au moins 1.',
    prix:         'Le prix par jour doit être positif.',
    note:         'La note doit être entre 0 et 10.'
};

/**
 * Affiche un message d'erreur sous un champ
 * @param {HTMLElement} field - Le champ du formulaire
 * @param {string} message - Le message d'erreur
 */
function showError(field, message) {
    // Supprimer l'erreur existante
    clearError(field);

    field.classList.add('is-invalid');
    field.classList.remove('is-valid');

    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;

    // Insérer après le champ ou le parent form-floating
    const parent = field.closest('.form-floating') || field.parentElement;
    parent.appendChild(errorDiv);
}

/**
 * Supprime le message d'erreur d'un champ
 * @param {HTMLElement} field - Le champ du formulaire
 */
function clearError(field) {
    field.classList.remove('is-invalid');

    const parent = field.closest('.form-floating') || field.parentElement;
    const feedback = parent.querySelector('.invalid-feedback');
    if (feedback) feedback.remove();
}

/**
 * Marque un champ comme valide
 * @param {HTMLElement} field - Le champ du formulaire
 */
function showValid(field) {
    clearError(field);
    field.classList.add('is-valid');
}

/**
 * Valide un champ individuel
 * @param {HTMLElement} field - Le champ à valider
 * @returns {boolean} - true si valide
 */
function validateField(field) {
    const value = field.value.trim();
    const type  = field.dataset.validate;

    // Champ requis vide
    if (field.hasAttribute('required') && !value) {
        showError(field, MESSAGES.required);
        return false;
    }

    // Si pas de valeur et pas requis, c'est ok
    if (!value) {
        clearError(field);
        return true;
    }

    switch (type) {
        case 'pseudo':
            if (!PATTERNS.pseudo.test(value)) {
                showError(field, MESSAGES.pseudo);
                return false;
            }
            break;

        case 'password':
            if (!PATTERNS.password.test(value)) {
                showError(field, MESSAGES.password);
                return false;
            }
            break;

        case 'cin':
            if (!PATTERNS.cin.test(value)) {
                showError(field, MESSAGES.cin);
                return false;
            }
            break;

        case 'email':
            if (!PATTERNS.email.test(value)) {
                showError(field, MESSAGES.email);
                return false;
            }
            break;

        case 'nom':
        case 'prenom':
            if (!PATTERNS.letters.test(value)) {
                showError(field, MESSAGES[type]);
                return false;
            }
            break;

        case 'note':
            const note = parseFloat(value);
            if (isNaN(note) || note < 0 || note > 10) {
                showError(field, MESSAGES.note);
                return false;
            }
            break;
    }

    showValid(field);
    return true;
}

/**
 * Valide la correspondance des mots de passe
 */
function validatePasswordMatch(pass1, pass2) {
    if (pass2.value && pass1.value !== pass2.value) {
        showError(pass2, MESSAGES.passwordMatch);
        return false;
    }
    if (pass2.value) showValid(pass2);
    return true;
}

/**
 * Initialise la validation en temps réel sur un formulaire
 * @param {string} formId - L'ID du formulaire
 */
function initFormValidation(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    // Validation en temps réel (au changement de chaque champ)
    const fields = form.querySelectorAll('[data-validate]');
    fields.forEach(field => {
        field.addEventListener('input', () => validateField(field));
        field.addEventListener('blur',  () => validateField(field));
    });

    // Vérifier correspondance mot de passe
    const pass1 = form.querySelector('[data-validate="password"]');
    const pass2 = form.querySelector('#confirm_password, [name="confirm_password"]');
    if (pass1 && pass2) {
        pass2.addEventListener('input', () => validatePasswordMatch(pass1, pass2));
    }

    // Validation à la soumission
    form.addEventListener('submit', function(e) {
        let isValid = true;

        fields.forEach(field => {
            if (!validateField(field)) {
                isValid = false;
            }
        });

        // Vérifier correspondance mot de passe
        if (pass1 && pass2 && pass2.value) {
            if (!validatePasswordMatch(pass1, pass2)) {
                isValid = false;
            }
        }

        if (!isValid) {
            e.preventDefault();
            e.stopPropagation();

            // Scroller vers la première erreur
            const firstError = form.querySelector('.is-invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstError.focus();
            }
        }
    });
}

/**
 * Valide les dates d'une offre (date_debut < date_fin, date_limite < date_debut)
 */
function validateOffreDates(form) {
    const debut  = form.querySelector('[name="date_debut"]');
    const fin    = form.querySelector('[name="date_fin"]');
    const limite = form.querySelector('[name="date_limite"]');
    let valid = true;

    if (debut && fin && debut.value && fin.value) {
        if (new Date(fin.value) <= new Date(debut.value)) {
            showError(fin, MESSAGES.dateOrder);
            valid = false;
        } else {
            clearError(fin);
        }
    }

    if (debut && limite && debut.value && limite.value) {
        if (new Date(limite.value) >= new Date(debut.value)) {
            showError(limite, MESSAGES.dateLimite);
            valid = false;
        } else {
            clearError(limite);
        }
    }

    return valid;
}

// ── Scroll animations (Intersection Observer) ──
function initScrollAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                // If it's a counter, animate it
                if (entry.target.classList.contains('counter')) {
                    animateCounter(entry.target);
                }
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll('.fade-in, .slide-left, .slide-right, .counter').forEach(el => {
        observer.observe(el);
    });
}

/**
 * Anime un compteur de 0 à sa valeur cible
 */
function animateCounter(el) {
    const target = parseInt(el.dataset.target) || 0;
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;

    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        el.textContent = Math.round(current).toLocaleString('fr-FR');
    }, 16);
}

// ── Navbar scroll effect ──
function initNavbarScroll() {
    const navbar = document.querySelector('.uc-navbar');
    if (!navbar) return;
    
    // Seulement gérer la transparence au scroll si la navbar est configurée pour cela
    const isTransparentStart = navbar.getAttribute('data-transparent') === 'true';

    function checkScroll() {
        if (!isTransparentStart) return; // Ne rien faire sur les pages intérieures (déjà scrolées)
        
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    }

    window.addEventListener('scroll', checkScroll, { passive: true });
    checkScroll(); // Check on load
}

// ── Star rating interactive ──
function initStarRating() {
    const container = document.querySelector('.rating-stars-interactive');
    if (!container) return;

    const stars = container.querySelectorAll('.star');
    const input = document.querySelector(container.dataset.input);

    stars.forEach((star, index) => {
        star.addEventListener('click', () => {
            const value = index + 1;
            input.value = value;

            stars.forEach((s, i) => {
                s.classList.toggle('filled', i < value);
            });
        });

        star.addEventListener('mouseenter', () => {
            stars.forEach((s, i) => {
                s.style.color = i <= index ? '#f39c12' : '';
            });
        });
    });

    container.addEventListener('mouseleave', () => {
        stars.forEach((s, i) => {
            s.style.color = '';
        });
    });
}

// ── Role Selector Toggle ──
function initRoleSelector() {
    const cards = document.querySelectorAll('.role-card');
    cards.forEach(card => {
        card.addEventListener('click', function() {
            cards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            const radio = this.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;

            // Show/hide role-specific fields
            const role = radio.value;
            const agriculteurFields = document.getElementById('fields-agriculteur');
            const ouvrierFields    = document.getElementById('fields-ouvrier');

            if (agriculteurFields && ouvrierFields) {
                if (role === 'agriculteur') {
                    agriculteurFields.style.display = 'block';
                    ouvrierFields.style.display = 'none';
                } else {
                    agriculteurFields.style.display = 'none';
                    ouvrierFields.style.display = 'block';
                }
            }
        });
    });
}

// ── Auto-dismiss alerts ──
function initAlertDismiss() {
    document.querySelectorAll('.uc-alert[data-dismiss]').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s, transform 0.5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 500);
        }, parseInt(alert.dataset.dismiss) || 5000);
    });
}

// ── Initialize everything on DOM ready ──
document.addEventListener('DOMContentLoaded', function() {
    initNavbarScroll();
    initScrollAnimations();
    initRoleSelector();
    initStarRating();
    initAlertDismiss();

    // Initialize form validation if forms exist
    ['form-inscription', 'form-connexion', 'form-offre', 'form-profil', 'form-note'].forEach(id => {
        initFormValidation(id);
    });
});
