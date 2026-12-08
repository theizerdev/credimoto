import * as React from 'react';
import * as DialogPrimitive from '@rn-primitives/dialog';
import { View } from 'react-native';
import { Text } from '@/components/ui/text';
import { cn } from '@/lib/utils';

export const Dialog = DialogPrimitive.Root;
export const DialogTrigger = DialogPrimitive.Trigger;
export const DialogClose = DialogPrimitive.Close;

export function DialogContent({
  className,
  children,
  ...props
}: DialogPrimitive.ContentProps & { className?: string; children: React.ReactNode }) {
  return (
    <DialogPrimitive.Portal>
      <DialogPrimitive.Overlay className="absolute inset-0 items-center justify-center bg-black/60 p-4">
        <DialogPrimitive.Content
          className={cn(
            'w-full max-w-md rounded-2xl border border-border bg-card p-5 shadow-xl',
            className,
          )}
          {...props}
        >
          {children}
        </DialogPrimitive.Content>
      </DialogPrimitive.Overlay>
    </DialogPrimitive.Portal>
  );
}

export function DialogHeader({ className, children }: { className?: string; children: React.ReactNode }) {
  return <View className={cn('mb-3 gap-1', className)}>{children}</View>;
}

export function DialogTitle({ className, children }: { className?: string; children: React.ReactNode }) {
  return (
    <DialogPrimitive.Title asChild>
      <Text className={cn('text-lg font-bold text-foreground', className)}>{children}</Text>
    </DialogPrimitive.Title>
  );
}

export function DialogDescription({ className, children }: { className?: string; children: React.ReactNode }) {
  return (
    <DialogPrimitive.Description asChild>
      <Text className={cn('text-sm text-muted-foreground', className)}>{children}</Text>
    </DialogPrimitive.Description>
  );
}

export function DialogFooter({ className, children }: { className?: string; children: React.ReactNode }) {
  return <View className={cn('mt-4 flex-row justify-end gap-2', className)}>{children}</View>;
}
