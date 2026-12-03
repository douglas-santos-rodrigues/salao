import { Pressable, StyleSheet, Text, View } from 'react-native';
import { colors } from './theme';
import { AppIcon } from './AppIcon';

export const authColors = {
  cream: colors.background,
  curve: colors.curve,
  ink: colors.ink,
  muted: colors.secondary,
  border: colors.fieldBorder,
  accent: colors.accent,
  line: '#718D7C',
  white: colors.surface,
};

export function AuthBrand({ opening = false }: { opening?: boolean }) {
  return (
    <View style={styles.brand} accessible accessibilityLabel="Fio, agenda e equipe">
      <View style={[styles.mark, opening && styles.openingMark]}>
        <View accessible={false} style={styles.scissors}>
          <View style={[styles.blade, styles.bladeLeft]} />
          <View style={[styles.blade, styles.bladeRight]} />
          <View style={[styles.handle, styles.handleLeft]} />
          <View style={[styles.handle, styles.handleRight]} />
        </View>
      </View>
      <Text style={[styles.wordmark, opening && styles.openingWordmark]}>Fio</Text>
      <View style={styles.signature}>
        <View style={styles.line} />
        <Text style={styles.signatureText}>AGENDA E EQUIPE</Text>
        <View style={styles.line} />
      </View>
    </View>
  );
}

export function AuthButton({ label, onPress, outlined = false, arrow = false, light = false }: {
  label: string; onPress: () => void; outlined?: boolean; arrow?: boolean; light?: boolean;
}) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} onPress={onPress}
      style={({ pressed }) => [styles.button, outlined && styles.outlined, light && styles.light, pressed && styles.pressed]}>
      <Text style={[styles.buttonText, outlined && styles.outlinedText, light && styles.lightText]}>{label}</Text>
      {arrow && (
        <View style={[styles.arrow, light && styles.lightArrow]}>
          <AppIcon name="arrow" size={light ? 16 : 22} color={light || outlined ? colors.accent : colors.actionInk} />
        </View>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  brand: { alignItems: 'center' },
  mark: { width: 56, height: 56, borderRadius: 15, backgroundColor: colors.accentDark, alignItems: 'center', justifyContent: 'center' },
  openingMark: { width: 66, height: 66, borderRadius: 17 },
  scissors: { width: 34, height: 36 },
  blade: { position: 'absolute', top: 0, width: 3, height: 28, borderRadius: 2, backgroundColor: authColors.white },
  bladeLeft: { left: 15.5, transform: [{ rotate: '30deg' }] },
  bladeRight: { right: 15.5, transform: [{ rotate: '-30deg' }] },
  handle: { position: 'absolute', bottom: 0, width: 11, height: 11, borderRadius: 6, borderWidth: 2.5, borderColor: authColors.white },
  handleLeft: { left: 5 },
  handleRight: { right: 5 },
  wordmark: { marginTop: 8, color: authColors.ink, fontSize: 36, fontWeight: '700', letterSpacing: -1.4, lineHeight: 42 },
  openingWordmark: { fontSize: 38, lineHeight: 45 },
  signature: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 3 },
  signatureText: { color: authColors.muted, fontSize: 10, fontWeight: '700', letterSpacing: 2.3, textAlign: 'center' },
  line: { width: 32, height: 1, backgroundColor: authColors.line },
  button: { minHeight: 48, paddingVertical: 10, paddingHorizontal: 46, borderRadius: 36, borderWidth: 1, borderColor: colors.action, backgroundColor: colors.action, alignItems: 'center', justifyContent: 'center' },
  outlined: { borderColor: colors.accent, backgroundColor: 'transparent' },
  light: { minHeight: 44, paddingHorizontal: 28, backgroundColor: authColors.white, borderColor: authColors.white },
  lightText: { color: authColors.accent, fontSize: 14 },
  lightArrow: { right: 9 },
  buttonText: { color: colors.actionInk, width: '100%', fontSize: 17, fontWeight: '700', textAlign: 'center', includeFontPadding: false },
  outlinedText: { color: authColors.ink },
  arrow: { position: 'absolute', right: 18 },
  pressed: { opacity: 0.8 },
});
