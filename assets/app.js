'use strict'
const $=id=>document.getElementById(id)
const esc=x=>String(x).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;')
const money=x=>x.toLocaleString('ru-RU')+' ₽'
const date=s=>s.split('-').reverse().join('.')
const tomorrow=d=>new Date(Date.parse(d)+86400000).toISOString().slice(0,10)
let state,selected,mode
async function api(url,data){
 const token=document.querySelector('meta[name="csrf-token"]')
 const headers={'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token.content}
 const r=await fetch('/api/'+url,{headers,method:data?'POST':'GET',body:data?JSON.stringify(data):undefined})
 const result=await r.json()
 if(result.token)token.content=result.token
 if(r.status===419)throw Error('Сеанс истёк. Обновите страницу.')
 if(r.status===429)throw Error('Слишком много попыток. Попробуйте позже.')
 if(result.errors)throw Error('Проверьте заполнение полей и даты.')
 if(!r.ok)throw Error(result.message||'Ошибка сервера')
 return result
}
function go(id){$(id).scrollIntoView({block:'start'})}
function message(e){$('notice').textContent=e.message;go('notice')}
function params(){return {arrival:$('arrival').value,departure:$('departure').value,guests:Number($('guests').value)}}
const details=["", "18 м² · Двуспальная кровать", "26 м² · Кровать king-size", "42 м² · Спальня и гостиная", "14 м² · Односпальная кровать", "17 м² · Рабочий стол", "32 м² · Три отдельные кровати"]
function showRooms(rooms){
 $('list').innerHTML=rooms.map(r=>`<div class="col-sm-4"><article><div role="img" aria-label="Номер ${r.title}" class="roomphoto r${r.id}"></div><div class="info"><h3>${r.title}</h3><p>${details[r.id]} · ${r.capacity===1?'1 гость':r.capacity+' гостя'}</p><div class="price"><div><b>${money(r.price)}</b> <small>/ ночь</small></div><button class="solid" data-room="${r.id}">Выбрать</button></div></div></article></div>`).join('')
}
function table(headers,rows){
 return rows.length?'<div class="table-responsive"><table class="table"><thead><tr>'+headers.map(h=>'<th>'+h+'</th>').join('')+'</tr></thead><tbody>'+rows.map(row=>'<tr>'+row.map(c=>'<td>'+c+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>':'<p>Пока нет записей.</p>'
}
function reservations(rows,admin=false){
 return table(['Бронь',...(admin?['Клиент']:[]),'Проживание','Сумма','Статус','Действия'],rows.map(b=>[
  '№'+b.id+' · '+b.title,...(admin?[esc(b.name)+'<br>'+esc(b.email)]:[]),date(b.arrival)+' — '+date(b.departure)+'<br>Гостей: '+b.guests,money(b.total),
  b.status+'<details><summary>История</summary>'+b.history.map(h=>h.at+' · '+h.status).join('<br>')+'</details>',
  b.options.map(s=>`<button data-id="${b.id}" data-status="${s}">${({'Подтверждена':'Подтвердить','Отменена':'Отменить','Заселение':'Заселить','Завершена':'Завершить'})[s]}</button>`).join('')||'—'
 ]))
}
async function refresh(){
 state=await api('state')
 const u=state.user,a=u?.role==='admin'
 $('arrival').min=state.today
 if(!$('arrival').value){
  $('arrival').value=state.today
  $('departure').min=$('departure').value=tomorrow(state.today)
 }
 $('admin').hidden=!a
 $('admin').replaceChildren()
 $('cabinet').hidden=!u
 $('cabinet').href=a?'#admin':'/account'
 $('cabinet').textContent=a?'Админ-панель':'Личный кабинет'
 $('auth').querySelector('span').textContent=u?'Выйти':'Войти'
 showRooms(state.rooms)
 $('result').textContent=''
 if(a){
  const data=await api('admin')
  $('admin').innerHTML='<h2>Админ-панель</h2><h3>Бронирования</h3>'+reservations(data.bookings,true)+'<details><summary>Пользователи</summary>'+table(['Имя','Почта','Роль'],data.users.map(x=>[esc(x.name),esc(x.email),x.role==='admin'?'Администратор':'Клиент']))+'</details><details><summary>Журнал действий</summary>'+table(['Время (Омск)','Пользователь','Событие'],data.logs.map(x=>[x.at,esc(x.email||'Гость'),esc(x.action)]))+'</details>'
 }
}
$('menu').onclick=()=>$('menu').setAttribute('aria-expanded',$('links').classList.toggle('open'))
$('links').onclick=()=>{$('links').classList.remove('open');$('menu').setAttribute('aria-expanded','false')}
function clearChoice(){
 selected=null
 $('booking').hidden=true
 $('notice').textContent=$('result').textContent=''
 if(state)showRooms(state.rooms)
}
$('search').oninput=clearChoice
$('arrival').onchange=()=>{
 const d=$('arrival').value
 if(!d)return
 $('departure').min=tomorrow(d)
 if($('departure').value<=d)$('departure').value=tomorrow(d)
}
$('search').onsubmit=async e=>{
 e.preventDefault()
 clearChoice()
 try{
  const query=params()
  const rooms=(await api('search',query)).filter(r=>r.capacity===query.guests).sort((a,b)=>a.price-b.price)
  showRooms(rooms)
  $('result').textContent=rooms.length?'Свободно на выбранные даты: '+rooms.length:'Нет свободных номеров. Измените даты или число гостей.'
  if(rooms.length)go('rooms')
 }catch(e){message(e)}
}
$('list').onclick=async e=>{
 const id=Number(e.target.dataset.room)
 if(!id)return
 if(state.user?.role==='admin')return go('admin')
 try{
  const room=state.rooms.find(r=>r.id===id)
  if(Number($('guests').value)>room.capacity){
   if(!confirm('Номер рассчитан на '+room.capacity+' чел. Изменить число гостей на '+room.capacity+'?'))return
   $('guests').value=room.capacity
   clearChoice()
  }
  const p=params(),r=(await api('search',p)).find(x=>x.id===id)
  if(!r)throw Error('Номер недоступен. Измените даты или количество гостей.')
  const n=(Date.parse(p.departure)-Date.parse(p.arrival))/86400000
  selected={...p,room:id}
  $('summary').textContent=r.title+' · '+date(p.arrival)+' — '+date(p.departure)+' · Гостей: '+p.guests+' · Ночей: '+n+' · Итого: '+money(n*r.price)
  $('bookError').textContent=''
  $('booking').hidden=false
  $('submitBook').textContent=state.user?'Подтвердить бронирование':'Войти для бронирования'
  go('booking')
 }catch(e){message(e)}
}
$('back').onclick=()=>{clearChoice();go('rooms')}
$('submitBook').onclick=async()=>{
 if(!state.user)return openAuth('login')
 $('submitBook').disabled=true
 try{
  const b=await api('book',selected)
  location.assign('/account?booked='+b.id)
 }catch(e){$('bookError').textContent=e.message}
 finally{$('submitBook').disabled=false}
}
document.addEventListener('click',async e=>{
 const {id,status}=e.target.dataset
 if(!status)return
 if(status==='Отменена'&&e.target.textContent==='Отменить'){e.target.textContent='Подтвердить отмену';return}
 try{
  await api(state.user.role==='admin'?'admin/status':'cancel',{id:Number(id),status})
  await refresh()
 }catch(e){message(e)}
})
const modes={login:['Вход','Войти'],register:['Регистрация','Зарегистрироваться']}
const form=$('credentials')
function openAuth(m){
 mode=m
 $('authError').textContent=''
 $('heading').textContent=modes[m][0]
 $('enter').textContent=modes[m][1]
 $('nameLine').hidden=form.elements.name.disabled=m!=='register'
 form.elements.name.required=m==='register'
 form.elements.password.value=''
 form.elements.password.autocomplete=m==='login'?'current-password':'new-password'
 $('switch').innerHTML=Object.keys(modes).filter(k=>k!==m).map(k=>'<button data-mode="'+k+'">'+modes[k][0]+'</button>').join('')
 if(!$('access').open)$('access').showModal()
}
$('switch').onclick=e=>{if(e.target.dataset.mode)openAuth(e.target.dataset.mode)}
$('auth').onclick=async()=>{
 if(!state?.user)return openAuth('login')
 try{await api('logout',{});location.replace('/')}catch(e){message(e)}
}
$('close').onclick=()=>$('access').close()
$('access').onclose=()=>{
 form.reset()
 if(state?.user?.role==='admin'){clearChoice();go('admin')}
 else if(state?.user&&selected){$('submitBook').textContent='Подтвердить бронирование';go('booking')}
 else if(state?.user)location.assign('/account')
}
form.onsubmit=async e=>{
 e.preventDefault()
 $('enter').disabled=true
 try{
  await api(mode,Object.fromEntries(new FormData(form)))
  await refresh()
  $('access').close()
 }catch(e){$('authError').textContent=e.message}
 finally{$('enter').disabled=false}
}
refresh().then(()=>{if(location.hash==='#admin'&&state.user?.role==='admin')go('admin');if(location.search==='?login=1'&&!state.user)openAuth('login')}).catch(message)

// Кнопка возврата к шапке сайта
const toTop = document.getElementById('toTop')
function updateTopButton() {
  toTop.hidden = window.scrollY < 240
}
window.addEventListener('scroll', updateTopButton, { passive: true })
updateTopButton()
toTop.onclick = function () {
  document.querySelector('.brand').focus({ preventScroll: true })
  window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' })
}
