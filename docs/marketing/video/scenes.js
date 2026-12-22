const M=DATA.meta, T=DATA.timing, END=DATA.end;
const S=i=>T[i].s, E=i=>T[i].e;
const cl=(x,a=0,b=1)=>Math.min(b,Math.max(a,x));
const ease=x=>{x=cl(x);return x<.5?4*x*x*x:1-Math.pow(-2*x+2,3)/2};
const out=x=>1-Math.pow(1-cl(x),3);
const back=x=>{x=cl(x);const c=1.6;return 1+(c+1)*Math.pow(x-1,3)+c*Math.pow(x-1,2)};
const prog=(t,a,d=.6)=>cl((t-a)/d);
const lerp=(a,b,p)=>a+(b-a)*p;
function kf(t,k){ if(t<=k[0][0])return k[0].slice(1);for(let i=1;i<k.length;i++)if(t<k[i][0]){const p=ease((t-k[i-1][0])/(k[i][0]-k[i-1][0]));return k[i].slice(1).map((v,j)=>lerp(k[i-1][j+1],v,p))}return k[k.length-1].slice(1)}
function el(tag,cls,parent,html){const e=document.createElement(tag);if(cls)e.className=cls;if(html!=null)e.innerHTML=html;parent&&parent.appendChild(e);return e}
const IMGS=[];
function img(src,parent){const i=el('img',null,parent);i.src=src;IMGS.push(i);return i}
const css=(e,o)=>Object.assign(e.style,o);
const scenes=[];
function scene(from,to,build){const root=el('div','sc',document.getElementById('stage'));const ups=[];build(root,f=>ups.push(f));scenes.push({from,to,root,ups})}

// floating chip: pops at time a, leaves at b
function chip(root,add,a,b,x,y,icon,text){const c=el('div','chip',root,`<b>${icon}</b>${text}`);css(c,{left:x+'px',top:y+'px'});
 add(t=>{const p=back(prog(t,a,.55)),q=prog(t,b,.35);c.style.opacity=cl(prog(t,a,.25)-q);c.style.transform=`translateY(${(1-p)*50+Math.sin(t*1.8+x)*4}px) scale(${.8+.2*p})`})}
function tag(root,text){el('div','tag',root,text)}
// browser window showing screenshots
function win(root,add,o){
 const w=el('div','win',root);const bar=el('div','bar',w,`<i></i><i></i><i></i><span class="url">ksa.shafiqul.dev${o.path||''}</span>`);
 const view=el('div','view',w);const cam=el('div','cam',view);const W=2160,H=o.h||1215;css(cam,{width:W+'px',height:H+'px'});
 const layers=o.imgs.map(([a,src])=>{const i=img(src,cam);return [a,i]});
 add(t=>{ layers.forEach(([a,i],n)=>i.style.opacity=n==0?1:prog(t,a,o.fade??.12));
  const [cx,cy,z]=kf(t,o.cam||[[0,1080,H/2,1]]);const s=1536/W*z;
  const tx=cl(768-cx*s,1536-W*s,0),ty=cl(432-cy*s,Math.min(0,864-H*s),0);cam.style.transform=`translate(${tx}px,${ty}px) scale(${s})`;
  const p=out(prog(t,o.from-.3,.7));w.style.transform=`perspective(1800px) rotateX(${(1-p)*9}deg) translateY(${(1-p)*70}px) scale(${.93+.07*p})`;w.style.opacity=prog(t,o.from-.3,.3)});
 return {cam,w}}
// reveal rectangle from another screenshot, with glow
function reveal(cam,add,src,r,a,H=1215,glow=true){const d=el('div','cr',cam);const [x,y,w,h]=r;css(d,{left:x-3+'px',top:y-3+'px',width:w+6+'px',height:h+6+'px'});const i=img(src,d);css(i,{left:-(x-3)+'px',top:-(y-3)+'px'});
 const g=glow&&el('div','hl',cam);if(g)css(g,{left:x-4+'px',top:y-4+'px',width:w+8+'px',height:h+8+'px'});
 add(t=>{d.style.opacity=prog(t,a,.25);if(g)g.style.opacity=cl(prog(t,a,.2)-prog(t,a+1.3,.6))})}
function box(cam,add,r,a,b,color){const g=el('div','hl',cam);const [x,y,w,h]=r;css(g,{left:x+'px',top:y+'px',width:w+'px',height:h+'px'});if(color)css(g,{borderColor:color,boxShadow:`0 0 0 8px ${color}33,0 0 40px ${color}88`});
 add(t=>{const p=out(prog(t,a,.5));g.style.opacity=cl(prog(t,a,.3)-prog(t,b,.3));g.style.transform=`scale(${1.08-.08*p})`})}
