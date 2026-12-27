import * as React from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import * as Clipboard from 'expo-clipboard';
import * as ImageManipulator from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import { useLocalSearchParams, useRouter } from 'expo-router';
import {
  AlertCircle,
  ArrowLeft,
  ArrowLeftRight,
  Banknote,
  Bike,
  Building2,
  Camera,
  Check,
  CheckCircle2,
  ChevronRight,
  Copy,
  Image as ImageIcon,
  MapPin,
  MessageCircle,
  Phone,
  Send,
  Smartphone,
  Trash2,
  Wallet,
} from 'lucide-react-native';
import {
  Alert,
  Image,
  Linking,
  Platform,
  Pressable,
  RefreshControl,
  ScrollView,
  View,
} from 'react-native';
import { GuestPromptCard } from '@/components/guest-prompt';
import { Badge, StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState, LoadingView } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn, formatBs, formatDate, formatUsd, metodoLabel } from '@/lib/utils';
import {
  getBankAccounts,
  getContract,
  getContracts,
  getExchangeRate,
  getPaymentReports,
  getTimeline,
  submitPaymentReport,
} from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';
import type { CuentaBancariaItem, TimelineCuota } from '@/types/api';

type WizardStep = 'home' | 'cuotas' | 'metodo' | 'oficina' | 'banco' | 'datos' | 'comprobante';
type MetodoPago = 'pago_movil' | 'transferencia';

interface QuotaOption {
  key: string;
  count: number;
  label: string;
  subtitle: string;
  amountUsd: number;
  firstPlanId: number | null;
}

interface ComprobanteAsset {
  uri: string;
  name: string;
  type: string;
}

function isInicialCuota(cuota: { numero_cuota: number; tipo_cuota?: string | null }): boolean {
  return cuota.numero_cuota === 0 || cuota.tipo_cuota === 'inicial';
}

const MONTH_SHORT = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
const MONTH_LONG = [
  'enero',
  'febrero',
  'marzo',
  'abril',
  'mayo',
  'junio',
  'julio',
  'agosto',
  'septiembre',
  'octubre',
  'noviembre',
  'diciembre',
];

function parseDateParts(dateStr: string | null): { year: number; month: number; day: number } | null {
  if (!dateStr) return null;
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(dateStr);
  if (!match) return null;
  return {
    year: Number(match[1]),
    month: Number(match[2]) - 1,
    day: Number(match[3]),
  };
}

function formatDayMonth(dateStr: string | null): string {
  const parts = parseDateParts(dateStr);
  if (!parts) return 'Sin fecha';
  return `${parts.day} de ${MONTH_LONG[parts.month] ?? ''}`;
}

function formatUpdatedTimestamp(iso: string | null): string {
  if (!iso) return 'Actualizada hoy';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return 'Actualizada hoy';
  const day = d.getDate();
  const month = MONTH_LONG[d.getMonth()] ?? '';
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  return `Última actualización ${day} de ${month} a las ${hh}:${mm} hs`;
}

