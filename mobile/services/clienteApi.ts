import { apiClient } from '@/lib/api';
import type {
  AppVersionInfo,
  AuthLoginData,
  BiometricDeviceStatusResponse,
  BiometricEnableResponse,
  BiometricPublicStatusResponse,
  CatalogoListResponse,
  CatalogoMotoDetalle,
  ContratoDetalle,
  ContratoResumen,
  CreateContratoPayload,
  CuentaBancariaItem,
  DashboardData,
  EstadoItem,
  ExchangeRateData,
  MeData,
  NotificationItem,
  PaginatedResponse,
  PagoItem,
  PagoReporteItem,
  RegisterPayload,
  SessionItem,
  SimulacionResultado,
  TimelineCuota,
} from '@/types/api';

export async function checkAppVersion(params: {
  platform: string;
  current_version: string;
  current_version_code: number;
}): Promise<AppVersionInfo> {
  const { data } = await apiClient.get<{ data: AppVersionInfo }>('/app-version', { params });
  return data.data;
}

export async function getEstados(): Promise<EstadoItem[]> {
  const { data } = await apiClient.get<{ data: EstadoItem[] }>('/estados');
  return data.data;
}

export async function login(payload: {
  login: string;
  password: string;
  device_name?: string;
}): Promise<AuthLoginData> {
  const { data } = await apiClient.post<{ data: AuthLoginData }>('/auth/login', payload);
  return data.data;
}

export async function register(payload: RegisterPayload): Promise<AuthLoginData> {
  const { data } = await apiClient.post<{ data: AuthLoginData }>('/auth/register', payload);
  return data.data;
}

export async function checkBiometricPublicStatus(payload: {
  cliente_id: number;
  device_id: string;
}): Promise<BiometricPublicStatusResponse> {
  const { data } = await apiClient.post<{ data: BiometricPublicStatusResponse }>(
    '/auth/biometric/status',
    payload,
  );
  return data.data;
}

export async function loginWithBiometric(payload: {
  cliente_id: number;
  device_id: string;
  biometric_secret: string;
  device_name?: string;
}): Promise<AuthLoginData> {
  const { data } = await apiClient.post<{ data: AuthLoginData }>('/auth/biometric/login', payload);
  return data.data;
}

export async function getBiometricDeviceStatus(
  deviceId: string,
): Promise<BiometricDeviceStatusResponse> {
  const { data } = await apiClient.get<{ data: BiometricDeviceStatusResponse }>('/me/biometric', {
    params: { device_id: deviceId },
  });
  return data.data;
}

export async function enableBiometricDevice(payload: {
  device_id: string;
  device_name?: string;
  platform?: 'android' | 'ios' | 'web';
}): Promise<BiometricEnableResponse> {
  const { data } = await apiClient.post<{ data: BiometricEnableResponse }>(
    '/me/biometric/enable',
    payload,
  );
  return data.data;
}

export async function disableBiometricDevice(deviceId: string): Promise<void> {
  await apiClient.delete('/me/biometric', { data: { device_id: deviceId } });
}

export async function logout(pushToken?: string | null): Promise<void> {
  await apiClient.post('/auth/logout', pushToken ? { push_token: pushToken } : {});
}

export async function logoutAll(): Promise<void> {
  await apiClient.post('/auth/logout-all');
}

export interface DeleteAccountResponse {
  message: string;
  data: {
    deleted: boolean;
    retained_contract_records: boolean;
    has_active_contracts: boolean;
  };
}

export async function deleteAccount(payload: {
  password: string;
  reason?: string;
}): Promise<DeleteAccountResponse> {
  const { data } = await apiClient.delete<DeleteAccountResponse>('/me', { data: payload });
  return data;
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
  ciudad?: string;
  estado_id?: number | null;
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

export async function getCatalogo(params?: {
  q?: string;
  marca?: string;
  tipo?: string;
  sucursal_id?: number;
  condicion?: string;
  sort?: 'recientes' | 'precio_asc' | 'precio_desc';
  page?: number;
}): Promise<CatalogoListResponse> {
  const { data } = await apiClient.get<CatalogoListResponse>('/catalogo', { params });
  return data;
}

export async function getCatalogoDetalle(
  unidadId: number | string,
  estadoId?: number | null,
): Promise<CatalogoMotoDetalle> {
  const { data } = await apiClient.get<{ data: CatalogoMotoDetalle }>(`/catalogo/${unidadId}`, {
    params: estadoId ? { estado_id: estadoId } : undefined,
  });
  return data.data;
}

export async function simularFinanciamiento(payload: {
  moto_unidad_id: number;
  cuota_inicial: number;
  plazo_semanas: number;
  frecuencia_pago: 'semanal' | 'quincenal' | 'mensual';
  dia_pago_mensual?: number;
  fecha_inicio?: string;
  estado_id?: number | null;
}): Promise<SimulacionResultado> {
  const { data } = await apiClient.post<{ data: SimulacionResultado }>('/catalogo/simular', payload);
  return data.data;
}

export async function getContracts(): Promise<ContratoResumen[]> {
  const { data } = await apiClient.get<{ data: ContratoResumen[] }>('/contracts');
  return data.data;
}

export async function createContract(payload: CreateContratoPayload): Promise<ContratoDetalle> {
  const { data } = await apiClient.post<{ data: ContratoDetalle }>('/contracts', payload);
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

export async function getBankAccounts(
  metodoPago?: 'pago_movil' | 'transferencia',
): Promise<CuentaBancariaItem[]> {
  const { data } = await apiClient.get<{ data: CuentaBancariaItem[] }>('/bank-accounts', {
    params: metodoPago ? { metodo_pago: metodoPago } : undefined,
  });
  return data.data;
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
