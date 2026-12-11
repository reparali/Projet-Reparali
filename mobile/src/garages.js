import {distanceKm} from './logic';
const endpoints=['https://overpass.kumi.systems/api/interpreter','https://overpass-api.de/api/interpreter'];
export const findGarages = async(lat,lon,radius=10000) => {
  const query = `[out:json][timeout:22];(nwr["shop"="car_repair"](around:${radius},${lat},${lon});nwr["craft"="car_repair"](around:${radius},${lat},${lon}););out center 120;`;
  let error;
  for(const ep of endpoints){
    try {
      const controller=new AbortController();
      const timer=setTimeout(()=>controller.abort(),27000);
      let response;
      try{response=await fetch(ep,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'data='+encodeURIComponent(query),signal:controller.signal});}
      finally{clearTimeout(timer)}
      if(!response.ok) throw new Error(`Service cartographique ${response.status}`);
      const data=await response.json();
      const dedupe = new Set();
      return (data.elements||[]).map(el=>{
        const lat2=el.lat??el.center?.lat, lon2=el.lon??el.center?.lon, t=el.tags||{};
        const name=t.name||t['name:fr']||'Atelier automobile';
        if(!Number.isFinite(lat2)||!Number.isFinite(lon2)) return null;
        return {key:`${el.type}/${el.id}`,name,lat:lat2,lon:lon2,distance:distanceKm(lat,lon,lat2,lon2),phone:t.phone||t['contact:phone']||'',website:t.website||t['contact:website']||'',email:t.email||t['contact:email']||'',street:[t['addr:housenumber'],t['addr:street']].filter(Boolean).join(' '),city:t['addr:city']||'',source:'OpenStreetMap'};
      }).filter(x=>x && !dedupe.has(x.key) && dedupe.add(x.key)).sort((a,b)=>a.distance-b.distance);
    } catch(e){error=e;}
  }
  throw new Error('Recherche indisponible actuellement. Réessayez dans quelques instants.');
};
export const garageDirections = g => `https://www.google.com/maps/dir/?api=1&destination=${g.lat},${g.lon}`;
