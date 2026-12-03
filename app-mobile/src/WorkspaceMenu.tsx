import { useState, type ReactNode } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { workspaceIcons, workspaceMenu, type WorkspacePage } from './workspaceCatalog';
import { AppIcon } from './AppIcon';
import { cardShadow, colors, workspaceColors } from './theme';
import { IconButton } from './components/ui';

const tabs: { page: WorkspacePage; label: string }[] = [
  { page: 'inicio', label: 'Início' },
  { page: 'agenda', label: 'Agenda' },
  { page: 'equipe', label: 'Equipe' },
  { page: 'conta', label: 'Perfil' },
];

export function WorkspaceMenu({ admin, page, busy, onNavigate, children }: {
  admin: boolean;
  page: WorkspacePage;
  busy: boolean;
  onNavigate: (page: WorkspacePage) => void;
  children: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const close = () => setOpen(false);

  return (
    <SafeAreaView edges={['top', 'left', 'right', 'bottom']} style={styles.workspace}>
      <View style={styles.header} importantForAccessibility={open ? 'no-hide-descendants' : 'auto'} accessibilityElementsHidden={open}>
        <IconButton icon="menu" label="Abrir menu" disabled={busy} onPress={() => setOpen(true)} />
        <View pointerEvents="none" style={styles.headerBrand}><Text style={styles.brand}>Fio</Text></View>
      </View>
      <View style={styles.content} importantForAccessibility={open ? 'no-hide-descendants' : 'auto'} accessibilityElementsHidden={open}>
        {children}
      </View>
      <View style={styles.tabs} importantForAccessibility={open ? 'no-hide-descendants' : 'auto'} accessibilityElementsHidden={open}>
        {tabs.filter(tab => admin || tab.page !== 'equipe').map(tab => (
          <Pressable key={tab.page} accessibilityRole="tab" accessibilityLabel={tab.label}
            accessibilityState={{ selected: page === tab.page, disabled: busy }} disabled={busy}
            onPress={() => onNavigate(tab.page)} style={[styles.tab, page === tab.page && styles.tabActive, busy && styles.disabled]}>
            <AppIcon name={workspaceIcons[tab.page]} size={21} color={page === tab.page ? colors.surface : '#B2B9C9'} />
            <Text style={[styles.tabLabel, page === tab.page && styles.tabLabelActive]}>{tab.label}</Text>
          </Pressable>
        ))}
      </View>
      <Modal visible={open} transparent animationType="none" onRequestClose={close}>
        <View style={styles.overlay}>
          <Pressable style={StyleSheet.absoluteFill} accessible={false} onPress={close} />
          <SafeAreaView style={styles.drawer} accessibilityViewIsModal>
            <View style={styles.header}>
              <Text accessibilityRole="header" style={styles.brand}>fio</Text>
              <Pressable accessibilityRole="button" accessibilityLabel="Fechar menu" onPress={close} style={styles.control}>
                <AppIcon name="close" />
              </Pressable>
            </View>
            <ScrollView contentContainerStyle={styles.items}>
              {workspaceMenu.map(group => {
                const items = admin ? group.items : group.items.filter(item => item.page && item.page !== 'equipe' && item.page !== 'link');
                if (items.length === 0) return null;

                return (
                  <View key={group.title} style={styles.group}>
                    <View style={styles.groupHeading}>
                      <AppIcon name={group.icon} size={17} />
                      <Text accessibilityRole="header" style={styles.groupTitle}>{group.title}</Text>
                    </View>
                    {items.map(({ label, page: destination }) => destination ? (
                      <Pressable key={label} accessibilityRole="button" accessibilityLabel={label} accessibilityState={{ selected: page === destination }}
                        onPress={() => { close(); onNavigate(destination); }} style={[styles.item, styles.itemRow, page === destination && styles.active]}>
                        <AppIcon name={workspaceIcons[destination]} size={20} />
                        <Text style={styles.itemLabel}>{label}</Text>
                        <AppIcon name="next" color={colors.muted} size={15} />
                      </Pressable>
                    ) : (
                      <View key={label} accessible accessibilityLabel={label + ', Planejado'} style={styles.item}>
                        <Text style={styles.plannedLabel}>{label}</Text>
                        <Text style={styles.badge}>Planejado</Text>
                      </View>
                    ))}
                  </View>
                );
              })}
            </ScrollView>
          </SafeAreaView>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  workspace: { flex: 1, backgroundColor: workspaceColors.background },
  header: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingHorizontal: 20, paddingVertical: 8 },
  headerBrand: { position: 'absolute', top: 0, right: 0, bottom: 0, left: 0, alignItems: 'center', justifyContent: 'center' },
  content: { flex: 1 },
  brand: { color: colors.ink, fontSize: 22, fontWeight: '700', letterSpacing: -1 },
  control: { minHeight: 48, minWidth: 44, zIndex: 1, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 8 },
  tabs: { ...cardShadow, flexDirection: 'row', gap: 4, backgroundColor: colors.ink, borderRadius: 36, padding: 7,
    marginHorizontal: 20, marginTop: 6, marginBottom: 8, width: '90%', maxWidth: 600, alignSelf: 'center' },
  tab: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 4, minHeight: 48, paddingHorizontal: 3, paddingVertical: 6, borderRadius: 26 },
  tabActive: { backgroundColor: '#2D3547' },
  tabLabel: { color: '#B2B9C9', fontSize: 11, fontWeight: '500', textAlign: 'center' },
  tabLabelActive: { color: colors.surface, fontWeight: '700' },
  disabled: { opacity: 0.5 },
  overlay: { flex: 1, flexDirection: 'row', backgroundColor: colors.overlay },
  drawer: { width: '88%', maxWidth: 360, backgroundColor: workspaceColors.surface },
  items: { padding: 12, gap: 14 },
  group: { gap: 3 },
  groupHeading: { flexDirection: 'row', alignItems: 'center', gap: 8, paddingHorizontal: 10, paddingVertical: 5 },
  groupTitle: { color: colors.secondary, fontSize: 13, fontWeight: '700' },
  item: { minHeight: 48, justifyContent: 'center', paddingHorizontal: 10, paddingVertical: 7, borderRadius: 8 },
  itemRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  active: { backgroundColor: workspaceColors.selected },
  itemLabel: { flex: 1, color: colors.ink, fontSize: 16, fontWeight: '700' },
  plannedLabel: { color: colors.secondary, fontSize: 15 },
  badge: { color: colors.muted, fontSize: 12, fontWeight: '600' },
});
