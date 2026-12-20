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
        $active = $status === 'active' ? 1 : 0;
        $stmt->execute([
            'search' => $search,
            'like_reference' => $like,
            'like_designation' => $like,
            'status' => $status,
            'active_status' => $active,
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
        $sql = 'SELECT id, name FROM article_families';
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
        $sql = 'SELECT id, family_id, name FROM article_categories';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql . ' ORDER BY name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function units(bool $activeOnly = true): array
    {
        $sql = 'SELECT id, code, name, symbol FROM article_units';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        return $this->db->query($sql . ' ORDER BY name')->fetchAll();
    }

    public function createFamily(string $name, string $description): void
    {
        $stmt = $this->db->prepare('INSERT INTO article_families (name, description) VALUES (:name, :description)');
        $stmt->execute(['name' => $name, 'description' => $description !== '' ? $description : null]);
    }

    public function createCategory(int $familyId, string $name, string $description): void
    {
        $stmt = $this->db->prepare('INSERT INTO article_categories (family_id, name, description) VALUES (:family_id, :name, :description)');
        $stmt->execute(['family_id' => $familyId, 'name' => $name, 'description' => $description !== '' ? $description : null]);
    }

    public function createUnit(string $code, string $name, string $symbol): void
    {
        $stmt = $this->db->prepare('INSERT INTO article_units (code, name, symbol) VALUES (:code, :name, :symbol)');
        $stmt->execute(['code' => $code, 'name' => $name, 'symbol' => $symbol]);
    }

    public function toggle(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE articles SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
