// Test the production queue/timer functions in an isolated browser-like VM.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
let now = 0, nextTimer = 1;
const timers = new Map();
function tick(ms) {
  const until = now + ms;
  for (;;) {
    const next = [...timers.entries()].filter(([,v]) => v.at <= until).sort((a,b) => a[1].at-b[1].at)[0];
    if (!next) break;
    now = next[1].at; timers.delete(next[0]); next[1].fn();
  }
  now = until;
}
function emitter() {
  const listeners = {};
  return {
    addEventListener(type, fn) { (listeners[type] ||= []).push(fn); },
    removeEventListener(type, fn) { listeners[type] = (listeners[type] || []).filter(x => x !== fn); },
    emit(type, e = {}) { (listeners[type] || []).slice().forEach(fn => fn(e)); }
  };
}
function storage() {
  const data = new Map();
  return {getItem:k=>data.get(k)||null,setItem:(k,v)=>data.set(k,String(v)),removeItem:k=>data.delete(k)};
}
const document = Object.assign(emitter(), {readyState:'loading', hidden:false, body:{getAttribute:()=> '1'}});
const window = {innerWidth:1200,innerHeight:900,sessionStorage:storage(),matchMedia:()=>({matches:false})};
const context = {window,document,localStorage:storage(),Date:{now:()=>now},
  setTimeout(fn,ms){const id=nextTimer++; timers.set(id,{fn,at:now+ms}); return id;},
  clearTimeout:id=>timers.delete(id),console};
vm.createContext(context);
const file = fs.readFileSync(path.join(__dirname,'../Public/js/module.js'),'utf8');
const tail = file.lastIndexOf('})();');
assert.ok(tail > 0);
vm.runInContext(file.slice(0,tail)+[
  'window.testApi = {armToastTimer, closeToast, enqueueToast, markSeenIds, currentDurationMs, maxVisibleToasts,',
  'shouldCelebrate, readPending, writePending, getQueue:()=>_oaToastQueue,',
  'setActive:n=>{_oaActiveToasts=n;}, resetQueue:()=>{_oaToastQueue=[];_oaQueuedIds=Object.create(null);}};',
  '})();'
].join('\n'), context);
const api = window.testApi;
function fakeToast() {
  const bar = {style:{},parentNode:{hidden:true}};
  return Object.assign(emitter(),{querySelector:()=>bar,contains:()=>false, matches:()=>false,
    classList:{add(){}},parentNode:{removeChild(){}}});
}
let fired = 0;
const toast = fakeToast();
api.armToastTimer(toast,1000,()=>fired++);
tick(300); toast.emit('mouseenter'); tick(1500); assert.equal(fired,0);
toast.emit('focusin'); toast.emit('mouseleave'); tick(1500); assert.equal(fired,0);
toast.emit('focusout'); tick(699); assert.equal(fired,0); tick(1); assert.equal(fired,1);
toast._oaStopTimer();
const other = fakeToast();
api.armToastTimer(other,1000,()=>fired++);
tick(500); document.hidden=true; document.emit('visibilitychange'); tick(4000); assert.equal(fired,1);
document.hidden=false; document.emit('visibilitychange'); tick(500); assert.equal(fired,2);
other._oaStopTimer();
api.armToastTimer(fakeToast(),0,()=>fired++); tick(10000); assert.equal(fired,2);
let closed = 0;
const closing = fakeToast();
api.armToastTimer(closing,1000,()=>fired++);
api.closeToast(closing,()=>closed++); api.closeToast(closing,()=>closed++);
tick(2000); assert.equal(closed,1); assert.equal(fired,2);
window.OVERFLOWACHIEVEMENT_TOAST_STICKY=true; assert.equal(api.currentDurationMs(),0);
window.OVERFLOWACHIEVEMENT_TOAST_STICKY=false;
window.OVERFLOWACHIEVEMENT_TOAST_DURATION=200000; assert.equal(api.currentDurationMs(),120000);
window.OVERFLOWACHIEVEMENT_TOAST_STACK_ENABLED=true; window.OVERFLOWACHIEVEMENT_TOAST_STACK_MAX=4;
assert.equal(api.maxVisibleToasts(),4); window.innerWidth=400; assert.equal(api.maxVisibleToasts(),1);
api.setActive(1);
api.enqueueToast({id:101},null,[101]);
api.enqueueToast({id:101},null,[101]);
api.enqueueToast({id:102},null,[102]);
assert.equal(api.getQueue().length,2);
assert.equal(api.getQueue()[0].ids[0],101); assert.equal(api.getQueue()[1].ids[0],102);
api.resetQueue();
window.OVERFLOWACHIEVEMENT_EFFECT='confetti';
assert.equal(api.shouldCelebrate({rarity:'common'}),false);
assert.equal(api.shouldCelebrate({rarity:'legendary'}),true);
window.matchMedia=()=>({matches:true});
assert.equal(api.shouldCelebrate({rarity:'legendary'}),false);
window.matchMedia=()=>({matches:false});
let result = null;
context.fsAjax=(body,url,success)=>{assert.equal(body.ids.join(','),'42'); success({ok:true});};
api.markSeenIds([42,'demo'],ok=>{result=ok;}); assert.equal(result,true);
context.fsAjax=(body,url,success,silent,failure)=>failure();
api.markSeenIds([42],ok=>{result=ok;}); assert.equal(result,false);
api.writePending([{id:42}]); assert.equal(api.readPending()[0].id,42);
window.sessionStorage={setItem(){throw Error('blocked');}};
api.writePending([{id:43}]); assert.equal(api.readPending()[0].id,43);
console.log('Toast regression tests passed: timing, sticky, duplicate IDs, responsive stacking, effects, acknowledgement and storage fallback.');
