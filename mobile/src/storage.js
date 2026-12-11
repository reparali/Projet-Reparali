// Only remote writes. No database, no persistent business records.
export function createStorage(api){
  const call=api.call;
  const date=v=>v?String(v).slice(0,10):'';
  const vehicle=v=>({plate:v.plate||null,nickname:v.nickname,brand:v.brand,model:v.model,version:v.version||null,year:v.year||null,fuel:v.fuel||null,vin:v.vin||null,current_km:v.current_km,purchased_at:v.purchased_at||null,first_registered_at:v.first_registered_at||null});
  return {
    async fetchAll(){const [rows,notes]=await Promise.all([call('/vehicles'),call('/garage-favorites')]);const vehicles=[],services=[],reminders=[];for(const row of rows){const {maintenances,reminders:rs,...v}=row;vehicles.push({...v,purchased_at:date(v.purchased_at),first_registered_at:date(v.first_registered_at)});for(const s of maintenances||[])services.push({...s,performed_at:date(s.performed_at)});for(const r of rs||[])reminders.push({...r,due_date:date(r.due_date),done:r.done?1:0});}services.sort((a,b)=>b.performed_at.localeCompare(a.performed_at)||b.id-a.id);return {vehicles,services,reminders,garage_notes:notes.map(n=>({...n,favorite:Number(n.favorite)?1:0})),appointments:[]};},
    createVehicle:v=>call('/vehicles',{method:'POST',payload:vehicle(v)}),updateVehicle:(id,v)=>call(`/vehicles/${id}`,{method:'PATCH',payload:vehicle(v)}),deleteVehicle:id=>call(`/vehicles/${id}`,{method:'DELETE'}),
    createService:s=>call(`/vehicles/${s.vehicle_id}/maintenances`,{method:'POST',payload:{category:s.category,performed_at:s.performed_at,km:s.km,price:s.price,provider:s.provider,note:s.note}}),
    uploadDocument:(id,uri,name)=>{const form=new FormData();const type=/\.pdf$/i.test(name)?'application/pdf':/\.png$/i.test(name)?'image/png':'image/jpeg';form.append('file',{uri,name,type});return call(`/maintenances/${id}/document`,{method:'POST',form});},
    deleteService:id=>call(`/maintenances/${id}`,{method:'DELETE'}),createReminder:r=>call(`/vehicles/${r.vehicle_id}/reminders`,{method:'POST',payload:{label:r.label,due_date:r.due_date||null,due_km:r.due_km,done:false}}),completeReminder:(id,done=1)=>call(`/reminders/${id}`,{method:'PATCH',payload:{done:!!done}}),deleteReminder:id=>call(`/reminders/${id}`,{method:'DELETE'}),setGarageNote:(garage_key,favorite,personal_note)=>call('/garage-favorites',{method:'PUT',payload:{garage_key,favorite:!!favorite,personal_note}})
  };
}
