<?php
declare(strict_types=1);
namespace app\Controllers\School;
use app\Models\School\CategorieModel; use app\Services\Auth\AuthorizationService; use app\Utils\Csrf; use app\Utils\Flash; use PDOException;
final class CategorieController extends Controller {
 private function admin():?array{$u=$this->requireUser();if($u!==null&&!$this->authorization()->isAdmin($u)){$this->forbidden('Réservé aux administrateurs.');return null;}return$u;}
 public function index():void{if($this->admin()===null)return;$p=$this->paginate((new CategorieModel($this->app->db()))->all());$this->render('categories',['categories'=>$p['items'],'pagination'=>$p]);}
 public function form(?array $c=null):void{if($this->admin()===null)return;$this->render('categorie_form',['categorie'=>$c??[],'edit'=>$c!==null]);}
 public function create():void{$this->form();} public function edit(string $id):void{$c=(new CategorieModel($this->app->db()))->find((int)$id);if($c===null){$this->notFound('Catégorie inexistante.');return;}$this->form($c);}
 public function save(?int $id=null):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();if(!Csrf::validate($d['_csrf']??null)){Flash::set('error','Formulaire invalide.');$this->app->redirect('/categories');return;}try{(new CategorieModel($this->app->db()))->save($d,$id);Flash::set('success',$id?'Catégorie modifiée.':'Catégorie ajoutée.');}catch(PDOException $e){Flash::set('error','Cette catégorie existe déjà.');}$this->app->redirect('/categories');}
 public function delete(string $id):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();if(Csrf::validate($d['_csrf']??null)){try{$ok=(new CategorieModel($this->app->db()))->delete((int)$id);Flash::set($ok?'success':'error',$ok?'Catégorie supprimée.':'Catégorie inexistante.');}catch(PDOException $e){Flash::set('error','Impossible : cette catégorie contient encore des livres.');}}$this->app->redirect('/categories');}
}
