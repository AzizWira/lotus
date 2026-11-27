import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';

const source=fs.readFileSync(new URL('../../public/js/pwa.js',import.meta.url),'utf8');
class Element {
  constructor(){this.hidden=true;this.disabled=false;this.open=false;this.textContent='';this.dataset={};this.events={};this.children=[];}
  addEventListener(name,handler){this.events[name]=handler;}
  async click(){if(!this.disabled)return this.events.click?.call(this);}
  showModal(){this.open=true;}
  close(){this.open=false;}
  replaceChildren(){this.children=[];}
  append(child){this.children.push(child);}
}
function app(options={}){
  const events={};const timers=new Map();let timerId=0;
  const store=new Map();const requests=[];let permissionRequests=0;let unsubscribed=false;
  const install=new Element();const dismiss=new Element();const close=new Element();const banner=new Element();const dialog=new Element();const help=new Element();const steps=new Element();const status=new Element();const enable=new Element();const disable=new Element();const pushTest=new Element();
  enable.dataset.key='AQIDBA';
  banner.dataset.installAuto='1';
  dialog.querySelector=selector=>selector==='[data-install-help]'?help:steps;
  const map={'[data-install]':install,'[data-dismiss-install]':dismiss,'[data-close-install]':close,'[data-install-banner]':banner,'#install-dialog':dialog,'[data-push-status]':status,'[data-enable-push]':enable,'[data-disable-push]':disable,'[data-test-push]':pushTest};
  const subscription={endpoint:'https://fcm.googleapis.com/fcm/send/test',toJSON(){return {endpoint:this.endpoint,keys:{p256dh:'test',auth:'test'}};},async unsubscribe(){unsubscribed=true;}};
  const reg={pushManager:{async getSubscription(){return options.existingSubscription===false?null:subscription;},async subscribe(){return subscription;}}};
  const media={matches:!!options.installed,addEventListener(){}};
  const window={isSecureContext:options.secure!==false,matchMedia:()=>media,PushManager:class{},Notification:null,addEventListener:(name,handler)=>{events[name]=handler;}};
  const Notification={permission:options.permission||'granted',async requestPermission(){permissionRequests++;return options.permissionResult||'granted';}};
  window.Notification=Notification;
  const navigator={userAgent:options.ios?'iPhone Safari':options.android?'Android Chrome':'Chrome Desktop',platform:options.ios?'iPhone':'Win32',maxTouchPoints:0,standalone:false,serviceWorker:{register:()=>options.registrationFails?Promise.reject(new Error('registration failed')):Promise.resolve(reg),ready:Promise.resolve(reg)}};
  const context={window,navigator,Notification,document:{querySelector:selector=>selector==='meta[name="csrf-token"]'?{content:'test-csrf'}:map[selector]||null,querySelectorAll:selector=>map[selector]?[map[selector]]:[],createElement:()=>new Element()},localStorage:{getItem:key=>store.get(key),setItem:(key,value)=>store.set(key,value)},setTimeout:(handler,delay)=>{const id=++timerId;timers.set(id,{handler,delay});return id;},clearTimeout:id=>timers.delete(id),Date,Uint8Array,atob:value=>Buffer.from(value,'base64').toString('binary'),fetch:async(url,init)=>{requests.push({url,...init});return {ok:!options.serverFails,json:async()=>options.serverFails?{message:'Gagal menyimpan perangkat.'}:{message:'Notifikasi percobaan masuk antrean pengiriman.'}};}};
  vm.runInNewContext(source,context);
  return {events,install,dismiss,close,banner,dialog,help,steps,status,enable,disable,pushTest,store,requests,runBannerTimer(){for(const [id,timer] of timers){if(timer.delay===1600){timers.delete(id);timer.handler();}}},get permissionRequests(){return permissionRequests;},get unsubscribed(){return unsubscribed;}};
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

test('insecure HTTP explains HTTPS and never requests notification permission',async()=>{
  const a=app({secure:false});await a.enable.click();assert.match(a.status.textContent,/HTTPS/);assert.equal(a.permissionRequests,0);assert.equal(a.requests.length,0);
  await a.install.click();assert.match(a.help.textContent,/HTTPS/);
});

test('iPhone push requires the installed app before asking permission',async()=>{
  const a=app({ios:true,permission:'default'});await a.enable.click();assert.equal(a.permissionRequests,0);assert.match(a.status.textContent,/Layar Utama/);assert.equal(a.dialog.open,true);
});

test('device subscription is saved with CSRF and only then reported registered',async()=>{
  const a=app({permission:'default'});await a.enable.click();assert.equal(a.permissionRequests,1);assert.equal(a.requests[0].url,'/push-subscriptions');assert.equal(a.requests[0].headers['X-CSRF-TOKEN'],'test-csrf');assert.match(a.status.textContent,/Perangkat ini terdaftar/);assert.equal(a.enable.disabled,false);
});

test('registration failure is reported and enable button remains usable',async()=>{
  const a=app({registrationFails:true});await a.enable.click();assert.match(a.status.textContent,/gagal dimuat/);assert.equal(a.enable.disabled,false);
});

test('server failure is not reported as successful registration',async()=>{
  const a=app({serverFails:true});await a.enable.click();assert.match(a.status.textContent,/Gagal menyimpan/);assert.doesNotMatch(a.status.textContent,/terdaftar/);
});

test('test notification reports queueing instead of delivery',async()=>{
  const a=app();await a.pushTest.click();assert.equal(a.requests[0].url,'/push-test');assert.match(a.status.textContent,/antrean/);
});

test('disable unsubscribes only after successful removal from the server',async()=>{
  const a=app();await a.disable.click();assert.equal(a.requests[0].method,'DELETE');assert.equal(a.unsubscribed,true);
  const b=app({serverFails:true});await b.disable.click();assert.equal(b.unsubscribed,false);
});
