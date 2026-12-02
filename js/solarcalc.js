/* Pure calculation + compatibility rules for the SolarMall PH load calculator / setup builder.
   No DOM. All results are estimates; anything unverified is returned as a "review" flag. */
(function(root){
 const EFF=0.90; // stated assumption: inverter + battery round-trip efficiency used for runtime
 const MOTOR=/(ref|fridge|freezer|aircon|air con|pump|washing|motor|compressor)/i;
 const n=v=>{const x=parseFloat(v);return isFinite(x)&&x>=0?x:0};
 function itemDaily(it){const q=n(it.qty)||0;if(n(it.ratedKwhDay)>0)return q*n(it.ratedKwhDay);return q*n(it.w)*n(it.hrs)/1000}
 function loads(items){let daily=0,backup=0,sim=0,simBackup=0;const flags=[];
  (items||[]).forEach(it=>{const q=n(it.qty);daily+=itemDaily(it);
   if(it.backup){backup+=q*n(it.w)*n(it.bhrs)/1000;if(it.together!==false)simBackup+=q*n(it.w)/1000}
   if(it.together!==false)sim+=q*n(it.w)/1000;
   if((it.motor||MOTOR.test(it.name||''))&&!(n(it.surgeW)>0)&&q>0)flags.push({k:'surge',item:it.name});
   if(it.backup&&!(n(it.w)>0))flags.push({k:'nowatt',item:it.name})});
  const r=x=>Math.round(x*100)/100;
  return{dailyKwh:r(daily),backupKwh:r(backup),simKw:r(sim),simBackupKw:r(simBackup),flags}}
 function setup(sel,cat){const out={};const p=sel.panel||{},iv=sel.inv||{},b=sel.bat||{};
  const pc=cat.panels.find(x=>x.id===p.id),ic=cat.inverters.find(x=>x.id===iv.id),bc=cat.batteries.find(x=>x.id===b.id);
  const pw=pc?pc.w:n(p.w);out.arrayKwp=pw&&n(p.qty)?Math.round(pw*n(p.qty)/10)/100:null;
  out.invKw=ic?ic.kw:(n(iv.kw)||null);out.invType=ic?ic.type:null;out.invBattV=ic?ic.battV:null;
  out.batNominalKwh=bc?Math.round(bc.v*bc.ah*n(b.qty||1)/10)/100:(n(b.kwh)?Math.round(n(b.kwh)*n(b.qty||1)*100)/100:null);
  out.batUsableKwh=bc&&bc.usableKwh?Math.round(bc.usableKwh*n(b.qty||1)*100)/100:null; // only when verified
  out.batV=bc?bc.v:null;out.pc=pc;out.ic=ic;out.bc=bc;return out}
 function runtimeH(usableKwh,backupKw){if(!(usableKwh>0)||!(backupKw>0))return null;return Math.round(usableKwh*EFF/backupKw*10)/10}
 function checks(L,S,sel){const c=[];const add=(st,t)=>c.push({st,t});
  const iv=sel.inv||{},b=sel.bat||{},p=sel.panel||{};
  if(iv.mode==='other'||b.mode==='other'||p.mode==='other')add('review','Other brand/model: specs will be checked by our technical team.');
  if(iv.mode==='help'||b.mode==='help'||p.mode==='help')add('review','"Help me choose": our team will recommend the matching product.');
  // inverter output vs backup load
  if(S.invKw&&L.simBackupKw>0){if(L.simBackupKw>S.invKw)add('bad',`Backup loads that run together (${L.simBackupKw} kW) exceed the inverter's rated output (${S.invKw} kW). Choose a bigger inverter or run fewer loads together.`);
   else add('review',`Backup loads that run together (${L.simBackupKw} kW) are within the ${S.invKw} kW rated output. The inverter's backup (EPS) output rating still needs confirmation.`)}
  else if(L.simBackupKw>0&&!S.invKw)add('review','Inverter output rating not available — needs technical review.');
  // inverter type vs battery
  if(S.bc||b.mode==='other'){if(S.invType==='grid-tie')add('bad','The selected on-grid (GTI) inverter does not work with a battery, so it gives no brownout backup. Choose a hybrid or off-grid inverter.');
   if(S.invType===null&&S.ic)add('review','Inverter type (hybrid/off-grid) needs confirmation before pairing with a battery.')}
  // voltage
  if(S.bc&&S.ic){if(S.invBattV===24&&S.batV>40)add('bad',`Voltage mismatch: this inverter is for a 24 V battery system, the selected battery is ${S.batV} V.`);
   else if(S.invBattV===48&&S.batV>40&&S.batV<60)add('ok',`Battery voltage class matches (${S.batV} V battery, 48 V-class inverter).`);
   else if(S.invBattV!==0)add('review','Inverter battery-voltage range not verified — needs technical review.')}
  if(S.bc&&S.ic&&S.invType!=='grid-tie')add('review','Manufacturer-supported battery communication (BMS) between this inverter and battery needs technical review.');
  if(S.bc)add('review','Battery maximum discharge current/power not verified — needs technical review.');
  if(S.bc&&!S.batUsableKwh)add('review','Usable battery energy not verified, so backup runtime is not estimated yet.');
  if(S.arrayKwp&&S.ic)add('review','Panel string limits (inverter MPPT voltage/current) need technical review.');
  if(S.arrayKwp&&S.invKw&&S.arrayKwp>S.invKw*1.5)add('review',`Array (${S.arrayKwp} kWp) is much larger than the inverter rating (${S.invKw} kW) — oversizing needs review.`);
  if(S.ic&&S.ic.note)add('review',S.ic.note);
  L.flags.filter(f=>f.k==='surge').forEach(f=>add('review',`${f.item}: startup (surge) demand unknown — needs review before recommending an inverter.`));
  L.flags.filter(f=>f.k==='nowatt').forEach(f=>add('review',`${f.item}: running watts missing — backup energy can't include it.`));
  return c}
 root.SolarCalc={EFF,itemDaily,loads,setup,runtimeH,checks};
 if(typeof module!=='undefined')module.exports=root.SolarCalc;
})(typeof window!=='undefined'?window:globalThis);
