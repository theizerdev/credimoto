import * as React from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import {
  Bike,
  Calculator,
  Calendar,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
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

export default function CatalogoMotoDetailScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const router = useRouter();
  const queryClient = useQueryClient();
  const token = useAuthStore((s) => s.token);

  const [inicialPct, setInicialPct] = React.useState<number | null>(30);
  const [cuotaInicialInput, setCuotaInicialInput] = React.useState('');
  const [plazoSemanas, setPlazoSemanas] = React.useState(48);
  const [frecuenciaPago, setFrecuenciaPago] = React.useState<'semanal' | 'quincenal' | 'mensual'>('semanal');
  const [observaciones, setObservaciones] = React.useState('');
  const [showSchedule, setShowSchedule] = React.useState(false);
  const [confirmOpen, setConfirmOpen] = React.useState(false);
  const [authPromptOpen, setAuthPromptOpen] = React.useState(false);

  const detailQuery = useQuery({
    queryKey: ['cliente-catalogo-detail', id],
    queryFn: () => getCatalogoDetalle(id!),
    enabled: Boolean(id),
  });

  const moto = detailQuery.data;

  React.useEffect(() => {
    if (moto && cuotaInicialInput === '') {
      setCuotaInicialInput(String(Math.round(moto.precio_venta_usd * 0.3)));
    }
  }, [moto, cuotaInicialInput]);

  const numericInicial = Number(cuotaInicialInput) || 0;

  const simQuery = useQuery({
    queryKey: [
      'cliente-catalogo-simular',
      id,
      numericInicial,
      plazoSemanas,
      frecuenciaPago,
    ],
    queryFn: () =>
      simularFinanciamiento({
        moto_unidad_id: Number(id),
        cuota_inicial: numericInicial,
        plazo_semanas: plazoSemanas,
        frecuencia_pago: frecuenciaPago,
      }),
    enabled: Boolean(moto && numericInicial >= 0 && numericInicial < moto.precio_venta_usd),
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
    setCuotaInicialInput(String(Math.round((moto.precio_venta_usd * pct) / 100)));
  };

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
                className="h-56 w-80 rounded-2xl bg-slate-100"
                resizeMode="cover"
              />
            ))}
          </View>
        </ScrollView>
      ) : (
        <View className="h-48 items-center justify-center rounded-2xl border border-border bg-white">
          <Bike size={56} color="#64748B" />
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
          <Text className="text-2xl font-extrabold text-primary">
            {formatUsd(moto.precio_venta_usd)}
          </Text>
          <Text className="text-xs text-muted-foreground">
            {formatBs(moto.precio_venta_bs)}
            {moto.tasa_bcv ? ` (BCV ${Number(moto.tasa_bcv.usd_rate).toFixed(2)})` : ''}
          </Text>
        </View>

        {moto.descripcion ? (
          <Text className="text-xs leading-relaxed text-slate-600">{moto.descripcion}</Text>
        ) : null}

        <View className="flex-row flex-wrap gap-y-2.5 rounded-xl bg-slate-50 p-3">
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
          <View className="flex-row items-center gap-2 rounded-xl bg-blue-50 px-3 py-2">
            <MapPin size={15} color="#2563EB" />
            <Text className="flex-1 text-xs font-medium text-blue-900">
              Disponible en {moto.sucursal.nombre}
              {moto.sucursal.direccion ? ` · ${moto.sucursal.direccion}` : ''}
            </Text>
          </View>
        ) : null}
      </Card>

      {/* Interactive Financing Simulator */}
      <Card className="gap-4">
        <View className="flex-row items-center gap-2">
          <Calculator size={18} color="#2563EB" />
          <Text className="text-base font-bold text-foreground">
            Simulador de Financiamiento
          </Text>
        </View>

        {/* Initial payment % presets */}
        <View className="gap-2">
          <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
            Cuota inicial sugerida
          </Text>
          <View className="flex-row gap-2">
            {moto.opciones_financiamiento.porcentajes_inicial.map((pct) => {
              const active = inicialPct === pct;
              return (
                <Pressable
                  key={pct}
                  onPress={() => handleSelectPct(pct)}
                  className={cn(
                    'flex-1 items-center rounded-xl border py-2',
                    active ? 'border-primary bg-primary' : 'border-border bg-white',
                  )}
                >
                  <Text
                    className={cn(
                      'text-xs font-bold',
                      active ? 'text-white' : 'text-foreground',
                    )}
                  >
                    {pct}%
                  </Text>
                </Pressable>
              );
            })}
          </View>

          <Input
            label="Cuota inicial personalizada (USD)"
            keyboardType="decimal-pad"
            value={cuotaInicialInput}
            onChangeText={(val) => {
              setInicialPct(null);
              setCuotaInicialInput(val);
            }}
            error={
              numericInicial >= moto.precio_venta_usd
                ? 'Debe ser menor al precio total de la moto'
                : undefined
            }
          />
        </View>

        {/* Plazo */}
        <View className="gap-1.5">
          <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
            Plazo (semanas)
          </Text>
          <View className="flex-row gap-2">
            {moto.opciones_financiamiento.plazos_semanas.map((sem) => {
              const active = plazoSemanas === sem;
              return (
                <Pressable
                  key={sem}
                  onPress={() => setPlazoSemanas(sem)}
                  className={cn(
                    'flex-1 items-center rounded-xl border py-2',
                    active ? 'border-primary bg-accent' : 'border-border bg-white',
                  )}
                >
                  <Text
                    className={cn(
                      'text-xs font-bold',
                      active ? 'text-primary' : 'text-foreground',
                    )}
                  >
                    {sem} sem
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        {/* Frecuencia */}
        <View className="gap-1.5">
          <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
            Frecuencia de pago
          </Text>
          <View className="flex-row gap-2">
            {moto.opciones_financiamiento.frecuencias.map((freq) => {
              const active = frecuenciaPago === freq;
              return (
                <Pressable
                  key={freq}
                  onPress={() => setFrecuenciaPago(freq)}
                  className={cn(
                    'flex-1 items-center rounded-xl border py-2',
                    active ? 'border-primary bg-primary' : 'border-border bg-white',
                  )}
                >
                  <Text
                    className={cn(
                      'text-xs font-bold capitalize',
                      active ? 'text-white' : 'text-foreground',
                    )}
                  >
                    {freq}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>

        {simulacion ? (
          <View className="gap-2 rounded-2xl bg-slate-900 p-4">
            <Text className="text-xs font-medium text-slate-300">
              {simulacion.num_cuotas} cuotas ({simulacion.frecuencia_pago}) estimadas de:
            </Text>
            <View className="flex-row items-baseline justify-between">
              <Text className="text-2xl font-extrabold text-white">
                {formatUsd(simulacion.cuota_estimada_usd)}
              </Text>
              <Text className="text-xs font-semibold text-blue-200">
                {formatBs(simulacion.cuota_estimada_bs)}
              </Text>
            </View>
            <Separator className="bg-slate-700" />
            <View className="flex-row justify-between">
              <Text className="text-xs text-slate-300">
                A financiar: {formatUsd(simulacion.monto_financiado)}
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
                {showSchedule ? 'Ocultar cronograma' : 'Ver fechas de cuotas'}
              </Text>
              {showSchedule ? (
                <ChevronUp size={15} color="#FFFFFF" />
              ) : (
                <ChevronDown size={15} color="#FFFFFF" />
              )}
            </Pressable>

            {showSchedule ? (
              <View className="mt-2 gap-1.5 rounded-xl bg-white p-3">
                {simulacion.plan_proyectado.slice(0, 12).map((row) => (
                  <View
                    key={row.numero}
                    className="flex-row items-center justify-between border-b border-slate-100 py-1.5"
                  >
                    <View className="flex-row items-center gap-1.5">
                      <Calendar size={13} color="#64748B" />
                      <Text className="text-xs font-semibold text-foreground">
                        {row.numero === 0 ? 'Inicial' : `Cuota #${row.numero}`}
                      </Text>
                      <Text className="text-[11px] text-muted-foreground">
                        · {formatDate(row.fecha)}
                      </Text>
                    </View>
                    <Text className="text-xs font-bold text-primary">
                      {formatUsd(row.total)}
                    </Text>
                  </View>
                ))}
                {simulacion.plan_proyectado.length > 12 ? (
                  <Text className="pt-1 text-center text-[11px] text-muted-foreground">
                    + {simulacion.plan_proyectado.length - 12} cuotas adicionales al concretar
                  </Text>
                ) : null}
              </View>
            ) : null}
          </View>
        ) : null}

        <Button onPress={handleConcretarPress}>
          <CheckCircle2 size={18} color="#FFFFFF" />
          <Text className="text-sm font-bold text-white">Concretar Contrato</Text>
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
            <View className="gap-1.5 rounded-xl bg-slate-50 p-3">
              <Text className="text-xs text-slate-600">
                Precio: <Text className="font-bold text-foreground">{formatUsd(simulacion.precio_venta_final)}</Text>
              </Text>
              <Text className="text-xs text-slate-600">
                Inicial: <Text className="font-bold text-foreground">{formatUsd(simulacion.cuota_inicial)}</Text>
              </Text>
              <Text className="text-xs text-slate-600">
                Plan: <Text className="font-bold text-primary">{simulacion.num_cuotas} cuotas {simulacion.frecuencia_pago}es de {formatUsd(simulacion.cuota_estimada_usd)}</Text>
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
