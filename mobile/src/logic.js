export const normalizePlate = v => String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
export const displayPlate = v => {
  const p = normalizePlate(v);
  return /^[A-Z]{2}[0-9]{3}[A-Z]{2}$/.test(p) ? `${p.slice(0,2)}-${p.slice(2,5)}-${p.slice(5)}` : p;
};
export const validPlate = v => !v || /^(?:[A-Z]{2}[0-9]{3}[A-Z]{2}|[0-9]{1,4}[A-Z]{1,3}[0-9]{2})$/.test(normalizePlate(v));
export const validISO = v => /^\d{4}-\d{2}-\d{2}$/.test(v) && !Number.isNaN(new Date(v+'T12:00:00').getTime()) && new Date(v+'T12:00:00').toISOString().slice(0,10) === v;
export const dateISO = (d = new Date()) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
export const addMonths = (date, months) => {
  if (!validISO(date)) return null;
  const [y,m,day] = date.split('-').map(Number);
  const target = new Date(y, m-1 + Number(months), 1, 12);
  const lastDay = new Date(target.getFullYear(), target.getMonth()+1, 0).getDate();
  target.setDate(Math.min(day,lastDay));
  return dateISO(target);
};
export const daysUntil = date => {
  if (!validISO(date)) return Infinity;
  const [y,m,d] = date.split('-').map(Number);
  const target = new Date(y,m-1,d,12);
  const now = new Date(); const today = new Date(now.getFullYear(),now.getMonth(),now.getDate(),12);
  return Math.round((target-today)/86400000);
};
export const distanceKm = (a,b,c,d) => {
  const rad = x => x * Math.PI/180;
  const R=6371, p1=rad(a), p2=rad(c), dp=rad(c-a), dl=rad(d-b);
  const q = Math.sin(dp/2)**2 + Math.cos(p1)*Math.cos(p2)*Math.sin(dl/2)**2;
  return 2*R*Math.atan2(Math.sqrt(q),Math.sqrt(1-q));
};
export const deriveDue = (vehicle, service, reminder) => {
  const baseDate = service?.performed_at || dateISO();
  const baseKm = service?.km ?? vehicle?.current_km ?? 0;
  const dueDate = reminder?.interval_months ? addMonths(baseDate, reminder.interval_months) : (reminder?.due_date || null);
  const dueKm = reminder?.interval_km ? Number(baseKm) + Number(reminder.interval_km) : (reminder?.due_km ?? null);
  return { dueDate, dueKm };
};
export const escapeHTML = x => String(x ?? '').replace(/[&<>"']/g, v=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[v]));
