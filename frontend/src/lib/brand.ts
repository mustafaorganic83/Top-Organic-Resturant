/**
 * Top Organic Cafe & Rest - Brand Configuration
 * 
 * This file contains all brand-related configuration including colors, logo paths,
 * and brand identity elements.
 */

export const BRAND = {
  name: {
    ar: 'توب أورجانيك كافيه ومطعم',
    en: 'Top Organic Cafe & Rest',
  },
  
  tagline: {
    ar: 'طعام عضوي صحي وطبيعي',
    en: 'Healthy & Natural Organic Food',
  },
  
  // Logo paths
  logo: {
    main: '/images/logo.png',
    icon: '/images/logo-icon.png',
    white: '/images/logo-white.png',
  },
  
  // Brand Colors - Top Organic Green Gradient
  colors: {
    primary: {
      dark: '#10914d',    // Dark green from logo
      light: '#63bc47',   // Light green from logo
      gradient: 'linear-gradient(135deg, #10914d 0%, #63bc47 100%)',
    },
    secondary: {
      green: '#4ade80',
      olive: '#84cc16',
    },
    neutral: {
      white: '#ffffff',
      gray: {
        50: '#fafafa',
        100: '#f4f4f5',
        200: '#e4e4e7',
        300: '#d4d4d8',
        400: '#a1a1aa',
        500: '#71717a',
        600: '#52525b',
        700: '#3f3f46',
        800: '#27272a',
        900: '#18181b',
      }
    }
  },
  
  // Gradient variants
  gradients: {
    primary: 'linear-gradient(135deg, #10914d 0%, #63bc47 100%)',
    primaryHover: 'linear-gradient(135deg, #0e7d42 0%, #5aac3e 100%)',
    soft: 'linear-gradient(135deg, rgba(16, 145, 77, 0.1) 0%, rgba(99, 188, 71, 0.1) 100%)',
    radial: 'radial-gradient(circle at top right, #10914d, #63bc47)',
  },
  
  // Social media & contact
  contact: {
    phone: '+964 XXX XXX XXXX',
    email: 'info@toporganic.iq',
    address: {
      ar: 'بغداد، العراق',
      en: 'Baghdad, Iraq',
    },
    social: {
      facebook: '#',
      instagram: '#',
      twitter: '#',
    }
  },
  
  // UI Preferences
  ui: {
    borderRadius: '0.75rem',
    defaultLanguage: 'ar',
    rtl: true,
  }
} as const;

// Helper function to get gradient CSS
export const getGradient = (variant: keyof typeof BRAND.gradients = 'primary') => {
  return BRAND.gradients[variant];
};

// Helper function to get brand name
export const getBrandName = (lang: 'ar' | 'en' = 'ar') => {
  return BRAND.name[lang];
};

// Export individual values for convenience
export const COLORS = BRAND.colors;
export const LOGO = BRAND.logo;
export const GRADIENTS = BRAND.gradients;
