(() => {
 const root=document.getElementById('booking-calendar'); if(!root)return;
 const input=document.getElementById('tanggal-booking');
 const start=root.dataset.minDate||new Date().toISOString().slice(0,10);
 const init=()=>{if(!window.FullCalendar){root.innerHTML='<p class="muted">Kalender tidak dapat dimuat. Silakan gunakan pilihan tanggal di bawah.</p>';return;}
 const cal=new FullCalendar.Calendar(root,{initialView:'dayGridMonth',initialDate:input?.value||start,locale:'id',firstDay:1,height:'auto',validRange:{start},headerToolbar:{left:'prev,next today',center:'title',right:''},buttonText:{today:'Hari ini'},events:(info,ok,fail)=>{const u=new URL(root.dataset.eventsUrl,location.href);u.searchParams.set('start',info.startStr);u.searchParams.set('end',info.endStr);fetch(u).then(r=>r.json()).then(ok).catch(fail);},dateClick(info){if(info.dateStr<start)return;if(input)input.value=info.dateStr;root.querySelectorAll('.fc-daygrid-day').forEach(d=>d.classList.remove('booking-date-selected'));info.dayEl.classList.add('booking-date-selected');}});cal.render();
 if(input){input.addEventListener('change',()=>{if(input.value)cal.gotoDate(input.value);});}
 };
 if(window.FullCalendar)init();else window.addEventListener('load',init,{once:true});
})();
