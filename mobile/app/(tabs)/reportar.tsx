import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import * as ImageManipulator from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import { useLocalSearchParams } from 'expo-router';
import {
  AlertCircle,
  Camera,
  CheckCircle2,
  Image as ImageIcon,
  Send,
  Trash2,
  TrendingUp,
} from 'lucide-react-native';
import { Controller, useForm } from 'react-hook-form';
import {
  Alert,
  Image,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  View,
} from 'react-native';
import { z } from 'zod';
import { GuestPromptCard } from '@/components/guest-prompt';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { EmptyState, LoadingView } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn, formatBs, formatDate, formatUsd, metodoLabel } from '@/lib/utils';
import {
  getContract,
  getContracts,
  getExchangeRate,
  getPaymentReports,
  submitPaymentReport,
} from '@/services/clienteApi';
import type { MetodoPagoReporte } from '@/types/api';
import { useAuthStore } from '@/store/authStore';

const METODOS: { value: MetodoPagoReporte; label: string }[] = [
  { value: 'pago_movil', label: 'Pago Móvil' },
  { value: 'transferencia', label: 'Transferencia' },
  { value: 'zelle', label: 'Zelle' },
  { value: 'binance', label: 'Binance' },
  { value: 'punto_de_venta', label: 'Punto' },
  { value: 'efectivo', label: 'Efectivo' },
];

const reportSchema = z.object({
  contrato_id: z.string().min(1, 'Selecciona un contrato'),
  plan_pago_id: z.string().optional(),
  metodo_pago: z.enum([
    'pago_movil',
    'transferencia',
    'efectivo',
    'punto_de_venta',
    'zelle',
    'binance',
    'otro',
  ]),
  banco_origen: z.string().max(100).optional(),
  referencia: z.string().trim().min(4, 'La referencia debe tener al menos 4 caracteres'),
  monto_usd: z.coerce.number().positive('El monto debe ser mayor a 0'),
  fecha_pago: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Formato YYYY-MM-DD'),
  notas: z.string().max(500).optional(),
});

type ReportFormValues = z.infer<typeof reportSchema>;

interface ComprobanteAsset {
  uri: string;
  name: string;
  type: string;
}

