import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        // Certaines classes ne vivent que dans des chaînes JS (cartes de swipe
        // construites côté client, bulles de chat, toasts) : sans ce glob, la
        // purge les supprimerait et les éléments dynamiques seraient nus.
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                mono: ['"Space Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                // Tokens design system v2 — utilisables en `bg-cc-accent`, etc.
                cc: {
                    bg: '#0f0d2e',
                    card: '#14113a',
                    accent: '#ff5e6c',
                    accent2: '#ff8a5c',
                    secondary: '#ffc145',
                    purple: '#a855f7',
                },
            },
        },
    },

    /**
     * Classes utilisées uniquement par les surcharges du mode clair
     * (`html.light .bg-white\/8 { … }`) ou générées dans des littéraux JS.
     * Tailwind ne peut pas les détecter par scan de fichiers : sans safelist,
     * la purge les retire et le mode clair perd des fonds/bordures.
     */
    safelist: [
        { pattern: /^(bg|border)-white\/(5|8|10|15|20)$/ },
        { pattern: /^text-white\/(5|10|15|20|25|30|35|40|45|50|55|60|65|70|75|80|90)$/ },
    ],

    plugins: [forms],
};
