(function(){
  'use strict';
  const path = location.pathname;
  if (!/\/admin\/(classes|subjects|chapters|questions)\.php$/.test(path)) return;
  const pageName = path.split('/').pop();
  const main = document.querySelector('.admin-main');
  if (!main) return;

  const toast = document.createElement('div');
  toast.className = 'admin-toast';
  toast.setAttribute('role','status');
  toast.setAttribute('aria-live','polite');
  document.body.appendChild(toast);
  let toastTimer;
  function notify(message, bad){
    toast.textContent = message || (bad ? 'Something went wrong.' : 'Saved.');
    toast.classList.toggle('is-error', !!bad);
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(()=>toast.classList.remove('is-visible'), 3500);
  }
  const modal = document.createElement('div');
  modal.className = 'admin-modal-backdrop';
  modal.hidden = true;
  modal.innerHTML = '<section class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="admin-modal-title"><header class="admin-modal-head"><div><p class="admin-modal-kicker">MANAGE CONTENT</p><h2 id="admin-modal-title">Add item</h2></div><button type="button" class="admin-modal-close" aria-label="Close dialog">&times;</button></header><div class="admin-modal-body"></div><footer class="admin-modal-foot"><button type="button" class="btn ghost admin-modal-cancel">Cancel</button></footer></section>';
  document.body.appendChild(modal);
  const body = modal.querySelector('.admin-modal-body');
  const title = modal.querySelector('#admin-modal-title');
  function closeModal(){ modal.hidden = true; document.body.classList.remove('admin-modal-open'); }
  function openModal(form, heading){
    body.replaceChildren(form);
    title.textContent = heading;
    form.classList.add('admin-modal-form');
    modal.hidden = false;
    document.body.classList.add('admin-modal-open');
    const first = form.querySelector('input:not([type=hidden]),select,textarea');
    if(first) first.focus();
  }
  modal.querySelectorAll('.admin-modal-close,.admin-modal-cancel').forEach(b=>b.addEventListener('click',closeModal));
  modal.addEventListener('click',e=>{if(e.target===modal)closeModal();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!modal.hidden)closeModal();});

  let selectedClass = 'all';
  let selectedSubject = new URLSearchParams(location.search).get('subject_id') || '0';
  function applyClassFilter(){
    if(pageName!=='subjects.php') return;
    const cards=[...main.querySelectorAll('[data-class-filter]')];
    const rows=[...main.querySelectorAll('tr[data-subject-class]')];
    rows.forEach(row=>{row.hidden=selectedClass!=='all'&&row.dataset.subjectClass!==selectedClass;});
    cards.forEach(card=>card.classList.toggle('is-selected',card.dataset.classFilter===selectedClass));
    const active=cards.find(card=>card.dataset.classFilter===selectedClass);
    const label=active?.querySelector('strong')?.textContent||'All Subjects';
    const title=main.querySelector('#subject-list-title');
    const count=main.querySelector('#subject-visible-count');
    const visible=rows.filter(row=>!row.hidden).length;
    if(title) title.textContent=selectedClass==='all'?'All Subjects':label+' Subjects';
    if(count) count.textContent=visible+' subjects';
  }
  // Questions page (Phase 2): server-side filters/search/pagination,
  // Add/Edit side drawer, inline validation. Form native submit hota hai
  // (CSRF + flash + input-preserve server par), is liye neeche wala AJAX
  // submit/edit intercept is page par nahi chalta.
  function initQuestions(){
    const drawer = main.querySelector('#question-drawer');
    const overlay = main.querySelector('#question-drawer-overlay');
    const form = main.querySelector('#question-form');
    const addBtn = main.querySelector('#question-add-button');
    if(!drawer || !form) return;
    let opener = null;

    // Filter cascade: Class -> Subject -> Chapter options
    const classSel = main.querySelector('#filter-class');
    const subjectSel = main.querySelector('#filter-subject');
    const chapterSel = main.querySelector('#filter-chapter');
    function cascade(reset){
      if(!classSel || !subjectSel || !chapterSel) return;
      [...subjectSel.options].forEach(o=>{
        o.hidden = o.value!=='0' && classSel.value!=='0' && o.dataset.classId!==classSel.value;
      });
      if(reset && subjectSel.selectedOptions[0]?.hidden) subjectSel.value='0';
      [...chapterSel.options].forEach(o=>{
        o.hidden = o.value!=='0' && (
          (subjectSel.value!=='0' && o.dataset.subjectId!==subjectSel.value) ||
          (subjectSel.value==='0' && classSel.value!=='0' && o.dataset.classId!==classSel.value));
      });
      if(reset && chapterSel.selectedOptions[0]?.hidden) chapterSel.value='0';
    }
    classSel?.addEventListener('change',()=>cascade(true));
    subjectSel?.addEventListener('change',()=>cascade(true));
    cascade(false);

    const typeSel = form.querySelector('#q-type');
    const mcqBox = form.querySelector('#mcq-options');
    function toggleMcq(){ if(mcqBox) mcqBox.hidden = typeSel?.value !== 'mcq'; }
    typeSel?.addEventListener('change',toggleMcq);
    toggleMcq();

    function clearErrors(){
      form.querySelectorAll('.admin-field-error').forEach(p=>{p.hidden=true;p.textContent='';});
      form.querySelectorAll('[aria-invalid="true"]').forEach(el=>el.removeAttribute('aria-invalid'));
      form.querySelector('.admin-form-summary')?.remove();
    }
    function setError(fieldId, errorId, message){
      const field = form.querySelector('#'+fieldId);
      const err = form.querySelector('#'+errorId);
      if(err){ err.textContent=message; err.hidden=false; }
      if(field){
        field.setAttribute('aria-invalid','true');
        const described = (field.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean);
        if(!described.includes(errorId)) described.push(errorId);
        field.setAttribute('aria-describedby',described.join(' '));
      }
      return field;
    }
    function openDrawer(from){
      opener = from || addBtn;
      drawer.hidden = false;
      if(overlay) overlay.hidden = false;
      document.body.classList.add('admin-drawer-open');
      const firstError = form.querySelector('[aria-invalid="true"]');
      (firstError || form.querySelector('#q-chapter-id'))?.focus();
    }
    function closeDrawer(){
      drawer.hidden = true;
      if(overlay) overlay.hidden = true;
      document.body.classList.remove('admin-drawer-open');
      opener?.focus();
    }
    addBtn?.addEventListener('click',()=>{
      clearErrors();
      form.querySelector('input[name="action"]').value='add';
      form.querySelector('input[name="id"]')?.remove();
      form.querySelectorAll('textarea,input:not([type="hidden"]):not([type="checkbox"]),select').forEach(el=>{
        if(el.name==='marks') el.value='1';
        else if(el.name==='type') el.value='mcq';
        else if(el.name==='correct_option') el.value='A';
        else if(el.name==='chapter_id') el.value = chapterSel?.value && chapterSel.value!=='0' ? chapterSel.value : '0';
        else el.value='';
      });
      const checkbox=form.querySelector('[name="is_exercise"]'); if(checkbox) checkbox.checked=false;
      const title=drawer.querySelector('#question-drawer-title'); if(title) title.textContent='Add question';
      const submit=form.querySelector('button[type="submit"]');
      if(submit){ submit.disabled=false; submit.textContent='Save question'; }
      toggleMcq();
      openDrawer(addBtn);
    });
    drawer.querySelectorAll('[data-drawer-close]').forEach(el=>el.addEventListener('click',e=>{
      e.preventDefault(); closeDrawer();
    }));
    overlay?.addEventListener('click',closeDrawer);
    document.addEventListener('keydown',e=>{
      if(drawer.hidden) return;
      if(e.key==='Escape'){ closeDrawer(); return; }
      if(e.key!=='Tab') return;
      const focusable=[...drawer.querySelectorAll('a[href],button:not([disabled]),input:not([type="hidden"]),select,textarea')].filter(el=>!el.hidden && el.offsetParent!==null);
      if(!focusable.length) return;
      const first=focusable[0], last=focusable[focusable.length-1];
      if(e.shiftKey && document.activeElement===first){ e.preventDefault(); last.focus(); }
      else if(!e.shiftKey && document.activeElement===last){ e.preventDefault(); first.focus(); }
    });
    // Edit ya server validation error par drawer server se khula aata hai.
    if(!drawer.hidden) openDrawer(addBtn);

    form.addEventListener('submit',e=>{
      clearErrors();
      let firstBad=null;
      const markBad=field=>{ if(!firstBad) firstBad=field; };
      const chapter=form.querySelector('#q-chapter-id');
      if(!chapter || chapter.value==='0') markBad(setError('q-chapter-id','q-chapter-id-error','Chapter select karo.'));
      const textEn=form.querySelector('#q-text-en')?.value.trim()||'';
      const textUr=form.querySelector('#q-text-ur')?.value.trim()||'';
      if(textEn==='' && textUr==='') markBad(setError('q-text-en','q-text-en-error','Sawal English ya Urdu mein likho, khaali sawal add nahi hoga.'));
      const marks=parseFloat(form.querySelector('#q-marks')?.value||'');
      if(!(marks>0) || marks>100) markBad(setError('q-marks','q-marks-error','Marks 0 se zyada aur 100 se kam rakho.'));
      if(typeSel?.value==='mcq'){
        const missing=['A','B','C','D'].some(L=>{
          const en=form.querySelector('[name="opt_'+L+'_en"]')?.value.trim()||'';
          const ur=form.querySelector('[name="opt_'+L+'_ur"]')?.value.trim()||'';
          return en==='' && ur==='';
        });
        if(missing) markBad(setError('q-opt-A-en','q-options-error','MCQ ke chaaron options (A-D) bharo.'));
      }
      if(firstBad){ e.preventDefault(); firstBad.focus(); return; }
      const submit=form.querySelector('button[type="submit"]');
      if(submit){ submit.disabled=true; submit.textContent='Saving…'; }
    });
    // Delete: double-submit rokna (confirm inline onsubmit se pehle ho chuka hota hai)
    main.querySelectorAll('form[method="post"]').forEach(f=>{
      if(f===form) return;
      f.addEventListener('submit',()=>{
        const submit=f.querySelector('button[type="submit"]');
        if(submit){ submit.disabled=true; submit.textContent='Deleting…'; }
      });
    });
  }
  if(pageName==='questions.php') initQuestions();

  // Subjects page: server-side class filter/search, Add/Edit side drawer,
  // inline validation, native submit (CSRF + flash + input-preserve).
  function initSubjects(){
    const drawer=main.querySelector('#subject-drawer');
    const overlay=main.querySelector('#subject-drawer-overlay');
    const form=main.querySelector('#subject-form');
    const addBtn=main.querySelector('#subject-add-button');
    if(!drawer||!form) return;
    let opener=null;
    function clearErrors(){
      form.querySelectorAll('.admin-field-error').forEach(el=>{el.hidden=true;el.textContent='';});
      form.querySelectorAll('[aria-invalid="true"]').forEach(el=>el.removeAttribute('aria-invalid'));
      form.querySelector('.admin-form-summary')?.remove();
    }
    function setError(fieldId,errorId,message){
      const field=form.querySelector('#'+fieldId);
      const err=form.querySelector('#'+errorId);
      if(err){err.textContent=message;err.hidden=false;}
      if(field){field.setAttribute('aria-invalid','true');
        const d=(field.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean);
        if(!d.includes(errorId))d.push(errorId);
        field.setAttribute('aria-describedby',d.join(' '));}
      return field;
    }
    function openDrawer(from){
      opener=from||addBtn;
      drawer.hidden=false; if(overlay)overlay.hidden=false;
      document.body.classList.add('admin-drawer-open');
      (form.querySelector('[aria-invalid="true"]')||form.querySelector('#s-class-id'))?.focus();
    }
    function closeDrawer(){
      drawer.hidden=true; if(overlay)overlay.hidden=true;
      document.body.classList.remove('admin-drawer-open');
      opener?.focus();
    }
    addBtn?.addEventListener('click',()=>{
      clearErrors();
      form.querySelector('input[name="action"]').value='add';
      form.querySelector('input[name="id"]')?.remove();
      const classSel=form.querySelector('#s-class-id');
      const filterClass=main.querySelector('#filter-class')?.value||'0';
      if(classSel)classSel.value=filterClass;
      const name=form.querySelector('#s-name'); if(name)name.value='';
      const sort=form.querySelector('#s-sort-order'); if(sort)sort.value='0';
      const hint=form.querySelector('#s-name-hint'); if(hint)hint.textContent='Slug naam se khud ban jayega.';
      const title=drawer.querySelector('#subject-drawer-title'); if(title)title.textContent='Add subject';
      const submit=form.querySelector('button[type="submit"]');
      if(submit){submit.disabled=false;submit.textContent='Save subject';}
      openDrawer(addBtn);
    });
    drawer.querySelectorAll('[data-drawer-close]').forEach(el=>el.addEventListener('click',e=>{e.preventDefault();closeDrawer();}));
    overlay?.addEventListener('click',closeDrawer);
    document.addEventListener('keydown',e=>{
      if(drawer.hidden)return;
      if(e.key==='Escape'){closeDrawer();return;}
      if(e.key!=='Tab')return;
      const f=[...drawer.querySelectorAll('a[href],button:not([disabled]),input:not([type="hidden"]),select,textarea')].filter(el=>!el.hidden&&el.offsetParent!==null);
      if(!f.length)return;
      const first=f[0],last=f[f.length-1];
      if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}
      else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}
    });
    if(!drawer.hidden)openDrawer(addBtn);
    form.addEventListener('submit',e=>{
      clearErrors();
      let firstBad=null; const markBad=f=>{if(!firstBad)firstBad=f;};
      const classSel=form.querySelector('#s-class-id');
      if(!classSel||classSel.value==='0')markBad(setError('s-class-id','s-class-id-error','Class select karo.'));
      if(!(form.querySelector('#s-name')?.value.trim()))markBad(setError('s-name','s-name-error','Subject ka naam likho.'));
      const sort=parseInt(form.querySelector('#s-sort-order')?.value||'',10);
      if(!(sort>=0)||sort>999)markBad(setError('s-sort-order','s-sort-order-error','Sort order 0 se 999 ke darmiyan rakho.'));
      if(firstBad){e.preventDefault();firstBad.focus();return;}
      const submit=form.querySelector('button[type="submit"]');
      if(submit){submit.disabled=true;submit.textContent='Saving…';}
    });
    main.querySelectorAll('form[method="post"]').forEach(f=>{
      if(f===form)return;
      f.addEventListener('submit',()=>{
        const submit=f.querySelector('button[type="submit"]');
        if(submit){submit.disabled=true;submit.textContent='Deleting…';}
      });
    });
  }
  if(pageName==='subjects.php') initSubjects();

  // Chapters page: server-side class/subject filter + search, Add/Edit
  // side drawer, inline validation, native submit (CSRF + flash +
  // input-preserve). Move/Delete bhi native hain, sirf double-submit rukta hai.
  function initChapters(){
    const drawer=main.querySelector('#chapter-drawer');
    const overlay=main.querySelector('#chapter-drawer-overlay');
    const form=main.querySelector('#chapter-form');
    const addBtn=main.querySelector('#chapter-add-button');
    if(!drawer||!form)return;
    let opener=null;
    // Filter cascade: Class -> Subject options
    const classSel=main.querySelector('#filter-class');
    const subjectSel=main.querySelector('#filter-subject');
    function cascade(reset){
      if(!classSel||!subjectSel)return;
      [...subjectSel.options].forEach(o=>{
        o.hidden=o.value!=='0'&&classSel.value!=='0'&&o.dataset.classId!==classSel.value;
      });
      if(reset&&subjectSel.selectedOptions[0]?.hidden)subjectSel.value='0';
    }
    classSel?.addEventListener('change',()=>cascade(true));
    cascade(false);
    function clearErrors(){
      form.querySelectorAll('.admin-field-error').forEach(el=>{el.hidden=true;el.textContent='';});
      form.querySelectorAll('[aria-invalid="true"]').forEach(el=>el.removeAttribute('aria-invalid'));
      form.querySelector('.admin-form-summary')?.remove();
    }
    function setError(fieldId,errorId,message){
      const field=form.querySelector('#'+fieldId);
      const err=form.querySelector('#'+errorId);
      if(err){err.textContent=message;err.hidden=false;}
      if(field){field.setAttribute('aria-invalid','true');
        const d=(field.getAttribute('aria-describedby')||'').split(/\s+/).filter(Boolean);
        if(!d.includes(errorId))d.push(errorId);
        field.setAttribute('aria-describedby',d.join(' '));}
      return field;
    }
    function openDrawer(from){
      opener=from||addBtn;
      drawer.hidden=false; if(overlay)overlay.hidden=false;
      document.body.classList.add('admin-drawer-open');
      (form.querySelector('[aria-invalid="true"]')||form.querySelector('#ch-subject-id'))?.focus();
    }
    function closeDrawer(){
      drawer.hidden=true; if(overlay)overlay.hidden=true;
      document.body.classList.remove('admin-drawer-open');
      opener?.focus();
    }
    addBtn?.addEventListener('click',()=>{
      clearErrors();
      form.querySelector('input[name="action"]').value='add';
      form.querySelector('input[name="id"]')?.remove();
      const subject=form.querySelector('#ch-subject-id');
      if(subject)subject.value=subjectSel?.value||'0';
      ['#ch-number','#ch-title-en','#ch-title-ur'].forEach(sel=>{
        const el=form.querySelector(sel); if(el)el.value='';
      });
      const group=form.querySelector('#ch-syllabus-group'); if(group)group.value='';
      const free=form.querySelector('#ch-is-free'); if(free)free.checked=false;
      const title=drawer.querySelector('#chapter-drawer-title'); if(title)title.textContent='Add chapter';
      const submit=form.querySelector('button[type="submit"]');
      if(submit){submit.disabled=false;submit.textContent='Save chapter';}
      openDrawer(addBtn);
    });
    drawer.querySelectorAll('[data-drawer-close]').forEach(el=>el.addEventListener('click',e=>{e.preventDefault();closeDrawer();}));
    overlay?.addEventListener('click',closeDrawer);
    document.addEventListener('keydown',e=>{
      if(drawer.hidden)return;
      if(e.key==='Escape'){closeDrawer();return;}
      if(e.key!=='Tab')return;
      const f=[...drawer.querySelectorAll('a[href],button:not([disabled]),input:not([type="hidden"]),select,textarea')].filter(el=>!el.hidden&&el.offsetParent!==null);
      if(!f.length)return;
      const first=f[0],last=f[f.length-1];
      if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}
      else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}
    });
    if(!drawer.hidden)openDrawer(addBtn);
    form.addEventListener('submit',e=>{
      clearErrors();
      let firstBad=null; const markBad=f=>{if(!firstBad)firstBad=f;};
      const subject=form.querySelector('#ch-subject-id');
      if(!subject||subject.value==='0')markBad(setError('ch-subject-id','ch-subject-id-error','Subject select karo.'));
      const number=parseInt(form.querySelector('#ch-number')?.value||'',10);
      if(!(number>=1)||number>999)markBad(setError('ch-number','ch-number-error','Chapter number 1 se 999 ke darmiyan rakho.'));
      if(!(form.querySelector('#ch-title-en')?.value.trim()))markBad(setError('ch-title-en','ch-title-en-error','Chapter ka English title likho.'));
      if(firstBad){e.preventDefault();firstBad.focus();return;}
      const submit=form.querySelector('button[type="submit"]');
      if(submit){submit.disabled=true;submit.textContent='Saving…';}
    });
    // Move/Delete: double-submit rokna, label wohi rahe (Up/Down/Delete)
    main.querySelectorAll('form[method="post"]').forEach(f=>{
      if(f===form)return;
      f.addEventListener('submit',()=>{
        const submit=f.querySelector('button[type="submit"]');
        if(submit)submit.disabled=true;
      });
    });
  }
  if(pageName==='chapters.php') initChapters();

  const originalForm = (pageName==='questions.php'||pageName==='subjects.php'||pageName==='chapters.php') ? null : main.querySelector('form[method="post"]');
  if(originalForm){
    const oldFormHeading = originalForm.previousElementSibling;
    if(oldFormHeading && /^H2$/.test(oldFormHeading.tagName)) oldFormHeading.remove();
    const addButton = document.createElement('button');
    addButton.type='button'; addButton.className='btn admin-add-button';
    addButton.textContent = pageName==='classes.php' ? '+ Add class' : '+ Add subject';
    const heading = main.querySelector('h1');
    if(heading) heading.insertAdjacentElement('afterend',addButton);
    const table = main.querySelector('table');
    if(table) table.insertAdjacentElement('beforebegin', document.createElement('div')).className='admin-table-spacer';
    const addForm = originalForm.cloneNode(true);
    addForm.querySelectorAll('input').forEach(i=>{if(i.name==='id')i.remove();});
    const action = addForm.querySelector('input[name="action"]');
    if(action) action.value='add';
    const submit = addForm.querySelector('button[type="submit"],button:not([type])');
    if(submit) submit.textContent = pageName==='classes.php' ? 'Save class' : 'Save subject';
    addButton.addEventListener('click',()=>{
      const freshForm=addForm.cloneNode(true);
      if(pageName==='subjects.php'&&selectedClass!=='all'){
        const classSelect=freshForm.querySelector('select[name="class_id"]');
        if(classSelect) classSelect.value=selectedClass;
      }
      openModal(freshForm,pageName==='classes.php'?'Add class':'Add subject');
    });
    originalForm.remove();
  }

  async function refreshTable(){
    const response=await fetch(location.href,{headers:{'X-Requested-With':'XMLHttpRequest'}});
    if(!response.ok) throw new Error('Could not refresh the table.');
    const html=await response.text();
    const doc=new DOMParser().parseFromString(html,'text/html');
    const fresh=doc.querySelector('.admin-main table');
    const current=main.querySelector('table');
    if(fresh&&current) current.replaceWith(fresh);
    if(pageName==='subjects.php'){
      const newRows=[...main.querySelectorAll('tr[data-subject-class]')];
      const counts={};
      newRows.forEach(row=>{const id=row.dataset.subjectClass;counts[id]=(counts[id]||0)+1;});
      main.querySelectorAll('[data-class-filter]').forEach(card=>{
        const id=card.dataset.classFilter;
        const countEl=card.querySelector('.subject-class-count');
        if(countEl) countEl.textContent=(id==='all'?newRows.length:(counts[id]||0))+' subjects';
      });
      applyClassFilter();
    }
    if(pageName==='chapters.php'){
      const doc2=new DOMParser().parseFromString(html,'text/html');
      const freshRows=doc2.querySelector('.admin-main table'); const currentRows=main.querySelector('.chapter-table-wrap table');
      if(freshRows&&currentRows)currentRows.replaceWith(freshRows);
      const chapterRows=[...main.querySelectorAll('tr[data-chapter-subject]')];
      const counts={};chapterRows.forEach(row=>{const id=row.dataset.chapterSubject;counts[id]=(counts[id]||0)+1;});
      main.querySelectorAll('[data-subject-filter]').forEach(card=>{const id=card.dataset.subjectFilter;const count=card.querySelector('.chapter-card-count');if(count)count.textContent=(id==='0'?chapterRows.length:(counts[id]||0))+' chapters';});
      applyClassFilter();
    }
  }

  main.addEventListener('click',async e=>{
    if(pageName==='questions.php'||pageName==='subjects.php'||pageName==='chapters.php') return;
    const editLink=e.target.closest('a[href*="edit="]');
    if(!editLink)return;
    e.preventDefault();
    const oldText=editLink.textContent;
    editLink.textContent='Loading…';
    try{
      const response=await fetch(editLink.href,{headers:{'X-Requested-With':'XMLHttpRequest'}});
      if(!response.ok)throw new Error('Could not load item details.');
      const doc=new DOMParser().parseFromString(await response.text(),'text/html');
      const form=doc.querySelector('.admin-main form[method="post"]');
      if(!form)throw new Error('Edit form was not found.');
      openModal(form.cloneNode(true),pageName==='classes.php'?'Edit class':pageName==='chapters.php'?'Edit chapter':'Edit subject');
    }catch(err){notify(err.message,true);}
    finally{editLink.textContent=oldText;}
  });

  document.addEventListener('submit',async e=>{
    if(pageName==='questions.php'||pageName==='subjects.php'||pageName==='chapters.php') return;
    const form=e.target.closest('form[method="post"]');
    if(!form)return;
    // Sirf isi page ke forms AJAX karo; jo form kisi aur page par jaye (header ka Logout) woh normal submit ho.
    const act=form.getAttribute('action');
    if(act&&new URL(act,location.href).pathname!==location.pathname)return;
    e.preventDefault();
    const action=form.querySelector('input[name="action"]')?.value||'';
    const isDelete=action==='delete';
    if(isDelete&&!confirm(pageName==='questions.php'?'Delete this question?':pageName==='classes.php'?'Delete this class? Classes with subjects cannot be deleted.':pageName==='chapters.php'?'Delete this chapter? Chapters with questions cannot be deleted.':'Delete this subject? Subjects with chapters cannot be deleted.'))return;
    const submit=form.querySelector('button[type="submit"],button:not([type])');
    const oldLabel=submit?.textContent;
    if(submit){submit.disabled=true;submit.textContent=isDelete?'Deleting…':'Saving…';}
    try{
      const response=await fetch(location.href,{method:'POST',body:new FormData(form),headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
      const data=await response.json();
      if(!response.ok||!data.ok)throw new Error(data.message||'Could not save changes.');
      if(data.message)notify(data.message);
      if(form.closest('.admin-modal-body'))closeModal();
      await refreshTable();
    }catch(err){notify(err.message||'Request failed. Please try again.',true);}
    finally{if(submit){submit.disabled=false;submit.textContent=oldLabel||'Save';}}
  });
})();