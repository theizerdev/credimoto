/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: ['./app/**/*.{ts,tsx}', './components/**/*.{ts,tsx}'],
  presets: [require('nativewind/preset')],
  theme: {
    extend: {
      colors: {
        // Sincronizado con Materialize Admin (TemplateCustomization: #7367F0 + core.css light)
        border: '#E5E6EA',
        input: '#D5D6DC',
        ring: '#7367F0',
        background: '#F7F7F9',
        foreground: '#3B4056',
        primary: {
          DEFAULT: '#7367F0',
          foreground: '#FFFFFF',
          label: '#EEEDFD',
        },
        secondary: {
          DEFAULT: '#F0F1F4',
          foreground: '#3B4056',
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
          DEFAULT: '#F0F1F4',
          foreground: '#676A7B',
        },
        accent: {
          DEFAULT: '#EEEDFD',
          foreground: '#7367F0',
        },
        card: {
          DEFAULT: '#FFFFFF',
          foreground: '#3B4056',
        },
      },
    },
  },
  plugins: [],
};
