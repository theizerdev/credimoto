import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Bike, Calendar, CreditCard, MapPin } from 'lucide-react-native';
import { Image, RefreshControl, ScrollView, View } from 'react-native';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Progress } from '@/components/ui/progress';
import { Separator } from '@/components/ui/separator';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { formatBs, formatDate, formatUsd } from '@/lib/utils';
import { getContract } from '@/services/clienteApi';
import { useAppTheme } from '@/store/themeStore';

export default function ContratoDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const router = useRouter();
  const theme = useAppTheme();

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-contract', id],
    queryFn: () => getContract(id!),
    enabled: Boolean(id),
  });

  if (isLoading) {
    return <LoadingView label="Cargando detalle del contrato..." />;
  }

  if (error || !data) {
    return (
      <View className="flex-1 bg-background p-4">
        <ErrorView
          message={extractApiError(error, 'No se pudo cargar el contrato.')}
          onRetry={() => void refetch()}
        />
      </View>
    );
  }

  const fotos = data.moto?.fotos ?? [];

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-4 p-4 pb-10"
      refreshControl={
        <RefreshControl refreshing={isRefetching} onRefresh={() => void refetch()} />
      }
    >
      {/* Header Summary */}
      <Card className="gap-3">
        <View className="flex-row items-center justify-between">
          <View>
            <Text className="text-xs font-medium text-muted-foreground">Contrato</Text>
            <Text className="text-xl font-extrabold text-foreground">{data.numero}</Text>
          </View>
          <StatusBadge status={data.estado} />
        </View>

        <View className="gap-1.5">
          <View className="flex-row justify-between">
            <Text className="text-xs text-muted-foreground">
              Progreso ({data.cuotas_pagadas}/{data.cuotas_totales} cuotas)
            </Text>
            <Text className="text-xs font-bold text-primary-text">{data.progreso_porcentaje}%</Text>
          </View>
          <Progress value={data.progreso_porcentaje} />
        </View>

        <Separator />

        <View className="flex-row flex-wrap gap-y-3">
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Saldo pendiente</Text>
            <Text className="text-base font-extrabold text-foreground">
              {formatUsd(data.saldo_pendiente_usd)}
            </Text>
            <Text className="text-[11px] text-muted-foreground">
              {formatBs(data.saldo_pendiente_bs)}
            </Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Monto financiado</Text>
            <Text className="text-base font-bold text-foreground">
              {formatUsd(data.monto_financiado)}
            </Text>
            <Text className="text-[11px] text-muted-foreground capitalize">
              Frecuencia: {data.frecuencia_pago ?? 'Mensual'}
            </Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Inicio</Text>
            <Text className="text-xs font-semibold text-foreground">{formatDate(data.fecha_inicio)}</Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Fin estimado</Text>
            <Text className="text-xs font-semibold text-foreground">{formatDate(data.fecha_fin_estimada)}</Text>
          </View>
        </View>

        {data.sucursal ? (
          <View className="flex-row items-center gap-2 rounded-xl bg-background p-2.5">
            <MapPin size={15} color={theme.mutedForeground} />
            <Text className="flex-1 text-xs text-muted-foreground">
              {data.sucursal.nombre}
              {data.sucursal.direccion ? ` · ${data.sucursal.direccion}` : ''}
            </Text>
          </View>
        ) : null}
      </Card>

      {/* Bike Specs & Gallery */}
      {data.moto ? (
        <Card className="gap-3">
          <View className="flex-row items-center gap-2">
            <Bike size={18} color={theme.primaryText} />
            <Text className="text-base font-bold text-foreground">
              Mi Moto: {data.moto.marca} {data.moto.modelo} ({data.moto.anio})
            </Text>
          </View>

          {fotos.length > 0 ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-1">
              <View className="flex-row gap-2.5 px-1">
                {fotos.map((foto) => (
                  <Image
                    key={foto.id}
                    source={{ uri: foto.url }}
                    className="h-36 w-52 rounded-xl bg-muted"
                    resizeMode="cover"
                  />
                ))}
              </View>
            </ScrollView>
          ) : null}

          <View className="flex-row flex-wrap gap-y-2.5 rounded-xl bg-background p-3">
            <View className="w-1/2">
              <Text className="text-[11px] text-muted-foreground">Color</Text>
              <Text className="text-xs font-semibold text-foreground">{data.moto.color ?? '—'}</Text>
            </View>
            <View className="w-1/2">
              <Text className="text-[11px] text-muted-foreground">Placa</Text>
              <Text className="text-xs font-semibold text-foreground">{data.moto.placa ?? 'Sin placa'}</Text>
            </View>
            <View className="w-1/2">
              <Text className="text-[11px] text-muted-foreground">VIN / Chasis</Text>
              <Text className="text-xs font-semibold text-foreground">{data.moto.vin ?? '—'}</Text>
            </View>
            <View className="w-1/2">
              <Text className="text-[11px] text-muted-foreground">N° Motor</Text>
              <Text className="text-xs font-semibold text-foreground">{data.moto.numero_motor ?? '—'}</Text>
            </View>
            {data.moto.cilindrada ? (
              <View className="w-1/2">
                <Text className="text-[11px] text-muted-foreground">Cilindrada</Text>
                <Text className="text-xs font-semibold text-foreground">{data.moto.cilindrada}</Text>
              </View>
            ) : null}
          </View>
        </Card>
      ) : null}

      {/* Payment Schedule */}
      <View className="gap-2.5">
        <View className="flex-row items-center justify-between">
          <Text className="text-base font-bold text-foreground">Plan de Pagos</Text>
          <Text className="text-xs text-muted-foreground">{data.plan_pagos.length} cuotas</Text>
        </View>

        {data.plan_pagos.map((cuota) => {
          const isOpen = cuota.estado !== 'pagado';
          const isInicial = cuota.numero_cuota === 0 || cuota.tipo_cuota === 'inicial';
          const isAjuste = cuota.tipo_cuota === 'ajuste';
          return (
            <Card key={cuota.id} className="gap-2 p-3.5">
              <View className="flex-row items-center justify-between">
                <View className="flex-row items-center gap-2">
                  <Calendar size={15} color={isAjuste ? '#B45309' : theme.mutedForeground} />
                  <Text className="text-sm font-bold text-foreground">
                    {isInicial
                      ? 'Inicial'
                      : isAjuste
                        ? `Cuota de ajuste #${cuota.numero_cuota}`
                        : `Cuota #${cuota.numero_cuota}`}
                  </Text>
                </View>
                <StatusBadge status={cuota.estado} />
              </View>

              <View className="flex-row items-center justify-between">
                <View>
                  <Text className="text-xs text-muted-foreground">
                    Vence: {formatDate(cuota.fecha_vencimiento)}
                  </Text>
                  {cuota.fecha_pago_real ? (
                    <Text className="text-xs text-emerald-700">
                      Pagada el {formatDate(cuota.fecha_pago_real)}
                    </Text>
                  ) : null}
                  {cuota.dias_retraso > 0 && isOpen ? (
                    <Text className="text-xs font-medium text-destructive">
                      {cuota.dias_retraso} día(s) de retraso
                    </Text>
                  ) : null}
                </View>

                <View className="items-end">
                  <Text className="text-sm font-extrabold text-foreground">
                    {formatUsd(isOpen ? cuota.saldo_pendiente : cuota.monto_total)}
                  </Text>
                  {isOpen ? (
                    <Text className="text-[11px] text-muted-foreground">
                      {formatBs(cuota.monto_bs)}
                    </Text>
                  ) : null}
                </View>
              </View>

              {isOpen ? (
                <Button
                  size="sm"
                  variant="outline"
                  className="mt-1"
                  onPress={() =>
                    router.push({
                      pathname: '/(tabs)/reportar',
                      params: {
                        contrato_id: String(data.id),
                        plan_pago_id: String(cuota.id),
                        single_cuota: '1',
                      },
                    })
                  }
                >
                  <CreditCard size={14} color={theme.primaryText} />
                  <Text className="text-xs font-semibold text-primary-text">
                    {isInicial ? 'Reportar Inicial' : 'Reportar esta cuota'}
                  </Text>
                </Button>
              ) : null}
            </Card>
          );
        })}
      </View>
    </ScrollView>
  );
}
