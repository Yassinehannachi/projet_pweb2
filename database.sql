-- =====================================================
-- Uber-Cueillette : Base de données MySQL
-- Plateforme de mise en relation agriculteurs/ouvriers
-- ISG Tunis - Projet universitaire
-- =====================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS uber_cueillette
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE uber_cueillette;

-- =====================================================
-- Table : type_fruit
-- Stocke les types de fruits disponibles pour la cueillette
-- =====================================================
CREATE TABLE type_fruit (
    id_type_fruit INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table : gouvernorat
-- Les 24 gouvernorats de la Tunisie
-- =====================================================
CREATE TABLE gouvernorat (
    id_gouvernorat INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table : agriculteur
-- Comptes des agriculteurs (employeurs)
-- =====================================================
CREATE TABLE agriculteur (
    id_agriculteur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    CIN VARCHAR(8) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    adresse TEXT,
    pseudo VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table : ouvrier
-- Comptes des ouvriers saisonniers
-- =====================================================
CREATE TABLE ouvrier (
    id_ouvrier INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    CIN VARCHAR(8) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    photo VARCHAR(255) DEFAULT NULL,
    description TEXT,
    pseudo VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table : offre
-- Offres de cueillette publiées par les agriculteurs
-- =====================================================
CREATE TABLE offre (
    id_offre INT AUTO_INCREMENT PRIMARY KEY,
    id_type_fruit INT NOT NULL,
    id_gouvernorat INT NOT NULL,
    adresse TEXT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nombre_ouvriers INT NOT NULL,
    prix_journee DECIMAL(10,2) NOT NULL,
    date_limite DATE NOT NULL,
    id_agriculteur INT NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_type_fruit) REFERENCES type_fruit(id_type_fruit) ON DELETE RESTRICT,
    FOREIGN KEY (id_gouvernorat) REFERENCES gouvernorat(id_gouvernorat) ON DELETE RESTRICT,
    FOREIGN KEY (id_agriculteur) REFERENCES agriculteur(id_agriculteur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table : candidature
-- Candidatures des ouvriers aux offres
-- =====================================================
CREATE TABLE candidature (
    id_candidature INT AUTO_INCREMENT PRIMARY KEY,
    id_offre INT NOT NULL,
    id_ouvrier INT NOT NULL,
    decision ENUM('en_attente', 'accepte', 'refuse') DEFAULT 'en_attente',
    date_candidature DATE NOT NULL,
    note DECIMAL(3,1) DEFAULT NULL,
    commentaire TEXT DEFAULT NULL,
    remuneration DECIMAL(10,2) DEFAULT NULL,
    FOREIGN KEY (id_offre) REFERENCES offre(id_offre) ON DELETE CASCADE,
    FOREIGN KEY (id_ouvrier) REFERENCES ouvrier(id_ouvrier) ON DELETE CASCADE,
    UNIQUE KEY unique_candidature (id_offre, id_ouvrier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- DONNÉES DE RÉFÉRENCE
-- =====================================================

-- Types de fruits
INSERT INTO type_fruit (libelle) VALUES
    ('Olives'),
    ('Agrumes'),
    ('Tomates'),
    ('Figues'),
    ('Dattes'),
    ('Grenades'),
    ('Raisins'),
    ('Amandes'),
    ('Pêches'),
    ('Abricots');

-- Les 24 gouvernorats de Tunisie
INSERT INTO gouvernorat (libelle) VALUES
    ('Tunis'),
    ('Ariana'),
    ('Ben Arous'),
    ('Manouba'),
    ('Nabeul'),
    ('Zaghouan'),
    ('Bizerte'),
    ('Béja'),
    ('Jendouba'),
    ('Le Kef'),
    ('Siliana'),
    ('Sousse'),
    ('Monastir'),
    ('Mahdia'),
    ('Sfax'),
    ('Kairouan'),
    ('Kasserine'),
    ('Sidi Bouzid'),
    ('Gabès'),
    ('Médenine'),
    ('Tataouine'),
    ('Gafsa'),
    ('Tozeur'),
    ('Kébili');
