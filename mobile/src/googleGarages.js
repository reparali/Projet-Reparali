import React,{useState,useRef,useEffect} from 'react';
import {View,Text,Linking,Alert} from 'react-native';
import * as Location from 'expo-location';
import {request} from './cloud';
import {C} from './theme';
import {Button,Field,styles as S} from './ui';

const policy='https://support.google.com/contributionpolicy/answer/7400114?hl=fr';
function open(url){if(typeof url==='string' && /^(https:\/\/|tel:)/.test(url))Linking.openURL(url).catch(()=>Alert.alert('Lien indisponible'));}
export function GoogleGarages({radius=10000}){
  const [city,setCity]=useState('');const [rows,setRows]=useState([]);const [busy,setBusy]=useState(false);const [message,setMessage]=useState('');const [searched,setSearched]=useState(false);const locked=useRef(false);const alive=useRef(true);
  useEffect(()=>{alive.current=true;return()=>{alive.current=false;};},[]);
  const search=async gps=>{
    if(locked.current)return;
    if(!gps&&!city.trim()){setMessage('Indique une commune.');return;}
    locked.current=true;setBusy(true);setMessage('');setRows([]);setSearched(false);
    try{
      let payload={commune:city.trim()};
      if(gps){const perm=await Location.requestForegroundPermissionsAsync();if(perm.status!=='granted')throw Error('Localisation refusée. Recherche par commune disponible.');const pos=await Location.getCurrentPositionAsync({accuracy:Location.Accuracy.Balanced});payload={lat:pos.coords.latitude,lon:pos.coords.longitude,radius};}
      if(!alive.current)return;
      const res=await request('/google-garages',{method:'POST',payload});
      if(alive.current){setRows(Array.isArray(res.places)?res.places:[]);setSearched(true);}
    }catch(e){if(alive.current)setMessage(e.status===429?'Limite de recherches atteinte. Réessaie plus tard.':e.message||'Recherche indisponible.');}
    finally{locked.current=false;if(alive.current)setBusy(false);}
  };
  return <View style={[S.card,{marginBottom:15,gap:10,backgroundColor:'#FFFFFF',borderColor:'#FF761E'}]}>
    <Text style={{color:C.text,fontSize:18,fontWeight:'900'}}>Notes et garages Google Maps</Text>
    <Text style={{color:C.muted,lineHeight:19}}>Recherche indépendante des partenaires Réparali. La commune ou la position choisie est transmise à Google pour cette recherche.</Text>
    <Field label="Commune" value={city} onChangeText={setCity} placeholder="Saint-Benoît" maxLength={70}/>
    <Button title={busy?'Recherche…':'Rechercher par commune'} disabled={busy} onPress={()=>search(false)}/>
    <Button secondary title={'Autour de moi ('+radius/1000+' km)'} disabled={busy} icon="locate-outline" onPress={()=>search(true)}/>
    {message?<Text style={{color:'#9E4100'}}>{message}</Text>:null}
    {searched&&!rows.length?<Text style={{color:C.muted}}>Aucun résultat Google Maps.</Text>:null}
    {rows.map(g=><View key={g.id} style={{padding:13,borderWidth:1,borderColor:'#E9D8B5',borderRadius:16,gap:9,backgroundColor:'#FFF9EB'}}>
      <Text style={{fontWeight:'900',fontSize:16,color:'#141414'}}>{g.displayName?.text||'Garage'}</Text>
      <Text style={{fontWeight:'800',color:'#9E4100'}}>{typeof g.rating==='number'?`★ ${g.rating.toLocaleString('fr-FR')}/5${typeof g.userRatingCount==='number'?' · '+g.userRatingCount+' avis':''}`:'Note non disponible'}</Text>
      {g.formattedAddress?<Text style={{color:C.text}}>{g.formattedAddress}</Text>:null}
      {g.nationalPhoneNumber?<Button secondary title={'Appeler : '+g.nationalPhoneNumber} onPress={()=>open('tel:'+g.nationalPhoneNumber.replace(/[^+0-9]/g,''))}/>:null}
      {Array.isArray(g.regularOpeningHours?.weekdayDescriptions)?g.regularOpeningHours.weekdayDescriptions.map((h,i)=><Text key={i} style={{color:C.muted,fontSize:12}}>{h}</Text>):null}
      {g.googleMapsUri?<Button title="Voir les avis sur Google Maps" onPress={()=>open(g.googleMapsUri)}/>:null}
      {g.id?<Button secondary title="Itinéraire Google Maps" onPress={()=>open('https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(g.displayName?.text||'Garage')+'&destination_place_id='+encodeURIComponent(g.id))}/>:null}
      <Text style={{color:'#5e5e5e',fontSize:13}}>Google Maps</Text>
      {(g.attributions||[]).map((a,i)=><Text key={i} style={{color:'#5e5e5e'}} onPress={()=>open(a.providerUri)}>{a.provider}</Text>)}
    </View>)}
    <Text style={{color:'#4A423A',fontSize:12,textDecorationLine:'underline'}} onPress={()=>open(policy)}>Règles des avis Google Maps</Text>
    <Text style={{color:'#4A423A',fontSize:12,textDecorationLine:'underline'}} onPress={()=>open('https://policies.google.com/privacy?hl=fr')}>Confidentialité Google</Text>
    <Text style={{color:'#4A423A',fontSize:12,textDecorationLine:'underline'}} onPress={()=>open('https://policies.google.com/terms?hl=fr')}>Conditions Google</Text>
  </View>;
}
