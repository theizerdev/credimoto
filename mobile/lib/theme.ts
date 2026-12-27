import { vars } from 'nativewind';

export type ThemeMode = 'light' | 'dark' | 'system';
export type ResolvedThemeMode = 'light' | 'dark';

/**
 * Colores corporativos extraídos del logotipo de Inversiones Danger 3000 C.A. (mobile/assets/icon.png).
 */
export const BRAND_COLORS = {
  blue: '#002080',
  yellow: '#FFD600',
  yellowUi: '#EAB308',
  black: '#101010',
} as const;

export const DEFAULT_PRIMARY_COLOR = BRAND_COLORS.blue;

export interface ColorPreset {
  name: string;
  hex: string;
  isBrand?: boolean;
}

export const BRAND_COLOR_PRESETS: readonly ColorPreset[] = [
  { name: 'Azul Logo', hex: BRAND_COLORS.blue, isBrand: true },
  { name: 'Amarillo Logo', hex: BRAND_COLORS.yellowUi, isBrand: true },
  { name: 'Negro Logo', hex: '#111827', isBrand: true },
] as const;

export const EXTRA_COLOR_PRESETS: readonly ColorPreset[] = [
  { name: 'Azul', hex: '#2563EB' },
  { name: 'Esmeralda', hex: '#059669' },
  { name: 'Rojo', hex: '#DC2626' },
  { name: 'Naranja', hex: '#EA580C' },
  { name: 'Violeta', hex: '#7367F0' },
  { name: 'Cian', hex: '#0891B2' },
  { name: 'Rosa', hex: '#DB2777' },
] as const;

export interface RgbColor {
  r: number;
  g: number;
  b: number;
}

export interface HsvColor {
  h: number;
  s: number;
  v: number;
}

interface SurfaceTokens {
  background: string;
  card: string;
  foreground: string;
  muted: string;
  mutedForeground: string;
  border: string;
  input: string;
  secondary: string;
  secondaryForeground: string;
}

const LIGHT_SURFACES: SurfaceTokens = {
  background: '#F7F7F9',
  card: '#FFFFFF',
  foreground: '#3B4056',
  muted: '#F0F1F4',
  mutedForeground: '#676A7B',
  border: '#E5E6EA',
  input: '#D5D6DC',
  secondary: '#F0F1F4',
  secondaryForeground: '#3B4056',
};

const DARK_SURFACES: SurfaceTokens = {
  background: '#0B0F1A',
  card: '#141A2A',
  foreground: '#F1F5F9',
  muted: '#1E263A',
  mutedForeground: '#94A3B8',
  border: '#2A344B',
  input: '#374460',
  secondary: '#1E263A',
  secondaryForeground: '#F1F5F9',
};

export interface AppThemePalette extends SurfaceTokens {
  mode: ResolvedThemeMode;
  isDark: boolean;
  primary: string;
  primarySurface: string;
  primaryForeground: string;
  primaryLabel: string;
  primaryBorder: string;
  primaryText: string;
  brandAccent: string;
  primaryRgb: string;
  primaryForegroundRgb: string;
  primaryLabelRgb: string;
  primaryBorderRgb: string;
  primaryTextRgb: string;
  isBrandDefault: boolean;
  cssVars: ReturnType<typeof vars>;
}

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value));
}

