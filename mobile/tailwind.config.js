/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: ['./app/**/*.{ts,tsx}', './components/**/*.{ts,tsx}'],
  presets: [require('nativewind/preset')],
  theme: {
    extend: {
      colors: {
        // Colores dinámicos por usuario (por defecto: logotipo Inversiones Danger 3000 #002080 + modo claro/oscuro)
        border: 'rgb(var(--color-border) / <alpha-value>)',
        input: 'rgb(var(--color-input) / <alpha-value>)',
        ring: 'rgb(var(--color-primary) / <alpha-value>)',
        background: 'rgb(var(--color-background) / <alpha-value>)',
        foreground: 'rgb(var(--color-foreground) / <alpha-value>)',
        primary: {
          DEFAULT: 'rgb(var(--color-primary) / <alpha-value>)',
          foreground: 'rgb(var(--color-primary-foreground) / <alpha-value>)',
          label: 'rgb(var(--color-primary-label) / <alpha-value>)',
          border: 'rgb(var(--color-primary-border) / <alpha-value>)',
          text: 'rgb(var(--color-primary-text) / <alpha-value>)',
        },
        brand: {
          blue: '#002080',
          yellow: '#FFD600',
          black: '#101010',
        },
        secondary: {
          DEFAULT: 'rgb(var(--color-secondary) / <alpha-value>)',
          foreground: 'rgb(var(--color-secondary-foreground) / <alpha-value>)',
        },
        destructive: {
          DEFAULT: '#FF4D49',
          foreground: '#FFFFFF',
          label: '#FFE9E8',
        },
        success: {
          DEFAULT: '#56CA00',
          foreground: '#FFFFFF',
          label: '#EEFBE5',
        },
        warning: {
          DEFAULT: '#FDB528',
          foreground: '#3B4056',
          label: '#FFF6E5',
        },
        info: {
          DEFAULT: '#26C6F9',
          foreground: '#FFFFFF',
          label: '#E5F8FE',
        },
        muted: {
          DEFAULT: 'rgb(var(--color-muted) / <alpha-value>)',
          foreground: 'rgb(var(--color-muted-foreground) / <alpha-value>)',
        },
        accent: {
          DEFAULT: 'rgb(var(--color-primary-label) / <alpha-value>)',
          foreground: 'rgb(var(--color-primary-text) / <alpha-value>)',
        },
        card: {
          DEFAULT: 'rgb(var(--color-card) / <alpha-value>)',
          foreground: 'rgb(var(--color-foreground) / <alpha-value>)',
        },
      },
    },
  },
  plugins: [],
};
