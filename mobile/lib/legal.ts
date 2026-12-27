import { Alert, Linking } from 'react-native';
import { API_BASE_URL } from '@/lib/api';

function resolveWebBaseUrl(): string {
  const cleaned = API_BASE_URL.replace(/\/api\/v1\/cliente\/?$/i, '');
  if (cleaned && cleaned !== API_BASE_URL) {
    return cleaned.replace(/\/+$/, '');
  }

  try {
    return new URL(API_BASE_URL).origin;
  } catch {
    return 'https://inversionesdanger3000.com';
  }
}

export const WEB_BASE_URL = resolveWebBaseUrl();

export const LEGAL_URLS = {
  privacyPolicy: `${WEB_BASE_URL}/privacidad`,
  terms: `${WEB_BASE_URL}/terminos`,
  deleteAccount: `${WEB_BASE_URL}/eliminar-cuenta`,
  support: `${WEB_BASE_URL}/soporte`,
} as const;

export async function openLegalUrl(url: string): Promise<void> {
  try {
    await Linking.openURL(url);
  } catch {
    Alert.alert(
      'No se pudo abrir el enlace',
      `Puedes consultar esta información directamente en:\n${url}`,
    );
  }
}
