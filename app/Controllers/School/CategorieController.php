<?php
declare(strict_types=1);
namespace app\Controllers\School;
use app\Models\School\CategorieModel; use app\Services\Auth\AuthorizationService; use app\Utils\FormSubmission; use app\Utils\Flash; use PDOException;
final class CategorieController extends Controller {
 private function admin():?array{$u=$this->requireUser();if($u!==null&&!$this->authorization()->isAdmin($u)){$this->forbidden('Réservé aux administrateurs.');return null;}return$u;}
 public function index():void{if($this->admin()===null)return;$p=$this->paginate((new CategorieModel($this->app->db()))->all());$this->render('categories',['categories'=>$p['items'],'pagination'=>$p]);}
 public function form(?array $c=null,array $errors=[]):void{if($this->admin()===null)return;$this->render('categorie_form',['categorie'=>$c??[],'edit'=>$c!==null,'errors'=>$errors]);}
 public function create():void{$this->form();} public function edit(string $id):void{$c=(new CategorieModel($this->app->db()))->find((int)$id);if($c===null){$this->notFound('Catégorie inexistante.');return;}$this->form($c);}
 public function save(?int $id=null):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();$back=$id?'/categories/'.$id.'/modifier':'/categories/ajouter';if(!FormSubmission::validate($d)){Flash::set('error','Formulaire invalide.');$this->app->redirect($back);return;}$input=['nom'=>trim((string)($d['nom']??'')),'description'=>trim((string)($d['description']??''))];$errors=[];if($input['nom']==='')$errors['nom']='Le nom est obligatoire.';if($errors!==[]){$this->form($input+['id_categorie'=>$id??0],$errors);return;}try{(new CategorieModel($this->app->db()))->save($input,$id);Flash::set('success',$id?'Catégorie modifiée.':'Catégorie ajoutée.');$this->app->redirect('/categories');}catch(PDOException $e){$this->form($input+['id_categorie'=>$id??0],['nom'=>'Cette catégorie existe déjà.']);}}
 public function delete(string $id):void{
  $admin=$this->admin();if($admin===null)return;
  $d=$this->app->request()->data->getData();
  if(FormSubmission::validate($d)){
   try{
    $model=new CategorieModel($this->app->db());$categoryId=(int)$id;$category=$model->find($categoryId);$ok=$model->delete($categoryId);
    if($ok){$this->auditEvent($admin,'delete.logical','categorie',$categoryId,['deletion_type'=>'logique','nom'=>(string)($category['nom']??'')]);}
    Flash::set($ok?'success':'error',$ok?'Catégorie déplacée dans la corbeille.':'Catégorie inexistante.');
   }catch(PDOException $e){Flash::set('error','Impossible de déplacer cette catégorie dans la corbeille.');}
  }
  $this->app->redirect('/categories');
 }
}
