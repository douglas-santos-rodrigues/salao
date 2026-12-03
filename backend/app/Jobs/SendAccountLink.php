<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendAccountLink implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(private string $kind, private string $email, private string $token) {}

    public function handle(): void
    {
        $invitation = $this->kind === 'convite';
        $query = DB::table($invitation ? 'convites_equipe' : 'cadastros_empresa')
            ->where('token_hash', hash('sha256', $this->token))->where('expira_em', '>', now());
        if ($invitation) {
            $query->whereNull('revogado_em')->whereNull('usado_em')->where('envio', 'pendente');
        }
        if (! $query->exists()) {
            return;
        }

        $subject = $invitation ? 'Convite para a equipe da barbearia' : 'Confirme o cadastro da sua barbearia';
        $link = rtrim(config('app.url'), '/').route($this->kind, $this->token, false);
        $sent = Mail::raw("$subject\n\nAbra o link para continuar em até 48 horas.\n$link", function ($message) use ($subject): void {
            $message->to($this->email)->subject($subject);
        });
        if ($sent === null) {
            throw new RuntimeException('O envio do link de acesso foi cancelado.');
        }
        if ($invitation) {
            $query->update(['envio' => 'enviado']);
        }
    }

    public function failed(): void
    {
        if ($this->kind === 'convite') {
            DB::table('convites_equipe')->where('token_hash', hash('sha256', $this->token))
                ->where('envio', 'pendente')->update(['envio' => 'falhou']);
        }
    }
}
