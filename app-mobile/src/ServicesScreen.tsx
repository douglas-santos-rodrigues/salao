import { Card, SearchField } from './components/ui';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Alert, BackHandler, FlatList, Keyboard, Pressable, StyleSheet, Text, View } from 'react-native';
import { AccountPage, Action, Feedback, Field, useAction } from './AccountScreens';
import { ApiError, getCatalog, saveCatalogItem, setServiceActive, type CatalogResource, type ServiceCategory,
  type CatalogService, type ServiceInput, type ServiceStatus } from './api';
import { AppIcon } from './AppIcon';
import { colors, shared, workspace, workspaceColors } from './theme';

type Connection = { apiUrl: string; token: string; onExpired: () => void; onBusyChange: (busy: boolean) => void };
type Item = CatalogService | ServiceCategory;
type Draft = { id?: number; data: ServiceInput };
const empty: ServiceInput = { nome: '', categoria_id: '', duracao_minutos: '', preco_base: '', observacoes: '' };
const serviceStatuses = ['ativos', 'inativos'] as const;

export function ServicesScreen({ apiUrl, token, onExpired, onBusyChange }: Connection) {
  const [resource, setResource] = useState<CatalogResource>('servicos');
  const [searches, setSearches] = useState({ servicos: '', 'categorias-servicos': '' });
  const [queries, setQueries] = useState({ servicos: '', 'categorias-servicos': '' });
  const [status, setStatus] = useState<ServiceStatus>('ativos');
  const [revision, setRevision] = useState(0);
  const [result, setResult] = useState<Awaited<ReturnType<typeof getCatalog>> | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [form, setForm] = useState<Draft | null>(null);
  const action = useAction(onExpired, onBusyChange);
  const closeForm = useCallback(() => setForm(null), []);
  const services = resource === 'servicos';
  const query = queries[resource];

  useEffect(() => {
    const controller = new AbortController();
    getCatalog(apiUrl, token, resource, query, status, controller.signal).then(value => {
      if (!controller.signal.aborted) setResult(value);
    }).catch(error => {
      if (controller.signal.aborted) return;
      if (error instanceof ApiError && error.status === 401) onExpired();
      else setLoadError(error instanceof ApiError && error.status === 403 ? 'Seu perfil não pode consultar esta lista.'
        : error instanceof Error ? error.message : 'Não foi possível carregar a lista.');
    });
    return () => controller.abort();
  }, [apiUrl, token, resource, query, status, revision, onExpired]);

  function reload() {
    action.clearError();
    setResult(null);
    setLoadError(null);
    setRevision(previous => previous + 1);
  }

  function chooseResource(next: CatalogResource) {
    if (next === resource) return;
    Keyboard.dismiss();
    setSuccess(null);
    reload();
    setResource(next);
  }

  function search(statusFilter = status) {
    Keyboard.dismiss();
    setSuccess(null);
    setQueries(previous => ({ ...previous, [resource]: searches[resource].trim() }));
    setStatus(statusFilter);
    reload();
  }

  function openForm(item?: Item) {
    Keyboard.dismiss();
    setSuccess(null);
    action.clearError();
    const data = { ...empty, nome: item?.nome ?? '' };
    if (item && 'ativo' in item) {
      data.categoria_id = item.categoria_nome === null ? '' : String(item.categoria_id);
      data.duracao_minutos = String(item.duracao_minutos);
      data.preco_base = item.preco_base.replace('.', ',');
      data.observacoes = item.observacoes ?? '';
    }
    setForm({ id: item?.id, data });
  }

  function changeStatus(item: CatalogService) {
    const verb = item.ativo ? 'Desativar' : 'Reativar';
    Alert.alert(verb + ' serviço', item.nome, [
      { text: 'Cancelar', style: 'cancel' },
      { text: verb, onPress: () => {
        setSuccess(null);
        void action.run(async () => {
          await setServiceActive(apiUrl, token, item.id, !item.ativo);
          reload();
          setSuccess(item.ativo ? 'Serviço desativado.' : 'Serviço reativado.');
        });
      } },
    ]);
  }

  if (form) {
    return (
      <CatalogForm {...{ apiUrl, token, onExpired, onBusyChange, resource }} draft={form} onCancel={closeForm}
        onCategories={() => { closeForm(); chooseResource('categorias-servicos'); }}
        onSaved={() => {
          closeForm();
          reload();
          setSuccess(services ? 'Serviço salvo.' : 'Categoria salva.');
        }} />
    );
  }

  return (
    <FlatList<Item> data={result?.items ?? []} keyExtractor={item => String(item.id)} keyboardShouldPersistTaps="handled"
      contentContainerStyle={styles.list}
      ListHeaderComponent={(
        <View style={styles.listHeader}>
          <Text accessibilityRole="header" style={styles.title}>Serviços e categorias</Text>
          <View accessibilityRole="tablist" style={styles.controls}>
            <Action label="Serviços" run={() => chooseResource('servicos')} secondary={!services}
              selected={services} disabled={action.busy} inWorkspace />
            <Action label="Categorias" run={() => chooseResource('categorias-servicos')} secondary={services}
              selected={!services} disabled={action.busy} inWorkspace />
          </View>
          <SearchField label={resource === 'servicos' ? 'Buscar serviços' : 'Buscar categorias'}
            value={searches[resource]} onChange={value => setSearches(previous => ({ ...previous, [resource]: value }))}
            onSearch={() => search()} disabled={action.busy} />
          <View style={styles.controls}>
            {services && serviceStatuses.map(value => (
              <Action key={value} label={value === 'ativos' ? 'Ativos' : 'Inativos'} run={() => search(value)}
                selected={value === status} secondary={value !== status} disabled={action.busy} inWorkspace />
            ))}
            {result?.permissions.criar && (
              <Action label={services ? 'Novo serviço' : 'Nova categoria'} run={() => openForm()} disabled={action.busy} inWorkspace />
            )}
          </View>
          <Feedback error={loadError ?? action.error} success={success} />
        </View>
      )}
      ListEmptyComponent={(
        <View style={styles.empty} accessibilityLiveRegion="polite">
          {loadError ? <Action label="Tentar novamente" secondary inWorkspace run={reload} /> : result === null ? (
            <><ActivityIndicator color={colors.accent} /><Text style={styles.detail}>Carregando…</Text></>
          ) : <Text style={styles.detail}>{services
            ? query ? 'Nenhum serviço encontrado.' : status === 'ativos' ? 'Nenhum serviço ativo.' : 'Nenhum serviço inativo.'
            : query ? 'Nenhuma categoria encontrada.' : 'Nenhuma categoria de serviços cadastrada.'}</Text>}
        </View>
      )}
      renderItem={({ item }) => {
        const service = 'ativo' in item ? item : null;
        return (
          <View style={styles.row}>
            <View style={styles.rowIcon}><AppIcon name={service ? 'note' : 'layers'} size={21} /></View>
            <View style={styles.rowText}>
              <Text style={styles.name}>{item.nome}</Text>
              {service && (
                <>
                  <Text style={styles.detail}>{service.categoria_nome ?? 'Sem categoria de serviço'} · {service.duracao_minutos} min</Text>
                  <Text style={styles.detail}>A partir de R$ {service.preco_base.replace('.', ',')}{service.ativo ? '' : ' · Inativo'}</Text>
                  {service.observacoes ? <Text style={styles.detail}>{service.observacoes}</Text> : null}
                </>
              )}
            </View>
            <View>
              {result?.permissions.editar && (
                <Pressable accessibilityRole="button" accessibilityLabel={(service ? 'Editar ' : 'Renomear ') + item.nome}
                  disabled={action.busy} onPress={() => openForm(item)} style={styles.rowAction}>
                  <Text style={styles.actionText}>{service ? 'Editar' : 'Renomear'}</Text>
                </Pressable>
              )}
              {service && result?.permissions.desativar && (
                <Pressable accessibilityRole="button" accessibilityLabel={(service.ativo ? 'Desativar ' : 'Reativar ') + item.nome}
                  disabled={action.busy} onPress={() => changeStatus(service)} style={styles.rowAction}>
                  <Text style={styles.actionText}>{service.ativo ? 'Desativar' : 'Reativar'}</Text>
                </Pressable>
              )}
            </View>
          </View>
        );
      }}
    />
  );
}

