/* SolarMall PH — Calculate My Loads + Build My Setup (UI). Uses SM_CATALOG, SolarCalc, SMApp. */
(function(){
 const root=document.getElementById('builder');if(!root||!window.SolarCalc||!window.SM_CATALOG||!window.SMApp)return;
 const C=SolarCalc,CAT=SM_CATALOG,APP=SMApp,A=APP.A,esc=APP.esc;
 const NOTE='Estimate lamang ito. Kukumpirmahin ng SolarMall PH ang tamang system size, product compatibility, at backup capacity pagkatapos ng technical assessment.';
 const PRESETS=[
  {k:'led',name:'LED bulb',w:10,hrs:6,scene:'Lights'},{k:'fan',name:'Electric fan',w:50,hrs:8,scene:'Lights'},{k:'cfan',name:'Ceiling fan',w:60,hrs:8,scene:'Lights'},
  {k:'wifi',name:'WiFi router',w:12,hrs:24,scene:'TV/WiFi'},{k:'tv',name:'TV (LED 32–43")',w:80,hrs:5,scene:'TV/WiFi'},{k:'ref',name:'Refrigerator',w:150,hrs:8,scene:'Ref',motor:1,cyc:1},
  {k:'ac1',name:'Aircon 1HP inverter',w:900,hrs:8,scene:'Aircon',motor:1,cyc:1},{k:'ac15',name:'Aircon 1.5HP inverter',w:1300,hrs:8,scene:'Aircon',motor:1,cyc:1},
  {k:'pump',name:'Water pump 0.5HP',w:400,hrs:1,scene:'Pump',motor:1},{k:'wash',name:'Washing machine',w:500,hrs:1,motor:1},{k:'rice',name:'Rice cooker',w:600,hrs:1},
  {k:'micro',name:'Microwave',w:1000,hrs:.3},{k:'lap',name:'Laptop',w:60,hrs:6},{k:'pc',name:'Desktop computer',w:200,hrs:6},{k:'cctv',name:'CCTV / NVR',w:40,hrs:24},
  {k:'iron',name:'Flat iron',w:1000,hrs:.5},{k:'chg',name:'Phone charging',w:10,hrs:3}];
 const st=A.calc=A.calc||{items:[],panel:{mode:'cat',id:'',qty:10},inv:{mode:'cat',id:''},bat:{mode:'cat',id:'',qty:1}};
 let step=1;const save=()=>APP.save();
 const fmt=x=>x==null?'—':(+x).toLocaleString('en-PH',{maximumFractionDigits:2});
 const uid=()=>Math.random().toString(36).slice(2,8);
 function sceneSync(){const keys=new Set();st.items.filter(i=>i.backup).forEach(i=>{const p=PRESETS.find(x=>x.k===i.k);if(p&&p.scene)keys.add(p.scene)});
  if(st.items.some(i=>i.backup)){A.loads=[...keys];}
  const S=C.setup(st,CAT),L=window.HSLABEL;
  if(L){L.pv='Solar panels — '+(S.pc?`${st.panel.qty||0} × ${S.pc.brand} ${S.pc.w}W${S.arrayKwp?` (${fmt(S.arrayKwp)} kWp)`:''}`:'kumukuha ng kuryente mula sa araw');
   L.inv='Hybrid inverter — '+(S.ic?`${S.ic.brand} ${S.ic.model}`:'nagpapatakbo ng bahay at nagcha-charge ng battery');
   L.bat='Battery — '+(S.bc?`${st.bat.qty||1} × ${S.bc.brand} ${S.bc.model}`:'imbak ng kuryente para sa gabi at brownout')}
  const svg=document.querySelector('#hxScene svg');if(svg){const set=(sel,t)=>{const e=svg.querySelector(sel);if(e)e.textContent=t};
   set('.c1 .cs',S.pc?`${S.pc.brand} ${S.pc.w}W × ${st.panel.qty||0}`:'Kumukuha ng araw');set('.c2 .cs',S.ic?`${S.ic.brand} ${S.ic.kw||'?'}kW`:'Nagpapatakbo ng bahay');set('.c3 .cs',S.bc?`${S.bc.brand} ${S.bc.ah}Ah × ${st.bat.qty||1}`:'Imbak para sa gabi')}
  if(window.heroSync)heroSync()}
 function totalsHTML(L){return `<div class="btot" aria-live="polite"><div><span>Daily energy use</span><b>${fmt(L.dailyKwh)} kWh</b></div><div><span>Backup energy needed</span><b>${fmt(L.backupKwh)} kWh</b></div><div><span>Running together</span><b>${fmt(L.simKw)} kW</b></div></div>`}
 function itemHTML(it){const p=PRESETS.find(x=>x.k===it.k)||{},motor=it.motor||p.motor,d=C.itemDaily(it);
  return `<li class="bitem" data-id="${it.id}">
   <div class="bi-top"><input class="bi-name" data-f="name" value="${esc(it.name)}" aria-label="Appliance name"><button class="bi-x" data-act="del" aria-label="Remove ${esc(it.name)}">×</button></div>
   <div class="bi-grid">
    <label>Qty<span class="qty"><button data-act="dec" aria-label="Less">−</button><input type="number" inputmode="numeric" min="0" data-f="qty" value="${it.qty}"><button data-act="inc" aria-label="More">+</button></span></label>
    <label>Running watts / unit<input type="number" inputmode="decimal" min="0" data-f="w" value="${it.w??''}"><small>${it.k&&it.k!=='custom'?'Estimate — palitan ng nasa label':'Mula sa label'}</small></label>
    <label>Oras gamit / araw<input type="number" inputmode="decimal" min="0" max="24" step="0.5" data-f="hrs" value="${it.hrs??''}"></label>
   </div>
   ${p.cyc?'<p class="bi-hint">Nag-o-on/off ang compressor ng ref at inverter aircon, kaya nag-iiba ang kuha nito sa kuryente. Kung may kWh/araw sa label, ilagay sa ibaba para mas tama.</p>':''}
   <details${n(it.ratedKwhDay)?' open':''}><summary>May rated kWh/araw sa label?</summary><label>Rated energy per unit (kWh/day)<input type="number" inputmode="decimal" min="0" step="0.01" data-f="ratedKwhDay" value="${it.ratedKwhDay??''}"></label></details>
   <div class="bi-tg"><label class="tg"><input type="checkbox" data-f="backup" ${it.backup?'checked':''}><span>Kailangan kapag brownout</span></label>
    ${it.backup?`<label class="bh">Oras gamit sa brownout<input type="number" inputmode="decimal" min="0" max="24" step="0.5" data-f="bhrs" value="${it.bhrs??''}"></label>`:''}
    <label class="tg"><input type="checkbox" data-f="together" ${it.together!==false?'checked':''}><span>Sabay-sabay na tumatakbo</span></label></div>
   ${motor?`<label class="bi-surge">Startup (surge) watts — kung alam<input type="number" inputmode="decimal" min="0" data-f="surgeW" value="${it.surgeW??''}"><small>${n(it.surgeW)?'Salamat — gagamitin ito sa review.':'⚠ Hindi alam? Ire-review ito ng technical team bago mag-recommend ng inverter.'}</small></label>`:''}
   <p class="bi-out">≈ ${fmt(d)} kWh/araw${it.backup?` · backup ${fmt(n(it.qty)*n(it.w)*n(it.bhrs)/1000)} kWh`:''}</p></li>`}
 const n=v=>{const x=parseFloat(v);return isFinite(x)&&x>=0?x:0};
 function step1(){const L=C.loads(st.items);
  return `${totalsHTML(L)}
   <h3>Magdagdag ng appliance</h3><div class="bpre">${PRESETS.map(p=>`<button data-add="${p.k}">+ ${esc(p.name)}<small>${p.w}W</small></button>`).join('')}<button data-add="custom" class="bcustom">+ Custom appliance</button></div>
   <p class="fine">Ang preset watts ay <b>estimate lang</b> at puwedeng i-edit. Pinakatama kung gagamitin mo ang nakasulat sa label ng appliance mo.</p>
   ${st.items.length?`<ul class="blist">${st.items.map(itemHTML).join('')}</ul>`:'<p class="bempty">Wala pang appliance. Mag-tap ng isa sa itaas para magsimula.</p>'}
   <div class="bnav"><span></span><button class="btn cta" data-go="2">Next: Choose Products</button></div>`}
 function selHTML(kind,label,list,extra){const s=st[kind],brands=[...new Set(list.map(x=>x.brand))];
  const it=list.find(x=>x.id===s.id),bsel=s.mode==='help'?'__help':s.mode==='other'?'__other':(it?it.brand:(s.brand||''));
  const models=list.filter(x=>x.brand===bsel);
  const spec=kind==='panel'?(it?`${it.w} W per panel`:''):kind==='inv'?(it?`${it.kw?it.kw+' kW rated output':'Rating needs confirmation'} · ${it.type||'type to confirm'}`:''):(it?`${it.v} V · ${it.ah} Ah · ${fmt(it.v*it.ah/1000)} kWh nominal per unit`:'');
  return `<div class="bsel" data-kind="${kind}"><h3>${label}</h3>
   <label>Brand<select data-s="brand"><option value="">Pumili…</option>${brands.map(b=>`<option ${b===bsel?'selected':''}>${esc(b)}</option>`).join('')}<option value="__help" ${bsel==='__help'?'selected':''}>Help me choose</option><option value="__other" ${bsel==='__other'?'selected':''}>Other brand or model</option></select></label>
   ${s.mode==='cat'&&bsel&&models.length?`<label>Model<select data-s="model"><option value="">Pumili ng model…</option>${models.map(m=>`<option value="${m.id}" ${m.id===s.id?'selected':''}>${esc(m.model)}</option>`).join('')}</select></label>`:''}
   ${s.mode==='other'?`<label>Brand / model<input data-s="otherName" value="${esc(s.otherName||'')}" placeholder="hal. brand at model"></label><label>${kind==='panel'?'Watts per panel':kind==='inv'?'Rated output (kW)':'Energy per unit (kWh), kung alam'}<input type="number" inputmode="decimal" min="0" step="0.1" data-s="${kind==='panel'?'w':kind==='inv'?'kw':'kwh'}" value="${s[kind==='panel'?'w':kind==='inv'?'kw':'kwh']??''}"></label>`:''}
   ${s.mode==='help'?'<p class="fine">Sige — pipili ang team namin ng tugmang produkto batay sa loads mo.</p>':''}
   ${extra||''}${spec?`<p class="bspec">${esc(spec)} <span class="src">· ${esc(CAT.source)}</span></p>`:''}</div>`}
 function summaryHTML(){const L=C.loads(st.items),S=C.setup(st,CAT),rt=C.runtimeH(S.batUsableKwh,L.simBackupKw||0);
  return `<div class="bsum"><div><span>Solar array</span><b>${S.arrayKwp?fmt(S.arrayKwp)+' kWp':'—'}</b></div><div><span>Inverter rated output</span><b>${S.invKw?fmt(S.invKw)+' kW':'—'}</b></div>
   <div><span>Battery nominal energy</span><b>${S.batNominalKwh?fmt(S.batNominalKwh)+' kWh':'—'}</b></div><div><span>Battery usable energy</span><b class="${S.batUsableKwh?'':'rv'}">${S.batUsableKwh?fmt(S.batUsableKwh)+' kWh':(S.bc?'Needs technical review':'—')}</b></div>
   <div class="wide"><span>Estimated backup runtime for selected loads</span><b class="${rt?'':'rv'}">${rt?`≈ ${rt} h`:(L.backupKwh>0&&S.bc?'Needs technical review (usable energy not verified)':'Add backup loads and a battery')}</b></div></div>`}
 function step2(){return `${totalsHTML(C.loads(st.items))}
   ${selHTML('panel','Solar panels',CAT.panels,st.panel.mode!=='help'?`<label>Quantity<input type="number" inputmode="numeric" min="0" data-s="qty" value="${st.panel.qty??''}"></label>`:'')}
   ${selHTML('inv','Inverter',CAT.inverters)}
   ${selHTML('bat','Battery',CAT.batteries,st.bat.mode!=='help'?`<label>Quantity<input type="number" inputmode="numeric" min="0" data-s="qty" value="${st.bat.qty??1}"></label>`:'')}
   <div id="bLive">${summaryHTML()}</div>
   <div class="bnav"><button class="btn alt" data-go="1">Back: Appliances</button><button class="btn cta" data-go="3">Next: Review My Setup</button></div>`}
 function prodLine(kind){const s=st[kind],S=C.setup(st,CAT);if(s.mode==='help')return 'Help me choose';if(s.mode==='other')return 'Other: '+(s.otherName||'(not specified)');
  const it=kind==='panel'?S.pc:kind==='inv'?S.ic:S.bc;if(!it)return 'Not selected';return kind==='panel'?`${s.qty||0} × ${it.brand} ${it.model}`:kind==='bat'?`${s.qty||1} × ${it.brand} ${it.model}`:`${it.brand} ${it.model}`}
 function sendText(){const L=C.loads(st.items),S=C.setup(st,CAT),ch=C.checks(L,S,st),rt=C.runtimeH(S.batUsableKwh,L.simBackupKw);
  const lines=[`Loads: daily ${fmt(L.dailyKwh)} kWh · backup ${fmt(L.backupKwh)} kWh · running together ${fmt(L.simKw)} kW (backup together ${fmt(L.simBackupKw)} kW)`,
   ...st.items.map(i=>`- ${i.name}: ${n(i.qty)} × ${n(i.w)}W × ${n(i.hrs)}h${n(i.ratedKwhDay)?` (label ${n(i.ratedKwhDay)} kWh/day)`:''}${i.backup?` · backup ${n(i.bhrs)}h`:''}${i.together===false?' · not together':''}${n(i.surgeW)?` · surge ${n(i.surgeW)}W`:''}`),
   `Panels: ${prodLine('panel')}${S.arrayKwp?` (${fmt(S.arrayKwp)} kWp)`:''}`,`Inverter: ${prodLine('inv')}${S.invKw?` (${fmt(S.invKw)} kW)`:''}`,`Battery: ${prodLine('bat')}${S.batNominalKwh?` (${fmt(S.batNominalKwh)} kWh nominal; usable ${S.batUsableKwh?fmt(S.batUsableKwh)+' kWh':'needs review'})`:''}`,
   `Runtime: ${rt?'≈ '+rt+' h':'needs technical review'} · assumption ${Math.round(C.EFF*100)}% efficiency`,
   ...ch.filter(c=>c.st!=='ok').map(c=>(c.st==='bad'?'MISMATCH: ':'REVIEW: ')+c.t)];
  let t=lines.join('\n');if(t.length>1800)t=t.slice(0,1790)+'…';return t}
 function step3(){const L=C.loads(st.items),S=C.setup(st,CAT),ch=C.checks(L,S,st);const ic={ok:'✓',review:'⚠',bad:'✕'};
  return `<h3>Review My Setup</h3>${totalsHTML(L)}
   <div class="brev"><h4>Preferred products <button class="lnk" data-go="2">Edit</button></h4><ul><li>Panels: <b>${esc(prodLine('panel'))}</b></li><li>Inverter: <b>${esc(prodLine('inv'))}</b></li><li>Battery: <b>${esc(prodLine('bat'))}</b></li></ul>
    <h4>Appliances (${st.items.length}) <button class="lnk" data-go="1">Edit</button></h4><ul>${st.items.map(i=>`<li>${esc(i.name)} — ${n(i.qty)} × ${n(i.w)}W, ${n(i.hrs)}h/araw${i.backup?`, backup ${n(i.bhrs)}h`:''}</li>`).join('')||'<li>Wala pa</li>'}</ul></div>
   ${summaryHTML()}
   <div class="bchk"><h4>Technical checks</h4><ul>${ch.map(c=>`<li class="c-${c.st}"><span>${ic[c.st]}</span>${esc(c.st==='review'&&!/review/i.test(c.t)?'Needs technical review: '+c.t:c.t)}</li>`).join('')||'<li class="c-review"><span>⚠</span>Pumili ng products para makita ang checks.</li>'}</ul></div>
   <div class="bassume"><h4>Assumptions</h4><ul><li>Energy = quantity × watts × oras ÷ 1,000 (o ang rated kWh/araw kung inilagay mo).</li><li>Ang "running together" ay base sa mga appliance na minarkahan mong sabay-sabay.</li><li>Runtime = usable battery energy × ${Math.round(C.EFF*100)}% efficiency ÷ backup load na sabay-sabay — ipinapakita lang kapag verified ang usable energy.</li><li>Ang product specs ay mula sa ${esc(CAT.source)}.</li></ul></div>
   <div class="bsend"><h4>Ito ang ipapadala kasama ng booking mo</h4><pre>${esc(sendText())}</pre></div>
   <div class="bnav"><button class="btn alt" data-go="2">Back: Products</button><button class="btn cta" data-act="book">Use this &amp; Book My Solar Consultation</button></div>`}
 function render(keepFocus){const f=document.activeElement,fid=f&&f.closest('[data-id]')?.dataset.id,ff=f&&(f.dataset.f||f.dataset.s),fk=f&&f.closest('.bsel')?.dataset.kind,pos=f&&f.selectionStart;
  root.querySelectorAll('.bstep').forEach(b=>b.setAttribute('aria-current',+b.dataset.go===step?'step':'false'));
  document.getElementById('bBody').innerHTML=step===1?step1():step===2?step2():step3();
  if(keepFocus&&ff){const sel=fid?`[data-id="${fid}"] [data-f="${ff}"]`:fk?`.bsel[data-kind="${fk}"] [data-s="${ff}"]`:null;const el=sel&&root.querySelector(sel);if(el){el.focus();try{if(pos!=null)el.setSelectionRange(pos,pos)}catch(e){}}}}
 function liveUpdate(){const L=C.loads(st.items);const t=root.querySelector('.btot');if(t)t.outerHTML=totalsHTML(L);
  root.querySelectorAll('.bitem').forEach(li=>{const it=st.items.find(x=>x.id===li.dataset.id);if(!it)return;const o=li.querySelector('.bi-out');if(o)o.textContent=`≈ ${fmt(C.itemDaily(it))} kWh/araw${it.backup?` · backup ${fmt(n(it.qty)*n(it.w)*n(it.bhrs)/1000)} kWh`:''}`});
  const lv=document.getElementById('bLive');if(lv)lv.innerHTML=summaryHTML();sceneSync();save()}
 root.innerHTML=`<div class="wrap"><h2 class="sec-t">Calculate My Loads &amp; Build My Setup</h2>
  <p class="bintro">Ilista ang mga appliance mo, pumili ng gustong products, at makita ang buod — puwedeng i-edit ang bawat hakbang.</p>
  <nav class="bsteps" aria-label="Steps"><button class="bstep" data-go="1">1<span>Add Appliances</span></button><button class="bstep" data-go="2">2<span>Choose Products</span></button><button class="bstep" data-go="3">3<span>Review My Setup</span></button></nav>
  <div id="bBody"></div><p class="bnote">${NOTE}</p></div>`;
 root.addEventListener('click',e=>{const t=e.target.closest('button');if(!t||!root.contains(t))return;
  if(t.dataset.go){step=+t.dataset.go;render();root.scrollIntoView({behavior:'smooth',block:'start'});return}
  if(t.dataset.add){const p=PRESETS.find(x=>x.k===t.dataset.add);st.items.push(p?{id:uid(),k:p.k,name:p.name,qty:1,w:p.w,hrs:p.hrs,backup:false,bhrs:4,together:true,motor:p.motor||0}:{id:uid(),k:'custom',name:'Custom appliance',qty:1,w:'',hrs:'',backup:false,bhrs:4,together:true});save();render();sceneSync();
   const last=root.querySelector('.bitem:last-child .bi-name');if(last){last.scrollIntoView({block:'center',behavior:'smooth'});if(t.dataset.add==='custom')last.select()}return}
  const li=t.closest('.bitem');if(li){const it=st.items.find(x=>x.id===li.dataset.id);
   if(t.dataset.act==='del'){st.items=st.items.filter(x=>x!==it);save();render();sceneSync()}
   if(t.dataset.act==='inc'){it.qty=n(it.qty)+1;render(true);liveUpdate()}
   if(t.dataset.act==='dec'){it.qty=Math.max(0,n(it.qty)-1);render(true);liveUpdate()}return}
  if(t.dataset.act==='book'){A.calcSummary=sendText();const L=C.loads(st.items);
   const short=`Setup builder: daily ${fmt(L.dailyKwh)} kWh, backup ${fmt(L.backupKwh)} kWh. Panels: ${prodLine('panel')}. Inverter: ${prodLine('inv')}. Battery: ${prodLine("bat")}`.slice(0,390);
   A.calcShort=short;
   if(st.items.some(i=>i.backup)&&!(A.goals||[]).includes('Backup'))A.goals=[...(A.goals||[]),'Backup'];
   sceneSync();save();if(window.heroChoose)heroChoose('book',true);else startFlow()}});
 root.addEventListener('input',e=>{const el=e.target;const li=el.closest('.bitem');
  if(li&&el.dataset.f){const it=st.items.find(x=>x.id===li.dataset.id);const f=el.dataset.f;it[f]=el.type==='checkbox'?el.checked:(f==='name'?el.value:el.value);
   if(el.type==='checkbox'){render(true)}liveUpdate();return}
  const bs=el.closest('.bsel');if(bs&&el.dataset.s){const s=st[bs.dataset.kind],k=el.dataset.s;
   if(k==='brand'){s.mode=el.value==='__help'?'help':el.value==='__other'?'other':'cat';s.brand=el.value;s.id='';render(true)}
   else if(k==='model'){s.id=el.value;render(true)}
   else{s[k]=el.value}
   liveUpdate()}});
 render();sceneSync();
 window.SMBuilder={open(){step=1;render();root.scrollIntoView({behavior:'smooth',block:'start'})},sendText,state:st};
})();