const CUR='<svg viewBox="0 0 24 24" width="100%" height="100%"><path d="M4 2l16 10-7 1.3L9.5 20z" fill="#111827" stroke="#fff" stroke-width="1.6"/></svg>';
function cursor(cam,add,keys,clicks=[],size=56){const rips=clicks.map(c=>{const r=el('div','rip',cam);return [c,r]});const c=el('div','cursor',cam,CUR);css(c,{width:size+'px',height:size+'px'});
 add(t=>{const [x,y]=kf(t,keys);let s=1;rips.forEach(([ct,r])=>{const p=prog(t,ct,.55);const [rx,ry]=kf(ct,keys);css(r,{left:rx+'px',top:ry+'px',opacity:p>0&&p<1?1-p:0,transform:`scale(${.2+p*1.4})`});if(Math.abs(t-ct)<.15)s=.82});
  c.style.opacity=cl(prog(t,keys[0][0],.3));c.style.transform=`translate(${x-6}px,${y-4}px) scale(${s})`})}
const mid=r=>[r[0]+r[2]/2,r[1]+r[3]/2];
// typing sequence of screenshots between a and b
const typ=(pre,n,a,b)=>Array.from({length:n},(_,k)=>[lerp(a,b,(k+1)/n),`shots/${pre}_${k+1}.png`]);
function page(root,src,x,y,w,h){const p=el('div','page',root);css(p,{left:x+'px',top:y+'px',width:w+'px'});if(h)p.style.height=h+'px';img(src,p);return p}
function fly(p,add,a,rot=0,from=200,b=1e9){add(t=>{const q=back(prog(t,a,.7));p.style.opacity=cl(prog(t,a,.25)-prog(t,b,.3));p.style.transform=`translateY(${(1-q)*from+Math.sin(t*1.3+a)*5}px) rotate(${rot*q}deg)`})}
function big(root,add,a,b,y,html,size,extra){const d=el('div','c',root,html);css(d,{top:y+'px',fontSize:size+'px',fontWeight:800,lineHeight:1.35,...extra});
 add(t=>{const p=out(prog(t,a,.6));d.style.opacity=cl(p-prog(t,b,.35));d.style.transform=`translateY(${(1-p)*40}px)`})}
const LOGO=(s)=>`<div style="display:inline-grid;place-items:center;width:${s}px;height:${s}px;border-radius:${s*.27}px;background:linear-gradient(135deg,#2563eb,#7c3aed);box-shadow:0 20px 60px rgba(99,102,241,.6)"><svg width="${s*.55}" height="${s*.55}" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linejoin="round"><path d="M6 2h9l4 4v16H6z"/><path d="M14 2v5h5M9 12h7M9 16h5"/></svg></div>`;

