<?php
declare(strict_types=1);
namespace app\Controllers\School;
use app\Models\School\ProduitModel; use app\Models\School\CategorieModel; use app\Services\Auth\AuthorizationService; use app\Utils\Csrf; use app\Utils\Flash; use PDOException;
final class ProduitController extends Controller {
 private function admin():?array{$u=$this->requireUser();if($u!==null&&!$this->authorization()->isAdmin($u)){$this->forbidden('Réservé aux administrateurs.');return null;}return$u;}
 public function index():void{if($this->admin()===null)return;$p=$this->paginate((new ProduitModel($this->app->db()))->all());$this->render('produits',['produits'=>$p['items'],'pagination'=>$p]);}
 public function create():void{$this->form();} public function edit(string $id):void{$p=(new ProduitModel($this->app->db()))->find((int)$id);if($p===null){$this->notFound('Livre inexistant.');return;}$this->form($p);}
 private function form(?array $p=null):void{if($this->admin()===null)return;$this->render('produit_form',['produit'=>$p??[],'edit'=>$p!==null,'categories'=>(new CategorieModel($this->app->db()))->all()]);}
 public function save(?int $id=null):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();$back=$id?'/livres/'.$id.'/modifier':'/livres/ajouter';if(!Csrf::validate($d['_csrf']??null)){Flash::set('error','Formulaire invalide.');$this->app->redirect($back);return;}try{(new ProduitModel($this->app->db()))->save($d,$id);Flash::set('success',$id?'Livre modifié.':'Livre ajouté.');}catch(PDOException $e){Flash::set('error','ISBN déjà utilisé ou données invalides.');}$this->app->redirect('/livres');}
 public function delete(string $id):void{if($this->admin()===null)return;$d=$this->app->request()->data->getData();if(Csrf::validate($d['_csrf']??null))Flash::set((new ProduitModel($this->app->db()))->delete((int)$id)?'success':'error','Livre supprimé.');$this->app->redirect('/livres');}
}
