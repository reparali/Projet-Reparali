import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const {createStorage}=await import('data:text/javascript,'+encodeURIComponent(readFileSync(new URL('../src/storage.js',import.meta.url),'utf8')));
const fake=(rows,notes=[])=>{const calls=[];return {calls,call:async(path,opts)=>{calls.push({path,opts});if(path==='/vehicles'&&!opts)return rows;if(path==='/garage-favorites'&&!opts)return notes;return {id:41}}}};
test('Deux comptes utilisent des clients indépendants et ne partagent aucun carnet',async()=>{
 const a=fake([{id:10,nickname:'A',maintenances:[{id:12,vehicle_id:10,performed_at:'2026-11-24'}],reminders:[]}],[{garage_key:'node:1',favorite:1}]);const b=fake([]);const sa=createStorage(a),sb=createStorage(b);
 assert.equal((await sa.fetchAll()).vehicles[0].nickname,'A');assert.deepEqual((await sb.fetchAll()).vehicles,[]);assert.deepEqual((await sb.fetchAll()).garage_notes,[]);
 await sa.deleteVehicle(10);assert.equal(a.calls.at(-1).path,'/vehicles/10');assert.ok(b.calls.every(c=>!c.opts));
});
test('Les créations sont envoyées directement et les rappels sont mis à jour',async()=>{
 const a=fake([]);const s=createStorage(a);await s.createVehicle({nickname:'Auto',brand:'Fiat',model:'Punto',current_km:5});await s.completeReminder(3);await s.setGarageNote('node:1',true,'');assert.equal(a.calls[0].opts.method,'POST');assert.equal(a.calls[1].opts.payload.done,true);assert.equal(a.calls[2].opts.method,'PUT');
});
test('Le stockage métier ne dépend pas de SQLite ou SecureStore',()=>{const src=readFileSync(new URL('../src/storage.js',import.meta.url),'utf8');assert.doesNotMatch(src,/expo-sqlite|SecureStore|AsyncStorage|openDatabase/);});
