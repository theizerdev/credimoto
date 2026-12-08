import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import * as Device from 'expo-device';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Bike, Eye, EyeOff } from 'lucide-react-native';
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
import { EstadoSelect } from '@/components/EstadoSelect';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn } from '@/lib/utils';
import * as clienteApi from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';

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
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Las contraseñas no coinciden',
    path: ['password_confirmation'],
  });

type RegisterForm = z.infer<typeof registerSchema>;

export default function RegisterScreen() {
  const router = useRouter();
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
      tipo_documento: 'CI',
      documento: '',
      telefono: '',
      email: '',
      estado_id: 0,
      ciudad: '',
      direccion: '',
      password: '',
      password_confirmation: '',
    },
  });

  const tipoDoc = watch('tipo_documento');

  const onSubmit = async (values: RegisterForm) => {
    setServerError(null);
    try {
      const data = await clienteApi.register({
        ...values,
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
    <SafeAreaView className="flex-1 bg-slate-50">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerClassName="gap-4 px-5 py-6"
          keyboardShouldPersistTaps="handled"
        >
          <View className="items-center">
            <View className="mb-3 h-14 w-14 items-center justify-center rounded-2xl bg-primary">
              <Bike size={28} color="#FFFFFF" />
            </View>
            <Text className="text-xl font-extrabold text-slate-900">Crear Cuenta</Text>
            <Text className="mt-0.5 text-center text-xs text-slate-500">
              Regístrate para concretar tu financiamiento y seguir tus cuotas
            </Text>
          </View>

          <Card className="gap-3.5 p-5">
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

            <View className="gap-1.5">
              <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                Tipo de documento
              </Text>
              <View className="flex-row gap-2">
                {(['CI', 'V', 'E', 'J', 'P'] as const).map((tipo) => (
                  <Pressable
                    key={tipo}
                    onPress={() => setValue('tipo_documento', tipo)}
                    className={cn(
                      'flex-1 items-center rounded-xl border py-2',
                      tipoDoc === tipo ? 'border-primary bg-primary' : 'border-border bg-white',
                    )}
                  >
                    <Text
                      className={cn(
                        'text-xs font-bold',
                        tipoDoc === tipo ? 'text-white' : 'text-foreground',
                      )}
                    >
                      {tipo}
                    </Text>
                  </Pressable>
                ))}
              </View>
            </View>

            <Controller
              control={control}
              name="documento"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Número de documento / cédula"
                  placeholder="20123456"
                  keyboardType="default"
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.documento?.message}
                />
              )}
            />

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
                        <EyeOff size={18} color="#64748B" />
                      ) : (
                        <Eye size={18} color="#64748B" />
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
