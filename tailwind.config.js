/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './*.php',
    './inc/**/*.php',
    './template-parts/**/*.php',
    './page-templates/**/*.php',
    './woocommerce/**/*.php',
    './src/js/**/*.js',
    './assets/js/**/*.js'
  ],
  theme: {
    extend: {
      colors: {
        'forest-green': '#305724',
        'secondary-green': '#5C8D4A',
        'light-sage': '#ECF3E9',
        'warm-cream': '#F5F0E8',
        'beige': '#F5F0E8',
        'main-text': '#1D1D1D',
        'secondary-text': '#525151',
        'pure-white': '#FFFFFF',
        'primary': '#305724',
        'on-primary': '#FFFFFF',
        'primary-container': '#E7F0E2',
        'on-primary-container': '#305724',
        'secondary': '#5C8D4A',
        'on-secondary': '#FFFFFF',
        'secondary-container': '#F5F0E8',
        'on-secondary-container': '#1D1D1D',
        'surface': '#FFFFFF',
        'on-surface': '#1D1D1D',
        'surface-container-low': '#FFFFFF',
        'surface-container': '#F3F6EF',
        'surface-container-high': '#F5F0E8',
        'on-surface-variant': '#525151',
        'outline': '#C9CCC9',
        'outline-variant': '#E1E3E1',
        'error': '#BA1A1A',
        'on-error': '#FFFFFF',
        'error-container': '#FFDAD6',
        'on-error-container': '#410002',
        'success': '#305724',
        'on-success': '#FFFFFF',
        'warning': '#8C5A00',
        'on-warning': '#FFFFFF',
        'terracotta': '#F26F21',
        'terracotta-dark': '#D95A10',
        'terracotta-soft': '#FEF1E9',
        'lime-accent': '#C6E7BC',
        'mint-soft': '#ECF3E9',
        'deep-espresso': '#2D221B',
        'muted-gold': '#C8B89F'
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '12px',
        'lg': '16px',
        'xl': '24px',
        'full': '9999px'
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '48px',
        'page-margin': '24px'
      },
      fontFamily: {
        'headline': ['"Inter"', 'sans-serif'],
        'title': ['"Inter"', 'sans-serif'],
        'body': ['"Inter"', 'sans-serif'],
        'label': ['"Inter"', 'sans-serif']
      },
      fontSize: {
        'headline-lg': ['38px', { lineHeight: '46px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'headline-lg-mobile': ['30px', { lineHeight: '38px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['27px', { lineHeight: '35px', letterSpacing: '-0.25px', fontWeight: '600' }],
        'headline-sm': ['24px', { lineHeight: '32px', letterSpacing: '0px', fontWeight: '600' }],
        'title-lg': ['20px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['17.5px', { lineHeight: '25px', letterSpacing: '0px', fontWeight: '600' }],
        'title-sm': ['16px', { lineHeight: '23px', letterSpacing: '0px', fontWeight: '500' }],
        'body-lg': ['17px', { lineHeight: '26px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['15.5px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['15px', { lineHeight: '21px', letterSpacing: '0.1px', fontWeight: '600' }],
        'label-md': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '500' }],
        'label-sm': ['13px', { lineHeight: '18px', letterSpacing: '0.2px', fontWeight: '500' }]
      },
      transitionDuration: {
        'state-change': '150ms',
        'surface-enter': '250ms',
        'surface-exit': '150ms'
      },
      transitionDelay: {
        'state-change': '0ms',
        'surface-enter': '0ms',
        'surface-exit': '0ms'
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
        'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)'
      }
    }
  },
  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/container-queries')
  ]
};
