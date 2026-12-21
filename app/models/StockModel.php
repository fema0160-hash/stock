<?php
declare(strict_types=1);

final class StockModel
{
    public function __construct(private PDO $db) {}

    public function overview(string $search = ""): array
    {
        $sql = "SELECT a.id,a.reference,a.designation,f.name AS family_name,u.name AS unit_name,u.symbol AS unit_symbol,COALESCE(b.quantity,0) AS quantity,a.minimum_stock,COALESCE(b.average_cost,0) AS average_cost,COALESCE(b.stock_value,0) AS stock_value FROM articles a INNER JOIN article_families f ON f.id=a.family_id INNER JOIN article_units u ON u.id=a.unit_id LEFT JOIN stock_balances b ON b.article_id=a.id WHERE a.is_active=1 AND (:q1 = :q0 OR a.reference LIKE :q2 OR a.designation LIKE :q3) ORDER BY a.designation";
        $stmt=$this->db->prepare($sql); $like="%".$search."%";
        $stmt->execute(["q0"=>"","q1"=>$search,"q2"=>$like,"q3"=>$like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activeArticles(): array
    {
        return $this->db->query("SELECT a.id,a.reference,a.designation,a.purchase_price,u.name AS unit_name,u.symbol AS unit_symbol FROM articles a INNER JOIN article_units u ON u.id=a.unit_id WHERE a.is_active=1 ORDER BY a.designation")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function movements(int $limit=100): array
    {
        $limit=max(1,min(500,$limit));
        $sql="SELECT m.id,m.reference,m.created_at,m.movement_type,m.movement_reason,m.document_reference,m.note,u.full_name,u.username,COUNT(l.id) AS line_count,COALESCE(SUM(l.line_value),0) AS total_value FROM stock_movements m LEFT JOIN users u ON u.id=m.created_by LEFT JOIN stock_movement_lines l ON l.movement_id=m.id GROUP BY m.id,m.reference,m.created_at,m.movement_type,m.movement_reason,m.document_reference,m.note,u.full_name,u.username ORDER BY m.created_at DESC,m.id DESC LIMIT ".$limit;
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function movementDetails(int $id): ?array
    {
        $stmt=$this->db->prepare("SELECT m.*,u.full_name,u.username FROM stock_movements m LEFT JOIN users u ON u.id=m.created_by WHERE m.id=?");
        $stmt->execute([$id]); $movement=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$movement) return null;
        $stmt=$this->db->prepare("SELECT l.*,a.reference,a.designation,un.symbol AS unit_symbol FROM stock_movement_lines l INNER JOIN articles a ON a.id=l.article_id INNER JOIN article_units un ON un.id=a.unit_id WHERE l.movement_id=? ORDER BY l.id");
        $stmt->execute([$id]); $movement["lines"]=$stmt->fetchAll(PDO::FETCH_ASSOC);
        return $movement;
    }

    public function indicators(): array
    {
        $sql="SELECT COUNT(*) AS article_count,SUM(CASE WHEN COALESCE(b.quantity,0)<=a.minimum_stock THEN 1 ELSE 0 END) AS alert_count,COALESCE(SUM(COALESCE(b.quantity,0)),0) AS total_quantity,COALESCE(SUM(COALESCE(b.stock_value,0)),0) AS total_value FROM articles a LEFT JOIN stock_balances b ON b.article_id=a.id WHERE a.is_active=1";
        $r=$this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
        return ["article_count"=>(int)$r["article_count"],"alert_count"=>(int)$r["alert_count"],"total_quantity"=>(float)$r["total_quantity"],"total_value"=>(float)$r["total_value"]];
    }
}
