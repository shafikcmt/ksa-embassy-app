const {chromium}=require('playwright');const c=require('./common');
(async()=>{const b=await chromium.launch();const ctx=await b.newContext({viewport:{width:1440,height:810},deviceScaleFactor:1.5});await c.routes(ctx);const p=await ctx.newPage();
const B='http://127.0.0.1:8765';const snap=async n=>{await p.waitForTimeout(900);await p.screenshot({path:'shots/'+n+'.png'})};
await p.goto(B+'/login');await snap('login');
await p.fill('input[name=email]','admin@demo.test');await p.fill('input[name=password]','Admin@1234');await Promise.all([p.waitForNavigation(),p.click('form button[type=submit]')]);
for(const [n,u] of [['dash','/dashboard'],['hrlist','/hr'],['hrnew','/hr/create'],['elist','/embassy-lists'],['elnew','/embassy-lists/create'],['mofaapp','/erp/mofa-application'],['mofaadd','/erp/mofa-application/add'],['erp','/erp'],['medical','/erp/medical'],['mofa','/erp/mofa'],['visa','/erp/visa-stamping'],['bmet','/erp/bmet'],['delivery','/erp/delivery'],['invoice','/erp/invoices/create'],['invoices','/erp/invoices'],['pv','/erp/payment-vouchers/create'],['khata','/erp/agent-khata'],['expenses','/erp/expenses'],['due','/erp/due-list'],['pl','/erp/profit-loss'],['att','/attendance'],['attrep','/attendance?tab=reports']]){const r=await p.goto(B+u);await snap(n);console.log(n,r.status())}
await b.close()})();
