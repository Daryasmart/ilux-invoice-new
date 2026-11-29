<?php
/**
 * 1.4.0 page changes — new/updated functions (installed just before the boot block).
 */

defined( 'ABSPATH' ) || exit;

$p = array();

$p['overrides'] = array(
	<<<'__F'
// ---------- boot ----------
__F
,
	<<<'__R'
// ---------- 1.4.0: pricing, derived list, coefficients, advance payments ----------
function roundFor(list,v){ return (list && list.currency==='IRT')? Math.round(v) : round2(v); }
function customerPriceOf(item){
  if(!item) return null;
  if(item.prices && item.prices.customer!=null && item.prices.customer!=='') return +item.prices.customer;
  if(item.price!=null && item.price!=='') return +item.price;
  return null;
}
function tierDiscountOf(list,tier){
  if(!list || tier==='customer' || list.currency==='IRT') return 0;
  const set=(list.discounts && typeof list.discounts==='object')? list.discounts : (S.settings.tierDiscounts || TIER_DISCOUNTS);
  const d=+set[tier];
  return (isFinite(d) && d>0 && d<100)? d : 0;
}
// coefficient of one list for one price column (1 = unchanged)
function listFactorOf(list,tier){
  if(!list) return 1;
  const own=((S.settings.fxLists||{})[list.id]||{})[tier];
  if(own!=null && own!==''){ const v=+own; if(isFinite(v) && v>0) return v; }
  const old=+((S.settings.fxFactors||{})[tier]);
  return (isFinite(old) && old>0)? old : 1;
}
function catPriceBase(list,item,tier){
  if(!list||!item) return null;
  const has=v=>v!=null && v!=='';
  if(item.prices){
    if(has(item.prices[tier])) return +item.prices[tier];
    const c=customerPriceOf(item);
    if(c!=null){ const d=tierDiscountOf(list,tier); return d? roundFor(list,c*(1-d/100)) : c; }
    const any=Object.values(item.prices).find(has); return any!=null? +any : 0;
  }
  const p=+item.price||0;
  const d=tierDiscountOf(list,tier);
  return d? roundFor(list,p*(1-d/100)) : p;
}
catPrice = function(list,item,tier){
  if(!list||!item) return null;
  if(list.derivedFrom){ // iLUX ($): the same tier of the toman list, in dollars
    const src=listById(list.derivedFrom);
    const si=src? (src.items.find(i=>i.code===item.code && i.name===item.name) || src.items.find(i=>i.code===item.code)) : null;
    if(!src||!si) return 0;
    const sp=catPrice(src,si,tier);
    return round2(((+(sp||0))/(+list.exchangeRate||1))*listFactorOf(list,tier));
  }
  const base=catPriceBase(list,item,tier);
  if(base==null) return null;
  return roundFor(list,(+base||0)*listFactorOf(list,tier));
};

blankDraft = function(){
  const st=S.settings;
  return {docType:'pre',tier:'customer',editNumber:null,customer:{name:'',phone:'',address:''},items:[],
    rates:{EUR:st.rates?.EUR||'',USD:st.rates?.USD||''},discountPct:'',taxPct:st.taxPct??10,engPct:st.engPct??'',status:'تسویه نشده',settleDays:st.settleDays??2,note:'',date:'',payments:[]};
};

totalsHtml = function(inv,r){
  const rows=[];
  const has=c=>r.grossByCur[c]>0;
  if(has('IRT') && (has('EUR')||has('USD'))) rows.push(['جمع اقلام تومانی',fmt(r.byCur.IRT,'IRT',true)+' تومان']);
  for(const c of ['EUR','USD']) if(has(c)){
    const rn=c==='EUR'?'یورو':'دلار';
    rows.push([`جمع اقلام ${CUR[c].name}<div class="muted"><bdi dir="ltr">${CUR[c].sym} ${fmt(r.byCur[c],c,true)}</bdi> × نرخ ${rn} ${r.rate[c]>0?fmt(r.rate[c],'IRT',true)+' تومان':'(ثبت نشده)'}</div>`, r.rate[c]>0? fmt(r.byCur[c]*r.rate[c],'IRT',true)+' تومان':'—','grp']);
  }
  rows.push(['جمع تخفیف اقلام', fmt(r.lineDisc,'IRT',true)+' تومان']);
  if(r.eng>0) rows.push([`خدمات مهندسی (${faDigits(r.ePct)}٪)`, fmt(r.eng,'IRT',true)+' تومان']);
  rows.push(['جمع کل', fmt(r.total,'IRT',true)+' تومان']);
  rows.push([`تخفیف فاکتور (${faDigits(r.dPct)}٪)`, fmt(r.dAmt,'IRT',true)+' تومان']);
  rows.push([`مالیات بر ارزش افزوده (${faDigits(r.tPct)}٪)`, fmt(r.tax,'IRT',true)+' تومان']);
  rows.push(['تعداد اقلام', faDigits(r.units)+' عدد']);
  const pay = r.missingRate.length? 'نرخ ارز ثبت نشده' : fmt(r.due,'IRT',true)+' تومان';
  const paidRow = r.paid>0? `<tr><td>پرداختی مشتری (علی‌الحساب)</td><td class="n">${fmt(r.paid,'IRT',true)} تومان</td></tr>` : '';
  return `<table class="inv-tot"><tbody>${rows.map(x=>`<tr class="${x[2]||''}"><td>${x[0]}</td><td class="n">${x[1]}</td></tr>`).join('')}${paidRow}<tr class="pay"><td>${r.paid>0?'مانده قابل پرداخت':'قابل پرداخت'}</td><td class="n">${pay}</td></tr></tbody></table>`;
};

renderSummary = function(){
  const d=S.draft; const r=calc(d);
  const parts=[];
  for(const c of ['IRT','EUR','USD']) if(r.grossByCur[c]>0) parts.push([`جمع ${CUR[c].name}`,money(r.byCur[c],c)]);
  parts.push(['تخفیف',fmt(r.dAmt+r.lineDisc,'IRT')+' ت']);
  if(r.eng>0) parts.push(['خدمات مهندسی',fmt(r.eng,'IRT')+' ت']);
  parts.push(['مالیات',fmt(r.tax,'IRT')+' ت']);
  if(r.paid>0) parts.push(['پرداختی مشتری',fmt(r.paid,'IRT')+' ت']);
  parts.push(['تعداد',fmt(r.units,'IRT')]);
  $('#sumList').innerHTML=parts.map(p=>`<div><span>${p[0]}</span><b class="num">${p[1]}</b></div>`).join('')+
    `<div class="pay"><span>${r.paid>0?'مانده قابل پرداخت':'قابل پرداخت'}</span><b class="num">${r.missingRate.length?'— نرخ ارز':fmt(r.paid>0?r.due:r.pay,'IRT')+' تومان'}</b></div>`;
  $('#btnIssue').textContent = d.editNumber? 'ذخیره ویرایش فاکتور' : (d.tier==='partner'?'صدور و دانلود (همکار + مشتری)':'صدور و دانلود PDF');
};

updateMeta = function(){
  const today=jalali(new Date());
  const ed=S.draft.editNumber;
  $('#nSub').textContent= ed? `ویرایش فاکتور شماره ${faDigits(ed)} — قیمت اقلام همان قیمت زمان صدور می‌ماند` : `شماره ${faDigits(S.next)} · تاریخ ${S.draft.date?faDigits(enDigits(S.draft.date)):today}`;
  $('#nTitle').textContent= ed? `ویرایش ${S.draft.docType==='final'?'فاکتور فروش':'پیش‌فاکتور'}` : (S.draft.docType==='final'?'فاکتور فروش جدید':'پیش‌فاکتور جدید');
  const realLists=S.lists.filter(l=>!l.__virtual);
  $('#topMeta').textContent= realLists.length? `${faDigits(realLists.reduce((a,l)=>a+l.items.length,0))} محصول در ${faDigits(realLists.length)} لیست` : '';
};

// ---------- advance payments form ----------
function renderPayments(){
  const d=S.draft; if(!Array.isArray(d.payments)) d.payments=[];
  const panel=$('#payPanel'); if(!panel) return;
  const on=aliStatus(d.status);
  panel.hidden=!on;
  if(!on) return;
  if(!d.payments.length) d.payments.push({amount:'',date:jalali(new Date()),note:''});
  $('#payRows').innerHTML=d.payments.map((p,i)=>`<div class="grid g4" data-pay="${i}" style="align-items:end">
    <label class="f"><span>پرداخت ${PAY_ORD[i]||faDigits(i+1)} — مبلغ (تومان)</span><input class="in ltr" data-pf="amount" inputmode="decimal" autocomplete="off" value="${esc(p.amount)}"></label>
    <label class="f"><span>تاریخ</span><input class="in ltr" data-pf="date" autocomplete="off" placeholder="${jalali(new Date())}" value="${esc(p.date)}"></label>
    <label class="f"><span>توضیحات</span><input class="in" data-pf="note" autocomplete="off" value="${esc(p.note)}"></label>
    <div style="align-self:end;padding-bottom:2px">${d.payments.length>1?`<button class="btn danger sm" type="button" data-paydel>حذف این پرداخت</button>`:''}</div></div>`).join('');
  const b=$('#btnAddPay'); if(b) b.disabled=d.payments.length>=10;
}

// ---------- the derived iLUX ($) list ----------
function decorateLists(){
  const out=(S.lists||[]).filter(l=>!l.__virtual);
  for(const def of DERIVED_LISTS){
    if(out.some(l=>l.id===def.id)) continue;
    const src=out.find(l=>l.id===def.derivedFrom); if(!src) continue;
    out.push({id:def.id,name:def.name,brand:def.name,currency:def.currency,order:def.order,
      derivedFrom:def.derivedFrom,exchangeRate:def.exchangeRate,
      items:(src.items||[]).map(it=>({code:it.code,name:it.name})),__virtual:true});
  }
  out.sort((a,b)=>(a.order??99)-(b.order??99));
  S.lists=out;
}

// ---------- coefficients ----------
function onFxEdit(e){
  const t=e.target; if(!t || !t.matches || !t.matches('[data-fxl],[data-pfx]')) return;
  const id=t.dataset.fxl || t.dataset.pfx, tier=t.dataset.fxt || t.dataset.pft;
  const raw=String(t.value).trim(); const v= raw===''? 1 : fxNum(raw);
  if(!(v>=0.1 && v<=10)){ t.classList.add('need'); return; }
  t.classList.remove('need');
  S.settings.fxLists=S.settings.fxLists||{};
  S.settings.fxLists[id]=S.settings.fxLists[id]||{};
  S.settings.fxLists[id][tier]=v;
  if(currentView==='new'){ recomputeUnits(); renderItems(); renderSummary(); schedulePreview(); }
  if(currentView==='prices' && t.dataset.pfx){ renderPriceRows(); }
}
function renderFxTable(){
  const box=$('#fxTable'); if(!box) return;
  const cols=TIERS.map(t=>t.k);
  box.innerHTML=`<table class="dt"><thead><tr><th>لیست قیمت</th>${TIERS.map(t=>`<th style="min-width:96px">${esc(t.t)}</th>`).join('')}</tr></thead><tbody>${
    S.lists.map(l=>`<tr><td><b>${esc(l.name)}</b></td>${cols.map(k=>`<td style="width:100px"><label class="f"><span>${esc((TIER[k]||{}).t||k)}</span><input class="in ltr num" data-fxl="${esc(l.id)}" data-fxt="${k}" inputmode="decimal" value="${esc(String(listFactorOf(l,k)).replace('.','/'))}"></label></td>`).join('')}</tr>`).join('')
  }</tbody></table>`;
}

// ---------- price lists screen ----------
function priceCols(l){ const tk=listTierKeys(l); return (tk&&tk.length)? tk : TIERS.map(t=>t.k); }
function cellEditable(l,it,k){ return !l.__virtual; }
function fxStrip(l){
  return `<div class="toolbar" style="margin-bottom:10px;align-items:flex-end"><span class="sub">ضریب «${esc(l.name)}»:</span>${TIERS.map(t=>`<label class="f" style="min-width:108px"><span>${esc(t.t)}</span><input class="in ltr num" data-pfx="${esc(l.id)}" data-pft="${t.k}" inputmode="decimal" value="${esc(String(listFactorOf(l,t.k)).replace('.','/'))}"></label>`).join('')}</div>`;
}
renderPrices = function(){
  if(!S.activeList || !listById(S.activeList)) S.activeList=S.lists[0]?.id||null;
  $('#listChips').innerHTML=S.lists.map(l=>`<button type="button" data-l="${esc(l.id)}" aria-pressed="${l.id===S.activeList}">${esc(l.name)} <span style="opacity:.6">${CUR[l.currency].sym}</span></button>`).join('');
  const body=$('#listBody'); const l=listById(S.activeList);
  if(!l){ body.innerHTML=`<div class="items-empty">${S.loaded.lists?'هنوز لیست قیمتی ثبت نشده است.':'در حال بارگذاری…'}</div>`; return; }
  if(!S.priceEdits || S.priceEdits.id!==l.id || !S.priceEdits.dirty) S.priceEdits={id:l.id,items:structuredClone(l.items),dirty:false};
  const virt=!!l.__virtual; const cols=priceCols(l); const disc=(S.settings.tierDiscounts||TIER_DISCOUNTS);
  body.innerHTML=`
  ${virt?'':`<section class="panel" style="margin-bottom:14px">
    <h2>به‌روزرسانی «${esc(l.name)}» با فایل جدید</h2>
    <div class="upload"><input type="file" id="upFile" accept=".pdf,.xlsx,.xls,.csv"><div class="sub">فایل PDF یا اکسل همان لیست را انتخاب کنید. قیمت‌ها بر اساس کد محصول تطبیق داده می‌شوند و قبل از ثبت، تغییرات را می‌بینید.</div></div>
    <div id="upResult"></div>
  </section>`}
  <div class="toolbar" style="margin-bottom:10px;justify-content:space-between">
    <input class="in" id="prSearch" placeholder="جستجو در ${esc(l.name)}…" style="min-width:240px">
    <div class="toolbar"><span class="sub">${faDigits(l.items.length)} محصول · ${l.currency==='IRT'?'قیمت‌ها به تومان':'قیمت‌ها به '+(l.currency==='EUR'?'یورو':'دلار')}</span>${virt?'':`<button class="btn ghost sm" id="btnXlOne" type="button">خروجی اکسل این لیست</button><button class="btn sm" id="btnAddProd" type="button">+ افزودن محصول</button><span id="delListSlot"><button class="btn danger sm" id="btnDelList" type="button">حذف لیست</button></span>`}</div>
  </div>
  ${virt?`<div class="hint" style="margin:0 0 10px">این لیست دستی ثبت نمی‌شود؛ قیمت دلاری هر قلم از قیمت همان سطح در لیست «${esc((listById(l.derivedFrom)||{}).name||'iLUX (IRT)')}» با نرخ ${faDigits(fmt(l.exchangeRate||265000,'IRT'))} تومان ساخته می‌شود. با تغییر لیست تومانی یا ضریب همین لیست، این ستون‌ها هم عوض می‌شوند.</div>`
   : l.currency!=='IRT'?`<div class="hint" style="margin:0 0 10px">قیمت فعلی هر قلم به‌عنوان «قیمت مشتری» ثبت شده است. ستون انحصاری، شوروم اول، شوروم دوم و همکار عمداً خالی است تا خودتان وارد کنید؛ تا وقتی خالی بماند، هر ستون با تخفیف ${faDigits(disc.exclusive)}٪، ${faDigits(disc.showroom1)}٪، ${faDigits(disc.showroom2)}٪ و ${faDigits(disc.partner)}٪ از قیمت مشتری حساب می‌شود.</div>`:''}
  ${fxStrip(l)}
  <div class="card-table prices-scroll"><table class="dt" id="prTable"><thead><tr><th>کد</th><th>نام محصول</th>${cols.map(k=>`<th>${esc(TIER[k].t)}</th>`).join('')}<th></th></tr></thead><tbody></tbody></table>
  <div class="dirty-bar" id="dirtyBar" ${S.priceEdits.dirty?'':'hidden'}><span>تغییرات ذخیره نشده دارید.</span><div class="toolbar"><button class="btn ghost sm" id="btnDiscard" type="button">انصراف</button><button class="btn sm" id="btnSaveList" type="button">ذخیره تغییرات</button></div></div></div>`;
  renderPriceRows();
};
renderPriceRows = function(){
  const l=listById(S.activeList); if(!l) return; const virt=!!l.__virtual; const cols=priceCols(l);
  const q=normTxt($('#prSearch')?.value||'');
  const tb=$('#prTable tbody'); if(!tb) return;
  tb.innerHTML=S.priceEdits.items.map((it,i)=>{ if(q && !normTxt(it.code+' '+it.name).includes(q)) return '';
    const cells=cols.map(k=>{
      if(!cellEditable(l,it,k)) return `<td class="num" style="width:120px">${money(catPrice(l,it,k)||0,l.currency)}<div class="sub" style="font-size:10.5px">خودکار</div></td>`;
      const v=it.prices?it.prices[k]:undefined;
      const shown=(v!=null&&v!=='')? fmt(+v,l.currency) : (k==='customer'? (it.price!=null&&it.price!==''?fmt(+it.price,l.currency):'') : '');
      const f=listFactorOf(l,k);
      const auto=((v==null||v==='') && k!=='customer' && tierDiscountOf(l,k)>0);
      const extra=(f!==1||auto)?`<div class="sub" style="font-size:10.5px">نهایی: ${money(catPrice(l,it,k)||0,l.currency)}</div>`:'';
      return `<td style="width:120px"><input class="in ltr num" data-f="p:${k}" value="${shown}">${extra}</td>`;
    }).join('');
    return `<tr data-i="${i}"><td style="width:170px">${virt?`<span class="code">${esc(it.code)}</span>`:`<input class="in ltr" data-f="code" value="${esc(it.code)}">`}</td><td style="min-width:240px">${virt?`<span>${esc(it.name)}</span>`:`<input class="in" data-f="name" value="${esc(it.name)}">`}</td>${cells}<td>${virt?'':`<button class="iconbtn" data-del type="button" aria-label="حذف محصول">✕</button>`}</td></tr>`; }).join('');
};

// ---------- edit an issued invoice: the issued prices are kept ----------
recomputeUnits = function(){
  if(S.draft && S.draft.editNumber) return;
  for(const it of S.draft.items){ it.unit=unitFor(it,S.draft.tier); }
};
draftAsInvoice = function(){
  const d=S.draft;
  return Object.assign({},d,{number:d.editNumber||S.next,date:d.date||jalali(new Date()),items:d.items.map(it=>({...it,unit:+it.unit||0}))});
};
issue = async function(){
  if(issuing) return;
  const d=S.draft;
  if(!d.customer.name.trim()){ toast('نام مشتری را وارد کنید.',true); $('#cName').focus(); return; }
  if(!d.items.length){ toast('حداقل یک قلم کالا اضافه کنید.',true); $('#pSearch').focus(); return; }
  if(d.items.some(i=>!String(i.name).trim())){ toast('شرح یکی از اقلام خالی است.',true); return; }
  const r=calc(d); if(r.missingRate.length){ checkRates(); toast('نرخ ارز را وارد کنید.',true); return; }
  issuing=true; const btn=$('#btnIssue'); btn.disabled=true; btn.textContent='در حال ساخت PDF…';
  try{
    const editing=d.editNumber? +d.editNumber : 0;
    const number= editing? editing : await takeNumber();
    const old= editing? S.invoices.find(i=>+i.number===editing) : null;
    const inv={...structuredClone(d),number,date:faDigits(enDigits(d.date||jalali(new Date()))),
      createdAt:(old&&old.createdAt)||new Date().toISOString(),
      items:d.items.map(it=>{ const o={...it,unit:+it.unit||0};
        if(d.tier==='partner'){
          if(editing && it.unitCustomer!=null){ o.unitCustomer=+it.unitCustomer; }
          else { const l=listById(it.listId), ci=findCat(it.listId,it.code,it.name); const cp=catPrice(l,ci,'customer'); o.unitCustomer= cp!=null? cp : o.unit; }
        }
        return o; })};
    delete inv.editNumber;
    const rt=calc(inv); inv.total=rt.pay; inv.paid=rt.paid; inv.due=rt.due;
    if(d.tier==='partner') inv.totalCustomer=calc(inv,true).pay;
    if(editing) inv.updatedAt=new Date().toISOString();
    if(S.db){ try{ await S.db.doc('invoices/'+number).set(inv); }catch(e){ toast('فاکتور ذخیره نشد: '+(e.message||e.code),true); } }
    // remember rates
    if(S.db && S.canWrite && (num(d.rates.EUR)||num(d.rates.USD))){ try{ const cur=S.settings.rates||{}; if(num(d.rates.EUR)!==cur.EUR||num(d.rates.USD)!==cur.USD) await S.db.doc('meta/settings').set({...stripSettings(S.settings),rates:{EUR:num(d.rates.EUR)||cur.EUR||0,USD:num(d.rates.USD)||cur.USD||0}}); }catch(e){} }
    showDone(inv);
    await downloadInvoice(inv);
    S.draft=blankDraft(); S.draft.tier=d.tier; S.draft.docType=d.docType; saveDraft(); fillDraftInputs(); renderItems(); renderSummary(); updateMeta(); schedulePreview();
  }catch(e){ console.error(e); toast('خطا در صدور: '+(e.message||e),true); }
  finally{ issuing=false; btn.disabled=false; renderSummary(); }
};
showDone = function(inv){
  const b=$('#doneBox'); b.hidden=false;
  const verb=inv.updatedAt?'ویرایش شد':'صادر شد';
  b.innerHTML=`<div class="done"><div>${inv.docType==='final'?'فاکتور':'پیش‌فاکتور'} شماره <b>${faDigits(inv.number)}</b> برای <b>${esc(inv.customer.name)}</b> ${verb}.</div>
  <div class="toolbar"><button class="btn sm" data-dl="main">دانلود دوباره</button>${inv.tier==='partner'?'<button class="btn ghost sm" data-dl="customer">نسخه قیمت مشتری</button>':''}<button class="iconbtn" data-close aria-label="بستن">✕</button></div></div>`;
  b.onclick=async e=>{ if(e.target.closest('[data-close]')){ b.hidden=true; return; } const t=e.target.closest('[data-dl]'); if(t){ t.disabled=true; await downloadInvoice(inv,t.dataset.dl); t.disabled=false; } };
};
onHistoryClick = async function(e){
  const b=e.target.closest('[data-a]'); if(!b) return; const tr=b.closest('tr'); const inv=S.invoices.find(i=>String(i.number)===tr.dataset.n); if(!inv) return;
  const a=b.dataset.a;
  if(a==='dl'||a==='dlc'){ b.disabled=true; try{ await downloadInvoice(inv,a==='dl'?'main':'customer'); }finally{ b.disabled=false; } }
  if(a==='edit'){
    S.draft={...blankDraft(),editNumber:inv.number,docType:inv.docType,tier:inv.tier,
      customer:structuredClone(inv.customer||{name:'',phone:'',address:''}),
      rates:structuredClone(inv.rates||{EUR:'',USD:''}),discountPct:inv.discountPct??'',taxPct:inv.taxPct??'',engPct:inv.engPct??'',
      status:inv.status||'تسویه نشده',settleDays:inv.settleDays,note:inv.note||'',date:inv.date||'',
      payments:Array.isArray(inv.payments)?structuredClone(inv.payments):[]},
      items:(inv.items||[]).map(it=>({...structuredClone(it),key:uid()}))};
    saveDraft(); fillDraftInputs(); updateMeta(); renderItems(); renderSummary(); schedulePreview(); location.hash='#new';
    toast('فاکتور '+faDigits(inv.number)+' برای ویرایش باز شد؛ قیمت اقلام به‌روز نمی‌شود.');
    return;
  }
  if(a==='dup'||a==='final'){
    S.draft={...blankDraft(),...structuredClone({docType:a==='final'?'final':inv.docType,tier:inv.tier,customer:inv.customer,rates:inv.rates,discountPct:inv.discountPct,taxPct:inv.taxPct,engPct:inv.engPct??'',status:inv.status,settleDays:inv.settleDays,note:inv.note||''}),
      items:inv.items.map(it=>({...it,key:uid(),unitCustomer:undefined}))};
    recomputeUnits(); saveDraft(); fillDraftInputs(); updateMeta(); renderItems(); renderSummary(); location.hash='#new'; toast(a==='final'?'اطلاعات برای صدور فاکتور فروش منتقل شد؛ قیمت‌ها با لیست فعلی به‌روز شدند.':'فاکتور در فرم جدید کپی شد؛ قیمت‌ها با لیست فعلی به‌روز شدند.');
  }
  if(a==='del'){ const slot=b.closest('[data-del-slot]'); slot.innerHTML=`<span class="confirm">حذف شود؟ <button class="btn danger sm" data-a="delok">بله</button><button class="btn ghost sm" data-a="delno">خیر</button></span>`; }
  if(a==='delno') renderHistory();
  if(a==='delok'){ try{ await S.db.doc('invoices/'+inv.number).delete(); toast('فاکتور '+faDigits(inv.number)+' حذف شد.'); }catch(err){ toast('حذف انجام نشد.',true); } }
};

// ---------- boot ----------
__R
);

return $p;
