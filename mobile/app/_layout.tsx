import '../global.css';
import * as React from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { PortalHost } from '@rn-primitives/portal';
import { Stack, useRouter, useSegments } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { LoadingView } from '@/components/ui/empty-state';
import { registerDeviceForPushNotifications } from '@/lib/push';
import { useAuthStore } from '@/store/authStore';

export const unstable_settings = {
  anchor: '(tabs)',
};

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 60 * 1000,
      gcTime: 24 * 60 * 60 * 1000,
      retry: 1,
    },
  },
});

function AuthNavigationGuard() {
  const router = useRouter();
  const segments = useSegments();
  const { token, mustChangePassword, isHydrated, hydrate, setPushToken } = useAuthStore();

  React.useEffect(() => {
    void hydrate();
  }, [hydrate]);

  React.useEffect(() => {
    if (!isHydrated) {
      return;
    }

    const inAuthGroup = segments[0] === '(auth)';
    const inChangePassword = inAuthGroup && (segments as string[])[1] === 'change-password';

    if (token && mustChangePassword && !inChangePassword) {
      router.replace('/(auth)/change-password');
      return;
    }

    if (token && !mustChangePassword && inChangePassword) {
      router.replace('/(tabs)');
    }
  }, [isHydrated, token, mustChangePassword, segments, router]);

  React.useEffect(() => {
    if (!token || mustChangePassword) {
      return;
    }
    void registerDeviceForPushNotifications().then((pushToken) => {
      if (pushToken) {
        setPushToken(pushToken);
      }
    });
  }, [token, mustChangePassword, setPushToken]);

  if (!isHydrated) {
    return <LoadingView label="Iniciando CrediMoto..." />;
  }

  return (
    <Stack screenOptions={{ headerShown: false }}>
      <Stack.Screen name="(tabs)" />
      <Stack.Screen name="(auth)" />
      <Stack.Screen
        name="moto/[id]"
        options={{
          headerShown: true,
          title: 'Detalle y Financiamiento',
          headerTintColor: '#0F172A',
          headerStyle: { backgroundColor: '#FFFFFF' },
        }}
      />
      <Stack.Screen
        name="contratos/[id]"
        options={{
          headerShown: true,
          title: 'Detalle del Contrato',
          headerTintColor: '#0F172A',
          headerStyle: { backgroundColor: '#FFFFFF' },
        }}
      />
      <Stack.Screen
        name="pagos"
        options={{
          headerShown: true,
          title: 'Historial de Pagos',
          headerTintColor: '#0F172A',
          headerStyle: { backgroundColor: '#FFFFFF' },
        }}
      />
      <Stack.Screen
        name="notificaciones"
        options={{
          headerShown: true,
          title: 'Notificaciones',
          headerTintColor: '#0F172A',
          headerStyle: { backgroundColor: '#FFFFFF' },
        }}
      />
    </Stack>
  );
}

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <QueryClientProvider client={queryClient}>
        <StatusBar style="dark" />
        <AuthNavigationGuard />
        <PortalHost />
      </QueryClientProvider>
    </SafeAreaProvider>
  );
}
