import{A as ve,k as m,B as ye,R as X,q as Z,z as S,V as he,c as P,w as u,a as t,o as f,b as y,i as c,t as r,d as M,n as G,f as a,u as i,U as we,s as h,F as ke,r as Ce,x as j}from"./app-BB9OR7sc.js";import{A as Ve}from"./AuthenticatedLayout-Lm3zc8Ck.js";import{s as x,b as $e}from"./index-BQY7pCWg.js";import{s as Se}from"./index-DWoaFcP3.js";import{a as R,s as Me}from"./index-NNF_K19p.js";import{s as Re,a as b}from"./index-B8Z7tJxk.js";import{s as W}from"./index-CkwOH9CF.js";import{s as H}from"./index-NP0SaMtq.js";import{s as ee}from"./index-NipFkUiI.js";import{d as Ue}from"./debounce-DWOhexoH.js";import{_ as Ne}from"./_plugin-vue_export-helper-DlAUqK2U.js";import"./index-BqhEusd-.js";import"./index-_s74W1tw.js";import"./index-BfZwHaBR.js";const je={class:"py-12"},De={class:"max-w-7xl mx-auto sm:px-6 lg:px-8"},Ae={class:"flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6"},Te={class:"flex flex-wrap items-center gap-2.5 shrink-0"},ze={class:"grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6"},Ge={class:"text-xl md:text-2xl font-bold text-sky-950"},_e={class:"text-xl md:text-2xl font-bold text-emerald-600"},Ee={class:"text-xl md:text-2xl font-bold text-purple-700"},Fe={class:"text-xl md:text-2xl font-bold text-indigo-700"},qe={class:"bg-white overflow-hidden shadow-sm rounded-lg mb-6"},Le={class:"p-4"},Oe={class:"grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end"},Be={class:"relative w-full"},Ie={key:0,class:"mb-4 bg-sky-50 border border-sky-200 rounded-xl p-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs"},We={class:"flex items-center gap-2 text-xs sm:text-sm text-sky-950 font-medium"},He={class:"w-6 h-6 rounded-full bg-sky-800 text-white flex items-center justify-center font-bold text-xs"},Ke={class:"flex items-center gap-2"},Ye={class:"bg-white overflow-hidden shadow-sm rounded-lg"},Je={class:"p-4 md:p-6"},Qe={class:"w-10 h-12 rounded bg-slate-100 flex items-center justify-center overflow-hidden border border-slate-200 shadow-2xs"},Xe=["src","alt"],Ze={key:1,class:"pi pi-user text-slate-400 text-base"},Pe={class:"flex flex-col gap-0.5"},et={key:0,class:"text-[11px] text-slate-600 font-mono font-medium"},tt={class:"flex items-center gap-1.5"},st={key:0,class:"text-[11px] text-slate-400 block font-mono"},lt={class:"text-xs"},it=["title"],ot={key:0,class:"text-sky-800 flex items-center gap-1 mt-0.5 font-medium"},at={class:"text-xs text-slate-700"},rt={class:"text-xs text-slate-700"},nt={class:"font-medium"},dt={class:"text-slate-400 block text-[11px]"},ut={class:"flex gap-1"},mt={class:"flex items-center gap-3 mb-4"},pt={class:"text-gray-700 text-sm"},ct={class:"flex justify-end gap-2"},ft={class:"space-y-4"},xt={class:"flex items-center gap-2"},gt={class:"flex items-center gap-2"},bt={class:"flex justify-end gap-2"},vt={class:"space-y-4 text-xs"},yt={class:"p-3 bg-sky-50 border border-sky-200 rounded-lg text-sky-900 flex items-center gap-3"},ht={class:"font-bold text-sm"},wt={class:"block font-bold text-slate-700 mb-1.5 uppercase tracking-wide"},kt={class:"flex flex-wrap gap-1.5 max-h-36 overflow-y-auto p-2 bg-slate-50 rounded-lg border border-slate-200"},Ct={class:"font-bold text-sky-900"},Vt={class:"font-mono text-[10px] text-slate-500"},$t=["onClick"],St={class:"grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1"},Mt={class:"grid grid-cols-1 sm:grid-cols-3 gap-3"},Rt={class:"sm:col-span-2"},Ut={class:"flex justify-between items-center w-full pt-3 border-t"},Nt={__name:"index",props:{militaires:{type:Object,required:!0},statistiques:{type:Object,required:!0},filters:{type:Object,default:()=>({})},grades:{type:Array,default:()=>[]},regions:{type:Array,default:()=>[]}},setup(w){const _=ve(),D=m(!1),U=m(!1),V=m(null),N=m(!1),E=m(!1),d=m([]),$=m(!1),A=m("Colonel Moussa Ousmane DAO"),T=m("Sous-directeur des Ressources Humaines"),F=m("Chevalier de l'Ordre National"),q=m("Constitution d'un Dossier Administratif."),L=m("3721/2 GRM-SDRH-DAGP."),te=m(new Date().toLocaleDateString("fr-FR",{day:"2-digit",month:"long",year:"numeric"})),K=()=>{d.value.length!==0&&($.value=!0)},se=l=>{d.value=[l],$.value=!0},le=l=>{d.value=d.value.filter(e=>e.id!==l),d.value.length===0&&($.value=!1)},p=l=>l==null?"":String(l).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"),ie=()=>{if(!d.value||d.value.length===0)return;const l=document.createElement("iframe");l.style.position="fixed",l.style.right="0",l.style.bottom="0",l.style.width="0",l.style.height="0",l.style.border="0",document.body.appendChild(l);const e=l.contentWindow.document;e.open();const v=d.value.map(s=>`
        <div class="certificat-page">
            <div class="header-flex">
                <div class="header-left">
                    <div>Ministère de la Défense et<br>des Anciens Combattants</div>
                    <div class="stars">***************</div>
                    <div>Gendarmerie Nationale</div>
                    <div class="stars">***********</div>
                    <div>Direction Générale</div>
                    <div class="num-ref">N° ${p(L.value)}</div>
                </div>
                <div class="header-right">
                    <div>République du Mali</div>
                    <div class="devise">Un Peuple – Un But – Une Foi</div>
                    <div class="stars">***************</div>
                    <div class="date-loc">Bamako, le <strong>${p(te.value)}</strong></div>
                </div>
            </div>

            <div class="cert-title">
                <h1>Certificat de Présence au Corps</h1>
            </div>

            <div class="cert-body">
                Nous, soussignés, <strong>${p(A.value)}</strong>, 
                ${p(T.value)} de la Gendarmerie Nationale, certifions que l'<strong>${p(s.grade_actuel||"")} ${p(s.prenom||"")} ${p(s.nom||"")}</strong> 
                matricule <strong>${p(s.matricule||"")}</strong>${s.mle_grm?" (MLE GRM : "+p(s.mle_grm)+")":""}, 
                est en service à la Gendarmerie nationale.
            </div>

            <div class="cert-motif">
                <strong>MOTIF</strong> : ${p(q.value)}
            </div>

            <div class="sign-row">
                <div class="sign-box">
                    <div class="sign-title">Le ${p(T.value)}</div>
                    <div class="sign-name">${p(A.value)}</div>
                    <div class="sign-distinction">${p(F.value)}</div>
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
            ${v}
        </body>
        </html>
    `),e.close(),l.contentWindow.focus(),setTimeout(()=>{l.contentWindow.print(),setTimeout(()=>{document.body.contains(l)&&document.body.removeChild(l)},1500)},400)},O=m([]),B=m([]),Y=[{label:"Tous les statuts",value:"all"},{label:"Actif",value:"actif"},{label:"Retraites N",value:"retraites_n"},{label:"Retraites N+1",value:"retraites_n1"},{label:"Retraité",value:"retraité"},{label:"Déserteur",value:"déserteur"},{label:"Décédé",value:"décédé"},{label:"Formation",value:"formation"},{label:"Stage",value:"stage"}],k=w,oe=l=>!l&&l!==0?"0 an":`${Math.floor(l)} ans`;ye(()=>{O.value=[{label:"Tous les grades",value:null},...k.grades.map(l=>({label:l.nom_grade,value:l.nom_grade}))],B.value=[{label:"Toutes les régions",value:null},...k.regions.map(l=>({label:l,value:l}))]});const o=X({search:k.filters?.search||"",grade:k.filters?.grade||null,region:k.filters?.region||null,statut:k.filters?.statut||"actif"}),z=l=>{o.statut=l,C(1)},n=X({grade:null,region:null,statut:null,useCurrentFilters:!0,includeSearch:!0}),J=Ue(()=>{C(1)},500),ae=()=>{J()},I=()=>{C(1)};Z(()=>o.search,()=>J()),Z([()=>o.grade,()=>o.region,()=>o.statut],()=>C(1));const re=l=>({actif:{background:"#22c55e",color:"#ffffff"},retraité:{background:"#64748b",color:"#ffffff"},déserteur:{background:"#ef4444",color:"#ffffff"},décédé:{background:"#1e293b",color:"#ffffff"},formation:{background:"#0284c7",color:"#ffffff"},stage:{background:"#f59e0b",color:"#ffffff"}})[l]||{background:"#64748b",color:"#ffffff"},C=(l=1)=>{D.value=!0,S.get(route("militaires.index"),{page:l,search:o.search,grade:o.grade,region:o.region,statut:o.statut},{preserveState:!0,preserveScroll:!0,onSuccess:()=>{D.value=!1},onError:()=>{D.value=!1,_.add({severity:"error",summary:"Erreur",detail:"Impossible de charger les militaires",life:3e3})}})},ne=()=>{o.search="",o.grade=null,o.region=null,o.statut="actif",C(1)},de=l=>ue(l.page+1),ue=l=>{l>=1&&l<=k.militaires.last_page&&C(l)},Q=l=>S.visit(route("militaires.show",l)),me=l=>S.visit(route("militaires.edit",l)),pe=()=>S.visit(route("militaires.create")),ce=()=>S.visit(route("militaires.import")),fe=()=>{n.grade=o.grade,n.region=o.region,n.statut=o.statut,n.useCurrentFilters=!0,n.includeSearch=!0,N.value=!0},xe=()=>{E.value=!0;let l={};n.useCurrentFilters?(o.search&&(l.search=o.search),o.grade&&(l.grade=o.grade),o.region&&(l.region=o.region),o.statut&&(l.statut=o.statut)):(n.includeSearch&&o.search&&(l.search=o.search),n.grade&&(l.grade=n.grade),n.region&&(l.region=n.region),n.statut&&(l.statut=n.statut)),Object.keys(l).forEach(g=>{(l[g]===null||l[g]===void 0||l[g]==="")&&delete l[g]});const e="/militaires/export",v=new URLSearchParams(l).toString(),s=e+(v?"?"+v:"");window.open(s,"_blank"),E.value=!1,N.value=!1},ge=l=>{V.value=l,U.value=!0},be=()=>{V.value&&S.delete(route("militaires.destroy",V.value.id),{onSuccess:()=>{U.value=!1,V.value=null,_.add({severity:"success",summary:"Succès",detail:"Militaire supprimé avec succès",life:3e3}),C(1)},onError:()=>{_.add({severity:"error",summary:"Erreur",detail:"Impossible de supprimer le militaire",life:3e3})}})};return(l,e)=>{const v=he("tooltip");return f(),P(Ve,null,{header:u(()=>[...e[26]||(e[26]=[t("div",{class:"flex items-center justify-between"},[t("h2",{class:"font-semibold text-xl text-white leading-tight"}," Gestion des Militaires — Gendarmerie Nationale ")],-1)])]),default:u(()=>[t("div",je,[t("div",De,[t("div",Ae,[e[32]||(e[32]=t("div",{class:"min-w-0"},[t("h2",{class:"font-bold text-xl md:text-2xl text-sky-950"},"Gestion des Militaires - Gendarmerie Nationale"),t("p",{class:"text-xs text-slate-500 mt-1"},"Annuaire et suivi du personnel militaire et territorial")],-1)),t("div",Te,[d.value.length>0?(f(),y("button",{key:0,onClick:K,type:"button",class:"px-3.5 py-2 bg-gradient-to-r from-emerald-700 to-emerald-600 text-white rounded-lg font-semibold hover:from-emerald-800 hover:to-emerald-700 transition-all flex items-center gap-2 shadow-xs text-xs sm:text-sm whitespace-nowrap cursor-pointer"},[e[27]||(e[27]=t("i",{class:"pi pi-print text-xs"},null,-1)),e[28]||(e[28]=c()),t("span",null,"Imprimer certificats ("+r(d.value.length)+")",1)])):M("",!0),t("button",{onClick:pe,type:"button",class:"px-3.5 py-2 bg-gradient-to-r from-sky-800 to-sky-700 text-white rounded-lg font-semibold hover:from-sky-900 hover:to-sky-800 transition-all flex items-center gap-2 shadow-xs text-xs sm:text-sm whitespace-nowrap cursor-pointer"},[...e[29]||(e[29]=[t("i",{class:"pi pi-plus text-xs"},null,-1),c(),t("span",null,"Nouveau militaire",-1)])]),t("button",{onClick:ce,type:"button",class:"px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer"},[...e[30]||(e[30]=[t("i",{class:"pi pi-upload text-xs"},null,-1),c(),t("span",null,"Importer Excel",-1)])]),t("button",{onClick:fe,type:"button",class:"px-3.5 py-2 bg-white text-sky-900 rounded-lg font-semibold hover:bg-sky-50 transition-colors flex items-center gap-2 shadow-xs text-xs sm:text-sm border border-sky-200 whitespace-nowrap cursor-pointer"},[...e[31]||(e[31]=[t("i",{class:"pi pi-file-excel text-xs"},null,-1),c(),t("span",null,"Exporter",-1)])])])]),t("div",ze,[t("div",{onClick:e[0]||(e[0]=s=>z("all")),class:G([o.statut==="all"?"ring-2 ring-sky-800 shadow-md bg-sky-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-sky-900 cursor-pointer transition-all"])},[e[33]||(e[33]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Total militaires"),t("i",{class:"pi pi-users text-sky-800 text-sm"})],-1)),t("div",Ge,r(w.statistiques.total),1)],2),t("div",{onClick:e[1]||(e[1]=s=>z("actif")),class:G([o.statut==="actif"?"ring-2 ring-emerald-500 shadow-md bg-emerald-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-emerald-500 cursor-pointer transition-all"])},[e[34]||(e[34]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Militaires actifs"),t("i",{class:"pi pi-check-circle text-emerald-600 text-sm"})],-1)),t("div",_e,r(w.statistiques.actifs),1)],2),t("div",{onClick:e[2]||(e[2]=s=>z("retraites_n")),class:G([o.statut==="retraites_n"?"ring-2 ring-purple-500 shadow-md bg-purple-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-purple-500 cursor-pointer transition-all"])},[e[35]||(e[35]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Retraites N"),t("i",{class:"pi pi-calendar text-purple-600 text-sm"})],-1)),t("div",Ee,r(w.statistiques.retraites_n??0),1)],2),t("div",{onClick:e[3]||(e[3]=s=>z("retraites_n1")),class:G([o.statut==="retraites_n1"?"ring-2 ring-indigo-500 shadow-md bg-indigo-50/50":"bg-white shadow-sm hover:shadow-md","rounded-lg p-4 border-l-4 border-indigo-500 cursor-pointer transition-all"])},[e[36]||(e[36]=t("div",{class:"flex items-center justify-between mb-1"},[t("span",{class:"text-xs uppercase tracking-wider font-semibold text-gray-500"},"Retraites N+1"),t("i",{class:"pi pi-calendar text-indigo-600 text-sm"})],-1)),t("div",Fe,r(w.statistiques.retraites_n1??0),1)],2)]),t("div",qe,[t("div",Le,[t("div",Oe,[t("div",null,[e[38]||(e[38]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Recherche",-1)),t("div",Be,[e[37]||(e[37]=t("i",{class:"pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs z-10"},null,-1)),a(i(Se),{modelValue:o.search,"onUpdate:modelValue":e[4]||(e[4]=s=>o.search=s),placeholder:"Nom, matricule, GRM, solde...",class:"w-full text-sm !pl-8",onInput:ae},null,8,["modelValue"])])]),t("div",null,[e[39]||(e[39]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Grade",-1)),a(i(R),{modelValue:o.grade,"onUpdate:modelValue":e[5]||(e[5]=s=>o.grade=s),options:O.value,optionLabel:"label",optionValue:"value",placeholder:"Tous les grades",class:"w-full text-sm",showClear:"",onChange:I},null,8,["modelValue","options"])]),t("div",null,[e[40]||(e[40]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Région",-1)),a(i(R),{modelValue:o.region,"onUpdate:modelValue":e[6]||(e[6]=s=>o.region=s),options:B.value,optionLabel:"label",optionValue:"value",placeholder:"Toutes les régions",class:"w-full text-sm",showClear:"",onChange:I},null,8,["modelValue","options"])]),t("div",null,[e[41]||(e[41]=t("label",{class:"block text-xs font-semibold text-gray-700 mb-1 uppercase tracking-wide"},"Statut",-1)),a(i(R),{modelValue:o.statut,"onUpdate:modelValue":e[7]||(e[7]=s=>o.statut=s),options:Y,optionLabel:"label",optionValue:"value",placeholder:"Tous les statuts",class:"w-full text-sm",showClear:"",onChange:I},null,8,["modelValue"])]),t("div",null,[a(i(x),{label:"Réinitialiser",icon:"pi pi-times",class:"p-button-sm bg-gray-500 hover:bg-gray-600 border-gray-500 text-white w-full",onClick:ne})])])])]),d.value.length>0?(f(),y("div",Ie,[t("div",We,[t("span",He,r(d.value.length),1),e[42]||(e[42]=t("span",null,"militaire(s) coché(s) pour impression de certificat de présence",-1))]),t("div",Ke,[t("button",{type:"button",onClick:K,class:"px-3 py-1.5 bg-gradient-to-r from-sky-800 to-sky-700 hover:from-sky-900 hover:to-sky-800 text-white rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-xs cursor-pointer"},[e[43]||(e[43]=t("i",{class:"pi pi-file-check text-xs"},null,-1)),e[44]||(e[44]=c()),t("span",null,"Générer les certificats ("+r(d.value.length)+")",1)]),t("button",{type:"button",onClick:e[8]||(e[8]=s=>d.value=[]),class:"px-2.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-medium cursor-pointer"}," Désélectionner tout ")])])):M("",!0),t("div",Ye,[t("div",Je,[a(i(Re),{value:w.militaires.data,stripedRows:"",responsiveLayout:"scroll",loading:D.value,paginator:"",lazy:"",rows:w.militaires.per_page,totalRecords:w.militaires.total,onPage:de,class:"p-datatable-sm",selection:d.value,"onUpdate:selection":e[9]||(e[9]=s=>d.value=s),dataKey:"id"},{empty:u(()=>[...e[46]||(e[46]=[t("div",{class:"text-center py-8 text-gray-500"},[t("i",{class:"pi pi-users text-4xl mb-2 text-slate-400"}),t("p",null,"Aucun militaire trouvé pour ces critères de recherche.")],-1)])]),default:u(()=>[a(i(b),{selectionMode:"multiple",headerStyle:"width: 3rem"}),a(i(b),{header:"Photo",style:{width:"60px"}},{body:u(s=>[t("div",Qe,[s.data.photo_url?(f(),y("img",{key:0,src:s.data.photo_url,alt:s.data.nom,class:"w-full h-full object-cover"},null,8,Xe)):(f(),y("i",Ze))])]),_:1}),a(i(b),{header:"Matricule / GRM",style:{"min-width":"125px"}},{body:u(s=>[t("div",Pe,[a(i(W),{value:s.data.matricule,style:{background:"#e0f2fe",color:"#075985"},class:"font-mono text-xs font-semibold"},null,8,["value"]),s.data.mle_grm?(f(),y("span",et," GRM: "+r(s.data.mle_grm),1)):M("",!0)])]),_:1}),a(i(b),{field:"nom",header:"Nom & Prénom",style:{"min-width":"170px"}},{body:u(s=>[t("div",null,[t("div",tt,[a(i(x),{label:s.data.nom+" "+s.data.prenom,class:"p-button-link p-0 text-sky-900 hover:text-sky-700 font-bold text-left text-sm",onClick:g=>Q(s.data.id)},null,8,["label","onClick"]),s.data.alertes_count>0?(f(),P(i($e),{key:0,value:"!",style:{background:"#f97316",color:"white"},class:"ml-1"})):M("",!0)]),s.data.numero_info?(f(),y("span",st," Solde: "+r(s.data.numero_info),1)):M("",!0)])]),_:1}),a(i(b),{field:"grade_actuel",header:"Grade",style:{"min-width":"120px"}},{body:u(s=>[a(i(W),{value:s.data.grade_actuel,style:{background:"#bae6fd",color:"#0369a1"},class:"text-xs font-semibold"},null,8,["value"])]),_:1}),a(i(b),{header:"Unité & Région",style:{"min-width":"150px"}},{body:u(s=>[t("div",lt,[t("div",{class:"font-semibold text-slate-800 truncate max-w-[160px]",title:s.data.unite||"-"},r(s.data.unite||"-"),9,it),s.data.region?(f(),y("div",ot,[e[45]||(e[45]=t("i",{class:"pi pi-map-marker text-[10px]"},null,-1)),c(" "+r(s.data.region),1)])):M("",!0)])]),_:1}),a(i(b),{field:"date_entree_service",header:"Entrée service",style:{"min-width":"110px"}},{body:u(s=>[t("span",at,r(s.data.date_entree_service||"-"),1)]),_:1}),a(i(b),{header:"Âge / Anc.",style:{"min-width":"100px"}},{body:u(s=>[t("div",rt,[t("span",nt,r(s.data.age?s.data.age+" ans":"-"),1),t("span",dt,r(oe(s.data.anciennete)),1)])]),_:1}),a(i(b),{header:"Statut",style:{"min-width":"90px"}},{body:u(s=>[a(i(W),{value:s.data.statut,style:we(re(s.data.statut)),class:"text-xs uppercase font-medium"},null,8,["value","style"])]),_:1}),a(i(b),{header:"Actions",style:{"min-width":"140px"}},{body:u(s=>[t("div",ut,[h(a(i(x),{icon:"pi pi-file-check",class:"p-button-rounded p-button-text p-button-sm text-sky-800 hover:text-sky-950",onClick:g=>se(s.data)},null,8,["onClick"]),[[v,"Certificat de présence",void 0,{top:!0}]]),h(a(i(x),{icon:"pi pi-eye",class:"p-button-rounded p-button-text p-button-sm text-sky-800 hover:text-sky-950",onClick:g=>Q(s.data.id)},null,8,["onClick"]),[[v,"Consulter la fiche",void 0,{top:!0}]]),h(a(i(x),{icon:"pi pi-pencil",class:"p-button-rounded p-button-text p-button-sm text-amber-500 hover:text-amber-600",onClick:g=>me(s.data.id)},null,8,["onClick"]),[[v,"Modifier",void 0,{top:!0}]]),h(a(i(x),{icon:"pi pi-trash",class:"p-button-rounded p-button-text p-button-sm text-red-500 hover:text-red-600",onClick:g=>ge(s.data)},null,8,["onClick"]),[[v,"Supprimer",void 0,{top:!0}]])])]),_:1})]),_:1},8,["value","loading","rows","totalRecords","selection"])])])])]),a(i(H),{visible:U.value,"onUpdate:visible":e[11]||(e[11]=s=>U.value=s),header:"Confirmation",modal:!0,style:{width:"90%",maxWidth:"400px"},class:"p-fluid"},{footer:u(()=>[t("div",ct,[a(i(x),{label:"Non",icon:"pi pi-times",class:"p-button-text text-gray-500 hover:text-gray-700",onClick:e[10]||(e[10]=s=>U.value=!1)}),a(i(x),{label:"Oui",icon:"pi pi-check",class:"bg-red-500 hover:bg-red-600 border-red-500 text-white",onClick:be})])]),default:u(()=>[t("div",mt,[e[49]||(e[49]=t("i",{class:"pi pi-exclamation-triangle text-3xl text-amber-500"},null,-1)),t("p",pt,[e[47]||(e[47]=c("Êtes-vous sûr de vouloir supprimer le militaire ",-1)),t("strong",null,r(V.value?.nom)+" "+r(V.value?.prenom),1),e[48]||(e[48]=c(" ?",-1))])])]),_:1},8,["visible"]),a(i(H),{visible:N.value,"onUpdate:visible":e[18]||(e[18]=s=>N.value=s),header:"Exporter la liste",modal:!0,style:{width:"90%",maxWidth:"500px"},class:"p-fluid"},{footer:u(()=>[t("div",bt,[a(i(x),{label:"Annuler",icon:"pi pi-times",class:"p-button-text text-gray-500 hover:text-gray-700",onClick:e[17]||(e[17]=s=>N.value=!1)}),a(i(x),{label:"Exporter",icon:"pi pi-file-excel",class:"bg-gradient-to-r from-sky-900 to-sky-800 hover:from-sky-950 hover:to-sky-900 border-sky-800 text-white shadow-sm font-medium",loading:E.value,onClick:xe},null,8,["loading"])])]),default:u(()=>[t("div",ft,[e[55]||(e[55]=t("p",{class:"text-sm text-gray-600"},"Choisissez les options d'export :",-1)),t("div",null,[e[50]||(e[50]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Grade",-1)),a(i(R),{modelValue:n.grade,"onUpdate:modelValue":e[12]||(e[12]=s=>n.grade=s),options:O.value,optionLabel:"label",optionValue:"value",placeholder:"Tous les grades",class:"w-full",showClear:""},null,8,["modelValue","options"])]),t("div",null,[e[51]||(e[51]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Région",-1)),a(i(R),{modelValue:n.region,"onUpdate:modelValue":e[13]||(e[13]=s=>n.region=s),options:B.value,optionLabel:"label",optionValue:"value",placeholder:"Toutes les régions",class:"w-full",showClear:""},null,8,["modelValue","options"])]),t("div",null,[e[52]||(e[52]=t("label",{class:"block text-sm font-medium text-gray-700 mb-1"},"Statut",-1)),a(i(R),{modelValue:n.statut,"onUpdate:modelValue":e[14]||(e[14]=s=>n.statut=s),options:Y,optionLabel:"label",optionValue:"value",placeholder:"Tous les statuts",class:"w-full",showClear:""},null,8,["modelValue"])]),t("div",xt,[a(i(ee),{modelValue:n.useCurrentFilters,"onUpdate:modelValue":e[15]||(e[15]=s=>n.useCurrentFilters=s),binary:""},null,8,["modelValue"]),e[53]||(e[53]=t("label",{class:"text-sm text-gray-700"},"Utiliser les filtres actuels",-1))]),t("div",gt,[a(i(ee),{modelValue:n.includeSearch,"onUpdate:modelValue":e[16]||(e[16]=s=>n.includeSearch=s),binary:""},null,8,["modelValue"]),e[54]||(e[54]=t("label",{class:"text-sm text-gray-700"},"Appliquer la recherche en cours",-1))])])]),_:1},8,["visible"]),a(i(H),{visible:$.value,"onUpdate:visible":e[25]||(e[25]=s=>$.value=s),header:"Impression des Certificats de Présence au Corps",modal:!0,style:{width:"90%",maxWidth:"750px"},class:"p-fluid"},{footer:u(()=>[t("div",Ut,[a(i(x),{label:"Annuler",icon:"pi pi-times",class:"p-button-text p-button-sm text-slate-600",onClick:e[24]||(e[24]=s=>$.value=!1)}),t("button",{type:"button",onClick:ie,class:"px-4 py-2 bg-gradient-to-r from-sky-800 to-sky-700 hover:from-sky-900 hover:to-sky-800 text-white rounded-lg text-xs font-semibold flex items-center gap-2 shadow-xs cursor-pointer"},[e[63]||(e[63]=t("i",{class:"pi pi-print text-xs"},null,-1)),e[64]||(e[64]=c()),t("span",null,"Lancer l'impression ("+r(d.value.length)+" page"+r(d.value.length>1?"s":"")+")",1)])])]),default:u(()=>[t("div",vt,[t("div",yt,[e[57]||(e[57]=t("i",{class:"pi pi-info-circle text-xl text-sky-700 shrink-0"},null,-1)),t("div",null,[t("div",ht,"Génération de "+r(d.value.length)+" certificat(s) de présence",1),e[56]||(e[56]=t("p",{class:"text-xs text-sky-800 mt-0.5"},[c("Chaque certificat sera formaté strictement sur "),t("strong",null,"1 page A4 individuelle"),c(" prête pour signature manuelle et cachet.")],-1))])]),t("div",null,[t("label",wt,"Militaires inclus ("+r(d.value.length)+") :",1),t("div",kt,[(f(!0),y(ke,null,Ce(d.value,s=>(f(),y("span",{key:s.id,class:"inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white border border-slate-300 text-slate-800 font-medium"},[t("span",Ct,r(s.grade_actuel),1),c(" "+r(s.nom)+" "+r(s.prenom)+" ",1),t("span",Vt,"("+r(s.matricule)+")",1),t("i",{class:"pi pi-times text-[10px] text-slate-400 hover:text-red-500 cursor-pointer ml-1",onClick:g=>le(s.id)},null,8,$t)]))),128))])]),t("div",St,[t("div",null,[e[58]||(e[58]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Autorité signataire (Nom & Grade) :",-1)),h(t("input",{type:"text","onUpdate:modelValue":e[19]||(e[19]=s=>A.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 font-semibold focus:border-sky-500"},null,512),[[j,A.value]])]),t("div",null,[e[59]||(e[59]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Titre / Fonction signataire :",-1)),h(t("input",{type:"text","onUpdate:modelValue":e[20]||(e[20]=s=>T.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[j,T.value]])]),t("div",null,[e[60]||(e[60]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Distinction signataire :",-1)),h(t("input",{type:"text","onUpdate:modelValue":e[21]||(e[21]=s=>F.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[j,F.value]])])]),t("div",Mt,[t("div",Rt,[e[61]||(e[61]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Motif de délivrance :",-1)),h(t("input",{type:"text","onUpdate:modelValue":e[22]||(e[22]=s=>q.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white text-slate-800 focus:border-sky-500"},null,512),[[j,q.value]])]),t("div",null,[e[62]||(e[62]=t("label",{class:"font-bold text-slate-700 block mb-1"},"Préfixe Réf. Numéro :",-1)),h(t("input",{type:"text","onUpdate:modelValue":e[23]||(e[23]=s=>L.value=s),class:"w-full text-xs p-2 border border-slate-300 rounded-lg bg-white font-mono text-slate-800 focus:border-sky-500"},null,512),[[j,L.value]])])])])]),_:1},8,["visible"]),a(i(Me),{position:"top-right"})]),_:1})}}},Wt=Ne(Nt,[["__scopeId","data-v-8782dd36"]]);export{Wt as default};
