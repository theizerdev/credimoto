import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import * as Device from 'expo-device';
import * as LocalAuthentication from 'expo-local-authentication';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Bike, Eye, EyeOff, Fingerprint, Lock, ShieldCheck, User } from 'lucide-react-native';
import { Controller, useForm } from 'react-hook-form';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { z } from 'zod';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { authStorage, type BiometricCredential } from '@/lib/storage';
import * as clienteApi from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';

const loginSchema = z.object({
  login: z.string().trim().min(2, 'Ingresa tu cédula, usuario o correo'),
  password: z.string().min(4, 'Ingresa tu contraseña'),
});

type LoginForm = z.infer<typeof loginSchema>;

export default function LoginScreen() {
  const router = useRouter();
  const { redirect } = useLocalSearchParams<{ redirect?: string }>();
  const { setSessionFromLogin } = useAuthStore();
  const [showPassword, setShowPassword] = React.useState(false);
  const [serverError, setServerError] = React.useState<string | null>(null);
  const [biometricCred, setBiometricCred] = React.useState<BiometricCredential | null>(null);
  const [biometricLoading, setBiometricLoading] = React.useState(false);

  React.useEffect(() => {
    let active = true;
    void (async () => {
      if (Platform.OS === 'web') {
        return;
      }
      const hasHardware = await LocalAuthentication.hasHardwareAsync();
      const enrolled = await LocalAuthentication.isEnrolledAsync();
      if (!hasHardware || !enrolled) {
        return;
      }

      const localCred = await authStorage.getBiometricCredential();
      if (!localCred) {
        return;
      }

      try {
        const status = await clienteApi.checkBiometricPublicStatus({
          cliente_id: localCred.clienteId,
          device_id: localCred.deviceId,
        });

        if (!active) {
          return;
        }

        if (status.authorized) {
          setBiometricCred({
            ...localCred,
            clienteNombre: status.cliente_nombre ?? localCred.clienteNombre,
            deviceName: status.device_name ?? localCred.deviceName,
          });
        } else {
          await authStorage.deleteBiometricCredential();
          setBiometricCred(null);
        }
      } catch {
        // Offline fallback: keep hidden if server cannot verify authorization
      }
    })();

    return () => {
      active = false;
    };
  }, []);

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginForm>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      login: '',
      password: '',
    },
  });

  const navigateAfterLogin = (mustChange: boolean) => {
    if (mustChange) {
      router.replace('/(auth)/change-password');
      return;
    }
    if (redirect && redirect.startsWith('/')) {
      router.replace(redirect as never);
    } else {
      router.replace('/(tabs)');
    }
  };

  const onSubmit = async (values: LoginForm) => {
    setServerError(null);
    try {
      const data = await clienteApi.login({
        login: values.login,
        password: values.password,
        device_name: Device.modelName ?? `CrediMoto ${Platform.OS}`,
      });
      await setSessionFromLogin(data);
      navigateAfterLogin(data.must_change_password);
    } catch (error) {
      setServerError(extractApiError(error, 'No se pudo iniciar sesión.'));
    }
  };

  const handleBiometricUnlock = async () => {
    if (!biometricCred || biometricLoading) {
      return;
    }

    setServerError(null);
    setBiometricLoading(true);
    try {
      const result = await LocalAuthentication.authenticateAsync({
        promptMessage: `Ingresar a CrediMoto (${biometricCred.clienteNombre})`,
        cancelLabel: 'Usar contraseña',
        disableDeviceFallback: false,
      });

      if (!result.success) {
        return;
      }

      const data = await clienteApi.loginWithBiometric({
        cliente_id: biometricCred.clienteId,
        device_id: biometricCred.deviceId,
        biometric_secret: biometricCred.secret,
        device_name: Device.modelName ?? biometricCred.deviceName,
      });

      await setSessionFromLogin(data);
      navigateAfterLogin(data.must_change_password);
    } catch (error) {
      const msg = extractApiError(
        error,
        'No se pudo iniciar sesión con biometría. Usa tu contraseña.',
      );
      setServerError(msg);
      if (msg.toLowerCase().includes('no está autorizado')) {
        await authStorage.deleteBiometricCredential();
        setBiometricCred(null);
      }
    } finally {
      setBiometricLoading(false);
    }
  };

  return (
    <SafeAreaView className="flex-1 bg-slate-50">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerClassName="flex-grow justify-center px-5 py-8"
          keyboardShouldPersistTaps="handled"
        >
          <View className="mb-8 items-center">
            <View className="mb-4 h-16 w-16 items-center justify-center rounded-2xl bg-primary shadow-md">
              <Bike size={34} color="#FFFFFF" />
            </View>
            <Text className="text-2xl font-extrabold text-slate-900">CrediMoto</Text>
            <Text className="mt-1 text-center text-sm text-slate-500">
              Inversiones Danger 3000 C.A · Portal de Clientes
            </Text>
          </View>

          <Card className="gap-4 p-6">
            <View>
              <Text className="text-lg font-bold text-slate-900">Iniciar sesión</Text>
              <Text className="mt-0.5 text-xs text-slate-500">
                Usa tu cédula, nombre de usuario o correo electrónico.
              </Text>
            </View>

            {serverError ? (
              <View className="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5">
                <Text className="text-xs font-medium text-red-700">{serverError}</Text>
              </View>
            ) : null}

            <Controller
              control={control}
              name="login"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Cédula, usuario o correo"
                  placeholder="Ej: 20123456 o juanperez"
                  autoCapitalize="none"
                  autoCorrect={false}
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.login?.message}
                  leftIcon={<User size={18} color="#64748B" />}
                />
              )}
            />

            <Controller
              control={control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Contraseña"
                  placeholder="Tu contraseña"
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password?.message}
                  leftIcon={<Lock size={18} color="#64748B" />}
                  rightElement={
                    <Pressable onPress={() => setShowPassword((prev) => !prev)} hitSlop={8}>
                      {showPassword ? (
                        <EyeOff size={18} color="#64748B" />
                      ) : (
                        <Eye size={18} color="#64748B" />
                      )}
                    </Pressable>
                  }
                />
              )}
            />

            <Button
              label="Ingresar"
              loading={isSubmitting}
              onPress={() => void handleSubmit(onSubmit)()}
              className="mt-2"
            />

            {biometricCred ? (
              <View className="gap-2.5 rounded-2xl border border-blue-200 bg-blue-50/80 p-3.5">
                <View className="flex-row items-center gap-2.5">
                  <View className="h-9 w-9 items-center justify-center rounded-xl bg-blue-100">
                    <ShieldCheck size={20} color="#2563EB" />
                  </View>
                  <View className="flex-1">
                    <Text className="text-xs font-bold text-blue-900">
                      Acceso biométrico configurado
                    </Text>
                    <Text className="text-xs text-blue-700" numberOfLines={1}>
                      {biometricCred.clienteNombre} · Dispositivo autorizado
                    </Text>
                  </View>
                </View>
                <Button
                  loading={biometricLoading}
                  onPress={() => void handleBiometricUnlock()}
                >
                  <Fingerprint size={18} color="#FFFFFF" />
                  <Text className="text-sm font-bold text-white">
                    Ingresar con huella / Face ID
                  </Text>
                </Button>
              </View>
            ) : null}

            <Button
              label="¿No tienes cuenta? Regístrate aquí"
              variant="outline"
              onPress={() =>
                router.replace(
                  redirect
                    ? { pathname: '/(auth)/register', params: { redirect } }
                    : '/(auth)/register',
                )
              }
            />

            <Button
              label="Seguir viendo la tienda"
              variant="ghost"
              onPress={() => router.replace('/(tabs)')}
            />
          </Card>

          <Text className="mt-6 text-center text-xs text-slate-400">
            Si te registraron en tienda, tu contraseña inicial es tu número de cédula.
          </Text>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
