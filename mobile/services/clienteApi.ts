import { apiClient } from '@/lib/api';
import type {
  AuthLoginData,
  ContratoDetalle,
  ContratoResumen,
  DashboardData,
  ExchangeRateData,
  MeData,
  NotificationItem,
  PaginatedResponse,
  PagoItem,
  PagoReporteItem,
  SessionItem,
  TimelineCuota,
} from '@/types/api';

export async function login(payload: {
  login: string;
  password: string;
  device_name?: string;
}): Promise<AuthLoginData> {
  const { data } = await apiClient.post<{ data: AuthLoginData }>('/auth/login', payload);
  return data.data;
}

export async function logout(pushToken?: string | null): Promise<void> {
  await apiClient.post('/auth/logout', pushToken ? { push_token: pushToken } : {});
}

export async function logoutAll(): Promise<void> {
  await apiClient.post('/auth/logout-all');
}

export async function getMe(): Promise<MeData> {
  const { data } = await apiClient.get<{ data: MeData }>('/me');
  return data.data;
}

export async function updateProfile(payload: {
  name: string;
  email: string;
  telefono?: string;
  direccion?: string;
}): Promise<void> {
  await apiClient.put('/me', payload);
}

export async function changePassword(payload: {
  current_password: string;
  password: string;
  password_confirmation: string;
}): Promise<void> {
  await apiClient.put('/me/password', payload);
}

export async function getSessions(): Promise<SessionItem[]> {
  const { data } = await apiClient.get<{ data: SessionItem[] }>('/me/sessions');
  return data.data;
}

export async function revokeSession(tokenId: number): Promise<void> {
  await apiClient.delete(`/me/sessions/${tokenId}`);
}

export async function registerPushToken(payload: {
  token: string;
  platform: 'android' | 'ios' | 'web';
  device_name?: string;
  app_version?: string;
}): Promise<void> {
  await apiClient.post('/devices/push-token', payload);
}

export async function removePushToken(token: string): Promise<void> {
  await apiClient.delete('/devices/push-token', { data: { token } });
}

export async function getDashboard(): Promise<DashboardData> {
  const { data } = await apiClient.get<{ data: DashboardData }>('/dashboard');
  return data.data;
}

export async function getExchangeRate(): Promise<ExchangeRateData | null> {
  const { data } = await apiClient.get<{ data: ExchangeRateData | null }>('/exchange-rate');
  return data.data;
}

export async function getContracts(): Promise<ContratoResumen[]> {
  const { data } = await apiClient.get<{ data: ContratoResumen[] }>('/contracts');
  return data.data;
}

export async function getContract(id: number | string): Promise<ContratoDetalle> {
  const { data } = await apiClient.get<{ data: ContratoDetalle }>(`/contracts/${id}`);
  return data.data;
}

export async function getTimeline(params?: {
  status?: 'pendientes' | 'vencidas' | 'pagadas' | 'todas';
  from?: string;
  to?: string;
}): Promise<TimelineCuota[]> {
  const { data } = await apiClient.get<{ data: TimelineCuota[] }>('/timeline', { params });
  return data.data;
}

export async function getPayments(page = 1): Promise<PaginatedResponse<PagoItem>> {
  const { data } = await apiClient.get<PaginatedResponse<PagoItem>>('/payments', {
    params: { page },
  });
  return data;
}

export async function getPaymentReports(page = 1): Promise<PaginatedResponse<PagoReporteItem>> {
  const { data } = await apiClient.get<PaginatedResponse<PagoReporteItem>>('/payment-reports', {
    params: { page },
  });
  return data;
}

export async function submitPaymentReport(formData: FormData): Promise<PagoReporteItem> {
  const { data } = await apiClient.post<{ data: PagoReporteItem }>('/payment-reports', formData);
  return data.data;
}

export async function getNotifications(page = 1): Promise<PaginatedResponse<NotificationItem>> {
  const { data } = await apiClient.get<PaginatedResponse<NotificationItem>>('/notifications', {
    params: { page },
  });
  return data;
}

export async function markNotificationRead(id: number): Promise<void> {
  await apiClient.post(`/notifications/${id}/read`);
}

export async function markAllNotificationsRead(): Promise<void> {
  await apiClient.post('/notifications/read-all');
}
