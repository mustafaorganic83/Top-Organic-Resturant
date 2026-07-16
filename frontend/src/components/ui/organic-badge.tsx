/**
 * Organic Badge Component - Top Organic Cafe & Rest
 * Badges with organic gradient styling
 */

import { cn } from '@/lib/utils';
import type { ReactNode } from 'react';

interface OrganicBadgeProps {
  children: ReactNode;
  variant?: 'solid' | 'soft' | 'outline';
  className?: string;
}

export function OrganicBadge({ children, variant = 'solid', className }: OrganicBadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center px-3 py-1 rounded-full text-xs font-medium',
        {
          'bg-organic-gradient text-white': variant === 'solid',
          'bg-organic-gradient-soft text-primary border border-primary/20': variant === 'soft',
          'border-2 border-primary text-primary': variant === 'outline',
        },
        className
      )}
    >
      {children}
    </span>
  );
}

interface StatusBadgeProps {
  status: 'success' | 'warning' | 'error' | 'info' | 'organic';
  children: ReactNode;
  className?: string;
}

export function StatusBadge({ status, children, className }: StatusBadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
        {
          'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400': status === 'success',
          'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-400': status === 'warning',
          'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400': status === 'error',
          'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400': status === 'info',
          'bg-organic-gradient text-white': status === 'organic',
        },
        className
      )}
    >
      {children}
    </span>
  );
}
