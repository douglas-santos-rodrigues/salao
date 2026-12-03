export type Credentials = { email: string; senha: string };
export type Registration = { nome: string; empresa_nome: string; email: string };
export type TeamRole = 'profissional' | 'recepcionista';
export type TeamData = { nome: string; email: string; perfil: TeamRole; profissional_id?: number };
export type InviteChannel = 'email' | 'whatsapp';
export type Invite = {
  id: number; email: string; perfil: TeamRole; canal: InviteChannel; expira_em: string;
  usado_em: string | null; revogado_em: string | null; envio: 'pendente' | 'enviado' | 'falhou' | null;
};
export type Team = {
  contas: TeamAccount[];
  profissionais: { id: number; nome: string }[];
  convites: Invite[];
};
type InviteResult = { link: string | null; envio?: Invite['envio'] };

export type Session = {
  access_token: string;
  expira_em: string;
  empresa: { slug: string; nome: string; fuso: string };
  usuario: { id: number; nome: string; perfil: string };
  troca_senha_obrigatoria: boolean;
};

export type AppointmentStatus = 'agendado' | 'confirmado' | 'cancelado' | 'finalizado';

export type Appointment = {
  id: number;
  inicio: string;
  fim: string;
  status: AppointmentStatus;
  cliente: { id: number; nome: string };
  profissional: { id: number; nome: string; foto_url?: string | null };
};

export type DailyAgenda = { data: string; fuso: string; agendamentos: Appointment[] };

export type Customer = {
  id: number; nome: string; telefone: string | null; email: string | null;
  aniversario_dia: number | null; aniversario_mes: number | null; observacoes: string | null; ativo: boolean;
};
export type CustomerInput = Record<Exclude<keyof Customer, 'id' | 'ativo'>, string>;
export type CustomerStatus = 'ativos' | 'inativos';

export type ServiceCategory = { id: number; nome: string };
export type CatalogService = ServiceCategory & {
  categoria_id: number; categoria_nome: string | null; duracao_minutos: number;
  preco_base: string; observacoes: string | null; ativo: boolean;
};
export type ServiceInput = Record<'nome' | 'categoria_id' | 'duracao_minutos' | 'preco_base' | 'observacoes', string>;
export type CatalogResource = 'servicos' | 'categorias-servicos';
export type ServiceStatus = 'ativos' | 'inativos';
type CatalogPermissions = { consultar: boolean; criar: boolean; editar: boolean; desativar?: boolean };

function isCatalogService(value: unknown): value is CatalogService {
  return isRecord(value) && Number.isSafeInteger(value.categoria_id) && Number.isInteger(value.duracao_minutos)
    && (value.categoria_nome === null || typeof value.categoria_nome === 'string')
    && typeof value.preco_base === 'string' && /^[0-9]+\.[0-9]{2}$/.test(value.preco_base)
    && (value.observacoes === null || typeof value.observacoes === 'string')
    && typeof value.ativo === 'boolean' && isNamedRecord(value);
}

function isCatalogPermissions(value: unknown): value is CatalogPermissions {
  return isRecord(value) && typeof value.consultar === 'boolean' && typeof value.criar === 'boolean'
    && typeof value.editar === 'boolean' && (value.desativar === undefined || typeof value.desativar === 'boolean');
}

export async function getCatalog(
  base: string, token: string, resource: CatalogResource, search: string, status: ServiceStatus, signal: AbortSignal,
): Promise<{ items: (CatalogService | ServiceCategory)[]; permissions: CatalogPermissions }> {
  const services = resource === 'servicos';
  const query = 'busca=' + encodeURIComponent(search) + (services ? '&status=' + status : '');
  const result = await request(base, `/${resource}?${query}`, { headers: { Authorization: `Bearer ${token}` }, signal });
  const items = isRecord(result) ? result[services ? 'servicos' : 'categorias'] : null;
  if (!isRecord(result) || !isCatalogPermissions(result.permissoes)
    || !Array.isArray(items) || !items.every(services ? isCatalogService : isNamedRecord)) {
    throw new ApiError(200, 'O servidor retornou um catálogo inválido.');
  }
  return { items, permissions: result.permissoes };
}

