import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Check, ChevronDown, MapPin, Search, X } from 'lucide-react-native';
import {
  ActivityIndicator,
  FlatList,
  Modal,
  Pressable,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';
import { getEstados } from '@/services/clienteApi';
import { useAppTheme } from '@/store/themeStore';
import type { EstadoItem } from '@/types/api';

interface EstadoSelectProps {
  label?: string;
  value: number | null | undefined;
  onChange: (estadoId: number | null, estado?: EstadoItem) => void;
  placeholder?: string;
  error?: string;
}

export function EstadoSelect({
  label = 'Estado (Venezuela)',
  value,
  onChange,
  placeholder = 'Selecciona tu estado',
  error,
}: EstadoSelectProps) {
  const theme = useAppTheme();
  const [open, setOpen] = React.useState(false);
  const [query, setQuery] = React.useState('');

  const { data: estados = [], isLoading } = useQuery({
    queryKey: ['cliente-estados'],
    queryFn: getEstados,
    staleTime: 24 * 60 * 60 * 1000,
  });

  const selected = React.useMemo(
    () => estados.find((item) => item.id === value) ?? null,
    [estados, value],
  );

  const formatEstadoLabel = (item: EstadoItem) =>
    item.codigo === 'VE-X' ? `${item.nombre} (Vargas)` : item.nombre;

  const filtered = React.useMemo(() => {
    const term = query.trim().toLowerCase();
    if (!term) {
      return estados;
    }
    return estados.filter(
      (item) =>
        item.nombre.toLowerCase().includes(term) ||
        (item.capital && item.capital.toLowerCase().includes(term)) ||
        (item.codigo === 'VE-X' && 'vargas'.includes(term)),
    );
  }, [estados, query]);

  return (
    <View className="gap-1.5">
      {label ? (
        <Text className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
          {label}
        </Text>
      ) : null}

      <Pressable
        onPress={() => setOpen(true)}
        className={cn(
          'flex-row items-center justify-between rounded-xl border bg-card px-3.5 py-3',
          error ? 'border-red-500' : 'border-input',
        )}
      >
        <View className="flex-1 flex-row items-center gap-2">
          <MapPin size={16} color={selected ? theme.primaryText : theme.mutedForeground} />
          <Text
            className={cn(
              'text-sm',
              selected ? 'font-medium text-foreground' : 'text-muted-foreground',
            )}
            numberOfLines={1}
          >
            {selected ? formatEstadoLabel(selected) : placeholder}
          </Text>
        </View>
        {isLoading ? (
          <ActivityIndicator size="small" color={theme.primaryText} />
        ) : (
          <ChevronDown size={18} color={theme.mutedForeground} />
        )}
      </Pressable>

      {error ? <Text className="text-xs font-medium text-red-600">{error}</Text> : null}

      <Modal
        visible={open}
        animationType="slide"
        transparent
        onRequestClose={() => setOpen(false)}
      >
        <View className="flex-1 justify-end bg-black/40" style={theme.cssVars}>
          <SafeAreaView className="max-h-[80%] rounded-t-3xl bg-card">
            <View className="flex-row items-center justify-between border-b border-border px-5 py-4">
              <Text className="text-base font-bold text-foreground">
                Estados de Venezuela
              </Text>
              <Pressable
                onPress={() => {
                  setOpen(false);
                  setQuery('');
                }}
                hitSlop={10}
                className="rounded-full bg-muted p-1.5"
              >
                <X size={18} color={theme.mutedForeground} />
              </Pressable>
            </View>

            <View className="px-5 py-3">
              <View className="flex-row items-center gap-2 rounded-xl border border-input bg-background px-3 py-2.5">
                <Search size={16} color={theme.mutedForeground} />
                <TextInput
                  value={query}
                  onChangeText={setQuery}
                  placeholder="Buscar estado o capital..."
                  placeholderTextColor={theme.mutedForeground}
                  className="flex-1 text-sm text-foreground"
                />
                {query.length > 0 ? (
                  <Pressable onPress={() => setQuery('')} hitSlop={8}>
                    <X size={15} color={theme.mutedForeground} />
                  </Pressable>
                ) : null}
              </View>
            </View>

            <FlatList
              data={filtered}
              keyExtractor={(item) => String(item.id)}
              keyboardShouldPersistTaps="handled"
              contentContainerStyle={{ paddingHorizontal: 16, paddingBottom: 24 }}
              ListEmptyComponent={
                <View className="items-center py-8">
                  <Text className="text-sm text-muted-foreground">
                    {isLoading ? 'Cargando estados...' : 'No se encontraron estados'}
                  </Text>
                </View>
              }
              renderItem={({ item }) => {
                const isSelected = item.id === value;
                return (
                  <Pressable
                    onPress={() => {
                      onChange(item.id, item);
                      setOpen(false);
                      setQuery('');
                    }}
                    className={cn(
                      'mb-1.5 flex-row items-center justify-between rounded-xl px-3.5 py-3',
                      isSelected ? 'bg-primary-label' : 'bg-card',
                    )}
                  >
                    <View className="flex-1">
                      <Text
                        className={cn(
                          'text-sm',
                          isSelected ? 'font-bold text-primary-text' : 'font-medium text-foreground',
                        )}
                      >
                        {formatEstadoLabel(item)}
                      </Text>
                      {item.capital ? (
                        <Text className="text-xs text-muted-foreground">Capital: {item.capital}</Text>
                      ) : null}
                    </View>
                    {isSelected ? <Check size={18} color={theme.primaryText} /> : null}
                  </Pressable>
                );
              }}
            />
          </SafeAreaView>
        </View>
      </Modal>
    </View>
  );
}
