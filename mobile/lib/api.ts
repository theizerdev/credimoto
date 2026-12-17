import axios from 'axios';

const FALLBACK_URL = 'https://inversionesdanger3000.com/api/v1/cliente';

export const API_BASE_URL = (
  process.env.EXPO_PUBLIC_API_URL || FALLBACK_URL
).replace(/\/+$/, '');

let tokenGetter: () => string | null = () => null;
let unauthorizedHandler: () => void = () => {};

export function registerAuthHooks(
  getToken: () => string | null,
  onUnauthorized: () => void,
): void {
  tokenGetter = getToken;
  unauthorizedHandler = onUnauthorized;
}

export const apiClient = axios.create({
  baseURL: API_BASE_URL,
  timeout: 15000,
  headers: {
    Accept: 'application/json',
  },
});

apiClient.interceptors.request.use((config) => {
  const token = tokenGetter();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  if (config.data instanceof FormData) {
    delete config.headers['Content-Type'];
  } else if (!config.headers['Content-Type']) {
    config.headers['Content-Type'] = 'application/json';
  }

  return config;
});

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status;
    const url: string = error?.config?.url ?? '';
    if (status === 401 && !url.includes('/auth/login')) {
      unauthorizedHandler();
    }
    return Promise.reject(error);
  },
);

export function extractApiError(error: unknown, fallback = 'Ocurrió un error inesperado.'): string {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as
      | { message?: string; errors?: Record<string, string[]> }
      | undefined;

    if (data?.errors) {
      const firstError = Object.values(data.errors).flat()[0];
      if (firstError) {
        return firstError;
      }
    }

    if (data?.message) {
      return data.message;
    }

    if (!error.response) {
      const code = error.code ? `[${error.code}] ` : '';
      const rawReq = error.request as { _response?: unknown; status?: number } | undefined;
      const nativeDetail =
        typeof rawReq?._response === 'string' && rawReq._response.trim().length > 0
          ? rawReq._response.trim()
          : '';
      const detail = nativeDetail || (error.message !== 'Network Error' ? error.message : '');
      const target = error.config?.baseURL || API_BASE_URL;
      return `No se pudo conectar con el servidor.\n${code}${detail}\nURL: ${target}`;
    }
  }

  return fallback;
}
