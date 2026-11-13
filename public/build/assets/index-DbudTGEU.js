import{G as ye,k as p,C as he,X as Q,q as P,A as T,Z as we,c as ee,w as u,a as t,o as c,b,i as f,t as r,d as V,n as _,f as a,u as o,K as ke,v as w,F as Ce,r as Ve,y as D}from"./app-B1ORyZj2.js";import{A as $e}from"./AuthenticatedLayout-wsL0QJLK.js";import{s as x,c as Se}from"./index-QPC4SS1w.js";import{s as Me}from"./index-CscoTSVY.js";import{s as $}from"./index-BUEnFmtV.js";import{s as Te,a as v}from"./index-sjOMdVkH.js";import{s as W}from"./index-9oSAtOBB.js";import{s as H}from"./index-DX1WxL5G.js";import{s as Ue}from"./index-wsgFHooz.js";import{s as te}from"./index-DYDN75rX.js";import{d as Ae}from"./debounce-DGDxSFx6.js";import{_ as De}from"./_plugin-vue_export-helper-DlAUqK2U.js";import"./index-CkjBUveN.js";import"./index-BxcuXK9C.js";import"./index-FRDbxUqx.js";import"./index-NIuudS9M.js";import"./index-B0EFVm_h.js";import"./index-BvPDF9hU.js";const Ne={class:"py-12"},je={class:"max-w-7xl mx-auto sm:px-6 lg:px-8"},Re={class:"flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6"},ze={class:"flex flex-wrap items-center gap-2.5 shrink-0"},Ge={class:"grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6"},_e={class:"text-xl md:text-2xl font-bold text-sky-950"},Ee={class:"text-xl md:text-2xl font-bold text-emerald-600"},Fe={class:"text-xl md:text-2xl font-bold text-purple-700"},Le={class:"text-xl md:text-2xl font-bold text-indigo-700"},qe={class:"bg-white overflow-hidden shadow-sm rounded-lg mb-6"},Oe={class:"p-4"},Ie={class:"grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end"},Be={class:"relative w-full"},We={key:0,class:"mb-4 bg-sky-50 border border-sky-200 rounded-xl p-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs"},He={class:"flex items-center gap-2 text-xs sm:text-sm text-sky-950 font-medium"},Ke={class:"w-6 h-6 rounded-full bg-sky-800 text-white flex items-center justify-center font-bold text-xs"},Xe={class:"flex items-center gap-2"},Ye={class:"bg-white overflow-hidden shadow-sm rounded-lg"},Ze={class:"p-4 md:p-6"},Je={class:"w-10 h-12 rounded bg-slate-100 flex items-center justify-center overflow-hidden border border-slate-200 shadow-2xs"},Qe=["src","alt"],Pe={key:1,class:"pi pi-user text-slate-400 text-base"},et={class:"flex flex-col gap-0.5"},tt={key:0,class:"text-[11px] text-slate-600 font-mono font-medium"},st={class:"flex items-center gap-1.5"},lt={key:0,class:"text-[11px] text-slate-400 block font-mono"},it={class:"text-xs space-y-0.5"},ot=["title"],at={key:0,class:"text-sky-800 flex items-center gap-1 font-medium"},rt=["title"],nt={class:"truncate max-w-[170px]"},dt={class:"text-xs text-slate-700"},ut={class:"text-xs text-slate-700"},pt={class:"font-medium"},mt={class:"text-slate-400 block text-[11px]"},ct={class:"flex gap-1"},ft={class:"flex items-center gap-3 mb-4"},xt={class:"text-gray-700 text-sm"},gt={class:"flex justify-end gap-2"},bt={class:"space-y-4"},vt={class:"flex items-center gap-2"},yt={class:"flex items-center gap-2"},ht={class:"flex justify-end gap-2"},wt={class:"space-y-4 text-xs"},kt={class:"p-3 bg-sky-50 border border-sky-200 rounded-lg text-sky-900 flex items-center gap-3"},Ct={class:"font-bold text-sm"},Vt={class:"block font-bold text-slate-700 mb-1.5 uppercase tracking-wide"},$t={class:"flex flex-wrap gap-1.5 max-h-36 overflow-y-auto p-2 bg-slate-50 rounded-lg border border-slate-200"},St={class:"font-bold text-sky-900"},Mt={class:"font-mono text-[10px] text-slate-500"},Tt=["onClick"],Ut={class:"grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1"},At={class:"grid grid-cols-1 sm:grid-cols-3 gap-3"},Dt={class:"sm:col-span-2"},Nt={class:"flex justify-between items-center w-full pt-3 border-t"},jt={__name:"index",props:{militaires:{type:Object,required:!0},statistiques:{type:Object,required:!0},filters:{type:Object,default:()=>({})},grades:{type:Array,default:()=>[]},regions:{type:Array,default:()=>[]},positions:{type:Array,default:()=>[]}},setup(k){const E=ye(),N=p(!1),U=p(!1),S=p(null),A=p(!1),F=p(!1),d=p([]),M=p(!1),j=p("Colonel Moussa Ousmane DAO"),R=p("Sous-directeur des Ressources Humaines"),L=p("Chevalier de l'Ordre National"),q=p("Constitution d'un Dossier Administratif."),O=p("3721/2 GRM-SDRH-DAGP."),se=p(new Date().toLocaleDateString("fr-FR",{day:"2-digit",month:"long",year:"numeric"})),K=()=>{d.value.length!==0&&(M.value=!0)},le=l=>{d.value=[l],M.value=!0},ie=l=>{d.value=d.value.filter(e=>e.id!==l),d.value.length===0&&(M.value=!1)},m=l=>l==null?"":String(l).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),oe=()=>{if(!d.value||d.value.length===0)return;const l=document.createElement("iframe");l.style.position="fixed",l.style.right="0",l.style.bottom="0",l.style.width="0",l.style.height="0",l.style.border="0",document.body.appendChild(l);const e=l.contentWindow.document;e.open();const h=d.value.map(s=>`
        <div class="certificat-page">
            <div class="header-flex">
                <div class="header-left">
                    <div>Ministère de la Défense et<br>des Anciens Combattants</div>
                    <div class="stars">***************</div>
                    <div>Gendarmerie Nationale</div>
                    <div class="stars">***********</div>
                    <div>Direction Générale</div>
                    <div class="num-ref">N° ${m(O.value)}</div>
                </div>
                <div class="header-right">
                    <div>République du Mali</div>
                    <div class="devise">Un Peuple – Un But – Une Foi</div>
                    <div class="stars">***************</div>
                    <div class="date-loc">Bamako, le <strong>${m(se.value)}</strong></div>
                </div>
            </div>

            <div class="cert-title">
                <h1>Certificat de Présence au Corps</h1>
            </div>

            <div class="cert-body">
                Nous, soussignés, <strong>${m(j.value)}</strong>, 
                ${m(R.value)} de la Gendarmerie Nationale, certifions que l'<strong>${m(s.grade_actuel||"")} ${m(s.prenom||"")} ${m(s.nom||"")}</strong> 
                matricule <strong>${m(s.matricule||"")}</strong>${s.mle_grm?" (MLE GRM : "+m(s.mle_grm)+")":""}, 
                est en service à la Gendarmerie nationale.
            </div>

            <div class="cert-motif">
                <strong>MOTIF</strong> : ${m(q.value)}
            </div>

            <div class="sign-row">
                <div class="sign-box">
                    <div class="sign-title">Le ${m(R.value)}</div>
                    <div class="sign-name">${m(j.value)}</div>
                    <div class="sign-distinction">${m(L.value)}</div>
                </div>
            </div>
        </div>
    `).join("\\n");e.write(`
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <title>Certificats de Présence au Corps</title>
            <style>
                @page {
                    size: A4 portrait;
                    margin: 14mm 20mm 12mm 20mm;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                html, body {
                    margin: 0;
                    padding: 0;
                    background: #ffffff;
                    color: #000000;
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 12pt;
                    line-height: 1.5;
                }
                .certificat-page {
                    width: 100%;
                    max-width: 175mm;
                    margin: 0 auto;
                    page-break-inside: avoid;
                    break-inside: avoid;
                    page-break-after: always;
                    break-after: page;
                    max-height: 265mm;
                }
                .certificat-page:last-child {
                    page-break-after: auto;
                    break-after: auto;
                }
                .header-flex {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                    font-size: 10.5pt;
                    line-height: 1.35;
                    margin-bottom: 12mm;
                }
                .header-left {
                    text-align: center;
                    font-weight: bold;
                    text-transform: uppercase;
                }
                .header-left .stars {
                    font-size: 9pt;
                    letter-spacing: 2px;
                    margin: 2px 0;
                }
                .header-left .num-ref {
                    margin-top: 10px;
                    text-align: left;
                    font-family: 'Courier New', monospace;
                    font-weight: bold;
                    font-size: 10pt;
                }
                .header-right {
                    text-align: center;
                    font-weight: bold;
                    text-transform: uppercase;
                }
                .header-right .devise {
                    font-size: 9.5pt;
                    font-style: italic;
                    text-transform: none;
                    margin-top: 2px;
                }
                .header-right .stars {
                    font-size: 9pt;
                    letter-spacing: 2px;
                    margin: 2px 0;
                }
                .header-right .date-loc {
                    margin-top: 10px;
                    text-align: right;
                    font-weight: normal;
                    text-transform: none;
                    font-size: 10.5pt;
                }
                .cert-title {
                    text-align: center;
                    margin: 10mm 0 12mm 0;
                }
                .cert-title h1 {
                    font-size: 16pt;
                    font-weight: 900;
                    text-transform: uppercase;
                    text-decoration: underline;
                    letter-spacing: 0.8px;
                    margin: 0;
                }
                .cert-body {
                    text-align: justify;
                    font-size: 12pt;
                    line-height: 1.75;
                    text-indent: 10mm;
                    margin: 8mm 0 8mm 0;
                }
                .cert-motif {
                    font-size: 12pt;
                    line-height: 1.6;
                    margin: 8mm 0 10mm 0;
                }
                .cert-motif strong {
                    text-decoration: underline;
                }
                .sign-row {
                    display: flex;
                    justify-content: flex-end;
                    margin-top: 8mm;
                }
                .sign-box {
                    width: 80mm;
                    text-align: center;
                }
                .sign-title {
                    font-weight: bold;
                    font-size: 11pt;
                    margin-bottom: 20mm;
                }
                .sign-name {
                    font-weight: bold;
                    font-size: 11.5pt;
                    text-decoration: underline;
                    margin-bottom: 2mm;
                }
                .sign-distinction {
                    font-size: 10pt;
                    font-style: italic;
                    color: #222;
                }
            </style>
        </head>
        <body>
            ${h}
        </body>
        </html>
    `),e.close(),l.contentWindow.focus(),setTimeout(()=>{l.contentWindow.print(),setTimeout(()=>{document.body.contains(l)&&document.body.removeChild(l)},1500)},400)},I=p([]),B=p([]),X=p([]),Y=[{label:"Tous les statuts",value:"all"},{label:"Actif",value:"actif"},{label:"Retraites N",value:"retraites_n"},{label:"Retraites N+1",value:"retraites_n1"},{label:"Retraité",value:"retraité"},{label:"Déserteur",value:"déserteur"},{label:"Décédé",value:"décédé"},{label:"Formation",value:"formation"},{label:"Stage",value:"stage"}],y=k,ae=l=>!l&&l!==0?"0 an":`${Math.floor(l)} ans`;he(()=>{I.value=[{label:"Tous les grades",value:null},...y.grades.map(l=>({label:l.nom_grade,value:l.nom_grade}))],B.value=[{label:"Toutes les régions",value:null},...y.regions.map(l=>({label:l,value:l}))],X.value=[{label:"Toutes les positions",value:null},...y.positions.map(l=>({label:l,value:l}))]});const i=Q({search:y.filters?.search||"",grade:y.filters?.grade||null,region:y.filters?.region||null,position:y.filters?.position||null,statut:y.filters?.statut||"actif"}),z=l=>{i.statut=l,C(1)},n=Q({grade:null,region:null,statut:null,useCurrentFilters:!0,includeSearch:!0}),Z=Ae(()=>{C(1)},500),re=()=>{Z()},G=()=>{C(1)};P(()=>i.search,()=>Z()),P([()=>i.grade,()=>i.region,()=>i.position,()=>i.statut],()=>C(1));const ne=l=>({actif:{background:"#22c55e",color:"#ffffff"},retraité:{background:"#64748b",color:"#ffffff"},déserteur:{background:"#ef4444",color:"#ffffff"},décédé:{background:"#1e293b",color:"#ffffff"},formation:{background:"#0284c7",color:"#ffffff"},stage:{background:"#f59e0b",color:"#ffffff"}})[l]||{background:"#64748b",color:"#ffffff"},C=(l=1)=>{N.value=!0,T.get(route("militaires.index"),{page:l,search:i.search,grade:i.grade,region:i.region,position:i.position,statut:i.statut},{preserveState:!0,preserveScroll:!0,onSuccess:()=>{N.value=!1},onError:()=>{N.value=!1,E.add({severity:"error",summary:"Erreur",detail:"Impossible de charger les militaires",life:3e3})}})},de=()=>{i.search="",i.grade=null,i.region=null,i.position=null,i.statut="actif",C(1)},ue=l=>pe(l.page+1),pe=l=>{l>=1&&l<=y.militaires.last_page&&C(l)},J=l=>T.visit(route("militaires.show",l)),me=l=>T.visit(route("militaires.edit",l)),ce=()=>T.visit(route("militaires.create")),fe=()=>T.visit(route("militaires.import")),xe=()=>{n.grade=i.grade,n.region=i.region,n.statut=i.statut,n.useCurrentFilters=!0,n.includeSearch=!0,A.value=!0},ge=()=>{F.value=!0;let l={};n.useCurrentFilters?(i.search&&(l.search=i.search),i.grade&&(l.grade=i.grade),i.region&&(l.region=i.region),i.statut&&(l.statut=i.statut)):(n.includeSearch&&i.search&&(l.search=i.search),n.grade&&(l.grade=n.grade),n.region&&(l.region=n.region),n.statut&&(l.statut=n.statut)),Object.keys(l).forEach(g=>{(l[g]===null||l[g]===void 0||l[g]==="")&&delete l[g]});const e="/militaires/export",h=new URLSearchParams(l).toString(),s=e+(h?"?"+h:"");window.open(s,"_blank"),F.value=!1,A.value=!1},be=l=>{S.value=l,U.value=!0},ve=()=>{S.value&&T.delete(route("militaires.destroy",S.value.id),{onSuccess:()=>{U.value=!1,S.value=null,E.add({severity:"success",summary:"Succès",detail:"Militaire supprimé avec succès",life:3e3}),C(1)},onError:()=>{E.add({severity:"error",summary:"Erreur",detail:"Impossible de supprimer le militaire",life:3e3})}})};return(l,e)=>{const h=we("tooltip");return c(),ee($e,null,{header:u(()=>[...e[27]||(e[27]=[t("div",{class:"flex items-center justify-between"},[t("h2",{class:"font-semibold text-xl text-white leading-tight"}," Gestion des Militaires — Gendarmerie Nationale ")],-1)])]),default:u(()=>[t("div",Ne,[t("div",je,[t("div",Re,[e[33]||(e[33]=t("div",{class:"min-w-0"},[t("h2",{class:"font-bold text-xl md:text-2xl text-sky-950"},"Gestion des Militaires - Gendarmerie Nationale"),t("p",{class:"text-xs text-slate-500 mt-1"},"Annuaire et suivi du personnel militaire et territorial")],-1)),t("div",ze,[d.value.length>0?(c(),b("button",{key:0,onClick:K,type:"button",class:"px-3.5 py-2 bg-gradient-to-r from-emerald-700 to-emerald-600 text-white rounded-lg font-semibold hover:from-emerald-800 hover:to-emerald-700 transition-all flex items-center gap-2 shadow-xs text-xs sm:text-sm whitespace-nowrap cursor-pointer"},[e[28]||(e[28]=t("i",{class:"pi pi-print text-xs"},null,-1)),e[29]||(e[29]=f()),t("span",null,"Imprimer certificats ("+r(d.value.length)+")",1)])):V("",!0),t("button",{onClick:ce,type:"button",class:"px-3.5 py-2 bg-gradient-to-r from-sky-800 to-sky-700 text-white rounded-lg font-semibold hover:from-sky-900 hover:to-sky-800 transition-all flex items-center gap-2 shadow-xs text-xs sm:text-sm whitespace-nowrap cursor-pointer"},[...e[30]||(e[30]=[t("i",{class:"pi pi-plus text-xs"},null,-1),f(),t("span",null,"Nouveau militaire",-1)])]),t("button",{onClick:fe,type:"button",class:"px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer"},[...e[31]||(e[31]=[t("i",{class:"pi pi-upload text-xs"},null,-1),f(),t("span",null,"Importer Excel",-1)])]),t("button",{onClick:xe,type:"button",class:"px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer"},[...e[32]||(e[32]=[t("i",{class:"pi pi-file-excel text-xs"},null,-1),f(),t("span",null,"Exporter",-1)])])])]),t("div",Ge,[t("div",{onClick:e[0]||(e[0]=s=>z("all")),class:_([i.statut==="all"?"ring-2 ring-sky-800 shadow-md bg-sky-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-sky-900 cursor-pointer transition-all"])},[e[34]||(e[34]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Total militaires"),t("i",{class:"pi pi-users text-sky-800 text-sm"})],-1)),t("div",_e,r(k.statistiques.total),1)],2),t("div",{onClick:e[1]||(e[1]=s=>z("actif")),class:_([i.statut==="actif"?"ring-2 ring-emerald-500 shadow-md bg-emerald-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-emerald-500 cursor-pointer transition-all"])},[e[35]||(e[35]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Militaires actifs"),t("i",{class:"pi pi-check-circle text-emerald-600 text-sm"})],-1)),t("div",Ee,r(k.statistiques.actifs),1)],2),t("div",{onClick:e[2]||(e[2]=s=>z("retraites_n")),class:_([i.statut==="retraites_n"?"ring-2 ring-purple-500 shadow-md bg-purple-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-purple-500 cursor-pointer transition-all"])},[e[36]||(e[36]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Retraites N"),t("i",{class:"pi pi-calendar text-purple-600 text-sm"})],-1)),t("div",Fe,r(k.statistiques.retraites_n??0),1)],2),t("div",{onClick:e[3]||(e[3]=s=>z("retraites_n1")),class:_([i.statut==="retraites_n1"?"ring-2 ring-indigo-500 shadow-md bg-indigo-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-indigo-500 cursor-pointer transition-all"])},[e[37]||(e[37]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Retraites N+1"),t("i",{class:"pi pi-calendar text-indigo-600 text-sm"})],-1)),t("div",Le,r(k.statistiques.retraites_n1??0),1)],2)]),t("div",qe,[t("div",Oe,[t("div",Ie,[t("div",null,[e[39]||(e[39]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Recherche",-1)),t("div",Be,[e[38]||(e[38]=t("i",{class:"pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs z-10"},null,-1)),a(o(Me),{modelValue:i.search,"onUpdate:modelValue":e[4]||(e[4]=s=>i.search=s),placeholder:"Nom, matricule, position, unité...",class:"w-full text-sm !pl-8",onInput:re},null,8,["modelValue"])])]),t("div",null,[e[40]||(e[40]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Grade",-1)),a(o($),{modelValue:i.grade,"onUpdate:modelValue":e[5]||(e[5]=s=>i.grade=s),options:I.value,optionLabel:"label",optionValue:"value",placeholder:"Tous les grades",class:"w-full text-sm",showClear:"",onChange:G},null,8,["modelValue","options"])]),t("div",null,[e[41]||(e[41]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Région",-1)),a(o($),{modelValue:i.region,"onUpdate:modelValue":e[6]||(e[6]=s=>i.region=s),options:B.value,optionLabel:"label",optionValue:"value",placeholder:"Toutes les régions",class:"w-full text-sm",showClear:"",onChange:G},null,8,["modelValue","options"])]),t("div",null,[e[42]||(e[42]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Position / Théâtre",-1)),a(o($),{modelValue:i.position,"onUpdate:modelValue":e[7]||(e[7]=s=>i.position=s),options:X.value,optionLabel:"label",optionValue:"value",placeholder:"Toutes les positions",class:"w-full text-sm",showClear:"",onChange:G},null,8,["modelValue","options"])]),t("div",null,[e[43]||(e[43]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Statut",-1)),a(o($),{modelValue:i.statut,"onUpdate:modelValue":e[8]||(e[8]=s=>i.statut=s),options:Y,optionLabel:"label",optionValue:"value",placeholder:"Tous les statuts",class:"w-full text-sm",showClear:"",onChange:G},null,8,["modelValue"])]),t("div",null,[a(o(x),{label:"Réinitialiser",icon:"pi pi-times",class:"p-button-sm bg-gray-500 hover:bg-gray-600 border-gray-500 text-white w-full",onClick:de})])])])]),d.value.length>0?(c(),b("div",We,[t("div",He,[t("span",Ke,r(d.value.length),1),e[44]||(e[44]=t("span",null,"militaire(s) coché(s) pour impression de certificat de présence",-1))]),t("div",Xe,[t("button",{type:"button",onClick:K,class:"px-3 py-1.5 bg-gradient-to-r from-sky-800 to-sky-700 hover:from-sky-900 hover:to-sky-800 text-white rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-xs cursor-pointer"},[e[45]||(e[45]=t("i",{class:"pi pi-file-check text-xs"},null,-1)),e[46]||(e[46]=f()),t("span",null,"Générer les certificats ("+r(d.value.length)+")",1)]),t("button",{type:"button",onClick:e[9]||(e[9]=s=>d.value=[]),class:"px-2.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-medium cursor-pointer"}," Désélectionner tout ")])])):V("",!0),t("div",Ye,[t("div",Ze,[a(o(Te),{value:k.militaires.data,stripedRows:"",responsiveLayout:"scroll",loading:N.value,paginator:"",lazy:"",rows:k.militaires.per_page,totalRecords:k.militaires.total,onPage:ue,class:"p-datatable-sm",selection:d.value,"onUpdate:selection":e[10]||(e[10]=s=>d.value=s),dataKey:"id"},{empty:u(()=>[...e[49]||(e[49]=[t("div",{class:"text-center py-8 text-gray-500"},[t("i",{class:"pi pi-users text-4xl mb-2 text-slate-400"}),t("p",null,"Aucun militaire trouvé pour ces critères de recherche.")],-1)])]),default:u(()=>[a(o(v),{selectionMode:"multiple",headerStyle:"width: 3rem"}),a(o(v),{header:"Photo",style:{width:"60px"}},{body:u(s=>[t("div",Je,[s.data.photo_url?(c(),b("img",{key:0,src:s.data.photo_url,alt:s.data.nom,class:"w-full h-full object-cover"},null,8,Qe)):(c(),b("i",Pe))])]),_:1}),a(o(v),{header:"Matricule / GRM",style:{"min-width":"125px"}},{body:u(s=>[t("div",et,[a(o(W),{value:s.data.matricule,style:{background:"#e0f2fe",color:"#075985"},class:"font-mono text-xs font-semibold"},null,8,["value"]),s.data.mle_grm?(c(),b("span",tt," GRM: "+r(s.data.mle_grm),1)):V("",!0)])]),_:1}),a(o(v),{field:"nom",header:"Nom & Prénom",style:{"min-width":"170px"}},{body:u(s=>[t("div",null,[t("div",st,[a(o(x),{label:s.data.nom+" "+s.data.prenom,class:"p-button-link p-0 text-sky-900 hover:text-sky-700 font-bold text-left text-sm",onClick:g=>J(s.data.id)},null,8,["label","onClick"]),s.data.alertes_count>0?(c(),ee(o(Se),{key:0,value:"!",style:{background:"#f97316",color:"white"},class:"ml-1"})):V("",!0)]),s.data.numero_info?(c(),b("span",lt," Solde: "+r(s.data.numero_info),1)):V("",!0)])]),_:1}),a(o(v),{field:"grade_actuel",header:"Grade",style:{"min-width":"120px"}},{body:u(s=>[a(o(W),{value:s.data.grade_actuel,style:{background:"#bae6fd",color:"#0369a1"},class:"text-xs font-semibold"},null,8,["value"])]),_:1}),a(o(v),{header:"Affectation & Déploiement",style:{"min-width":"170px"}},{body:u(s=>[t("div",it,[t("div",{class:"font-semibold text-slate-800 truncate max-w-[170px]",title:s.data.unite||"-"},r(s.data.unite||"-"),9,ot),s.data.region?(c(),b("div",at,[e[47]||(e[47]=t("i",{class:"pi pi-map-marker text-[10px]"},null,-1)),t("span",null,r(s.data.region),1)])):V("",!0),s.data.position_actuelle?(c(),b("div",{key:1,class:"text-teal-700 flex items-center gap-1 font-medium",title:"Position actuelle : "+s.data.position_actuelle},[e[48]||(e[48]=t("i",{class:"pi pi-compass text-[10px]"},null,-1)),t("span",nt,r(s.data.position_actuelle),1)],8,rt)):V("",!0)])]),_:1}),a(o(v),{field:"date_entree_service",header:"Entrée service",style:{"min-width":"110px"}},{body:u(s=>[t("span",dt,r(s.data.date_entree_service||"-"),1)]),_:1}),a(o(v),{header:"Âge / Anc.",style:{"min-width":"100px"}},{body:u(s=>[t("div",ut,[t("span",pt,r(s.data.age?s.data.age+" ans":"-"),1),t("span",mt,r(ae(s.data.anciennete)),1)])]),_:1}),a(o(v),{header:"Statut",style:{"min-width":"90px"}},{body:u(s=>[a(o(W),{value:s.data.statut,style:ke(ne(s.data.statut)),class:"text-xs uppercase font-medium"},null,8,["value","style"])]),_:1}),a(o(v),{header:"Actions",style:{"min-width":"140px"}},{body:u(s=>[t("div",ct,[w(a(o(x),{icon:"pi pi-file-check",class:"p-button-rounded p-button-text p-button-sm text-sky-800 hover:text-sky-950",onClick:g=>le(s.data)},null,8,["onClick"]),[[h,"Certificat de présence",void 0,{top:!0}]]),w(a(o(x),{icon:"pi pi-eye",class:"p-button-rounded p-button-text p-button-sm text-sky-800 hover:text-sky-950",onClick:g=>J(s.data.id)},null,8,["onClick"]),[[h,"Consulter la fiche",void 0,{top:!0}]]),w(a(o(x),{icon:"pi pi-pencil",class:"p-button-rounded p-button-text p-button-sm text-amber-500 hover:text-amber-600",onClick:g=>me(s.data.id)},null,8,["onClick"]),[[h,"Modifier",void 0,{top:!0}]]),w(a(o(x),{icon:"pi pi-trash",class:"p-button-rounded p-button-text p-button-sm text-red-500 hover:text-red-600",onClick:g=>be(s.data)},null,8,["onClick"]),[[h,"Supprimer",void 0,{top:!0}]])])]),_:1})]),_:1},8,["value","loading","rows","totalRecords","selection"])])])])]),a(o(H),{visible:U.value,"onUpdate:visible":e[12]||(e[12]=s=>U.value=s),header:"Confirmation",modal:!0,style:{width:"90%",maxWidth:"400px"},class:"p-fluid"},{footer:u(()=>[t("div",gt,[a(o(x),{label:"Non",icon:"pi pi-times",class:"p-button-text text-gray-500 hover:text-gray-700",onClick:e[11]||(e[11]=s=>U.value=!1)}),a(o(x),{label:"Oui",icon:"pi pi-check",class:"bg-red-500 hover:bg-red-600 border-red-500 text-white",onClick:ve})])]),default:u(()=>[t("div",ft,[e[52]||(e[52]=t("i",{class:"pi pi-exclamation-triangle text-3xl text-amber-500"},null,-1)),t("p",xt,[e[50]||(e[50]=f("Êtes-vous sûr de vouloir supprimer le militaire ",-1)),t("strong",null,r(S.value?.nom)+" "+r(S.value?.prenom),1),e[51]||(e[51]=f(" ?",-1))])])]),_:1},8,["visible"]),a(o(H),{visible:A.value,"onUpdate:visible":e[19]||(e[19]=s=>A.value=s),header:"Exporter la liste",modal:!0,style:{width:"90%",maxWidth:"500px"},class:"p-fluid"},{footer:u(()=>[t("div",ht,[a(o(x),{label:"Annuler",icon:"pi pi-times",class:"p-button-text text-gray-500 hover:text-gray-700",onClick:e[18]||(e[18]=s=>A.value=!1)}),a(o(x),{label:"Exporter",icon:"pi pi-file-excel",class:"bg-gradient-to-r from-sky-900 to-sky-800 hover:from-sky-950 hover:to-sky-900 border-sky-800 text-white shadow-sm font-medium",loading:F.value,onClick:ge},null,8,["loading"])])]),default:u(()=>[t("div",bt,[e[58]||(e[58]=t("p",{class:"text-sm text-gray-600"},"Choisissez les options d'export :",-1)),t("div",null,[e[53]||(e[53]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Grade",-1)),a(o($),{modelValue:n.grade,"onUpdate:modelValue":e[13]||(e[13]=s=>n.grade=s),options:I.value,optionLabel:"label",optionValue:"value",placeholder:"Tous les grades",class:"w-full",showClear:""},null,8,["modelValue","options"])]),t("div",null,[e[54]||(e[54]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Région",-1)),a(o($),{modelValue:n.region,"onUpdate:modelValue":e[14]||(e[14]=s=>n.region=s),options:B.value,optionLabel:"label",optionValue:"value",placeholder:"Toutes les régions",class:"w-full",showClear:""},null,8,["modelValue","options"])]),t("div",null,[e[55]||(e[55]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Statut",-1)),a(o($),{modelValue:n.statut,"onUpdate:modelValue":e[15]||(e[15]=s=>n.statut=s),options:Y,optionLabel:"label",optionValue:"value",placeholder:"Tous les statuts",class:"w-full",showClear:""},null,8,["modelValue"])]),t("div",vt,[a(o(te),{modelValue:n.useCurrentFilters,"onUpdate:modelValue":e[16]||(e[16]=s=>n.useCurrentFilters=s),binary:""},null,8,["modelValue"]),e[56]||(e[56]=t("label",{class:"text-sm text-gray-700"},"Utiliser les filtres actuels",-1))]),t("div",yt,[a(o(te),{modelValue:n.includeSearch,"onUpdate:modelValue":e[17]||(e[17]=s=>n.includeSearch=s),binary:""},null,8,["modelValue"]),e[57]||(e[57]=t("label",{class:"text-sm text-gray-700"},"Appliquer la recherche en cours",-1))])])]),_:1},8,["visible"]),a(o(H),{visible:M.value,"onUpdate:visible":e[26]||(e[26]=s=>M.value=s),header:"Impression des Certificats de Présence au Corps",modal:!0,style:{width:"90%",maxWidth:"750px"},class:"p-fluid"},{footer:u(()=>[t("div",Nt,[a(o(x),{label:"Annuler",icon:"pi pi-times",class:"p-button-text p-button-sm text-slate-600",onClick:e[25]||(e[25]=s=>M.value=!1)}),t("button",{type:"button",onClick:oe,class:"px-4 py-2 bg-gradient-to-r from-sky-800 to-sky-700 hover:from-sky-900 hover:to-sky-800 text-white rounded-lg text-xs font-semibold flex items-center gap-2 shadow-xs cursor-pointer"},[e[66]||(e[66]=t("i",{class:"pi pi-print text-xs"},null,-1)),e[67]||(e[67]=f()),t("span",null,"Lancer l'impression ("+r(d.value.length)+" page"+r(d.value.length>1?"s":"")+")",1)])])]),default:u(()=>[t("div",wt,[t("div",kt,[e[60]||(e[60]=t("i",{class:"pi pi-info-circle text-xl text-sky-700 shrink-0"},null,-1)),t("div",null,[t("div",Ct,"Génération de "+r(d.value.length)+" certificat(s) de présence",1),e[59]||(e[59]=t("p",{class:"text-xs text-sky-800 mt-0.5"},[f("Chaque certificat sera formaté strictement sur "),t("strong",null,"1 page A4 individuelle"),f(" prête pour signature manuelle et cachet.")],-1))])]),t("div",null,[t("label",Vt,"Militaires inclus ("+r(d.value.length)+") :",1),t("div",$t,[(c(!0),b(Ce,null,Ve(d.value,s=>(c(),b("span",{key:s.id,class:"inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-slate-300 text-slate-800 font-medium"},[t("span",St,r(s.grade_actuel),1),f(" "+r(s.nom)+" "+r(s.prenom)+" ",1),t("span",Mt,"("+r(s.matricule)+")",1),t("i",{class:"pi pi-times text-[10px] text-slate-400 hover:text-red-500 cursor-pointer ml-1",onClick:g=>ie(s.id)},null,8,Tt)]))),128))])]),t("div",Ut,[t("div",null,[e[61]||(e[61]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Autorité signataire (Nom & Grade) :",-1)),w(t("input",{type:"text","onUpdate:modelValue":e[20]||(e[20]=s=>j.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 font-semibold focus:border-sky-500"},null,512),[[D,j.value]])]),t("div",null,[e[62]||(e[62]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Titre / Fonction signataire :",-1)),w(t("input",{type:"text","onUpdate:modelValue":e[21]||(e[21]=s=>R.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[D,R.value]])]),t("div",null,[e[63]||(e[63]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Distinction signataire :",-1)),w(t("input",{type:"text","onUpdate:modelValue":e[22]||(e[22]=s=>L.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[D,L.value]])])]),t("div",At,[t("div",Dt,[e[64]||(e[64]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Motif de délivrance :",-1)),w(t("input",{type:"text","onUpdate:modelValue":e[23]||(e[23]=s=>q.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[D,q.value]])]),t("div",null,[e[65]||(e[65]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Préfixe Réf. Numéro :",-1)),w(t("input",{type:"text","onUpdate:modelValue":e[24]||(e[24]=s=>O.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white font-mono text-slate-800 focus:border-sky-500"},null,512),[[D,O.value]])])])])]),_:1},8,["visible"]),a(o(Ue),{position:"top-right"})]),_:1})}}},Qt=De(jt,[["__scopeId","data-v-c6c47c03"]]);export{Qt as default};
