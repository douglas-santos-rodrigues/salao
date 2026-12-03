import * as SecureStore from 'expo-secure-store';
import { isSession, type Session } from './api';

const key = 'barbearia.session.v1';
const options: SecureStore.SecureStoreOptions = { keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY };

export async function restoreSession(apiUrl: string): Promise<Session | null> {
  const raw = await SecureStore.getItemAsync(key, options);
  if (raw === null) return null;

  try {
    const stored = JSON.parse(raw);
    if (stored?.apiUrl === apiUrl && isSession(stored.session) && Date.parse(stored.session.expira_em) > Date.now()) {
      return stored.session;
    }
  } catch {
    // Descarta o conteúdo inválido antes de pedir um novo login.
  }

  await clearSession();
  return null;
}

export function saveSession(apiUrl: string, session: Session): Promise<void> {
  return SecureStore.setItemAsync(key, JSON.stringify({ apiUrl, session }), options);
}

export function clearSession(): Promise<void> {
  return SecureStore.deleteItemAsync(key, options);
}
