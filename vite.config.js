
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { readdirSync } from 'node:fs';
import { join } from 'node:path';

// ==========================================
// MENDETEKSI ASET CSS DAN JAVASCRIPT OTOMATIS
// ==========================================

function getAssetFiles(directory, extension) {
    return readdirSync(directory, {
        withFileTypes: true,
    }).flatMap((entry) => {
        const filePath = join(directory, entry.name);

        if (entry.isDirectory()) {
            return getAssetFiles(filePath, extension);
        }

        if (entry.isFile() && entry.name.endsWith(extension)) {
            return [filePath.replace(/\\/g, '/')];
        }

        return [];
    });
}

// ==========================================
// SELURUH ASET CAMPUSCARE
// ==========================================

const cssFiles = getAssetFiles('resources/css', '.css');
const jsFiles = getAssetFiles('resources/js', '.js');

const inputFiles = [
    ...new Set([
        ...cssFiles,
        ...jsFiles,
    ]),
].sort();

// ==========================================
// KONFIGURASI VITE
// ==========================================

export default defineConfig({
    plugins: [
        laravel({
            input: inputFiles,

            refresh: true,

            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),

        tailwindcss(),
    ],

    server: {
        watch: {
            ignored: [
                '**/storage/framework/views/**',
            ],
        },
    },
});
