<?php
namespace App\Http\Controllers;
use App\Accounts\ProfessionalPhotos;
use App\Agenda\ConsultaDiaria;
use App\Reservas\Portal;
use Illuminate\Http\Request;
class ProfessionalPhotoController {
 public function agenda(Request $r,int $id,ConsultaDiaria $agenda,ProfessionalPhotos $photos){
  $agenda->executar($r->user(),null,$id);
  return $photos->response($r->user()->empresa_id,$id);
 }
 public function portal(string $slug,int $id,Portal $portal,ProfessionalPhotos $photos){
  $e=$portal->empresa($slug);$catalog=$portal->catalogo($e);
  abort_unless($catalog['profissionais']->contains('id',$id) && $catalog['servicos']->contains(fn($s)=>$s->profissionais->contains($id)),404);
  return $photos->response($e->id,$id);
 }
}
