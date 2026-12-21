-- ERP STOCK - Gestion des stocks
-- Migration additive : conserve les donnees existantes.

CREATE TABLE IF NOT EXISTS stock_numbering (
    id TINYINT UNSIGNED NOT NULL,
    prefix VARCHAR(10) NOT NULL DEFAULT 'MVT-',
    next_number BIGINT UNSIGNED NOT NULL DEFAULT 1,
    padding TINYINT UNSIGNED NOT NULL DEFAULT 6,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO stock_numbering (id, prefix, next_number, padding) VALUES (1, 'MVT-', 1, 6) ON DUPLICATE KEY UPDATE id = VALUES(id);

CREATE TABLE IF NOT EXISTS stock_balances (
    article_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    average_cost DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    stock_value DECIMAL(19,4) NOT NULL DEFAULT 0.0000,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (article_id),
    CONSTRAINT fk_stock_balances_article FOREIGN KEY (article_id) REFERENCES articles(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_stock_balances_quantity CHECK (quantity >= 0),
    CONSTRAINT chk_stock_balances_cost CHECK (average_cost >= 0),
    CONSTRAINT chk_stock_balances_value CHECK (stock_value >= 0)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(30) NOT NULL,
    movement_type ENUM('ENTRY','EXIT','ADJUSTMENT') NOT NULL,
    movement_reason VARCHAR(40) NOT NULL DEFAULT 'STANDARD',
    document_reference VARCHAR(100) DEFAULT NULL,
    note TEXT DEFAULT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_movements_reference (reference),
    KEY idx_stock_movements_type_date (movement_type, created_at),
    KEY idx_stock_movements_created_by (created_by),
    CONSTRAINT fk_stock_movements_user FOREIGN KEY (created_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movement_lines (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    movement_id BIGINT UNSIGNED NOT NULL,
    article_id BIGINT UNSIGNED NOT NULL,
    quantity_delta DECIMAL(15,3) NOT NULL,
    unit_cost DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
    line_value DECIMAL(19,4) NOT NULL DEFAULT 0.0000,
    balance_after DECIMAL(15,3) NOT NULL,
    average_cost_after DECIMAL(15,4) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_stock_lines_movement (movement_id),
    KEY idx_stock_lines_article_date (article_id, created_at),
    CONSTRAINT fk_stock_lines_movement FOREIGN KEY (movement_id) REFERENCES stock_movements(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_lines_article FOREIGN KEY (article_id) REFERENCES articles(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_stock_lines_quantity CHECK (quantity_delta <> 0),
    CONSTRAINT chk_stock_lines_cost CHECK (unit_cost >= 0)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (code, module, name, description) VALUES
('stock.view', 'stock', 'Consulter le stock', 'Consulter les quantites et alertes de stock'),
('stock.entry', 'stock', 'Enregistrer une entree', 'Enregistrer les entrees et le stock initial'),
('stock.exit', 'stock', 'Enregistrer une sortie', 'Enregistrer les sorties de stock'),
('stock.adjust', 'stock', 'Effectuer un ajustement', 'Corriger les quantites par inventaire ou ajustement'),
('stock.history', 'stock', 'Consulter l historique', 'Consulter les mouvements de stock')
ON DUPLICATE KEY UPDATE module = VALUES(module), name = VALUES(name), description = VALUES(description);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'ADMIN' AND p.code IN ('stock.view','stock.entry','stock.exit','stock.adjust','stock.history')
ON DUPLICATE KEY UPDATE assigned_at = assigned_at;
