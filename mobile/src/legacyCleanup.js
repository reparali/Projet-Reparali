import * as SQLite from 'expo-sqlite';
import * as FileSystem from 'expo-file-system/legacy';
import * as Notifications from 'expo-notifications';
import {clearOldKeys} from './cloud';
const db='carnet-auto-974.db';
const dir=SQLite.defaultDatabaseDirectory;
const uri=dir?.startsWith('file:')?dir:'file://'+dir;
export async function hasLegacyData(){
  const [a,b]=await Promise.all([FileSystem.getInfoAsync(uri+'/'+db),FileSystem.getInfoAsync(FileSystem.documentDirectory+'justificatifs/')]);return a.exists||b.exists;
}
export async function clearTemporary(){
  // Private application cache only; never touch user-selected original documents.
  const root=FileSystem.cacheDirectory;
  if(root){for(const name of await FileSystem.readDirectoryAsync(root)){if(['reparali-temp','DocumentPicker','ImagePicker','Print'].includes(name)||/^carnet-auto-sauvegarde-.*\.json$/i.test(name)||/\.pdf$/i.test(name))await FileSystem.deleteAsync(root+name,{idempotent:true});}}
}
export async function purgeLegacy(){
  if((await FileSystem.getInfoAsync(uri+'/'+db)).exists)await SQLite.deleteDatabaseAsync(db);
  for(const suffix of ['-wal','-shm','-journal'])await FileSystem.deleteAsync(uri+'/'+db+suffix,{idempotent:true});
  await FileSystem.deleteAsync(FileSystem.documentDirectory+'justificatifs/',{idempotent:true});
  await Notifications.cancelAllScheduledNotificationsAsync();await Notifications.dismissAllNotificationsAsync();
  await clearTemporary();await clearOldKeys();
}
