'use client';

import { useState } from 'react';
import { Download } from 'lucide-react';
import { api, getActiveRestaurantId } from '@/lib/api';
import { Button } from '@/components/ui/button';

interface ExportButtonProps {
  endpoint: string;
  filename: string;
  params?: Record<string, string | number | null | undefined>;
}

export default function ExportButton({ endpoint, filename, params }: ExportButtonProps) {
  const [busy, setBusy] = useState(false);

  const handleDownload = async () => {
    setBusy(true);
    try {
      const cleanParams: Record<string, string | number> = { export: 'csv' };
      for (const [k, v] of Object.entries(params ?? {})) {
        if (v !== null && v !== undefined && v !== '') cleanParams[k] = v as string | number;
      }
      const activeRestaurantId = getActiveRestaurantId();
      if (activeRestaurantId) cleanParams.restaurant_id = activeRestaurantId;

      const res = await api.get(endpoint, { params: cleanParams, responseType: 'blob' });
      const url = URL.createObjectURL(res.data as Blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `${filename}-${new Date().toISOString().slice(0, 10)}.csv`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Button variant="outline" onClick={handleDownload} disabled={busy}>
      <Download className="h-4 w-4" />
      {busy ? 'جارٍ التحميل...' : 'تصدير CSV'}
    </Button>
  );
}
