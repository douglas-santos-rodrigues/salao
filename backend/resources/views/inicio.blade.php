@extends('layout')
@section('title', 'Fio | Agenda e equipe em sintonia')
@section('content')
<div class="landing concept-page" id="inicio">
    <div class="scroll-progress" aria-hidden="true"><span id="scroll-progress-fill"></span></div>
    <nav class="landing-nav" aria-label="Navegação principal">
        <a class="landing-brand" href="{{ route('inicio') }}" aria-label="Fio, início"><span class="landing-mark">f</span><span>fio<small>AGENDA E EQUIPE</small></span></a>
        <div class="landing-nav-links"><a href="#beneficios">Benefícios</a><a href="#como-funciona">Como funciona</a><a href="#app-equipe">Aplicativo</a></div>
        <div class="landing-nav-actions"><a class="landing-login" href="{{ route('login') }}">Entrar</a><a class="landing-nav-cta" href="{{ route('cadastro.inicio') }}">Criar minha conta <span aria-hidden="true">↗</span></a></div>
    </nav>

    <section class="salon-feature" aria-labelledby="landing-title">
        <div class="salon-feature-copy">
            <p class="salon-feature-kicker">Organização simples para sua rotina</p>
            <h1 id="landing-title">Mais organização para salões e barbearias.</h1>
            <p>Agenda da equipe e gestão de acessos funcionando de forma simples. Mais clareza para sua rotina e cada atendimento.</p>
            <div class="salon-feature-actions">
                <a class="salon-feature-primary" href="{{ route('cadastro.inicio') }}">Criar minha conta <span aria-hidden="true">→</span></a>
                <a class="salon-feature-secondary" href="#como-funciona">Ver como funciona</a>
            </div>
            <ul class="salon-feature-promises">
                <li><span aria-hidden="true">✓</span> Agenda do dia</li>
                <li><span aria-hidden="true">✓</span> Equipe conectada</li>
                <li><span aria-hidden="true">✓</span> Painel e aplicativo</li>
            </ul>
        </div>
        <div class="salon-feature-image">
            <img src="{{ asset('fundo_web.png') }}" alt="Interior de um salão com poltronas, espelhos iluminados e plantas" width="1672" height="941" fetchpriority="high" decoding="async">
        </div>
    </section>

    <section class="concept-hero" id="app-equipe" aria-labelledby="app-feature-title">
        <div class="concept-copy reveal">
            <p class="concept-kicker"><span></span> APLICATIVO FIO</p>
            <h2 id="app-feature-title">A agenda da equipe <span>no seu celular.</span></h2>
            <p class="concept-lede">Veja os próximos atendimentos na tela inicial e consulte a agenda por data. Administradores também podem gerenciar os acessos da equipe pelo app.</p>
            <div class="concept-actions"><a class="concept-button" href="{{ route('cadastro.inicio') }}">Criar minha conta <span aria-hidden="true">→</span></a><a class="concept-secondary" href="#painel-web">Conhecer o painel web</a></div>
        </div>
        <div class="concept-visual reveal" aria-label="Prévia ilustrativa do aplicativo Fio">
            <div class="concept-orb"></div>
            <div class="concept-phone"><div class="concept-phone-camera"></div><div class="concept-phone-screen">
                <div class="phone-topline"><span>‹</span><b>Fio</b><span>•••</span></div>
                <div class="phone-hello">Bom dia, Ana <span>✳</span></div><small class="phone-date">SEGUNDA-FEIRA, 30 NOV</small>
                <div class="phone-heading"><b>Agenda</b><span>Hoje　⌄</span></div>
                <div class="phone-count"><i></i> 3 atendimentos</div>
                <div class="concept-appointment"><span class="concept-hour">09:30</span><i></i><div><b>Marcos</b><small>Corte clássico</small></div></div>
                <div class="concept-appointment"><span class="concept-hour">10:15</span><i class="phone-peach"></i><div><b>Rafael</b><small>Barba e acabamento</small></div></div>
                <div class="concept-appointment"><span class="concept-hour">11:00</span><i class="phone-blue"></i><div><b>Lucas</b><small>Consulta de estilo</small></div></div>
                <div class="concept-phone-tabs"><span>▦<small>Agenda</small></span><span>◉<small>Minha conta</small></span></div>
            </div></div>
            <div class="concept-float"><span class="concept-float-icon">✓</span><span><b>Equipe conectada</b><small>Acessos por perfil</small></span></div>
            <span class="concept-visual-note">PRÉVIA ILUSTRATIVA DO APP</span>
        </div>
    </section>

    <section class="concept-audience" aria-label="Feito para espaços de beleza e atendimento"><span>PENSADO PARA QUEM ATENDE TODOS OS DIAS</span><div><b>Barbearias</b><i></i><b>Salões de beleza</b><i></i><b>Studios</b><i></i><b>Espaços de atendimento</b></div></section>

    <section class="concept-benefits" id="beneficios">
        <div class="concept-section-heading reveal"><p class="concept-kicker">BENEFÍCIOS</p><h2>Gestão simples<br>pro dia a dia.</h2><p>As ferramentas essenciais para organizar o espaço e deixar a equipe na mesma página.</p></div>
        <div class="benefit-grid">
            <article class="benefit-card reveal"><span class="benefit-icon">◷</span><h3>Agenda mais clara</h3><p>Consulte os atendimentos por data e acompanhe o dia da equipe em um só lugar.</p></article>
            <article class="benefit-card reveal"><span class="benefit-icon">♙</span><h3>Gestão da equipe</h3><p>Convide profissionais e recepção com acessos definidos para cada perfil.</p></article>
            <article class="benefit-card reveal"><span class="benefit-icon">↗</span><h3>Convites simples</h3><p>Envie o convite por e-mail ou compartilhe um link pronto pelo WhatsApp.</p></article>
            <article class="benefit-card reveal"><span class="benefit-icon">▣</span><h3>No painel ou no app</h3><p>A equipe pode consultar a agenda pelo navegador ou aplicativo móvel.</p></article>
            <article class="benefit-card reveal"><span class="benefit-icon">✓</span><h3>Acesso protegido</h3><p>O servidor aplica as permissões de acordo com a conta e a função de cada pessoa.</p></article>
            <article class="benefit-card reveal"><span class="benefit-icon">＋</span><h3>Seu espaço, seu começo</h3><p>Cadastre sua barbearia ou salão e crie o primeiro acesso de Admin.</p></article>
        </div>
    </section>

    <section class="concept-how" id="como-funciona">
        <div class="concept-how-intro reveal"><p class="concept-kicker">COMO FUNCIONA</p><h2>Comece com o essencial.<br><span>Vá no seu ritmo.</span></h2><p>Um começo direto, do cadastro do espaço à primeira consulta da agenda.</p><a class="concept-button" href="{{ route('cadastro.inicio') }}">Começar agora <span aria-hidden="true">→</span></a></div>
        <div class="concept-steps">
            <article class="reveal"><span>01</span><div><h3>Cadastre seu espaço</h3><p>Informe os dados da barbearia ou do salão. Confirme seu e-mail e defina a senha do Admin.</p></div></article>
            <article class="reveal"><span>02</span><div><h3>Adicione sua equipe</h3><p>Crie um acesso com senha temporária ou convide profissionais e recepção para entrar.</p></div></article>
            <article class="reveal"><span>03</span><div><h3>Acompanhe a agenda</h3><p>Entre pelo painel web ou pelo app e veja os atendimentos conforme seu perfil.</p></div></article>
        </div>
    </section>

    <section class="concept-app" id="painel-web">
        <div class="concept-app-copy reveal"><p class="concept-kicker">PAINEL WEB</p><h2>A mesma agenda.<br><span>Também no navegador.</span></h2><p>Acompanhe os atendimentos pelo painel. O acesso acompanha a conta e as permissões de cada perfil.</p><a class="concept-text-link" href="{{ route('cadastro.inicio') }}">Comece pelo cadastro <span>→</span></a></div>
        <div class="concept-app-panel reveal"><div class="panel-header"><span><i></i> Fio · Painel</span><b>Ana</b></div><div class="panel-body"><small>HOJE · VISÃO DA EQUIPE</small><h3>Uma agenda organizada.</h3><div class="panel-line"><span>09:30</span><i></i><b>Marcos</b><small>Confirmado</small></div><div class="panel-line"><span>10:15</span><i class="phone-peach"></i><b>Rafael</b><small>Agendado</small></div><div class="panel-line"><span>11:00</span><i class="phone-blue"></i><b>Lucas</b><small>Confirmado</small></div></div><div class="panel-footer"><span>▦ Agenda</span><span>◉ Equipe</span><span>○ Perfil</span></div></div>
    </section>

    <section class="concept-closing reveal"><p class="concept-kicker">MENOS CORRERIA. MAIS CLAREZA.</p><h2>Uma rotina mais leve<br>começa com sua agenda.</h2><a class="concept-button" href="{{ route('cadastro.inicio') }}">Criar minha conta <span aria-hidden="true">→</span></a><a href="{{ route('login') }}">Já tem uma conta? Entrar</a></section>
    <footer class="concept-footer"><a class="landing-brand" href="#inicio"><span class="landing-mark">f</span><span>fio<small>AGENDA E EQUIPE</small></span></a><span>Gestão para quem cuida de gente.</span><a href="{{ route('exclusao') }}">Privacidade e exclusão de conta</a><small>© {{ date('Y') }} Fio</small></footer>
</div>
<script>
(() => {
    const progress = document.getElementById('scroll-progress-fill');
    const nav = document.querySelector('.landing-nav');
    const update = () => {
        const available = document.documentElement.scrollHeight - window.innerHeight;
        if (progress) progress.style.transform = `scaleX(${available > 0 ? window.scrollY / available : 0})`;
        if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver(entries => entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
        }), { threshold: 0.12 });
        document.querySelectorAll('.reveal').forEach(element => observer.observe(element));
    } else { document.querySelectorAll('.reveal').forEach(element => element.classList.add('is-visible')); }
})();
</script>
@endsection
