import { ScrollView, StyleSheet, Text, View } from 'react-native';
import type { Session } from './api';
import { Card, Action } from './components/ui';
import { AppIcon } from './AppIcon';
import { colors, workspace } from './theme';

const roles: Record<string, string> = { gestor: 'Admin', profissional: 'Profissional', recepcionista: 'Recepção' };

export function ProfileScreen({ session, onSignOut, onDeletion }: {
  session: Session; onSignOut: () => void; onDeletion: () => void;
}) {
  const initials = session.usuario.nome.trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toLocaleUpperCase('pt-BR');
  return <ScrollView style={workspace.screen} contentContainerStyle={styles.scroll}>
    <View style={styles.content}>
      <View style={styles.identity}>
        <View style={styles.avatar}><Text style={styles.initials}>{initials}</Text></View>
        <Text accessibilityRole="header" style={styles.name}>{session.usuario.nome}</Text>
        <Text style={styles.company}>{session.empresa.nome}</Text>
        <Text style={styles.role}>{roles[session.usuario.perfil] ?? session.usuario.perfil}</Text>
      </View>
      <Card>
        <View style={styles.row}><View style={styles.icon}><AppIcon name="person" color={colors.ink} size={21} /></View>
          <View style={styles.copy}><Text style={styles.title}>Minha conta</Text><Text style={styles.body}>Seu acesso à equipe do {session.empresa.nome}.</Text></View>
        </View>
        <Action label="Sair da conta" run={onSignOut} />
      </Card>
      <Text accessibilityRole="header" style={styles.section}>Privacidade</Text>
      <Card>
        <View style={styles.row}><View style={styles.icon}><AppIcon name="lock" color={colors.ink} size={21} /></View>
          <View style={styles.copy}><Text style={styles.title}>Seus dados, seu controle</Text><Text style={styles.body}>Solicite a exclusão da sua conta individual.</Text></View>
        </View>
        <Action label="Solicitar exclusão de conta" run={onDeletion} secondary />
      </Card>
      <Text style={styles.signature}>Fio · Agenda e equipe</Text>
    </View>
  </ScrollView>;
}

const styles = StyleSheet.create({
  scroll: { padding: 20, paddingBottom: 32 },
  content: { width: '100%', maxWidth: 640, alignSelf: 'center', gap: 16 },
  identity: { alignItems: 'center', paddingTop: 14, paddingBottom: 16, gap: 8 },
  avatar: { width: 88, height: 88, borderRadius: 44, backgroundColor: colors.sandDeep, borderWidth: 5,
    borderColor: colors.surface, alignItems: 'center', justifyContent: 'center', marginBottom: 8 },
  initials: { color: colors.ink, fontSize: 29, fontWeight: '600' },
  name: { color: colors.ink, fontSize: 25, fontWeight: '700', textAlign: 'center', letterSpacing: -.6 },
  company: { color: colors.secondary, fontSize: 15, textAlign: 'center' },
  role: { color: colors.accent, backgroundColor: colors.accentSoft, paddingHorizontal: 14, paddingVertical: 5, borderRadius: 20, fontSize: 12, fontWeight: '600' },
  section: { color: colors.ink, fontSize: 17, fontWeight: '700', marginTop: 8 },
  row: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  icon: { width: 44, height: 44, borderRadius: 15, backgroundColor: colors.sand, alignItems: 'center', justifyContent: 'center' },
  copy: { flex: 1, gap: 4 },
  title: { color: colors.ink, fontSize: 16, fontWeight: '600' },
  body: { color: colors.secondary, fontSize: 14, lineHeight: 21 },
  signature: { color: colors.secondary, fontSize: 12, textAlign: 'center', marginTop: 8 },
});
