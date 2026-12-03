<?php
namespace App\Http\Controllers;
use App\Reservas\Portal;
use Illuminate\Http\Request;
class PortalController {
    public function __construct(private Portal $portal) {}
    public function config(Request $r) { $dados=$this->portal->configuracao($r->user()); return $r->is('api/*') ? response()->json($dados)->header('Cache-Control','no-store') : view('link',compact('dados')); }
    public function salvar(Request $r) { $in=$r->all(); if($r->has('config_json')) $in=json_decode($r->input('config_json'),true,512,JSON_THROW_ON_ERROR); $dados=$this->portal->salvar($r->user(),$in); return $r->is('api/*') ? response()->json($dados) : redirect('/painel/link')->with('status','Link atualizado.'); }
    public function index(string $slug) {
        try { $e=$this->portal->empresa($slug); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            if ($error->getStatusCode() !== 404) throw $error;
            return response()->view('portal-indisponivel', [], 404)->header('Cache-Control','no-store');
        }
 $dados=$this->portal->catalogo($e); return response()->view('portal',compact('dados','slug'))->header('Cache-Control','no-store'); }
    public function horarios(Request $r,string $slug) { return response()->json($this->portal->horarios($this->portal->empresa($slug),$r->all()))->header('Cache-Control','no-store'); }
    public function reservar(Request $r,string $slug) { $this->portal->reservar($slug,$r->all()); return response()->json(['mensagem'=>'Agendamento concluído!']); }

    public function acessarPortal(Request $r,string $slug) { app(\App\Reservas\MeusAgendamentos::class)->acessar($r,$slug); return response()->json(['mensagem'=>'Celular informado.'])->header('Cache-Control','no-store'); }
    public function meus(Request $r,string $slug) { return response()->json(app(\App\Reservas\MeusAgendamentos::class)->listar($r,$slug))->header('Cache-Control','no-store'); }
    public function cancelar(Request $r,string $slug,int $id) { app(\App\Reservas\MeusAgendamentos::class)->cancelar($r,$slug,$id); return response()->noContent(); }
    public function sairPortal(Request $r) { $r->session()->forget(['portal_consulta','portal_verificado','portal_desafio']); return response()->noContent(); }
}
