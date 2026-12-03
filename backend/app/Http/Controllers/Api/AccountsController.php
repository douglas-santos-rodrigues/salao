<?php

namespace App\Http\Controllers\Api;

use App\Accounts\AccountInput;
use App\Accounts\Identity;
use App\Accounts\RegisterCompany;
use App\Accounts\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountsController
{
    public function register(Request $request, RegisterCompany $registration): Response
    {
        $registration->start(AccountInput::registration($request));

        return response()->noContent(202);
    }

    public function team(Request $request, Team $team): JsonResponse
    {
        return response()->json($team->list($request->user()));
    }

    public function create(Request $request, Team $team, Identity $identity): Response
    {
        $identity->requireAdmin($request->user());
        $team->createAccount($request->user(), AccountInput::team($request, direct: true));

        return response()->noContent(201);
    }

    public function invite(Request $request, Team $team, Identity $identity): JsonResponse
    {
        $identity->requireAdmin($request->user());

        return response()->json($team->invite($request->user(), AccountInput::team($request, direct: false)), 201)
            ->header('Cache-Control', 'no-store');
    }

    public function resend(Request $request, Team $team, int $id): JsonResponse
    {
        return response()->json($team->resend($request->user(), $id))->header('Cache-Control', 'no-store');
    }

    public function revoke(Request $request, Team $team, int $id): Response
    {
        $team->revoke($request->user(), $id);

        return response()->noContent();
    }

    public function deletion(Request $request, Identity $identity): Response
    {
        $data = AccountInput::credentials($request);
        $verified = $identity->authenticate($data);
        abort_unless($verified && $verified->is($request->user()), 403, 'Confira o e-mail e a senha da conta.');
        $identity->requestDeletion($verified);

        return response()->noContent(202);
    }
}
