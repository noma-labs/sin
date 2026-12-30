// The map of the photos (photo/map/index): the near photos are a circle with how many they are, a photo alone is its
// miniature. A circle zooms on its photos; when they are all in the same place, it opens them in the panel.

import * as L from "leaflet";
import { MarkerClusterGroup } from "leaflet.markercluster";

const FOTO_PER_VOLTA = 60;
const ZOOM_MASSIMO = 19;
const LATO_FOTO = 64;

const carta = document.querySelector("[data-mappa]");
if (carta) {
  avviaMappa(carta);
}

async function avviaMappa(carta) {
  const mappa = L.map(carta, { maxZoom: ZOOM_MASSIMO, worldCopyJump: true });
  L.control.scale({ imperial: false }).addTo(mappa);
  L.tileLayer(carta.dataset.sfondo, {
    maxZoom: ZOOM_MASSIMO,
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(mappa);

  let punti;
  try {
    const risposta = await fetch(carta.dataset.punti, {
      headers: { Accept: "application/json" },
    });
    if (!risposta.ok) {
      throw new Error(`${risposta.status}`);
    }
    punti = await risposta.json();
  } catch {
    document.querySelector("[data-mappa-errore]").hidden = false;
    mappa.setView([0, 0], 2);
    return;
  }

  const ordine = new Map(punti.map(([id], posizione) => [id, posizione]));
  const apriPannello = pannello(carta, mappa, ordine);
  const gruppi = new MarkerClusterGroup({
    maxClusterRadius: 60,
    showCoverageOnHover: false,
    spiderfyOnMaxZoom: false,
    zoomToBoundsOnClick: false,
    clusterLabel: (gruppo) => `${gruppo.getChildCount()} foto`,
    iconCreateFunction: iconaGruppo,
  });
  gruppi.on("clusterclick clusterkeypress", ({ layer, originalEvent }) => {
    if (originalEvent?.type === "keypress" && originalEvent.key !== "Enter") {
      return;
    }
    const confini = layer.getBounds();
    const stessoPunto = confini.getNorthEast().equals(confini.getSouthWest());
    if (stessoPunto || mappa.getZoom() >= ZOOM_MASSIMO) {
      apriPannello(layer.getAllChildMarkers().map((marker) => marker.fotoId));
    } else {
      layer.zoomToBounds({ padding: [40, 40] });
    }
  });
  gruppi.addLayers(punti.map((punto) => fotoSingola(carta, punto)));

  // the view before the photos: only the miniatures in it are downloaded
  const vista = vistaDallUrl();
  if (vista) {
    mappa.setView(vista.centro, vista.zoom);
  } else {
    mappa.fitBounds(
      L.latLngBounds(
        punti.map(([, latitudine, longitudine]) => [latitudine, longitudine]),
      ),
      { padding: [40, 40], maxZoom: 15 },
    );
  }
  mappa.addLayer(gruppi);

  // the view is kept in the address, to find it again coming back from a photo
  mappa.on("moveend", () => {
    const { lat, lng } = mappa.getCenter();
    history.replaceState(
      history.state,
      "",
      `#${mappa.getZoom()}/${lat.toFixed(5)}/${lng.toFixed(5)}`,
    );
  });
}

function vistaDallUrl() {
  const parti = location.hash.slice(1).split("/").map(Number);
  if (parti.length !== 3 || !parti.every(Number.isFinite)) {
    return null;
  }
  const [zoom, latitudine, longitudine] = parti;

  return { zoom, centro: [latitudine, longitudine] };
}

function iconaGruppo(gruppo) {
  const foto = gruppo.getChildCount();
  const lato = foto < 10 ? 40 : foto < 100 ? 46 : 54;

  return L.divIcon({
    html: `${foto}`,
    className: "foto-mappa-gruppo",
    iconSize: [lato, lato],
  });
}

function fotoSingola(carta, [id, latitudine, longitudine]) {
  const marker = L.marker([latitudine, longitudine], {
    alt: "Foto",
    icon: L.divIcon({
      html: `<img src="${carta.dataset.anteprima.replace(":id", id)}" alt="">`,
      className: "foto-mappa-foto",
      iconSize: [LATO_FOTO, LATO_FOTO],
    }),
    title: "Apri la foto",
  });
  marker.fotoId = id;
  marker.on("click keypress", ({ originalEvent }) => {
    if (originalEvent?.type !== "keypress" || originalEvent.key === "Enter") {
      location.assign(carta.dataset.foto.replace(":id", id));
    }
  });

  return marker;
}

// The panel with the miniatures of the photos of a place, some at a time since each one is the whole photo
function pannello(carta, mappa, ordine) {
  const contenitore = document.querySelector("[data-mappa-pannello]");
  const titolo = contenitore.querySelector("[data-mappa-titolo]");
  const miniature = contenitore.querySelector("[data-mappa-miniature]");
  const altre = contenitore.querySelector("[data-mappa-altre]");
  let restanti = [];

  const aggiungi = () => {
    const nuove = restanti.splice(0, FOTO_PER_VOLTA).map((id) => {
      const collegamento = document.createElement("a");
      collegamento.href = carta.dataset.foto.replace(":id", id);
      const immagine = document.createElement("img");
      immagine.loading = "lazy";
      immagine.decoding = "async";
      immagine.alt = `Foto ${id}`;
      immagine.src = carta.dataset.anteprima.replace(":id", id);
      collegamento.append(immagine);

      return collegamento;
    });
    miniature.append(...nuove);
    altre.hidden = restanti.length === 0;

    return nuove[0];
  };

  const chiudi = () => {
    contenitore.hidden = true;
    miniature.replaceChildren();
    mappa.invalidateSize({ pan: false });
    carta.focus();
  };

  altre.addEventListener("click", () => aggiungi().focus());
  contenitore
    .querySelector("[data-mappa-chiudi]")
    .addEventListener("click", chiudi);
  contenitore.addEventListener("keydown", (evento) => {
    if (evento.key === "Escape") {
      chiudi();
    }
  });

  return (ids) => {
    // from the newest, as the points: the groups give them in the order of the tree
    restanti = [...ids].sort((a, b) => ordine.get(a) - ordine.get(b));
    titolo.textContent = `${ids.length} foto in questo punto`;
    miniature.replaceChildren();
    contenitore.hidden = false;
    aggiungi();
    contenitore.scrollTop = 0;
    mappa.invalidateSize({ pan: false });
    titolo.focus();
  };
}
