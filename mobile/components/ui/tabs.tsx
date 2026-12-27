import * as React from 'react';
import * as TabsPrimitive from '@rn-primitives/tabs';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';

export function Tabs({
  className,
  ...props
}: TabsPrimitive.RootProps & { className?: string }) {
  return <TabsPrimitive.Root className={cn('gap-4', className)} {...props} />;
}

export function TabsList({
  className,
  ...props
}: TabsPrimitive.ListProps & { className?: string }) {
  return (
    <TabsPrimitive.List
      className={cn(
        'flex-row items-center rounded-xl border border-border bg-muted p-1',
        className,
      )}
      {...props}
    />
  );
}

export function TabsTrigger({
  className,
  active,
  label,
  ...props
}: TabsPrimitive.TriggerProps & {
  className?: string;
  active?: boolean;
  label: string;
}) {
  return (
    <TabsPrimitive.Trigger
      className={cn(
        'flex-1 items-center justify-center rounded-lg border px-3 py-2',
        active ? 'border-border bg-card' : 'border-transparent bg-transparent',
        className,
      )}
      {...props}
    >
      <Text
        className={cn(
          'text-xs font-semibold',
          active ? 'text-primary-text' : 'text-muted-foreground',
        )}
      >
        {label}
      </Text>
    </TabsPrimitive.Trigger>
  );
}

export function TabsContent({
  className,
  ...props
}: TabsPrimitive.ContentProps & { className?: string }) {
  return <TabsPrimitive.Content className={cn('gap-4', className)} {...props} />;
}
