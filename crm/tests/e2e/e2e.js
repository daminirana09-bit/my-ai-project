// Full end-to-end run through the real UI on a fresh MariaDB database.
const {chromium}=require('playwright');const fs=require('fs');
const B='http://127.0.0.1:8124', PW='Strong12345pass', SP=process.argv[2], RUN=process.argv[3]||'1';
const issues=[];const step=()=>process.stdout.write('.');
(async()=>{const b=await chromium.launch();
const newPage=async(vp={width:1280,height:900})=>{const c=await b.newContext({viewport:vp,acceptDownloads:true});const p=await c.newPage();
  p.on('console',m=>{if(m.type()==='error'&&!(/status of (403|404)/.test(m.text())))issues.push(`[console] ${p.url()} ${m.text().slice(0,160)}`)});
  p.on('pageerror',e=>issues.push(`[js] ${e.message}`));
  p.on('response',r=>{if(r.status()>=500)issues.push(`[${r.status()}] ${r.url()}`)});return {c,p}};
const expect=(cond,msg)=>{if(!cond)issues.push('[fail] '+msg)};
const has=async(p,text)=>(await p.content()).includes(text);
const login=async(p,email)=>{await p.goto(B+'/login');await p.fill('#email',email);await p.fill('#password',PW);await Promise.all([p.waitForNavigation(),p.click('form button.p')]);};
const logout=async(p)=>{await Promise.all([p.waitForNavigation(),p.click('form[action$="/logout"] button')]);};
const overflow=async(p)=>p.evaluate(()=>document.documentElement.scrollWidth-innerWidth);

// 1. Setup wizard
let {c,p}=await newPage();globalThis.P=p;
await p.goto(B+'/');expect(p.url().endsWith('/setup'),'first visit goes to setup');
await p.fill('#setup_code','wrong-code-1');await p.fill('#company_name','E2E Pharma Pvt Ltd');await p.fill('#admin_name','X');await p.fill('#admin_email','x@e2e.in');await p.fill('#password',PW);await p.fill('#password_confirmation',PW);
await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(p.url().endsWith('/setup')&&await has(p,'flash bad'),'wrong setup code refused');
await p.fill('#setup_code',process.env.SETUP_CODE||'e2e-setup-code');await p.fill('#company_name','E2E Pharma Pvt Ltd');await p.fill('#gstin','03ABCDE1234F1Z5');
await p.fill('#admin_name','Owner Admin');await p.fill('#admin_email','owner@e2e.in');await p.fill('#password',PW);await p.fill('#password_confirmation',PW);
await Promise.all([p.waitForNavigation(),p.click('form button.p')]);step();
expect(await has(p,'E2E Pharma Pvt Ltd'),'company name shown after setup');
expect(await has(p,'Solvix Web')&&await has(p,'82190 60177')&&await has(p,'Damini Rana'),'credit footer shown');
// 2. Team
const addUser=async(name,email,role,locale,mgr)=>{await p.goto(B+'/users/new');await p.fill('#name',name);await p.fill('#email',email);await p.selectOption('#role',role);await p.selectOption('#locale',locale);
  if(mgr)await p.selectOption('#manager_id',{label:mgr});await p.fill('#password',PW);await p.uncheck('#must_change_password');await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(await has(p,name),'user added '+name)};
await addUser('Mona Manager','mgr@e2e.in','manager','hing');
await addUser('Rita Rep','rita@e2e.in','rep','hi','Mona Manager');
await addUser('Sohan Rep','sohan@e2e.in','rep','hing','Mona Manager');step();
// 3. Targets
await p.goto(B+'/targets');const tInputs=await p.$$('input[name^="targets["]');expect(tInputs.length===3,'3 target inputs, got '+tInputs.length);
for(const i of tInputs)await i.fill('500000');await Promise.all([p.waitForNavigation(),p.click('form[action*="/targets"] button.p')]);expect(await has(p,'₹5.00 L'),'targets saved');step();
await logout(p);

// 4. Rita (Hindi): punch in, add lead, log call, record sale
await login(p,'rita@e2e.in');expect(await has(p,'लीड्स'),'Hindi UI for Rita');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/attendance/punch"] button')]);expect(await has(p,'पंच आउट'),'after punch in, button shows punch out');
await p.goto(B+'/leads/new');await p.fill('#firm_name','Clash Firm');await p.fill('#phone','+91 98111 00099');await p.fill('#city','Indore');await p.fill('#expected_value','300000');
await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(/\/leads\/\d+$/.test(p.url()),'lead created');
await p.selectOption('#type','call');await p.selectOption('#outcome','connected');await p.fill('#note','Called, interested in PCD');await p.selectOption('#a_status','interested');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/activity"] button.p')]);expect(await has(p,'Called, interested in PCD'),'activity logged');
await p.goto(B+'/targets');await p.selectOption('#lead_id',{label:'Clash Firm'});await p.fill('#amount','120000');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/sales"] button.p')]);expect(await has(p,'₹1,20,000'),'sale recorded');step();
await p.goto(B+'/tasks');await p.fill('#title','Send COA to Clash Firm');await p.selectOption('#priority','high');await Promise.all([p.waitForNavigation(),p.click('form[action$="/tasks"] button.p')]);
expect(await has(p,'Send COA to Clash Firm'),'task created');
await p.goto(B+'/');expect(await has(p,'Send COA to Clash Firm'),'task shows in dashboard reminders');
await p.goto(B+'/tasks');await Promise.all([p.waitForNavigation(),p.selectOption('select[data-autosubmit][name="status"]','done')]);expect(await p.$eval('select[data-autosubmit][name="status"]',e=>e.value)==='done','task completed');
await p.fill('#gq','98111 00099');await Promise.all([p.waitForNavigation(),p.press('#gq','Enter')]);expect(await has(p,'Clash Firm'),'top search finds lead by phone');
// mobile check for Rita
{const m=await newPage({width:390,height:844});await login(m.p,'rita@e2e.in');for(const u of ['/','/leads','/targets','/attendance/me']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}
 await m.p.click('[data-menu]');expect(await m.p.$eval('.sidebar',e=>e.classList.contains('open')),'mobile menu opens');await m.p.mouse.click(370,600);expect(!(await m.p.$eval('.sidebar',e=>e.classList.contains('open'))),'mobile menu closes on outside tap');await m.c.close();}
await logout(p);

// 5. Sohan: same client → clash; import file
await login(p,'sohan@e2e.in');
await p.goto(B+'/leads/new');await p.fill('#firm_name','Clash Firm Copy');await p.fill('#phone','9811100099');await Promise.all([p.waitForNavigation(),p.click('form button.p')]);
expect(p.url().endsWith('/leads'),'clash redirects to list');expect(await has(p,'flash warn'),'clash warning shown');expect(!(await has(p,'Rita')),'Sohan not told who owns it');
await p.goto(B+'/leads/import');await p.setInputFiles('#file',SP+'/e2e-import.xlsx');await Promise.all([p.waitForNavigation(),p.click('form[enctype] button.p')]);
const kpis=await p.$$eval('.kpi .v',e=>e.map(x=>x.textContent.trim()));expect(kpis.slice(0,4).join(',')==='2,0,1,0','import result 2 added/0/1 clash/0 skipped, got '+kpis.join(','));
await p.goto(B+'/leads');expect(await has(p,'Import One')&&!(await has(p,'Clash Firm<')),'Sohan sees own imports only');
expect((await p.goto(B+'/clashes')).status()===403,'rep blocked from clashes');step();
await p.goto(B+'/leads');
await logout(p);

// 6. Manager: resolve clash, confirm sale, today board, export
await login(p,'mgr@e2e.in');
await p.goto(B+'/clashes');const opens=await p.$$('form[action*="/resolve"]');expect(opens.length===1,'one open clash (repeat attempts merged), got '+opens.length);
await p.selectOption('form[action*="/resolve"] select',{label:'Sohan Rep'});await Promise.all([p.waitForNavigation(),p.click('form[action*="/resolve"] button')]);expect(await has(p,'Sohan Rep'),'clash resolved to Sohan');
await p.goto(B+'/targets');await Promise.all([p.waitForNavigation(),p.selectOption('select[data-autosubmit][name="status"]','confirmed')]);
await p.goto(B+'/attendance/today');expect(await has(p,'Abhi kaam par')||await has(p,'Working now'),'Rita shown working now');
await p.goto(B+'/products/new');await p.fill('#name','E2E Pan-D');await p.fill('#composition','Pantoprazole 40 mg + Domperidone 30 mg');await p.fill('#rate','22.4');await p.fill('#moq','10000');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/products"] button.p')]);expect(await has(p,'E2E Pan-D'),'manager adds product');
expect((await p.goto(B+'/analytics')).status()===200,'analytics opens for manager');
expect((await p.goto(B+'/customers')).status()===200,'customers opens');
await p.goto(B+'/leads');
const [dl]=await Promise.all([p.waitForEvent('download'),p.click('a[href*="export"][href*="xlsx"]')]);const dpath=await dl.path();expect(fs.statSync(dpath).size>3000,'export file has content');step();
await logout(p);

// 7. Sohan now owns Clash Firm; Rita does not
await login(p,'sohan@e2e.in');await p.goto(B+'/leads');expect(await has(p,'Clash Firm'),'Sohan now sees Clash Firm');
expect(!(await has(p,'/leads/export')),'rep has no export button by default');
await p.goto(B+'/products');expect(await has(p,'E2E Pan-D')&&!(await has(p,'/products/1/edit')),'rep sees products read-only');await logout(p);
await login(p,'rita@e2e.in');await p.goto(B+'/leads');expect(!(await has(p,'Clash Firm')),'Rita no longer sees Clash Firm');
await p.goto(B+'/targets');expect(await has(p,'₹1.20 L'),'Rita sale confirmed counts in target');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/attendance/punch"] button')]);expect(await has(p,'पंच इन'),'punch out works');
await logout(p);

// 8. Admin: person leaving, audit, settings
await login(p,'owner@e2e.in');await p.goto(B+'/users');
const ritaEdit=await p.$$eval('tr',rows=>{const r=rows.find(x=>x.textContent.includes('Rita Rep'));return r?r.querySelector('a').href:null});
await p.goto(ritaEdit);await p.uncheck('input[name="active"]');await p.selectOption('#move_leads_to',{label:'Sohan Rep'});await Promise.all([p.waitForNavigation(),p.click('form button.p')]);
await p.goto(B+'/audit');expect(await has(p,'lead.export')&&await has(p,'clash.resolve')&&await has(p,'lead.import'),'audit log has export/import/clash');
await p.goto(B+'/office-hours');await p.fill('#office_start','10:00');await Promise.all([p.waitForNavigation(),p.click('form[action$="/office-hours"] button.p')]);expect(await has(p,'flash ok'),'office hours saved');
await p.goto(B+'/settings');await p.fill('#company_name','E2E Pharma Pvt Ltd');await Promise.all([p.waitForNavigation(),p.click('form[action$="/settings"] button.p')]);expect(await has(p,'flash ok'),'settings saved');
await p.goto(B+'/roles');await p.check('input[name="perm[rep][export_leads]"]');await Promise.all([p.waitForNavigation(),p.click('form[action$="/roles"] button.p')]);expect(await has(p,'flash ok'),'permissions saved');
await p.goto(B+'/masters');await p.fill('#newsource','E2E Expo');await Promise.all([p.waitForNavigation(),p.click('form[action$="/masters"]:has(#newsource) button')]);expect(await has(p,'E2E Expo'),'master value added');
for(const u of ['/','/leads','/customers','/tasks','/products','/analytics','/search?q=e2e','/clashes','/targets','/attendance/today','/attendance/register','/office-hours','/users','/roles','/masters','/settings','/audit','/notifications','/profile']){const r=await p.goto(B+u);expect(r.status()===200,'admin page '+u+' '+r.status());expect(await has(p,'Solvix Web'),'credit on '+u)}
await logout(p);
await login(p,'sohan@e2e.in');await p.goto(B+'/leads');expect(await has(p,'/leads/export'),'rep export button appears after admin allows it');await logout(p);
await p.goto(B+'/login');await p.fill('#email','rita@e2e.in');await p.fill('#password',PW);await p.click('form button.p');await p.waitForLoadState();expect(await has(p,'flash bad'),'deactivated Rita cannot log in');
// Theme: the moon/sun button switches light and dark and remembers it
await login(p,'owner@e2e.in');
const th0=await p.evaluate(()=>document.documentElement.getAttribute('data-theme'));
await Promise.all([p.waitForNavigation(),p.click('form[data-theme-toggle] button')]);
const th1=await p.evaluate(()=>document.documentElement.getAttribute('data-theme'));
expect(th0===null&&th1==='dark','theme button switches to dark (was '+th0+', now '+th1+')');
const bg=await p.evaluate(()=>getComputedStyle(document.body).backgroundColor);expect(bg==='rgb(11, 17, 14)','dark background applied, got '+bg);
await p.goto(B+'/leads');expect(await p.evaluate(()=>document.documentElement.getAttribute('data-theme'))==='dark','dark kept on other pages');
await Promise.all([p.waitForNavigation(),p.click('form[data-theme-toggle] button')]);
expect(await p.evaluate(()=>document.documentElement.getAttribute('data-theme'))==='light','theme button switches back to light');
await logout(p);expect(await p.evaluate(()=>document.documentElement.getAttribute('data-theme'))==='light','login page follows the choice');step();

// 9. WhatsApp, website form, away cover, inbox, quotation, marketing
const crypto=require('crypto');
await login(p,'owner@e2e.in');
await p.goto(B+'/whatsapp');await p.fill('#access_token','e2e-fake-token');await p.fill('#app_secret','e2e-app-secret');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/whatsapp"] button.p')]);expect(await has(p,'flash ok'),'WhatsApp settings saved');
expect(!(await has(p,'e2e-fake-token'))&&!(await has(p,'e2e-app-secret')),'saved secrets never shown again');
const vtok=await p.$$eval('dl.dl dt',dts=>{const i=dts.findIndex(d=>/Verify|सत्यापन/.test(d.textContent));return i<0?'':dts[i].nextElementSibling.textContent.trim()});
const addForm='form[action$="/whatsapp/numbers"]';
await p.fill(addForm+' input[name="label"]','Sohan WhatsApp');await p.fill(addForm+' input[name="display_phone"]','+91 90000 00001');await p.fill(addForm+' input[name="phone_number_id"]','109876543210987');
await p.selectOption(addForm+' select[name="user_id"]',{label:'Sohan Rep'});await Promise.all([p.waitForNavigation(),p.click(addForm+' button')]);expect(await has(p,'Sohan WhatsApp'),'WhatsApp number added');
// Translation settings: keys kept secret
await p.goto(B+'/whatsapp');await p.selectOption('#provider','bhashini');await p.fill('#bhashini_user','e2e-user');await p.fill('#bhashini_key','e2e-ulca-secret');
await Promise.all([p.waitForNavigation(),p.click('#translation button.p')]);expect(await has(p,'flash ok')&&!(await has(p,'e2e-ulca-secret')),'translation settings saved, key hidden');
expect((await p.inputValue('#provider'))==='bhashini','translation service kept');
await p.goto(B+'/integrations');const formUrl=(await p.$eval('#i-website p.secret',e=>e.textContent.trim()));await p.goto(B+'/whatsapp');
let r=await p.request.get(B+'/webhook/whatsapp?hub.mode=subscribe&hub.verify_token='+encodeURIComponent(vtok)+'&hub.challenge=4242');expect(vtok.length>10&&r.status()===200&&(await r.text())==='4242','Meta webhook verification works');
r=await p.request.get(B+'/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=4242');expect(r.status()===403,'wrong verify token refused '+r.status());
r=await p.request.post(formUrl,{form:{name:'Web Visitor',phone:'+91 97000 11122',firm:'Web Enquiry Firm',city:'Pune',message:'Need PCD franchise list',website:''}});expect(r.status()===200,'website form accepted '+r.status());
r=await p.request.post(B+'/webhook/lead/wrongtoken',{form:{name:'X',phone:'9999999999'}});expect(r.status()===404,'website form with wrong token refused '+r.status());
await p.goto(B+'/leads?q=Web+Enquiry');expect(await has(p,'Web Enquiry Firm'),'website enquiry became a lead');
// Catalogue, share link, company links
fs.writeFileSync(SP+'/e2e-price-list.pdf','%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');
await p.goto(B+'/catalogue');await p.setInputFiles('#file',SP+'/e2e-price-list.pdf');await p.fill('#title','E2E Price list');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/catalogue"] button.p')]);expect(await has(p,'E2E Price list'),'catalogue file uploaded');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/share"] button')]);
const shareUrl=await p.$eval('p.secret',e=>e.textContent.trim());
{const anon=await b.newContext();const rr=await anon.request.get(shareUrl);expect(rr.status()===200&&(await rr.body()).slice(0,4).toString()==='%PDF','share link works without login');await anon.close();}
r=await p.request.get(B+'/products/export?format=pdf');expect(r.status()===200&&(await r.body()).slice(0,4).toString()==='%PDF','price list PDF');
await p.goto(B+'/share');await p.fill('#link_website','https://e2e-pharma.example');await p.fill('#link_google_review','https://g.page/r/e2e/review');await p.fill('#link_facebook','https://facebook.com/e2epharma');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/share"] button.p')]);expect(await has(p,'flash ok')&&await has(p,'https://facebook.com/e2epharma'),'company links saved and shown');
expect(await has(p,'https://g.page/r/e2e/review'),'review link in ready message');
{const m=await newPage({width:390,height:844});await login(m.p,'owner@e2e.in');for(const u of ['/catalogue','/share','/products']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
step();
// Lead integrations: JustDial push, Google Ads lead form, other app with its own source; tags on leads
await p.goto(B+'/integrations');
for(const pf of ['justdial','google_ads','custom']){await p.check(`#i-${pf} input[name="enabled"]`);await Promise.all([p.waitForNavigation(),p.click(`#i-${pf} form[action$="/integrations/${pf}"] button.p`)]);expect(await has(p,'flash ok'),'integration saved '+pf);}
expect((await p.$$('#i-justdial .pill.good')).length===1,'JustDial shows On');
const jdUrl=await p.$eval('#i-justdial p.secret',e=>e.textContent.trim());
r=await p.request.get(jdUrl+'?leadid=JD'+RUN+'&name=Ajay+Medicos&mobile=9822233344&category=Pharma+Distributors&city=Pune');expect(r.status()===200&&(await r.text())==='RECEIVED','JustDial push accepted');
const gUrl=await p.$eval('#i-google_ads dl dd',e=>e.textContent.trim());const gKey=await p.$$eval('#i-google_ads dl dd',e=>e[1].textContent.trim());
r=await p.request.post(gUrl,{data:{lead_id:'G'+RUN,google_key:gKey,campaign_id:77,user_column_data:[{column_id:'FULL_NAME',string_value:'Kiran Rao'},{column_id:'PHONE_NUMBER',string_value:'+91 99000 11122'},{column_id:'CITY',string_value:'Hyderabad'}]}});expect(r.status()===200,'Google Ads lead accepted '+r.status());
r=await p.request.post(gUrl,{data:{lead_id:'G2',google_key:'wrong',user_column_data:[]}});expect(r.status()===403,'Google Ads wrong key refused');
const cUrl=await p.$eval('#i-custom p.secret',e=>e.textContent.trim());
r=await p.request.post(cUrl,{data:{name:'Linked Lead',phone:'9000011111',company:'LL Pharma',source:'LinkedIn Ads',tags:['Webinar']}});expect(r.status()===200,'other app lead accepted');
await p.goto(B+'/integrations');expect(await has(p,'Ajay Medicos')===false,'integrations page shows no client data');
expect(await has(p,'JustDial')&&await has(p,'LinkedIn Ads'),'this month by source lists platforms');
await p.goto(B+'/leads');expect(await has(p,'Ajay Medicos')&&await has(p,'Kiran Rao')&&await has(p,'LL Pharma'),'integration leads in list');
expect(await has(p,'src-justdial')&&await has(p,'src-google-ads'),'source tags coloured');
await Promise.all([p.waitForNavigation(),p.click('a.tag:has-text("Webinar")')]);expect(p.url().includes('tag=Webinar')&&await has(p,'LL Pharma')&&!(await has(p,'Ajay Medicos')),'tag filter works');
await p.goto(B+'/leads?source=JustDial');expect(await has(p,'Ajay Medicos')&&!(await has(p,'Kiran Rao')),'source filter works');
expect((await p.goto(B+'/notifications')).status()===200,'alerts page opens');
{const m=await newPage({width:390,height:844});await login(m.p,'owner@e2e.in');for(const u of ['/integrations','/leads']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
step();
for(const u of ['/inbox','/quotes','/quotes/new','/campaigns','/campaigns/new','/ready-replies','/whatsapp','/automations','/system','/integrations','/chatbot','/analytics']){const rr=await p.goto(B+u);expect(rr.status()===200,'admin page '+u+' '+rr.status());expect(await has(p,'Solvix Web'),'credit on '+u)}
await p.goto(B+'/automations');await Promise.all([p.waitForNavigation(),p.click('form[action$="/automations"] button.p')]);expect(await has(p,'flash ok'),'automations saved');
await p.goto(B+'/ready-replies');await Promise.all([p.waitForNavigation(),p.click('form[action$="/ready-replies"] button.p')]);expect(await has(p,'flash ok'),'ready replies saved');
await p.goto(B+'/campaigns/new');await p.fill('#name','E2E Diwali');await p.fill('#template_name','diwali_offer');await Promise.all([p.waitForNavigation(),p.click('button[name="preview"]')]);
expect(p.url().includes('preview=1'),'campaign count preview works');
// Scheduled broadcast: waits for its time, can be cancelled
await p.fill('#name','E2E Scheduled');await p.fill('#template_name','winter_offer');{const d=new Date(Date.now()+3*864e5),z=n=>String(n).padStart(2,'0');await p.fill('#scheduled_at',`${d.getFullYear()}-${z(d.getMonth()+1)}-${z(d.getDate())}T10:00`);}
p.once('dialog',d=>d.accept());await Promise.all([p.waitForNavigation(),p.click('form[action$="/campaigns"] button.p')]);
expect(/\/campaigns\/\d+$/.test(p.url())&&await has(p,'flash ok'),'scheduled campaign created '+p.url());
p.once('dialog',d=>d.accept());await Promise.all([p.waitForNavigation(),p.click('form[action$="/cancel"] button')]);expect(await has(p,'flash ok'),'scheduled campaign cancelled');
// Chatbot: switch on, add an answer, try it (nothing is sent), then off again for the rest of the run
await p.goto(B+'/chatbot');await p.check('#bot-settings input[name="enabled"]');await Promise.all([p.waitForNavigation(),p.click('#bot-settings button.p')]);expect(await has(p,'flash ok'),'chatbot switched on');
await p.fill('#keywords','franchise, pcd');await p.fill('#answer','Yes, PCD franchise is available with monopoly rights.');await Promise.all([p.waitForNavigation(),p.click('form[action$="/chatbot/answers"] button')]);expect(await has(p,'monopoly rights'),'bot answer added');
await p.fill('#try-message','PCD franchise milegi?');await Promise.all([p.waitForNavigation(),p.click('#bot-try button')]);
expect((await p.locator('.bot-try .bubble.bot').count())>=1&&(await p.locator('.bot-try').textContent()).includes('monopoly'),'try box shows the bot answer');
await p.fill('#try-message','E2E Pan-D rate?');await Promise.all([p.waitForNavigation(),p.click('#bot-try button')]);expect((await p.locator('.bot-try').textContent()).includes('E2E Pan-D'),'try box answers a product');
await p.uncheck('#bot-settings input[name="enabled"]');await Promise.all([p.waitForNavigation(),p.click('#bot-settings button.p')]);expect(await has(p,'switched off'),'chatbot switched off');
{const m=await newPage({width:390,height:844});await login(m.p,'owner@e2e.in');for(const u of ['/chatbot','/campaigns/new','/analytics']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
step();
await logout(p);
// Sohan goes on leave; a client writes in Hindi on his number
await login(p,'sohan@e2e.in');await p.goto(B+'/profile');
const tm=new Date(Date.now()+86400000);await p.selectOption('#away_type','leave');await p.fill('#back_date',tm.toISOString().slice(0,10));
await Promise.all([p.waitForNavigation(),p.click('form[action$="/availability"] button')]);expect(await has(p,'pill warn'),'Sohan marked away');
const sign=b=>'sha256='+crypto.createHmac('sha256','e2e-app-secret').update(b).digest('hex');
const inbound=(text,id)=>JSON.stringify({entry:[{changes:[{value:{metadata:{phone_number_id:'109876543210987'},contacts:[{wa_id:'919811100099',profile:{name:'Clash Client'}}],messages:[{id,from:'919811100099',timestamp:String(Math.floor(Date.now()/1000)),type:'text',text:{body:text}}]}}]}]});
let body=inbound('नमस्ते, कृपया रेट लिस्ट भेजिए','wamid.E2E'+RUN+'a');
r=await p.request.post(B+'/webhook/whatsapp',{headers:{'Content-Type':'application/json','X-Hub-Signature-256':sign(body)},data:body});expect(r.status()===200,'signed webhook accepted '+r.status());
r=await p.request.post(B+'/webhook/whatsapp',{headers:{'Content-Type':'application/json','X-Hub-Signature-256':sign(body)},data:body});expect(r.status()===200,'duplicate webhook accepted (ignored)');
r=await p.request.post(B+'/webhook/whatsapp',{headers:{'Content-Type':'application/json','X-Hub-Signature-256':'sha256=00'},data:inbound('fake','wamid.FAKE'+RUN)});expect(r.status()===403,'unsigned webhook refused '+r.status());
await p.goto(B+'/profile');await Promise.all([p.waitForNavigation(),p.click('form[action$="/availability"] button')]);expect(await has(p,'flash'),'I am back shows welcome');
await p.goto(B+'/inbox');expect(await has(p,'Clash Client')||await has(p,'Clash Firm'),'chat appears in Sohan inbox');
await Promise.all([p.waitForNavigation(),p.click('a.conv')]);
expect(await has(p,'कृपया रेट लिस्ट'),'client message shown');expect((await p.$$('form.sug')).length>0,'ready replies suggested');
expect(/[ऀ-ॿ]/.test(await p.$eval('form.sug .o',e=>e.textContent).catch(()=>'')),'suggestion is in Hindi (client language)');
const bubbles=await p.$$eval('.bubble',e=>e.map(x=>x.className));expect(bubbles.length===2&&bubbles.some(c=>c.includes('auto')),'one inbound + one auto-reply (duplicate ignored), got '+bubbles.join('|'));
// Client language: Tamil shows the translate box; back to Hindi shows the plain reply box
await Promise.all([p.waitForNavigation(),p.selectOption('#clang','ta')]);expect(await has(p,'flash ok')&&(await p.locator('form[action$="/draft"]').count())===1,'Tamil client: translate box shown');
await Promise.all([p.waitForNavigation(),p.selectOption('#clang','hi')]);expect((await p.locator('form.compose').count())===1,'Hindi client: plain reply box');
// Team note: stays inside the CRM; close and open again
await p.click('.note-box summary');await p.fill('#note','E2E note: wants scheme');await Promise.all([p.waitForNavigation(),p.click('form[action$="/note"] button')]);
expect(await has(p,'E2E note: wants scheme')&&(await p.locator('.bubble.note').count())===1,'team note shown in chat');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/close"] button')]);expect(await has(p,'flash ok'),'chat closed');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/close"] button')]);expect(await has(p,'flash ok'),'chat opened again');
await p.fill('#body','Ji, rate list bhej raha hoon');await Promise.all([p.waitForNavigation(),p.click('form.compose button')]);expect(await has(p,'Ji, rate list bhej raha hoon'),'reply recorded (fake token: failed, shown)');
// Share card on the lead page: WhatsApp not reachable with the fake token, so a clear error, never a crash
await p.goto(B+'/leads');await Promise.all([p.waitForNavigation(),p.click('a:has-text("Clash Firm")')]);
expect((await p.locator('form[action$="/share/review"]').count())===2&&await has(p,'E2E Price list'),'share card on lead page');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/share/review"]:not([target]) button')]);expect(await has(p,'flash bad'),'review request error shown');
// Quotation with PDF
await p.goto(B+'/quotes/new');await p.selectOption('#lead_id',{label:'Clash Firm, Indore'});await p.selectOption('#p0',{label:'E2E Pan-D'});await p.fill('#q0','1000');
expect((await p.inputValue('#r0'))!=='','rate filled from product');
await Promise.all([p.waitForNavigation(),p.click('form[action$="/quotes"] button.p')]);expect(/\/quotes\/\d+$/.test(p.url()),'quotation created '+p.url());expect(await has(p,'QT-'),'quotation number shown');
const pdfHref=await p.$eval('a[href$="/pdf"]',a=>a.href);r=await p.request.get(pdfHref);const pdf=await r.body();
expect(r.status()===200&&(r.headers()['content-type']||'').includes('pdf')&&pdf.slice(0,4).toString()==='%PDF'&&pdf.length>5000,'quotation PDF downloads');
const sendRes=await Promise.all([p.waitForNavigation(),p.click('form[action$="/send"] button')]);expect(sendRes[0].status()<500&&await has(p,'flash'),'send quote on WhatsApp handled');
expect((await p.goto(B+'/campaigns')).status()===403,'rep blocked from campaigns by default');
expect((await p.goto(B+'/whatsapp')).status()===403,'rep blocked from WhatsApp settings');
{const m=await newPage({width:390,height:844});await login(m.p,'sohan@e2e.in');for(const u of ['/inbox','/quotes','/quotes/new','/profile']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
await p.goto(B+'/');await logout(p);step();
await p.goto(B+'/login');await Promise.all([p.waitForNavigation(),p.click('a[href$="/forgot-password"]')]);await p.fill('#email','sohan@e2e.in');
await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(await has(p,'flash ok'),'forgot password answered');
// 10. HR: employee and salary, leave and claim, approval, payroll, payslip
{const z=n=>String(n).padStart(2,'0'),fmt=d=>`${d.getFullYear()}-${z(d.getMonth()+1)}-${z(d.getDate())}`,now=new Date(),thisMonth=`${now.getFullYear()}-${z(now.getMonth()+1)}`;
 const lv=new Date(Date.now()+12*864e5);while([0,6].includes(lv.getDay()))lv.setDate(lv.getDate()+1);
 await login(p,'owner@e2e.in');await p.goto(B+'/hr/employees');await Promise.all([p.waitForNavigation(),p.click('a:has-text("Sohan Rep")')]);
 await p.fill('#emp_code','E2E-01');await p.fill('#designation','Medical Representative');await p.fill('#headquarter','Indore');await p.fill('#date_of_joining',thisMonth+'-01');
 await p.fill('#s_basic','15000');await p.fill('#s_hra','5000');await p.check('input[name="salary[pf]"]');await p.fill('#bacc','123456789012');await p.fill('#bifsc','SBIN0001234');await p.fill('#id_pan','ABCDE1234F');
 await Promise.all([p.waitForNavigation(),p.click('form[action*="/hr/employees/"] button.p')]);expect(await has(p,'flash ok')&&!(await has(p,'123456789012'))&&!(await has(p,'ABCDE1234F')),'employee saved, bank and PAN hidden');
 fs.writeFileSync(SP+'/e2e-offer.pdf','%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');await p.fill('#doc_title','Offer letter');await p.setInputFiles('#doc_file',SP+'/e2e-offer.pdf');
 await Promise.all([p.waitForNavigation(),p.click('#documents button')]);expect(await has(p,'Offer letter'),'HR document uploaded');
 const hd=new Date(now.getFullYear()+1,0,14);await p.goto(B+'/hr/settings');await p.fill('#h_date',fmt(hd));await p.fill('#h_name','E2E Makar Sankranti');
 await Promise.all([p.waitForNavigation(),p.click('form[action$="/hr/holidays"] button')]);expect(await has(p,'E2E Makar Sankranti')||await has(p,'flash ok'),'holiday added');
 await logout(p);
 await login(p,'sohan@e2e.in');await p.goto(B+'/hr/me');await p.fill('#from_date',fmt(lv));await p.fill('#to_date',fmt(lv));await p.fill('#reason','E2E family function');
 await Promise.all([p.waitForNavigation(),p.click('#leave-form button.p')]);expect(await has(p,'flash ok')&&await has(p,'E2E family function')===false,'leave asked (reason not shown in own list)');
 await p.selectOption('#kind','da');await p.selectOption('#area','exhq');await Promise.all([p.waitForNavigation(),p.click('form[action$="/hr/claims"] button.p')]);expect(await has(p,'flash ok'),'DA claim sent');
 await p.selectOption('#kind','hotel');await p.fill('#amount','800');await p.setInputFiles('#receipt',SP+'/e2e-offer.pdf');await Promise.all([p.waitForNavigation(),p.click('form[action$="/hr/claims"] button.p')]);expect(await has(p,'flash ok'),'hotel claim with receipt sent');
 {const m=await newPage({width:390,height:844});await login(m.p,'sohan@e2e.in');await m.p.goto(B+'/hr/me');const o=await overflow(m.p);expect(o<=0,'mobile overflow /hr/me '+o);await m.c.close();}
 await logout(p);
 await login(p,'mgr@e2e.in');await p.goto(B+'/hr/approvals');expect(await has(p,'E2E family function'),'manager sees the leave reason');
 await Promise.all([p.waitForNavigation(),p.click('form[action*="/hr/leaves/"] button[value="approve"]')]);expect(await has(p,'flash ok'),'leave approved');
 for(let i=0;i<2;i++){await Promise.all([p.waitForNavigation(),p.click('form[action*="/hr/claims/"] button[value="approve"]')]);expect(await has(p,'flash ok'),'claim approved '+i)}
 expect((await p.goto(B+'/hr/payroll')).status()===403,'manager cannot open payroll');await p.goto(B+'/');await logout(p);
 await login(p,'owner@e2e.in');await p.goto(B+'/hr/payroll');await p.fill('#month',thisMonth);await Promise.all([p.waitForNavigation(),p.click('#new-run button')]);
 expect(/\/hr\/payroll\/\d+$/.test(p.url())&&await has(p,'Sohan Rep'),'payroll draft made '+p.url());
 r=await p.request.get(p.url()+'/export?type=register');expect(r.status()===200&&(await r.body()).slice(0,2).toString()==='PK','salary register downloads');
 p.once('dialog',d=>d.accept());await p.click('form[action$="/finalize"] button');await p.waitForSelector('form[action$="/finalize"]',{state:'detached',timeout:30000}).catch(()=>{});await p.waitForLoadState('load');
 expect(await has(p,'flash ok')&&(await p.locator('form[action$="/finalize"]').count())===0,'payroll finalised');
 await p.goto(B+'/hr');expect(await has(p,'Solvix Web'),'HR dashboard opens');await logout(p);
 await login(p,'sohan@e2e.in');await p.goto(B+'/hr/me');const slip=await p.$eval('#payslips a[href*="/hr/payslips/"]',a=>a.href).catch(()=>'');
 r=slip?await p.request.get(slip):null;expect(r&&r.status()===200&&(await r.body()).slice(0,4).toString()==='%PDF','payslip PDF for the employee');
 await logout(p);step();}
// 11. Team tracking (real browser location), reports, auto follow-ups
{const gc=await b.newContext({viewport:{width:1280,height:900},geolocation:{latitude:22.7196,longitude:75.8577,accuracy:12},permissions:['geolocation']});const g=await gc.newPage();
 g.on('pageerror',e=>issues.push(`[js] ${e.message}`));g.on('response',r=>{if(r.status()>=500)issues.push(`[${r.status()}] ${r.url()}`)});
 await g.goto(B+'/login');await g.fill('#email','mgr@e2e.in');await g.fill('#password',PW);await Promise.all([g.waitForNavigation(),g.click('form button.p')]);
 await Promise.all([g.waitForNavigation(),g.click('form[action$="/attendance/punch"] button')]);expect(await g.$('.flash.ok')!==null,'punch with location');
 await g.goto(B+'/leads');await Promise.all([g.waitForNavigation(),g.click('a:has-text("Clash Firm")')]);await g.fill('#ci_note','E2E visit');
 await Promise.all([g.waitForNavigation(),g.click('#checkin button')]);expect(await g.$('.flash.ok')!==null,'visit checked in with location');
 expect((await g.content()).includes('google.com/maps/search'),'map link on the visit');
 await g.context().setGeolocation({latitude:22.7396,longitude:75.8577});await g.fill('#ci_note','E2E far visit');
 await Promise.all([g.waitForNavigation(),g.click('#checkin button')]);expect(await g.$('.flash.warn')!==null,'far check-in flagged');
 let rr=await g.goto(B+'/team');expect(rr.status()===200,'team tracking opens');
 await Promise.all([g.waitForNavigation(),g.click('a[href*="/team/"]')]);expect(rr.status()===200&&(await g.content()).includes('Solvix Web'),'person day opens');
 rr=await g.goto(B+'/reports/deals');expect(rr.status()===200,'deals report');rr=await g.goto(B+'/reports/monthly');expect(rr.status()===200,'monthly report');
 const pdf=await g.request.get(B+'/reports/monthly?export=pdf');expect(pdf.status()===200&&(await pdf.body()).slice(0,4).toString()==='%PDF','monthly PDF');
 const xl=await g.request.get(B+'/reports/deals?export=xlsx');expect(xl.status()===200&&(await xl.body()).slice(0,2).toString()==='PK','deals Excel');
 rr=await g.goto(B+'/followups');expect(rr.status()===200,'follow-ups page');
 await g.fill('#n_name','E2E quotation reminder');await g.selectOption('#n_trigger','quote_no_reply');await g.fill('#n_after','2');await g.fill('#n_tpl','quote_followup');
 await Promise.all([g.waitForNavigation(),g.click('#new-rule button.p')]);expect((await g.content()).includes('E2E quotation reminder'),'follow-up rule added');
 {const m=await gc.newPage();await m.setViewportSize({width:390,height:844});for(const u of ['/team','/reports/deals','/reports/monthly','/followups']){await m.goto(B+u);const o=await overflow(m);expect(o<=0,'mobile overflow '+u+' '+o)}await m.close();}
 await gc.close();step();}
// 12. HR role, calling & SMS, calling list, email follow-up, lead score, alerts
{await login(p,'owner@e2e.in');
 await addUser('Hema HR','hema@e2e.in','hr','hing');
 let rr=await p.goto(B+'/calling');expect(rr.status()===200,'calling settings open');
 await p.selectOption('#provider','other');await p.selectOption('#sms_provider','none');await Promise.all([p.waitForNavigation(),p.click('form[action$="/calling"] button.p')]);
 expect(await has(p,'flash ok')&&await has(p,'/webhook/calls/other/'),'calling settings saved with receiving link');
 rr=await p.goto(B+'/subscription');expect(rr.status()===200,'subscription page opens');
 // A website enquiry waits in New leads (exact time, platform, details) and is given to Sohan
 await p.goto(B+'/integrations');const formUrl=(await p.locator('p.secret.sm',{hasText:'/webhook/lead/'}).first().textContent()).trim();
 rr=await p.request.post(formUrl,{form:{name:'E2E Web Client',phone:'+91 98111 00055',firm:'E2E Web Pharma',city:'Indore',product:'Derma range',message:'Send price list',utm_source:'google',utm_medium:'cpc',utm_campaign:'e2e'},headers:{Accept:'application/json'}});
 expect(rr.status()===200,'website enquiry accepted');
 rr=await p.goto(B+'/new-leads');expect(rr.status()===200&&await has(p,'E2E Web Pharma')&&(await has(p,'9811100055')||await has(p,'98111 00055'))&&await has(p,'Google Ads')&&/\d{2}:\d{2}:\d{2} [AP]M/.test(await p.content()),'new lead waits with time, platform and phone');
 const row=p.locator('tr',{hasText:'E2E Web Pharma'});await row.locator('select').selectOption({label:'Sohan Rep'});
 await Promise.all([p.waitForNavigation(),row.locator('button').click()]);expect(await has(p,'flash ok')&&await has(p,'Sohan Rep'),'new lead given to Sohan');
 rr=await p.goto(B+'/licence');expect(rr.status()===200&&await has(p,'Trying out on this computer'),'licence page opens (no key needed on this computer)');
 await p.goto(B+'/leads/new');await p.fill('#firm_name','Dialer Firm');await p.fill('#phone','+91 98111 00077');await p.fill('#city','Ujjain');await p.selectOption('#owner_id',{label:'Sohan Rep'});
 await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(/\/leads\/\d+$/.test(p.url()),'lead for the calling list');
 await p.goto(B+'/followups');await p.fill('#n_name','E2E email nudge');await p.selectOption('#n_channel','email');await p.fill('#n_subj','Your quotation from {company}');await p.fill('#n_text','Namaste {name}, any questions?');
 await Promise.all([p.waitForNavigation(),p.click('#new-rule button.p')]);expect(await has(p,'E2E email nudge'),'email follow-up rule added');
 await p.goto(B+'/');expect(await has(p,'Where leads come from')&&await has(p,'Call these now'),'dashboard source chart and call list');
 await logout(p);
 await login(p,'hema@e2e.in');expect(p.url().endsWith('/hr'),'HR goes to the HR dashboard '+p.url());
 expect(!(await has(p,'href="'+B+'/leads"')),'HR menu has no leads');
 rr=await p.goto(B+'/leads');expect([403,404].includes(rr.status()),'HR cannot open leads');
 rr=await p.goto(B+'/hr/employees');expect(rr.status()===200,'HR sees employees');rr=await p.goto(B+'/hr/payroll');expect(rr.status()===200,'HR runs payroll');
 rr=await p.goto(B+'/attendance/today');expect(rr.status()===200,'HR sees attendance');
 await p.goto(B+'/hr');await logout(p);
 await login(p,'sohan@e2e.in');rr=await p.goto(B+'/new-leads');expect(rr.status()===403,'rep cannot open New leads');
 await p.goto(B+'/leads');expect(await has(p,'E2E Web Pharma'),'rep sees the lead given to him');rr=await p.goto(B+'/dialer');expect(rr.status()===200&&await has(p,'Dialer Firm'),'calling list shows the lead');
 await p.check('input[name="outcome"][value="not_picked"]');await p.fill('#d_note','E2E no answer');await Promise.all([p.waitForNavigation(),p.click('form[action*="/dialer/"][action$="/log"] button.p')]);
 expect(await has(p,'flash ok'),'call result saved, next client');
 const poll=await p.request.get(B+'/notifications/poll');expect(poll.status()===200&&typeof (await poll.json()).count==='number','alerts poll');
 await p.goto(B+'/leads');await Promise.all([p.waitForNavigation(),p.click('a:has-text("Dialer Firm")')]);expect(await has(p,'Lead score')&&await has(p,'E2E no answer'),'lead shows score and the call');
 {const m=await newPage({width:390,height:844});await login(m.p,'sohan@e2e.in');for(const u of ['/dialer','/']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
 await logout(p);
 {const m=await newPage({width:390,height:844});await login(m.p,'owner@e2e.in');for(const u of ['/calling','/followups','/subscription','/new-leads','/new-leads?show=assigned']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
 step();}
// 13. Field team (MR): doctor list, samples, daily report, approval, tour plan, field report
{const z=n=>String(n).padStart(2,'0'),now=new Date(),today=`${now.getFullYear()}-${z(now.getMonth()+1)}-${z(now.getDate())}`;
 await login(p,'sohan@e2e.in');let rr=await p.goto(B+'/field/contacts/new');expect(rr.status()===200,'add doctor page');
 await p.fill('#f_name','Dr. E2E Kapoor');await p.fill('#f_spec','Dermatologist');await p.selectOption('#f_class','A');await p.fill('#f_area','Vijay Nagar');await p.fill('#f_phone','9826099999');
 await Promise.all([p.waitForNavigation(),p.click('form button.p')]);expect(await has(p,'Dr. E2E Kapoor')&&await has(p,'0 / 4'),'doctor added with monthly target');
 await logout(p);
 await login(p,'mgr@e2e.in');await p.goto(B+'/samples');await p.selectOption('#sm_to',{label:'Sohan Rep'});await p.selectOption('#sm_p',{label:'E2E Pan-D'});await p.fill('#sm_q','20');
 await Promise.all([p.waitForNavigation(),p.click('form[action$="/samples"] button.p')]);expect(await has(p,'flash ok'),'manager gave samples');await logout(p);
 await login(p,'sohan@e2e.in');rr=await p.goto(B+'/dcr');expect(rr.status()===200,'daily report opens');
 await p.selectOption('#v_kind','doctor');await p.selectOption('#v_contact',{label:'Dr. E2E Kapoor · Vijay Nagar'});await p.selectOption('#v_products',{label:'E2E Pan-D'});
 await p.selectOption('#s_p0',{index:1});await p.fill('#s_q0','5');await p.fill('#v_order','4500');await p.fill('#v_rem','E2E will prescribe');
 await Promise.all([p.waitForNavigation(),p.click('#add-visit button.p')]);expect(await has(p,'flash ok')&&await has(p,'E2E will prescribe')&&await has(p,'4,500'),'visit added to daily report');
 expect(await p.locator('#v_name').isHidden(),'only the fields for the chosen kind are shown');
 await p.fill('#d_area','Vijay Nagar');await p.fill('#d_rem','E2E good day');p.once('dialog',d=>d.accept());
 await Promise.all([p.waitForNavigation(),p.click('button[name="send"]')]);expect(await has(p,'flash ok')&&(await p.locator('#add-visit').count())===0&&await has(p,'pill warn'),'daily report sent (locked)');
 await p.goto(B+'/samples');expect(await has(p,'>15<'),'samples balance went down to 15');
 rr=await p.goto(B+'/tour');const day=await p.locator('input[name^="area["]').first();await day.fill('E2E Palasia');p.once('dialog',d=>d.accept());
 await Promise.all([p.waitForNavigation(),p.click('form[action$="/tour"] button[name="send"]')]);expect(await has(p,'flash ok'),'tour plan sent');
 {const m=await newPage({width:390,height:844});await login(m.p,'sohan@e2e.in');for(const u of ['/dcr','/tour','/field/contacts','/field/contacts/new','/samples']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
 await logout(p);
 await login(p,'mgr@e2e.in');rr=await p.goto(B+'/dcr/team');expect(rr.status()===200&&await has(p,'Sohan Rep')&&(await p.locator('a[href*="/dcr/report/"]').count())>0,'manager sees the report');
 await Promise.all([p.waitForNavigation(),p.click('a[href*="/dcr/report/"]')]);expect(await has(p,'Dr. E2E Kapoor')&&await has(p,'E2E good day'),'report details');
 await Promise.all([p.waitForNavigation(),p.click('button[value="approve"]')]);expect(await has(p,'flash ok'),'report approved');
 await p.goto(B+'/tour/team');await Promise.all([p.waitForNavigation(),p.click('a[href*="/tour/plan/"]')]);expect(await has(p,'E2E Palasia'),'tour plan visible to manager');
 await Promise.all([p.waitForNavigation(),p.click('button[value="approve"]')]);expect(await has(p,'flash ok'),'tour plan approved');
 rr=await p.goto(B+'/reports/field');expect(rr.status()===200&&await has(p,'Sohan Rep'),'field report');
 const fx=await p.request.get(B+'/reports/field?export=xlsx');expect(fx.status()===200&&(await fx.body()).slice(0,2).toString()==='PK','field report Excel');
 {const m=await newPage({width:390,height:844});await login(m.p,'mgr@e2e.in');for(const u of ['/dcr/team','/tour/team','/reports/field']){await m.p.goto(B+u);const o=await overflow(m.p);expect(o<=0,'mobile overflow '+u+' '+o)}await m.c.close();}
 await logout(p);step();}
const r404=await p.goto(B+'/nope-page');expect(r404.status()===404&&await has(p,'Solvix Web'),'own 404 page with credit');
await b.close();
console.log(`\nRUN ${RUN}: ${issues.length?'ISSUES':'OK'}`);issues.forEach(i=>console.log('  '+i));process.exit(issues.length?1:0);
})().catch(e=>{console.log('\nCRASH at',globalThis.P&&globalThis.P.url(),e.message);issues.forEach(i=>console.log('  '+i));process.exit(2)});
