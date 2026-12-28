export interface UserProfile {
  id: number;
  name: string;
  email: string;
  username: string;
  must_change_password: boolean;
  created_at: string | null;
}

export interface EstadoItem {
  id: number;
  codigo: string;
  nombre: string;
  capital?: string | null;
}

export interface MetodoFinanciamientoOption {
  codigo: 'sin_inicial' | 'con_inicial';
  nombre: string;
  descripcion: string;
  requiere_inicial: boolean;
  porcentajes_inicial: number[];
  frecuencias_permitidas: ('semanal' | 'quincenal' | 'mensual')[];
  plazo_semanas_por_frecuencia: Record<string, number>;
  cuotas_efectivo_enteras: boolean;
  metodos_pago_permitidos: ('efectivo_usd' | 'pago_movil' | 'transferencia')[];
  pago_presencial_oficina: boolean;
  nota_pago: string;
}

export interface PoliticaFinanciamiento {
  zona: 'capital' | 'interior';
  plan_codigo: 'capital_dual' | 'capital_40_50' | 'interior_12m';
  plan_nombre: string;
  descripcion: string;
  permite_con_inicial?: boolean;
  metodos_financiamiento?: MetodoFinanciamientoOption[];
  porcentajes_inicial: number[];
  frecuencias_permitidas: ('semanal' | 'quincenal' | 'mensual')[];
  plazo_semanas_por_frecuencia: Record<string, number>;
  plazos_semanas: number[];
  cuotas_efectivo_enteras: boolean;
  metodos_pago_permitidos: ('efectivo_usd' | 'pago_movil' | 'transferencia')[];
  pago_presencial_oficina: boolean;
  nota_pago: string;
}

export interface ClienteProfile {
  id: number;
  nombre: string;
  apellido: string;
  nombre_completo: string;
  tipo_documento: string | null;
  documento: string;
  telefono: string | null;
  email: string | null;
  direccion: string | null;
  ciudad: string | null;
  estado_id: number | null;
  estado_region: string | null;
  estado: EstadoItem | null;
  politica_financiamiento?: PoliticaFinanciamiento | null;
}

export interface EmpresaInfo {
  id: number;
  nombre: string;
  rif: string | null;
  telefono: string | null;
  whatsapp_phone: string | null;
  email: string | null;
}

export interface SucursalInfo {
  id: number;
  nombre: string;
  telefono: string | null;
  direccion: string | null;
}

export interface AuthLoginData {
  token: string;
  token_type: 'Bearer';
  must_change_password: boolean;
  user: UserProfile;
  cliente: ClienteProfile;
  empresa: EmpresaInfo | null;
  sucursal: SucursalInfo | null;
}

export interface MeData {
  user: UserProfile;
  cliente: ClienteProfile;
  empresa: EmpresaInfo | null;
  sucursal: SucursalInfo | null;
}

export interface ExchangeRateData {
  usd_rate: number;
  eur_rate: number | null;
  date: string | null;
  fetch_time?: string | null;
  source: string | null;
}

export interface ProximaCuota {
  id: number;
  contrato_id: number;
  numero_contrato: string | null;
  numero_cuota: number;
  tipo_cuota?: string | null;
  fecha_vencimiento: string | null;
  monto_total: number;
  saldo_pendiente: number;
  monto_bs: number | null;
  dias_retraso: number;
  estado: string;
}

export interface DashboardData {
  estado_cuenta: 'al_dia' | 'pendiente' | 'mora';
  contratos_activos: number;
  total_contratos: number;
  saldo_pendiente_usd: number;
  saldo_pendiente_bs: number | null;
  cuotas_pendientes: number;
  cuotas_vencidas: number;
  proxima_cuota: ProximaCuota | null;
  tasa_bcv: ExchangeRateData | null;
  reportes_pendientes: number;
  notificaciones_sin_leer: number;
  must_change_password: boolean;
}

export interface MotoResumen {
  marca: string | null;
  modelo: string | null;
  anio: number | null;
  color: string | null;
  placa: string | null;
  vin: string | null;
  foto_principal_url: string | null;
}

export interface ContratoResumen {
  id: number;
  numero: string;
  estado: string;
  fecha_inicio: string | null;
  fecha_fin_estimada: string | null;
  precio_venta_final: number;
  cuota_inicial: number;
  monto_financiado: number;
  saldo_pendiente_usd: number;
  saldo_pendiente_bs: number | null;
  cuotas_pagadas: number;
  cuotas_totales: number;
  cuotas_vencidas: number;
  progreso_porcentaje: number;
  frecuencia_pago: string | null;
  pago_presencial_oficina?: boolean;
  sucursal: { id: number; nombre: string } | null;
  moto: MotoResumen | null;
}

