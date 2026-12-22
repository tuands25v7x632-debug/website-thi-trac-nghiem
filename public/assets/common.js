'use strict';
document.addEventListener('submit',event=>{
 const message=event.target.dataset.confirm;
 if(message&&!window.confirm(message))event.preventDefault();
});
const topic=document.getElementById('exam-topic');
if(topic){
 const rows=[...document.querySelectorAll('.select-row')];
 const summary=document.getElementById('selection-summary');
 const update=()=>{
  let count=0,total=0;
  rows.forEach(row=>{
   const cb=row.querySelector('input[type=checkbox]'),pt=row.querySelector('.point-input');
   const visible=String(row.dataset.topic)===topic.value;
   row.hidden=!visible;
   if(!visible)cb.checked=false;
   cb.disabled=!visible || cb.closest('fieldset')?.disabled;
   pt.disabled=!visible || !cb.checked || cb.closest('fieldset')?.disabled;
   if(visible&&cb.checked){count++;total+=Number(pt.value)||0;}
  });
  summary.textContent=count+' câu hỏi · '+total.toFixed(2)+' điểm';
 };
 topic.addEventListener('change',update);
 rows.forEach(row=>row.addEventListener('input',update));
 update();
}
