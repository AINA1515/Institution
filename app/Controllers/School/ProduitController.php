<?php
declare(strict_types=1);
namespace app\Controllers\School;
use app\Models\School\ProduitModel; use app\Models\School\CategorieModel; use app\Services\Auth\AuthorizationService; use app\Utils\FormSubmission; use app\Utils\Flash; use PDOException;
final class ProduitController extends Controller {
 private function admin():?array{$u=$this->requireUser();if($u!==null&&!$this->authorization()->isAdmin($u)){$this->forbidden('Réservé aux administrateurs.');return null;}return$u;}
 public function index():void{if($this->admin()===null)return;$p=$this->paginate((new ProduitModel($this->app->db()))->all());$this->render('produits',['produits'=>$p['items'],'pagination'=>$p]);}
 public function create():void{$this->form();} public function edit(string $id):void{$p=(new ProduitModel($this->app->db()))->find((int)$id);if($p===null){$this->notFound('Livre inexistant.');return;}$this->form($p);}
 private function form(?array $p=null,array $errors=[]):void{if($this->admin()===null)return;$this->render('produit_form',['produit'=>$p??[],'edit'=>$p!==null,'categories'=>(new CategorieModel($this->app->db()))->all(),'errors'=>$errors]);}
 public function save(?int $id=null):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();$back=$id?'/livres/'.$id.'/modifier':'/livres/ajouter';if(!FormSubmission::validate($d)){Flash::set('error','Formulaire invalide.');$this->app->redirect($back);return;}$input=$d;$errors=[];foreach(['titre'=>'Le titre est obligatoire.','auteur'=>'L’auteur est obligatoire.'] as $f=>$m)if(trim((string)($d[$f]??''))==='')$errors[$f]=$m;if(!isset($d['id_categorie'])||(int)$d['id_categorie']<=0)$errors['id_categorie']='Choisissez une catégorie.';if(isset($d['prix'])&&(!is_numeric($d['prix'])||(float)$d['prix']<0))$errors['prix']='Saisissez un prix positif ou nul.';if(isset($d['stock'])&&filter_var($d['stock'],FILTER_VALIDATE_INT)===false)$errors['stock']='Saisissez un nombre entier positif ou nul.';if($errors!==[]){$input['id_produit']=$id??0;$this->form($input,$errors);return;}try{(new ProduitModel($this->app->db()))->save($input,$id);Flash::set('success',$id?'Livre modifié.':'Livre ajouté.');$this->app->redirect('/livres');}catch(PDOException $e){$input['id_produit']=$id??0;$this->form($input,['isbn'=>'ISBN déjà utilisé ou données invalides.']);}}
 public function delete(string $id):void{
  $admin=$this->admin();if($admin===null)return;
  $d=$this->app->request()->data->getData();
  if(FormSubmission::validate($d)){
   $model=new ProduitModel($this->app->db());$productId=(int)$id;$product=$model->find($productId);$deleted=$model->delete($productId);
   if($deleted){$this->auditEvent($admin,'delete.logical','produit',$productId,['deletion_type'=>'logique','titre'=>(string)($product['titre']??''),'auteur'=>(string)($product['auteur']??'')]);}
   Flash::set($deleted?'success':'error',$deleted?'Livre déplacé dans la corbeille.':'Ce livre n’existe pas.');
  }
  $this->app->redirect('/livres');
 }
}
