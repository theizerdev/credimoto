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

  const filtered = React.useMemo(() => {
    const term = query.trim().toLowerCase();
    if (!term) {
      return estados;
    }
    return estados.filter(
      (item) =>
        item.nombre.toLowerCase().includes(term) ||
        (item.capital && item.capital.toLowerCase().includes(term)),
    );
  }, [estados, query]);

  return (
    <View className="gap-1.5">
      {label ? (
        <Text className="text-xs font-semibold uppercase tracking-wide text-slate-600">
          {label}
        </Text>
      ) : null}

      <Pressable
        onPress={() => setOpen(true)}
        className={cn(
          'flex-row items-center justify-between rounded-xl border bg-white px-3.5 py-3',
          error ? 'border-red-500' : 'border-input',
        )}
      >
        <View className="flex-1 flex-row items-center gap-2">
          <MapPin size={16} color={selected ? '#7367F0' : '#8A8D9E'} />
          <Text
            className={cn(
              'text-sm',
              selected ? 'font-medium text-foreground' : 'text-slate-400',
            )}
            numberOfLines={1}
          >
            {selected ? selected.nombre : placeholder}
          </Text>
        </View>
        {isLoading ? (
          <ActivityIndicator size="small" color="#7367F0" />
        ) : (
          <ChevronDown size={18} color="#676A7B" />
        )}
      </Pressable>

      {error ? <Text className="text-xs font-medium text-red-600">{error}</Text> : null}

      <Modal
        visible={open}
        animationType="slide"
        transparent
        onRequestClose={() => setOpen(false)}
      >
        <View className="flex-1 justify-end bg-black/40">
          <SafeAreaView className="max-h-[80%] rounded-t-3xl bg-white">
            <View className="flex-row items-center justify-between border-b border-slate-100 px-5 py-4">
              <Text className="text-base font-bold text-foreground">
                Estados de Venezuela
              </Text>
              <Pressable
                onPress={() => {
                  setOpen(false);
                  setQuery('');
                }}
                hitSlop={10}
                className="rounded-full bg-slate-100 p-1.5"
              >
                <X size={18} color="#475569" />
              </Pressable>
            </View>

            <View className="px-5 py-3">
              <View className="flex-row items-center gap-2 rounded-xl border border-input bg-background px-3 py-2.5">
                <Search size={16} color="#676A7B" />
                <TextInput
                  value={query}
                  onChangeText={setQuery}
                  placeholder="Buscar estado o capital..."
                  placeholderTextColor="#8A8D9E"
                  className="flex-1 text-sm text-foreground"
                />
                {query.length > 0 ? (
                  <Pressable onPress={() => setQuery('')} hitSlop={8}>
                    <X size={15} color="#676A7B" />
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
                  <Text className="text-sm text-slate-500">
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
                      isSelected ? 'bg-[#EEEDFD]' : 'bg-white',
                    )}
                  >
                    <View className="flex-1">
                      <Text
                        className={cn(
                          'text-sm',
                          isSelected ? 'font-bold text-primary' : 'font-medium text-foreground',
                        )}
                      >
                        {item.nombre}
                      </Text>
                      {item.capital ? (
                        <Text className="text-xs text-slate-500">Capital: {item.capital}</Text>
                      ) : null}
                    </View>
                    {isSelected ? <Check size={18} color="#7367F0" /> : null}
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