export interface MotoFoto {
  id: number;
  url: string;
  descripcion: string | null;
}

export interface MotoDetalle {
  marca: string | null;
  modelo: string | null;
  anio: number | null;
  cilindrada: string | null;
  tipo: string | null;
  color: string | null;
  placa: string | null;
  vin: string | null;
  numero_motor: string | null;
  numero_chasis: string | null;
  kilometraje: number | null;
  condicion: string | null;
  fotos: MotoFoto[];
}

export interface PlanPagoItem {
  id: number;
  numero_cuota: number;
  tipo_cuota: string | null;
  fecha_vencimiento: string | null;
  fecha_pago_real: string | null;
  monto_capital: number;
  monto_interes: number;
  monto_total: number;
  monto_pagado: number;
  saldo_pendiente: number;
  mora_calculada: number;
  monto_bs: number | null;
  dias_retraso: number;
  estado: string;
}

export interface ContratoDetalle {
  id: number;
  numero: string;
  estado: string;
  fecha_inicio: string | null;
  fecha_fin_estimada: string | null;
  precio_venta_final: number;
  cuota_inicial: number;
  monto_financiado: number;
  saldo_pendiente_usd: number;
  saldo_pendiente_bs: number | null;
  cuotas_pagadas: number;
  cuotas_totales: number;
  cuotas_vencidas: number;
  progreso_porcentaje: number;
  frecuencia_pago: string | null;
  pago_presencial_oficina?: boolean;
  plazo_semanas: number | null;
  plazo_meses: number | null;
  sucursal: SucursalInfo | null;
  moto: MotoDetalle | null;
  plan_pagos: PlanPagoItem[];
}

export interface TimelineCuota {
  id: number;
  contrato_id: number;
  numero_contrato: string | null;
  numero_cuota: number;
  tipo_cuota?: string | null;
  fecha_vencimiento: string | null;
  monto_total: number;
  monto_pagado: number;
  saldo_pendiente: number;
  monto_bs: number | null;
  dias_retraso: number;
  estado: string;
}

export interface PagoDetalleItem {
  id: number;
  descripcion: string | null;
  concepto: string | null;
  numero_cuota: number | null;
  cantidad: number;
  precio_unitario: number;
  subtotal: number;
}

export interface PagoItem {
  id: number;
  numero_completo: string;
  tipo_pago: string;
  fecha: string | null;
  metodo_pago: string | null;
  referencia: string | null;
  total_usd: number;
  tasa_cambio: number | null;
  total_bolivares: number | null;
  estado: string;
  detalles: PagoDetalleItem[];
}

export type MetodoPagoReporte =
  | 'pago_movil'
  | 'transferencia'
  | 'efectivo_usd'
  | 'efectivo'
  | 'punto_de_venta'
  | 'zelle'
  | 'binance'
  | 'otro';

export interface CuentaBancariaItem {
  id: number;
  metodo_pago: 'pago_movil' | 'transferencia';
  metodo_label: string;
  banco: string;
  codigo_banco: string | null;
  titular: string;
  rif: string;
  telefono: string | null;
  numero_cuenta: string | null;
  tipo_cuenta: string | null;
  notas: string | null;
  updated_at: string | null;
}

export interface PagoReporteItem {
  id: number;
  contrato_id: number;
  contrato_numero: string | null;
  plan_pago_id: number | null;
  cuota_numero: number | null;
  cuenta_bancaria_id?: number | null;
  banco_destino?: string | null;
  cuotas_cubiertas?: number;
  metodo_pago: MetodoPagoReporte;
  banco_origen: string | null;
  referencia: string;
  monto_usd: number;
  monto_bs: number | null;
  tasa_cambio: number | null;
  fecha_pago: string | null;
  comprobante_url: string | null;
  notas: string | null;
  estado: 'pendiente' | 'aprobado' | 'rechazado';
  motivo_rechazo: string | null;
  pago_id: number | null;
  revisado_at: string | null;
  created_at: string | null;
}

export interface NotificationItem {
  id: number;
  type: string;
  title: string;
  message: string;
  data: Record<string, unknown> | null;
  read_at: string | null;
  is_read: boolean;
  created_at: string | null;
}

export interface SessionItem {
  id: number;
  name: string;
  last_used_at: string | null;
  created_at: string | null;
  is_current: boolean;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  unread_count?: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: PaginationMeta;
}

