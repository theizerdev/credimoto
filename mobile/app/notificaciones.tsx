import * as React from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, CheckCheck } from 'lucide-react-native';
import { Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState, ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn, formatDate } from '@/lib/utils';
import {
  getNotifications,
  markAllNotificationsRead,
  markNotificationRead,
} from '@/services/clienteApi';
import { useAppTheme } from '@/store/themeStore';

export default function NotificacionesScreen() {
  const queryClient = useQueryClient();
  const theme = useAppTheme();

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-notifications'],
    queryFn: () => getNotifications(1),
  });

  const markOneMutation = useMutation({
    mutationFn: markNotificationRead,
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ['cliente-notifications'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-dashboard'] }),
      ]);
    },
  });

  const markAllMutation = useMutation({
    mutationFn: markAllNotificationsRead,
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ['cliente-notifications'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-dashboard'] }),
      ]);
    },
  });

  if (isLoading) {
    return <LoadingView label="Cargando notificaciones..." />;
  }

  const unreadCount = data?.meta.unread_count ?? 0;

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-3 p-4 pb-8"
      refreshControl={
        <RefreshControl refreshing={isRefetching} onRefresh={() => void refetch()} />
      }
    >
      {unreadCount > 0 ? (
        <View className="flex-row items-center justify-between">
          <Text className="text-xs font-semibold text-muted-foreground">
            {unreadCount} sin leer
          </Text>
          <Button
            size="sm"
            variant="outline"
            loading={markAllMutation.isPending}
            onPress={() => markAllMutation.mutate()}
          >
            <CheckCheck size={14} color={theme.primaryText} />
            <Text className="text-xs font-semibold text-primary-text">Marcar todas leídas</Text>
          </Button>
        </View>
      ) : null}

      {error ? (
        <ErrorView
          message={extractApiError(error, 'No se pudieron cargar tus notificaciones.')}
          onRetry={() => void refetch()}
        />
      ) : null}

      {!error && (!data || data.data.length === 0) ? (
        <EmptyState
          title="Sin notificaciones"
          description="Te avisaremos cuando tengas cuotas próximas o pagos aprobados."
          icon={<Bell size={38} color="#8A8D9E" />}
        />
      ) : null}

      {data?.data.map((item) => (
        <Pressable
          key={item.id}
          onPress={() => {
            if (!item.is_read) {
              markOneMutation.mutate(item.id);
            }
          }}
        >
          <Card
            className={cn(
              'gap-1.5',
              !item.is_read && 'border-primary-border bg-primary-label/40',
            )}
          >
            <View className="flex-row items-center justify-between gap-2">
              <Text className="flex-1 text-sm font-bold text-foreground">{item.title}</Text>
              {!item.is_read ? <View className="h-2.5 w-2.5 rounded-full bg-primary" /> : null}
            </View>
            <Text className="text-xs text-muted-foreground">{item.message}</Text>
            <Text className="text-[11px] text-muted-foreground">{formatDate(item.created_at)}</Text>
          </Card>
        </Pressable>
      ))}
    </ScrollView>
  );
}
