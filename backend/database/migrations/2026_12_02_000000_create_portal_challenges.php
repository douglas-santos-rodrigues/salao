<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('portal_desafios', function(Blueprint $t) {
   $t->bigIncrements('id'); $t->bigInteger('empresa_id'); $t->foreign('empresa_id')->references('id')->on('empresas');
   $t->string('telefone',16); $t->string('segredo_hash',64)->unique(); $t->string('codigo_hash');
   $t->smallInteger('tentativas')->default(0); $t->timestampTz('expira_em'); $t->timestampTz('consumido_em')->nullable();
   $t->index(['empresa_id','telefone']);
  });
 }
 public function down(): void { Schema::dropIfExists('portal_desafios'); }
};
