<?php

namespace App\Accounts;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountInput
{
    public static function credentials(Request $request): array
    {
        Identity::normalize($request);

        return $request->validate([
            'email' => Identity::emailRules(), 'senha' => ['required', 'string', 'max:128'],
        ]);
    }

    public static function registration(Request $request): array
    {
        Identity::normalize($request);

        return $request->validate([
            'email' => Identity::emailRules(),
            'nome' => ['required', 'string', 'max:120'],
            'empresa_nome' => ['required', 'string', 'max:120'],
        ]);
    }

    public static function team(Request $request, bool $direct): array
    {
        Identity::normalize($request);

        return $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'email' => Identity::emailRules(),
            'perfil' => ['required', Rule::in(['profissional', 'recepcionista'])],
            'profissional_id' => ['nullable', 'integer', 'min:1', 'prohibited_unless:perfil,profissional'],
        ] + ($direct
            ? ['senha' => Identity::passwordRules()]
            : ['canal' => ['required', Rule::in(['email', 'whatsapp'])]]));
    }

    public static function confirmation(Request $request, bool $invite): array
    {
        Identity::normalize($request);

        return $request->validate(
            ['senha' => [...Identity::passwordRules(), 'confirmed']]
            + ($invite ? ['email' => Identity::emailRules()] : []),
        );
    }
}
