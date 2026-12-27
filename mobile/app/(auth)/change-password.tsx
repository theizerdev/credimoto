import * as React from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { ShieldCheck } from 'lucide-react-native';
import { Controller, useForm } from 'react-hook-form';
import { KeyboardAvoidingView, Platform, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { z } from 'zod';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import * as clienteApi from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';

const passwordSchema = z
  .object({
    current_password: z.string().min(1, 'Ingresa tu contraseña actual'),
    password: z.string().min(8, 'La nueva contraseña debe tener al menos 8 caracteres'),
    password_confirmation: z.string().min(8, 'Confirma la nueva contraseña'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Las contraseñas no coinciden',
    path: ['password_confirmation'],
  });

type PasswordForm = z.infer<typeof passwordSchema>;

export default function ChangePasswordRequiredScreen() {
  const { markPasswordChanged, logout, user } = useAuthStore();
  const [serverError, setServerError] = React.useState<string | null>(null);

  const {
    control,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<PasswordForm>({
    resolver: zodResolver(passwordSchema),
    defaultValues: {
      current_password: '',
      password: '',
      password_confirmation: '',
    },
  });

  const onSubmit = async (values: PasswordForm) => {
    setServerError(null);
    try {
      await clienteApi.changePassword(values);
      await markPasswordChanged();
    } catch (error) {
      setServerError(extractApiError(error, 'No se pudo actualizar la contraseña.'));
    }
  };

  return (
    <SafeAreaView className="flex-1 bg-background">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView contentContainerClassName="flex-grow justify-center px-5 py-8">
          <View className="mb-6 items-center">
            <View className="mb-3 h-14 w-14 items-center justify-center rounded-2xl bg-amber-100">
              <ShieldCheck size={30} color="#D97706" />
            </View>
            <Text className="text-center text-xl font-bold text-foreground">
              Actualiza tu contraseña
            </Text>
            <Text className="mt-1 text-center text-sm text-muted-foreground">
              Hola {user?.name ?? 'cliente'}, por tu seguridad cambia tu contraseña inicial antes de continuar.
            </Text>
          </View>

          <Card className="gap-4 p-5">
            {serverError ? (
              <View className="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5">
                <Text className="text-xs font-medium text-red-700">{serverError}</Text>
              </View>
            ) : null}

            <Controller
              control={control}
              name="current_password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Contraseña actual (cédula inicial)"
                  placeholder="••••••••"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.current_password?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="password"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Nueva contraseña"
                  placeholder="Mínimo 8 caracteres"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password?.message}
                />
              )}
            />

            <Controller
              control={control}
              name="password_confirmation"
              render={({ field: { onChange, onBlur, value } }) => (
                <Input
                  label="Confirmar nueva contraseña"
                  placeholder="Repite la nueva contraseña"
                  secureTextEntry
                  value={value}
                  onChangeText={onChange}
                  onBlur={onBlur}
                  error={errors.password_confirmation?.message}
                />
              )}
            />

            <Button
              label="Guardar y continuar"
              loading={isSubmitting}
              onPress={() => void handleSubmit(onSubmit)()}
              className="mt-1"
            />

            <Button
              label="Cerrar sesión"
              variant="ghost"
              onPress={() => void logout()}
            />
          </Card>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
