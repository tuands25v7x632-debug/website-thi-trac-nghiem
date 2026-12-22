const {test}=require('node:test');
const assert=require('node:assert/strict');
const vm=require('node:vm');
const fs=require('node:fs');
const path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../public/assets/exam.js'),'utf8');
function harness({online=true,remaining=60,answer=null,version=0,storage=new Map()}={}){
 const events=new Map(), intervals=[], calls=[], navigator={onLine:online};
 const fakeClass={toggle(){}};
 const radio=[{value:'10'},{value:'11'}], clear={addEventListener(){}};
 const listeners={}, card={dataset:{question:'1',version:String(version),answer:answer===null?'':String(answer)},querySelectorAll:()=>radio,querySelector:()=>clear,addEventListener:(n,f)=>listeners[n]=f};
 const nav={dataset:{nav:'1'},classList:fakeClass};
 const status={textContent:'',className:''},submit={addEventListener:(n,f)=>listeners.submit=f},timer={parentElement:{classList:fakeClass}},answered={};
 const root={dataset:{attempt:'5',user:'8',remaining:String(remaining),heartbeat:'/heartbeat',reconnect:'/reconnect',save:'/save',submit:'/submit',result:'/result'},querySelectorAll:s=>s==='[data-question]'?[card]:[nav]};
 const window={addEventListener:(n,f)=>events.set(n,f),location:{assign:url=>window.url=url}};
 let clock=0, serverRemaining=remaining, serverAnswer=answer,serverVersion=version,serverClosed=false,serverToken=null;
 const response=(status,body)=>({ok:status>=200&&status<300,status,json:async()=>body});
 const ctx={document:{getElementById:id=>({'exam-app':root,'sync-status':status,'submit-exam':submit,timer,answered}[id]),querySelector:()=>({content:'csrf'})},window,navigator,performance:{now:()=>clock},crypto:{randomUUID:()=>String(calls.length)+'-'+Math.random()},localStorage:{getItem:k=>storage.get(k),setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)},setInterval:(fn)=>intervals.push(fn),setTimeout:()=>0,clearTimeout:()=>{},AbortController,confirm:()=>true,fetch:async(url,opt)=>{
   if(!navigator.onLine)throw Error('offline');
   const data=JSON.parse(opt.body);calls.push({url,data});
   if(url==='/heartbeat'||url==='/reconnect')return response(200,{closed:serverClosed,remaining:serverRemaining});
   if(url==='/save'){
    if(serverClosed)return response(409,{closed:true});
    if(data.token===serverToken)return response(200,{version:serverVersion,answer:serverAnswer});
    if(data.version!==serverVersion)return response(409,{conflict:true,version:serverVersion,answer:serverAnswer});
    serverVersion++;serverAnswer=data.dap_an_id;serverToken=data.token;return response(200,{version:serverVersion,answer:serverAnswer});
   }
   if(url==='/submit'){serverClosed=true;return response(200,{url:'/result'});}
   throw Error('unknown url');
 }};
 ctx.localStorage.getItem=k=>storage.get(k)||null;
 vm.runInNewContext(source,ctx);
 function select(value){listeners.change({target:{value:String(value),matches:()=>true}});}
 function network(value){navigator.onLine=value;events.get(value?'online':'offline')();}
 return {storage,calls,radio,status,window,select,network,intervals,clock:set=>clock=set,deadline:set=>serverRemaining=set,close:()=>{serverClosed=true},getAnswer:()=>serverAnswer,getVersion:()=>serverVersion};
}
const flush=()=>new Promise(resolve=>setImmediate(resolve));
test('offline choice stays queued and reconnect synchronizes the same attempt',async()=>{
 const h=harness();await flush();h.network(false);h.select(10);await flush();
 const data=JSON.parse(h.storage.get('quizlab.pending.v1.8.5'));
 assert.equal(data['1'].answer,10);assert.equal(h.getAnswer(),null);
 h.network(true);await flush();assert.equal(h.getAnswer(),10);assert.equal(h.getVersion(),1);
 assert.deepEqual(JSON.parse(h.storage.get('quizlab.pending.v1.8.5')),{});
 assert.ok(h.calls.some(x=>x.url==='/reconnect'));assert.equal(h.radio[0].checked,true);
});
test('pending choice is restored after refresh before syncing',async()=>{
 const h=harness({online:false});h.select(11);await flush();
 const refreshed=harness({online:false,storage:h.storage});assert.equal(refreshed.radio[1].checked,true);
 refreshed.network(true);await flush();assert.equal(refreshed.getAnswer(),11);
});
test('server closed deadline does not send late answers',async()=>{
 const h=harness({online:false});h.select(10);h.close();h.network(true);await flush();
 assert.equal(h.window.url,'/result');assert.equal(h.calls.some(x=>x.url==='/save'),false);
 assert.equal(h.storage.has('quizlab.pending.v1.8.5'),false);
});
test('heartbeat respects an extension instead of submitting at old deadline',async()=>{
 const h=harness({remaining:1});await flush();h.clock(1200);h.deadline(120);
 h.intervals[0]();h.intervals[1]();await flush();
 assert.equal(h.calls.some(x=>x.url==='/submit'),false);assert.equal(h.window.url,undefined);assert.equal(h.radio[0].disabled,false);
});
