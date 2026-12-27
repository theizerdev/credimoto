import * as React from 'react';
import { useRouter } from 'expo-router';
import { LogIn, UserPlus } from 'lucide-react-native';
import { View } from 'react-native';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Text } from '@/components/ui/text';
import { useAppTheme } from '@/store/themeStore';

export function GuestPromptCard({
  title,
  description,
  redirectPath,
}: {
  title: string;
  description: string;
  redirectPath?: string;
}) {
  const router = useRouter();
  const theme = useAppTheme();

  return (
    <Card className="gap-4 p-6">
      <View className="gap-1.5">
        <Text className="text-lg font-bold text-foreground">{title}</Text>
        <Text className="text-sm text-muted-foreground">{description}</Text>
      </View>

      <View className="gap-2.5">
        <Button
          onPress={() =>
            router.push(
              redirectPath
                ? { pathname: '/(auth)/register', params: { redirect: redirectPath } }
                : '/(auth)/register',
            )
          }
        >
          <UserPlus size={18} color={theme.primaryForeground} />
          <Text className="text-sm font-bold text-primary-foreground">Crear Cuenta</Text>
        </Button>

        <Button
          variant="outline"
          onPress={() =>
            router.push(
              redirectPath
                ? { pathname: '/(auth)/login', params: { redirect: redirectPath } }
                : '/(auth)/login',
            )
          }
        >
          <LogIn size={18} color={theme.primaryText} />
          <Text className="text-sm font-semibold text-primary-text">Ya tengo cuenta</Text>
        </Button>
      </View>
    </Card>
  );
}
