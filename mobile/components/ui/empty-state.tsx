import * as React from 'react';
import { ActivityIndicator, View } from 'react-native';
import { AlertCircle, Inbox } from 'lucide-react-native';
import { Button } from '@/components/ui/button';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';

export function LoadingView({ label = 'Cargando...' }: { label?: string }) {
  return (
    <View className="flex-1 items-center justify-center gap-3 py-16">
      <ActivityIndicator size="large" color="#2563EB" />
      <Text className="text-sm text-muted-foreground">{label}</Text>
    </View>
  );
}

export function ErrorView({
  message,
  onRetry,
}: {
  message: string;
  onRetry?: () => void;
}) {
  return (
    <View className="items-center justify-center gap-3 rounded-2xl border border-red-200 bg-red-50 p-6">
      <AlertCircle size={32} color="#DC2626" />
      <Text className="text-center text-sm font-medium text-red-700">{message}</Text>
      {onRetry ? <Button label="Reintentar" variant="outline" size="sm" onPress={onRetry} /> : null}
    </View>
  );
}

export function EmptyState({
  title,
  description,
  icon,
  action,
  className,
}: {
  title: string;
  description?: string;
  icon?: React.ReactNode;
  action?: React.ReactNode;
  className?: string;
}) {
  return (
    <View
      className={cn(
        'items-center justify-center gap-2 rounded-2xl border border-dashed border-border bg-white px-6 py-10',
        className,
      )}
    >
      {icon ?? <Inbox size={36} color="#94A3B8" />}
      <Text className="mt-1 text-center text-base font-semibold text-foreground">{title}</Text>
      {description ? (
        <Text className="text-center text-sm text-muted-foreground">{description}</Text>
      ) : null}
      {action ? <View className="mt-2">{action}</View> : null}
    </View>
  );
}
