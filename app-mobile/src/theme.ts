import { StyleSheet } from 'react-native';

export const colors = {
  background: '#F7F8FA',
  surface: '#FFFFFF',
  ink: '#151C2C',
  secondary: '#616B7C',
  muted: '#697386',
  border: '#E9ECF1',
  fieldBorder: '#DCE1E9',
  sand: '#F0F2F6',
  sandDeep: '#E9EDF3',
  curve: '#EFF1F5',
  accent: '#244E48',
  accentDark: '#173B38',
  accentSoft: '#E8EEE7',
  action: '#151C2C',
  actionInk: '#FFFFFF',
  danger: '#A94343',
  dangerSoft: '#FCECEC',
  warm: '#784332',
  warmSoft: '#F8E8DE',
  overlay: '#173B3866',
};

export const workspaceColors = {
  background: colors.background,
  surface: '#FFFFFF',
  border: colors.border,
  selected: '#E8F2EC',
  primary: colors.ink,
  fieldBorder: colors.fieldBorder,
};

export const cardShadow = {
  shadowColor: '#182135', shadowOffset: { width: 0, height: 3 },
  shadowOpacity: 0.045, shadowRadius: 12, elevation: 2,
};

export const workspace = StyleSheet.create({
  screen: { flex: 1, backgroundColor: workspaceColors.background },
  panel: { ...cardShadow, borderWidth: 1, borderColor: workspaceColors.border, borderRadius: 22, backgroundColor: workspaceColors.surface },
  input: { borderColor: workspaceColors.fieldBorder, borderRadius: 16, backgroundColor: workspaceColors.background },
  button: { borderRadius: 28 },
  primaryButton: { backgroundColor: workspaceColors.primary },
  primaryText: { color: workspaceColors.surface },
  secondaryButton: { borderColor: workspaceColors.border, backgroundColor: workspaceColors.surface },
  formSectionTitle: {
    color: colors.ink, fontWeight: '700', fontSize: 17, paddingBottom: 4,
  },
  formFooter: { paddingTop: 12, borderTopWidth: 1, borderTopColor: workspaceColors.border, gap: 8 },
});

export const shared = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.background },
  button: { minHeight: 52, borderRadius: 28, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 20, paddingVertical: 12 },
  buttonPrimary: { backgroundColor: colors.action },
  buttonPressed: { opacity: 0.8 },
  buttonDisabled: { opacity: 0.55 },
  buttonText: { color: colors.actionInk, fontSize: 16, fontWeight: '700', textAlign: 'center' },
  label: { color: colors.ink, fontWeight: '600', fontSize: 14 },
  pageTitle: { color: colors.ink, fontSize: 28, fontWeight: '700', letterSpacing: -0.8 },
  input: {
    borderWidth: 1, borderColor: colors.fieldBorder, borderRadius: 14, backgroundColor: colors.surface,
    minHeight: 52, paddingHorizontal: 14, color: colors.ink, fontSize: 16,
  },
  notice: { borderRadius: 12, backgroundColor: colors.dangerSoft, padding: 12, color: colors.danger, lineHeight: 21 },
});
