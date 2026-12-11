<?php
declare(strict_types=1);
namespace app\Models\School;
use PDO;
class ProduitModel {
 private PDO $db; public function __construct(?PDO $db=null){$this->db=$db??\Flight::db();}
 public function all():array{return$this->db->query('SELECT p.*,c.nom categorie_nom FROM produit p INNER JOIN categorie c ON c.id_categorie=p.id_categorie ORDER BY p.titre')->fetchAll(PDO::FETCH_ASSOC);}
 public function lowStock(int $threshold):array{$s=$this->db->prepare('SELECT id_produit,titre,auteur,stock FROM produit WHERE stock <= :threshold ORDER BY stock ASC,titre ASC');$s->execute([':threshold'=>$threshold]);return$s->fetchAll(PDO::FETCH_ASSOC);}
 public function find(int $id):?array{$s=$this->db->prepare('SELECT * FROM produit WHERE id_produit=:id');$s->execute([':id'=>$id]);$r=$s->fetch(PDO::FETCH_ASSOC);return$r===false?null:$r;}
 public function save(array $d,?int $id=null):int{$p=[':cat'=>(int)$d['id_categorie'],':titre'=>trim((string)$d['titre']),':auteur'=>trim((string)$d['auteur']),':isbn'=>trim((string)($d['isbn']??''))?:null,':editeur'=>trim((string)($d['editeur']??''))?:null,':annee'=>($d['annee_publication']??'')!==''?(int)$d['annee_publication']:null,':description'=>trim((string)($d['description']??''))?:null,':prix'=>(float)$d['prix'],':stock'=>(int)$d['stock']];if($id===null){$s=$this->db->prepare('INSERT INTO produit(id_categorie,titre,auteur,isbn,editeur,annee_publication,description,prix,stock) VALUES(:cat,:titre,:auteur,:isbn,:editeur,:annee,:description,:prix,:stock)');$s->execute($p);return(int)$this->db->lastInsertId();}$p[':id']=$id;$s=$this->db->prepare('UPDATE produit SET id_categorie=:cat,titre=:titre,auteur=:auteur,isbn=:isbn,editeur=:editeur,annee_publication=:annee,description=:description,prix=:prix,stock=:stock,updated_at=CURRENT_TIMESTAMP WHERE id_produit=:id');$s->execute($p);return$id;}
 public function delete(int $id):bool{$s=$this->db->prepare('DELETE FROM produit WHERE id_produit=:id');$s->execute([':id'=>$id]);return$s->rowCount()>0;}
}
