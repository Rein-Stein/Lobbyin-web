(() => {
  const NS='http://www.w3.org/2000/svg';
  const layouts={
    1:{rooms:[['leftTop',48,78,330,82],['rightTop',442,78,330,82],['rightBottom',442,250,330,105]],corridor:[378,78,64,277],extras:[['LIFT',48,180,330,175],['LAB PEMROGRAMAN',442,180,330,175]]},
    2:{rooms:[['leftTop',48,65,330,72],['rightMid',442,150,330,72]],corridor:[378,65,64,290],extras:[['PRODI TI',48,145,330,72],['LIFT',48,225,330,55],['TOILET PEREMPUAN',48,285,330,42],['TOILET LAKI-LAKI',48,332,330,35],['TANGGA',442,65,330,72],['TANGGA',442,235,330,55],['PRODI TEKNIK GEOLOGI',442,295,330,72]]},
    3:{rooms:[['leftTop',48,65,330,72],['leftMid',48,145,330,72],['rightTop',442,65,330,72],['rightMid',442,145,330,72]],corridor:[378,65,64,290],extras:[['LIFT',48,225,330,55],['TOILET PEREMPUAN',48,285,330,35],['TOILET LAKI-LAKI',48,325,330,35],['TANGGA',442,225,330,55],['LAB HARDWARE',442,285,330,75]]}
  };
  const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  function init(widget){
    const rooms=JSON.parse(widget.querySelector('[data-fp-rooms]')?.textContent||'[]');
    const building=widget.querySelector('[data-fp-building]'), floor=widget.querySelector('[data-fp-floor]'), svg=widget.querySelector('[data-fp-svg]'), detail=widget.querySelector('[data-fp-detail]');
    if(!building||!floor||!svg)return;
    const date=widget.dataset.date||new Date().toISOString().slice(0,10), mode=widget.dataset.mode||'browse';
    let availability={}, selected=0;
    const el=(tag,attrs={},text='')=>{const n=document.createElementNS(NS,tag);Object.entries(attrs).forEach(([k,v])=>n.setAttribute(k,v));if(text)n.textContent=text;return n;};
    const name=r=>String(r.nama_ruangan||'').toUpperCase();
    const positions=(f)=>{
      if(Number(f)===1)return r=>name(r).includes('1.02')?'leftTop':name(r).includes('1.01')?'rightTop':null;
      if(Number(f)===2)return r=>name(r).includes('2.01')?'leftTop':name(r).includes('2.02')?'rightMid':null;
      if(Number(f)===3)return r=>name(r).includes('3.02')?'leftTop':name(r).includes('3.01')?'leftMid':name(r).includes('3.03')?'rightTop':name(r).includes('3.04')?'rightMid':null;
      return ()=>null;
    };
    function draw(){
      const b=building.value, fl=Number(floor.value), visible=rooms.filter(r=>String(r.gedung_id)===String(b)&&Number(r.lantai)===fl);
      const layout=layouts[fl]||layouts[1], slots=layout.rooms, getPos=positions(fl); svg.replaceChildren();
      svg.append(el('rect',{x:8,y:8,width:804,height:414,rx:18,class:'fp-bg'}));
      svg.append(el('text',{x:30,y:40,class:'fp-title'},`${building.selectedOptions[0]?.text||'Gedung'} · Lantai ${fl}`));
      const [cx,cy,cw,ch]=layout.corridor; svg.append(el('rect',{x:cx,y:cy,width:cw,height:ch,class:'fp-corridor'}));
      svg.append(el('text',{x:cx+cw/2,y:cy+ch/2,transform:`rotate(-90 ${cx+cw/2} ${cy+ch/2})`,'text-anchor':'middle',class:'fp-corridor-label'},'K O R I D O R'));
      (layout.extras||[]).forEach(([label,x,y,w,h])=>{svg.append(el('rect',{x,y,width:w,height:h,class:'fp-extra'}));svg.append(el('text',{x:x+w/2,y:y+h/2+5,'text-anchor':'middle',class:'fp-extra-label'},label));});
      const used=new Set();
      visible.forEach(r=>{const key=getPos(r),slot=slots.find(s=>s[0]===key&&!used.has(key)); if(!slot)return; used.add(key); const [,x,y,w,h]=slot, a=availability[r.id]||{}, busy=(a.status==='penuh'), partial=(a.status==='sebagian'), isSelected=Number(r.id)===selected;
        const g=el('g',{class:`fp-room ${busy?'is-busy':partial?'is-partial':'is-free'} ${isSelected?'is-selected':''}`,tabindex:'0',role:'button','aria-label':`${r.nama_ruangan}: ${busy?'terisi':'tersedia'}`});
        g.append(el('rect',{x,y,width:w,height:h,rx:5}));g.append(el('text',{x:x+w/2,y:y+h/2-4,'text-anchor':'middle',class:'fp-room-name'},r.nama_ruangan));g.append(el('text',{x:x+w/2,y:y+h/2+19,'text-anchor':'middle',class:'fp-room-status'},busy?'PENUH':partial?'SEBAGIAN TERISI':'TERSEDIA'));
        const choose=()=>{selected=Number(r.id); if(mode==='booking'&&!busy){const url=new URL(window.location.href);url.searchParams.set('step','sesi');url.searchParams.set('tanggal',date);url.searchParams.set('gedung_id',b);url.searchParams.set('lantai',fl);url.searchParams.set('ruangan_id',r.id);window.location.href=url.toString();return;} detail.innerHTML=`<strong>${esc(r.nama_ruangan)}</strong><span>${esc(r.nama_gedung||'')} · Lantai ${fl} · ${Number(r.kapasitas||0)} orang</span><span>${esc(r.fasilitas||'Fasilitas belum diisi')}</span><span>Status: ${busy?'Penuh / terisi':partial?'Sebagian sesi terisi':'Tersedia'}</span>${r.catatan_penggunaan?`<span class="fp-note">Catatan: ${esc(r.catatan_penggunaan)}</span>`:''}`;draw();};
        g.addEventListener('click',choose);g.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();choose();}});svg.append(g);
      });
      if(!visible.length)svg.append(el('text',{x:410,y:390,'text-anchor':'middle',class:'fp-empty'},'Belum ada ruangan terdaftar di lantai ini.'));
      if(mode!=='booking'&&detail&&!selected)detail.textContent='Pilih ruangan pada denah untuk melihat informasi.';
    }
    function load(){const url=new URL(widget.dataset.availabilityUrl,location.href);url.searchParams.set('tanggal',date);url.searchParams.set('gedung_id',building.value);url.searchParams.set('lantai',floor.value);fetch(url,{headers:{Accept:'application/json'}}).then(r=>r.ok?r.json():{}).then(d=>{availability=d.rooms||{};draw();}).catch(draw);}
    building.addEventListener('change',()=>{selected=0;load();});floor.addEventListener('change',()=>{selected=0;load();});
    load();
  }
  document.querySelectorAll('[data-floorplan-widget]').forEach(init);
})();
