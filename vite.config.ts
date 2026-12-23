import { createHash } from 'node:crypto';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

interface ViteManifestChunk {
    file: string;
    src?: string;
    integrity?: string;
    [key: string]: unknown;
}

function sriManifestPlugin() {
    let outDir = 'public/build';
    let isSsr = false;

    return {
        name: 'sigc-sri-manifest',
        apply: 'build' as const,
        configResolved(config: {
            build: { outDir: string; ssr?: boolean | string };
        }) {
            outDir = config.build.outDir;
            isSsr = Boolean(config.build.ssr);
        },
        closeBundle() {
            if (isSsr) {
                return;
            }

            const manifestPath = resolve(outDir, 'manifest.json');
            if (!existsSync(manifestPath)) {
                return;
            }

            const manifest = JSON.parse(
                readFileSync(manifestPath, 'utf-8'),
            ) as Record<string, ViteManifestChunk>;

            for (const chunk of Object.values(manifest)) {
                if (typeof chunk.file !== 'string') {
                    continue;
                }

                const assetPath = resolve(outDir, chunk.file);
                if (!existsSync(assetPath)) {
                    continue;
                }

                const hash = createHash('sha384')
                    .update(readFileSync(assetPath))
                    .digest('base64');
                chunk.integrity = `sha384-${hash}`;
            }

            writeFileSync(
                manifestPath,
                `${JSON.stringify(manifest, null, 2)}\n`,
                'utf-8',
            );
        },
    };
}

const esVitest = Boolean(process.env.VITEST);

export default defineConfig({
    resolve: {
        alias: {
            '@': resolve(process.cwd(), 'resources/js'),
        },
    },
    plugins: lazyPlugins(() =>
        esVitest
            ? [
                  vue({
                      template: {
                          transformAssetUrls: {
                              base: null,
                              includeAbsolute: false,
                          },
                      },
                  }),
              ]
            : [
                  laravel({
                      input: ['resources/css/app.css', 'resources/js/app.ts'],
                      refresh: true,
                      fonts: [
                          bunny('Instrument Sans', {
                              weights: [400, 500, 600, 700],
                          }),
                      ],
                  }),
                  inertia(),
                  tailwindcss(),
                  vue({
                      template: {
                          transformAssetUrls: {
                              base: null,
                              includeAbsolute: false,
                          },
                      },
                  }),
                  wayfinder({
                      formVariants: true,
                  }),
                  sriManifestPlugin(),
              ],
    ),
    build: {
        rollupOptions: {
            output: {
                manualChunks(id: string): string | undefined {
                    const normalized = id.replace(/\\/g, '/');

                    if (normalized.includes('node_modules/@lucide/vue')) {
                        return 'vendor-icons';
                    }

                    if (
                        normalized.includes('node_modules/reka-ui') ||
                        normalized.includes('node_modules/@floating-ui')
                    ) {
                        return 'vendor-ui';
                    }

                    if (
                        normalized.includes('node_modules/vue/') ||
                        normalized.includes('node_modules/@vue/') ||
                        normalized.includes('node_modules/@inertiajs/')
                    ) {
                        return 'vendor-core';
                    }

                    return undefined;
                },
            },
        },
    },
    test: {
        include: ['resources/js/**/*.{test,spec}.ts'],
        exclude: [
            '**/node_modules/**',
            '**/.git/**',
            '**/vendor/**',
            'COMMITS*/**',
        ],
    },
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'graphify-out/**',
            'resources/js/actions/**',
            'resources/js/components/ui/**',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'graphify-out/**',
            'resources/js/components/ui/**',
            'resources/views/vendor/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
