export default {
    content: ['../irr-backend/resources/views/**/*.blade.php', './src/**/*.{vue,js}'],
    theme: {
        extend: {
            colors: {
                brand: { DEFAULT: '#D9232D', dark: '#B51C25', soft: '#FCEBEC' },
                ink: '#1D2229',
                mute: '#5F6875',
                line: '#DCDFE4',
                paper: '#F3F4F6',
            },
            fontFamily: {
                sans: ['"Public Sans"', 'system-ui', 'Segoe UI', 'sans-serif'],
                mono: ['"IBM Plex Mono"', 'ui-monospace', 'Consolas', 'monospace'],
            },
        },
    },
    plugins: [],
};
