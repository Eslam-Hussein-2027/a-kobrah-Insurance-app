import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import type { Plugin } from 'vite';
import { loadEnv } from 'vite';
import { defineConfig } from 'vitest/config';

/**
 * Production builds get a Content-Security-Policy: scripts only from this site, and network calls
 * only to this site and the API. An injected script could not run or send the admin's token away.
 * (Not in `npm run dev`, whose hot reload needs inline scripts.)
 */
function contentSecurityPolicy(apiBaseUrl: string): Plugin {
  const api = new URL(apiBaseUrl).origin;
  const policy = [
    "default-src 'self'",
    "script-src 'self'",
    "style-src 'self' 'unsafe-inline'",
    `img-src 'self' data: blob: ${api}`,
    "font-src 'self'",
    `connect-src 'self' ${api}`,
    "object-src 'none'",
    "base-uri 'none'",
    "form-action 'self'",
  ].join('; ');

  return {
    name: 'content-security-policy',
    apply: 'build',
    transformIndexHtml: (html) =>
      html.replace('<head>', `<head>\n    <meta http-equiv="Content-Security-Policy" content="${policy}" />`),
  };
}

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, '.', 'VITE_');

  return {
    plugins: [react(), tailwindcss(), contentSecurityPolicy(env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v1')],
    server: { port: 5173 },
    // No source maps in production: the shipped code stays minified.
    build: { sourcemap: false },
    test: { environment: 'node' },
  };
});