export default function ReportarPagoScreen() {
  const params = useLocalSearchParams<{ contratoId?: string; planPagoId?: string }>();
  const queryClient = useQueryClient();
  const token = useAuthStore((s) => s.token);

  const [activeTab, setActiveTab] = React.useState<'nuevo' | 'historial'>('nuevo');
  const [comprobante, setComprobante] = React.useState<ComprobanteAsset | null>(null);
  const [comprobanteError, setComprobanteError] = React.useState<string | null>(null);
  const [previewUrl, setPreviewUrl] = React.useState<string | null>(null);
  const [submitBanner, setSubmitBanner] = React.useState<{ type: 'success' | 'error'; text: string } | null>(null);

  const today = React.useMemo(() => new Date().toISOString().slice(0, 10), []);

  const {
    control,
    handleSubmit,
    setValue,
    watch,
    reset,
    formState: { errors },
  } = useForm<ReportFormValues>({
    resolver: zodResolver(reportSchema),
    defaultValues: {
      contrato_id: params.contratoId ?? '',
      plan_pago_id: params.planPagoId ?? '',
      metodo_pago: 'pago_movil',
      banco_origen: '',
      referencia: '',
      monto_usd: 0,
      fecha_pago: today,
      notas: '',
    },
  });

  const selectedContratoId = watch('contrato_id');
  const selectedCuotaId = watch('plan_pago_id');
  const montoUsdValue = watch('monto_usd');
  const metodoValue = watch('metodo_pago');

  const contractsQuery = useQuery({
    queryKey: ['cliente-contracts'],
    queryFn: getContracts,
    enabled: Boolean(token),
  });

  const exchangeRateQuery = useQuery({
    queryKey: ['cliente-exchange-rate'],
    queryFn: getExchangeRate,
    enabled: Boolean(token),
  });

  const contractDetailQuery = useQuery({
    queryKey: ['cliente-contract', selectedContratoId],
    queryFn: () => getContract(selectedContratoId),
    enabled: Boolean(token && selectedContratoId),
  });

  const reportsQuery = useQuery({
    queryKey: ['cliente-payment-reports'],
    queryFn: () => getPaymentReports(1),
    enabled: Boolean(token),
  });

  React.useEffect(() => {
    if (params.contratoId) {
      setValue('contrato_id', params.contratoId);
      setActiveTab('nuevo');
    }
    if (params.planPagoId) {
      setValue('plan_pago_id', params.planPagoId);
    }
  }, [params.contratoId, params.planPagoId, setValue]);

  const activeContracts = React.useMemo(
    () => (contractsQuery.data ?? []).filter((c) => c.estado === 'activo' || c.estado === 'mora'),
    [contractsQuery.data],
  );

  React.useEffect(() => {
    if (!selectedContratoId && activeContracts.length === 1) {
      setValue('contrato_id', String(activeContracts[0].id));
    }
  }, [activeContracts, selectedContratoId, setValue]);

  const openCuotas = React.useMemo(
    () => (contractDetailQuery.data?.plan_pagos ?? []).filter((p) => p.estado !== 'pagado'),
    [contractDetailQuery.data],
  );

  React.useEffect(() => {
    if (!selectedCuotaId) {
      return;
    }
    const found = openCuotas.find((c) => String(c.id) === selectedCuotaId);
    if (found) {
      setValue('monto_usd', Number(found.saldo_pendiente));
    }
  }, [selectedCuotaId, openCuotas, setValue]);

  const usdRate = exchangeRateQuery.data?.usd_rate ?? null;
  const estimatedBs = usdRate && Number(montoUsdValue) > 0
    ? Number(montoUsdValue) * usdRate
    : null;

  const compressAndSetImage = async (asset: ImagePicker.ImagePickerAsset) => {
    setComprobanteError(null);
    try {
      const manipulated = await ImageManipulator.manipulateAsync(
        asset.uri,
        [{ resize: { width: 1280 } }],
        { compress: 0.75, format: ImageManipulator.SaveFormat.JPEG },
      );

      setComprobante({
        uri: manipulated.uri,
        name: `comprobante-${Date.now()}.jpg`,
        type: 'image/jpeg',
      });
    } catch {
      setComprobante({
        uri: asset.uri,
        name: asset.fileName ?? `comprobante-${Date.now()}.jpg`,
        type: asset.mimeType ?? 'image/jpeg',
      });
    }
  };

  const pickFromGallery = async () => {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      Alert.alert('Permiso requerido', 'Autoriza el acceso a tus fotos para adjuntar el comprobante.');
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      quality: 0.9,
      allowsEditing: false,
    });
    if (!result.canceled && result.assets[0]) {
      await compressAndSetImage(result.assets[0]);
    }
  };

  const pickFromCamera = async () => {
    const permission = await ImagePicker.requestCameraPermissionsAsync();
    if (!permission.granted) {
      Alert.alert('Permiso requerido', 'Autoriza la cámara para tomar foto del comprobante.');
      return;
    }
    const result = await ImagePicker.launchCameraAsync({
      mediaTypes: ['images'],
      quality: 0.9,
      allowsEditing: false,
    });
    if (!result.canceled && result.assets[0]) {
      await compressAndSetImage(result.assets[0]);
    }
  };

  const mutation = useMutation({
    mutationFn: submitPaymentReport,
    onSuccess: async () => {
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ['cliente-payment-reports'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-dashboard'] }),
      ]);
      reset({
        contrato_id: selectedContratoId,
        plan_pago_id: '',
        metodo_pago: 'pago_movil',
        banco_origen: '',
        referencia: '',
        monto_usd: 0,
        fecha_pago: today,
        notas: '',
      });
      setComprobante(null);
      setSubmitBanner({
        type: 'success',
        text: 'Pago reportado correctamente. Administración verificará tu comprobante pronto.',
      });
      setActiveTab('historial');
    },
    onError: (error) => {
      setSubmitBanner({
        type: 'error',
        text: extractApiError(error, 'No se pudo enviar el reporte de pago.'),
      });
    },
  });

  const onSubmit = (values: ReportFormValues) => {
    setSubmitBanner(null);
    if (!comprobante) {
      setComprobanteError('Debes adjuntar la imagen o capture del comprobante.');
      return;
    }

    const formData = new FormData();
    formData.append('contrato_id', values.contrato_id);
    if (values.plan_pago_id) {
      formData.append('plan_pago_id', values.plan_pago_id);
    }
    formData.append('metodo_pago', values.metodo_pago);
    if (values.banco_origen) {
      formData.append('banco_origen', values.banco_origen);
    }
    formData.append('referencia', values.referencia);
    formData.append('monto_usd', String(values.monto_usd));
    if (estimatedBs !== null) {
      formData.append('monto_bs', estimatedBs.toFixed(2));
    }
    formData.append('fecha_pago', values.fecha_pago);
    if (values.notas) {
      formData.append('notas', values.notas);
    }

    if (Platform.OS === 'web') {
      Alert.alert('Aviso', 'En web utiliza un dispositivo móvil o emulador para enviar archivos.');
      return;
    }

    formData.append('comprobante', {
      uri: comprobante.uri,
      name: comprobante.name,
      type: comprobante.type,
    } as unknown as Blob);

    mutation.mutate(formData);
  };

  if (!token) {
    return (
      <ScrollView className="flex-1 bg-background" contentContainerClassName="gap-4 p-4">
        <GuestPromptCard
          title="Reporta tus pagos desde la app"
          description="Inicia sesión o crea tu cuenta para subir comprobantes de Pago Móvil o transferencia y seguir su aprobación."
          redirectPath="/(tabs)/reportar"
        />
      </ScrollView>
    );
  }

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-4 p-4 pb-10"
      keyboardShouldPersistTaps="handled"
      refreshControl={
        <RefreshControl
          refreshing={reportsQuery.isRefetching}
          onRefresh={() => {
            void reportsQuery.refetch();
            void contractsQuery.refetch();
            void exchangeRateQuery.refetch();
          }}
        />
      }
    >
      <Tabs value={activeTab} onValueChange={(v) => setActiveTab(v as 'nuevo' | 'historial')}>
        <TabsList>
          <TabsTrigger value="nuevo" label="Nuevo Reporte" active={activeTab === 'nuevo'} />
          <TabsTrigger
            value="historial"
            label={`Mis Reportes (${reportsQuery.data?.meta.total ?? 0})`}
            active={activeTab === 'historial'}
          />
        </TabsList>

        {submitBanner ? (
          <View
            className={cn(
              'flex-row items-center gap-2 rounded-xl border px-3.5 py-2.5',
              submitBanner.type === 'success'
                ? 'border-emerald-200 bg-emerald-50'
                : 'border-red-200 bg-red-50',
            )}
          >
            {submitBanner.type === 'success' ? (
              <CheckCircle2 size={18} color="#059669" />
            ) : (
              <AlertCircle size={18} color="#DC2626" />
            )}
            <Text
              className={cn(
                'flex-1 text-xs font-medium',
                submitBanner.type === 'success' ? 'text-emerald-800' : 'text-red-700',
              )}
            >
              {submitBanner.text}
            </Text>
          </View>
        ) : null}

        <TabsContent value="nuevo">
          {contractsQuery.isLoading ? (
            <LoadingView label="Cargando tus contratos..." />
          ) : activeContracts.length === 0 ? (
            <EmptyState
              title="Sin contratos activos"
              description="No tienes contratos activos o en mora para reportar pagos."
            />
          ) : (
            <Card className="gap-4">
              {/* Contract Selector */}
              <View className="gap-1.5">
                <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                  Contrato
                </Text>
                <View className="flex-row flex-wrap gap-2">
                  {activeContracts.map((c) => {
                    const selected = selectedContratoId === String(c.id);
                    return (
                      <Pressable
                        key={c.id}
                        onPress={() => {
                          setValue('contrato_id', String(c.id));
                          setValue('plan_pago_id', '');
                        }}
                        className={cn(
                          'rounded-xl border px-3 py-2',
                          selected
                            ? 'border-primary bg-accent'
                            : 'border-border bg-white',
                        )}
                      >
                        <Text
                          className={cn(
                            'text-xs font-bold',
                            selected ? 'text-primary' : 'text-foreground',
                          )}
                        >
                          {c.numero}
                        </Text>
                        <Text className="text-[11px] text-muted-foreground">
                          Saldo {formatUsd(c.saldo_pendiente_usd)}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
                {errors.contrato_id ? (
                  <Text className="text-xs text-destructive">{errors.contrato_id.message}</Text>
                ) : null}
              </View>

              {/* Installment Selector */}
              {openCuotas.length > 0 ? (
                <View className="gap-1.5">
                  <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                    Cuota a pagar (opcional)
                  </Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                    <View className="flex-row gap-2">
                      {openCuotas.slice(0, 8).map((cuota) => {
                        const selected = selectedCuotaId === String(cuota.id);
                        return (
                          <Pressable
                            key={cuota.id}
                            onPress={() =>
                              setValue('plan_pago_id', selected ? '' : String(cuota.id))
                            }
                            className={cn(
                              'rounded-xl border px-3 py-2',
                              selected
                                ? 'border-primary bg-accent'
                                : 'border-border bg-white',
                            )}
                          >
                            <Text
                              className={cn(
                                'text-xs font-bold',
                                selected ? 'text-primary' : 'text-foreground',
                              )}
                            >
                              Cuota #{cuota.numero_cuota}
                            </Text>
                            <Text className="text-[11px] text-muted-foreground">
                              {formatUsd(cuota.saldo_pendiente)} · {formatDate(cuota.fecha_vencimiento)}
                            </Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  </ScrollView>
                </View>
              ) : null}

              {/* Method Selector */}
              <View className="gap-1.5">
                <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                  Método de pago
                </Text>
                <View className="flex-row flex-wrap gap-2">
                  {METODOS.map((m) => {
                    const selected = metodoValue === m.value;
                    return (
                      <Pressable
                        key={m.value}
                        onPress={() => setValue('metodo_pago', m.value)}
                        className={cn(
                          'rounded-lg border px-3 py-2',
                          selected
                            ? 'border-primary bg-primary'
                            : 'border-border bg-white',
                        )}
                      >
                        <Text
                          className={cn(
                            'text-xs font-semibold',
                            selected ? 'text-white' : 'text-foreground',
                          )}
                        >
                          {m.label}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>

              <Controller
                control={control}
                name="banco_origen"
                render={({ field: { onChange, onBlur, value } }) => (
                  <Input
                    label="Banco / Plataforma (opcional)"
                    placeholder="Ej: Banesco, Mercantil, Binance"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.banco_origen?.message}
                  />
                )}
              />

              <Controller
                control={control}
                name="referencia"
                render={({ field: { onChange, onBlur, value } }) => (
                  <Input
                    label="Número de referencia"
                    placeholder="Ej: 00123456"
                    autoCapitalize="characters"
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.referencia?.message}
                  />
                )}
              />

              <View className="flex-row gap-3">
                <View className="flex-1">
                  <Controller
                    control={control}
                    name="monto_usd"
                    render={({ field: { onChange, onBlur, value } }) => (
                      <Input
                        label="Monto (USD)"
                        placeholder="0.00"
                        keyboardType="decimal-pad"
                        value={value ? String(value) : ''}
                        onChangeText={onChange}
                        onBlur={onBlur}
                        error={errors.monto_usd?.message}
                      />
                    )}
                  />
                </View>

                <View className="flex-1">
                  <Controller
                    control={control}
                    name="fecha_pago"
                    render={({ field: { onChange, onBlur, value } }) => (
                      <Input
                        label="Fecha (AAAA-MM-DD)"
                        placeholder="2026-12-08"
                        value={value}
                        onChangeText={onChange}
                        onBlur={onBlur}
                        error={errors.fecha_pago?.message}
                      />
                    )}
                  />
                </View>
              </View>

              {usdRate ? (
                <View className="flex-row items-center justify-between rounded-xl bg-blue-50 px-3.5 py-2.5">
                  <View className="flex-row items-center gap-2">
                    <TrendingUp size={15} color="#2563EB" />
                    <Text className="text-xs font-medium text-blue-900">
                      Tasa BCV: {usdRate.toFixed(2)} Bs/USD
                    </Text>
                  </View>
                  <Text className="text-xs font-bold text-blue-900">
                    {estimatedBs ? formatBs(estimatedBs) : 'Bs 0,00'}
                  </Text>
                </View>
              ) : null}

              <Controller
                control={control}
                name="notas"
                render={({ field: { onChange, onBlur, value } }) => (
                  <Input
                    label="Notas (opcional)"
                    placeholder="Detalle adicional del pago..."
                    multiline
                    value={value}
                    onChangeText={onChange}
                    onBlur={onBlur}
                    error={errors.notas?.message}
                  />
                )}
              />

              {/* Receipt Image Picker */}
              <View className="gap-2">
                <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                  Comprobante de pago
                </Text>

                {comprobante ? (
                  <View className="relative overflow-hidden rounded-xl border border-border bg-slate-50">
                    <Image
                      source={{ uri: comprobante.uri }}
                      className="h-48 w-full"
                      resizeMode="contain"
                    />
                    <Pressable
                      onPress={() => setComprobante(null)}
                      className="absolute right-2 top-2 h-9 w-9 items-center justify-center rounded-full bg-destructive"
                    >
                      <Trash2 size={16} color="#FFFFFF" />
                    </Pressable>
                  </View>
                ) : (
                  <View className="flex-row gap-2.5">
                    <Button
                      variant="outline"
                      className="flex-1"
                      onPress={() => void pickFromGallery()}
                    >
                      <ImageIcon size={16} color="#2563EB" />
                      <Text className="text-xs font-semibold text-foreground">Galería</Text>
                    </Button>
                    <Button
                      variant="outline"
                      className="flex-1"
                      onPress={() => void pickFromCamera()}
                    >
                      <Camera size={16} color="#2563EB" />
                      <Text className="text-xs font-semibold text-foreground">Cámara</Text>
                    </Button>
                  </View>
                )}

                {comprobanteError ? (
                  <Text className="text-xs font-medium text-destructive">{comprobanteError}</Text>
                ) : null}
              </View>

              <Button
                loading={mutation.isPending}
                onPress={() => void handleSubmit(onSubmit)()}
                className="mt-1"
              >
                <Send size={16} color="#FFFFFF" />
                <Text className="text-sm font-bold text-white">Enviar Reporte de Pago</Text>
              </Button>
            </Card>
          )}
        </TabsContent>

        <TabsContent value="historial">
          {reportsQuery.isLoading ? (
            <LoadingView label="Cargando reportes enviados..." />
          ) : !reportsQuery.data || reportsQuery.data.data.length === 0 ? (
            <EmptyState
              title="Sin reportes enviados"
              description="Aquí verás el estado de cada pago que reportes desde la app."
            />
          ) : (
            <View className="gap-3">
              {reportsQuery.data.data.map((item) => (
                <Card key={item.id} className="gap-2.5">
                  <View className="flex-row items-start justify-between gap-2">
                    <View className="flex-1">
                      <Text className="text-sm font-bold text-foreground">
                        {metodoLabel(item.metodo_pago)} · Ref. {item.referencia}
                      </Text>
                      <Text className="text-xs text-muted-foreground">
                        {item.contrato_numero ?? `Contrato #${item.contrato_id}`}
                        {item.cuota_numero ? ` · Cuota #${item.cuota_numero}` : ''}
                      </Text>
                    </View>
                    <StatusBadge status={item.estado} />
                  </View>

                  <View className="flex-row items-center justify-between">
                    <View>
                      <Text className="text-base font-extrabold text-foreground">
                        {formatUsd(item.monto_usd)}
                      </Text>
                      <Text className="text-xs text-muted-foreground">
                        {formatBs(item.monto_bs)} · {formatDate(item.fecha_pago)}
                      </Text>
                    </View>

                    {item.comprobante_url ? (
                      <Pressable onPress={() => setPreviewUrl(item.comprobante_url)}>
                        <Image
                          source={{ uri: item.comprobante_url }}
                          className="h-14 w-14 rounded-xl border border-border bg-slate-100"
                          resizeMode="cover"
                        />
                      </Pressable>
                    ) : null}
                  </View>

                  {item.estado === 'rechazado' && item.motivo_rechazo ? (
                    <View className="rounded-xl border border-red-200 bg-red-50 p-2.5">
                      <Text className="text-xs font-semibold text-red-800">Motivo de rechazo:</Text>
                      <Text className="text-xs text-red-700">{item.motivo_rechazo}</Text>
                    </View>
                  ) : null}
                </Card>
              ))}
            </View>
          )}
        </TabsContent>
      </Tabs>

      {/* Receipt Photo Dialog using @rn-primitives/dialog */}
      <Dialog open={Boolean(previewUrl)} onOpenChange={(open) => !open && setPreviewUrl(null)}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Comprobante de Pago</DialogTitle>
          </DialogHeader>
          {previewUrl ? (
            <Image
              source={{ uri: previewUrl }}
              className="h-80 w-full rounded-xl bg-slate-100"
              resizeMode="contain"
            />
          ) : null}
          <DialogFooter>
            <DialogClose asChild>
              <Button label="Cerrar" variant="outline" size="sm" />
            </DialogClose>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </ScrollView>
  );
}
