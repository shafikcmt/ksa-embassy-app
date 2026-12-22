const {chromium}=require('playwright');
const FPS=30,END=208;
async function open(){const b=await chromium.launch({args:['--allow-file-access-from-files']});const p=await b.newPage({viewport:{width:1920,height:1080}});const errs=[];p.on('pageerror',e=>errs.push(e.message));await p.goto('file://'+__dirname+'/anim.html');if(errs.length)throw new Error(errs.join('\n'));await p.evaluate(()=>ready());return [b,p]}
(async()=>{const mode=process.argv[2];
 if(mode==='still'){const [b,p]=await open();for(const t of process.argv.slice(3).map(Number)){await p.evaluate(t=>render(t),t);await p.screenshot({path:`still/${String(t).padStart(6,'0')}.jpg`,type:'jpeg',quality:80})}await b.close();return}
 const [w,n]=[+process.argv[3],+process.argv[4]];const total=END*FPS,a=Math.floor(total*w/n),z=Math.floor(total*(w+1)/n);
 const {spawn}=require('child_process');const ff=spawn('ffmpeg',['-loglevel','error','-y','-f','image2pipe','-framerate',String(FPS),'-i','-','-c:v','libx264','-preset','medium','-crf','19','-pix_fmt','yuv420p',`part${w}.mp4`],{stdio:['pipe','inherit','inherit']});
 const [b,p]=await open();
 for(let f=a;f<z;f++){await p.evaluate(t=>render(t),f/FPS);const img=await p.screenshot({type:'jpeg',quality:92});if(!ff.stdin.write(img))await new Promise(r=>ff.stdin.once('drain',r))}
 ff.stdin.end();await new Promise(r=>ff.on('close',r));await b.close();console.log('done',w)})();
