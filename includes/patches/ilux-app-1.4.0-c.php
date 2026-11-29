<?php
/**
 * 1.4.0 page changes — small wiring fixes.
 */

defined( 'ABSPATH' ) || exit;

$p = array();

/* keep the settings coefficient table in sync when the lists arrive/changed */
$p['config-refresh'] = array(
	<<<'__F'
  if(kind==='lists'||kind==='all'||kind==='settings'){ renderListSelect(); recomputeUnits(); renderItems(); if(currentView==='prices') renderPrices(); }
__F
,
	<<<'__R'
  if(kind==='lists'||kind==='all'||kind==='settings'){ renderListSelect(); recomputeUnits(); renderItems(); if(currentView==='prices') renderPrices(); if(currentView==='config') renderFxTable(); }
__R
);

/* recalculate the draft with the current lists/factors when the form is opened */
$p['route-new'] = array(
	<<<'__F'
  if(v==='new') schedulePreview(); if(v==='history') renderHistory(); if(v==='prices') renderPrices(); if(v==='config') fillSettings();
__F
,
	<<<'__R'
  if(v==='new'){ recomputeUnits(); renderItems(); renderSummary(); schedulePreview(); } if(v==='history') renderHistory(); if(v==='prices') renderPrices(); if(v==='config') fillSettings();
__R
);

/* invoice history: an edit button (keeps the prices the invoice was issued with) */
$p['history-edit-button'] = array(
	<<<'__F'
<button class="btn ghost sm" data-a="dup">
__F
,
	<<<'__R'
<button class="btn ghost sm" data-a="edit">ویرایش</button><button class="btn ghost sm" data-a="dup">
__R
);

return $p;
