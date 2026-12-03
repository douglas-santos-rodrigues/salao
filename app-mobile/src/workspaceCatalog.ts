import type { IconName } from './AppIcon';

export type WorkspacePage = 'inicio' | 'agenda' | 'clientes' | 'servicos' | 'equipe' | 'link' | 'conta';
export const workspaceIcons: Record<WorkspacePage, IconName> = {
  link: 'sliders', inicio: 'home', agenda: 'calendar', clientes: 'team', servicos: 'layers', equipe: 'team', conta: 'person',
};

type MenuItem = { label: string; page?: WorkspacePage };
type MenuGroup = { title: string; icon: IconName; items: MenuItem[] };

export const workspaceMenu: MenuGroup[] = [
  { title: 'Atendimento', icon: 'clock', items: [
    { label: 'Início', page: 'inicio' },
    { label: 'Agenda', page: 'agenda' },
    { label: 'Novo agendamento' },
    { label: 'Recorrência' },
    { label: 'Feriados e ausências' },
    { label: 'Clientes', page: 'clientes' },
    { label: 'Aniversariantes' },
    { label: 'Mensagens e WhatsApp' },
  ] },
  { title: 'Cadastros', icon: 'layers', items: [
    { label: 'Equipe e acessos', page: 'equipe' },
    { label: 'Profissionais e jornadas' },
    { label: 'Serviços e categorias', page: 'servicos' },
    { label: 'Produtos e estoque' },
    { label: 'Pacotes' },
    { label: 'Fornecedores' },
  ] },
  { title: 'Financeiro', icon: 'wallet', items: [
    { label: 'Comandas e vendas' },
    { label: 'Despesas' },
    { label: 'Relatórios' },
    { label: 'Comissões e vales' },
    { label: 'Taxas de pagamento' },
    { label: 'Crédito e fiado' },
  ] },
  { title: 'Configurações', icon: 'sliders', items: [
    { label: 'Link de agendamento e portal do cliente', page: 'link' },
    { label: 'Permissões operacionais' },
    { label: 'Preferências do estabelecimento' },
    { label: 'Planos e assinatura' },
    { label: 'Encerramento do estabelecimento' },
  ] },
  { title: 'Conta', icon: 'lock', items: [
    { label: 'Minha conta', page: 'conta' },
    { label: 'Dados pessoais e alteração de senha' },
    { label: 'Suporte, termos e privacidade' },
  ] },
];
