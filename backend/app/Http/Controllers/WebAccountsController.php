<?php

namespace App\Http\Controllers;

use App\Accounts\AccountInput;
use App\Accounts\Identity;
use App\Accounts\RegisterCompany;
use App\Accounts\Team;
use App\Agenda\ConsultaDiaria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WebAccountsController
{
    public function signIn(Request $request, Identity $identity): RedirectResponse
    {
        $user = $identity->authenticate(AccountInput::credentials($request));
        if (! $user) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('senha_fingerprint', hash('sha256', $user->getAuthPassword()));

        return redirect()->route($user->troca_senha_obrigatoria ? 'senha' : 'painel');
    }

    public function signOut(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function changePassword(Request $request, Identity $identity): RedirectResponse
    {
        $data = AccountInput::confirmation($request, invite: false);
        $identity->changeTemporaryPassword($request->user(), $data['senha']);

        return $this->signOut($request)->with('status', 'Senha alterada. Entre com a nova senha.');
    }

    public function register(Request $request, RegisterCompany $registration): RedirectResponse
    {
        $registration->start(AccountInput::registration($request));

        return back()->with('status', 'Enviamos a solicitação. Abra o link no seu e-mail para definir a senha e concluir o cadastro.');
    }

    public function confirmation(RegisterCompany $registration, string $token): View
    {
        $pending = $registration->pending($token);

        return view('aceite', [
            'title' => 'Confirmar cadastro', 'action' => 'cadastro', 'token' => $token, 'email' => $pending->email,
        ]);
    }

    public function confirm(Request $request, RegisterCompany $registration, string $token): RedirectResponse
    {
        $data = AccountInput::confirmation($request, invite: false);
        $registration->complete($token, $data['senha']);

        return redirect()->route('login')->with('status', 'Barbearia cadastrada. Entre no painel ou no app com seu e-mail e senha.');
    }

    public function invitation(Team $team, string $token): View
    {
        $team->activeInvite($token);

        return view('aceite', [
            'title' => 'Aceitar convite', 'action' => 'convite', 'token' => $token,
        ]);
    }

    public function accept(Request $request, Team $team, string $token): RedirectResponse
    {
        $team->accept($token, AccountInput::confirmation($request, invite: true));

        return redirect()->route('login')->with('status', 'Conta criada. Entre no painel ou no app com seu e-mail e senha.');
    }

    public function dashboard(Request $request, ConsultaDiaria $agenda): Response
    {
        $user = $request->user();
        $empresa = DB::table('empresas')->where('id', $user->empresa_id)->value('nome');

        try {
            $appointments = $agenda->executar($user, null, null);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 403) {
                throw $exception;
            }

            return response()->view('painel', ['empresa' => $empresa, 'agenda' => null], 403);
        }

        return response()->view('painel', ['empresa' => $empresa, 'agenda' => $appointments]);
    }

    public function team(Request $request, Team $team): View
    {
        return view('equipe', $team->list($request->user()));
    }

    public function create(Request $request, Team $team, Identity $identity): RedirectResponse
    {
        $identity->requireAdmin($request->user());
        $team->createAccount($request->user(), AccountInput::team($request, direct: true));

        return back()->with('status', 'Acesso criado. A pessoa deve trocar a senha temporária no primeiro acesso.');
    }

    public function invite(Request $request, Team $team, Identity $identity): RedirectResponse
    {
        $identity->requireAdmin($request->user());

        return $this->inviteFeedback($team->invite($request->user(), AccountInput::team($request, direct: false)));
    }

    public function resend(Request $request, Team $team, int $id): RedirectResponse
    {
        return $this->inviteFeedback($team->resend($request->user(), $id));
    }

    public function revoke(Request $request, Team $team, int $id): RedirectResponse
    {
        $team->revoke($request->user(), $id);

        return back()->with('status', 'Convite revogado.');
    }

    public function deletion(Request $request, Identity $identity): RedirectResponse
    {
        $user = $identity->authenticate(AccountInput::credentials($request));
        if (! $user) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        if ($user->troca_senha_obrigatoria) {
            throw ValidationException::withMessages(['senha' => 'Entre na sua conta e troque a senha temporária primeiro.']);
        }
        $identity->requestDeletion($user);

        return redirect()->route('exclusao')->with('status', 'Solicitação de exclusão registrada para sua conta individual.');
    }

    private function inviteFeedback(array $result): RedirectResponse
    {
        return back()->with('status', match ($result['envio'] ?? null) {
            'falhou' => 'Falha ao agendar o envio. Use Reenviar para tentar novamente.',
            'pendente' => 'Convite colocado na fila.',
            default => 'Novo link disponível para compartilhar.',
        })->with('link', $result['link']);
    }
}
