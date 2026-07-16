'use client';

import { useLocale } from 'next-intl';
import { useRouter, usePathname } from 'next/navigation';
import { Globe } from 'lucide-react';

const languages = [
  { code: 'ar', name: 'العربية', dir: 'rtl' },
  { code: 'en', name: 'English', dir: 'ltr' },
];

export function LanguageSwitcher() {
  const locale = useLocale();
  const router = useRouter();
  const pathname = usePathname();

  const switchLanguage = (newLocale: string) => {
    // Remove current locale from pathname
    const pathWithoutLocale = pathname.replace(/^\/(ar|en)/, '');
    
    // Navigate to new locale
    router.push(`/${newLocale}${pathWithoutLocale}`);
    
    // Update document direction
    const newDir = languages.find(l => l.code === newLocale)?.dir || 'rtl';
    document.documentElement.setAttribute('dir', newDir);
    document.documentElement.setAttribute('lang', newLocale);
  };

  const currentLanguage = languages.find(l => l.code === locale);
  const otherLanguage = languages.find(l => l.code !== locale);

  return (
    <button
      onClick={() => otherLanguage && switchLanguage(otherLanguage.code)}
      className="flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
      title={`Switch to ${otherLanguage?.name}`}
    >
      <Globe className="w-4 h-4" />
      <span>{otherLanguage?.name}</span>
    </button>
  );
}
