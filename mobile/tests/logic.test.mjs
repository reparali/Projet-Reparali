import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const src=readFileSync(new URL('../src/logic.js',import.meta.url),'utf8');
const {normalizePlate,displayPlate,validPlate,validISO,addMonths,distanceKm,escapeHTML}=await import('data:text/javascript,'+encodeURIComponent(src));
test('format et validation plaque française',()=>{
 assert.equal(normalizePlate('ab-123-cd'),'AB123CD');
 assert.equal(displayPlate('ab123cd'),'AB-123-CD');
 assert.equal(validPlate('AB-123-CD'),true);
 assert.equal(validPlate('???'),false);
 assert.equal(validPlate(''),true);
});
test('validation des dates',()=>{
 assert.equal(validISO('2026-11-22'),true);
 assert.equal(validISO('2026-02-30'),false);
 assert.equal(validISO('22/11/2026'),false);
 assert.equal(addMonths('2024-01-31',1),'2024-02-29');
 assert.equal(addMonths('2025-12-15',2),'2026-02-15');
});
test('distance entre deux points',()=>{
 assert.equal(distanceKm(-20.9,55.5,-20.9,55.5),0);
 assert.ok(distanceKm(-20.9,55.5,-21.0,55.5)>10);
});
test('échappement HTML pour le PDF',()=>{
 assert.equal(escapeHTML('<img src=x>'),'&lt;img src=x&gt;');
 assert.equal(escapeHTML('A&B'),'A&amp;B');
});