function CatalogForm({ apiUrl, token, onExpired, onBusyChange, resource, draft, onCancel, onCategories, onSaved }: Connection & {
  resource: CatalogResource; draft: Draft; onCancel: () => void; onCategories: () => void; onSaved: () => void;
}) {
  const [data, setData] = useState(draft.data);
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string>>>({});
  const [categories, setCategories] = useState<ServiceCategory[] | null>(null);
  const [categoryError, setCategoryError] = useState<string | null>(null);
  const [showCategories, setShowCategories] = useState(false);
  const [attempt, setAttempt] = useState(0);
  const { busy, error, run } = useAction(onExpired, onBusyChange);
  const services = resource === 'servicos';
  const selectedCategory = categories?.find(item => String(item.id) === data.categoria_id);

  useEffect(() => {
    if (!services) return;
    const controller = new AbortController();
    getCatalog(apiUrl, token, 'categorias-servicos', '', 'ativos', controller.signal).then(result => {
      if (!controller.signal.aborted) setCategories(result.items);
    }).catch(reason => {
      if (controller.signal.aborted) return;
      if (reason instanceof ApiError && reason.status === 401) onExpired();
      else setCategoryError(reason instanceof Error ? reason.message : 'Não foi possível carregar as categorias.');
    });
    return () => controller.abort();
  }, [apiUrl, token, services, attempt, onExpired]);

  useEffect(() => {
    const back = BackHandler.addEventListener('hardwareBackPress', () => {
      if (!busy) onCancel();
      return true;
    });
    return () => back.remove();
  }, [busy, onCancel]);

  function field(key: keyof ServiceInput) {
    return {
      value: data[key], error: fieldErrors[key], disabled: busy, inWorkspace: true,
      onChange: (value: string) => {
        setData(previous => ({ ...previous, [key]: value }));
        setFieldErrors(previous => ({ ...previous, [key]: '' }));
      },
    };
  }

  function save() {
    void run(async () => {
      setFieldErrors({});
      try {
        await saveCatalogItem(apiUrl, token, resource, data, draft.id);
      } catch (reason) {
        if (reason instanceof ApiError && reason.status === 422 && Object.keys(empty).some(key => reason.fieldErrors[key])) {
          setFieldErrors(reason.fieldErrors);
          return;
        }
        throw reason;
      }
      onSaved();
    });
  }

  const title = services ? draft.id === undefined ? 'Novo serviço' : 'Editar serviço'
    : draft.id === undefined ? 'Nova categoria' : 'Renomear categoria';
  return (
    <AccountPage title={title} icon={services ? 'note' : 'layers'} inWorkspace>
      <Card>
        <Field label="Nome (obrigatório)" icon={services ? 'note' : 'layers'} {...field('nome')} inputProps={{ maxLength: 255 }} />
        {services && (
          <>
            <View style={styles.categoryField}>
              <Text style={shared.label}>Categoria (obrigatória)</Text>
              {categoryError ? (
                <>
                  <Feedback error={categoryError} />
                  <Action label="Tentar carregar categorias novamente" secondary inWorkspace
                    run={() => { setCategoryError(null); setAttempt(previous => previous + 1); }} />
                </>
              ) : categories === null ? <ActivityIndicator color={colors.accent} /> : categories.length === 0 ? (
                <>
                  <Text style={styles.detail}>Cadastre uma categoria antes de salvar o serviço.</Text>
                  <Action label="Abrir categorias" run={onCategories} secondary inWorkspace />
                </>
              ) : (
                <>
                  <Pressable accessibilityRole="button" accessibilityLabel="Categoria" accessibilityHint={fieldErrors.categoria_id}
                    accessibilityValue={{ text: selectedCategory?.nome ?? 'Selecione uma categoria' }}
                    accessibilityState={{ expanded: showCategories, disabled: busy }} disabled={busy}
                    onPress={() => setShowCategories(previous => !previous)}
                    style={[shared.input, workspace.input, styles.categoryPicker, fieldErrors.categoria_id && styles.invalid]}>
                    <AppIcon name="layers" size={19} color={colors.secondary} />
                    <Text style={styles.choice}>{selectedCategory?.nome ?? 'Selecione uma categoria'}</Text>
                  </Pressable>
                  {showCategories && categories.map(category => (
                    <Action key={category.id} label={category.nome} selected={selectedCategory?.id === category.id}
                      run={() => { field('categoria_id').onChange(String(category.id)); setShowCategories(false); }}
                      secondary={selectedCategory?.id !== category.id} disabled={busy} inWorkspace />
                  ))}
                </>
              )}
              {fieldErrors.categoria_id ? <Text style={styles.fieldError}>{fieldErrors.categoria_id}</Text> : null}
            </View>
            <Field label="Duração em minutos (obrigatória)" icon="clock" {...field('duracao_minutos')}
              inputProps={{ keyboardType: 'number-pad', maxLength: 10 }} />
            <Field label="Preço a partir de, em R$ (obrigatório)" icon="wallet" {...field('preco_base')}
              inputProps={{ keyboardType: 'decimal-pad', maxLength: 15 }} />
            <Field label="Observações" icon="note" {...field('observacoes')} inputProps={{ multiline: true, maxLength: 5000 }} />
          </>
        )}
        <View style={workspace.formFooter}>
          <Feedback error={error} />
          <Action label={busy ? 'Salvando…' : draft.id === undefined ? 'Cadastrar' : 'Salvar alterações'}
            disabled={busy || (services && !categories?.length)} run={save} inWorkspace />
          <Action label="Cancelar" run={onCancel} disabled={busy} secondary inWorkspace />
        </View>
      </Card>
    </AccountPage>
  );
}

