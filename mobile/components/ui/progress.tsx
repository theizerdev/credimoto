import * as React from 'react';
import { View } from 'react-native';
import { cn } from '@/lib/utils';

export function Progress({
  value,
  className,
  barClassName,
}: {
  value: number;
  className?: string;
  barClassName?: string;
}) {
  const clamped = Math.max(0, Math.min(100, Number.isFinite(value) ? value : 0));

  return (
    <View className={cn('h-2.5 w-full overflow-hidden rounded-full bg-slate-200', className)}>
      <View
        className={cn('h-full rounded-full bg-primary', barClassName)}
        style={{ width: `${clamped}%` }}
      />
    </View>
  );
}
