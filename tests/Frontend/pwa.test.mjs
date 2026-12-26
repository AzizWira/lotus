import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';

const source=fs.readFileSync(new URL('../../public/js/pwa.js',import.meta.url),'utf8');
class Element {
  constructor(){this.hidden=true;this.disabled=false;this.open=false;this.textContent='';this.dataset={};this.classList={toggle(){}};this.events={};this.children=[];}
  addEventListener(name,handler){this.events[name]=handler;}
  async click(){if(!this.disabled)return this.events.click?.call(this);}
  showModal(){this.open=true;}
  close(){this.open=false;}
  replaceChildren(){this.children=[];}
  append(child){this.children.push(child);}
}
function app(options={}){
  const events={};const timers=new Map();let timerId=0;
  const store=new Map();const requests=[];let permissionRequests=0;let unsubscribed=false;let subscribed=options.existingSubscription!==false;let active=options.active!==false;
  const install=new Element();const dismiss=new Element();const close=new Element();const banner=new Element();const dialog=new Element();const help=new Element();const steps=new Element();const status=new Element();const toggle=new Element();const state=new Element();const settings=new Element();const pushHelp=new Element();const openHelp=new Element();const pushTest=new Element();const testResult=new Element();
  settings.dataset={key:'AQIDBA',statusUrl:'/push-subscriptions/status'};
  settings.querySelector=selector=>({'[data-push-status]':status,'[data-push-state]':state,'[data-toggle-push]':toggle})[selector];
  pushHelp.querySelector=selector=>selector==='[data-test-push]'?pushTest:testResult;
  banner.dataset.installAuto='1';
  dialog.querySelector=selector=>selector==='[data-install-help]'?help:steps;
  const map={'[data-install]':install,'[data-dismiss-install]':dismiss,'[data-close-install]':close,'[data-install-banner]':banner,'#install-dialog':dialog,'[data-push-settings]':settings,'#push-help':pushHelp,'[data-open-push-help]':openHelp};
  const subscription={endpoint:'https://fcm.googleapis.com/fcm/send/test',toJSON(){return {endpoint:this.endpoint,keys:{p256dh:'test',auth:'test'}};},async unsubscribe(){unsubscribed=true;subscribed=false;}};
  let subscribeAttempts = 0;
  const reg={pushManager:{
    async getSubscription(){return subscribed?subscription:null;},
    async subscribe(){
      subscribeAttempts++;
      if (subscribeAttempts <= (options.serviceFailures ?? 0)) throw new Error('Registration failed - push service error');
      subscribed=true;
      return subscription;
    },
  }};
  const media={matches:!!options.installed,addEventListener(){}};
  const window={isSecureContext:options.secure!==false,matchMedia:()=>media,PushManager:class{},Notification:null,addEventListener:(name,handler)=>{events[name]=handler;}};
  const Notification={permission:options.permission||'granted',async requestPermission(){permissionRequests++;return this.permission=options.permissionResult||'granted';}};
  window.Notification=Notification;
  const navigator={userAgent:options.ios?'iPhone Safari':options.android?'Android Chrome/130.0':'Chrome Desktop',platform:options.ios?'iPhone':'Win32',maxTouchPoints:0,standalone:false,serviceWorker:{register:()=>options.registrationFails?Promise.reject(new Error('registration failed')):Promise.resolve(reg),ready:Promise.resolve(reg)}};
  const context={window,navigator,Notification,AbortController,document:{querySelector:selector=>selector==='meta[name="csrf-token"]'?{content:'test-csrf'}:map[selector]||null,querySelectorAll:selector=>map[selector]?[map[selector]]:[],createElement:()=>new Element(),addEventListener(){}},localStorage:{getItem:key=>store.get(key),setItem:(key,value)=>store.set(key,value)},setTimeout:(handler,delay)=>{const id=++timerId;timers.set(id,{handler,delay});return id;},clearTimeout:id=>timers.delete(id),Date,Uint8Array,atob:value=>Buffer.from(value,'base64').toString('binary'),fetch:async(url,init)=>{requests.push({url,...init});if(url==='/push-subscriptions/status') return {ok:true,json:async()=>({active})};
    if (options.testTimeout && url === '/push-test') {
      return new Promise((_, reject) => init.signal.addEventListener('abort', () => reject(init.signal.reason), {once:true}));
    }
    if(options.serverFails) return {ok:false,json:async()=>({message:'Gagal menyimpan perangkat.'})};
    if(url==='/push-subscriptions') active=init.method==='POST';
    return {ok:true,json:async()=>({message:'Notifikasi percobaan masuk antrean pengiriman.'})};}};
  vm.runInNewContext(source,context);
  const runTimer = delay => {for(const [id,timer] of timers){if(timer.delay===delay){timers.delete(id);timer.handler();}}};
  return {events,install,dismiss,close,banner,dialog,help,steps,status,toggle,state,pushHelp,openHelp,pushTest,testResult,store,requests,runBannerTimer:()=>runTimer(1600),runRetryTimer:()=>runTimer(750),runRequestTimeout:()=>runTimer(12000),get permissionRequests(){return permissionRequests;},get unsubscribed(){return unsubscribed;},get subscribeAttempts(){return subscribeAttempts;}};
}

