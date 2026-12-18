/**
 * Tailwind for the public home page (resources/views/landing/index.blade.php).
 * It replaces the Play CDN script (cdn.tailwindcss.com), which compiled the CSS in
 * the visitor's browser. Rebuild with scripts/build-landing-css.sh after changing
 * Tailwind classes in the landing view.
 */
module.exports = {
    content: [
        './resources/views/landing/index.blade.php',
        './resources/views/shared/**/*.blade.php',
        './resources/views/partials/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                // Brand shades pull from the active theme (see partials/theme-vars).
                emerald: {
                    950: 'var(--theme-primary)',
                    900: 'var(--theme-primary)',
                    800: 'var(--theme-secondary)',
                    700: 'var(--theme-secondary)',
                    600: 'var(--theme-secondary)',
                    500: 'var(--theme-secondary)',
                    400: 'var(--theme-secondary)',
                },
                green: {
                    500: 'var(--theme-secondary)',
                    400: 'var(--theme-secondary)',
                },
                gold: {
                    300: 'var(--theme-accent)',
                    400: 'var(--theme-accent)',
                    500: 'var(--theme-accent)',
                    600: 'var(--theme-accent)',
                },
            },
            fontFamily: {
                sans: ['Manrope', 'sans-serif'],
                arabic: ['Amiri', 'serif'],
            },
        },
    },
};
