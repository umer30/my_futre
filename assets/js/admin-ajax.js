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
  let questionClass = '0';
  let questionSubject = '0';
  let selectedSubject = new URLSearchParams(location.search).get('subject_id') || '0';
  function applyClassFilter(){
    if(pageName==='questions.php'){
      const rows=[...main.querySelectorAll('tr[data-question-class-id]')];
      rows.forEach(row=>{row.hidden=(questionClass!=='0'&&row.dataset.questionClassId!==questionClass)||(questionSubject!=='0'&&row.dataset.questionSubjectId!==questionSubject);});
      main.querySelectorAll('[data-question-class]').forEach(card=>card.classList.toggle('is-selected',card.dataset.questionClass===questionClass));
      main.querySelectorAll('[data-question-subject]').forEach(card=>{
        card.hidden=questionClass!=='0'&&card.dataset.questionSubject!=='0'&&card.dataset.subjectClass!==questionClass;
        card.classList.toggle('is-selected',card.dataset.questionSubject===questionSubject);
      });
      const active=main.querySelector('[data-question-subject="'+questionSubject+'"]');
      const title=main.querySelector('#question-list-title'), count=main.querySelector('#question-list-count');
      const visible=rows.filter(row=>!row.hidden).length;
      if(title)title.textContent=questionSubject!=='0'?(active?.textContent.trim()||'Subject')+' — Questions':questionClass!=='0'?'Class Questions':'All Questions';
      if(count)count.textContent=visible+' questions shown (maximum 500)';
      return;
    }
    if(pageName==='questions.php'){
    main.querySelectorAll('[data-question-class]').forEach(card=>card.addEventListener('click',()=>{
      questionClass=card.dataset.questionClass; questionSubject='0'; applyClassFilter();
      const cs=main.querySelector('select[name="class_id"]');if(cs)cs.value=questionClass;
      const ss=main.querySelector('select[name="subject_id"]');if(ss)ss.value='0';
    }));
    main.querySelectorAll('[data-question-subject]').forEach(card=>card.addEventListener('click',()=>{
      questionSubject=card.dataset.questionSubject;
      if(questionSubject!=='0'){const parent=card.dataset.subjectClass;if(parent)questionClass=parent;}
      applyClassFilter();
    }));
    applyClassFilter();
    const add=main.querySelector('#question-add-button'), source=main.querySelector('form[method="post"]');
    if(add&&source){
      const template=source.cloneNode(true);
      add.addEventListener('click',()=>{
        const form=template.cloneNode(true);
        form.querySelector('input[name="action"]').value='add';form.querySelector('input[name="id"]')?.remove();
        form.querySelectorAll('textarea,input:not([type="hidden"]):not([type="checkbox"]),select').forEach(el=>{
          if(el.name==='marks')el.value='1';else if(el.name==='type')el.value='mcq';else if(el.name==='correct_option')el.value='A';else if(el.name.startsWith('opt_')||el.name==='text_en'||el.name==='text_ur')el.value='';
        });
        const checkbox=form.querySelector('[name="is_exercise"]');if(checkbox)checkbox.checked=false;
        const submit=form.querySelector('button[type="submit"],button:not([type])');if(submit)submit.textContent='Save question';
        openModal(form,'Add question');
      });
      source.remove();main.querySelector('.question-form-heading')?.remove();
    }
  }
  if(pageName==='chapters.php'){
      const cards=[...main.querySelectorAll('[data-subject-filter]')];
      const rows=[...main.querySelectorAll('tr[data-chapter-subject]')];
      rows.forEach(row=>{row.hidden=selectedSubject!=='0'&&row.dataset.chapterSubject!==selectedSubject;});
      cards.forEach(card=>card.classList.toggle('is-selected',card.dataset.subjectFilter===selectedSubject));
      const active=cards.find(card=>card.dataset.subjectFilter===selectedSubject);
      const label=active?.querySelector('strong')?.textContent||'All Subjects';
      const title=main.querySelector('#chapter-list-title'); const hint=main.querySelector('#chapter-list-hint');
      const visible=rows.filter(row=>!row.hidden).length;
      if(title) title.textContent=selectedSubject==='0'?'All Chapters':label+' Chapters';
      if(hint) hint.textContent=visible+' chapters listed';
      return;
    }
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
  if(pageName==='chapters.php'){
    main.querySelectorAll('[data-subject-filter]').forEach(card=>card.addEventListener('click',()=>{
      selectedSubject=card.dataset.subjectFilter; applyClassFilter();
    }));
    applyClassFilter();
    const addChapter=main.querySelector('#chapter-add-button');
    const source=main.querySelector('.chapter-edit-source');
    if(addChapter&&source){
      const fresh=source.cloneNode(true); fresh.querySelector('input[name="action"]').value='add'; fresh.querySelector('input[name="id"]')?.remove();
      const submit=fresh.querySelector('button[type="submit"],button:not([type])'); if(submit)submit.textContent='Save chapter';
      addChapter.addEventListener('click',()=>{const form=fresh.cloneNode(true);if(selectedSubject!=='0'){const s=form.querySelector('select[name="subject_id"]');if(s)s.value=selectedSubject;}openModal(form,'Add chapter');});
      source.remove();
    }
  }
  if(pageName==='subjects.php'){
    main.querySelectorAll('[data-class-filter]').forEach(card=>card.addEventListener('click',()=>{
      selectedClass=card.dataset.classFilter;
      applyClassFilter();
    }));
    applyClassFilter();
  }

  const originalForm = pageName==='questions.php' ? null : main.querySelector('form[method="post"]');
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
    const form=e.target.closest('form[method="post"]');
    if(!form)return;
    e.preventDefault();
    const action=form.querySelector('input[name="action"]')?.value||'';
    const isDelete=action==='delete';
    if(isDelete&&!confirm('Delete this chapter? Chapters with questions cannot be deleted.'))return;
    if(action==='move'){}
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