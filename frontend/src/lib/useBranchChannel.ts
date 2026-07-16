'use client';

import { useEffect, useRef, useState } from 'react';
import { getEcho } from './echo';

type Handler = (payload: unknown) => void;

export type BranchChannelStatus = 'idle' | 'connecting' | 'connected' | 'error';

export function useBranchChannel(
  branchId: number | null | undefined,
  suffix: 'kitchen' | 'pos' | '',
  handlers: Record<string, Handler>
): BranchChannelStatus {
  const [status, setStatus] = useState<BranchChannelStatus>('idle');
  const handlersRef = useRef(handlers);
  handlersRef.current = handlers;

  useEffect(() => {
    if (!branchId) return;
    const echo = getEcho();
    if (!echo) return;

    setStatus('connecting');
    const channelName = suffix
      ? `branch.${branchId}.${suffix}`
      : `branch.${branchId}`;
    const channel = echo.private(channelName);

    const handleConnected = () => setStatus('connected');
    const handleError = () => setStatus('error');
    const connector = echo.connector as unknown as {
      pusher?: {
        connection: {
          bind: (e: string, cb: () => void) => void;
          unbind: (e: string, cb: () => void) => void;
          state: string;
        };
      };
    };
    const conn = connector.pusher?.connection;
    if (conn) {
      if (conn.state === 'connected') setStatus('connected');
      conn.bind('connected', handleConnected);
      conn.bind('error', handleError);
      conn.bind('unavailable', handleError);
    }

    const entries = Object.entries(handlersRef.current);
    for (const [event, _] of entries) {
      channel.listen(`.${event}`, (payload: unknown) => {
        handlersRef.current[event]?.(payload);
      });
    }

    return () => {
      for (const [event] of entries) {
        channel.stopListening(`.${event}`);
      }
      echo.leave(channelName);
      if (conn) {
        conn.unbind('connected', handleConnected);
        conn.unbind('error', handleError);
        conn.unbind('unavailable', handleError);
      }
    };
  }, [branchId, suffix]);

  return status;
}
