<?php
namespace App\Accounts;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeamDirectory {
 public function __construct(private Identity $identity,private Team $team){}
 public function filters(array $input):array {
  return Validator::make($input,['busca'=>'nullable|string|max:255','status'=>'nullable|in:ativos,inativos,todos','perfil'=>'nullable|in:gestor,profissional,recepcionista'])->validate()+['busca'=>'','status'=>'ativos','perfil'=>''];
 }
 public function listing(User $u,array $filters):array {
  $this->identity->requireAdmin($u);
  $result=$this->team->list($u);
  $q=DB::table('usuarios as u')->join('perfis as p','p.id','=','u.perfil_id')->where('u.empresa_id',$u->empresa_id);
  if(($filters['status']??'ativos')!=='todos')$q->where('u.ativo',($filters['status']??'ativos')!=='inativos');
  if($filters['perfil']??'')$q->where('p.nome',$filters['perfil']);
  $search=trim($filters['busca']??'');
  if($search!==''){
   $escaped='%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$digits=preg_replace('/\D/','',$search);
   $q->where(function($q)use($escaped,$digits){$q->whereRaw("u.nome ILIKE ? ESCAPE '!'",[$escaped])->orWhereRaw("u.email ILIKE ? ESCAPE '!'",[$escaped]);if($digits!=='')$q->orWhere('u.telefone','like','%'.$digits.'%');});
  }
  $result['contas']=$q->orderByRaw('lower(u.nome)')->orderBy('u.id')->get(['u.id','u.nome','u.email','u.telefone','u.ativo','u.foto_url as foto_path','p.nome as perfil'])->map(function($row)use($u){$fallback=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('usuario_id',$row->id)->value('foto_url');$row->foto_url=$this->photoUrl($row->id,$row->foto_path??$fallback);unset($row->foto_path);return $row;});
  return $result+['filtros'=>$filters];
 }
 public function find(User $u,int $id):object {
  $this->identity->requireAdmin($u);
  $row=DB::table('usuarios as u')->join('perfis as p','p.id','=','u.perfil_id')->where('u.empresa_id',$u->empresa_id)->where('u.id',$id)
   ->first(['u.id','u.nome','u.email','u.telefone','u.ativo','u.foto_url as foto_path','p.nome as perfil'])??abort(404);
  $row->profissional_id=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('usuario_id',$id)->value('id');
  $fallback=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('usuario_id',$id)->value('foto_url');$row->foto_url=$this->photoUrl($id,$row->foto_path??$fallback);unset($row->foto_path);return $row;
 }
 public function save(Request $r,?int $id):void {
  $u=$r->user();$this->identity->requireAdmin($u);Identity::normalize($r);
  $existing=$id?$this->find($u,$id):null;
  $d=Validator::make($r->all(),[
   'nome'=>'required|string|max:120','email'=>Identity::emailRules(),'telefone'=>['nullable','string','max:40','regex:/^\+?[0-9().\s-]+$/D'],
   'perfil'=>['required',Rule::in($existing?->perfil==='gestor'?['gestor']:['profissional','recepcionista'])],
   'ativo'=>'sometimes|boolean','profissional_id'=>'nullable|integer|min:1','remover_foto'=>'sometimes|boolean',
   'foto'=>'nullable|file|image|mimes:jpg,jpeg,png,webp|max:5120',
  ])->validate();
  if($existing?->perfil==='gestor' && isset($d['ativo']) && !$d['ativo'])throw ValidationException::withMessages(['ativo'=>'O acesso Admin deve permanecer ativo.']);
  $d['ativo']=(bool)($d['ativo']??$existing?->ativo??true);
  $tel=trim($d['telefone']??'');
  if($tel!==''){
   $digits=preg_replace('/\D/','',$tel);if(!str_starts_with($tel,'+')&&in_array(strlen($digits),[10,11]))$digits='55'.$digits;
   $valid=str_starts_with($digits,'55')?preg_match('/^55[1-9][0-9]{9,10}$/D',$digits):str_starts_with($tel,'+')&&preg_match('/^[1-9][0-9]{7,14}$/D',$digits);
   if(!$valid)throw ValidationException::withMessages(['telefone'=>'Informe o celular com DDD ou código do país.']);
   $d['telefone']='+'.$digits;
  }else $d['telefone']=null;
  if(!$id){$creation=AccountInput::team($r,true);$d=array_merge($d,$creation);}
  if($r->hasFile('foto')){
   $image=@getimagesize($r->file('foto')->getRealPath());
   if(!$image || !in_array($image[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))throw ValidationException::withMessages(['foto'=>'Envie uma imagem JPG, PNG ou WebP válida.']);
  }
  $newPhoto=null;$oldPhoto=null;
  try{
   if($r->hasFile('foto')){$file=$r->file('foto');$newPhoto=$file->storeAs('team/'.$u->empresa_id,bin2hex(random_bytes(20)).'.'.$file->extension(),'local');if(!$newPhoto)throw new \RuntimeException('Não foi possível guardar a foto.');}
   DB::transaction(function()use($u,$id,$existing,$d,$newPhoto,&$oldPhoto){
    abort_unless(DB::table('empresas')->where('id',$u->empresa_id)->where('ativo',true)->lockForUpdate()->first(),403);
    $current=User::query()->where('empresa_id',$u->empresa_id)->where('ativo',true)->lockForUpdate()->find($u->id);abort_unless($current&&!$current->troca_senha_obrigatoria,403);$this->identity->requireAdmin($current);
    $targetId=$id;
    if(!$targetId){$this->team->createAccount($u,$d);$targetId=DB::table('usuarios')->where('email',$d['email'])->value('id');}
    $target=DB::table('usuarios')->where('empresa_id',$u->empresa_id)->where('id',$targetId)->lockForUpdate()->first()??abort(404);
    $profileName=DB::table('perfis')->where('empresa_id',$u->empresa_id)->where('id',$target->perfil_id)->value('nome');
    if($profileName==='gestor'&&($d['perfil']!=='gestor'||!$d['ativo']))abort(403);
    DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))',[$d['email']]);
    if(DB::table('usuarios')->where('email',$d['email'])->where('id','<>',$targetId)->exists())throw ValidationException::withMessages(['email'=>'Este e-mail já está associado a uma conta.']);
    if($d['telefone']&&DB::table('usuarios')->where('empresa_id',$u->empresa_id)->where('telefone',$d['telefone'])->where('id','<>',$targetId)->exists())throw ValidationException::withMessages(['telefone'=>'Este celular já está associado a outra conta.']);
    $professional=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('usuario_id',$targetId)->lockForUpdate()->first();
    if($d['perfil']==='profissional'&&!$professional){
     if(!empty($d['profissional_id'])){
      $professional=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('id',$d['profissional_id'])->whereNull('usuario_id')->where('ativo',true)->lockForUpdate()->first();
      if(!$professional)throw ValidationException::withMessages(['profissional_id'=>'Profissional indisponível.']);
      DB::table('profissionais')->where('id',$professional->id)->update(['usuario_id'=>$targetId]);
     }else{
      $pid=DB::table('profissionais')->insertGetId(['empresa_id'=>$u->empresa_id,'usuario_id'=>$targetId,'nome'=>$d['nome']]);
      $professional=DB::table('profissionais')->find($pid);
     }
    }elseif($professional&&!empty($d['profissional_id'])&&(int)$d['profissional_id']!==$professional->id)throw ValidationException::withMessages(['profissional_id'=>'O vínculo atual deve ser preservado.']);
    $photo=$target->foto_url??$professional?->foto_url;
    $oldPhoto=$photo;
    if($newPhoto)$photo=$newPhoto;elseif($d['remover_foto']??false)$photo=null;
    $profile=DB::table('perfis')->where('empresa_id',$u->empresa_id)->where('nome',$d['perfil'])->value('id')??abort(422);
    $changes=['nome'=>$d['nome'],'email'=>$d['email'],'telefone'=>$d['telefone'],'ativo'=>$d['ativo'],'perfil_id'=>$profile,'foto_url'=>$photo];
    if($target->email!==$d['email'])$changes['email_verificado_em']=null;
    DB::table('usuarios')->where('id',$targetId)->update($changes);
    if($professional)DB::table('profissionais')->where('id',$professional->id)->update(['nome'=>$d['nome'],'telefone'=>$d['telefone'],'foto_url'=>$photo]);
    if(!$d['ativo']||$target->perfil_id!==$profile)DB::table('api_tokens')->where('empresa_id',$u->empresa_id)->where('usuario_id',$targetId)->delete();
    if($photo===$oldPhoto)$oldPhoto=null;
   });
  }catch(\Throwable $e){if($newPhoto)Storage::disk('local')->delete($newPhoto);throw $e;}
  if($oldPhoto&&str_starts_with($oldPhoto,'team/'.$u->empresa_id.'/'))Storage::disk('local')->delete($oldPhoto);
 }
 private function photoUrl(int $id,?string $path):?string {
  return $path && str_starts_with($path,'team/') && !str_contains($path,'..') && Storage::disk('local')->exists($path) ? url('/api/v1/equipe/contas/'.$id.'/foto').'?v='.substr(hash('sha256',$path),0,16) : null;
 }
 public function photo(User $u,int $id){
  $this->find($u,$id);$path=DB::table('usuarios')->where('empresa_id',$u->empresa_id)->where('id',$id)->value('foto_url');
  if(!$path)$path=DB::table('profissionais')->where('empresa_id',$u->empresa_id)->where('usuario_id',$id)->value('foto_url');
  abort_unless($path&&str_starts_with($path,'team/'.$u->empresa_id.'/')&&!str_contains($path,'..')&&Storage::disk('local')->exists($path),404);
  return response()->file(Storage::disk('local')->path($path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
