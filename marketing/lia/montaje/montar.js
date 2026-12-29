// node montar.js sentadilla [voz] [salida.mp4] — voz + dibujo de líneas + subtítulos sobre las imágenes de Lía.
// PUPPETEER=ruta de puppeteer-core · TRABAJO=carpeta temporal
const pp=require(process.env.PUPPETEER||'puppeteer-core'),fs=require('fs'),path=require('path'),{execFileSync:x}=require('child_process');
const nombre=process.argv[2]||'sentadilla',voz=process.argv[3]||'Mónica',out=process.argv[4]||path.join(__dirname,'../videos',nombre+'-explicado.mp4'),W=process.env.TRABAJO,FPS=24,solo=process.env.SOLO;
(async()=>{const esc=JSON.parse(fs.readFileSync(path.join(__dirname,nombre+'.json')));fs.mkdirSync(W+'/v',{recursive:true});fs.mkdirSync(W+'/o',{recursive:true});
 let T=0,pistas=[];for(const e of esc){e.t0=T;e.c=[];let t=.35;e.lineas.forEach((l,i)=>{const f=`${W}/v/${e.id}${i}.wav`;
   // Si existe voz/<escena><línea>.wav (voz definitiva) se usa esa; si no, la del Mac.
   const def=path.join(__dirname,'voz',e.id+i+'.wav');if(fs.existsSync(def))fs.copyFileSync(def,f);else x('say',['-v',voz,'-r','165','-o',f,'--data-format=LEI16@22050',l]);
   const d=+x('ffprobe',['-v','error','-show_entries','format=duration','-of','csv=p=0',f]);e.c.push(t);pistas.push([f,T+t]);t+=d+.3});e.d=t+(e.id==='fin'?1.2:.35);T+=e.d}
 const D={esc,dur:T,trabajo:'file://'+W};console.log('duración',T.toFixed(1));
 x('ffmpeg',['-v','error','-y',...pistas.flatMap(p=>['-i',p[0]]),'-filter_complex',pistas.map((p,i)=>`[${i}]aresample=48000,adelay=${Math.round(p[1]*1000)}:all=1[a${i}]`).join(';')+';'+pistas.map((_,i)=>`[a${i}]`).join('')+`amix=${pistas.length}:normalize=0,loudnorm=I=-16:TP=-1.5,aresample=48000,apad,atrim=0:${T}[o]`,'-map','[o]',W+'/voz.wav']);
 const b=await pp.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:'new',args:['--hide-scrollbars','--allow-file-access-from-files','--force-color-profile=srgb']});
 const N=Math.round(T*FPS),lista=solo?esc.flatMap(e=>[...e.c.slice(1).map(c=>e.t0+c-.15),e.t0+e.d-.2]):[...Array(N).keys()].map(i=>i/FPS);let sig=0;fs.rmSync(W+'/o',{recursive:true,force:true});fs.mkdirSync(W+'/o');
 await Promise.all([...Array(solo?2:6)].map(async()=>{const c=await b.createBrowserContext(),p=await c.newPage();await p.setViewport({width:720,height:1280});p.on('pageerror',e=>{console.error(e.message);process.exit(2)});await p.evaluateOnNewDocument(d=>{window.DATOS=d},D);await p.goto('file://'+path.join(__dirname,'montar.html'));await p.evaluate(()=>window.LISTO);
  while(sig<lista.length){const i=sig++;await p.evaluate(t=>window.render(t),lista[i]);await p.screenshot({path:`${W}/o/${String(i).padStart(4,'0')}.jpg`,type:'jpeg',quality:93})}}));await b.close();
 if(!solo)x('ffmpeg',['-v','error','-y','-framerate',FPS,'-i',W+'/o/%04d.jpg','-i',W+'/voz.wav','-c:v','libx264','-crf','22','-preset','medium','-pix_fmt','yuv420p','-c:a','aac','-b:a','96k','-shortest','-movflags','+faststart',out]);
 console.log('hecho')})().catch(e=>{console.error(e);process.exit(1)});
