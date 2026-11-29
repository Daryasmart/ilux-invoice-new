<?php
/**
 * 1.4.0 page changes — settings screen and price editing (code-only anchors where possible).
 */

defined( 'ABSPATH' ) || exit;

$p = array();

/* ---------------------------------------------------------------- settings: coefficient table container */
$p['fx-div'] = array(
	<<<'__F'
        <div class="grid g4" id="fxFactors"></div>
__F
,
	<<<'__R'
        <div id="fxTable" class="card-table" style="margin-top:6px"></div>
__R
);

/* old wording above the coefficient table (optional wording patch) */
$p['fx-label'] = array(
	<<<'__F'
        <div class="seg-label" style="margin-top:16px">ضریب قیمت لیست‌های ارزی برای هر نوع مشتری (۱ یعنی همان قیمت لیست)</div>
__F
,
	<<<'__R'
        <div class="seg-label" style="margin-top:16px">ضریب قیمت هر لیست برای هر ستون قیمت (۱ یعنی بدون تغییر)</div>
__R
);

$p['fx-sub'] = array(
	<<<'__F'
        <div class="sub" style="margin-top:8px">مثلاً ۱/۱ یعنی ۱۰٪ بالاتر از قیمت لیست و ۰/۹ یعنی ۱۰٪ پایین‌تر. فقط روی لیست‌های یورویی و دلاری اثر دارد؛ لیست‌های تومانی (مثل iLUX) برای هر نوع مشتری قیمت جدا دارند.</div>
__F
,
	<<<'__R'
        <div class="sub" style="margin-top:8px">هر عددی که در این جدول می‌گذارید همان لحظه روی قیمت همان لیست و همان ستون اعمال می‌شود؛ مثلاً ۱/۱ یعنی ۱۰٪ بالاتر و ۰/۹ یعنی ۱۰٪ پایین‌تر. برای ذخیره دائمی «ذخیره تنظیمات» را بزنید. ستون‌های خالی لیست‌های ارزی با تخفیف ۴۰٪ (انحصاری)، ۳۵٪ (شوروم اول)، ۳۰٪ (شوروم دوم) و ۲۵٪ (همکار) از قیمت مشتری حساب می‌شوند و ضریب روی نتیجه اعمال می‌شود.</div>
__R
);

/* ---------------------------------------------------------------- settings: draw the per-list coefficients */
$p['fill-fx'] = array(
	<<<'__F'
  $('#fxFactors').innerHTML=TIERS.map(t=>`<label class="f"><span>${esc(t.t)}</span><input class="in ltr" data-fx="${t.k}" value="${(s.fxFactors||{})[t.k]??1}" inputmode="decimal"></label>`).join('');
__F
,
	<<<'__R'
  renderFxTable();
__R
);

/* ---------------------------------------------------------------- settings: save the per-list coefficients */
$p['save-fx'] = array(
	<<<'__F'
  const fx={}; let badFx=null;
  document.querySelectorAll('[data-fx]').forEach(i=>{ const raw=String(i.value).trim(); const v= raw===''? 1 : fxNum(raw); const ok=v>=0.1 && v<=10; i.classList.toggle('need',!ok); if(ok) fx[i.dataset.fx]=v; else if(!badFx) badFx=i; });
__F
,
	<<<'__R'
  const fx=structuredClone(S.settings.fxLists||{}); let badFx=null;
  document.querySelectorAll('[data-fxl]').forEach(i=>{ const raw=String(i.value).trim(); const v= raw===''? 1 : fxNum(raw); const ok=v>=0.1 && v<=10; i.classList.toggle('need',!ok); const id=i.dataset.fxl; fx[id]=fx[id]||{}; if(ok) fx[id][i.dataset.fxt]=v; else if(!badFx) badFx=i; });
__R
);

$p['save-object'] = array(
	<<<'__F'
rates:{EUR:num($('#sEUR').value),USD:num($('#sUSD').value)},fxFactors:fx,tierDefs:tn.length?tn:(S.settings.tierDefs??null),signature:sigTmp};
__F
,
	<<<'__R'
rates:{EUR:num($('#sEUR').value),USD:num($('#sUSD').value)},fxLists:fx,fxFactors:(S.settings.fxFactors||DEFAULT_SETTINGS.fxFactors),tierDefs:tn.length?tn:(S.settings.tierDefs??null),signature:sigTmp};
__R
);

/* ---------------------------------------------------------------- uploaded price files write the customer price */
$p['upload-old'] = array(
	<<<'__F'
  const push=(idx,pr)=>{ const it=items[idx]; const old= tiered? it.prices : +it.price;
__F
,
	<<<'__R'
  const push=(idx,pr)=>{ const it=items[idx]; const old= tiered? it.prices : (+it.price || (it.prices && +it.prices.customer) || 0);
__R
);

$p['upload-apply'] = array(
	<<<'__F'
} else it.price=c.neu; }
__F
,
	<<<'__R'
} else { it.price=c.neu; if(l.currency!=='IRT'){ it.prices=Object.assign({},it.prices||{}); it.prices.customer=c.neu; } } }
__R
);

$p['price-change'] = array(
	<<<'__F'
    if(e.target.id==='upFile' && e.target.files[0]) onUpload(e.target.files[0]);
__F
,
	<<<'__R'
    if(e.target.id==='upFile' && e.target.files[0]) onUpload(e.target.files[0]);
    // leaving the customer price of a foreign list: refresh the columns computed from it
    if(e.target.dataset && String(e.target.dataset.f||'')==='p:customer'){
      const row=e.target.closest('tr[data-i]'); const idx=row?row.dataset.i:null;
      const act=document.activeElement; const af=act&&act.dataset?act.dataset.f:null;
      renderPriceRows();
      if(idx!=null && af && !document.body.contains(act)){ const n=document.querySelector('#prTable tr[data-i="'+idx+'"] [data-f="'+af+'"]'); if(n) n.focus(); }
    }
__R
);

/* ---------------------------------------------------------------- a new list ignores the derived list in its order */
$p['new-list-order'] = array(
	<<<'__F'
      try{ await S.db.doc('catalog/'+id).set({id,name,brand:name,currency:$('#nlCur').value,order:S.lists.length+1,items:[],updatedAt:new Date().toISOString()});
__F
,
	<<<'__R'
      try{ await S.db.doc('catalog/'+id).set({id,name,brand:name,currency:$('#nlCur').value,order:S.lists.filter(l=>!l.__virtual).length+1,items:[],updatedAt:new Date().toISOString()});
__R
);

return $p;