/* 0 — the problem */
scene(0,S(3),(root,add)=>{
 const files=['Passport','Visa','MOFA','Medical','BMET','Agreement','Delivery','Invoice','Passport','Visa','MOFA','Checklist','Medical','Due','Photo','Form'];
 files.forEach((f,i)=>{const d=el('div','page',root,`<div style="padding:18px;color:#334155;font-weight:800;font-size:22px">${f}<div style="margin-top:14px;height:9px;background:#cbd5e1;border-radius:5px"></div><div style="margin-top:10px;height:9px;width:70%;background:#e2e8f0;border-radius:5px"></div><div style="margin-top:10px;height:9px;width:85%;background:#e2e8f0;border-radius:5px"></div><div style="margin-top:22px;font-size:17px;color:#6366f1">A0000${1000+i*7}</div></div>`);
  css(d,{width:'190px',height:'230px',left:(i%8)*235+80+'px',top:(i<8?50:700)+((i*53)%90)+'px'});
  add(t=>{const p=back(prog(t,.1+i*.12,.6));d.style.opacity=.9*prog(t,.1+i*.12,.2)*(1-prog(t,E(2)-.1,.5));d.style.transform=`translateY(${(1-p)*-260+Math.sin(t*1.4+i)*12}px) rotate(${Math.sin(i*2.3)*13+Math.sin(t+i)*3}deg) scale(${p})`})});
 big(root,add,.15,S(1)-.1,400,'সৌদি ভিসার কাজ মানেই <span class="grad">অনেক ফাইল</span>',86);
 big(root,add,S(1),S(2)-.1,370,'একই তথ্য, <span class="grad">বারবার টাইপ</span>',86);
 for(let i=0;i<3;i++){const d=el('div','chip',root,'<b>⌨</b><span style="font-family:monospace;font-size:36px"></span>');css(d,{left:330+i*450+'px',top:540+'px'});const sp=d.querySelector('span');
  add(t=>{const a=S(1)+i*.7;d.style.opacity=cl(prog(t,a,.3)-prog(t,S(2)-.3,.3));sp.textContent='A00012345'.slice(0,Math.floor(cl(t-a,0,1)*9))+'▍'})}
 big(root,add,S(2),E(2),330,'কাজ কোথায় <span class="grad">আটকে?</span>',92);
 big(root,add,S(2)+2.4,E(2),480,'কার কাছে <span class="grad">কত বাকি?</span>',92);
});
/* 1 — logo */
scene(S(3),S(4),(root,add)=>{
 const l=el('div','c',root,LOGO(190));l.style.top='230px';
 add(t=>{const p=back(prog(t,S(3),.8));l.style.transform=`scale(${p}) rotate(${(1-p)*-40}deg)`});
 big(root,add,S(3)+.5,1e9,470,'VisaDesk<span class="grad">Pro</span>',124);
 big(root,add,S(3)+1.3,1e9,660,'সব কাজ, এক ড্যাশবোর্ডে',52,{fontWeight:600,color:'#c7d2fe'});
});
/* 2 — login */
scene(S(4),S(6),(root,add)=>{
 const e=M.lg_email.rect,p=M.lg_pass.rect,b=M.lg_btn;const click=E(5)-.35;
 const w=win(root,add,{from:S(4),path:'/login',imgs:[[0,'shots/lg_email_0.png'],...typ('lg_email',M.lg_email.n,S(5),S(5)+1.1),...typ('lg_pass',M.lg_pass.n,S(5)+1.35,S(5)+2.05)],cam:[[S(4),1080,607,1],[S(5),mid(p)[0],mid(p)[1],1.5]]});
 cursor(w.cam,add,[[S(4)+.3,1100,900],[S(5),...mid(e)],[S(5)+1.2,...mid(p)],[click-.05,...mid(b)]],[S(5),S(5)+1.25,click]);
 tag(root,'লগ ইন');
});
/* 3 — dashboard + passenger search */
scene(S(6),S(9),(root,add)=>{
 const a=S(6),n=M.ds.n,s=M.ds.rect,btn=M.ds_btn;
 const w=win(root,add,{from:a,path:'/dashboard',imgs:[[0,'shots/ds_0.png'],...typ('ds',n,S(8)+1.2,S(8)+3),[S(8)+3.7,'shots/ds_result.png']],
  cam:[[a,1080,607,1],[S(7),1080,607,1],[S(7)+1,1080,560,1.1],[E(7),1080,560,1.1],[S(8)+.8,1080,900,1.06]]});
 box(w.cam,add,[34,459,682,267],S(7)+.6,S(7)+2.6);box(w.cam,add,[736,459,682,267],S(7)+2.4,E(7));
 box(w.cam,add,[45,985,2070,190],S(8)+4,1e9);
 cursor(w.cam,add,[[S(8),1700,700],[S(8)+1,...mid(s)],[S(8)+3,...mid(s)],[S(8)+3.5,...mid(btn)]],[S(8)+1.1,S(8)+3.6]);
 tag(root,'ড্যাশবোর্ড');
 chip(root,add,S(7)+.9,E(7),260,800,'👥','মোট HR রেকর্ড');chip(root,add,S(7)+2.6,E(7),760,800,'📋','Embassy List');
 chip(root,add,S(8)+4.2,1e9,1190,300,'🔍','এক সার্চেই অবস্থা');
});
/* 4 — HR auto-fill */
scene(S(9),S(15),(root,add)=>{
 const a=S(9),box0=M.hr_box,save=M.hr_save,H=3900;
 const F=M.hr_fields.filter(f=>f.id!=='hrErp-passport');
 const get=id=>F.find(f=>f.id===id);
 const fy=id=>mid(get(id).r)[1];
 const w=win(root,add,{from:a,path:'/hr/create',h:H,imgs:[[0,'shots/hr_empty.png'],[S(10)+.3,'shots/hr_t1.png'],[S(10)+.8,'shots/hr_t2.png'],[S(10)+1.3,'shots/hr_t3.png']],
  cam:[[a,1080,607,1],[S(10),mid(box0)[0]+260,mid(box0)[1],1.45],[S(11),mid(box0)[0]+260,mid(box0)[1],1.45],[S(11)+1,1080,fy('passport_number')+200,1.12],[S(11)+3.2,1080,fy('passport_number')+200,1.12],[S(11)+4.2,1080,fy('full_name_en')+200,1.12],[S(12)-.3,1080,fy('full_name_en')+200,1.12],[S(12)+.3,900,fy('passport_expiry_date'),1.35],[E(12),900,fy('passport_expiry_date'),1.35],[S(13)+.7,1080,fy('profession_en'),1.3],[E(13),1080,fy('profession_en'),1.3],[S(14)+1,1080,fy('visa_number'),1.0],[S(14)+1.8,1080,H,1]]});
 const early=['passport_number','passport_issue_date','passport_expiry_date'],late=['profession_en','profession_ar'];
 const first=F.filter(f=>early.includes(f.id));const rest=F.filter(f=>!early.includes(f.id)&&!late.includes(f.id));
 first.forEach((f,i)=>reveal(w.cam,add,'shots/hr_full.png',f.r,S(11)+1+i*.45));
 const names=rest.filter(f=>mid(f.r)[1]<fy('visa_number')-100),visa=rest.filter(f=>!names.includes(f));
 names.forEach((f,i)=>reveal(w.cam,add,'shots/hr_full.png',f.r,S(11)+4+i*.35));
 late.forEach((id,i)=>reveal(w.cam,add,'shots/hr_full.png',get(id).r,S(13)+.8+i*1));
 visa.forEach((f,i)=>reveal(w.cam,add,'shots/hr_full.png',f.r,S(11)+5.8+i*.15,H,false));
 box(w.cam,add,get('passport_expiry_date').r,S(12)+.4,E(12)+.3,'#f59e0b');
 cursor(w.cam,add,[[a+.3,1400,900],[S(10),...mid(box0)],[S(11),...mid(box0)],[S(11)+.8,1900,700]],[S(10)+.1]);
 tag(root,'নতুন HR রেকর্ড');
 chip(root,add,S(10)+.2,S(11)+.6,1050,320,'🛂','শুধু পাসপোর্ট নম্বর');
 chip(root,add,S(11)+1.4,E(11),1320,170,'⚡','অটো ফিল');
 chip(root,add,S(12)+.3,E(12)+.2,1180,620,'📅','মেয়াদ নিজেই হিসাব');
 chip(root,add,S(13)+1,E(13)+.2,1180,250,'ع','Driver → سائق');
 chip(root,add,S(14)+1.6,1e9,1200,720,'💾','সেভ');
});
/* 5 — HR prints */
scene(S(15),S(17),(root,add)=>{
 const docs=[['app','অ্যাপ্লিকেশন ফর্ম'],['fwd','ফরোয়ার্ডিং লেটার'],['agr','এগ্রিমেন্ট'],['chk','চেকলিস্ট']];
 tag(root,'এক ক্লিকে প্রিন্ট');
 docs.forEach(([d,l],i)=>{const x=80+i*450,a=S(15)+1.7+i*.95;const p=page(root,`pdf/${d}-1.png`,x,190,410,580);fly(p,add,S(15)+.15+i*.25,(i-1.5)*1.6,500);
  const g=el('div','hl',root);css(g,{left:x-6+'px',top:'184px',width:'422px',height:'592px'});add(t=>g.style.opacity=cl(prog(t,a,.2)-prog(t,a+.9,.3)));
  const b=el('div','lbl',root,l);css(b,{left:x+'px',width:'410px',top:'810px'});add(t=>b.style.opacity=prog(t,a,.3))});
 chip(root,add,S(16),1e9,760,50,'▮▯▮','বারকোড সহ');
});
/* 6 — Embassy list */
scene(S(17),S(20),(root,add)=>{
 const a=S(17);const times=[S(18)+.2,S(18)+.8,S(18)+1.4,S(18)+2];
 const w=win(root,add,{from:a,path:'/embassy-lists/create',imgs:[[0,'shots/el_0.png'],...times.map((t,i)=>[t,`shots/el_${i+1}.png`])],
  cam:[[a,1080,607,1],[S(18),1080,700,1.05],[S(18)+2.4,1080,700,1.05],[S(18)+3,1500,600,1.35]]});
 cursor(w.cam,add,[[a+.5,900,400],...times.map((t,i)=>[t-.1,...mid(M.el[i])]),[S(18)+3.2,...mid(M.el_save)]],[...times,E(18)]);
 tag(root,'Embassy List');
 chip(root,add,S(18)+.4,S(19),260,800,'✓','যাত্রী বাছাই');chip(root,add,S(18)+2.8,S(19),760,800,'↕','সিরিয়াল সাজান');
 const dim=el('div',null,root);css(dim,{position:'absolute',inset:0,background:'rgba(6,10,35,.72)'});add(t=>dim.style.opacity=prog(t,S(19),.4));
 const p1=page(root,'pdf/elist-1.png',290,160,880);fly(p1,add,S(19)+.1,-2,600);
 const p2=page(root,'pdf/elist-2.png',1040,230,620);fly(p2,add,S(19)+.5,3,600);
 chip(root,add,S(19)+1,1e9,760,840,'🖨','প্রিন্ট / PDF');
});
/* 7a — MOFA application: check */
scene(S(20),S(24),(root,add)=>{
 const a=S(20),r=M.ma.rect,btn=M.ma_btn,click=S(21)+4.4,H=3000;
 const F=M.ma_fields.filter(f=>!['lk_passport'].includes(f.id));
 const w=win(root,add,{from:a,path:'/erp/mofa-application/add',h:H,imgs:[[0,'shots/ma_empty.png'],[S(21)-.3,'shots/ma_0.png'],...typ('ma',M.ma.n,S(21)+.3,S(21)+2.6)],
  cam:[[a,1080,607,1],[S(21),1150,mid(r)[1]+150,1.3],[click+.3,1150,mid(r)[1]+150,1.3],[click+1.2,1150,760,1.08],[E(22),1150,900,1.08]]});
 F.forEach((f,i)=>reveal(w.cam,add,'shots/ma_full.png',f.r,i<2?click+.15:S(22)+.1+(i-2)*.22,H));
 cursor(w.cam,add,[[a+.6,1500,900],[S(21)+.2,...mid(r)],[S(21)+3.4,...mid(r)],[click-.1,...mid(btn)],[S(22)+1,...mid(btn)],[S(23)+.1,520,1320]],[S(21)+.25,click,S(23)+.25]);
 tag(root,'MOFA Application');
 chip(root,add,S(21)+.5,click-.4,300,780,'🪪','Passport · Visa No · Sponsor ID');
 chip(root,add,click,S(22),1250,420,'✓','Check');
 chip(root,add,S(22)+.8,E(22),1240,760,'⚡','ফর্ম নিজেই পূরণ');
 chip(root,add,S(23)+.3,1e9,330,800,'💾','সেভ হয়েছে');
});
/* 7b — photo + PDF */
scene(S(24),S(27),(root,add)=>{
 tag(root,'MOFA Application');
 const g=el('div','glass',root);css(g,{left:'130px',top:'240px',width:'520px',height:'560px'});
 el('div',null,g,'<div style="text-align:center;font-size:46px;font-weight:800;margin-top:40px">Enjaz</div><div style="text-align:center;font-size:26px;color:#c7d2fe">ভিসার ছবি</div>');
 const ring=el('div',null,g);css(ring,{position:'absolute',left:'140px',top:'180px',width:'240px',height:'290px',borderRadius:'20px',border:'4px dashed rgba(255,255,255,.45)'});
 const ok=el('div',null,g,'● লগ ইন আছে');css(ok,{position:'absolute',left:0,right:0,bottom:'30px',textAlign:'center',fontSize:'28px',color:'#4ade80',fontWeight:700});
 add(t=>{const p=out(prog(t,S(24),.6));g.style.opacity=p*(1-prog(t,S(25)+.5,.5));g.style.transform=`translateX(${(1-p)*-80}px)`});
 const sheet=page(root,'pdf/mofa-1.png',760,70,640,850);
 const hide=el('div',null,sheet);css(hide,{position:'absolute',left:'268px',top:'24px',width:'104px',height:'124px',background:'#fff',border:'3px dashed #94a3b8'});
 const scan=el('div',null,sheet);css(scan,{position:'absolute',left:0,right:0,height:'8px',background:'#6366f1',boxShadow:'0 0 40px 14px rgba(99,102,241,.6)'});
 const landT=S(24)+4.6;
 add(t=>{const p=out(prog(t,S(24)+.6,.8));sheet.style.opacity=p;sheet.style.transform=`translateX(${(1-p)*200+lerp(0,0,0)}px)`;
  hide.style.opacity=1-prog(t,landT,.1);
  const q=prog(t,S(25)+.1,1.9);scan.style.opacity=q>0&&q<1?1:0;scan.style.top=ease(q)*850+'px';sheet.style.filter=t<S(25)?'grayscale(.6) brightness(.93)':`grayscale(${.6*(1-q)})`});
 // flying photo
 const ph=el('div','page',root);css(ph,{width:'232px',height:'282px'});const i=img('avatar.jpg',ph);i.style.height='100%';
 add(t=>{const appear=back(prog(t,S(24)+2.6,.6)),f=ease(prog(t,landT-1,1));const x=lerp(276,760+268,f),y=lerp(424,70+24,f)-Math.sin(f*Math.PI)*120;
  css(ph,{left:x+'px',top:y+'px',transformOrigin:'0 0',transform:`scale(${lerp(appear,104/232,f)})`,opacity:t<S(24)+2.6?0:1-prog(t,landT+.05,.1)})});
 const glow=el('div','hl',root);css(glow,{left:'1022px',top:'88px',width:'116px',height:'136px'});add(t=>glow.style.opacity=cl(prog(t,landT,.15)-prog(t,landT+1.2,.4)));
 const p2=page(root,'pdf/mofa-2.png',1330,200,400,560);fly(p2,add,S(25)+2,5,400);
 const p3=page(root,'pdf/mofa-3.png',1450,290,400,560);fly(p3,add,S(25)+2.4,9,400);
 chip(root,add,S(24)+2.8,landT,190,850,'📷','ছবি নিজে থেকেই আসে');
 chip(root,add,S(25)+1.8,S(26),140,450,'📄','সম্পূর্ণ PDF তৈরি');
 chip(root,add,S(26)+.1,1e9,150,380,'⬇','ডাউনলোড');chip(root,add,S(26)+.7,1e9,150,500,'🖨','প্রিন্ট');
});
/* 8 — ERP pipeline */
scene(S(27),S(31),(root,add)=>{
 tag(root,'ERP — পুরো প্রসেস');
 big(root,add,S(27),1e9,110,'এক সিস্টেমে <span class="grad">পুরো প্রসেস</span>',66);
 const st=[['medical','Medical','মেডিকেল'],['mofa','MOFA','মোফা'],['visa','Visa Stamping','স্ট্যাম্পিং'],['bmet','BMET','ক্লিয়ারেন্স'],['delivery','Delivery','ডেলিভারি']];
 const line=el('div',null,root);css(line,{position:'absolute',left:'210px',top:'640px',height:'10px',borderRadius:'5px',background:'linear-gradient(90deg,#2563eb,#a855f7,#22c55e)'});
 add(t=>line.style.width=1500*ease(prog(t,S(28),5))+'px');
 st.forEach(([s,n,bn],i)=>{const x=40+i*372,a=S(28)+.1+i*1.15;const p=page(root,`shots/${s}.png`,x,300,352,198);fly(p,add,a,0,120);
  const d=el('div','lbl',root,`<div style="margin:0 auto 14px;width:64px;height:64px;border-radius:50%;background:#fff;color:#4f46e5;display:grid;place-items:center;font-size:30px">${i+1}</div>${n}<div style="font-size:22px;color:#c7d2fe">${bn}</div>`);css(d,{left:x+'px',width:'352px',top:'613px'});
  add(t=>{const q=back(prog(t,a,.5));d.style.opacity=prog(t,a,.3);d.style.transform=`scale(${.7+.3*q})`});
  if(i>1){const g=el('div','hl',root);css(g,{left:x-6+'px',top:'294px',width:'364px',height:'210px'});add(t=>g.style.opacity=prog(t,S(29)+1.4+(i-2)*.7,.3))}});
 const pk=el('div','chip',root,'<b>👤</b>MD SABBIR ALAM');pk.style.top='810px';
 add(t=>{const f=ease(prog(t,S(29)+.6,3));pk.style.left=lerp(380,1420,f)+'px';pk.style.opacity=cl(prog(t,S(29),.3)-prog(t,E(30),.3))});
 const g1=el('div','hl',root);css(g1,{left:'406px',top:'294px',width:'364px',height:'210px',borderColor:'#f59e0b'});add(t=>g1.style.opacity=prog(t,S(29)+.2,.3));
 chip(root,add,S(30),1e9,710,900-60,'✓','বারবার লেখার দরকার নেই');
});
/* 9 — invoice + voucher */
scene(S(31),S(33),(root,add)=>{
 const w=win(root,add,{from:S(31),path:'/erp/invoices',imgs:[[0,'shots/invoices.png'],[S(32),'shots/inv_show.png']],fade:.4,cam:[[S(31),1080,607,1],[S(32)+.5,1080,607,1],[E(32),1000,700,1.15]]});
 tag(root,'ইনভয়েস');
 const p=page(root,'pdf/inv-1.png',1220,170,560,720);fly(p,add,S(32)+1.2,3,500);
 chip(root,add,S(32)+.2,1e9,240,800,'🧾','ইনভয়েস তৈরি');
});
scene(S(33),S(35),(root,add)=>{
 const a=S(33),times=[a+.7,a+1.5,a+2.4,a+3.2];const rs=M.pv;
 const w=win(root,add,{from:a,path:'/erp/payment-vouchers/create',imgs:[[0,'shots/pv_0.png'],...times.map((t,i)=>[t,`shots/pv_${i+1}.png`])],cam:[[a,1080,607,1],[a+.8,1080,640,1.22]]});
 rs.forEach((r,i)=>box(w.cam,add,r,times[i]-.2,times[i]+.7));
 cursor(w.cam,add,[[a+.2,1600,900],...times.map((t,i)=>[t-.15,rs[i][0]+90,mid(rs[i])[1]]),[a+4.3,...mid(M.pv_btn)]],[...times,a+4.4]);
 tag(root,'পেমেন্ট ভাউচার');
 const p=page(root,'pdf/pv-1.png',1180,130,600,780);fly(p,add,S(34),3,600);
 chip(root,add,S(34)+.3,1e9,250,800,'🖨','প্রিন্ট করে হাতে দিন');
});
/* 10 — accounts */
scene(S(35),S(37),(root,add)=>{
 const d=S(37)-S(35);const t2=S(36),t3=S(36)+2.3,t4=S(36)+3.9,t5=S(36)+5.3;
 win(root,add,{from:S(35),path:'/erp',imgs:[[0,'shots/khata.png'],[t2,'shots/expenses.png'],[t4,'shots/due.png'],[t5,'shots/pl.png']],fade:.35,cam:[[S(35),1080,607,1],[S(37),1180,640,1.14]]});
 tag(root,'হিসাব-নিকাশ');
 chip(root,add,S(35)+.4,t2,1220,800,'📒','এজেন্ট খাতা');chip(root,add,t2+.1,t3,1220,800,'💸','অফিসের খরচ');chip(root,add,t3,t4,1220,800,'$','ডলার কেনার হিসাব');chip(root,add,t4,t5,1220,800,'⏳','বকেয়ার তালিকা');chip(root,add,t5,1e9,1220,800,'📈','লাভ ও ক্ষতি');
});
/* 11 — ERP dashboard */
scene(S(37),S(39),(root,add)=>{
 const a=S(37);const w=win(root,add,{from:a,path:'/erp',imgs:[[0,'shots/erp.png']],cam:[[a,1080,607,1],[a+1.4,1270,420,1.22],[S(38),1270,420,1.22],[S(38)+1.2,1080,607,1]]});
 const cards=[[422,1.3],[850,2.9],[1282,4.3],[1711,5.6]];
 cards.forEach(([x,off],i)=>box(w.cam,add,[x,240,412,152],a+off,i<3?a+cards[i+1][1]:S(38)));
 tag(root,'ERP ড্যাশবোর্ড');
 chip(root,add,a+1.4,a+2.9,300,780,'৳','কত আদায়');chip(root,add,a+2.9,a+4.3,620,780,'⏳','কত বাকি');chip(root,add,a+4.3,a+5.6,940,780,'💸','এই মাসের খরচ');chip(root,add,a+5.6,S(38),1220,780,'🛂','ডেলিভারি বাকি');
 chip(root,add,S(38)+.3,1e9,700,800,'🔄','হিসাব অটো আপডেট');
});
/* 12 — attendance */
scene(S(39),S(43),(root,add)=>{
 const a=S(39),click=S(41)+1.8,H=1215;
 const w=win(root,add,{from:a,path:'/attendance',imgs:[[0,'shots/at_0.png'],[click+.2,'shots/at_1.png'],[S(42)+.2,'shots/attrep.png']],fade:.3,cam:[[a,1080,607,1],[S(41),1080,607,1],[S(41)+1,1550,330,1.45],[click+.8,1550,330,1.45],[click+1.5,1080,900,1.15],[S(42),1080,607,1],[E(42),1080,720,1.12]]});
 const b=M.at_btn;cursor(w.cam,add,[[S(41),1500,800],[click-.2,...mid(b)],[click+1,...mid(b)],[click+2,2100,1200]],[click]);
 tag(root,'অ্যাটেন্ডেন্স');
 chip(root,add,S(40)+.2,S(41),600,800,'🗓','শিফট ও ছুটির দিন');chip(root,add,click+.2,S(42),300,800,'✓','এক ক্লিকে চেক ইন / আউট');
 chip(root,add,S(42)+.4,1e9,260,840,'⏱','সময়মতো');chip(root,add,S(42)+1.7,1e9,620,840,'⚠','দেরি');chip(root,add,S(42)+2.9,1e9,900,840,'✈','ছুটি');chip(root,add,S(42)+3.9,1e9,1180,840,'📊','সব রিপোর্টে');
});
/* 13 — offer: monthly package */
function card(root,add,a,x,y,w,h,html){const g=el('div','glass',root,html);css(g,{left:x+'px',top:y+'px',width:w+'px',height:h+'px',textAlign:'center'});add(t=>{const p=back(prog(t,a,.7));g.style.opacity=prog(t,a,.3);g.style.transform=`translateY(${(1-p)*90}px)`});return g}
scene(S(43),S(45),(root,add)=>{
 big(root,add,S(43),1e9,90,'আমরা <span class="grad">সফটওয়্যার</span> তৈরি করি',82);
 big(root,add,S(43)+2.6,1e9,230,'VisaDeskPro ব্যবহারের জন্য প্রস্তুত',46,{color:'#c7d2fe',fontWeight:600});
 const items=['HR রেকর্ড ও অটো ফিল','Embassy List','MOFA Application','ERP ও হিসাব','অ্যাটেন্ডেন্স'];
 card(root,add,S(43)+1,560,340,800,560,`<div style="margin-top:36px">${LOGO(90)}</div><div style="font-size:54px;font-weight:800;margin-top:8px">মাসিক প্যাকেজ</div>`+items.map(i=>`<div class="it" style="font-size:31px;margin-top:8px"><span style="color:#4ade80">✓</span> ${i}</div>`).join(''));
 const rows=root.querySelectorAll('.it');add(t=>rows.forEach((r,i)=>r.style.opacity=prog(t,S(43)+1.8+i*.4,.3)));
 const s=el('div','chip',root,'<b>🚀</b>আজই শুরু করুন');css(s,{left:'1300px',top:'560px'});add(t=>{const p=back(prog(t,S(44)+1.6,.6));s.style.opacity=prog(t,S(44)+1.6,.2);s.style.transform=`scale(${p*(1+.04*Math.sin(t*6))}) rotate(-4deg)`});
});
/* 14 — custom ERP */
scene(S(45),S(48),(root,add)=>{
 big(root,add,S(45),1e9,110,'আপনার আইডিয়া, <span class="grad">আপনার সফটওয়্যার</span>',80);
 big(root,add,S(45)+2,1e9,250,'কাজের ধরন আলাদা? কাস্টম ERP বানিয়ে নিন',42,{color:'#c7d2fe',fontWeight:600});
 [['💡','আপনার পরিকল্পনা','আপনি শুধু বলুন',S(46)],['✏️','ডিজাইন','আপনার মতো করে',S(47)],['🚀','আপনার ERP','তৈরি করে দেবো',S(47)+1.6]].forEach(([i,h,s,a],n)=>{
  card(root,add,Math.min(a,S(45)+3+n*.5),190+n*560,420,420,400,`<div style="font-size:110px;margin-top:40px">${i}</div><div style="font-size:44px;font-weight:800">${h}</div><div style="font-size:30px;color:#c7d2fe">${s}</div>`);
  const g=el('div','hl',root);css(g,{left:190+n*560+'px',top:'420px',width:'420px',height:'400px',borderRadius:'26px',borderColor:'#a855f7'});add(t=>g.style.opacity=cl(prog(t,a,.3)-(n<2?prog(t,a+1.6,.4):0)));
  if(n<2){const ar=el('div',null,root,'➜');css(ar,{position:'absolute',left:642+n*560+'px',top:'585px',fontSize:'56px',color:'#a5b4fc'});add(t=>ar.style.opacity=prog(t,S(45)+3.4+n*.5,.4))}});
});
/* 15 — contact */
scene(S(48),END+1,(root,add)=>{
 const a=S(48);const l=el('div','c',root,LOGO(130));l.style.top='60px';add(t=>l.style.transform=`scale(${back(prog(t,a,.7))})`);
 big(root,add,a+.2,1e9,215,'VisaDesk<span class="grad">Pro</span>',90);
 big(root,add,a+.5,1e9,350,'ডেমো দেখতে আজই যোগাযোগ করুন',56);
 const row=(y,at,ic,label,val)=>{const d=el('div','chip',root,`<b style="width:74px;height:74px;font-size:38px">${ic}</b><div style="line-height:1.15"><div style="font-size:24px;color:#64748b">${label}</div><div style="font-size:52px;font-weight:800">${val}</div></div>`);css(d,{left:'560px',width:'800px',top:y+'px'});
  add(t=>{const p=back(prog(t,at,.6));d.style.opacity=prog(t,at,.25);d.style.transform=`translateY(${(1-p)*60}px)`})};
 row(480,a+.8,'📞','Phone / WhatsApp','01768987779');row(615,a+1.2,'🌐','Website','www.shafiqul.dev');row(750,a+1.6,'▶','Software','ksa.shafiqul.dev');
 big(root,add,a+4,1e9,890,'ধন্যবাদ',48,{color:'#c7d2fe'});
});

