import { Card, IconButton } from './components/ui';
import { Avatar } from './Avatar';
import { useEffect, useState } from 'react';
import { ActivityIndicator, AppState, FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { ApiError, getDailyAgenda, type Appointment, type AppointmentStatus, type DailyAgenda, type Session } from './api';
import { appointmentTime, dayInZone, dayLabel, shiftDay } from './dates';
import { colors, shared, workspace, workspaceColors } from './theme';
import { AppIcon } from './AppIcon';

type Props = {
  apiUrl: string; session: Session; onExpired: () => void;
};

type AgendaResult = {
  day: string;
  revision: number;
  outcome: { agenda: DailyAgenda } | { error: string; retry: boolean };
};

const badges: Record<AppointmentStatus, { label: string; ink: string; background: string }> = {
  agendado: { label: 'Agendado', ink: colors.warm, background: colors.warmSoft },
  confirmado: { label: 'Confirmado', ink: colors.accent, background: colors.accentSoft },
  cancelado: { label: 'Cancelado', ink: colors.danger, background: colors.dangerSoft },
  finalizado: { label: 'Finalizado', ink: colors.secondary, background: colors.sand },
};

function AgendaCard({ item, timeZone, apiUrl, token }: { item: Appointment; timeZone: string; apiUrl:string; token:string }) {
  const badge = badges[item.status];
  return (
    <Card style={styles.appointment}>
      <View style={styles.hours}>
        <Text style={styles.startTime}>{appointmentTime(item.inicio, timeZone)}</Text>
        <Text style={styles.endTime}>{appointmentTime(item.fim, timeZone)}</Text>
      </View>
      <Avatar name={item.profissional.nome} uri={item.profissional.foto_url} apiUrl={apiUrl} token={token} size={38}/>
      <View style={styles.appointmentBody}>
        <Text style={styles.client}>{item.cliente.nome}</Text>
        <Text style={styles.professional}>{item.profissional.nome}</Text>
        <Text style={[styles.badge, { color: badge.ink, backgroundColor: badge.background }]}>{badge.label}</Text>
      </View>
    </Card>
  );
}

export function AgendaScreen({ apiUrl, session, onExpired }: Props) {
  const { access_token: token, empresa, usuario } = session;
  const [selectedDay, setSelectedDay] = useState<string | null>(null);
  const [timeZone, setTimeZone] = useState(empresa.fuso);
  const [today, setToday] = useState(() => dayInZone(empresa.fuso));
  const [revision, setRevision] = useState(0);
  const [result, setResult] = useState<AgendaResult | null>(null);
  const day = selectedDay ?? today;
  const outcome = result?.day === day && result.revision === revision ? result.outcome : null;
  const agenda = outcome && 'agenda' in outcome ? outcome.agenda : null;
  const error = outcome && 'error' in outcome ? outcome : null;
  const refreshing = !outcome && result?.day === day;

  useEffect(() => {
    const updateToday = () => setToday(dayInZone(timeZone));
    const timer = setInterval(updateToday, 60_000);
    const listener = AppState.addEventListener('change', state => {
      if (state === 'active') {
        updateToday();
        setRevision(value => value + 1);
      }
    });
    return () => {
      clearInterval(timer);
      listener.remove();
    };
  }, [timeZone]);

  useEffect(() => {
    const controller = new AbortController();
    getDailyAgenda(apiUrl, token, day, controller.signal)
      .then(data => {
        if (controller.signal.aborted) return;
        setTimeZone(data.fuso);
        setToday(dayInZone(data.fuso));
        setResult({ day, revision, outcome: { agenda: data } });
      })
      .catch((reason: unknown) => {
        if (controller.signal.aborted) return;
        if (reason instanceof ApiError && reason.status === 401) {
          onExpired();
          return;
        }
        const forbidden = reason instanceof ApiError && reason.status === 403;
        setResult({ day, revision, outcome: {
          error: forbidden ? 'Seu perfil não tem acesso a esta agenda.'
            : reason instanceof ApiError && reason.status === 0 ? reason.message : 'Não foi possível carregar a agenda.',
          retry: !forbidden,
        } });
      });
    return () => controller.abort();
  }, [apiUrl, day, onExpired, revision, token]);

  function moveDay(amount: number) {
    setSelectedDay(previous => shiftDay(previous ?? today, amount));
  }

  const refresh = () => setRevision(value => value + 1);
  const appointments = agenda?.agendamentos ?? [];

  function goToToday() {
    setToday(dayInZone(timeZone));
    setSelectedDay(null);
    refresh();
  }

  return (
    <View style={workspace.screen}>
      <FlatList
        data={appointments}
        keyExtractor={item => String(item.id)}
        renderItem={({ item }) => <AgendaCard item={item} timeZone={agenda?.fuso ?? timeZone} apiUrl={apiUrl} token={token} />}
        contentContainerStyle={styles.list}
        refreshing={refreshing}
        onRefresh={refresh}
        ListHeaderComponent={(
          <View style={styles.header}>
            <View style={styles.account}>
              <AppIcon name="person" size={21} />
              <View style={styles.accountText}>
                <Text style={styles.company}>{empresa.nome}</Text>
                <Text style={styles.user}>{usuario.nome}</Text>
              </View>
            </View>
            <View style={styles.heading}>
              <Text accessibilityRole="header" style={styles.title}>Agenda</Text>
              <Pressable accessibilityRole="button" accessibilityLabel="Voltar para hoje" onPress={goToToday} style={styles.today}>
                <Text style={styles.todayText}>Hoje</Text>
              </Pressable>
            </View>
            <View style={styles.dayPicker}>
              <IconButton icon="back" label="Dia anterior" onPress={() => moveDay(-1)} />
              <Text accessibilityLiveRegion="polite" style={styles.date}>{dayLabel(agenda?.data ?? day)}</Text>
              <IconButton icon="next" label="Próximo dia" onPress={() => moveDay(1)} />
            </View>
            {agenda && appointments.length > 0 ? (
              <Text style={styles.count}>{appointments.length === 1 ? '1 agendamento' : `${appointments.length} agendamentos`}</Text>
            ) : null}
          </View>
        )}
        ListEmptyComponent={outcome === null ? (
          <View style={styles.empty}>
            {refreshing ? null : <ActivityIndicator color={colors.accent} accessibilityLabel="Carregando agenda" />}
          </View>
        ) : error ? (
          <View style={styles.empty}>
            <Text accessibilityRole="alert" style={styles.emptyTitle}>{error.error}</Text>
            {error.retry ? (
              <Pressable accessibilityRole="button" onPress={refresh} style={styles.retry}>
                <Text style={styles.todayText}>Tentar novamente</Text>
              </Pressable>
            ) : null}
          </View>
        ) : (
          <View style={styles.empty}>
            <AppIcon name="calendar" size={26} />
            <Text style={styles.emptyTitle}>Sem agendamentos</Text>
            <Text style={styles.emptyBody}>Nenhum atendimento para este dia.</Text>
          </View>
        )}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  list: { width: '100%', maxWidth: 660, alignSelf: 'center', paddingHorizontal: 20, paddingBottom: 32, gap: 10 },
  header: { gap: 20, paddingTop: 12, marginBottom: 5 },
  account: { ...workspace.panel, flexDirection: 'row', alignItems: 'center', gap: 12, padding: 16 },
  accountText: { flex: 1, gap: 4 },
  company: { color: colors.accentDark, fontSize: 17, fontWeight: '700' },
  user: { color: colors.secondary, fontSize: 14 },
  heading: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 },
  title: shared.pageTitle,
  today: { minHeight: 44, paddingHorizontal: 16, justifyContent: 'center', borderRadius: 12, backgroundColor: workspaceColors.selected },
  todayText: { color: colors.accentDark, fontWeight: '700', textAlign: 'center' },
  dayPicker: { ...workspace.panel, flexDirection: 'row', alignItems: 'center', gap: 6, padding: 7 },
  date: { flex: 1, textAlign: 'center', color: colors.ink, fontSize: 15, fontWeight: '700' },
  count: { marginLeft: 2, color: colors.secondary, fontSize: 14, fontWeight: '600' },
  appointment: { flexDirection: 'row', gap: 12, padding: 18 },
  hours: { minWidth: 59, gap: 4, borderRightWidth: 1, borderColor: colors.border, paddingRight: 10 },
  startTime: { color: colors.accentDark, fontWeight: '800', fontSize: 16, fontVariant: ['tabular-nums'] },
  endTime: { color: colors.muted, fontSize: 13, fontVariant: ['tabular-nums'] },
  appointmentBody: { flex: 1, alignItems: 'flex-start', gap: 4 },
  client: { color: colors.ink, fontSize: 17, fontWeight: '700' },
  professional: { color: colors.secondary, fontSize: 14 },
  badge: { marginTop: 5, paddingHorizontal: 9, paddingVertical: 4, borderRadius: 20, fontSize: 12, fontWeight: '700' },
  empty: { paddingHorizontal: 18, paddingVertical: 30, gap: 8, alignItems: 'center' },
  emptyTitle: { color: colors.ink, fontSize: 17, fontWeight: '700', textAlign: 'center' },
  emptyBody: { color: colors.secondary, fontSize: 15, textAlign: 'center' },
  retry: { minHeight: 44, justifyContent: 'center', paddingHorizontal: 12 },
});
