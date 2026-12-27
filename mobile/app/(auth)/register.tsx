import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import * as Device from 'expo-device';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { ArrowLeft, CheckSquare, Eye, EyeOff, Square } from 'lucide-react-native';
import { Controller, useForm } from 'react-hook-form';
import {
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { z } from 'zod';
import { EstadoSelect } from '@/components/EstadoSelect';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, type SelectOption } from '@/components/ui/select';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { LEGAL_URLS, openLegalUrl } from '@/lib/legal';
import { cn } from '@/lib/utils';
import * as clienteApi from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';
import { useAppTheme } from '@/store/themeStore';

const DOC_TYPES: readonly SelectOption<'V' | 'E' | 'J' | 'P' | 'CI'>[] = [
  { value: 'V', label: 'V · Venezolano', description: 'Cédula de identidad venezolana' },
  { value: 'E', label: 'E · Extranjero', description: 'Cédula de extranjero residente' },
  { value: 'J', label: 'J · Jurídico (RIF)', description: 'Persona jurídica / empresa' },
  { value: 'P', label: 'P · Pasaporte', description: 'Documento de viaje internacional' },
  { value: 'CI', label: 'CI · Cédula', description: 'Formato genérico de cédula' },
];

const registerSchema = z
  .object({
    nombre: z.string().trim().min(2, 'Nombre requerido'),
    apellido: z.string().trim().min(2, 'Apellido requerido'),
    tipo_documento: z.enum(['CI', 'V', 'E', 'J', 'P']),
    documento: z.string().trim().min(5, 'Ingresa tu número de documento'),
    telefono: z.string().trim().min(7, 'Teléfono válido requerido'),
    email: z.string().trim().email('Correo inválido'),
    estado_id: z.number().int().positive('Selecciona tu estado'),
    ciudad: z.string().optional(),
    direccion: z.string().optional(),
    password: z.string().min(8, 'Mínimo 8 caracteres'),
    password_confirmation: z.string().min(8, 'Confirma tu contraseña'),
    accept_terms: z.boolean().refine((v) => v === true, {
      message: 'Debes aceptar la Política de Privacidad y los Términos de Uso.',
    }),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Las contraseñas no coinciden',
    path: ['password_confirmation'],
  });

type RegisterForm = z.infer<typeof registerSchema>;

