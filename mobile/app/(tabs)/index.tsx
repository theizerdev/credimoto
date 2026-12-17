import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { useRouter } from 'expo-router';
import { Bike, MapPin, Search, SlidersHorizontal, TrendingUp } from 'lucide-react-native';
import { Image, Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { EmptyState, ErrorView, LoadingView } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Text } from '@/components/ui/text';
import { extractApiError } from '@/lib/api';
import { cn, formatBs, formatUsd } from '@/lib/utils';
import { getCatalogo } from '@/services/clienteApi';
import { useAuthStore } from '@/store/authStore';

export default function CatalogoScreen() {
  const router = useRouter();
  const token = useAuthStore((s) => s.token);

  const [searchText, setSearchText] = React.useState('');
  const [debouncedQuery, setDebouncedQuery] = React.useState('');
  const [selectedMarca, setSelectedMarca] = React.useState<string>('');
  const [selectedTipo, setSelectedTipo] = React.useState<string>('');
  const [sort, setSort] = React.useState<'recientes' | 'precio_asc' | 'precio_desc'>('recientes');

  React.useEffect(() => {
    const timer = setTimeout(() => {
      setDebouncedQuery(searchText.trim());
    }, 300);
    return () => clearTimeout(timer);
  }, [searchText]);

  const { data, isLoading, isRefetching, error, refetch } = useQuery({
    queryKey: ['cliente-catalogo', debouncedQuery, selectedMarca, selectedTipo, sort],
    queryFn: () =>
      getCatalogo({
        q: debouncedQuery || undefined,
        marca: selectedMarca || undefined,
        tipo: selectedTipo || undefined,
        sort,
      }),
  });

  const marcas = data?.facets?.marcas ?? [];
  const tipos = data?.facets?.tipos ?? [];

  return (
    <SafeAreaView className="flex-1 bg-background">
      <ScrollView
        contentContainerClassName="gap-4 px-4 pb-8 pt-3"
        keyboardShouldPersistTaps="handled"
        refreshControl={
          <RefreshControl refreshing={isRefetching} onRefresh={() => void refetch()} />
        }
      >
        {/* Storefront Header */}
        <View className="flex-row items-center justify-between gap-3">
          <View className="flex-1 flex-row items-center gap-2.5">
            <Image
              source={require('@/assets/icon.png')}
              className="h-10 w-10 rounded-xl bg-black"
              resizeMode="contain"
            />
            <View className="flex-1">
              <Text className="text-lg font-extrabold text-foreground" numberOfLines={1}>
                Catálogo de Motos
              </Text>
              <Text className="text-xs text-muted-foreground" numberOfLines={1}>
                Inversiones Danger 3000 C.A.
              </Text>
            </View>
          </View>
          {!token ? (
            <Pressable
              onPress={() => router.push('/(auth)/login')}
              className="rounded-xl border border-primary bg-accent px-3 py-2"
            >
              <Text className="text-xs font-bold text-primary">Ingresar</Text>
            </Pressable>
          ) : null}
        </View>

        {data?.tasa_bcv ? (
          <View className="flex-row items-center justify-between rounded-xl bg-[#EEEDFD] px-3.5 py-2">
            <View className="flex-row items-center gap-2">
              <TrendingUp size={15} color="#7367F0" />
              <Text className="text-xs font-semibold text-[#3B4056]">
                Tasa BCV: {Number(data.tasa_bcv.usd_rate).toFixed(2)} Bs/USD
              </Text>
            </View>
            <Text className="text-[11px] font-medium text-[#7367F0]">
              {data.meta.total} disponible(s)
            </Text>
          </View>
        ) : null}

        {/* Search */}
        <Input
          placeholder="Buscar por marca, modelo, cilindrada o color..."
          value={searchText}
          onChangeText={setSearchText}
          leftIcon={<Search size={18} color="#676A7B" />}
        />

        {/* Brand Chips */}
        {marcas.length > 0 ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false}>
            <View className="flex-row gap-2">
              <Pressable
                onPress={() => setSelectedMarca('')}
                className={cn(
                  'rounded-full border px-3.5 py-1.5',
                  selectedMarca === '' ? 'border-primary bg-primary' : 'border-border bg-white',
                )}
              >
                <Text
                  className={cn(
                    'text-xs font-semibold',
                    selectedMarca === '' ? 'text-white' : 'text-foreground',
                  )}
                >
                  Todas
                </Text>
              </Pressable>
              {marcas.map((marca) => {
                const active = selectedMarca === marca;
                return (
                  <Pressable
                    key={marca}
                    onPress={() => setSelectedMarca(active ? '' : marca)}
                    className={cn(
                      'rounded-full border px-3.5 py-1.5',
                      active ? 'border-primary bg-primary' : 'border-border bg-white',
                    )}
                  >
                    <Text
                      className={cn(
                        'text-xs font-semibold',
                        active ? 'text-white' : 'text-foreground',
                      )}
                    >
                      {marca}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </ScrollView>
        ) : null}

        {/* Type & Sort Pills */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          <View className="flex-row items-center gap-2">
            <SlidersHorizontal size={14} color="#676A7B" />
            {[
              { key: 'recientes', label: 'Recientes' },
              { key: 'precio_asc', label: 'Menor precio' },
              { key: 'precio_desc', label: 'Mayor precio' },
            ].map((item) => {
              const active = sort === item.key;
              return (
                <Pressable
                  key={item.key}
                  onPress={() => setSort(item.key as typeof sort)}
                  className={cn(
                    'rounded-lg border px-2.5 py-1',
                    active ? 'border-primary bg-accent' : 'border-border bg-white',
                  )}
                >
                  <Text
                    className={cn(
                      'text-[11px] font-semibold',
                      active ? 'text-primary' : 'text-slate-600',
                    )}
                  >
                    {item.label}
                  </Text>
                </Pressable>
              );
            })}
            {tipos.map((tipo) => {
              const active = selectedTipo === tipo;
              return (
                <Pressable
                  key={tipo}
                  onPress={() => setSelectedTipo(active ? '' : tipo)}
                  className={cn(
                    'rounded-lg border px-2.5 py-1',
                    active ? 'border-slate-900 bg-[#282A42]' : 'border-border bg-white',
                  )}
                >
                  <Text
                    className={cn(
                      'text-[11px] font-semibold',
                      active ? 'text-white' : 'text-slate-600',
                    )}
                  >
                    {tipo}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </ScrollView>

        {/* Results */}
        {isLoading ? (
          <LoadingView label="Cargando motocicletas disponibles..." />
        ) : error ? (
          <ErrorView
            message={extractApiError(error, 'No se pudo cargar el catálogo.')}
            onRetry={() => void refetch()}
          />
        ) : !data || data.data.length === 0 ? (
          <EmptyState
            title="No encontramos motocicletas"
            description="Prueba cambiando la búsqueda o los filtros seleccionados."
            icon={<Bike size={38} color="#8A8D9E" />}
          />
        ) : (
          <View className="gap-3.5">
            {data.data.map((moto) => (
              <Pressable
                key={moto.id}
                onPress={() => router.push(`/moto/${moto.id}`)}
              >
                <Card className="overflow-hidden p-0">
                  {moto.foto_principal_url ? (
                    <Image
                      source={{ uri: moto.foto_principal_url }}
                      className="h-44 w-full bg-slate-100"
                      resizeMode="cover"
                    />
                  ) : (
                    <View className="h-36 w-full items-center justify-center bg-slate-100">
                      <Bike size={48} color="#676A7B" />
                      <Text className="mt-1 text-xs text-muted-foreground">Sin foto disponible</Text>
                    </View>
                  )}

                  <View className="gap-2 p-4">
                    <View className="flex-row items-start justify-between gap-2">
                      <View className="flex-1">
                        <Text className="text-base font-extrabold text-foreground">
                          {moto.titulo}
                        </Text>
                        <Text className="text-xs text-muted-foreground">
                          {[moto.cilindrada, moto.tipo, moto.color].filter(Boolean).join(' · ')}
                        </Text>
                      </View>
                      <Badge
                        label={moto.condicion === 'usado' ? 'Usada' : 'Nueva'}
                        variant={moto.condicion === 'usado' ? 'warning' : 'success'}
                      />
                    </View>

                    <View className="flex-row items-end justify-between pt-1">
                      <View>
                        <Text className="text-xs text-muted-foreground">Precio contado</Text>
                        <Text className="text-xl font-extrabold text-primary">
                          {formatUsd(moto.precio_venta_usd)}
                        </Text>
                        <Text className="text-[11px] text-muted-foreground">
                          {formatBs(moto.precio_venta_bs)}
                        </Text>
                      </View>

                      <View className="items-end">
                        <View className="rounded-lg bg-emerald-50 px-2.5 py-1">
                          <Text className="text-xs font-bold text-emerald-700">
                            Desde {formatUsd(moto.cuota_semanal_desde_usd)}/sem
                          </Text>
                        </View>
                        {moto.sucursal ? (
                          <View className="mt-1.5 flex-row items-center gap-1">
                            <MapPin size={12} color="#676A7B" />
                            <Text className="text-[11px] text-muted-foreground">
                              {moto.sucursal.nombre}
                            </Text>
                          </View>
                        ) : null}
                      </View>
                    </View>
                  </View>
                </Card>
              </Pressable>
            ))}
          </View>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}
