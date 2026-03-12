<x-app-layout>
  <x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      Mapa Geoespacial
    </h2>
  </x-slot>

  <div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
      <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div id="map" style="height: 75vh;"></div>
      </div>
    </div>
  </div>

  @push('scripts')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <style>
      .leaflet-control.legend{background:#fff;border-radius:6px;box-shadow:0 1px 4px rgba(0,0,0,.15);padding:.5rem .75rem;font:12px/1.2 system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, 'Helvetica Neue', Arial}
      .legend .row{display:flex;align-items:center;margin:.15rem 0}
      .legend .sw{width:12px;height:12px;border-radius:50%;margin-right:.4rem;border:1px solid rgba(0,0,0,.25)}
      .leaflet-control.search{background:#fff;border-radius:6px;box-shadow:0 1px 4px rgba(0,0,0,.15);padding:.5rem .5rem;width:260px}
      .search-input{width:100%;border:1px solid #d1d5db;border-radius:4px;padding:.35rem .5rem;font:13px system-ui}
      .search-results{max-height:180px;overflow:auto;margin-top:.35rem;border:1px solid #e5e7eb;border-radius:4px}
      .search-item{padding:.35rem .5rem;cursor:pointer;font:12px system-ui;border-bottom:1px solid #f3f4f6}
      .search-item:last-child{border-bottom:0}
      .search-item:hover{background:#f3f4f6}
    </style>
    <script>
      document.addEventListener('DOMContentLoaded', async () => {
        const map = L.map('map').setView([-21.53, -64.73], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const stylePoly = {color: '#1f2937', weight: 1, fillColor: '#93c5fd', fillOpacity: 0.2};

        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let selectedPrecinctId = null;
        let moveMode = false;

        // Color por municipio
        const palette = ['#ef4444','#f59e0b','#10b981','#3b82f6','#8b5cf6','#ec4899','#14b8a6','#84cc16','#f97316','#06b6d4','#6366f1'];
        const colorByMunicipality = new Map();
        let colorIdx = 0;
        const getColor = (mun) => {
          const key = (mun||'').toLowerCase();
          if (!colorByMunicipality.has(key)) {
            colorByMunicipality.set(key, palette[colorIdx % palette.length]);
            colorIdx++;
          }
          return colorByMunicipality.get(key);
        };

        // Usa exactamente tu PNG y añade 'halo' de color por municipio (sin alterar la imagen)
        const pinUrl = "{{ asset('img/pin.png') }}"; // coloca tu PNG aquí: public/img/pin.png
        function markerIcon(color){
          const html = `<img src="${pinUrl}" style="width:28px;height:auto;filter: drop-shadow(0 0 0 ${color}) drop-shadow(0 0 6px ${color});">`;
          return L.divIcon({
            html,
            className: 'pin-icon',
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -26]
          });
        }

        // Variante: un solo PNG + borde/aro de color por municipio usando DivIcon
        function markerIconBorder(color){
          const html = `
            <div class="pin-wrap" style="position:relative;width:28px;height:28px;">
              <span style="position:absolute;left:7px;top:2px;width:14px;height:14px;border:3px solid ${color};border-radius:50%;box-sizing:border-box;"></span>
              <img src="${pinUrl}" style="position:absolute;left:0;top:0;width:28px;height:auto;display:block;">
            </div>`;
          return L.divIcon({
            html,
            className: 'pin-icon',
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -26]
          });
        }

        // Iconos asignados por municipio: 11 archivos pin1.png..pin11.png en public/img
        const pinBaseUrl = "{{ asset('img') }}";
        const pinCount = 11;
        const pinIndexByMunicipality = new Map();
        let nextPin = 1;
        const getPinIndex = (mun) => {
          const key = (mun||'').toLowerCase();
          if (!pinIndexByMunicipality.has(key)) {
            const idx = ((nextPin - 1) % pinCount) + 1; // 1..11
            pinIndexByMunicipality.set(key, idx);
            nextPin++;
          }
          return pinIndexByMunicipality.get(key);
        };

        function markerIconPin(index){
          return L.icon({
            iconUrl: `${pinBaseUrl}/pin${index}.png`,
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -26]
          });
        }

        // Cargar municipios (como ejemplo de capa poligonal)
        // Índices para búsqueda
        const munLayerById = new Map();
        const provLayerById = new Map();
        const markerById = new Map();
        let indexItems = [];

        fetch("{{ url('/api/geo/municipalities') }}")
          .then(r => r.json())
          .then(gj => {
            const layer = L.geoJSON(gj, {
              style: stylePoly,
              onEachFeature: (f, l) => {
                munLayerById.set(f.properties.id, l);
                l.bindPopup(`<b>Municipio:</b> ${f.properties.name}`);
                indexItems.push({type:'municipality', id:f.properties.id, name:String(f.properties.name||'')});
              }
            }).addTo(map);
            try { map.fitBounds(layer.getBounds(), {padding: [20,20]}); } catch(e) {}
          });

        // Cargar recintos (marcadores con color por municipio)
        const loadPrecincts = () => fetch("{{ url('/api/geo/precincts') }}")
          .then(r => r.json())
          .then(gj => {
            if (window._precinctLayer) { map.removeLayer(window._precinctLayer); }
            window._precinctLayer = L.geoJSON(gj, {
              pointToLayer: (f, latlng) => {
                const idx = getPinIndex(f.properties.municipality);
                const m = L.marker(latlng, { icon: markerIconPin(idx) });
                markerById.set(f.properties.id, m);
                return m;
              },
              onEachFeature: (f, l) => {
                const p = f.properties || {};
                const html = `
                  <div>
                    <div><b>Recinto:</b> ${p.name||''}</div>
                    <div>${p.municipality||''}</div>
                    <div style="margin-top:6px;font-size:12px;line-height:1.25">
                      <div><b>Nro. de mesas:</b> ${p.tables ?? 0}</div>
                      <div><b>Habilitados:</b> ${p.enabled ?? 0}</div>
                      <div><b>Inhabilitados:</b> ${p.disabled ?? 0}</div>
                    </div>
                  </div>`;
                l.bindPopup(html);
                l.on('popupopen', () => {
                  try {
                    const node = l.getPopup().getElement().querySelector('.leaflet-popup-content');
                    if (!node) return;
                    const btn = document.createElement('button');
                    btn.textContent = 'Editar ubicación';
                    btn.style.cssText = 'display:block;margin-top:8px;padding:4px 8px;border:1px solid #ccc;background:#fff;cursor:pointer;';
                    btn.addEventListener('click', () => {
                      selectedPrecinctId = p.id;
                      moveMode = true;
                      l.closePopup();
                    });
                    node.appendChild(btn);
                  } catch(e) {}
                });

                // Abrir/cerrar el popup al pasar el puntero (hover) sobre el pin
                l.on('mouseover', () => {
                  try { l.openPopup(); } catch(e) {}
                });
                l.on('mouseout', () => {
                  // Si hubo un clic reciente, mantenerlo abierto hasta que expire el hold
                  if (l._holdUntil && l._holdUntil > Date.now()) return;
                  try { l.closePopup(); } catch(e) {}
                });

                // Al hacer clic, mantener el popup visible ~3 segundos
                l.on('click', () => {
                  try { l.openPopup(); } catch(e) {}
                  l._holdUntil = Date.now() + 3000;
                  setTimeout(() => {
                    if (!l._holdUntil) return;
                    if (l._holdUntil <= Date.now()) {
                      try { l.closePopup(); } catch(e) {}
                      l._holdUntil = 0;
                    }
                  }, 3000);
                });
              }
            }).addTo(map);

            // Reindexar recintos para búsqueda (nombre + municipio)
            try {
              (gj.features||[]).forEach(function(ft){
                const pr = ft.properties||{};
                indexItems.push({type:'precinct', id: pr.id, name: String(pr.name||'') + (pr.municipality?(' ('+pr.municipality+')'):'')});
              });
            } catch(e) {}

            // Crear/actualizar leyenda
            const legendHtml = Array.from(pinIndexByMunicipality.entries())
              .filter(([k]) => k)
              .map(([k,idx]) => `<div class='row'><img src='${pinBaseUrl}/pin${idx}.png' style='width:14px;height:auto;margin-right:6px;'/>${k}</div>`)
              .join('');
            if (!window._legendCtl) {
              const ctl = L.control({position:'topright'});
              ctl.onAdd = function(){
                this._div = L.DomUtil.create('div','leaflet-control legend');
                this._div.innerHTML = `<b>Municipios</b>${legendHtml?'<div style="margin-top:.25rem"></div>':''}${legendHtml}`;
                return this._div;
              };
              ctl.addTo(map);
              window._legendCtl = ctl;
            } else {
              window._legendCtl._div.innerHTML = `<b>Municipios</b>${legendHtml?'<div style="margin-top:.25rem"></div>':''}${legendHtml}`;
            }
          });

        await loadPrecincts();

        // Cargar provincias para el índice de búsqueda (no se pintan)
        fetch("{{ url('/api/geo/provinces') }}").then(r=>r.json()).then(gj=>{
          try{
            L.geoJSON(gj, { onEachFeature: (f,l)=>{
              provLayerById.set(f.properties.id, l);
              const nm = String(f.properties.name||'') + (f.properties.department?(' ('+f.properties.department+')'):'');
              indexItems.push({type:'province', id:f.properties.id, name:nm});
            }});
          }catch(e){}
        });

        // Control de búsqueda simple (municipios, provincias y recintos)
        const SearchControl = L.Control.extend({
          onAdd: function(map){
            const div = L.DomUtil.create('div','leaflet-control search');
            div.innerHTML = '<input class="search-input" type="text" placeholder="Buscar recinto..." />' +
                            '<div class="search-results" style="display:none"></div>';
            const input = div.querySelector('.search-input');
            const results = div.querySelector('.search-results');
            const updateList = (q) => {
              const t = (q||'').trim().toLowerCase();
              if (!t) { results.style.display='none'; results.innerHTML=''; return; }
              const items = indexItems.filter(function(x){ return (x.name||'').toLowerCase().includes(t); }).slice(0,15);
              if (items.length === 0) { results.style.display='none'; results.innerHTML=''; return; }
              results.style.display='block';
              results.innerHTML = items.map(function(x){ return '<div class="search-item" data-type="'+x.type+'" data-id="'+x.id+'">['+x.type+'] '+x.name+'</div>'; }).join('');
            };
            input.addEventListener('input', function(e){ updateList(e.target.value); });
            input.addEventListener('keydown', function(e){ if (e.key === 'Enter'){ var first = results.querySelector('.search-item'); if(first) first.click(); }});
            results.addEventListener('click', function(e){
              var it = e.target.closest('.search-item');
              if (!it) return;
              var id = parseInt(it.getAttribute('data-id'));
              var type = it.getAttribute('data-type');
              if (type === 'precinct'){
                var marker = markerById.get(id);
                if (marker) { map.setView(marker.getLatLng(), 17, {animate:true}); marker.openPopup(); }
              } else if (type === 'municipality') {
                var lyr = munLayerById.get(id);
                if (lyr) { try { map.fitBounds(lyr.getBounds(), {padding:[20,20]}); lyr.openPopup(); } catch(e){} }
              } else if (type === 'province') {
                var lyrp = provLayerById.get(id);
                if (lyrp) { try { map.fitBounds(lyrp.getBounds(), {padding:[20,20]}); } catch(e){} }
              }
              results.style.display='none';
            });
            L.DomEvent.disableClickPropagation(div);
            L.DomEvent.disableScrollPropagation(div);
            return div;
          }
        });
        map.addControl(new SearchControl({position:'topleft'}));

        // Click en el mapa para mover el recinto seleccionado
        map.on('click', async (ev) => {
          if (!moveMode || !selectedPrecinctId) return;
          const { lat, lng } = ev.latlng;
          try {
            const res = await fetch(`{{ url('/geo/precincts') }}/${selectedPrecinctId}/geom`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
              },
              body: JSON.stringify({ lat, lng })
            });
            if (!res.ok) throw new Error('Error al guardar la ubicación');
            moveMode = false; selectedPrecinctId = null;
            await loadPrecincts();
          } catch (e) {
            alert(e.message);
          }
        });
      });
    </script>
  @endpush
</x-app-layout>


