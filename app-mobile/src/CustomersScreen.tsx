import { Card, SearchField } from './components/ui';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Alert, BackHandler, FlatList, Keyboard, Pressable, StyleSheet, Text, View } from 'react-native';
import { AccountPage, Action, Feedback, Field, useAction } from './AccountScreens';
import { ApiError, getCustomers, saveCustomer, setCustomerActive, type Customer, type CustomerInput, type CustomerStatus } from './api';
import { AppIcon } from './AppIcon';
import { colors, shared, workspace, workspaceColors } from './theme';

const emptyForm: CustomerInput = {
  nome: '', telefone: '', email: '', aniversario_dia: '', aniversario_mes: '', observacoes: '',
};
const filters = [{ status: 'ativos', label: 'Ativos' }, { status: 'inativos', label: 'Inativos' }] as const;
const avatarColors = [
  { backgroundColor: '#E5F0E9', color: '#315E4A' },
  { backgroundColor: '#E6EDF6', color: '#2D557B' },
  { backgroundColor: '#F7EAE3', color: '#824C38' },
  { backgroundColor: '#F0EAF7', color: '#624C76' },
];

export function CustomersScreen({ apiUrl, token, onExpired, onBusyChange }: {
  apiUrl: string; token: string; onExpired: () => void; onBusyChange: (busy: boolean) => void;
}) {
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState<{ search: string; status: CustomerStatus }>({ search: '', status: 'ativos' });
  const [customers, setCustomers] = useState<Customer[] | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [form, setForm] = useState<{ id?: number; data: CustomerInput } | null>(null);
  const listAction = useAction(onExpired, onBusyChange);
  const closeForm = useCallback(() => setForm(null), []);

  useEffect(() => {
    const controller = new AbortController();
    getCustomers(apiUrl, token, filter.search, filter.status, controller.signal)
      .then(result => {
        if (!controller.signal.aborted) setCustomers(result);
      })
      .catch(error => {
        if (controller.signal.aborted) return;
        if (error instanceof ApiError && error.status === 401) onExpired();
        else setLoadError(error instanceof Error ? error.message : 'Não foi possível carregar os clientes.');
      });
    return () => controller.abort();
  }, [apiUrl, token, filter, onExpired]);

  function load(status = filter.status, query = filter.search) {
    listAction.clearError();
    setCustomers(null);
    setLoadError(null);
    setFilter({ status, search: query });
  }

  function searchCustomers() {
    Keyboard.dismiss();
    setSuccess(null);
    load(filter.status, search.trim());
  }

  function changeStatus(status: CustomerStatus) {
    Keyboard.dismiss();
    setSuccess(null);
    load(status, search.trim());
  }

  function openForm(customer?: Customer) {
    Keyboard.dismiss();
    listAction.clearError();
    setSuccess(null);
    setForm(customer ? { id: customer.id, data: {
      nome: customer.nome, telefone: customer.telefone ?? '', email: customer.email ?? '',
      aniversario_dia: customer.aniversario_dia?.toString() ?? '', aniversario_mes: customer.aniversario_mes?.toString() ?? '',
      observacoes: customer.observacoes ?? '',
    } } : { data: emptyForm });
  }

  if (form) {
    return <CustomerForm {...{ apiUrl, token, onExpired, onBusyChange, ...form }} onCancel={closeForm}
      onSaved={() => {
        closeForm();
        setSuccess(form.id === undefined ? 'Cliente cadastrado.' : 'Cliente atualizado.');
        if (form.id === undefined) setSearch('');
        load(form.id === undefined ? 'ativos' : filter.status, form.id === undefined ? '' : filter.search);
      }} />;
  }

  const { busy, error, run } = listAction;

  function changeCustomerStatus(customer: Customer) {
    const label = customer.ativo ? 'Desativar' : 'Reativar';
    Alert.alert(`${label} cliente?`, customer.nome, [
      { text: 'Cancelar', style: 'cancel' },
      {
        text: label,
        style: customer.ativo ? 'destructive' : 'default',
        onPress: () => {
          void run(async () => {
            setSuccess(null);
            await setCustomerActive(apiUrl, token, customer.id, !customer.ativo);
            setSuccess(customer.ativo ? 'Cliente desativado.' : 'Cliente reativado.');
            load();
          });
        },
      },
    ]);
  }

  return (
    <FlatList
      style={workspace.screen}
      contentContainerStyle={styles.list}
      data={customers ?? []}
      keyExtractor={customer => String(customer.id)}
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="on-drag"
      ListHeaderComponent={(
        <View style={styles.listHeader}>
          <View style={styles.listHeading}>
            <Text accessibilityRole="header" style={styles.listTitle}>Clientes</Text>
            <Pressable accessibilityRole="button" accessibilityLabel="Novo cliente" accessibilityState={{ disabled: busy }}
              onPress={() => openForm()} disabled={busy} style={({ pressed }) => [styles.add, pressed && styles.pressed, busy && shared.buttonDisabled]}>
              <AppIcon name="plus" size={19} color={workspaceColors.surface} />
              <Text style={styles.addText}>Novo cliente</Text>
            </Pressable>
          </View>
          <SearchField value={search} onChange={setSearch} onSearch={searchCustomers}
            label="Buscar por nome, telefone ou e-mail" placeholder="Nome, telefone ou e-mail" disabled={busy} />
          <View style={styles.filters}>
            {filters.map(({ status, label }) => {
              const selected = filter.status === status;
              return (
                <Pressable key={status} accessibilityRole="button" accessibilityState={{ selected, disabled: busy }}
                  disabled={busy} onPress={() => changeStatus(status)}
                  style={({ pressed }) => [styles.filter, selected && styles.selectedFilter, pressed && styles.pressed]}>
                  <Text style={[styles.filterText, selected && styles.selectedFilterText]}>{label}</Text>
                </Pressable>
              );
            })}
          </View>
          {loadError || error || success ? <Feedback error={loadError ?? error} success={success} /> : null}
        </View>
      )}
      ListEmptyComponent={(
        <View style={styles.empty} accessibilityLiveRegion="polite">
          {loadError ? <Action label="Tentar novamente" run={() => load()} secondary inWorkspace />
            : customers === null ? (
              <>
                <ActivityIndicator color={colors.accent} />
                <Text style={styles.detail}>Carregando clientes…</Text>
              </>
            ) : (
              <>
                <AppIcon name={filter.search ? 'search' : 'team'} size={24} color={colors.secondary} />
                <Text style={styles.emptyTitle}>{filter.search ? 'Nenhum cliente encontrado'
                  : filter.status === 'ativos' ? 'Nenhum cliente ativo' : 'Nenhum cliente inativo'}</Text>
              </>
            )}
        </View>
      )}
      ItemSeparatorComponent={CustomerSeparator}
      renderItem={({ item }) => (
        <CustomerRow customer={item} disabled={busy} onEdit={() => openForm(item)} onStatus={() => changeCustomerStatus(item)} />
      )}
    />
  );
}

