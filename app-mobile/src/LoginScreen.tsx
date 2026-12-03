import { Field, Card } from './components/ui';
import { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator, BackHandler, KeyboardAvoidingView, Platform, Pressable, ScrollView,
  StyleSheet, Text, TextInput, View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ApiError, type Credentials } from './api';
import { colors, shared } from './theme';
import { AuthBrand, authColors } from './AuthAppearance';
import { AppIcon } from './AppIcon';

type Props = {
  onSignIn: (credentials: Credentials, staySignedIn: boolean) => Promise<void>;
  onRegister: () => void;
  onBack: () => void;
  notice: string | null;
};

export function LoginScreen({ onSignIn, onRegister, onBack, notice }: Props) {
  const [email, setEmail] = useState('');
  const [senha, setSenha] = useState('');
  const [staySignedIn, setStaySignedIn] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const inFlight = useRef(false);
  const passwordInput = useRef<TextInput>(null);

  useEffect(() => {
    const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
      if (!inFlight.current) onBack();
      return true;
    });
    return () => subscription.remove();
  }, [onBack]);

  async function submit() {
    if (inFlight.current) return;
    if (!email.trim() || !senha) {
      setError('Preencha o e-mail e a senha.');
      return;
    }

    inFlight.current = true;
    setBusy(true);
    setError(null);
    try {
      await onSignIn({ email: email.trim(), senha }, staySignedIn);
    } catch (reason) {
      if (reason instanceof ApiError && reason.status === 401) {
        setError('Confira o e-mail e a senha e tente novamente.');
      } else if (reason instanceof ApiError && reason.status === 429) {
        setError('Muitas tentativas. Aguarde um minuto antes de tentar novamente.');
      } else if (reason instanceof ApiError && reason.status === 422) {
        setError('Confira os dados informados para entrar.');
      } else if (reason instanceof ApiError && reason.status >= 500) {
        setError('O serviço está indisponível. Tente novamente em instantes.');
      } else {
        setError(reason instanceof Error ? reason.message : 'Não foi possível entrar. Tente novamente.');
      }
    } finally {
      inFlight.current = false;
      setBusy(false);
    }
  }

  return (
    <SafeAreaView style={styles.screen}>
      <KeyboardAvoidingView style={styles.fill} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.scroll}>
          <View style={styles.content}>
            <View style={styles.brandBlock}><AuthBrand /></View>
            <Pressable accessibilityRole="button" accessibilityLabel="Voltar para a abertura"
              disabled={busy} onPress={onBack} style={styles.back}>
              <AppIcon name="back" />
            </Pressable>
            <View style={styles.intro}>
              <Text accessibilityRole="header" style={styles.title}>Bem-vindo(a)</Text>
              <Text style={styles.subtitle}>Acesse sua conta para acompanhar a agenda e a equipe.</Text>
            </View>
            <Card style={styles.form}>
              <Field label="E-mail" icon="mail" kind="email" value={email} onChange={setEmail} disabled={busy}
                inputProps={{ returnKeyType: 'next', onSubmitEditing: () => passwordInput.current?.focus() }} />
              <Field label="Senha" kind="password" value={senha} onChange={setSenha} disabled={busy} inputRef={passwordInput}
                inputProps={{ maxLength: 128, returnKeyType: 'go', onSubmitEditing: () => { void submit(); } }} />
              <View style={styles.options}>
                <Pressable accessibilityRole="checkbox" accessibilityLabel="Lembrar-me"
                  accessibilityHint="Restaura sua sessão ao reabrir o aplicativo neste aparelho."
                  accessibilityState={{ checked: staySignedIn, disabled: busy }} disabled={busy}
                  onPress={() => setStaySignedIn(value => !value)} style={styles.remember}>
                  <View style={[styles.checkbox, staySignedIn && styles.checkboxChecked]}>
                    {staySignedIn && <AppIcon name="check" color={authColors.white} size={17} />}
                  </View>
                  <Text style={styles.rememberLabel}>Lembrar-me</Text>
                </Pressable>
                <View style={styles.recovery}>
                  <Unavailable label="Esqueci minha senha" />
                </View>
              </View>
              {error || notice ? <Text accessibilityRole="alert" style={shared.notice}>{error ?? notice}</Text> : null}
              <Pressable accessibilityRole="button" accessibilityState={{ busy, disabled: busy }} disabled={busy}
                onPress={() => { void submit(); }} style={({ pressed }) => [
                  styles.submit, pressed && shared.buttonPressed, busy && shared.buttonDisabled,
                ]}>
                {busy ? <ActivityIndicator color={colors.actionInk} accessibilityLabel="Entrando" /> : <Text style={styles.submitLabel}>Entrar</Text>}
              </Pressable>
            </Card>
            <View style={styles.social}>
              <View style={styles.divider}>
                <View style={styles.rule} /><Text style={styles.dividerLabel}>Ou continue com</Text><View style={styles.rule} />
              </View>
              <View style={styles.providers}>
                <Unavailable label="Google" symbol="G" boxed />
                <Unavailable label="Apple" boxed />
              </View>
            </View>
            <Pressable accessibilityRole="button" accessibilityLabel="Criar agora" disabled={busy} onPress={onRegister} style={styles.register}>
              <Text style={styles.registerLabel}>Ainda não tem uma conta? <Text style={styles.registerLink}>Criar agora</Text></Text>
            </Pressable>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function Unavailable({ label, symbol, boxed = false }: { label: string; symbol?: string; boxed?: boolean }) {
  return (
    <View accessible accessibilityLabel={label + ', indisponível'} accessibilityState={{ disabled: true }}
      style={boxed ? styles.provider : styles.recoveryContent}>
      <View style={styles.providerLabel}>
        {symbol && <Text style={styles.googleMark}>{symbol}</Text>}
        {label === 'Apple' && (
          <View style={styles.appleMark}>
            <View style={styles.appleBody} /><View style={styles.appleLeaf} /><View style={styles.appleBite} />
          </View>
        )}
        <Text style={styles.unavailableLabel}>{label}</Text>
      </View>
      <Text style={styles.unavailableHint}>Indisponível</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: authColors.cream, overflow: 'hidden' },
  fill: { flex: 1 },
  scroll: { flexGrow: 1, alignItems: 'center', paddingHorizontal: 20, paddingBottom: 19 },
  content: { flexGrow: 1, width: '100%', maxWidth: 440 },
  brandBlock: { paddingTop: 33 },
  back: { position: 'absolute', top: 3, left: -9, zIndex: 1, height: 46, width: 46, alignItems: 'center', justifyContent: 'center' },
  intro: { marginTop: 28, marginBottom: 24, gap: 6 },
  title: { color: authColors.ink, fontSize: 32, fontWeight: '800', letterSpacing: -0.9, lineHeight: 37 },
  subtitle: { color: authColors.muted, fontSize: 17, lineHeight: 24, maxWidth: 340 },
  form: { gap: 16 },
  options: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', columnGap: 10 },
  remember: { flexDirection: 'row', alignItems: 'center', gap: 7, minHeight: 46 },
  rememberLabel: { color: authColors.ink, fontSize: 14, fontWeight: '600' },
  checkbox: { width: 20, height: 20, borderWidth: 1.4, borderColor: authColors.accent, borderRadius: 4, alignItems: 'center', justifyContent: 'center' },
  checkboxChecked: { backgroundColor: authColors.accent },
  recovery: { marginLeft: 'auto' },
  recoveryContent: { alignItems: 'flex-end' },
  submit: { minHeight: 49, paddingVertical: 10, borderRadius: 30, backgroundColor: colors.action, alignItems: 'center', justifyContent: 'center' },
  submitLabel: { color: colors.actionInk, fontSize: 18, fontWeight: '800', textAlign: 'center', includeFontPadding: false },
  social: { gap: 19, marginTop: 30 },
  divider: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  rule: { flex: 1, height: 1, backgroundColor: authColors.border },
  dividerLabel: { color: authColors.ink, fontSize: 14, textAlign: 'center' },
  providers: { flexDirection: 'row', alignItems: 'stretch', gap: 11 },
  provider: { flex: 1, minHeight: 54, paddingVertical: 7, paddingHorizontal: 6, borderWidth: 1, borderColor: authColors.border, borderRadius: 19, alignItems: 'center', justifyContent: 'center' },
  providerLabel: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'center', gap: 6 },
  unavailableLabel: { color: authColors.accent, fontSize: 14, fontWeight: '600', textAlign: 'center' },
  unavailableHint: { color: authColors.muted, fontSize: 11, lineHeight: 15 },
  googleMark: { color: '#396AB6', fontSize: 16, fontWeight: '800' },
  appleMark: { width: 16, height: 17 },
  appleBody: { position: 'absolute', top: 5, left: 2, width: 12, height: 12, borderRadius: 5, backgroundColor: authColors.ink },
  appleLeaf: { position: 'absolute', top: 1, left: 8, width: 5, height: 4, borderTopLeftRadius: 5, borderBottomRightRadius: 5, backgroundColor: authColors.ink, transform: [{ rotate: '-24deg' }] },
  appleBite: { position: 'absolute', top: 5, right: 0, width: 5, height: 5, borderRadius: 3, backgroundColor: authColors.cream },
  register: { minHeight: 48, marginTop: 'auto', paddingTop: 19, justifyContent: 'center' },
  registerLabel: { color: authColors.ink, fontSize: 14, textAlign: 'center', lineHeight: 21 },
  registerLink: { color: authColors.accent, fontWeight: '800' },
});
