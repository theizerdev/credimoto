import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

const TOKEN_KEY = 'credimoto_auth_token';
const SNAPSHOT_KEY = 'credimoto_auth_snapshot';
const BIOMETRIC_KEY = 'credimoto_biometric_enabled';
const DEVICE_ID_KEY = 'credimoto_device_id';
const BIOMETRIC_CREDENTIAL_KEY = 'credimoto_biometric_credential';

export interface BiometricCredential {
  clienteId: number;
  clienteNombre: string;
  deviceId: string;
  deviceName: string;
  secret: string;
}

function generateDeviceId(): string {
  const bytes = Array.from({ length: 16 }, () => Math.floor(Math.random() * 256));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = bytes.map((b) => b.toString(16).padStart(2, '0')).join('');
  return `cm-${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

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

  getOrCreateDeviceId: async (): Promise<string> => {
    const existing = await getItem(DEVICE_ID_KEY);
    if (existing && existing.length >= 8) {
      return existing;
    }
    const created = generateDeviceId();
    await setItem(DEVICE_ID_KEY, created);
    return created;
  },

  getBiometricCredential: async (): Promise<BiometricCredential | null> => {
    const raw = await getItem(BIOMETRIC_CREDENTIAL_KEY);
    if (!raw) {
      return null;
    }
    try {
      const parsed = JSON.parse(raw) as Partial<BiometricCredential>;
      if (
        typeof parsed.clienteId === 'number' &&
        typeof parsed.deviceId === 'string' &&
        typeof parsed.secret === 'string' &&
        parsed.secret.length >= 32
      ) {
        return {
          clienteId: parsed.clienteId,
          clienteNombre: parsed.clienteNombre ?? 'Cliente',
          deviceId: parsed.deviceId,
          deviceName: parsed.deviceName ?? 'Dispositivo autorizado',
          secret: parsed.secret,
        };
      }
      return null;
    } catch {
      return null;
    }
  },

  setBiometricCredential: async (cred: BiometricCredential): Promise<void> => {
    await setItem(BIOMETRIC_CREDENTIAL_KEY, JSON.stringify(cred));
    await setItem(BIOMETRIC_KEY, 'true');
  },

  deleteBiometricCredential: async (): Promise<void> => {
    await deleteItem(BIOMETRIC_CREDENTIAL_KEY);
    await setItem(BIOMETRIC_KEY, 'false');
  },
};
