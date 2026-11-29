<?php
/**
 * 1.4.0 page changes — wiring (small, code-only anchors).
 * Each entry is array( exact text in app/app.html, replacement ).
 */

defined( 'ABSPATH' ) || exit;

$p = array();

/* ---------------------------------------------------------------- constants (inserted above DEFAULT_SETTINGS) */
$p['constants'] = array(
	<<<'__F'
const DEFAULT_SETTINGS = {
__F
,
	<<<'__R'
// iLUX ($) is generated from the toman list; nothing extra is stored for it.
const DERIVED_LISTS = [{id:'ilux-usd',name:'iLUX ($)',currency:'USD',derivedFrom:'ilux',exchangeRate:265000,order:2}];
// discount of every other column when a list has only a customer price
const TIER_DISCOUNTS = {exclusive:40,showroom1:35,showroom2:30,partner:25,customer:0};
const PAY_ORD = ['اول','دوم','سوم','چهارم','پنجم','ششم','هفتم','هشتم','نهم','دهم'];
function aliStatus(s){ return normTxt(s).indexOf('حساب')>=0; }
const DEFAULT_SETTINGS = {
__R
);

/* ---------------------------------------------------------------- settings defaults */
$p['defaults'] = array(
	<<<'__F'
  fxFactors:{exclusive:1,showroom1:1,showroom2:1,partner:1,customer:1},
  tierDefs:null,
__F
,
	<<<'__R'
  fxFactors:{exclusive:1,showroom1:1,showroom2:1,partner:1,customer:1},
  fxLists:{},
  tierDiscounts:{exclusive:40,showroom1:35,showroom2:30,partner:25,customer:0},
  tierDefs:null,
__R
);

/* ---------------------------------------------------------------- totals: advance payments reduce the payable amount */
$p['calc-pay'] = array(
	<<<'__F'
  r.pay=Math.round(r.after+r.tax);
  r.rate=rate;
  return r;
__F
,
	<<<'__R'
  r.pay=Math.round(r.after+r.tax);
  const pays=(aliStatus(inv.status) && Array.isArray(inv.payments))
    ? inv.payments.map(p=>({amount:num(p.amount),date:p.date||'',note:p.note||''})).filter(p=>p.amount>0) : [];
  r.payments=pays;
  r.paid=Math.round(pays.reduce((a,p)=>a+p.amount,0));
  r.due=r.pay-r.paid;
  r.rate=rate;
  return r;
__R
);

/* ---------------------------------------------------------------- payment panel in the form */
$p['panel-html'] = array(
	<<<'__F'
        <section class="panel">
          <div class="summary">
__F
,
	<<<'__R'
        <section class="panel" id="payPanel" hidden>
          <h2><span class="step">۵</span>پرداخت علی‌الحساب</h2>
          <div class="sub">تا ده پرداخت را ثبت کنید؛ جمع آنها به‌عنوان «پرداختی مشتری» از مبلغ قابل پرداخت کسر می‌شود و در «توضیحات پرداخت» فاکتور چاپ می‌شود.</div>
          <div id="payRows" class="stack" style="margin-top:10px"></div>
          <div class="toolbar" style="margin-top:10px"><button class="btn ghost sm" id="btnAddPay" type="button">+ افزودن پرداخت</button></div>
        </section>

        <section class="panel">
          <div class="summary">
__R
);

/* ---------------------------------------------------------------- bindings */
$p['bind-status'] = array(
	<<<'__F'
  $('#stat').addEventListener('change',e=>{ S.draft.status=e.target.value; saveDraft(); schedulePreview(); });
__F
,
	<<<'__R'
  $('#stat').addEventListener('change',e=>{ S.draft.status=e.target.value; saveDraft(); renderPayments(); renderSummary(); schedulePreview(); });
__R
);

$p['bind-payments'] = array(
	<<<'__F'
  $('#btnClear').addEventListener('click',()=>{ const t=S.draft.tier,dt=S.draft.docType; S.draft=blankDraft(); S.draft.tier=t; S.draft.docType=dt; saveDraft(); fillDraftInputs(); renderItems(); renderSummary(); schedulePreview(); checkRates(); });
__F
,
	<<<'__R'
  $('#btnClear').addEventListener('click',()=>{ const t=S.draft.tier,dt=S.draft.docType; S.draft=blankDraft(); S.draft.tier=t; S.draft.docType=dt; saveDraft(); fillDraftInputs(); renderItems(); renderSummary(); updateMeta(); schedulePreview(); checkRates(); });
  // علی‌الحساب payments
  $('#payPanel').addEventListener('input',e=>{ const f=e.target.closest('[data-pf]'); if(!f) return; const i=+f.closest('[data-pay]').dataset.pay; const p=(S.draft.payments||[])[i]; if(!p) return; const k=f.dataset.pf; p[k]= k==='amount'? enDigits(f.value) : f.value; saveDraft(); renderSummary(); schedulePreview(); });
  $('#payPanel').addEventListener('click',e=>{
    if(e.target.id==='btnAddPay'){ S.draft.payments=S.draft.payments||[]; if(S.draft.payments.length>=10){ toast('حداکثر ده پرداخت قابل ثبت است.',true); return; } S.draft.payments.push({amount:'',date:jalali(new Date()),note:''}); saveDraft(); renderPayments(); renderSummary(); schedulePreview(); return; }
    const del=e.target.closest('[data-paydel]'); if(del){ const i=+del.closest('[data-pay]').dataset.pay; S.draft.payments.splice(i,1); saveDraft(); renderPayments(); renderSummary(); schedulePreview(); }
  });
  document.addEventListener('input',onFxEdit);
  document.addEventListener('change',onFxEdit);
__R
);

$p['filldraft-payments'] = array(
	<<<'__F'
  segSet('#segDoc',d.docType); segSet('#segTier',d.tier); $('#tierHint').hidden=d.tier!=='partner';
__F
,
	<<<'__R'
  segSet('#segDoc',d.docType); segSet('#segTier',d.tier); $('#tierHint').hidden=d.tier!=='partner';
  renderPayments();
__R
);

$p['boot-payments'] = array(
	<<<'__F'
if(!S.draft.customer) S.draft.customer={name:'',phone:'',address:''};
__F
,
	<<<'__R'
if(!S.draft.customer) S.draft.customer={name:'',phone:'',address:''};
if(!Array.isArray(S.draft.payments)) S.draft.payments=[];
__R
);

/* ---------------------------------------------------------------- issued invoice keeps paid/due */
$p['issue-totals'] = array(
	<<<'__F'
    inv.total=calc(inv).pay; if(d.tier==='partner') inv.totalCustomer=calc(inv,true).pay;
__F
,
	<<<'__R'
    const rt=calc(inv); inv.total=rt.pay; inv.paid=rt.paid; inv.due=rt.due; if(d.tier==='partner') inv.totalCustomer=calc(inv,true).pay;
__R
);

/* ---------------------------------------------------------------- derived list columns */
$p['tier-keys'] = array(
	<<<'__F'
  if(l.currency==='IRT' || (l.items||[]).some(i=>i&&i.prices)) return TIERS.map(t=>t.k);
__F
,
	<<<'__R'
  if(l.currency==='IRT' || (l.items||[]).some(i=>i&&i.prices)) return TIERS.map(t=>t.k);
  if(l.derivedFrom) return listTierKeys(listById(l.derivedFrom)) || TIERS.map(t=>t.k);
  if(l.currency==='EUR'||l.currency==='USD') return TIERS.map(t=>t.k);
__R
);

/* ---------------------------------------------------------------- add the derived list on every catalog snapshot */
$p['subscribe-decorate'] = array(
	<<<'__F'
    S.lists=snap.docs.map(d=>d.data()).filter(Boolean).sort((a,b)=>(a.order??99)-(b.order??99));
__F
,
	<<<'__R'
    S.lists=snap.docs.map(d=>d.data()).filter(Boolean);
    decorateLists();
__R
);

/* ---------------------------------------------------------------- excel / backup skip the derived list */
$p['xl-export'] = array(
	<<<'__F'
  const lists=ids? S.lists.filter(l=>ids.includes(l.id)) : S.lists;
__F
,
	<<<'__R'
  const lists=(ids? S.lists.filter(l=>ids.includes(l.id)) : S.lists).filter(l=>!l.__virtual);
__R
);

$p['xl-plan-old'] = array(
	<<<'__F'
    const old= r.id? listById(r.id) : null;
__F
,
	<<<'__R'
    const oldL= r.id? listById(r.id) : null; const old=(oldL && !oldL.__virtual)? oldL : null;
__R
);

$p['xl-plan-loop'] = array(
	<<<'__F'
    const old=S.lists.find(l=>!usedIds.has(l.id) &&
__F
,
	<<<'__R'
    const old=S.lists.find(l=>!l.__virtual && !usedIds.has(l.id) &&
__R
);

$p['backup'] = array(
	<<<'__F'
  const data={app:'ilux-invoice',version:1,exportedAt:new Date().toISOString(),catalog:S.lists,
__F
,
	<<<'__R'
  const data={app:'ilux-invoice',version:2,exportedAt:new Date().toISOString(),catalog:S.lists.filter(l=>!l.__virtual),
__R
);

/* ---------------------------------------------------------------- invoice sheet: payment description + remaining amount */
$p['tail-define'] = array(
	<<<'__F'
  const tail=()=>`<div class="inv-bottom">
__F
,
	<<<'__R'
  const payLines=(r.payments||[]).map((p,i)=>`پرداخت ${PAY_ORD[i]||faDigits(i+1)}: ${fmt(p.amount,'IRT',true)} تومان${p.date?` – تاریخ ${faDigits(enDigits(p.date))}`:''}${p.note?` – ${esc(faName(p.note))}`:''}`).join('<br>');
  const payBlock=(r.payments&&r.payments.length)?`<div class="inv-notes" style="margin-bottom:8px"><b>توضیحات پرداخت:</b><div>${payLines}</div></div>`:'';
  const tail=()=>`<div class="inv-bottom">
__R
);

$p['tail-words'] = array(
	<<<'__F'
words(r.pay)
__F
,
	<<<'__R'
words(r.paid>0?r.due:r.pay)
__R
);

$p['tail-block'] = array(
	<<<'__F'
</div><div class="inv-notes">
__F
,
	<<<'__R'
</div>${payBlock}<div class="inv-notes">
__R
);

return $p;
