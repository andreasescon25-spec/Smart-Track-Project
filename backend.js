(() => {
  "use strict";
  const API = "backend/";
  const page = document.body.dataset.page || "";
  const $ = (s, root=document) => root.querySelector(s);
  const $$ = (s, root=document) => [...root.querySelectorAll(s)];
  const peso = n => "₱" + Number(n || 0).toLocaleString("en-PH",{minimumFractionDigits:2,maximumFractionDigits:2});
  const esc = s => String(s ?? "").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
  const dateText = s => s ? new Date(String(s).replace(" ","T")).toLocaleString("en-PH",{dateStyle:"medium",timeStyle:"short"}) : "—";
  const message = (text, type="success") => {
    const el=$("#app-message");
    if (!el) { if(text) alert(text); return; }
    el.textContent=text; el.className=`app-message show ${type}`;
  };
  async function request(url, options={}) {
    const res=await fetch(API+url,{credentials:"same-origin",headers:{"Content-Type":"application/json",...(options.headers||{})},...options});
    let data={}; try{data=await res.json()}catch(e){}
    if(!res.ok || data.success===false) throw new Error(data.message || `Request failed (${res.status})`);
    return data;
  }
  const send=(url,body)=>request(url,{method:"POST",body:JSON.stringify(body)});
  function formData(form){return Object.fromEntries(new FormData(form).entries())}
  function openModal(id){const m=$("#"+id); if(m){m.classList.add("show");m.style.display="flex"}}
  function closeModal(el){const m=el.closest(".modal-backdrop"); if(m){m.classList.remove("show");m.style.display="none"}}
  function setText(el,value){if(el)el.textContent=value}
  async function session(){
    const d=await request("index.php?action=me");
    $$(".active-store-name").forEach(x=>setText(x,d.user.store_name));
    $$(".active-store-location").forEach(x=>setText(x,""));
    setText($("#session-user-name"),d.user.full_name);
    setText($("#session-user-role"),"Store Assistant");
    $$(".top-avatar,.avatar").forEach(x=>{if(x.textContent.trim()==="AS")x.textContent=(d.user.full_name||"ST").split(/\s+/).map(v=>v[0]).join("").slice(0,2).toUpperCase()});
    return d.user;
  }
  async function guard(){
    try{return await session()}catch(e){location.href="index.html";return null}
  }
  function wireCommon(){
    $$("[data-modal]").forEach(b=>b.addEventListener("click",()=>openModal(b.dataset.modal)));
    $$("[data-close]").forEach(b=>b.addEventListener("click",()=>closeModal(b)));
    $$(".modal-backdrop").forEach(m=>m.addEventListener("click",e=>{if(e.target===m){m.classList.remove("show");m.style.display="none"}}));
    $$("[data-logout]").forEach(b=>b.addEventListener("click",async()=>{try{await send("index.php?action=logout",{});location.href="index.html"}catch(e){message(e.message,"error")}}));
    const menu=$("#mobileMenu"); if(menu)menu.addEventListener("click",()=>$("#sidebar")?.classList.toggle("open"));
    const date=$("#currentDate"); if(date)date.textContent=new Date().toLocaleDateString("en-PH",{dateStyle:"full"});
    $$(".nav a[data-page]").forEach(a=>{if(a.dataset.page===page)a.classList.add("active")});
  }
  async function loginPage(){
    const login=$("#loginForm"), reg=$("#registerForm");
    $("#showRegister")?.addEventListener("click",()=>{login?.classList.add("hidden");reg?.classList.remove("hidden")});
    $("#showLogin")?.addEventListener("click",()=>{reg?.classList.add("hidden");login?.classList.remove("hidden")});
    login?.addEventListener("submit",async e=>{
      e.preventDefault(); const b=login.querySelector("button[type=submit]"); b.disabled=true;
      try{const d=await send("index.php?action=login",formData(login));location.href=d.redirect||"dashboard.html"}
      catch(err){alert(err.message)}finally{b.disabled=false}
    });
    reg?.addEventListener("submit",async e=>{
      e.preventDefault(); const b=reg.querySelector("button[type=submit]"); b.disabled=true;
      try{const d=await send("index.php?action=register",formData(reg));location.href=d.redirect||"dashboard.html"}
      catch(err){alert(err.message)}finally{b.disabled=false}
    });
  }
  async function cashflowPage(){
    const load=async()=>{
      const [list,sum]=await Promise.all([request("cashflow.php?action=list"),request("cashflow.php?action=summary")]);
      const rows=$("#cashflowRows"); if(rows)rows.innerHTML=list.transactions.map(t=>`<tr data-type="${esc(t.type)}" data-method="${esc(t.payment_method)}" data-category="${esc(t.category)}"><td>${esc(dateText(t.transaction_date))}</td><td>CF-${String(t.id).padStart(6,"0")}</td><td>${esc(t.category)}</td><td>${esc(t.payment_method)}</td><td>—</td><td><strong>${esc(t.description||"—")}</strong></td><td class="${t.type==="income"?"positive-text":"negative-text"}">${t.type==="expense"?"−":"+"}${peso(t.amount)}</td></tr>`).join("") || `<tr><td colspan="7" class="empty-state">No transactions recorded yet.</td></tr>`;
      const s=sum.summary; const vals=[s.cash_in,s.cash_out,s.net_cashflow];
      $$("[data-cashflow-stat]").forEach(el=>{el.textContent=peso(vals[Number(el.dataset.cashflowStat)]||0)});
      const count=$(".tab-row .tab span"); if(count)count.textContent=list.transactions.length;
      filterRows();
    };
    const filterRows=()=>{
      const q=($("#cashflowSearch")?.value||"").toLowerCase(), method=$("#cashflowMethodFilter")?.value||"";
      $$("#cashflowRows tr").forEach(r=>r.hidden=!(r.textContent.toLowerCase().includes(q) && (!method||method.includes("All")||r.dataset.method===method)));
    };
    $("#cashflowSearch")?.addEventListener("input",filterRows);
    $("#cashflowMethodFilter")?.addEventListener("change",filterRows);
    $("#clearFilters")?.addEventListener("click",()=>{$("#cashflowSearch").value="";$("#cashflowMethodFilter").selectedIndex=0;filterRows()});
    $("#cashflowForm")?.addEventListener("submit",async e=>{
      e.preventDefault();const f=e.currentTarget;
      try{await send("cashflow.php?action=create",formData(f));f.reset();($("#cashflowModal")&&( $("#cashflowModal").classList.remove("show"), $("#cashflowModal").style.display="none"));message("Transaction saved.");await load()}
      catch(err){message(err.message,"error")}
    });
    await load();
  }
  async function creditPage(){
    let credits=[];
    const load=async()=>{
      const d=await request("credit.php?action=list");credits=d.credits;
      const rows=$("#creditRows");
      if(rows)rows.innerHTML=credits.map(c=>{
        const overdue=c.due_date && new Date(c.due_date+"T23:59:59")<new Date() && c.balance>0;
        const status=overdue?"Overdue":c.status;
        return `<tr><td><strong>${esc(c.customer_name)}</strong><small>CR-${String(c.id).padStart(3,"0")}</small></td><td>${esc(c.contact_number||"—")}</td><td><strong>${peso(c.balance)}</strong><small>Original: ${peso(c.amount_due)}</small></td><td>${esc(c.amount_paid>0?"Payment recorded":"—")}</td><td>${esc(c.due_date||"—")}</td><td><span class="pill ${status==="Overdue"?"pill-danger":""}">${status}</span></td><td><button class="btn btn-outline" data-pay-id="${c.id}" ${c.balance<=0?"disabled":""}>Record Payment</button></td></tr>`;
      }).join("")||`<tr><td colspan="7" class="empty-state">No customer credit records yet.</td></tr>`;
      const outstanding=credits.reduce((a,c)=>a+Number(c.balance),0);
      const paid=credits.reduce((a,c)=>a+Number(c.amount_paid),0);
      const overdueCount=credits.filter(c=>c.due_date&&new Date(c.due_date+"T23:59:59")<new Date()&&c.balance>0).length;
      const values=[outstanding,paid,overdueCount];
      $$("[data-credit-stat]").forEach(el=>el.textContent=Number(el.dataset.creditStat)===2?String(values[2]):peso(values[Number(el.dataset.creditStat)]));
      filter();
    };
    const filter=()=>{
      const q=($("#creditSearch")?.value||"").toLowerCase(), status=$("#creditStatusFilter")?.value||"All";
      $$("#creditRows tr").forEach(r=>r.hidden=!(r.textContent.toLowerCase().includes(q)&&(status==="All"||r.textContent.includes(status))));
    };
    $("#creditSearch")?.addEventListener("input",filter);$("#creditStatusFilter")?.addEventListener("change",filter);
    $("#creditCreateForm")?.addEventListener("submit",async e=>{
      e.preventDefault();const f=e.currentTarget;
      try{await send("credit.php?action=create",formData(f));f.reset();($("#customerModal")&&( $("#customerModal").classList.remove("show"), $("#customerModal").style.display="none"));message("Customer debt saved.");await load()}
      catch(err){message(err.message,"error")}
    });
    $("#creditRows")?.addEventListener("click",e=>{
      const b=e.target.closest("[data-pay-id]");if(!b)return;
      const c=credits.find(x=>x.id===Number(b.dataset.payId));if(!c)return;
      $("#paymentCustomer").textContent=`${c.customer_name} · Outstanding balance ${peso(c.balance)}`;
      $("#creditPayForm").dataset.creditId=c.id;openModal("paymentModal");
    });
    $("#creditPayForm")?.addEventListener("submit",async e=>{
      e.preventDefault();const f=e.currentTarget;
      try{await send("credit.php?action=pay",{...formData(f),credit_id:Number(f.dataset.creditId)});f.reset();($("#paymentModal")&&( $("#paymentModal").classList.remove("show"), $("#paymentModal").style.display="none"));message("Payment recorded and cashflow updated.");await load()}
      catch(err){message(err.message,"error")}
    });
    await load();
  }
  async function inventoryPage(){
    let products=[];
    const load=async()=>{
      const d=await request("inventory.php?action=list");products=d.products;
      const rows=$("#inventoryRows");
      if(rows)rows.innerHTML=products.filter(p=>p.status==="active").map(p=>`<tr><td><span class="product-emoji">📦</span></td><td><strong>${esc(p.name)}</strong><small>Reorder at ${p.reorder_level} units</small></td><td>${esc(p.category||"—")}</td><td>${esc(p.sku||"—")}</td><td><strong>${p.stock_quantity} units</strong><small class="${p.stock_quantity<=p.reorder_level?"negative-text":"positive-text"}">● ${p.stock_quantity<=p.reorder_level?"Low Stock":"In Stock"}</small></td><td>${peso(p.cost_price)}</td><td>${peso(p.selling_price)}</td><td class="row-actions"><button class="btn btn-outline" data-edit-product="${p.id}">Edit</button><button class="btn btn-outline" data-delete-product="${p.id}">Archive</button></td></tr>`).join("")||`<tr><td colspan="8" class="empty-state">No inventory items yet. Add your first item.</td></tr>`;
      const active=products.filter(p=>p.status==="active");
      const values=[active.reduce((a,p)=>a+Number(p.stock_quantity)*Number(p.cost_price),0),active.reduce((a,p)=>a+Number(p.stock_quantity),0),active.filter(p=>p.stock_quantity<=p.reorder_level).length];
      $$("[data-inventory-stat]").forEach(el=>el.textContent=Number(el.dataset.inventoryStat)===0?peso(values[0]):String(values[Number(el.dataset.inventoryStat)]));
      filter();
    };
    const filter=()=>{const q=($("#inventorySearch")?.value||"").toLowerCase();$$("#inventoryRows tr").forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(q))};
    $("#inventorySearch")?.addEventListener("input",filter);
    $("#productForm")?.addEventListener("submit",async e=>{
      e.preventDefault();const f=e.currentTarget, data=formData(f);
      try{
        if(f.dataset.editId){data.id=Number(f.dataset.editId);await send("inventory.php?action=update",data)}
        else await send("inventory.php?action=create",data);
        f.reset();delete f.dataset.editId;($("#productModal")&&( $("#productModal").classList.remove("show"), $("#productModal").style.display="none"));message("Inventory item saved.");await load()
      }catch(err){message(err.message,"error")}
    });
    $("#inventoryRows")?.addEventListener("click",async e=>{
      const edit=e.target.closest("[data-edit-product]"),del=e.target.closest("[data-delete-product]");
      if(edit){
        const p=products.find(x=>x.id===Number(edit.dataset.editProduct));if(!p)return;
        const f=$("#productForm");f.dataset.editId=p.id;
        ["name","category","cost_price","selling_price","stock_quantity","reorder_level"].forEach(k=>{const el=f.elements[k];if(el)el.value=p[k]??""});
        $("#productModal h2").textContent="Edit Inventory Item";openModal("productModal");
      }
      if(del&&confirm("Archive this inventory item?")){try{await send("inventory.php?action=delete",{id:Number(del.dataset.deleteProduct)});message("Item archived.");await load()}catch(err){message(err.message,"error")}}
    });
    await load();
  }
  async function dashboardPage(){
    const d=await request("dashboard.php"),s=d.summary;
    const vals=[s.today_net_cashflow,s.cash_on_hand_total,s.inventory_asset_value];
    $$("[data-dashboard-stat]").forEach(el=>el.textContent=peso(vals[Number(el.dataset.dashboardStat)]||0));
    const chart=$("#dashboardChart");
    if(chart){
      const days=d.daily_cashflow||[],max=Math.max(1,...days.flatMap(x=>[Number(x.income),Number(x.expense)]));
      chart.innerHTML=days.map(x=>`<div class="bar-column"><div class="bars"><span class="bar-income" style="height:${Math.max(2,Number(x.income)/max*100)}%"></span><span class="bar-expense" style="height:${Math.max(2,Number(x.expense)/max*100)}%"></span></div><small>${new Date(x.day+"T00:00:00").toLocaleDateString("en",{weekday:"short"})}</small></div>`).join("")||"<p class='empty-state'>No transactions recorded for the last seven days.</p>";
    }
    const low=$("#dashboardLowStock");
    if(low)low.innerHTML=(d.low_stock||[]).map(p=>`<div class="alert-item"><span class="product-emoji">📦</span><div><strong>${esc(p.name)}</strong><small>${p.stock_quantity} units remaining · Reorder at ${p.reorder_level}</small></div><span class="pill pill-danger">Low</span></div>`).join("")||"<p class='empty-state'>No low-stock products.</p>";
    setText($("#dashboardLowStockCount"),(d.low_stock||[]).length);
    const rows=$("#dashboardRecentRows");
    if(rows)rows.innerHTML=(d.recent_transactions||[]).map(t=>`<tr><td>${esc(dateText(t.transaction_date))}</td><td>CF-${String(t.id).padStart(6,"0")}</td><td>${esc(t.category)}</td><td>${esc(t.payment_method)}</td><td>${esc(t.description||"—")}</td><td><strong class="${t.type==="income"?"positive-text":"negative-text"}">${t.type==="expense"?"−":"+"}${peso(t.amount)}</strong></td></tr>`).join("")||"<tr><td colspan='6' class='empty-state'>No transactions yet.</td></tr>";
  }
  async function reportsPage(){
    const period=$("#reportPeriod");
    const dates=()=>{
      const now=new Date(),end=now.toISOString().slice(0,10);let start;
      const value=period?.selectedIndex??0;
      if(value===2)start=end;
      else if(value===1){const d=new Date(now);d.setDate(d.getDate()-6);start=d.toISOString().slice(0,10)}
      else start=new Date(now.getFullYear(),now.getMonth(),1).toISOString().slice(0,10);
      return {from:start,to:end};
    };
    const load=async()=>{
      const {from,to}=dates(),d=await request(`report.php?from=${from}&to=${to}`),s=d.summary;
      const vals=[s.total_income,s.net_cashflow,s.total_expenses];
      $$("[data-report-stat]").forEach(el=>el.textContent=peso(vals[Number(el.dataset.reportStat)]||0));
      const rows=$("#reportSummaryRows");
      if(rows)rows.innerHTML=`<tr><td>Total Income</td><td>${peso(s.total_income)}</td></tr><tr><td>Total Expenses</td><td>${peso(s.total_expenses)}</td></tr><tr><td>Net Cashflow</td><td>${peso(s.net_cashflow)}</td></tr><tr><td>Outstanding Customer Credit</td><td>${peso(s.outstanding_credit)}</td></tr><tr><td>Transaction Count</td><td>${s.transaction_count}</td></tr>`;
      const bars=$("#reportBars"),daily=d.daily||[],max=Math.max(1,...daily.flatMap(x=>[Number(x.income),Number(x.expenses)]));
      if(bars)bars.innerHTML=daily.map(x=>`<div class="report-bar-group"><div class="report-bar-stack"><i class="revenue-line" style="height:${Math.max(2,Number(x.income)/max*100)}%"></i><i class="cogs-bar" style="height:${Math.max(2,Number(x.expenses)/max*100)}%"></i></div><small>${esc(x.day.slice(5))}</small></div>`).join("")||"<p class='empty-state'>No report data for this period.</p>";
      const sum=$("#reportChartSummary");if(sum)sum.innerHTML=`<span>Income ${peso(s.total_income)}</span><span>Expenses ${peso(s.total_expenses)}</span>`;
    };
    period?.addEventListener("change",()=>load().catch(e=>message(e.message,"error")));
    await load();
  }
  async function settingsPage(){
    const d=await request("settings.php?action=get"),s=d.settings,f=$("#settingsForm");
    if(f){f.elements.name.value=s.name||"";f.elements.location.value=s.location||"";f.elements.currency.value=s.currency||"PHP";f.elements.receipt_header.value=s.receipt_header||""}
    f?.addEventListener("submit",async e=>{
      e.preventDefault();try{await send("settings.php?action=update",formData(f));message("Store settings saved.");$$(".active-store-name").forEach(x=>x.textContent=f.elements.name.value)}catch(err){message(err.message,"error")}
    });
    $$(".settings-tab").forEach(btn=>btn.addEventListener("click",()=>{
      $$(".settings-tab").forEach(x=>x.classList.toggle("active",x===btn));
      $$(".settings-content").forEach(x=>x.classList.toggle("hidden",x.id!=="settings-"+btn.dataset.settings));
    }));
  }
  document.addEventListener("DOMContentLoaded",async()=>{
    wireCommon();
    if(page==="index"){loginPage();return}
    const user=await guard();if(!user)return;
    try{
      if(page==="cashflow")await cashflowPage();
      if(page==="credit")await creditPage();
      if(page==="inventory")await inventoryPage();
      if(page==="dashboard")await dashboardPage();
      if(page==="reports")await reportsPage();
      if(page==="settings")await settingsPage();
    }catch(e){message(e.message,"error")}
  });
})();