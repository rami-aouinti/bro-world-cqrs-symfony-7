import {readFile,mkdtemp,writeFile,rm,copyFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {fileURLToPath} from 'node:url';
import {spawnSync} from 'node:child_process';
const root=fileURLToPath(new URL('../',import.meta.url));
const plan=JSON.parse(await readFile(join(root,'dependency-plan.json'),'utf8'));
const stage=plan.stages.find(s=>s.name===process.argv[2]);
if(!stage){console.error('Usage: node scripts/adopt-dependencies.mjs <foundation|admin|shop|quality> [--apply]');process.exit(2)}
const apply=process.argv.includes('--apply');
const dir=await mkdtemp(join(tmpdir(),'bro-world-adopt-'));
function npm(args){const r=spawnSync('npm',args,{cwd:dir,stdio:'inherit'});if(r.status!==0)throw new Error('npm failed: '+args[0]);}
try{
 await copyFile(join(root,'package.json'),join(dir,'package.json'));
 try{await copyFile(join(root,'package-lock.json'),join(dir,'package-lock.json'))}catch(e){if(e.code!=='ENOENT')throw e}
 for(const [names,dev] of [[stage.runtime,false],[stage.dev,true]])if(names.length)npm(['install','--package-lock-only','--ignore-scripts','--strict-peer-deps','--save-exact','--no-audit','--no-fund',...(dev?['--save-dev']:[]),...names]);
 npm(['ci','--ignore-scripts','--strict-peer-deps','--no-audit','--no-fund']);
 npm(['ls','--all']);
 if(apply){for(const name of ['package.json','package-lock.json'])await copyFile(join(dir,name),join(root,name));console.log('Manifest and verified lockfile written; run npm ci and builds in frontends.');}
 else console.log('Dependency resolution verified; no project files changed.');
}finally{await rm(dir,{recursive:true,force:true})}
