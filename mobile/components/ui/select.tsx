import * as React from 'react';
import * as DialogPrimitive from '@rn-primitives/dialog';
import { Check, ChevronDown, X } from 'lucide-react-native';
import { Pressable, ScrollView, View } from 'react-native';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';
import { useAppTheme } from '@/store/themeStore';

export interface SelectOption<T extends string = string> {
  value: T;
  label: string;
  description?: string;
}

interface SelectProps<T extends string = string> {
  value: T;
  onValueChange: (value: T) => void;
  options: readonly SelectOption<T>[];
  title?: string;
  placeholder?: string;
  triggerClassName?: string;
  compact?: boolean;
}

export function Select<T extends string = string>({
  value,
  onValueChange,
  options,
  title = 'Seleccionar opción',
  placeholder = 'Seleccionar',
  triggerClassName,
  compact = false,
}: SelectProps<T>) {
  const theme = useAppTheme();
  const [open, setOpen] = React.useState(false);

  const selected = React.useMemo(
    () => options.find((opt) => opt.value === value) ?? null,
    [options, value],
  );

  return (
    <DialogPrimitive.Root open={open} onOpenChange={setOpen}>
      <DialogPrimitive.Trigger asChild>
        <Pressable
          className={cn(
            'flex-row items-center justify-between gap-1.5',
            compact
              ? 'px-3 py-3'
              : 'rounded-xl border border-input bg-card px-3.5 py-3',
            triggerClassName,
          )}
        >
          <Text
            className={cn(
              'text-sm',
              selected ? 'font-bold text-foreground' : 'text-muted-foreground',
            )}
            numberOfLines={1}
          >
            {selected ? (compact ? selected.value : selected.label) : placeholder}
          </Text>
          <ChevronDown size={15} color={theme.mutedForeground} />
        </Pressable>
      </DialogPrimitive.Trigger>

      <DialogPrimitive.Portal>
        <DialogPrimitive.Overlay className="absolute inset-0 items-center justify-center bg-black/55 p-5">
          <DialogPrimitive.Content className="w-full max-w-sm rounded-2xl border border-border bg-card p-4">
            <View className="mb-3 flex-row items-center justify-between border-b border-border pb-3">
              <DialogPrimitive.Title asChild>
                <Text className="text-base font-bold text-foreground">{title}</Text>
              </DialogPrimitive.Title>
              <DialogPrimitive.Close asChild>
                <Pressable hitSlop={8} className="rounded-full bg-muted p-1.5">
                  <X size={16} color={theme.mutedForeground} />
                </Pressable>
              </DialogPrimitive.Close>
            </View>

            <ScrollView className="max-h-72" contentContainerClassName="gap-1.5">
              {options.map((opt) => {
                const isSelected = opt.value === value;
                return (
                  <Pressable
                    key={opt.value}
                    onPress={() => {
                      onValueChange(opt.value);
                      setOpen(false);
                    }}
                    className={cn(
                      'flex-row items-center justify-between rounded-xl px-3.5 py-3',
                      isSelected ? 'bg-primary-label' : 'bg-card',
                    )}
                  >
                    <View className="flex-1 pr-2">
                      <Text
                        className={cn(
                          'text-sm',
                          isSelected ? 'font-bold text-primary-text' : 'font-medium text-foreground',
                        )}
                      >
                        {opt.label}
                      </Text>
                      {opt.description ? (
                        <Text className="text-xs text-muted-foreground">{opt.description}</Text>
                      ) : null}
                    </View>
                    {isSelected ? <Check size={17} color={theme.primaryText} /> : null}
                  </Pressable>
                );
              })}
            </ScrollView>
          </DialogPrimitive.Content>
        </DialogPrimitive.Overlay>
      </DialogPrimitive.Portal>
    </DialogPrimitive.Root>
  );
}
