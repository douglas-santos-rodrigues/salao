import { View } from 'react-native';
import { colors } from './theme';

type Stroke = [x1: number, y1: number, x2: number, y2: number];
type Outline = [x: number, y: number, width: number, height: number, radius: number];
type Drawing = { strokes?: Stroke[]; outlines?: Outline[] };

const drawings = {
  home: { strokes: [[2, 11, 12, 3], [12, 3, 22, 11], [5, 9, 5, 21], [5, 21, 19, 21], [19, 21, 19, 9], [10, 21, 10, 15], [10, 15, 14, 15], [14, 15, 14, 21]] },
  calendar: { outlines: [[3, 5, 18, 16, 3]], strokes: [[7, 3, 7, 7], [17, 3, 17, 7], [4, 10, 20, 10], [8, 15, 8, 15], [12, 15, 12, 15], [16, 15, 16, 15]] },
  team: { outlines: [[6, 3, 7, 7, 4], [16, 5, 5, 5, 3]], strokes: [[2, 21, 2, 17], [2, 17, 5, 14], [5, 14, 14, 14], [14, 14, 17, 17], [17, 17, 17, 21], [18, 14, 21, 15], [21, 15, 23, 18], [23, 18, 23, 21]] },
  person: { outlines: [[8, 3, 8, 8, 4]], strokes: [[4, 21, 4, 17], [4, 17, 8, 14], [8, 14, 16, 14], [16, 14, 20, 17], [20, 17, 20, 21]] },
  menu: { strokes: [[4, 6, 20, 6], [4, 12, 20, 12], [4, 18, 20, 18]] },
  close: { strokes: [[6, 6, 18, 18], [18, 6, 6, 18]] },
  next: { strokes: [[9, 5, 16, 12], [16, 12, 9, 19]] },
  back: { strokes: [[15, 5, 8, 12], [8, 12, 15, 19]] },
  arrow: { strokes: [[3, 12, 20, 12], [14, 6, 20, 12], [20, 12, 14, 18]] },
  clock: { outlines: [[3, 3, 18, 18, 9]], strokes: [[12, 7, 12, 12], [12, 12, 16, 14]] },
  layers: { outlines: [[3, 3, 7, 7, 2], [14, 3, 7, 7, 2], [3, 14, 7, 7, 2], [14, 14, 7, 7, 2]] },
  wallet: { outlines: [[3, 6, 18, 14, 3], [14, 10, 7, 6, 2]], strokes: [[4, 6, 16, 3], [17, 13, 17, 13]] },
  sliders: { strokes: [[3, 6, 21, 6], [3, 12, 21, 12], [3, 18, 21, 18], [8, 3, 8, 9], [16, 9, 16, 15], [10, 15, 10, 21]] },
  lock: { outlines: [[5, 10, 14, 11, 3]], strokes: [[8, 10, 8, 6], [8, 6, 10, 4], [10, 4, 14, 4], [14, 4, 16, 6], [16, 6, 16, 10], [12, 14, 12, 17]] },
  plus: { outlines: [[3, 3, 18, 18, 9]], strokes: [[7, 12, 17, 12], [12, 7, 12, 17]] },
  mail: { outlines: [[3, 5, 18, 14, 2]], strokes: [[4, 7, 12, 13], [12, 13, 20, 7]] },
  search: { outlines: [[3, 3, 13, 13, 7]], strokes: [[14, 14, 21, 21]] },
  phone: { outlines: [[6, 2, 12, 20, 3]], strokes: [[10, 5, 14, 5], [11, 18, 13, 18]] },
  note: { outlines: [[4, 3, 16, 18, 3]], strokes: [[8, 8, 16, 8], [8, 12, 16, 12], [8, 16, 13, 16]] },
  more: { strokes: [[12, 5, 12, 5], [12, 12, 12, 12], [12, 19, 12, 19]] },
  eye: { outlines: [[9.5, 9.5, 5, 5, 3]], strokes: [[2, 12, 6, 8], [6, 8, 12, 6], [12, 6, 18, 8], [18, 8, 22, 12], [22, 12, 18, 16], [18, 16, 12, 18], [12, 18, 6, 16], [6, 16, 2, 12]] },
  eyeOff: { strokes: [[2, 12, 5, 9], [8, 7, 12, 6], [12, 6, 18, 8], [18, 8, 22, 12], [22, 12, 19, 15], [16, 17, 12, 18], [12, 18, 6, 16], [6, 16, 2, 12], [4, 4, 20, 20]] },
  check: { strokes: [[5, 12, 10, 17], [10, 17, 19, 7]] },
} satisfies Record<string, Drawing>;

export type IconName = keyof typeof drawings;

export function AppIcon({ name, size = 24, color = colors.accent }: {
  name: IconName; size?: number; color?: string;
}) {
  const drawing: Drawing = drawings[name];
  const scale = size / 24;
  const weight = 1.8 * scale;

  return (
    <View accessible={false} accessibilityElementsHidden importantForAccessibility="no-hide-descendants"
      pointerEvents="none" style={{ width: size, height: size }}>
      {drawing.outlines?.map(([x, y, width, height, radius], index) => (
        <View key={index} style={{
          position: 'absolute', left: x * scale, top: y * scale,
          width: width * scale, height: height * scale, borderRadius: radius * scale,
          borderWidth: weight, borderColor: color,
        }} />
      ))}
      {drawing.strokes?.map(([x1, y1, x2, y2], index) => {
        const length = Math.hypot(x2 - x1, y2 - y1) * scale + weight;
        return <View key={index} style={{
          position: 'absolute', left: (x1 + x2) * scale / 2 - length / 2,
          top: (y1 + y2) * scale / 2 - weight / 2, width: length, height: weight,
          borderRadius: weight / 2, backgroundColor: color,
          transform: [{ rotate: Math.atan2(y2 - y1, x2 - x1) + 'rad' }],
        }} />;
      })}
    </View>
  );
}
