import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as LocalAuthentication from 'expo-local-authentication';
import { useRouter } from 'expo-router';
import {
  Check,
  ChevronRight,
  Download,
  FileText,
  Fingerprint,
  HelpCircle,
  LogOut,
  MessageCircle,
  MonitorSmartphone,
  Moon,
  Palette,
  Receipt,
  RotateCcw,
  Shield,
  Smartphone,
  Sun,
  Trash2,
  UserX,
} from 'lucide-react-native';
import { Controller, useForm } from 'react-hook-form';
import { Alert, Linking, Platform, Pressable, RefreshControl, ScrollView, Switch, View } from 'react-native';
import { z } from 'zod';
import { ColorPickerModal } from '@/components/ColorPickerModal';
import { EstadoSelect } from '@/components/EstadoSelect';
import { GuestPromptCard } from '@/components/guest-prompt';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { LEGAL_URLS, openLegalUrl } from '@/lib/legal';
import { authStorage } from '@/lib/storage';
import {
  BRAND_COLOR_PRESETS,
  buildThemePalette,
  EXTRA_COLOR_PRESETS,
  type ThemeMode,
} from '@/lib/theme';
import { formatDate } from '@/lib/utils';
import * as clienteApi from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme, useThemeStore } from '@/store/themeStore';

const profileSchema = z.object({
  name: z.string().trim().min(2, 'Nombre requerido'),
  email: z.string().trim().email('Correo inválido'),
  telefono: z.string().optional(),
  estado_id: z.number().int().positive().nullable().optional(),
  ciudad: z.string().optional(),
  direccion: z.string().optional(),
});

const passwordSchema = z
  .object({
    current_password: z.string().min(1, 'Ingresa tu contraseña actual'),
    password: z.string().min(8, 'Mínimo 8 caracteres'),
    password_confirmation: z.string().min(8, 'Confirma tu nueva contraseña'),
  })
  .refine((v) => v.password === v.password_confirmation, {
    message: 'Las contraseñas no coinciden',
    path: ['password_confirmation'],
  });

type ProfileForm = z.infer<typeof profileSchema>;
type PasswordForm = z.infer<typeof passwordSchema>;