function CustomerSeparator() {
  return <View style={styles.separator} />;
}

function CustomerRow({ customer, disabled, onEdit, onStatus }: {
  customer: Customer; disabled: boolean; onEdit: () => void; onStatus: () => void;
}) {
  const initials = customer.nome.trim().split(/\s+/).slice(0, 2).map(word => Array.from(word)[0] ?? '').join('').toLocaleUpperCase('pt-BR');
  const avatar = avatarColors[customer.id % avatarColors.length];
  const birthday = customer.aniversario_dia !== null && customer.aniversario_mes !== null
    ? `Aniversário: ${String(customer.aniversario_dia).padStart(2, '0')}/${String(customer.aniversario_mes).padStart(2, '0')}`
    : null;
  const supportingText = [customer.email, customer.telefone, birthday].filter(Boolean).join(' · ');
  const status = customer.ativo ? 'Ativo' : 'Inativo';

  return (
    <View style={styles.row}>
      <Pressable accessibilityRole="button" accessibilityLabel={`Editar ${customer.nome}. ${status}${supportingText ? `. ${supportingText}` : ''}`}
        accessibilityState={{ disabled }} onPress={onEdit} disabled={disabled}
        style={({ pressed }) => [styles.rowMain, pressed && styles.rowPressed]}>
        <View style={[styles.avatar, { backgroundColor: avatar.backgroundColor }]}>
          <Text style={[styles.initials, { color: avatar.color }]} numberOfLines={1} maxFontSizeMultiplier={1.3}>{initials}</Text>
        </View>
        <View style={styles.contact}>
          <Text style={styles.customerName} numberOfLines={1}>{customer.nome}</Text>
          {supportingText ? <Text style={styles.detail} numberOfLines={2}>{supportingText}</Text> : null}
        </View>
        {!customer.ativo ? <Text style={styles.inactive}>Inativo</Text> : null}
      </Pressable>
      <Pressable accessibilityRole="button" accessibilityLabel={`Opções de ${customer.nome}`}
        accessibilityState={{ disabled }} onPress={onStatus} disabled={disabled}
        style={({ pressed }) => [styles.rowOptions, pressed && styles.rowPressed]}>
        <AppIcon name="more" size={23} color={colors.secondary} />
      </Pressable>
    </View>
  );
}

