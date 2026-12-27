import * as React from 'react';
import { View } from 'react-native';
import { cva, type VariantProps } from 'class-variance-authority';
import { Text } from '@/components/ui/text';
import { cn, statusLabel } from '@/lib/utils';
import { useAppTheme } from '@/store/themeStore';

const badgeVariants = cva('self-start rounded-full px-2.5 py-1', {
  variants: {
    variant: {
      default: 'bg-muted',
      primary: 'bg-primary-label',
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
      default: 'text-muted-foreground',
      primary: 'text-primary-text',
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

const DARK_BADGE_STYLES: Record<
  Exclude<NonNullable<VariantProps<typeof badgeVariants>['variant']>, 'default' | 'primary'>,
  { bg: string; text: string }
> = {
  success: { bg: '#132B19', text: '#86EFAC' },
  warning: { bg: '#33240B', text: '#FCD34D' },
  destructive: { bg: '#3B1518', text: '#FCA5A5' },
  info: { bg: '#0C2B3B', text: '#7DD3FC' },
};

export interface BadgeProps extends VariantProps<typeof badgeVariants> {
  label: string;
  className?: string;
}

export function Badge({ label, variant = 'default', className }: BadgeProps) {
  const theme = useAppTheme();
  const darkOverride =
    theme.isDark && variant && variant !== 'default' && variant !== 'primary'
      ? DARK_BADGE_STYLES[variant]
      : null;

  return (
    <View
      className={cn(badgeVariants({ variant }), className)}
      style={darkOverride ? { backgroundColor: darkOverride.bg } : undefined}
    >
      <Text
        className={badgeTextVariants({ variant })}
        style={darkOverride ? { color: darkOverride.text } : undefined}
      >
        {label}
      </Text>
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