export function normalizeHex(value: string): string | null {
  const trimmed = value.trim().replace(/^#/, '');
  if (/^[0-9a-fA-F]{3}$/.test(trimmed)) {
    const expanded = trimmed
      .split('')
      .map((ch) => ch + ch)
      .join('');
    return `#${expanded.toUpperCase()}`;
  }
  if (/^[0-9a-fA-F]{6}$/.test(trimmed)) {
    return `#${trimmed.toUpperCase()}`;
  }
  return null;
}

export function hexToRgb(hex: string): RgbColor {
  const normalized = normalizeHex(hex) ?? DEFAULT_PRIMARY_COLOR;
  const raw = normalized.slice(1);
  return {
    r: parseInt(raw.slice(0, 2), 16),
    g: parseInt(raw.slice(2, 4), 16),
    b: parseInt(raw.slice(4, 6), 16),
  };
}

export function rgbToHex(r: number, g: number, b: number): string {
  const toHex = (n: number) => clamp(Math.round(n), 0, 255).toString(16).padStart(2, '0');
  return `#${toHex(r)}${toHex(g)}${toHex(b)}`.toUpperCase();
}

export function hexToHsv(hex: string): HsvColor {
  const { r, g, b } = hexToRgb(hex);
  const rn = r / 255;
  const gn = g / 255;
  const bn = b / 255;

  const max = Math.max(rn, gn, bn);
  const min = Math.min(rn, gn, bn);
  const d = max - min;

  let h = 0;
  if (d !== 0) {
    if (max === rn) {
      h = ((gn - bn) / d) % 6;
    } else if (max === gn) {
      h = (bn - rn) / d + 2;
    } else {
      h = (rn - gn) / d + 4;
    }
    h *= 60;
    if (h < 0) h += 360;
  }

  const s = max === 0 ? 0 : d / max;
  return { h, s, v: max };
}

export function hsvToHex(h: number, s: number, v: number): string {
  const hue = ((h % 360) + 360) % 360;
  const sat = clamp(s, 0, 1);
  const val = clamp(v, 0, 1);

  const c = val * sat;
  const x = c * (1 - Math.abs(((hue / 60) % 2) - 1));
  const m = val - c;

  let rn = 0;
  let gn = 0;
  let bn = 0;

  if (hue < 60) {
    rn = c; gn = x; bn = 0;
  } else if (hue < 120) {
    rn = x; gn = c; bn = 0;
  } else if (hue < 180) {
    rn = 0; gn = c; bn = x;
  } else if (hue < 240) {
    rn = 0; gn = x; bn = c;
  } else if (hue < 300) {
    rn = x; gn = 0; bn = c;
  } else {
    rn = c; gn = 0; bn = x;
  }

  return rgbToHex((rn + m) * 255, (gn + m) * 255, (bn + m) * 255);
}

function mixColors(base: RgbColor, target: RgbColor, baseRatio: number): RgbColor {
  const ratio = clamp(baseRatio, 0, 1);
  const targetRatio = 1 - ratio;
  return {
    r: Math.round(base.r * ratio + target.r * targetRatio),
    g: Math.round(base.g * ratio + target.g * targetRatio),
    b: Math.round(base.b * ratio + target.b * targetRatio),
  };
}

function rgbTriplet(rgb: RgbColor): string {
  return `${rgb.r} ${rgb.g} ${rgb.b}`;
}

function luminanceOf(rgb: RgbColor): number {
  return 0.299 * rgb.r + 0.587 * rgb.g + 0.114 * rgb.b;
}

export function buildThemePalette(
  primaryHex: string,
  mode: ResolvedThemeMode = 'light',
): AppThemePalette {
  const isDark = mode === 'dark';
  const surfaces = isDark ? DARK_SURFACES : LIGHT_SURFACES;
  const primary = normalizeHex(primaryHex) ?? DEFAULT_PRIMARY_COLOR;
  const baseRgb = hexToRgb(primary);
  const baseLuminance = luminanceOf(baseRgb);
  const baseHsv = hexToHsv(primary);

  let primarySurface = primary;
  if (isDark && baseLuminance < 65) {
    primarySurface =
      baseHsv.s < 0.15
        ? '#334155'
        : hsvToHex(baseHsv.h, baseHsv.s, Math.max(baseHsv.v, 0.72));
  }

  const pRgb = hexToRgb(primarySurface);
  const pLuminance = luminanceOf(pRgb);
  const primaryForeground = pLuminance > 165 ? '#111827' : '#FFFFFF';
  const fgRgb = hexToRgb(primaryForeground);

  const cardRgb = hexToRgb(surfaces.card);
  const labelRgb = isDark
    ? mixColors(cardRgb, pRgb, 0.78)
    : mixColors({ r: 255, g: 255, b: 255 }, pRgb, 0.88);
  const borderRgb = isDark
    ? mixColors(cardRgb, pRgb, 0.55)
    : mixColors({ r: 255, g: 255, b: 255 }, pRgb, 0.68);
  const primaryLabel = rgbToHex(labelRgb.r, labelRgb.g, labelRgb.b);
  const primaryBorder = rgbToHex(borderRgb.r, borderRgb.g, borderRgb.b);

  let primaryText = primary;
  if (isDark) {
    if (baseLuminance < 140) {
      primaryText =
        baseHsv.s < 0.15
          ? '#E2E8F0'
          : hsvToHex(baseHsv.h, Math.min(baseHsv.s, 0.62), Math.max(baseHsv.v, 0.94));
    }
  } else if (baseLuminance > 165) {
    primaryText = hsvToHex(baseHsv.h, Math.max(baseHsv.s, 0.72), Math.min(baseHsv.v, 0.58));
  }
  const textRgb = hexToRgb(primaryText);

  const primaryRgb = rgbTriplet(pRgb);
  const primaryForegroundRgb = rgbTriplet(fgRgb);
  const primaryLabelRgb = rgbTriplet(labelRgb);
  const primaryBorderRgb = rgbTriplet(borderRgb);
  const primaryTextRgb = rgbTriplet(textRgb);

  return {
    ...surfaces,
    mode,
    isDark,
    primary,
    primarySurface,
    primaryForeground,
    primaryLabel,
    primaryBorder,
    primaryText,
    brandAccent: BRAND_COLORS.yellow,
    primaryRgb,
    primaryForegroundRgb,
    primaryLabelRgb,
    primaryBorderRgb,
    primaryTextRgb,
    isBrandDefault: primary === DEFAULT_PRIMARY_COLOR,
    cssVars: vars({
      '--color-primary': primaryRgb,
      '--color-primary-foreground': primaryForegroundRgb,
      '--color-primary-label': primaryLabelRgb,
      '--color-primary-border': primaryBorderRgb,
      '--color-primary-text': primaryTextRgb,
      '--color-background': rgbTriplet(hexToRgb(surfaces.background)),
      '--color-card': rgbTriplet(cardRgb),
      '--color-foreground': rgbTriplet(hexToRgb(surfaces.foreground)),
      '--color-muted': rgbTriplet(hexToRgb(surfaces.muted)),
      '--color-muted-foreground': rgbTriplet(hexToRgb(surfaces.mutedForeground)),
      '--color-border': rgbTriplet(hexToRgb(surfaces.border)),
      '--color-input': rgbTriplet(hexToRgb(surfaces.input)),
      '--color-secondary': rgbTriplet(hexToRgb(surfaces.secondary)),
      '--color-secondary-foreground': rgbTriplet(hexToRgb(surfaces.secondaryForeground)),
    }),
  };
}

/**
 * Tokens de color base (primary sincronizado con el logotipo corporativo #002080).
 */
export const MATERIALIZE_COLORS = {
  primary: BRAND_COLORS.blue,
  primaryHover: '#001966',
  primaryLabel: '#E0E5F5',
  secondary: '#6D788D',
  secondaryLabel: '#F0F1F4',
  success: '#56CA00',
  successText: '#3D8B0A',
  successLabel: '#EEFBE5',
  info: '#26C6F9',
  infoText: '#0E8CB5',
  infoLabel: '#E5F8FE',
  warning: '#FDB528',
  warningText: '#B87D0A',
  warningLabel: '#FFF6E5',
  danger: '#FF4D49',
  dangerText: '#C92A26',
  dangerLabel: '#FFE9E8',
  background: '#F7F7F9',
  paper: '#FFFFFF',
  heading: '#3B4056',
  body: '#676A7B',
  muted: '#8A8D9E',
  border: '#E5E6EA',
  input: '#D5D6DC',
  darkSurface: '#282A42',
} as const;
