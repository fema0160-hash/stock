<?php
declare(strict_types=1);

final class ArticleService
{
    public function __construct(private PDO $db) {}

    public function save(array $data, ?int $id = null): void
    {
        $designation = trim((string) ($data['designation'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $familyId = filter_var($data['family_id'] ?? null, FILTER_VALIDATE_INT);
        $categoryRaw = trim((string) ($data['category_id'] ?? ''));
        $categoryId = $categoryRaw === '' ? null : filter_var($categoryRaw, FILTER_VALIDATE_INT);
        $unitId = filter_var($data['unit_id'] ?? null, FILTER_VALIDATE_INT);
        $purchase = $this->decimal($data['purchase_price'] ?? '0', 'Prix d’achat');
        $sale = $this->decimal($data['sale_price'] ?? '0', 'Prix de vente');
        $minimum = $this->decimal($data['minimum_stock'] ?? '0', 'Stock minimum');

        if ($designation === '' || mb_strlen($designation) > 180) {
            throw new InvalidArgumentException('La désignation est obligatoire (180 caractères maximum).');
        }
        if (!$familyId || !$unitId || ($categoryRaw !== '' && !$categoryId)) {
            throw new InvalidArgumentException('Sélectionnez une famille et une unité valides. Vérifiez la catégorie.');
        }
        if ($purchase < 0 || $sale < 0 || $minimum < 0) {
            throw new InvalidArgumentException('Les prix et le stock minimum doivent être positifs ou nuls.');
        }
        if (strlen($description) > 20000) {
            throw new InvalidArgumentException('La description est trop longue.');
        }

        $check = $this->db->prepare('SELECT COUNT(*) FROM article_families WHERE id = :id AND is_active = 1');
        $check->execute(['id' => $familyId]);
        if ((int) $check->fetchColumn() !== 1) {
            throw new InvalidArgumentException('La famille sélectionnée est inactive ou inexistante.');
        }

        $check = $this->db->prepare('SELECT COUNT(*) FROM article_units WHERE id = :id AND is_active = 1');
        $check->execute(['id' => $unitId]);
        if ((int) $check->fetchColumn() !== 1) {
            throw new InvalidArgumentException('L’unité sélectionnée est inactive ou inexistante.');
        }

        if ($categoryId !== null) {
            $check = $this->db->prepare('SELECT COUNT(*) FROM article_categories WHERE id = :id AND family_id = :family_id AND is_active = 1');
            $check->execute(['id' => $categoryId, 'family_id' => $familyId]);
            if ((int) $check->fetchColumn() !== 1) {
                throw new InvalidArgumentException('La catégorie ne correspond pas à la famille sélectionnée.');
            }
        }

        $this->db->beginTransaction();
        try {
            if ($id === null) {
                $numbering = $this->db->query('SELECT prefix, next_number, padding FROM article_numbering WHERE id = 1 FOR UPDATE')->fetch();
                if (!$numbering) {
                    throw new RuntimeException('Le compteur des références articles est introuvable.');
                }
                $reference = $numbering['prefix'] . str_pad((string) $numbering['next_number'], (int) $numbering['padding'], '0', STR_PAD_LEFT);

                $stmt = $this->db->prepare(
                    'INSERT INTO articles (reference, designation, description, family_id, category_id, unit_id, purchase_price, sale_price, minimum_stock)
                     VALUES (:reference, :designation, :description, :family_id, :category_id, :unit_id, :purchase_price, :sale_price, :minimum_stock)'
                );
                $stmt->execute([
                    'reference' => $reference, 'designation' => $designation,
                    'description' => $description !== '' ? $description : null,
                    'family_id' => $familyId, 'category_id' => $categoryId, 'unit_id' => $unitId,
                    'purchase_price' => $purchase, 'sale_price' => $sale, 'minimum_stock' => $minimum,
                ]);
                $this->db->exec('UPDATE article_numbering SET next_number = next_number + 1 WHERE id = 1');
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE articles SET designation = :designation, description = :description,
                     family_id = :family_id, category_id = :category_id, unit_id = :unit_id,
                     purchase_price = :purchase_price, sale_price = :sale_price, minimum_stock = :minimum_stock
                     WHERE id = :id'
                );
                $stmt->execute([
                    'designation' => $designation, 'description' => $description !== '' ? $description : null,
                    'family_id' => $familyId, 'category_id' => $categoryId, 'unit_id' => $unitId,
                    'purchase_price' => $purchase, 'sale_price' => $sale, 'minimum_stock' => $minimum,
                    'id' => $id,
                ]);
                if ($stmt->rowCount() === 0 && !$this->exists($id)) {
                    throw new RuntimeException('Article introuvable.');
                }
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    private function decimal(mixed $value, string $label): float
    {
        $value = str_replace(',', '.', trim((string) $value));
        if ($value === '' || !is_numeric($value)) {
            throw new InvalidArgumentException($label . ' : valeur numérique invalide.');
        }
        return (float) $value;
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM articles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}
