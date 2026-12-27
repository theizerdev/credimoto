import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { useRouter } from 'expo-router';
import { Bike, ChevronRight, FileText } from 'lucide-react-native';
import { Image, Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { GuestPromptCard } from '@/components/guest-prompt';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState, ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Progress } from '@/components/ui/progress';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { formatBs, formatDate, formatUsd } from '@/lib/utils';
import { getContracts } from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';

export default function ContratosScreen() {
  const router = useRouter();
  const theme = useAppTheme();
  const token = useAuthStore((s) => s.token);

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-contracts'],
    queryFn: getContracts,
    enabled: Boolean(token),
  });

  if (!token) {
    return (
      <ScrollView className="flex-1 bg-background" contentContainerClassName="gap-4 p-4">
        <GuestPromptCard
          title="Consulta tus contratos"
          description="Inicia sesión o crea tu cuenta para visualizar tus contratos, motos financiadas y cronogramas de pago."
          redirectPath="/(tabs)/contratos"
        />
      </ScrollView>
    );
  }

  if (isLoading) {
    return <LoadingView label="Cargando tus contratos..." />;
  }

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-3 p-4 pb-8"
      refreshControl={
        <RefreshControl refreshing={isRefetching} onRefresh={() => void refetch()} />
      }
    >
      {error ? (
        <ErrorView
          message={extractApiError(error, 'No se pudieron cargar tus contratos.')}
          onRetry={() => void refetch()}
        />
      ) : null}

      {!error && (!data || data.length === 0) ? (
        <EmptyState
          title="Sin contratos registrados"
          description="Explora el catálogo para elegir tu moto y solicitar tu financiamiento."
          icon={<FileText size={38} color="#8A8D9E" />}
          action={
            <Button
              label="Ir a la tienda"
              size="sm"
              onPress={() => router.push('/(tabs)')}
            />
          }
        />
      ) : null}

      {data?.map((contrato) => (
        <Pressable
          key={contrato.id}
          onPress={() => router.push(`/contratos/${contrato.id}`)}
        >
          <Card className="gap-3">
            <View className="flex-row items-center gap-3">
              {contrato.moto?.foto_principal_url ? (
                <Image
                  source={{ uri: contrato.moto.foto_principal_url }}
                  className="h-16 w-16 rounded-xl bg-muted"
                  resizeMode="cover"
                />
              ) : (
                <View className="h-16 w-16 items-center justify-center rounded-xl bg-primary-label">
                  <Bike size={28} color={theme.primaryText} />
                </View>
              )}

              <View className="flex-1">
                <View className="flex-row items-center justify-between gap-2">
                  <Text className="text-sm font-bold text-foreground">
                    {contrato.numero}
                  </Text>
                  <StatusBadge status={contrato.estado} />
                </View>

                <Text className="mt-0.5 text-sm font-semibold text-foreground opacity-90" numberOfLines={1}>
                  {contrato.moto
                    ? `${contrato.moto.marca ?? ''} ${contrato.moto.modelo ?? ''} ${contrato.moto.anio ?? ''}`.trim()
                    : 'Motocicleta'}
                </Text>

                <Text className="text-xs text-muted-foreground">
                  {contrato.moto?.placa ? `Placa ${contrato.moto.placa}` : 'Sin placa'}
                  {contrato.sucursal ? ` · ${contrato.sucursal.nombre}` : ''}
                </Text>
              </View>

              <ChevronRight size={18} color={theme.mutedForeground} />
            </View>

            <View className="gap-1.5">
              <View className="flex-row items-center justify-between">
                <Text className="text-xs text-muted-foreground">
                  Progreso ({contrato.cuotas_pagadas}/{contrato.cuotas_totales} cuotas)
                </Text>
                <Text className="text-xs font-bold text-foreground">
                  {contrato.progreso_porcentaje}%
                </Text>
              </View>
              <Progress value={contrato.progreso_porcentaje} />
            </View>

            <View className="flex-row items-center justify-between border-t border-border pt-2.5">
              <View>
                <Text className="text-[11px] text-muted-foreground">Saldo pendiente</Text>
                <Text className="text-base font-extrabold text-foreground">
                  {formatUsd(contrato.saldo_pendiente_usd)}
                </Text>
                <Text className="text-[11px] text-muted-foreground">
                  {formatBs(contrato.saldo_pendiente_bs)}
                </Text>
              </View>

              <View className="items-end">
                <Text className="text-[11px] text-muted-foreground">Inicio / Fin est.</Text>
                <Text className="text-xs font-medium text-foreground opacity-90">
                  {formatDate(contrato.fecha_inicio)}
                </Text>
                <Text className="text-xs text-muted-foreground">
                  {formatDate(contrato.fecha_fin_estimada)}
                </Text>
              </View>
            </View>
          </Card>
        </Pressable>
      ))}
    </ScrollView>
  );
}
