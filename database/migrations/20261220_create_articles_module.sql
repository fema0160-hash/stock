-- ERP STOCK
-- Migration : 20261220_create_articles_module.sql
-- Module : Articles, familles, catégories et unités
-- Base cible : stock_test
-- Migration additive : aucune table ni donnée existante n'est supprimée.

CREATE TABLE IF NOT EXISTS article_families (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_article_families_name (name),
    KEY idx_article_families_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS article_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    family_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_article_categories_family_name (family_id, name),
    UNIQUE KEY uq_article_categories_id_family (id, family_id),
    KEY idx_article_categories_active (is_active),
    CONSTRAINT fk_article_categories_family
        FOREIGN KEY (family_id) REFERENCES article_families (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS article_units (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(80) NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_article_units_code (code),
    UNIQUE KEY uq_article_units_name (name),
    KEY idx_article_units_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compteur réservé à la génération des références dans une transaction PHP.
-- Le verrouillage de cette ligne (SELECT ... FOR UPDATE) évitera les doublons
-- lorsque plusieurs utilisateurs créent un article simultanément.
CREATE TABLE IF NOT EXISTS article_numbering (
    id TINYINT UNSIGNED NOT NULL,
    prefix VARCHAR(10) NOT NULL DEFAULT 'ART',
    next_number BIGINT UNSIGNED NOT NULL DEFAULT 1,
    padding TINYINT UNSIGNED NOT NULL DEFAULT 6,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_article_numbering_singleton CHECK (id = 1),
    CONSTRAINT chk_article_numbering_padding CHECK (padding BETWEEN 1 AND 18)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO article_numbering (id, prefix, next_number, padding)
VALUES (1, 'ART', 1, 6)
ON DUPLICATE KEY UPDATE id = VALUES(id);

CREATE TABLE IF NOT EXISTS articles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(30) NOT NULL,
    designation VARCHAR(180) NOT NULL,
    description TEXT NULL,
    family_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    unit_id BIGINT UNSIGNED NOT NULL,
    purchase_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    sale_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    minimum_stock DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_articles_reference (reference),
    UNIQUE KEY uq_articles_id_family (id, family_id),
    KEY idx_articles_designation (designation),
    KEY idx_articles_family (family_id),
    KEY idx_articles_category (category_id),
    KEY idx_articles_unit (unit_id),
    KEY idx_articles_active (is_active),
    CONSTRAINT chk_articles_purchase_price CHECK (purchase_price >= 0),
    CONSTRAINT chk_articles_sale_price CHECK (sale_price >= 0),
    CONSTRAINT chk_articles_minimum_stock CHECK (minimum_stock >= 0),
    CONSTRAINT fk_articles_family
        FOREIGN KEY (family_id) REFERENCES article_families (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_articles_category_family
        FOREIGN KEY (category_id, family_id) REFERENCES article_categories (id, family_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_articles_unit
        FOREIGN KEY (unit_id) REFERENCES article_units (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Unités de départ courantes. INSERT IGNORE préserve les unités déjà présentes.
INSERT IGNORE INTO article_units (code, name, symbol) VALUES
    ('U', 'Unité', 'u'),
    ('KG', 'Kilogramme', 'kg'),
    ('G', 'Gramme', 'g'),
    ('L', 'Litre', 'L'),
    ('M', 'Mètre', 'm'),
    ('M2', 'Mètre carré', 'm²'),
    ('M3', 'Mètre cube', 'm³'),
    ('P', 'Pièce', 'pc'),
    ('LOT', 'Lot', 'lot'),
    ('BOITE', 'Boîte', 'bt'),
    ('CARTON', 'Carton', 'ctn');