const styles = StyleSheet.create({
  list: { alignSelf: 'center', width: '100%', maxWidth: 640, paddingBottom: 20 },
  listHeader: { paddingHorizontal: 16, paddingTop: 18, paddingBottom: 12, gap: 12 },
  title: { ...shared.pageTitle, fontSize: 25 },
  controls: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  empty: { alignItems: 'center', gap: 8, padding: 24 },
  row: {
    ...workspace.panel, marginHorizontal: 16, marginBottom: 10, flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 80, paddingHorizontal: 16, paddingVertical: 6,
    borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: workspaceColors.border,
  },
  rowIcon: { width: 40, height: 40, borderRadius: 20, backgroundColor: workspaceColors.selected, alignItems: 'center', justifyContent: 'center' },
  rowText: { flex: 1, minWidth: 0, paddingVertical: 4, gap: 3 },
  name: { color: colors.ink, fontWeight: '700', fontSize: 15 },
  detail: { color: colors.secondary, fontSize: 13 },
  rowAction: { minHeight: 44, paddingHorizontal: 4, justifyContent: 'center', alignItems: 'flex-end' },
  actionText: { color: workspaceColors.primary, fontSize: 14, fontWeight: '700' },
  categoryField: { gap: 6 },
  categoryPicker: { flexDirection: 'row', gap: 10, alignItems: 'center' },
  choice: { flex: 1, color: colors.ink, fontSize: 15 },
  invalid: { borderColor: colors.danger },
  fieldError: { color: colors.danger, fontSize: 13 },
});
