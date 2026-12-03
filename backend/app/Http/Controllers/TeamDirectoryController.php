<?php
namespace App\Http\Controllers;
use App\Accounts\TeamDirectory;
use Illuminate\Http\Request;
class TeamDirectoryController {
 public function __construct(private TeamDirectory $directory){}
 private function api(Request $r):bool{return $r->is('api/*');}
 public function index(Request $r){$data=$this->directory->listing($r->user(),$this->directory->filters($r->query()));return $this->api($r)?response()->json($data)->header('Cache-Control','no-store'):view('equipe',$data);}
 public function form(Request $r,?int $id=null){
  $list=$this->directory->listing($r->user(),$this->directory->filters($r->query()));
  $conta=$id?$this->directory->find($r->user(),$id):null;
  return $this->api($r)?response()->json($conta)->header('Cache-Control','no-store'):view('equipe-formulario',$list+['conta'=>$conta]);
 }
 public function save(Request $r,?int $id=null){$this->directory->save($r,$id);return $this->api($r)?response()->noContent($id?204:201):redirect()->route('equipe',$this->directory->filters($r->query()))->with('status',$id?'Acesso atualizado.':'Acesso criado. A pessoa deve trocar a senha temporária no primeiro acesso.');}
 public function photo(Request $r,int $id){return $this->directory->photo($r->user(),$id);}
}
