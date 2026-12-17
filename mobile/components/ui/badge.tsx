import * as React from 'react';
import { View } from 'react-native';
import { cva, type VariantProps } from 'class-variance-authority';
import { Text } from '@/components/ui/text';
import { cn, statusLabel } from '@/lib/utils';

const badgeVariants = cva('self-start rounded-full px-2.5 py-1', {
  variants: {
    variant: {
      default: 'bg-[#F0F1F4]',
      primary: 'bg-[#EEEDFD]',
      success: 'bg-[#EEFBE5]',
      warning: 'bg-[#FFF6E5]',
      destructive: 'bg-[#FFE9E8]',
      info: 'bg-[#E5F8FE]',
    },
  },
  defaultVariants: {
    variant: 'default',
  },
});

const badgeTextVariants = cva('text-xs font-semibold', {
  variants: {
    variant: {
      default: 'text-[#6D788D]',
      primary: 'text-[#7367F0]',
      success: 'text-[#3D8B0A]',
      warning: 'text-[#B87D0A]',
      destructive: 'text-[#C92A26]',
      info: 'text-[#0E8CB5]',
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
