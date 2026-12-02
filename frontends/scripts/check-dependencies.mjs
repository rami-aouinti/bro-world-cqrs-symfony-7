import {readFile,mkdtemp,writeFile,rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {spawnSync} from 'node:child_process';
const base=JSON.parse(await readFile(new URL('../package.json',import.meta.url)));
const plan=JSON.parse(await readFile(new URL('../dependency-plan.json',import.meta.url)));
const dir=await mkdtemp(join(tmpdir(),'bro-world-deps-'));
try{
 for(const stage of plan.stages){
  for(const name of stage.runtime)base.dependencies[name]??='latest';
  for(const name of stage.dev)base.devDependencies[name]??='latest';
  await writeFile(join(dir,'package.json'),JSON.stringify(base,null,2));
  console.log('Checking '+stage.name);
  const result=spawnSync('npm',['install','--package-lock-only','--ignore-scripts','--strict-peer-deps','--no-audit','--no-fund'],{cwd:dir,stdio:'inherit'});
  if(result.status!==0){process.exitCode=1;break}
 }
}finally{await rm(dir,{recursive:true,force:true})}
