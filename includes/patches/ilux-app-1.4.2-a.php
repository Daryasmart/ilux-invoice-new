<?php
/**
 * 1.4.2 page safety net.
 *
 * If any HTML anchor of 1.4.0 could not be applied, later code referenced an
 * element that did not exist and the whole page script stopped at boot
 * (no tabs, no lists, no preview). These guards make every optional part fail
 * on its own instead of killing the app.
 */

defined( 'ABSPATH' ) || exit;

$p = array();

/* the invoice panel is optional: bind only when it exists */
$p['guard-pay-input'] = array(
	<<<'__F'
  $('#payPanel').addEventListener('input',e=>{ const f=e.target.closest('[data-pf]');
__F
,
	<<<'__R'
  const _payPanel=$('#payPanel');
  if(_payPanel) _payPanel.addEventListener('input',e=>{ const f=e.target.closest('[data-pf]');
__R
);

$p['guard-pay-click'] = array(
	<<<'__F'
  $('#payPanel').addEventListener('click',e=>{
__F
,
	<<<'__R'
  if(_payPanel) _payPanel.addEventListener('click',e=>{
__R
);

/* rows container may be missing as well */
$p['guard-pay-rows'] = array(
	<<<'__F'
  $('#payRows').innerHTML=d.payments.map(
__F
,
	<<<'__R'
  const _payRows=$('#payRows'); if(!_payRows) return;
  _payRows.innerHTML=d.payments.map(
__R
);

/* never let a failing helper stop the boot sequence */
$p['guard-boot'] = array(
	<<<'__F'
fillDraftInputs(); bind(); route(); renderItems(); renderSummary(); updateMeta(); checkRates();
__F
,
	<<<'__R'
try{ fillDraftInputs(); }catch(e){ console.error('ilux: fillDraftInputs',e); }
try{ bind(); }catch(e){ console.error('ilux: bind',e); }
try{ route(); }catch(e){ console.error('ilux: route',e); }
try{ renderItems(); }catch(e){ console.error('ilux: renderItems',e); }
try{ renderSummary(); }catch(e){ console.error('ilux: renderSummary',e); }
try{ updateMeta(); }catch(e){ console.error('ilux: updateMeta',e); }
try{ checkRates(); }catch(e){ console.error('ilux: checkRates',e); }
__R
);

return $p;
