const {chromium}=require('playwright');const c=require('./common');const fs=require('fs');
const meta={};
(async()=>{const b=await chromium.launch();const ctx=await b.newContext({viewport:{width:1440,height:810},deviceScaleFactor:1.5,acceptDownloads:true});await c.routes(ctx);const p=await ctx.newPage();
const B='http://127.0.0.1:8765';const wait=(t=700)=>p.waitForTimeout(t);
const snap=async(n)=>{await wait(350);await p.screenshot({path:'shots/'+n+'.png'})};
const rect=async sel=>{const r=await p.locator(sel).first().boundingBox();return r&&[r.x*1.5,r.y*1.5,r.width*1.5,r.height*1.5]};
const fields=()=>p.evaluate(()=>[...document.querySelectorAll('input,select,textarea')].filter(e=>e.offsetParent&&!['hidden','checkbox','radio','submit'].includes(e.type)).map(e=>{const r=e.getBoundingClientRect();return{id:e.name||e.id,v:e.value,r:[r.x*1.5,(r.y+scrollY)*1.5,r.width*1.5,r.height*1.5]}}));
const typing=async(sel,text,prefix)=>{meta[prefix]={rect:await rect(sel),n:0};await snap(prefix+'_0');let k=0;for(let i=0;i<text.length;i++){await p.locator(sel).first().pressSequentially(text[i]);if(i%2==1||i==text.length-1){k++;await p.waitForTimeout(40);await p.screenshot({path:`shots/${prefix}_${k}.png`})}}meta[prefix].n=k};
const step=async(n,f)=>{try{await f();console.log('ok',n)}catch(e){console.log('FAIL',n,e.message.split('\n')[0])}};
// login
await step('login',async()=>{await p.goto(B+'/login');await p.fill('input[name=password]','');await typing('input[name=email]','admin@demo.test','lg_email');await typing('input[name=password]','Admin@1234','lg_pass');meta.lg_btn=await rect('form button[type=submit]');await Promise.all([p.waitForNavigation(),p.click('form button[type=submit]')])});
// passenger search
await step('search',async()=>{await p.goto(B+'/dashboard');await wait(800);const s='input[placeholder*="Passport / Name"]';await typing(s,'A00000003','ds');meta.ds_btn=await rect('button:has-text("Search")');await p.locator(s).press('Enter');await wait(1500);await snap('ds_result')});
// HR autofill, tall page
await step('hr',async()=>{await p.setViewportSize({width:1440,height:2600});await p.goto(B+'/hr/create');await wait(900);await p.screenshot({path:'shots/hr_empty.png'});const before=await fields();
 const box=p.locator('input[placeholder="Enter Passport No"]').first();meta.hr_box=await rect('input[placeholder="Enter Passport No"]');
 meta.hr_type=[];for(const ch of ['A000','A000000','A00000099']){await box.fill(ch);await p.waitForTimeout(30);await p.screenshot({path:`shots/hr_t${meta.hr_type.push(ch)}.png`})}
 await box.dispatchEvent('input');await box.press('Tab');await wait(3000);
 const prof=p.locator('input[name*=profession_en], input[name=occupation]').first();await prof.fill('Driver').catch(()=>{});await prof.dispatchEvent('change').catch(()=>{});await wait(900);
 await p.screenshot({path:'shots/hr_full.png'});const after=await fields();
 meta.hr_fields=after.filter((f,i)=>f.v&&(!before[i]||before[i].v!==f.v)).map(f=>({id:f.id,v:f.v,r:f.r}));meta.hr_save=await rect('button:has-text("SAVE"), button:has-text("Save")');await p.setViewportSize({width:1440,height:810})});
// embassy create
await step('elist',async()=>{await p.goto(B+'/embassy-lists/create');await wait(1200);await snap('el_0');const cbs=p.locator('input[type=checkbox]:visible');const n=await cbs.count();meta.el=[];let k=0;for(let i=1;i<Math.min(n,6);i++){const cb=cbs.nth(i);const bb=await cb.boundingBox();await cb.check({force:true});k++;await snap('el_'+k);meta.el.push([bb.x*1.5,bb.y*1.5,bb.width*1.5,bb.height*1.5])}meta.el_save=await rect('button:has-text("Save & Print")')});
// MOFA application check
await step('mofaapp',async()=>{await p.setViewportSize({width:1440,height:2000});await p.goto(B+'/erp/mofa-application/add');await wait(900);await p.screenshot({path:'shots/ma_empty.png'});const before=await fields();await p.setViewportSize({width:1440,height:810});await p.goto(B+'/erp/mofa-application/add');await typing('#lk_passport','A00000001','ma');meta.ma_btn=await rect('#btnFetch');
 await p.setViewportSize({width:1440,height:2000});await p.click('#btnFetch');await wait(2500);await p.screenshot({path:'shots/ma_full.png'});const after=await fields();meta.ma_fields=after.filter((f,i)=>f.v&&(!before[i]||before[i].v!==f.v)).map(f=>({id:f.id,v:f.v,r:f.r}));await p.setViewportSize({width:1440,height:810})});
// MOFA entry
await step('mofaentry',async()=>{await p.goto(B+'/erp/mofa');await wait(800);await p.click('text=Add MOFA Entry');await wait(1200);await snap('me_modal')});
// attendance
await step('att',async()=>{await p.goto(B+'/attendance');await wait(900);await snap('at_0');meta.at_btn=await rect('button:has-text("Check In")');await p.click('button:has-text("Check In")');await wait(1800);await snap('at_1');await p.goto(B+'/attendance?tab=reports');await wait(800);await snap('attrep')});
// voucher form fill
await step('pv',async()=>{await p.goto(B+'/erp/payment-vouchers/create');await wait(900);await snap('pv_0');meta.pv=[];let k=0;const f=async(sel,fn)=>{await fn(p.locator(sel).first());k++;await snap('pv_'+k);meta.pv.push(await rect(sel))};
 await f('select[name=expense_head_id]',l=>l.selectOption({label:'Utility Bill'}));await f('input[name=payee_name]',l=>l.fill('Demo Internet Service'));await f('input[name=amount]',l=>l.fill('4200'));await f('input[name=reference_number]',l=>l.fill('BILL-DEC-26'));meta.pv_btn=await rect('button:has-text("Save draft")')});
await step('others',async()=>{await p.goto(B+'/erp/invoices/1');await wait(900);await snap('inv_show');await p.goto(B+'/erp/payment-vouchers/1');await wait(900);await snap('pv_show')});
// PDFs
const get=async(n,u)=>{const r=await ctx.request.get(B+u);const body=await r.body();const ok=body.slice(0,4).toString()==='%PDF';if(ok)fs.writeFileSync('pdf/'+n+'.pdf',body);console.log('pdf',n,r.status(),ok,body.length)};
fs.mkdirSync('pdf',{recursive:true});
const id=fs.readFileSync('hrid.txt','utf8').trim();
for(const [n,u] of [['app',`/hr/${id}/download/application`],['fwd',`/hr/${id}/download/forwarding-letter`],['agr',`/hr/${id}/download/employment-agreement`],['chk',`/hr/${id}/download/checklist`],['elist','/embassy-lists/5/download-pdf'],['mofa','/erp/mofa-application/1?download=1'],['inv','/erp/invoices/1/download-pdf'],['pv','/erp/payment-vouchers/1/download-pdf']])await step(n,()=>get(n,u));
fs.writeFileSync('meta.json',JSON.stringify(meta));await b.close()})();
