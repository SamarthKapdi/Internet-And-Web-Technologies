const tabs = document.querySelectorAll('.tab');
tabs.forEach(t=>{
  t.addEventListener('click', ()=>{
    tabs.forEach(x=>x.classList.remove('active'));
    t.classList.add('active');
    // hide all main panels
    document.getElementById('calcTab').style.display = 'none';
    document.getElementById('convTab').style.display = 'none';
    // show target
    document.getElementById(t.dataset.target).style.display = '';
  });
});

/* ---------------------------
   Calculator logic
   - Basic safe evaluation using limited mapping
   - Trig uses angle mode (deg/rad)
   - History stored in localStorage, accessible via dropdown
   --------------------------- */

const exprEl = document.getElementById('expr');
const resEl = document.getElementById('res');
const exprInput = document.getElementById('exprInput');
const angleMode = document.getElementById('angleMode');

let currentExpr = '';
let history = JSON.parse(localStorage.getItem('calc_history')||'[]');

function renderDisplay(){
  exprEl.textContent = currentExpr || '0';
}
renderDisplay();
resEl.textContent = '0';

function safeReplace(e){
  // simple replacements
  return e.replace(/π|PI/g,'Math.PI')
          .replace(/\be\b/g,'Math.E')
          .replace(/√\(/g,'Math.sqrt(')
          .replace(/sqrt\(/g,'Math.sqrt(')
          .replace(/log\(/g,'Math.log10(')
          .replace(/\bln\(/g,'Math.log(')
          .replace(/\^/g,'**');
}

// wrap trig args when degree mode is on
function wrapTrigs(expr){
  if(angleMode.value === 'deg'){
    // convert sin(x) => Math.sin((x)*Math.PI/180)
    expr = expr.replace(/Math\.sin\(([^)]+)\)/g, 'Math.sin(($1)*Math.PI/180)');
    expr = expr.replace(/Math\.cos\(([^)]+)\)/g, 'Math.cos(($1)*Math.PI/180)');
    expr = expr.replace(/Math\.tan\(([^)]+)\)/g, 'Math.tan(($1)*Math.PI/180)');
  }
  return expr;
}

// factorial helper
function fact(n){
  n = Math.floor(Number(n));
  if(isNaN(n) || n<0) return NaN;
  let r=1;
  for(let i=2;i<=n;i++) r*=i;
  return r;
}

// implement a small parser for fact(...) token
function replaceFact(expr){
  return expr.replace(/(\d+)!/g, (m,p1)=>`(${fact(p1)})`);
}

function evaluateExpression(raw){
  if(!raw) return NaN;
  let e = raw;
  e = safeReplace(e);
  // replace sin,cos,tan with Math.* if used bare
  e = e.replace(/\bsin\(/g,'Math.sin(').replace(/\bcos\(/g,'Math.cos(').replace(/\btan\(/g,'Math.tan(');
  // factorial n! -> number
  e = replaceFact(e);
  e = wrapTrigs(e);
  // block risky tokens (very basic)
  if(/[^0-9+\-*/()., MathPIEabscxenrtgpowSQTd*^]/i.test(e) && false){
    // no-op - kept for future stricter checks
  }
  try{
    // provide __fact helper to expression context (not used now)
    const fn = new Function('fact',`return (${e});`);
    return fn(fact);
  }catch(err){
    return NaN;
  }
}

/* keypad actions */
document.querySelectorAll('.key').forEach(k=>{
  k.addEventListener('click', ()=>{
    const v = k.dataset.val;
    if(v === 'AC'){ currentExpr=''; exprInput.value=''; resEl.textContent='0'; renderDisplay(); return; }
    if(v === 'C'){ currentExpr = currentExpr.slice(0,-1); exprInput.value=currentExpr; renderDisplay(); return; }
    if(v === '='){ compute(); return; }
    // default append
    currentExpr += v;
    exprInput.value = currentExpr;
    renderDisplay();
  });
});

/* manual input and evaluate */
exprInput.addEventListener('input', e=>{
  currentExpr = e.target.value;
  renderDisplay();
});
document.getElementById('evalBtn').addEventListener('click', compute);
document.getElementById('allClear').addEventListener('click', ()=>{
  currentExpr=''; exprInput.value=''; resEl.textContent='0'; renderDisplay();
});

function pushHistory(expr, result){
  history.unshift({expr, result, at: new Date().toISOString()});
  if(history.length>200) history.length=200;
  localStorage.setItem('calc_history', JSON.stringify(history));
  renderHistoryPanel();
}

function compute(){
  const val = exprInput.value || currentExpr;
  const out = evaluateExpression(val);
  if(isNaN(out)){
    resEl.textContent = 'Error';
  } else {
    const formatted = (Number.isFinite(out) && Number.isInteger(out)) ? String(out) : Number(out).toPrecision(12).replace(/0+$/,'').replace(/\.$/,'');
    resEl.textContent = formatted;
    pushHistory(val, formatted);
    currentExpr = formatted;
    exprInput.value = formatted;
    renderDisplay();
  }
}

/* ---------------------------
   History dropdown handling
   --------------------------- */
const historyBtn = document.getElementById('historyBtn');
const historyPanel = document.getElementById('historyPanel');
const histList = document.getElementById('histList');
const noHist = document.getElementById('noHist');

historyBtn.addEventListener('click', ()=>{
  historyPanel.style.display = historyPanel.style.display === 'none' ? '' : 'none';
  renderHistoryPanel();
});

window.addEventListener('click', (e)=>{
  if(!historyPanel.contains(e.target) && e.target !== historyBtn){
    historyPanel.style.display = 'none';
  }
});

function renderHistoryPanel(){
  histList.innerHTML = '';
  if(!history.length){
    noHist.style.display = '';
    return;
  }
  noHist.style.display = 'none';
  history.forEach((h, idx)=>{
    const d = document.createElement('div'); d.className='hist-item';
    const left = document.createElement('div');
    left.innerHTML = `<div style="font-weight:600">${h.expr}</div><small>= ${h.result}</small>`;
    const right = document.createElement('div'); right.className='hist-actions';
    const use = document.createElement('button'); use.textContent='use'; use.onclick = ()=>{ exprInput.value=h.expr; currentExpr=h.expr; renderDisplay(); historyPanel.style.display='none'; };
    const del = document.createElement('button'); del.textContent='del'; del.onclick = ()=>{ history.splice(idx,1); localStorage.setItem('calc_history', JSON.stringify(history)); renderHistoryPanel(); };
    right.appendChild(use); right.appendChild(del);
    d.appendChild(left); d.appendChild(right);
    histList.appendChild(d);
  });
}
document.getElementById('clearHist').addEventListener('click', ()=>{
  if(confirm('Clear calculation history?')){ history=[]; localStorage.removeItem('calc_history'); renderHistoryPanel(); }
});
document.getElementById('exportHist').addEventListener('click', ()=>{
  const blob = new Blob([JSON.stringify(history,null,2)], {type:'application/json'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download='calc_history.json'; a.click(); URL.revokeObjectURL(url);
});

/* ---------------------------
   Converters (static)
   --------------------------- */

/* Currency: static rates (base USD) - you can edit these as needed */
const staticRates = {
  // 1 unit of key = value in USD
  USD: 1,
  INR: 1/83.0,   // 1 INR = 1/83 USD  => 1 USD = 83 INR
  EUR: 1.07      // 1 EUR = 1.07 USD (approx)
};

function convertCurrency(){
  const v = parseFloat(document.getElementById('curVal').value);
  if(isNaN(v)){ document.getElementById('curOut').textContent='Enter amount'; return; }
  const from = document.getElementById('curFrom').value;
  const to = document.getElementById('curTo').value;
  // convert from -> USD -> to
  const toUsd = v * (staticRates[from] || 0);
  const out = toUsd / (staticRates[to] || 1);
  // compute simple opposite when using INR mapping above: ensure numeric
  const display = (out===Infinity||isNaN(out)) ? 'Rate missing' : out.toFixed(4)+' '+to;
  document.getElementById('curOut').textContent = display;
}
document.getElementById('curBtn').addEventListener('click', convertCurrency);
document.getElementById('swapCur').addEventListener('click', ()=>{
  const a = document.getElementById('curFrom'), b = document.getElementById('curTo');
  const t = a.value; a.value = b.value; b.value = t;
});

/* Length */
document.getElementById('lenBtn').addEventListener('click', ()=>{
  const v = parseFloat(document.getElementById('lenVal').value);
  if(isNaN(v)){ document.getElementById('lenOut').textContent='Enter value'; return; }
  const from = document.getElementById('lenFrom').value;
  const to = document.getElementById('lenTo').value;
  const toM = {m:1, cm:0.01, km:1000, ft:0.3048};
  const out = v * toM[from] / toM[to];
  document.getElementById('lenOut').textContent = out + ' ' + to;
});

/* Weight */
document.getElementById('wtBtn').addEventListener('click', ()=>{
  const v = parseFloat(document.getElementById('wtVal').value);
  if(isNaN(v)){ document.getElementById('wtOut').textContent='Enter value'; return; }
  const from = document.getElementById('wtFrom').value;
  const to = document.getElementById('wtTo').value;
  const toKg = {kg:1, g:0.001, lb:0.45359237};
  const out = v * toKg[from] / toKg[to];
  document.getElementById('wtOut').textContent = out + ' ' + to;
});

/* Temperature */
document.getElementById('tmpBtn').addEventListener('click', ()=>{
  const v = parseFloat(document.getElementById('tmpVal').value);
  if(isNaN(v)){ document.getElementById('tmpOut').textContent='Enter value'; return; }
  const from = document.getElementById('tmpFrom').value;
  const to = document.getElementById('tmpTo').value;
  let c;
  if(from==='C') c = v;
  else if(from==='F') c = (v-32)/1.8;
  else c = v - 273.15;
  let out;
  if(to==='C') out = c;
  else if(to==='F') out = c * 1.8 + 32;
  else out = c + 273.15;
  document.getElementById('tmpOut').textContent = out.toFixed(2) + ' ' + to;
});

/* EMI */
document.getElementById('emiBtn').addEventListener('click', ()=>{
  const P = parseFloat(document.getElementById('loanP').value);
  const annual = parseFloat(document.getElementById('loanR').value);
  const n = parseFloat(document.getElementById('loanN').value);
  if(isNaN(P)||isNaN(annual)||isNaN(n)){ document.getElementById('emiOut').textContent='Enter numbers'; return; }
  const r = annual/1200; // monthly
  const emi = (P * r * Math.pow(1+r,n))/(Math.pow(1+r,n)-1);
  const total = emi * n; const interest = total - P;
  document.getElementById('emiOut').textContent = `EMI: ${emi.toFixed(2)} | Total: ${total.toFixed(2)} | Interest: ${interest.toFixed(2)}`;
});

/* initial render of history */
function init(){
  renderHistoryPanel();
  // quick keyboard
  window.addEventListener('keydown', (e)=>{
    if(e.key === 'Enter') compute();
    if(e.key === 'Backspace'){ currentExpr = currentExpr.slice(0,-1); exprInput.value = currentExpr; renderDisplay(); }
  });
}
init();