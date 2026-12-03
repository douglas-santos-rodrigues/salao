import { Card } from './components/ui';
import { Avatar } from './Avatar';
import { useEffect, useState } from 'react';
import { ActivityIndicator, AppState, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { ApiError, getDailyAgenda, type DailyAgenda, type Session } from './api';
import { AuthButton, authColors } from './AuthAppearance';
import { appointmentTime, dayInZone } from './dates';
import { workspaceIcons, type WorkspacePage } from './workspaceCatalog';
import { AppIcon } from './AppIcon';
import { colors, workspace, workspaceColors } from './theme';

const monthLabel = new Intl.DateTimeFormat('pt-BR', { month: 'short', timeZone: 'UTC' });
const shortcuts: { page: WorkspacePage; label: string }[] = [
  { page: 'agenda', label: 'Agenda' },
  { page: 'equipe', label: 'Equipe' },
  { page: 'conta', label: 'Minha conta' },
];

export function HomeScreen({ apiUrl, session, admin, onExpired, onNavigate }: {
  apiUrl: string; session: Session; admin: boolean; onExpired: () => void;
  onNavigate: (page: WorkspacePage) => void;
}) {
  const [now, setNow] = useState(Date.now);
  const [revision, setRevision] = useState(0);
  const [result, setResult] = useState<{
    day: string;
    revision: number;
    agenda?: DailyAgenda;
    error?: string;
  }>();
  const day = dayInZone(session.empresa.fuso, new Date(now));
  const current = result?.day === day && result.revision === revision ? result : undefined;
  const date = new Date(day + 'T12:00:00Z');
  const month = monthLabel.format(date).replace('.', '');
  const upcoming = (current?.agenda?.agendamentos ?? [])
    .filter(item => (item.status === 'agendado' || item.status === 'confirmado') && Date.parse(item.inicio) >= now)
    .sort((first, second) => Date.parse(first.inicio) - Date.parse(second.inicio))
    .slice(0, 3);
  const name = session.usuario.nome.trim().split(/\s+/)[0];

  function refresh() {
    setNow(Date.now());
    setRevision(value => value + 1);
  }

  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 60_000);
    const listener = AppState.addEventListener('change', state => {
      if (state === 'active') refresh();
    });
    return () => { clearInterval(timer); listener.remove(); };
  }, []);

  useEffect(() => {
    const controller = new AbortController();
    getDailyAgenda(apiUrl, session.access_token, day, controller.signal)
      .then(agenda => {
        if (!controller.signal.aborted) setResult({ day, revision, agenda });
      })
      .catch((reason: unknown) => {
        if (controller.signal.aborted) return;
        if (reason instanceof ApiError && reason.status === 401) {
          onExpired();
          return;
        }
        const error = reason instanceof ApiError && reason.status === 403
          ? 'Seu perfil não tem acesso à agenda.'
          : 'Não foi possível carregar a agenda. Puxe para atualizar.';
        setResult({ day, revision, error });
      });
    return () => controller.abort();
  }, [apiUrl, session.access_token, day, revision, onExpired]);

  return (
    <ScrollView style={styles.screen} contentContainerStyle={styles.scroll}
      refreshControl={<RefreshControl refreshing={!current && result?.day === day} onRefresh={refresh} tintColor={authColors.accent} />}>
      <View style={styles.content}>
        <View style={styles.greeting}>
          <View style={styles.avatar}><Text style={styles.initial}>{name.charAt(0).toUpperCase()}</Text></View>
          <View style={styles.greetingCopy}>
            <Text accessibilityRole="header" style={styles.title}>Olá, {name}</Text>
            <Text style={styles.muted}>{session.empresa.nome}</Text>
          </View>
        </View>

        <Card style={styles.hero}>
          <View style={styles.heroCopy}>
            <Text style={styles.heroOverline}>SEU DIA, ORGANIZADO</Text>
            <Text style={styles.heroTitle}>Tudo pronto para hoje?</Text>
            <Text style={styles.heroText}>Acompanhe os horários e organize os atendimentos.</Text>
            <AuthButton label="Ver agenda" onPress={() => onNavigate('agenda')} light arrow />
          </View>
          <View style={styles.heroSymbol}><AppIcon name="calendar" size={36} color="#FFFFFF" /></View>
        </Card>

        <View style={styles.shortcuts}>
          {shortcuts.filter(item => admin || item.page !== 'equipe').map(item => (
            <Pressable key={item.page} accessibilityRole="button" accessibilityLabel={item.label}
              onPress={() => onNavigate(item.page)} style={({ pressed }) => [styles.shortcut, pressed && styles.pressed]}>
              <View style={styles.shortcutIcon}><AppIcon name={workspaceIcons[item.page]} size={22} color={colors.ink} /></View>
              <Text style={styles.shortcutLabel}>{item.label}</Text>
            </Pressable>
          ))}
        </View>

        <View style={styles.agenda}>
          <View style={styles.sectionHeading}>
            <AppIcon name="clock" size={19} />
            <Text accessibilityRole="header" style={styles.sectionTitle}>Próximos atendimentos de hoje</Text>
          </View>
          {!current ? <ActivityIndicator accessibilityLabel="Carregando atendimentos" color={authColors.accent} /> : current.error ? (
            <Text accessibilityRole="alert" style={styles.empty}>{current.error}</Text>
          ) : upcoming.length === 0 ? (
            <Text style={styles.empty}>Nenhum atendimento restante hoje.</Text>
          ) : upcoming.map(item => (
            <Pressable key={item.id} accessibilityRole="button" onPress={() => onNavigate('agenda')}
              style={({ pressed }) => [styles.appointment, pressed && styles.pressed]}>
              <View style={styles.date}>
                <Text style={styles.day}>{date.getUTCDate()}</Text><Text style={styles.month}>{month}</Text>
              </View>
              <Avatar name={item.profissional.nome} uri={item.profissional.foto_url} apiUrl={apiUrl} token={session.access_token} size={36}/>
              <View style={styles.appointmentCopy}>
                <Text style={styles.client}>{item.cliente.nome}</Text>
                <Text style={styles.muted}>{appointmentTime(item.inicio, current.agenda?.fuso ?? session.empresa.fuso)} · {item.profissional.nome}</Text>
              </View>
              <AppIcon name="next" size={18} />
            </Pressable>
          ))}
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: workspace.screen,
  scroll: { paddingHorizontal: 18, paddingTop: 18, paddingBottom: 24 },
  content: { width: '100%', maxWidth: 560, alignSelf: 'center', gap: 18 },
  greeting: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  greetingCopy: { flex: 1, gap: 3 },
  avatar: { width: 44, height: 44, borderRadius: 22, backgroundColor: colors.sandDeep, alignItems: 'center', justifyContent: 'center' },
  initial: { color: authColors.accent, fontWeight: '800', fontSize: 20 },
  title: { color: authColors.ink, fontSize: 24, fontWeight: '700' },
  muted: { color: authColors.muted, fontSize: 14 },
  hero: { flexDirection: 'row', backgroundColor: colors.ink, borderColor: colors.ink, minHeight: 190, padding: 20, alignItems: 'center', gap: 10 },
  heroCopy: { flex: 1, gap: 12 },
  heroOverline: { color: '#C1C8D6', fontSize: 10, fontWeight: '600', letterSpacing: 1.5 },
  heroTitle: { color: '#FFFFFF', fontSize: 25, lineHeight: 30, fontWeight: '600', letterSpacing: -.7 },
  heroText: { color: '#C1C8D6', fontSize: 14, lineHeight: 21 },
  heroSymbol: { width: 58, height: 70, borderRadius: 22, backgroundColor: '#2D3547', alignItems: 'center', justifyContent: 'center' },
  shortcuts: { flexDirection: 'row', gap: 9 },
  shortcut: { ...workspace.panel, flex: 1, minHeight: 104, padding: 12, alignItems: 'center', justifyContent: 'center', gap: 10 },
  shortcutIcon: { height: 38, width: 38, borderRadius: 14, backgroundColor: colors.sand, alignItems: 'center', justifyContent: 'center' },
  shortcutLabel: { color: authColors.ink, fontWeight: '700', fontSize: 13, textAlign: 'center' },
  pressed: { opacity: 0.76 },
  agenda: { gap: 8 },
  sectionHeading: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  sectionTitle: { flex: 1, color: authColors.ink, fontWeight: '600', fontSize: 17 },
  empty: { ...workspace.panel, padding: 14, color: authColors.muted, fontSize: 14 },
  appointment: { ...workspace.panel, flexDirection: 'row', alignItems: 'center', gap: 10, padding: 14 },
  appointmentCopy: { flex: 1, gap: 3 },
  date: { minWidth: 43, padding: 5, borderRadius: 9, backgroundColor: workspaceColors.selected, alignItems: 'center' },
  day: { color: authColors.ink, fontSize: 18, fontWeight: '800' },
  month: { color: authColors.muted, fontSize: 11, textTransform: 'uppercase' },
  client: { color: authColors.ink, fontSize: 15, fontWeight: '700' },
});
