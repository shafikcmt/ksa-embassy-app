const fs=require('fs'),path=require('path');
const NM=__dirname+'/node_modules/';
function fontCss(){let css='';for(const [p,ws] of [['plus-jakarta-sans',[400,500,600,700,800]],['hind-siliguri',[400,500,600,700]],['amiri',[400,700]]])for(const w of ws){css+=fs.readFileSync(NM+'@fontsource/'+p+'/'+w+'.css','utf8').replace(/url\(\.\/files\//g,'url(https://local.font/'+p+'/')}return css}
exports.routes=async ctx=>{
 await ctx.route('**/*',r=>{const u=new URL(r.request().url());
  if(u.host.startsWith('127.0.0.1'))return r.continue();
  if(u.host==='local.font'){const [,p,f]=u.pathname.split('/');return r.fulfill({path:NM+'@fontsource/'+p+'/files/'+f,headers:{'access-control-allow-origin':'*'}})}
  if(u.host==='cdn.jsdelivr.net'){const m=u.pathname.match(/\/npm\/(.+?)@[\d.]+\/(.*)/);if(m){const f=NM+m[1]+'/'+m[2];const alt=f.replace('.min.css','.css');const ff=fs.existsSync(f)?f:alt;if(fs.existsSync(ff))return r.fulfill({path:ff,headers:{'access-control-allow-origin':'*'},contentType:ff.endsWith('.css')?'text/css':ff.endsWith('.js')?'application/javascript':undefined})}}
  if(u.host==='fonts.bunny.net'||u.host==='fonts.googleapis.com')return r.fulfill({contentType:'text/css',body:fontCss()});
  return r.abort()})}
exports.fontCss=fontCss;
