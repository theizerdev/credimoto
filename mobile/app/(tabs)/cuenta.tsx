import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { useRouter } from 'expo-router';
import {
  AlertTriangle,
  ArrowRight,
  Bell,
  Calendar,
  Clock,
  CreditCard,
  FileText,
  Receipt,
  TrendingUp,
} from 'lucide-react-native';
import { Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { GuestPromptCard } from '@/components/guest-prompt';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { formatBs, formatDate, formatUsd } from '@/lib/utils';
import { getDashboard } from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';

export default function HomeScreen() {
  const router = useRouter();
  const theme = useAppTheme();
  const { token, cliente, user, empresa } = useAuthStore();

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-dashboard'],
    queryFn: getDashboard,
    enabled: Boolean(token),
  });

  if (!token) {
    return (
      <SafeAreaView className="flex-1 bg-background">
        <ScrollView contentContainerClassName="gap-4 px-4 pb-8 pt-6">
          <View>
            <Text className="text-xl font-extrabold text-foreground">Mi Cuenta CrediMoto</Text>
            <Text className="mt-0.5 text-xs text-muted-foreground">
              Consulta tus contratos, cuotas por vencer, reportes de pago y recibos PDF
            </Text>
          </View>
          <GuestPromptCard
            title="Inicia sesión o regístrate"
            description="Accede con tu cédula, usuario o correo para revisar tus financiamientos y reportar pagos."
            redirectPath="/(tabs)/cuenta"
          />
        </ScrollView>
      </SafeAreaView>
    );
  }

  if (isLoading) {
    return (
      <SafeAreaView className="flex-1 bg-background">
        <LoadingView label="Cargando resumen de tu cuenta..." />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView className="flex-1 bg-background">
      <ScrollView
        contentContainerClassName="gap-4 px-4 pb-8 pt-3"
        refreshControl={
          <RefreshControl refreshing={isRefetching} onRefresh={() => void refetch()} />
        }
      >
        {/* Header */}
        <View className="flex-row items-center justify-between">
          <View className="flex-1 pr-3">
            <Text className="text-xs font-medium text-muted-foreground">
              {empresa?.nombre ?? 'Inversiones Danger 3000 C.A'}
            </Text>
            <Text className="text-xl font-extrabold text-foreground" numberOfLines={1}>
              Hola, {cliente?.nombre ?? user?.name?.split(' ')[0] ?? 'Cliente'}
            </Text>
          </View>

          <Pressable
            onPress={() => router.push('/notificaciones')}
            className="relative h-11 w-11 items-center justify-center rounded-full border border-border bg-card"
            accessibilityLabel="Notificaciones"
          >
            <Bell size={20} color={theme.foreground} />
            {(data?.notificaciones_sin_leer ?? 0) > 0 ? (
              <View className="absolute -right-0.5 -top-0.5 min-w-[18px] items-center justify-center rounded-full bg-destructive px-1 py-0.5">
                <Text className="text-[10px] font-bold text-white">
                  {data!.notificaciones_sin_leer > 9 ? '9+' : data!.notificaciones_sin_leer}
                </Text>
              </View>
            ) : null}
          </Pressable>
        </View>

        {error ? (
          <ErrorView
            message={extractApiError(error, 'No se pudo cargar tu resumen.')}
            onRetry={() => void refetch()}
          />
        ) : null}

        {data ? (
          <>
            {/* Hero Balance Card */}
            <View className="rounded-3xl bg-[#282A42] p-5 shadow-md">
              <View className="flex-row items-center justify-between">
                <Text className="text-xs font-semibold uppercase tracking-wider text-slate-300">
                  Saldo pendiente total
                </Text>
                <StatusBadge status={data.estado_cuenta} />
              </View>

              <Text className="mt-2 text-3xl font-extrabold text-white">
                {formatUsd(data.saldo_pendiente_usd)}
              </Text>
              <Text className="mt-0.5 text-sm font-medium text-slate-300">
                {formatBs(data.saldo_pendiente_bs)}
              </Text>

              {data.tasa_bcv ? (
                <View className="mt-4 flex-row items-center gap-2 self-start rounded-full bg-white/10 px-3 py-1.5">
                  <TrendingUp size={14} color="#93C5FD" />
                  <Text className="text-xs font-medium text-slate-200">
                    Tasa BCV: {Number(data.tasa_bcv.usd_rate).toFixed(2)} Bs/USD
                    {data.tasa_bcv.date ? ` · ${formatDate(data.tasa_bcv.date)}` : ''}
                  </Text>
                </View>
              ) : null}

              <View className="mt-5 flex-row gap-2.5">
                <Button
                  onPress={() => router.push('/(tabs)/reportar')}
                  className="flex-1 bg-primary"
                >
                  <CreditCard size={17} color={theme.primaryForeground} />
                  <Text className="text-sm font-bold text-primary-foreground">Reportar Pago</Text>
                </Button>
                <Button
                  variant="secondary"
                  onPress={() => router.push('/pagos')}
                >
                  <Receipt size={17} color={theme.foreground} />
                  <Text className="text-sm font-bold text-secondary-foreground">Recibos</Text>
                </Button>
              </View>
            </View>

            {/* Next Installment */}
            {data.proxima_cuota ? (
              <Card>
                <View className="flex-row items-start justify-between gap-2">
                  <View className="flex-1">
                    <Text className="text-xs font-semibold uppercase text-muted-foreground">
                      Próxima cuota · {data.proxima_cuota.numero_contrato ?? `Contrato #${data.proxima_cuota.contrato_id}`}
                    </Text>
                    <Text className="mt-1 text-lg font-bold text-foreground">
                      {data.proxima_cuota.numero_cuota === 0
                        ? `Inicial — ${formatUsd(data.proxima_cuota.saldo_pendiente)}`
                        : `Cuota #${data.proxima_cuota.numero_cuota} — ${formatUsd(data.proxima_cuota.saldo_pendiente)}`}
                    </Text>
                    <Text className="text-xs text-muted-foreground">
                      {formatBs(data.proxima_cuota.monto_bs)} · Vence {formatDate(data.proxima_cuota.fecha_vencimiento)}
                    </Text>
                  </View>
                  <StatusBadge status={data.proxima_cuota.estado} />
                </View>

                <View className="mt-3 flex-row gap-2">
                  <Button
                    label={data.proxima_cuota.numero_cuota === 0 ? 'Reportar Inicial' : 'Reportar esta cuota'}
                    size="sm"
                    className="flex-1"
                    onPress={() =>
                      router.push({
                        pathname: '/(tabs)/reportar',
                        params: {
                          contrato_id: String(data.proxima_cuota!.contrato_id),
                          plan_pago_id: String(data.proxima_cuota!.id),
                          single_cuota: '1',
                        },
                      })
                    }
                  />
                  <Button
                    label="Ver contrato"
                    variant="outline"
                    size="sm"
                    onPress={() => router.push(`/contratos/${data.proxima_cuota!.contrato_id}`)}
                  />
                </View>
              </Card>
            ) : null}

            {/* 2x2 KPI Grid */}
            <View className="flex-row flex-wrap gap-3">
              <Pressable
                onPress={() => router.push('/(tabs)/contratos')}
                className="min-w-[47%] flex-1 rounded-2xl border border-border bg-card p-4"
              >
                <View className="flex-row items-center justify-between">
                  <Text className="text-xs font-medium text-muted-foreground">Contratos activos</Text>
                  <FileText size={16} color={theme.primaryText} />
                </View>
                <Text className="mt-2 text-2xl font-extrabold text-foreground">
                  {data.contratos_activos}
                </Text>
                <Text className="text-[11px] text-muted-foreground">
                  de {data.total_contratos} registrados
                </Text>
              </Pressable>

              <Pressable
                onPress={() => router.push('/(tabs)/contratos')}
                className="min-w-[47%] flex-1 rounded-2xl border border-border bg-card p-4"
              >
                <View className="flex-row items-center justify-between">
                  <Text className="text-xs font-medium text-muted-foreground">Cuotas pendientes</Text>
                  <Calendar size={16} color="#D97706" />
                </View>
                <Text className="mt-2 text-2xl font-extrabold text-foreground">
                  {data.cuotas_pendientes}
                </Text>
                <Text className="text-[11px] text-muted-foreground">por cancelar</Text>
              </Pressable>

              <View className="min-w-[47%] flex-1 rounded-2xl border border-border bg-card p-4">
                <View className="flex-row items-center justify-between">
                  <Text className="text-xs font-medium text-muted-foreground">Cuotas vencidas</Text>
                  <AlertTriangle
                    size={16}
                    color={data.cuotas_vencidas > 0 ? '#DC2626' : '#676A7B'}
                  />
                </View>
                <Text
                  className={
                    data.cuotas_vencidas > 0
                      ? 'mt-2 text-2xl font-extrabold text-destructive'
                      : 'mt-2 text-2xl font-extrabold text-foreground'
                  }
                >
                  {data.cuotas_vencidas}
                </Text>
                <Text className="text-[11px] text-muted-foreground">
                  {data.cuotas_vencidas > 0 ? 'Requiere atención' : 'Sin atrasos'}
                </Text>
              </View>

              <Pressable
                onPress={() => router.push('/(tabs)/reportar')}
                className="min-w-[47%] flex-1 rounded-2xl border border-border bg-card p-4"
              >
                <View className="flex-row items-center justify-between">
                  <Text className="text-xs font-medium text-muted-foreground">En revisión</Text>
                  <Clock size={16} color="#0284C7" />
                </View>
                <Text className="mt-2 text-2xl font-extrabold text-foreground">
                  {data.reportes_pendientes}
                </Text>
                <View className="flex-row items-center gap-1">
                  <Text className="text-[11px] text-muted-foreground">Ver reportes</Text>
                  <ArrowRight size={11} color="#676A7B" />
                </View>
              </Pressable>
            </View>
          </>
        ) : null}
      </ScrollView>
    </SafeAreaView>
  );
}