const sub=document.querySelector('#sub span');
window.render=function(t){
 [['b1',-200,-200,.11,0],['b2',1500,500,.09,2],['b3',600,800,.13,4]].forEach(([id,x,y,f,o])=>css(document.getElementById(id),{left:x+Math.sin(t*f*2+o)*220+'px',top:y+Math.cos(t*f*2.4+o)*140+'px'}));
 document.getElementById('grid').style.transform=`translate(${(t*9)%64}px,${(t*5)%64}px)`;
 scenes.forEach(s=>{const lo=s.from-.3,hi=s.to; const on=t>=lo&&t<hi; s.root.style.display=on?'block':'none';if(!on)return;
  s.root.style.zIndex=Math.round(s.from*10);s.ups.forEach(f=>f(t));
  s.root.style.opacity=s.to>END?prog(t,lo,.3):cl(prog(t,lo,.3))*(1-prog(t,s.to-.3,.3))});
 let c=null;for(const x of T){if(t>=x.s-.15&&t<x.e+.25)c=x}
 const last=c&&c.i>=48; sub.style.display=c&&!last?'inline-block':'none';if(c){sub.textContent=c.cap||c.t;sub.style.fontSize=sub.textContent.length>100?'26px':'32px';sub.style.maxWidth='1880px'}
 document.getElementById('prog').style.width=1920*cl(t/END)+'px';
};
window.ready=()=>Promise.all([document.fonts.ready,...IMGS.map(i=>i.decode().catch(e=>{throw new Error('bad image '+i.src)}))]);
