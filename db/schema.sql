PRAGMA foreign_keys = ON;
CREATE TABLE phinxlog (
    version BIGINTEGER NOT NULL,
    migration_name VARCHAR(100) NULL,
    start_time TIMESTAMP_TEXT NULL,
    end_time TIMESTAMP_TEXT NULL,
    breakpoint BOOLEAN_INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (version)
);
CREATE TABLE personne (
    id_personne INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    nom TEXT,
    prenom TEXT,
    telephone TEXT,
    date_naissance TEXT,
    sexe TEXT CHECK (
        sexe IS NULL
        OR sexe IN ('M', 'F')
    ),
    adresse TEXT,
    matricule TEXT UNIQUE,
    poste TEXT,
    specialite TEXT,
    date_embauche TEXT,
    date_inscription TEXT,
    email_verified_at TEXT,
    pending_email TEXT COLLATE NOCASE,
    failed_login_attempts INTEGER NOT NULL DEFAULT 0,
    locked_until TEXT,
    session_version INTEGER NOT NULL DEFAULT 0,
    last_login_at TEXT,
    deleted_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_personne_email ON personne(email);
CREATE UNIQUE INDEX idx_personne_pending_email ON personne(pending_email) WHERE pending_email IS NOT NULL;
CREATE TABLE preference (
    id_preference INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL UNIQUE,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications_active INTEGER NOT NULL DEFAULT 1 CHECK (notifications_active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_preference_personne ON preference(id_personne);
CREATE TABLE notification (
    id_notification INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL,
    message TEXT NOT NULL,
    lien TEXT,
    lu INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_notification_personne_lu ON notification(id_personne, lu, created_at);
CREATE TRIGGER prevent_email_matching_pending_insert
BEFORE INSERT ON personne
WHEN EXISTS (
    SELECT 1 FROM personne p
    WHERE p.pending_email = NEW.email COLLATE NOCASE
)
BEGIN
    SELECT RAISE(ABORT, 'email_reserved_for_confirmation');
END;
CREATE TRIGGER prevent_email_matching_pending_update
BEFORE UPDATE OF email ON personne
WHEN EXISTS (
    SELECT 1 FROM personne p
    WHERE p.pending_email = NEW.email COLLATE NOCASE
      AND p.id_personne <> NEW.id_personne
)
BEGIN
    SELECT RAISE(ABORT, 'email_reserved_for_confirmation');
END;
CREATE TRIGGER validate_pending_email
BEFORE UPDATE OF pending_email ON personne
WHEN NEW.pending_email IS NOT NULL AND (
    NEW.pending_email = NEW.email COLLATE NOCASE
    OR EXISTS (
        SELECT 1 FROM personne p
        WHERE p.email = NEW.pending_email COLLATE NOCASE
          AND p.id_personne <> NEW.id_personne
    )
    OR EXISTS (
        SELECT 1 FROM personne p
        WHERE p.pending_email = NEW.pending_email COLLATE NOCASE
          AND p.id_personne <> NEW.id_personne
    )
)
BEGIN
    SELECT RAISE(ABORT, 'email_unavailable');
END;
CREATE TABLE role (
    id_role INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL COLLATE NOCASE UNIQUE,
    libelle TEXT NOT NULL
);
CREATE TABLE role_personne (
    id_personne INTEGER NOT NULL,
    id_role INTEGER NOT NULL,
    date_attribution TEXT NOT NULL DEFAULT CURRENT_DATE,
    PRIMARY KEY (id_personne, id_role),
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_role_personne_role ON role_personne(id_role);
CREATE TABLE matiere (
    id_matiere INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL,
    coefficient REAL NOT NULL DEFAULT 1,
    volume_horaire INTEGER NOT NULL DEFAULT 0,
    deleted_at TEXT
);
CREATE TABLE classe (
    id_classe INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_classe TEXT NOT NULL,
    niveau TEXT NOT NULL,
    annee_scolaire TEXT NOT NULL,
    id_direction INTEGER,
    id_prof_principal INTEGER,
    deleted_at TEXT,
    UNIQUE (nom_classe, annee_scolaire),
    FOREIGN KEY (id_direction) REFERENCES personne(id_personne) ON DELETE
    SET NULL ON UPDATE CASCADE,
        FOREIGN KEY (id_prof_principal) REFERENCES personne(id_personne) ON DELETE
    SET NULL ON UPDATE CASCADE
);
CREATE INDEX idx_classe_direction ON classe(id_direction);
CREATE INDEX idx_classe_prof_principal ON classe(id_prof_principal);
CREATE TABLE personne_classe (
    id_personne INTEGER NOT NULL,
    id_classe INTEGER NOT NULL,
    date_inscription TEXT NOT NULL DEFAULT CURRENT_DATE,
    PRIMARY KEY (id_personne, id_classe),
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_personne_classe_classe ON personne_classe(id_classe);
CREATE TABLE personne_matiere (
    id_personne INTEGER NOT NULL,
    id_matiere INTEGER NOT NULL,
    PRIMARY KEY (id_personne, id_matiere),
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_personne_matiere_matiere ON personne_matiere(id_matiere);
CREATE TABLE classe_matiere (
    id_classe INTEGER NOT NULL,
    id_matiere INTEGER NOT NULL,
    heures_semaine INTEGER NOT NULL DEFAULT 1,
    PRIMARY KEY (id_classe, id_matiere),
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_classe_matiere_matiere ON classe_matiere(id_matiere);
CREATE TABLE emploidutemps (
    id_emploi INTEGER PRIMARY KEY AUTOINCREMENT,
    id_classe INTEGER NOT NULL,
    id_matiere INTEGER NOT NULL,
    id_prof INTEGER NOT NULL,
    jour TEXT NOT NULL CHECK (
        jour IN (
            'Lundi',
            'Mardi',
            'Mercredi',
            'Jeudi',
            'Vendredi',
            'Samedi'
        )
    ),
    heure_debut TEXT NOT NULL,
    heure_fin TEXT NOT NULL,
    salle TEXT,
    annee_scolaire TEXT NOT NULL,
    deleted_at TEXT,
    CHECK (heure_fin > heure_debut),
    UNIQUE (id_classe, jour, heure_debut, annee_scolaire),
    UNIQUE (id_prof, jour, heure_debut, annee_scolaire),
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_prof) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_emploidutemps_prof ON emploidutemps(id_prof);
CREATE TABLE note (
    id_note INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL,
    id_matiere INTEGER NOT NULL,
    valeur REAL NOT NULL CHECK (
        valeur BETWEEN 0 AND 20
    ),
    type_eval TEXT NOT NULL DEFAULT 'Devoir' CHECK (
        type_eval IN ('Devoir', 'Examen', 'Controle', 'Projet')
    ),
    date_eval TEXT NOT NULL,
    deleted_at TEXT,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_note_personne ON note(id_personne);
CREATE INDEX idx_note_matiere ON note(id_matiere);
CREATE TABLE email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_email_verification_personne ON email_verification_tokens(id_personne);
CREATE INDEX idx_email_verification_expires ON email_verification_tokens(expires_at);
CREATE TABLE password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_password_reset_personne ON password_reset_tokens(id_personne);
CREATE INDEX idx_password_reset_expires ON password_reset_tokens(expires_at);
CREATE TABLE auth_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL CHECK (
        action IN (
            'login',
            'register',
            'password_reset',
            'email_verification_resend'
        )
    ),
    email TEXT NOT NULL COLLATE NOCASE,
    ip_address TEXT,
    user_agent TEXT,
    success INTEGER NOT NULL DEFAULT 0,
    attempted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_auth_attempts_email ON auth_attempts(action, email, attempted_at);
CREATE INDEX idx_auth_attempts_ip ON auth_attempts(action, ip_address, attempted_at);
CREATE TABLE revoked_tokens (
    jti TEXT PRIMARY KEY,
    id_personne INTEGER,
    expires_at TEXT NOT NULL,
    revoked_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE
    SET NULL ON UPDATE CASCADE
);
CREATE INDEX idx_revoked_tokens_expires ON revoked_tokens(expires_at);

CREATE TABLE categorie (
                id_categorie INTEGER PRIMARY KEY AUTOINCREMENT,
                nom          TEXT NOT NULL COLLATE NOCASE UNIQUE,
                description  TEXT,
                created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at   TEXT
            );
CREATE TABLE produit (
                id_produit        INTEGER PRIMARY KEY AUTOINCREMENT,
                id_categorie      INTEGER NOT NULL,
                titre             TEXT NOT NULL,
                auteur            TEXT NOT NULL,
                isbn              TEXT UNIQUE,
                editeur           TEXT,
                annee_publication INTEGER,
                description       TEXT,
                prix              REAL NOT NULL CHECK (prix >= 0),
                stock             INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
                created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at        TEXT,
                FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            );
CREATE INDEX idx_produit_categorie ON produit(id_categorie);
CREATE INDEX idx_produit_titre ON produit(titre);
CREATE INDEX idx_personne_deleted_at ON personne(deleted_at);
CREATE INDEX idx_classe_deleted_at ON classe(deleted_at);
CREATE INDEX idx_matiere_deleted_at ON matiere(deleted_at);
CREATE INDEX idx_note_deleted_at ON note(deleted_at);
CREATE INDEX idx_emploidutemps_deleted_at ON emploidutemps(deleted_at);
CREATE INDEX idx_categorie_deleted_at ON categorie(deleted_at);
CREATE INDEX idx_produit_deleted_at ON produit(deleted_at);
CREATE TABLE reservation (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'brouillon' CHECK (
        statut IN ('brouillon', 'confirmee', 'retiree', 'annulee')
    ),
    total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
    date_reservation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_limite_retrait TEXT NOT NULL,
    motif_annulation TEXT CHECK (motif_annulation IS NULL OR motif_annulation IN ('client', 'admin', 'expiration')),
    date_retrait TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
);
CREATE INDEX idx_reservation_personne ON reservation(id_personne);
CREATE INDEX idx_reservation_statut ON reservation(statut);
CREATE INDEX idx_reservation_date ON reservation(date_reservation);
CREATE TABLE historique_statut_commande (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL CHECK (
        nouveau_statut IN ('brouillon', 'confirmee', 'retiree', 'annulee')
    ),
    id_utilisateur INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES personne(id_personne)
        ON DELETE SET NULL ON UPDATE CASCADE
);
CREATE INDEX idx_historique_commande_date ON historique_statut_commande(id_reservation, date_changement);
CREATE INDEX idx_historique_utilisateur_date ON historique_statut_commande(id_utilisateur, date_changement);
CREATE TABLE reservation_ligne (
    id_reservation_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    UNIQUE (id_reservation, id_produit),
    FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE RESTRICT ON UPDATE CASCADE
);
CREATE INDEX idx_reservation_ligne_produit ON reservation_ligne(id_produit);
CREATE TRIGGER trg_reservation_ligne_after_insert
AFTER INSERT ON reservation_ligne
BEGIN
    UPDATE reservation
    SET total = COALESCE(
        (SELECT SUM(quantite * prix_unitaire)
         FROM reservation_ligne
         WHERE reservation_ligne.id_reservation = NEW.id_reservation),
        0
    ), updated_at = CURRENT_TIMESTAMP
    WHERE id_reservation = NEW.id_reservation;
END;
CREATE TRIGGER trg_reservation_ligne_after_update
AFTER UPDATE ON reservation_ligne
BEGIN
    UPDATE reservation
    SET total = COALESCE(
        (SELECT SUM(quantite * prix_unitaire)
         FROM reservation_ligne
         WHERE reservation_ligne.id_reservation = reservation.id_reservation),
        0
    ), updated_at = CURRENT_TIMESTAMP
    WHERE id_reservation IN (OLD.id_reservation, NEW.id_reservation);
END;
CREATE TRIGGER trg_reservation_ligne_after_delete
AFTER DELETE ON reservation_ligne
BEGIN
    UPDATE reservation
    SET total = COALESCE(
        (SELECT SUM(quantite * prix_unitaire)
         FROM reservation_ligne
         WHERE id_reservation = OLD.id_reservation),
        0
    ), updated_at = CURRENT_TIMESTAMP
    WHERE id_reservation = OLD.id_reservation;
END;
CREATE TABLE audit_log (
    id_audit_log INTEGER PRIMARY KEY AUTOINCREMENT,
    id_personne INTEGER,
    action TEXT NOT NULL,
    entity_type TEXT,
    entity_id TEXT,
    details TEXT,
    ip_address TEXT,
    user_agent TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE SET NULL ON UPDATE CASCADE
);
CREATE INDEX idx_audit_log_personne_created ON audit_log(id_personne, created_at);
CREATE INDEX idx_audit_log_entity ON audit_log(entity_type, entity_id, created_at);
CREATE INDEX idx_audit_log_action_created ON audit_log(action, created_at);
