import * as React from 'react';
import { ActivityIndicator, Pressable, type PressableProps } from 'react-native';
import { cva, type VariantProps } from 'class-variance-authority';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';
import { useAppTheme } from '@/store/themeStore';

const buttonVariants = cva(
  'flex-row items-center justify-center gap-2 rounded-xl px-4 py-3 active:opacity-85',
  {
    variants: {
      variant: {
        default: 'bg-primary',
        secondary: 'bg-secondary border border-border',
        outline: 'border border-border bg-card',
        destructive: 'bg-destructive',
        ghost: 'bg-transparent',
        success: 'bg-success',
      },
      size: {
        default: 'min-h-[46px] px-4 py-3',
        sm: 'min-h-[36px] rounded-lg px-3 py-2',
        lg: 'min-h-[52px] px-6 py-3.5',
        icon: 'h-10 w-10 p-0',
      },
    },
    defaultVariants: {
      variant: 'default',
      size: 'default',
    },
  },
);

const buttonTextVariants = cva('text-center font-semibold', {
  variants: {
    variant: {
      default: 'text-primary-foreground',
      secondary: 'text-secondary-foreground',
      outline: 'text-foreground',
      destructive: 'text-destructive-foreground',
      ghost: 'text-foreground',
      success: 'text-white',
    },
    size: {
      default: 'text-sm',
      sm: 'text-xs',
      lg: 'text-base',
      icon: 'text-sm',
    },
  },
  defaultVariants: {
    variant: 'default',
    size: 'default',
  },
});

export interface ButtonProps
  extends Omit<PressableProps, 'children'>,
    VariantProps<typeof buttonVariants> {
  label?: string;
  loading?: boolean;
  className?: string;
  textClassName?: string;
  children?: React.ReactNode;
}

export function Button({
  variant = 'default',
  size = 'default',
  label,
  loading = false,
  disabled,
  className,
  textClassName,
  children,
  ...props
}: ButtonProps) {
  const theme = useAppTheme();
  const isDisabled = Boolean(disabled || loading);
  const spinnerColor =
    variant === 'outline' || variant === 'secondary' || variant === 'ghost'
      ? theme.primaryText
      : variant === 'default'
        ? theme.primaryForeground
        : '#FFFFFF';

  return (
    <Pressable
      disabled={isDisabled}
      className={cn(
        buttonVariants({ variant, size }),
        isDisabled && 'opacity-50',
        className,
      )}
      {...props}
    >
      {loading && <ActivityIndicator size="small" color={spinnerColor} />}
      {label ? (
        <Text className={cn(buttonTextVariants({ variant, size }), textClassName)}>
          {label}
        </Text>
      ) : (
        children
      )}
    </Pressable>
  );
}