function CustomerForm({ apiUrl, token, onExpired, onBusyChange, id, data, onCancel, onSaved }: {
  apiUrl: string; token: string; onExpired: () => void; onBusyChange: (busy: boolean) => void;
  id?: number; data: CustomerInput; onCancel: () => void; onSaved: () => void;
}) {
  const [draft, setDraft] = useState(data);
  const [fieldErrors, setFieldErrors] = useState<Readonly<Record<string, string>>>({});
  const { busy, error, run } = useAction(onExpired, onBusyChange);

  useEffect(() => {
    const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
      if (!busy) onCancel();
      return true;
    });
    return () => subscription.remove();
  }, [busy, onCancel]);

  function field(key: keyof CustomerInput) {
    return {
      value: draft[key], disabled: busy, error: fieldErrors[key], inWorkspace: true,
      onChange: (value: string) => {
        setDraft(previous => ({ ...previous, [key]: value }));
        setFieldErrors(previous => {
          const remaining = { ...previous };
          delete remaining[key];
          if (key === 'aniversario_dia' || key === 'aniversario_mes') {
            delete remaining.aniversario_dia;
            delete remaining.aniversario_mes;
          }
          return remaining;
        });
      },
    };
  }

  function submit() {
    void run(async () => {
      setFieldErrors({});
      try {
        await saveCustomer(apiUrl, token, draft, id);
      } catch (reason) {
        if (reason instanceof ApiError && reason.status === 422
          && Object.keys(emptyForm).some(key => reason.fieldErrors[key])) {
          setFieldErrors(reason.fieldErrors);
          return;
        }
        throw reason;
      }
      onSaved();
    });
  }

  const firstFieldError = Object.keys(emptyForm).map(key => fieldErrors[key]).find(Boolean);
  return (
    <AccountPage title={id === undefined ? 'Novo cliente' : 'Editar cliente'} icon="team" inWorkspace>
      <Card>
        <Text accessibilityRole="header" style={workspace.formSectionTitle}>Dados do cliente</Text>
        <Field label="Nome (obrigatório)" icon="person" {...field('nome')} inputProps={{ maxLength: 255 }} />
        <Field label="Telefone" icon="phone" {...field('telefone')} inputProps={{ keyboardType: 'phone-pad', maxLength: 40 }} />
        <Field label="E-mail" icon="mail" {...field('email')} kind="email" />
        <View style={styles.birthday}>
          <View style={styles.dateField}>
            <Field label="Dia do aniversário" icon="calendar" {...field('aniversario_dia')}
              inputProps={{ keyboardType: 'number-pad', maxLength: 2 }} />
          </View>
          <View style={styles.dateField}>
            <Field label="Mês do aniversário" icon="calendar" {...field('aniversario_mes')}
              inputProps={{ keyboardType: 'number-pad', maxLength: 2 }} />
          </View>
        </View>
        <Text style={styles.detail}>Preencha dia e mês juntos ou deixe os dois em branco.</Text>
        <Field label="Observações" icon="note" {...field('observacoes')} inputProps={{ multiline: true, maxLength: 5000 }} />
        <View style={workspace.formFooter}>
          <Feedback error={error ?? firstFieldError ?? null} />
          <Action label={busy ? 'Salvando…' : id === undefined ? 'Cadastrar cliente' : 'Salvar alterações'}
            disabled={busy} run={submit} inWorkspace />
          <Action label="Cancelar" run={onCancel} disabled={busy} secondary inWorkspace />
        </View>
      </Card>
    </AccountPage>
  );
}

