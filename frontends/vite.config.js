import {defineConfig} from 'vite';
import {resolve} from 'node:path';
export default defineConfig(({mode})=>({root:resolve(mode==='admin'?'admin':'shop'),base:mode==='admin'?'/admin/':'/',build:{outDir:resolve('dist'),emptyOutDir:true},esbuild:{jsx:'automatic'}}));
