'use strict';
document.addEventListener('submit',event=>{
 const message=event.target.dataset.confirm;
 if(message&&!window.confirm(message))event.preventDefault();
});
const topic=document.getElementById('exam-topic');
if(topic){
 const rows=[...document.querySelectorAll('.select-row')];
 const summary=document.getElementById('selection-summary');
 const selectAll=document.getElementById('select-all-questions');
 const maxQuestions=200; // Giới hạn trong AdminController::saveExam.
 const update=()=>{
  let count=0,total=0,visibleCount=0;
  rows.forEach(row=>{
   const cb=row.querySelector('input[type=checkbox]'),pt=row.querySelector('.point-input');
   const visible=String(row.dataset.topic)===topic.value;
   row.hidden=!visible;
   if(visible)visibleCount++;
   if(!visible)cb.checked=false;
   cb.disabled=!visible || cb.closest('fieldset')?.disabled;
   pt.disabled=!visible || !cb.checked || cb.closest('fieldset')?.disabled;
   if(visible&&cb.checked){count++;total+=Number(pt.value)||0;}
  });
  summary.textContent=count+' câu hỏi · '+total.toFixed(2)+' điểm';
  if(selectAll){
   selectAll.checked=visibleCount>0 && count===visibleCount;
   selectAll.indeterminate=count>0 && count<visibleCount;
   selectAll.disabled=topic.matches(':disabled') || !visibleCount || visibleCount>maxQuestions;
   if(visibleCount>maxQuestions)summary.textContent+=' · Vui lòng chọn từng câu, tối đa 200 câu.';
  }
 };
 selectAll?.addEventListener('change',()=>{
  for(const row of rows){
   const cb=row.querySelector('input[type=checkbox]');
   if(!row.hidden && !cb.disabled)cb.checked=selectAll.checked;
  }
  update();
 });
 topic.addEventListener('change',update);
 rows.forEach(row=>row.addEventListener('input',update));
 update();
}
