export default {
    content: ['../irr-backend/resources/views/**/*.blade.php', './src/**/*.{vue,js}'],
    theme: {
        extend: {
            colors: {
                // warna perusahaan: merah #ED1C24, biru #003399 (semua kelas blue-* mengikuti)
                brand: { DEFAULT: '#ED1C24', dark: '#BE131A', soft: '#FDEBEC' },
                blue: { 50: '#EEF2FB', 100: '#DCE4F6', 200: '#B9C8EC', 300: '#8AA3DD', 400: '#5276C8', 500: '#1F4FB3', 600: '#003399', 700: '#002E8A', 800: '#002773', 900: '#001F5C' },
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
