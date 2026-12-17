import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs));
}

export function formatUsd(value: number | null | undefined): string {
  const numeric = Number(value ?? 0);
  return `$${numeric.toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

export function formatBs(value: number | null | undefined): string {
  if (value === null || value === undefined) {
    return 'Bs —';
  }
  const numeric = Number(value);
  return `Bs ${numeric.toLocaleString('es-VE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

export function formatDate(isoDate: string | null | undefined): string {
  if (!isoDate) {
    return '—';
  }
  const parsed = new Date(isoDate.length === 10 ? `${isoDate}T00:00:00` : isoDate);
  if (Number.isNaN(parsed.getTime())) {
    return isoDate;
  }
  return parsed.toLocaleDateString('es-VE', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}

const STATUS_LABELS: Record<string, string> = {
  al_dia: 'Al día',
  activo: 'Activo',
  completado: 'Completado',
  borrador: 'Borrador',
  mora: 'En mora',
  cancelado: 'Cancelado',
  reposicion: 'Reposición',
  pagado: 'Pagada',
  pendiente: 'Pendiente',
  parcial: 'Parcial',
  vencido: 'Vencida',
  aprobado: 'Aprobado',
  rechazado: 'Rechazado',
};

export function statusLabel(status: string | null | undefined): string {
  if (!status) {
    return '—';
  }
  return STATUS_LABELS[status] ?? status.charAt(0).toUpperCase() + status.slice(1);
}

const METODO_LABELS: Record<string, string> = {
  pago_movil: 'Pago Móvil',
  transferencia: 'Transferencia',
  efectivo_usd: 'Efectivo USD',
  efectivo: 'Efectivo',
  punto_de_venta: 'Punto de Venta',
  zelle: 'Zelle',
  binance: 'Binance Pay',
  otro: 'Otro',
};

export function metodoLabel(metodo: string | null | undefined): string {
  if (!metodo) {
    return 'N/A';
  }
  return METODO_LABELS[metodo] ?? metodo.replace(/_/g, ' ');
}