export interface CatalogoMotoItem {
  id: number;
  moto_id: number;
  marca: string | null;
  modelo: string | null;
  titulo: string;
  anio: number | null;
  cilindrada: string | null;
  tipo: string | null;
  color: string | null;
  condicion: string | null;
  kilometraje: number;
  precio_venta_usd: number;
  precio_venta_bs: number | null;
  cuota_semanal_desde_usd: number;
  foto_principal_url: string | null;
  sucursal: {
    id: number;
    nombre: string;
    direccion: string | null;
    telefono: string | null;
  } | null;
  empresa: {
    id: number;
    nombre: string;
  } | null;
}

export interface CatalogoFacets {
  marcas: string[];
  tipos: string[];
  sucursales: { id: number; nombre: string }[];
}

export interface CatalogoListResponse {
  data: CatalogoMotoItem[];
  meta: PaginationMeta;
  facets: CatalogoFacets;
  tasa_bcv: ExchangeRateData | null;
}

export interface CatalogoMotoDetalle {
  id: number;
  moto_id: number;
  marca: string | null;
  modelo: string | null;
  titulo: string;
  anio: number | null;
  cilindrada: string | null;
  tipo: string | null;
  descripcion: string | null;
  color: string | null;
  condicion: string | null;
  kilometraje: number;
  precio_venta_usd: number;
  precio_venta_bs: number | null;
  fotos: MotoFoto[];
  sucursal: SucursalInfo | null;
  empresa: {
    id: number;
    nombre: string;
    telefono: string | null;
    whatsapp_phone: string | null;
  } | null;
  tasa_bcv: ExchangeRateData | null;
  opciones_financiamiento: PoliticaFinanciamiento;
}

export interface SimulacionCuotaItem {
  numero: number;
  tipo: string;
  fecha: string;
  monto_capital: number;
  monto_interes: number;
  total: number;
  total_bs: number | null;
  saldo: number;
}

export interface SimulacionResultado {
  precio_venta_final: number;
  cuota_inicial: number;
  monto_financiado: number;
  tasa_interes_anual: number;
  plazo_semanas: number;
  plazo_meses: number;
  frecuencia_pago: 'semanal' | 'quincenal' | 'mensual';
  dia_pago_mensual: number;
  num_cuotas: number;
  cuotas_regulares?: number;
  cuota_ajuste_usd?: number;
  redondeado_entero?: boolean;
  cuota_estimada_usd: number;
  cuota_estimada_bs: number | null;
  total_a_pagar_usd: number;
  fecha_inicio: string;
  fecha_fin_estimada: string;
  plan_proyectado: SimulacionCuotaItem[];
}

export interface RegisterPayload {
  nombre: string;
  apellido: string;
  tipo_documento?: string;
  documento: string;
  telefono: string;
  email: string;
  ciudad?: string;
  estado_id?: number | null;
  direccion?: string;
  ocupacion?: string;
  password: string;
  password_confirmation: string;
  device_name?: string;
}

export interface CreateContratoPayload {
  moto_unidad_id: number;
  cuota_inicial: number;
  plazo_semanas: number;
  frecuencia_pago: 'semanal' | 'quincenal' | 'mensual';
  dia_pago_mensual?: number;
  fecha_inicio?: string;
  observaciones?: string;
}

export interface BiometricDeviceItem {
  id: number;
  device_id: string;
  device_name: string | null;
  platform: string;
  is_current?: boolean;
  last_used_at: string | null;
  created_at: string | null;
}

export interface BiometricDeviceStatusResponse {
  authorized: boolean;
  current_device: BiometricDeviceItem | null;
  devices: BiometricDeviceItem[];
}

export interface BiometricEnableResponse {
  id: number;
  cliente_id: number;
  cliente_nombre: string;
  device_id: string;
  device_name: string;
  platform: string;
  biometric_secret: string;
  authorized: boolean;
}

export interface BiometricPublicStatusResponse {
  authorized: boolean;
  cliente_id?: number;
  cliente_nombre?: string;
  device_name?: string | null;
  last_used_at?: string | null;
}

export interface AppVersionInfo {
  platform: string;
  latest_version: string;
  latest_version_code: number;
  min_supported_version_code: number;
  has_update: boolean;
  force_update: boolean;
  apk_available: boolean;
  apk_size_bytes: number | null;
  apk_size_label: string | null;
  release_notes: string;
  download_url: string | null;
  landing_url: string;
  updated_at: string | null;
}

