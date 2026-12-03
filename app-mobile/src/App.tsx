import { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Platform, Pressable, StatusBar, StyleSheet, Text, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { DeletionScreen, FirstPasswordScreen, RegistrationScreen } from './AccountScreens';
import { BookingLinkScreen } from './BookingLinkScreen';
import { AgendaScreen } from './AgendaScreen';
import { CustomersScreen } from './CustomersScreen';
import { ServicesScreen } from './ServicesScreen';
import { LoginScreen } from './LoginScreen';
import { HomeScreen } from './HomeScreen';
import { WelcomeScreen } from './WelcomeScreen';
import { TeamScreen } from './TeamScreen';
import { ProfileScreen } from './ProfileScreen';
import { resolveApiUrl, revokeSession, signIn, type Credentials, type Session } from './api';
import { clearSession, restoreSession, saveSession } from './sessionStore';
import { colors, shared } from './theme';
import { WorkspaceMenu } from './WorkspaceMenu';
import type { WorkspacePage } from './workspaceCatalog';

function getApiUrl(): string {
  const host = Platform.OS === 'android' ? '10.0.2.2' : '127.0.0.1';
  return resolveApiUrl(process.env.EXPO_PUBLIC_API_URL, `http://${host}:8000/api/v1`, __DEV__);
}

export default function App() {
  const [apiUrl, setApiUrl] = useState<string | null>(null);
  const [session, setSession] = useState<Session | null>(null);
  const [booting, setBooting] = useState(true);
  const [ending, setEnding] = useState(false);
  const [logoutFailed, setLogoutFailed] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);
  const [workspaceBusy, setWorkspaceBusy] = useState(false);
  const [page, setPage] = useState<WorkspacePage | 'exclusao'>('inicio');
  const [accessPage, setAccessPage] = useState<'welcome' | 'login' | 'register'>('welcome');
  const [registerOrigin, setRegisterOrigin] = useState<'welcome' | 'login'>('welcome');
  const isEnding = useRef(false);

  useEffect(() => {
    let active = true;

    async function restore() {
      let url: string | undefined;
      try {
        url = getApiUrl();
        if (!active) return;
        setApiUrl(url);
        const stored = await restoreSession(url);
        if (active) setSession(stored);
      } catch (error) {
        if (active) setNotice(!url && error instanceof Error ? error.message
          : 'Não foi possível recuperar a sessão. Entre novamente.');
      } finally {
        if (active) setBooting(false);
      }
    }

    void restore();
    return () => { active = false; };
  }, []);

  const endSession = useCallback(async (expired: boolean, message?: string) => {
    if (!session || !apiUrl || isEnding.current) return;
    isEnding.current = true;
    setEnding(true);
    setLogoutFailed(false);

    let feedback = message ?? (expired ? 'Sua sessão expirou. Entre novamente.' : null);
    let cleared = false;
    try {
      await clearSession();
      cleared = true;
    } catch {
      feedback = 'Não foi possível limpar os dados da sessão neste aparelho.';
    }

    let confirmed = expired;
    if (!expired || !cleared) {
      try {
        await revokeSession(apiUrl, session.access_token);
        confirmed = true;
      } catch {
        feedback = cleared ? 'Sessão apagada deste aparelho. O servidor está indisponível para confirmar a saída.'
          : 'Não foi possível limpar a sessão neste aparelho nem confirmar a saída com o servidor.';
      }
    }

    if (cleared || confirmed) {
      setSession(null);
      setPage('inicio');
      setAccessPage(feedback ? 'login' : 'welcome');
    } else {
      setLogoutFailed(true);
    }
    setNotice(feedback);
    setEnding(false);
    isEnding.current = false;
  }, [apiUrl, session]);

  const onExpired = useCallback(() => { void endSession(true); }, [endSession]);

  useEffect(() => {
    if (!session) return;
    const remaining = Date.parse(session.expira_em) - Date.now();
    const timer = setTimeout(onExpired, Math.max(0, remaining));
    return () => clearTimeout(timer);
  }, [onExpired, session]);

  async function onSignIn(credentials: Credentials, staySignedIn: boolean) {
    const url = apiUrl ?? getApiUrl();
    const nextSession = await signIn(url, credentials);
    try {
      if (staySignedIn) {
        await saveSession(url, nextSession);
      } else {
        await clearSession();
      }
    } catch {
      void revokeSession(url, nextSession.access_token).catch(() => undefined);
      throw new Error('Não foi possível configurar a sessão neste aparelho. Tente entrar novamente.');
    }

    setApiUrl(url);
    setNotice(null);
    setSession(nextSession);
  }

  function openRegistration(origin: 'welcome' | 'login') {
    try {
      if (!apiUrl) setApiUrl(getApiUrl());
      setRegisterOrigin(origin);
      setAccessPage('register');
    } catch (error) {
      if (error instanceof Error) setNotice(error.message);
    }
  }

  const backToWelcome = useCallback(() => setAccessPage('welcome'), []);
  const backFromRegistration = useCallback(() => setAccessPage(registerOrigin), [registerOrigin]);

  let screen;
  if (logoutFailed) {
    screen = (
      <SafeAreaView style={shared.screen}>
        <View style={styles.pending}>
          <Text accessibilityRole="alert" style={shared.notice}>{notice}</Text>
          <Pressable accessibilityRole="button" onPress={() => { void endSession(false); }} style={[shared.button, shared.buttonPrimary]}>
            <Text style={shared.buttonText}>Tentar sair novamente</Text>
          </Pressable>
        </View>
      </SafeAreaView>
    );
  } else if (booting || ending) {
    screen = (
      <SafeAreaView style={shared.screen}>
        <View style={styles.pending}>
          <ActivityIndicator size="large" color={colors.accent} />
          <Text style={styles.pendingText}>{ending ? 'Encerrando sessão…' : 'Carregando…'}</Text>
        </View>
      </SafeAreaView>
    );
  } else if (session && apiUrl) {
    const onSignOut = () => { void endSession(false); };
    const signedIn = { apiUrl, token: session.access_token, onExpired };
    if (session.troca_senha_obrigatoria) {
      screen = <FirstPasswordScreen {...signedIn} onSignOut={onSignOut}
        onDone={() => { void endSession(false, 'Senha alterada. Entre com a nova senha.'); }} />;
    } else {
      const admin = session.usuario.perfil === 'gestor';
      const activePage = page === 'conta' || page === 'exclusao' ? 'conta'
        : (page === 'equipe' || page === 'link') && !admin ? 'inicio' : page;
      let content;
      if (page === 'exclusao') {
        content = <DeletionScreen {...signedIn} onBack={() => setPage('conta')} onBusyChange={setWorkspaceBusy} />;
      } else if (activePage === 'conta') {
        content = (
          <ProfileScreen session={session} onSignOut={onSignOut} onDeletion={() => setPage('exclusao')} />
        );
      } else if (activePage === 'link') {
        content = <BookingLinkScreen {...signedIn} onBusyChange={setWorkspaceBusy} />;
      } else if (activePage === 'equipe') {
        content = <TeamScreen {...signedIn} onBusyChange={setWorkspaceBusy} />;
      } else if (activePage === 'clientes') {
        content = <CustomersScreen {...signedIn} onBusyChange={setWorkspaceBusy} />;
      } else if (activePage === 'servicos') {
        content = <ServicesScreen {...signedIn} onBusyChange={setWorkspaceBusy} />;
      } else if (activePage === 'inicio') {
        content = <HomeScreen {...{ apiUrl, session, admin, onExpired }} onNavigate={setPage} />;
      } else {
        content = <AgendaScreen apiUrl={apiUrl} session={session} onExpired={onExpired} />;
      }
      screen = <WorkspaceMenu admin={admin} page={activePage} busy={workspaceBusy} onNavigate={setPage}>{content}</WorkspaceMenu>;
    }
  } else if (accessPage === 'register' && apiUrl) {
    screen = <RegistrationScreen apiUrl={apiUrl} onBack={backFromRegistration}
      backLabel={registerOrigin === 'login' ? 'Voltar para o login' : 'Voltar para a abertura'} />;
  } else if (accessPage === 'login') {
    screen = <LoginScreen onSignIn={onSignIn} notice={notice} onBack={backToWelcome}
      onRegister={() => openRegistration('login')} />;
  } else {
    screen = <WelcomeScreen onLogin={() => setAccessPage('login')} onRegister={() => openRegistration('welcome')} notice={notice} />;
  }

  return (
    <SafeAreaProvider>
      <StatusBar barStyle={!booting && !ending && !logoutFailed && !session && accessPage === 'welcome' ? 'light-content' : 'dark-content'} />
      {screen}
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  pending: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 12, padding: 24 },
  pendingText: { color: colors.secondary, fontSize: 15 },
});
