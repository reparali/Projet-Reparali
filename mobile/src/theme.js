// Carnet Auto 974 · Studio Mobile V2 · Palette harmonisée avec Filament Admin
export const C = {
  bg:'#FFF9EB', panel:'#FFFFFF', panelAlt:'#FFF1D8', card:'#FFFFFF',
  line:'#FF761E', lineSoft:'#D8B58D', text:'#141414', muted:'#4A423A',
  mint:'#9E4100', orange:'#9E4100', blue:'#9E4100', red:'#B42318',
  yellow:'#855000', dark:'#141414', white:'#FFFFFF', tealDeep:'#FFE8CE',
  successBg:'#FFF1D8', shadow:'#B9A58E', subtle:'#4A423A', accent:'#FF761E', nav:'#FED698'
};
export const formatMoney = n => `${Number(n || 0).toLocaleString('fr-FR', {minimumFractionDigits:0, maximumFractionDigits:2})} €`;
export const formatKm = n => `${Number(n || 0).toLocaleString('fr-FR')} km`;
export const formatDate = d => { if(!d)return 'Non défini'; const a=String(d).slice(0,10).split('-'); return a.length===3 ? `${a[2]}/${a[1]}/${a[0]}`:String(d); };
