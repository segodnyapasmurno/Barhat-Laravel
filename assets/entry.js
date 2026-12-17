document.getElementById('entry').onsubmit=async event=>{
  event.preventDefault()
  const form=event.target
  const submit=form.querySelector('button')
  submit.disabled=true
  try {
    const response=await fetch(form.action,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)})
    const data=await response.json()
    if(!response.ok)throw Error(data.errors?Object.values(data.errors)[0][0]:data.message)
    location.replace('/account')
  }catch(error){
    document.getElementById('problem').textContent=error.message
    submit.disabled=false
  }
}
