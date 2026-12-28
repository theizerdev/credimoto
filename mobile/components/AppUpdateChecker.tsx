import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import Constants from 'expo-constants';
import { Download, Sparkles } from 'lucide-react-native';
import { Alert, Linking, Platform, View } from 'react-native';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Text } from '@/components/ui/text';
import { checkAppVersion } from '@/services/clienteApi';
import { useAppTheme } from '@/store/themeStore';

export function AppUpdateChecker() {
  const theme = useAppTheme();
  const [dismissedVersionCode, setDismissedVersionCode] = React.useState<number | null>(null);

  const currentVersion = Constants.expoConfig?.version ?? '1.0.0';
  const currentVersionCode = Number(Constants.expoConfig?.android?.versionCode ?? 1);

  const versionQuery = useQuery({
    queryKey: ['app-version-check', currentVersionCode],
    queryFn: () =>
      checkAppVersion({
        platform: Platform.OS,
        current_version: currentVersion,
        current_version_code: currentVersionCode,
      }),
    enabled: Platform.OS === 'android',
    staleTime: 30 * 60 * 1000,
    retry: 0,
  });

  const info = versionQuery.data;
  const shouldShow =
    Platform.OS === 'android' &&
    Boolean(info?.has_update) &&
    (Boolean(info?.force_update) || dismissedVersionCode !== info?.latest_version_code);

  const handleOpenUpdate = async () => {
    const targetUrl = info?.download_url || info?.landing_url;
    if (!targetUrl) {
      return;
    }
    try {
      await Linking.openURL(targetUrl);
    } catch {
      Alert.alert(
        'No se pudo abrir la descarga',
        `Abre manualmente este enlace en tu navegador:\n${targetUrl}`,
      );
    }
  };

  if (!shouldShow || !info) {
    return null;
  }

  return (
    <Dialog
      open={shouldShow}
      onOpenChange={(open) => {
        if (!open && !info.force_update) {
          setDismissedVersionCode(info.latest_version_code);
        }
      }}
    >
      <DialogContent>
        <DialogHeader>
          <View className="mb-1 flex-row items-center gap-2">
            <View className="h-9 w-9 items-center justify-center rounded-xl bg-primary-label">
              <Sparkles size={18} color={theme.primaryText} />
            </View>
            <Badge label={`Nueva versión v${info.latest_version}`} variant="primary" />
          </View>
          <DialogTitle>
            {info.force_update ? 'Actualización requerida' : 'Actualización disponible'}
          </DialogTitle>
          <DialogDescription>
            {info.force_update
              ? 'Hay una versión obligatoria de CrediMoto Clientes para continuar usando la aplicación.'
              : `Tienes la versión v${currentVersion}. Descarga la v${info.latest_version} para disfrutar las últimas mejoras.`}
          </DialogDescription>
        </DialogHeader>

        {info.release_notes ? (
          <View className="rounded-xl border border-border bg-muted p-3">
            <Text className="text-xs font-bold text-foreground">Novedades</Text>
            <Text className="mt-1 text-xs leading-5 text-muted-foreground">
              {info.release_notes}
            </Text>
            {info.apk_size_label ? (
              <Text className="mt-1.5 text-[11px] font-medium text-muted-foreground">
                Tamaño aproximado: {info.apk_size_label}
              </Text>
            ) : null}
          </View>
        ) : null}

        <DialogFooter>
          {!info.force_update ? (
            <Button
              variant="outline"
              label="Más tarde"
              onPress={() => setDismissedVersionCode(info.latest_version_code)}
            />
          ) : null}
          <Button onPress={() => void handleOpenUpdate()}>
            <Download size={16} color={theme.primaryForeground} />
            <Text className="text-sm font-bold text-primary-foreground">Actualizar ahora</Text>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