export async function saveCatalogItem(
  base: string, token: string, resource: CatalogResource, data: ServiceInput, id?: number,
): Promise<void> {
  const body = resource === 'servicos' ? data : { nome: data.nome };
  if (id === undefined) {
    await post(base, `/${resource}`, body, token);
  } else {
    await request(base, `/${resource}/${id}`, {
      method: 'PUT', body: JSON.stringify(body),
      headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    });
  }
}

export async function setServiceActive(base: string, token: string, id: number, ativo: boolean): Promise<void> {
  await request(base, `/servicos/${id}/status`, {
    method: 'PATCH', body: JSON.stringify({ ativo }),
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
  });
}

export class ApiError extends Error {
  constructor(public readonly status: number, message: string, public readonly fieldErrors: Readonly<Record<string, string>> = {}) {
    super(message);
  }
}

const statuses: AppointmentStatus[] = ['agendado', 'confirmado', 'cancelado', 'finalizado'];

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

function isNamedRecord(value: unknown): value is { id: number; nome: string } {
  return isRecord(value) && Number.isSafeInteger(value.id) && typeof value.nome === 'string';
}

function isTimeZone(value: unknown): value is string {
  if (typeof value !== 'string') return false;
  try {
    new Intl.DateTimeFormat('pt-BR', { timeZone: value });
    return true;
  } catch {
    return false;
  }
}

export function isSession(value: unknown): value is Session {
  return isRecord(value)
    && typeof value.access_token === 'string' && value.access_token.length > 0
    && typeof value.expira_em === 'string' && Number.isFinite(Date.parse(value.expira_em))
    && isRecord(value.empresa) && typeof value.empresa.slug === 'string'
    && typeof value.empresa.nome === 'string' && isTimeZone(value.empresa.fuso)
    && isRecord(value.usuario) && typeof value.usuario.perfil === 'string' && isNamedRecord(value.usuario)
    && typeof value.troca_senha_obrigatoria === 'boolean';
}

function isAppointment(value: unknown): value is Appointment {
  return isRecord(value) && Number.isSafeInteger(value.id)
    && typeof value.inicio === 'string' && Number.isFinite(Date.parse(value.inicio))
    && typeof value.fim === 'string' && Number.isFinite(Date.parse(value.fim))
    && statuses.includes(value.status as AppointmentStatus)
    && isNamedRecord(value.cliente) && isNamedRecord(value.profissional);
}

export function resolveApiUrl(raw: string | undefined, fallback: string | undefined, development: boolean): string {
  try {
    const url = new URL(raw?.trim() || (development ? fallback : undefined) || '');
    const path = url.pathname.replace(/\/+$/, '');
    const allowed = url.protocol === 'https:' || (development && url.protocol === 'http:');

    if (allowed && path.endsWith('/api/v1') && !url.username && !url.password && !url.search && !url.hash) {
      return url.origin + path;
    }
  } catch {
    // O app orienta a configuração quando a URL está ausente ou inválida.
  }

  throw new Error(development
    ? 'Configure o endereço da API no arquivo .env do aplicativo.'
    : 'O aplicativo precisa de um endereço HTTPS para acessar a API.');
}

async function request(base: string, path: string, init: RequestInit = {}, timeoutMs = 8000): Promise<unknown> {
  const controller = new AbortController();
  const abort = () => controller.abort();
  if (init.signal?.aborted) abort();
  init.signal?.addEventListener('abort', abort);
  const timeout = setTimeout(abort, timeoutMs);

  try {
    const response = await fetch(`${base}${path}`, {
      ...init,
      headers: { Accept: 'application/json', ...init.headers },
      signal: controller.signal,
    });

    if (!response.ok) {
      let message = 'Não foi possível concluir. Confira os dados e tente novamente.';
      let fieldErrors: Record<string, string> = {};
      if (response.status === 429) message = 'Muitas tentativas. Aguarde um minuto e tente novamente.';
      else if (response.status >= 500) message = 'O serviço está indisponível. Tente novamente em instantes.';
      else {
        const body = await response.json().catch(() => null);
        if (isRecord(body?.errors)) {
          fieldErrors = Object.fromEntries(Object.entries(body.errors).flatMap(([field, messages]) => {
            const first = Array.isArray(messages) ? messages.find(item => typeof item === 'string') : messages;
            return typeof first === 'string' ? [[field, first]] : [];
          }));
        }
        message = Object.values(fieldErrors)[0] ?? (typeof body?.message === 'string' ? body.message : message);
      }
      throw new ApiError(response.status, message, fieldErrors);
    }

    try {
      const body = await response.text();
      return body ? JSON.parse(body) : null;
    } catch {
      throw new ApiError(response.status, 'O servidor retornou uma resposta inválida.');
    }
  } catch (error) {
    if (error instanceof ApiError || init.signal?.aborted) throw error;
    if (controller.signal.aborted) throw new ApiError(0, 'A solicitação demorou demais. Confira a conexão e tente novamente.');
    throw new ApiError(0, 'Não foi possível conectar à barbearia. Confira a conexão e tente novamente.');
  } finally {
    clearTimeout(timeout);
    init.signal?.removeEventListener('abort', abort);
  }
}

