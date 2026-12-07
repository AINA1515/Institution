-- ============================================================
-- Base de donnees : ecole (SQLite 3)
-- Utilisation : sqlite3 ecole.db < ecole_sqlite.sql
-- ============================================================

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS note;
DROP TABLE IF EXISTS classe_matiere;
DROP TABLE IF EXISTS prof_matiere;
DROP TABLE IF EXISTS etudiant_classe;
DROP TABLE IF EXISTS emploidutemps;
DROP TABLE IF EXISTS etudiant;
DROP TABLE IF EXISTS classe;
DROP TABLE IF EXISTS matiere;
DROP TABLE IF EXISTS prof;
DROP TABLE IF EXISTS direction;

-- ------------------------------------------------------------
-- Tables principales
-- ------------------------------------------------------------

CREATE TABLE direction (
    id_direction  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    prenom        TEXT NOT NULL,
    poste         TEXT NOT NULL,
    email         TEXT UNIQUE,
    telephone     TEXT,
    date_embauche TEXT
);

CREATE TABLE prof (
    id_prof       INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    prenom        TEXT NOT NULL,
    email         TEXT UNIQUE,
    telephone     TEXT,
    specialite    TEXT,
    date_embauche TEXT
);

CREATE TABLE classe (
    id_classe         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_classe        TEXT NOT NULL,
    niveau            TEXT NOT NULL,
    annee_scolaire    TEXT NOT NULL,
    id_direction      INTEGER,
    id_prof_principal INTEGER,
    UNIQUE (nom_classe, annee_scolaire),
    FOREIGN KEY (id_direction) REFERENCES direction(id_direction)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (id_prof_principal) REFERENCES prof(id_prof)
        ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE etudiant (
    id_etudiant      INTEGER PRIMARY KEY AUTOINCREMENT,
    matricule        TEXT NOT NULL UNIQUE,
    nom              TEXT NOT NULL,
    prenom           TEXT NOT NULL,
    date_naissance   TEXT NOT NULL,
    sexe             TEXT NOT NULL CHECK (sexe IN ('M','F')),
    adresse          TEXT,
    email            TEXT UNIQUE,
    telephone        TEXT,
    date_inscription TEXT NOT NULL DEFAULT CURRENT_DATE
);

CREATE TABLE matiere (
    id_matiere     INTEGER PRIMARY KEY AUTOINCREMENT,
    code           TEXT NOT NULL UNIQUE,
    nom            TEXT NOT NULL,
    coefficient    REAL NOT NULL DEFAULT 1,
    volume_horaire INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE emploidutemps (
    id_emploi      INTEGER PRIMARY KEY AUTOINCREMENT,
    id_classe      INTEGER NOT NULL,
    id_matiere     INTEGER NOT NULL,
    id_prof        INTEGER NOT NULL,
    jour           TEXT NOT NULL
        CHECK (jour IN ('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi')),
    heure_debut    TEXT NOT NULL,                  -- format HH:MM
    heure_fin      TEXT NOT NULL,                  -- format HH:MM
    salle          TEXT,
    annee_scolaire TEXT NOT NULL,
    CHECK (heure_fin > heure_debut),
    UNIQUE (id_classe, jour, heure_debut, annee_scolaire),
    UNIQUE (id_prof, jour, heure_debut, annee_scolaire),
    FOREIGN KEY (id_classe)  REFERENCES classe(id_classe)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_prof)    REFERENCES prof(id_prof)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- ------------------------------------------------------------
-- Tables de liaison
-- ------------------------------------------------------------

CREATE TABLE etudiant_classe (
    id_etudiant      INTEGER NOT NULL,
    id_classe        INTEGER NOT NULL,
    date_inscription TEXT NOT NULL DEFAULT CURRENT_DATE,
    PRIMARY KEY (id_etudiant, id_classe),
    FOREIGN KEY (id_etudiant) REFERENCES etudiant(id_etudiant)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE prof_matiere (
    id_prof    INTEGER NOT NULL,
    id_matiere INTEGER NOT NULL,
    PRIMARY KEY (id_prof, id_matiere),
    FOREIGN KEY (id_prof) REFERENCES prof(id_prof)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE classe_matiere (
    id_classe      INTEGER NOT NULL,
    id_matiere     INTEGER NOT NULL,
    heures_semaine INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (id_classe, id_matiere),
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE note (
    id_note     INTEGER PRIMARY KEY AUTOINCREMENT,
    id_etudiant INTEGER NOT NULL,
    id_matiere  INTEGER NOT NULL,
    valeur      REAL NOT NULL CHECK (valeur BETWEEN 0 AND 20),
    type_eval   TEXT NOT NULL DEFAULT 'Devoir'
        CHECK (type_eval IN ('Devoir','Examen','Controle','Projet')),
    date_eval   TEXT NOT NULL,
    FOREIGN KEY (id_etudiant) REFERENCES etudiant(id_etudiant)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- ------------------------------------------------------------
-- Donnees d'exemple
-- ------------------------------------------------------------

INSERT INTO direction (nom, prenom, poste, email, telephone, date_embauche) VALUES
('Rakoto', 'Jean',  'Directeur',             'jean.rakoto@ecole.mg', '0340000001', '2015-09-01'),
('Rabe',   'Marie', 'Directrice des etudes', 'marie.rabe@ecole.mg',  '0340000002', '2018-09-01');

INSERT INTO prof (nom, prenom, email, telephone, specialite, date_embauche) VALUES
('Randria', 'Paul',  'paul.randria@ecole.mg', '0330000001', 'Mathematiques', '2016-09-01'),
('Rasoa',   'Hanta', 'hanta.rasoa@ecole.mg',  '0330000002', 'Francais',      '2017-09-01'),
('Andry',   'Tojo',  'tojo.andry@ecole.mg',   '0330000003', 'Informatique',  '2020-09-01');

INSERT INTO matiere (code, nom, coefficient, volume_horaire) VALUES
('MATH', 'Mathematiques', 4, 120),
('FRA',  'Francais',      3, 100),
('INFO', 'Informatique',  2,  80);

INSERT INTO classe (nom_classe, niveau, annee_scolaire, id_direction, id_prof_principal) VALUES
('2nde A', '2nde', '2026-2027', 2, 1),
('2nde B', '2nde', '2026-2027', 2, 2);

INSERT INTO etudiant (matricule, nom, prenom, date_naissance, sexe, adresse, email, telephone) VALUES
('E2026001', 'Rakotoarisoa', 'Aina',    '2010-03-12', 'F', 'Antananarivo', 'aina.r@mail.mg',    '0320000001'),
('E2026002', 'Razafy',       'Mamy',    '2010-07-25', 'M', 'Antananarivo', 'mamy.r@mail.mg',    '0320000002'),
('E2026003', 'Ravelo',       'Lalaina', '2009-11-02', 'F', 'Antsirabe',    'lalaina.r@mail.mg', '0320000003');

INSERT INTO etudiant_classe (id_etudiant, id_classe) VALUES (1, 1), (2, 1), (3, 2);

INSERT INTO prof_matiere (id_prof, id_matiere) VALUES (1, 1), (2, 2), (3, 3);

INSERT INTO classe_matiere (id_classe, id_matiere, heures_semaine) VALUES
(1, 1, 4), (1, 2, 3), (1, 3, 2),
(2, 1, 4), (2, 2, 3), (2, 3, 2);

INSERT INTO emploidutemps (id_classe, id_matiere, id_prof, jour, heure_debut, heure_fin, salle, annee_scolaire) VALUES
(1, 1, 1, 'Lundi', '08:00', '10:00', 'Salle 101', '2026-2027'),
(1, 2, 2, 'Lundi', '10:15', '12:15', 'Salle 101', '2026-2027'),
(2, 3, 3, 'Mardi', '08:00', '10:00', 'Labo info', '2026-2027');

INSERT INTO note (id_etudiant, id_matiere, valeur, type_eval, date_eval) VALUES
(1, 1, 15.5, 'Devoir', '2026-10-15'),
(2, 1, 12.0, 'Devoir', '2026-10-15'),
(3, 3, 17.0, 'Examen', '2026-11-20');