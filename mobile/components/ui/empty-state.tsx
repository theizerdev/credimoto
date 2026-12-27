import * as React from 'react';
import { ActivityIndicator, View } from 'react-native';
import { AlertCircle, Inbox } from 'lucide-react-native';
import { Button } from '@/components/ui/button';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';
import { useAppTheme } from '@/store/themeStore';

export function LoadingView({ label = 'Cargando...' }: { label?: string }) {
  const theme = useAppTheme();
  return (
    <View className="flex-1 items-center justify-center gap-3 py-16">
      <ActivityIndicator size="large" color={theme.primaryText} />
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
  const theme = useAppTheme();
  return (
    <View
      className={cn(
        'items-center justify-center gap-3 rounded-2xl border p-6',
        theme.isDark ? 'border-red-800 bg-red-950/40' : 'border-red-200 bg-red-50',
      )}
    >
      <AlertCircle size={32} color={theme.isDark ? '#FCA5A5' : '#DC2626'} />
      <Text
        className={cn(
          'text-center text-sm font-medium',
          theme.isDark ? 'text-red-200' : 'text-red-700',
        )}
      >
        {message}
      </Text>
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
  const theme = useAppTheme();
  return (
    <View
      className={cn(
        'items-center justify-center gap-2 rounded-2xl border border-dashed border-border bg-card px-6 py-10',
        className,
      )}
    >
      {icon ?? <Inbox size={36} color={theme.mutedForeground} />}
      <Text className="mt-1 text-center text-base font-semibold text-foreground">{title}</Text>
      {description ? (
        <Text className="text-center text-sm text-muted-foreground">{description}</Text>
      ) : null}
      {action ? <View className="mt-2">{action}</View> : null}
    </View>
  );
}
