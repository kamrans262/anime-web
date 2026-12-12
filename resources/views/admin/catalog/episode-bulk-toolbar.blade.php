<div class="toolbar" style="flex-wrap:wrap;gap:10px">
<label class="check"><input type="checkbox" data-select-page> Select all on this page</label>
<div class="form-actions" style="margin:0">
<span class="muted" data-selected-count aria-live="polite">0 selected</span>
<button type="submit" name="action" value="publish" class="btn" data-bulk-action disabled>Publish selected</button>
<button type="submit" name="action" value="unpublish" class="btn secondary" data-bulk-action disabled>Unpublish selected</button>
</div>
</div>
<p class="help">Existing scheduled dates are preserved. Publish selected also publishes the required draft seasons using their existing synopsis or the anime synopsis. Episodes without an authorized video or a published anime are skipped.</p>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const form=document.querySelector('[data-episode-bulk]');if(!form)return;
 const all=form.querySelector('[data-select-page]'),boxes=[...form.querySelectorAll('[data-episode-select]')],count=form.querySelector('[data-selected-count]');
 function sync(){const n=boxes.filter(b=>b.checked).length;all.checked=boxes.length>0&&n===boxes.length;all.indeterminate=n>0&&n<boxes.length;count.textContent=n+' selected';form.querySelectorAll('[data-bulk-action]').forEach(b=>b.disabled=n===0);}
 all.addEventListener('change',()=>{boxes.forEach(b=>b.checked=all.checked);sync();});boxes.forEach(b=>b.addEventListener('change',sync));sync();
 form.addEventListener('submit',event=>{const n=boxes.filter(b=>b.checked).length;if(!n||!window.confirm((event.submitter?.value==='unpublish'?'Unpublish ':'Publish ')+n+' selected episode(s)?'+(event.submitter?.value==='publish'?' Required draft seasons will also be published.':'')))event.preventDefault();});
});
</script>
