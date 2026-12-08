import * as React from 'react';
import { TextInput, View, type TextInputProps } from 'react-native';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';

export interface InputProps extends TextInputProps {
  label?: string;
  error?: string;
  helperText?: string;
  leftIcon?: React.ReactNode;
  rightElement?: React.ReactNode;
  containerClassName?: string;
  inputClassName?: string;
}

export const Input = React.forwardRef<React.ComponentRef<typeof TextInput>, InputProps>(
  (
    {
      label,
      error,
      helperText,
      leftIcon,
      rightElement,
      containerClassName,
      inputClassName,
      editable = true,
      ...props
    },
    ref,
  ) => {
    return (
      <View className={cn('gap-1.5', containerClassName)}>
        {label ? (
          <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
            {label}
          </Text>
        ) : null}

        <View
          className={cn(
            'flex-row items-center rounded-xl border bg-white px-3.5',
            error ? 'border-destructive' : 'border-input',
            !editable && 'bg-slate-100 opacity-75',
          )}
        >
          {leftIcon ? <View className="mr-2.5">{leftIcon}</View> : null}
          <TextInput
            ref={ref}
            editable={editable}
            placeholderTextColor="#94A3B8"
            className={cn(
              'min-h-[46px] flex-1 py-2.5 text-sm text-foreground',
              inputClassName,
            )}
            {...props}
          />
          {rightElement ? <View className="ml-2">{rightElement}</View> : null}
        </View>

        {error ? (
          <Text className="text-xs font-medium text-destructive">{error}</Text>
        ) : helperText ? (
          <Text className="text-xs text-muted-foreground">{helperText}</Text>
        ) : null}
      </View>
    );
  },
);

Input.displayName = 'Input';
