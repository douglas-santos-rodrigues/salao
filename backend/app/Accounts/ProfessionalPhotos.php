<?php
namespace App\Accounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class ProfessionalPhotos {
 public function path(int $empresa,int $professional):?string {
  $p=DB::table('profissionais')->where('empresa_id',$empresa)->where('id',$professional)->first(['foto_url','usuario_id']);
  if(!$p)return null;
  $path=$p->foto_url;
  if(!$path&&$p->usuario_id)$path=DB::table('usuarios')->where('empresa_id',$empresa)->where('id',$p->usuario_id)->value('foto_url');
  return $this->exists($empresa,$path)?$path:null;
 }
 public function exists(int $empresa,?string $path):bool {
  return $path&&str_starts_with($path,'team/'.$empresa.'/')&&!str_contains($path,'..')&&Storage::disk('local')->exists($path);
 }
 public function version(string $path):string{return substr(hash('sha256',$path),0,16);}
 public function url(int $empresa,int $professional,?string $slug=null):?string {
  $path=$this->path($empresa,$professional);
  return $path?url($slug===null?'/api/v1/agenda/profissionais/'.$professional.'/foto':'/agendar/'.rawurlencode($slug).'/profissionais/'.$professional.'/foto').'?v='.$this->version($path):null;
 }
 public function response(int $empresa,int $professional){
  $path=$this->path($empresa,$professional)??abort(404);
  return response()->file(Storage::disk('local')->path($path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
