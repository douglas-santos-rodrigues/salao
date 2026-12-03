import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react';
import { BackHandler, KeyboardAvoidingView, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ApiError, changePassword, registerCompany, requestDeletion } from './api';
import { colors, shared, workspace } from './theme';
import { type IconName } from './AppIcon';
import { Action, Field, PageHeading } from './components/ui';
export { Action, Field } from './components/ui';

export function AccountPage({ title, icon, children, inWorkspace = false }: {
  title: string; icon: IconName; children: ReactNode; inWorkspace?: boolean;
}) {
  return (
    <SafeAreaView edges={inWorkspace ? [] : undefined} style={inWorkspace ? workspace.screen : shared.screen}>
      <KeyboardAvoidingView style={styles.fill} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.scroll}>
          <View style={styles.content}>
            <PageHeading title={title} icon={icon} />
            {children}
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

export function Feedback({ error, success }: { error: string | null; success?: string | null }) {
  return error || success
    ? <Text accessibilityRole={error ? 'alert' : undefined} accessibilityLiveRegion="polite" style={error ? shared.notice : styles.success}>{error ?? success}</Text>
    : null;
}

export function useAction(onExpired?: () => void, onBusyChange?: (busy: boolean) => void) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const inFlight = useRef(false);

  const run = useCallback(async (action: () => Promise<void>) => {
    if (inFlight.current) return;
    inFlight.current = true;
    setBusy(true);
    onBusyChange?.(true);
    setError(null);
    try {
      await action();
    } catch (reason) {
      if (onExpired && reason instanceof ApiError && reason.status === 401) onExpired();
      else setError(reason instanceof Error ? reason.message : 'Não foi possível concluir a operação.');
    } finally {
      inFlight.current = false;
      setBusy(false);
      onBusyChange?.(false);
    }
  }, [onExpired, onBusyChange]);

  return { busy, error, run, clearError: () => setError(null) };
}

export function RegistrationScreen({ apiUrl, onBack, backLabel }: {
  apiUrl: string; onBack: () => void; backLabel: string;
}) {
  const [name, setName] = useState('');
  const [company, setCompany] = useState('');
  const [email, setEmail] = useState('');
  const [sent, setSent] = useState(false);
  const { error, busy, run } = useAction();

  useEffect(() => {
    const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
      if (!busy) onBack();
      return true;
    });
    return () => subscription.remove();
  }, [busy, onBack]);

  return (
    <AccountPage title="Cadastrar barbearia" icon="plus">
      <Text style={styles.body}>Abra o link que chegar por e-mail para definir a senha e criar a conta Admin.</Text>
      {sent ? <Feedback error={null} success={`Confirmação solicitada para ${email.trim()}.`} /> : (
        <>
          <Field icon="home" label="Nome da barbearia" value={company} onChange={setCompany} disabled={busy} />
          <Field icon="person" label="Seu nome" value={name} onChange={setName} disabled={busy} />
          <Field label="E-mail" value={email} onChange={setEmail} kind="email" disabled={busy} />
          <Feedback error={error} />
          <Action label={busy ? 'Solicitando…' : 'Enviar confirmação'} disabled={busy || !name.trim() || !company.trim() || !email.trim()}
            run={() => { void run(async () => {
              await registerCompany(apiUrl, { nome: name, empresa_nome: company, email });
              setSent(true);
            }); }}
          />
        </>
      )}
      <Action label={backLabel} run={onBack} secondary disabled={busy} />
    </AccountPage>
  );
}

type SignedIn = { apiUrl: string; token: string; onExpired: () => void };

export function FirstPasswordScreen({ apiUrl, token, onExpired, onDone, onSignOut }: SignedIn & {
  onDone: () => void; onSignOut: () => void;
}) {
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const { error, busy, run } = useAction(onExpired);

  return (
    <AccountPage title="Trocar senha temporária" icon="lock">
      <Text style={styles.body}>Defina uma nova senha para abrir a agenda.</Text>
      <Field label="Nova senha" value={password} onChange={setPassword} kind="new-password" disabled={busy} />
      <Field label="Confirme a nova senha" value={confirm} onChange={setConfirm} kind="new-password" disabled={busy} />
      <Feedback error={error} />
      <Action label={busy ? 'Salvando…' : 'Salvar senha'} disabled={busy || password.length < 8 || !confirm}
        run={() => { void run(async () => {
          if (password !== confirm) throw new Error('As senhas precisam ser iguais.');
          await changePassword(apiUrl, token, password, confirm);
          onDone();
        }); }}
      />
      <Action label="Sair" run={onSignOut} secondary disabled={busy} />
    </AccountPage>
  );
}

export function DeletionScreen({ apiUrl, token, onBack, onExpired, onBusyChange }: SignedIn & {
  onBack: () => void; onBusyChange: (busy: boolean) => void;
}) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [sent, setSent] = useState(false);
  const { error, busy, run } = useAction(onExpired, onBusyChange);

  return (
    <AccountPage title="Solicitar exclusão de conta" icon="lock" inWorkspace>
      <Text style={styles.body}>Confirme suas credenciais para solicitar a exclusão da sua conta individual. O encerramento da barbearia é um procedimento separado.</Text>
      {sent ? <Feedback error={null} success="Solicitação de exclusão registrada." /> : (
        <>
          <Field label="E-mail" value={email} onChange={setEmail} kind="email" disabled={busy} />
          <Field label="Senha" value={password} onChange={setPassword} kind="password" disabled={busy} />
          <Feedback error={error} />
          <Action label={busy ? 'Registrando…' : 'Solicitar exclusão'} disabled={busy || !email.trim() || !password}
            run={() => { void run(async () => {
              await requestDeletion(apiUrl, token, { email, senha: password });
              setPassword('');
              setSent(true);
            }); }}
          />
        </>
      )}
      <Action label="Voltar para Minha conta" run={onBack} secondary disabled={busy} />
    </AccountPage>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  scroll: { padding: 20, paddingBottom: 32 },
  content: { width: '100%', maxWidth: 640, alignSelf: 'center', gap: 14 },
  body: { color: colors.secondary, fontSize: 16, lineHeight: 23 },
  success: { backgroundColor: colors.accentSoft, color: colors.accentDark, borderRadius: 14, padding: 12 },
});
