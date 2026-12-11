import React, { useState, useEffect, useMemo, useCallback, useRef } from 'react';
import {
  View, Text, ScrollView, StatusBar, TouchableOpacity, Modal,
  Alert, Linking, ActivityIndicator, Image, Platform, RefreshControl, AppState, KeyboardAvoidingView, Keyboard
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import {SafeAreaProvider, SafeAreaView} from 'react-native-safe-area-context';
import {KeyboardInput,useKeyboardVisible} from './src/keyboard';
import * as Location from 'expo-location';
import * as DocumentPicker from 'expo-document-picker';
import * as ImagePicker from 'expo-image-picker';
import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import * as Print from 'expo-print';
import { C,formatMoney,formatKm,formatDate } from './src/theme';
import { normalizePlate, displayPlate, validPlate, validISO, dateISO, daysUntil, escapeHTML } from './src/logic';
import {createStorage} from './src/storage';
import {findGarages,garageDirections} from './src/garages';
import {readToken,saveToken,forgetToken,request,authenticate,verifyCode,resendCode,createApi} from './src/cloud';
import {hasLegacyData,purgeLegacy,clearTemporary} from './src/legacyCleanup';
import {styles as S,Icon,Button,Field,Section,Tag,Empty,CircleIcon,Loading} from './src/ui';
import {GoogleGarages} from './src/googleGarages';


import {RoadScroll,PasswordField,CarProgress,CheckRow,BrandPicker,Assistance} from './src/v7';

const CATEGORIES=['Vidange','Filtre à huile','Filtre à air','Filtre habitacle','Freins','Pneus','Batterie','Courroie de distribution','Liquide de frein','Contrôle technique','Climatisation','Autre'];
const FUEL=['Essence','Diesel','Hybride','Électrique','GPL','Autre'];
const MAIN_TABS=[{id:'home',label:'Accueil',icon:'grid-outline'},{id:'vehicles',label:'Véhicules',icon:'car-sport-outline'},{id:'services',label:'Entretiens',icon:'construct-outline'},{id:'garages',label:'Garages',icon:'location-outline'},{id:'account',label:'Compte',icon:'person-outline'}];
const emptyVehicle={plate:'',nickname:'',brand:'',model:'',version:'',year:'',fuel:'',vin:'',current_km:'',purchased_at:'',first_registered_at:''};
const emptyService={category:'Vidange',performed_at:dateISO(),km:'',price:'',provider:'',note:'',document_uri:'',document_name:''};
const emptyReminder={label:'Vidange',due_date:'',due_km:''};
const safeNumber = (v, defaultVal=0) => v===''||v==null?defaultVal:Number(v);
const errText = e => String(e?.message||e||'Erreur inattendue');
const isHttp = uri => /^https?:\/\//i.test(uri||'');
const isPhone = phone => /^[+0-9 ().-]{5,30}$/.test(phone||'');
const bookingLabels={pending:'En attente du garage',accepted:'Rendez-vous confirmé',declined:'Demande refusée',cancelled:'Rendez-vous annulé'};
const bookingColors={pending:C.orange,accepted:C.mint,declined:C.red,cancelled:C.muted};
const bookingLabel = status => bookingLabels[status]||'Statut inconnu';
function BookingTile({booking,onRefresh}){
  const color=bookingColors[booking.status]||C.muted;
  return <View style={[S.card,{marginBottom:12,borderLeftWidth:4,borderLeftColor:color,padding:17}]}>
    <View style={{flexDirection:'row',justifyContent:'space-between',alignItems:'center',gap:10}}>
      <Text style={{color:C.text,fontWeight:'900',fontSize:15,flex:1}} numberOfLines={1}>{booking.garage?.name||booking.garage_name||'Garage partenaire'}</Text>
      <Tag label={'#'+booking.id} tone="gray"/>
    </View>
    <View style={{marginTop:11,alignSelf:'flex-start'}}><Tag label={bookingLabel(booking.status)} tone={booking.status==='accepted'?'green':booking.status==='declined'?'red':booking.status==='cancelled'?'gray':'orange'}/></View>
    <Text style={{color:C.muted,fontSize:12,marginTop:12}}>Date demandée : {formatDate(booking.requested_day)}{booking.requested_time?' à '+String(booking.requested_time).slice(0,5):''}</Text>
    {booking.service?.name?<Text style={{color:C.muted,fontSize:12,marginTop:5}}>Prestation : {booking.service.name}</Text>:null}
    <Text style={{color:C.subtle,fontSize:11,lineHeight:17,marginTop:9}}>{booking.status==='accepted'?'Le garage a validé votre demande. Vérifiez les détails et présentez-vous à l’heure convenue.':booking.status==='declined'?'Le garage n’a pas accepté cette demande. Vous pouvez en faire une autre.':booking.status==='cancelled'?'Cette demande a été annulée.':'La demande a été envoyée. Elle ne constitue pas encore un rendez-vous confirmé.'}</Text>
    {onRefresh?<TouchableOpacity accessibilityRole="button" onPress={onRefresh} style={{flexDirection:'row',alignItems:'center',gap:7,marginTop:14,alignSelf:'flex-end'}}><Icon name="refresh-outline" color={C.mint} size={15}/><Text style={{color:C.mint,fontWeight:'800',fontSize:12}}>Actualiser</Text></TouchableOpacity>:null}
  </View>;
}


// Chargement de la carte seulement quand l'onglet Garages est consulté.
// Une erreur de module cartographique ne doit pas empêcher l'ouverture du carnet.
function GarageMap({position,radius,garages,onSelect}){
  let MapView, Marker;
  try {const maps=require('react-native-maps');MapView=maps.default;Marker=maps.Marker;}
  catch {return <View style={[S.card,{marginBottom:15}]}><Text style={{color:C.muted}}>Carte indisponible sur cet appareil. La liste des garages reste utilisable.</Text></View>}
  return <View style={{height:264,borderRadius:23,overflow:'hidden',marginBottom:16,borderWidth:1,borderColor:C.line}}>
    <MapView style={{flex:1}} initialRegion={{...position,latitudeDelta:Math.max(.035,radius/90000),longitudeDelta:Math.max(.035,radius/90000)}} showsUserLocation>
      <Marker coordinate={position} title="Ma position" pinColor={C.mint}/>
      {garages.map(g=><Marker key={g.key} coordinate={{latitude:g.lat,longitude:g.lon}} title={g.name} description={`${g.distance.toFixed(1)} km`} onCalloutPress={()=>onSelect(g)}/>)}
    </MapView>
  </View>;
}
function Stat({icon,label,value,accent=C.mint}){
  return <View style={[S.card,{flex:1,minWidth:'44%',marginRight:10,marginBottom:10,padding:16,minHeight:143,justifyContent:'space-between'}]}>
    <View style={{flexDirection:'row',justifyContent:'space-between',alignItems:'center'}}><CircleIcon name={icon} color={accent} size={38}/><Icon name="arrow-up-forward-outline" color={C.line} size={16}/></View>
    <View><Text style={{color:C.muted,fontSize:11,marginBottom:6,fontWeight:'700'}}>{label}</Text><Text style={{color:C.text,fontSize:21,fontWeight:'900',letterSpacing:-.4}} numberOfLines={1} adjustsFontSizeToFit>{value}</Text></View>
  </View>;
}
function Header({subtitle,action,onAction,overline='TON ESPACE AUTO',right}){
  return <View style={{paddingHorizontal:21,paddingTop:16,paddingBottom:22,flexDirection:'row',alignItems:'center',justifyContent:'space-between'}}>
    <View style={{flex:1}}><View style={{flexDirection:'row',alignItems:'center',gap:7}}>{overline==='RÉPARALI'?<Image source={require('./assets/reparali-symbol.png')} style={{width:36,height:36}} resizeMode="contain" accessibilityLabel="Logo Réparali"/>:<View style={{width:7,height:7,borderRadius:4,backgroundColor:C.accent}}/>}<Text style={{color:C.mint,letterSpacing:2.4,fontSize:10,fontWeight:'900'}}>{overline}</Text></View><Text style={{color:C.text,fontSize:28,fontWeight:'900',letterSpacing:-.9,marginTop:8}}>{subtitle}</Text></View>
    {right || (action&&<TouchableOpacity accessibilityLabel="Ajouter" onPress={onAction} style={{backgroundColor:C.panelAlt,width:49,height:49,borderRadius:17,alignItems:'center',justifyContent:'center',borderWidth:1,borderColor:C.line}}><Icon name="add" size={26} color={C.mint}/></TouchableOpacity>)}
  </View>;
}
function AutoPlate({plate}){return <View style={{backgroundColor:'#FFFFFF',borderRadius:7,borderWidth:1,borderColor:'#D8B58D',flexDirection:'row',overflow:'hidden',alignItems:'center',alignSelf:'flex-start'}}><Text style={{backgroundColor:'#FF761E',color:'#141414',paddingVertical:5,paddingHorizontal:8,fontSize:11,fontWeight:'900'}}>F</Text><Text style={{color:'#141414',fontWeight:'900',fontSize:14,letterSpacing:1.4,paddingHorizontal:12}}>{plate?displayPlate(plate):'SANS PLAQUE'}</Text><Text style={{backgroundColor:'#FF761E',color:'#141414',paddingVertical:5,paddingHorizontal:7,fontSize:10}}>974</Text></View>}
function VehicleTile({v,onPress}){
  return <TouchableOpacity accessibilityRole="button" activeOpacity={.84} onPress={onPress} style={[S.card,{marginBottom:12,padding:19,overflow:'hidden'}]}>
    <View style={{position:'absolute',right:-35,top:-45,width:145,height:145,borderRadius:75,backgroundColor:'#FFE8CE',opacity:.55}}/>
    <View style={{flexDirection:'row',justifyContent:'space-between',alignItems:'center'}}><CircleIcon name="car-sport-outline" size={49}/><AutoPlate plate={v.plate}/></View>
    <Text style={{color:C.text,fontSize:20,fontWeight:'900',marginTop:18}} numberOfLines={1}>{v.nickname||`${v.brand} ${v.model}`}</Text>
    <Text style={{color:C.muted,fontSize:12,marginTop:5}}>{v.brand} {v.model} {v.year?`· ${v.year}`:''}</Text>
    <View style={{height:1,backgroundColor:C.line,marginVertical:14}}/><View style={[S.row,{justifyContent:'space-between'}]}><View><Text style={{color:C.muted,fontWeight:'700',fontSize:10,letterSpacing:1}}>COMPTEUR</Text><Text style={{color:C.mint,fontSize:17,fontWeight:'900',marginTop:4}}>{formatKm(v.current_km)}</Text></View><View style={{width:35,height:35,borderRadius:12,backgroundColor:C.panelAlt,alignItems:'center',justifyContent:'center'}}><Icon name="arrow-forward" color={C.mint}/></View></View>
  </TouchableOpacity>;
}
function ReminderTile({r,v,onToggle,onDelete}){
  const days=daysUntil(r.due_date), passedKm=r.due_km!=null && Number(v?.current_km||0)>=Number(r.due_km);
  const late=!r.done&&(days<0||passedKm),soon=!r.done&&!late&&(days<=30||(r.due_km!=null && Number(r.due_km)-Number(v?.current_km||0)<=1000));
  return <View style={[S.card,{marginBottom:10,flexDirection:'row',gap:12,alignItems:'center',opacity:r.done?.7:1}]}>
    <TouchableOpacity accessibilityLabel={r.done?'Réactiver rappel':'Terminer rappel'} onPress={onToggle}><Icon name={r.done?'checkmark-circle':'ellipse-outline'} size={28} color={r.done?C.mint:late?C.red:soon?C.orange:C.muted}/></TouchableOpacity>
    <View style={{flex:1}}><Text style={{color:C.text,fontWeight:'800',fontSize:14}}>{r.label}</Text><Text style={{color:C.muted,fontSize:11,marginTop:4}}>{v?.nickname||v?.brand||'Véhicule'} · {r.due_date?formatDate(r.due_date):''}{r.due_date&&r.due_km?' / ':''}{r.due_km?formatKm(r.due_km):''}</Text><View style={{marginTop:7}}><Tag tone={r.done?'green':late?'red':soon?'orange':'blue'} label={r.done?'Terminé':late?'À faire':soon?'Bientôt':'Planifié'}/></View></View>
    <TouchableOpacity accessibilityLabel="Supprimer rappel" onPress={onDelete}><Icon name="trash-outline" color={C.muted}/></TouchableOpacity>
  </View>;
}
function FormModal({visible,title,onClose,children}){
  return <Modal visible={visible} animationType="slide" onRequestClose={onClose} presentationStyle="pageSheet"><SafeAreaProvider><SafeAreaView style={{flex:1,backgroundColor:C.bg}}><KeyboardAvoidingView style={{flex:1}} behavior={Platform.OS==='ios'?'padding':undefined}><View style={{flexDirection:'row',alignItems:'center',justifyContent:'space-between',paddingHorizontal:20,paddingVertical:19,borderBottomWidth:1,borderBottomColor:C.line}}><Text style={{color:C.text,fontSize:20,fontWeight:'900',flex:1}}>{title}</Text><TouchableOpacity accessibilityLabel="Fermer" onPress={onClose} style={{padding:8}}><Icon name="close" size={25} color={C.muted}/></TouchableOpacity></View><RoadScroll keyboardShouldPersistTaps="handled" contentContainerStyle={{padding:20,paddingBottom:80}}>{children}</RoadScroll></KeyboardAvoidingView></SafeAreaView></SafeAreaProvider></Modal>;
}
function PickChips({items,value,onChange}){
  return <View style={{flexDirection:'row',flexWrap:'wrap',gap:8,marginBottom:14}}>{items.map(x=><TouchableOpacity key={x} onPress={()=>onChange(x)} style={{borderRadius:10,borderWidth:1,borderColor:value===x?C.mint:C.line,backgroundColor:value===x?C.accent+'19':C.white,paddingHorizontal:11,paddingVertical:9}}><Text style={{color:value===x?C.mint:C.muted,fontWeight:'700',fontSize:12}}>{x}</Text></TouchableOpacity>)}</View>;
}

function Carnet({session,token,onLogout,onExpired}){
  const cloudUser=session.user;
  const api=useMemo(()=>createApi(token,onExpired),[token,onExpired]);
  const {fetchAll,createVehicle,updateVehicle,deleteVehicle,createService,uploadDocument,deleteService,createReminder,completeReminder,deleteReminder,setGarageNote}=useMemo(()=>createStorage(api),[api]);
  const {getPlan,allPartners,nearbyPartners,sendAppointment,listAppointments}=api;
  const [tab,setTab]=useState('home');
  const keyboard=useKeyboardVisible();
  const [data,setData]=useState({vehicles:[],services:[],reminders:[],garage_notes:[],appointments:[]});
  const [loading,setLoading]=useState(true);
  const [busy,setBusy]=useState(false);
  const [selectedId,setSelectedId]=useState(null);
  const [modal,setModal]=useState(null);
  const [vehicleForm,setVehicleForm]=useState(emptyVehicle);
  const [editingVehicleId,setEditingVehicleId]=useState(null);
  const [serviceForm,setServiceForm]=useState(emptyService);
  const [reminderForm,setReminderForm]=useState(emptyReminder);
  const [filter,setFilter]=useState('');
  const [serviceFilter,setServiceFilter]=useState('Tous');
  const [lookupBusy,setLookupBusy]=useState(false);
  const [vehicleSuggestions,setVehicleSuggestions]=useState([]);
  const [maintenanceProgram,setMaintenanceProgram]=useState({plans:[],catalog:[]});
  const [programForm,setProgramForm]=useState({category:'Vidange',interval_months:'',interval_km:'',catalog_id:null});
  const [maintenanceEmails,setMaintenanceEmails]=useState(null);
  const [garageBusy,setGarageBusy]=useState(false);
  const [garageError,setGarageError]=useState('');
  const [garages,setGarages]=useState([]);
  const [partners,setPartners]=useState([]);
  const [partnersError,setPartnersError]=useState('');
  const [selectedPartner,setSelectedPartner]=useState(null);
  const [appointmentForm,setAppointmentForm]=useState({client_name:'',client_contact:'',requested_day:dateISO(),requested_time:'09:00',service_id:'',message:''});
  const [location,setLocation]=useState(null);
  const [radius,setRadius]=useState(10000);
  const [chosenGarage,setChosenGarage]=useState(null);
  const [refreshing,setRefreshing]=useState(false);
  const [garageListOnly,setGarageListOnly]=useState(false);
  const [planInfo,setPlanInfo]=useState(session.plan||null);
  const [remoteAppointments,setRemoteAppointments]=useState([]);
  const [appointmentLoadError,setAppointmentLoadError]=useState('');
  const [appointmentCheckedAt,setAppointmentCheckedAt]=useState(null);
  const [appointmentLoading,setAppointmentLoading]=useState(false);
  const [cloudStatus,setCloudStatus]=useState('syncing');
  const [loadError,setLoadError]=useState('');
  const operation=useRef(false);
  const alive=useRef(true);
  useEffect(()=>{alive.current=true;return()=>{alive.current=false;};},[]);
  const refresh=useCallback(async()=>{
    try {const next=await fetchAll();if(!alive.current)return;setData(next);setSelectedId(prev=>next.vehicles.some(v=>v.id===prev)?prev:next.vehicles[0]?.id||null);setCloudStatus('synced');setLoadError('');}
    catch(e){if(alive.current){setCloudStatus('error');setLoadError(errText(e));}throw e;}
  },[fetchAll]);
  useEffect(()=>{refresh().catch(()=>{}).finally(()=>{if(alive.current)setLoading(false);});},[refresh]);
  useEffect(()=>{if(tab==='account')getPlan().then(p=>{if(alive.current)setPlanInfo(p)}).catch(()=>{});},[tab,getPlan]);
  useEffect(()=>{const sub=AppState.addEventListener('change',state=>{if(state==='active'&&!operation.current)refresh().catch(()=>{});});return()=>sub.remove();},[refresh]);
  const current=data.vehicles.find(v=>v.id===selectedId)||data.vehicles[0];
  useEffect(()=>{let active=true;setMaintenanceProgram({plans:[],catalog:[]});if(current?.id)api.call(`/vehicles/${current.id}/maintenance-plans`).then(x=>{if(active)setMaintenanceProgram(x)}).catch(()=>{});return()=>{active=false;};},[api,current?.id,data]);
  useEffect(()=>{let active=true;api.call('/maintenance-emails').then(x=>{if(active)setMaintenanceEmails(x.enabled)}).catch(()=>{});return()=>{active=false;};},[api]);
  const currentServices=data.services.filter(s=>s.vehicle_id===current?.id);
  const currentReminders=data.reminders.filter(r=>r.vehicle_id===current?.id);
  const overallCost=data.services.reduce((x,s)=>x+Number(s.price||0),0);
  const recentCost=data.services.filter(s=>daysUntil(s.performed_at)>=-365).reduce((x,s)=>x+Number(s.price||0),0);
  const openReminders=data.reminders.filter(r=>!r.done);
  const lateCount=openReminders.filter(r=>daysUntil(r.due_date)<0 ||(r.due_km!=null&&Number(data.vehicles.find(v=>v.id===r.vehicle_id)?.current_km||0)>=r.due_km)).length;
  const selectedPlate=normalizePlate(vehicleForm.plate);
  const setVehicleField=(k,v)=>setVehicleForm(p=>({...p,[k]:v}));
  const setServiceField=(k,v)=>setServiceForm(p=>({...p,[k]:v}));
  const setReminderField=(k,v)=>setReminderForm(p=>({...p,[k]:v}));
  const showVehicle=(v=null)=>{
    setVehicleSuggestions([]);
    setEditingVehicleId(v?.id||null);
    setVehicleForm(v?Object.fromEntries(Object.entries({...emptyVehicle,...v}).map(([k,val])=>[k,val==null?'':String(val)])):emptyVehicle);
    setModal('vehicle');
  };
  const showService=()=>{if(!current)return Alert.alert('Ajoute d’abord un véhicule');setServiceForm({...emptyService,km:String(current.current_km||'')});setModal('service')};
  const showReminder=()=>{if(!current)return Alert.alert('Ajoute d’abord un véhicule');setReminderForm(emptyReminder);setModal('reminder')};
  const perform=async fn=>{if(operation.current)return;operation.current=true;setBusy(true);try{await fn();await refresh();}catch(e){if(alive.current)Alert.alert('Action impossible',errText(e));}finally{operation.current=false;if(alive.current)setBusy(false);}};
  const saveVehicle=()=>perform(async()=>{
    const v={...vehicleForm,plate:normalizePlate(vehicleForm.plate),year:vehicleForm.year?safeNumber(vehicleForm.year):null,current_km:safeNumber(vehicleForm.current_km)};
    if(!v.brand.trim()||!v.model.trim())throw Error('La marque et le modèle sont obligatoires.');
    if(!validPlate(v.plate))throw Error('Format de plaque non reconnu. Tu peux aussi laisser le champ vide.');
    if(v.year && (!Number.isInteger(v.year)||v.year<1886||v.year>new Date().getFullYear()+1))throw Error('Année du véhicule invalide.');
    if(!Number.isFinite(v.current_km)||v.current_km<0||!Number.isInteger(v.current_km))throw Error('Kilométrage invalide.');
    if(v.first_registered_at && !validISO(v.first_registered_at))throw Error("Date de première mise en circulation invalide.");
    if(v.purchased_at && !validISO(v.purchased_at))throw Error('Date au format AAAA-MM-JJ requise.');
    if(!v.nickname)v.nickname=`${v.brand} ${v.model}`;
    if(editingVehicleId)await updateVehicle(editingVehicleId,v);
    else {if(!planInfo?.premium&&data.vehicles.length>=1)throw Error('Offre gratuite : 1 véhicule maximum. Premium débloque plusieurs véhicules.');const added=await createVehicle(v);setSelectedId(added.id);}
    setModal(null);
  });
  const lookupPlate=async()=>{
    if(!selectedPlate){Alert.alert('Indique une plaque');return;}
    const own=data.vehicles.find(v=>normalizePlate(v.plate)===selectedPlate);
    if(own&&own.id!==editingVehicleId){setModal(null);setSelectedId(own.id);setTab('vehicles');Alert.alert('Véhicule trouvé','Il est déjà enregistré dans ton carnet.');return;}
    Alert.alert('Identifier votre véhicule','Autorisez-vous l’envoi de votre plaque au service d’identification automobile ?', [{text:'Annuler',style:'cancel'},{text:'Rechercher',onPress:async()=>{
      setLookupBusy(true);try{const details=await api.call('/vehicle-lookup',{method:'POST',payload:{plate:selectedPlate,consent:true}});if(!alive.current)return;setVehicleForm(p=>({...p,brand:details.brand,model:details.model,year:String(details.year||''),fuel:details.fuel||p.fuel,version:details.version||'',vin:details.vin||'',first_registered_at:details.first_registered_at||'',nickname:p.nickname||`${details.brand} ${details.model}`}));Alert.alert('Véhicule identifié','Vérifiez les informations avec votre carte grise.');}catch(e){Alert.alert('Recherche indisponible','Vous pouvez compléter votre véhicule manuellement.');}finally{if(alive.current)setLookupBusy(false);}
    }}]);
  };
  const discardAttachment=async uri=>{if(uri&&uri.startsWith(FileSystem.cacheDirectory))await FileSystem.deleteAsync(uri,{idempotent:true});};
  const attachDocument=async()=>{
    try{const result=await DocumentPicker.getDocumentAsync({type:['application/pdf','image/jpeg','image/png'],copyToCacheDirectory:true});if(result.canceled)return;const asset=result.assets[0];if(!alive.current||asset.size>10*1024*1024){await discardAttachment(asset.uri);if(alive.current)Alert.alert('Document trop lourd','Maximum 10 Mo.');return;}await discardAttachment(serviceForm.document_uri);setServiceForm(p=>({...p,document_uri:asset.uri,document_name:asset.name||'Justificatif.pdf'}));}catch(e){Alert.alert('Pièce jointe',errText(e));}
  };
  const attachPhoto=async()=>{
    try{const permission=await ImagePicker.requestCameraPermissionsAsync();if(!permission.granted)return Alert.alert('Autorisation requise','Autorisez la caméra pour photographier une facture.');const result=await ImagePicker.launchCameraAsync({mediaTypes:['images'],quality:.72});if(result.canceled)return;const asset=result.assets[0];if(!alive.current){await discardAttachment(asset.uri);return;}await discardAttachment(serviceForm.document_uri);setServiceForm(p=>({...p,document_uri:asset.uri,document_name:'Photo facture.jpg'}));}catch(e){Alert.alert('Caméra',errText(e));}
  };
  const saveService=()=>perform(async()=>{
    const s={...serviceForm,vehicle_id:current.id,km:safeNumber(serviceForm.km),price:safeNumber(serviceForm.price)};
    if(s.performed_at>dateISO())throw Error('Un entretien effectué ne peut pas être daté dans le futur.');
    if(!validISO(s.performed_at))throw Error('Date au format AAAA-MM-JJ requise.');
    if(!Number.isFinite(s.km)||s.km<0||!Number.isInteger(s.km))throw Error('Kilométrage invalide.');
    if(!Number.isFinite(s.price)||s.price<0)throw Error('Montant invalide.');
    if(!planInfo?.premium&&data.services.length>=20)throw Error('Offre gratuite : 20 entretiens maximum.');
    if(s.document_uri&&!planInfo?.premium)throw Error('Les justificatifs sont inclus dans Premium.');
    const created=await createService(s);
    try{if(s.document_uri)await uploadDocument(created.id,s.document_uri,s.document_name);}
    catch(e){setModal(null);await refresh();Alert.alert('Entretien enregistré','Le justificatif n’a pas été ajouté. Ouvrez cet entretien pour réessayer.');return;}
    finally{await discardAttachment(s.document_uri);setServiceForm(emptyService);}
    setModal(null);
  });
  const saveReminder=()=>perform(async()=>{
    const r={...reminderForm,vehicle_id:current.id,due_km:reminderForm.due_km?safeNumber(reminderForm.due_km):null};
    if(!r.label.trim())throw Error('Ajoute un intitulé de rappel.');
    if(!r.due_date && r.due_km==null)throw Error('Indique une date ou un kilométrage.');
    if(r.due_date && !validISO(r.due_date))throw Error('Date au format AAAA-MM-JJ requise.');
    if(r.due_km!=null && (!Number.isInteger(r.due_km)||r.due_km<0))throw Error('Kilométrage invalide.');
    if(!planInfo?.premium&&data.reminders.length>=3)throw Error('Offre gratuite : 3 rappels maximum.');
    await createReminder(r);
    setModal(null);
  });
  const removeVehicle=v=>Alert.alert('Supprimer le véhicule ?',`Cela effacera ${v.nickname} et tous ses entretiens et rappels.`,[{text:'Annuler',style:'cancel'},{text:'Supprimer',style:'destructive',onPress:()=>perform(async()=>{await deleteVehicle(v.id);setModal(null);setSelectedId(null)})}]);
  const removeService=s=>Alert.alert('Supprimer cet entretien ?',s.category,[{text:'Annuler',style:'cancel'},{text:'Supprimer',style:'destructive',onPress:()=>perform(async()=>await deleteService(s.id))}]);
  const removeReminder=r=>Alert.alert('Supprimer ce rappel ?',r.label,[{text:'Annuler',style:'cancel'},{text:'Supprimer',style:'destructive',onPress:()=>perform(async()=>{await deleteReminder(r.id)})}]);
  useEffect(()=>{
    if(tab!=='garages')return;
    let active=true;
    (async()=>{try{
      const rows=await allPartners();
      if(active){setPartners(rows.filter(g=>g.verified_partner).map(g=>({...g,distance_km:g.distance_km==null?null:Number(g.distance_km).toFixed(1)})));setPartnersError('');}
    }catch(e){if(active)setPartnersError(errText(e))}})();
    return()=>{active=false};
  },[tab]);
  // Suivi sécurisé : seule la réponse authentifiée GET /appointments est affichée.
  // Pas de mélange entre les comptes présents sur un même téléphone.
  useEffect(()=>{
    if(!cloudUser){
      setRemoteAppointments([]);setAppointmentLoadError('');setAppointmentCheckedAt(null);
      return;
    }
    let active=true, inFlight=false;
    const syncStatus=async()=>{
      if(inFlight || AppState.currentState==='background')return;
      inFlight=true;
      if(active)setAppointmentLoading(true);
      try{
        const rows=await listAppointments();
        if(!active)return;
        setRemoteAppointments(Array.isArray(rows)?rows:[]);
        setAppointmentCheckedAt(new Date());
        setAppointmentLoadError('');
      }catch(e){if(active)setAppointmentLoadError(errText(e));}
      finally{inFlight=false;if(active)setAppointmentLoading(false)}
    };
    syncStatus();
    const timer=setInterval(syncStatus,30000);
    const listener=AppState.addEventListener('change',state=>{if(state==='active')syncStatus();});
    return()=>{active=false;clearInterval(timer);listener.remove()};
  },[tab,cloudUser?.id,refresh]);
  const scanGarages=async()=>{
    setGarageBusy(true);setGarageError('');
    try{
      const perm=await Location.requestForegroundPermissionsAsync();
      if(perm.status!=='granted')throw Error('Autorise la localisation pour trouver les garages autour de toi.');
      const pos=await Location.getCurrentPositionAsync({accuracy:Location.Accuracy.Balanced});
      const coords={latitude:pos.coords.latitude,longitude:pos.coords.longitude};
      setLocation(coords);
      try {
        const results=await findGarages(coords.latitude,coords.longitude,radius);
        setGarages(results);
        if(!results.length)setGarageError('Aucun garage répertorié dans le rayon choisi.');
      } catch(e) { setGarageError(errText(e)); setGarages([]); }
      {
        try{
          const rows=await nearbyPartners(coords.latitude,coords.longitude,radius);
          setPartners(rows.filter(g=>g.verified_partner).map(g=>({...g,distance_km:Number(g.distance_km||0).toFixed(1)})));
          setPartnersError('');
        }catch(e){setPartnersError(errText(e));setPartners([])}
      }
    }catch(e){setGarageError(errText(e))}finally{setGarageBusy(false)}
  };
  const submitAppointment=()=>perform(async()=>{
    if(!cloudUser)throw Error('Connecte-toi à ton compte dans Plus pour demander un rendez-vous.');
    if(!selectedPartner)throw Error('Aucun garage choisi.');
    const f=appointmentForm;
    if(f.client_name.trim().length<2 || f.client_contact.trim().length<5)throw Error('Indique ton nom et un moyen de contact.');
    if(!validISO(f.requested_day)||daysUntil(f.requested_day)<0)throw Error('Indique une date future au format AAAA-MM-JJ.');
    if(f.requested_time&&!/^([01]\d|2[0-3]):[0-5]\d$/.test(f.requested_time))throw Error('Heure au format HH:MM, ex. 09:30.');
    const body=await sendAppointment({garage_id:selectedPartner.id,client_name:f.client_name,client_contact:f.client_contact,requested_day:f.requested_day,requested_time:f.requested_time||null,service_id:f.service_id?Number(f.service_id):null,message:f.message});
    setRemoteAppointments(prev=>[{...body,garage:{name:selectedPartner.name},service:selectedPartner.services?.find(x=>String(x.id)===String(f.service_id))||null},...prev.filter(x=>String(x.id)!==String(body.id))]);
    setModal(null);Alert.alert('Demande envoyée','Le garage doit encore accepter le rendez-vous.');
  });
  const refreshAppointmentStatus=async a=>{
    try{const rows=await listAppointments();setRemoteAppointments(rows);setAppointmentCheckedAt(new Date());setAppointmentLoadError('');const result=rows.find(x=>String(x.id)===String(a.id));if(!result)throw Error('Demande non retrouvée dans ton compte.');Alert.alert('Statut du rendez-vous',bookingLabel(result.status));}catch(e){Alert.alert('Impossible de vérifier',errText(e))}
  };
  const toggleFavorite=async(g)=>{
    const currentNote=data.garage_notes.find(n=>n.garage_key===g.key);
    await perform(async()=>await setGarageNote(g.key,!currentNote?.favorite,currentNote?.personal_note||''));
  };
  const openGarageLink=async(url)=>{try{await Linking.openURL(url)}catch(e){Alert.alert('Lien impossible à ouvrir',errText(e))}};
  const exportPDF=async()=>{
    try{
      const html=`<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{font-family:Arial,sans-serif;color:#141414;padding:24px}h1{color:#B64A00}h2{margin-top:28px;border-bottom:2px solid #ddd;padding-bottom:8px}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #ddd;padding:7px;text-align:left;font-size:12px}.muted{color:#666}</style></head><body><h1>Réparali</h1><p class="muted">Export généré le ${escapeHTML(formatDate(dateISO()))}. Informations déclarées par l'utilisateur.</p>${data.vehicles.map(v=>`<h2>${escapeHTML(v.nickname)}</h2><p>${escapeHTML(v.brand)} ${escapeHTML(v.model)} · ${escapeHTML(displayPlate(v.plate))} · ${escapeHTML(formatKm(v.current_km))}</p><table><tr><th>Date</th><th>Entretien</th><th>Kilométrage</th><th>Coût</th><th>Garage</th></tr>${data.services.filter(s=>s.vehicle_id===v.id).map(s=>`<tr><td>${escapeHTML(formatDate(s.performed_at))}</td><td>${escapeHTML(s.category)}</td><td>${escapeHTML(formatKm(s.km))}</td><td>${escapeHTML(formatMoney(s.price))}</td><td>${escapeHTML(s.provider)}</td></tr>`).join('')}</table>`).join('')}</body></html>`;
      const result=await Print.printToFileAsync({html});try{await Sharing.shareAsync(result.uri,{mimeType:'application/pdf',dialogTitle:'Exporter carnet PDF'});}finally{await FileSystem.deleteAsync(result.uri,{idempotent:true});}
    }catch(e){Alert.alert('PDF',errText(e))}
  };
  const refreshSwipe=async()=>{setRefreshing(true);try{await refresh()}catch(e){Alert.alert('Actualisation impossible',errText(e))}finally{setRefreshing(false)}};

  if(loading)return <SafeAreaView style={[S.page,{justifyContent:'center',alignItems:'center'}]}><StatusBar hidden={false} barStyle="dark-content"/><ActivityIndicator size="large" color={C.mint}/><Text style={{color:C.muted,marginTop:20}}>Ouverture du carnet…</Text></SafeAreaView>;
  if(loadError&&cloudStatus==='error')return <SafeAreaView style={[S.page,{justifyContent:'center',padding:24,gap:16}]}><StatusBar hidden={false} barStyle="dark-content"/><Text style={S.title}>Connexion indisponible</Text><Text style={S.subtitle}>Vérifiez votre connexion Internet pour accéder à votre carnet.</Text><Button title="Réessayer" onPress={()=>refresh().catch(()=>{})}/><Button secondary title="Se déconnecter" disabled={busy} onPress={onLogout}/></SafeAreaView>;
  const renderHome=()=>{
    const latest=data.services.slice(0,3);
    const firstName=cloudUser?.name?.trim()?.split(' ')[0]||'conducteur';
    const ready=data.vehicles.length>0;
    const alertText=lateCount?`${lateCount} échéance${lateCount>1?'s':''} à traiter`:'Votre carnet est à jour';
    const statusLabel=cloudStatus==='synced'?'Carnet à jour':'Connexion Internet requise';
    return <><Header subtitle="Tableau de bord" overline="RÉPARALI" right={<TouchableOpacity accessibilityRole="button" onPress={()=>setTab('account')} style={{width:48,height:48,backgroundColor:C.panelAlt,borderWidth:1,borderColor:C.line,borderRadius:17,alignItems:'center',justifyContent:'center'}}><Icon name="person-outline" color={C.mint} size={22}/></TouchableOpacity>}/>
      <RoadScroll refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refreshSwipe} tintColor={C.mint}/>} showsVerticalScrollIndicator={false} contentContainerStyle={S.content}>
        <View style={{backgroundColor:'#FFFFFF',borderWidth:1,borderColor:'#FF761E',borderRadius:28,padding:22,marginBottom:22,overflow:'hidden',minHeight:226}}>
          <View style={{position:'absolute',width:245,height:245,borderRadius:130,backgroundColor:'#FFE8CE',right:-85,top:-110,opacity:.7}}/>
          <View style={{position:'absolute',width:165,height:165,borderRadius:90,borderWidth:1,borderColor:'#FF761E',right:-15,top:-29,opacity:.4}}/>
          <View style={{flexDirection:'row',alignItems:'center',gap:7}}><View style={{width:6,height:6,borderRadius:4,backgroundColor:C.accent}}/><Text style={{color:'#9E4100',fontSize:10,letterSpacing:2,fontWeight:'900'}}>VOTRE GARAGE PERSONNEL</Text></View>
          <Text style={{fontSize:27,lineHeight:34,fontWeight:'900',color:C.text,marginTop:13,letterSpacing:-.7}}>{ready?`Bienvenue, ${firstName}.`:'Bienvenue dans votre carnet.'}</Text>
          <Text style={{color:'#64554B',fontSize:13,lineHeight:20,marginTop:8,maxWidth:'82%'}}>{ready?'Suivez vos véhicules, vos interventions et chaque échéance en toute simplicité.':'Un espace unique pour votre voiture, vos entretiens et vos documents.'}</Text>
          <View style={{flexDirection:'row',gap:10,marginTop:20,alignItems:'center'}}>
            <TouchableOpacity accessibilityRole="button" onPress={()=>ready?showService():showVehicle()} style={{backgroundColor:C.accent,paddingHorizontal:17,paddingVertical:11,borderRadius:13,flexDirection:'row',gap:8,alignItems:'center'}}><Icon name={ready?'add':'car-sport-outline'} color={C.dark} size={17}/><Text style={{color:C.dark,fontWeight:'900',fontSize:12}}>{ready?'Nouvel entretien':'Ajouter un véhicule'}</Text></TouchableOpacity>
            <TouchableOpacity accessibilityRole="button" onPress={()=>setTab('vehicles')} style={{padding:10}}><Text style={{color:'#9E4100',fontWeight:'800',fontSize:12}}>Mon parc  →</Text></TouchableOpacity>
          </View>
          <View style={{position:'absolute',right:17,bottom:23,opacity:.14}} pointerEvents="none"><Icon name="car-sport" size={95} color={C.text}/></View>
        </View>
        <TouchableOpacity accessibilityRole="button" onPress={()=>setTab('account')} style={{backgroundColor:C.panel,borderRadius:16,borderWidth:1,borderColor:C.lineSoft,flexDirection:'row',alignItems:'center',paddingHorizontal:14,paddingVertical:12,marginBottom:21,gap:10}}>
          <CircleIcon name={cloudStatus==='synced'?'cloud-done-outline':cloudStatus==='conflict'?'warning-outline':'refresh-outline'} color={cloudStatus==='conflict'?C.red:cloudStatus==='synced'?C.mint:C.blue} size={36}/>
          <View style={{flex:1}}><Text style={{fontSize:12,fontWeight:'900',color:C.text}}>{statusLabel}</Text><Text style={{fontSize:11,marginTop:3,color:C.muted}}>{cloudUser?'Vos informations sont enregistrées dans votre compte.':'Retrouvez votre carnet sur tous vos appareils.'}</Text></View><Icon name="chevron-forward" color={C.muted} size={17}/>
        </TouchableOpacity>
        {cloudUser?<Section title="Mes rendez-vous" action="Tout voir" onPress={()=>setTab('account')}>
          {remoteAppointments.length>0?remoteAppointments.slice(0,2).map(a=><BookingTile key={a.id} booking={a} onRefresh={()=>refreshAppointmentStatus(a)}/>):
          <TouchableOpacity onPress={()=>setTab('garages')} style={[S.card,{flexDirection:'row',alignItems:'center',gap:12,padding:16}]}><CircleIcon name="calendar-outline"/><View style={{flex:1}}><Text style={{color:C.text,fontWeight:'900'}}>Aucune demande enregistrée</Text><Text style={{color:C.muted,fontSize:11,marginTop:4}}>Choisissez un garage partenaire pour prendre rendez-vous.</Text></View><Icon name="chevron-forward" color={C.muted}/></TouchableOpacity>}
        </Section>:null}
        <View style={{flexDirection:'row',alignItems:'center',justifyContent:'space-between',marginBottom:12}}><Text style={S.heading}>Vue d'ensemble</Text><Tag label={`${data.vehicles.length} véhicule${data.vehicles.length>1?'s':''}`} tone="gray"/></View>
        <View style={{flexDirection:'row',flexWrap:'wrap',marginRight:-10}}>
          <Stat icon="car-sport-outline" label="Véhicules suivis" value={data.vehicles.length}/>
          <Stat icon="shield-checkmark-outline" label="Entretiens réalisés" value={data.services.length} accent={C.blue}/>
          <Stat icon="receipt-outline" label="Dépenses totales" value={formatMoney(overallCost)} accent={C.orange}/>
          <Stat icon="calendar-outline" label="Sur 12 mois" value={formatMoney(recentCost)} accent={C.yellow}/>
        </View>
        <View style={{backgroundColor:lateCount?'#FCE8E4':'#FFF1D8',borderColor:lateCount?'#B42318':'#FF761E',borderWidth:1,borderRadius:19,padding:16,marginTop:2,flexDirection:'row',alignItems:'center',gap:12}}>
          <CircleIcon name={lateCount?'alert-circle-outline':'checkmark-circle-outline'} color={lateCount?C.orange:C.mint}/>
          <View style={{flex:1}}><Text style={{color:C.text,fontWeight:'900',fontSize:13}}>{alertText}</Text><Text style={{color:C.subtle,fontSize:11,marginTop:4}}>{openReminders.length?`${openReminders.length} rappel(s) actif(s)`:'Ajoutez vos échéances pour les suivre ici'}</Text></View>
          <TouchableOpacity onPress={()=>setModal('all-reminders')} accessibilityLabel="Voir les rappels"><Icon name="arrow-forward" color={C.text}/></TouchableOpacity>
        </View>
        <Button title="Dépannage à proximité" icon="call-outline" onPress={()=>setModal('assistance')}/><Section title="Actions rapides"><View style={{flexDirection:'row',flexWrap:'wrap',gap:10}}>
          {[
            {icon:'car-sport-outline',label:'Véhicule',onPress:()=>showVehicle()},
            {icon:'construct-outline',label:'Entretien',onPress:showService},
            {icon:'notifications-outline',label:'Rappel',onPress:showReminder},
            {icon:'location-outline',label:'Garages',onPress:()=>setTab('garages')}
          ].map(x=><TouchableOpacity key={x.label} accessibilityRole="button" onPress={x.onPress} style={{width:'48%',flexGrow:1,flexDirection:'row',alignItems:'center',gap:10,padding:14,borderRadius:17,borderWidth:1,borderColor:C.line,backgroundColor:C.panelAlt}}><CircleIcon name={x.icon} size={37}/><Text style={{color:C.text,fontSize:12,fontWeight:'900'}}>{x.label}</Text></TouchableOpacity>)}
        </View></Section>
        <Section title="Mes véhicules" action="Tout voir" onPress={()=>setTab('vehicles')}>
          {ready?data.vehicles.slice(0,2).map(v=><VehicleTile key={v.id} v={v} onPress={()=>{setSelectedId(v.id);setTab('vehicles')}}/>):<><Empty icon="car-outline" title="Votre premier véhicule" description="Commencez votre carnet en enregistrant votre voiture."/><Button title="Ajouter mon véhicule" icon="add" style={{marginTop:12}} onPress={()=>showVehicle()}/></>}
        </Section>
        <Section title="Échéances à venir" action="Voir les rappels" onPress={()=>setModal('all-reminders')}>
          {openReminders.length?openReminders.slice(0,2).map(r=><ReminderTile key={r.id} r={r} v={data.vehicles.find(v=>v.id===r.vehicle_id)} onToggle={()=>perform(async()=>await completeReminder(r.id))} onDelete={()=>removeReminder(r)}/>):<Empty icon="calendar-clear-outline" title="Aucun rappel en attente" description="Ajoutez les dates et kilométrages de votre plan d'entretien."/>}
        </Section>
        <Section title="Activité récente" action="Historique" onPress={()=>setTab('services')}>
          {latest.length?latest.map(s=>serviceRow(s,true)):<Empty icon="time-outline" title="Aucun entretien enregistré" description="Les dernières interventions et factures apparaîtront ici."/>}
        </Section>
      </RoadScroll></>;
  };
  const serviceRow=(s,showVehicleName=false)=><TouchableOpacity accessibilityRole="button" key={s.id} onPress={()=>{setSelectedId(s.vehicle_id);setModal('service-detail');setServiceForm({...s})}} style={[S.card,{marginBottom:11,flexDirection:'row',alignItems:'center',gap:13,padding:15}]}>
    <View style={{alignItems:'center',gap:5}}><CircleIcon name="construct-outline" size={46} color={C.orange}/><View style={{width:2,height:13,borderRadius:2,backgroundColor:'#54422F'}}/></View>
    <View style={{flex:1}}><Text style={{color:C.text,fontWeight:'900',fontSize:14}}>{s.category}</Text><Text style={{color:C.muted,fontSize:11,marginTop:6}}>{formatDate(s.performed_at)}  ·  {formatKm(s.km)}</Text>{showVehicleName&&<Text style={{color:C.mint,fontSize:11,fontWeight:'700',marginTop:5}}>{data.vehicles.find(v=>v.id===s.vehicle_id)?.nickname||'Véhicule'}</Text>}</View>
    <View style={{alignItems:'flex-end',gap:8}}><Text style={{color:C.text,fontSize:14,fontWeight:'900'}}>{formatMoney(s.price)}</Text><Icon name="chevron-forward" color={C.muted} size={16}/></View>
  </TouchableOpacity>;
  const renderVehicles=()=>{
    if(!current)return <><Header subtitle="Mon parc" action onAction={()=>showVehicle()}/><RoadScroll contentContainerStyle={S.content}><Empty icon="car-sport-outline" title="Aucun véhicule" description="Ajoute ton premier véhicule pour construire ton carnet d'entretien."/><Button icon="add" title="Ajouter un véhicule" onPress={()=>showVehicle()} style={{marginTop:18}}/></RoadScroll></>;
    return <><Header subtitle="Mes véhicules" action onAction={()=>showVehicle()}/><RoadScroll contentContainerStyle={S.content}>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{marginBottom:16}} contentContainerStyle={{gap:9}}>{data.vehicles.map(v=><TouchableOpacity key={v.id} onPress={()=>setSelectedId(v.id)} style={{backgroundColor:selectedId===v.id?C.accent:C.panel,borderRadius:12,paddingVertical:11,paddingHorizontal:16}}><Text style={{fontSize:12,fontWeight:'800',color:selectedId===v.id?C.dark:C.muted}}>{v.nickname}</Text></TouchableOpacity>)}</ScrollView>
      <View style={[S.card,{padding:21,backgroundColor:'#FFFFFF',borderColor:'#FF761E',overflow:'hidden'}]}><View pointerEvents="none" style={{position:'absolute',width:225,height:225,borderRadius:120,backgroundColor:'#FFE8CE',right:-90,top:-70,opacity:.7}}/><View style={[S.row,{justifyContent:'space-between'}]}><CircleIcon name="car-sport" color={C.mint}/><AutoPlate plate={current.plate}/></View><Text style={{color:C.text,fontSize:25,fontWeight:'900',marginTop:14}}>{current.nickname}</Text><Text style={{color:C.muted,fontSize:13,marginTop:5}}>{current.brand} {current.model} {current.version} {current.year?`· ${current.year}`:''}</Text><View style={[S.row,{marginTop:20,justifyContent:'space-between'}]}><View><Text style={{color:C.muted,fontSize:11}}>KILOMÉTRAGE</Text><Text style={{color:C.mint,fontSize:23,fontWeight:'900',marginTop:4}}>{formatKm(current.current_km)}</Text></View><Tag label={current.fuel||'Non défini'}/></View><View style={[S.row,{gap:9,marginTop:18}]}><Button title="Modifier" icon="create-outline" secondary onPress={()=>showVehicle(current)} style={{flex:1}}/><Button title="Ajouter entretien" icon="add" onPress={showService} style={{flex:1}}/></View></View>
      <Section title="Programme d’entretien" action="+ Ajouter" onPress={()=>{setProgramForm({category:'Vidange',interval_months:'',interval_km:'',catalog_id:null});setModal('maintenance-plan');}}>
      <Text style={{color:C.muted,marginBottom:10}}>Les échéances sont recalculées après chaque entretien enregistré. Les alertes utilisent votre dernier kilométrage renseigné.</Text>
      <Button secondary title="Appliquer les préconisations disponibles" onPress={()=>perform(async()=>{const result=await api.call(`/vehicles/${current.id}/maintenance-plans/apply-catalog`,{method:'POST'});setMaintenanceProgram(result);Alert.alert('Programme d’entretien',`${result.added} préconisation(s) ajoutée(s).`);})}/>{maintenanceProgram.plans.map(p=><View key={p.id} style={[S.card,{gap:8,marginBottom:8}]}><Text style={{color:C.text,fontWeight:'900'}}>{p.category}</Text><Text style={{color:C.muted}}>{p.interval_months?`${p.interval_months} mois `:''}{p.interval_km?`· ${formatKm(p.interval_km)}`:''}</Text><Text style={{color:p.status==='overdue'||p.status==='due'?C.orange:C.mint}}>{{unknown:'Dernier entretien à renseigner',review:'Programme à reconfirmer',overdue:'Échéance dépassée',due:'Échéance atteinte',soon:'À prévoir rapidement',upcoming:'À anticiper',ok:'À jour'}[p.status]}{p.due_date?` · ${formatDate(p.due_date)}`:''}{p.due_km?` · ${formatKm(p.due_km)}`:''}</Text><Text style={{color:C.muted,fontSize:11}}>{p.source}</Text><Button secondary title="Modifier" onPress={()=>{setProgramForm({category:p.category,interval_months:String(p.interval_months||''),interval_km:String(p.interval_km||''),catalog_id:null});setModal('maintenance-plan');}}/><Button secondary title="Supprimer" onPress={()=>Alert.alert('Supprimer le programme ?',p.category,[{text:'Annuler'},{text:'Supprimer',style:'destructive',onPress:()=>perform(()=>api.call(`/vehicles/${current.id}/maintenance-plans/${p.id}`,{method:'DELETE'}))}])}/></View>)}
      {!maintenanceProgram.plans.length?<Text style={{color:C.muted}}>Ajoutez les intervalles de votre carnet constructeur ou choisissez une préconisation disponible.</Text>:null}</Section>
      <Section title="Gestion"><Button title="Supprimer ce véhicule" icon="trash-outline" secondary onPress={()=>removeVehicle(current)}/></Section>
      <Section title="Rappels d'entretien" action="+ Rappel" onPress={showReminder}>{currentReminders.length?currentReminders.map(r=><ReminderTile key={r.id} r={r} v={current} onToggle={()=>perform(async()=>{await completeReminder(r.id,r.done?0:1);})} onDelete={()=>removeReminder(r)}/>):<Empty icon="notifications-outline" title="Aucun rappel" description="Ajoute tes propres échéances constructeur en date ou en kilomètres."/>}</Section>
      <Section title="Historique" action="+ Entretien" onPress={showService}>{currentServices.length?currentServices.map(s=>serviceRow(s)):<Empty icon="clipboard-outline" title="Aucun entretien" description="Chaque intervention pourra conserver sa date, son kilométrage, son prix et sa facture."/>}</Section>
    </RoadScroll></>;
  };
  const renderServices=()=>{
    const selected=data.services.filter(s=>(!filter||[s.category,s.provider,s.note,data.vehicles.find(v=>v.id===s.vehicle_id)?.nickname].some(x=>String(x||'').toLowerCase().includes(filter.toLowerCase())))&&(serviceFilter==='Tous'||s.category===serviceFilter));
    return <><Header subtitle="Historique" action onAction={showService}/><RoadScroll contentContainerStyle={S.content}><Text style={{color:C.muted,marginBottom:18,lineHeight:20}}>Retrouvez toutes vos interventions, vos dépenses et vos justificatifs en un seul endroit.</Text><Field label="Rechercher" value={filter} onChangeText={setFilter} placeholder="Vidange, garage, véhicule…"/><ScrollView horizontal showsHorizontalScrollIndicator={false} style={{marginBottom:16}} contentContainerStyle={{gap:8}}>{['Tous',...CATEGORIES].map(c=><TouchableOpacity onPress={()=>setServiceFilter(c)} key={c} style={{backgroundColor:serviceFilter===c?C.accent:C.panel,paddingVertical:9,paddingHorizontal:13,borderRadius:10}}><Text style={{color:serviceFilter===c?C.dark:C.muted,fontSize:12,fontWeight:'700'}}>{c}</Text></TouchableOpacity>)}</ScrollView><View style={[S.card,{marginBottom:18,backgroundColor:'#FFFFFF',borderColor:'#FF761E',overflow:'hidden'}]}><View pointerEvents="none" style={{position:'absolute',width:140,height:140,backgroundColor:'#FFE8CE',borderRadius:80,right:-30,top:-55}}/><View style={{flexDirection:'row',justifyContent:'space-between',alignItems:'center'}}><Text style={{color:'#9E4100',fontSize:10,letterSpacing:1.6,fontWeight:'900'}}>DÉPENSES SÉLECTIONNÉES</Text><Icon name="wallet-outline" color={C.mint} size={23}/></View><Text style={{fontSize:31,fontWeight:'900',color:C.text,marginTop:9}}>{formatMoney(selected.reduce((a,b)=>a+Number(b.price||0),0))}</Text><Text style={{color:'#64554B',fontSize:12,marginTop:7}}>{selected.length} intervention(s) enregistrée(s)</Text></View>{selected.length?selected.map(s=>serviceRow(s,true)):<Empty icon="document-text-outline" title="Aucun résultat" description="Enregistre un entretien ou modifie ta recherche."/>}<Button title="Exporter l'historique PDF" icon="document-outline" secondary style={{marginTop:16}} onPress={exportPDF}/></RoadScroll></>;
  };
  const renderGarages=()=>{
    return <><Header subtitle="Garages proches"/><RoadScroll contentContainerStyle={S.content}><View style={[S.card,{marginBottom:13,backgroundColor:'#FFFFFF',borderColor:'#FF761E'}]}><View style={{flexDirection:'row',gap:11,alignItems:'center'}}><CircleIcon name="navigate-circle-outline" color={C.mint}/><View style={{flex:1}}><Text style={{color:C.text,fontSize:16,fontWeight:'900'}}>Trouver un professionnel</Text><Text style={{color:C.muted,fontSize:11,marginTop:5}}>Garages référencés et partenaires Réparali</Text></View></View><Text style={{color:C.subtle,fontSize:12,lineHeight:19,marginTop:13}}>Active la localisation pour consulter les garages proches et leurs coordonnées. Les partenaires validés peuvent recevoir tes demandes de rendez-vous.</Text><View style={{flexDirection:'row',gap:8,marginVertical:15}}>{[5000,10000,20000].map(x=><TouchableOpacity key={x} onPress={()=>setRadius(x)} style={{backgroundColor:radius===x?C.accent:C.white,paddingHorizontal:14,paddingVertical:8,borderRadius:10}}><Text style={{color:radius===x?C.dark:C.muted,fontSize:12,fontWeight:'800'}}>{x/1000} km</Text></TouchableOpacity>)}</View><Button title={garageBusy?'Recherche en cours…':'Localiser les garages'} disabled={garageBusy} icon="locate-outline" onPress={scanGarages}/></View>
      <GoogleGarages radius={radius}/>
      {garageError?<View style={[S.card,{marginBottom:12,borderColor:C.orange}]}><Text style={{color:C.orange,fontSize:12,lineHeight:19}}>{garageError}</Text></View>:null}
      {location && garages.length>0 && !garageListOnly ? <GarageMap position={location} radius={radius} garages={garages} onSelect={setChosenGarage}/>:null}
      {partners.length>0?<Section title="Garages partenaires" >{partners.map(g=><View key={g.id} style={[S.card,{marginBottom:10,gap:9}]}><Tag tone="green" label="Partenaire validé"/><Text style={{color:C.text,fontWeight:'800',fontSize:16}}>{g.name}</Text><Text style={{color:C.muted,fontSize:12}}>{g.address||g.city||'Adresse à confirmer'}{g.distance_km!=null?` · ${g.distance_km} km`:''}</Text><Button title="Demander un rendez-vous" icon="calendar-outline" onPress={()=>{setSelectedPartner(g);setAppointmentForm({client_name:'',client_contact:'',requested_day:dateISO(),requested_time:'09:00',service_id:'',message:''});setModal('appointment')}}/>{g.public_url?<Button title="Voir le site du garage" secondary icon="globe-outline" onPress={()=>openGarageLink(g.public_url)}/>:null}</View>)}</Section>:null}
      {partnersError?<Text style={{color:C.orange,fontSize:12,marginBottom:10}}>Partenaires : {partnersError}</Text>:null}
      {garages.length>0?<><View style={[S.row,{justifyContent:'space-between',marginVertical:11}]}><Text style={S.heading}>{garages.length} garage(s)</Text><TouchableOpacity onPress={()=>setGarageListOnly(v=>!v)}><Text style={{color:C.mint,fontSize:12,fontWeight:'800'}}>{garageListOnly?'Afficher carte':'Masquer carte'}</Text></TouchableOpacity></View>{garages.map(g=><TouchableOpacity key={g.key} onPress={()=>setChosenGarage(g)} style={[S.card,{marginBottom:10,flexDirection:'row',gap:12,alignItems:'center'}]}><CircleIcon name="build" color={C.blue}/><View style={{flex:1}}><Text style={{color:C.text,fontWeight:'800'}}>{g.name}</Text><Text style={{color:C.muted,fontSize:12,marginTop:5}}>{g.street||g.city||'Adresse non renseignée'}</Text><Text style={{color:C.mint,fontWeight:'700',fontSize:12,marginTop:5}}>{g.distance.toFixed(1)} km · OpenStreetMap</Text></View><Icon name={data.garage_notes.find(n=>n.garage_key===g.key)?.favorite?'heart':'chevron-forward'} color={C.orange}/></TouchableOpacity>)}</>:<Empty icon="map-outline" title="Trouve un garage" description="Appuie sur « Localiser les garages » pour consulter les établissements réellement répertoriés près de toi."/>}
      <Text style={{color:C.muted,fontSize:11,lineHeight:17,marginTop:12}}>© contributeurs OpenStreetMap · Les horaires, prix, disponibilités et partenariats ne sont pas garantis. Vérifie directement auprès du professionnel.</Text>
    </RoadScroll></>;
  };
  const renderAccount=()=>{
    return <><Header subtitle="Mon compte"/><RoadScroll showsVerticalScrollIndicator={false} contentContainerStyle={S.content}>
      <View style={{backgroundColor:'#FFFFFF',borderRadius:25,padding:21,borderWidth:1,borderColor:'#FF761E',marginBottom:16,overflow:'hidden'}}><View style={{position:'absolute',width:150,height:150,backgroundColor:'#FFE8CE',borderRadius:75,top:-65,right:-40,opacity:.65}}/><View style={{flexDirection:'row',alignItems:'center',gap:15}}><View style={{backgroundColor:'#FF761E',borderRadius:20,width:60,height:60,alignItems:'center',justifyContent:'center'}}><Icon name="person-outline" color={C.text} size={30}/></View><View style={{flex:1}}><Text style={{fontSize:10,fontWeight:'900',letterSpacing:2,color:'#9E4100'}}>ESPACE PERSONNEL</Text><Text style={{fontSize:20,fontWeight:'900',color:C.text,marginTop:6}} numberOfLines={1}>{cloudUser?.name||'Bienvenue à bord'}</Text><Text style={{fontSize:11,color:'#64554B',marginTop:4}} numberOfLines={1}>{cloudUser?.email||'Votre compte Réparali'}</Text></View></View></View>
      <Section title="Alertes par e-mail"><View style={[S.card,{gap:10}]}><Text style={{color:C.text}}>Recevez les rappels de vos entretiens à venir ou dépassés.</Text><Button secondary disabled={maintenanceEmails===null||busy} title={maintenanceEmails?'Désactiver les alertes':'Activer les alertes'} onPress={()=>perform(async()=>{const r=await api.call('/maintenance-emails',{method:'PUT',payload:{enabled:!maintenanceEmails}});setMaintenanceEmails(r.enabled);})}/></View></Section><Section title="Mon abonnement"><View style={[S.card,{gap:12}]}><Text style={{color:C.text,fontWeight:'900'}}>Offre {planInfo?.tier==='trial'?'Essai Premium':planInfo?.premium?'Premium':'Gratuite'}</Text><Text style={{color:C.muted}}>{planInfo?.premium?'Accès aux avantages Premium.':'1 véhicule, 20 entretiens et 3 rappels.'}</Text><Button secondary title="Actualiser mon abonnement" onPress={async()=>{try{setPlanInfo(await getPlan())}catch(e){Alert.alert('Action impossible',errText(e))}}}/><Button secondary title="Se déconnecter" icon="log-out-outline" disabled={busy} onPress={onLogout}/></View></Section>
      <Section title="Documents"><Button secondary title="Exporter le carnet PDF" icon="document-text-outline" onPress={exportPDF}/></Section>
      <Section title="Mes demandes de rendez-vous" action="Trouver un garage" onPress={()=>setTab('garages')}>
        {!cloudUser?<Empty icon="lock-closed-outline" title="Compte requis" description="Connectez-vous à votre compte Réparali pour suivre vos rendez-vous."/>:
          <>
            <View style={[S.card,{marginBottom:12,padding:14,flexDirection:'row',alignItems:'center',gap:10}]}>
              <Icon name="sync-circle-outline" color={appointmentLoadError?C.orange:C.mint} size={24}/>
              <View style={{flex:1}}><Text style={{color:C.text,fontWeight:'800',fontSize:12}}>{appointmentLoading?'Actualisation en cours…':appointmentLoadError?'Suivi temporairement indisponible':'Statuts à jour'}</Text><Text style={{color:C.muted,fontSize:11,marginTop:4}}>{appointmentCheckedAt?'Dernière vérification : '+appointmentCheckedAt.toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'}):'Actualisation automatique.'}</Text></View>
              <TouchableOpacity onPress={async()=>{try{const rows=await listAppointments();setRemoteAppointments(rows);setAppointmentCheckedAt(new Date());setAppointmentLoadError('')}catch(e){setAppointmentLoadError(errText(e))}}} accessibilityLabel="Actualiser tous les rendez-vous"><Icon name="refresh-outline" color={C.mint} size={21}/></TouchableOpacity>
            </View>
            {appointmentLoadError?<Text style={{color:C.orange,fontSize:12,marginBottom:12}}>{appointmentLoadError}</Text>:null}
            {remoteAppointments.length?remoteAppointments.map(a=><BookingTile key={a.id} booking={a} onRefresh={()=>refreshAppointmentStatus(a)}/>):<Empty icon="calendar-outline" title="Pas encore de rendez-vous" description="Les demandes effectuées auprès de vos garages partenaires apparaîtront ici."/>}
          </>}
      </Section>
      <Section title="Assistance"><Button title="Dépannage à proximité" icon="call-outline" onPress={()=>setModal('assistance')}/></Section><Section title="Confidentialité & RGPD"><View style={[S.card,{gap:10}]}>
        <Text style={{color:C.text,fontWeight:'900',fontSize:16}}>Vos données vous appartiennent</Text>
        <Text style={{color:C.muted,fontSize:12,lineHeight:19}}>Consultez notre politique de confidentialité, exportez vos données ou demandez leur effacement depuis le site sécurisé Réparali.</Text>
        <Button secondary title="Confidentialité et mes données" icon="shield-checkmark-outline" onPress={()=>{
          const api=process.env.EXPO_PUBLIC_API_URL||'';
          const site=api.replace(/\/api\/v1\/?$/, '');
          if(!/^https?:\/\//i.test(site)){Alert.alert('Réparali','Service temporairement indisponible.');return;}
          Linking.openURL(site+'/reparali/confidentialite').catch(e=>Alert.alert('Lien indisponible','Réessayez ultérieurement.'));
        }}/>
      </View></Section>
      <Section title="À propos"><Text style={{color:C.muted,fontSize:12,lineHeight:21}}>Réparali · Version 7.0.4. Les repères d'entretien saisis ne remplacent jamais le carnet constructeur ni le diagnostic d'un professionnel.</Text></Section>
    </RoadScroll></>;
  };
  return <SafeAreaView style={S.page}><StatusBar hidden={false} barStyle="dark-content" backgroundColor={C.bg}/>
    <View style={{flex:1}}>{tab==='home'?renderHome():tab==='vehicles'?renderVehicles():tab==='services'?renderServices():tab==='garages'?renderGarages():renderAccount()}</View>
    {!keyboard&&<View style={{flexDirection:'row',justifyContent:'space-around',backgroundColor:'#FED698',borderTopWidth:1,borderTopColor:C.line,paddingTop:10,paddingBottom:Platform.OS==='android'?14:9,paddingHorizontal:6}}>{MAIN_TABS.map(t=><TouchableOpacity accessibilityLabel={t.label} accessibilityRole="tab" accessibilityState={{selected:tab===t.id}} key={t.id} onPress={()=>setTab(t.id)} style={{alignItems:'center',justifyContent:'center',width:'19%',gap:5}}><View style={{paddingHorizontal:16,paddingVertical:7,borderRadius:13,backgroundColor:tab===t.id?'#FFDBA8':'transparent'}}><Icon name={t.icon} size={22} color={tab===t.id?C.mint:C.muted}/></View><Text style={{color:tab===t.id?C.mint:C.muted,fontSize:10,fontWeight:tab===t.id?'900':'700'}}>{t.label}</Text></TouchableOpacity>)}</View>}
    <FormModal visible={modal==='assistance'} title="Assistance automobile" onClose={()=>setModal(null)}><Assistance/></FormModal>
    <FormModal visible={modal==='vehicle'} title={editingVehicleId?'Modifier le véhicule':'Ajouter un véhicule'} onClose={()=>setModal(null)}>
      <View style={[S.card,{marginBottom:18,backgroundColor:C.panelAlt}]}><Text style={{color:C.muted,fontSize:12,marginBottom:8}}>PLAQUE D'IMMATRICULATION</Text><AutoPlate plate={vehicleForm.plate}/></View>
      <Field label="Immatriculation (facultatif)" value={vehicleForm.plate} onChangeText={v=>setVehicleField('plate',v.toUpperCase())} autoCapitalize="characters" placeholder="AB-123-CD" maxLength={15}/>
      <Button title={lookupBusy?'Recherche…':'Rechercher par plaque'} icon="search" secondary disabled={lookupBusy} onPress={lookupPlate} style={{marginBottom:17}}/>
      <Text style={{color:C.muted,fontSize:11,lineHeight:18,marginBottom:18}}>Sans fournisseur habilité, la recherche porte uniquement sur tes véhicules enregistrés. Les informations doivent être saisies manuellement.</Text>
      <Field label="Surnom du véhicule" value={vehicleForm.nickname} onChangeText={v=>setVehicleField('nickname',v)} placeholder="Ma voiture"/>
      <BrandPicker value={vehicleForm.brand} onChange={brand=>{setVehicleForm(p=>({...p,brand,model:'',version:'',year:'',fuel:''}));setVehicleSuggestions([]);}}/><Field label="Marque *" value={vehicleForm.brand} onChangeText={v=>setVehicleField('brand',v)} placeholder="Peugeot, Fiat, Toyota…"/>
      <Field label="Modèle *" value={vehicleForm.model} onChangeText={v=>setVehicleField('model',v)} placeholder="208, Grande Punto…"/>
      <Button secondary title="Rechercher dans le catalogue" disabled={!vehicleForm.brand.trim()||lookupBusy} onPress={async()=>{try{const rows=await api.call(`/vehicle-suggestions?brand=${encodeURIComponent(vehicleForm.brand)}&model=${encodeURIComponent(vehicleForm.model)}`);setVehicleSuggestions(rows);if(!rows.length)Alert.alert('Aucune fiche correspondante','Vous pouvez compléter manuellement.');}catch{Alert.alert('Recherche indisponible');}}}/>
      {vehicleSuggestions.length>0?<><Text style={S.label}>Choisir un modèle du catalogue</Text><PickChips items={[...new Set(vehicleSuggestions.map(v=>v.model))]} value={vehicleForm.model} onChange={model=>setVehicleForm(p=>({...p,model,version:'',year:'',fuel:''}))}/></>:null}{vehicleSuggestions.filter(v=>!vehicleForm.model||v.model===vehicleForm.model).map((v,i)=><Button key={i} secondary title={`${v.brand} ${v.model} ${v.version} (${v.year})`} onPress={()=>{setVehicleForm(p=>({...p,...v,year:String(v.year)}));setVehicleSuggestions([]);}}/>)}
      <Field label="Finition / motorisation" value={vehicleForm.version} onChangeText={v=>setVehicleField('version',v)} placeholder="1.9 JTD 130 ch"/>
      <Field label="Année" value={vehicleForm.year} onChangeText={v=>setVehicleField('year',v)} placeholder="2009" keyboardType="number-pad"/>
      <Text style={S.label}>Carburant</Text><PickChips items={FUEL} value={vehicleForm.fuel} onChange={v=>setVehicleField('fuel',v)}/>
      <Field label="Kilométrage actuel" value={vehicleForm.current_km} onChangeText={v=>setVehicleField('current_km',v)} placeholder="120000" keyboardType="number-pad"/>
      <Field label="VIN (facultatif)" value={vehicleForm.vin} onChangeText={v=>setVehicleField('vin',v.toUpperCase())} placeholder="Numéro de châssis" autoCapitalize="characters" maxLength={17}/>
      <Field label="Première mise en circulation (AAAA-MM-JJ)" value={vehicleForm.first_registered_at} onChangeText={v=>setVehicleField('first_registered_at',v)} placeholder="2009-06-01"/>
      <Field label="Date d'achat (AAAA-MM-JJ)" value={vehicleForm.purchased_at} onChangeText={v=>setVehicleField('purchased_at',v)} placeholder="2026-11-22"/>
      <Button title={busy?'Enregistrement…':editingVehicleId?'Enregistrer les modifications':'Ajouter au carnet'} onPress={saveVehicle} disabled={busy} icon="checkmark-circle-outline"/>
    </FormModal>
    <FormModal visible={modal==='service'} title="Nouvel entretien" onClose={async()=>{if(busy)return;await discardAttachment(serviceForm.document_uri);setServiceForm(emptyService);setModal(null)}}>
      <Text style={{color:C.muted,marginBottom:15}}>Véhicule : <Text style={{color:C.text,fontWeight:'800'}}>{current?.nickname}</Text></Text>
      <Text style={S.label}>Type d'intervention</Text><PickChips items={CATEGORIES} value={serviceForm.category} onChange={v=>setServiceField('category',v)}/>
      <Field label="Date (AAAA-MM-JJ) *" value={serviceForm.performed_at} onChangeText={v=>setServiceField('performed_at',v)} placeholder="2026-11-22"/>
      <Field label="Kilométrage au moment de l'entretien *" value={serviceForm.km} onChangeText={v=>setServiceField('km',v)} keyboardType="number-pad" placeholder="145000"/>
      <Field label="Coût (€)" value={serviceForm.price} onChangeText={v=>setServiceField('price',v.replace(',','.'))} keyboardType="decimal-pad" placeholder="89.90"/>
      <Field label="Garage ou intervenant" value={serviceForm.provider} onChangeText={v=>setServiceField('provider',v)} placeholder="Garage du centre / moi-même"/>
      <Field label="Notes" value={serviceForm.note} onChangeText={v=>setServiceField('note',v)} multiline placeholder="Pièces changées, huile utilisée, observations…"/>
      <Text style={S.label}>Justificatif</Text><View style={{flexDirection:'row',gap:9,marginBottom:12}}><Button title="Ajouter PDF" onPress={attachDocument} icon="attach" secondary style={{flex:1}}/><Button title="Photo" onPress={attachPhoto} icon="camera-outline" secondary style={{flex:1}}/></View>
      {serviceForm.document_name?<Text style={{color:C.mint,marginBottom:14,fontSize:12}}>✓ {serviceForm.document_name}</Text>:null}
      <Button title={busy?'Enregistrement…':'Enregistrer l’entretien'} onPress={saveService} disabled={busy} icon="checkmark-circle-outline"/>
    </FormModal>
    <FormModal visible={modal==='maintenance-plan'} title="Programme d’entretien" onClose={()=>setModal(null)}>
      <Text style={{color:C.muted,lineHeight:20,marginBottom:15}}>Confirmez les intervalles du carnet constructeur. Sans dernier entretien enregistré, aucune échéance n’est estimée.</Text>
      <Text style={S.label}>Type d’entretien</Text><PickChips items={CATEGORIES} value={programForm.category} onChange={category=>setProgramForm({category,interval_months:'',interval_km:'',catalog_id:null})}/>
      {maintenanceProgram.catalog.filter(c=>c.category===programForm.category).map(c=><View key={c.id} style={[S.card,{gap:8,marginBottom:10}]}><Text style={{color:C.text}}>{c.source}</Text><Button secondary title={`Utiliser : ${c.interval_months||'—'} mois / ${c.interval_km||'—'} km`} onPress={()=>setProgramForm(p=>({...p,catalog_id:c.id,interval_months:String(c.interval_months||''),interval_km:String(c.interval_km||'')}))}/></View>)}
      <Field label="Intervalle en mois" keyboardType="number-pad" value={programForm.interval_months} onChangeText={interval_months=>setProgramForm(p=>({...p,interval_months,catalog_id:null}))}/>
      <Field label="Intervalle en kilomètres" keyboardType="number-pad" value={programForm.interval_km} onChangeText={interval_km=>setProgramForm(p=>({...p,interval_km,catalog_id:null}))}/>
      <Text style={{color:C.muted,marginBottom:12}}>{programForm.catalog_id?'Préconisation sélectionnée. Vérifiez qu’elle correspond à votre utilisation.':'Intervalle personnalisé : vérifiez le carnet constructeur. Aucun intervalle universel n’est garanti.'}</Text>
      <Button title="Confirmer le programme" disabled={busy} onPress={()=>perform(async()=>{if(!programForm.interval_months&&!programForm.interval_km)throw Error('Indiquez au moins un intervalle.');await api.call(`/vehicles/${current.id}/maintenance-plans`,{method:'POST',payload:{category:programForm.category,interval_months:programForm.interval_months?Number(programForm.interval_months):null,interval_km:programForm.interval_km?Number(programForm.interval_km):null,catalog_id:programForm.catalog_id}});setModal(null);})}/>
    </FormModal>
    <FormModal visible={modal==='reminder'} title="Créer un rappel" onClose={()=>setModal(null)}>
      <Text style={{color:C.muted,fontSize:12,lineHeight:20,marginBottom:17}}>Renseigne les échéances correspondant à ton véhicule. Vérifie toujours le plan d'entretien constructeur.</Text>
      <Text style={S.label}>Nature du rappel</Text><PickChips items={CATEGORIES} value={reminderForm.label} onChange={v=>setReminderField('label',v)}/>
      <Field label="Échéance par date (AAAA-MM-JJ)" value={reminderForm.due_date} onChangeText={v=>setReminderField('due_date',v)} placeholder="2027-11-22"/>
      <Field label="Échéance par kilométrage" value={reminderForm.due_km} onChangeText={v=>setReminderField('due_km',v)} keyboardType="number-pad" placeholder="160000"/>
      <View style={[S.card,{marginBottom:18}]}><Text style={{color:C.muted,fontSize:12,lineHeight:19}}>Les échéances sont affichées dans votre carnet. Pensez à le consulter régulièrement.</Text></View>
      <Button title={busy?'Enregistrement…':'Créer le rappel'} onPress={saveReminder} disabled={busy} icon="notifications-outline"/>
    </FormModal>
    <FormModal visible={modal==='service-detail'} title="Détail de l'entretien" onClose={()=>setModal(null)}>
      <View style={[S.card,{gap:14}]}><Text style={{color:C.mint,fontSize:22,fontWeight:'900'}}>{serviceForm.category}</Text>{[['Date',formatDate(serviceForm.performed_at)],['Kilométrage',formatKm(serviceForm.km)],['Coût',formatMoney(serviceForm.price)],['Intervenant',serviceForm.provider||'Non renseigné'],['Notes',serviceForm.note||'Aucune']].map(([key,value])=><View key={key}><Text style={{color:C.muted,fontSize:11}}>{key}</Text><Text style={{color:C.text,fontSize:14,marginTop:5,fontWeight:'700'}}>{value}</Text></View>)}
      {serviceForm.document_name?<Button title="Partager le justificatif" icon="document-attach-outline" secondary onPress={()=>perform(async()=>{let uri;try{uri=await api.downloadDocument(serviceForm.id,serviceForm.document_name);if(alive.current)await Sharing.shareAsync(uri);}catch(e){Alert.alert('Document indisponible',errText(e))}finally{if(uri)await discardAttachment(uri);}})}/>:null}
      <Button title="Ajouter ou remplacer le justificatif" secondary onPress={()=>perform(async()=>{if(!planInfo?.premium)throw Error('Les justificatifs sont inclus dans Premium.');const result=await DocumentPicker.getDocumentAsync({type:['application/pdf','image/jpeg','image/png'],copyToCacheDirectory:true});if(result.canceled)return;const a=result.assets[0];try{await uploadDocument(serviceForm.id,a.uri,a.name||'Justificatif.pdf');setModal(null);}finally{await discardAttachment(a.uri);}})}/></View>
      <Button title="Supprimer cet entretien" secondary icon="trash-outline" style={{marginTop:20}} onPress={()=>{const s={...serviceForm};setModal(null);removeService(s)}}/>
    </FormModal>
    <FormModal visible={modal==='appointment'} title="Demander un rendez-vous" onClose={()=>setModal(null)}>
      <View style={[S.card,{marginBottom:16}]}><Text style={{color:C.text,fontWeight:'800',fontSize:18}}>{selectedPartner?.name}</Text><Text style={{color:C.muted,fontSize:12,marginTop:6}}>Demande transmise à la plateforme partenaire, sans réservation garantie.</Text></View>
      <Field label="Nom et prénom *" value={appointmentForm.client_name} onChangeText={v=>setAppointmentForm(p=>({...p,client_name:v}))} placeholder="Nom pour être recontacté"/>
      <Field label="Téléphone ou e-mail *" value={appointmentForm.client_contact} onChangeText={v=>setAppointmentForm(p=>({...p,client_contact:v}))} placeholder="Téléphone ou e-mail"/>
      {selectedPartner?.services?.length>0?<><Text style={{color:C.text,fontSize:13,fontWeight:'800',marginBottom:9}}>Prestation souhaitée</Text><PickChips items={['À définir',...selectedPartner.services.map(s=>s.name)]} value={selectedPartner.services.find(s=>String(s.id)===String(appointmentForm.service_id))?.name||'À définir'} onChange={name=>{const service=selectedPartner.services.find(s=>s.name===name);setAppointmentForm(p=>({...p,service_id:service?String(service.id):''}))}}/></>:null}
      <Field label="Date souhaitée (AAAA-MM-JJ)" value={appointmentForm.requested_day} onChangeText={v=>setAppointmentForm(p=>({...p,requested_day:v}))} placeholder="2026-11-25"/>
      <Field label="Heure souhaitée (HH:MM)" value={appointmentForm.requested_time} onChangeText={v=>setAppointmentForm(p=>({...p,requested_time:v}))} placeholder="09:00"/>
      <Field label="Message" value={appointmentForm.message} onChangeText={v=>setAppointmentForm(p=>({...p,message:v}))} placeholder="Nature de l'entretien, disponibilité…" multiline/>
      <View style={[S.card,{marginBottom:17}]}><Text style={{color:C.muted,fontSize:12,lineHeight:19}}>En envoyant cette demande, tu acceptes de transmettre tes coordonnées, le modèle de ton véhicule, la date et le message à l'équipe qui gère ce garage partenaire. Vous pouvez consulter notre politique de confidentialité.</Text></View>
      <Button title={busy?'Envoi…':'J’accepte et j’envoie ma demande'} disabled={busy} icon="paper-plane-outline" onPress={submitAppointment}/>
    </FormModal>
    <FormModal visible={modal==='all-reminders'} title="Toutes les échéances" onClose={()=>setModal(null)}>
      {data.reminders.length?data.reminders.map(r=><ReminderTile key={r.id} r={r} v={data.vehicles.find(v=>v.id===r.vehicle_id)} onToggle={()=>perform(async()=>await completeReminder(r.id,r.done?0:1))} onDelete={()=>removeReminder(r)}/>):<Empty title="Aucun rappel" description="Les échéances créées depuis les fiches de véhicules apparaîtront ici."/>}
    </FormModal>
    <FormModal visible={Boolean(chosenGarage)} title={chosenGarage?.name||'Garage'} onClose={()=>setChosenGarage(null)}>
      {chosenGarage&&<><View style={[S.card,{gap:12,marginBottom:16}]}><View style={[S.row,{justifyContent:'space-between'}]}><CircleIcon name="build"/><Tag label={`${chosenGarage.distance.toFixed(1)} km`}/></View><Text style={{color:C.text,fontSize:22,fontWeight:'900'}}>{chosenGarage.name}</Text><Text style={{color:C.muted}}>{[chosenGarage.street,chosenGarage.city].filter(Boolean).join(', ')||'Adresse non précisée'}</Text><Text style={{color:C.muted,fontSize:11}}>Source : OpenStreetMap. Informations à confirmer directement.</Text></View><View style={{gap:10}}><Button title="Itinéraire" icon="navigate-outline" onPress={()=>openGarageLink(garageDirections(chosenGarage))}/>{chosenGarage.phone&&isPhone(chosenGarage.phone)?<Button title={`Appeler : ${chosenGarage.phone}`} icon="call-outline" secondary onPress={()=>openGarageLink('tel:'+chosenGarage.phone.replace(/[ ()-]/g,''))}/>:null}{chosenGarage.website&&isHttp(chosenGarage.website)?<Button title="Site du garage" icon="globe-outline" secondary onPress={()=>openGarageLink(chosenGarage.website)}/>:null}{chosenGarage.email?<Button title="Demander un rendez-vous par e-mail" icon="mail-outline" secondary onPress={()=>openGarageLink(`mailto:${encodeURIComponent(chosenGarage.email)}?subject=${encodeURIComponent('Demande de rendez-vous entretien automobile')}&body=${encodeURIComponent('Bonjour, je souhaite prendre rendez-vous pour mon véhicule. Merci de me recontacter.')}`)}/>:null}<Button title={data.garage_notes.some(n=>n.garage_key===chosenGarage.key&&n.favorite)?'Retirer des favoris':'Ajouter aux favoris'} icon="heart-outline" secondary onPress={()=>toggleFavorite(chosenGarage)}/></View><Text style={{color:C.orange,fontSize:12,lineHeight:19,marginTop:20}}>Pas de réservation automatique : contacter le garage ouvre le téléphone, le site ou l'application e-mail. Les disponibilités ne sont pas vérifiées.</Text></>}
    </FormModal>
  </SafeAreaView>;
}

// The authenticated component is mounted only after a successful verification or session check.
// Independent reading progress for each server-provided legal document.
function LegalReadingBox({title,text,done,onDone}){
  const size=useRef({height:0,content:0,y:0});
  const update=()=>{const s=size.current;if(s.height>0&&s.content>0&&s.y+s.height>=s.content-6)onDone();};
  return <View style={{gap:8}}>
    <Text style={{color:C.text,fontWeight:'800',fontSize:15}}>{title}</Text>
    <View style={{height:220,borderWidth:1.5,borderColor:'#FF761E',borderRadius:12,backgroundColor:'#FFF9EB',overflow:'hidden'}}>
      <ScrollView nestedScrollEnabled persistentScrollbar showsVerticalScrollIndicator keyboardShouldPersistTaps="handled"
        contentContainerStyle={{padding:12}} onLayout={e=>{size.current.height=e.nativeEvent.layout.height;update();}}
        onContentSizeChange={(_w,h)=>{size.current.content=h;update();}}
        onScroll={e=>{const n=e.nativeEvent;size.current={height:n.layoutMeasurement.height,content:n.contentSize.height,y:n.contentOffset.y};update();}} scrollEventThrottle={16}>
        <Text style={{color:'#141414',fontSize:14,lineHeight:22}}>{text}</Text>
      </ScrollView>
    </View>
    <Text accessibilityLiveRegion="polite" style={{color:done?'#784000':'#4A423A',fontSize:12}}>{done?'✓ Fin du document atteinte':'Faites défiler ce document jusqu’en bas.'}</Text>
  </View>;
}

export default function App(){return <SafeAreaProvider><ReparaliApp/></SafeAreaProvider>;}
function ReparaliApp(){
  const [session,setSession]=useState(null);
  const [token,setToken]=useState(null);
  const activeToken=useRef(null);
  const [loading,setLoading]=useState(true);
  const [legacy,setLegacy]=useState(false);
  const [startupError,setStartupError]=useState('');
  const [busy,setBusy]=useState(false);
  const lock=useRef(false);
  const [register,setRegister]=useState(false);
  const [completed,setCompleted]=useState(null);const [entry,setEntry]=useState('welcome');const [step,setStep]=useState(0);const [legal,setLegal]=useState(null);const [readTerms,setReadTerms]=useState(false);const [readPrivacy,setReadPrivacy]=useState(false);const [legalError,setLegalError]=useState('');const [legalRetry,setLegalRetry]=useState(0);const [terms,setTerms]=useState(false);const [privacy,setPrivacy]=useState(false);const [emails,setEmails]=useState(false);const [ticket,setTicket]=useState(null);const [human,setHuman]=useState(false);const [publicGarages,setPublicGarages]=useState([]);const [guestPage,setGuestPage]=useState('home');
  const [form,setForm]=useState({name:'',email:'',password:'',confirm:''});
  const [challenge,setChallenge]=useState(null);
  const [code,setCode]=useState('');
  const [message,setMessage]=useState('');
  const [resendAt,setResendAt]=useState(0);
  const [clock,setClock]=useState(Date.now());
  const captchaRequired=legal?.captcha_required!==false;
  useEffect(()=>{
    if(!register||step!==2||legal)return;
    let active=true;setLegalError('');
    request('/legal').then(data=>{
      if(!data||typeof data.version!=='string'||!data.terms||!data.privacy||typeof data.captcha_required!=='boolean')throw Error('Les conditions sont indisponibles. Vérifiez la mise à jour du serveur.');
      if(active)setLegal(data);
    }).catch(e=>{if(active)setLegalError(errText(e));});
    return ()=>{active=false;};
  },[register,step,legal,legalRetry]);

  useEffect(()=>{if(!challenge)return;const t=setInterval(()=>setClock(Date.now()),1000);return()=>clearInterval(t);},[challenge]);
  const resetForm=()=>{setEntry('welcome');setStep(0);setReadTerms(false);setReadPrivacy(false);setLegal(null);setLegalError('');setTerms(false);setPrivacy(false);setEmails(false);setTicket(null);setHuman(false);setForm({name:'',email:'',password:'',confirm:''});setChallenge(null);setCode('');setRegister(false);setMessage('');};
  const start=useCallback(async()=>{
    setLoading(true);setStartupError('');
    try{
      if(await hasLegacyData()){setLegacy(true);return;}
      await purgeLegacy();
      const stored=await readToken();
      if(stored){try{const result=await request('/me',{token:stored});if(!result?.user?.id)throw Error('Service temporairement indisponible.');activeToken.current=stored;setToken(stored);setSession(result);}
      catch(e){if(e.status===401){await forgetToken();activeToken.current=null;}else throw e;}}
    }catch(e){setStartupError('Impossible d’ouvrir votre compte. Vérifiez votre connexion et réessayez.');}
    finally{setLoading(false);}
  },[]);
  useEffect(()=>{start();},[start]);
  const handleExpired=useCallback(async old=>{
    if(activeToken.current!==old)return;
    activeToken.current=null;setSession(null);setToken(null);setLoading(true);
    try{await forgetToken();await clearTemporary();setMessage('Votre session a expiré. Reconnectez-vous.');}
    catch{setStartupError('Impossible de fermer la session. Réessayez.');}finally{setLoading(false);}
  },[]);
  const run=async fn=>{if(lock.current)return;lock.current=true;setBusy(true);setMessage('');try{await fn();}catch(e){setMessage(errText(e));}finally{lock.current=false;setBusy(false);}};
  const login=()=>run(async()=>{
    let result;try{result=await authenticate({...form,register,terms_version:legal?.version,terms_accepted:terms,privacy_read:privacy,maintenance_emails:emails,captcha_ticket:ticket});}catch(e){if(register&&e.status===422){setHuman(false);setTicket(null);if(/conditions ont changé/i.test(e.message)){setLegal(null);setReadTerms(false);setReadPrivacy(false);setTerms(false);setPrivacy(false);}setStep(2);}throw e;}
    if(!result?.challenge_id||!result.verification_required)throw Error('Mettez à jour Réparali avant de vous connecter.');
    setChallenge({id:result.challenge_id,email:result.email});setCode('');setClock(Date.now());setResendAt(Date.now()+60000);
    setForm({name:'',email:form.email,password:'',confirm:''});
  });
  const verify=()=>run(async()=>{
    if(!/^\d{4}$/.test(code))throw Error('Saisissez les quatre chiffres.');
    const result=await verifyCode(challenge.id,code);
    if(!result?.token||!result?.user?.id)throw Error('Connexion impossible.');
    await saveToken(result.token);activeToken.current=result.token;setToken(result.token);if(register){setCompleted(result);setForm({name:'',email:'',password:'',confirm:''});setChallenge(null);setCode('');}else{setSession(result);resetForm();}
  });
  const resend=()=>run(async()=>{const result=await resendCode(challenge.id);setChallenge(p=>({...p,id:result.challenge_id}));setCode('');setClock(Date.now());setResendAt(Date.now()+60000);setMessage('Un nouveau code a été envoyé.');});
  const logout=()=>{
    if(lock.current)return;
    Alert.alert('Se déconnecter ?','Vous devrez confirmer votre prochaine connexion par e-mail.',[{text:'Annuler',style:'cancel'},{text:'Se déconnecter',style:'destructive',onPress:async()=>{
      if(lock.current)return;lock.current=true;setLoading(true);
      try{await request('/logout',{method:'POST',token});}catch(e){if(e.status!==401){Alert.alert('Déconnexion impossible','Vérifiez votre connexion Internet et réessayez.');setLoading(false);lock.current=false;return;}}
      activeToken.current=null;setSession(null);setToken(null);resetForm();
      try{await forgetToken();await clearTemporary();}catch{setStartupError('Impossible de terminer la déconnexion. Réessayez.');}
      finally{setLoading(false);lock.current=false;}
    }}]);
  };
  const shell=children=><SafeAreaView style={S.page}><StatusBar hidden={false} barStyle="dark-content"/><KeyboardAvoidingView style={{flex:1}} behavior={Platform.OS==='ios'?'padding':undefined}><RoadScroll keyboardShouldPersistTaps="handled" contentContainerStyle={{flexGrow:1,justifyContent:'center',padding:24,gap:16}}><Image source={require('./assets/reparali-symbol.png')} style={{width:110,height:110,alignSelf:'center'}} resizeMode="contain"/><Text style={[S.title,{textAlign:'center'}]}>Réparali</Text>{children}</RoadScroll></KeyboardAvoidingView></SafeAreaView>;
  if(loading)return shell(<ActivityIndicator size="large" color={C.mint}/>);
  if(legacy)return shell(<><Text style={S.heading}>Mise à jour du carnet</Text><Text style={S.subtitle}>Les anciens carnets de cet appareil ne seront associés à aucun compte. Avant de continuer, assurez-vous que vos informations et justificatifs importants ont été enregistrés ou exportés avec l’ancienne version. Les informations uniquement présentes sur cet appareil seront définitivement supprimées. Les informations déjà enregistrées dans votre compte seront conservées.</Text><Button title="Supprimer les anciennes données" danger disabled={busy} onPress={()=>Alert.alert('Confirmer la suppression','Cette action est définitive.',[{text:'Annuler',style:'cancel'},{text:'Supprimer',style:'destructive',onPress:()=>run(async()=>{await purgeLegacy();setLegacy(false);await start();})}])}/>{message?<Text style={{color:C.orange}}>{message}</Text>:null}</>);
  if(startupError)return shell(<><Text style={S.heading}>Connexion indisponible</Text><Text style={S.subtitle}>{startupError}</Text><Button title="Réessayer" onPress={start}/></>);
  if(completed&&token)return shell(<View style={[S.card,{gap:14}]}><CarProgress stage={4}/><Text style={S.heading}>Bienvenue sur Réparali !</Text><Text style={S.subtitle}>Votre compte est confirmé.</Text><Button title="Accéder à mon carnet" onPress={()=>{setSession(completed);setCompleted(null);resetForm();}}/></View>);
  if(session&&token)return <Carnet key={session.user.id} session={session} token={token} onExpired={handleExpired} onLogout={logout}/>;
  const seconds=Math.max(0,Math.ceil((resendAt-clock)/1000));
  const beginRegister=()=>{resetForm();setEntry('auth');setRegister(true);};
  const startCaptcha=()=>run(async()=>{const r=await request('/captcha/start',{method:'POST'});setTicket(r.ticket);setHuman(false);await Linking.openURL(r.url);});
  const checkCaptcha=()=>run(async()=>{const r=await request('/captcha/status',{method:'POST',payload:{ticket}});setHuman(r.verified===true);if(!r.verified)throw Error('Terminez la vérification dans le navigateur.');});
  const next=()=>{setMessage('');if(step===0&&(!form.name.trim()||!/^.+@.+\..+$/.test(form.email)))return setMessage('Indiquez votre nom et une adresse e-mail valide.');if(step===1&&(form.password.length<12||form.password!==form.confirm))return setMessage('Les mots de passe doivent correspondre et comporter au moins 12 caractères.');setStep(x=>x+1);};
  if(entry==='welcome')return shell(<View style={[S.card,{gap:12}]}><Text style={S.title}>Prenez la route sereinement</Text><Text style={S.subtitle}>Votre carnet automobile, vos entretiens et les professionnels à proximité.</Text><Button title="Se connecter" onPress={()=>{setEntry('auth');setRegister(false);}}/><Button secondary title="Créer un compte" onPress={beginRegister}/><Button secondary title="Continuer en visiteur" onPress={()=>setEntry('guest')}/></View>);
  if(entry==='guest')return shell(<View style={{gap:14}}><Button secondary title="Retour à l’accueil" onPress={()=>setEntry('welcome')}/><View style={[S.card,{gap:12}]}><Text style={S.heading}>Découvrir Réparali</Text><Button title="Dépannage" icon="call-outline" onPress={()=>setGuestPage('assistance')}/><Button secondary title="Garages partenaires" onPress={()=>run(async()=>{setGuestPage('garages');setPublicGarages(await request('/garages'));})}/><Button secondary title="Mon carnet personnel" onPress={()=>{setEntry('auth');setRegister(false);}}/></View>{guestPage==='assistance'?<Assistance/>:guestPage==='garages'?publicGarages.map(g=><View key={g.id} style={S.card}><Text style={S.heading}>{g.name}</Text><Text style={S.subtitle}>{g.city}</Text></View>):null}{message?<Text style={{color:C.red}}>{message}</Text>:null}</View>);
  return shell(<View style={[S.card,{gap:12}]}>
    <Button secondary title="Retour à l’accueil" disabled={busy} onPress={resetForm}/><Text style={S.heading}>{challenge?'Vérification de sécurité':register?'Créer mon compte':'Connectez-vous'}</Text>
    {register?<CarProgress stage={challenge?3:step}/>:null}
    {challenge?<><Text style={S.subtitle}>Saisissez le code à 4 chiffres envoyé à {challenge.email}.</Text><KeyboardInput accessibilityLabel="Code à quatre chiffres" value={code} onChangeText={v=>setCode(v.replace(/\D/g,'').slice(0,4))} keyboardType="number-pad" maxLength={4} autoComplete="one-time-code" style={S.input}/><Button title={busy?'Vérification…':'Valider mon code'} disabled={busy||code.length!==4} onPress={verify}/><Button secondary title={seconds?`Renvoyer dans ${seconds} s`:'Renvoyer le code'} disabled={busy||seconds>0} onPress={resend}/></>:register?<>
    <Text style={S.subtitle}>Étape {step+1} sur 4</Text>
    {step===0?<><Field label="Nom et prénom" value={form.name} onChangeText={name=>setForm(p=>({...p,name}))}/><Field label="Adresse e-mail" autoCapitalize="none" keyboardType="email-address" value={form.email} onChangeText={email=>setForm(p=>({...p,email}))}/></>:step===1?<><PasswordField label="Mot de passe (12 caractères minimum)" value={form.password} onChangeText={password=>setForm(p=>({...p,password}))}/><PasswordField label="Confirmer le mot de passe" value={form.confirm} onChangeText={confirm=>setForm(p=>({...p,confirm}))}/></>:step===2?<><Text style={S.heading}>Conditions et sécurité</Text>
      {legal?<>
        <LegalReadingBox key={legal.version+'-terms'} title="Conditions générales d’utilisation" text={legal.terms} done={readTerms} onDone={()=>setReadTerms(true)}/>
        <CheckRow label="J’ai lu et j’accepte les CGU" checked={terms} disabled={!readTerms} onPress={()=>setTerms(v=>!v)}/>
        <LegalReadingBox key={legal.version+'-privacy'} title="Politique de confidentialité" text={legal.privacy} done={readPrivacy} onDone={()=>setReadPrivacy(true)}/>
        <CheckRow label="J’ai pris connaissance de la politique de confidentialité" checked={privacy} disabled={!readPrivacy} onPress={()=>setPrivacy(v=>!v)}/>
        {captchaRequired?<><Button secondary title="Vérifier que je ne suis pas un robot" disabled={busy} onPress={startCaptcha}/>{ticket?<Button secondary title={human?'Vérification réussie':'J’ai terminé la vérification'} disabled={busy||human} onPress={checkCaptcha}/>:null}</>:null}
      </>:<View style={{minHeight:110,justifyContent:'center',gap:10}}>{legalError?<><Text style={{color:C.red}}>{legalError}</Text><Button secondary title="Réessayer" onPress={()=>setLegalRetry(x=>x+1)}/></>:<><ActivityIndicator color="#FF761E"/><Text style={S.subtitle}>Chargement des conditions…</Text></>}</View>}</>:<><Text style={S.heading}>Vos préférences</Text><CheckRow label="Recevoir les rappels d’entretien par e-mail (facultatif)" checked={emails} onPress={()=>setEmails(v=>!v)}/><Text style={S.subtitle}>Les e-mails nécessaires à la sécurité du compte restent actifs. Vous pourrez modifier vos préférences dans Mon compte.</Text></>}
    {step<3?<Button title="Continuer" disabled={busy||(step===2&&(!legal||!readTerms||!readPrivacy||!terms||!privacy||(captchaRequired&&!human)))} onPress={next}/>:<Button title="Créer mon compte" disabled={busy||!legal||!readTerms||!readPrivacy||!terms||!privacy||(captchaRequired&&!human)} onPress={login}/>} {step>0?<Button secondary title="Précédent" disabled={busy} onPress={()=>setStep(x=>x-1)}/>:null}
    </>:<><Field label="Adresse e-mail" autoCapitalize="none" keyboardType="email-address" value={form.email} onChangeText={email=>setForm(p=>({...p,email}))}/><PasswordField label="Mot de passe" value={form.password} onChangeText={password=>setForm(p=>({...p,password}))}/><Button title="Se connecter" disabled={busy} onPress={login}/><Button secondary title="Créer un compte" disabled={busy} onPress={beginRegister}/></>}
    {message?<Text accessibilityLiveRegion="polite" style={{color:C.red,lineHeight:20}}>{message}</Text>:null}
  </View>);
}
