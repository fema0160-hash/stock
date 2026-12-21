<?php
declare(strict_types=1);
final class StockService {
    public function __construct(private PDO $db) {}
    private function num(mixed $v): float {
        $v = str_replace(',', '.', trim((string)$v));
        if ($v === '' || !is_numeric($v)) throw new InvalidArgumentException('Valeur numérique invalide.');
        return (float)$v;
    }
    public function createMovement(string $type, string $reason, ?string $documentReference, ?string $note, array $lines, int $userId): string {
        $type = strtoupper(trim($type)); $reason = strtoupper(trim($reason));
        if (!in_array($type, ['ENTRY','EXIT','ADJUSTMENT'], true)) throw new InvalidArgumentException('Type de mouvement invalide.');
        if ($userId <= 0) throw new RuntimeException('Utilisateur non identifié.');
        if (!$lines) throw new InvalidArgumentException('Ajoutez au moins un article.');
        if ($type === 'ENTRY' && !in_array($reason, ['INITIAL','STANDARD'], true)) $reason = 'STANDARD';
        if ($type === 'ENTRY' && $reason === 'INITIAL') {} elseif ($type === 'ENTRY') $reason = 'STANDARD';
        if ($type === 'EXIT') $reason = 'STANDARD';
        if ($type === 'ADJUSTMENT' && !in_array($reason, ['CORRECTION','INVENTORY'], true)) $reason = 'CORRECTION';
        $items = [];
        foreach ($lines as $l) {
            $id=(int)($l['article_id']??0); $q=$this->num($l['quantity']??''); $c=$this->num($l['unit_cost']??'0');
            if ($id<1 || $q==0 || isset($items[$id]) || $c<0) throw new InvalidArgumentException('Ligne de mouvement invalide ou article répété.');
            if (($type==='ENTRY' && $q<0) || ($type==='EXIT' && ($q<0 || $c!=0)) || ($type==='ADJUSTMENT' && $c!=0)) throw new InvalidArgumentException('Quantité ou coût invalide pour ce mouvement.');
            $items[$id]=[$q,$c];
        }
        ksort($items); $this->db->beginTransaction();
        try {
            $n=$this->db->query('SELECT prefix,next_number,padding FROM stock_numbering WHERE id=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
            if (!$n) throw new RuntimeException('Numérotation des mouvements introuvable.');
            $ref=$n['prefix'].str_pad((string)$n['next_number'],(int)$n['padding'],'0',STR_PAD_LEFT);
            $this->db->exec('UPDATE stock_numbering SET next_number=next_number+1 WHERE id=1');
            $h=$this->db->prepare('INSERT INTO stock_movements (reference,movement_type,movement_reason,document_reference,note,created_by) VALUES (?,?,?,?,?,?)');
            $h->execute([$ref,$type,$reason,trim((string)$documentReference)?:null,trim((string)$note)?:null,$userId]); $mid=(int)$this->db->lastInsertId();
            $a=$this->db->prepare('SELECT id,purchase_price,is_active FROM articles WHERE id=? FOR UPDATE');
            $mk=$this->db->prepare('INSERT IGNORE INTO stock_balances (article_id,quantity,average_cost,stock_value) VALUES (?,0,0,0)');
            $b=$this->db->prepare('SELECT quantity,average_cost,stock_value FROM stock_balances WHERE article_id=? FOR UPDATE');
            $u=$this->db->prepare('UPDATE stock_balances SET quantity=?,average_cost=?,stock_value=? WHERE article_id=?');
            $d=$this->db->prepare('INSERT INTO stock_movement_lines (movement_id,article_id,quantity_delta,unit_cost,line_value,balance_after,average_cost_after) VALUES (?,?,?,?,?,?,?)');
            foreach ($items as $id=>[$q,$inputCost]) {
                $a->execute([$id]); $article=$a->fetch(PDO::FETCH_ASSOC);
                if (!$article || (int)$article['is_active']!==1) throw new RuntimeException("Article inexistant ou inactif : $id");
                $mk->execute([$id]); $b->execute([$id]); $old=$b->fetch(PDO::FETCH_ASSOC);
                $oq=(float)$old['quantity']; $oc=(float)$old['average_cost']; $ov=(float)$old['stock_value'];
                if ($type==='ENTRY') { $delta=$q; $cost=$inputCost; $nq=$oq+$q; $nv=$ov+$q*$cost; }
                elseif ($type==='EXIT') { if ($q>$oq) throw new RuntimeException("Stock insuffisant pour l'article $id. Disponible : $oq"); $delta=-$q; $cost=$oc; $nq=$oq-$q; $nv=$ov-$q*$cost; }
                else { if ($q<0 && abs($q)>$oq) throw new RuntimeException("Stock insuffisant pour l'ajustement de l'article $id."); $delta=$q; $cost=$oq>0?$oc:(float)$article['purchase_price']; $nq=$oq+$q; $nv=$q>=0?$ov+$q*$cost:$ov-abs($q)*$cost; }
                if ($nq< -0.000001 || $nv< -0.01) throw new RuntimeException('Opération refusée : stock ou valeur négative.');
                if (abs($nq)<0.000001) {$nq=0; $nv=0;}
                $nc=$nq>0?$nv/$nq:0; $lv=abs($q)*$cost;
                $fmt=fn($v,$p)=>number_format($v,$p,'.','');
                $u->execute([$fmt($nq,3),$fmt($nc,4),$fmt($nv,4),$id]);
                $d->execute([$mid,$id,$fmt($delta,3),$fmt($cost,4),$fmt($lv,4),$fmt($nq,3),$fmt($nc,4)]);
            }
            $this->db->commit(); return $ref;
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
