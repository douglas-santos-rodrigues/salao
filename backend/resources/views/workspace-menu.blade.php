@php
    $menu = config('workspace-menu');
    $podeConsultarClientes = app(\App\Clientes\PermissoesClientes::class)->permite(request()->user(), 'consultar');
    if (!$podeConsultarClientes) {
        unset($menu['Atendimento']['Clientes']);
    }
    $permissoesCatalogo = app(\App\Catalogo\PermissoesCatalogo::class);
    if (!$permissoesCatalogo->acoes(request()->user(), 'servicos')['consultar']) {
        $menu['Cadastros']['Serviços e categorias'] = $permissoesCatalogo->acoes(request()->user(), 'categorias-servicos')['consultar']
            ? 'painel.servicos.categorias' : null;
        if (!$menu['Cadastros']['Serviços e categorias']) {
            unset($menu['Cadastros']['Serviços e categorias']);
        }
    }
    if (app(\App\Accounts\Identity::class)->profile(request()->user()) !== 'gestor') {
        $destinations = ['painel', 'painel.conta', 'painel.clientes', 'painel.servicos', 'painel.servicos.categorias'];
        $menu = array_filter(array_map(
            fn (array $items) => array_filter($items, fn (?string $destination) => in_array($destination, $destinations, true)),
            $menu,
        ));
    }
@endphp
<aside class="workspace-sidebar" id="workspace-sidebar" aria-label="Menu principal">
    <div class="workspace-menu-header">
        <div class="workspace-brand"><span class="workspace-logo-mark" aria-hidden="true">F</span><strong>fio</strong></div>
        <button type="button" class="workspace-sidebar-toggle" id="workspace-sidebar-toggle" aria-controls="workspace-sidebar" aria-expanded="true" aria-label="Recolher menu" title="Recolher menu">
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6" /></svg>
        </button>
    </div>
    @include('workspace-menu-items', ['menu' => $menu])
</aside>
<div class="workspace-mobile-bar">
    <button type="button" id="workspace-menu-open" aria-haspopup="dialog" aria-controls="workspace-menu-dialog" aria-expanded="false">☰ Abrir menu</button>
    <strong>fio</strong>
</div>
<dialog class="workspace-dialog" id="workspace-menu-dialog" aria-labelledby="workspace-dialog-title">
    <div class="workspace-menu-header">
        <strong id="workspace-dialog-title">Menu do Fio</strong>
        <form method="dialog"><button type="submit" autofocus>Fechar menu</button></form>
    </div>
    @include('workspace-menu-items', ['menu' => $menu])
</dialog>
<script>
(() => {
    const page = document.body;
    const sidebarToggle = document.getElementById('workspace-sidebar-toggle');
    const sidebarStateKey = 'fio-workspace-sidebar';
    const setSidebarCollapsed = collapsed => {
        page.classList.toggle('workspace-sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Expandir menu' : 'Recolher menu');
        sidebarToggle.setAttribute('title', collapsed ? 'Expandir menu' : 'Recolher menu');
    };
    try {
        setSidebarCollapsed(localStorage.getItem(sidebarStateKey) === 'collapsed');
    } catch (_) {
        setSidebarCollapsed(false);
    }
    sidebarToggle.addEventListener('click', () => {
        const collapsed = !page.classList.contains('workspace-sidebar-collapsed');
        setSidebarCollapsed(collapsed);
        try { localStorage.setItem(sidebarStateKey, collapsed ? 'collapsed' : 'expanded'); } catch (_) { /* A opção continua funcionando nesta tela. */ }
    });

    const trigger = document.getElementById('workspace-menu-open');
    const dialog = document.getElementById('workspace-menu-dialog');
    const desktop = window.matchMedia('(min-width: 901px)');

    trigger.addEventListener('click', () => {
        dialog.showModal();
        trigger.setAttribute('aria-expanded', 'true');
    });
    dialog.addEventListener('close', () => {
        trigger.setAttribute('aria-expanded', 'false');
        if (!desktop.matches) trigger.focus();
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX >= bounds.right ||
            event.clientY < bounds.top || event.clientY >= bounds.bottom) dialog.close();
    });
    desktop.addEventListener('change', event => {
        if (event.matches && dialog.open) dialog.close();
    });
})();
</script>
