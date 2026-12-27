import AsyncStorage from '@react-native-async-storage/async-storage';
import { Appearance, type ColorSchemeName } from 'react-native';
import { create } from 'zustand';
import {
  buildThemePalette,
  DEFAULT_PRIMARY_COLOR,
  normalizeHex,
  type AppThemePalette,
  type ResolvedThemeMode,
  type ThemeMode,
} from '@/lib/theme';

const THEME_STORAGE_KEY = 'credimoto_theme_primary_color';
const THEME_MODE_STORAGE_KEY = 'credimoto_theme_color_mode';

function resolveColorMode(
  mode: ThemeMode,
  systemScheme?: ColorSchemeName | null,
): ResolvedThemeMode {
  if (mode === 'dark' || mode === 'light') {
    return mode;
  }
  const active = systemScheme ?? Appearance.getColorScheme();
  return active === 'dark' ? 'dark' : 'light';
}

function parseStoredMode(value: string | null): ThemeMode {
  if (value === 'light' || value === 'dark' || value === 'system') {
    return value;
  }
  return 'light';
}

interface ThemeState {
  primaryColor: string;
  colorMode: ThemeMode;
  resolvedMode: ResolvedThemeMode;
  palette: AppThemePalette;
  isHydrated: boolean;

  hydrate: () => Promise<void>;
  setPrimaryColor: (hex: string) => Promise<void>;
  setColorMode: (mode: ThemeMode) => Promise<void>;
  syncSystemColorScheme: (scheme: ColorSchemeName | null) => void;
  resetToBrandDefault: () => Promise<void>;
}

const DEFAULT_PALETTE = buildThemePalette(DEFAULT_PRIMARY_COLOR, 'light');

export const useThemeStore = create<ThemeState>((set, get) => ({
  primaryColor: DEFAULT_PRIMARY_COLOR,
  colorMode: 'light',
  resolvedMode: 'light',
  palette: DEFAULT_PALETTE,
  isHydrated: false,

  hydrate: async () => {
    try {
      const [storedColor, storedMode] = await Promise.all([
        AsyncStorage.getItem(THEME_STORAGE_KEY),
        AsyncStorage.getItem(THEME_MODE_STORAGE_KEY),
      ]);
      const validColor = (storedColor ? normalizeHex(storedColor) : null) ?? DEFAULT_PRIMARY_COLOR;
      const colorMode = parseStoredMode(storedMode);
      const resolvedMode = resolveColorMode(colorMode);
      set({
        primaryColor: validColor,
        colorMode,
        resolvedMode,
        palette: buildThemePalette(validColor, resolvedMode),
        isHydrated: true,
      });
      return;
    } catch {
      // Fallback to defaults
    }
    set({
      primaryColor: DEFAULT_PRIMARY_COLOR,
      colorMode: 'light',
      resolvedMode: 'light',
      palette: DEFAULT_PALETTE,
      isHydrated: true,
    });
  },

  setPrimaryColor: async (hex: string) => {
    const valid = normalizeHex(hex);
    if (!valid) {
      return;
    }
    const { resolvedMode } = get();
    set({
      primaryColor: valid,
      palette: buildThemePalette(valid, resolvedMode),
    });
    try {
      await AsyncStorage.setItem(THEME_STORAGE_KEY, valid);
    } catch {
      // Keep in-memory state even if persistence fails
    }
  },

  setColorMode: async (mode: ThemeMode) => {
    const { primaryColor } = get();
    const resolvedMode = resolveColorMode(mode);
    set({
      colorMode: mode,
      resolvedMode,
      palette: buildThemePalette(primaryColor, resolvedMode),
    });
    try {
      await AsyncStorage.setItem(THEME_MODE_STORAGE_KEY, mode);
    } catch {
      // Keep in-memory state even if persistence fails
    }
  },

  syncSystemColorScheme: (scheme: ColorSchemeName | null) => {
    const { colorMode, primaryColor, resolvedMode } = get();
    if (colorMode !== 'system') {
      return;
    }
    const nextResolved = resolveColorMode('system', scheme);
    if (nextResolved === resolvedMode) {
      return;
    }
    set({
      resolvedMode: nextResolved,
      palette: buildThemePalette(primaryColor, nextResolved),
    });
  },

  resetToBrandDefault: async () => {
    const { resolvedMode } = get();
    set({
      primaryColor: DEFAULT_PRIMARY_COLOR,
      palette: buildThemePalette(DEFAULT_PRIMARY_COLOR, resolvedMode),
    });
    try {
      await AsyncStorage.removeItem(THEME_STORAGE_KEY);
    } catch {
      // Ignore storage errors
    }
  },
}));

export function useAppTheme(): AppThemePalette {
  return useThemeStore((s) => s.palette);
}
