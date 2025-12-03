// OBS App v2.4 (stats + quick-record + hotkeys + undo)
(function () {
  "use strict";
  const API_BASE = "./api";
  const KEYS = ["young_female","middle_female","senior_female","young_male","middle_male","senior_male"];
  const TITLES = {
    young_female:"女-年轻", middle_female:"女-中年", senior_female:"女-老年",
    young_male:"男-年轻",   middle_male:"男-中年",  senior_male:"男-老年",
  };

  const $ = (sel, root=document) => root.querySelector(sel);
  const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));
  const two = n => String(n).padStart(2,"0");
  const qs  = name => new URLSearchParams(location.search).get(name) || "";

  const todayYmd = () => { const d=new Date(); return `${d.getFullYear()}-${two(d.getMonth()+1)}-${two(d.getDate())}`; };
  const nowLocalTimeString = () => { const d=new Date(); return `${two(d.getHours())}:${two(d.getMinutes())}:${two(d.getSeconds())}`; };

  function toast(msg, ok=true){
    const el=$("#toast"), body=$("#toastBody");
    if(!el || !body){ alert(msg); return; }
    body.textContent=msg;
    el.classList.toggle("text-bg-success", ok);
    el.classList.toggle("text-bg-danger", !ok);
    if(window.bootstrap && bootstrap.Toast){ new bootstrap.Toast(el).show(); }
    else { el.style.display="block"; setTimeout(()=>{el.style.display="none";},1600); }
  }

  function renderStore(){ const el=$("#currentStore"); if(el) el.textContent = qs("store_code") || "-"; }
  function startClock(){ const el=$("#clock"); if(!el) return; el.textContent=nowLocalTimeString(); setInterval(()=>el.textContent=nowLocalTimeString(),1000); }

  function renderStats(res){
    const tbody=$("#statsTbody"), empty=$("#statsEmpty"); if(!tbody) return;
    tbody.innerHTML="";
    if(!res || res.result!=="ok"){ if(empty) empty.style.display=""; return; }
    const summary=(res.data&&res.data.summary)||{};
    let sumE=0,sumL=0,sumS=0;
    for(const k of KEYS){
      const m=summary[k]||{enter:0,leave:0,stay_estimate:0};
      sumE+=+m.enter; sumL+=+m.leave; sumS+=+m.stay_estimate;
      const tr=document.createElement("tr");
      tr.innerHTML=`<td>${TITLES[k]}</td><td>${m.enter}</td><td>${m.leave}</td><td>${m.stay_estimate}</td>`;
      tbody.appendChild(tr);
    }
    const set=(id,v)=>{ const e=$("#"+id); if(e) e.textContent=v; };
    set("sumEnter",sumE); set("sumLeave",sumL); set("sumStay",sumS);
    if(empty) empty.style.display = tbody.children.length ? "none" : "";
  }

  function loadStats(){
    const code=qs("store_code"); if(!code){ toast("缺少参数 store_code", false); return; }
    const date=todayYmd();
    fetch(`${API_BASE}/stats.php?store_code=${encodeURIComponent(code)}&date=${encodeURIComponent(date)}`,{credentials:"same-origin"})
      .then(r=>r.json()).then(renderStats).catch(()=>toast("数据请求失败", false));
  }

  function recordOnce(key, act){
    const code=qs("store_code"); if(!code){ toast("缺少参数 store_code", false); return; }
    fetch(`${API_BASE}/record.php`,{
      method:"POST", headers:{"Content-Type":"application/json;charset=utf-8"}, credentials:"same-origin",
      body:JSON.stringify({store_code:code, gender_age_key:key, action_key:act})
    }).then(r=>r.json()).then(res=>{
      if(res && res.result==="ok"){ toast("已记录", true); loadStats(); }
      else { toast((res && res.message) || "记录失败", false); }
    }).catch(()=>toast("记录失败", false));
  }

  function undoLast(){
    const code=qs("store_code"); if(!code){ toast("缺少参数 store_code", false); return; }
    fetch(`${API_BASE}/undo.php`,{
      method:"POST", headers:{"Content-Type":"application/json;charset=utf-8"}, credentials:"same-origin",
      body:JSON.stringify({store_code:code})
    }).then(r=>r.json()).then(res=>{
      if(res && res.result==="ok"){
        toast("已撤销一条", true);
        loadStats();
      }else if(res && res.code==="nothing_to_undo"){
        toast("没有可撤销的记录", false);
      }else{
        toast((res && res.message) || "撤销失败", false);
      }
    }).catch(()=>toast("撤销失败", false));
  }
  window.undoLast = undoLast; // for button

  function bindButtons(){
    $$(".btn-rec").forEach(btn=>{
      btn.addEventListener("click", ev=>{
        const key=ev.currentTarget.getAttribute("data-key");
        const act=ev.currentTarget.getAttribute("data-action");
        if(key && act) recordOnce(key, act);
      });
    });
    const refresh=$("#refreshBtn"); if(refresh) refresh.addEventListener("click", loadStats);
    const exportBtn=$("#exportBtn"); if(exportBtn) exportBtn.addEventListener("click", ()=>{
      const code=qs("store_code"); if(!code){ toast("缺少参数 store_code", false); return; }
      const date=todayYmd();
      window.open(`${API_BASE}/export.php?store_code=${encodeURIComponent(code)}&date=${encodeURIComponent(date)}`,"_blank");
    });
    const undoBtn=$("#undoBtn"); if(undoBtn) undoBtn.addEventListener("click", undoLast);
  }

  function bindHotkeys(){
    const map={"1":"young_female","2":"middle_female","3":"senior_female","4":"young_male","5":"middle_male","6":"senior_male"};
    document.addEventListener("keydown", (e)=>{
      const tag=(e.target && e.target.tagName || "").toUpperCase();
      if(tag==="INPUT" || tag==="TEXTAREA" || tag==="SELECT") return;
      if(e.ctrlKey || e.metaKey || e.altKey) return;

      if(e.key==="Backspace"){ e.preventDefault(); undoLast(); return; }

      const key=map[e.key]; if(!key) return;
      e.preventDefault();
      recordOnce(key, e.shiftKey ? "leave" : "enter");
    });
  }

  function init(){
    if(!document.getElementById("statsBody")) return;
    renderStore(); startClock(); bindButtons(); bindHotkeys(); loadStats();
  }
  if(document.readyState==="loading"){ document.addEventListener("DOMContentLoaded", init); } else { init(); }
})();
