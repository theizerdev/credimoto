import * as React from 'react';
import { View } from 'react-native';
import { cva, type VariantProps } from 'class-variance-authority';
import { Text } from '@/components/ui/text';
import { cn, statusLabel } from '@/lib/utils';

const badgeVariants = cva('self-start rounded-full px-2.5 py-1', {
  variants: {
    variant: {
      default: 'bg-slate-100',
      primary: 'bg-blue-100',
      success: 'bg-emerald-100',
      warning: 'bg-amber-100',
      destructive: 'bg-red-100',
      info: 'bg-sky-100',
    },
  },
  defaultVariants: {
    variant: 'default',
  },
});

const badgeTextVariants = cva('text-xs font-semibold', {
  variants: {
    variant: {
      default: 'text-slate-700',
      primary: 'text-blue-700',
      success: 'text-emerald-700',
      warning: 'text-amber-800',
      destructive: 'text-red-700',
      info: 'text-sky-700',
    },
  },
  defaultVariants: {
    variant: 'default',
  },
});

export interface BadgeProps extends VariantProps<typeof badgeVariants> {
  label: string;
  className?: string;
}

export function Badge({ label, variant = 'default', className }: BadgeProps) {
  return (
    <View className={cn(badgeVariants({ variant }), className)}>
      <Text className={badgeTextVariants({ variant })}>{label}</Text>
    </View>
  );
}

export function StatusBadge({ status, className }: { status: string | null | undefined; className?: string }) {
  let variant: BadgeProps['variant'] = 'default';

  switch (status) {
    case 'al_dia':
    case 'activo':
    case 'pagado':
    case 'aprobado':
      variant = 'success';
      break;
    case 'completado':
      variant = 'primary';
      break;
    case 'parcial':
      variant = 'info';
      break;
    case 'pendiente':
      variant = 'warning';
      break;
    case 'mora':
    case 'vencido':
    case 'rechazado':
    case 'cancelado':
      variant = 'destructive';
      break;
  }

  return <Badge label={statusLabel(status)} variant={variant} className={className} />;
}
