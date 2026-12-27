import { create } from 'zustand';
import { registerAuthHooks } from '@/lib/api';
import { authStorage } from '@/lib/storage';
import * as clienteApi from '@/services/clienteApi';
import type {
  AuthLoginData,
  ClienteProfile,
  EmpresaInfo,
  SucursalInfo,
  UserProfile,
} from '@/types/api';

interface AuthState {
  token: string | null;
  user: UserProfile | null;
  cliente: ClienteProfile | null;
  empresa: EmpresaInfo | null;
  sucursal: SucursalInfo | null;
  mustChangePassword: boolean;
  pushToken: string | null;
  biometricEnabled: boolean;
  isHydrated: boolean;

  hydrate: () => Promise<void>;
  setSessionFromLogin: (payload: AuthLoginData) => Promise<void>;
  refreshMe: () => Promise<void>;
  markPasswordChanged: () => Promise<void>;
  setPushToken: (token: string | null) => void;
  setBiometricEnabled: (enabled: boolean) => Promise<void>;
  logout: () => Promise<void>;
  logoutAll: () => Promise<void>;
  deleteAccount: (payload: { password: string; reason?: string }) => Promise<{
    message: string;
    retained_contract_records: boolean;
    has_active_contracts: boolean;
  }>;
  clearLocalSession: () => Promise<void>;
}

async function persistSnapshot(state: {
  user: UserProfile | null;
  cliente: ClienteProfile | null;
  empresa: EmpresaInfo | null;
  sucursal: SucursalInfo | null;
  mustChangePassword: boolean;
}): Promise<void> {
  await authStorage.setSnapshot(JSON.stringify(state));
}

export const useAuthStore = create<AuthState>((set, get) => ({
  token: null,
  user: null,
  cliente: null,
  empresa: null,
  sucursal: null,
  mustChangePassword: false,
  pushToken: null,
  biometricEnabled: false,
  isHydrated: false,

  hydrate: async () => {
    try {
      const [token, snapshotJson, biometric] = await Promise.all([
        authStorage.getToken(),
        authStorage.getSnapshot(),
        authStorage.getBiometricEnabled(),
      ]);

      let parsed: Partial<AuthState> = {};
      if (snapshotJson) {
        try {
          parsed = JSON.parse(snapshotJson) as Partial<AuthState>;
        } catch {
          parsed = {};
        }
      }

      set({
        token: token ?? null,
        user: parsed.user ?? null,
        cliente: parsed.cliente ?? null,
        empresa: parsed.empresa ?? null,
        sucursal: parsed.sucursal ?? null,
        mustChangePassword: Boolean(parsed.mustChangePassword),
        biometricEnabled: biometric,
        isHydrated: true,
      });

      if (token) {
        try {
          await get().refreshMe();
        } catch {
          // Offline or expired token handled by interceptor / fallback snapshot
        }
      }
    } catch {
      set({ isHydrated: true });
    }
  },

  setSessionFromLogin: async (payload) => {
    await authStorage.setToken(payload.token);
    const snapshot = {
      user: payload.user,
      cliente: payload.cliente,
      empresa: payload.empresa,
      sucursal: payload.sucursal,
      mustChangePassword: payload.must_change_password,
    };
    await persistSnapshot(snapshot);
    set({
      token: payload.token,
      ...snapshot,
    });
  },

  refreshMe: async () => {
    const me = await clienteApi.getMe();
    const snapshot = {
      user: me.user,
      cliente: me.cliente,
      empresa: me.empresa,
      sucursal: me.sucursal,
      mustChangePassword: Boolean(me.user.must_change_password),
    };
    await persistSnapshot(snapshot);
    set(snapshot);
  },

  markPasswordChanged: async () => {
    const currentUser = get().user;
    const updatedUser = currentUser ? { ...currentUser, must_change_password: false } : null;
    const snapshot = {
      user: updatedUser,
      cliente: get().cliente,
      empresa: get().empresa,
      sucursal: get().sucursal,
      mustChangePassword: false,
    };
    await persistSnapshot(snapshot);
    set({
      user: updatedUser,
      mustChangePassword: false,
    });
  },

  setPushToken: (pushToken) => set({ pushToken }),

  setBiometricEnabled: async (enabled) => {
    await authStorage.setBiometricEnabled(enabled);
    set({ biometricEnabled: enabled });
  },

  logout: async () => {
    const { pushToken } = get();
    try {
      await clienteApi.logout(pushToken);
    } catch {
      // Clear local session regardless of network errors
    }
    await get().clearLocalSession();
  },

  logoutAll: async () => {
    try {
      await clienteApi.logoutAll();
    } catch {
      // Clear local session regardless of network errors
    }
    await get().clearLocalSession();
  },

  deleteAccount: async (payload) => {
    const response = await clienteApi.deleteAccount(payload);
    await Promise.all([
      authStorage.deleteBiometricCredential(),
      authStorage.setBiometricEnabled(false),
    ]);
    await get().clearLocalSession();
    set({ biometricEnabled: false });
    return {
      message: response.message,
      retained_contract_records: response.data.retained_contract_records,
      has_active_contracts: response.data.has_active_contracts,
    };
  },

  clearLocalSession: async () => {
    await Promise.all([authStorage.deleteToken(), authStorage.deleteSnapshot()]);
    set({
      token: null,
      user: null,
      cliente: null,
      empresa: null,
      sucursal: null,
      mustChangePassword: false,
      pushToken: null,
    });
  },
}));

registerAuthHooks(
  () => useAuthStore.getState().token,
  () => {
    void useAuthStore.getState().clearLocalSession();
  },
);
