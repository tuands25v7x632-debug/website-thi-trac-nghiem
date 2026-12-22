'use strict';
(() => {
 const root=document.getElementById('exam-app'); if(!root)return;
 const cards=new Map([...root.querySelectorAll('[data-question]')].map(el=>[Number(el.dataset.question),el]));
 const nav=new Map([...root.querySelectorAll('[data-nav]')].map(el=>[Number(el.dataset.nav),el]));
 const state=new Map([...cards].map(([id,el])=>[id,{version:Number(el.dataset.version),answer:el.dataset.answer?Number(el.dataset.answer):null}]));
 const key='quizlab.pending.v1.'+root.dataset.user+'.'+root.dataset.attempt;
 const token=document.querySelector('meta[name=csrf-token]').content;
 const status=document.getElementById('sync-status'), submit=document.getElementById('submit-exam'),timer=document.getElementById('timer');
 let pending={},online=navigator.onLine, busy=false, closed=false, finishing=false,needsReconnect=false,storageOK=true;
 let deadline=performance.now()+Number(root.dataset.remaining)*1000;
 let lastHeartbeat=0;
 function setStatus(message,type='info'){status.textContent=message;status.className='alert alert-'+type;}
 try{
  const raw=JSON.parse(localStorage.getItem(key)||'{}');
  for(const [id,item] of Object.entries(raw)){
   if(cards.has(Number(id))&&item&&Number.isInteger(item.version)&&typeof item.token==='string'&&(item.answer===null||Number.isInteger(item.answer)))pending[id]=item;
  }
 }catch{storageOK=false;}
 function persist(){try{localStorage.setItem(key,JSON.stringify(pending));}catch{storageOK=false;}}
 function remaining(){return Math.max(0,Math.ceil((deadline-performance.now())/1000));}
 function render(){
  let count=0;
  for(const [id,el] of cards){
   const queued=pending[id];const answer=queued?queued.answer:state.get(id).answer;
   el.querySelectorAll('input[type=radio]').forEach(x=>{x.checked=Number(x.value)===answer;x.disabled=closed||finishing||remaining()===0;});
   el.querySelector('.clear-answer').disabled=closed||finishing||remaining()===0;
   const link=nav.get(id);link.classList.toggle('answered',answer!==null);link.classList.toggle('pending',Boolean(queued));
   if(answer!==null)count++;
  }
  document.getElementById('answered').textContent=count;
  submit.disabled=closed||finishing||remaining()===0||!online;
 }
 function markAnswer(id,answer){
  if(closed||finishing||remaining()===0)return;
  pending[id]={answer,version:state.get(id).version,token:typeof crypto.randomUUID==='function'?crypto.randomUUID():Date.now().toString(36)+'-'+Math.random().toString(36).slice(2)};
  persist();render();if(!storageOK)setStatus('Không thể lưu tạm trên thiết bị. Hãy giữ trang mở và kết nối mạng.','warning');else setStatus(online?'Đang lưu đáp án…':'Mất mạng. Đáp án đang được lưu tạm trên trình duyệt.','warning');void sync();
 }
 async function post(url,data={}){
  const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),7000);
  try{
   const response=await fetch(url,{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},credentials:'same-origin',body:JSON.stringify(data),signal:controller.signal});
   const body=await response.json().catch(()=>({message:'Phiên làm bài không hợp lệ, hãy tải lại khi có mạng.'}));
   return {response,body};
  }finally{clearTimeout(timeout);}
 }
 function goResult(){closed=true;pending={};try{localStorage.removeItem(key);}catch{}render();window.location.assign(root.dataset.result);}
 async function sync(forceHeartbeat=false){
  if(busy||closed||finishing||!navigator.onLine)return;
  busy=true;
  try{
   if(needsReconnect || forceHeartbeat || performance.now()-lastHeartbeat>=20000){
    const {response,body}=await post(needsReconnect?root.dataset.reconnect:root.dataset.heartbeat);
    if(!response.ok)throw Error(body.message||'Không thể kết nối lại.');
    online=true;needsReconnect=false;lastHeartbeat=performance.now();deadline=performance.now()+Number(body.remaining)*1000;
    if(body.closed){goResult();return;}
   }
   if(!remaining()){setStatus('Đang kiểm tra hạn nộp với máy chủ…','warning');return;}
   let conflict=false;
   for(const [id,item] of Object.entries(pending)){
    if(!remaining())break;
    const {response,body}=await post(root.dataset.save,{cau_hoi_id:Number(id),dap_an_id:item.answer,version:item.version,token:item.token});
    if(body.closed){goResult();return;}
    if(response.ok){
     state.set(Number(id),{version:Number(body.version),answer:body.answer===null?null:Number(body.answer)});
     if(pending[id]?.token===item.token)delete pending[id];
     else if(pending[id]) pending[id].version=Number(body.version);
     persist();online=true;
    }else if(response.status===409&&body.conflict){
     state.set(Number(id),{version:Number(body.version),answer:body.answer===null?null:Number(body.answer)});
     delete pending[id];persist();conflict=true;
    }else if(response.status===422){
     delete pending[id];persist();conflict=true;
    }else{
     throw Error(body.message||'Chưa lưu được đáp án.');
    }
   }
   if(conflict)setStatus('Một đáp án bị xung đột hoặc không hợp lệ. Vui lòng kiểm tra và chọn lại câu đó.','warning');
   else if(!Object.keys(pending).length)setStatus('Đã lưu tất cả đáp án trên máy chủ.','success');
   else setStatus('Đang chờ đồng bộ đáp án…','warning');
  }catch(error){online=false;needsReconnect=true;setStatus((storageOK?'Chưa kết nối được máy chủ.':'Không lưu được dữ liệu cục bộ.')+' Đáp án chưa xác nhận sẽ được gửi lại khi kết nối phục hồi.','warning');}
  finally{busy=false;render();}
 }
 async function finish(auto=false){
  if(closed||finishing)return;
  if(!navigator.onLine||busy){if(auto)setStatus('Đã hết thời gian. Đang chờ kết nối để nhận kết quả.','warning');return;}
  if(!auto){
   if(!confirm('Bạn có chắc muốn nộp bài? Sau khi nộp không thể sửa đáp án.'))return;
   await sync();if(closed)return;
   if(Object.keys(pending).length){setStatus('Có đáp án chưa được máy chủ xác nhận. Vui lòng đợi đồng bộ trước khi nộp.','warning');return;}
  }
  finishing=true;render();
  try{
   const {response,body}=await post(root.dataset.submit);
   if(!response.ok)throw Error(body.message||'Chưa nộp được bài.');
   goResult();
  }catch{finishing=false;online=false;needsReconnect=true;render();setStatus('Chưa thể nhận kết quả. Hệ thống sẽ kiểm tra lại khi có kết nối.','warning');}
 }
 for(const [id,el] of cards){
  el.addEventListener('change',event=>{if(event.target.matches('input[type=radio]'))markAnswer(id,Number(event.target.value));});
  el.querySelector('.clear-answer').addEventListener('click',()=>markAnswer(id,null));
 }
 submit.addEventListener('click',()=>void finish(false));
 window.addEventListener('offline',()=>{online=false;needsReconnect=true;setStatus(storageOK?'Mất kết nối. Bài đã lưu vẫn an toàn; thời gian tiếp tục chạy.':'Mất kết nối và bộ nhớ cục bộ không khả dụng. Hãy giữ trang mở.','warning');render();});
 window.addEventListener('online',()=>{online=true;needsReconnect=true;void sync();});
 window.addEventListener('beforeunload',event=>{if(Object.keys(pending).length&&!closed){event.preventDefault();event.returnValue='';}});
 function tick(){
  const left=remaining();timer.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');
  timer.parentElement.classList.toggle('urgent',left<=60);
  if(!left)render();
 }
 tick();render();
 if(online)void sync(true);else{needsReconnect=true;setStatus('Đang ngoại tuyến. Máy chủ vẫn tính thời gian thi.','warning');}
 setInterval(tick,250);
 setInterval(()=>{if(closed)return;if(!remaining()){if(navigator.onLine)void sync(true);}else if(navigator.onLine&&(needsReconnect||Object.keys(pending).length||performance.now()-lastHeartbeat>=20000))void sync();},2500);
})();
