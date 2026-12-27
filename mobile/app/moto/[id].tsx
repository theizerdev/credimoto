import * as React from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import {
  Banknote,
  Bike,
  Calculator,
  Calendar,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Info,
  MapPin,
} from 'lucide-react-native';
import {
  Alert,
  Image,
  Pressable,
  RefreshControl,
  ScrollView,
  View,
} from 'react-native';
import { EstadoSelect } from '@/components/EstadoSelect';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn, formatBs, formatDate, formatUsd } from '@/lib/utils';
import {
  createContract,
  getCatalogoDetalle,
  simularFinanciamiento,
} from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';

export default function CatalogoMotoDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const router = useRouter();
  const theme = useAppTheme();
  const queryClient = useQueryClient();
  const token = useAuthStore((s) => s.token);
  const cliente = useAuthStore((s) => s.cliente);

  const [guestEstadoId, setGuestEstadoId] = React.useState<number | null>(null);
  const [financingMode, setFinancingMode] = React.useState<'sin_inicial' | 'con_inicial'>('sin_inicial');
  const [inicialPct, setInicialPct] = React.useState<number>(0);
  const [frecuenciaPago, setFrecuenciaPago] = React.useState<'quincenal' | 'mensual'>('quincenal');
  const [observaciones, setObservaciones] = React.useState('');
  const [showSchedule, setShowSchedule] = React.useState(false);
  const [confirmOpen, setConfirmOpen] = React.useState(false);
  const [authPromptOpen, setAuthPromptOpen] = React.useState(false);

  const effectiveEstadoId = token ? (cliente?.estado_id ?? null) : guestEstadoId;

  const detailQuery = useQuery({
    queryKey: ['cliente-catalogo-detail', id, effectiveEstadoId],
    queryFn: () => getCatalogoDetalle(id!, effectiveEstadoId),
    enabled: Boolean(id),
  });

  const moto = detailQuery.data;
  const policy = moto?.opciones_financiamiento ?? null;
  const permiteConInicial = Boolean(
    policy?.permite_con_inicial ?? policy?.zona === 'capital',
  );
  const isConInicial = permiteConInicial && financingMode === 'con_inicial';

  const metodoSinInicial = React.useMemo(
    () => policy?.metodos_financiamiento?.find((m) => m.codigo === 'sin_inicial') ?? null,
    [policy],
  );
  const metodoConInicial = React.useMemo(
    () => policy?.metodos_financiamiento?.find((m) => m.codigo === 'con_inicial') ?? null,
    [policy],
  );
  const activeMetodo = isConInicial ? metodoConInicial : metodoSinInicial;

  React.useEffect(() => {
    if (!policy) return;
    if (!permiteConInicial && financingMode !== 'sin_inicial') {
      setFinancingMode('sin_inicial');
    }
    const allowedPcts = isConInicial
      ? (metodoConInicial?.porcentajes_inicial ?? [40, 50])
      : [0];
    if (!allowedPcts.includes(inicialPct)) {
      setInicialPct(allowedPcts[0] ?? 0);
    }
    const allowedFreqs = (
      activeMetodo?.frecuencias_permitidas ?? policy.frecuencias_permitidas
    ).filter(
      (f): f is 'quincenal' | 'mensual' => f === 'quincenal' || f === 'mensual',
    );
    if (allowedFreqs.length > 0 && !allowedFreqs.includes(frecuenciaPago)) {
      setFrecuenciaPago(allowedFreqs[0]);
    }
  }, [policy, permiteConInicial, financingMode, isConInicial, metodoConInicial, activeMetodo, inicialPct, frecuenciaPago]);

  const plazoSemanas = React.useMemo(() => {
    if (activeMetodo?.plazo_semanas_por_frecuencia?.[frecuenciaPago]) {
      return activeMetodo.plazo_semanas_por_frecuencia[frecuenciaPago];
    }
    return isConInicial ? 30 : 48;
  }, [activeMetodo, frecuenciaPago, isConInicial]);

  const numericInicial = React.useMemo(() => {
    if (!moto || !isConInicial) return 0;
    const raw = (moto.precio_venta_usd * inicialPct) / 100;
    return Math.round(raw);
  }, [moto, inicialPct, isConInicial]);

  const simQuery = useQuery({
    queryKey: [
      'cliente-catalogo-simular',
      id,
      numericInicial,
      plazoSemanas,
      frecuenciaPago,
      effectiveEstadoId,
    ],
    queryFn: () =>
      simularFinanciamiento({
        moto_unidad_id: Number(id),
        cuota_inicial: numericInicial,
        plazo_semanas: plazoSemanas,
        frecuencia_pago: frecuenciaPago,
        estado_id: effectiveEstadoId,
      }),
    enabled: Boolean(moto && policy && numericInicial >= 0 && numericInicial < moto.precio_venta_usd),
  });

  const contractMutation = useMutation({
    mutationFn: createContract,
    onSuccess: async (created) => {
      setConfirmOpen(false);
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ['cliente-catalogo'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-contracts'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-dashboard'] }),
      ]);
      Alert.alert(
        '¡Contrato registrado!',
        `Tu contrato ${created.numero} fue creado y la motocicleta quedó reservada para ti.`,
      );
      router.replace(`/contratos/${created.id}`);
    },
    onError: (error) => {
      setConfirmOpen(false);
      Alert.alert(
        'No se pudo concretar',
        extractApiError(error, 'Esta motocicleta ya no está disponible.'),
      );
    },
  });

  if (detailQuery.isLoading) {
    return <LoadingView label="Cargando ficha de la motocicleta..." />;
  }

  if (detailQuery.error || !moto) {
    return (
      <View className="flex-1 bg-background p-4">
        <ErrorView
          message={extractApiError(detailQuery.error, 'Esta motocicleta ya no está disponible.')}
          onRetry={() => void detailQuery.refetch()}
        />
      </View>
    );
  }

  const handleSelectPct = (pct: number) => {
    setInicialPct(pct);
  };

  const formatCashOrUsd = (val: number) =>
    isConInicial
      ? `$${Math.round(val).toLocaleString('en-US')}`
      : formatUsd(val);

  const handleConcretarPress = () => {
    if (numericInicial >= moto.precio_venta_usd || numericInicial < 0) {
      Alert.alert('Inicial inválida', 'La cuota inicial debe ser menor al precio de la moto.');
      return;
    }

    if (!token) {
      setAuthPromptOpen(true);
      return;
    }

    setConfirmOpen(true);
  };

  const simulacion = simQuery.data;

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-4 p-4 pb-12"
      keyboardShouldPersistTaps="handled"
      refreshControl={
        <RefreshControl
          refreshing={detailQuery.isRefetching}
          onRefresh={() => void detailQuery.refetch()}
        />
      }
    >
      {/* Gallery */}
      {moto.fotos.length > 0 ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} className="-mx-1">
          <View className="flex-row gap-3 px-1">
            {moto.fotos.map((foto) => (
              <Image
                key={foto.id}
                source={{ uri: foto.url }}
                className="h-56 w-80 rounded-2xl bg-muted"
                resizeMode="cover"
              />
            ))}
          </View>
        </ScrollView>
      ) : (
        <View className="h-48 items-center justify-center rounded-2xl border border-border bg-card">
          <Bike size={56} color={theme.mutedForeground} />
          <Text className="mt-1 text-xs text-muted-foreground">Sin fotos cargadas</Text>
        </View>
      )}

      {/* Header & Specs */}
      <Card className="gap-3">
        <View className="flex-row items-start justify-between gap-2">
          <View className="flex-1">
            <Text className="text-xl font-extrabold text-foreground">{moto.titulo}</Text>
            <Text className="text-xs text-muted-foreground">
              {[moto.marca, moto.modelo, moto.anio].filter(Boolean).join(' · ')}
            </Text>
          </View>
          <Badge
            label={moto.condicion === 'usado' ? 'Usada' : 'Nueva'}
            variant={moto.condicion === 'usado' ? 'warning' : 'success'}
          />
        </View>

        <View>
          <Text className="text-2xl font-extrabold text-primary-text">
            {formatUsd(moto.precio_venta_usd)}
          </Text>
          <Text className="text-xs text-muted-foreground">
            {formatBs(moto.precio_venta_bs)}
            {moto.tasa_bcv ? ` (BCV ${Number(moto.tasa_bcv.usd_rate).toFixed(2)})` : ''}
          </Text>
        </View>

        {moto.descripcion ? (
          <Text className="text-xs leading-relaxed text-muted-foreground">{moto.descripcion}</Text>
        ) : null}

        <View className="flex-row flex-wrap gap-y-2.5 rounded-xl bg-background p-3">
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Color</Text>
            <Text className="text-xs font-semibold text-foreground">{moto.color ?? '—'}</Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Cilindrada</Text>
            <Text className="text-xs font-semibold text-foreground">{moto.cilindrada ?? '—'}</Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Tipo</Text>
            <Text className="text-xs font-semibold text-foreground">{moto.tipo ?? '—'}</Text>
          </View>
          <View className="w-1/2">
            <Text className="text-[11px] text-muted-foreground">Kilometraje</Text>
            <Text className="text-xs font-semibold text-foreground">{moto.kilometraje} km</Text>
          </View>
        </View>

        {moto.sucursal ? (
          <View className="flex-row items-center gap-2 rounded-xl bg-primary-label px-3 py-2">
            <MapPin size={15} color={theme.primaryText} />
            <Text className="flex-1 text-xs font-medium text-foreground">
              Disponible en {moto.sucursal.nombre}
              {moto.sucursal.direccion ? ` · ${moto.sucursal.direccion}` : ''}
            </Text>
          </View>
        ) : null}
      </Card>

      {/* Interactive Financing Simulator */}
      <Card className="gap-4">
        <View className="flex-row items-center justify-between gap-2">
          <View className="flex-row items-center gap-2">
            <Calculator size={18} color={theme.primaryText} />
            <Text className="text-base font-bold text-foreground">
              {policy?.plan_nombre ?? 'Plan de Financiamiento'}
            </Text>
          </View>
          <Badge
            label={
              permiteConInicial
                ? isConInicial
                  ? 'Con Inicial · Oficina'
                  : '0% Inicial · 12m'
                : '0% Inicial · 12m'
            }
            variant={isConInicial ? 'warning' : 'primary'}
          />
        </View>

        {/* Guest state picker so they can preview their exact zone plan */}
        {!token ? (
          <View className="gap-1">
            <EstadoSelect
              label="Tu estado (para ver tu plan)"
              placeholder="Selecciona tu estado en Venezuela"
              value={guestEstadoId}
              onChange={(val) => setGuestEstadoId(val)}
            />
          </View>
        ) : cliente?.estado?.nombre ? (
          <View className="flex-row items-center gap-2 rounded-xl border border-border bg-background px-3 py-2">
            <MapPin size={14} color={theme.primaryText} />
            <Text className="flex-1 text-xs text-muted-foreground">
              Plan automático asignado para{' '}
              <Text className="font-bold text-foreground">{cliente.estado.nombre}</Text>
            </Text>
          </View>
        ) : null}

        {/* Financing method selector (only for Distrito Capital, Vargas / La Guaira & Miranda) */}
        {permiteConInicial ? (
          <View className="gap-2">
            <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Método de financiamiento
            </Text>
            <View className="flex-row gap-2.5">
              <Pressable
                onPress={() => {
                  setFinancingMode('sin_inicial');
                  setInicialPct(0);
                }}
                className={cn(
                  'flex-1 rounded-xl border px-3 py-3',
                  !isConInicial ? 'border-primary bg-primary' : 'border-border bg-card',
                )}
              >
                <Text
                  className={cn(
                    'text-center text-sm font-extrabold',
                    !isConInicial ? 'text-primary-foreground' : 'text-foreground',
                  )}
                >
                  0% Inicial
                </Text>
                <Text
                  className={cn(
                    'mt-0.5 text-center text-[11px] font-medium',
                    !isConInicial ? 'text-primary-foreground opacity-85' : 'text-muted-foreground',
                  )}
                >
                  12 meses · Pago Móvil
                </Text>
              </Pressable>

              <Pressable
                onPress={() => {
                  setFinancingMode('con_inicial');
                  const defaultPct = metodoConInicial?.porcentajes_inicial?.[0] ?? 40;
                  setInicialPct((curr) =>
                    (metodoConInicial?.porcentajes_inicial ?? [40, 50]).includes(curr)
                      ? curr
                      : defaultPct,
                  );
                }}
                className={cn(
                  'flex-1 rounded-xl border px-3 py-3',
                  isConInicial ? 'border-primary bg-primary' : 'border-border bg-card',
                )}
              >
                <Text
                  className={cn(
                    'text-center text-sm font-extrabold',
                    isConInicial ? 'text-primary-foreground' : 'text-foreground',
                  )}
                >
                  Con Inicial
                </Text>
                <Text
                  className={cn(
                    'mt-0.5 text-center text-[11px] font-medium',
                    isConInicial ? 'text-primary-foreground opacity-85' : 'text-muted-foreground',
                  )}
                >
                  40% / 50% · Divisas oficina
                </Text>
              </Pressable>
            </View>
          </View>
        ) : null}

        {/* Initial payment options */}
        {isConInicial ? (
          <View className="gap-2">
            <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Selecciona tu inicial
            </Text>
            <View className="flex-row gap-2.5">
              {(metodoConInicial?.porcentajes_inicial ?? [40, 50]).map((pct) => {
                const active = inicialPct === pct;
                const amount = Math.round((moto.precio_venta_usd * pct) / 100);
                return (
                  <Pressable
                    key={pct}
                    onPress={() => handleSelectPct(pct)}
                    className={cn(
                      'flex-1 items-center rounded-xl border px-3 py-3',
                      active ? 'border-primary bg-primary' : 'border-border bg-card',
                    )}
                  >
                    <Text
                      className={cn(
                        'text-sm font-extrabold',
                        active ? 'text-primary-foreground' : 'text-foreground',
                      )}
                    >
                      {pct}%
                    </Text>
                    <Text
                      className={cn(
                        'mt-0.5 text-xs font-semibold',
                        active ? 'text-primary-foreground opacity-85' : 'text-muted-foreground',
                      )}
                    >
                      ${amount.toLocaleString('en-US')}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>
        ) : (
          <View
            className="flex-row items-center justify-between rounded-xl border px-3.5 py-2.5"
            style={{
              borderColor: theme.isDark ? '#166534' : '#A7F3D0',
              backgroundColor: theme.isDark ? '#052E16' : '#ECFDF5',
            }}
          >
            <Text
              className="text-xs font-semibold"
              style={{ color: theme.isDark ? '#BBF7D0' : '#065F46' }}
            >
              Cuota inicial · Plan 12 meses
            </Text>
            <Text
              className="text-sm font-extrabold"
              style={{ color: theme.isDark ? '#86EFAC' : '#065F46' }}
            >
              0% ($0.00)
            </Text>
          </View>
        )}

        {/* Frecuencia (Quincenal / Mensual) */}
        <View className="gap-1.5">
          <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
            Frecuencia de pago
          </Text>
          <View className="flex-row gap-2.5">
            {(['quincenal', 'mensual'] as const).map((freq) => {
              const active = frecuenciaPago === freq;
              const sub = isConInicial
                ? freq === 'quincenal'
                  ? '15 quincenas (7.5 meses)'
                  : '8 cuotas (7.5 meses)'
                : freq === 'quincenal'
                  ? '24 cuotas (12 meses)'
                  : '12 cuotas (12 meses)';
              return (
                <Pressable
                  key={freq}
                  onPress={() => setFrecuenciaPago(freq)}
                  className={cn(
                    'flex-1 items-center rounded-xl border px-3 py-3',
                    active ? 'border-primary bg-primary' : 'border-border bg-card',
                  )}
                >
                  <Text
                    className={cn(
                      'text-sm font-bold capitalize',
                      active ? 'text-primary-foreground' : 'text-foreground',
                    )}
                  >
                    {freq}
                  </Text>
                  <Text
                    className={cn(
                      'mt-0.5 text-[11px] font-medium',
                      active ? 'text-primary-foreground opacity-85' : 'text-muted-foreground',
                    )}
                  >
                    {sub}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        {isConInicial ? (
          <View
            className="flex-row items-start gap-2 rounded-xl border px-3 py-2.5"
            style={{
              borderColor: theme.isDark ? '#92400E' : '#FDE68A',
              backgroundColor: theme.isDark ? '#33240B' : '#FFFBEB',
            }}
          >
            <Banknote size={16} color={theme.isDark ? '#FCD34D' : '#B45309'} />
            <Text
              className="flex-1 text-xs leading-4"
              style={{ color: theme.isDark ? '#FDE68A' : '#78350F' }}
            >
              Si seleccionas <Text className="font-bold">Con Inicial</Text>, los pagos deben realizarse en{' '}
              <Text className="font-bold">Divisas (Efectivo USD)</Text> directamente en la oficina de la empresa, en montos exactos sin decimales.
            </Text>
          </View>
        ) : null}

        {simulacion ? (
          <View className="gap-2 rounded-2xl bg-[#282A42] p-4">
            <Text className="text-xs font-medium text-slate-300">
              {simulacion.cuotas_regulares ?? simulacion.num_cuotas} cuotas ({simulacion.frecuencia_pago}) de:
            </Text>
            <View className="flex-row items-baseline justify-between">
              <Text className="text-2xl font-extrabold text-white">
                {formatCashOrUsd(simulacion.cuota_estimada_usd)}
                {isConInicial ? ' USD' : ''}
              </Text>
              {!isConInicial ? (
                <Text className="text-xs font-semibold text-[#C8C3FA]">
                  {formatBs(simulacion.cuota_estimada_bs)}
                </Text>
              ) : (
                <Text className="text-xs font-semibold text-amber-300">
                  Divisas en oficina · sin decimales
                </Text>
              )}
            </View>

            {isConInicial && (simulacion.cuota_ajuste_usd ?? 0) > 0 ? (
              <View className="flex-row items-center gap-1.5 rounded-lg bg-amber-500/20 px-2.5 py-1.5">
                <Info size={13} color="#FDE68A" />
                <Text className="flex-1 text-[11px] font-medium text-amber-100">
                  + 1 cuota final de ajuste (#{simulacion.num_cuotas}) de{' '}
                  <Text className="font-bold text-white">
                    {formatCashOrUsd(simulacion.cuota_ajuste_usd ?? 0)}
                  </Text>{' '}
                  por redondeo de céntimos.
                </Text>
              </View>
            ) : null}

            <Separator className="bg-slate-700" />
            <View className="flex-row justify-between">
              <Text className="text-xs text-slate-300">
                A financiar: {formatCashOrUsd(simulacion.monto_financiado)}
              </Text>
              <Text className="text-xs text-slate-300">
                Fin est.: {formatDate(simulacion.fecha_fin_estimada)}
              </Text>
            </View>

            <Pressable
              onPress={() => setShowSchedule((prev) => !prev)}
              className="mt-1 flex-row items-center justify-center gap-1 rounded-lg bg-white/10 py-2"
            >
              <Text className="text-xs font-semibold text-white">
                {showSchedule ? 'Ocultar cronograma' : 'Ver todas las cuotas'}
              </Text>
              {showSchedule ? (
                <ChevronUp size={15} color="#FFFFFF" />
              ) : (
                <ChevronDown size={15} color="#FFFFFF" />
              )}
            </Pressable>

            {showSchedule ? (
              <View className="mt-2 gap-1.5 rounded-xl bg-card p-3">
                {simulacion.plan_proyectado.map((row) => {
                  const isAjuste = row.tipo === 'ajuste';
                  return (
                    <View
                      key={row.numero}
                      className={cn(
                        'flex-row items-center justify-between border-b border-border py-1.5',
                        isAjuste ? 'rounded-lg bg-amber-50 px-2' : '',
                      )}
                    >
                      <View className="flex-row items-center gap-1.5">
                        <Calendar size={13} color={isAjuste ? '#B45309' : theme.mutedForeground} />
                        <Text
                          className={cn(
                            'text-xs font-semibold',
                            isAjuste ? 'text-amber-900' : 'text-foreground',
                          )}
                        >
                          {row.numero === 0
                            ? 'Inicial'
                            : isAjuste
                              ? `Cuota de ajuste #${row.numero}`
                              : `Cuota #${row.numero}`}
                        </Text>
                        <Text className="text-[11px] text-muted-foreground">
                          · {formatDate(row.fecha)}
                        </Text>
                      </View>
                      <Text
                        className={cn(
                          'text-xs font-bold',
                          isAjuste ? 'text-amber-800' : 'text-primary-text',
                        )}
                      >
                        {formatCashOrUsd(row.total)}
                      </Text>
                    </View>
                  );
                })}
              </View>
            ) : null}
          </View>
        ) : null}

        <Button onPress={handleConcretarPress}>
          <CheckCircle2 size={18} color={theme.primaryForeground} />
          <Text className="text-sm font-bold text-primary-foreground">Concretar Contrato</Text>
        </Button>
      </Card>

      {/* Guest Auth Prompt Dialog */}
      <Dialog open={authPromptOpen} onOpenChange={setAuthPromptOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Crea tu cuenta para continuar</DialogTitle>
            <DialogDescription>
              Para reservar esta {moto.titulo} y generar tu contrato necesitas iniciar sesión o registrarte en segundos.
            </DialogDescription>
          </DialogHeader>
          <DialogFooter className="flex-col gap-2">
            <Button
              label="Registrarme ahora"
              onPress={() => {
                setAuthPromptOpen(false);
                router.push({
                  pathname: '/(auth)/register',
                  params: { redirect: `/moto/${moto.id}` },
                });
              }}
            />
            <Button
              label="Ya tengo cuenta"
              variant="outline"
              onPress={() => {
                setAuthPromptOpen(false);
                router.push({
                  pathname: '/(auth)/login',
                  params: { redirect: `/moto/${moto.id}` },
                });
              }}
            />
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* Authenticated Contract Confirmation Dialog */}
      <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Confirmar solicitud de contrato</DialogTitle>
            <DialogDescription>
              Se reservará la unidad {moto.titulo} en {moto.sucursal?.nombre ?? 'sucursal'} y se generará tu plan de pagos.
            </DialogDescription>
          </DialogHeader>

          {simulacion ? (
            <View className="gap-1.5 rounded-xl bg-background p-3">
              <Text className="text-xs text-muted-foreground">
                Precio: <Text className="font-bold text-foreground">{formatUsd(simulacion.precio_venta_final)}</Text>
              </Text>
              <Text className="text-xs text-muted-foreground">
                Inicial: <Text className="font-bold text-foreground">{formatUsd(simulacion.cuota_inicial)}</Text>
              </Text>
              <Text className="text-xs text-muted-foreground">
                Plan: <Text className="font-bold text-primary-text">{simulacion.num_cuotas} cuotas {simulacion.frecuencia_pago}es de {formatUsd(simulacion.cuota_estimada_usd)}</Text>
              </Text>
            </View>
          ) : null}

          <Input
            label="Observaciones (opcional)"
            placeholder="Ej: Retiro en tienda esta semana"
            value={observaciones}
            onChangeText={setObservaciones}
          />

          <DialogFooter>
            <DialogClose asChild>
              <Button label="Cancelar" variant="outline" size="sm" />
            </DialogClose>
            <Button
              label="Confirmar Contrato"
              size="sm"
              loading={contractMutation.isPending}
              onPress={() =>
                contractMutation.mutate({
                  moto_unidad_id: moto.id,
                  cuota_inicial: numericInicial,
                  plazo_semanas: plazoSemanas,
                  frecuencia_pago: frecuenciaPago,
                  observaciones: observaciones.trim() || undefined,
                })
              }
            />
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </ScrollView>
  );
}
