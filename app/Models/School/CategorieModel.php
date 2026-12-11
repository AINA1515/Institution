<?php
declare(strict_types=1);
namespace app\Models\School;
use PDO;
class CategorieModel {
 private PDO $db; public function __construct(?PDO $db=null){$this->db=$db??\Flight::db();}
 public function all():array{return $this->db->query('SELECT c.*, (SELECT COUNT(*) FROM produit p WHERE p.id_categorie=c.id_categorie AND p.deleted_at IS NULL) nb_produits FROM categorie c WHERE c.deleted_at IS NULL ORDER BY c.nom')->fetchAll(PDO::FETCH_ASSOC);}
 public function find(int $id):?array{$s=$this->db->prepare('SELECT * FROM categorie WHERE id_categorie=:id');$s->execute([':id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;}
 public function save(array $d,?int $id=null):int{$p=[':nom'=>trim((string)$d['nom']),':description'=>trim((string)($d['description']??''))?:null];if($id===null){$s=$this->db->prepare('INSERT INTO categorie(nom,description) VALUES(:nom,:description)');$s->execute($p);return(int)$this->db->lastInsertId();}$p[':id']=$id;$s=$this->db->prepare('UPDATE categorie SET nom=:nom,description=:description,updated_at=CURRENT_TIMESTAMP WHERE id_categorie=:id');$s->execute($p);return$id;}
 public function delete(int $id):bool{$s=$this->db->prepare('DELETE FROM categorie WHERE id_categorie=:id');$s->execute([':id'=>$id]);return$s->rowCount()>0;}
}
