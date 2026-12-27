import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Download, Receipt } from 'lucide-react-native';
import { Alert, RefreshControl, ScrollView, View } from 'react-native';
import { GuestPromptCard } from '@/components/guest-prompt';
import { StatusBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { EmptyState, ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { downloadAndShareReceiptPdf } from '@/lib/receipt';
import { formatBs, formatDate, formatUsd, metodoLabel } from '@/lib/utils';
import { getPayments } from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';

export default function PagosScreen() {
  const token = useAuthStore((s) => s.token);
  const theme = useAppTheme();
  const [downloadingId, setDownloadingId] = React.useState<number | null>(null);

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-payments'],
    queryFn: () => getPayments(1),
    enabled: Boolean(token),
  });

  if (!token) {
    return (
      <ScrollView className="flex-1 bg-background" contentContainerClassName="gap-4 p-4">
        <GuestPromptCard
          title="Historial de pagos y recibos"
          description="Inicia sesión para consultar tus pagos aprobados y descargar tus recibos PDF."
          redirectPath="/pagos"
        />
      </ScrollView>
    );
  }

  const handleDownloadPdf = async (pagoId: number, numero: string) => {
    setDownloadingId(pagoId);
    try {
      await downloadAndShareReceiptPdf(pagoId, numero, token);
    } catch (err) {
      Alert.alert('Error al descargar', extractApiError(err, 'No se pudo descargar el recibo PDF.'));
    } finally {
      setDownloadingId(null);
    }
  };

  if (isLoading) {
    return <LoadingView label="Cargando historial de pagos..." />;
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
          message={extractApiError(error, 'No se pudo cargar tu historial de pagos.')}
          onRetry={() => void refetch()}
        />
      ) : null}

      {!error && (!data || data.data.length === 0) ? (
        <EmptyState
          title="Sin pagos registrados"
          description="Tus recibos aprobados aparecerán aquí para consultar o descargar."
          icon={<Receipt size={38} color="#8A8D9E" />}
        />
      ) : null}

      {data?.data.map((pago) => (
        <Card key={pago.id} className="gap-3">
          <View className="flex-row items-start justify-between gap-2">
            <View className="flex-1">
              <Text className="text-base font-bold text-foreground">
                Recibo {pago.numero_completo}
              </Text>
              <Text className="text-xs text-muted-foreground">
                {formatDate(pago.fecha)} · {metodoLabel(pago.metodo_pago)}
                {pago.referencia ? ` · Ref. ${pago.referencia}` : ''}
              </Text>
            </View>
            <StatusBadge status={pago.estado} />
          </View>

          {pago.detalles.length > 0 ? (
            <View className="gap-1 rounded-xl bg-background p-2.5">
              {pago.detalles.map((d) => (
                <View key={d.id} className="flex-row items-center justify-between gap-2">
                  <Text className="flex-1 text-xs text-foreground opacity-90" numberOfLines={1}>
                    {d.descripcion || d.concepto || `Cuota #${d.numero_cuota ?? ''}`}
                  </Text>
                  <Text className="text-xs font-semibold text-foreground">
                    {formatUsd(d.subtotal)}
                  </Text>
                </View>
              ))}
            </View>
          ) : null}

          <View className="flex-row items-center justify-between border-t border-border pt-2.5">
            <View>
              <Text className="text-base font-extrabold text-foreground">
                {formatUsd(pago.total_usd)}
              </Text>
              {pago.total_bolivares ? (
                <Text className="text-xs text-muted-foreground">
                  {formatBs(pago.total_bolivares)}
                </Text>
              ) : null}
            </View>

            <Button
              size="sm"
              variant="outline"
              loading={downloadingId === pago.id}
              onPress={() => void handleDownloadPdf(pago.id, pago.numero_completo)}
            >
              <Download size={14} color={theme.primaryText} />
              <Text className="text-xs font-semibold text-primary-text">Recibo PDF</Text>
            </Button>
          </View>
        </Card>
      ))}
    </ScrollView>
  );
}
