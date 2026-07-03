<?php /* Helper: Modal + CSS + JS para cronograma gráfico. Incluir ANTES del </body>. */ ?>

<!-- ═══════════ CRONOGRAMA GRÁFICO — CSS ═══════════ -->
<style>
.crono-ring-wrap{position:relative;width:130px;height:130px;flex-shrink:0}
.crono-ring{width:130px;height:130px;border-radius:50%;background:conic-gradient(#27ae60 0% var(--pct-pag),#e74c3c var(--pct-pag) var(--pct-venc),#e0e0e0 var(--pct-venc) 100%);display:flex;align-items:center;justify-content:center}
.crono-ring::before{content:'';position:absolute;inset:18px;background:#fff;border-radius:50%}
.crono-ring-pct{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column}
.crono-ring-pct strong{font-size:1.6rem;font-weight:800;color:#2c3e50;line-height:1}
.crono-ring-pct small{font-size:.7rem;color:#888}
.crono-stats{display:flex;gap:10px;flex-wrap:wrap}
.crono-stat{background:#f8f9fa;border-radius:10px;padding:10px 16px;text-align:center;min-width:88px}
.crono-stat .cs-val{font-size:1.3rem;font-weight:700;line-height:1}
.crono-stat .cs-lbl{font-size:.7rem;color:#888;text-transform:uppercase;margin-top:3px}
.crono-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px}
.crono-card{border-radius:10px;padding:10px 8px;text-align:center;position:relative;transition:.15s;cursor:default}
.crono-card:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
.crono-card .cc-num{font-size:.65rem;color:#fff;background:rgba(0,0,0,.2);border-radius:8px;padding:1px 6px;display:inline-block;margin-bottom:4px}
.crono-card .cc-mes{font-size:.78rem;font-weight:700;color:#fff;line-height:1.2}
.crono-card .cc-fecha{font-size:.65rem;color:rgba(255,255,255,.8);margin-top:2px}
.crono-card .cc-monto{font-size:.82rem;font-weight:700;color:#fff;margin-top:5px}
.crono-card .cc-icon{font-size:1.1rem;margin-top:4px}
.cc-pagado  {background:linear-gradient(135deg,#27ae60,#2ecc71)}
.cc-vencido {background:linear-gradient(135deg,#c0392b,#e74c3c)}
.cc-proximo {background:linear-gradient(135deg,#e67e22,#f39c12)}
.cc-pendiente{background:linear-gradient(135deg,#7f8c8d,#95a5a6)}
.crono-legend{display:flex;gap:12px;flex-wrap:wrap;font-size:.78rem}
.cl-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:4px}
</style>

<!-- ═══════════ MODAL ═══════════ -->
<div class="modal fade" id="cronogramaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:linear-gradient(135deg,#2c3e50 0%,#e91e8c 100%);">
                <h5 class="modal-title"><i class="bi bi-calendar3 me-2"></i>Cronograma de Pagos</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <ul class="nav nav-tabs px-3 pt-2 bg-light border-0" id="cronogramaTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" id="tab-tabla-btn" data-bs-toggle="tab" data-bs-target="#crono-tab-tabla" role="tab">
                            <i class="bi bi-table"></i> Tabla
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="tab-grafico-btn" data-bs-toggle="tab" data-bs-target="#crono-tab-grafico" role="tab">
                            <i class="bi bi-bar-chart-line"></i> Gráfico
                        </button>
                    </li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active p-3" id="crono-tab-tabla" role="tabpanel">
                        <div class="text-center mb-3" id="cronogramaTitulo"></div>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-sm" id="tablaCronograma">
                                <thead class="table-dark">
                                    <tr><th>#</th><th>Mes</th><th>Fecha Venc.</th><th>Monto</th><th>Estado</th></tr>
                                </thead>
                                <tbody id="cronogramaCuerpo"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade p-3" id="crono-tab-grafico" role="tabpanel">
                        <div id="cronogramaGraficoWrap">
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-bar-chart-line" style="font-size:2.5rem;"></i>
                                <p class="mt-2">Abre el cronograma para ver el gráfico</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="imprimirCronograma()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════ JS ═══════════ -->
<script>
(function(){
    var _cronoData = [];

    window.renderCronogramaGrafico = function(cuotas) {
        var wrap = document.getElementById('cronogramaGraficoWrap');
        if (!wrap) return;
        if (!cuotas || cuotas.length === 0) {
            wrap.innerHTML = '<div class="text-center py-4 text-muted">Sin datos de cronograma.</div>';
            return;
        }
        _cronoData = cuotas;
        var hoy = new Date(); hoy.setHours(0,0,0,0);
        var pagadas=0, vencidas=0, proximaIdx=-1, sumPagado=0, sumTotal=0;
        cuotas.forEach(function(c,i){
            var est = (c.estado||'').toLowerCase().trim();
            var fv  = c.fecha_vencimiento ? new Date((c.fecha_vencimiento+'').replace(/-/g,'/')) : null;
            sumTotal += parseFloat(c.monto||0);
            if (est==='pagado')      { pagadas++;  sumPagado += parseFloat(c.monto||0); }
            else if (fv && fv<hoy)   { vencidas++; }
            else if (proximaIdx===-1){ proximaIdx=i; }
        });
        var pendientes = cuotas.length - pagadas - vencidas;
        var pct  = cuotas.length ? Math.round(pagadas/cuotas.length*100) : 0;
        var pctV = cuotas.length ? Math.round(vencidas/cuotas.length*100) : 0;
        var saldo = sumTotal - sumPagado;
        var meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        function fmt(n){ return parseFloat(n||0).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}); }

        var cards = cuotas.map(function(c,i){
            var est = (c.estado||'').toLowerCase().trim();
            var fv  = c.fecha_vencimiento ? new Date((c.fecha_vencimiento+'').replace(/-/g,'/')) : null;
            var cls,icon,label;
            if (est==='pagado')      { cls='cc-pagado';   icon='bi-check-circle-fill';        label='Pagado'; }
            else if (fv && fv<hoy)   { cls='cc-vencido';  icon='bi-exclamation-triangle-fill'; label='Vencido'; }
            else if (i===proximaIdx) { cls='cc-proximo';  icon='bi-clock-fill';                label='Próxima'; }
            else                     { cls='cc-pendiente';icon='bi-circle';                    label='Pendiente'; }
            var mesStr  = fv ? meses[fv.getMonth()]+' '+fv.getFullYear() : '';
            var fechaStr= fv ? fv.getDate().toString().padStart(2,'0')+'/'+(fv.getMonth()+1).toString().padStart(2,'0')+'/'+fv.getFullYear() : '';
            return '<div class="crono-card '+cls+'">'+
                '<div class="cc-num">Cuota '+(c.numero_cuota||i+1)+'</div>'+
                '<div class="cc-mes">'+mesStr+'</div>'+
                '<div class="cc-fecha">'+fechaStr+'</div>'+
                '<div class="cc-monto">S/ '+fmt(c.monto||0)+'</div>'+
                '<div class="cc-icon"><i class="bi '+icon+'"></i> <span style="font-size:.68rem">'+label+'</span></div>'+
            '</div>';
        }).join('');

        wrap.innerHTML =
        '<div style="background:#f8f9fa;border-radius:12px;padding:18px 20px;margin-bottom:16px;">'+
            '<div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">'+
                '<div class="crono-ring-wrap" style="--pct-pag:'+pct+'%;--pct-venc:'+(pct+pctV)+'%;">'+
                    '<div class="crono-ring"></div>'+
                    '<div class="crono-ring-pct"><strong>'+pct+'%</strong><small>pagado</small></div>'+
                '</div>'+
                '<div class="crono-stats">'+
                    '<div class="crono-stat" style="border-left:4px solid #27ae60"><div class="cs-val" style="color:#27ae60">'+pagadas+'</div><div class="cs-lbl">Pagadas</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #e74c3c"><div class="cs-val" style="color:#e74c3c">'+vencidas+'</div><div class="cs-lbl">Vencidas</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #95a5a6"><div class="cs-val" style="color:#95a5a6">'+pendientes+'</div><div class="cs-lbl">Pendientes</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #2c3e50"><div class="cs-val" style="color:#2c3e50;font-size:.9rem">S/ '+fmt(sumPagado)+'</div><div class="cs-lbl">Pagado</div></div>'+
                    '<div class="crono-stat" style="border-left:4px solid #e91e8c"><div class="cs-val" style="color:#e91e8c;font-size:.9rem">S/ '+fmt(saldo)+'</div><div class="cs-lbl">Saldo</div></div>'+
                '</div>'+
            '</div>'+
            '<div style="margin-top:14px;">'+
                '<div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:5px;">'+
                    '<span><span style="background:#27ae60;color:#fff;padding:1px 7px;border-radius:8px;">✓ '+pagadas+' pagadas</span></span>'+
                    '<span>'+cuotas.length+' cuotas en total</span>'+
                '</div>'+
                '<div style="height:12px;background:#e9ecef;border-radius:8px;overflow:hidden;">'+
                    '<div style="height:100%;width:'+(pct+pctV)+'%;background:#e74c3c;border-radius:8px;"></div></div>'+
                '<div style="height:12px;background:transparent;border-radius:8px;overflow:hidden;margin-top:-12px;">'+
                    '<div style="height:100%;width:'+pct+'%;background:#27ae60;border-radius:8px;"></div></div>'+
            '</div>'+
            '<div class="crono-legend mt-2">'+
                '<span><span class="cl-dot" style="background:#27ae60"></span>Pagado</span>'+
                '<span><span class="cl-dot" style="background:#e74c3c"></span>Vencido</span>'+
                '<span><span class="cl-dot" style="background:#e67e22"></span>Próxima</span>'+
                '<span><span class="cl-dot" style="background:#95a5a6"></span>Pendiente</span>'+
            '</div>'+
        '</div>'+
        '<div class="crono-grid">'+cards+'</div>';
    };

    function _parseFechaDMY(s){
        if(!s) return null;
        var p=s.split('/');
        return p.length===3 ? p[2]+'-'+p[1]+'-'+p[0] : s;
    }

    function _graficoDesdeTabla(){
        var filas = document.querySelectorAll('#cronogramaCuerpo tr');
        if(!filas.length) return;
        var cuotas=[];
        filas.forEach(function(tr){
            var td = tr.querySelectorAll('td');
            if(td.length<5) return;
            var badge = td[4].querySelector('.badge');
            var est   = badge ? badge.innerText.trim().toLowerCase() : 'pendiente';
            cuotas.push({
                numero_cuota: parseInt(td[0].innerText)||cuotas.length+1,
                fecha_vencimiento: _parseFechaDMY((td[2].innerText||'').trim()),
                monto: parseFloat((td[3].innerText||'0').replace(/[^0-9.]/g,''))||0,
                estado: est
            });
        });
        window.renderCronogramaGrafico(cuotas);
    }

    window.abrirCronogramaGrafico = function(){
        var montoInput = document.getElementById('monto');
        var val = montoInput ? parseFloat((montoInput.value||'0').replace(/,/g,''))||0 : 0;
        var ph  = montoInput ? parseFloat((montoInput.placeholder||'0').replace(/[^0-9.]/g,''))||0 : 0;
        if(val>0 || ph>0){
            if(typeof verCronograma==='function') verCronograma();
            setTimeout(function(){
                var btn = document.getElementById('tab-grafico-btn');
                if(btn) btn.click();
                _graficoDesdeTabla();
            }, 120);
        } else {
            alert('Ingresa un monto o cuota mensual para generar el cronograma.');
        }
    };

    // Parchar verCronogramaCliente para también actualizar el gráfico
    document.addEventListener('DOMContentLoaded', function(){
        var orig = window.verCronogramaCliente;
        if(typeof orig === 'function'){
            window.verCronogramaCliente = function(dni, clienteLoteId){
                orig(dni, clienteLoteId);
                // El gráfico se actualiza via renderCronogramaGrafico en el .then()
            };
        }
    });
})();
</script>
