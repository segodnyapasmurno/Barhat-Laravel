const fs=require('fs'),vm=require('vm'),assert=require('assert')
const h=fs.readFileSync('resources/views/home.blade.php','utf8')
const s=fs.readFileSync('assets/app.js','utf8')
const ids={}
for(const [,id] of h.matchAll(/id="([^"]+)"/g))ids[id]={id,replaceChildren(){},querySelector:()=>({}),querySelectorAll:()=>[],addEventListener(){},scrollIntoView(){},setAttribute(){}}
for(const [,key] of s.matchAll(/\$\('([^']+)'\)/g))assert(ids[key],key)
const data={today:'2026-12-17',rooms:[{id:1,title:'Стандарт',capacity:2,price:3200}],reviews:[],extras:[{id:1,price:1200,title:'Встреча'}]}
const ctx={document:{getElementById:k=>ids[k],querySelector:()=>({}),addEventListener(){}},location:{search:''},window:{addEventListener(){}},URLSearchParams,fetch:async(url)=>({ok:true,json:async()=>url.endsWith('state')?data:data.rooms})}
vm.createContext(ctx)
vm.runInContext(s,ctx)
setImmediate(async()=>{
 ids.guests.value='2';ids.departure.value='2026-12-19'
 await ctx.chooseRoom(1)
 assert(ids.total.textContent.replace(/\s/g,'').includes('6400'))
 ids.extras.querySelectorAll=()=>[{value:'1'}];ids.extras.onchange()
 assert(ids.total.textContent.replace(/\s/g,'').includes('7600'))
 assert(ids.list.innerHTML.includes('/rooms/1?'))
 data.reviews=[{title:'Соло',rating:5,body:'<script>'},{title:'Трио',rating:4,body:'Хорошо'}]
 ctx.showReview();assert(ids.quote.innerHTML.includes('&lt;script&gt;'));ids.next.onclick()
 assert(ids.quote.innerHTML.includes('Трио'))
 console.log('OK: room links, 6400 + 1200, reviews & escaping')
})
