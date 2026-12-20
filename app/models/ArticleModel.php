<?php
declare(strict_types=1);

final class ArticleModel
{
    public function __construct(private PDO $db) {}

    public function all(string $search = '', string $status = 'all'): array
    {
        $sql = "SELECT a.*, f.name AS family_name, c.name AS category_name,
                       u.name AS unit_name, u.symbol AS unit_symbol
                FROM articles a
                INNER JOIN article_families f ON f.id = a.family_id
                LEFT JOIN article_categories c ON c.id = a.category_id AND c.family_id = a.family_id
                INNER JOIN article_units u ON u.id = a.unit_id
                WHERE (:search = '' OR a.reference LIKE :like_reference OR a.designation LIKE :like_designation)
                  AND (:status = 'all' OR a.is_active = :active_status)
                ORDER BY a.id DESC";
        $stmt = $this->db->prepare($sql);
        $like = '%' . $search . '%';
        $stmt->execute([
            'search' => $search,
            'like_reference' => $like,
            'like_designation' => $like,
            'status' => $status,
            'active_status' => $status === 'active' ? 1 : 0,
        ]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM articles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function families(bool $activeOnly = true): array
    {
        $sql = 'SELECT id, name, description, is_active FROM article_families';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        return $this->db->query($sql . ' ORDER BY name')->fetchAll();
    }

    public function categories(?int $familyId = null, bool $activeOnly = true): array
    {
        $where = [];
        $params = [];
        if ($familyId !== null) {
            $where[] = 'family_id = :family_id';
            $params['family_id'] = $familyId;
        }
        if ($activeOnly) $where[] = 'is_active = 1';
        $sql = 'SELECT id, family_id, name, description, is_active FROM article_categories';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql . ' ORDER BY name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function units(bool $activeOnly = true): array
    {
        $sql = 'SELECT id, code, name, symbol, is_active FROM article_units';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        return $this->db->query($sql . ' ORDER BY name')->fetchAll();
    }

    public function references(string $type): array
    {
        return match ($type) {
            'family' => $this->families(false),
            'category' => $this->categories(null, false),
            'unit' => $this->units(false),
            default => throw new InvalidArgumentException('Type de référentiel invalide.'),
        };
    }

    public function findReference(string $type, int $id): ?array
    {
        [$table] = $this->referenceConfig($type);
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveReference(string $type, array $data, ?int $id = null): void
    {
        [$table] = $this->referenceConfig($type);

        if ($type === 'family') {
            $name = trim((string) ($data['name'] ?? ''));
            $description = trim((string) ($data['description'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) {
                throw new InvalidArgumentException('Le nom de la famille est obligatoire (120 caractères maximum).');
            }
            $values = ['name' => $name, 'description' => $description !== '' ? $description : null];
            $sql = $id === null
                ? 'INSERT INTO article_families (name, description) VALUES (:name, :description)'
                : 'UPDATE article_families SET name = :name, description = :description WHERE id = :id';
        } elseif ($type === 'category') {
            $familyId = filter_var($data['family_id'] ?? null, FILTER_VALIDATE_INT);
            $name = trim((string) ($data['name'] ?? ''));
            if (!$familyId || $name === '' || mb_strlen($name) > 120) {
                throw new InvalidArgumentException('La famille et le nom de la catégorie sont obligatoires.');
            }
            $values = ['family_id' => $familyId, 'name' => $name];
            $sql = $id === null
                ? 'INSERT INTO article_categories (family_id, name) VALUES (:family_id, :name)'
                : 'UPDATE article_categories SET family_id = :family_id, name = :name WHERE id = :id';
        } else {
            $code = strtoupper(trim((string) ($data['code'] ?? '')));
            $name = trim((string) ($data['name'] ?? ''));
            $symbol = trim((string) ($data['symbol'] ?? ''));
            if ($code === '' || $name === '' || $symbol === '' || mb_strlen($code) > 20 || mb_strlen($name) > 80 || mb_strlen($symbol) > 20) {
                throw new InvalidArgumentException('Le code, le nom et le symbole de l’unité sont obligatoires.');
            }
            $values = ['code' => $code, 'name' => $name, 'symbol' => $symbol];
            $sql = $id === null
                ? 'INSERT INTO article_units (code, name, symbol) VALUES (:code, :name, :symbol)'
                : 'UPDATE article_units SET code = :code, name = :name, symbol = :symbol WHERE id = :id';
        }

        if ($id !== null) {
            $values['id'] = $id;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
    }

    public function toggleReference(string $type, int $id): void
    {
        [$table, $usageColumn] = $this->referenceConfig($type);
        $stmt = $this->db->prepare("SELECT is_active FROM {$table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $active = $stmt->fetchColumn();
        if ($active === false) {
            throw new RuntimeException('Référentiel introuvable.');
        }

        if ((int) $active === 1) {
            $usage = match ($type) {
                'family' => ['articles', 'family_id'],
                'category' => ['articles', 'category_id'],
                'unit' => ['articles', 'unit_id'],
            };
            $check = $this->db->prepare("SELECT COUNT(*) FROM {$usage[0]} WHERE {$usage[1]} = :id");
            $check->execute(['id' => $id]);
            if ((int) $check->fetchColumn() > 0) {
                throw new RuntimeException('Désactivation impossible : ce référentiel est déjà utilisé par un ou plusieurs articles.');
            }
        }

        $update = $this->db->prepare("UPDATE {$table} SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
        $update->execute(['id' => $id]);
    }

    private function referenceConfig(string $type): array
    {
        return match ($type) {
            'family' => ['article_families', 'family_id'],
            'category' => ['article_categories', 'category_id'],
            'unit' => ['article_units', 'unit_id'],
            default => throw new InvalidArgumentException('Type de référentiel invalide.'),
        };
    }

    public function toggle(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE articles SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
