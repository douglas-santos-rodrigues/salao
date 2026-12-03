import { useState, type ReactNode, type Ref } from 'react';
import { Pressable, StyleSheet, Text, TextInput, View, type TextInputProps, type StyleProp, type ViewStyle } from 'react-native';
import { AppIcon, type IconName } from '../AppIcon';
import { colors, shared, workspace } from '../theme';

export function Card({ children, style }: { children: ReactNode; style?: StyleProp<ViewStyle> }) {
  return <View style={[workspace.panel, styles.card, style]}>{children}</View>;
}

export function PageHeading({ title, subtitle, icon }: { title: string; subtitle?: string; icon?: IconName }) {
  return <View style={styles.heading}>
    {icon && <View style={styles.iconTile}><AppIcon name={icon} color={colors.ink} size={22} /></View>}
    <View style={styles.headingCopy}>
      <Text accessibilityRole="header" style={shared.pageTitle}>{title}</Text>
      {subtitle && <Text style={styles.help}>{subtitle}</Text>}
    </View>
  </View>;
}

export function IconButton({ icon, label, onPress, disabled }: {
  icon: IconName; label: string; onPress: () => void; disabled?: boolean;
}) {
  return <Pressable accessibilityRole="button" accessibilityLabel={label} accessibilityState={{ disabled }}
    disabled={disabled} onPress={onPress} style={({ pressed }) => [styles.iconButton, pressed && shared.buttonPressed, disabled && shared.buttonDisabled]}>
    <AppIcon name={icon} color={colors.ink} size={21} />
  </Pressable>;
}

export function Field({ label, value, onChange, kind, disabled, inputProps, error, icon, inputRef, inWorkspace: _inWorkspace }: {
  label: string; value: string; onChange: (text: string) => void;
  kind?: 'email' | 'password' | 'new-password'; disabled?: boolean;
  error?: string; inWorkspace?: boolean; icon?: IconName; inputRef?: Ref<TextInput>;
  inputProps?: Pick<TextInputProps, 'keyboardType' | 'maxLength' | 'multiline' | 'autoCorrect' | 'autoCapitalize' | 'onSubmitEditing' | 'returnKeyType' | 'placeholder'>;
}) {
  const [focused, setFocused] = useState(false);
  const [visible, setVisible] = useState(false);
  const password = kind === 'password' || kind === 'new-password';
  const fieldIcon = icon ?? (password ? 'lock' : kind === 'email' ? 'mail' : 'note');
  return <View style={styles.field}>
    <Text style={shared.label}>{label}</Text>
    <View style={[styles.fieldShell, inputProps?.multiline && styles.multiline, focused && styles.focused, error && styles.invalid, disabled && styles.disabledField]}>
      <View style={styles.fieldIcon}><AppIcon name={fieldIcon} size={20} color={error ? colors.danger : focused ? colors.ink : colors.secondary} /></View>
      <TextInput ref={inputRef} accessibilityLabel={label} accessibilityHint={error} value={value} onChangeText={onChange}
        editable={!disabled} keyboardType={kind === 'email' ? 'email-address' : 'default'}
        autoCapitalize={kind ? 'none' : 'sentences'} autoCorrect={!kind} secureTextEntry={password && !visible}
        autoComplete={kind === 'password' ? 'current-password' : kind} maxLength={kind === 'email' ? 254 : 120}
        placeholderTextColor={colors.muted} {...inputProps} onFocus={() => setFocused(true)} onBlur={() => setFocused(false)}
        style={[styles.input, inputProps?.multiline && styles.multilineInput]} />
      {password && <Pressable accessibilityRole="button" accessibilityLabel={visible ? 'Ocultar senha' : 'Mostrar senha'} disabled={disabled}
        onPress={() => setVisible(previous => !previous)} style={styles.passwordToggle}>
        <AppIcon name={visible ? 'eye' : 'eyeOff'} size={20} color={colors.secondary} />
      </Pressable>}
    </View>
    {error && <Text accessibilityLiveRegion="polite" style={styles.error}>{error}</Text>}
  </View>;
}

export function Action({ label, run, secondary, disabled, selected, accessibilityLabel, inWorkspace: _inWorkspace }: {
  label: string; run: () => void; secondary?: boolean; disabled?: boolean; selected?: boolean;
  inWorkspace?: boolean; accessibilityLabel?: string;
}) {
  return <Pressable accessibilityRole="button" accessibilityLabel={accessibilityLabel ?? label}
    accessibilityState={{ disabled, selected }} disabled={disabled} onPress={run}
    style={({ pressed }) => [shared.button, secondary ? styles.secondaryButton : shared.buttonPrimary,
      selected && styles.selectedButton, pressed && shared.buttonPressed, disabled && shared.buttonDisabled]}>
    <Text style={[shared.buttonText, secondary && styles.secondaryText, selected && styles.selectedText]}>{label}</Text>
  </Pressable>;
}

export function SearchField({ value, onChange, onSearch, label, placeholder, disabled }: {
  value: string; onChange: (value: string) => void; onSearch: () => void; label: string; placeholder?: string; disabled?: boolean;
}) {
  return <View style={styles.search}>
    <AppIcon name="search" size={20} color={colors.secondary} />
    <TextInput accessibilityLabel={label} placeholder={placeholder ?? label} placeholderTextColor={colors.muted}
      value={value} onChangeText={onChange} onSubmitEditing={onSearch} autoCapitalize="none" autoCorrect={false}
      returnKeyType="search" editable={!disabled} maxLength={255} style={styles.input} />
    <IconButton icon="arrow" label="Buscar" onPress={onSearch} disabled={disabled} />
  </View>;
}

const styles = StyleSheet.create({
  card: { padding: 20, gap: 16 },
  heading: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 6 },
  headingCopy: { flex: 1, gap: 5 },
  help: { color: colors.secondary, fontSize: 14, lineHeight: 21 },
  iconTile: { height: 48, width: 48, borderRadius: 17, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.sand },
  iconButton: { width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center', backgroundColor: colors.sand },
  field: { gap: 8 },
  fieldShell: { minHeight: 54, borderWidth: 1, borderColor: colors.fieldBorder, backgroundColor: colors.background,
    borderRadius: 16, flexDirection: 'row', alignItems: 'center', paddingLeft: 14 },
  focused: { borderColor: colors.ink, backgroundColor: colors.surface },
  invalid: { borderColor: colors.danger },
  disabledField: { backgroundColor: colors.sand },
  fieldIcon: { marginRight: 11, paddingVertical: 16 },
  input: { flex: 1, minWidth: 0, minHeight: 52, color: colors.ink, fontSize: 16, paddingVertical: 12, paddingRight: 12 },
  multiline: { alignItems: 'flex-start' },
  multilineInput: { minHeight: 108, textAlignVertical: 'top' },
  passwordToggle: { minWidth: 48, minHeight: 52, alignItems: 'center', justifyContent: 'center' },
  error: { color: colors.danger, fontSize: 13, lineHeight: 19 },
  secondaryButton: { borderWidth: 1, borderColor: colors.border, backgroundColor: colors.surface },
  secondaryText: { color: colors.ink },
  selectedButton: { backgroundColor: colors.ink, borderColor: colors.ink },
  selectedText: { color: colors.surface },
  search: { borderWidth: 1, borderColor: colors.border, borderRadius: 18, backgroundColor: colors.surface,
    flexDirection: 'row', alignItems: 'center', gap: 10, paddingLeft: 16, paddingRight: 6 },
});
