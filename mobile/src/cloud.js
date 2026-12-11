import * as SecureStore from 'expo-secure-store';
import * as FileSystem from 'expo-file-system/legacy';
const API = (process.env.EXPO_PUBLIC_API_URL || '').replace(/\/$/, '');
const TOKEN_KEY = 'carnet_auto_token_v1';
const configured = /^https:\/\//.test(API) || /^http:\/\/192\.168\.1\.12:8000\/api\/v1$/.test(API);
export const readToken=()=>SecureStore.getItemAsync(TOKEN_KEY);
export const saveToken=token=>SecureStore.setItemAsync(TOKEN_KEY,token);
export const forgetToken=()=>SecureStore.deleteItemAsync(TOKEN_KEY);
export async function clearOldKeys(){for(const key of ['carnet_auto_cloud_version_v1','carnet_auto_cloud_owner_v2','carnet_auto_auto_sync_owner_v2','reparali_device_local_owner_v1'])await SecureStore.deleteItemAsync(key);}
export async function request(path,{method='GET',payload,token,form}={}){
  if(!configured)throw Error('Service temporairement indisponible.');
  const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),30000);
  try{
    let response;
    try{response=await fetch(API+path,{method,signal:controller.signal,headers:{Accept:'application/json',...(payload?{'Content-Type':'application/json'}:{}),...(token?{Authorization:`Bearer ${token}`}:{})},body:form||(payload?JSON.stringify(payload):undefined)});}catch{throw Error('Vérifiez votre connexion Internet et réessayez.');}
    let body;try{body=await response.json()}catch{body=null;}
    if(!response.ok){const message=response.status===401?'Votre session a expiré.':response.status===429?'Trop de tentatives. Réessayez dans quelques instants.':response.status>=500?'Service temporairement indisponible.':body?.errors?Object.values(body.errors).flat().join(' '):body?.message||'Action impossible. Réessayez.';const e=Error(message);e.status=response.status;throw e;}
    return body;
  }finally{clearTimeout(timer);}
}
export const authenticate=({name,email,password,confirm,register,terms_version,terms_accepted,privacy_read,maintenance_emails,captcha_ticket})=>request(register?'/register':'/login',{method:'POST',payload:{name,email:email.trim(),password,...(register?{password_confirmation:confirm,terms_version,terms_accepted,privacy_read,maintenance_emails,captcha_ticket}:{}),device_name:'Réparali Android'}});
export const verifyCode=(challenge_id,code)=>request('/verify-email-code',{method:'POST',payload:{challenge_id,code,device_name:'Réparali Android'}});
export const resendCode=challenge_id=>request('/resend-email-code',{method:'POST',payload:{challenge_id}});
export const createApi=(token,onExpired=()=>{})=>{
  const call=async(path,options={})=>{try{return await request(path,{...options,token});}catch(e){if(e.status===401)onExpired(token);throw e;}};
  return {call,getPlan:()=>call('/plan'),allPartners:()=>call('/garages'),nearbyPartners:(lat,lon,rad)=>call(`/garages?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}&radius_km=${rad/1000}`),sendAppointment:payload=>call('/appointments',{method:'POST',payload}),listAppointments:()=>call('/appointments'),
    async downloadDocument(id,name){const dir=FileSystem.cacheDirectory+'reparali-temp/';await FileSystem.makeDirectoryAsync(dir,{intermediates:true});const filename=String(name||'justificatif').replace(/[^a-zA-Z0-9._-]/g,'_');const uri=dir+Date.now()+'-'+filename;try{const res=await FileSystem.downloadAsync(`${API}/maintenances/${id}/document`,uri,{headers:{Authorization:`Bearer ${token}`}});if(res.status!==200){if(res.status===401)onExpired(token);throw Error('Document indisponible.');}return uri;}catch(e){await FileSystem.deleteAsync(uri,{idempotent:true});throw e;}}
  };
};
