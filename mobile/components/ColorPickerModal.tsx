import * as React from 'react';
import { Check, RotateCcw } from 'lucide-react-native';
import {
  PanResponder,
  Pressable,
  ScrollView,
  View,
  type GestureResponderEvent,
} from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Text } from '@/components/ui/text';
import {
  BRAND_COLOR_PRESETS,
  buildThemePalette,
  DEFAULT_PRIMARY_COLOR,
  EXTRA_COLOR_PRESETS,
  hexToHsv,
  hsvToHex,
  normalizeHex,
  type HsvColor,
} from '@/lib/theme';
import { useAppTheme } from '@/store/themeStore';

const SV_HEIGHT = 152;
const HUE_HEIGHT = 28;

interface ColorPickerModalProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  initialColor: string;
  onApply: (hex: string) => void;
  onReset: () => void;
}

function clamp01(value: number): number {
  return Math.min(1, Math.max(0, value));
}

export function ColorPickerModal({
  open,
  onOpenChange,
  initialColor,
  onApply,
  onReset,
}: ColorPickerModalProps) {
  const appTheme = useAppTheme();
  const [hsv, setHsv] = React.useState<HsvColor>(() => hexToHsv(initialColor));
  const [hexInput, setHexInput] = React.useState<string>(
    normalizeHex(initialColor) ?? DEFAULT_PRIMARY_COLOR,
  );
  const [svSize, setSvSize] = React.useState({ width: 280, height: SV_HEIGHT });
  const [hueWidth, setHueWidth] = React.useState(280);

  const svViewRef = React.useRef<React.ComponentRef<typeof View>>(null);
  const hueViewRef = React.useRef<React.ComponentRef<typeof View>>(null);
  const svRectRef = React.useRef({ x: 0, y: 0, width: 280, height: SV_HEIGHT });
  const hueRectRef = React.useRef({ x: 0, width: 280 });
  const hsvRef = React.useRef(hsv);

  React.useEffect(() => {
    hsvRef.current = hsv;
  }, [hsv]);

  React.useEffect(() => {
    if (open) {
      const valid = normalizeHex(initialColor) ?? DEFAULT_PRIMARY_COLOR;
      const nextHsv = hexToHsv(valid);
      setHsv(nextHsv);
      hsvRef.current = nextHsv;
      setHexInput(valid);
    }
  }, [open, initialColor]);

  const applyHexSelection = React.useCallback((hex: string) => {
    const valid = normalizeHex(hex);
    if (!valid) {
      return;
    }
    const nextHsv = hexToHsv(valid);
    hsvRef.current = nextHsv;
    setHsv(nextHsv);
    setHexInput(valid);
  }, []);

  const updateSvFromLocal = React.useCallback((localX: number, localY: number) => {
    const width = Math.max(1, svRectRef.current.width);
    const height = Math.max(1, svRectRef.current.height);
    const s = clamp01(localX / width);
    const v = clamp01(1 - localY / height);
    const next: HsvColor = { h: hsvRef.current.h, s, v };
    hsvRef.current = next;
    setHsv(next);
    setHexInput(hsvToHex(next.h, next.s, next.v));
  }, []);

  const updateHueFromLocal = React.useCallback((localX: number) => {
    const width = Math.max(1, hueRectRef.current.width);
    const ratio = clamp01(localX / width);
    const h = ratio * 360;
    const next: HsvColor = { h, s: hsvRef.current.s, v: hsvRef.current.v };
    hsvRef.current = next;
    setHsv(next);
    setHexInput(hsvToHex(next.h, next.s, next.v));
  }, []);

  const svPanResponder = React.useMemo(
    () =>
      PanResponder.create({
        onStartShouldSetPanResponder: () => true,
        onMoveShouldSetPanResponder: () => true,
        onPanResponderGrant: (evt: GestureResponderEvent) => {
          const { locationX, locationY } = evt.nativeEvent;
          svViewRef.current?.measureInWindow((x: number, y: number, width: number, height: number) => {
            svRectRef.current = { x, y, width, height };
          });
          updateSvFromLocal(locationX, locationY);
        },
        onPanResponderMove: (_evt, gestureState) => {
          const localX = gestureState.moveX - svRectRef.current.x;
          const localY = gestureState.moveY - svRectRef.current.y;
          updateSvFromLocal(localX, localY);
        },
      }),
    [updateSvFromLocal],
  );

  const huePanResponder = React.useMemo(
    () =>
      PanResponder.create({
        onStartShouldSetPanResponder: () => true,
        onMoveShouldSetPanResponder: () => true,
        onPanResponderGrant: (evt: GestureResponderEvent) => {
          const { locationX } = evt.nativeEvent;
          hueViewRef.current?.measureInWindow((x: number, _y: number, width: number) => {
            hueRectRef.current = { x, width };
          });
          updateHueFromLocal(locationX);
        },
        onPanResponderMove: (_evt, gestureState) => {
          const localX = gestureState.moveX - hueRectRef.current.x;
          updateHueFromLocal(localX);
        },
      }),
    [updateHueFromLocal],
  );

  const handleHexChange = (text: string) => {
    setHexInput(text);
    const valid = normalizeHex(text);
    if (valid) {
      const nextHsv = hexToHsv(valid);
      hsvRef.current = nextHsv;
      setHsv(nextHsv);
    }
  };

  const currentHex = hsvToHex(hsv.h, hsv.s, hsv.v);
  const pureHueHex = hsvToHex(hsv.h, 1, 1);
  const previewPalette = React.useMemo(
    () => buildThemePalette(currentHex, appTheme.mode),
    [currentHex, appTheme.mode],
  );
  const validInputHex = normalizeHex(hexInput);

  const svThumbX = clamp01(hsv.s) * svSize.width;
  const svThumbY = clamp01(1 - hsv.v) * svSize.height;
  const hueThumbX = clamp01(hsv.h / 360) * hueWidth;

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[90%] p-4">
        <DialogHeader className="mb-2">
          <DialogTitle>Personalizar color</DialogTitle>
          <DialogDescription>
            Elige uno de los colores del logotipo o selecciona cualquier tono personalizado.
          </DialogDescription>
        </DialogHeader>

        <ScrollView
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
          contentContainerClassName="gap-3.5 pb-1"
        >
          {/* Live Preview */}
          <View
            className="flex-row items-center justify-between rounded-2xl border p-3"
            style={{
              backgroundColor: previewPalette.primaryLabel,
              borderColor: previewPalette.primaryBorder,
            }}
          >
            <View className="flex-row items-center gap-2.5">
              <View
                className="h-10 w-10 items-center justify-center rounded-full"
                style={{ backgroundColor: previewPalette.primarySurface }}
              >
                <Text
                  className="text-sm font-extrabold"
                  style={{ color: previewPalette.primaryForeground }}
                >
                  CM
                </Text>
              </View>
              <View>
                <Text
                  className="text-sm font-bold"
                  style={{ color: previewPalette.primaryText }}
                >
                  Vista previa · {currentHex}
                </Text>
                <Text className="text-[11px] text-muted-foreground">
                  {previewPalette.isBrandDefault
                    ? 'Color oficial del logotipo'
                    : 'Color personalizado'}
                </Text>
              </View>
            </View>
            <View
              className="rounded-lg px-2.5 py-1.5"
              style={{ backgroundColor: previewPalette.primarySurface }}
            >
              <Text
                className="text-[11px] font-bold"
                style={{ color: previewPalette.primaryForeground }}
              >
                Botón
              </Text>
            </View>
          </View>

          {/* Brand Logo Presets */}
          <View className="gap-1.5">
            <Text className="text-[11px] font-bold uppercase tracking-wide text-muted-foreground">
              Colores del logotipo
            </Text>
            <View className="flex-row gap-2">
              {BRAND_COLOR_PRESETS.map((preset) => {
                const selected = currentHex === preset.hex;
                const p = buildThemePalette(preset.hex, appTheme.mode);
                return (
                  <Pressable
                    key={preset.hex}
                    onPress={() => applyHexSelection(preset.hex)}
                    className="flex-1 flex-row items-center justify-center gap-1.5 rounded-xl border px-2 py-2"
                    style={{
                      borderColor: selected ? p.primaryText : appTheme.border,
                      backgroundColor: selected ? p.primaryLabel : appTheme.card,
                    }}
                  >
                    <View
                      className="h-5 w-5 items-center justify-center rounded-full border border-black/15"
                      style={{ backgroundColor: preset.hex }}
                    >
                      {selected ? <Check size={12} color={p.primaryForeground} /> : null}
                    </View>
                    <Text className="text-[11px] font-semibold text-foreground" numberOfLines={1}>
                      {preset.name.replace(' Logo', '')}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>

          {/* 2D Saturation / Value Picker */}
          <View className="gap-2">
            <View
              ref={svViewRef}
              onLayout={(e) => {
                const { width, height } = e.nativeEvent.layout;
                if (width > 0 && height > 0) {
                  setSvSize({ width, height });
                  svRectRef.current.width = width;
                  svRectRef.current.height = height;
                  svViewRef.current?.measureInWindow((x: number, y: number, w: number, h: number) => {
                    svRectRef.current = { x, y, width: w, height: h };
                  });
                }
              }}
              className="relative overflow-hidden rounded-xl border border-border"
              style={{ height: SV_HEIGHT }}
              {...svPanResponder.panHandlers}
            >
              <Svg width="100%" height={SV_HEIGHT}>
                <Defs>
                  <LinearGradient id="svHueGrad" x1="0" y1="0" x2="1" y2="0">
                    <Stop offset="0" stopColor="#FFFFFF" stopOpacity="1" />
                    <Stop offset="1" stopColor={pureHueHex} stopOpacity="1" />
                  </LinearGradient>
                  <LinearGradient id="svDarkGrad" x1="0" y1="0" x2="0" y2="1">
                    <Stop offset="0" stopColor="#000000" stopOpacity="0" />
                    <Stop offset="1" stopColor="#000000" stopOpacity="1" />
                  </LinearGradient>
                </Defs>
                <Rect x="0" y="0" width="100%" height={SV_HEIGHT} fill="url(#svHueGrad)" />
                <Rect x="0" y="0" width="100%" height={SV_HEIGHT} fill="url(#svDarkGrad)" />
              </Svg>
              <View
                pointerEvents="none"
                style={{
                  position: 'absolute',
                  left: svThumbX - 11,
                  top: svThumbY - 11,
                  width: 22,
                  height: 22,
                  borderRadius: 11,
                  borderWidth: 2.5,
                  borderColor: '#FFFFFF',
                  backgroundColor: currentHex,
                  shadowColor: '#000000',
                  shadowOpacity: 0.35,
                  shadowRadius: 3,
                  shadowOffset: { width: 0, height: 1 },
                  elevation: 3,
                }}
              />
            </View>

            {/* Hue Slider */}
            <View
              ref={hueViewRef}
              onLayout={(e) => {
                const { width } = e.nativeEvent.layout;
                if (width > 0) {
                  setHueWidth(width);
                  hueRectRef.current.width = width;
                  hueViewRef.current?.measureInWindow((x: number, _y: number, w: number) => {
                    hueRectRef.current = { x, width: w };
                  });
                }
              }}
              className="relative justify-center overflow-hidden rounded-full border border-border"
              style={{ height: HUE_HEIGHT }}
              {...huePanResponder.panHandlers}
            >
              <Svg width="100%" height={HUE_HEIGHT}>
                <Defs>
                  <LinearGradient id="hueGrad" x1="0" y1="0" x2="1" y2="0">
                    <Stop offset="0" stopColor="#FF0000" />
                    <Stop offset="0.166" stopColor="#FFFF00" />
                    <Stop offset="0.333" stopColor="#00FF00" />
                    <Stop offset="0.5" stopColor="#00FFFF" />
                    <Stop offset="0.666" stopColor="#0000FF" />
                    <Stop offset="0.833" stopColor="#FF00FF" />
                    <Stop offset="1" stopColor="#FF0000" />
                  </LinearGradient>
                </Defs>
                <Rect x="0" y="0" width="100%" height={HUE_HEIGHT} fill="url(#hueGrad)" />
              </Svg>
              <View
                pointerEvents="none"
                style={{
                  position: 'absolute',
                  left: Math.min(Math.max(hueThumbX - 11, 2), Math.max(2, hueWidth - 24)),
                  top: 3,
                  width: 22,
                  height: 22,
                  borderRadius: 11,
                  borderWidth: 2.5,
                  borderColor: '#FFFFFF',
                  backgroundColor: pureHueHex,
                  shadowColor: '#000000',
                  shadowOpacity: 0.35,
                  shadowRadius: 3,
                  shadowOffset: { width: 0, height: 1 },
                  elevation: 3,
                }}
              />
            </View>
          </View>

          {/* Manual HEX Input */}
          <Input
            label="Código HEX"
            placeholder="#002080"
            autoCapitalize="characters"
            autoCorrect={false}
            maxLength={7}
            value={hexInput}
            onChangeText={handleHexChange}
            error={
              hexInput.trim().length > 0 && !validInputHex
                ? 'Usa un código válido, ej: #002080'
                : undefined
            }
            leftIcon={
              <View
                className="h-5 w-5 rounded-md border border-black/15"
                style={{ backgroundColor: validInputHex ?? currentHex }}
              />
            }
          />

          {/* Quick Extra Presets */}
          <View className="gap-1.5">
            <Text className="text-[11px] font-bold uppercase tracking-wide text-muted-foreground">
              Otros tonos sugeridos
            </Text>
            <View className="flex-row flex-wrap gap-2">
              {EXTRA_COLOR_PRESETS.map((preset) => {
                const selected = currentHex === preset.hex;
                const p = buildThemePalette(preset.hex, appTheme.mode);
                return (
                  <Pressable
                    key={preset.hex}
                    onPress={() => applyHexSelection(preset.hex)}
                    accessibilityLabel={`Seleccionar color ${preset.name}`}
                    className="h-8 w-8 items-center justify-center rounded-full border-2"
                    style={{
                      backgroundColor: preset.hex,
                      borderColor: selected ? appTheme.foreground : appTheme.border,
                    }}
                  >
                    {selected ? <Check size={14} color={p.primaryForeground} /> : null}
                  </Pressable>
                );
              })}
            </View>
          </View>
        </ScrollView>

        <DialogFooter className="mt-3 flex-row items-center justify-between gap-2">
          <Button
            variant="ghost"
            size="sm"
            onPress={() => {
              onReset();
              onOpenChange(false);
            }}
          >
            <RotateCcw size={14} color={appTheme.mutedForeground} />
            <Text className="text-xs font-semibold text-muted-foreground">Restaurar</Text>
          </Button>
          <View className="flex-row gap-2">
            <Button
              variant="outline"
              size="sm"
              label="Cancelar"
              onPress={() => onOpenChange(false)}
            />
            <Button
              size="sm"
              style={{ backgroundColor: previewPalette.primarySurface }}
              onPress={() => {
                onApply(validInputHex ?? currentHex);
                onOpenChange(false);
              }}
            >
              <Text
                className="text-xs font-bold"
                style={{ color: previewPalette.primaryForeground }}
              >
                Aplicar
              </Text>
            </Button>
          </View>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