export default function PerfilScreen() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const {
    token,
    user,
    cliente,
    empresa,
    sucursal,
    biometricEnabled,
    setBiometricEnabled,
    refreshMe,
    logout,
    logoutAll,
    deleteAccount,
  } = useAuthStore();

  const theme = useAppTheme();
  const { colorMode, setColorMode, setPrimaryColor, resetToBrandDefault } = useThemeStore();
  const [activeTab, setActiveTab] = React.useState<'datos' | 'seguridad' | 'sesiones'>('datos');
  const [colorPickerOpen, setColorPickerOpen] = React.useState(false);
  const [deleteDialogOpen, setDeleteDialogOpen] = React.useState(false);
  const [deletePassword, setDeletePassword] = React.useState('');
  const [deleteReason, setDeleteReason] = React.useState('');
  const [deleteError, setDeleteError] = React.useState<string | null>(null);
  const [deleteSubmitting, setDeleteSubmitting] = React.useState(false);
  const [checkingUpdate, setCheckingUpdate] = React.useState(false);
  const appVersion = Constants.expoConfig?.version ?? '1.0.0';
  const appVersionCode = Number(Constants.expoConfig?.android?.versionCode ?? 1);

  const handleCheckUpdates = async () => {
    if (checkingUpdate) {
      return;
    }
    setCheckingUpdate(true);
    try {
      const info = await clienteApi.checkAppVersion({
        platform: Platform.OS,
        current_version: appVersion,
        current_version_code: appVersionCode,
      });

      if (info.has_update && (info.download_url || info.landing_url)) {
        const target = info.download_url || info.landing_url;
        Alert.alert(
          `Nueva versión v${info.latest_version} disponible`,
          `${info.release_notes || 'Hay mejoras disponibles para tu aplicación.'}${info.apk_size_label ? `\n\nTamaño: ${info.apk_size_label}` : ''}`,
          [
            { text: 'Más tarde', style: 'cancel' },
            {
              text: 'Descargar ahora',
              onPress: () => void Linking.openURL(target),
            },
          ],
        );
      } else {
        Alert.alert(
          'App actualizada',
          `Ya tienes instalada la última versión (v${appVersion}).`,
        );
      }
    } catch (error) {
      Alert.alert(
        'No se pudo comprobar',
        extractApiError(error, 'Verifica tu conexión a internet e intenta nuevamente.'),
      );
    } finally {
      setCheckingUpdate(false);
    }
  };
  const [biometricHardware, setBiometricHardware] = React.useState(false);
  const [biometricEnrolled, setBiometricEnrolled] = React.useState(false);
  const [deviceId, setDeviceId] = React.useState<string | null>(null);
  const [biometricBusy, setBiometricBusy] = React.useState(false);
  const [biometricAuthorized, setBiometricAuthorized] = React.useState(false);

  React.useEffect(() => {
    void (async () => {
      const id = await authStorage.getOrCreateDeviceId();
      setDeviceId(id);

      if (Platform.OS === 'web') {
        return;
      }
      const hw = await LocalAuthentication.hasHardwareAsync();
      const enrolled = await LocalAuthentication.isEnrolledAsync();
      setBiometricHardware(hw);
      setBiometricEnrolled(enrolled);
    })();
  }, []);

  const biometricQuery = useQuery({
    queryKey: ['cliente-biometric-status', deviceId, cliente?.id],
    queryFn: () => clienteApi.getBiometricDeviceStatus(deviceId!),
    enabled: Boolean(token && deviceId && cliente?.id),
  });

  React.useEffect(() => {
    void (async () => {
      if (!biometricQuery.data || !cliente?.id) {
        return;
      }
      const localCred = await authStorage.getBiometricCredential();
      const matchesLocal =
        localCred !== null &&
        localCred.clienteId === cliente.id &&
        localCred.deviceId === deviceId;

      const isAuthorized = Boolean(biometricQuery.data.authorized && matchesLocal);
      setBiometricAuthorized(isAuthorized);
      if (isAuthorized !== biometricEnabled) {
        await setBiometricEnabled(isAuthorized);
      }
    })();
  }, [biometricQuery.data, cliente?.id, deviceId, biometricEnabled, setBiometricEnabled]);

  const handleToggleBiometric = async (enable: boolean) => {
    if (biometricBusy) {
      return;
    }

    if (Platform.OS === 'web') {
      Alert.alert(
        'No disponible en Web',
        'El acceso biométrico solo está disponible en dispositivos móviles (Android / iOS).',
      );
      return;
    }

    const currentDeviceId = deviceId ?? (await authStorage.getOrCreateDeviceId());
    if (!deviceId) {
      setDeviceId(currentDeviceId);
    }

    if (enable) {
      const hw = await LocalAuthentication.hasHardwareAsync();
      const enrolled = await LocalAuthentication.isEnrolledAsync();
      setBiometricHardware(hw);
      setBiometricEnrolled(enrolled);

      if (!hw) {
        Alert.alert(
          'Sensor no disponible',
          'Este dispositivo no cuenta con lector de huella o reconocimiento facial.',
        );
        return;
      }

      if (!enrolled) {
        Alert.alert(
          'Biometría no configurada',
          'Primero debes registrar tu huella o Face ID en los ajustes de seguridad de tu teléfono.',
        );
        return;
      }

      setBiometricBusy(true);
      try {
        const authResult = await LocalAuthentication.authenticateAsync({
          promptMessage: 'Confirma tu huella o Face ID para autorizar este dispositivo',
          cancelLabel: 'Cancelar',
          disableDeviceFallback: false,
        });

        if (!authResult.success) {
          if (authResult.error && authResult.error !== 'user_cancel' && authResult.error !== 'system_cancel') {
            Alert.alert('Verificación fallida', 'No se pudo verificar tu identidad biométrica.');
          }
          return;
        }

        const deviceName = Device.modelName ?? Device.deviceName ?? `CrediMoto ${Platform.OS}`;
        const platform = Platform.OS === 'ios' ? 'ios' : 'android';

        const response = await clienteApi.enableBiometricDevice({
          device_id: currentDeviceId,
          device_name: deviceName,
          platform,
        });

        await authStorage.setBiometricCredential({
          clienteId: response.cliente_id,
          clienteNombre: response.cliente_nombre,
          deviceId: response.device_id,
          deviceName: response.device_name,
          secret: response.biometric_secret,
        });

        await setBiometricEnabled(true);
        setBiometricAuthorized(true);
        await queryClient.invalidateQueries({ queryKey: ['cliente-biometric-status'] });

        Alert.alert(
          'Acceso biométrico activado',
          `Este dispositivo (${response.device_name}) quedó autorizado en tu cuenta para ingresar con huella o Face ID.`,
        );
      } catch (error) {
        Alert.alert(
          'Error al activar biometría',
          extractApiError(error, 'No se pudo registrar este dispositivo en el servidor.'),
        );
      } finally {
        setBiometricBusy(false);
      }
      return;
    }

    // Disable biometric for this device
    setBiometricBusy(true);
    try {
      await clienteApi.disableBiometricDevice(currentDeviceId);
      await authStorage.deleteBiometricCredential();
      await setBiometricEnabled(false);
      setBiometricAuthorized(false);
      await queryClient.invalidateQueries({ queryKey: ['cliente-biometric-status'] });
      Alert.alert(
        'Acceso biométrico desactivado',
        'Este dispositivo ya no tiene acceso biométrico autorizado.',
      );
    } catch (error) {
      Alert.alert(
        'Error',
        extractApiError(error, 'No se pudo desactivar el acceso biométrico.'),
      );
    } finally {
      setBiometricBusy(false);
    }
  };

  const sessionsQuery = useQuery({
    queryKey: ['cliente-sessions'],
    queryFn: clienteApi.getSessions,
    enabled: Boolean(token) && activeTab === 'sesiones',
  });

  const profileForm = useForm<ProfileForm>({
    resolver: zodResolver(profileSchema),
    defaultValues: {
      name: user?.name ?? '',
      email: user?.email ?? '',
      telefono: cliente?.telefono ?? '',
      estado_id: cliente?.estado_id ?? null,
      ciudad: cliente?.ciudad ?? '',
      direccion: cliente?.direccion ?? '',
    },
  });

  React.useEffect(() => {
    profileForm.reset({
      name: user?.name ?? '',
      email: user?.email ?? '',
      telefono: cliente?.telefono ?? '',
      estado_id: cliente?.estado_id ?? null,
      ciudad: cliente?.ciudad ?? '',
      direccion: cliente?.direccion ?? '',
    });
  }, [user, cliente, profileForm]);

  const passwordForm = useForm<PasswordForm>({
    resolver: zodResolver(passwordSchema),
    defaultValues: {
      current_password: '',
      password: '',
      password_confirmation: '',
    },
  });

  const handleSaveProfile = async (values: ProfileForm) => {
    try {
      await clienteApi.updateProfile(values);
      await refreshMe();
      Alert.alert('Perfil actualizado', 'Tus datos se guardaron correctamente.');
    } catch (error) {
      Alert.alert('Error', extractApiError(error, 'No se pudo actualizar tu perfil.'));
    }
  };

  const handleSavePassword = async (values: PasswordForm) => {
    try {
      await clienteApi.changePassword(values);
      passwordForm.reset();
      Alert.alert('Contraseña actualizada', 'Tu nueva contraseña ya está activa.');
    } catch (error) {
      Alert.alert('Error', extractApiError(error, 'No se pudo cambiar la contraseña.'));
    }
  };

  const handleRevokeSession = async (id: number) => {
    try {
      await clienteApi.revokeSession(id);
      await queryClient.invalidateQueries({ queryKey: ['cliente-sessions'] });
    } catch (error) {
      Alert.alert('Error', extractApiError(error, 'No se pudo revocar la sesión.'));
    }
  };

  const handleOpenWhatsApp = async () => {
    const rawPhone =
      sucursal?.telefono || empresa?.whatsapp_phone || empresa?.telefono || '';
    const digits = rawPhone.replace(/[^0-9]/g, '');
    if (!digits) {
      Alert.alert('Soporte', 'No hay teléfono de contacto configurado para tu sucursal.');
      return;
    }
    const normalized = digits.length === 11 && digits.startsWith('0')
      ? `58${digits.slice(1)}`
      : digits;
    const text = encodeURIComponent(
      `Hola, soy ${cliente?.nombre_completo ?? user?.name ?? 'cliente'} (Doc: ${cliente?.documento ?? ''}) y necesito soporte desde la app CrediMoto.`,
    );
    await Linking.openURL(`https://wa.me/${normalized}?text=${text}`);
  };

  const handleConfirmDeleteAccount = async () => {
    if (deleteSubmitting) {
      return;
    }
    if (!deletePassword.trim()) {
      setDeleteError('Ingresa tu contraseña actual para confirmar la eliminación.');
      return;
    }

    setDeleteError(null);
    setDeleteSubmitting(true);
    try {
      const result = await deleteAccount({
        password: deletePassword,
        reason: deleteReason.trim() || undefined,
      });
      setDeleteDialogOpen(false);
      setDeletePassword('');
      setDeleteReason('');
      Alert.alert('Cuenta eliminada', result.message);
      router.replace('/(tabs)');
    } catch (error) {
      setDeleteError(
        extractApiError(error, 'No se pudo eliminar tu cuenta. Verifica tu contraseña.'),
      );
    } finally {
      setDeleteSubmitting(false);
    }
  };

  const modeOptions: readonly { value: ThemeMode; label: string; Icon: typeof Sun }[] = [
    { value: 'light', label: 'Claro', Icon: Sun },
    { value: 'dark', label: 'Oscuro', Icon: Moon },
    { value: 'system', label: 'Sistema', Icon: Smartphone },
  ];

  const appearanceCard = (
    <Card className="gap-3">
      <View className="flex-row items-center justify-between gap-2">
        <View className="flex-1 flex-row items-center gap-2.5">
          <View className="h-9 w-9 items-center justify-center rounded-xl bg-primary-label">
            <Palette size={19} color={theme.primaryText} />
          </View>
          <View className="flex-1">
            <Text className="text-sm font-bold text-foreground">Apariencia y Color</Text>
            <Text className="text-xs text-muted-foreground">
              {theme.isDark ? 'Modo oscuro' : 'Modo claro'} · {theme.primary}
            </Text>
          </View>
        </View>
        {theme.isBrandDefault ? <Badge label="Logo oficial" variant="primary" /> : null}
      </View>

      {/* Light / Dark / System Mode Switcher */}
      <View className="flex-row gap-2 rounded-xl border border-border bg-muted p-1">
        {modeOptions.map(({ value, label, Icon }) => {
          const active = colorMode === value;
          return (
            <Pressable
              key={value}
              onPress={() => void setColorMode(value)}
              accessibilityRole="button"
              accessibilityState={{ selected: active }}
              className="flex-1 flex-row items-center justify-center gap-1.5 rounded-lg border px-2 py-2"
              style={{
                backgroundColor: active ? theme.primaryLabel : 'transparent',
                borderColor: active ? theme.primaryBorder : 'transparent',
              }}
            >
              <Icon size={14} color={active ? theme.primaryText : theme.mutedForeground} />
              <Text
                className="text-xs font-semibold"
                style={{ color: active ? theme.primaryText : theme.mutedForeground }}
              >
                {label}
              </Text>
            </Pressable>
          );
        })}
      </View>

      <View className="flex-row flex-wrap items-center gap-2">
        {[...BRAND_COLOR_PRESETS, ...EXTRA_COLOR_PRESETS.slice(0, 3)].map((preset) => {
          const isSelected = theme.primary === preset.hex;
          const presetPalette = buildThemePalette(preset.hex, theme.mode);
          return (
            <Pressable
              key={preset.hex}
              onPress={() => void setPrimaryColor(preset.hex)}
              accessibilityLabel={`Usar color ${preset.name}`}
              className="h-9 w-9 items-center justify-center rounded-full border-2"
              style={{
                backgroundColor: preset.hex,
                borderColor: isSelected ? theme.foreground : theme.border,
              }}
            >
              {isSelected ? <Check size={15} color={presetPalette.primaryForeground} /> : null}
            </Pressable>
          );
        })}

        <Pressable
          onPress={() => setColorPickerOpen(true)}
          className="flex-row items-center gap-1.5 rounded-full border border-primary-border bg-primary-label px-3 py-2"
        >
          <Palette size={14} color={theme.primaryText} />
          <Text className="text-xs font-bold text-primary-text">Elegir color</Text>
        </Pressable>
      </View>

      {!theme.isBrandDefault ? (
        <Pressable
          onPress={() => void resetToBrandDefault()}
          className="flex-row items-center gap-1.5 self-start pt-0.5"
        >
          <RotateCcw size={13} color={theme.primaryText} />
          <Text className="text-xs font-semibold text-primary-text">
            Restaurar color del logotipo
          </Text>
        </Pressable>
      ) : null}
    </Card>
  );

  const colorPickerModal = (
    <ColorPickerModal
      open={colorPickerOpen}
      onOpenChange={setColorPickerOpen}
      initialColor={theme.primary}
      onApply={(hex) => void setPrimaryColor(hex)}
      onReset={() => void resetToBrandDefault()}
    />
  );

  const legalCard = (
    <Card className="gap-1 p-2">
      <Text className="px-2 pt-1.5 text-xs font-bold uppercase tracking-wide text-muted-foreground">
        Legal y Privacidad
      </Text>
      <Pressable
        className="flex-row items-center gap-3 rounded-xl px-2 py-2.5 active:bg-muted"
        onPress={() => void openLegalUrl(LEGAL_URLS.privacyPolicy)}
      >
        <Shield size={18} color={theme.primaryText} />
        <Text className="flex-1 text-sm font-medium text-foreground">Política de Privacidad</Text>
        <ChevronRight size={16} color={theme.mutedForeground} />
      </Pressable>
      <Separator />
      <Pressable
        className="flex-row items-center gap-3 rounded-xl px-2 py-2.5 active:bg-muted"
        onPress={() => void openLegalUrl(LEGAL_URLS.terms)}
      >
        <FileText size={18} color={theme.primaryText} />
        <Text className="flex-1 text-sm font-medium text-foreground">Términos y Condiciones</Text>
        <ChevronRight size={16} color={theme.mutedForeground} />
      </Pressable>
      <Separator />
      <Pressable
        className="flex-row items-center gap-3 rounded-xl px-2 py-2.5 active:bg-muted"
        onPress={() => void openLegalUrl(LEGAL_URLS.support)}
      >
        <HelpCircle size={18} color={theme.primaryText} />
        <Text className="flex-1 text-sm font-medium text-foreground">Centro de Soporte</Text>
        <ChevronRight size={16} color={theme.mutedForeground} />
      </Pressable>
      {Platform.OS === 'android' ? (
        <>
          <Separator />
          <Pressable
            className="flex-row items-center gap-3 rounded-xl px-2 py-2.5 active:bg-muted"
            disabled={checkingUpdate}
            onPress={() => void handleCheckUpdates()}
          >
            <Download size={18} color={theme.primaryText} />
            <Text className="flex-1 text-sm font-medium text-foreground">
              {checkingUpdate ? 'Buscando actualizaciones...' : 'Buscar actualizaciones'}
            </Text>
            <ChevronRight size={16} color={theme.mutedForeground} />
          </Pressable>
        </>
      ) : null}
      <Text className="px-2 pb-1.5 pt-1 text-[11px] text-muted-foreground">
        CrediMoto Clientes · Versión {appVersion}
      </Text>
    </Card>
  );

  if (!token) {
    return (
      <ScrollView className="flex-1 bg-background" contentContainerClassName="gap-4 p-4 pb-10">
        <GuestPromptCard
          title="Tu perfil CrediMoto"
          description="Inicia sesión o regístrate para administrar tus datos personales, seguridad y dispositivos conectados."
          redirectPath="/(tabs)/perfil"
        />
        {appearanceCard}
        {legalCard}
        {colorPickerModal}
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
          refreshing={sessionsQuery.isRefetching}
          onRefresh={() => void sessionsQuery.refetch()}
          tintColor={theme.primaryText}
        />
      }
    >
      {/* Profile Header */}
      <Card className="flex-row items-center gap-3.5">
        <View className="h-14 w-14 items-center justify-center rounded-full bg-primary">
          <Text className="text-xl font-extrabold text-primary-foreground">
            {user?.name?.charAt(0).toUpperCase() ?? 'C'}
          </Text>
        </View>
        <View className="flex-1">
          <Text className="text-base font-bold text-foreground">{user?.name}</Text>
          <Text className="text-xs text-muted-foreground">{user?.email}</Text>
          {cliente ? (
            <Text className="mt-0.5 text-xs font-medium text-muted-foreground">
              {cliente.tipo_documento ?? 'CI'}: {cliente.documento}
            </Text>
          ) : null}
        </View>
      </Card>

      {/* Support & Receipts CTA */}
      <View className="flex-row gap-2.5">
        <Button variant="success" className="flex-1" onPress={() => void handleOpenWhatsApp()}>
          <MessageCircle size={17} color="#FFFFFF" />
          <Text className="text-xs font-bold text-white">Soporte WhatsApp</Text>
        </Button>
        <Button variant="outline" className="flex-1" onPress={() => router.push('/pagos')}>
          <Receipt size={17} color={theme.primaryText} />
          <Text className="text-xs font-bold text-primary-text">Mis Recibos PDF</Text>
        </Button>
      </View>

      <Tabs value={activeTab} onValueChange={(v) => setActiveTab(v as 'datos' | 'seguridad' | 'sesiones')}>
        <TabsList>
          <TabsTrigger value="datos" label="Mis Datos" active={activeTab === 'datos'} />
          <TabsTrigger value="seguridad" label="Seguridad" active={activeTab === 'seguridad'} />
          <TabsTrigger value="sesiones" label="Sesiones" active={activeTab === 'sesiones'} />
        </TabsList>

        <TabsContent value="datos">
          <Card className="gap-3.5">
            <Controller
              control={profileForm.control}
              name="name"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Nombre completo"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={profileForm.formState.errors.name?.message}
                />
              )}
            />
            <Controller
              control={profileForm.control}
              name="email"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Correo electrónico"
                  keyboardType="email-address"
                  autoCapitalize="none"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={profileForm.formState.errors.email?.message}
                />
              )}
            />
            <Controller
              control={profileForm.control}
              name="telefono"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Teléfono"
                  keyboardType="phone-pad"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                />
              )}
            />
            <Controller
              control={profileForm.control}
              name="estado_id"
              render={({ field: { onChange, value } }) => (
                <EstadoSelect
                  value={value ?? null}
                  onChange={(id) => onChange(id)}
                  error={profileForm.formState.errors.estado_id?.message}
                />
              )}
            />
            <Controller
              control={profileForm.control}
              name="ciudad"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Ciudad"
                  placeholder="Ej: Caracas, La Guaira, Valencia"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                />
              )}
            />
            <Controller
              control={profileForm.control}
              name="direccion"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Dirección"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                />
              )}
            />
            <Button
              label="Guardar cambios"
              loading={profileForm.formState.isSubmitting}
              onPress={() => void profileForm.handleSubmit(handleSaveProfile)()}
            />
          </Card>
        </TabsContent>

        <TabsContent value="seguridad">
          <Card className="gap-4">
            <View className="gap-2.5">
              <View className="flex-row items-center justify-between gap-3">
                <View className="flex-1 flex-row items-center gap-2.5">
                  <Fingerprint size={22} color={biometricAuthorized ? '#16A34A' : theme.primaryText} />
                  <View className="flex-1">
                    <View className="flex-row items-center gap-2">
                      <Text className="text-sm font-semibold text-foreground">
                        Acceso biométrico
                      </Text>
                      <Badge
                        label={biometricAuthorized ? 'Autorizado' : 'Inactivo'}
                        variant={biometricAuthorized ? 'success' : 'default'}
                      />
                    </View>
                    <Text className="mt-0.5 text-xs text-muted-foreground">
                      {Platform.OS === 'web'
                        ? 'Disponible solo en la app móvil (Android / iOS).'
                        : biometricAuthorized
                          ? `Dispositivo autorizado (${biometricQuery.data?.current_device?.device_name ?? Device.modelName ?? 'este equipo'}).`
                          : biometricHardware && !biometricEnrolled
                            ? 'Configura primero tu huella o Face ID en los ajustes del teléfono.'
                            : 'Autoriza este dispositivo para ingresar con huella o Face ID.'}
                    </Text>
                  </View>
                </View>
                <Switch
                  value={biometricAuthorized}
                  disabled={biometricBusy || Platform.OS === 'web'}
                  onValueChange={(val) => void handleToggleBiometric(val)}
                />
              </View>
            </View>
            <Separator />

            <Text className="text-sm font-bold text-foreground">Cambiar contraseña</Text>

            <Controller
              control={passwordForm.control}
              name="current_password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Contraseña actual"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={passwordForm.formState.errors.current_password?.message}
                />
              )}
            />
            <Controller
              control={passwordForm.control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Nueva contraseña"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={passwordForm.formState.errors.password?.message}
                />
              )}
            />
            <Controller
              control={passwordForm.control}
              name="password_confirmation"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Confirmar nueva contraseña"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={passwordForm.formState.errors.password_confirmation?.message}
                />
              )}
            />
            <Button
              label="Actualizar contraseña"
              loading={passwordForm.formState.isSubmitting}
              onPress={() => void passwordForm.handleSubmit(handleSavePassword)()}
            />

            <Separator />

            <View className="gap-2">
              <Text className="text-sm font-bold text-destructive">Zona de peligro</Text>
              <Text className="text-xs leading-5 text-muted-foreground">
                Puedes eliminar tu cuenta de acceso de CrediMoto Clientes en cualquier momento.
                Se cerrarán tus sesiones y se eliminarán tus tokens push y biometría. Si tienes
                contratos registrados, esos documentos se conservarán por obligación legal.
              </Text>
              <Button
                variant="outline"
                className="border-red-300"
                onPress={() => {
                  setDeleteError(null);
                  setDeletePassword('');
                  setDeleteReason('');
                  setDeleteDialogOpen(true);
                }}
              >
                <UserX size={16} color="#DC2626" />
                <Text className="text-xs font-bold text-destructive">Eliminar cuenta</Text>
              </Button>
            </View>
          </Card>
        </TabsContent>

        <TabsContent value="sesiones">
          <Card className="gap-3">
            <Text className="text-sm font-bold text-foreground">Dispositivos conectados</Text>

            {sessionsQuery.data?.map((session) => (
              <View
                key={session.id}
                className="flex-row items-center justify-between gap-2 rounded-xl border border-border p-3"
              >
                <View className="flex-1 flex-row items-center gap-2.5">
                  <MonitorSmartphone size={18} color={theme.mutedForeground} />
                  <View className="flex-1">
                    <View className="flex-row items-center gap-2">
                      <Text className="text-xs font-bold text-foreground">{session.name}</Text>
                      {session.is_current ? <Badge label="Actual" variant="primary" /> : null}
                    </View>
                    <Text className="text-[11px] text-muted-foreground">
                      Creada: {formatDate(session.created_at)}
                    </Text>
                  </View>
                </View>

                {!session.is_current ? (
                  <Button
                    variant="ghost"
                    size="icon"
                    onPress={() => void handleRevokeSession(session.id)}
                  >
                    <Trash2 size={16} color="#DC2626" />
                  </Button>
                ) : null}
              </View>
            ))}

            <Button
              variant="outline"
              onPress={() =>
                Alert.alert(
                  'Cerrar todas las sesiones',
                  'Se cerrará la sesión en todos tus dispositivos.',
                  [
                    { text: 'Cancelar', style: 'cancel' },
                    { text: 'Cerrar todas', style: 'destructive', onPress: () => void logoutAll() },
                  ],
                )
              }
            >
              <Text className="text-xs font-semibold text-destructive">
                Cerrar sesión en todos los dispositivos
              </Text>
            </Button>
          </Card>
        </TabsContent>
      </Tabs>

      {appearanceCard}

      {legalCard}

      <Button variant="destructive" onPress={() => void logout()}>
        <LogOut size={16} color="#FFFFFF" />
        <Text className="text-sm font-bold text-white">Cerrar sesión</Text>
      </Button>

      {colorPickerModal}

      <Dialog
        open={deleteDialogOpen}
        onOpenChange={(open) => {
          if (!deleteSubmitting) {
            setDeleteDialogOpen(open);
          }
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle className="text-destructive">Eliminar cuenta definitivamente</DialogTitle>
            <DialogDescription>
              Esta acción cerrará todas tus sesiones y eliminará tu acceso, notificaciones,
              tokens push y autorización biométrica. Si no tienes contratos, tus datos personales
              serán anonimizados y eliminados de inmediato. Si tienes contratos vigentes o
              históricos, se conservarán únicamente los registros contractuales exigidos por ley.
            </DialogDescription>
          </DialogHeader>

          <View className="gap-3">
            {deleteError ? (
              <View className="rounded-xl border border-red-200 bg-red-50 px-3 py-2">
                <Text className="text-xs font-medium text-red-700">{deleteError}</Text>
              </View>
            ) : null}

            <Input
              label="Contraseña actual"
              placeholder="Confirma tu contraseña"
              secureTextEntry
              autoCapitalize="none"
              value={deletePassword}
              onChangeText={setDeletePassword}
            />

            <Input
              label="Motivo (opcional)"
              placeholder="Ej: Ya no utilizo la aplicación"
              value={deleteReason}
              onChangeText={setDeleteReason}
            />
          </View>

          <DialogFooter>
            <Button
              variant="outline"
              label="Cancelar"
              disabled={deleteSubmitting}
              onPress={() => setDeleteDialogOpen(false)}
            />
            <Button
              variant="destructive"
              label="Eliminar cuenta"
              loading={deleteSubmitting}
              onPress={() => void handleConfirmDeleteAccount()}
            />
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </ScrollView>
  );
}
