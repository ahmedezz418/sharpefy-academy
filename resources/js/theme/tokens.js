// Single source of truth for the Sharpefy Academy brand palette, gradients, glass, motion, typography, and Vuetify themes.
// Mirrored as CSS custom properties in resources/css/tokens.css for the Blade public site and global styles.
// Components must never use raw hex values.

export const petrol = {
    950: '#05001F',
    900: '#080329',
    850: '#0C0633',
    825: '#10093D',
    800: '#140D47',
    775: '#191252',
    750: '#1F1761',
    700: '#2A2078',
    600: '#3B2E99',
    500: '#5246C2',
    400: '#6C63FF',
    300: '#9A93FF',
};

export const amber = {
    100: '#F2F1FF',
    200: '#D8D5FF',
    300: '#B3AEFF',
    400: '#8B84FF',
    500: '#6C63FF',
    600: '#554AE8',
    700: '#4035C4',
};

export const sharpefy = {
    midnight: '#05001F',
    violet: '#6C63FF',
    purple: '#A855F7',
    pink: '#FF6584',
    cyan: '#00F5D4',
};

export const brandInk = {
    navy: '#0E0A2E',
    navyDeep: '#05001F',
    sand: '#F6F6FC',
    sandWarm: '#ECEBF7',
    sandBorder: '#DCD9F0',
};

export const gradients = {
    gold: 'linear-gradient(135deg, #6C63FF 0%, #A855F7 52%, #FF6584 100%)',
    goldHover: 'linear-gradient(135deg, #7B73FF 0%, #B86BFF 52%, #FF7A95 100%)',
    goldSubtle: 'linear-gradient(135deg, rgba(108, 99, 255, 0.16) 0%, rgba(255, 101, 132, 0.10) 100%)',
    petrol: 'linear-gradient(160deg, #05001F 0%, #0C0633 55%, #170F4F 100%)',
    petrolElevated: 'linear-gradient(180deg, rgba(20, 13, 71, 0.88) 0%, rgba(10, 5, 42, 0.95) 100%)',
    heroBand: 'radial-gradient(120% 100% at 85% 0%, rgba(108, 99, 255, 0.26) 0%, transparent 55%), radial-gradient(90% 90% at 10% 100%, rgba(255, 101, 132, 0.18) 0%, transparent 60%), linear-gradient(145deg, #05001F 0%, #0C0633 60%, #170F4F 100%)',
};

export const glows = {
    amberSoft: 'rgba(108, 99, 255, 0.26)',
    amberStrong: 'rgba(255, 101, 132, 0.34)',
    petrolSoft: 'rgba(0, 245, 212, 0.18)',
};

export const glass = {
    surfaceLow: 'rgba(255, 255, 255, 0.04)',
    surfaceMed: 'rgba(255, 255, 255, 0.07)',
    surfaceHigh: 'rgba(255, 255, 255, 0.12)',
    petrolFrosted: 'rgba(5, 0, 31, 0.72)',
    petrolElevated: 'rgba(12, 6, 51, 0.84)',
    goldBorder: 'rgba(139, 132, 255, 0.22)',
    goldBorderStrong: 'rgba(255, 101, 132, 0.48)',
    innerHighlight: 'inset 0 1px 1px 0 rgba(255, 255, 255, 0.12)',
};

export const semantic = {
    dark: {
        error: '#FF6584',
        success: '#00E5B4',
        warning: '#FFB547',
        info: '#6CC7FF',
    },
    light: {
        error: '#E11D48',
        success: '#0D9488',
        warning: '#B45309',
        info: '#4F46E5',
    },
};

export const radii = {
    sm: '10px',
    md: '16px',
    lg: '20px',
    xl: '24px',
    pill: '9999px',
};

export const motion = {
    durations: {
        fast: '120ms',
        normal: '200ms',
        slow: '320ms',
    },
    easings: {
        out: 'cubic-bezier(0.16, 1, 0.3, 1)',
        inOut: 'cubic-bezier(0.4, 0, 0.2, 1)',
        spring: 'cubic-bezier(0.22, 1, 0.36, 1)',
    },
};

export const typographyPairs = {
    kufi_plex: {
        id: 'kufi_plex',
        label: 'Plus Jakarta Sans + Cairo / IBM Plex Sans Arabic',
        arDisplay: "'Cairo Variable', 'Readex Pro Variable', sans-serif",
        arBody: "'IBM Plex Sans Arabic', 'Cairo Variable', sans-serif",
        latinDisplay: "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', system-ui, sans-serif",
        latinBody: "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', system-ui, sans-serif",
        quran: "'Plus Jakarta Sans Variable', 'Cairo Variable', sans-serif",
    },
    readex_plex: {
        id: 'readex_plex',
        label: 'Readex Pro (700–800) + IBM Plex Sans Arabic (500–600)',
        arDisplay: "'Readex Pro Variable', 'Cairo Variable', sans-serif",
        arBody: "'IBM Plex Sans Arabic', 'Cairo Variable', sans-serif",
        latinDisplay: "'Plus Jakarta Sans Variable', system-ui, sans-serif",
        latinBody: "'Plus Jakarta Sans Variable', system-ui, sans-serif",
        quran: "'Cairo Variable', sans-serif",
    },
    cairo_bold: {
        id: 'cairo_bold',
        label: 'Cairo (800–900) + Cairo (500–600)',
        arDisplay: "'Cairo Variable', sans-serif",
        arBody: "'Cairo Variable', sans-serif",
        latinDisplay: "'Plus Jakarta Sans Variable', system-ui, sans-serif",
        latinBody: "'Plus Jakarta Sans Variable', system-ui, sans-serif",
        quran: "'Cairo Variable', sans-serif",
    },
};

export const activeTypography = typographyPairs.kufi_plex;

export const themes = {
    dark: {
        dark: true,
        colors: {
            background: petrol[950],
            surface: petrol[850],
            'surface-bright': petrol[750],
            'surface-light': petrol[800],
            'surface-variant': petrol[750],
            'on-surface-variant': '#D4D2F0',
            primary: amber[500],
            'primary-darken-1': amber[600],
            'on-primary': '#FFFFFF',
            secondary: sharpefy.pink,
            'secondary-darken-1': '#E84C72',
            'on-secondary': '#FFFFFF',
            accent: sharpefy.cyan,
            'on-background': '#F4F3FF',
            'on-surface': '#F4F3FF',
            ...semantic.dark,
        },
    },
    light: {
        dark: false,
        colors: {
            background: brandInk.sand,
            surface: '#FFFFFF',
            'surface-bright': '#FFFFFF',
            'surface-light': brandInk.sandWarm,
            'surface-variant': '#ECEBF7',
            'on-surface-variant': '#3C366B',
            primary: amber[600],
            'primary-darken-1': amber[700],
            'on-primary': '#FFFFFF',
            secondary: '#E84C72',
            'secondary-darken-1': '#C9365A',
            'on-secondary': '#FFFFFF',
            accent: '#0D9488',
            'on-background': brandInk.navy,
            'on-surface': brandInk.navy,
            ...semantic.light,
        },
    },
};
