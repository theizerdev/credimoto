import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

const TOKEN_KEY = 'credimoto_auth_token';
const SNAPSHOT_KEY = 'credimoto_auth_snapshot';
const BIOMETRIC_KEY = 'credimoto_biometric_enabled';

async function getItem(key: string): Promise<string | null> {
  if (Platform.OS === 'web') {
    return typeof window !== 'undefined' ? window.localStorage.getItem(key) : null;
  }
  return SecureStore.getItemAsync(key);
}

async function setItem(key: string, value: string): Promise<void> {
  if (Platform.OS === 'web') {
    if (typeof window !== 'undefined') {
      window.localStorage.setItem(key, value);
    }
    return;
  }
  await SecureStore.setItemAsync(key, value);
}

async function deleteItem(key: string): Promise<void> {
  if (Platform.OS === 'web') {
    if (typeof window !== 'undefined') {
      window.localStorage.removeItem(key);
    }
    return;
  }
  await SecureStore.deleteItemAsync(key);
}

export const authStorage = {
  getToken: () => getItem(TOKEN_KEY),
  setToken: (token: string) => setItem(TOKEN_KEY, token),
  deleteToken: () => deleteItem(TOKEN_KEY),

  getSnapshot: () => getItem(SNAPSHOT_KEY),
  setSnapshot: (json: string) => setItem(SNAPSHOT_KEY, json),
  deleteSnapshot: () => deleteItem(SNAPSHOT_KEY),

  getBiometricEnabled: async () => (await getItem(BIOMETRIC_KEY)) === 'true',
  setBiometricEnabled: (enabled: boolean) => setItem(BIOMETRIC_KEY, enabled ? 'true' : 'false'),
};
