import { Image, ScrollView, StyleSheet, Text, View, useWindowDimensions } from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { AuthBrand, AuthButton, authColors } from './AuthAppearance';

const salon = require('../assets/fundo_mobile.png');

export function WelcomeScreen({ onLogin, onRegister, notice }: {
  onLogin: () => void; onRegister: () => void; notice: string | null;
}) {
  const { height } = useWindowDimensions();
  const { top } = useSafeAreaInsets();
  const photoHeight = Math.min(565, Math.max(236, height * 0.49));

  return (
    <SafeAreaView edges={['left', 'right', 'bottom']} style={styles.screen}>
      <ScrollView contentContainerStyle={styles.scroll}>
        <View style={[styles.photo, { height: photoHeight }]} accessible={false}>
          <Image source={salon} resizeMode="cover" style={styles.image} />
          <View style={[styles.topShade, { height: top }]} />
          <View style={styles.photoCurve} />
        </View>
        <View style={styles.content}>
          <AuthBrand opening />
          <View style={styles.intro}>
            <Text accessibilityRole="header" style={styles.title}>Organize seus atendimentos</Text>
            <Text style={styles.subtitle}>Agenda e equipe em um só lugar para cuidar do seu espaço.</Text>
          </View>
          {notice && <Text accessibilityRole="alert" style={styles.notice}>{notice}</Text>}
          <View style={styles.actions}>
            <AuthButton label="Entrar na conta" onPress={onLogin} arrow />
            <AuthButton label="Criar uma conta" onPress={onRegister} outlined />
          </View>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: authColors.cream },
  scroll: { flexGrow: 1, alignItems: 'center', backgroundColor: authColors.cream },
  photo: { width: '100%', maxWidth: 620, overflow: 'hidden', backgroundColor: authColors.accent },
  image: { position: 'absolute', width: '100%', height: '145%', top: '-8%' },
  topShade: { position: 'absolute', top: 0, width: '100%', backgroundColor: '#2D201529' },
  photoCurve: { position: 'absolute', width: '145%', height: 146, left: '-23%', bottom: -108, borderTopLeftRadius: 275, borderTopRightRadius: 230, backgroundColor: authColors.cream, transform: [{ rotate: '-9deg' }] },
  content: { flexGrow: 1, width: '100%', maxWidth: 460, marginTop: -49, paddingHorizontal: 28, paddingBottom: 24, alignItems: 'center' },
  intro: { alignItems: 'center', gap: 9, marginTop: 26 },
  title: { color: authColors.ink, fontSize: 30, fontWeight: '800', lineHeight: 34, letterSpacing: -0.8, textAlign: 'center', maxWidth: 265 },
  subtitle: { color: authColors.muted, fontSize: 16, lineHeight: 22, textAlign: 'center', maxWidth: 285 },
  actions: { width: '100%', gap: 12, marginTop: 'auto', paddingTop: 26 },
  notice: { color: authColors.accent, fontSize: 14, textAlign: 'center', marginTop: 12 },
});
