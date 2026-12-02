/* SolarMall PH catalog for the setup builder.
   Source: live solarmallph.com shop listing (names/specs as listed), Dec 2026.
   Only specs printed in the listing are filled in; everything else is null = "needs technical review".
   battV: battery bus voltage class from the model/spec (LP1 / -LV = low-voltage 48 V class; "24V SYSTEM" = 24 V).
   usableKwh / maxDischargeA / comms / mpptVmax are intentionally null until verified by SolarMall PH. */
window.SM_CATALOG={
 source:'SolarMall PH shop listing',
 panels:[
  {id:'hanersun-600',brand:'Hanersun',model:'HN21RN-66HT600W',w:600},
  {id:'ae-460bf',brand:'AE Solar (AE German)',model:'460W bifacial n-type',w:460},
  {id:'ae-550',brand:'AE Solar (AE German)',model:'550W monofacial',w:550},
  {id:'ae-580',brand:'AE Solar (AE German)',model:'AE_CMD-144BDS 580W',w:580},
  {id:'ae-620',brand:'AE Solar (AE German)',model:'CMER-132BDS 620W',w:620},
  {id:'ae-630',brand:'AE Solar (AE German)',model:'CMER-132BDS 630W',w:630},
  {id:'aiko-640',brand:'AIKO',model:'ABC G40-MCH72Dw 640W',w:640},
  {id:'aiko-650',brand:'AIKO',model:'G-MCH72Dw 650W',w:650},
  {id:'astron-555',brand:'Astron',model:'555W',w:555},
  {id:'jinko-635',brand:'Jinko',model:'Tiger Neo 78HL4-(V) 635W',w:635},
  {id:'nuuko-595',brand:'Nuuko',model:'NKM595N-144BDM10',w:595},
  {id:'nuuko-630',brand:'Nuuko',model:'NKM630N-132BDR12',w:630},
  {id:'ronma-585',brand:'Ronma',model:'RM-585W-182M/144TB',w:585},
  {id:'sunket-600',brand:'Sunket',model:'600W',w:600},
  {id:'sunri-300',brand:'Sunri',model:'300W',w:300},
  {id:'trina-575',brand:'Trina',model:'575W',w:575},
  {id:'trina-620',brand:'Trina',model:'620W',w:620},
  {id:'trina-630',brand:'Trina',model:'630W',w:630}
 ],
 inverters:[
  {id:'yin-hyb-6.6',brand:'Yinergy',model:'Hybrid 6.6kW (Alta)',kw:6.6,type:'hybrid',battV:null},
  {id:'yin-hyb-8',brand:'Yinergy',model:'Hybrid IP65 8kW',kw:8,type:'hybrid',battV:null},
  {id:'yin-hyb-10',brand:'Yinergy',model:'Hybrid 10kW',kw:10,type:'hybrid',battV:null},
  {id:'yin-hyb-12',brand:'Yinergy',model:'Hybrid 12kW',kw:12,type:'hybrid',battV:null},
  {id:'yin-og-3.6',brand:'Yinergy',model:'Off-grid 3.6kW (24V system)',kw:3.6,type:'off-grid',battV:24},
  {id:'yin-og-6.5',brand:'Yinergy',model:'OG2-1P6K5-DT off-grid 6.5kW',kw:6.5,type:'off-grid',battV:null},
  {id:'deye-5',brand:'Deye',model:'SUN-5K-SG04LP1-EU-SM2',kw:5,type:'hybrid',battV:48},
  {id:'deye-6-sg05',brand:'Deye',model:'SUN-6K-SG05LP1-EU-AM2-P',kw:6,type:'hybrid',battV:48},
  {id:'deye-6-sg06',brand:'Deye',model:'SUN-6K-SG06LP1-EU-CM2',kw:6,type:'hybrid',battV:48},
  {id:'deye-8-sg05',brand:'Deye',model:'SUN-8K-SG05LP1-EU-AM2-P',kw:8,type:'hybrid',battV:48},
  {id:'deye-8-sg06',brand:'Deye',model:'SUN-8K-SG06LP1-EU-CM3',kw:8,type:'hybrid',battV:48},
  {id:'deye-10',brand:'Deye',model:'SUN-10K-SG06LP1-EU-CM3',kw:10,type:'hybrid',battV:48},
  {id:'deye-12',brand:'Deye',model:'SUN-12K-SG02LP1-EU-AM3-P',kw:12,type:'hybrid',battV:48},
  {id:'deye-16',brand:'Deye',model:'SUN-16K-SG01LP1-EU-AM3-P',kw:16,type:'hybrid',battV:48},
  {id:'deye-18',brand:'Deye',model:'SUN-18K-SG01LP1-EU-AM3-P',kw:18,type:'hybrid',battV:48},
  {id:'deye-gti-3.6',brand:'Deye',model:'SUN-3.6K-G04P1-EU-AM1 (on-grid)',kw:3.6,type:'grid-tie',battV:0},
  {id:'deye-gti-10',brand:'Deye',model:'SUN-10K-G02P1-EU-AM2 (on-grid)',kw:10,type:'grid-tie',battV:0},
  {id:'solax-hyb-6',brand:'Solax',model:'X1-HYB-6.0-LV',kw:6,type:'hybrid',battV:48},
  {id:'solax-hyb-8',brand:'Solax',model:'Hybrid 8kW',kw:8,type:'hybrid',battV:null},
  {id:'solax-gti-6',brand:'Solax',model:'GTI 6kW (on-grid)',kw:6,type:'grid-tie',battV:0},
  {id:'solax-gti-8',brand:'Solax',model:'GTI 8kW (on-grid)',kw:8,type:'grid-tie',battV:0},
  {id:'solis-hyb-5',brand:'Solis',model:'Hybrid 5kW',kw:5,type:'hybrid',battV:null},
  {id:'solis-eh1p6k',brand:'Solis',model:'S6-EH1P6K-L-PLUS',kw:null,type:'hybrid',battV:null,note:'Listing shows "8kw" but the model code suggests 6 kW — rating needs confirmation'},
  {id:'solis-gti-6',brand:'Solis',model:'GTI 6kW (on-grid)',kw:6,type:'grid-tie',battV:0},
  {id:'luck-6',brand:'Luckener',model:'Ei.H006KL-A1.22-P1NV-L',kw:6,type:null,battV:null},
  {id:'luck-8',brand:'Luckener',model:'Ei.H008KL-A1.23-P1NV-L',kw:8,type:null,battV:null},
  {id:'luck-12',brand:'Luckener',model:'Ei.H012KL-A1.34-P1NV-L',kw:12,type:null,battV:null},
  {id:'srne-og-10',brand:'SRNE',model:'Off-grid 10kW',kw:10,type:'off-grid',battV:null}
 ],
 batteries:[
  {id:'lanfang-100',brand:'Lanfang',model:'SK-ST5120 51.2V 100Ah',v:51.2,ah:100},
  {id:'lanfang-314',brand:'Lanfang',model:'LF-UT-51.2V314AH',v:51.2,ah:314},
  {id:'solax-100',brand:'Solax (Triple Power)',model:'LD51C 51.2V 100Ah',v:51.2,ah:100},
  {id:'solax-314',brand:'Solax (Triple Power)',model:'TB-LD160 51.2V 314Ah',v:51.2,ah:314},
  {id:'ginza-330',brand:'Ginza',model:'51.2V 330Ah IP20',v:51.2,ah:330},
  {id:'sunnix-100',brand:'Sunnix',model:'SNE-ES SW5 51.2V 100Ah',v:51.2,ah:100},
  {id:'sunnix-200',brand:'Sunnix',model:'51.2V 200Ah',v:51.2,ah:200},
  {id:'sunnix-640',brand:'Sunnix',model:'SNE-ES F32 51.2V 640Ah',v:51.2,ah:640},
  {id:'deye-314',brand:'Deye',model:'SE-F16 51.2V 314Ah',v:51.2,ah:314},
  {id:'lvtopsun-200',brand:'LV Topsun',model:'LVTS-512200-G3 51.2V 200Ah',v:51.2,ah:200},
  {id:'lvtopsun-300',brand:'LV Topsun',model:'LVTS-512300-G3 51.2V 300Ah',v:51.2,ah:300},
  {id:'lvtopsun-314',brand:'LV Topsun',model:'LVTS-512314-G4 51.2V 314Ah',v:51.2,ah:314},
  {id:'menred-314',brand:'Menred',model:'LFP.1607.F 51.2V 314Ah',v:51.2,ah:314},
  {id:'srne-314',brand:'SRNE',model:'SE16B-Pro 51.2V 314Ah',v:51.2,ah:314}
 ]
};
