import * as React from 'react';
import * as SeparatorPrimitive from '@rn-primitives/separator';
import { cn } from '@/lib/utils';

export function Separator({
  className,
  orientation = 'horizontal',
  decorative = true,
}: {
  className?: string;
  orientation?: 'horizontal' | 'vertical';
  decorative?: boolean;
}) {
  return (
    <SeparatorPrimitive.Root
      decorative={decorative}
      orientation={orientation}
      className={cn(
        'bg-border',
        orientation === 'horizontal' ? 'h-[1px] w-full' : 'h-full w-[1px]',
        className,
      )}
    />
  );
}