test('native install prompt is shown only after a tap and consumed once',async()=>{
  const a=app();let prompts=0;let prevented=false;
  a.events.beforeinstallprompt({preventDefault(){prevented=true;},async prompt(){prompts++;},userChoice:Promise.resolve({outcome:'accepted'})});
  a.runBannerTimer();assert.equal(prevented,true);assert.equal(a.banner.hidden,false);assert.equal(prompts,0);
  await a.install.click();assert.equal(prompts,1);assert.equal(a.banner.hidden,true);
  await a.install.click();assert.equal(prompts,1);assert.equal(a.dialog.open,true);
});

test('iPhone shows install invitation and Safari instructions without native prompt',async()=>{
  const a=app({ios:true});a.runBannerTimer();assert.equal(a.banner.hidden,false);
  await a.install.click();assert.equal(a.dialog.open,true);assert.match(a.help.textContent,/Safari/);assert.equal(a.steps.children.length,3);
});

test('dismissed invitation does not return on a later eligibility event',async()=>{
  const a=app({android:true});a.runBannerTimer();await a.dismiss.click();
  a.events.beforeinstallprompt({preventDefault(){}});a.runBannerTimer();assert.equal(a.banner.hidden,true);assert.ok(a.store.get('encoer-install-dismissed'));
});

test('installed standalone app hides install entry points',()=>{
  const a=app({installed:true,ios:true});a.runBannerTimer();assert.equal(a.banner.hidden,true);assert.equal(a.install.hidden,true);
});

const settle = () => new Promise(setImmediate);

test('insecure HTTP explains HTTPS and disables the push action', async () => {
  const a = app({secure:false});
  await settle();
  assert.match(a.status.textContent,/HTTPS/);
  assert.equal(a.toggle.hidden,true);
  assert.equal(a.permissionRequests,0);
});

test('iPhone push requires the installed app and help opens on request', async () => {
  const a = app({ios:true,permission:'default'});
  await settle();
  assert.match(a.status.textContent,/Layar Utama/);
  assert.equal(a.toggle.hidden,true);
  assert.equal(a.pushHelp.open,false);
  await a.openHelp.click();
  assert.equal(a.pushHelp.open,true);
});

test('device registration synchronizes the single action with the server', async () => {
  const a = app({permission:'default',active:false,existingSubscription:false});
  await settle();
  assert.equal(a.toggle.textContent,'Aktifkan');
  await a.toggle.click();
  assert.equal(a.permissionRequests,1);
  assert.equal(a.requests[0].url,'/push-subscriptions');
  assert.equal(a.requests[0].headers['X-CSRF-TOKEN'],'test-csrf');
  assert.equal(a.state.textContent,'Aktif');
  assert.equal(a.toggle.textContent,'Nonaktifkan');
});

test('registration failure shows an unknown state with a retry action', async () => {
  const a = app({registrationFails:true});
  await settle();
  assert.match(a.status.textContent,/gagal dimuat/);
  assert.equal(a.toggle.textContent,'Cek ulang');
  assert.equal(a.toggle.disabled,false);
});

test('Chrome on Android retries a temporary push service error', async () => {
  const a = app({android:true, installed:true, existingSubscription:false, serviceFailures:1});
  await settle();
  const activation = a.toggle.click();
  await settle();
  a.runRetryTimer();
  await activation;
  assert.equal(a.subscribeAttempts, 2);
  assert.equal(a.requests.filter(request => request.url === '/push-subscriptions').length, 1);
  assert.equal(a.state.textContent, 'Aktif');
});

