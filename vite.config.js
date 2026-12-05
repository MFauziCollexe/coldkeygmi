import { execFileSync } from "node:child_process";
import { readFileSync } from "node:fs";
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
import vue from "@vitejs/plugin-vue";

const packageJson = JSON.parse(readFileSync(new URL("./package.json", import.meta.url), "utf8"));
const gitCommit = process.env.VITE_GIT_COMMIT
    || execFileSync("git", ["rev-parse", "--short=7", "HEAD"], { encoding: "utf8" }).trim();

export default defineConfig({
    define: {
        __APP_VERSION__: JSON.stringify(`v${packageJson.version}`),
        __GIT_COMMIT__: JSON.stringify(gitCommit),
    },
    // Strip console/debugger statements from output (and from pre-bundled deps)
    // so browser console stays clean across modules.
    esbuild: {
        drop: ["console", "debugger"],
    },
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    server: {
        host: "127.0.0.1",
        watch: {
            ignored: ["**/storage/framework/views/**"],
        },
    },
    optimizeDeps: {
        esbuildOptions: {
            drop: ["console", "debugger"],
        },
    },
    // TAMBAHKAN BLOK BUILD INI UNTUK MENGATASI CHUNK BESAR
    build: {
        chunkSizeWarningLimit: 600, // Menaikkan limit warning jika diperlukan
        rollupOptions: {
            output: {
                manualChunks(id) {
                    // Memisahkan library dari node_modules agar tidak menumpuk di app.js
                    if (id.includes("node_modules")) {
                        if (id.includes("jspdf")) {
                            return "jspdf"; // Memisahkan jspdf ke file sendiri karena ukurannya besar
                        }
                        return "vendor"; // Library node_modules lainnya dijadikan satu di vendor.js
                    }
                },
            },
        },
    },
});