export default function ReportarPagoScreen() {
  const router = useRouter();
  const theme = useAppTheme();
  const { token, cliente, empresa, sucursal } = useAuthStore();
  const queryClient = useQueryClient();

  const isCapitalZone = React.useMemo(() => {
    if (cliente?.politica_financiamiento?.zona) {
      return cliente.politica_financiamiento.zona === 'capital';
    }
    const code = cliente?.estado?.codigo?.toUpperCase() ?? '';
    return ['VE-A', 'VE-M', 'VE-X'].includes(code);
  }, [cliente]);

  const formatExactUsd = (val: number) =>
    requiresOfficeCash && Number.isInteger(val)
      ? `$${val.toLocaleString('en-US')}`
      : formatUsd(val);

  const params = useLocalSearchParams<{
    contrato_id?: string;
    plan_pago_id?: string;
    single_cuota?: string;
  }>();

  const [homeTab, setHomeTab] = React.useState<'pagar' | 'reportes'>('pagar');
  const [selectedMonthKey, setSelectedMonthKey] = React.useState<string>('');
  const [step, setStep] = React.useState<WizardStep>('home');

  // Wizard state
  const [selectedContratoId, setSelectedContratoId] = React.useState<number | null>(null);
  const [selectedPlanPagoId, setSelectedPlanPagoId] = React.useState<number | null>(null);
  const [isSingleCuotaMode, setIsSingleCuotaMode] = React.useState<boolean>(false);
  const [selectedOptionKey, setSelectedOptionKey] = React.useState<string>('');
  const [selectedMetodo, setSelectedMetodo] = React.useState<MetodoPago>('pago_movil');
  const [selectedCuenta, setSelectedCuenta] = React.useState<CuentaBancariaItem | null>(null);
  const [copiedField, setCopiedField] = React.useState<string | null>(null);

  // Step 5 (Comprobante) form state
  const [bancoOrigen, setBancoOrigen] = React.useState('');
  const [referencia, setReferencia] = React.useState('');
  const [fechaPago, setFechaPago] = React.useState(() => new Date().toISOString().slice(0, 10));
  const [notas, setNotas] = React.useState('');
  const [comprobante, setComprobante] = React.useState<ComprobanteAsset | null>(null);
  const [formError, setFormError] = React.useState<string | null>(null);
  const [successMessage, setSuccessMessage] = React.useState<string | null>(null);

  // Queries
  const contractsQuery = useQuery({
    queryKey: ['cliente-contracts'],
    queryFn: getContracts,
    enabled: Boolean(token),
  });

  const timelineQuery = useQuery({
    queryKey: ['cliente-timeline-pendientes'],
    queryFn: () => getTimeline({ status: 'pendientes' }),
    enabled: Boolean(token),
  });

  const rateQuery = useQuery({
    queryKey: ['cliente-exchange-rate'],
    queryFn: getExchangeRate,
    enabled: Boolean(token),
  });

  const reportsQuery = useQuery({
    queryKey: ['cliente-payment-reports'],
    queryFn: () => getPaymentReports(1),
    enabled: Boolean(token),
  });

  const contractDetailQuery = useQuery({
    queryKey: ['cliente-contract-detail', selectedContratoId],
    queryFn: () => getContract(selectedContratoId!),
    enabled: Boolean(token && selectedContratoId),
  });

  const bankAccountsQuery = useQuery({
    queryKey: ['cliente-bank-accounts', selectedMetodo],
    queryFn: () => getBankAccounts(selectedMetodo),
    enabled: Boolean(token && (step === 'banco' || step === 'datos' || step === 'metodo')),
  });

  // Auto-open wizard if navigated with contrato_id param (e.g. "Reportar esta cuota" from contract detail)
  React.useEffect(() => {
    if (params.contrato_id) {
      const id = Number(params.contrato_id);
      if (Number.isFinite(id) && id > 0) {
        const planId = params.plan_pago_id ? Number(params.plan_pago_id) : null;
        setSelectedContratoId(id);
        setSelectedPlanPagoId(planId && Number.isFinite(planId) ? planId : null);
        setIsSingleCuotaMode(params.single_cuota === '1' && Boolean(planId));
        setSelectedOptionKey('');
        setFormError(null);
        setSuccessMessage(null);
        setStep('cuotas');
      }
    }
  }, [params.contrato_id, params.plan_pago_id, params.single_cuota]);

  // Auto-select first bank account when method changes
  React.useEffect(() => {
    const accounts = bankAccountsQuery.data ?? [];
    if (accounts.length > 0) {
      setSelectedCuenta((prev) =>
        prev && accounts.some((a) => a.id === prev.id) ? prev : accounts[0],
      );
    } else {
      setSelectedCuenta(null);
    }
  }, [bankAccountsQuery.data]);

  // Map contracts by ID for fast lookup
  const contractsMap = React.useMemo(() => {
    const map = new Map<number, NonNullable<typeof contractsQuery.data>[number]>();
    for (const c of contractsQuery.data ?? []) {
      map.set(c.id, c);
    }
    return map;
  }, [contractsQuery.data]);

  // Build month tabs from timeline
  const monthBuckets = React.useMemo(() => {
    const items = timelineQuery.data ?? [];
    const grouped = new Map<
      string,
      { key: string; label: string; year: number; month: number; items: TimelineCuota[]; totalUsd: number }
    >();

    for (const cuota of items) {
      const parts = parseDateParts(cuota.fecha_vencimiento);
      const key = parts ? `${parts.year}-${String(parts.month + 1).padStart(2, '0')}` : 'sin-fecha';
      const label = parts ? MONTH_SHORT[parts.month] : 'OTR';

      if (!grouped.has(key)) {
        grouped.set(key, {
          key,
          label,
          year: parts?.year ?? 9999,
          month: parts?.month ?? 12,
          items: [],
          totalUsd: 0,
        });
      }
      const bucket = grouped.get(key)!;
      bucket.items.push(cuota);
      bucket.totalUsd += Number(cuota.saldo_pendiente || cuota.monto_total || 0);
    }

    return Array.from(grouped.values()).sort((a, b) =>
      a.year !== b.year ? a.year - b.year : a.month - b.month,
    );
  }, [timelineQuery.data]);

  React.useEffect(() => {
    if (monthBuckets.length > 0 && !monthBuckets.some((b) => b.key === selectedMonthKey)) {
      setSelectedMonthKey(monthBuckets[0].key);
    }
  }, [monthBuckets, selectedMonthKey]);

  const activeBucket = React.useMemo(
    () => monthBuckets.find((b) => b.key === selectedMonthKey) ?? monthBuckets[0] ?? null,
    [monthBuckets, selectedMonthKey],
  );

  // Group active month's cuotas by exact date
  const groupedByDate = React.useMemo(() => {
    if (!activeBucket) return [];
    const map = new Map<string, TimelineCuota[]>();
    for (const item of activeBucket.items) {
      const k = item.fecha_vencimiento ?? 'sin-fecha';
      if (!map.has(k)) map.set(k, []);
      map.get(k)!.push(item);
    }
    return Array.from(map.entries()).map(([date, cuotas]) => ({
      date,
      label: formatDayMonth(date),
      cuotas,
    }));
  }, [activeBucket]);

  // Pending cuotas for selected contract (sorted by numero_cuota so Inicial = 0 comes first)
  const pendingCuotas = React.useMemo(() => {
    const plan = contractDetailQuery.data?.plan_pagos ?? [];
    return plan
      .filter((c) => c.estado !== 'pagado' && c.estado !== 'pagada' && Number(c.saldo_pendiente) > 0)
      .sort((a, b) => a.numero_cuota - b.numero_cuota);
  }, [contractDetailQuery.data]);

  const targetSingleCuota = React.useMemo(() => {
    if (!isSingleCuotaMode || !selectedPlanPagoId) return null;
    return pendingCuotas.find((c) => c.id === selectedPlanPagoId) ?? null;
  }, [isSingleCuotaMode, selectedPlanPagoId, pendingCuotas]);

  const quotaOptions: QuotaOption[] = React.useMemo(() => {
    if (pendingCuotas.length === 0) return [];

    // Strict single-cuota mode (from "Reportar esta cuota" in contract detail / dashboard)
    if (isSingleCuotaMode && targetSingleCuota) {
      const exactAmount = Number(Number(targetSingleCuota.saldo_pendiente || targetSingleCuota.monto_total).toFixed(2));
      const inicial = isInicialCuota(targetSingleCuota);
      return [
        {
          key: `single-${targetSingleCuota.id}`,
          count: 1,
          label: inicial ? 'Inicial' : `Cuota #${targetSingleCuota.numero_cuota}`,
          subtitle: `Vence: ${formatDate(targetSingleCuota.fecha_vencimiento)} · Monto exacto del plan`,
          amountUsd: exactAmount,
          firstPlanId: targetSingleCuota.id,
        },
      ];
    }

    const opts: QuotaOption[] = [];
    const firstIsInicial = isInicialCuota(pendingCuotas[0]);

    if (firstIsInicial) {
      const inicialCuota = pendingCuotas[0];
      const inicialAmt = Number(Number(inicialCuota.saldo_pendiente || inicialCuota.monto_total).toFixed(2));
      const regularCuotas = pendingCuotas.slice(1);

      // Option 1: Solo Inicial
      opts.push({
        key: 'inicial-only',
        count: 1,
        label: 'Inicial',
        subtitle: `Cuota inicial del contrato · ${formatUsd(inicialAmt)}`,
        amountUsd: inicialAmt,
        firstPlanId: inicialCuota.id,
      });

      // Option 2+: Inicial + 1 cuota, Inicial + 2 cuotas (exact sums, never altered)
      const regularCounts = new Set<number>();
      if (regularCuotas.length >= 1) regularCounts.add(1);
      if (regularCuotas.length >= 2) regularCounts.add(2);

      for (const rCount of Array.from(regularCounts).sort((a, b) => a - b)) {
        const regSlice = regularCuotas.slice(0, rCount);
        const regSum = regSlice.reduce((acc, c) => acc + Number(c.saldo_pendiente || c.monto_total), 0);
        const total = Number((inicialAmt + regSum).toFixed(2));
        const regLabel =
          rCount === 1
            ? `Cuota #${regSlice[0].numero_cuota} (${formatUsd(Number(regSlice[0].saldo_pendiente || regSlice[0].monto_total))})`
            : `${rCount} cuotas (${formatUsd(Number(regSum.toFixed(2)))})`;
        opts.push({
          key: `inicial-plus-${rCount}`,
          count: 1 + rCount,
          label: rCount === 1 ? 'Inicial + 1 cuota' : `Inicial + ${rCount} cuotas`,
          subtitle: `Inicial (${formatUsd(inicialAmt)}) + ${regLabel}`,
          amountUsd: total,
          firstPlanId: inicialCuota.id,
        });
      }

      return opts;
    }

    // No pending Inicial: show exact regular installments (e.g. $49.17 each)
    const counts = new Set<number>([1]);
    if (pendingCuotas.length >= 2) counts.add(2);
    if (pendingCuotas.length >= 3) counts.add(3);
    if (pendingCuotas.length > 3) counts.add(pendingCuotas.length);

    for (const count of Array.from(counts).sort((a, b) => a - b)) {
      const slice = pendingCuotas.slice(0, count);
      const sum = Number(
        slice.reduce((acc, c) => acc + Number(c.saldo_pendiente || c.monto_total), 0).toFixed(2),
      );
      const firstNum = slice[0].numero_cuota;
      const lastNum = slice[slice.length - 1].numero_cuota;
      const eachAmt = Number(slice[0].saldo_pendiente || slice[0].monto_total);
      const allEqual = slice.every(
        (c) => Math.abs(Number(c.saldo_pendiente || c.monto_total) - eachAmt) < 0.005,
      );

      const subtitle =
        count === 1
          ? `Cuota #${firstNum} · Vence ${formatDate(slice[0].fecha_vencimiento)}`
          : allEqual
            ? `Cuotas #${firstNum} a #${lastNum} · ${formatUsd(eachAmt)} c/u`
            : `Cuotas #${firstNum} a #${lastNum}`;

      opts.push({
        key: `cuotas-${count}`,
        count,
        label:
          count === 1
            ? '1 cuota'
            : count === pendingCuotas.length && count > 3
              ? `Todas (${count} cuotas)`
              : `${count} cuotas`,
        subtitle,
        amountUsd: sum,
        firstPlanId: slice[0].id,
      });
    }

    return opts;
  }, [pendingCuotas, isSingleCuotaMode, targetSingleCuota]);

  React.useEffect(() => {
    if (quotaOptions.length > 0 && !quotaOptions.some((o) => o.key === selectedOptionKey)) {
      setSelectedOptionKey(quotaOptions[0].key);
    }
  }, [quotaOptions, selectedOptionKey]);

  const activeOption = React.useMemo(
    () => quotaOptions.find((o) => o.key === selectedOptionKey) ?? quotaOptions[0] ?? null,
    [quotaOptions, selectedOptionKey],
  );

  const usdRate = rateQuery.data?.usd_rate ? Number(rateQuery.data.usd_rate) : null;
  const computedAmountUsd = activeOption ? activeOption.amountUsd : 0;

  const computedAmountBs = React.useMemo(() => {
    if (!usdRate || computedAmountUsd <= 0) return null;
    return Number((computedAmountUsd * usdRate).toFixed(2));
  }, [usdRate, computedAmountUsd]);

  const selectedContratoResumen = selectedContratoId ? contractsMap.get(selectedContratoId) ?? null : null;
  const contractDetail = contractDetailQuery.data ?? null;
  const requiresOfficeCash =
    contractDetail?.pago_presencial_oficina ??
    selectedContratoResumen?.pago_presencial_oficina ??
    (isCapitalZone && ((contractDetail?.cuota_inicial ?? selectedContratoResumen?.cuota_inicial ?? 0) > 0.01));

  const startWizardFromCuota = (cuota: TimelineCuota) => {
    setSelectedContratoId(cuota.contrato_id);
    setSelectedPlanPagoId(cuota.id);
    setIsSingleCuotaMode(false);
    setSelectedOptionKey('');
    setFormError(null);
    setSuccessMessage(null);
    setStep('cuotas');
  };

  const handleCopy = async (key: string, text: string) => {
    await Clipboard.setStringAsync(text);
    setCopiedField(key);
    setTimeout(() => {
      setCopiedField((curr) => (curr === key ? null : curr));
    }, 1800);
  };

  const handleCopyAll = async () => {
    if (!selectedCuenta) return;
    const bsText = computedAmountBs !== null ? computedAmountBs.toFixed(2) : computedAmountUsd.toFixed(2);
    const lines =
      selectedCuenta.metodo_pago === 'pago_movil'
        ? [
            `Banco: ${selectedCuenta.banco}${selectedCuenta.codigo_banco ? ` (${selectedCuenta.codigo_banco})` : ''}`,
            `RIF: ${selectedCuenta.rif}`,
            `Teléfono: ${selectedCuenta.telefono ?? ''}`,
            `Monto: Bs ${bsText}`,
          ]
        : [
            `Banco: ${selectedCuenta.banco}${selectedCuenta.codigo_banco ? ` (${selectedCuenta.codigo_banco})` : ''}`,
            `Titular: ${selectedCuenta.titular}`,
            `RIF: ${selectedCuenta.rif}`,
            `Cuenta: ${selectedCuenta.numero_cuenta ?? ''} (${selectedCuenta.tipo_cuenta ?? 'Corriente'})`,
            `Monto: Bs ${bsText}`,
          ];
    await handleCopy('all', lines.join('\n'));
  };

  const compressAndSetImage = async (uri: string) => {
    try {
      const manipulated = await ImageManipulator.manipulateAsync(
        uri,
        [{ resize: { width: 1280 } }],
        { compress: 0.78, format: ImageManipulator.SaveFormat.JPEG },
      );
      setComprobante({
        uri: manipulated.uri,
        name: `comprobante-${Date.now()}.jpg`,
        type: 'image/jpeg',
      });
    } catch {
      setComprobante({
        uri,
        name: `comprobante-${Date.now()}.jpg`,
        type: 'image/jpeg',
      });
    }
  };

  const pickFromGallery = async () => {
    if (Platform.OS !== 'android') {
      const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!permission.granted) {
        Alert.alert('Permiso requerido', 'Necesitamos acceso a tu galería para adjuntar el comprobante.');
        return;
      }
    }
    try {
      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        quality: 0.85,
      });
      if (!result.canceled && result.assets[0]) {
        await compressAndSetImage(result.assets[0].uri);
      }
    } catch {
      Alert.alert(
        'No se pudo abrir la galería',
        'Intenta nuevamente o toma una foto directa del comprobante.',
      );
    }
  };

  const takePhoto = async () => {
    const permission = await ImagePicker.requestCameraPermissionsAsync();
    if (!permission.granted) {
      Alert.alert('Permiso requerido', 'Necesitamos acceso a tu cámara para fotografiar el comprobante.');
      return;
    }
    const result = await ImagePicker.launchCameraAsync({
      quality: 0.85,
    });
    if (!result.canceled && result.assets[0]) {
      await compressAndSetImage(result.assets[0].uri);
    }
  };

  const mutation = useMutation({
    mutationFn: async () => {
      if (!selectedContratoId) throw new Error('Selecciona un contrato.');
      if (computedAmountUsd <= 0) throw new Error('El monto debe ser mayor a 0.');
      if (referencia.trim().length < 4) throw new Error('Ingresa una referencia válida (mínimo 4 caracteres).');
      if (!/^\d{4}-\d{2}-\d{2}$/.test(fechaPago.trim())) throw new Error('Usa formato YYYY-MM-DD para la fecha.');
      if (!comprobante) throw new Error('Adjunta la captura o foto del comprobante.');

      const formData = new FormData();
      formData.append('contrato_id', String(selectedContratoId));
      const planId =
        (isSingleCuotaMode ? selectedPlanPagoId : null) ??
        activeOption?.firstPlanId ??
        selectedPlanPagoId ??
        pendingCuotas[0]?.id ??
        null;
      if (planId) {
        formData.append('plan_pago_id', String(planId));
      }
      if (selectedCuenta) {
        formData.append('cuenta_bancaria_id', String(selectedCuenta.id));
      }
      formData.append('cuotas_cubiertas', String(activeOption?.count ?? 1));
      formData.append('metodo_pago', selectedMetodo);
      if (bancoOrigen.trim()) {
        formData.append('banco_origen', bancoOrigen.trim());
      }
      formData.append('referencia', referencia.trim().toUpperCase());
      formData.append('monto_usd', computedAmountUsd.toFixed(2));
      if (computedAmountBs !== null) {
        formData.append('monto_bs', computedAmountBs.toFixed(2));
      }
      formData.append('fecha_pago', fechaPago.trim());
      if (notas.trim()) {
        formData.append('notas', notas.trim());
      }

      if (Platform.OS === 'web') {
        const res = await fetch(comprobante.uri);
        const blob = await res.blob();
        formData.append('comprobante', blob, comprobante.name);
      } else {
        formData.append('comprobante', {
          uri: comprobante.uri,
          name: comprobante.name,
          type: comprobante.type,
        } as unknown as Blob);
      }

      return submitPaymentReport(formData);
    },
    onSuccess: async () => {
      setFormError(null);
      setReferencia('');
      setBancoOrigen('');
      setNotas('');
      setComprobante(null);
      setSuccessMessage('Tu reporte fue enviado y está en revisión por administración.');
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: ['cliente-payment-reports'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-timeline-pendientes'] }),
        queryClient.invalidateQueries({ queryKey: ['cliente-dashboard'] }),
      ]);
      setStep('home');
      setHomeTab('reportes');
    },
    onError: (err) => {
      setFormError(extractApiError(err, err instanceof Error ? err.message : 'No se pudo enviar el reporte.'));
    },
  });

  if (!token) {
    return (
      <ScrollView className="flex-1 bg-background" contentContainerClassName="gap-4 p-4 pb-8">
        <GuestPromptCard
          title="Inicia sesión para reportar tus pagos"
          description="Consulta tus cuotas por mes, copia los datos bancarios y envía tu comprobante en segundos."
          redirectPath="/(tabs)/reportar"
        />
      </ScrollView>
    );
  }

  if (contractsQuery.isLoading || timelineQuery.isLoading) {
    return <LoadingView label="Cargando tus cuotas..." />;
  }

  // ==================== WIZARD STEPS ====================

  const renderWizardHeader = (title: string, onBack: () => void) => (
    <View className="flex-row items-center gap-3 border-b border-border bg-card px-4 py-3.5">
      <Pressable
        onPress={onBack}
        hitSlop={10}
        className="h-9 w-9 items-center justify-center rounded-full bg-muted"
      >
        <ArrowLeft size={19} color={theme.foreground} />
      </Pressable>
      <Text className="text-base font-bold text-foreground">{title}</Text>
    </View>
  );

  const renderStickyTotalBar = (buttonLabel: string, onContinue: () => void, disabled = false) => (
    <View className="border-t border-border bg-card px-4 pb-5 pt-3.5">
      <View className="mb-3 flex-row items-baseline justify-between">
        <Text className="text-sm font-semibold text-foreground">Total</Text>
        <Text className="text-base font-extrabold text-foreground">
          {!requiresOfficeCash && computedAmountBs !== null ? `${formatBs(computedAmountBs)} / ` : ''}
          {formatExactUsd(computedAmountUsd)}
          {requiresOfficeCash ? ' USD' : ''}
        </Text>
      </View>
      <View className="mb-3 flex-row items-center justify-between">
        <Text className="text-xs text-muted-foreground">Concepto</Text>
        <Text className="text-xs font-semibold text-foreground opacity-90">
          {activeOption ? activeOption.label : formatExactUsd(computedAmountUsd)}
        </Text>
      </View>
      <Button label={buttonLabel} disabled={disabled || computedAmountUsd <= 0} onPress={onContinue} />
    </View>
  );

  // PASO 1: Selección de cuotas ("¿Cuánto quieres pagar?")
  if (step === 'cuotas') {
    const motoTitle = contractDetail?.moto
      ? `${contractDetail.moto.marca ?? ''} ${contractDetail.moto.modelo ?? ''}`.trim()
      : selectedContratoResumen?.moto
        ? `${selectedContratoResumen.moto.marca ?? ''} ${selectedContratoResumen.moto.modelo ?? ''}`.trim()
        : `Contrato #${selectedContratoResumen?.numero ?? selectedContratoId}`;

    const totalFinanciado = Number(contractDetail?.monto_financiado ?? selectedContratoResumen?.monto_financiado ?? 0);
    const saldoPendiente = Number(contractDetail?.saldo_pendiente_usd ?? selectedContratoResumen?.saldo_pendiente_usd ?? 0);
    const montoPagado = Math.max(0, totalFinanciado - saldoPendiente);
    const progressPct = totalFinanciado > 0 ? Math.min(100, Math.round((montoPagado / totalFinanciado) * 100)) : 0;

    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader('Selección de cuotas', () => setStep('home'))}

        <ScrollView className="flex-1" contentContainerClassName="gap-4 p-4 pb-8">
          <Text className="text-xl font-extrabold text-foreground">
            {isSingleCuotaMode ? 'Confirma la cuota a pagar' : '¿Cuánto quieres pagar?'}
          </Text>

          {/* Contract Summary Card */}
          <Card className="overflow-hidden p-0">
            <View className="flex-row items-center justify-between bg-muted px-4 py-3">
              <View className="flex-1 flex-row items-center gap-2.5">
                <View className="h-8 w-8 items-center justify-center rounded-lg bg-primary-label">
                  <Bike size={17} color={theme.primaryText} />
                </View>
                <Text className="flex-1 text-sm font-bold text-foreground" numberOfLines={1}>
                  {motoTitle}
                </Text>
              </View>
              {selectedContratoId ? (
                <Pressable onPress={() => router.push(`/contratos/${selectedContratoId}`)}>
                  <Text className="text-xs font-semibold text-primary-text underline">Ir al contrato</Text>
                </Pressable>
              ) : null}
            </View>

            <View className="gap-2 px-4 py-3.5">
              <View className="flex-row justify-between">
                <Text className="text-xs text-muted-foreground">Contrato</Text>
                <Text className="text-xs font-semibold text-foreground">
                  #{contractDetail?.numero ?? selectedContratoResumen?.numero ?? selectedContratoId}
                </Text>
              </View>
              <View className="flex-row justify-between">
                <Text className="text-xs text-muted-foreground">Fecha de inicio</Text>
                <Text className="text-xs font-semibold text-foreground">
                  {formatDate(contractDetail?.fecha_inicio ?? selectedContratoResumen?.fecha_inicio)}
                </Text>
              </View>
              <View className="flex-row justify-between">
                <Text className="text-xs font-semibold text-foreground">Monto pagado</Text>
                <Text className="text-xs font-bold text-foreground">
                  {formatUsd(montoPagado)} de {formatUsd(totalFinanciado)}
                </Text>
              </View>
              <View className="mt-1 h-2 w-full overflow-hidden rounded-full bg-muted">
                <View className="h-2 rounded-full bg-primary" style={{ width: `${progressPct}%` }} />
              </View>
            </View>
          </Card>

          {/* Exact quota options (no custom amount, exact plan_pagos amounts only) */}
          {contractDetailQuery.isLoading ? (
            <LoadingView label="Cargando cuotas del contrato..." />
          ) : quotaOptions.length === 0 ? (
            <EmptyState
              title="Sin cuotas pendientes"
              description="Este contrato no tiene cuotas pendientes por pagar."
              icon={<CheckCircle2 size={36} color="#16A34A" />}
            />
          ) : (
            <Card className="gap-1 p-2">
              {quotaOptions.map((opt) => {
                const isSelected = activeOption?.key === opt.key;
                return (
                  <Pressable
                    key={opt.key}
                    onPress={() => {
                      setSelectedOptionKey(opt.key);
                      setSelectedPlanPagoId(opt.firstPlanId);
                    }}
                    className={cn(
                      'flex-row items-center justify-between rounded-xl px-3.5 py-4',
                      isSelected ? 'bg-primary-label/70' : 'bg-card',
                    )}
                  >
                    <View className="flex-1 flex-row items-center gap-3 pr-2">
                      <View
                        className={cn(
                          'h-5 w-5 items-center justify-center rounded-full border-2',
                          isSelected ? 'border-primary bg-primary' : 'border-border bg-card',
                        )}
                      >
                        {isSelected ? <View className="h-2 w-2 rounded-full bg-primary-foreground" /> : null}
                      </View>
                      <View className="flex-1">
                        <Text className="text-sm font-bold text-foreground">{opt.label}</Text>
                        <Text className="mt-0.5 text-xs text-muted-foreground">{opt.subtitle}</Text>
                      </View>
                    </View>
                    <Text className="text-sm font-extrabold text-foreground">
                      {formatUsd(opt.amountUsd)}
                    </Text>
                  </Pressable>
                );
              })}
            </Card>
          )}
        </ScrollView>

        {renderStickyTotalBar('Continuar', () => setStep('metodo'))}
      </View>
    );
  }

  // PASO 2: Método de pago ("¿Cómo vas a pagar?")
  if (step === 'metodo') {
    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader('Método de pago', () => setStep('cuotas'))}

        <ScrollView className="flex-1" contentContainerClassName="gap-3.5 p-4 pb-8">
          <Text className="mb-1 text-xl font-extrabold text-foreground">¿Cómo vas a pagar?</Text>

          {requiresOfficeCash ? (
            <>
              <Pressable onPress={() => setStep('oficina')}>
                <Card className="flex-row items-center justify-between border-primary bg-emerald-500/10 p-4">
                  <View className="flex-1 flex-row items-center gap-3.5">
                    <View className="h-11 w-11 items-center justify-center rounded-full bg-emerald-500/20">
                      <Banknote size={22} color="#15803D" />
                    </View>
                    <View className="flex-1">
                      <View className="flex-row items-center gap-2">
                        <Text className="text-base font-bold text-foreground">Divisas (Efectivo USD)</Text>
                        <Badge label="Disponible" variant="success" />
                      </View>
                      <Text className="mt-0.5 text-xs text-muted-foreground">
                        Pago en Divisas directamente en la oficina de la empresa
                      </Text>
                    </View>
                  </View>
                  <ChevronRight size={20} color="#15803D" />
                </Card>
              </Pressable>

              <Card className="flex-row items-center justify-between bg-background p-4 opacity-50">
                <View className="flex-1 flex-row items-center gap-3.5">
                  <View className="h-11 w-11 items-center justify-center rounded-full bg-muted">
                    <Smartphone size={21} color={theme.mutedForeground} />
                  </View>
                  <View className="flex-1">
                    <Text className="text-base font-bold text-muted-foreground">Pago Móvil</Text>
                    <Text className="text-xs text-muted-foreground opacity-80">
                      Inactivo · Contrato con inicial se paga en Divisas en oficina
                    </Text>
                  </View>
                </View>
                <Badge label="Inactivo" variant="default" />
              </Card>

              <Card className="flex-row items-center justify-between bg-background p-4 opacity-50">
                <View className="flex-1 flex-row items-center gap-3.5">
                  <View className="h-11 w-11 items-center justify-center rounded-full bg-muted">
                    <ArrowLeftRight size={21} color={theme.mutedForeground} />
                  </View>
                  <View className="flex-1">
                    <Text className="text-base font-bold text-muted-foreground">Transferencia</Text>
                    <Text className="text-xs text-muted-foreground opacity-80">
                      Inactivo · Contrato con inicial se paga en Divisas en oficina
                    </Text>
                  </View>
                </View>
                <Badge label="Inactivo" variant="default" />
              </Card>
            </>
          ) : (
            <>
              <Pressable
                onPress={() => {
                  setSelectedMetodo('pago_movil');
                  setStep('banco');
                }}
              >
                <Card className="flex-row items-center justify-between p-4">
                  <View className="flex-1 flex-row items-center gap-3.5">
                    <View className="h-11 w-11 items-center justify-center rounded-full bg-primary-label">
                      <Smartphone size={21} color={theme.primaryText} />
                    </View>
                    <View className="flex-1">
                      <Text className="text-base font-bold text-foreground">Pago Móvil</Text>
                      <Text className="text-xs text-muted-foreground">Confirmación rápida</Text>
                    </View>
                  </View>
                  <ChevronRight size={20} color={theme.mutedForeground} />
                </Card>
              </Pressable>

              <Pressable
                onPress={() => {
                  setSelectedMetodo('transferencia');
                  setStep('banco');
                }}
              >
                <Card className="flex-row items-center justify-between p-4">
                  <View className="flex-1 flex-row items-center gap-3.5">
                    <View className="h-11 w-11 items-center justify-center rounded-full bg-muted">
                      <ArrowLeftRight size={21} color={theme.foreground} />
                    </View>
                    <View className="flex-1">
                      <Text className="text-base font-bold text-foreground">Transferencia</Text>
                      <Text className="text-xs text-muted-foreground">Puede demorar más de 48 hrs</Text>
                    </View>
                  </View>
                  <ChevronRight size={20} color={theme.mutedForeground} />
                </Card>
              </Pressable>
            </>
          )}
        </ScrollView>

        <View className="border-t border-border bg-card px-4 pb-5 pt-3.5">
          <View className="flex-row items-baseline justify-between">
            <Text className="text-sm font-semibold text-foreground">Total</Text>
            <Text className="text-base font-extrabold text-foreground">
              {!requiresOfficeCash && computedAmountBs !== null ? `${formatBs(computedAmountBs)} / ` : ''}
              {formatExactUsd(computedAmountUsd)}
              {requiresOfficeCash ? ' USD' : ''}
            </Text>
          </View>
          <View className="mt-1 flex-row items-center justify-between">
            <Text className="text-xs text-muted-foreground">Concepto</Text>
            <Text className="text-xs font-semibold text-foreground opacity-90">
              {activeOption?.label ?? '1 cuota'}
            </Text>
          </View>
        </View>
      </View>
    );
  }

  // PASO OFICINA (Efectivo USD — solo Caracas, Miranda y La Guaira)
  if (step === 'oficina') {
    const officeName =
      contractDetail?.sucursal?.nombre ??
      sucursal?.nombre ??
      empresa?.nombre ??
      'Oficina Principal';
    const officeAddress =
      contractDetail?.sucursal?.direccion ??
      sucursal?.direccion ??
      'Consulta la dirección exacta con nuestro equipo por WhatsApp.';
    const officePhone =
      contractDetail?.sucursal?.telefono ??
      sucursal?.telefono ??
      empresa?.telefono ??
      null;
    const rawWa = empresa?.whatsapp_phone ?? empresa?.telefono ?? officePhone ?? '';
    const cleanWa = rawWa.replace(/\D/g, '');
    const waNumber = cleanWa.startsWith('0') ? `58${cleanWa.slice(1)}` : cleanWa;
    const contratoNum = contractDetail?.numero ?? selectedContratoResumen?.numero ?? selectedContratoId;
    const conceptLabel = activeOption?.label ?? 'Cuota';

    const handleOpenWhatsApp = async () => {
      if (!waNumber) {
        Alert.alert('Sin número configurado', 'No hay un número de WhatsApp configurado para esta sucursal.');
        return;
      }
      const message = `Hola, soy ${cliente?.nombre_completo ?? 'cliente'}. Voy a realizar el pago en Efectivo USD de ${conceptLabel} (${formatExactUsd(computedAmountUsd)} USD) correspondiente al contrato #${contratoNum}.`;
      const url = `https://wa.me/${waNumber}?text=${encodeURIComponent(message)}`;
      await Linking.openURL(url);
    };

    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader('Pago en oficina', () => setStep('metodo'))}

        <ScrollView className="flex-1" contentContainerClassName="gap-4 p-4 pb-10">
          <View className="items-center rounded-3xl border border-emerald-200 bg-emerald-50/70 px-5 py-6">
            <View className="mb-3 h-14 w-14 items-center justify-center rounded-2xl bg-emerald-600">
              <Building2 size={28} color="#FFFFFF" />
            </View>
            <Text className="text-center text-xl font-extrabold text-foreground">
              Acude a nuestra oficina
            </Text>
            <Text className="mt-1.5 text-center text-xs leading-5 text-muted-foreground">
              Para tu plan de financiamiento, este pago se realiza en{' '}
              <Text className="font-bold text-foreground">Efectivo USD</Text> directamente en caja.
            </Text>
          </View>

          <Card className="items-center gap-1 p-5">
            <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Monto exacto a pagar
            </Text>
            <Text className="text-3xl font-extrabold text-foreground">
              {formatExactUsd(computedAmountUsd)} USD
            </Text>
            <Text className="mt-0.5 text-xs font-medium text-muted-foreground">
              {conceptLabel} · Contrato #{contratoNum}
            </Text>
          </Card>

          <Card className="gap-3.5 p-4">
            <View className="flex-row items-start gap-3">
              <View className="h-9 w-9 items-center justify-center rounded-xl bg-primary-label">
                <MapPin size={18} color={theme.primaryText} />
              </View>
              <View className="flex-1">
                <Text className="text-xs font-bold uppercase tracking-wide text-muted-foreground">
                  Sucursal / Dirección
                </Text>
                <Text className="mt-0.5 text-sm font-bold text-foreground">{officeName}</Text>
                <Text className="mt-0.5 text-xs leading-5 text-muted-foreground">{officeAddress}</Text>
              </View>
            </View>

            {officePhone ? (
              <View className="flex-row items-center gap-3 border-t border-border pt-3">
                <View className="h-9 w-9 items-center justify-center rounded-xl bg-muted">
                  <Phone size={17} color={theme.foreground} />
                </View>
                <View className="flex-1">
                  <Text className="text-xs font-bold uppercase tracking-wide text-muted-foreground">
                    Teléfono de atención
                  </Text>
                  <Text className="mt-0.5 text-sm font-semibold text-foreground">{officePhone}</Text>
                </View>
              </View>
            ) : null}
          </Card>

          <Button variant="success" onPress={() => void handleOpenWhatsApp()}>
            <MessageCircle size={18} color="#FFFFFF" />
            <Text className="text-sm font-bold text-white">Coordinar por WhatsApp</Text>
          </Button>

          <Button
            variant="outline"
            label="Volver a mis pagos"
            onPress={() => setStep('home')}
          />
        </ScrollView>
      </View>
    );
  }

  // PASO 3: Confirma el banco de destino y el monto
  if (step === 'banco') {
    const accounts = bankAccountsQuery.data ?? [];

    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader(metodoLabel(selectedMetodo), () => setStep('metodo'))}

        <ScrollView className="flex-1" contentContainerClassName="gap-4 p-4 pb-8">
          <Text className="text-xl font-extrabold text-foreground">
            Confirma el banco de destino y el monto
          </Text>

          {bankAccountsQuery.isLoading ? (
            <LoadingView label="Cargando bancos disponibles..." />
          ) : accounts.length === 0 ? (
            <EmptyState
              title="Sin cuentas configuradas"
              description="La empresa aún no tiene cuentas activas para este método. Contacta a soporte."
              icon={<Building2 size={36} color={theme.mutedForeground} />}
            />
          ) : (
            <View className="gap-2.5">
              {accounts.map((acc) => {
                const isSelected = selectedCuenta?.id === acc.id;
                return (
                  <Pressable key={acc.id} onPress={() => setSelectedCuenta(acc)}>
                    <Card
                      className={cn(
                        'flex-row items-center gap-3.5 p-4',
                        isSelected ? 'border-primary bg-primary-label/50' : 'bg-card',
                      )}
                    >
                      <View className="h-11 w-11 items-center justify-center rounded-xl border border-border bg-card">
                        <Building2 size={20} color={isSelected ? theme.primaryText : theme.mutedForeground} />
                      </View>
                      <View className="flex-1">
                        <Text className="text-xs text-muted-foreground">Banco destino</Text>
                        <Text className="text-base font-bold text-foreground">
                          {acc.banco}
                          {acc.codigo_banco ? ` (${acc.codigo_banco})` : ''}
                        </Text>
                        {acc.notas ? (
                          <Text className="mt-0.5 text-xs text-muted-foreground" numberOfLines={1}>
                            {acc.notas}
                          </Text>
                        ) : null}
                      </View>
                      <View
                        className={cn(
                          'h-5 w-5 items-center justify-center rounded-full border-2',
                          isSelected ? 'border-primary bg-primary' : 'border-border bg-card',
                        )}
                      >
                        {isSelected ? <View className="h-2 w-2 rounded-full bg-primary-foreground" /> : null}
                      </View>
                    </Card>
                  </Pressable>
                );
              })}

              <Card className="flex-row items-center gap-3.5 p-4">
                <View className="h-11 w-11 items-center justify-center rounded-xl border border-border bg-background">
                  <Wallet size={20} color={theme.foreground} />
                </View>
                <View className="flex-1">
                  <Text className="text-xs text-muted-foreground">Monto a transferir</Text>
                  <Text className="text-base font-extrabold text-foreground">
                    {computedAmountBs !== null ? formatBs(computedAmountBs) : formatUsd(computedAmountUsd)}
                  </Text>
                  {computedAmountBs !== null ? (
                    <Text className="text-xs text-muted-foreground">
                      Equivalente a {formatUsd(computedAmountUsd)} · Tasa BCV {usdRate?.toFixed(2)}
                    </Text>
                  ) : null}
                </View>
              </Card>
            </View>
          )}
        </ScrollView>

        <View className="border-t border-border bg-card px-4 pb-5 pt-3.5">
          <Button
            label="Continuar"
            disabled={!selectedCuenta}
            onPress={() => setStep('datos')}
          />
        </View>
      </View>
    );
  }

  // PASO 4: Último paso — Datos bancarios copiables ("Paga a la tienda")
  if (step === 'datos' && selectedCuenta) {
    const bsNumeric = computedAmountBs !== null ? computedAmountBs.toFixed(2) : computedAmountUsd.toFixed(2);
    const copyRows: { key: string; label: string; value: string; copyValue: string }[] = [
      {
        key: 'banco',
        label: 'Destino',
        value: `${selectedCuenta.banco}${selectedCuenta.codigo_banco ? ` (${selectedCuenta.codigo_banco})` : ''}`,
        copyValue: selectedCuenta.codigo_banco || selectedCuenta.banco,
      },
      {
        key: 'rif',
        label: 'RIF',
        value: selectedCuenta.rif,
        copyValue: selectedCuenta.rif.replace(/[^A-Za-z0-9]/g, ''),
      },
      ...(selectedCuenta.metodo_pago === 'pago_movil'
        ? [
            {
              key: 'telefono',
              label: 'Teléfono',
              value: selectedCuenta.telefono ?? '',
              copyValue: (selectedCuenta.telefono ?? '').replace(/\D/g, ''),
            },
          ]
        : [
            {
              key: 'titular',
              label: 'Titular',
              value: selectedCuenta.titular,
              copyValue: selectedCuenta.titular,
            },
            {
              key: 'cuenta',
              label: `Cuenta (${selectedCuenta.tipo_cuenta ?? 'Corriente'})`,
              value: selectedCuenta.numero_cuenta ?? '',
              copyValue: (selectedCuenta.numero_cuenta ?? '').replace(/\D/g, ''),
            },
          ]),
      {
        key: 'monto',
        label: 'Monto',
        value:
          computedAmountBs !== null
            ? `VES ${computedAmountBs.toLocaleString('es-VE', { minimumFractionDigits: 2 })} / ${formatUsd(computedAmountUsd)}`
            : formatUsd(computedAmountUsd),
        copyValue: bsNumeric,
      },
    ];

    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader('Último paso', () => setStep('banco'))}

        <ScrollView className="flex-1" contentContainerClassName="gap-4 p-4 pb-8">
          <View className="gap-1.5">
            <Text className="text-2xl font-extrabold text-foreground">Paga a la tienda</Text>
            <Text className="text-xs leading-5 text-muted-foreground">
              Realiza tu {metodoLabel(selectedCuenta.metodo_pago)} con estos datos exactos y luego pulsa "Ya pagué" para adjuntar el comprobante.
            </Text>
          </View>

          <View className="self-start">
            <Badge label="● Cuenta actualizada" variant="warning" />
          </View>

          <Card className="divide-y divide-slate-100 p-0">
            {copyRows.map((row) => {
              const isCopied = copiedField === row.key;
              return (
                <View
                  key={row.key}
                  className="flex-row items-center justify-between gap-3 px-4 py-3.5"
                >
                  <View className="flex-1">
                    <Text className="text-xs font-bold text-foreground">{row.label}</Text>
                    <Text className="mt-0.5 text-sm text-muted-foreground">{row.value}</Text>
                  </View>
                  <Pressable
                    onPress={() => void handleCopy(row.key, row.copyValue)}
                    hitSlop={8}
                    className="flex-row items-center gap-1 rounded-lg bg-muted px-3 py-1.5"
                  >
                    {isCopied ? (
                      <>
                        <Check size={14} color="#16A34A" />
                        <Text className="text-xs font-bold text-emerald-700">Copiado</Text>
                      </>
                    ) : (
                      <>
                        <Copy size={13} color={theme.foreground} />
                        <Text className="text-xs font-semibold text-foreground">Copiar</Text>
                      </>
                    )}
                  </Pressable>
                </View>
              );
            })}
          </Card>

          <View className="flex-row items-center justify-between">
            <Pressable
              onPress={() => void handleCopyAll()}
              className="flex-row items-center gap-1.5 rounded-full border border-border bg-card px-4 py-2"
            >
              {copiedField === 'all' ? (
                <>
                  <Check size={14} color="#16A34A" />
                  <Text className="text-xs font-bold text-emerald-700">Todos copiados</Text>
                </>
              ) : (
                <>
                  <Copy size={14} color={theme.foreground} />
                  <Text className="text-xs font-semibold text-foreground">Copiar todos</Text>
                </>
              )}
            </Pressable>
          </View>

          <Text className="text-xs text-muted-foreground">
            {formatUpdatedTimestamp(selectedCuenta.updated_at)}
          </Text>
        </ScrollView>

        <View className="border-t border-border bg-card px-4 pb-5 pt-3.5">
          <Button label="Ya pagué" onPress={() => setStep('comprobante')} />
        </View>
      </View>
    );
  }

  // PASO 5: Subir comprobante y referencia
  if (step === 'comprobante') {
    return (
      <View className="flex-1 bg-background">
        {renderWizardHeader('Enviar comprobante', () => setStep('datos'))}

        <ScrollView
          className="flex-1"
          contentContainerClassName="gap-4 p-4 pb-10"
          keyboardShouldPersistTaps="handled"
        >
          <Card className="gap-1.5 border-primary-border bg-primary-label/70">
            <Text className="text-xs font-bold uppercase tracking-wide text-[#5A50C9]">
              Resumen de tu pago
            </Text>
            <Text className="text-base font-extrabold text-[#282A42]">
              {formatUsd(computedAmountUsd)}
              {computedAmountBs !== null ? ` · ${formatBs(computedAmountBs)}` : ''}
            </Text>
            <Text className="text-xs text-[#5A50C9]">
              {metodoLabel(selectedMetodo)} · Destino: {selectedCuenta?.banco ?? 'Empresa'}
            </Text>
          </Card>

          {formError ? (
            <View className="flex-row items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3">
              <AlertCircle size={18} color="#DC2626" />
              <Text className="flex-1 text-xs font-medium text-red-700">{formError}</Text>
            </View>
          ) : null}

          <Card className="gap-4">
            <Input
              label="Banco origen"
              placeholder="Ej: Banesco, Mercantil, BDV..."
              value={bancoOrigen}
              onChangeText={setBancoOrigen}
            />
            <Input
              label="Número de referencia"
              placeholder="Últimos 6 a 12 dígitos"
              autoCapitalize="characters"
              value={referencia}
              onChangeText={setReferencia}
            />
            <Input
              label="Fecha del pago (YYYY-MM-DD)"
              placeholder="2026-12-09"
              value={fechaPago}
              onChangeText={setFechaPago}
            />
            <Input
              label="Notas (opcional)"
              placeholder="Ej: Pago de cuota desde cuenta de familiar"
              multiline
              numberOfLines={2}
              value={notas}
              onChangeText={setNotas}
            />

            <View className="gap-2">
              <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                Captura del comprobante
              </Text>
              {comprobante ? (
                <View className="overflow-hidden rounded-xl border border-border bg-background">
                  <Image
                    source={{ uri: comprobante.uri }}
                    className="h-52 w-full"
                    resizeMode="cover"
                  />
                  <Pressable
                    onPress={() => setComprobante(null)}
                    className="flex-row items-center justify-center gap-1.5 border-t border-border bg-card py-2.5"
                  >
                    <Trash2 size={15} color="#DC2626" />
                    <Text className="text-xs font-semibold text-red-600">Quitar imagen</Text>
                  </Pressable>
                </View>
              ) : (
                <View className="flex-row gap-2.5">
                  <Button variant="outline" className="flex-1" onPress={() => void pickFromGallery()}>
                    <ImageIcon size={16} color={theme.primaryText} />
                    <Text className="text-xs font-bold text-primary-text">Galería</Text>
                  </Button>
                  <Button variant="outline" className="flex-1" onPress={() => void takePhoto()}>
                    <Camera size={16} color={theme.primaryText} />
                    <Text className="text-xs font-bold text-primary-text">Cámara</Text>
                  </Button>
                </View>
              )}
            </View>
          </Card>

          <Button
            loading={mutation.isPending}
            onPress={() => {
              setFormError(null);
              mutation.mutate();
            }}
          >
            <Send size={17} color="#FFFFFF" />
            <Text className="text-sm font-bold text-white">Enviar reporte de pago</Text>
          </Button>
        </ScrollView>
      </View>
    );
  }

  // ==================== HOME VIEW ("Tus pagos" + "Mis reportes") ====================
  const reports = reportsQuery.data?.data ?? [];

  return (
    <ScrollView
      className="flex-1 bg-background"
      contentContainerClassName="gap-4 p-4 pb-10"
      refreshControl={
        <RefreshControl
          refreshing={timelineQuery.isRefetching || reportsQuery.isRefetching}
          onRefresh={() => {
            void timelineQuery.refetch();
            void contractsQuery.refetch();
            void reportsQuery.refetch();
          }}
        />
      }
    >
      {successMessage ? (
        <View className="flex-row items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3">
          <CheckCircle2 size={18} color="#16A34A" />
          <Text className="flex-1 text-xs font-medium text-emerald-800">{successMessage}</Text>
        </View>
      ) : null}

      <Tabs value={homeTab} onValueChange={(v) => setHomeTab(v as 'pagar' | 'reportes')}>
        <TabsList>
          <TabsTrigger value="pagar" label="Tus pagos" active={homeTab === 'pagar'} />
          <TabsTrigger
            value="reportes"
            label={`Mis reportes (${reports.length})`}
            active={homeTab === 'reportes'}
          />
        </TabsList>

        <TabsContent value="pagar">
          {monthBuckets.length === 0 ? (
            <EmptyState
              title="¡Estás al día!"
              description="No tienes cuotas pendientes por pagar en este momento."
              icon={<CheckCircle2 size={38} color="#16A34A" />}
            />
          ) : (
            <View className="gap-4">
              {/* Month Tabs (DIC · 3 cuotas, ENE · 2 cuotas, ...) */}
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerClassName="gap-2 border-b border-border pb-1"
              >
                {monthBuckets.map((bucket) => {
                  const isActive = activeBucket?.key === bucket.key;
                  return (
                    <Pressable
                      key={bucket.key}
                      onPress={() => setSelectedMonthKey(bucket.key)}
                      className={cn(
                        'min-w-[92px] items-center border-b-2 px-3 pb-2.5 pt-1',
                        isActive ? 'border-primary' : 'border-transparent',
                      )}
                    >
                      <Text
                        className={cn(
                          'text-sm font-extrabold',
                          isActive ? 'text-foreground' : 'text-muted-foreground',
                        )}
                      >
                        {bucket.label}
                      </Text>
                      <Text
                        className={cn(
                          'mt-0.5 text-xs font-medium',
                          isActive ? 'text-foreground' : 'text-muted-foreground',
                        )}
                      >
                        {bucket.items.length} {bucket.items.length === 1 ? 'cuota' : 'cuotas'}
                      </Text>
                    </Pressable>
                  );
                })}
              </ScrollView>

              {/* Total a pagar este mes */}
              {activeBucket ? (
                <Card className="flex-row items-center justify-between px-4 py-3.5">
                  <View className="flex-row items-center gap-2.5">
                    <View className="h-9 w-9 items-center justify-center rounded-full bg-amber-100">
                      <Text className="text-sm font-extrabold text-amber-800">$</Text>
                    </View>
                    <View>
                      <Text className="text-sm font-semibold text-foreground">
                        Total a pagar este mes
                      </Text>
                      {usdRate ? (
                        <Text className="text-xs text-muted-foreground">
                          {formatBs(activeBucket.totalUsd * usdRate)} · BCV {usdRate.toFixed(2)}
                        </Text>
                      ) : null}
                    </View>
                  </View>
                  <Text className="text-lg font-extrabold text-foreground">
                    {formatUsd(activeBucket.totalUsd)}
                  </Text>
                </Card>
              ) : null}

              {/* Grouped installments by due date */}
              {groupedByDate.map((group) => (
                <View key={group.date} className="gap-2">
                  <Text className="px-1 text-xs font-semibold text-muted-foreground">
                    {group.label}
                  </Text>
                  {group.cuotas.map((cuota) => {
                    const contrato = contractsMap.get(cuota.contrato_id);
                    const title = contrato?.moto
                      ? `${contrato.moto.marca ?? ''} ${contrato.moto.modelo ?? ''}`.trim()
                      : `Contrato #${cuota.numero_contrato ?? cuota.contrato_id}`;
                    const totalCuotas = contrato?.cuotas_totales ?? null;
                    const amount = Number(cuota.saldo_pendiente || cuota.monto_total);
                    const inicial = isInicialCuota(cuota);

                    return (
                      <Pressable key={cuota.id} onPress={() => startWizardFromCuota(cuota)}>
                        <Card className="flex-row items-center justify-between p-4">
                          <View className="flex-1 gap-1 pr-3">
                            <View className="flex-row items-center gap-2">
                              <Text className="text-base font-bold text-foreground" numberOfLines={1}>
                                {title}
                              </Text>
                              {inicial ? (
                                <Badge label="Inicial" variant="primary" />
                              ) : null}
                              {cuota.dias_retraso > 0 ? (
                                <Badge label="Vencida" variant="destructive" />
                              ) : null}
                            </View>
                            <Text className="text-xs text-muted-foreground">
                              {inicial
                                ? `Inicial · #${cuota.numero_contrato}`
                                : `Cuota ${cuota.numero_cuota}${totalCuotas ? ` de ${totalCuotas}` : ''} · #${cuota.numero_contrato}`}
                            </Text>
                          </View>

                          <View className="flex-row items-center gap-2">
                            <View className="items-end">
                              <Text className="text-base font-extrabold text-foreground">
                                {formatUsd(amount)}
                              </Text>
                              {usdRate ? (
                                <Text className="text-[11px] text-muted-foreground">
                                  {formatBs(amount * usdRate)}
                                </Text>
                              ) : null}
                            </View>
                            <ChevronRight size={19} color={theme.mutedForeground} />
                          </View>
                        </Card>
                      </Pressable>
                    );
                  })}
                </View>
              ))}
            </View>
          )}
        </TabsContent>

        <TabsContent value="reportes">
          {reports.length === 0 ? (
            <EmptyState
              title="Aún no tienes reportes"
              description="Cuando reportes un Pago Móvil o Transferencia, podrás ver aquí su estado de revisión."
              icon={<Wallet size={36} color={theme.mutedForeground} />}
            />
          ) : (
            <View className="gap-3">
              {reports.map((rep) => (
                <Card key={rep.id} className="gap-2">
                  <View className="flex-row items-center justify-between gap-2">
                    <Text className="text-sm font-bold text-foreground">
                      {metodoLabel(rep.metodo_pago)}
                      {rep.banco_destino ? ` · ${rep.banco_destino}` : ''}
                    </Text>
                    <StatusBadge status={rep.estado} />
                  </View>
                  <View className="flex-row items-baseline justify-between">
                    <Text className="text-xs text-muted-foreground">
                      Ref: {rep.referencia} · {formatDate(rep.fecha_pago)}
                    </Text>
                    <Text className="text-base font-extrabold text-foreground">
                      {formatUsd(rep.monto_usd)}
                    </Text>
                  </View>
                  {rep.monto_bs ? (
                    <Text className="text-right text-xs text-muted-foreground">
                      {formatBs(rep.monto_bs)}
                    </Text>
                  ) : null}
                  {rep.estado === 'rechazado' && rep.motivo_rechazo ? (
                    <View className="rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                      <Text className="text-xs font-medium text-red-700">
                        Motivo: {rep.motivo_rechazo}
                      </Text>
                    </View>
                  ) : null}
                </Card>
              ))}
            </View>
          )}
        </TabsContent>
      </Tabs>
    </ScrollView>
  );
}