const styles = StyleSheet.create({
  list: { alignSelf: 'center', width: '100%', maxWidth: 640, paddingBottom: 20 },
  listHeader: { paddingHorizontal: 16, paddingTop: 18, paddingBottom: 12, gap: 12 },
  listHeading: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 10, flexWrap: 'wrap' },
  listTitle: { ...shared.pageTitle, fontSize: 25 },
  add: {
    flexDirection: 'row', gap: 6, alignItems: 'center', minHeight: 44, paddingHorizontal: 11, paddingVertical: 7,
    borderRadius: 24, backgroundColor: workspaceColors.primary,
  },
  addText: { color: workspaceColors.surface, fontWeight: '700', fontSize: 14 },
  filters: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  filter: {
    justifyContent: 'center', minHeight: 44, paddingHorizontal: 18, paddingVertical: 6, borderRadius: 24,
    borderWidth: 1, borderColor: workspaceColors.border, backgroundColor: workspaceColors.surface,
  },
  selectedFilter: { backgroundColor: workspaceColors.selected, borderColor: workspaceColors.fieldBorder },
  filterText: { color: colors.secondary, fontSize: 14, fontWeight: '600' },
  selectedFilterText: { color: colors.accentDark, fontWeight: '700' },
  pressed: { opacity: .72 },
  empty: { alignItems: 'center', gap: 8, paddingHorizontal: 24, paddingVertical: 26 },
  emptyTitle: { color: colors.ink, fontSize: 15, fontWeight: '600', textAlign: 'center' },
  row: { ...workspace.panel, marginHorizontal: 16, marginBottom: 10, flexDirection: 'row', backgroundColor: workspaceColors.surface },
  rowMain: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 68, paddingVertical: 10, paddingStart: 16, paddingEnd: 4 },
  rowPressed: { backgroundColor: workspaceColors.selected },
  avatar: { width: 42, height: 42, borderRadius: 21, justifyContent: 'center', alignItems: 'center' },
  initials: { fontWeight: '700', fontSize: 14 },
  contact: { flex: 1, minWidth: 0, gap: 3 },
  customerName: { color: colors.ink, fontWeight: '700', fontSize: 15 },
  detail: { color: colors.secondary, fontSize: 13 },
  inactive: { backgroundColor: workspaceColors.background, color: colors.secondary, paddingHorizontal: 6, paddingVertical: 3, borderRadius: 6, fontSize: 12, maxWidth: '34%' },
  rowOptions: { alignItems: 'center', justifyContent: 'center', minWidth: 48, minHeight: 48 },
  separator: { height: 0 },
  birthday: { flexDirection: 'row', gap: 10 },
  dateField: { flex: 1, minWidth: 0 },
});
