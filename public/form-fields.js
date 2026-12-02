const form=document.getElementById('public-form');
const comparable=v=>typeof v==='boolean'?(v?'1':'0'):String(v);
function conditions(){const values={};form.querySelectorAll('fieldset[data-key]').forEach(group=>{const c=JSON.parse(group.dataset.condition);const show=!c||(Object.hasOwn(values,c.field)&&comparable(values[c.field])===comparable(c.equals));group.hidden=!show;group.querySelectorAll('input,select,textarea').forEach(el=>{el.disabled=!show;if(show&&el.type!=='file'){if(el.type==='checkbox')values[group.dataset.key]=el.checked?'1':'0';else if(el.type!=='radio'||el.checked)values[group.dataset.key]=el.value;}});});}
form.addEventListener('change',conditions);conditions();