test('persistent push service failure leaves the device inactive with guidance', async () => {
  const a = app({android:true, existingSubscription:false, serviceFailures:2});
  await settle();
  const activation = a.toggle.click();
  await settle();
  a.runRetryTimer();
  await activation;
  assert.equal(a.subscribeAttempts, 2);
  assert.equal(a.requests.length, 0);
  assert.equal(a.state.textContent, 'Nonaktif');
  assert.equal(a.toggle.textContent, 'Aktifkan');
  assert.match(a.status.textContent, /Coba koneksi lain/);
});

test('server failure preserves inactive status', async () => {
  const a = app({serverFails:true,active:false});
  await settle();
  await a.toggle.click();
  assert.match(a.status.textContent,/Gagal menyimpan/);
  assert.equal(a.state.textContent,'Nonaktif');
});

test('test notification reports queueing instead of delivery', async () => {
  const a = app();
  await settle();
  await a.pushTest.click();
  assert.equal(a.requests.at(-1).url,'/push-test');
  assert.match(a.testResult.textContent,/antrean/);
});

test('a slow test request times out without leaving the button locked', async () => {
  const a = app({testTimeout:true});
  await settle();
  const request = a.pushTest.click();
  assert.match(a.testResult.textContent, /Mengirim permintaan/);
  a.runRequestTimeout();
  await request;
  assert.equal(a.pushTest.disabled, false);
  assert.match(a.testResult.textContent, /Belum ada respons/);
});

test('dialog closes normally, duplicate saves are blocked, and timeout unlocks the form', async () => {
  const appSource = fs.readFileSync(new URL('../../public/js/app.js', import.meta.url), 'utf8');
  const toast = {hidden:false, classList:{remove(){}}, querySelector:()=>null, setAttribute(){}};
  const messages=[];
  const submits=[];
  const requests=[];
  const button={type:'submit',disabled:false};
  const redirects=[];
  let expire;
  class Form {
    constructor(method){ this.method=method; }
    action='https://example.test/save';
    dataset={};
    elements=[button];
    closest(){ return null; }
    setAttribute(){}
    removeAttribute(){}
    hasAttribute(){ return false; }
  }
  vm.runInNewContext(appSource, {
    window:{addEventListener(){},setTimeout:callback=>{expire=callback; return 1;},clearTimeout(){}},
    location:{href:'https://example.test/current',origin:'https://example.test',assign:url=>redirects.push(url)},
    HTMLFormElement:Form, URL, URLSearchParams, AbortController,
    FormData:class extends URLSearchParams{},
    crypto:{getRandomValues:bytes=>bytes.fill(7)},
    fetch:(_url,options)=>{
      requests.push(options);
      if(requests.length>1) return Promise.resolve({ok:true,json:async()=>({redirect:'/saved'})});
      return new Promise((_,reject)=>options.signal.addEventListener('abort',()=>reject(options.signal.reason)));
    },
    document:{
      addEventListener(type,handler){if(type==='submit') submits.push(handler);},
      querySelector:selector => ({'[data-processing-toast]':toast,'.toast-stack':{append:node=>messages.push(node)}}[selector]||null),
      querySelectorAll:()=>[],
      createElement:()=>({dataset:{},setAttribute(){},addEventListener(){},append(content){this.message=content.textContent;}}),
    },
  });
  const submit=form=>{
    const event={target:form,preventDefault(){this.defaultPrevented=true;},stopImmediatePropagation(){}};
    submits[0](event);
    return submits[1](event);
  };
  await submit(new Form('dialog'));
  assert.equal(toast.hidden, true);
  const form=new Form('post');
  const pending=submit(form);
  assert.equal(toast.hidden, false);
  assert.equal(button.disabled,true);
  await submit(form);
  assert.equal(requests.length,1);
  expire();
  await pending;
  assert.equal(toast.hidden,true);
  assert.equal(button.disabled,false);
  assert.match(messages[0].message,/Penyimpanan belum bisa dipastikan/);
  await submit(form);
  assert.equal(requests[0].headers['X-Lotus-Submission'],requests[1].headers['X-Lotus-Submission']);
  assert.deepEqual(redirects,['/saved']);
});

test('disabling unsubscribes only after server removal succeeds', async () => {
  const a = app();
  await settle();
  await a.toggle.click();
  assert.ok(a.requests.some(request=>request.method==='DELETE'));
  assert.equal(a.unsubscribed,true);
  assert.equal(a.toggle.textContent,'Aktifkan');
  const b = app({serverFails:true});
  await settle();
  await b.toggle.click();
  assert.equal(b.unsubscribed,false);
  assert.equal(b.toggle.textContent,'Nonaktifkan');
});
