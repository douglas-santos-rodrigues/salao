<?php
require __DIR__.'/../backend/vendor/autoload.php';
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c=Illuminate\Support\Facades\DB::connection()->getConfig();
if(($c['driver']??'')!=='pgsql') throw new RuntimeException('O backup exige PostgreSQL.');
$env=getenv();
$env['PGPASSWORD']=$c['password']??'';
$cmd=[$argv[1], '--host='.$c['host'],'--port='.($c['port']??5432),'--username='.$c['username'],'--dbname='.$c['database'],'--format=custom','--file='.$argv[2]];
$p=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env,['bypass_shell'=>true]);
if(!is_resource($p)) throw new RuntimeException('Não foi possível iniciar pg_dump.');
fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
if(proc_close($p)!==0){fwrite(STDERR,$err);exit(1);}
echo "Banco exportado.\n";