export default function RegisterScreen() {
  const router = useRouter();
  const theme = useAppTheme();
  const { redirect } = useLocalSearchParams<{ redirect?: string }>();
  const setSessionFromLogin = useAuthStore((s) => s.setSessionFromLogin);

  const [showPassword, setShowPassword] = React.useState(false);
  const [serverError, setServerError] = React.useState<string | null>(null);

  const {
    control,
    handleSubmit,
    setValue,
    watch,
    formState: { errors, isSubmitting },
  } = useForm<RegisterForm>({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      nombre: '',
      apellido: '',
      tipo_documento: 'V',
      documento: '',
      telefono: '',
      email: '',
      estado_id: 0,
      ciudad: '',
      direccion: '',
      password: '',
      password_confirmation: '',
      accept_terms: false,
    },
  });

  const tipoDoc = watch('tipo_documento');

  const onSubmit = async (values: RegisterForm) => {
    setServerError(null);
    try {
      const { accept_terms: _acceptTerms, ...registerPayload } = values;
      const data = await clienteApi.register({
        ...registerPayload,
        device_name: Device.modelName ?? `CrediMoto ${Platform.OS}`,
      });
      await setSessionFromLogin(data);
      if (redirect && redirect.startsWith('/')) {
        router.replace(redirect as never);
      } else {
        router.replace('/(tabs)');
      }
    } catch (error) {
      setServerError(extractApiError(error, 'No se pudo completar el registro.'));
    }
  };

  return (
    <SafeAreaView className="flex-1 bg-background">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerClassName="gap-4 px-5 py-5"
          keyboardShouldPersistTaps="handled"
        >
          <Pressable
            onPress={() => router.replace('/(tabs)')}
            className="flex-row items-center gap-1.5 self-start rounded-full border border-border bg-card px-3.5 py-2"
          >
            <ArrowLeft size={16} color={theme.foreground} />
            <Text className="text-xs font-semibold text-foreground">Volver a la Tienda</Text>
          </Pressable>

          <Card className="gap-4 p-5">
            <View>
              <Text className="text-lg font-bold text-foreground">Crear cuenta</Text>
              <Text className="mt-0.5 text-xs text-muted-foreground">
                Completa tus datos para solicitar tu financiamiento y seguir tus cuotas.
              </Text>
            </View>

            {serverError ? (
              <View className="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5">
                <Text className="text-xs font-medium text-red-700">{serverError}</Text>
              </View>
            ) : null}

            <View className="flex-row gap-3">
              <View className="flex-1">
                <Controller
                  control={control}
                  name="nombre"
                  render={({ field: { onChange, onBlur, value } }) => (
                    <Input
                      label="Nombre"
                      placeholder="Juan"
                      value={value}
                      onChangeText={onChange}
                      onBlur={onBlur}
                      error={errors.nombre?.message}
                    />
                  )}
                />
              </View>
              <View className="flex-1">
                <Controller
                  control={control}
                  name="apellido"
                  render={({ field: { onChange, onBlur, value } }) => (
                    <Input
                      label="Apellido"
                      placeholder="Pérez"
                      value={value}
                      onChangeText={onChange}
                      onBlur={onBlur}
                      error={errors.apellido?.message}
                    />
                  )}
                />
              </View>
            </View>

            {/* Grouped Document Type (Radix Select) + Document Number Input */}
            <View className="gap-1.5">
              <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                Documento de identidad
              </Text>
              <View
                className={cn(
                  'flex-row items-center overflow-hidden rounded-xl border bg-card',
                  errors.documento ? 'border-red-500' : 'border-input',
                )}
              >
                <Select
                  compact
                  title="Tipo de documento"
                  value={tipoDoc}
                  onValueChange={(val) => setValue('tipo_documento', val)}
                  options={DOC_TYPES}
                  triggerClassName="border-r border-border bg-background min-w-[74px]"
                />
                <Controller
                  control={control}
                  name="documento"
                  render={({ field: { onChange, onBlur, value } }) => (
                    <TextInput
                      className="flex-1 px-3.5 py-3 text-sm text-foreground"
                      placeholder="20123456"
                      placeholderTextColor={theme.mutedForeground}
                      keyboardType="default"
                      autoCapitalize="characters"
                      value={value}
                      onChangeText={onChange}
                      onBlur={onBlur}
                    />
                  )}
                />
              </View>
              {errors.documento?.message ? (
                <Text className="text-xs font-medium text-red-600">
                  {errors.documento.message}
                </Text>
              ) : null}
            </View>

            <Controller
              control={control}
              name="telefono"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Teléfono WhatsApp"
                  placeholder="04121234567"
                  keyboardType="phone-pad"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.telefono?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="email"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Correo electrónico"
                  placeholder="correo@ejemplo.com"
                  keyboardType="email-address"
                  autoCapitalize="none"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.email?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="estado_id"
              render={({ field: { onChange, value } }) => (
                <EstadoSelect
                  value={value || null}
                  onChange={(id) => onChange(id ?? 0)}
                  error={errors.estado_id?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="ciudad"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Ciudad (opcional)"
                  placeholder="Ej: Caracas, Valencia, Maracaibo"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                />
              )}
            />

            <Controller
              control={control}
              name="direccion"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Dirección (opcional)"
                  placeholder="Sector, calle, edificio"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                />
              )}
            />

            <Controller
              control={control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Contraseña"
                  placeholder="Mínimo 8 caracteres"
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password?.message}
                  rightElement={
                    <Pressable onPress={() => setShowPassword((prev) => !prev)} hitSlop={8}>
                      {showPassword ? (
                        <EyeOff size={18} color={theme.mutedForeground} />
                      ) : (
                        <Eye size={18} color={theme.mutedForeground} />
                      )}
                    </Pressable>
                  }
                />
              )}
            />

            <Controller
              control={control}
              name="password_confirmation"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Confirmar contraseña"
                  placeholder="Repite tu contraseña"
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password_confirmation?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="accept_terms"
              render={({ field: { onChange, value } }) => (
                <View className="gap-1">
                  <View className="flex-row items-start gap-2.5">
                    <Pressable
                      onPress={() => onChange(!value)}
                      hitSlop={8}
                      accessibilityRole="checkbox"
                      accessibilityState={{ checked: value }}
                      className="mt-0.5"
                    >
                      {value ? (
                        <CheckSquare size={20} color={theme.primaryText} />
                      ) : (
                        <Square size={20} color={theme.mutedForeground} />
                      )}
                    </Pressable>
                    <Text className="flex-1 text-xs leading-5 text-muted-foreground">
                      Acepto la{' '}
                      <Text
                        className="font-semibold text-primary-text underline"
                        onPress={() => void openLegalUrl(LEGAL_URLS.privacyPolicy)}
                      >
                        Política de Privacidad
                      </Text>{' '}
                      y los{' '}
                      <Text
                        className="font-semibold text-primary-text underline"
                        onPress={() => void openLegalUrl(LEGAL_URLS.terms)}
                      >
                        Términos y Condiciones
                      </Text>{' '}
                      de CrediMoto Clientes.
                    </Text>
                  </View>
                  {errors.accept_terms?.message ? (
                    <Text className="text-xs font-medium text-red-600">
                      {errors.accept_terms.message}
                    </Text>
                  ) : null}
                </View>
              )}
            />

            <Button
              label="Crear mi cuenta"
              loading={isSubmitting}
              onPress={() => void handleSubmit(onSubmit)()}
              className="mt-1"
            />

            <Button
              label="Ya tengo cuenta · Iniciar sesión"
              variant="ghost"
              onPress={() =>
                router.replace(
                  redirect
                    ? { pathname: '/(auth)/login', params: { redirect } }
                    : '/(auth)/login',
                )
              }
            />
          </Card>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
