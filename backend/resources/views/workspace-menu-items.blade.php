@php
    $iconByLabel = [
        'Agenda' => 'calendar', 'Novo agendamento' => 'calendar-plus', 'Recorrência' => 'repeat',
        'Feriados e ausências' => 'calendar-x', 'Clientes' => 'users',
        'Aniversariantes' => 'gift', 'Mensagens e WhatsApp' => 'message',
        'Equipe e acessos' => 'users', 'Profissionais e jornadas' => 'scissors',
        'Serviços e categorias' => 'clipboard', 'Produtos e estoque' => 'box',
        'Pacotes' => 'package', 'Fornecedores' => 'truck', 'Comandas e vendas' => 'receipt',
        'Despesas' => 'arrow-down', 'Relatórios' => 'chart', 'Comissões e vales' => 'coins',
        'Taxas de pagamento' => 'credit-card', 'Crédito e fiado' => 'wallet',
        'Link de agendamento e portal do cliente' => 'link', 'Permissões operacionais' => 'shield',
        'Preferências do estabelecimento' => 'settings', 'Planos e assinatura' => 'award',
        'Encerramento do estabelecimento' => 'building', 'Minha conta' => 'user',
        'Dados pessoais e alteração de senha' => 'id-card', 'Suporte, termos e privacidade' => 'help',
    ];
    $iconPaths = [
        'calendar' => 'M4 5h16v15H4zM8 3v4M16 3v4M4 9h16',
        'calendar-plus' => 'M4 5h16v15H4zM8 3v4M16 3v4M4 9h16M12 12v5M9.5 14.5h5',
        'repeat' => 'M17 2l4 4-4 4M3 11V9a3 3 0 013-3h15M7 22l-4-4 4-4m14-1v2a3 3 0 01-3 3H3',
        'calendar-x' => 'M4 5h16v15H4zM8 3v4M16 3v4M4 9h16M9 12l6 6m0-6l-6 6',
        'users' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-8a4 4 0 100-8 4 4 0 000 8zm13 8v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75',
        'gift' => 'M20 12v9H4v-9m-2-5h20v5H2zm10 0v14M12 7H7a2.5 2.5 0 110-5c3 0 5 5 5 5zm0 0h5a2.5 2.5 0 100-5c-3 0-5 5-5 5z',
        'message' => 'M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5z',
        'scissors' => 'M6 6a3 3 0 11-3-3 3 3 0 013 3zm0 12a3 3 0 11-3-3 3 3 0 013 3zm3-9l12 12m0-18L9 15m5-5l3-3',
        'clipboard' => 'M9 4h6l1 2h4v15H4V6h4zm0 0a3 3 0 016 0m-7 7h8m-8 4h8',
        'box' => 'M21 8l-9 5-9-5m9 5v9m8-14v11l-8 4-8-4V8l8-5 8 4z',
        'package' => 'M12 3l9 5-9 5-9-5 9-5zm-9 5v9l9 5 9-5V8m-18 0l9 5 9-5m-9 5v9',
        'truck' => 'M3 6h11v12H3zM14 10h4l3 3v5h-7zm-7 11a2 2 0 100-4 2 2 0 000 4zm11 0a2 2 0 100-4 2 2 0 000 4z',
        'receipt' => 'M5 3h14v18l-3-2-4 2-4-2-3 2V3zm4 5h6m-6 4h6',
        'arrow-down' => 'M12 3v12m-5-5l5 5 5-5M4 20h16',
        'chart' => 'M4 19V5m0 14h17M8 15v-4m5 4V7m5 8V3',
        'coins' => 'M12 8c4 0 7-1.3 7-3s-3-3-7-3-7 1.3-7 3 3 3 7 3zm-7-3v5c0 1.7 3 3 7 3 1 0 2-.1 3-.4M5 10v5c0 1.7 3 3 7 3m7-7c0 1.7-3 3-7 3s-7-1.3-7-3m14 0v5c0 1.7-3 3-7 3',
        'credit-card' => 'M3 5h18v14H3zM3 10h18m-14 5h4',
        'wallet' => 'M4 6h15a2 2 0 012 2v11H4a2 2 0 01-2-2V5a3 3 0 013-3h13v4m3 5h-5a2 2 0 000 4h5m-5-2h.01',
        'link' => 'M10 13a5 5 0 007.1 0l3-3A5 5 0 0013 2.9l-1.7 1.7m2.7 6.4a5 5 0 00-7.1 0l-3 3A5 5 0 0011 21.1l1.7-1.7',
        'shield' => 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zm-3-11l2 2 4-4',
        'settings' => 'M12 8a4 4 0 100 8 4 4 0 000-8zm0-6v3m0 14v3m10-10h-3M5 12H2m17.1-7.1L17 7m-10 10l-2.1 2.1M19.1 19.1L17 17M7 7L4.9 4.9',
        'award' => 'M8 21l4-2 4 2v-7a7 7 0 10-8 0v7zm4-17v5m-2.5-2.5h5',
        'building' => 'M3 21h18M5 21V5l7-3 7 3v16M9 9h1m4 0h1m-6 4h1m4 0h1m-5 8v-4h4v4',
        'user' => 'M20 21a8 8 0 00-16 0m8-10a4 4 0 100-8 4 4 0 000 8z',
        'id-card' => 'M3 5h18v14H3zM8 10a2 2 0 100-4 2 2 0 000 4zm-3 5a3 3 0 016 0m4-5h4m-4 4h4',
        'help' => 'M12 22a10 10 0 110-20 10 10 0 010 20zm-2.5-13a2.5 2.5 0 115 0c0 2-2.5 2-2.5 4m0 4h.01',
        'dots' => 'M5 12h.01M12 12h.01M19 12h.01',
    ];
@endphp
<nav aria-label="Menu do painel">
    @foreach($menu as $group => $items)
        <div class="workspace-menu-group">
            <p><span class="workspace-menu-group-label">{{ $group }}</span></p>
            <ul>
                @foreach($items as $label => $destination)
                    @php $icon = $iconPaths[$iconByLabel[$label] ?? 'dots']; @endphp
                    <li>
                        @if($destination)
                            @php
                                $current = request()->routeIs($destination)
                                    || ($destination !== 'painel' && request()->routeIs($destination.'.*'));
                            @endphp
                            <a href="{{ route($destination) }}" title="{{ $label }}" aria-label="{{ $label }}" @if($current) aria-current="page" @endif>
                                <svg class="workspace-menu-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}" /></svg>
                                <span class="workspace-menu-label">{{ $label }}</span>
                            </a>
                        @else
                            <div class="workspace-menu-planned" role="note" title="{{ $label }} — Planejado" aria-label="{{ $label }} — Planejado">
                                <svg class="workspace-menu-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}" /></svg>
                                <span class="workspace-menu-label">{{ $label }} <small>Planejado</small></span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