function post(base: string, path: string, data: object, token?: string): Promise<unknown> {
  return request(base, path, {
    method: 'POST', body: JSON.stringify(data),
    headers: { 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
  });
}

export async function registerCompany(base: string, data: Registration): Promise<void> {
  await post(base, '/cadastros', data);
}

export async function changePassword(base: string, token: string, senha: string, senha_confirmation: string): Promise<void> {
  await post(base, '/senha', { senha, senha_confirmation }, token);
}

export async function requestDeletion(base: string, token: string, credentials: Credentials): Promise<void> {
  await post(base, '/conta/exclusao', credentials, token);
}

export async function getTeam(base: string, token: string, filters: TeamFilters = {busca:'',status:'ativos',perfil:''}): Promise<Team> {
  const query = '?busca='+encodeURIComponent(filters.busca)+'&status='+filters.status+'&perfil='+filters.perfil;
  const result = await request(base, '/equipe'+query, { headers: { Authorization: `Bearer ${token}` } });
  if (!isRecord(result) || !Array.isArray(result.contas) || !Array.isArray(result.profissionais) || !Array.isArray(result.convites)) {
    throw new ApiError(200, 'O servidor retornou dados inválidos da equipe.');
  }
  return result as Team;
}

export async function createTeamAccount(base: string, token: string, data: TeamData, senha: string): Promise<void> {
  await post(base, '/equipe/contas', { ...data, senha }, token);
}

async function issueInvite(base: string, path: string, token: string, data: object): Promise<InviteResult> {
  const result = await post(base, path, data, token);
  if (!isRecord(result) || (result.link !== null && typeof result.link !== 'string')) {
    throw new ApiError(200, 'O servidor retornou um convite inválido.');
  }
  return result as InviteResult;
}

export function createInvite(base: string, token: string, data: TeamData, canal: InviteChannel): Promise<InviteResult> {
  return issueInvite(base, '/equipe/convites', token, { ...data, canal });
}

export function resendInvite(base: string, token: string, id: number): Promise<InviteResult> {
  return issueInvite(base, `/equipe/convites/${id}/reenviar`, token, {});
}

export async function revokeInvite(base: string, token: string, id: number): Promise<void> {
  await request(base, `/equipe/convites/${id}`, { method: 'DELETE', headers: { Authorization: `Bearer ${token}` } });
}

export async function signIn(base: string, credentials: Credentials): Promise<Session> {
  const result = await request(base, '/login', {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(credentials),
  });

  if (!isSession(result) || Date.parse(result.expira_em) <= Date.now()) {
    throw new ApiError(200, 'O servidor retornou uma sessão inválida.');
  }

  return result;
}

export async function getDailyAgenda(base: string, token: string, date: string, signal: AbortSignal): Promise<DailyAgenda> {
  const result = await request(base, `/agenda?data=${encodeURIComponent(date)}`, {
    headers: { Authorization: `Bearer ${token}` }, signal,
  });

  if (!isRecord(result) || result.data !== date || !isTimeZone(result.fuso)
      || !Array.isArray(result.agendamentos) || !result.agendamentos.every(isAppointment)) {
    throw new ApiError(200, 'O servidor retornou uma agenda inválida.');
  }

  return { data: date, fuso: result.fuso, agendamentos: result.agendamentos };
}

export async function revokeSession(base: string, token: string): Promise<void> {
  try {
    await request(base, '/logout', { method: 'POST', headers: { Authorization: `Bearer ${token}` } });
  } catch (error) {
    if (!(error instanceof ApiError && error.status === 401)) throw error;
  }
}

function isCustomer(value: unknown): value is Customer {
  return isRecord(value) && Number.isSafeInteger(value.id) && typeof value.nome === 'string'
    && [value.telefone, value.email, value.observacoes].every(field => field === null || typeof field === 'string')
    && [value.aniversario_dia, value.aniversario_mes].every(field => field === null || Number.isInteger(field))
    && typeof value.ativo === 'boolean';
}

export async function getCustomers(
  base: string, token: string, search: string, status: CustomerStatus, signal: AbortSignal,
): Promise<Customer[]> {
  const result = await request(base, `/clientes?status=${status}&busca=${encodeURIComponent(search)}`, {
    headers: { Authorization: `Bearer ${token}` }, signal,
  });
  if (!isRecord(result) || !Array.isArray(result.clientes) || !result.clientes.every(isCustomer)) {
    throw new ApiError(200, 'O servidor retornou uma lista de clientes inválida.');
  }
  return result.clientes;
}

export async function saveCustomer(base: string, token: string, data: CustomerInput, id?: number): Promise<void> {
  if (id === undefined) {
    await post(base, '/clientes', data, token);
    return;
  }
  await request(base, `/clientes/${id}`, {
    method: 'PUT', body: JSON.stringify(data),
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
  });
}

export async function setCustomerActive(base: string, token: string, id: number, ativo: boolean): Promise<void> {
  await request(base, `/clientes/${id}/status`, {
    method: 'PATCH', body: JSON.stringify({ ativo }),
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
  });
}

export type LinkHours = { dia_semana: number; habilitado: boolean; inicio: string; fim: string; almoco_inicio: string | null; almoco_fim: string | null };
export type BookingLink = { slug: string; url: string; ativo: boolean; mostrar_precos: boolean; agrupar_categoria: boolean; intervalo_minutos: number;
 profissionais: { id: number; nome: string; visivel: boolean; servicos: number[]; horarios: LinkHours[] }[];
 servicos: { id: number; nome: string }[] };
export async function bookingLink(base: string, token: string, data?: BookingLink): Promise<BookingLink> {
 return await request(base, '/link', { method: data ? 'PUT' : 'GET', headers: { Authorization: 'Bearer '+token, 'Content-Type': 'application/json' }, ...(data ? {body: JSON.stringify(data)} : {}) }) as BookingLink;
}

export type TeamFilters = {busca:string;status:'ativos'|'inativos'|'todos';perfil:string};
export type TeamAccount = {id:number;nome:string;email:string|null;telefone:string|null;perfil:string;ativo:boolean;foto_url:string|null;profissional_id?:number|null};
export type TeamPhoto = {uri:string;name:string;type:string};
export async function getTeamAccount(base:string,token:string,id:number):Promise<TeamAccount>{
 return await request(base,'/equipe/contas/'+id,{headers:{Authorization:'Bearer '+token}}) as TeamAccount;
}
export async function saveTeamAccount(base:string,token:string,data:Record<string,string>,id?:number,photo?:TeamPhoto):Promise<void>{
 const path='/equipe/contas'+(id?'/'+id:'');
 if(!photo){
  await request(base,path,{method:id?'PUT':'POST',body:JSON.stringify(data),headers:{Authorization:'Bearer '+token,'Content-Type':'application/json'}},15000);
  return;
 }
 const form=new FormData();
 Object.entries(data).forEach(([key,value])=>form.append(key,value));
 if(id)form.append('_method','PUT');
 const { File } = await import('expo-file-system');
 const file=new File(photo.uri);
 if(!file.exists)throw new ApiError(0,'A foto selecionada não está mais disponível. Escolha a imagem novamente.');
 if(file.size>5*1024*1024)throw new ApiError(422,'Escolha uma foto de até 5 MB.',{foto:'A imagem deve ter até 5 MB.'});
 form.append('foto',file as unknown as Blob);
 // Expo 56 serializa Blob/File com bytes(); objetos antigos com uri causam erro antes do HTTP.
 await request(base,path,{method:'POST',body:form,headers:{Authorization:'Bearer '+token}},60000);
}

// Mantém imagens autenticadas na origem configurada para o aparelho.
export function apiMediaUrl(base:string,value?:string|null):string|null{
 if(!value)return null;
 try{
  const target=new URL(value,new URL(base).origin);
  if(!/^\/api\/v1\/(?:equipe\/contas|agenda\/profissionais)\/[0-9]+\/foto$/.test(target.pathname))return null;
  return new URL(base).origin+target.pathname+target.search;
 }catch{return null;}
}
